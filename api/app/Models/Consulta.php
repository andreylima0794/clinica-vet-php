<?php

namespace App\Models;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Consulta de um animal com um veterinário.
 *
 * - Constantes de status: evitam escrever o texto 'cancelada' solto pelo código.
 * - Cast: data_hora vira objeto de data e sai no JSON como "2027-01-15 14:00".
 */
#[Fillable(['animal_id', 'veterinario_id', 'data_hora', 'status', 'observacoes'])]
class Consulta extends Model
{
    public const STATUS_AGENDADA = 'agendada';
    public const STATUS_REALIZADA = 'realizada';
    public const STATUS_CANCELADA = 'cancelada';

    /** Mesmos valores do ENUM da coluna consultas.status */
    public const STATUS = [self::STATUS_AGENDADA, self::STATUS_REALIZADA, self::STATUS_CANCELADA];

    protected $table = 'consultas';

    /** Consulta nova começa como agendada, igual ao DEFAULT da coluna. */
    protected $attributes = ['status' => self::STATUS_AGENDADA];

    protected function casts(): array
    {
        return [
            'data_hora' => 'datetime:Y-m-d H:i',
        ];
    }

    /** A consulta pertence a um animal. */
    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }

    /**
     * Veterinário responsável. A chave estrangeira não segue o padrão "user_id",
     * por isso é informada. withTrashed(): veterinário excluído (soft delete)
     * continua aparecendo no histórico.
     */
    public function veterinario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'veterinario_id')->withTrashed();
    }

    /**
     * Verifica se o veterinário já tem outra consulta (não cancelada) no mesmo horário.
     * $ignorarId: na edição, a própria consulta não conta como conflito.
     */
    public static function horarioOcupado(int $veterinarioId, DateTimeInterface $dataHora, ?int $ignorarId = null): bool
    {
        return static::where('veterinario_id', $veterinarioId)
            ->where('data_hora', $dataHora->format('Y-m-d H:i:s'))
            ->where('status', '!=', self::STATUS_CANCELADA)
            ->when($ignorarId, fn ($q) => $q->where('id', '!=', $ignorarId))
            ->exists();
    }
}
