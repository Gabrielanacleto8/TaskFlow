<?php

namespace App\Services\Documentacao;

use HTMLPurifier;
use HTMLPurifier_Config;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Higieniza o HTML produzido pelo editor antes de gravá-lo (prevenção de XSS) e
 * extrai o texto simples usado na pesquisa. Só passam as marcações que o editor gera;
 * scripts, estilos, eventos (onclick...) e esquemas como javascript: são descartados.
 */
class SanitizadorDeConteudo
{
    /** Classes aceitas: destaques (nota, aviso, importante, dica). */
    private const CLASSES_PERMITIDAS = ['destaque', 'destaque-nota', 'destaque-aviso', 'destaque-importante', 'destaque-dica'];

    private ?HTMLPurifier $purificador = null;

    public function higienizar(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        return trim($this->purificador()->purify($html));
    }

    /**
     * Texto simples, com quebras de linha entre os blocos (pesquisa e comparação de versões).
     */
    public function extrairTexto(string $htmlHigienizado): string
    {
        $comQuebras = preg_replace('#</(p|h[1-6]|li|blockquote|pre|tr|div)>|<br\s*/?>|<hr\s*/?>#i', "$0\n", $htmlHigienizado);
        $comSeparadorDeCelulas = preg_replace('#</t[dh]>#i', "$0 | ", $comQuebras);
        $texto = html_entity_decode(strip_tags($comSeparadorDeCelulas), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $linhas = array_map(fn (string $linha) => trim(preg_replace('/[ \t]+/u', ' ', $linha), " |\t"), explode("\n", $texto));

        return trim(preg_replace("/\n{3,}/", "\n\n", implode("\n", $linhas)));
    }

    /**
     * Acrescenta âncoras aos títulos (h2 e h3) e devolve o sumário para a leitura.
     * Roda sobre HTML já higienizado; os ids são gerados aqui, nunca vindos do usuário.
     *
     * @return array{html: string, sumario: array<int, array{id: string, texto: string, nivel: int}>}
     */
    public function prepararParaLeitura(string $htmlHigienizado): array
    {
        $sumario = [];
        $usados = [];

        $html = preg_replace_callback('#<h([23])>(.*?)</h\1>#is', function (array $partes) use (&$sumario, &$usados) {
            $texto = trim(html_entity_decode(strip_tags($partes[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $base = 'secao-'.(Str::slug($texto) ?: 'sem-titulo');
            $id = $base;
            for ($sufixo = 2; isset($usados[$id]); $sufixo++) {
                $id = $base.'-'.$sufixo;
            }
            $usados[$id] = true;
            $sumario[] = ['id' => $id, 'texto' => $texto, 'nivel' => (int) $partes[1]];

            return '<h'.$partes[1].' id="'.$id.'">'.$partes[2].'</h'.$partes[1].'>';
        }, $htmlHigienizado);

        return ['html' => $html, 'sumario' => $sumario];
    }

    private function purificador(): HTMLPurifier
    {
        if ($this->purificador !== null) {
            return $this->purificador;
        }

        $pastaDeCache = storage_path('framework/cache/htmlpurifier');
        File::ensureDirectoryExists($pastaDeCache);

        $configuracao = HTMLPurifier_Config::createDefault();
        $configuracao->set('Cache.SerializerPath', $pastaDeCache);
        $configuracao->set('HTML.Doctype', 'HTML 4.01 Transitional');
        $configuracao->set('HTML.Allowed', implode(',', [
            'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'h1', 'h2', 'h3', 'h4',
            'ul', 'ol[start]', 'li', 'blockquote', 'pre', 'code', 'hr',
            'a[href|title|target|rel]', 'img[src|alt|title|width|height]',
            'table', 'thead', 'tbody', 'tr', 'th[colspan|rowspan]', 'td[colspan|rowspan]',
            'div[class]',
        ]));
        $configuracao->set('Attr.AllowedClasses', self::CLASSES_PERMITIDAS);
        $configuracao->set('Attr.AllowedFrameTargets', ['_blank']);
        $configuracao->set('HTML.TargetNoopener', true);
        $configuracao->set('HTML.TargetNoreferrer', true);
        $configuracao->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true]);
        $configuracao->set('AutoFormat.RemoveEmpty', false);

        return $this->purificador = new HTMLPurifier($configuracao);
    }
}
