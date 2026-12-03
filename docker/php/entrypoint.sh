#!/bin/sh
set -eu

if [ -f composer.lock ]; then
    lock_hash="$(sha256sum composer.lock | cut -d ' ' -f 1)"
    installed_hash="$(cat vendor/.multiverse-composer-lock-hash 2>/dev/null || true)"

    if [ ! -f vendor/autoload.php ] || [ "$lock_hash" != "$installed_hash" ]; then
        echo "Instalando dependencias PHP desde composer.lock..."
        composer install --no-interaction --prefer-dist --no-progress
        mkdir -p vendor
        printf '%s\n' "$lock_hash" > vendor/.multiverse-composer-lock-hash
    fi
fi

php artisan storage:link --force

exec "$@"

