<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cabeçalhos de segurança de todas as respostas:
 * - CSP: scripts só do próprio sistema (e o script inline do tema, via nonce);
 * - proíbe exibir o sistema dentro de iframes de outros sites (clickjacking);
 * - HSTS em produção sob HTTPS.
 *
 * Respostas que já definem a própria CSP (ex.: download de anexos, mais restritiva) são mantidas.
 */
class CabecalhosDeSeguranca
{
    public function handle(Request $request, Closure $proximo): Response
    {
        // O nonce precisa existir antes de as views serem renderizadas.
        $nonce = Vite::useCspNonce();

        $resposta = $proximo($request);

        $cabecalhos = $resposta->headers;
        $cabecalhos->set('X-Frame-Options', 'DENY');
        $cabecalhos->set('X-Content-Type-Options', 'nosniff');
        $cabecalhos->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $cabecalhos->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');
        $cabecalhos->set('Cross-Origin-Opener-Policy', 'same-origin');
        // O PHP envia "X-Powered-By" por conta própria (expose_php); em produção, desligue também no php.ini.
        if (! headers_sent()) {
            header_remove('X-Powered-By');
        }

        if (! $cabecalhos->has('Content-Security-Policy')) {
            $cabecalhos->set('Content-Security-Policy', $this->politicaDeConteudo($nonce));
        }

        if (app()->isProduction() && $request->isSecure()) {
            $cabecalhos->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $resposta;
    }

    private function politicaDeConteudo(string $nonce): string
    {
        // Em desenvolvimento com "npm run dev", os assets vêm do servidor do Vite.
        $vite = Vite::isRunningHot() ? rtrim((string) file_get_contents(public_path('hot'))) : '';
        $viteWs = $vite !== '' ? preg_replace('#^http#', 'ws', $vite) : '';

        $diretivas = [
            'default-src' => "'self'",
            'script-src' => trim("'self' 'nonce-{$nonce}' {$vite}"),
            // Atributos style="" são usados nos gráficos e pelo construtor de fluxogramas.
            'style-src' => trim("'self' 'unsafe-inline' https://fonts.googleapis.com {$vite}"),
            'font-src' => "'self' https://fonts.gstatic.com data:",
            // Documentos podem exibir imagens externas (https); data:/blob: para prévias e exportação.
            'img-src' => "'self' data: blob: https:",
            // A exportação do fluxograma (html-to-image) lê as fontes para embuti-las na imagem.
            'connect-src' => trim("'self' https://fonts.googleapis.com https://fonts.gstatic.com {$vite} {$viteWs}"),
            'object-src' => "'none'",
            'base-uri' => "'self'",
            'form-action' => "'self'",
            'frame-ancestors' => "'none'",
        ];

        return implode('; ', array_map(fn ($nome, $valor) => "{$nome} {$valor}", array_keys($diretivas), $diretivas));
    }
}
