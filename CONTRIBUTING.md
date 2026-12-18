# Contribuindo com o TaskFlow

Obrigado pelo interesse em contribuir! Este guia explica como preparar o ambiente, propor mudanças e como elas são revisadas.
Ao participar, você concorda em seguir o [Código de Conduta](CODE_OF_CONDUCT.md).

> **Abrir um Pull Request não significa que a alteração será aceita automaticamente.** Toda contribuição passa por
> revisão do responsável pelo projeto e pelas verificações automáticas, e pode receber pedidos de ajuste ou ser recusada.

## Antes de começar

- Procure uma [issue](https://github.com/Gabrielanacleto8/TaskFlow/issues) existente sobre o assunto. Para mudanças grandes
  (novas funcionalidades, regras de negócio, banco de dados), **abra uma issue e converse antes de programar**.
- Vulnerabilidades de segurança **não** devem ser relatadas em issues públicas: veja o [SECURITY.md](SECURITY.md).
- Nunca inclua senhas, tokens, chaves, arquivos `.env` ou dados reais de clientes em código, issues ou Pull Requests.

## Fluxo de contribuição

1. Faça um **Fork** do repositório (botão *Fork* no GitHub).
2. Clone o seu Fork e crie uma **branch** a partir de `main`.
3. Implemente a alteração, com testes.
4. Execute os testes e as verificações localmente.
5. Envie a branch ao seu Fork e abra um **Pull Request** para `main`.
6. O GitHub Actions executa as verificações automáticas.
7. O responsável pelo projeto revisa o código e pode pedir ajustes.
8. Com as verificações aprovadas e a revisão concluída, a alteração pode ser incorporada à `main`.

A `main` não recebe alterações diretas: tudo entra por Pull Request.

## Configurando o ambiente

Requisitos: PHP 8.3+ (testado com 8.4) com as extensões usuais do Laravel, Composer, Node.js 22+ e Docker (para o MySQL).

```bash
# 1. Fork e clone
git clone https://github.com/<seu-usuario>/TaskFlow.git
cd TaskFlow
git remote add upstream https://github.com/Gabrielanacleto8/TaskFlow.git

# 2. Dependências
composer install
npm install

# 3. Variáveis de ambiente
cp .env.example .env
php artisan key:generate
php artisan cofre:gerar-chave      # grava a chave do Cofre de senhas (COFRE_CHAVE) no .env
```

Edite o `.env` com valores **seus** (nunca versione esse arquivo): defina `DB_PASSWORD`, `ADMINISTRADOR_EMAIL`
e `ADMINISTRADOR_SENHA` (12+ caracteres). O significado de cada variável está no [README](README.md#instalação).

```bash
# 4. Banco de dados (MySQL via Docker; cria também o banco <DB_DATABASE>_testes)
docker compose -p taskflow up -d
php artisan migrate --seed

# 5. Assets e servidor
npm run dev            # em um terminal (ou "npm run build" para compilar uma vez)
composer servir        # em outro: http://127.0.0.1:8000
```

Dados fictícios para explorar o sistema (somente fora de produção): `php artisan db:seed --class=DemonstracaoSeeder`.

## Executando os testes e verificações

Os testes usam o banco `taskflow_testes` (criado pelo container MySQL).

```bash
php artisan test            # testes automatizados (PHPUnit)
vendor/bin/pint --dirty     # formata os arquivos PHP que você alterou
npm run typecheck           # TypeScript (grade de dados em React)
npm run build               # compila os assets
```

O GitHub Actions executa os mesmos passos em cada Pull Request: sintaxe do PHP, formatação (Pint) dos arquivos alterados,
TypeScript, testes, build e uma verificação informativa de dependências vulneráveis. Corrija as falhas antes de pedir revisão.

## Branches

Use o prefixo conforme o tipo de trabalho, seguido de uma descrição curta em minúsculas e com hífens:

| Prefixo | Uso | Exemplo |
| --- | --- | --- |
| `feature/` | novas funcionalidades | `feature/filtro-por-prazo` |
| `fix/` | correções | `fix/prazo-na-tabela` |
| `refactor/` | refatorações sem mudança de comportamento | `refactor/servico-de-demandas` |
| `docs/` | documentação | `docs/guia-de-instalacao` |
| `test/` | testes | `test/acesso-por-empresa` |

```bash
git checkout main
git pull upstream main
git checkout -b feature/minha-melhoria
```

## Commits

Seguimos o [Conventional Commits](https://www.conventionalcommits.org/pt-br/v1.0.0/): `tipo: descrição no imperativo, em minúsculas`.

| Tipo | Uso |
| --- | --- |
| `feat` | nova funcionalidade |
| `fix` | correção |
| `refactor` | refatoração |
| `docs` | documentação |
| `test` | testes |
| `chore` | manutenção (dependências, configuração, CI) |

Exemplos: `feat: filtra demandas por período de conclusão` · `fix: corrige cálculo de demandas atrasadas`.
Prefira commits pequenos e focados; use o corpo da mensagem para explicar o *porquê* quando não for óbvio.

## Mantendo o Fork atualizado

```bash
git fetch upstream
git checkout main
git merge --ff-only upstream/main
git push origin main
# na sua branch de trabalho:
git checkout feature/minha-melhoria
git rebase main
```

## Abrindo o Pull Request

1. Envie a branch: `git push -u origin feature/minha-melhoria`.
2. No GitHub, abra o Pull Request do seu Fork para a `main` deste repositório e preencha o modelo.
3. Descreva o que mudou e por quê, como testar e referencie a issue (`Closes #123`).
4. Mantenha o Pull Request pequeno e focado em um único assunto.
5. Responda aos comentários da revisão com novos commits na mesma branch.

## Padrões do projeto

- **Arquitetura:** Laravel com Blade; regras de negócio em `app/Services`, autorização em `app/Policies`, validação em `app/Http/Requests`.
  As tabelas de dados são definidas no PHP (`app/Tabelas`) e exibidas por uma grade em React (`resources/js/grade`).
- **Idioma:** nomes de classes, métodos, rotas, mensagens e comentários em português, como no restante do código.
- **Segurança:** toda alteração de dados passa por autorização e validação; nada de segredos no código (use `config/` + `.env`).
- **Testes:** corrija um bug com um teste que o reproduza; novas funcionalidades acompanham testes em `tests/Feature`.
- **Escopo:** evite refatorações gerais e mudanças de regra de negócio ou de banco de dados que não tenham sido combinadas na issue.
- **Dependências:** só adicione uma nova dependência com justificativa no Pull Request.
- **Interface:** siga os tokens e componentes existentes (`resources/css/tokens.css`, `resources/views/components`).
