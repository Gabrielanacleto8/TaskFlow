<?php

namespace App\Services\Documentacao;

use App\Enums\AcaoDocumento;
use App\Enums\StatusDocumento;
use App\Exceptions\RegraDeNegocioException;
use App\Models\Documento;
use App\Models\Usuario;
use App\Models\VersaoDocumento;
use Illuminate\Support\Facades\DB;

/**
 * Fluxo de publicação: Rascunho → Em revisão → Aguardando aprovação → Publicado (ou Rejeitado),
 * versões (uma por publicação, nunca sobrescritas), restauração de versões e revisão periódica.
 * Toda decisão fica registrada no histórico com usuário, data e observação.
 * Quem pode executar cada passo é decidido na DocumentoPolicy.
 */
class FluxoDeAprovacaoService
{
    public function __construct(
        private readonly HistoricoDeDocumentoService $historico,
        private readonly DocumentoService $documentos,
    ) {}

    public function enviarParaRevisao(Documento $documento, Usuario $usuario, ?string $observacao = null): Documento
    {
        return $this->transicionar($documento, function (Documento $atual) use ($usuario, $observacao) {
            $this->exigirStatus($atual, [StatusDocumento::Rascunho, StatusDocumento::Rejeitado]);

            if (trim((string) $atual->conteudo_texto) === '') {
                throw new RegraDeNegocioException('Escreva o conteúdo do documento antes de enviá-lo.');
            }

            // Sem a etapa de revisão (configuração), o rascunho vai direto para aprovação.
            $destino = config('taskflow.documentacao.fluxo.etapa_de_revisao') ? StatusDocumento::EmRevisao : StatusDocumento::AguardandoAprovacao;
            $acao = $destino === StatusDocumento::EmRevisao ? AcaoDocumento::EnviadoParaRevisao : AcaoDocumento::RevisaoAprovada;

            return $this->mudarStatus($atual, $usuario, $destino, $acao, $observacao);
        });
    }

    public function aprovarRevisao(Documento $documento, Usuario $usuario, ?string $observacao = null): Documento
    {
        return $this->transicionar($documento, function (Documento $atual) use ($usuario, $observacao) {
            $this->exigirStatus($atual, [StatusDocumento::EmRevisao]);

            return $this->mudarStatus($atual, $usuario, StatusDocumento::AguardandoAprovacao, AcaoDocumento::RevisaoAprovada, $observacao);
        });
    }

    /**
     * Revisor ou aprovador devolve o documento ao autor, com a observação do que ajustar.
     */
    public function devolverParaAjustes(Documento $documento, Usuario $usuario, string $observacao): Documento
    {
        return $this->transicionar($documento, function (Documento $atual) use ($usuario, $observacao) {
            $this->exigirStatus($atual, [StatusDocumento::EmRevisao, StatusDocumento::AguardandoAprovacao]);

            return $this->mudarStatus($atual, $usuario, StatusDocumento::Rascunho, AcaoDocumento::DevolvidoParaAjustes, $observacao);
        });
    }

    /**
     * Aprova e publica: cria uma nova versão (fotografia imutável do conteúdo atual),
     * que passa a ser a versão lida por todos. As versões anteriores são preservadas.
     */
    public function aprovarEPublicar(Documento $documento, Usuario $usuario, ?string $observacao = null): Documento
    {
        return $this->transicionar($documento, function (Documento $atual) use ($usuario, $observacao) {
            $this->exigirStatus($atual, [StatusDocumento::AguardandoAprovacao]);

            $versao = VersaoDocumento::create([
                'documento_id' => $atual->id,
                'numero' => (int) VersaoDocumento::query()->where('documento_id', $atual->id)->max('numero') + 1,
                'titulo' => $atual->titulo,
                'resumo' => $atual->resumo,
                'conteudo' => $atual->conteudo,
                'conteudo_html' => $atual->conteudo_html,
                'conteudo_texto' => $atual->conteudo_texto,
                'usuario_id' => $usuario->id,
                'observacao' => $observacao,
            ]);

            $anterior = $atual->status;
            $atual->status = StatusDocumento::Publicado;
            $atual->versao_publicada_id = $versao->id;
            $atual->publicado_em = now();
            // Publicar conta como revisão: o prazo da próxima recomeça.
            $atual->ultima_revisao_em = today();
            $atual->proxima_revisao_em = $this->documentos->calcularProximaRevisao($atual);
            $atual->save();

            $this->historico->registrar($atual, $usuario, AcaoDocumento::Publicado, $anterior, StatusDocumento::Publicado, $observacao, $versao);

            return $atual;
        });
    }

    public function rejeitar(Documento $documento, Usuario $usuario, string $observacao): Documento
    {
        return $this->transicionar($documento, function (Documento $atual) use ($usuario, $observacao) {
            $this->exigirStatus($atual, [StatusDocumento::AguardandoAprovacao]);

            return $this->mudarStatus($atual, $usuario, StatusDocumento::Rejeitado, AcaoDocumento::Rejeitado, $observacao);
        });
    }

    /**
     * Traz o conteúdo de uma versão anterior para o rascunho. Nada no histórico é
     * sobrescrito: a restauração vira um novo rascunho, que segue o fluxo para ser publicado.
     */
    public function restaurarVersao(Documento $documento, VersaoDocumento $versao, Usuario $usuario): Documento
    {
        if ($versao->documento_id !== $documento->id) {
            throw new RegraDeNegocioException('Esta versão não pertence ao documento.');
        }

        return $this->transicionar($documento, function (Documento $atual) use ($versao, $usuario) {
            if (! $atual->status->permiteEdicao()) {
                throw new RegraDeNegocioException('Não é possível restaurar uma versão enquanto o documento está "'.$atual->status->rotulo().'".');
            }

            $anterior = $atual->status;
            $atual->titulo = $versao->titulo;
            $atual->resumo = $versao->resumo;
            $atual->conteudo = $versao->conteudo;
            $atual->conteudo_html = $versao->conteudo_html;
            $atual->conteudo_texto = $versao->conteudo_texto;
            $atual->revisao_do_rascunho++;
            $atual->status = StatusDocumento::Rascunho;
            $atual->save();

            $this->historico->registrar($atual, $usuario, AcaoDocumento::VersaoRestaurada, $anterior, StatusDocumento::Rascunho,
                'Conteúdo da versão '.$versao->numero.' trazido para o rascunho.', $versao);

            return $atual;
        });
    }

    /**
     * Revisão periódica: confirma que o documento publicado continua válido e reinicia o prazo.
     * Nada é despublicado automaticamente por vencimento.
     */
    public function registrarRevisaoPeriodica(Documento $documento, Usuario $usuario, ?string $observacao = null): Documento
    {
        return $this->transicionar($documento, function (Documento $atual) use ($usuario, $observacao) {
            $atual->ultima_revisao_em = today();
            $atual->proxima_revisao_em = $this->documentos->calcularProximaRevisao($atual);
            $atual->save();

            $this->historico->registrar($atual, $usuario, AcaoDocumento::RevisaoPeriodica, $atual->status, $atual->status, $observacao);

            return $atual;
        });
    }

    /**
     * @param  callable(Documento): Documento  $operacao
     */
    private function transicionar(Documento $documento, callable $operacao): Documento
    {
        return DB::transaction(fn () => $operacao(Documento::query()->lockForUpdate()->findOrFail($documento->id)));
    }

    /**
     * @param  array<int, StatusDocumento>  $permitidos
     */
    private function exigirStatus(Documento $documento, array $permitidos): void
    {
        if (! in_array($documento->status, $permitidos, true)) {
            throw new RegraDeNegocioException('Esta ação não está disponível para documentos "'.$documento->status->rotulo().'".');
        }
    }

    private function mudarStatus(Documento $documento, Usuario $usuario, StatusDocumento $destino, AcaoDocumento $acao, ?string $observacao): Documento
    {
        $anterior = $documento->status;
        $documento->status = $destino;
        $documento->save();

        $this->historico->registrar($documento, $usuario, $acao, $anterior, $destino, $observacao);

        return $documento;
    }
}
