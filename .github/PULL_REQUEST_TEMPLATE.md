## O que muda
Resumo objetivo da alteração e do motivo. Referencie a issue: `Closes #`.

## Tipo de alteração
- [ ] `feat` — nova funcionalidade
- [ ] `fix` — correção
- [ ] `refactor` — refatoração sem mudança de comportamento
- [ ] `docs` — documentação
- [ ] `test` — testes
- [ ] `chore` — manutenção

## Como testar
Passos para validar a alteração (telas, perfis de usuário, dados necessários).

## Checklist
- [ ] A branch segue o padrão (`feature/`, `fix/`, `refactor/`, `docs/`, `test/`) e os commits seguem o Conventional Commits.
- [ ] `php artisan test` passa localmente.
- [ ] `vendor/bin/pint --dirty` foi executado nos arquivos PHP alterados.
- [ ] `npm run typecheck` e `npm run build` passam (quando houve mudança no front-end).
- [ ] Adicionei ou ajustei testes para o comportamento alterado.
- [ ] Atualizei a documentação (README/CHANGELOG), se necessário.
- [ ] Não incluí senhas, chaves, tokens, `.env` nem dados reais.
- [ ] Não há mudança de regra de negócio ou de banco de dados sem discussão prévia na issue.

## Capturas de tela
Para mudanças visuais, antes e depois.

> Abrir um Pull Request não garante que ele será aceito: toda alteração passa por revisão e pelas verificações automáticas.
