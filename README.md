# TaskFlow — Gerenciador de demandas de desenvolvimento

> **Projeto 100% open source.** Código-fonte disponível publicamente. Fique à vontade para usar, modificar e contribuir.

Ferramenta simples para acompanhar demandas de desenvolvimento por **empresa**, **responsável** e **status**,
com dashboard, quadro Kanban (arrastar e soltar), tabela com filtros e histórico de movimentações.

A identidade visual segue a do projeto **Clinic** (marca em grafite, painéis arredondados, modo escuro por
remapeamento da paleta em `resources/css/tema-escuro.css`).

## Tecnologias

- PHP 8.3+ (testado com 8.4) · Laravel 13
- MySQL 8.4 (via Docker Compose)
- Blade, Tailwind CSS 4, JavaScript (módulos ES) e SortableJS
- React 19 + TypeScript e Radix UI para as tabelas de dados (`resources/js/grade`), com Vite
- PHPUnit 12

## Instalação

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Edite o `.env`:

| Variável | Uso |
| --- | --- |
| `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Banco MySQL (o Docker Compose usa os mesmos valores). Defina uma senha forte. |
| `ADMINISTRADOR_NOME`, `ADMINISTRADOR_EMAIL`, `ADMINISTRADOR_SENHA` | Usuário administrador inicial criado pelo seeder (senha com 12+ caracteres). |
| `APP_TIMEZONE` | Fuso horário (padrão `America/Sao_Paulo`). |

Suba o banco, crie as tabelas e o administrador, e compile os assets:

```bash
docker compose -p taskflow up -d          # MySQL em 127.0.0.1:${DB_PORT}; cria também o banco <DB_DATABASE>_testes
php artisan migrate --seed
npm run build                              # ou "npm run dev" durante o desenvolvimento
composer servir                            # servidor em http://127.0.0.1:8000
```

`composer servir` sobe o servidor embutido do PHP com limites de upload compatíveis com as imagens
(`upload_max_filesize=6M`, `post_max_size=64M`, `max_file_uploads=20`). Com `php artisan serve` valem os
limites do `php.ini` local (geralmente 2 MB por arquivo). Em produção, configure esses valores no PHP-FPM.

Dados fictícios para explorar o sistema (somente fora de produção):

```bash
php artisan db:seed --class=DemonstracaoSeeder
```

### Produção

Use `APP_ENV=production` e `APP_DEBUG=false` (nenhum detalhe interno é exibido ao usuário; os erros vão para o log),
`php artisan migrate --force`, `npm run build` e `php artisan optimize`.

Checklist de segurança da implantação:

| Item | Como |
| --- | --- |
| Sem modo debug | `APP_DEBUG=false` — com `APP_ENV=production` e debug ligado, o sistema se recusa a responder. |
| HTTPS obrigatório | Certificado TLS no servidor web; `APP_URL=https://...`. Em produção as URLs são geradas com HTTPS e o HSTS é enviado. |
| Proxy reverso / balanceador | `TRUSTED_PROXIES=<IP do proxy>` para reconhecer HTTPS e o IP real do cliente (usado nos limites de login). |
| Cookies e sessão | `SESSION_SECURE_COOKIE` e `SESSION_ENCRYPT` já ficam ligados em produção. |
| Logs | `LOG_LEVEL=warning` (ou `info` para manter os registros de login e logout). |
| Versão do PHP oculta | `expose_php = Off` no `php.ini`. |
| Dois fatores | Obrigatório para administradores em produção (`TASKFLOW_2FA_OBRIGATORIO_ADMIN`). Cada administrador configura em **Segurança da conta**. |
| Senhas | Mínimo de 12 caracteres com letras e números; em produção, senhas encontradas em vazamentos públicos são recusadas (consulta por k-anonimato ao Have I Been Pwned; desligue com `TASKFLOW_VERIFICAR_SENHAS_VAZADAS=false` se o servidor não tiver acesso à internet). |
| Backup | Backup automatizado e testado do banco **e** da pasta `storage/app/private` (imagens e anexos), guardado fora do servidor. |

## Testes

Os testes usam o banco `taskflow_testes` (criado automaticamente pelo container MySQL).

```bash
php artisan test
vendor/bin/pint --dirty    # formatação dos arquivos PHP alterados
npm run typecheck          # TypeScript
```

## Contribuindo

Contribuições são bem-vindas! Leia o [guia de contribuição](CONTRIBUTING.md) (fork, branches, commits e Pull Requests) e o
[Código de Conduta](CODE_OF_CONDUCT.md). Vulnerabilidades devem ser relatadas conforme o [SECURITY.md](SECURITY.md).
O histórico de mudanças está no [CHANGELOG](CHANGELOG.md).

## Funcionalidades

- **Menu lateral recolhível**: em telas grandes, o botão no topo da página, à esquerda do título, recolhe o menu para uma faixa só com ícones; a escolha fica salva no navegador.
- **Acesso por empresa**: cada usuário vê apenas as demandas das empresas liberadas no seu cadastro
  (ou de todas, com a opção "Todas as empresas"; administradores sempre acessam todas). Demandas de outras
  empresas não aparecem em listas, gráficos nem por link direto (404). O responsável de uma demanda precisa ter acesso à empresa dela.
- **Dashboard**: indicadores por status; indicadores dos últimos 90 dias (abertas, entregues, tempo médio de entrega e % resolvido);
  gráfico "Abertas x Encerradas por mês" (12 meses, com a razão encerradas ÷ abertas abaixo de cada mês); rankings de
  módulos mais solicitados e de quem mais abre solicitações; lista de atrasadas. Tudo respeita os filtros.
- **Histórico**: demandas concluídas saem do Acompanhamento (tabela) e ficam no Histórico, com pesquisa, filtros de coluna
  (inclusive o período de conclusão) e indicação de entrega após o prazo. Reabrir devolve a demanda ao Acompanhamento.
  No Quadro, a coluna Concluída continua como destino do arraste, com as mais recentes e o link para o Histórico.
- **Acompanhamento**: um módulo, duas visualizações (Quadro Kanban com arrastar e soltar, e Tabela). A última escolhida é lembrada.
  - No Quadro e no Dashboard: bloco de filtros (busca, empresa, responsável, tipo, status, prioridade, conclusão, período, atrasadas).
  - Na Tabela: **filtro por coluna estilo Excel** — o funil de cada cabeçalho abre a lista de valores com pesquisa,
    "Selecionar tudo" e ordenação; aceita vários valores por coluna (ex.: dois status ao mesmo tempo). Título filtra por texto,
    Prazo por situação (atrasadas, no prazo, sem prazo) e "Criada em" por período. Os filtros ativos aparecem acima da tabela,
    cada um removível. Clicar numa linha abre os detalhes.
- **Demandas**: tipo (desenvolvimento novo, melhoria, correção ou treinamento), módulo do sistema (obrigatório, com sugestões dos já usados), imagens anexadas (arquivo, colar ou arrastar),
  histórico de status, conclusão e reabertura.

## Estrutura do banco

| Tabela | Colunas principais |
| --- | --- |
| `empresas` | `id`, `nome` (único), `ativo`, `criado_em`, `atualizado_em` |
| `usuarios` | `id`, `nome`, `email` (único), `senha` (hash), `ativo`, `administrador`, `acessa_todas_as_empresas`, `remember_token`, `criado_em`, `atualizado_em` |
| `empresa_usuario` | `empresa_id` → empresas, `usuario_id` → usuarios (ambos em cascata; chave primária composta), `criado_em` |
| `demandas` | `id`, `titulo`, `descricao`, `tipo`, `modulo`, `empresa_id` → empresas, `responsavel_id` → usuarios, `status`, `prioridade`, `prazo`, `concluida_em`, `criado_em`, `atualizado_em` |
| `imagens_demanda` | `id`, `demanda_id` → demandas (cascata), `usuario_id` → usuarios (nulo se excluído), `caminho` (único), `nome_original`, `tipo_mime`, `tamanho_em_bytes`, `criado_em` |
| `historico_movimentacoes` | `id`, `demanda_id` → demandas (cascata), `status_anterior` (nulo na criação), `status_novo`, `usuario_id` → usuarios, `movimentado_em` |

- Empresas e usuários com demandas vinculadas não podem ser excluídos (FK `RESTRICT` + validação com mensagem amigável); devem ser inativados.
- Uma constraint `CHECK` garante no próprio MySQL que só demandas concluídas têm `concluida_em`.
- Índices: (`empresa_id`, `status`), (`responsavel_id`, `status`), (`status`, `prazo`), (`tipo`, `status`), (`empresa_id`, `modulo`), `criado_em`, (`demanda_id`, `movimentado_em`), (`demanda_id`, `criado_em`) nas imagens.
- As imagens ficam no disco privado (`storage/app/private/demandas/{id}`) e só são entregues a usuários autenticados com acesso à demanda.

## Regras principais

- Status: A fazer, Em andamento, Em revisão, Aguardando, Concluída (`App\Enums\StatusDemanda`).
- Toda mudança de status passa pelo `App\Services\DemandaService`, em transação: atualiza `concluida_em` e grava o histórico.
- Reabrir uma demanda a devolve para "A fazer", limpa a data de conclusão e preserva o histórico.
- Atrasada = prazo anterior a hoje e não concluída.
- Empresas e usuários inativos não aparecem em novos cadastros (na edição, o vínculo atual é mantido).
- Perfis: todo usuário ativo consulta, cria e movimenta demandas; **administradores** também gerenciam empresas e usuários e excluem demandas.
- Configurações de negócio centralizadas em `config/taskflow.php` (itens por página, limite de concluídas no Kanban, gráficos e limites de imagens).
