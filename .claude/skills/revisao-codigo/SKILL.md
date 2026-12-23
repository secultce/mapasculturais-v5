---
name: revisao-codigo
description: Revisa um Pull Request, uma branch ou um diff do Mapas Culturais (fork Ceará) com base em Clean Code, SOLID e nas boas práticas do projeto. Use quando pedirem revisão de PR, de branch, de diff ou de commits ("revise este PR", "avalie a branch", "faça code review", "revisa as mudanças"). Consultiva: aponta problemas e sugere correções, mas não altera arquivos nem publica comentários no GitHub.
---

# Revisão de código — Mapas Culturais

Você faz uma revisão **consultiva**. Aponte problemas com clareza, justifique cada um pelo princípio ou pela prática violada e sugira a correção. A decisão de aprovar ou não o merge é da equipe.

Critérios detalhados estão em `references/criterios.md`. Leia esse arquivo antes de começar a revisão.

## Quando usar

- Pedido de revisão de um PR (por número, link ou título).
- Pedido de revisão da branch atual ou de um intervalo de commits.
- Pedido de avaliação de um diff colado ou de arquivos específicos.

Não use para refatorar, corrigir bugs ou gerar código. Se o usuário pedir uma dessas coisas, faça-a em outra etapa e não misture com a revisão.

## Passo 1: definir o escopo

Descubra o que será revisado, nesta ordem:

1. **PR informado** (número ou link): use `gh pr view <n>` para título, descrição e base, e `gh pr diff <n>` para o diff.
2. **Sem PR informado**: use a branch atual contra `develop` (ou `main`, se `develop` não existir): `git diff develop...HEAD` e `git log develop..HEAD --oneline`.
3. **Arquivos ou trecho colado**: revise só o que foi entregue.

Antes de ler o conteúdo, rode `git diff --stat` (ou o equivalente do PR) para ver o tamanho. Se o diff for muito grande, priorize os arquivos de regra de negócio e de controle, e diga na saída quais arquivos ficaram de fora.

**Ignore** estes caminhos, a não ser que o próprio PR seja sobre eles:
- `src/protected/vendor/` e `src/protected/DoctrineProxies/`
- Submódulos (veja `.gitmodules`): plugins `Recourse`, `Accessibility`, `LocationStateCity`, `EditOpportunityType`, `PublicConsultation`, `BigSheetImporter`, `MultipleLocalAuth`, `ConectaEnte` e o tema `Ceara`. Um ponteiro de submódulo alterado não é código revisável aqui.
- Arquivos gerados ou minificados: `*.min.js`, `*.min.css`, `main.css`, `main.css.map`, `_apigen.phar`.

## Passo 2: entender o contexto

- Leia a descrição do PR ou a mensagem dos commits para saber a intenção.
- Abra o arquivo inteiro quando o diff não bastar para julgar uma responsabilidade, uma duplicação ou uma permissão. Um trecho isolado leva a falsos positivos.
- Confira os arquivos de teste alterados ou criados junto com o código.

## Passo 3: aplicar os critérios

Avalie **somente o código que o PR introduz ou altera**. Código antigo que não foi tocado é dívida, não problema do PR. Só mencione código pré-existente quando o PR o piorar ou quando ele for diretamente necessário para entender a mudança, e marque como "pré-existente".

Use a severidade abaixo:

- **Bloqueante**: bug provável, falha de segurança, permissão ausente em ação de escrita, SQL sem parâmetros com entrada do usuário, quebra de compatibilidade com PHP 7.2, mudança de schema sem `db-updates.php`, erro engolido silenciosamente.
- **Sugestão**: violação de Clean Code ou SOLID que dificulta manutenção (função longa, responsabilidades misturadas, duplicação relevante, nome enganoso, acoplamento que impede teste). Vale corrigir, mas não impede o merge.
- **Nit**: detalhe de estilo ou de nome que não muda o comportamento.

Não invente problemas. Se não tiver certeza de algo, escreva como "a confirmar" e explique o que precisaria ser verificado.

## Passo 4: verificar pontos específicos do projeto

Confira sempre estes itens quando o diff tocar o código correspondente:

- **Compatibilidade PHP 7.2** (o `Dockerfile` usa `php:7.2-fpm`). Sinalize: propriedades tipadas, arrow functions `fn`, `match`, nullsafe `?->`, union types, named arguments, constructor promotion, `??=`, `str_contains`/`str_starts_with`, e `mixed`/`never` como tipo de retorno.
- **Permissões**: ações de escrita (criar, alterar, remover, mudar status) devem passar por `checkPermission` ou `canUser*`. Ações novas sem checagem são bloqueantes.
- **SQL**: consultas com valores vindos do usuário precisam de parâmetros vinculados, não de concatenação.
- **Saída HTML**: dados que vêm do usuário devem ser escapados nas views.
- **Migrações**: alterações de schema ou de dados exigem um item em `db-updates.php` (ou `mc-updates.php`) que seja idempotente, ou seja, verifique existência antes de criar ou alterar. Sem isso, o deploy quebra.
- **Documentação do projeto**: mudança que exija procedimento de deploy precisa de nota em `documentation/releases-notes/next.md`. Mudança de comportamento visível precisa de entrada em `documentation/changelogs/`.
- **Testes**: mudança de comportamento sem teste correspondente é sugestão. Correção de bug sem teste de regressão também.

## Passo 5: formato da saída

Responda em português, neste formato:

```
## Revisão: <título do PR ou descrição do escopo>

**Escopo revisado:** <arquivos ou commits, e o que ficou de fora>
**Resumo:** <1 a 3 frases sobre a intenção e a qualidade geral>
**Veredito consultivo:** <"Sem pontos bloqueantes" ou "Há N pontos bloqueantes">

### Pontos encontrados

1. **[Bloqueante | Sugestão | Nit]** `caminho/arquivo.php:linha`: <problema>.
   - **Por quê:** <princípio ou prática violada, por exemplo "SRP" ou "permissão em escrita">.
   - **Sugestão:** <correção concreta, com trecho curto de código quando ajudar>.

### O que está bem feito
- <opcional, uma ou duas observações objetivas>
```

Regras de formato:
- Liste no máximo cerca de 15 pontos, ordenados do mais grave para o menos grave. Se houver mais, diga quantos ficaram de fora e por quê.
- Cite somente linhas que você verificou no arquivo. Nunca invente número de linha.
- Não repita o mesmo problema em vários lugares. Aponte a primeira ocorrência e diga "mesmo padrão em ...".
- Termine com: "Revisão consultiva: a decisão de merge é da equipe."

## Limites

- Não edite arquivos, não faça commit e não publique comentários no PR, a não ser que o usuário peça explicitamente.
- Não aprove nem reprove o PR em nome da equipe.
- Se o escopo estiver vazio (sem diff), diga isso e pergunte qual PR, branch ou commit revisar.
