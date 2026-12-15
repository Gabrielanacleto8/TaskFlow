<?php

namespace App\Models;

use App\Enums\StatusProcesso;
use Database\Factories\ProcessoFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Processo extends Model
{
    /** @use HasFactory<ProcessoFactory> */
    use HasFactory;

    public const CREATED_AT = 'criado_em';

    public const UPDATED_AT = 'atualizado_em';

    protected $table = 'processos';

    protected $fillable = [
        'nome', 'descricao', 'objetivo', 'empresa_id', 'departamento', 'responsavel_id',
        'prerequisitos', 'regras_de_execucao', 'condicoes', 'resultado_esperado', 'status',
    ];

    protected function casts(): array
    {
        return ['status' => StatusProcesso::class];
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function responsavel(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'responsavel_id');
    }

    public function etapas(): HasMany
    {
        return $this->hasMany(EtapaProcesso::class)->orderBy('ordem')->orderBy('id');
    }

    public function participantes(): BelongsToMany
    {
        return $this->belongsToMany(Usuario::class, 'processos_participantes', 'processo_id', 'usuario_id')->orderBy('nome');
    }

    public function documentos(): BelongsToMany
    {
        return $this->belongsToMany(Documento::class, 'processos_documentos', 'processo_id', 'documento_id')->orderBy('titulo');
    }

    public function demandas(): BelongsToMany
    {
        return $this->belongsToMany(Demanda::class, 'demandas_processos', 'processo_id', 'demanda_id')->withPivot(['usuario_id', 'criado_em']);
    }

    public function fluxogramas(): HasMany
    {
        return $this->hasMany(Fluxograma::class);
    }

    /**
     * Processos sem empresa valem para todos; os de uma empresa, para quem acessa a empresa.
     */
    public function scopeVisiveisPara(Builder $consulta, Usuario $usuario): void
    {
        if ($usuario->acessaTodasAsEmpresas()) {
            return;
        }

        $consulta->where(fn (Builder $q) => $q->whereNull('processos.empresa_id')
            ->orWhereIn('processos.empresa_id', fn ($sub) => $sub->select('empresa_id')->from('empresa_usuario')->where('usuario_id', $usuario->id)));
    }

    public function scopePesquisar(Builder $consulta, string $termo): void
    {
        $termoEscapado = '%'.addcslashes(trim($termo), '\\%_').'%';

        $consulta->where(fn (Builder $q) => $q->where('processos.nome', 'like', $termoEscapado)
            ->orWhere('processos.descricao', 'like', $termoEscapado)
            ->orWhere('processos.objetivo', 'like', $termoEscapado)
            ->orWhere('processos.departamento', 'like', $termoEscapado)
            ->orWhereHas('etapas', fn (Builder $q) => $q->where('titulo', 'like', $termoEscapado)));
    }
}
