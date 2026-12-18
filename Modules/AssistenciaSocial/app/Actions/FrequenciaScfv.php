<?php

namespace Modules\AssistenciaSocial\Actions;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\AssistenciaSocial\Models\EncontroScfv;
use Modules\AssistenciaSocial\Models\GrupoScfv;
use Modules\AssistenciaSocial\Models\InscricaoScfv;

/** Registro dos encontros do SCFV e da chamada dos participantes. */
class FrequenciaScfv
{
    /**
     * Grava (ou corrige) o encontro da data e a presença de cada participante ativo nela.
     *
     * @param  array{data: string, tema: string, registro?: ?string}  $dados
     * @param  array<int|string>  $presentes  IDs das inscrições presentes; as demais ficam como falta
     */
    public function registrar(GrupoScfv $grupo, array $dados, array $presentes, ?EncontroScfv $encontro = null): EncontroScfv
    {
        $data = Carbon::parse($dados['data'])->startOfDay();
        if ($data->isFuture()) {
            throw ValidationException::withMessages(['data' => 'Não é possível registrar encontro em data futura.']);
        }
        if (EncontroScfv::where('grupo_id', $grupo->id)->whereDate('data', $data)->when($encontro, fn ($q) => $q->whereKeyNot($encontro->id))->exists()) {
            throw ValidationException::withMessages(['data' => 'Já existe encontro deste grupo nesta data. Abra-o para corrigir a chamada.']);
        }

        $participantes = $grupo->participantesEm($data);
        if ($participantes->isEmpty()) {
            throw ValidationException::withMessages(['data' => 'O grupo não tinha participantes inscritos nesta data.']);
        }
        $presentes = array_map('intval', $presentes);

        return DB::transaction(function () use ($grupo, $dados, $data, $participantes, $presentes, $encontro) {
            $encontro ??= new EncontroScfv(['grupo_id' => $grupo->id]);
            $encontro->fill(['data' => $data->toDateString(), 'tema' => $dados['tema'], 'registro' => $dados['registro'] ?? null])->save();

            $encontro->presencas()->delete();
            $encontro->presencas()->createMany($participantes->map(fn (InscricaoScfv $i) => [
                'inscricao_id' => $i->id, 'presente' => in_array($i->id, $presentes, true),
            ])->all());

            return $encontro;
        });
    }
}
