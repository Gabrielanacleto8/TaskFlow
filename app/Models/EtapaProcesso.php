<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class EtapaProcesso extends Model
{
    public const CREATED_AT = 'criado_em';

    public const UPDATED_AT = 'atualizado_em';

    protected $table = 'etapas_processos';

    protected $fillable = ['titulo', 'descricao', 'responsavel_id', 'prazo_em_dias', 'observacoes'];

    protected function casts(): array
    {
        return ['ordem' => 'integer', 'prazo_em_dias' => 'integer'];
    }

    public function processo(): BelongsTo
    {
        return $this->belongsTo(Processo::class);
    }

    public function responsavel(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'responsavel_id');
    }

    public function documentos(): BelongsToMany
    {
        return $this->belongsToMany(Documento::class, 'etapas_documentos', 'etapa_id', 'documento_id')->orderBy('titulo');
    }
}
