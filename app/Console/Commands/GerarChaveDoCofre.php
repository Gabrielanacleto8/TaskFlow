<?php

namespace App\Console\Commands;

use App\Services\Cofre\CriptografiaDoCofre;
use Illuminate\Console\Command;

/**
 * Gera a chave do Cofre de senhas e a grava no .env (ou só exibe, com --mostrar).
 * Recusa sobrescrever uma chave existente: para trocar, use cofre:trocar-chave.
 */
class GerarChaveDoCofre extends Command
{
    protected $signature = 'cofre:gerar-chave {--mostrar : Apenas exibe a chave, sem alterar o .env}';

    protected $description = 'Gera a chave de criptografia do Cofre de senhas (COFRE_CHAVE)';

    public function handle(): int
    {
        $chave = CriptografiaDoCofre::gerarChave();

        if ($this->option('mostrar')) {
            $this->line($chave);

            return self::SUCCESS;
        }

        if (filled(config('taskflow.cofre.chave'))) {
            $this->error('COFRE_CHAVE já está configurada. Para trocá-la sem perder os dados, use "php artisan cofre:trocar-chave".');

            return self::FAILURE;
        }

        $arquivo = $this->laravel->environmentFilePath();
        if (! is_writable($arquivo)) {
            $this->error("Não foi possível gravar em {$arquivo}. Adicione manualmente: COFRE_CHAVE={$chave}");

            return self::FAILURE;
        }

        $conteudo = (string) file_get_contents($arquivo);
        $conteudo = preg_match('/^COFRE_CHAVE=.*$/m', $conteudo)
            ? preg_replace('/^COFRE_CHAVE=.*$/m', 'COFRE_CHAVE='.$chave, $conteudo)
            : rtrim($conteudo)."\n\nCOFRE_CHAVE={$chave}\n";
        file_put_contents($arquivo, $conteudo);

        $this->info('Chave do cofre gravada no .env.');
        $this->warn('Guarde uma cópia desta chave em local seguro: sem ela, as credenciais do cofre não podem ser recuperadas.');

        return self::SUCCESS;
    }
}
