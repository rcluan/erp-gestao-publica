<?php

namespace App\Filament\Admin\Resources\Tenants\Pages;

use App\Actions\CriarOrgao;
use App\Filament\Admin\Resources\Tenants\Schemas\TenantForm;
use App\Filament\Admin\Resources\Tenants\TenantResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class CreateTenant extends CreateRecord
{
    protected static string $resource = TenantResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(CriarOrgao::class)(
            Arr::except($data, ['dominio', 'modulos_licenciados', 'recursos', 'admin']),
            $data['dominio'],
            TenantForm::licencasDoFormulario($data),
            $data['admin'],
        );
    }
}
