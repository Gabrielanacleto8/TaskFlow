<?php

/*
|--------------------------------------------------------------------------
| Configurações do TaskFlow
|--------------------------------------------------------------------------
|
| Valores de negócio centralizados que podem mudar com o tempo.
|
*/

return [

    // Quantidade padrão de itens exibidos por página nas tabelas.
    'itens_por_pagina' => (int) env('TASKFLOW_ITENS_POR_PAGINA', 10),

    // Opções do seletor "Por página" exibido abaixo das tabelas.
    'opcoes_de_itens_por_pagina' => [10, 25, 50, 100],

    // Quantidade máxima de demandas concluídas exibidas na coluna "Concluída" do Kanban
    // (as mais recentes). As demais continuam acessíveis pela tabela.
    'limite_concluidas_kanban' => (int) env('TASKFLOW_LIMITE_CONCLUIDAS_KANBAN', 30),

    // Quantidade de demandas atrasadas listadas no dashboard.
    'limite_atrasadas_dashboard' => 5,

    'dashboard' => [
        // Semanas exibidas no gráfico de evolução (criadas x concluídas).
        'semanas_na_evolucao' => 12,

        // Meses exibidos no gráfico "Abertas x Encerradas por mês".
        'meses_na_evolucao' => 12,

        // Janela dos indicadores recentes (abertas, entregues, tempo médio e taxa de entrega).
        'dias_do_periodo_recente' => 90,

        // Itens exibidos nos rankings (módulos mais solicitados, quem mais abre solicitações).
        'limite_do_ranking' => 8,

        // Empresas/responsáveis exibidos nos gráficos; os demais são somados em uma linha "Outros".
        'limite_de_grupos' => 8,
    ],

    // Central de Documentação.
    'documentacao' => [
        // Áreas do menu: cada uma é uma visão dos documentos por tipo (um tipo pode estar em mais de uma).
        'areas' => [
            'tecnica' => [
                'rotulo' => 'Documentação técnica',
                'tipos' => ['documentacao_tecnica', 'documentacao_de_api', 'documentacao_de_banco_de_dados', 'adr', 'documentacao_de_integracao'],
            ],
            'manuais' => [
                'rotulo' => 'Manuais e procedimentos',
                'tipos' => ['manual', 'procedimento_operacional', 'tutorial', 'processo_interno'],
            ],
            'conhecimento' => [
                'rotulo' => 'Base de conhecimento',
                'tipos' => ['solucao_conhecida', 'tutorial', 'regras_de_negocio', 'documentacao_funcional'],
            ],
        ],

        // Fluxo de publicação: com revisão, o documento passa por "Em revisão" antes de "Aguardando aprovação".
        'fluxo' => [
            'etapa_de_revisao' => (bool) env('TASKFLOW_DOCS_ETAPA_DE_REVISAO', true),
            // Se falso, quem escreveu o rascunho não pode aprovar a própria publicação.
            'autor_pode_aprovar' => (bool) env('TASKFLOW_DOCS_AUTOR_PODE_APROVAR', true),
        ],

        'revisao' => [
            // Frequências oferecidas no cadastro (em dias).
            'frequencias' => [30 => 'Mensal', 90 => 'Trimestral', 180 => 'Semestral', 365 => 'Anual'],
            // Com quantos dias de antecedência o documento aparece como "próximo da revisão".
            'dias_de_antecedencia_do_alerta' => 15,
        ],

        // Anexos dos documentos (disco privado "local"). Imagens do editor também são anexos.
        'anexos' => [
            'tamanho_maximo_kb' => (int) env('TASKFLOW_DOCS_ANEXO_TAMANHO_MAXIMO_KB', 20480),
            'limite_por_envio' => 10,
            'extensoes_permitidas' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'txt', 'csv', 'md', 'json', 'xml', 'zip', 'png', 'jpg', 'jpeg', 'gif', 'webp'],
            // Formatos exibidos no navegador; os demais são sempre baixados.
            'exibicao_no_navegador' => ['application/pdf', 'image/png', 'image/jpeg', 'image/gif', 'image/webp', 'text/plain'],
        ],

        // Intervalo do salvamento automático do rascunho no editor (milissegundos sem digitar).
        'intervalo_do_salvamento_automatico_ms' => 1500,

        // Resultados por grupo na pesquisa global.
        'resultados_por_grupo_na_pesquisa' => 8,
    ],

    // Imagens anexadas às demandas (guardadas no disco privado "local").
    'imagens' => [
        // Tamanho máximo de cada imagem, em kilobytes. O PHP também precisa aceitar esse tamanho
        // (upload_max_filesize e post_max_size no php.ini).
        'tamanho_maximo_kb' => (int) env('TASKFLOW_IMAGEM_TAMANHO_MAXIMO_KB', 5120),

        // Máximo de imagens por envio e por demanda.
        'limite_por_envio' => 10,
        'limite_por_demanda' => 30,

        // Formatos aceitos. SVG fica de fora de propósito: pode conter scripts.
        'extensoes_permitidas' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
    ],

    // Segurança da autenticação.
    'seguranca' => [
        // Tentativas de login: por conta (e-mail + IP), por conta (qualquer IP) e por IP (qualquer conta).
        'login' => [
            'tentativas_por_conta_e_ip' => 5,
            'tentativas_por_conta' => 20,
            'tentativas_por_ip' => 50,
            // Janela das contagens, em segundos.
            'janela_em_segundos' => 900,
        ],

        // Administradores precisam configurar a autenticação em dois fatores (padrão: só em produção).
        'dois_fatores_obrigatorio_para_administradores' => (bool) env('TASKFLOW_2FA_OBRIGATORIO_ADMIN', env('APP_ENV') === 'production'),

        // Tempo para digitar o código do segundo fator depois de informar a senha.
        'dois_fatores_validade_do_desafio_em_segundos' => 300,

        // Senhas: verifica em produção se a senha aparece em vazamentos conhecidos (Have I Been Pwned,
        // por k-anonimato: só os 5 primeiros caracteres do hash SHA-1 saem do servidor).
        'verificar_senhas_vazadas' => (bool) env('TASKFLOW_VERIFICAR_SENHAS_VAZADAS', env('APP_ENV') === 'production'),

        // Proxies reversos/balanceadores confiáveis (IPs separados por vírgula, ou "*").
        // Necessário para reconhecer HTTPS e o IP real do cliente atrás de um proxy.
        'proxies_confiaveis' => env('TRUSTED_PROXIES'),
    ],

    // Cofre de senhas: credenciais (logins, senhas, chaves de API) guardadas criptografadas.
    'cofre' => [
        // Chave própria do cofre, separada da APP_KEY (gere com "php artisan cofre:gerar-chave").
        // Perder esta chave significa perder todos os segredos guardados: mantenha uma cópia segura.
        'chave' => env('COFRE_CHAVE'),

        // Chaves antigas, separadas por vírgula: ainda decifram os dados até "php artisan cofre:trocar-chave".
        'chaves_anteriores' => array_values(array_filter(explode(',', (string) env('COFRE_CHAVES_ANTERIORES', '')))),

        // Por quanto tempo um segredo revelado fica visível na tela.
        'segundos_visivel' => 30,

        // Registros de acesso exibidos nos detalhes de cada credencial.
        'registros_nos_detalhes' => 50,
    ],

    // Dados do usuário administrador inicial, criado pelo seeder.
    'administrador' => [
        'nome' => env('ADMINISTRADOR_NOME', 'Administrador'),
        'email' => env('ADMINISTRADOR_EMAIL'),
        'senha' => env('ADMINISTRADOR_SENHA'),
    ],

];
