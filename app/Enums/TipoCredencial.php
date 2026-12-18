<?php

namespace App\Enums;

enum TipoCredencial: string
{
    case Sistema = 'sistema';
    case Servidor = 'servidor';
    case BancoDeDados = 'banco_de_dados';
    case ChaveDeApi = 'chave_de_api';
    case Email = 'email';
    case Rede = 'rede';
    case Outro = 'outro';

    public function rotulo(): string
    {
        return match ($this) {
            self::Sistema => 'Sistema / site',
            self::Servidor => 'Servidor (SSH, RDP, FTP)',
            self::BancoDeDados => 'Banco de dados',
            self::ChaveDeApi => 'Chave de API / token',
            self::Email => 'E-mail',
            self::Rede => 'Rede (Wi-Fi, VPN)',
            self::Outro => 'Outro',
        };
    }

    public function icone(): string
    {
        return match ($this) {
            self::Sistema => 'globo',
            self::Servidor => 'servidor',
            self::BancoDeDados => 'banco-de-dados',
            self::ChaveDeApi => 'codigo',
            self::Email => 'enviar',
            self::Rede => 'rede',
            self::Outro => 'chave',
        };
    }

    /**
     * @return array<string, string> valor => rótulo
     */
    public static function opcoes(): array
    {
        $opcoes = [];
        foreach (self::cases() as $tipo) {
            $opcoes[$tipo->value] = $tipo->rotulo();
        }

        return $opcoes;
    }
}
