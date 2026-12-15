<?php

namespace Tests\Feature;

use App\Enums\PermissaoDocumentacao as P;
use App\Models\Documento;
use App\Models\Usuario;
use App\Models\VersaoDocumento;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutorizacaoDaDocumentacaoTest extends TestCase
{
    use RefreshDatabase;

    private function usuarioCom(array $permissoes): Usuario
    {
        $usuario = Usuario::factory()->create();
        $usuario->definirPermissoes(array_map(fn (P $permissao) => $permissao->value, $permissoes));

        return $usuario->fresh();
    }

    private function documento(Usuario $autor, string $status = 'rascunho', array $atributos = []): Documento
    {
        $documento = new Documento(['titulo' => 'Documento', 'tipo' => 'documentacao_tecnica', 'visibilidade' => 'todos']);
        $documento->forceFill(['autor_id' => $autor->id, 'status' => $status, ...$atributos])->save();

        return $documento;
    }

    private function publicadoComRascunhoNovo(Usuario $autor): Documento
    {
        $documento = $this->documento($autor, 'rascunho', [
            'titulo' => 'Titulo do rascunho',
            'conteudo_html' => '<p>TEXTO-DO-RASCUNHO</p>', 'conteudo_texto' => 'TEXTO-DO-RASCUNHO',
        ]);
        $versao = VersaoDocumento::create([
            'documento_id' => $documento->id, 'numero' => 1, 'titulo' => 'Titulo publicado',
            'conteudo_html' => '<p>TEXTO-PUBLICADO</p>', 'conteudo_texto' => 'TEXTO-PUBLICADO', 'usuario_id' => $autor->id,
        ]);
        $documento->forceFill(['versao_publicada_id' => $versao->id])->save();

        return $documento->fresh();
    }

    public function test_leitor_que_duplica_recebe_a_versao_publicada_e_nao_o_rascunho(): void
    {
        $documento = $this->publicadoComRascunhoNovo(Usuario::factory()->create());
        $leitor = $this->usuarioCom([P::VisualizarDocumentos, P::CriarDocumentos]);

        $this->actingAs($leitor)->postJson(route('documentacao.documentos.duplicar', $documento))->assertOk();

        $copia = Documento::query()->where('autor_id', $leitor->id)->sole();
        $this->assertSame('Cópia de Titulo publicado', $copia->titulo);
        $this->assertStringContainsString('TEXTO-PUBLICADO', $copia->conteudo_html);
        $this->assertStringNotContainsString('TEXTO-DO-RASCUNHO', $copia->conteudo_html.$copia->conteudo_texto);
    }

    public function test_editor_que_duplica_recebe_o_rascunho(): void
    {
        $documento = $this->publicadoComRascunhoNovo(Usuario::factory()->create());
        $editor = $this->usuarioCom([P::VisualizarDocumentos, P::CriarDocumentos, P::EditarDocumentos]);

        $this->actingAs($editor)->postJson(route('documentacao.documentos.duplicar', $documento))->assertOk();

        $copia = Documento::query()->where('autor_id', $editor->id)->sole();
        $this->assertStringContainsString('TEXTO-DO-RASCUNHO', $copia->conteudo_html);
    }

    public function test_editor_nao_pode_se_tornar_responsavel_de_documento_alheio(): void
    {
        $autor = Usuario::factory()->create();
        $editor = $this->usuarioCom([P::VisualizarDocumentos, P::EditarDocumentos]);
        $documento = $this->documento($autor, 'em_revisao');

        $this->actingAs($editor)->putJson(route('documentacao.documentos.update', $documento), [
            'titulo' => 'Documento', 'tipo' => 'documentacao_tecnica', 'visibilidade' => 'todos', 'responsavel_id' => $editor->id,
        ])->assertJsonValidationErrors('responsavel_id');

        $this->assertNull($documento->fresh()->responsavel_id);
        $this->actingAs($editor)->patchJson(route('documentacao.documentos.decisao', $documento), ['decisao' => 'aprovar_revisao'])->assertForbidden();
    }

    public function test_editor_pode_salvar_propriedades_sem_mexer_no_responsavel(): void
    {
        $autor = Usuario::factory()->create();
        $editor = $this->usuarioCom([P::VisualizarDocumentos, P::EditarDocumentos]);
        $documento = $this->documento($autor, 'rascunho', ['responsavel_id' => $autor->id]);

        // Campo desabilitado no formulário: não é enviado e o responsável é mantido.
        $this->actingAs($editor)->putJson(route('documentacao.documentos.update', $documento), [
            'titulo' => 'Novo título', 'tipo' => 'documentacao_tecnica', 'visibilidade' => 'todos',
        ])->assertOk();

        $this->assertSame($autor->id, $documento->fresh()->responsavel_id);
        $this->assertSame('Novo título', $documento->fresh()->titulo);
    }

    public function test_autor_e_aprovador_podem_trocar_o_responsavel(): void
    {
        $autor = $this->usuarioCom([P::VisualizarDocumentos, P::CriarDocumentos]);
        $aprovador = $this->usuarioCom([P::VisualizarDocumentos, P::AprovarDocumentos, P::EditarDocumentos]);
        $outro = Usuario::factory()->create();
        $documento = $this->documento($autor);

        $dados = ['titulo' => 'Documento', 'tipo' => 'documentacao_tecnica', 'visibilidade' => 'todos'];
        $this->actingAs($autor)->putJson(route('documentacao.documentos.update', $documento), [...$dados, 'responsavel_id' => $outro->id])->assertOk();
        $this->actingAs($aprovador)->putJson(route('documentacao.documentos.update', $documento), [...$dados, 'responsavel_id' => $aprovador->id])->assertOk();

        $this->assertSame($aprovador->id, $documento->fresh()->responsavel_id);
    }

    public function test_sem_autoaprovacao_o_autor_nao_revisa_o_proprio_documento(): void
    {
        config(['taskflow.documentacao.fluxo.autor_pode_aprovar' => false]);
        $autor = $this->usuarioCom([P::VisualizarDocumentos, P::CriarDocumentos, P::EditarDocumentos]);
        $documento = $this->documento($autor, 'em_revisao', ['responsavel_id' => $autor->id]);

        $this->actingAs($autor)->patchJson(route('documentacao.documentos.decisao', $documento), ['decisao' => 'aprovar_revisao'])->assertForbidden();
    }

    public function test_responsavel_revisa_documento_de_outro_autor(): void
    {
        $responsavel = $this->usuarioCom([P::VisualizarDocumentos]);
        $documento = $this->documento(Usuario::factory()->create(), 'em_revisao', ['responsavel_id' => $responsavel->id]);

        $this->actingAs($responsavel)->patchJson(route('documentacao.documentos.decisao', $documento), ['decisao' => 'aprovar_revisao'])->assertOk();
        $this->assertSame('aguardando_aprovacao', $documento->fresh()->status->value);
    }
}
