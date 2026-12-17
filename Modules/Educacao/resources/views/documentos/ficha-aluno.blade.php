@extends('documentos.layout')
@php
    use App\Models\Pessoa;
    use Modules\Educacao\Support\Edu;
    $sim = fn ($v) => $v ? 'Sim' : 'Não';
@endphp
@section('conteudo')
<h2>Identificação</h2>
<table class="dados">
    <tr>
        <td colspan="2"><span class="rotulo">Nome civil</span>{{ $pessoa->nome }}</td>
        <td colspan="2"><span class="rotulo">Nome social</span>{{ $pessoa->nome_social ?: '—' }}</td>
    </tr>
    <tr>
        <td><span class="rotulo">Nascimento</span>{{ $pessoa->data_nascimento?->format('d/m/Y') ?? '—' }}</td>
        <td><span class="rotulo">Sexo</span>{{ Pessoa::SEXOS[$pessoa->sexo] ?? '—' }}</td>
        <td><span class="rotulo">Cor/raça</span>{{ Pessoa::RACAS_CORES[$pessoa->raca_cor] ?? '—' }}</td>
        <td><span class="rotulo">Código INEP</span>{{ $aluno->codigo_inep ?: '—' }}</td>
    </tr>
    <tr>
        <td><span class="rotulo">CPF</span>{{ $pessoa->cpf ?: '—' }}</td>
        <td><span class="rotulo">NIS</span>{{ $pessoa->nis ?: '—' }}</td>
        <td><span class="rotulo">CNS</span>{{ $pessoa->cns ?: '—' }}</td>
        <td><span class="rotulo">RG</span>{{ $pessoa->rg ?: '—' }}</td>
    </tr>
    <tr>
        <td colspan="2"><span class="rotulo">Mãe</span>{{ $pessoa->nome_mae ?: '—' }}</td>
        <td colspan="2"><span class="rotulo">Pai</span>{{ $pessoa->nome_pai ?: '—' }}</td>
    </tr>
</table>

<h2>Responsável e contato</h2>
<table class="dados">
    <tr>
        <td><span class="rotulo">Responsável</span>{{ $aluno->responsavel?->nome ?? '—' }}{{ $aluno->responsavel_parentesco ? " ({$aluno->responsavel_parentesco})" : '' }}</td>
        <td><span class="rotulo">Telefone</span>{{ $aluno->responsavel?->telefone ?: ($pessoa->telefone ?: '—') }}</td>
    </tr>
    <tr>
        <td colspan="2"><span class="rotulo">Endereço</span>
            @if ($endereco)
                {{ collect([$endereco->logradouro, $endereco->numero, $endereco->complemento, $endereco->bairro, $endereco->municipio ? "{$endereco->municipio}/{$endereco->uf}" : null, $endereco->cep ? "CEP {$endereco->cep}" : null])->filter()->implode(', ') }}
                ({{ \App\Models\Endereco::ZONAS[$endereco->zona] ?? $endereco->zona }})
            @else — @endif
        </td>
    </tr>
</table>

<h2>Informações complementares</h2>
<table class="dados">
    <tr>
        <td><span class="rotulo">Atendimento educacional especializado</span>{{ $sim($aluno->necessita_atendimento_especializado) }}{{ $aluno->pessoa->deficiencias ? ' — '.collect($aluno->pessoa->deficiencias)->map(fn ($d) => \App\Models\Pessoa::DEFICIENCIAS[$d] ?? $d)->implode(', ') : '' }}</td>
        <td><span class="rotulo">Bolsa Família</span>{{ $sim($aluno->beneficiario_bolsa_familia) }}</td>
    </tr>
    <tr>
        <td colspan="2"><span class="rotulo">Restrições alimentares</span>{{ $aluno->restricoes_alimentares ?: 'Nenhuma informada' }}</td>
    </tr>
</table>

<h2>Histórico de matrículas na rede</h2>
<table class="dados">
    <thead><tr><th>Ano</th><th>Matrícula</th><th>Escola</th><th>Série / turma</th><th>Situação</th></tr></thead>
    <tbody>
    @forelse ($aluno->matriculas as $m)
        <tr>
            <td>{{ $m->anoLetivo->ano }}</td>
            <td>{{ $m->codigo }}</td>
            <td>{{ $m->escola->nome }}</td>
            <td>{{ $m->serie->nome }}{{ $m->turma ? ' — '.$m->turma->nome : '' }}</td>
            <td>{{ $m->situacaoNome() }}{{ $m->data_saida ? ' em '.$m->data_saida->format('d/m/Y') : '' }}</td>
        </tr>
    @empty
        <tr><td colspan="5" class="muted">Sem matrículas.</td></tr>
    @endforelse
    </tbody>
</table>
@endsection
