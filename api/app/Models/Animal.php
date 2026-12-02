<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Animal atendido pela clínica.
 *
 * - Casts: data_nascimento vira objeto de data (Carbon) e sai no JSON como "2022-05-10";
 *   peso sai sempre com 2 casas decimais.
 * - $appends: "idade" é calculada a partir da data de nascimento.
 */
#[Fillable(['tutor_id', 'nome', 'especie', 'raca', 'data_nascimento', 'peso'])]
class Animal extends Model
{
    protected $table = 'animais';

    protected $appends = ['idade'];

    protected function casts(): array
    {
        return [
            'data_nascimento' => 'date:Y-m-d',
            'peso' => 'decimal:2',
        ];
    }

    /** O animal pertence a um tutor. */
    public function tutor(): BelongsTo
    {
        return $this->belongsTo(Tutor::class);
    }

    /** Um animal tem muitas consultas. */
    public function consultas(): HasMany
    {
        return $this->hasMany(Consulta::class);
    }

    /** Ex.: "3 anos", "1 ano", "5 meses". Null se a data de nascimento não foi informada. */
    protected function idade(): Attribute
    {
        return Attribute::get(function () {
            if (! $this->data_nascimento) {
                return null;
            }

            $diferenca = $this->data_nascimento->diff(now());

            if ($diferenca->y > 0) {
                return $diferenca->y.($diferenca->y === 1 ? ' ano' : ' anos');
            }

            return $diferenca->m.($diferenca->m === 1 ? ' mês' : ' meses');
        });
    }
}
