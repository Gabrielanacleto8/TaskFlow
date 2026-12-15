# Relatório de Auditoria de Segurança — TaskFlow

| Item | Valor |
|---|---|
| Data da análise | 15/12/2026 |
| Escopo | Código-fonte (`app/`, `routes/`, `config/`, `bootstrap/`, `database/`, `resources/`), dependências (Composer/NPM), `docker-compose.yml`, configuração local (`.env` — somente nomes de variáveis, sem valores) |
| Stack | PHP 8.4 · Laravel 13.46 · MySQL 8.4 (Docker) · Vite/Tailwind · TipTap 3 · Drawflow · HTMLPurifier |
| Tipo de análise | Revisão estática manual, auditoria de dependências (`composer audit`, `npm audit`), testes dinâmicos não destrutivos contra o servidor local (`127.0.0.1:8000`) e provas de conceito automatizadas executadas **somente no banco de testes** (`taskflow_testes`) |
| Alterações no projeto | Nenhuma. O único arquivo criado é este relatório. As provas de conceito ficaram fora do repositório. |

> **Atualização (15/12/2026): correções das prioridades 0 e 1 aplicadas.** V01, V02, V03, V04, V05 e V11 foram corrigidas e cobertas por testes automatizados (`tests/Feature/SegurancaDaAutenticacaoTest.php` e `tests/Feature/AutorizacaoDaDocumentacaoTest.php`). V06 foi mitigada no código: bloqueio de `APP_DEBUG` em produção, HTTPS forçado, cookie `Secure` e sessão criptografada por padrão em produção, além de um checklist no README. A configuração efetiva do servidor e o **backup** continuam dependendo da implantação. V18 foi mitigada pela remoção do cabeçalho na aplicação. Os demais itens (prioridades 2 e 3) seguem pendentes.

> **Sigilo:** nenhuma senha, token ou chave foi reproduzida neste documento. O arquivo `.env` foi inspecionado apenas quanto à presença e ao nome das variáveis.

---

## 1. Visão geral do sistema auditado

O TaskFlow é uma aplicação web monolítica em Laravel (somente rotas `web`, sem API pública) com três áreas:

1. **Demandas** (Acompanhamento, Kanban, Histórico, imagens anexadas): isoladas por empresa por meio do escopo global `DemandasDasEmpresasAcessiveis`.
2. **Cadastros administrativos** (Usuários e Empresas): restritos ao perfil `administrador`.
3. **Central de Documentação** (documentos com fluxo de aprovação, versões, anexos, processos, etapas, fluxogramas, modelos e categorias): permissões granulares (`PermissaoDocumentacao`) e visibilidade por documento.

**Não existem no código:** módulo financeiro, integração com WhatsApp, webhooks, API REST, chamadas HTTP de saída (`Http::`, Guzzle, cURL), filas com jobs próprios nem Dockerfile da aplicação. Os itens do escopo que dependem desses componentes estão marcados como **Não aplicável** ou **Não verificado**.

---

## 2. Controles de segurança confirmados (pontos fortes)

Antes dos problemas, os controles que **funcionam** e foram verificados no código e/ou em teste:

| Controle | Evidência | Verificação |
|---|---|---|
| Senhas com bcrypt (12 rounds) | `app/Models/Usuario.php` cast `'senha' => 'hashed'`; `BCRYPT_ROUNDS=12` | Código |
| Regeneração de sessão no login e invalidação no logout | `AutenticacaoController.php:33,40-43` | Código |
| Mensagem genérica de login e *timebox* contra enumeração por tempo | `AutenticacaoController.php:28-30`; `SessionGuard` com `Timebox` | Código |
| Usuário inativado perde a sessão na próxima requisição | `app/Http/Middleware/GarantirUsuarioAtivo.php` | Código |
| CSRF ativo em todas as rotas web | POST sem token → **419** | Teste dinâmico |
| Todas as rotas internas exigem autenticação | 9 rotas sem sessão → **302 /login** | Teste dinâmico |
| Isolamento por empresa (anti-IDOR/BOLA) nas demandas | Escopo global aplicado inclusive ao *route model binding*; demanda de outra empresa → **404**; finalização em lote ignora IDs alheios (`finalizadas: 0`) | Prova de conceito |
| Recursos aninhados validados (imagem↔demanda, anexo↔documento, versão↔documento, etapa↔processo) | `abort_unless(... === ...)` nos controllers | Código |
| Usuário comum não acessa nem altera cadastro de usuários (sem escalonamento) | `UsuarioPolicy`; tentativa de se promover a administrador → **403** | Prova de conceito |
| Admin não pode se inativar, se rebaixar nem se excluir | `UsuarioRequest::after()`, `UsuarioPolicy::delete` | Código |
| Consultas parametrizadas (Eloquent) e escape de curingas `LIKE` | `addcslashes($termo, '\\%_')` em todas as buscas; `orderByRaw` só com valores fixos ou *bindings* | Código |
| Ordenação por coluna em lista branca | `FiltroDemandaRequest::COLUNAS_ORDENAVEIS`, `FiltroDocumentoRequest::COLUNAS_ORDENAVEIS` | Código |
| Mass assignment controlado | `$fillable` explícito, `validated()`/`safe()` nos controllers; `status` da demanda fora do `$fillable` | Código |
| HTML rico higienizado no servidor (HTMLPurifier com lista branca) | `<img onerror>`, `<script>`, `javascript:` e `<iframe>` removidos | Prova de conceito |
| Escape de saída no Blade; frontend usa `textContent` | `{!! !!}` só com HTML já higienizado; `@json` com flags `JSON_HEX_*` | Código + prova de conceito |
| Redirecionamento pós-AJAX limitado à mesma origem | `resources/js/modulos/notificacoes.js:55-58` | Código |
| Upload: validação pelo conteúdo (MIME real), nome aleatório (UUID), disco privado, SVG proibido | SVG renomeado para `.png`, PHP renomeado para `.jpg` e HTML renomeado para `.txt` → **422** | Prova de conceito |
| Download de anexos com `nosniff`, CSP `sandbox` e `attachment` para tipos não seguros | `AnexoDocumentoController.php:49-56` | Código |
| Banco exposto apenas em `127.0.0.1`, senha de root aleatória | `docker-compose.yml:9-13` | Código |
| `.env`, logs e SQLite fora do Git | `git check-ignore` confirmou | Comando |
| Nenhum segredo no código, seeders ou README | Seeder do admin exige senha via `.env`; seeder de demonstração bloqueado em produção | Código |
| Dependências sem vulnerabilidades conhecidas | `composer audit` e `npm audit`: **0** advisories | Ferramenta |
| Scripts de instalação NPM desativados (*supply chain*) | `.npmrc`: `ignore-scripts=true` | Código |

---

## 3. Vulnerabilidades e riscos identificados

**Legenda de status:** **Confirmada** (comprovada por teste ou por leitura inequívoca do código) · **Potencial** (depende de configuração de implantação ou de comportamento fora do código) · **Não verificada** (sem acesso para validar).

### 3.1 Tabela-resumo

| # | Vulnerabilidade | Categoria | Criticidade | Status |
|---|---|---|---|---|
| V01 | Sessões e cookie "lembrar-me" continuam válidos após troca de senha | Autenticação / Sessões | Média | Confirmada |
| V02 | Proteção contra força bruta apenas por IP, sem bloqueio por conta | Autenticação | Média | Confirmada |
| V03 | "Duplicar documento" expõe o rascunho não publicado a quem só pode ler a versão publicada | Autorização / Vazamento de dados | Média | Confirmada |
| V04 | Segregação de funções no fluxo de aprovação contornável (editor se torna responsável e aprova a revisão; autor pode aprovar o próprio documento) | Autorização / Integridade | Média | Confirmada |
| V05 | Ausência de cabeçalhos de segurança HTTP (CSP, anti-clickjacking, HSTS, Referrer-Policy) | Configuração / Código | Média | Confirmada |
| V06 | Padrões inseguros para produção (debug, HTTPS, cookie seguro, criptografia de sessão) | Infraestrutura / Configuração | Média | Potencial |
| V07 | Busca e listagens consultam o rascunho, revelando título, resumo e texto não publicados | Autorização / Vazamento de dados | Baixa | Confirmada |
| V08 | Fluxograma revela o título de documento que o usuário não pode ver | Autorização / Vazamento de dados | Baixa | Confirmada |
| V09 | JSON do editor gravado sem validação nem higienização no servidor | Código / XSS (mitigado no cliente) | Baixa | Potencial |
| V10 | Trilha de auditoria incompleta e apagável em cascata | Logs e auditoria | Baixa | Confirmada |
| V11 | Política de senha fraca e ausência de 2FA | Autenticação | Baixa | Confirmada |
| V12 | Nomes de todos os usuários expostos a qualquer usuário, inclusive de outras empresas | LGPD / Exposição de dados | Baixa | Confirmada |
| V13 | Sem cotas de armazenamento e sem *rate limit* na maioria das rotas de escrita e upload | Disponibilidade / API | Baixa | Confirmada |
| V14 | Desvincular documento/processo de uma demanda não verifica a visibilidade do documento | Autorização | Baixa | Confirmada |
| V15 | Rotas `storage.local` (GET/PUT) habilitadas sem uso | Superfície de ataque | Baixa | Confirmada |
| V16 | Ajustes no Docker/MySQL (senha na linha de comando, imagem sem *digest*, privilégios amplos) | Infraestrutura / Banco | Baixa | Confirmada |
| V17 | Logs sem rotação, em nível *debug*, compartilhados com os testes; `.env` legível por outros usuários do SO | Logs / Infraestrutura | Baixa | Confirmada (ambiente local) |
| V18 | Cabeçalho `X-Powered-By` expõe a versão do PHP | Exposição de informação | Baixa | Potencial |
| V19 | Dependências: Drawflow com manutenção limitada, *patch* do Laravel pendente, Composer desatualizado | Dependências | Baixa | Potencial |
| V20 | Permissões da Documentação sem tela de gestão e sem testes de autorização do módulo | Governança de acesso | Baixa | Confirmada |
| V21 | Troca de e-mail do usuário sem verificação | Autenticação | Baixa | Confirmada |

### 3.2 Detalhamento

---

#### V01 — Sessões e cookie "lembrar-me" continuam válidos após troca de senha

| Campo | Descrição |
|---|---|
| Categoria | Autenticação / Sessões |
| Criticidade | **Média** |
| Arquivo | `routes/web.php`; `bootstrap/app.php`; `app/Http/Controllers/UsuarioController.php` |
| Linha | `routes/web.php:31` (grupo `['auth', 'usuario.ativo']`, sem `auth.session`); `UsuarioController.php:75` (`$usuario->update(...)`) |
| Evidência | Quando o administrador troca a senha de um usuário, o hash muda, mas **nenhuma sessão é invalidada**: o middleware `AuthenticateSession` (`auth.session`) não está aplicado. A prova de conceito confirmou que as rotas usam somente `web, auth, usuario.ativo`. O `remember_token` também não é rotacionado, e o login aceita "lembrar-me" (`AutenticacaoController.php:27`), cujo cookie dura cerca de 400 dias por padrão. Não existe opção "encerrar outras sessões". |
| Impacto | Quem roubou a sessão ou o cookie "lembrar-me" de uma vítima mantém o acesso mesmo depois que a senha for trocada, que é justamente a reação esperada a um incidente. Só a inativação do usuário corta o acesso. |
| Recomendação | Aplicar `auth.session` ao grupo autenticado. Na troca de senha, rotacionar o `remember_token` e apagar as sessões do usuário (tabela `sessions`, coluna `user_id`). Avaliar reduzir a duração do "lembrar-me" ou removê-lo. |
| Status | **Confirmada** |

---

#### V02 — Proteção contra força bruta apenas por IP

| Campo | Descrição |
|---|---|
| Categoria | Autenticação |
| Criticidade | **Média** |
| Arquivo | `routes/web.php`; `app/Http/Controllers/AutenticacaoController.php` |
| Linha | `routes/web.php:26-28` (`throttle:5,1`); `AutenticacaoController.php:27-31` |
| Evidência | O limite é de 5 tentativas por minuto **por IP** (para visitantes, o *throttle* do Laravel usa o IP como chave). Teste dinâmico: as tentativas 1 a 5 retornaram 422 e as tentativas 6 e 7 retornaram 429. Não há limite por conta (e-mail), bloqueio progressivo, CAPTCHA, alerta nem registro de falhas de login. |
| Impacto | Cerca de 7.200 tentativas por dia por IP; com vários IPs (botnet ou proxies), a tentativa de senhas contra uma mesma conta não tem limite. Combinado com a política de senha fraca (V11), o risco aumenta. |
| Recomendação | Usar `RateLimiter` com chave composta (`email|ip`) mais um limite global por e-mail, com *backoff* exponencial. Registrar falhas (evento `Illuminate\Auth\Events\Failed`) e alertar quando houver picos. Avaliar CAPTCHA após N falhas. |
| Status | **Confirmada** (teste dinâmico) |

---

#### V03 — "Duplicar documento" expõe o rascunho não publicado

| Campo | Descrição |
|---|---|
| Categoria | Autorização / Vazamento de dados |
| Criticidade | **Média** |
| Arquivo | `app/Policies/DocumentoPolicy.php`; `app/Services/Documentacao/DocumentoService.php` |
| Linha | `DocumentoPolicy.php:65-68`; `DocumentoService.php:127-145` (linha 130: `replicate(...)`) |
| Evidência | Leitores sem `editar_documentos`/`aprovar_documentos` só devem ver a **versão publicada** (`Documento::rascunhoVisivelPara`, `DocumentoController::show`). A ação `duplicar`, porém, exige apenas `criar_documentos` + `view` e copia o **conteúdo atual do rascunho** (`conteudo`, `conteudo_html`, `conteudo_texto`, título, resumo) para um documento novo, cujo autor é o próprio leitor. Prova de conceito: leitor com `visualizar` + `criar` duplicou um documento publicado e leu na cópia o texto `SEGREDO-RASCUNHO`, que não aparecia na leitura do original. |
| Impacto | Exposição de alterações ainda não revisadas ou aprovadas (rascunhos podem conter informação sensível ou incorreta). Exige o perfil específico "pode criar, mas não editar ou aprovar". |
| Recomendação | Na duplicação, copiar a **versão publicada** quando o usuário não puder ver o rascunho (`rascunhoVisivelPara`), ou exigir essa permissão na policy `duplicar`. |
| Status | **Confirmada** (prova de conceito) |

---

#### V04 — Segregação de funções contornável no fluxo de aprovação

| Campo | Descrição |
|---|---|
| Categoria | Autorização / Integridade do fluxo |
| Criticidade | **Média** |
| Arquivo | `app/Policies/DocumentoPolicy.php`; `app/Http/Requests/Documentacao/DocumentoRequest.php`; `config/taskflow.php` |
| Linha | `DocumentoPolicy.php:79-83` e `99-104`; `DocumentoRequest.php:49-50`; `config/taskflow.php:66` |
| Evidência | (a) A etapa de revisão (`revisar`) é liberada para quem tem `aprovar_documentos` **ou** para o `responsavel_id` do documento. Quem tem só `editar_documentos` pode alterar as propriedades e definir **a si mesmo** como responsável (não há regra impedindo) e, em seguida, aprovar a revisão. Prova de conceito: antes, a decisão retornou **403**; depois da autoatribuição, **200**, e o status mudou para `aguardando_aprovacao`. O mesmo atalho vale para `registrarRevisaoPeriodica`. (b) `autor_pode_aprovar` vem `true` por padrão, então o autor com `aprovar_documentos` publica o próprio texto sem uma segunda pessoa. |
| Impacto | O controle "quatro olhos" da revisão perde eficácia; documentos podem avançar no fluxo sem um revisor independente. |
| Recomendação | Permitir alterar `responsavel_id` só a quem tem `aprovar_documentos` (ou registrar e exigir aprovação dessa mudança). Impedir que quem editou o rascunho revise a mesma rodada. Avaliar `TASKFLOW_DOCS_AUTOR_PODE_APROVAR=false` como padrão. |
| Status | **Confirmada** (prova de conceito) |

---

#### V05 — Ausência de cabeçalhos de segurança HTTP

| Campo | Descrição |
|---|---|
| Categoria | Configuração / Código |
| Criticidade | **Média** |
| Arquivo | `bootstrap/app.php` (nenhum middleware de cabeçalhos) |
| Linha | `bootstrap/app.php:19-26` |
| Evidência | Resposta de `/login` (teste dinâmico): não há `Content-Security-Policy`, `X-Frame-Options`/`frame-ancestors`, `Strict-Transport-Security`, `Referrer-Policy` nem `Permissions-Policy`. A única CSP do sistema está no download de anexos. |
| Impacto | Clickjacking: as páginas podem ser embutidas em `iframe` de terceiros e induzir cliques em ações como "Finalizar", "Excluir" ou "Publicar". Sem CSP, falta uma segunda camada caso surja uma falha de XSS. Sem HSTS, há risco de *downgrade* para HTTP em produção. |
| Recomendação | Criar um middleware global com `X-Frame-Options: DENY` (ou `frame-ancestors 'none'`), `Referrer-Policy: strict-origin-when-cross-origin`, `X-Content-Type-Options: nosniff`, CSP com `script-src 'self'` (os assets vêm do Vite) e HSTS em produção. |
| Status | **Confirmada** (teste dinâmico) |

---

#### V06 — Padrões inseguros para produção

| Campo | Descrição |
|---|---|
| Categoria | Infraestrutura / Configuração |
| Criticidade | **Média** |
| Arquivo | `.env.example`; `config/session.php`; `.env` (local) |
| Linha | `.env.example:2` (`APP_ENV=local`), `:4` (`APP_DEBUG=true`), `:22` (`LOG_LEVEL=debug`), `:33` (`SESSION_ENCRYPT=false`); `config/session.php:172` (`'secure' => env('SESSION_SECURE_COOKIE')`, sem padrão) |
| Evidência | O modelo de ambiente e o `.env` local usam debug ativo. O cookie de sessão foi emitido **sem a flag `Secure`** (teste dinâmico). Não há `URL::forceScheme('https')`, configuração de *trusted proxies* nem arquivo de configuração de produção no repositório. |
| Impacto | Se a implantação copiar o `.env.example`, a página de erro do Laravel expõe *stack traces*, caminhos, consultas SQL e variáveis de ambiente. Sem `Secure`/HTTPS, o cookie de sessão pode trafegar em texto claro. |
| Recomendação | Documentar e validar no deploy: `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=warning`, `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`, HTTPS obrigatório e `trustProxies` conforme o balanceador. Considerar uma checagem no *boot* que falhe se `APP_DEBUG=true` em produção. |
| Status | **Potencial** (depende da implantação; não há ambiente de produção no escopo) |

---

#### V07 — Busca e listagens consultam o rascunho

| Campo | Descrição |
|---|---|
| Categoria | Autorização / Vazamento de dados |
| Criticidade | **Baixa** |
| Arquivo | `app/Models/Documento.php`; `app/Services/Documentacao/DocumentoService.php`; `app/Http/Controllers/Documentacao/PesquisaController.php`; `DocumentoController.php` |
| Linha | `Documento.php:254-269` (linha 261 busca em `conteudo_texto`); `DocumentoService.php:107-110, 229` (rascunho grava `titulo`/`conteudo_texto` na própria tabela); `PesquisaController.php:78-99` |
| Evidência | As colunas `titulo`, `resumo` e `conteudo_texto` de `documentos` refletem o **rascunho**, não a versão publicada. A busca e as listagens usam essas colunas para todos os usuários. Prova de conceito: um leitor sem acesso ao rascunho pesquisou `SEGREDO-RASCUNHO` (texto que só existe no rascunho) e o documento apareceu no resultado. Isso funciona como um oráculo que revela o conteúdo palavra por palavra. Títulos e resumos alterados no rascunho também aparecem nas listagens. |
| Impacto | Vazamento parcial de conteúdo não publicado para leitores. |
| Recomendação | Para quem não pode ver rascunhos, pesquisar e exibir os campos da **versão publicada** (`versoes_documentos`), por exemplo com uma coluna de texto publicado indexada ou um *join* com `versao_publicada_id`. |
| Status | **Confirmada** (prova de conceito) |

---

#### V08 — Fluxograma revela título de documento sem permissão

| Campo | Descrição |
|---|---|
| Categoria | Autorização / Vazamento de dados |
| Criticidade | **Baixa** |
| Arquivo | `app/Models/Fluxograma.php`; `app/Http/Controllers/Documentacao/FluxogramaController.php` |
| Linha | `Fluxograma.php:53-61` (visibilidade considera só o processo); `FluxogramaController.php:29` e `75` (`with/load('documento:id,titulo')` sem filtro) |
| Evidência | O fluxograma criado por quem enxerga o documento continua visível a todos com `visualizar_documentos`, e a relação `documento` é carregada sem `visiveisPara`. Prova de conceito: um documento **privado** devolveu **403** ao leitor, mas o título `TITULO-PRIVADO` apareceu na página do fluxograma. |
| Impacto | Exposição de títulos de documentos privados ou de outras empresas. |
| Recomendação | Carregar `documento` com `fn ($q) => $q->visiveisPara($usuario)` e/ou incluir a visibilidade do documento no `scopeVisiveisPara` do fluxograma. |
| Status | **Confirmada** (prova de conceito) |

---

#### V09 — JSON do editor gravado sem validação no servidor

| Campo | Descrição |
|---|---|
| Categoria | Código / XSS armazenado (mitigado no cliente) |
| Criticidade | **Baixa** |
| Arquivo | `app/Http/Requests/Documentacao/SalvarRascunhoRequest.php`; `app/Services/Documentacao/DocumentoService.php`; `resources/views/documentacao/documentos/editor.blade.php`; `resources/js/modulos/editor-documento.js` |
| Linha | `SalvarRascunhoRequest.php:21` (`'conteudo' => ['nullable','array']`); `DocumentoService.php:107`; `editor.blade.php:29`; `editor-documento.js:68-78` |
| Evidência | O HTML é higienizado (HTMLPurifier), mas o JSON estruturado do TipTap é gravado **como enviado** e é a fonte que o editor carrega para os próximos editores. Prova de conceito: um link `javascript:alert(document.domain)` foi gravado e devolvido na página do editor. Hoje o TipTap 3.35 neutraliza o `href` ao renderizar (`isAllowedUri`), então a execução não ocorre, mas a proteção depende só do cliente e da versão da biblioteca. HTML e JSON também podem divergir (o leitor vê um conteúdo e o editor vê outro). Vale o mesmo para `modelos_documentos.conteudo` e `fluxogramas.dados`. |
| Impacto | Risco latente de XSS armazenado entre editores se a biblioteca mudar ou se uma extensão nova renderizar atributos; perda de integridade entre as representações do conteúdo. |
| Recomendação | Validar o JSON no servidor (lista branca de `type`, `marks` e `attrs`; rejeitar esquemas de URL fora de `http`, `https` e `mailto`) ou gerar o HTML a partir do JSON no servidor e descartar o HTML do cliente. |
| Status | **Potencial** |

---

#### V10 — Trilha de auditoria incompleta e apagável

| Campo | Descrição |
|---|---|
| Categoria | Logs e auditoria |
| Criticidade | **Baixa** |
| Arquivo | `database/migrations/2026_12_10_000003_criar_tabela_historico_movimentacoes.php`; `database/migrations/2026_12_10_000009_criar_tabelas_da_documentacao.php`; `app/Services/DemandaService.php` |
| Linha | `..._000003_...php:13` (`cascadeOnDelete`); `..._000009_...php:65, 141` (versões e histórico do documento em cascata); `DemandaService.php:216-220` |
| Evidência | O que **é** registrado: movimentações de status das demandas (com usuário e data) e ações do fluxo de documentos. O que **não é** registrado: tentativas de login (sucesso ou falha), logout, criação/edição/inativação de usuários e mudança do flag `administrador`, alteração de empresas, edição de campos da demanda (título, responsável, empresa, prazo), exclusão de imagens e anexos, vínculos e desvínculos. Ao **excluir** uma demanda ou um documento, o histórico correspondente é apagado em cascata. Os registros ficam no mesmo banco, editáveis pelo usuário da aplicação, sem proteção contra adulteração. |
| Impacto | Impossibilidade de investigar incidentes (quem concedeu acesso de administrador, quem apagou uma demanda), fragilidade em controles de LGPD (art. 37) e no não repúdio. |
| Recomendação | Criar uma tabela de auditoria *append-only* (sem FK em cascata) para eventos de autenticação, administração e exclusões, com usuário, IP, data e valores antes/depois. Ouvir os eventos `Login`, `Failed` e `Logout`. Exportar os logs para um destino externo e imutável. |
| Status | **Confirmada** |

---

#### V11 — Política de senha fraca e ausência de 2FA

| Campo | Descrição |
|---|---|
| Categoria | Autenticação |
| Criticidade | **Baixa** |
| Arquivo | `app/Http/Requests/UsuarioRequest.php`; `database/seeders/AdministradorSeeder.php` |
| Linha | `UsuarioRequest.php:38` (`Password::min(8)`); `AdministradorSeeder.php:24` |
| Evidência | Exige apenas 8 caracteres, sem checagem de senhas vazadas (`uncompromised()`), complexidade ou comprimento maior para administradores. Não há 2FA nem recuperação de senha (a recuperação **não se aplica**: as senhas são definidas pelo administrador). Os usuários não conseguem trocar a própria senha. |
| Impacto | Facilita ataques de dicionário (ver V02); o comprometimento de uma conta de administrador dá controle total. |
| Recomendação | `Password::min(12)->uncompromised()` (ou equivalente *offline*); 2FA (TOTP) pelo menos para administradores; tela "alterar minha senha" com confirmação da senha atual. |
| Status | **Confirmada** |

---

#### V12 — Nomes de todos os usuários expostos a qualquer usuário

| Campo | Descrição |
|---|---|
| Categoria | LGPD / Exposição de dados |
| Criticidade | **Baixa** |
| Arquivo | `app/Providers/AppServiceProvider.php`; `app/Http/Controllers/Documentacao/DocumentoController.php`; `DemandaController.php`; `EtapaProcessoController.php` |
| Linha | `AppServiceProvider.php:32`; `DocumentoController.php:203-205, 217`; `DemandaController.php:266-269` |
| Evidência | As listas de filtros e de seleção de responsável carregam **todos** os usuários (inclusive inativos e os de empresas que o usuário não acessa), sem restrição por empresa. |
| Impacto | Um usuário restrito a uma empresa conhece todos os colaboradores das demais (dado pessoal; fere o princípio da necessidade). O risco é maior se houver clientes externos como usuários. |
| Recomendação | Limitar as listas a usuários que compartilham ao menos uma empresa com quem consulta (ou ao conjunto já presente nos registros visíveis). |
| Status | **Confirmada** (código) |

---

#### V13 — Sem cotas de armazenamento e sem *rate limit* na maioria das rotas

| Campo | Descrição |
|---|---|
| Categoria | Disponibilidade / API |
| Criticidade | **Baixa** |
| Arquivo | `routes/web.php`; `config/taskflow.php` |
| Linha | `routes/web.php:48` (`demandas` sem *throttle*), `76` (`throttle:30,1` para anexos); `config/taskflow.php:78-79, 96-99` |
| Evidência | Anexos aceitam até 10 arquivos de 20 MB por envio e 30 envios por minuto, sem limite total por documento ou usuário: em tese, cerca de 6 GB por minuto. As imagens de demandas e as demais rotas de escrita e busca não têm *throttle*. |
| Impacto | Um usuário autenticado (ou uma conta comprometida) pode esgotar o disco ou sobrecarregar o banco. |
| Recomendação | Definir uma cota por documento e por usuário, um *throttle* padrão no grupo autenticado (por exemplo, `throttle:120,1`) e monitorar o espaço em `storage/app/private`. |
| Status | **Confirmada** (código) |

---

#### V14 — Desvínculo sem verificar a visibilidade do documento

| Campo | Descrição |
|---|---|
| Categoria | Autorização |
| Criticidade | **Baixa** |
| Arquivo | `app/Http/Controllers/Documentacao/VinculoDemandaController.php` |
| Linha | `50-56` (`desvincularDocumentoDaDemanda`) e `59-65` (`desvincularProcessoDaDemanda`) |
| Evidência | Para vincular, o controller exige `update` na demanda **e** `view` no documento ou processo. Para desvincular, exige só `update` na demanda. Assim, um usuário pode remover, informando o ID, o vínculo com um documento que não consegue ver (feito por outra pessoa). |
| Impacto | Remoção indevida de vínculos (integridade); baixo impacto. |
| Recomendação | Aplicar `Gate::authorize('view', $documento)` (e `$processo`) também no desvínculo. |
| Status | **Confirmada** (código) |

---

#### V15 — Rotas `storage.local` habilitadas sem uso

| Campo | Descrição |
|---|---|
| Categoria | Superfície de ataque |
| Criticidade | **Baixa** |
| Arquivo | `config/filesystems.php` |
| Linha | `36` (`'serve' => true`) |
| Evidência | `php artisan route:list` mostra `GET storage/{path}` e `PUT storage/{path}` servindo o disco privado. Elas exigem URL assinada (teste: `/storage/logs/laravel.log` → 403), mas o sistema não usa `temporaryUrl`/`temporaryUploadUrl`. |
| Impacto | Superfície desnecessária, cuja segurança depende apenas do `APP_KEY`. Se a chave vazar, um atacante pode ler e gravar arquivos privados (imagens e anexos). |
| Recomendação | `'serve' => false` no disco `local`. |
| Status | **Confirmada** |

---

#### V16 — Ajustes no Docker/MySQL

| Campo | Descrição |
|---|---|
| Categoria | Infraestrutura / Banco de dados |
| Criticidade | **Baixa** |
| Arquivo | `docker-compose.yml`; `docker/mysql/inicializacao/01-banco-de-testes.sh` |
| Linha | `docker-compose.yml:5` (`mysql:8.4` sem *digest*), `:18` (`-p$${MYSQL_PASSWORD}` no *healthcheck*); `01-banco-de-testes.sh:5` (`GRANT ALL PRIVILEGES`) |
| Evidência | A senha do banco aparece na linha de comando do *healthcheck* (visível em `ps` dentro do container e em `docker inspect`). A imagem não está fixada por *digest*. O mesmo usuário é usado para migrations e para a aplicação, com todos os privilégios no schema (inclusive `DROP` e `ALTER`). |
| Impacto | Em caso de SQL Injection futura ou de comprometimento da aplicação, o atacante teria privilégios de DDL. Há também risco de *supply chain* na imagem. |
| Recomendação | *Healthcheck* via arquivo `--defaults-extra-file` ou `MYSQL_PWD`; fixar a imagem por *digest*; separar o usuário de migration (DDL) do usuário de runtime (só `SELECT/INSERT/UPDATE/DELETE`). |
| Status | **Confirmada** (compose de desenvolvimento) |

---

#### V17 — Logs sem rotação, nível *debug* e permissões locais

| Campo | Descrição |
|---|---|
| Categoria | Logs / Infraestrutura |
| Criticidade | **Baixa** |
| Arquivo | `config/logging.php`; `.env`; `storage/logs/laravel.log` |
| Linha | `config/logging.php:55-57` (canal `single`); `.env` (`LOG_LEVEL=debug`) |
| Evidência | O `laravel.log` tem cerca de 14,6 mil linhas e 2,6 MB, sem rotação; contém *stack traces* com caminhos e IDs de usuário. Os testes também gravam nele (entradas `testing.ERROR`). Nenhuma senha foi encontrada nos logs. `.env` está com permissão `664` (legível por outros usuários do sistema operacional). |
| Impacto | Crescimento sem limite do disco, retenção indefinida de dados pessoais (IDs) e risco de leitura do `.env` por outros usuários locais. |
| Recomendação | Usar o canal `daily` com `days` definido; `LOG_LEVEL=warning` em produção; `chmod 600 .env`; log separado nos testes (`LOG_CHANNEL=null` no `phpunit.xml`). |
| Status | **Confirmada** (ambiente local) |

---

#### V18 — Cabeçalho `X-Powered-By` expõe versão do PHP

| Campo | Descrição |
|---|---|
| Categoria | Exposição de informação |
| Criticidade | **Baixa** |
| Arquivo | Configuração do PHP/servidor (fora do repositório) |
| Linha | — |
| Evidência | A resposta HTTP local contém `X-Powered-By: PHP/8.4.28`. |
| Impacto | Facilita o *fingerprinting* e a busca de *exploits* específicos da versão. |
| Recomendação | `expose_php = Off` no `php.ini` de produção e remoção do cabeçalho no servidor web. |
| Status | **Potencial** (observado no servidor de desenvolvimento) |

---

#### V19 — Dependências

| Campo | Descrição |
|---|---|
| Categoria | Dependências / Supply chain |
| Criticidade | **Baixa** |
| Arquivo | `package.json`; `composer.lock` |
| Linha | `package.json:27` (`drawflow ^0.0.60`) |
| Evidência | `composer audit` e `npm audit` não encontraram vulnerabilidades. Pontos de atenção: **Drawflow 0.0.60**, versão 0.x com manutenção limitada, que usa `innerHTML` internamente (o sistema mitiga isso ao zerar o HTML dos nós no servidor e reconstruí-lo com `textContent`); `laravel/framework` 13.46.0 → 13.47.0 disponível (*patch*); `vite` 8.4.2 → 8.4.4; o Composer CLI 2.8.8 emitiu aviso de "versão desatualizada sem correções de segurança". |
| Impacto | Risco de vulnerabilidade futura sem correção do fornecedor (Drawflow); correções pendentes de *patch*. |
| Recomendação | Atualizar os *patches* periodicamente; habilitar Dependabot/Renovate e `composer audit` + `npm audit` no CI; avaliar substituir o Drawflow por uma biblioteca mantida; atualizar o Composer. |
| Status | **Potencial** |

---

#### V20 — Permissões da Documentação sem gestão e sem testes

| Campo | Descrição |
|---|---|
| Categoria | Governança de acesso |
| Criticidade | **Baixa** |
| Arquivo | `app/Models/Usuario.php`; `tests/Feature/` |
| Linha | `Usuario.php:100-105` (`definirPermissoes`, não chamado em nenhum lugar) |
| Evidência | Não existe tela nem rota para conceder as permissões de `PermissaoDocumentacao`; o método `definirPermissoes` não é usado. Na prática, só administradores usam o módulo, ou as permissões são inseridas direto no banco. Não há nenhum teste automatizado do módulo de Documentação (os 15 arquivos de teste cobrem demandas, empresas e usuários). |
| Impacto | Incentiva conceder `administrador` (acesso total) para liberar a documentação, ou alterar o banco manualmente sem trilha. As regras de autorização mais complexas do sistema (V03, V04, V07, V08) não têm testes de regressão. |
| Recomendação | Criar a gestão de permissões no cadastro de usuários (com auditoria, ver V10) e testes de autorização para cada policy da Documentação. |
| Status | **Confirmada** |

---

#### V21 — Troca de e-mail sem verificação

| Campo | Descrição |
|---|---|
| Categoria | Autenticação |
| Criticidade | **Baixa** |
| Arquivo | `app/Http/Requests/UsuarioRequest.php` |
| Linha | `36` (regra de `email`) |
| Evidência | O e-mail (identificador de login) é alterado pelo administrador sem confirmação pelo titular. Não há `MustVerifyEmail`. |
| Impacto | Erros de digitação ou alterações maliciosas por um administrador comprometido não são detectados; não há notificação ao titular. |
| Recomendação | Notificar o e-mail antigo e o novo nas alterações e registrar o evento em auditoria (V10). |
| Status | **Confirmada** |

---

## 4. Itens do escopo não verificados ou não aplicáveis

| Item | Situação | Motivo |
|---|---|---|
| Firewall, SSH, atualizações do SO, permissões de arquivos do servidor | **Não verificado** | Não há servidor de produção nem *scripts* de provisionamento no escopo |
| Dockerfile da aplicação, container como root, *capabilities* | **Não verificado** | Não existe Dockerfile da aplicação; só o MySQL roda em container |
| Backups do banco e dos arquivos (`storage/app/private`) | **Não verificado** | Não há rotina de backup no repositório; se não existir, é um risco relevante de disponibilidade e integridade |
| TLS/HTTPS, *trusted proxies*, *reverse proxy* | **Não verificado** | Depende da implantação (ver V06) |
| Permissões reais do usuário do banco em produção | **Não verificado** | Apenas o compose de desenvolvimento foi analisado (ver V16) |
| Criptografia em repouso (volume do MySQL e disco de anexos) | **Não verificado** | Depende da infraestrutura |
| Integração WhatsApp, webhooks, APIs externas, CORS | **Não aplicável** | Não existem no código (sem rotas `api/*`, sem `Http::`/Guzzle) |
| Operações financeiras | **Não aplicável** | Não há módulo financeiro |
| Recuperação de senha | **Não aplicável** | Não existe o fluxo; senhas são definidas pelo administrador |
| Desserialização insegura | **Sem achados** | Não há `unserialize`; sessão em JSON (`config/session.php:231`); casts `array`/`json` |
| Command Injection, SSRF, Path Traversal | **Sem achados** | Não há `exec`/`system`/`proc_open`, nem requisições de saída; caminhos de arquivo gerados pelo servidor (UUID) |
| SQL Injection | **Sem achados** | Consultas via Eloquent com *bindings*; trechos *raw* usam apenas constantes |
| XSS armazenado/refletido/DOM | **Sem achados explorados** | Blade escapa; HTML rico higienizado; JS usa `textContent`. Risco latente em V09 |
| CSRF | **Sem achados** | Middleware ativo, testado (419) |

---

## 5. Resumo executivo

### 5.1 Quantidade de achados

| Criticidade | Quantidade |
|---|---|
| Crítica | **0** |
| Alta | **0** |
| Média | **6** (V01–V06) |
| Baixa | **15** (V07–V21) |
| **Total** | **21** |

Por status: **17 confirmadas**, **4 potenciais** (V06, V09, V18, V19) e 7 itens de escopo **não verificados** (seção 4).

### 5.2 Principais riscos do sistema

1. **Continuidade de acesso após comprometimento** (V01 + V02 + V11): senhas fracas, força bruta distribuída sem limite por conta e sessões que sobrevivem à troca de senha.
2. **Confidencialidade dos rascunhos na Central de Documentação** (V03, V07, V08): leitores conseguem obter conteúdo e títulos não publicados ou privados.
3. **Integridade do fluxo de aprovação** (V04): a revisão independente pode ser contornada.
4. **Endurecimento para produção ausente** (V05, V06, V18): sem cabeçalhos de segurança e com padrões de desenvolvimento no modelo de ambiente.
5. **Rastreabilidade** (V10): não há trilha de eventos de autenticação e administração, e as exclusões apagam o histórico.

### 5.3 Módulos mais vulneráveis

1. **Central de Documentação**: concentra 7 dos 21 achados (V03, V04, V07, V08, V09, V14, V20) e não tem testes automatizados.
2. **Autenticação e sessões**: V01, V02, V11, V21.
3. **Configuração e infraestrutura**: V05, V06, V15, V16, V17, V18.

O módulo de **Demandas** é o mais maduro: o isolamento por empresa resistiu às tentativas de IDOR, e os uploads resistiram a arquivos disfarçados.

### 5.4 Arquivos que precisam de atenção

- `app/Policies/DocumentoPolicy.php`: regras `duplicar`, `revisar`, `registrarRevisaoPeriodica`
- `app/Services/Documentacao/DocumentoService.php`: `duplicar`, `salvarRascunho`
- `app/Models/Documento.php`: `scopePesquisar` e as colunas de rascunho usadas em listagens
- `app/Models/Fluxograma.php` e `app/Http/Controllers/Documentacao/FluxogramaController.php`
- `app/Http/Requests/Documentacao/DocumentoRequest.php` (`responsavel_id`) e `SalvarRascunhoRequest.php` (`conteudo`)
- `routes/web.php` (*throttle* do login, ausência de `auth.session`, *throttle* geral)
- `bootstrap/app.php` (middleware de cabeçalhos de segurança)
- `app/Http/Requests/UsuarioRequest.php` (política de senha)
- `config/filesystems.php`, `config/session.php`, `config/logging.php`, `.env.example`
- `docker-compose.yml`, `docker/mysql/inicializacao/01-banco-de-testes.sh`

### 5.5 Problemas de infraestrutura

Sem cabeçalhos de segurança (V05); padrões de debug e cookie sem `Secure` (V06); rota de storage desnecessária (V15); senha no *healthcheck*, imagem sem *digest* e privilégios amplos no MySQL (V16); logs sem rotação e `.env` com permissão `664` (V17); exposição da versão do PHP (V18). Itens de servidor (firewall, SSH, SO, backup, TLS) **não verificados**.

### 5.6 Problemas de banco de dados

Sem SQL Injection identificada. Riscos: usuário da aplicação com privilégios de DDL (V16); trilhas de auditoria apagadas em cascata e sem proteção contra adulteração (V10); estratégia de backup **não verificada**. Integridade relacional bem tratada (FKs com `restrictOnDelete`, *locks* pessimistas nas transições de status, controle de concorrência do rascunho por revisão).

### 5.7 Riscos relacionados a usuários e permissões

- Perfil único de "administrador" com poder total, sem 2FA (V11) e sem auditoria das alterações de privilégio (V10).
- Permissões da Documentação sem interface de gestão (V20), o que empurra a concessão de `administrador` como atalho.
- Contorno da segregação de funções por autoatribuição de responsável (V04).
- Exposição de todos os nomes de usuários entre empresas (V12).
- No módulo de Demandas, **qualquer usuário ativo** pode criar, editar, mover, finalizar em lote e reabrir demandas das empresas que acessa (decisão de projeto documentada em `DemandaPolicy`); apenas a exclusão é restrita ao administrador. Recomenda-se validar se esse modelo atende ao negócio.

### 5.8 Recomendações prioritárias

1. Invalidar sessões e "lembrar-me" na troca de senha (V01).
2. Limite de login por conta e por IP, com registro de falhas (V02).
3. Corrigir as regras `duplicar`, `revisar` e a alteração de responsável (V03, V04).
4. Middleware de cabeçalhos de segurança e *checklist* de configuração de produção (V05, V06).
5. Buscar e listar pela versão publicada para leitores; filtrar a relação `documento` no fluxograma (V07, V08).
6. Tabela de auditoria imutável para autenticação, administração e exclusões (V10).

### 5.9 Avaliação geral da maturidade de segurança

**Nível: intermediário (bom para o estágio do projeto).** O código mostra preocupação deliberada com segurança: policies em todas as rotas, isolamento por empresa via escopo global, higienização de HTML com lista branca, uploads validados pelo conteúdo em disco privado, escape consistente no frontend, transações com *lock* e nenhum segredo versionado. Não foi encontrada nenhuma vulnerabilidade crítica ou alta.

As lacunas concentram-se em três frentes: **(1)** ciclo de vida da autenticação (força bruta, sessões, senha, 2FA); **(2)** regras finas de autorização da Central de Documentação, o módulo mais novo e sem testes; **(3)** endurecimento de produção e rastreabilidade (cabeçalhos, configuração, auditoria, backup). Nenhuma das três exige mudança de arquitetura.

> Esta análise técnica **não constitui parecer de conformidade jurídica com a LGPD**. Do ponto de vista técnico, faltam controles que apoiam a conformidade: registro de operações com dados pessoais (art. 37), minimização da exposição de dados de usuários (V12), política de retenção e eliminação (não há anonimização nem expurgo de usuários, logs e anexos) e um procedimento de atendimento a titulares (exportação e exclusão), que hoje não existe no sistema.

---

## 6. Plano de correção

### Prioridade 0 — Correções emergenciais

> Nenhum achado crítico ou alto exige ação imediata. Antes de **qualquer implantação em produção**, porém, devem ser feitos:

| Ação | Achado |
|---|---|
| Garantir `APP_DEBUG=false`, `APP_ENV=production`, HTTPS obrigatório e `SESSION_SECURE_COOKIE=true` no ambiente publicado | V06 |
| Invalidar sessões e rotacionar o `remember_token` ao trocar a senha (aplicar `auth.session`) | V01 |
| Confirmar a existência de backup automatizado e testado do banco e de `storage/app/private` | Seção 4 |

### Prioridade 1 — Correções de alta importância

| Ação | Achado |
|---|---|
| *Rate limit* de login por e-mail + IP, com registro de falhas e alertas | V02 |
| `duplicar` copia a versão publicada para quem não vê o rascunho | V03 |
| Restringir a alteração de `responsavel_id`; impedir a autoaprovação da revisão; reavaliar `autor_pode_aprovar` | V04 |
| Middleware com CSP, `frame-ancestors`/`X-Frame-Options`, HSTS, `Referrer-Policy` | V05 |
| Política de senha mais forte (12+ caracteres, senhas vazadas) e 2FA para administradores | V11 |

### Prioridade 2 — Melhorias necessárias

| Ação | Achado |
|---|---|
| Busca e listagens pela versão publicada para leitores | V07 |
| Filtrar a relação `documento` do fluxograma por visibilidade | V08 |
| Validar o JSON do editor no servidor (ou gerar o HTML no servidor) | V09 |
| Tabela de auditoria *append-only* (login, administração, exclusões, edição de demandas) sem cascata | V10 |
| Restringir as listas de usuários por empresa | V12 |
| Cotas de armazenamento e *throttle* padrão nas rotas autenticadas | V13 |
| Tela de gestão das permissões da Documentação + testes de autorização das policies do módulo | V20 |

### Prioridade 3 — Melhorias preventivas

| Ação | Achado |
|---|---|
| Autorizar `view` também no desvínculo de documento/processo | V14 |
| `'serve' => false` no disco `local` | V15 |
| *Healthcheck* sem senha na linha de comando, imagem por *digest*, usuário de runtime com privilégios mínimos | V16 |
| Log `daily` com retenção, nível `warning` em produção, `chmod 600 .env`, log separado nos testes | V17 |
| `expose_php = Off` | V18 |
| Dependabot/Renovate, `composer audit` e `npm audit` no CI, atualizar *patches*, avaliar alternativa ao Drawflow | V19 |
| Notificar trocas de e-mail | V21 |
| Política de retenção e eliminação de dados pessoais (usuários inativos, logs, anexos) e procedimento de atendimento a titulares (LGPD) | Seção 5.9 |

---

## Apêndice A — Evidências dos testes executados

**Testes dinâmicos contra o servidor local (`http://127.0.0.1:8000`), sem autenticação e sem alterar dados:**

| Teste | Resultado |
|---|---|
| Acesso sem sessão a `/`, `/acompanhamento/tabela`, `/usuarios`, `/empresas`, `/documentacao`, `/documentacao/documentos/1`, `/demandas/1/imagens/1` | 302 → `/login` |
| `/.env` | 404 |
| `/storage/demandas`, `/storage/logs/laravel.log` (rota de storage sem assinatura) | 403 |
| `PATCH /demandas/finalizar-em-lote` sem token CSRF | 419 |
| `POST /login` sem token CSRF | 419 |
| 7 logins inválidos seguidos (e-mail inexistente) | 422 ×5, depois 429 |
| Cabeçalhos de `/login` | Sem CSP/XFO/HSTS/Referrer-Policy; `X-Powered-By: PHP/8.4.28`; cookie de sessão `HttpOnly; SameSite=Lax`, sem `Secure` |

**Provas de conceito automatizadas (PHPUnit, banco `taskflow_testes` com `RefreshDatabase`; arquivos mantidos fora do repositório):** 11 cenários, todos com o comportamento descrito neste relatório.

| Cenário | Resultado | Achado |
|---|---|---|
| Leitor não vê rascunho na página do documento | OK (controle funciona) | — |
| Busca encontra texto que só existe no rascunho | Vazamento confirmado | V07 |
| Leitor duplica documento e lê o rascunho na cópia | Vazamento confirmado | V03 |
| Editor se autoatribui responsável e aprova a revisão (403 → 200) | Contorno confirmado | V04 |
| Fluxograma mostra título de documento privado (documento → 403) | Vazamento confirmado | V08 |
| Demanda de outra empresa: detalhes, alteração de status e finalização em lote | 404 / 404 / 0 finalizadas | Controle OK |
| Usuário comum tenta listar usuários e se promover a administrador | 403 / 403 | Controle OK |
| Troca de senha × middleware `auth.session` | Ausente | V01 |
| HTML malicioso no editor (`onerror`, `<script>`, `javascript:`, `<iframe>`) | Removido pelo HTMLPurifier | Controle OK |
| JSON do editor com link `javascript:` | Gravado e devolvido sem tratamento | V09 |
| Upload de SVG/PHP/HTML com extensão de imagem ou texto | 422 nos três casos | Controle OK |

**Suíte de testes existente:** 119 testes, 117 aprovados. As 2 falhas (`DemandaTest::test_detalhes_exibem_dados_e_historico` e `HistoricoTest::test_finalizar_fica_somente_no_modal`) são de texto de interface ("Histórico de movimentações") e não têm relação com segurança.

**Ferramentas de dependências:** `composer audit --locked` → nenhuma *advisory*; `npm audit` (produção e completo) → 0 vulnerabilidades.
