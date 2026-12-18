# Changelog

Todas as mudanças relevantes deste projeto são registradas aqui.
O formato segue o [Keep a Changelog](https://keepachangelog.com/pt-BR/1.1.0/).

## [Não lançado]

### Adicionado
- Cofre de senhas: credenciais (logins, senhas, chaves de API) criptografadas com chave própria (`COFRE_CHAVE`),
  permissões por usuário, registro de acessos e comandos `cofre:gerar-chave` e `cofre:trocar-chave`.
- Tabelas de dados em React com filtros, ordenação, seletor de colunas, paginação e visões salvas por usuário.
- Guia de contribuição, Código de Conduta, política de segurança, modelos de issue e de Pull Request,
  Dependabot e workflow de integração contínua (GitHub Actions).

### Alterado
- Novo visual: tokens de design, componentes Blade e telas de empresas, usuários, histórico e documentação.
- Descrição da demanda em destaque no modal de detalhes.

### Corrigido
- Erro de sintaxe no seeder de modelos de documento, que impedia `php artisan migrate --seed`.

### Segurança
- Correções das prioridades P0 e P1 do relatório de auditoria (autenticação, autorização da documentação,
  cabeçalhos de segurança, configuração para produção).

## Versão inicial

- Gerenciamento de demandas por empresa, responsável e status, com dashboard, quadro Kanban, tabela com filtros e histórico.
- Central de Documentação com fluxo de aprovação, versões, processos e fluxogramas.
