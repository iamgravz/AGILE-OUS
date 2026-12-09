#!/usr/bin/env bash
# Runs on the Hostinger server, started by the CI/CD workflow after the tests pass.
# Puts the uploaded release live: backup first, then sync the files, dependencies, migrations and the preflight check.
# .env, storage/ (uploads, backups, logs) and vendor/ on the server are never replaced.
set -euo pipefail

SHA="${1:-unknown}"
APP="$HOME/agile"
RELEASE="$HOME/agile_release"
ARCHIVE="$HOME/agile-release.tar.gz"
STAMP=$(date +%Y%m%d-%H%M%S)
KEEP_BACKUPS=10

# One deployment at a time.
exec 9>"$HOME/.agile-deploy.lock"
flock -n 9 || { echo "Another deployment is running."; exit 1; }

echo "== Unpacking release $SHA"
rm -rf "$RELEASE"
mkdir -p "$RELEASE"
tar xzf "$ARCHIVE" -C "$RELEASE"

echo "== Backing up the live files to agile-backup-$STAMP.tar.gz"
(cd "$HOME" && tar czf "agile-backup-$STAMP.tar.gz" --exclude=agile/vendor agile)

OLD_LOCK=$(sha256sum "$APP/composer.lock" | cut -d' ' -f1)

echo "== Syncing files"
rsync -ac --delete \
    --exclude=/.env --exclude=/.env.production --exclude=/storage/ --exclude=/vendor/ \
    --exclude=/DEPLOY-HOSTINGER.md --exclude=/tests/ --exclude=/docs/word/ \
    --exclude=/phpstan.neon --exclude=/phpunit.xml --exclude=/.github/ \
    "$RELEASE/" "$APP/"

cd "$APP"

if [ "$OLD_LOCK" != "$(sha256sum composer.lock | cut -d' ' -f1)" ] || [ ! -f vendor/autoload.php ]; then
    echo "== Libraries changed: composer install"
    composer install --no-dev --optimize-autoloader --no-interaction --no-progress
fi

echo "== Database migrations"
php database/setup.php

echo "== Preflight check"
php jobs/preflight.php

echo "== Cleaning up (keeping the newest $KEEP_BACKUPS backups)"
ls -1t "$HOME"/agile-backup-*.tar.gz | tail -n +$((KEEP_BACKUPS + 1)) | xargs -r rm --
rm -rf "$RELEASE" "$ARCHIVE" "$HOME/deploy.sh"

echo "$(date '+%F %T') $SHA" >> "$HOME/agile-deploys.log"
echo "== Live: $SHA"
