<?php

namespace Modules\Educacao\Educacenso;

use App\Filament\App\Resources\Pessoas\PessoaResource;
use Illuminate\Support\Collection;
use Modules\Educacao\Filament\Resources\Alunos\AlunoResource;
use Modules\Educacao\Filament\Resources\Componentes\ComponenteResource;
use Modules\Educacao\Filament\Resources\Escolas\EscolaResource;
use Modules\Educacao\Filament\Resources\Matriculas\MatriculaResource;
use Modules\Educacao\Filament\Resources\Profissionais\ProfissionalResource;
use Modules\Educacao\Filament\Resources\Turmas\TurmaResource;

/**
 * Pré-crítica do Censo Escolar sobre a coleta: o que o Educacenso recusaria (erro) ou que
 * merece conferência (alerta). Não substitui a crítica oficial do INEP após a importação.
 *
 * @phpstan-type Pendencia array{nivel: 'erro'|'alerta', grupo: string, item: string, mensagem: string, url: ?string}
 */
class Critica
{
    /** @return Collection<int, array> pendências, erros primeiro */
    public function analisar(array $coleta): Collection
    {
        $p = collect();
        $add = fn (string $nivel, string $grupo, array $origem, string $msg) => $p->push([
            'nivel' => $nivel, 'grupo' => $grupo, 'item' => $origem['rotulo'] ?? '—', 'mensagem' => $msg, 'url' => $this->url($origem),
        ]);
        $componentesSemDisciplina = [];

        foreach ($coleta as $escola) {
            $e = $escola['escola'];
            $o = $e['_origem'];
            if (! $e['codigo_inep']) {
                $add('erro', 'Escola', $o, 'Sem código INEP. A escola precisa estar cadastrada no Educacenso.');
            }
            if (! $e['cep'] || ! $e['municipio_ibge']) {
                $add('erro', 'Escola', $o, 'Endereço sem CEP ou código IBGE do município.');
            }
            if (! collect($escola['gestores'])->contains('cargo', 'diretor')) {
                $add('erro', 'Escola', $o, 'Nenhum(a) diretor(a) informado(a) no ano letivo (aba "Gestão da escola").');
            }
            foreach ($escola['gestores'] as $g) {
                if (! $g['criterio_acesso'] || ! $g['situacao_funcional']) {
                    $add('erro', 'Escola', $g['_origem'], 'Gestor(a) sem critério de acesso ao cargo ou vínculo.');
                }
            }

            foreach ($escola['turmas'] as $t) {
                $o = $t['_origem'];
                if (! $t['horario_inicio'] || ! $t['horario_fim']) {
                    $add('erro', 'Turma', $o, 'Sem horário de início e término.');
                }
                if (! $t['dias_semana']) {
                    $add('erro', 'Turma', $o, 'Sem dias da semana de funcionamento.');
                }
                if (! $t['etapa']) {
                    $add('erro', 'Turma', $o, 'Sem etapa do Censo (na série ou na turma).');
                }
                if (! $t['tem_docente']) {
                    $add('erro', 'Turma', $o, 'Nenhum docente atribuído.');
                }
                if ($t['quantidade_alunos'] === 0) {
                    $add('alerta', 'Turma', $o, 'Sem alunos na data de referência.');
                }
                foreach ($t['componentes_sem_disciplina'] as $nome) {
                    $componentesSemDisciplina[$nome] = true;
                }
            }

            foreach ($escola['pessoas'] as $pessoa) {
                $this->pessoa($pessoa, $add);
            }

            foreach ($escola['docencias'] as $d) {
                if ($d['situacao_funcional'] === null && $e['dependencia_administrativa'] !== 'privada') {
                    $add('erro', 'Profissional', $d['_origem'], 'Atribuição sem vínculo / situação funcional.');
                }
                if ($d['funcao'] === 'docente' && $d['disciplinas'] === []) {
                    $add('alerta', 'Profissional', $d['_origem'], 'Docência sem disciplina do Censo (confira os componentes).');
                }
            }

            foreach ($escola['matriculas'] as $m) {
                $o = $m['_origem'];
                if (! $m['turma_id']) {
                    $add('erro', 'Matrícula', $o, 'Aluno sem turma: só matrículas enturmadas são declaradas.');
                }
                if ($m['transporte_publico'] && ! $m['tem_rota']) {
                    $add('erro', 'Matrícula', $o, 'Usa transporte escolar público, mas não está em nenhuma rota (poder público e veículo).');
                }
            }
        }

        foreach (array_keys($componentesSemDisciplina) as $nome) {
            $add('alerta', 'Componente', ['tipo' => 'componentes', 'rotulo' => $nome], 'Componente sem disciplina do Censo associada.');
        }

        return $p->sortBy(fn ($x) => [$x['nivel'] === 'erro' ? 0 : 1, $x['grupo'], $x['item']])->values();
    }

    private function pessoa(array $p, callable $add): void
    {
        $o = $p['_origem'] ?? ['tipo' => 'pessoa', 'id' => $p['id'], 'rotulo' => $p['nome']];
        $grupo = $p['profissional'] ? 'Profissional' : 'Aluno';
        $dados = ['tipo' => 'pessoa', 'id' => $p['id'], 'rotulo' => $o['rotulo']]; // dados pessoais: corrigir no cadastro único

        foreach (['data_nascimento' => 'data de nascimento', 'sexo' => 'sexo', 'raca_cor' => 'cor/raça (use "Não declarada" se for o caso)'] as $campo => $nome) {
            if (blank($p[$campo])) {
                $add('erro', $grupo, $dados, "Sem {$nome}.");
            }
        }
        if ($p['nacionalidade'] === 'estrangeira' ? blank($p['pais_nacionalidade']) : blank($p['municipio_nascimento_ibge'])) {
            $add('erro', $grupo, $dados, $p['nacionalidade'] === 'estrangeira' ? 'Estrangeiro(a) sem país de nacionalidade.' : 'Sem município de nascimento.');
        }
        if ($p['possui_deficiencia'] && $p['deficiencias'] === []) {
            $add('erro', $grupo, $dados, 'Marcado(a) com deficiência, TEA ou altas habilidades, sem informar o tipo.');
        }
        if (! $p['residencia_zona'] || ! $p['residencia_municipio_ibge']) {
            $add('erro', $grupo, $dados, 'Endereço de residência sem zona (urbana/rural) ou código IBGE do município.');
        }
        if (! $p['filiacao_declarada']) {
            $add('alerta', $grupo, $dados, 'Sem nome da mãe nem do pai: será declarada filiação não informada.');
        }
        if ($p['profissional']) {
            if (! $p['cpf']) {
                $add('erro', 'Profissional', $dados, 'Profissional escolar sem CPF.');
            }
            if (! $p['escolaridade']) {
                $add('erro', 'Profissional', $o, 'Sem escolaridade.');
            } elseif ($p['escolaridade'] === 'superior' && ! collect($p['formacoes'])->contains('nivel', 'graduacao')) {
                $add('erro', 'Profissional', $o, 'Escolaridade superior sem curso de graduação informado.');
            }
        }
    }

    private function url(array $origem): ?string
    {
        try {
            return match ($origem['tipo'] ?? null) {
                'escola', 'gestor' => EscolaResource::getUrl('edit', ['record' => $origem['id']]),
                'turma' => TurmaResource::getUrl('edit', ['record' => $origem['id']]),
                'aluno' => AlunoResource::getUrl('edit', ['record' => $origem['id']]),
                'profissional' => ProfissionalResource::getUrl('edit', ['record' => $origem['id']]),
                'matricula' => MatriculaResource::getUrl('view', ['record' => $origem['id']]),
                'pessoa' => PessoaResource::getUrl('edit', ['record' => $origem['id']]),
                'componentes' => ComponenteResource::getUrl('index'),
                default => null,
            };
        } catch (\Throwable) {
            return null; // fora do painel (console, testes sem painel)
        }
    }
}
