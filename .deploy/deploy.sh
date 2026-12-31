#!/usr/bin/env bash
# Deploys Jaswal Corp to jaswalcorp01.com in one go.
#
#   .deploy/deploy.sh                 send what changed since the last deploy
#   .deploy/deploy.sh "PaymentTest" same, after running those tests first (stops if they fail)
#   .deploy/deploy.sh --dry           just list what would be sent
#   .deploy/deploy.sh --rollback      put back the files the last deploy replaced
#   .deploy/deploy.sh --check         read-only: does live match this copy exactly?
#
# Only committed changes are sent: the app files changed since the commit tagged "deployed", plus
# the built styles when resources changed. They travel in one compressed stream over SSH and are put
# in place all at once (no half-updated pages), after the server's current copies are backed up.
# Never touches .env, storage, vendor or the database. If the site stops answering, it rolls back.
set -euo pipefail
cd "$(dirname "$0")/.."

HOST=jaswalcorp01.com@ssh.us.stackcp.com
APP_DIR=${APP_DIR:-public_html}   # app folder, relative to the server home
SITE=https://jaswalcorp01.com
SSH=(ssh -i "$HOME/.ssh/jaswal_live" -p 22 -o BatchMode=yes -o ConnectTimeout=20 -o LogLevel=ERROR "$HOST")
DEPLOYABLE='^(app|config|resources|routes|database/migrations|lang)/|^bootstrap/app\.php$|^composer\.(json|lock)$|^public/(dashboard_assets/|(\.user\.ini|sw\.js|favicon\.ico|robots\.txt)$)'
MARK=deployed

# Read-only: compare every app file (code, config, views, migrations, public, built styles, package
# lists) on the server with this copy, and list anything that differs or exists on one side only.
if [ "${1:-}" = "--check" ]; then
    # Not code, so not compared: FTP's half-finished *.tmp.* uploads, the host's error_log, and old
    # style builds the live manifest no longer points to.
    list='find app config resources routes database/migrations bootstrap/app.php public composer.json composer.lock artisan -type f -not -path "public/storage/*" -not -name hot -not -name error_log -not -name "*.tmp.*" 2>/dev/null'
    remote=$("${SSH[@]}" "cd ~/$APP_DIR && $list | sort | while read -r f; do case \$f in public/build/assets/*) grep -q \"\${f#public/build/}\" public/build/manifest.json || continue;; esac; echo \"\$f\"; done | xargs md5sum" | awk '{print $2" "$1}' | sort)
    local=$({ git ls-files app config resources routes database/migrations bootstrap/app.php public composer.json composer.lock artisan | grep -v '^public/build/'; ls public/build/manifest.json public/build/assets/*; } \
        | sort | xargs md5sum | sed 's/ \*/  /' | awk '{print $2" "$1}' | sort)
    differ=$(join <(echo "$remote") <(echo "$local") | awk '$2!=$3{print "  differs:        "$1}')
    server_only=$(comm -23 <(echo "$remote" | cut -d' ' -f1) <(echo "$local" | cut -d' ' -f1) | sed 's/^/  only on server: /')
    local_only=$(comm -13 <(echo "$remote" | cut -d' ' -f1) <(echo "$local" | cut -d' ' -f1) | sed 's/^/  only here:      /')
    if [ -z "$differ$server_only$local_only" ]; then echo "Identical: $(echo "$local" | wc -l) files match exactly."; else printf '%s\n' "$differ" "$server_only" "$local_only" | sed '/^$/d'; fi
    exit
fi

if [ "${1:-}" = "--rollback" ]; then
    "${SSH[@]}" "cd ~/$APP_DIR"' && ts=$(ls -1t ~/deploy-backups/*.tgz 2>/dev/null | head -1) && [ -n "$ts" ] && b=${ts%.tgz} \
        && tar xzf "$ts" && { [ -s "$b.new" ] && xargs -r rm -f < "$b.new" || true; } && php artisan view:clear >/dev/null \
        && mv "$ts" "$b.rolled-back.tgz" && echo "Rolled back $(basename "$b")"'
    exit
fi

# Only what's committed, so what goes live is exactly what was tested.
if [ -n "$(git status --porcelain -- app config resources routes database/migrations lang bootstrap/app.php)" ]; then
    echo "Stopped: commit the changes first."; exit 1
fi

files=$(git diff --no-renames --name-only --diff-filter=d "$MARK" HEAD | grep -E "$DEPLOYABLE" || true)
gone=$(git diff --no-renames --name-only --diff-filter=D "$MARK" HEAD | grep -E "$DEPLOYABLE" || true)

# Styles are built from the views: rebuild and send them whenever anything in resources changed.
if echo "$files" | grep -qE '^resources/|tailwind|vite'; then
    if [ -f package.json ] && [ "${1:-}" != "--dry" ]; then npm run build >/dev/null 2>&1 || { echo "Stopped: the style build failed."; exit 1; }; fi
    [ -f public/build/manifest.json ] && files=$(printf '%s\n%s\n' "$files" "$(ls public/build/manifest.json public/build/assets/*)")
fi
files=$(echo "$files" | sed '/^$/d')

if [ -z "$files$gone" ]; then echo "Nothing to deploy: live is up to date."; exit 0; fi

if [ "${1:-}" = "--dry" ]; then
    echo "Would send $(echo "$files" | sed '/^$/d' | wc -l) files, remove $(echo "$gone" | sed '/^$/d' | wc -l):"; echo "$files"; echo "$gone" | sed '/^$/d;s/^/  remove /'; exit 0
fi

if [ -n "${1:-}" ]; then
    out=$(php artisan test --filter "$1" 2>&1 || true)
    { echo "$out" | grep -qE "Tests:.*passed" && ! echo "$out" | grep -q "FAILED"; } || { echo "Stopped: tests for \"$1\" failed."; exit 1; }
fi

# Pack the files, the lists and the server-side step into one bundle.
stage=$(mktemp -d)
trap 'rm -rf "$stage"' EXIT
echo "$files" | tar cf - -T - | tar xf - -C "$stage"
mkdir -p "$stage/.deploy"
echo "$files" > "$stage/.deploy/files.txt"
echo "$gone" | sed '/^$/d' > "$stage/.deploy/deleted.txt"
tr -d '\r' < .deploy/apply.sh > "$stage/.deploy/apply.sh"

ts=$(date +%Y%m%d-%H%M%S)
result=$(tar czf - -C "$stage" . | "${SSH[@]}" "mkdir -p ~/deploy-in/$ts && cd ~/deploy-in/$ts && tar xzf - && bash .deploy/apply.sh $ts $APP_DIR") || {
    "$0" --rollback >/dev/null 2>&1 || true
    echo "Server step failed (composer or migration), files rolled back. DB backup is in ~/db-backups."; exit 1
}

# The site must still answer; if not, put everything back.
# Checked inside Laravel on the server: StackCP's bot protection answers 429 to any outside request.
# While the site is in maintenance mode (storage/framework/down) there is nothing to check, so it passes.
code=$("${SSH[@]}" "cd ~/$APP_DIR && if [ -f storage/framework/down ]; then echo 200; exit; fi; php -r 'require \"vendor/autoload.php\"; \$a=require \"bootstrap/app.php\"; \$k=\$a->make(Illuminate\\Contracts\\Http\\Kernel::class); echo \$k->handle(Illuminate\\Http\\Request::create(\"/\",\"GET\"))->getStatusCode();' 2>/dev/null | tail -c 3")
if [ "$code" != "200" ]; then
    "$0" --rollback >/dev/null
    echo "Site answered $code after deploying, so it was rolled back. Nothing changed live."; exit 1
fi

git tag -f "$MARK" HEAD >/dev/null
echo "$result · site OK"
