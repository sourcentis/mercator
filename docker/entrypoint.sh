#!/bin/bash
set -e
exec 1>/proc/1/fd/1 2>/proc/1/fd/2

# ---------------------------------------------------------------------------
# Mercator - Docker Entrypoint
#
# Tourne entièrement en tant que mercator (USER mercator dans le Dockerfile).
# Aucune opération root, aucun su-exec, aucun chown.
# Les permissions sont fixées au build (Dockerfile).
#
# Phase 1 : création des répertoires runtime puis init Laravel
# Phase 2 (--init-only) : migrations, passport, cache
# ---------------------------------------------------------------------------

APP_DIR=/var/www/mercator

VERSION=$(cat "${APP_DIR}/version.txt" 2>/dev/null || echo "unknown")
echo "🚀 Starting Mercator version: ${VERSION}"
export APP_VERSION="${VERSION}"

# ---------------------------------------------------------------------------
# PHASE 2 — initialisation Laravel (appelé par la phase 1)
# ---------------------------------------------------------------------------
if [ "$1" = "--init-only" ]; then
  shift

  export LOG_CHANNEL=${LOG_CHANNEL:-single}

  # APP_KEY : doit être fournie par instance (environnement ou .env monté).
  # Pas de génération automatique : une clé créée dans le conteneur serait
  # perdue à sa recréation (sessions, liens signés et secrets chiffrés cassés).
  APP_KEY_VALUE="${APP_KEY:-$(sed -n 's/^APP_KEY=//p' "${APP_DIR}/.env" 2>/dev/null | head -n1)}"
  APP_KEY_VALUE="${APP_KEY_VALUE%\"}"
  APP_KEY_VALUE="${APP_KEY_VALUE#\"}"

  # Clé publiée par erreur dans .env.sqlite (images <= 2026.11.26) : connue de tous.
  LEAKED_APP_KEY="base64:8G7TpThygUJfQe6zFaijVOYW7+Wk5faxHpu5V4DiUP0="

  if [ -z "${APP_KEY_VALUE}" ] || [ "${APP_KEY_VALUE}" = "${LEAKED_APP_KEY}" ]; then
    if [ -n "${APP_KEY_VALUE}" ]; then
      echo "❌ APP_KEY is the publicly known key shipped in older Mercator images."
      echo "   It allows forging sessions and signed URLs. Rotate it now."
    else
      echo "❌ APP_KEY is not set."
    fi
    echo "   Generate one key per instance and pass it in the environment:"
    echo "     echo \"base64:\$(openssl rand -base64 32)\""
    echo "   then set APP_KEY=<value> (docker-compose 'environment:' or --env-file)."
    echo "   Note: changing the key invalidates sessions, export links and the"
    echo "   stored MONARC password (re-enter it in Configuration)."
    exit 1
  fi

  # AES-256-CBC (config/app.php) : clé de 32 octets exactement, sinon Laravel
  # échoue au premier chiffrement (cookie de session), pas pendant l'init.
  case "${APP_KEY_VALUE}" in
    base64:*) APP_KEY_LEN=$(printf '%s' "${APP_KEY_VALUE#base64:}" | base64 -d 2>/dev/null | wc -c) ;;
    *)        APP_KEY_LEN=${#APP_KEY_VALUE} ;;
  esac
  if [ "${APP_KEY_LEN}" != "32" ]; then
    echo "❌ APP_KEY is invalid: AES-256-CBC needs a 32-byte key (got ${APP_KEY_LEN} bytes)."
    echo "   A common mistake is omitting the 'base64:' prefix. Generate one with:"
    echo "     echo \"base64:\$(openssl rand -base64 32)\""
    exit 1
  fi

  export APP_KEY="${APP_KEY_VALUE}"
  echo "✅ APP_KEY loaded"

  # Database: wait only for MySQL/MariaDB
  if [ "${DB_CONNECTION}" = "mysql" ] || [ "${DB_CONNECTION}" = "mariadb" ]; then
    echo "🔍 DB_CONNECTION=${DB_CONNECTION} — waiting for database..."
    /usr/local/bin/wait-for-db.sh
  fi

  # Migrations
  echo "🗄️  Running database migrations..."
  if [ "${USE_DEMO_DATA}" = "1" ] || [ "${SEED_DATABASE}" = "1" ]; then
    echo "   → Seeding demo/initial data"
    php artisan migrate --seed --force
  else
    php artisan migrate --force
  fi

  # Passport v13 — --force évite une erreur si les clés existent déjà
  echo "🔑 Generating Passport encryption keys..."
  php artisan passport:keys --force || true

  # Créer le client personnel uniquement s'il n'en existe pas
  CLIENT_COUNT=$(php artisan tinker --no-ansi --execute="echo \DB::table('oauth_clients')->count();" 2>/dev/null \
    | grep -oE '[0-9]+' | tail -1)
  if [ "$CLIENT_COUNT" = "0" ] || [ -z "$CLIENT_COUNT" ]; then
    echo "🔑 Creating personal access client..."
    php artisan passport:client --personal --provider=users --no-interaction
  else
    echo "🔑 Passport client already exists (${CLIENT_COUNT} clients), skipping"
  fi

  echo "🔑 Passport installation complete"

  # Production optimizations
  if [ "${APP_ENV}" = "production" ]; then
    echo "⚡ Caching config, routes and views for production..."
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
  fi

  # Storage link
  echo "🔗 Add storage link"
  php artisan storage:link --force 2>/dev/null || true

  echo "✅ Laravel initialization complete"
  exit 0
fi

# ---------------------------------------------------------------------------
# PHASE 1 — répertoires runtime puis init Laravel
# ---------------------------------------------------------------------------

echo "📁 Ensuring storage directories exist..."
mkdir -p \
  "${APP_DIR}/storage/app/purifier" \
  "${APP_DIR}/storage/app/public" \
  "${APP_DIR}/storage/app/reports" \
  "${APP_DIR}/storage/app/report-templates" \
  "${APP_DIR}/storage/framework/cache/data" \
  "${APP_DIR}/storage/framework/sessions" \
  "${APP_DIR}/storage/framework/views" \
  "${APP_DIR}/storage/logs"

# Créer laravel.log pour que le programme tail de supervisord démarre sans erreur
touch "${APP_DIR}/storage/logs/laravel.log"

echo "🔄 Running Laravel init..."
"$0" "--init-only" "$@"

echo "✅ Mercator ${VERSION} started — env=${APP_ENV:-unknown} db=${DB_CONNECTION:-unknown}" \
  >> "${APP_DIR}/storage/logs/laravel.log"

echo "✅ Mercator initialization complete — starting services"
exec "$@"