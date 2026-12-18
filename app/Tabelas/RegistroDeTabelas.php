<?php

namespace App\Tabelas;

use App\Models\Usuario;

/**
 * Tabelas de dados disponíveis no endpoint /tabelas/{tabela}. Só as listadas aqui existem.
 */
class RegistroDeTabelas
{
    /** @var array<string, class-string<Tabela>> */
    public const TABELAS = [
        'empresas' => TabelaDeEmpresas::class,
        'usuarios' => TabelaDeUsuarios::class,
        'historico' => TabelaDoHistorico::class,
        'categorias' => TabelaDeCategorias::class,
        'fluxogramas' => TabelaDeFluxogramas::class,
        'processos' => TabelaDeProcessos::class,
        'documentos' => TabelaDeDocumentos::class,
        'revisoes' => TabelaDeRevisoes::class,
        'cofre' => TabelaDoCofre::class,
        'registros-do-cofre' => TabelaDeRegistrosDoCofre::class,
    ];

    public static function criar(string $chave, Usuario $usuario): ?Tabela
    {
        $classe = self::TABELAS[$chave] ?? null;

        return $classe ? new $classe($usuario) : null;
    }
}
