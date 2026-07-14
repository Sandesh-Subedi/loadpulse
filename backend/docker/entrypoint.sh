#!/bin/sh
set -e

# Wait for MySQL to accept connections.
if [ -n "$DB_HOST" ]; then
  echo "Waiting for database at $DB_HOST:${DB_PORT:-3306}..."
  ATTEMPTS=0
  until php -r "new PDO('mysql:host='.getenv('DB_HOST').';port='.(getenv('DB_PORT')?:'3306'), getenv('DB_USERNAME'), getenv('DB_PASSWORD'));" 2>/dev/null; do
    ATTEMPTS=$((ATTEMPTS + 1))
    if [ "$ATTEMPTS" -gt 60 ]; then
      echo "Database never became ready" >&2
      exit 1
    fi
    sleep 2
  done
  echo "Database is up."
fi

# Generate APP_KEY if missing (stored only in the container env for demo).
if [ -z "$APP_KEY" ]; then
  export APP_KEY=$(php artisan key:generate --show)
  echo "Generated APP_KEY for this container."
fi

# Only the API container runs migrations/seeds (RUN_MIGRATIONS=1).
if [ "$RUN_MIGRATIONS" = "1" ]; then
  php artisan migrate --force
  php artisan db:seed --force
fi

exec "$@"
