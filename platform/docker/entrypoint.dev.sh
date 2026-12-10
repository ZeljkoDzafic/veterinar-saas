#!/bin/sh
# Development entrypoint without the production boot sequence
set -e

# Create required directories
mkdir -p \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/app/private \
    storage/app/public \
    storage/logs \
    bootstrap/cache

# Install dependencies if vendor doesn't exist
if [ ! -f vendor/autoload.php ]; then
    echo "[entrypoint.dev] vendor/autoload.php not found - run 'docker compose exec app composer install'" >&2
fi

case "${1:-}" in
    -*)
        set -- frankenphp run "$@"
        ;;
esac

exec "$@"
