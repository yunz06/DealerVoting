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
- The first Owner must be created deliberately against the correct target database. Do not create a second Owner.
- Production compatibility and deployment have not been tested from this packaging environment.

## Creating the first Owner on InfinityFree (one-time HTTP endpoint)

Because InfinityFree free hosting does not allow remote MySQL connections or SSH/CLI execution of `scripts/bootstrap-owner.php`, use the temporary one-time `POST /setup/owner` endpoint:

1. **Ensure database schema & roles exist**: import migrations `001`–`004` (only if `users.username` does not already exist) and `database/seeds/001_seed_roles.sql` via phpMyAdmin in the InfinityFree control panel. Confirm `roles` contains `OWNER`, `MANAGER`, `MEMBER`, and `users` has **no** `OWNER` account yet.
2. **Generate a strong random token** (at least 32 characters, e.g. 64 hex chars):
   ```powershell
   -join ((1..32) | ForEach-Object { '{0:x2}' -f (Get-Random -Maximum 256) })
   ```
   Or on Linux/macOS: `openssl rand -hex 32`.
3. **Add `OWNER_BOOTSTRAP_TOKEN` to `.env` on hosting** (via FTP / File Manager):
   ```ini
   OWNER_BOOTSTRAP_TOKEN=<paste-64-char-random-token>
   ```
4. **Deploy the application files** (including `app/Controllers/OwnerBootstrapController.php`, `app/Core/Request.php`, and `routes/web.php`).
5. **Send a `POST` request over HTTPS to `/setup/owner`** with the token in a request header (`X-Bootstrap-Token` or `Authorization: Bearer <token>`) and `full_name`, `email`, `password`, `password_confirmation`. Note that the username is fixed to `dealeradmin`:
   ```powershell
   $body = @{
       full_name             = "Nguyen Van A"
       email                 = "owner@example.com"
       password              = "StrongPasswordHere!"
       password_confirmation = "StrongPasswordHere!"
   }
   Invoke-RestMethod -Uri "https://your-domain.infinityfreeapp.com/setup/owner" `
       -Method Post `
       -Headers @{ "X-Bootstrap-Token" = "<your-token>" } `
       -Body $body
   ```
   Or using `curl`:
   ```bash
   curl -X POST "https://your-domain.infinityfreeapp.com/setup/owner" \
     -H "X-Bootstrap-Token: <your-token>" \
     -d "full_name=Nguyen Van A" \
     --data-urlencode "email=owner@example.com" \
     --data-urlencode "password=StrongPasswordHere!" \
     --data-urlencode "password_confirmation=StrongPasswordHere!"
   ```
6. **Verify login**: open `/login` and sign in with username `dealeradmin` and the password you set.
7. **Mandatory cleanup immediately after success**:
   - Even though the endpoint is automatically disabled via `storage/cache/owner-bootstrap.lock` and the database `OWNER` check, **delete `app/Controllers/OwnerBootstrapController.php` from the hosting server** via FTP / File Manager (`routes/web.php` checks `is_file(...)` before registering the route, so deleting the controller file cleanly disables `/setup/owner`).
   - **Remove `OWNER_BOOTSTRAP_TOKEN` from `.env`** on the hosting server.
   - Keep `storage/cache/owner-bootstrap.lock` intact (do not expose `storage/` publicly).
