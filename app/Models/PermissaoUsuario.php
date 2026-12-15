<?php

namespace App\Models;

use App\Enums\PermissaoDocumentacao;
use Illuminate\Database\Eloquent\Model;

class PermissaoUsuario extends Model
{
    public const CREATED_AT = 'criado_em';

    public const UPDATED_AT = null;

    public $incrementing = false;

    protected $primaryKey = null;

    protected $table = 'permissoes_usuarios';

    protected $fillable = ['usuario_id', 'permissao'];

    protected function casts(): array
    {
        return ['permissao' => PermissaoDocumentacao::class];
    }
}
