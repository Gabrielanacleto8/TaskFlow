<?php

namespace App\Services\Documentacao;

use App\Exceptions\RegraDeNegocioException;
use App\Models\EtapaProcesso;
use App\Models\Processo;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Processos e etapas: gravação com vínculos (participantes e documentos) em uma transação
 * e numeração das etapas sempre sequencial (1, 2, 3...).
 */
class ProcessoService
{
    /**
     * @param  array<string, mixed>  $dados
     */
    public function salvar(Processo $processo, array $dados): Processo
    {
        return DB::transaction(function () use ($processo, $dados) {
            $processo->fill(Arr::except($dados, ['participantes', 'documentos']))->save();
            $processo->participantes()->sync($dados['participantes'] ?? []);
            $processo->documentos()->sync($dados['documentos'] ?? []);

            return $processo;
        });
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    public function salvarEtapa(Processo $processo, EtapaProcesso $etapa, array $dados): EtapaProcesso
    {
        return DB::transaction(function () use ($processo, $etapa, $dados) {
            $etapa->fill(Arr::except($dados, ['documentos']));

            if (! $etapa->exists) {
                // Trava o processo para que duas inclusões simultâneas não recebam a mesma ordem.
                Processo::query()->lockForUpdate()->findOrFail($processo->id);
                $etapa->processo_id = $processo->id;
                $etapa->ordem = (int) $processo->etapas()->max('ordem') + 1;
            }

            $etapa->save();
            $etapa->documentos()->sync($dados['documentos'] ?? []);
            $processo->touch();

            return $etapa;
        });
    }

    public function excluirEtapa(Processo $processo, EtapaProcesso $etapa): void
    {
        DB::transaction(function () use ($processo, $etapa) {
            $etapa->delete();
            $this->renumerar($processo, $processo->etapas()->pluck('id')->all());
        });
    }

    /**
     * Nova ordem das etapas (lista completa de ids, como vem da tela após arrastar).
     *
     * @param  list<int>  $ids
     */
    public function reordenarEtapas(Processo $processo, array $ids): void
    {
        DB::transaction(function () use ($processo, $ids) {
            Processo::query()->lockForUpdate()->findOrFail($processo->id);
            $atuais = $processo->etapas()->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all();
            $enviados = collect($ids)->map(fn ($id) => (int) $id)->sort()->values()->all();

            if ($atuais !== $enviados) {
                throw new RegraDeNegocioException('A lista de etapas mudou. Recarregue a página e tente de novo.', 409);
            }

            $this->renumerar($processo, $ids);
            $processo->touch();
        });
    }

    /**
     * @param  list<int>  $idsEmOrdem
     */
    private function renumerar(Processo $processo, array $idsEmOrdem): void
    {
        foreach (array_values($idsEmOrdem) as $posicao => $id) {
            EtapaProcesso::query()->where('processo_id', $processo->id)->whereKey($id)->update(['ordem' => $posicao + 1]);
        }
    }
}
