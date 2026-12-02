<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Tutor (dono) dos animais.
 *
 * - $table: o Laravel deduziria "tutors" (plural em inglês), então o nome é informado.
 * - Fillable: só estes campos podem vir da requisição (evita mass assignment).
 * - $appends: "cpf_formatado" é calculado e aparece no JSON junto com os campos do banco.
 */
#[Fillable(['nome', 'cpf', 'telefone', 'cep', 'logradouro', 'numero', 'complemento', 'bairro', 'cidade', 'estado'])]
class Tutor extends Model
{
    protected $table = 'tutores';

    protected $appends = ['cpf_formatado'];

    /** Um tutor tem muitos animais. */
    public function animais(): HasMany
    {
        return $this->hasMany(Animal::class);
    }

    /** Ex.: 52998224725 → 529.982.247-25 */
    protected function cpfFormatado(): Attribute
    {
        return Attribute::get(
            fn () => preg_replace('/^(\d{3})(\d{3})(\d{3})(\d{2})$/', '$1.$2.$3-$4', (string) $this->cpf)
        );
    }
}
