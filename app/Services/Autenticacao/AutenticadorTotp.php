<?php

namespace App\Services\Autenticacao;

use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Códigos de uso único baseados em tempo (TOTP, RFC 6238: SHA-1, 6 dígitos, 30 s),
 * compatíveis com Google Authenticator, Microsoft Authenticator, Authy, 1Password etc.
 */
class AutenticadorTotp
{
    private const ALFABETO_BASE32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    private const PERIODO_EM_SEGUNDOS = 30;

    private const DIGITOS = 6;

    /** Intervalos aceitos antes e depois do atual (tolera relógios levemente fora de hora). */
    private const JANELA = 1;

    private const QUANTIDADE_DE_CODIGOS_DE_RECUPERACAO = 8;

    public function gerarSegredo(): string
    {
        $bytes = random_bytes(20);
        $bits = '';
        foreach (str_split($bytes) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }

        $segredo = '';
        foreach (str_split($bits, 5) as $bloco) {
            $segredo .= self::ALFABETO_BASE32[bindec(str_pad($bloco, 5, '0'))];
        }

        return $segredo;
    }

    /**
     * Endereço "otpauth://" usado pelos aplicativos autenticadores.
     */
    public function uriDeConfiguracao(string $email, string $segredo): string
    {
        $emissor = (string) config('app.name');

        return 'otpauth://totp/'.rawurlencode($emissor.':'.$email)
            .'?secret='.$segredo.'&issuer='.rawurlencode($emissor)
            .'&algorithm=SHA1&digits='.self::DIGITOS.'&period='.self::PERIODO_EM_SEGUNDOS;
    }

    /**
     * Devolve o intervalo (passo) em que o código é válido, ou null se for inválido.
     */
    public function passoDoCodigo(string $segredo, string $codigo, ?int $ultimoPassoUsado = null): ?int
    {
        $codigo = preg_replace('/\s+/', '', $codigo);
        if (! preg_match('/^\d{'.self::DIGITOS.'}$/', $codigo)) {
            return null;
        }

        $chave = $this->decodificarBase32($segredo);
        $passoAtual = intdiv(time(), self::PERIODO_EM_SEGUNDOS);

        for ($deslocamento = -self::JANELA; $deslocamento <= self::JANELA; $deslocamento++) {
            $passo = $passoAtual + $deslocamento;

            if ($ultimoPassoUsado !== null && $passo <= $ultimoPassoUsado) {
                continue;
            }

            if (hash_equals($this->codigoDoPasso($chave, $passo), $codigo)) {
                return $passo;
            }
        }

        return null;
    }

    /**
     * Valida o código do segundo fator do usuário (TOTP ou código de recuperação).
     * Cada código só pode ser usado uma vez.
     */
    public function validarCodigoDoUsuario(Usuario $usuario, string $codigo): bool
    {
        return DB::transaction(function () use ($usuario, $codigo) {
            /** @var Usuario $atual */
            $atual = Usuario::query()->lockForUpdate()->findOrFail($usuario->id);

            if (! $atual->temDoisFatoresAtivo()) {
                return false;
            }

            $passo = $this->passoDoCodigo($atual->dois_fatores_segredo, $codigo, $atual->dois_fatores_ultimo_passo);
            if ($passo !== null) {
                $atual->forceFill(['dois_fatores_ultimo_passo' => $passo])->save();

                return true;
            }

            return $this->consumirCodigoDeRecuperacao($atual, $codigo);
        });
    }

    /**
     * Gera novos códigos de recuperação (texto puro, exibidos uma única vez) e guarda os hashes.
     *
     * @return array<int, string>
     */
    public function gerarCodigosDeRecuperacao(Usuario $usuario): array
    {
        $codigos = [];
        for ($i = 0; $i < self::QUANTIDADE_DE_CODIGOS_DE_RECUPERACAO; $i++) {
            $codigos[] = Str::lower(Str::random(5).'-'.Str::random(5));
        }

        $usuario->forceFill([
            'dois_fatores_codigos_recuperacao' => array_map(fn (string $codigo) => hash('sha256', $codigo), $codigos),
        ])->save();

        return $codigos;
    }

    private function consumirCodigoDeRecuperacao(Usuario $usuario, string $codigo): bool
    {
        $hash = hash('sha256', Str::lower(trim($codigo)));
        $restantes = $usuario->dois_fatores_codigos_recuperacao ?? [];

        foreach ($restantes as $indice => $hashGuardado) {
            if (hash_equals($hashGuardado, $hash)) {
                unset($restantes[$indice]);
                $usuario->forceFill(['dois_fatores_codigos_recuperacao' => array_values($restantes)])->save();

                return true;
            }
        }

        return false;
    }

    private function codigoDoPasso(string $chave, int $passo): string
    {
        $hmac = hash_hmac('sha1', pack('J', $passo), $chave, true);
        $inicio = ord($hmac[19]) & 0x0F;
        $numero = ((ord($hmac[$inicio]) & 0x7F) << 24)
            | (ord($hmac[$inicio + 1]) << 16)
            | (ord($hmac[$inicio + 2]) << 8)
            | ord($hmac[$inicio + 3]);

        return str_pad((string) ($numero % (10 ** self::DIGITOS)), self::DIGITOS, '0', STR_PAD_LEFT);
    }

    private function decodificarBase32(string $segredo): string
    {
        $bits = '';
        foreach (str_split(strtoupper($segredo)) as $caractere) {
            $posicao = strpos(self::ALFABETO_BASE32, $caractere);
            if ($posicao !== false) {
                $bits .= str_pad(decbin($posicao), 5, '0', STR_PAD_LEFT);
            }
        }

        $bytes = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $bytes .= chr(bindec($byte));
            }
        }

        return $bytes;
    }

    /**
     * Código do momento atual (usado nos testes automatizados).
     */
    public function codigoAtual(string $segredo, int $deslocamento = 0): string
    {
        return $this->codigoDoPasso($this->decodificarBase32($segredo), intdiv(time(), self::PERIODO_EM_SEGUNDOS) + $deslocamento);
    }
}
