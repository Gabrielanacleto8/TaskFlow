<?php

namespace Database\Seeders;

use App\Models\Usuario;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Cria (ou mantém) o usuário administrador inicial a partir das variáveis
 * ADMINISTRADOR_NOME, ADMINISTRADOR_EMAIL e ADMINISTRADOR_SENHA do arquivo .env.
 * Nenhuma credencial fica gravada no código.
 */
class AdministradorSeeder extends Seeder
{
    public function run(): void
    {
        $configuracao = config('taskflow.administrador');

        if (empty($configuracao['email']) || empty($configuracao['senha'])) {
            throw new RuntimeException('Defina ADMINISTRADOR_EMAIL e ADMINISTRADOR_SENHA no arquivo .env antes de executar o seeder.');
        }

        if (mb_strlen($configuracao['senha']) < 12) {
            throw new RuntimeException('ADMINISTRADOR_SENHA deve ter pelo menos 12 caracteres.');
        }

        $administrador = Usuario::firstOrCreate(
            ['email' => mb_strtolower($configuracao['email'])],
            [
                'nome' => $configuracao['nome'],
                'senha' => $configuracao['senha'],
                'ativo' => true,
                'administrador' => true,
            ],
        );

        $mensagem = $administrador->wasRecentlyCreated
            ? "Administrador {$administrador->email} criado."
            : "Administrador {$administrador->email} já existia e não foi alterado.";

        $this->command?->info($mensagem);
    }
}
