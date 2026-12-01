# ADR-010 — Deploy by Hosting Pods git pull

## Status
[ACCEPTED] · [DOCUMENTED] by the owner (2026-09-02, command updated 2026-11-24). Supersedes the Render Docker deploy (removed July 2026) and, in practice, the GitHub Actions FTPS workflow described in `docs/deployment.md`.

## Context
Render's auto-deploy silently stopped and production ran weeks out of date. The FTPS workflow was written for a host without SSH, but its secrets were never configured.

## Decision
Hosting Pods pulls `main` over SSH with a read-only deploy key, then runs `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force`, `optimize:clear`, `optimize`, and fixes file ownership.

## Alternatives
Keep fixing the FTPS workflow; Laravel Forge or Envoyer; container image builds.

## Consequences
Pushing to `main` deploys within minutes, with no CI secrets to manage.

## Trade-offs
No gate: untested code deploys. No staging. Migrations run without a backup. The old workflow and `/deploy/migrate` endpoint remain as dead weight.

## Evidence
`.github/workflows/deploy.yml`, `docs/deployment.md`, `docs/todo.md`, `bootstrap/app.php` (proxy trust comment).
