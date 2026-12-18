<?php

namespace App\Console\Commands;

use App\Services\Cofre\CriptografiaDoCofre;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Recriptografa todos os segredos do cofre com a chave atual (COFRE_CHAVE).
 *
 * Procedimento de troca:
 *   1. mova a chave atual para COFRE_CHAVES_ANTERIORES e gere uma nova (cofre:gerar-chave --mostrar);
 *   2. rode este comando;
 *   3. depois de confirmar que tudo abre, remova a chave antiga de COFRE_CHAVES_ANTERIORES.
 */
class TrocarChaveDoCofre extends Command
{
    protected $signature = 'cofre:trocar-chave';

    protected $description = 'Recriptografa as credenciais do cofre com a chave atual (após trocar COFRE_CHAVE)';

    private const CAMPOS = ['usuario', 'senha', 'anotacoes'];

    public function handle(CriptografiaDoCofre $criptografia): int
    {
        $total = 0;

        DB::table('credenciais')->orderBy('id')->select(['id', ...self::CAMPOS])->chunkById(200, function ($linhas) use ($criptografia, &$total) {
            DB::transaction(function () use ($linhas, $criptografia, &$total) {
                foreach ($linhas as $linha) {
                    $novos = [];
                    foreach (self::CAMPOS as $campo) {
                        $novos[$campo] = $criptografia->cifrar($criptografia->decifrar($linha->{$campo}));
                    }

                    DB::table('credenciais')->where('id', $linha->id)->update($novos);
                    $total++;
                }
            });
        });

        $this->info("{$total} credencial(is) recriptografada(s) com a chave atual.");

        return self::SUCCESS;
    }
}
