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
