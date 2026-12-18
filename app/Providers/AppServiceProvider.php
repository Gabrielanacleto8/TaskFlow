<?php

namespace App\Providers;

use App\Models\Demanda;
use App\Models\Usuario;
use App\Services\Cofre\CriptografiaDoCofre;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Um único Encrypter do cofre por requisição (a chave é lida e validada uma vez).
        $this->app->singleton(CriptografiaDoCofre::class);
    }

    public function boot(): void
    {
        // Fora de produção, acusa consultas N+1 (lazy loading) e atributos inexistentes.
        Model::shouldBeStrict(! $this->app->isProduction());

        $this->configurarSeguranca();
        $this->configurarLimitesDeRequisicoes();

        // URLs em português: /demandas/criar e /demandas/{id}/editar.
        Route::resourceVerbs(['create' => 'criar', 'edit' => 'editar']);

        // Opções dos filtros (inclui inativos, pois servem para consulta).
        // As empresas e os módulos se limitam ao que o usuário pode acessar.
        View::composer(['componentes.filtros', 'demandas.index', 'demandas.historico'], function ($view) {
            $view->with([
                'empresasParaFiltro' => auth()->user()->empresasAcessiveis()->orderBy('empresas.nome')->get(['empresas.id', 'empresas.nome']),
                'usuariosParaFiltro' => Usuario::query()->orderBy('nome')->get(['id', 'nome']),
                'modulosParaFiltro' => Demanda::query()
                    ->whereNotNull('modulo')
                    ->distinct()
                    ->orderBy('modulo')
                    ->limit(500)
                    ->pluck('modulo'),
            ]);
        });
    }

    /**
     * Limite geral das rotas autenticadas (middleware "throttle:autenticado"): por usuário, e por IP quando não há login.
     * Leituras são mais folgadas que gravações; rotas sensíveis têm limites próprios, mais rígidos.
     */
    private function configurarLimitesDeRequisicoes(): void
    {
        RateLimiter::for('autenticado', function (Request $requisicao) {
            $identificador = $requisicao->user()?->getAuthIdentifier() ?? $requisicao->ip();

            return $requisicao->isMethodSafe()
                ? Limit::perMinute(600)->by('leitura:'.$identificador)
                : Limit::perMinute(120)->by('escrita:'.$identificador);
        });
    }

    /**
     * Endurecimento de produção e política de senhas.
     */
    private function configurarSeguranca(): void
    {
        if ($this->app->isProduction()) {
            // Nunca exibir detalhes de erros (stack traces, SQL, variáveis) em produção.
            if (config('app.debug') && ! $this->app->runningInConsole()) {
                throw new RuntimeException('APP_DEBUG=true não é permitido em produção. Ajuste o arquivo .env.');
            }

            // Todas as URLs geradas usam HTTPS.
            URL::forceHttps();
        }

        if ($proxies = config('taskflow.seguranca.proxies_confiaveis')) {
            TrustProxies::at($proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }

        // Senhas: comprimento é o que mais pesa; em produção, também recusa senhas já vazadas.
        Password::defaults(function () {
            $regra = Password::min(12)->max(128)->letters()->numbers();

            return config('taskflow.seguranca.verificar_senhas_vazadas') ? $regra->uncompromised() : $regra;
        });
    }
}
