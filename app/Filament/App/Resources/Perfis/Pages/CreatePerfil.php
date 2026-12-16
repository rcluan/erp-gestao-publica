<?php

namespace App\Filament\App\Resources\Perfis\Pages;

use App\Filament\App\Resources\Perfis\PerfilResource;
use App\Models\Perfil;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreatePerfil extends CreateRecord
{
    protected static string $resource = PerfilResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data) {
            $perfil = Perfil::create([
                'name' => PerfilResource::nomeTecnicoUnico($data['rotulo']), 'guard_name' => 'web',
                'rotulo' => $data['rotulo'], 'descricao' => $data['descricao'] ?? null,
            ]);
            PerfilResource::salvarPermissoes($perfil, $data['grupos'] ?? []);

            return $perfil;
        });
    }
}
