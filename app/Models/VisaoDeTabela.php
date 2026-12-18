<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Visão salva de uma tabela de dados: só a pessoa que a criou a vê e altera.
 */
class VisaoDeTabela extends Model
{
    public const CREATED_AT = 'criado_em';

    public const UPDATED_AT = 'atualizado_em';

    protected $table = 'visoes_de_tabela';

    protected $fillable = ['tabela', 'nome', 'estado', 'padrao'];

    protected function casts(): array
    {
        return [
            'estado' => 'array',
            'padrao' => 'boolean',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function paraTela(): array
    {
        return [
            'id' => $this->id,
            'nome' => $this->nome,
            'estado' => $this->estado,
            'padrao' => $this->padrao,
            'urlAtualizar' => route('tabelas.visoes.update', ['tabela' => $this->tabela, 'visao' => $this->id]),
        ];
    }
}
