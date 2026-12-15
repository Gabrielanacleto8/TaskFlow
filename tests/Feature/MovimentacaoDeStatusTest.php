<?php

namespace Tests\Feature;

use App\Enums\StatusDemanda;
use App\Models\Demanda;
use App\Models\HistoricoMovimentacao;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MovimentacaoDeStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_mover_entre_colunas_altera_status_e_registra_historico(): void
    {
        $usuario = $this->autenticarComoUsuario();
        $demanda = Demanda::factory()->create();

        $this->patchJson(route('demandas.alterar-status', $demanda), ['status' => 'em_andamento'])
            ->assertOk()
            ->assertJsonPath('status', 'em_andamento')
            ->assertJsonStructure(['message', 'status', 'cartao']);

        $this->assertSame(StatusDemanda::EmAndamento, $demanda->fresh()->status);
        $this->assertDatabaseHas('historico_movimentacoes', [
            'demanda_id' => $demanda->id,
            'status_anterior' => 'a_fazer',
            'status_novo' => 'em_andamento',
            'usuario_id' => $usuario->id,
        ]);
    }

    public function test_mover_para_o_mesmo_status_nao_gera_historico(): void
    {
        $this->autenticarComoUsuario();
        $demanda = Demanda::factory()->create();

        $this->patchJson(route('demandas.alterar-status', $demanda), ['status' => 'a_fazer'])->assertOk();

        $this->assertDatabaseCount('historico_movimentacoes', 0);
    }

    public function test_status_invalido_e_rejeitado(): void
    {
        $this->autenticarComoUsuario();
        $demanda = Demanda::factory()->create();

        $this->patchJson(route('demandas.alterar-status', $demanda), ['status' => 'arquivada'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_concluir_registra_data_de_conclusao(): void
    {
        $this->autenticarComoUsuario();
        $demanda = Demanda::factory()->comStatus(StatusDemanda::EmRevisao)->create();

        $this->patchJson(route('demandas.concluir', $demanda))->assertOk();

        $demanda->refresh();
        $this->assertSame(StatusDemanda::Concluida, $demanda->status);
        $this->assertNotNull($demanda->concluida_em);
    }

    public function test_arrastar_para_concluida_tambem_registra_data_de_conclusao(): void
    {
        $this->autenticarComoUsuario();
        $demanda = Demanda::factory()->create();

        $this->patchJson(route('demandas.alterar-status', $demanda), ['status' => 'concluida'])->assertOk();

        $this->assertNotNull($demanda->fresh()->concluida_em);
    }

    public function test_reabrir_limpa_data_de_conclusao_e_preserva_historico(): void
    {
        $this->autenticarComoUsuario();
        $demanda = Demanda::factory()->create();

        $this->patchJson(route('demandas.concluir', $demanda))->assertOk();
        $this->patchJson(route('demandas.reabrir', $demanda))->assertOk();

        $demanda->refresh();
        $this->assertSame(StatusDemanda::statusDeReabertura(), $demanda->status);
        $this->assertNull($demanda->concluida_em);

        $movimentacoes = HistoricoMovimentacao::where('demanda_id', $demanda->id)->orderBy('id')->get();
        $this->assertCount(2, $movimentacoes);
        $this->assertSame(StatusDemanda::Concluida, $movimentacoes[0]->status_novo);
        $this->assertSame(StatusDemanda::Concluida, $movimentacoes[1]->status_anterior);
    }

    public function test_arrastar_para_fora_de_concluida_limpa_data_de_conclusao(): void
    {
        $this->autenticarComoUsuario();
        $demanda = Demanda::factory()->concluida()->create();

        $this->patchJson(route('demandas.alterar-status', $demanda), ['status' => 'em_andamento'])->assertOk();

        $this->assertNull($demanda->fresh()->concluida_em);
    }

    public function test_nao_conclui_demanda_ja_concluida(): void
    {
        $this->autenticarComoUsuario();
        $demanda = Demanda::factory()->concluida()->create();

        $this->patchJson(route('demandas.concluir', $demanda))
            ->assertUnprocessable()
            ->assertJson(['message' => 'Esta demanda já está concluída.']);
    }

    public function test_nao_reabre_demanda_que_nao_esta_concluida(): void
    {
        $this->autenticarComoUsuario();
        $demanda = Demanda::factory()->comStatus(StatusDemanda::EmAndamento)->create();

        $this->patchJson(route('demandas.reabrir', $demanda))
            ->assertUnprocessable()
            ->assertJson(['message' => 'Somente demandas concluídas podem ser reabertas.']);

        $this->assertSame(StatusDemanda::EmAndamento, $demanda->fresh()->status);
    }

    public function test_cartao_devolvido_reflete_o_novo_status(): void
    {
        $this->autenticarComoUsuario();
        $demanda = Demanda::factory()->create();

        $cartao = $this->patchJson(route('demandas.concluir', $demanda))->json('cartao');

        $this->assertStringContainsString('data-status="concluida"', $cartao);
        // Finalizar e reabrir ficam só no modal: o cartão não traz mais esses botões.
        $this->assertStringNotContainsString(route('demandas.reabrir', $demanda), $cartao);
    }

    public function test_banco_impede_inconsistencia_entre_status_e_data_de_conclusao(): void
    {
        $demanda = Demanda::factory()->create();

        $this->expectException(QueryException::class);

        DB::table('demandas')->where('id', $demanda->id)->update(['concluida_em' => now()]);
    }
}
