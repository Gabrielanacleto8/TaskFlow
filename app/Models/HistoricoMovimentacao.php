<?php

namespace App\Models;

use App\Enums\StatusDemanda;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistoricoMovimentacao extends Model
{
    public $timestamps = false;

    protected $table = 'historico_movimentacoes';

    protected $fillable = ['demanda_id', 'status_anterior', 'status_novo', 'usuario_id', 'movimentado_em'];

    protected function casts(): array
    {
        return [
            'status_anterior' => StatusDemanda::class,
            'status_novo' => StatusDemanda::class,
            'movimentado_em' => 'datetime',
        ];
    }

    public function demanda(): BelongsTo
    {
        return $this->belongsTo(Demanda::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class);
    }
}
