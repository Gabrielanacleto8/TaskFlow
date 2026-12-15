<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class TagDocumento extends Model
{
    public $timestamps = false;

    protected $table = 'tags_documentos';

    protected $fillable = ['nome'];

    public function documentos(): BelongsToMany
    {
        return $this->belongsToMany(Documento::class, 'documentos_tags', 'tag_id', 'documento_id');
    }
}
