#!/bin/sh
set -eu

mkdir -p /var/www/html/public/uploads/covers /var/www/html/public/uploads/avatars
chown -R www-data:www-data /var/www/html/public/uploads 2>/dev/null || true
chmod -R 0775 /var/www/html/public/uploads 2>/dev/null || true

if [ -n "${DB_HOST:-}" ]; then
    attempt=0
    max_attempts=30
    until php -r '
        $dsn = sprintf("pgsql:host=%s;port=%s;dbname=%s", getenv("DB_HOST"), getenv("DB_PORT") ?: "5432", getenv("DB_DATABASE"));
        try {
            new PDO($dsn, getenv("DB_USERNAME"), getenv("DB_PASSWORD"), [PDO::ATTR_TIMEOUT => 2]);
            exit(0);
        } catch (Throwable) {
            exit(1);
        }
    '; do
        attempt=$((attempt + 1))
        if [ "$attempt" -ge "$max_attempts" ]; then
            echo "Database connection timed out after ${max_attempts}s" >&2
            exit 1
        fi
        sleep 1
    done
fi

exec "$@"
