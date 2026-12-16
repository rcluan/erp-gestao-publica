<?php

namespace Modules\Educacao\Tests\Feature;

use Illuminate\Validation\ValidationException;
use Modules\Educacao\Actions\AlimentacaoEscolar;
use Modules\Educacao\Filament\Resources\Cardapios\CardapioResource;
use Modules\Educacao\Filament\Resources\Fornecedores\FornecedorResource;
use Modules\Educacao\Filament\Support\Locais;
use Modules\Educacao\Models\Cardapio;
use Modules\Educacao\Models\Escola;
use Modules\Educacao\Models\EstoqueMovimento;
use Modules\Educacao\Models\Fornecedor;
use Modules\Educacao\Models\Genero;
use Modules\Educacao\Models\Refeicao;

class AlimentacaoTest extends EducacaoTestCase
{
    private Escola $escola;

    private Genero $arroz;

    private AlimentacaoEscolar $a;

    protected function setUp(): void
    {
        parent::setUp();
        $this->escola = $this->escola();
        $this->arroz = Genero::create(['nome' => 'Arroz', 'unidade' => 'kg']);
        $this->a = app(AlimentacaoEscolar::class);
    }

    public function test_estoque_entrada_transferencia_saida_e_saldo(): void
    {
        $this->a->entrada($this->admin, ['genero_id' => $this->arroz->id, 'quantidade' => 100, 'valor_total' => 600, 'fonte' => 'pnae']);
        $this->a->transferir($this->admin, null, $this->escola->id, $this->arroz->id, 40);
        $this->a->saida($this->admin, $this->escola->id, $this->arroz->id, 12.5);

        $this->assertSame(60.0, $this->a->saldo(null, $this->arroz->id));
        $this->assertSame(27.5, $this->a->saldo($this->escola->id, $this->arroz->id));
        $this->assertSame(2, EstoqueMovimento::where('tipo', 'transferencia')->count());

        try {
            $this->a->saida($this->admin, $this->escola->id, $this->arroz->id, 30);
            $this->fail('Permitiu saldo negativo');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('Saldo insuficiente', $e->errors()['quantidade'][0]);
        }

        $ajuste = $this->a->ajustar($this->admin, $this->escola->id, $this->arroz->id, 25);
        $this->assertSame(-2.5, (float) $ajuste->quantidade);
        $this->assertNull($this->a->ajustar($this->admin, $this->escola->id, $this->arroz->id, 25));
        $this->assertSame(25.0, $this->a->saldos($this->escola->id)->first()['saldo']);
    }

    public function test_percentual_da_agricultura_familiar(): void
    {
        $af = Fornecedor::create(['nome' => 'Cooperativa', 'agricultura_familiar' => true, 'caf' => 'X1']);
        $outro = Fornecedor::create(['nome' => 'Mercado']);
        $data = $this->ano->ano.'-03-10';
        $this->a->entrada($this->admin, ['genero_id' => $this->arroz->id, 'quantidade' => 1, 'valor_total' => 400, 'fonte' => 'pnae', 'fornecedor_id' => $af->id, 'data' => $data]);
        $this->a->entrada($this->admin, ['genero_id' => $this->arroz->id, 'quantidade' => 1, 'valor_total' => 600, 'fonte' => 'pnae', 'fornecedor_id' => $outro->id, 'data' => $data]);
        $this->a->entrada($this->admin, ['genero_id' => $this->arroz->id, 'quantidade' => 1, 'valor_total' => 5000, 'fonte' => 'proprio', 'fornecedor_id' => $af->id, 'data' => $data]);

        $r = $this->a->agriculturaFamiliar($this->ano);
        $this->assertSame([40.0, 45.0, false, 'compras'], [$r['percentual'], $r['meta'], $r['atingida'], $r['base_tipo']]);

        $this->ano->update(['pnae_valor_repassado' => 800]);
        $r = $this->a->agriculturaFamiliar($this->ano->fresh());
        $this->assertSame([50.0, true, 'repassado'], [$r['percentual'], $r['atingida'], $r['base_tipo']]);
    }

    public function test_escola_so_movimenta_o_proprio_estoque_e_pdfs(): void
    {
        $outra = $this->escola('Outra');
        $secretaria = $this->usuario('secretaria_escolar', $this->escola);
        $nutri = $this->usuario('nutricionista');
        $cardapio = Cardapio::create(['nome' => 'Semana 1', 'inicio' => now(), 'fim' => now()->addWeek()]);
        $cardapio->itens()->create(['dia_semana' => 1, 'refeicao' => 'almoco', 'preparacao' => 'Arroz e feijão']);
        Refeicao::create(['escola_id' => $this->escola->id, 'data' => now(), 'refeicao' => 'almoco', 'quantidade' => 30]);
        [$e, $o, $c] = [$this->escola->id, $outra->id, $cardapio->id];

        $this->actingAs($secretaria);
        $this->assertFalse(FornecedorResource::canViewAny());
        $this->assertFalse(CardapioResource::canCreate());
        $this->assertTrue(CardapioResource::canViewAny());
        $this->assertSame([$e => $this->escola->nome], Locais::opcoes());
        tenancy()->end();

        $base = 'http://edu.localhost';
        $this->actingAs($secretaria)->get("{$base}/educacao/relatorios/estoque?local={$e}")->assertOk();
        $this->actingAs($secretaria)->get("{$base}/educacao/relatorios/estoque?local={$o}")->assertForbidden();
        $this->actingAs($secretaria)->get("{$base}/educacao/relatorios/estoque?local=central")->assertForbidden();
        $this->actingAs($secretaria)->get("{$base}/educacao/relatorios/agricultura-familiar")->assertForbidden();

        foreach (['/educacao/relatorios/estoque?local=central', '/educacao/relatorios/agricultura-familiar',
            '/educacao/relatorios/refeicoes?mes='.now()->format('Y-m'), '/educacao/relatorios/restricoes-alimentares',
            "/educacao/documentos/cardapio/{$c}"] as $url) {
            $this->actingAs($nutri)->get($base.$url)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        }
        foreach (['/app/estoque', '/app/cardapios', "/app/cardapios/{$c}/edit", '/app/generos', '/app/fornecedores', '/app/refeicoes'] as $url) {
            $this->actingAs($nutri)->get($base.$url)->assertOk();
        }
    }
}
