# Jaswal Corp (jaswalcorp01.com)

Construction project portal: change orders and payment applications moving between roles, with discussions, PDFs, email and push notifications.
Roles each have their own controllers and views: Owner, GC, Architect, Subcontractor, Staff.

## Stack
- Laravel 12, PHP 8.2+ (server runs 8.3)
- Blade views, static assets in `public/dashboard_assets` (no Vite build in use)
- The repo holds only the app code. `artisan`, `vendor`, `composer` and `.env` exist only on the server

## Where things are
- Controllers per role: `app/Http/Controllers/{Owner,gc,Architect,Subcontractor,Staff}`, plus the change order workflow (`ChangeOrderWorkflowController*`) and discussion controllers
- Views per role: `resources/views/{owner,gc,architect,subcontractor,staff}`, PDFs in `resources/views/pdfs`, emails in `resources/views/emails`
- Routes: `routes/web.php`
- `scratch/` holds one-off server scripts. Not deployed; leave them alone

## Rules
- Never commit `.env`, `.vscode/` (it holds the SFTP password), dumps or zips
- New DB changes go in a new migration. Never edit a migration that has already shipped
- Migrations run automatically on deploy, after a mysqldump backup to `~/db-backups/` on the server (last 10 kept). The deploy runs only the migrations it sends (`--path`), because the live `migrations` table doesn't list the older ones: never run a plain `migrate` on live. Write them so they are safe to run on live data
- Workflow/approval logic and role permissions count as risky (see below)
- Keep the existing code style

## Deploying
A push to `main` is a deploy. Pushes from Claude's session don't start the workflow on this repo, so after every push run `gh workflow run deploy.yml -R JackDeveloper1122/jaswal-corp --ref main` (Mustafa approved this on 2026-12-08), then check it with `gh run watch`. `.github/workflows/deploy.yml` syntax-checks PHP, checks the server connection, then runs `.deploy/deploy.sh`:
- it sends only deployable files (app, config, resources, routes, migrations, lang, bootstrap/app.php, `public/dashboard_assets`, `public/sw.js`, `public/.user.ini`, favicon, robots.txt; not `public/index.php` or `.htaccess`) changed since the `deployed` tag
- server: 20i StackCP, `jaswalcorp01.com@ssh.us.stackcp.com`, port 22, app in `~/public_html`
- it backs up replaced files first, and rolls back on its own if `/` stops returning 200
- it never touches `.env` or storage; it only changes the database through migrations

To see whether live and git match (read-only): `gh workflow run check-live.yml -R JackDeveloper1122/jaswal-corp --ref main`, then grep its log for `RESULT`.

So:
- small, safe changes: commit and push to `main`
- risky changes (see Rules): describe the change in one or two lines and get Mustafa's OK in chat, then push to `main` yourself. No branches for him to merge
- `composer.json`/`composer.lock` changes deploy too, and the server runs `composer install --no-dev` on its own
- if the composer or migration step fails, the files roll back on their own
- Mustafa does no manual server steps. Do everything through code and the deploy
- rollback: `bash .deploy/deploy.sh --rollback` from a machine with the deploy key
- VS Code's SFTP upload-on-save should be off, so live only changes through git
