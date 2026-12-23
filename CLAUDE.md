# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this repo is

Secult-CE fork of **Mapas Culturais** (PHP 7.2+ / Slim 2 / Doctrine ORM 2.8 / PostgreSQL + PostGIS), used by the Ceará state culture secretariat to run calls for proposals ("editais"/opportunities), registrations, evaluations and agent/space/project mapping. The fork's active theme is `Ceara`. Docs, comments and most UI strings are in Portuguese (pt-BR); match that language when writing user-facing text.

The PHP application root is `src/protected/`. Most paths below are relative to the repo root unless noted.

## Commands

**Local dev stack (Docker, recommended)** — `dev-scripts/start-dev.sh`
- Starts `dev-scripts/docker-compose.local.yml` (app on http://localhost:8088, Postgis on 5432, Redis, Mailpit/Mailhog, sessions Redis). Flags: `-b` build image, `-u` refresh composer, `-d` compose down first.
- The container entrypoint (`compose/entrypoint.sh`) runs `deploy.sh` when `version.txt` changed, otherwise `db-update.sh` + `mc-db-updates.sh`, then starts the job and pcache crons.

**Tests (PHPUnit 8)**
- Tests live in `tests/` and most of them call the app over HTTP at `http://localhost:8888` (see `tests/classes/TestCase.php`), so **the PHP server must be running** while tests execute.
- Full local run: `scripts/run-test-local.sh [--createdb]`. It needs `src/protected/application/conf/conf-test-local.php` (a local copy of `conf-test.php` pointing at your Postgres). It recompiles sass, applies DB updates to the test DB, starts `php -S 0.0.0.0:8888`, runs the whole `tests/` directory and kills the server.
- Single test file (same server setup as the script, run by hand):
  ```
  cd src && MAPASCULTURAIS_CONFIG_FILE=conf-test-local.php php -d variables_order=EGPCS -S 0.0.0.0:8888 &
  cd .. && MAPASCULTURAIS_CONFIG_FILE=conf-test-local.php src/protected/vendor/phpunit/phpunit/phpunit tests/AgentTest.php
  ```
  Add `--filter testName` to run one method. Stop the background server afterwards.
- Docker variant: `scripts/run-tests-docker.sh [tests/File.php]` (the optional argument is a path under `tests/`).
- JS tests exist as loose files (`tests/*.js`) with no runner configured in this repo.

**Database and updates**
- `scripts/db-update.sh <domain> <save_log 0|1> <config.php>` runs `src/protected/tools/apply-updates.php`. It executes `application/db-updates.php` plus every `db-updates.php` found in the active theme and in plugins, and records each named update in the `DbUpdate` table so it runs once.
- `scripts/mc-db-updates.sh -c=<config> -p=<processes>` runs the queued data migrations in `src/protected/mc-updates.php` (`DB_UPDATE::enqueue`, parallel workers).
- `scripts/deploy.sh` is the full deploy: composer, sass, proxies, DB updates. Read `documentation/releases-notes/` for release-specific manual steps before running it on a real environment.
- `scripts/generate-proxies.sh` regenerates `src/protected/DoctrineProxies` after entity mapping changes.
- Dump/restore helpers: `scripts/dump.sh`, `scripts/restore-dump.sh`. Schema seeds are in `db/` (`schema.sql`, `initial-data.sql`, `db-test.sql`).

**Assets**
- `scripts/compile-sass.sh` compiles `BaseV1` and the active theme's `assets/css/sass/main.scss` to `main.css`. Use `scripts/watch-active-theme-sass.sh` or `dev-scripts/watch-sass.sh` to watch. Needs Ruby `sass` 3.4.x.

**Tooling and CI**
- No PHP lint/format config is committed. `.editorconfig` specifies PHP with 4-space indent, LF and PSR-12.
- `.travis.yml` is legacy (PHP 7.2, Postgres 9.6). Current CI is `.github/workflows/cicd_homolog.yml` and `cicd_prod.yml`: on merge they build the Docker image (`Dockerfile`, PHP 7.2-fpm, Node 14, Ruby sass) and deploy it.

## Git workflow

- `develop` is the integration branch. Features branch off `develop` and PR into `develop`.
- `main` is the stable branch. Bug-fix branches come from `main`.
- Git submodules (see `.gitmodules`) hold the Recourse, Accessibility, LocationStateCity, EditOpportunityType, PublicConsultation, BigSheetImporter, MultipleLocalAuth, ConectaEnte plugins and the Ceara theme. After a fresh clone run `git submodule update --init --recursive`. Changes inside a submodule must be committed in that submodule's repo first.
- Each change should add notes to `documentation/releases-notes/next.md` (anything a deployer must do) and to `documentation/changelogs/` (the changelog entry).

## Revisão de código

- A skill do projeto `.claude/skills/revisao-codigo/` faz revisão consultiva de PR, branch ou diff. Ela aplica os critérios de Clean Code, SOLID e as boas práticas do projeto, descritos em `.claude/skills/revisao-codigo/references/criterios.md`.
- Para usar, peça algo como "revise o PR 123" ou "revise a branch atual". A skill revisa só o código alterado, não o repositório inteiro, e não publica comentários no GitHub.
- `.claude/settings.json` (compartilhado) libera apenas comandos de leitura de git e `gh pr`. Configurações pessoais ficam em `.claude/settings.local.json`, que não é versionado.

## Architecture (big picture)

**Bootstrap and config**
- `src/protected/application/bootstrap.php` loads `bootstrap-common.php`, then the config file selected by the `MAPASCULTURAIS_CONFIG_FILE` env var (relative to `application/conf/`; defaults to `conf/config.php`), then `App::i()->init($config)`.
- `conf/conf-base.php` merges every `conf/conf-base.d/*.php` in sorted order. These files set the defaults and read most values through `env()`. Per-environment overrides come from `conf/config.php` and `conf/config.d/`. Docker builds copy `compose/` config into those locations.
- Config keys like `themes.active` (from `ACTIVE_THEME`) and `plugins` (`conf-base.d/plugins.php`) control what loads.

**App core** — `src/protected/application/lib/MapasCulturais/`
- `App.php` is a singleton built on Slim 2. `init()` loads, in order: plugins from the `plugins` config, then modules from `lib/modules/*` and plugin modules, then the active theme. It then runs pending DB updates (`_dbUpdates`). Extension points are `$app->hook('...')` / `applyHookBoundTo` calls, which themes and plugins use to change behaviour without forking core.
- `Entities/` holds Doctrine entities (about 100). Each extends `Entity` and uses traits such as `EntityFiles`, `EntityMetadata`, `EntityAgentRelation`, `EntitySoftDelete`, `EntityTaxonomies`. Metadata lives in `XxxMeta` classes. The ORM uses annotations, with DBAL types in `DoctrineEnumTypes/` and `Types/`.
- Permissions: `Entity::checkPermission('action')` calls `canUser('action')`, which dispatches to `canUserAction()` if the entity defines it, or to the generic check otherwise. Read `documentation/docs/mc_developer_guide.md` and `mc_permission_cache.md` before changing access rules. Results are cached in `pcache` and rebuilt by background workers via the `permission_cache_pending` queue.
- `Controllers/` handle HTTP per entity. Routes are declared in `conf-base.d/routes.php` and `RoutesManager`. A JSON API is exposed through `ApiOutputs/`. `Storage/` handles files, with private uploads kept outside `src/` (`private-files/`, config key `private_dir`).
- Background work goes through `enqueueJob()` and `JobTypes/`, run by `compose/jobs-cron.sh` and `scripts/execute-job.sh`. Messaging uses RabbitMQ via `Services/AmqpQueueService.php`.

**Modules, plugins and themes**
- `lib/modules/<Name>/` (for example `Seals`, `Diligence`, `OpportunityPhases`, `RegistrationsDraw`, `PDFReport`, `LGPD`) each has a `Module.php` with `_init()` and `register()`. A module's own controllers, entities, views and assets sit beside it.
- `application/plugins/<Name>/Plugin.php` extends `MapasCulturais\Plugin`. Plugins package optional features. The `EvaluationMethod*` plugins implement the evaluation methods for opportunities. The `SealModel*` plugins implement seal layouts.
- `application/themes/<Name>/` contains views, layouts, assets, and a `Theme.php` that extends a base theme. `Ceara` extends `BaseV1`, so anything Ceara does not override falls back to `BaseV1`. Each theme may ship its own `db-updates.php`, `conf-base.php` and `taxonomies.php`/`space-types.php`-style type definitions.
- Opportunity, registration and evaluation logic is the most fork-specific area. Opportunity types come from `conf/opportunity-types.php`, and the registration form and evaluation flows span `modules/OpportunityPhases`, `modules/Diligence`, `modules/OpinionManagement` and the `EvaluationMethod*` plugins.

**Tests**
- `tests/classes/TestCase.php` and `tests/classes/TestFactory.php` provide the base class and entity factories. Feature tests cover entities, permissions, workflows, seals, registrations and the API. Test DB state comes from `db/db-test.sql` plus the updates run by `run-test-local.sh`.
