<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Fluxograma extends Model
{
    use HasFactory;

    public const CREATED_AT = 'criado_em';

    public const UPDATED_AT = 'atualizado_em';

    protected $table = 'fluxogramas';

    protected $fillable = ['nome', 'descricao', 'processo_id', 'documento_id'];

    protected function casts(): array
    {
        return ['dados' => 'array'];
    }

    public function processo(): BelongsTo
    {
        return $this->belongsTo(Processo::class);
    }

    public function documento(): BelongsTo
    {
        return $this->belongsTo(Documento::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class);
    }

    public function scopePesquisar(Builder $consulta, string $termo): void
    {
        $termoEscapado = '%'.addcslashes(trim($termo), '\\%_').'%';

        $consulta->where(fn (Builder $q) => $q->where('fluxogramas.nome', 'like', $termoEscapado)
            ->orWhere('fluxogramas.descricao', 'like', $termoEscapado));
    }

    /**
     * Fluxogramas soltos ou de processos visíveis ao usuário.
     */
    public function scopeVisiveisPara(Builder $consulta, Usuario $usuario): void
    {
        if ($usuario->acessaTodasAsEmpresas()) {
            return;
        }

        $consulta->where(fn (Builder $q) => $q->whereNull('fluxogramas.processo_id')
            ->orWhereHas('processo', fn (Builder $q) => $q->visiveisPara($usuario)));
    }
}
