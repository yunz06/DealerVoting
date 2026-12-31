# Deployment preparation — InfinityFree + GitHub Actions

Deployment is prepared but not executed. The hosting account's FTP hostname, username, password and server directory are unknown and must be copied from the actual hosting control panel.

## GitHub repository secrets

Add these repository Actions secrets:

- `FTP_SERVER` — FTP hostname from the hosting panel.
- `FTP_USERNAME` — FTP username.
- `FTP_PASSWORD` — FTP password.
- `FTP_SERVER_DIR` — exact target directory from FTP panel (do not guess; confirm the directory that serves the domain).

The workflow uses the maintained `SamKirkland/FTP-Deploy-Action` v4.4.0 release. See the [official release page](https://github.com/SamKirkland/FTP-Deploy-Action/releases).

## First deployment

1. Back up all current website files using FTP.
2. Confirm the server directory and whether the domain already has files.
3. Confirm the production PHP version and database version in the hosting panel.
4. Create/configure the production database separately; do not reuse local credentials.
5. Import migrations in order only after inspecting the production schema. Migration 004 must be applied only if `users.username` and `uq_users_username` do not already exist.
6. Configure a production `.env` over FTP with production DB values. The `.env` is not in Git and must remain blocked from HTTP by `.htaccess`.
7. Open GitHub Actions and run `Deploy to InfinityFree` with `dry_run=true` first. Inspect the proposed file changes.
8. Only after confirming backup, server directory, config and dry-run result, run manually with `dry_run=false`.

## Important safeguards

- The workflow runs only from manual `workflow_dispatch`; no push-triggered production deploy is configured.
- `dangerous-clean-slate` is disabled.
- `.env`, `.git`, docs, tests, database migration files, bootstrap scripts, logs, caches, sessions and local runtime data are excluded from FTP sync.
- Do not place FTP or database credentials in workflow YAML or source files.
- Do not deploy a local `.env`.
- The first Owner must be created deliberately against the correct target database. Do not create a second Owner. If the hosting plan does not provide CLI access or remote DB access, decide on a separately reviewed production provisioning method before go-live; do not expose the CLI bootstrap script as a public HTTP route.
- Production compatibility and deployment have not been tested from this packaging environment.
