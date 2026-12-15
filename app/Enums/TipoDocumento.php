<?php

namespace App\Enums;

enum TipoDocumento: string
{
    case DocumentacaoTecnica = 'documentacao_tecnica';
    case DocumentacaoFuncional = 'documentacao_funcional';
    case RegrasDeNegocio = 'regras_de_negocio';
    case ProcedimentoOperacional = 'procedimento_operacional';
    case ProcessoInterno = 'processo_interno';
    case Manual = 'manual';
    case Tutorial = 'tutorial';
    case DocumentacaoDeApi = 'documentacao_de_api';
    case DocumentacaoDeBancoDeDados = 'documentacao_de_banco_de_dados';
    case RegistroDeDecisaoDeArquitetura = 'adr';
    case SolucaoConhecida = 'solucao_conhecida';
    case DocumentacaoDeIntegracao = 'documentacao_de_integracao';

    public function rotulo(): string
    {
        return match ($this) {
            self::DocumentacaoTecnica => 'Documentação técnica',
            self::DocumentacaoFuncional => 'Documentação funcional',
            self::RegrasDeNegocio => 'Regras de negócio',
            self::ProcedimentoOperacional => 'Procedimento operacional',
            self::ProcessoInterno => 'Processo interno',
            self::Manual => 'Manual',
            self::Tutorial => 'Tutorial',
            self::DocumentacaoDeApi => 'Documentação de API',
            self::DocumentacaoDeBancoDeDados => 'Documentação de banco de dados',
            self::RegistroDeDecisaoDeArquitetura => 'ADR — decisão de arquitetura',
            self::SolucaoConhecida => 'Solução conhecida',
            self::DocumentacaoDeIntegracao => 'Documentação de integração',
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
