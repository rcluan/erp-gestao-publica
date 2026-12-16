<?php

namespace Modules\Educacao\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Educacao\Models\Componente;
use Modules\Educacao\Models\Serie;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/** Roda no schema de cada órgão: permissões, perfis e estrutura curricular padrão (BNCC). Idempotente. */
class EducacaoDatabaseSeeder extends Seeder
{
    public const PERMISSOES = [
        'edu.cadastros.gerenciar' => 'Educação: gerenciar escolas, anos letivos, séries e componentes',
        'edu.rede.todas' => 'Educação: acessar todas as escolas da rede',
        'edu.turmas.gerenciar' => 'Educação: gerenciar turmas',
        'edu.matriculas.gerenciar' => 'Educação: matricular, enturmar, transferir',
        'edu.alunos.visualizar' => 'Educação: consultar alunos e matrículas',
        'edu.diario.lancar' => 'Educação: lançar frequência e notas nas próprias turmas',
        'edu.diario.todas' => 'Educação: lançar/consultar diário de qualquer turma',
        'edu.relatorios.visualizar' => 'Educação: relatórios e documentos',
        'edu.transporte.gerenciar' => 'Educação: transporte escolar',
        'edu.alimentacao.gerenciar' => 'Educação: alimentação escolar (cardápios, compras, estoque da rede)',
        'edu.alimentacao.registrar' => 'Educação: registrar refeições servidas e consumo de gêneros na escola',
    ];

    public function run(): void
    {
        foreach (array_keys(self::PERMISSOES) as $p) {
            Permission::findOrCreate($p, 'web');
        }

        Role::findOrCreate('administrador', 'web')->givePermissionTo(array_keys(self::PERMISSOES));

        // Secretaria municipal de educação (visão da rede)
        Role::findOrCreate('gestor_educacao', 'web')->syncPermissions(array_merge(
            array_keys(self::PERMISSOES), ['pessoas.visualizar', 'pessoas.gerenciar', 'auditoria.visualizar'],
        ));
        // Secretaria escolar (somente as escolas das suas unidades)
        Role::findOrCreate('secretaria_escolar', 'web')->syncPermissions([
            'edu.turmas.gerenciar', 'edu.matriculas.gerenciar', 'edu.alunos.visualizar', 'edu.diario.todas',
            'edu.relatorios.visualizar', 'edu.alimentacao.registrar', 'pessoas.visualizar', 'pessoas.gerenciar',
        ]);
        Role::findOrCreate('professor', 'web')->syncPermissions(['edu.diario.lancar', 'edu.alunos.visualizar']);
        // Nutricionista (RT do PNAE) e gestor do transporte atuam em toda a rede
        Role::findOrCreate('nutricionista', 'web')->syncPermissions(['edu.alimentacao.gerenciar', 'edu.alimentacao.registrar', 'edu.alunos.visualizar', 'edu.rede.todas']);
        Role::findOrCreate('gestor_transporte', 'web')->syncPermissions(['edu.transporte.gerenciar', 'edu.alunos.visualizar', 'edu.rede.todas']);

        $this->estruturaCurricular();
    }

    private function estruturaCurricular(): void
    {
        if (Serie::exists()) {
            return;
        }

        $componentes = collect([
            ['Língua Portuguesa', 'LP', 'linguagens'], ['Arte', 'ART', 'linguagens'], ['Educação Física', 'EF', 'linguagens'],
            ['Língua Inglesa', 'ING', 'linguagens'], ['Matemática', 'MAT', 'matematica'], ['Ciências', 'CIE', 'ciencias_natureza'],
            ['Geografia', 'GEO', 'ciencias_humanas'], ['História', 'HIS', 'ciencias_humanas'], ['Ensino Religioso', 'ER', 'ensino_religioso'],
        ])->mapWithKeys(fn ($c) => [$c[1] => Componente::create(['nome' => $c[0], 'sigla' => $c[1], 'area' => $c[2]])]);

        $series = [
            ['Berçário', 'creche', 0, true], ['Maternal', 'creche', 2, true],
            ['Pré I', 'pre_escola', 4, true], ['Pré II', 'pre_escola', 5, true],
        ];
        foreach (range(1, 9) as $n) {
            $series[] = ["{$n}º ano", $n <= 5 ? 'fundamental_iniciais' : 'fundamental_finais', $n + 5, false];
        }

        foreach ($series as $ordem => [$nome, $etapa, $idade, $conceitual]) {
            $serie = Serie::create(['nome' => $nome, 'etapa' => $etapa, 'ordem' => $ordem + 1, 'idade_referencia' => $idade, 'avaliacao_conceitual' => $conceitual]);

            if (! $conceitual) {
                $siglas = ['LP', 'ART', 'EF', 'MAT', 'CIE', 'GEO', 'HIS', 'ER'];
                if ($etapa === 'fundamental_finais') {
                    $siglas[] = 'ING';
                }
                $serie->componentes()->attach($componentes->only($siglas)->pluck('id'));
            }
        }
    }
}
