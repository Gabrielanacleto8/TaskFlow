<?php

namespace App\Services\Cofre;

use Illuminate\Encryption\Encrypter;
use RuntimeException;

/**
 * Criptografia dos segredos do Cofre de senhas (AES-256-GCM, autenticada).
 *
 * Usa uma chave própria (COFRE_CHAVE), separada da APP_KEY: um vazamento da APP_KEY
 * (que também assina sessões e cookies) não expõe as credenciais guardadas, e a chave
 * do cofre pode ser trocada sem derrubar sessões. Chaves anteriores continuam decifrando
 * até "php artisan cofre:trocar-chave" recriptografar tudo com a chave atual.
 */
class CriptografiaDoCofre
{
    public const CIFRA = 'aes-256-gcm';

    private ?Encrypter $encrypter = null;

    public function cifrar(?string $valor): ?string
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        return $this->encrypter()->encryptString($valor);
    }

    public function decifrar(?string $cifrado): ?string
    {
        if ($cifrado === null || $cifrado === '') {
            return null;
        }

        return $this->encrypter()->decryptString($cifrado);
    }

    public static function gerarChave(): string
    {
        return 'base64:'.base64_encode(Encrypter::generateKey(self::CIFRA));
    }

    private function encrypter(): Encrypter
    {
        if ($this->encrypter) {
            return $this->encrypter;
        }

        $chave = $this->lerChave(config('taskflow.cofre.chave'));
        if ($chave === null) {
            throw new RuntimeException('A chave do cofre (COFRE_CHAVE) não está configurada. Gere uma com "php artisan cofre:gerar-chave".');
        }

        $anteriores = array_values(array_filter(array_map(
            fn ($chaveAnterior) => $this->lerChave($chaveAnterior),
            (array) config('taskflow.cofre.chaves_anteriores'),
        )));

        return $this->encrypter = (new Encrypter($chave, self::CIFRA))->previousKeys($anteriores);
    }

    private function lerChave(mixed $valor): ?string
    {
        $valor = trim((string) $valor);
        if ($valor === '') {
            return null;
        }

        $chave = str_starts_with($valor, 'base64:') ? base64_decode(substr($valor, 7), true) : $valor;

        if ($chave === false || mb_strlen($chave, '8bit') !== 32) {
            throw new RuntimeException('A chave do cofre precisa ter 32 bytes (use "php artisan cofre:gerar-chave").');
        }

        return $chave;
    }
}
