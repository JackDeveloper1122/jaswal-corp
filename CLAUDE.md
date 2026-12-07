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
- Migrations do not run on deploy. If a change adds one, tell Mustafa to run `php artisan migrate --force` on the server
- Workflow/approval logic and role permissions count as risky (see below)
- Keep the existing code style

## Deploying
A push to `main` is a deploy. `.github/workflows/deploy.yml` syntax-checks PHP, checks the server connection, then runs `.deploy/deploy.sh`:
- it sends only deployable files (app, config, resources, routes, migrations, lang, bootstrap/app.php) changed since the `deployed` tag
- server: 20i StackCP, `jaswalcorp01.com@ssh.us.stackcp.com`, port 22, app in `~/public_html`
- it backs up replaced files first, and rolls back on its own if `/` stops returning 200
- it never touches `.env`, storage, vendor or the database

So:
- small, safe changes: commit and push to `main`
- risky changes: push a branch `claude/<name>` and let Mustafa merge it
- `composer.json` changes do NOT deploy vendor. Tell Mustafa to run `composer install --no-dev` on the server
- rollback: `bash .deploy/deploy.sh --rollback` from a machine with the deploy key
- VS Code's SFTP upload-on-save should be off, so live only changes through git
