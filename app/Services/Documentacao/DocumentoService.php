<?php

namespace App\Services\Documentacao;

use App\Enums\AcaoDocumento;
use App\Enums\StatusDocumento;
use App\Enums\VisibilidadeDocumento;
use App\Exceptions\RegraDeNegocioException;
use App\Models\Demanda;
use App\Models\Documento;
use App\Models\ModeloDocumento;
use App\Models\TagDocumento;
use App\Models\Usuario;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Regras de criação, edição, rascunho, cópia, arquivamento e exclusão de documentos.
 * O fluxo de aprovação e as versões ficam no FluxoDeAprovacaoService.
 */
class DocumentoService
{
    public function __construct(
        private readonly SanitizadorDeConteudo $sanitizador,
        private readonly AnexoDocumentoService $anexos,
        private readonly HistoricoDeDocumentoService $historico,
    ) {}

    /**
     * Cria um rascunho, opcionalmente a partir de um modelo (estrutura inicial do editor)
     * e/ou de uma demanda (que já fica vinculada).
     *
     * @param  array<string, mixed>  $dados  propriedades validadas (DocumentoRequest)
     */
    public function criar(array $dados, Usuario $autor, ?ModeloDocumento $modelo = null, ?Demanda $demanda = null): Documento
    {
        return DB::transaction(function () use ($dados, $autor, $modelo, $demanda) {
            $documento = new Documento(Arr::except($dados, ['tags', 'usuarios_compartilhados']));
            $documento->autor_id = $autor->id;
            $documento->status = StatusDocumento::Rascunho;
            $documento->visibilidade ??= VisibilidadeDocumento::Todos;

            if ($modelo !== null) {
                $documento->conteudo = $modelo->conteudo;
                $this->preencherConteudoDerivado($documento, $modelo->conteudo_html);
            }

            $documento->save();
            $this->sincronizarRelacionamentos($documento, $dados);

            if ($demanda !== null) {
                $documento->demandas()->attach($demanda->id, ['usuario_id' => $autor->id]);
            }

            $this->historico->registrar($documento, $autor, AcaoDocumento::Criado, null, StatusDocumento::Rascunho,
                $modelo ? 'A partir do modelo "'.$modelo->nome.'".' : null);

            return $documento;
        });
    }

    /**
     * Atualiza as propriedades (título, tipo, categoria, visibilidade, revisão, tags...).
     *
     * @param  array<string, mixed>  $dados
     */
    public function atualizarPropriedades(Documento $documento, array $dados): Documento
    {
        return DB::transaction(function () use ($documento, $dados) {
            $documento->fill(Arr::except($dados, ['tags', 'usuarios_compartilhados']));

            // Sem data definida à mão, a próxima revisão segue a frequência a partir da última revisão.
            if ($documento->isDirty('frequencia_revisao_em_dias') && ! array_key_exists('proxima_revisao_em', $dados)) {
                $documento->proxima_revisao_em = $this->calcularProximaRevisao($documento);
            }

            $documento->save();
            $this->sincronizarRelacionamentos($documento, $dados);

            return $documento;
        });
    }

    /**
     * Grava o conteúdo do editor (salvamento automático). A revisão informada pelo editor
     * precisa ser a atual: assim um rascunho desatualizado nunca sobrescreve um mais novo.
     *
     * Editar um documento publicado não altera a versão publicada: o rascunho volta a "Rascunho"
     * e as mudanças só chegam aos leitores depois de passarem pelo fluxo de publicação.
     *
     * @param  array<string, mixed>|null  $conteudo  JSON do editor
     */
    public function salvarRascunho(Documento $documento, ?array $conteudo, ?string $html, int $revisaoDoEditor, ?string $titulo = null): Documento
    {
        return DB::transaction(function () use ($documento, $conteudo, $html, $revisaoDoEditor, $titulo) {
            $atual = Documento::query()->lockForUpdate()->findOrFail($documento->id);

            if (! $atual->status->permiteEdicao()) {
                throw new RegraDeNegocioException('Este documento está "'.$atual->status->rotulo().'" e não pode ser editado agora.');
            }

            if ($atual->revisao_do_rascunho !== $revisaoDoEditor) {
                throw new RegraDeNegocioException('Este documento foi alterado em outra janela ou por outra pessoa. Recarregue a página para continuar com a versão mais recente.', 409);
            }

            $atual->conteudo = $conteudo;
            $this->preencherConteudoDerivado($atual, $html);
            if ($titulo !== null && trim($titulo) !== '') {
                $atual->titulo = Str::limit(trim($titulo), 200, '');
            }
            $atual->revisao_do_rascunho++;

            if (in_array($atual->status, [StatusDocumento::Publicado, StatusDocumento::Rejeitado], true)) {
                $atual->status = StatusDocumento::Rascunho;
            }

            $atual->save();

            return $atual;
        });
    }

    /**
     * Cria uma cópia em rascunho (conteúdo, propriedades e tags; sem versões, histórico nem anexos).
     */
    public function duplicar(Documento $original, Usuario $autor): Documento
    {
        return DB::transaction(function () use ($original, $autor) {
            $copia = $original->replicate(['status', 'status_antes_do_arquivamento', 'versao_publicada_id', 'publicado_em', 'arquivado_em', 'ultima_revisao_em', 'proxima_revisao_em', 'revisao_do_rascunho']);
            // Quem não acompanha o rascunho só pode copiar o que já foi publicado.
            if (! $original->rascunhoVisivelPara($autor)) {
                $publicada = $original->versaoPublicada()->firstOrFail();
                $copia->forceFill($publicada->only(['titulo', 'resumo', 'conteudo', 'conteudo_html', 'conteudo_texto']));
            }

            $copia->titulo = Str::limit('Cópia de '.$copia->titulo, 200, '');
            $copia->autor_id = $autor->id;
            $copia->status = StatusDocumento::Rascunho;
            $copia->revisao_do_rascunho = 0;
            $copia->save();

            $copia->tags()->sync($original->tags()->pluck('tags_documentos.id'));
            $copia->usuariosCompartilhados()->sync($original->usuariosCompartilhados()->pluck('usuarios.id'));

            $this->historico->registrar($copia, $autor, AcaoDocumento::Duplicado, null, StatusDocumento::Rascunho, 'Cópia do documento #'.$original->id.'.');

            return $copia;
        });
    }

    public function arquivar(Documento $documento, Usuario $usuario, ?string $observacao = null): Documento
    {
        return DB::transaction(function () use ($documento, $usuario, $observacao) {
            $atual = Documento::query()->lockForUpdate()->findOrFail($documento->id);

            if ($atual->estaArquivado()) {
                throw new RegraDeNegocioException('O documento já está arquivado.');
            }

            $anterior = $atual->status;
            $atual->status_antes_do_arquivamento = $anterior;
            $atual->status = StatusDocumento::Arquivado;
            $atual->arquivado_em = now();
            $atual->save();

            $this->historico->registrar($atual, $usuario, AcaoDocumento::Arquivado, $anterior, StatusDocumento::Arquivado, $observacao);

            return $atual;
        });
    }

    /**
     * Restaura o documento ao status que tinha antes do arquivamento.
     */
    public function restaurar(Documento $documento, Usuario $usuario): Documento
    {
        return DB::transaction(function () use ($documento, $usuario) {
            $atual = Documento::query()->lockForUpdate()->findOrFail($documento->id);

            if (! $atual->estaArquivado()) {
                throw new RegraDeNegocioException('O documento não está arquivado.');
            }

            $novoStatus = $atual->status_antes_do_arquivamento ?? ($atual->foiPublicado() ? StatusDocumento::Publicado : StatusDocumento::Rascunho);
            $atual->status = $novoStatus;
            $atual->status_antes_do_arquivamento = null;
            $atual->arquivado_em = null;
            $atual->save();

            $this->historico->registrar($atual, $usuario, AcaoDocumento::Restaurado, StatusDocumento::Arquivado, $novoStatus);

            return $atual;
        });
    }

    /**
     * Exclui o documento, suas versões, histórico e anexos (arquivos inclusive).
     * A autorização (publicados exigem a permissão de exclusão) é feita na DocumentoPolicy.
     */
    public function excluir(Documento $documento): void
    {
        DB::transaction(function () use ($documento) {
            $documento->forceFill(['versao_publicada_id' => null])->save();
            $this->anexos->excluirArquivosDoDocumento($documento);
            $documento->delete();
        });
    }

    /**
     * Marca ou desmarca o documento como favorito do usuário. Devolve o novo estado.
     */
    public function alternarFavorito(Documento $documento, Usuario $usuario): bool
    {
        $resultado = $documento->favoritadoPor()->toggle($usuario->id);

        return $resultado['attached'] !== [];
    }

    public function calcularProximaRevisao(Documento $documento): ?\Illuminate\Support\Carbon
    {
        if (! $documento->frequencia_revisao_em_dias) {
            return null;
        }

        return ($documento->ultima_revisao_em ?? today())->copy()->addDays($documento->frequencia_revisao_em_dias);
    }

    /**
     * HTML higienizado e texto de pesquisa, sempre derivados no servidor.
     */
    private function preencherConteudoDerivado(Documento $documento, ?string $html): void
    {
        $documento->conteudo_html = $this->sanitizador->higienizar($html);
        $documento->conteudo_texto = $this->sanitizador->extrairTexto($documento->conteudo_html);
    }

    /**
     * Tags (criadas sob demanda, sem duplicar nomes) e usuários com quem o documento é compartilhado.
     *
     * @param  array<string, mixed>  $dados
     */
    private function sincronizarRelacionamentos(Documento $documento, array $dados): void
    {
        if (array_key_exists('tags', $dados)) {
            $ids = collect($dados['tags'])
                ->map(fn (string $nome) => mb_strtolower(trim($nome)))
                ->filter()
                ->unique()
                ->map(fn (string $nome) => TagDocumento::query()->firstOrCreate(['nome' => Str::limit($nome, 50, '')])->id);

            $documento->tags()->sync($ids->all());
        }

        if (array_key_exists('usuarios_compartilhados', $dados)) {
            $usuarios = $documento->visibilidade === VisibilidadeDocumento::Usuarios ? $dados['usuarios_compartilhados'] : [];
            $documento->usuariosCompartilhados()->sync($usuarios);
        }
    }
}
