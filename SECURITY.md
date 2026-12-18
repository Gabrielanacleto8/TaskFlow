# Política de Segurança

## Como relatar uma vulnerabilidade

**Não abra uma issue pública** nem publique detalhes em Pull Requests, fóruns ou redes sociais.

Use o relato privado do GitHub: na aba **Security** do repositório, clique em **Report a vulnerability**
(*Private vulnerability reporting*). Só o responsável pelo projeto e você terão acesso ao relato.

Inclua, se possível:

- descrição do problema e do impacto;
- passos para reproduzir (versão/commit, configuração e requisição ou tela envolvida);
- uma sugestão de correção, se tiver.

Não inclua dados reais de usuários, senhas ou chaves; use dados fictícios.

## O que esperar

O relato será analisado pelo responsável pelo projeto, que responde assim que possível, indica se a falha foi confirmada
e combina com você a divulgação após a correção. Pedimos que você não divulgue o problema antes que haja uma correção.

## Versões suportadas

Apenas a versão mais recente da branch `main` recebe correções de segurança.

## Boas práticas para quem implanta o TaskFlow

O [README](README.md#produção) traz o checklist de implantação (HTTPS, `APP_DEBUG=false`, dois fatores, backup).
Nunca versione o arquivo `.env`, e guarde a `COFRE_CHAVE` do Cofre de senhas em local seguro e separado.
