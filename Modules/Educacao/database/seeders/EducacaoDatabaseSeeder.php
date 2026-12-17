<?php

namespace Modules\Educacao\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Educacao\Models\Componente;
use Modules\Educacao\Models\Serie;

/** Roda no schema de cada órgão: estrutura curricular padrão (BNCC). Permissões e perfis vêm de config/modulos.php. */
class EducacaoDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->estruturaCurricular();
    }

    private function estruturaCurricular(): void
    {
        if (Serie::exists()) {
            return;
        }

        $disciplinas = ['LP' => 'lingua_portuguesa', 'ART' => 'arte', 'EF' => 'educacao_fisica', 'ING' => 'lingua_inglesa', 'MAT' => 'matematica',
            'CIE' => 'ciencias', 'GEO' => 'geografia', 'HIS' => 'historia', 'ER' => 'ensino_religioso'];
        $componentes = collect([
            ['Língua Portuguesa', 'LP', 'linguagens'], ['Arte', 'ART', 'linguagens'], ['Educação Física', 'EF', 'linguagens'],
            ['Língua Inglesa', 'ING', 'linguagens'], ['Matemática', 'MAT', 'matematica'], ['Ciências', 'CIE', 'ciencias_natureza'],
            ['Geografia', 'GEO', 'ciencias_humanas'], ['História', 'HIS', 'ciencias_humanas'], ['Ensino Religioso', 'ER', 'ensino_religioso'],
        ])->mapWithKeys(fn ($c) => [$c[1] => Componente::create(['nome' => $c[0], 'sigla' => $c[1], 'area' => $c[2], 'disciplina_censo' => $disciplinas[$c[1]]])]);

        $series = [
            ['Berçário', 'creche', 0, true, 'creche'], ['Maternal', 'creche', 2, true, 'creche'],
            ['Pré I', 'pre_escola', 4, true, 'pre_escola'], ['Pré II', 'pre_escola', 5, true, 'pre_escola'],
        ];
        foreach (range(1, 9) as $n) {
            $series[] = ["{$n}º ano", $n <= 5 ? 'fundamental_iniciais' : 'fundamental_finais', $n + 5, false, "ef_{$n}"];
        }

        foreach ($series as $ordem => [$nome, $etapa, $idade, $conceitual, $etapaCenso]) {
            $serie = Serie::create(['nome' => $nome, 'etapa' => $etapa, 'ordem' => $ordem + 1, 'idade_referencia' => $idade,
                'avaliacao_conceitual' => $conceitual, 'etapa_censo' => $etapaCenso]);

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
