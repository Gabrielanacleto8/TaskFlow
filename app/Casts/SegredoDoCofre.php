<?php

namespace App\Casts;

use App\Services\Cofre\CriptografiaDoCofre;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Atributo guardado criptografado com a chave do cofre (nunca em texto aberto no banco).
 *
 * @implements CastsAttributes<string|null, string|null>
 */
class SegredoDoCofre implements CastsAttributes
{
    public function get(Model $model, string $chave, mixed $valor, array $atributos): ?string
    {
        return app(CriptografiaDoCofre::class)->decifrar($valor);
    }

    public function set(Model $model, string $chave, mixed $valor, array $atributos): ?string
    {
        return app(CriptografiaDoCofre::class)->cifrar($valor === null ? null : (string) $valor);
    }
}
