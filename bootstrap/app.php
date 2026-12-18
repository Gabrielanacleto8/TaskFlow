<?php

use App\Exceptions\RegraDeNegocioException;
use App\Http\Middleware\CabecalhosDeSeguranca;
use App\Http\Middleware\ExigirDoisFatores;
use App\Http\Middleware\GarantirUsuarioAtivo;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'usuario.ativo' => GarantirUsuarioAtivo::class,
            'dois.fatores' => ExigirDoisFatores::class,
        ]);

        // Segredos do cofre são gravados exatamente como digitados (espaços podem fazer parte da senha).
        // Este middleware roda antes do roteamento, por isso a verificação é pelo caminho.
        $middleware->trimStrings(except: [fn (Request $request) => $request->is('cofre', 'cofre/*')]);

        // CSP, anti-clickjacking, HSTS e demais cabeçalhos em todas as respostas.
        $middleware->append(CabecalhosDeSeguranca::class);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Campos secretos nunca voltam para a sessão junto com os erros de validação.
        $exceptions->dontFlash(['senha', 'senha_confirmation', 'usuario', 'anotacoes', 'codigo']);

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Acesso negado (403): registra quem tentou o quê, sem query string nem corpo da requisição (podem conter segredos).
        $exceptions->render(function (HttpExceptionInterface $excecao, Request $request) {
            if ($excecao->getStatusCode() === Response::HTTP_FORBIDDEN) {
                Log::warning('Acesso negado.', [
                    'evento' => 'acesso_negado',
                    'usuario_id' => $request->user()?->id,
                    'ip' => $request->ip(),
                    'metodo' => $request->method(),
                    'rota' => $request->route()?->getName() ?? $request->path(),
                ]);
            }

            return null; // segue para a resposta padrão
        });

        // Regras de negócio violadas: mensagem amigável, sem registro em log (não é falha técnica).
        $exceptions->dontReport(RegraDeNegocioException::class);
        $exceptions->render(function (RegraDeNegocioException $excecao, Request $request) {
            if ($request->expectsJson()) {
                // Conflito de edição (rascunho desatualizado) responde 409; as demais regras, 422.
                $codigo = $excecao->getCode() === Response::HTTP_CONFLICT ? Response::HTTP_CONFLICT : Response::HTTP_UNPROCESSABLE_ENTITY;

                return response()->json(['message' => $excecao->getMessage()], $codigo);
            }

            return back()->with('erro', $excecao->getMessage());
        });

        // Envio maior que o post_max_size do PHP: o PHP descarta o corpo inteiro da requisição.
        $exceptions->render(function (PostTooLargeException $excecao, Request $request) {
            $mensagem = 'O envio é maior que o limite aceito pelo servidor. Envie menos imagens por vez ou imagens menores.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $mensagem], Response::HTTP_REQUEST_ENTITY_TOO_LARGE);
            }

            return back()->with('erro', $mensagem);
        });

        // Violação de integridade (ex.: exclusão concorrente de registro com vínculos).
        // O erro técnico continua sendo registrado no log; o usuário recebe uma mensagem clara.
        $exceptions->render(function (QueryException $excecao, Request $request) {
            if ($excecao->getCode() !== '23000') {
                return null;
            }

            $mensagem = 'A operação não pôde ser concluída porque viola a integridade dos dados (registro com vínculos).';

            if ($request->expectsJson()) {
                return response()->json(['message' => $mensagem], Response::HTTP_CONFLICT);
            }

            return back()->with('erro', $mensagem);
        });
    })->create();
