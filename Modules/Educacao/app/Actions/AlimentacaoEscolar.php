<?php

namespace Modules\Educacao\Actions;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Educacao\Models\AnoLetivo;
use Modules\Educacao\Models\EstoqueMovimento;
use Modules\Educacao\Models\Genero;

/**
 * Estoque de gêneros por local (escola ou almoxarifado central = null), com bloqueio de
 * saldo negativo, e indicador de compras da agricultura familiar (PNAE).
 */
class AlimentacaoEscolar
{
    public function saldo(?int $escolaId, int $generoId): float
    {
        return (float) EstoqueMovimento::where('genero_id', $generoId)
            ->when($escolaId, fn ($q) => $q->where('escola_id', $escolaId), fn ($q) => $q->whereNull('escola_id'))
            ->sum('quantidade');
    }

    /** Saldos de todos os gêneros com movimento no local. @return Collection<int, array{genero: Genero, saldo: float, validade: ?Carbon}> */
    public function saldos(?int $escolaId): Collection
    {
        $linhas = EstoqueMovimento::query()
            ->when($escolaId, fn ($q) => $q->where('escola_id', $escolaId), fn ($q) => $q->whereNull('escola_id'))
            ->groupBy('genero_id')->select('genero_id')
            ->selectRaw('sum(quantidade) as saldo')
            ->selectRaw("min(validade) filter (where tipo = 'entrada' and validade >= current_date) as proxima_validade")
            ->get()->keyBy('genero_id');
        $generos = Genero::whereIn('id', $linhas->keys())->orderBy('nome')->get();

        return $generos->map(fn (Genero $g) => [
            'genero' => $g,
            'saldo' => round((float) $linhas[$g->id]->saldo, 3),
            'validade' => $linhas[$g->id]->proxima_validade ? Carbon::parse($linhas[$g->id]->proxima_validade) : null,
        ])->values();
    }

    /** @param array{escola_id?: ?int, genero_id: int, quantidade: float, data?: string, valor_total?: ?float, fonte?: ?string, fornecedor_id?: ?int, documento?: ?string, validade?: ?string, observacao?: ?string} $d */
    public function entrada(User $user, array $d): EstoqueMovimento
    {
        $this->positivo($d['quantidade']);
        if (($d['valor_total'] ?? null) !== null && $d['valor_total'] < 0) {
            throw ValidationException::withMessages(['valor_total' => 'Valor inválido.']);
        }

        return EstoqueMovimento::create([
            ...collect($d)->only(['escola_id', 'genero_id', 'valor_total', 'fonte', 'fornecedor_id', 'documento', 'validade', 'observacao'])->all(),
            'tipo' => 'entrada', 'quantidade' => $d['quantidade'], 'data' => $d['data'] ?? now()->toDateString(), 'user_id' => $user->id,
        ]);
    }

    /** Consumo ou perda no local. */
    public function saida(User $user, ?int $escolaId, int $generoId, float $quantidade, string $tipo = 'consumo', ?string $data = null, ?string $observacao = null): EstoqueMovimento
    {
        if (! in_array($tipo, ['consumo', 'perda'], true)) {
            throw ValidationException::withMessages(['tipo' => 'Tipo de saída inválido.']);
        }
        $this->positivo($quantidade);

        return DB::transaction(function () use ($user, $escolaId, $generoId, $quantidade, $tipo, $data, $observacao) {
            $this->exigirSaldo($escolaId, $generoId, $quantidade);

            return EstoqueMovimento::create([
                'escola_id' => $escolaId, 'genero_id' => $generoId, 'tipo' => $tipo, 'quantidade' => -$quantidade,
                'data' => $data ?? now()->toDateString(), 'observacao' => $observacao, 'user_id' => $user->id,
            ]);
        });
    }

    public function transferir(User $user, ?int $origemId, ?int $destinoId, int $generoId, float $quantidade, ?string $data = null, ?string $documento = null): string
    {
        if ($origemId === $destinoId) {
            throw ValidationException::withMessages(['destino' => 'Origem e destino devem ser diferentes.']);
        }
        $this->positivo($quantidade);

        return DB::transaction(function () use ($user, $origemId, $destinoId, $generoId, $quantidade, $data, $documento) {
            $this->exigirSaldo($origemId, $generoId, $quantidade);
            $id = (string) Str::uuid();
            $base = ['genero_id' => $generoId, 'tipo' => 'transferencia', 'data' => $data ?? now()->toDateString(), 'documento' => $documento, 'transferencia' => $id, 'user_id' => $user->id];
            EstoqueMovimento::create([...$base, 'escola_id' => $origemId, 'quantidade' => -$quantidade]);
            EstoqueMovimento::create([...$base, 'escola_id' => $destinoId, 'quantidade' => $quantidade]);

            return $id;
        });
    }

    /** Inventário: registra a diferença entre o saldo contado e o do sistema. */
    public function ajustar(User $user, ?int $escolaId, int $generoId, float $contado, ?string $observacao = null): ?EstoqueMovimento
    {
        if ($contado < 0) {
            throw ValidationException::withMessages(['quantidade' => 'A quantidade contada não pode ser negativa.']);
        }

        return DB::transaction(function () use ($user, $escolaId, $generoId, $contado, $observacao) {
            Genero::whereKey($generoId)->lockForUpdate()->first();
            $diferenca = round($contado - $this->saldo($escolaId, $generoId), 3);
            if ($diferenca == 0) {
                return null;
            }

            return EstoqueMovimento::create([
                'escola_id' => $escolaId, 'genero_id' => $generoId, 'tipo' => 'ajuste', 'quantidade' => $diferenca,
                'data' => now()->toDateString(), 'observacao' => $observacao ?? 'Ajuste de inventário', 'user_id' => $user->id,
            ]);
        });
    }

    /**
     * Compras com recursos do PNAE no ano e participação da agricultura familiar.
     * Base do percentual: valor repassado pelo FNDE (se informado) ou o total comprado com PNAE.
     *
     * @return array{total_pnae: float, agricultura_familiar: float, base: float, base_tipo: string, percentual: ?float, meta: float, atingida: ?bool}
     */
    public function agriculturaFamiliar(AnoLetivo $ano): array
    {
        $compras = EstoqueMovimento::query()
            ->leftJoin('edu_fornecedores', 'edu_fornecedores.id', '=', 'edu_estoque_movimentos.fornecedor_id')
            ->where('edu_estoque_movimentos.tipo', 'entrada')->where('edu_estoque_movimentos.fonte', 'pnae')
            ->whereYear('edu_estoque_movimentos.data', $ano->ano)
            ->selectRaw('coalesce(sum(edu_estoque_movimentos.valor_total), 0) as total')
            ->selectRaw('coalesce(sum(case when edu_fornecedores.agricultura_familiar then edu_estoque_movimentos.valor_total else 0 end), 0) as af')
            ->first();

        $total = (float) $compras->total;
        $af = (float) $compras->af;
        $repassado = (float) ($ano->pnae_valor_repassado ?? 0);
        $base = $repassado > 0 ? $repassado : $total;
        $meta = (float) $ano->pnae_meta_agricultura_familiar;
        $percentual = $base > 0 ? round($af * 100 / $base, 1) : null;

        return [
            'total_pnae' => $total, 'agricultura_familiar' => $af, 'base' => $base,
            'base_tipo' => $repassado > 0 ? 'repassado' : 'compras',
            'percentual' => $percentual, 'meta' => $meta,
            'atingida' => $percentual === null ? null : $percentual >= $meta,
        ];
    }

    private function exigirSaldo(?int $escolaId, int $generoId, float $quantidade): void
    {
        Genero::whereKey($generoId)->lockForUpdate()->first(); // serializa movimentos concorrentes do gênero
        $saldo = $this->saldo($escolaId, $generoId);
        if ($quantidade > $saldo + 0.0005) {
            $g = Genero::find($generoId);
            throw ValidationException::withMessages(['quantidade' => 'Saldo insuficiente: há '.rtrim(rtrim(number_format($saldo, 3, ',', ''), '0'), ',')." {$g?->unidade} de {$g?->nome} no local."]);
        }
    }

    private function positivo(float $quantidade): void
    {
        if ($quantidade <= 0) {
            throw ValidationException::withMessages(['quantidade' => 'Informe uma quantidade maior que zero.']);
        }
    }
}
