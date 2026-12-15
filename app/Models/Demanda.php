<?php

namespace App\Models;

use App\Enums\PrioridadeDemanda;
use App\Enums\StatusDemanda;
use App\Enums\TipoDemanda;
use App\Models\Escopos\DemandasDasEmpresasAcessiveis;
use Database\Factories\DemandaFactory;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ScopedBy(DemandasDasEmpresasAcessiveis::class)]
class Demanda extends Model
{
    /** @use HasFactory<DemandaFactory> */
    use HasFactory;

    public const CREATED_AT = 'criado_em';

    public const UPDATED_AT = 'atualizado_em';

    protected $table = 'demandas';

    /**
     * Status e data de conclusão não são preenchíveis em massa:
     * são alterados exclusivamente pelo DemandaService, que registra o histórico.
     */
    protected $fillable = ['titulo', 'descricao', 'tipo', 'modulo', 'solicitante', 'empresa_id', 'responsavel_id', 'prioridade', 'prazo'];

    protected function casts(): array
    {
        return [
            'tipo' => TipoDemanda::class,
            'status' => StatusDemanda::class,
            'prioridade' => PrioridadeDemanda::class,
            'prazo' => 'date',
            'concluida_em' => 'datetime',
        ];
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function responsavel(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'responsavel_id');
    }

    /** Documentos da Central de Documentação vinculados à demanda. */
    public function documentos(): BelongsToMany
    {
        return $this->belongsToMany(Documento::class, 'documentos_demandas', 'demanda_id', 'documento_id')->withPivot(['usuario_id', 'criado_em']);
    }

    public function processos(): BelongsToMany
    {
        return $this->belongsToMany(Processo::class, 'demandas_processos', 'demanda_id', 'processo_id')->withPivot(['usuario_id', 'criado_em']);
    }

    public function imagens(): HasMany
    {
        return $this->hasMany(ImagemDemanda::class)->orderBy('criado_em')->orderBy('id');
    }

    public function historicoMovimentacoes(): HasMany
    {
        return $this->hasMany(HistoricoMovimentacao::class)->orderByDesc('movimentado_em')->orderByDesc('id');
    }

    /**
     * Uma demanda está atrasada quando o prazo já venceu e ela ainda não foi concluída.
     */
    public function estaAtrasada(): bool
    {
        return $this->prazo !== null
            && ! $this->status->estaConcluida()
            && $this->prazo->lt(today());
    }

    public function scopeAtrasadas(Builder $consulta): void
    {
        $consulta->where('status', '!=', StatusDemanda::Concluida->value)
            ->whereNotNull('prazo')
            ->whereDate('prazo', '<', today());
    }

    /**
     * Demandas em andamento no dia a dia (tudo o que não foi concluído).
     */
    public function scopeEmAberto(Builder $consulta): void
    {
        $consulta->where('status', '!=', StatusDemanda::Concluida->value);
    }

    /**
     * Demandas concluídas, que ficam no Histórico.
     */
    public function scopeConcluidas(Builder $consulta): void
    {
        $consulta->where('status', StatusDemanda::Concluida->value);
    }

    /**
     * Restringe às situações de prazo escolhidas (combinadas com "ou"):
     * atrasadas, no prazo (inclui concluídas com prazo) e sem prazo.
     *
     * @param  array<int, string>  $situacoes
     */
    public function scopeSituacaoDoPrazo(Builder $consulta, array $situacoes): void
    {
        $consulta->where(function (Builder $q) use ($situacoes) {
            if (in_array('atrasadas', $situacoes, true)) {
                $q->orWhere(fn (Builder $q) => $q->atrasadas());
            }

            if (in_array('no_prazo', $situacoes, true)) {
                $q->orWhere(fn (Builder $q) => $q->whereNotNull('prazo')->where(
                    fn (Builder $q) => $q->whereDate('prazo', '>=', today())
                        ->orWhere('status', StatusDemanda::Concluida->value)
                ));
            }

            if (in_array('sem_prazo', $situacoes, true)) {
                $q->orWhereNull('prazo');
            }
        });
    }

    /**
     * Aplica os filtros gerais (já validados) usados no dashboard, no Kanban e na tabela.
     * Os filtros de lista aceitam um valor ou vários.
     *
     * @param  array<string, mixed>  $filtros
     */
    public function scopeFiltrar(Builder $consulta, array $filtros): void
    {
        $consulta
            ->when($filtros['empresa_id'] ?? null, fn (Builder $q, $ids) => $q->whereIn('empresa_id', (array) $ids))
            ->when($filtros['responsavel_id'] ?? null, fn (Builder $q, $ids) => $q->whereIn('responsavel_id', (array) $ids))
            ->when($filtros['modulo'] ?? null, fn (Builder $q, $modulos) => $q->whereIn('modulo', (array) $modulos))
            ->when($filtros['tipo'] ?? null, fn (Builder $q, $tipos) => $q->whereIn('tipo', (array) $tipos))
            ->when($filtros['status'] ?? null, fn (Builder $q, $status) => $q->whereIn('status', (array) $status))
            ->when($filtros['prioridade'] ?? null, fn (Builder $q, $prioridades) => $q->whereIn('prioridade', (array) $prioridades))
            ->when($filtros['situacao_prazo'] ?? null, fn (Builder $q, $situacoes) => $q->situacaoDoPrazo((array) $situacoes))
            ->when($filtros['data_inicial'] ?? null, fn (Builder $q, $data) => $q->whereDate('criado_em', '>=', $data))
            ->when($filtros['data_final'] ?? null, fn (Builder $q, $data) => $q->whereDate('criado_em', '<=', $data))
            ->when($filtros['concluida_de'] ?? null, fn (Builder $q, $data) => $q->whereDate('concluida_em', '>=', $data))
            ->when($filtros['concluida_ate'] ?? null, fn (Builder $q, $data) => $q->whereDate('concluida_em', '<=', $data))
            ->when($filtros['conclusao'] ?? null, function (Builder $q, $conclusao) {
                $operador = $conclusao === 'concluidas' ? '=' : '!=';
                $q->where('status', $operador, StatusDemanda::Concluida->value);
            })
            ->when($filtros['busca'] ?? null, function (Builder $q, $termo) {
                $termoEscapado = '%'.addcslashes($termo, '\\%_').'%';
                $q->where(fn (Builder $q) => $q->where('titulo', 'like', $termoEscapado)
                    ->orWhere('descricao', 'like', $termoEscapado)
                    ->orWhere('solicitante', 'like', $termoEscapado));
            });
    }

    /**
     * Ordena da maior para a menor prioridade, respeitando a ordem semântica (e não alfabética).
     */
    public function scopeOrdenarPorPrioridade(Builder $consulta, string $direcao = 'desc'): void
    {
        $valores = array_map(fn (PrioridadeDemanda $prioridade) => $prioridade->value, PrioridadeDemanda::cases());
        $marcadores = implode(', ', array_fill(0, count($valores), '?'));

        $consulta->orderByRaw("FIELD(prioridade, {$marcadores}) ".($direcao === 'asc' ? 'asc' : 'desc'), $valores);
    }
}
