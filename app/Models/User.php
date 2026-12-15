<?php

namespace App\Models;

use App\Rules\Cpf;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;
use Spatie\Permission\Traits\HasRoles;

/**
 * Usuário. A mesma classe serve aos dois contextos:
 *  - central (schema public): administradores da plataforma → painel "admin";
 *  - órgão (schema tenant_<id>): servidores do órgão → painel "app".
 * O isolamento vem da conexão/search_path trocada pelo stancl/tenancy.
 */
class User extends Authenticatable implements Auditable, FilamentUser, HasName
{
    /** @use HasFactory<UserFactory> */
    use AuditableTrait, HasFactory, HasRoles, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'cpf', 'matricula', 'cargo', 'unidade_id', 'ativo',
    ];

    protected $hidden = ['password', 'remember_token'];

    /** Nunca registrar senha/token na trilha de auditoria. */
    protected $auditExclude = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'ultimo_acesso_em' => 'datetime',
            'password' => 'hashed',
            'ativo' => 'boolean',
        ];
    }

    protected function cpf(): Attribute
    {
        return Attribute::set(fn (?string $valor) => Cpf::formatar($valor));
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return match ($panel->getId()) {
            'admin' => ! tenancy()->initialized,
            'app' => tenancy()->initialized && $this->ativo !== false && (tenant('ativo') ?? true),
            default => false,
        };
    }

    public function getFilamentName(): string
    {
        return $this->name;
    }

    public function unidade(): BelongsTo
    {
        return $this->belongsTo(Unidade::class);
    }

    public function unidades(): BelongsToMany
    {
        return $this->belongsToMany(Unidade::class);
    }
}
