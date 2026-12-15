<?php

namespace Database\Factories;

use App\Enums\PrioridadeDemanda;
use App\Enums\StatusDemanda;
use App\Enums\TipoDemanda;
use App\Models\Demanda;
use App\Models\Empresa;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Os status são atribuídos diretamente (sem histórico) apenas para montar cenários
 * de teste e demonstração; na aplicação, a movimentação passa pelo DemandaService.
 *
 * @extends Factory<Demanda>
 */
class DemandaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'titulo' => fake()->sentence(5),
            'descricao' => fake()->paragraph(),
            'tipo' => fake()->randomElement(TipoDemanda::cases()),
            'modulo' => fake()->randomElement(['Financeiro', 'Estoque', 'Vendas', 'Fiscal', 'Cadastros']),
            'solicitante' => fake()->name(),
            'empresa_id' => Empresa::factory(),
            'responsavel_id' => Usuario::factory(),
            'status' => StatusDemanda::AFazer,
            'prioridade' => fake()->randomElement(PrioridadeDemanda::cases()),
            'prazo' => fake()->dateTimeBetween('+1 day', '+30 days'),
            'concluida_em' => null,
        ];
    }

    public function comStatus(StatusDemanda $status): static
    {
        return $this->state(fn () => [
            'status' => $status,
            'concluida_em' => $status->estaConcluida() ? now() : null,
        ]);
    }

    public function concluida(): static
    {
        return $this->comStatus(StatusDemanda::Concluida);
    }

    public function atrasada(): static
    {
        return $this->state(fn () => ['prazo' => today()->subDays(3)]);
    }

    public function noPrazo(): static
    {
        return $this->state(fn () => ['prazo' => today()->addDays(10)]);
    }
}
