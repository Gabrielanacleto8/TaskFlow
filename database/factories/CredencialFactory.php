<?php

namespace Database\Factories;

use App\Enums\TipoCredencial;
use App\Models\Credencial;
use App\Models\Empresa;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Credencial>
 */
class CredencialFactory extends Factory
{
    public function definition(): array
    {
        return [
            'titulo' => 'Painel '.fake()->unique()->word(),
            'tipo' => TipoCredencial::Sistema,
            'endereco' => 'https://'.fake()->domainName(),
            'usuario' => fake()->userName(),
            'senha' => fake()->password(16),
            'anotacoes' => null,
            'empresa_id' => null,
            'dono_id' => Usuario::factory(),
            'senha_alterada_em' => now(),
        ];
    }

    public function daEmpresa(?Empresa $empresa = null): static
    {
        return $this->state(fn () => ['empresa_id' => $empresa?->id ?? Empresa::factory()]);
    }

    public function de(Usuario $usuario): static
    {
        return $this->state(fn () => ['dono_id' => $usuario->id]);
    }
}
