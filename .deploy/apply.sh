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

php artisan view:clear >/dev/null
if [ -f bootstrap/cache/config.php ] && grep -q '^config/' "$in/.deploy/files.txt"; then php artisan config:cache >/dev/null; fi
if ls bootstrap/cache/routes-*.php >/dev/null 2>&1 && grep -q '^routes/' "$in/.deploy/files.txt"; then php artisan route:cache >/dev/null; fi

cd ~ && rm -rf "$in"
ls -1t "$backups"/*.tgz 2>/dev/null | tail -n +31 | while read -r old; do rm -f "$old" "${old%.tgz}.new"; done

echo "Deployed ${#files[@]} files$([ ${#gone[@]} -gt 0 ] && [ -n "${gone[0]}" ] && echo ", removed ${#gone[@]}") · backup $ts"
