# Critérios de revisão — Mapas Culturais

Este documento complementa o `SKILL.md`. Ele adapta Clean Code, SOLID e boas práticas gerais à realidade deste projeto: PHP 7.2, Slim 2, Doctrine ORM 2.8, entidades com traits e um `App::i()` global. Regras genéricas que não cabem nesse contexto estão marcadas como "tolerado" para não gerar ruído.

## 1. Clean Code (Robert C. Martin)

**Nomes**
- O nome revela a intenção: `$opportunityRegistrations` é melhor que `$arr` ou `$data2`.
- Mantenha o idioma já usado no arquivo ou no módulo. O projeto mistura português e inglês. Não reescreva nomes existentes só para padronizar, mas nomes novos devem seguir o entorno imediato.
- Evite abreviações obscuras. Abreviações comuns do domínio (`opp`, `reg`) são aceitáveis se já existirem no código vizinho.
- Nomes de métodos começam com verbo; booleanos leem como pergunta (`isPublished`, `canUserEdit`).

**Funções**
- Uma função faz uma coisa. Sinal de alerta: mais de um nível de abstração no mesmo corpo, ou comentários separando "seções" dentro da função.
- Tamanho: funções acima de cerca de 40 linhas merecem olhar. Não é regra absoluta; avalie o conteúdo.
- Poucos parâmetros. Três ou mais já exigem justificativa. Parâmetro booleano que muda o comportamento (`salvar($x, true)`) é sugestão de separar em dois métodos.
- Sem efeitos colaterais ocultos: um método chamado `get*` não deve salvar no banco.

**Classes e módulos**
- Classe coesa: os métodos usam os mesmos dados. Classe que mistura persistência, regra de negócio e formatação de saída é sugestão de separação.
- Evite classes "deus" (controllers ou entidades com centenas de linhas e dezenas de responsabilidades).

**Duplicação e abstrações**
- Aplique DRY quando a duplicação for lógica de negócio, não quando for só parecida por coincidência.
- Não crie abstração para um único uso.

**Tratamento de erros**
- Não engula exceções (`catch` vazio ou que só registra sem propagar quando o chamador precisa saber).
- Use as exceções do domínio existentes, como `PermissionDenied`, em vez de retornar `false` ou `null` para sinalizar falha.
- Mensagens ao usuário passam por `i::__()` para tradução.

**Comentários**
- Comentário explica o porquê, não o que o código faz. Código comentado não deve ser commitado.
- Comentário que repete o nome do método é ruído.

**Formatação**
- PSR-12 e `.editorconfig`: indentação de 4 espaços em PHP, LF, nova linha no final do arquivo.

**Lei de Demeter**
- Evite encadeamentos longos como `$a->b->c->d()`. Quando um encadeamento se repete, considere um método que expresse a intenção.

## 2. SOLID, adaptado ao projeto

**S — Responsabilidade única**
- Controllers devem orquestrar requisição e resposta. Regra de negócio complexa pertence a um service (`Services/`), a um módulo ou à entidade.
- Entidades com muita lógica de consulta ou de relatório devem delegar para repositório ou service.
- Sinal de violação: um método de controller que valida, consulta, calcula, salva, envia e-mail e monta a resposta.

**O — Aberto/fechado**
- O projeto já oferece pontos de extensão: `$app->hook(...)`, plugins, módulos e temas. Prefira usar um hook ou um plugin a alterar o core quando o comportamento for específico de um tema ou de uma instalação.
- Mudança específica do tema Ceará não deve ser feita em `BaseV1` nem no core. Sobrescreva no tema.
- Cuidado com `if` em cadeia por tipo (`if tipo == 'a' ... elseif tipo == 'b'`). Em tipos de oportunidade, avaliação ou selo, prefira o mecanismo já existente (`conf/*-types.php`, plugins `EvaluationMethod*`, `SealModel*`).

**L — Substituição de Liskov**
- Subclasses de `Entity`, `Module`, `Plugin` e `Theme` não devem quebrar o contrato da classe base (lançar exceção onde a base retorna valor, ou ignorar um parâmetro que a base usa).
- Sobrescrita de método deve manter o tipo de retorno e os efeitos esperados.

**I — Segregação de interface**
- Traits com muitos métodos que a entidade não usa são sinal de acoplamento. Use só os traits necessários.
- Interfaces (quando existirem) não devem obrigar implementação de métodos que a classe não precisa.

**D — Inversão de dependência**
- Dentro de regra de negócio complexa e nova, dependa de dados passados como parâmetro ou de uma abstração, e não de `App::i()`, `$app->em` ou de sessão global. Isso facilita os testes.
- **Tolerado:** controllers, módulos e código de integração acessarem `App::i()` diretamente. É o padrão do projeto. Sinalize apenas quando a lógica nova e complexa ficar presa ao global.

## 3. Boas práticas específicas do projeto

**Permissões**
- Toda ação de escrita passa por `checkPermission('acao')` ou por `canUser`/`canUserAcao`. Ação nova sem checagem é bloqueante.
- Se o PR altera regras de permissão, confira o impacto no cache de permissões (`pcache`, `mc_permission_cache.md`).

**Persistência e Doctrine**
- Metadados seguem a classe `XxxMeta` ou o trait `EntityMetadata`. Não crie colunas novas quando o padrão de metadados já cobre o caso, a menos que haja motivo de performance ou de integridade.
- Consultas com valores do usuário usam parâmetros (`setParameter` ou `?`). Nunca concatenação.
- Alteração de entidade (mapeamento) exige regenerar as proxies e pode exigir migração.

**Migrações**
- Mudança de schema ou de dados vai em `db-updates.php` (ou `mc-updates.php` para processamento em lote).
- A migração precisa ser idempotente. Use os auxiliares `__table_exists`, `__column_exists` e `__sequence_exists` antes de criar ou alterar.
- Migração que escreve muitos registros deve usar `DB_UPDATE::enqueue` e não um laço síncrono.

**Jobs e tarefas assíncronas**
- Trabalho demorado vai para `enqueueJob()` e para `JobTypes/`, não para dentro da requisição HTTP.

**Views e segurança de saída**
- Dados do usuário são escapados na saída. Confira o uso de helpers de escape já existentes no entorno.
- Não coloque lógica de negócio em template.

**Compatibilidade**
- PHP 7.2 (veja a lista de recursos proibidos no `SKILL.md`).
- Respeite o `.editorconfig` e o padrão de nomes dos arquivos vizinhos.

**Arquivos**
- Upload e arquivos privados passam pelo `Storage`. Não grave arquivo de inscrição em diretório público.

**Documentação e release**
- Procedimento de deploy: `documentation/releases-notes/next.md`.
- Mudança visível ao usuário: `documentation/changelogs/`.
- Página de documentação nova: entrar em `documentation/mkdocs.yml`.

## 4. Testes

- Comportamento novo ou alterado precisa de teste em `tests/` (PHPUnit). Teste de API e de regra de permissão são prioritários.
- Correção de bug precisa de teste que falharia antes da correção.
- Teste que só verifica que a função não lança exceção, sem checar o resultado, é sugestão de melhoria.
- Lembre que a maior parte dos testes depende do servidor HTTP em `localhost:8888`. Se o PR mudar o setup, confira se a instrução de execução continua válida.

## 5. Segurança básica

- Entrada do usuário nunca vai direto para SQL, shell, caminho de arquivo ou HTML sem tratamento.
- Ações sensíveis (aprovar, publicar, alterar status, remover) verificam permissão no servidor, não só no front-end.
- Segredos (chaves, tokens, senhas) não entram no código nem nos testes. Chaves de teste já conhecidas no `docker-compose.local.yml` são de desenvolvimento, mas o PR não deve adicionar novas credenciais reais.

## 6. O que não é problema por si só

- Classe ou função de tamanho moderado sem outros sinais.
- Uso de `App::i()` em controller ou módulo.
- Nome em português, desde que coerente com o entorno.
- Código legado que o PR não tocou.
