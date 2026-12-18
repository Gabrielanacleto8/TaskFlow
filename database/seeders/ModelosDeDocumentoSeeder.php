<?php

namespace Database\Seeders;

use App\Enums\TipoDocumento;
use App\Models\CategoriaDocumento;
use App\Models\ModeloDocumento;
use App\Services\Documentacao\SanitizadorDeConteudo;
use Illuminate\Database\Seeder;

/**
 * Modelos iniciais da Central de Documentação e algumas categorias básicas.
 * Idempotente: só cria o que ainda não existe (pelo nome), sem alterar modelos já editados.
 */
class ModelosDeDocumentoSeeder extends Seeder
{
    public function run(SanitizadorDeConteudo $sanitizador): void
    {
        foreach (['Sistemas internos', 'Integrações', 'Atendimento', 'Infraestrutura', 'Processos da equipe'] as $categoria) {
            CategoriaDocumento::query()->firstOrCreate(['nome' => $categoria], ['ativo' => true]);
        }

        foreach ($this->modelos() as [$nome, $tipo, $descricao, $html]) {
            ModeloDocumento::query()->firstOrCreate(['nome' => $nome], [
                'tipo' => $tipo,
                'descricao' => $descricao,
                'conteudo' => null,
                'conteudo_html' => $sanitizador->higienizar($html),
                'ativo' => true,
            ]);
        }
    }

    /**
     * @return list<array{0: string, 1: TipoDocumento, 2: string, 3: string}>
     */
    private function modelos(): array
    {
        return [
            ['Documentação técnica', TipoDocumento::DocumentacaoTecnica, 'Arquitetura, componentes, dependências e operação de um sistema ou módulo.', <<<'HTML'
                <h2>Visão geral</h2><p>Descreva em poucas linhas o que o sistema ou módulo faz e para quem.</p>
                <h2>Arquitetura</h2><p>Componentes principais, como se comunicam e onde rodam.</p>
                <h2>Dependências</h2><ul><li><p>Serviços externos</p></li><li><p>Bibliotecas relevantes</p></li></ul>
                <h2>Configuração</h2><table><tbody><tr><th><p>Variável</p></th><th><p>Descrição</p></th><th><p>Padrão</p></th></tr><tr><td><p></p></td><td><p></p></td><td><p></p></td></tr></tbody></table>
                <h2>Implantação</h2><p>Passos para publicar uma nova versão.</p>
                <h2>Monitoramento e problemas conhecidos</h2><div class="destaque destaque-aviso"><p>Registre aqui limitações e cuidados conhecidos.</p></div>
                HTML],
            ['Documentação funcional', TipoDocumento::DocumentacaoFuncional, 'O que a funcionalidade faz do ponto de vista do usuário.', <<<'HTML'
                <h2>Objetivo</h2><p>Qual problema esta funcionalidade resolve.</p>
                <h2>Público</h2><p>Quem usa e com qual perfil de acesso.</p>
                <h2>Funcionamento</h2><ol><li><p>Passo 1</p></li><li><p>Passo 2</p></li></ol>
                <h2>Regras e validações</h2><ul><li><p></p></li></ul>
                <h2>Mensagens ao usuário</h2><p></p>
                <h2>Fora do escopo</h2><p></p>
                HTML],
            ['Procedimento operacional', TipoDocumento::ProcedimentoOperacional, 'Passo a passo de uma rotina operacional (POP).', <<<'HTML'
                <h2>Objetivo</h2><p></p>
                <h2>Quando executar</h2><p>Frequência ou evento que dispara o procedimento.</p>
                <h2>Responsáveis</h2><p></p>
                <h2>Pré-requisitos</h2><ul><li><p>Acessos necessários</p></li></ul>
                <h2>Passo a passo</h2><ol><li><p></p></li><li><p></p></li><li><p></p></li></ol>
                <h2>Verificação</h2><p>Como confirmar que o procedimento deu certo.</p>
                <div class="destaque destaque-importante"><p>O que fazer se algo der errado.</p></div>
                HTML],
            ['Manual do usuário', TipoDocumento::Manual, 'Guia de uso de um sistema ou módulo para usuários finais.', <<<'HTML'
                <h2>Introdução</h2><p>Para que serve e quem deve usar.</p>
                <h2>Primeiros passos</h2><ol><li><p>Acesse o sistema</p></li><li><p></p></li></ol>
                <h2>Tarefas comuns</h2><h3>Como fazer X</h3><p></p><h3>Como fazer Y</h3><p></p>
                <h2>Perguntas frequentes</h2><p></p>
                <div class="destaque destaque-dica"><p>Atalhos e boas práticas.</p></div>
                HTML],
            ['Regras de negócio', TipoDocumento::RegrasDeNegocio, 'Regras que o sistema deve respeitar, com exemplos.', <<<'HTML'
                <h2>Contexto</h2><p></p>
                <h2>Regras</h2><table><tbody><tr><th><p>Código</p></th><th><p>Regra</p></th><th><p>Exemplo</p></th></tr><tr><td><p>RN-01</p></td><td><p></p></td><td><p></p></td></tr><tr><td><p>RN-02</p></td><td><p></p></td><td><p></p></td></tr></tbody></table>
                <h2>Exceções</h2><p></p>
                <h2>Origem</h2><p>Quem definiu a regra e quando (lei, contrato, decisão interna).</p>
                HTML],
            ['Documentação de API', TipoDocumento::DocumentacaoDeApi, 'Endpoints, autenticação, parâmetros, respostas e erros.', <<<'HTML'
                <h2>Visão geral</h2><p>URL base, versão e formato.</p>
                <h2>Autenticação</h2><p></p>
                <h2>Endpoints</h2><h3>GET /recurso</h3><p>Descrição.</p>
                <table><tbody><tr><th><p>Parâmetro</p></th><th><p>Tipo</p></th><th><p>Obrigatório</p></th><th><p>Descrição</p></th></tr><tr><td><p></p></td><td><p></p></td><td><p></p></td><td><p></p></td></tr></tbody></table>
                <p>Exemplo de resposta:</p><pre><code>{
                  "id": 1
                }</code></pre>
                <h2>Erros</h2><table><tbody><tr><th><p>Código HTTP</p></th><th><p>Significado</p></th></tr><tr><td><p>422</p></td><td><p>Dados inválidos</p></td></tr></tbody></table>
                <h2>Limites de uso</h2><p></p>
                HTML],
            ['ADR — registro de decisão de arquitetura', TipoDocumento::RegistroDeDecisaoDeArquitetura, 'Contexto, decisão, alternativas e consequências.', <<<'HTML'
                <h2>Status</h2><p>Proposta / Aceita / Substituída por ADR-XX</p>
                <h2>Contexto</h2><p>Que situação exigiu uma decisão.</p>
                <h2>Decisão</h2><p>O que foi decidido.</p>
                <h2>Alternativas consideradas</h2><ul><li><p>Alternativa A — prós e contras</p></li><li><p>Alternativa B — prós e contras</p></li></ul>
                <h2>Consequências</h2><p>O que fica mais fácil e o que fica mais difícil.</p>
                HTML],
            ['Solução técnica conhecida', TipoDocumento::SolucaoConhecida, 'Problema recorrente, causa e solução validada.', <<<'HTML'
                <h2>Sintoma</h2><p>Como o problema aparece (mensagem de erro, comportamento).</p>
                <h2>Causa</h2><p></p>
                <h2>Solução</h2><ol><li><p></p></li></ol>
                <h2>Como evitar</h2><p></p>
                <div class="destaque destaque-nota"><p>Demandas e sistemas onde o problema já ocorreu.</p></div>
                HTML],
            ['Documentação de processo', TipoDocumento::ProcessoInterno, 'Descrição de um processo interno da equipe.', <<<'HTML'
                <h2>Objetivo do processo</h2><p></p>
                <h2>Participantes</h2><p></p>
                <h2>Entradas</h2><p>O que inicia o processo.</p>
                <h2>Etapas</h2><ol><li><p></p></li><li><p></p></li></ol>
                <h2>Saídas e resultado esperado</h2><p></p>
                <h2>Indicadores</h2><p>Como medir se o processo funciona.</p>
                HTML],
        ];
    }
}
