<?php

namespace Tests\Feature;

use App\Models\Demanda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemandaAtrasadaTest extends TestCase
{
    use RefreshDatabase;

    public function test_demanda_aberta_com_prazo_vencido_esta_atrasada(): void
    {
        $demanda = Demanda::factory()->atrasada()->create();

        $this->assertTrue($demanda->estaAtrasada());
        $this->assertTrue(Demanda::atrasadas()->whereKey($demanda->id)->exists());
    }

    public function test_demanda_concluida_nunca_esta_atrasada(): void
    {
        $demanda = Demanda::factory()->atrasada()->concluida()->create();

        $this->assertFalse($demanda->estaAtrasada());
        $this->assertFalse(Demanda::atrasadas()->whereKey($demanda->id)->exists());
    }

    public function test_demanda_com_prazo_hoje_ainda_nao_esta_atrasada(): void
    {
        $demanda = Demanda::factory()->create(['prazo' => today()]);

        $this->assertFalse($demanda->estaAtrasada());
        $this->assertFalse(Demanda::atrasadas()->whereKey($demanda->id)->exists());
    }

    public function test_demanda_sem_prazo_nao_esta_atrasada(): void
    {
        $demanda = Demanda::factory()->create(['prazo' => null]);

        $this->assertFalse($demanda->estaAtrasada());
        $this->assertFalse(Demanda::atrasadas()->whereKey($demanda->id)->exists());
    }

    public function test_kanban_destaca_demanda_atrasada(): void
    {
        $this->autenticarComoUsuario();
        Demanda::factory()->atrasada()->create();

        $this->get(route('demandas.kanban'))->assertOk()->assertSee('Prazo vencido');
    }
}
