<?php

namespace App\Services;

use App\Enums\StatusDemanda;
use App\Exceptions\RegraDeNegocioException;
use App\Models\Demanda;
use App\Models\HistoricoMovimentacao;
use App\Models\Usuario;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Centraliza as regras de negócio das demandas: criação, alteração de dados
 * e movimentação de status (com data de conclusão e histórico sempre coerentes).
 */
class DemandaService
{
    public function __construct(private readonly ImagemDemandaService $imagemDemandaService) {}

    /**
     * @param  array<string, mixed>  $dados  Dados validados da demanda.
     */
    public function criar(array $dados, Usuario $usuarioAutenticado): Demanda
    {
        return DB::transaction(function () use ($dados, $usuarioAutenticado) {
            $status = StatusDemanda::from($dados['status'] ?? StatusDemanda::AFazer->value);

            $demanda = new Demanda(Arr::except($dados, ['status', 'imagens']));
            $demanda->status = $status;
            $demanda->concluida_em = $status->estaConcluida() ? now() : null;
            $demanda->save();

            $this->registrarMovimentacao($demanda, null, $status, $usuarioAutenticado);
            $this->imagemDemandaService->armazenar($demanda, $dados['imagens'] ?? [], $usuarioAutenticado);

            return $demanda;
        });
    }

    /**
     * @param  array<string, mixed>  $dados  Dados validados da demanda.
     */
    public function atualizar(Demanda $demanda, array $dados, Usuario $usuarioAutenticado): Demanda
    {
        return DB::transaction(function () use ($demanda, $dados, $usuarioAutenticado) {
            $demanda->fill(Arr::except($dados, ['status', 'imagens']))->save();

            if (isset($dados['status'])) {
                $this->alterarStatus($demanda, StatusDemanda::from($dados['status']), $usuarioAutenticado);
            }

            // Por último: se algo antes falhar, nenhum arquivo chega a ser gravado.
            $this->imagemDemandaService->armazenar($demanda, $dados['imagens'] ?? [], $usuarioAutenticado);

            return $demanda;
        });
    }

    /**
     * Move a demanda para outro status, mantendo a data de conclusão coerente
     * e registrando a movimentação no histórico. Mover para o mesmo status não gera registro.
     */
    public function alterarStatus(Demanda $demanda, StatusDemanda $novoStatus, Usuario $usuarioAutenticado): Demanda
    {
        return DB::transaction(function () use ($demanda, $novoStatus, $usuarioAutenticado) {
            // Bloqueia o registro para evitar movimentações concorrentes inconsistentes.
            $statusAnterior = Demanda::query()->lockForUpdate()->findOrFail($demanda->id)->status;

            if ($statusAnterior === $novoStatus) {
                return $demanda;
            }

            $demanda->status = $novoStatus;

            if ($novoStatus->estaConcluida()) {
                $demanda->concluida_em = now();
            } elseif ($statusAnterior->estaConcluida()) {
                $demanda->concluida_em = null;
            }

            $demanda->save();

            $this->registrarMovimentacao($demanda, $statusAnterior, $novoStatus, $usuarioAutenticado);

            return $demanda;
        });
    }

    public function excluir(Demanda $demanda): void
    {
        $demanda->delete();
        $this->imagemDemandaService->excluirArquivosDaDemanda($demanda);
    }

    public function concluir(Demanda $demanda, Usuario $usuarioAutenticado): Demanda
    {
        if ($demanda->status->estaConcluida()) {
            throw new RegraDeNegocioException('Esta demanda já está concluída.');
        }

        return $this->alterarStatus($demanda, StatusDemanda::Concluida, $usuarioAutenticado);
    }

    /**
     * Finaliza várias demandas em uma única transação; as já concluídas são ignoradas.
     *
     * @param  iterable<Demanda>  $demandas
     * @return int quantidade de demandas finalizadas
     */
    public function finalizarEmLote(iterable $demandas, Usuario $usuarioAutenticado): int
    {
        return DB::transaction(function () use ($demandas, $usuarioAutenticado): int {
            $quantidade = 0;

            foreach ($demandas as $demanda) {
                if ($demanda->status->estaConcluida()) {
                    continue;
                }

                $this->alterarStatus($demanda, StatusDemanda::Concluida, $usuarioAutenticado);
                $quantidade++;
            }

            return $quantidade;
        });
    }

    public function reabrir(Demanda $demanda, Usuario $usuarioAutenticado): Demanda
    {
        if (! $demanda->status->estaConcluida()) {
            throw new RegraDeNegocioException('Somente demandas concluídas podem ser reabertas.');
        }

        return $this->alterarStatus($demanda, StatusDemanda::statusDeReabertura(), $usuarioAutenticado);
    }

    private function registrarMovimentacao(
        Demanda $demanda,
        ?StatusDemanda $statusAnterior,
        StatusDemanda $novoStatus,
        Usuario $usuarioAutenticado,
    ): void {
        HistoricoMovimentacao::create([
            'demanda_id' => $demanda->id,
            'status_anterior' => $statusAnterior,
            'status_novo' => $novoStatus,
            'usuario_id' => $usuarioAutenticado->id,
            'movimentado_em' => now(),
        ]);
    }
}
