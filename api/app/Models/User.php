<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Usuário do sistema (admin, atendente ou veterinário).
 *
 * - Fillable: só estes campos podem vir da requisição (evita mass assignment).
 * - Hidden: a senha e o remember_token nunca aparecem no JSON.
 * - Cast "hashed": a senha é gravada com hash automaticamente.
 * - SoftDeletes: o DELETE marca deleted_at em vez de apagar a linha,
 *   preservando o histórico de consultas do veterinário.
 */
#[Fillable(['name', 'email', 'password', 'perfil', 'ativo'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    public const PERFIL_ADMIN = 'admin';
    public const PERFIL_ATENDENTE = 'atendente';
    public const PERFIL_VETERINARIO = 'veterinario';

    public const PERFIS = [
        self::PERFIL_ADMIN,
        self::PERFIL_ATENDENTE,
        self::PERFIL_VETERINARIO,
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'ativo' => 'boolean',
        ];
    }

    /**
     * Consultas em que o usuário atua como veterinário.
     * (O model Consulta é criado na frente do Davi.)
     */
    public function consultas(): HasMany
    {
        return $this->hasMany(Consulta::class, 'veterinario_id');
    }

    public function temPerfil(string ...$perfis): bool
    {
        return in_array($this->perfil, $perfis, true);
    }
}
