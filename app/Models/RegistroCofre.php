<?php

namespace App\Models;

use App\Enums\AcaoCofre;
use App\Enums\CampoSecreto;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Registro de acesso ao cofre (quem criou, editou, revelou, copiou ou excluiu, quando e de onde).
 * Só aceita inclusões: alterar ou apagar um registro pelo sistema é proibido.
 */
class RegistroCofre extends Model
{
    public $timestamps = false;

    protected $table = 'registros_cofre';

    protected $fillable = ['credencial_id', 'titulo_da_credencial', 'credencial_privada', 'usuario_id', 'acao', 'campo', 'ip', 'navegador', 'registrado_em'];

    protected function casts(): array
    {
        return [
            'acao' => AcaoCofre::class,
            'campo' => CampoSecreto::class,
            'credencial_privada' => 'boolean',
            'registrado_em' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Registros do cofre não podem ser alterados.'));
        static::deleting(fn () => throw new LogicException('Registros do cofre não podem ser excluídos.'));
    }

    public function credencial(): BelongsTo
    {
        return $this->belongsTo(Credencial::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class);
    }

    public function descricao(): string
    {
        return $this->campo ? "{$this->acao->rotulo()} {$this->campo->rotulo()}" : $this->acao->rotulo();
    }
}
