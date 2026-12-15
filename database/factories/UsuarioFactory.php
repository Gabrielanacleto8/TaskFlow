<?php

namespace Database\Factories;

use App\Models\Empresa;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<Usuario>
 */
class UsuarioFactory extends Factory
{
    protected static ?string $senhaPadrao;

    public function definition(): array
    {
        return [
            'nome' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'senha' => static::$senhaPadrao ??= Hash::make('senha-de-teste'),
            'ativo' => true,
            'administrador' => false,
            // Nas fábricas, o padrão é ver tudo; use comAcessoSomenteA() para testar a restrição.
            'acessa_todas_as_empresas' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function administrador(): static
    {
        return $this->state(fn () => ['administrador' => true]);
    }

    /**
     * Usuário que só acessa as empresas informadas.
     *
     * @param  iterable<int, Empresa>  $empresas
     */
    public function comAcessoSomenteA(iterable $empresas): static
    {
        return $this->state(fn () => ['acessa_todas_as_empresas' => false])
            ->afterCreating(fn ($usuario) => $usuario->empresas()->sync(collect($empresas)->pluck('id')->all()));
    }

    public function inativo(): static
    {
        return $this->state(fn () => ['ativo' => false]);
    }
}
