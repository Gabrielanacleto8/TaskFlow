<?php

namespace Tests\Feature;

use App\Enums\PrioridadeDemanda;
use App\Enums\StatusDemanda;
use App\Models\Demanda;
use App\Models\Empresa;
use App\Models\ImagemDemanda;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImagemDemandaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function dadosDaDemanda(array $substituicoes = []): array
    {
        return [
            'titulo' => 'Tela com erro',
            'empresa_id' => Empresa::factory()->create()->id,
            'responsavel_id' => Usuario::factory()->create()->id,
            'tipo' => 'correcao',
            'modulo' => 'Vendas',
            'status' => StatusDemanda::AFazer->value,
            'prioridade' => PrioridadeDemanda::Media->value,
            ...$substituicoes,
        ];
    }

    public function test_cria_demanda_com_imagens_no_disco_privado(): void
    {
        $usuario = $this->autenticarComoUsuario();

        $this->post(route('demandas.store'), $this->dadosDaDemanda([
            'imagens' => [UploadedFile::fake()->image('print.png'), UploadedFile::fake()->image('tela.jpg')],
        ]), ['Accept' => 'application/json'])->assertOk();

        $imagens = Demanda::sole()->imagens;
        $this->assertCount(2, $imagens);
        $this->assertSame('print.png', $imagens[0]->nome_original);
        $this->assertSame($usuario->id, $imagens[0]->usuario_id);
        $this->assertStringStartsWith('demandas/', $imagens[0]->caminho);
        Storage::disk('local')->assertExists($imagens->pluck('caminho')->all());
    }

    public function test_adiciona_imagens_na_edicao(): void
    {
        $this->autenticarComoUsuario();
        $demanda = Demanda::factory()->create();

        $this->post(route('demandas.update', $demanda), [
            '_method' => 'PUT',
            ...$this->dadosDaDemanda(['empresa_id' => $demanda->empresa_id, 'responsavel_id' => $demanda->responsavel_id]),
            'imagens' => [UploadedFile::fake()->image('nova.webp')],
        ], ['Accept' => 'application/json'])->assertOk();

        $this->assertSame(1, $demanda->imagens()->count());
    }

    public function test_rejeita_arquivo_que_nao_e_imagem_e_svg(): void
    {
        $this->autenticarComoUsuario();

        $this->post(route('demandas.store'), $this->dadosDaDemanda([
            'imagens' => [
                UploadedFile::fake()->create('documento.pdf', 10, 'application/pdf'),
                UploadedFile::fake()->createWithContent('desenho.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
            ],
        ]), ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['imagens.0', 'imagens.1']);

        $this->assertDatabaseCount('demandas', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_rejeita_imagem_acima_do_tamanho_maximo(): void
    {
        $this->autenticarComoUsuario();
        $tamanhoAcimaDoLimite = config('taskflow.imagens.tamanho_maximo_kb') + 1;

        $this->post(route('demandas.store'), $this->dadosDaDemanda([
            'imagens' => [UploadedFile::fake()->image('grande.png')->size($tamanhoAcimaDoLimite)],
        ]), ['Accept' => 'application/json'])->assertJsonValidationErrors('imagens.0');
    }

    public function test_respeita_o_limite_de_imagens_por_demanda(): void
    {
        config(['taskflow.imagens.limite_por_demanda' => 2]);
        $this->autenticarComoUsuario();
        $demanda = Demanda::factory()->create();
        ImagemDemanda::create([
            'demanda_id' => $demanda->id, 'caminho' => 'demandas/x.png', 'nome_original' => 'x.png',
            'tipo_mime' => 'image/png', 'tamanho_em_bytes' => 10,
        ]);

        $this->post(route('demandas.update', $demanda), [
            '_method' => 'PUT',
            ...$this->dadosDaDemanda(['empresa_id' => $demanda->empresa_id, 'responsavel_id' => $demanda->responsavel_id]),
            'imagens' => [UploadedFile::fake()->image('a.png'), UploadedFile::fake()->image('b.png')],
        ], ['Accept' => 'application/json'])->assertJsonValidationErrors('imagens');
    }

    public function test_imagem_so_e_entregue_para_usuario_autenticado_e_da_demanda_certa(): void
    {
        $usuario = Usuario::factory()->create();
        $demanda = Demanda::factory()->create();
        $outraDemanda = Demanda::factory()->create();
        Storage::disk('local')->put('demandas/'.$demanda->id.'/a.png', 'conteudo');
        $imagem = ImagemDemanda::create([
            'demanda_id' => $demanda->id, 'caminho' => 'demandas/'.$demanda->id.'/a.png', 'nome_original' => 'a.png',
            'tipo_mime' => 'image/png', 'tamanho_em_bytes' => 8,
        ]);

        $this->get(route('demandas.imagens.show', [$demanda, $imagem]))->assertRedirect(route('login'));

        $this->actingAs($usuario);
        $this->get(route('demandas.imagens.show', [$demanda, $imagem]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get(route('demandas.imagens.show', [$outraDemanda, $imagem]))->assertNotFound();
    }

    public function test_exclui_imagem_e_o_arquivo(): void
    {
        $this->autenticarComoUsuario();
        $demanda = Demanda::factory()->create();
        Storage::disk('local')->put('demandas/'.$demanda->id.'/a.png', 'conteudo');
        $imagem = ImagemDemanda::create([
            'demanda_id' => $demanda->id, 'caminho' => 'demandas/'.$demanda->id.'/a.png', 'nome_original' => 'a.png',
            'tipo_mime' => 'image/png', 'tamanho_em_bytes' => 8,
        ]);

        $this->deleteJson(route('demandas.imagens.destroy', [$demanda, $imagem]))->assertOk();

        $this->assertModelMissing($imagem);
        Storage::disk('local')->assertMissing('demandas/'.$demanda->id.'/a.png');
    }

    public function test_excluir_a_demanda_remove_as_imagens_do_disco(): void
    {
        $this->autenticarComoAdministrador();
        $demanda = Demanda::factory()->create();
        Storage::disk('local')->put('demandas/'.$demanda->id.'/a.png', 'conteudo');

        $this->deleteJson(route('demandas.destroy', $demanda))->assertOk();

        Storage::disk('local')->assertMissing('demandas/'.$demanda->id);
    }

    public function test_detalhes_e_cartao_mostram_as_imagens(): void
    {
        $this->autenticarComoUsuario();
        $demanda = Demanda::factory()->create();
        $imagem = ImagemDemanda::create([
            'demanda_id' => $demanda->id, 'caminho' => 'demandas/a.png', 'nome_original' => 'tela-quebrada.png',
            'tipo_mime' => 'image/png', 'tamanho_em_bytes' => 8,
        ]);

        $this->get(route('demandas.show', $demanda))
            ->assertOk()
            ->assertSee('tela-quebrada.png')
            ->assertSee(route('demandas.imagens.show', [$demanda, $imagem]));

        $this->get(route('demandas.kanban'))->assertOk()->assertSee('title="Imagens"', false);
    }
}
