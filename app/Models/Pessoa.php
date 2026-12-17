<?php

namespace App\Models;

use App\Models\Concerns\TemEndereco;
use App\Rules\Cpf;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

/** Pessoa do cadastro único do órgão (cidadão, aluno, paciente, usuário do SUAS...). */
class Pessoa extends Model implements Auditable
{
    use AuditableTrait, SoftDeletes, TemEndereco;

    public const SEXOS = ['F' => 'Feminino', 'M' => 'Masculino', 'I' => 'Não informado'];

    /** Classificação de cor/raça do IBGE. */
    public const RACAS_CORES = [
        'branca' => 'Branca', 'preta' => 'Preta', 'parda' => 'Parda', 'amarela' => 'Amarela',
        'indigena' => 'Indígena', 'nao_declarada' => 'Não declarada',
    ];

    public const NACIONALIDADES = ['brasileira' => 'Brasileira', 'naturalizada' => 'Brasileira (naturalizada)', 'estrangeira' => 'Estrangeira'];

    /** Deficiência, transtorno do espectro autista e altas habilidades (categorias do Censo Escolar). */
    public const DEFICIENCIAS = [
        'cegueira' => 'Cegueira', 'baixa_visao' => 'Baixa visão', 'visao_monocular' => 'Visão monocular',
        'surdez' => 'Surdez', 'deficiencia_auditiva' => 'Deficiência auditiva', 'surdocegueira' => 'Surdocegueira',
        'deficiencia_fisica' => 'Deficiência física', 'deficiencia_intelectual' => 'Deficiência intelectual',
        'tea' => 'Transtorno do espectro autista (TEA)', 'altas_habilidades' => 'Altas habilidades / superdotação',
    ];

    /** Relação com o responsável familiar (padrão CadÚnico). */
    public const PARENTESCOS = [
        'responsavel' => 'Responsável familiar', 'conjuge' => 'Cônjuge ou companheiro(a)',
        'filho' => 'Filho(a)', 'enteado' => 'Enteado(a)', 'neto' => 'Neto(a) ou bisneto(a)',
        'pai_mae' => 'Pai ou mãe', 'sogro' => 'Sogro(a)', 'irmao' => 'Irmão ou irmã',
        'genro_nora' => 'Genro ou nora', 'outro_parente' => 'Outro parente', 'nao_parente' => 'Não parente',
    ];

    protected $fillable = [
        'nome', 'nome_social', 'cpf', 'nis', 'cns', 'rg', 'data_nascimento', 'sexo', 'raca_cor',
        'nome_mae', 'nome_pai', 'telefone', 'email', 'possui_deficiencia', 'familia_id', 'parentesco', 'observacoes',
        'nacionalidade', 'pais_nacionalidade', 'municipio_nascimento_ibge', 'deficiencias',
    ];

    protected $attributes = ['nacionalidade' => 'brasileira'];

    protected $casts = [
        'data_nascimento' => 'date',
        'possui_deficiencia' => 'boolean',
        'deficiencias' => 'array',
    ];

    protected function cpf(): Attribute
    {
        return Attribute::set(fn (?string $valor) => Cpf::formatar($valor));
    }

    protected function nis(): Attribute
    {
        return Attribute::set(fn (?string $valor) => preg_replace('/\D/', '', (string) $valor) ?: null);
    }

    protected function cns(): Attribute
    {
        return Attribute::set(fn (?string $valor) => preg_replace('/\D/', '', (string) $valor) ?: null);
    }

    public function familia(): BelongsTo
    {
        return $this->belongsTo(Familia::class);
    }

    public function idade(): ?int
    {
        return $this->data_nascimento?->age;
    }

    /** Nome a exibir: nome social tem precedência (Decreto 8.727/2016). */
    public function nomeExibicao(): string
    {
        return $this->nome_social ?: $this->nome;
    }

    /** Possíveis duplicidades: mesmo nome + nascimento (+ mãe, quando houver). */
    public static function possiveisDuplicadas(string $nome, ?string $dataNascimento, ?string $nomeMae = null, ?int $ignorarId = null)
    {
        return static::query()
            ->whereRaw('lower(nome) = ?', [mb_strtolower(trim($nome))])
            ->when($dataNascimento, fn ($q) => $q->whereDate('data_nascimento', $dataNascimento))
            ->when($nomeMae, fn ($q) => $q->where(fn ($w) => $w->whereNull('nome_mae')
                ->orWhereRaw('lower(nome_mae) = ?', [mb_strtolower(trim($nomeMae))])))
            ->when($ignorarId, fn ($q) => $q->whereKeyNot($ignorarId))
            ->get();
    }
}
