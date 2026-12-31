#!/usr/bin/env bash
# Runs on the server, inside the unpacked bundle (~/deploy-in/<time>): backs up the files about to be
# replaced, puts the new ones in place all at once, removes deleted ones and clears the caches.
set -euo pipefail
ts=$1
in=$PWD
app=$HOME/${2:-public_html}
backups=$HOME/deploy-backups
mkdir -p "$backups"

mapfile -t files < "$in/.deploy/files.txt"
mapfile -t gone < "$in/.deploy/deleted.txt"

cd "$app"

# Back up the current copies, and note the files that are new (a rollback removes those).
: > "$backups/$ts.new"
existing=()
for f in "${files[@]}" "${gone[@]}"; do
    [ -z "$f" ] && continue
    if [ -e "$f" ]; then existing+=("$f"); else echo "$f" >> "$backups/$ts.new"; fi
done
if [ ${#existing[@]} -gt 0 ]; then tar czf "$backups/$ts.tgz" "${existing[@]}"; else tar czf "$backups/$ts.tgz" -T /dev/null; fi

# Everything in place in one step.
if [ ${#files[@]} -gt 0 ]; then (cd "$in" && tar cf - "${files[@]}") | tar xf -; fi
for f in "${gone[@]}"; do [ -n "$f" ] && rm -f -- "$f"; done

# Packages changed: install them.
if grep -qE '^composer\.(json|lock)$' "$in/.deploy/files.txt"; then
    if [ -f composer.phar ]; then php composer.phar install --no-dev --no-interaction --optimize-autoloader --quiet
    else composer install --no-dev --no-interaction --optimize-autoloader --quiet; fi
fi

# New migrations: back up the database, then run them.
if grep -q '^database/migrations/' "$in/.deploy/files.txt"; then
    env_get() { grep -E "^$1=" .env | tail -1 | cut -d= -f2- | sed -e 's/^"//;s/"$//' -e "s/^'//;s/'$//" || true; }
    conn=$(env_get DB_CONNECTION)
    if [ "$conn" = mysql ] || [ "$conn" = mariadb ]; then
        mkdir -p "$HOME/db-backups"
        MYSQL_PWD="$(env_get DB_PASSWORD)" mysqldump --single-transaction --no-tablespaces \
            -h "$(env_get DB_HOST)" -P "$(env_get DB_PORT | grep . || echo 3306)" -u "$(env_get DB_USERNAME)" "$(env_get DB_DATABASE)" \
            | gzip > "$HOME/db-backups/$ts.sql.gz"
        ls -1t "$HOME"/db-backups/*.sql.gz | tail -n +11 | xargs -r rm -f
    fi
    # Only the new migrations: most live tables were made by hand and are not in the migrations table,
    # so a plain "migrate" would try to create them again.
    while read -r m; do php artisan migrate --force --path="$m" </dev/null; done < <(grep '^database/migrations/' "$in/.deploy/files.txt")
    migrated=" · migrated (db backup ~/db-backups/$ts.sql.gz)"
fi

php artisan view:clear >/dev/null
if [ -f bootstrap/cache/config.php ] && grep -q '^config/' "$in/.deploy/files.txt"; then php artisan config:cache >/dev/null; fi
if ls bootstrap/cache/routes-*.php >/dev/null 2>&1 && grep -q '^routes/' "$in/.deploy/files.txt"; then php artisan route:cache >/dev/null; fi

# Cleanup only, so it must never fail the deploy: the server's network storage can refuse to remove this
# folder while this script is still running from it. Leftovers are cleared by a later deploy.
cd ~
rm -rf "$in" 2>/dev/null || true
find "$HOME/deploy-in" -mindepth 1 -maxdepth 1 -type d -mmin +60 -exec rm -rf {} + 2>/dev/null || true
ls -1t "$backups"/*.tgz 2>/dev/null | tail -n +31 | while read -r old; do rm -f "$old" "${old%.tgz}.new"; done

echo "Deployed ${#files[@]} files$([ ${#gone[@]} -gt 0 ] && [ -n "${gone[0]}" ] && echo ", removed ${#gone[@]}") · backup $ts${migrated:-}"
