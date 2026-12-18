<?php

namespace App\Tabelas;

/**
 * Ações das linhas e ações em massa da tabela de dados (só dados; o navegador executa).
 *
 * Tipos de ação de linha: modal (abre a janela modal), link (navega), remota (requisição com
 * confirmação opcional), copiar (copia um segredo do cofre, com registro).
 * Tipos de ação em massa: exportar (CSV das linhas selecionadas), excluir (usa a ação "excluir"
 * de cada linha selecionada, só nas linhas em que ela existe) e lote (envia os ids para uma URL).
 */
class Acao
{
    /**
     * @return array<string, mixed>
     */
    public static function modal(string $id, string $rotulo, string $url, string $icone = 'olho'): array
    {
        return compact('id', 'rotulo', 'url', 'icone') + ['tipo' => 'modal'];
    }

    /**
     * @return array<string, mixed>
     */
    public static function link(string $id, string $rotulo, string $url, string $icone = 'olho'): array
    {
        return compact('id', 'rotulo', 'url', 'icone') + ['tipo' => 'link'];
    }

    /**
     * @return array<string, mixed>
     */
    public static function remota(string $id, string $rotulo, string $url, string $metodo, string $icone, ?string $confirmacao = null, bool $perigo = false, ?string $rotuloConfirmacao = null): array
    {
        return compact('id', 'rotulo', 'url', 'metodo', 'icone', 'confirmacao', 'perigo', 'rotuloConfirmacao') + ['tipo' => 'remota'];
    }

    /**
     * @return array<string, mixed>
     */
    public static function excluir(string $url, string $confirmacao): array
    {
        return self::remota('excluir', 'Excluir', $url, 'DELETE', 'lixeira', $confirmacao, true, 'Excluir definitivamente');
    }

    /**
     * @return array<string, mixed>
     */
    public static function copiarSegredo(string $id, string $rotulo, string $url, string $campo, string $icone = 'copiar'): array
    {
        return compact('id', 'rotulo', 'url', 'campo', 'icone') + ['tipo' => 'copiar'];
    }

    /**
     * @return array<string, mixed>
     */
    public static function emMassa(string $id, string $rotulo, string $tipo, string $icone, ?string $url = null, ?string $metodo = null, ?string $confirmacao = null, bool $perigo = false): array
    {
        return compact('id', 'rotulo', 'tipo', 'icone', 'url', 'metodo', 'confirmacao', 'perigo');
    }
}
