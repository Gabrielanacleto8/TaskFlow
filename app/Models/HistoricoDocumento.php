<?php

namespace App\Models;

use App\Enums\AcaoDocumento;
use App\Enums\StatusDocumento;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistoricoDocumento extends Model
{
    public $timestamps = false;

    protected $table = 'historico_documentos';

    protected $fillable = ['documento_id', 'usuario_id', 'acao', 'status_anterior', 'status_novo', 'versao_id', 'observacao', 'registrado_em'];

    protected function casts(): array
    {
        return [
            'acao' => AcaoDocumento::class,
            'status_anterior' => StatusDocumento::class,
            'status_novo' => StatusDocumento::class,
            'registrado_em' => 'datetime',
        ];
    }

    public function documento(): BelongsTo
    {
        return $this->belongsTo(Documento::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class);
    }

    public function versao(): BelongsTo
    {
        return $this->belongsTo(VersaoDocumento::class, 'versao_id');
    }
}
