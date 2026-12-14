#!/usr/bin/env bash
#
# run.sh — one command to set up and run the ERP backend (Laravel API) and
#          frontend (Vue 3 / Vite) together.
#
# It is idempotent: safe to run repeatedly. It will:
#   1. ensure MySQL is running (Docker, database rp_db_fresh)
#   2. ensure a PHP 8.4 runtime with pdo_mysql exists (Docker if host PHP is missing)
#   3. install backend Composer deps and frontend npm deps when missing
#   4. run migrations (incl. the attendance folder) and seed base + demo data
#      only on a fresh database
#   5. start the API on :9000 and the Vite dev server on :5173
#
# Usage:
#   ./run.sh            # set up and run both (Ctrl+C stops the app servers)
#   ./run.sh --stop     # stop the app servers and the MySQL container
#   ./run.sh --help
#
# Env overrides: BACKEND_PORT, FRONTEND_PORT
#
set -Eeuo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
BACKEND="$ROOT/backend"
FRONTEND="$ROOT/frontend"
RUN_DIR="$ROOT/.run"

# Follow the database configured for the app in backend/.env rather than
# hardcoding one. rp_db_fresh (the earlier local database) is kept untouched
# as a backup.
read_env_db_name() {
  local name
  name="$(grep -E '^[[:space:]]*DB_DATABASE=' "$BACKEND/.env" 2>/dev/null | tail -n1 | cut -d= -f2- || true)"
  name="${name%\"}"; name="${name#\"}"
  name="${name%\'}"; name="${name#\'}"
  printf '%s' "$(printf '%s' "$name" | tr -d '[:space:]')"
}

DB_NAME="${DB_NAME:-$(read_env_db_name)}"
DB_NAME="${DB_NAME:-rp_db_fresh}"
MYSQL_CONTAINER="erp_mysql"
MYSQL_IMAGE="mysql:8.0"
MYSQL_VOLUME="erp_mysql_data"

PHP_IMAGE="erp-php:8.4"
COMPOSER_IMAGE="composer:2"

BACKEND_CONTAINER="erp_backend"
BACKEND_PORT="${BACKEND_PORT:-9000}"
FRONTEND_PORT="${FRONTEND_PORT:-5173}"
API_URL="http://127.0.0.1:${BACKEND_PORT}"
WEB_URL="http://localhost:${FRONTEND_PORT}"

PHP_NATIVE=0
BACKEND_STARTED=0
FRONTEND_STARTED=0

mkdir -p "$RUN_DIR"
touch "$RUN_DIR/backend.log" "$RUN_DIR/frontend.log"

if [ -t 1 ]; then
  C_RESET=$'\e[0m'; C_INFO=$'\e[36m'; C_OK=$'\e[32m'; C_WARN=$'\e[33m'; C_ERR=$'\e[31m'
else
  C_RESET=""; C_INFO=""; C_OK=""; C_WARN=""; C_ERR=""
fi
log()  { printf '%s[run]%s %s\n'   "$C_INFO" "$C_RESET" "$*"; }
ok()   { printf '%s[ ok]%s %s\n'   "$C_OK"   "$C_RESET" "$*"; }
warn() { printf '%s[warn]%s %s\n'  "$C_WARN" "$C_RESET" "$*" >&2; }
die()  { printf '%s[err]%s %s\n'   "$C_ERR"  "$C_RESET" "$*" >&2; exit 1; }

need_cmd() { command -v "$1" >/dev/null 2>&1 || die "required command not found: $1"; }

port_open() { (exec 3<>"/dev/tcp/127.0.0.1/$1") 2>/dev/null && { exec 3>&- 2>/dev/null; return 0; }; return 1; }
http_ok()   { command -v curl >/dev/null 2>&1 || return 1; curl -fsS -o /dev/null --max-time 2 "$1" 2>/dev/null; }
wait_http() {
  local url="$1" tries="${2:-60}" i=0
  while [ "$i" -lt "$tries" ]; do http_ok "$url" && return 0; i=$((i+1)); sleep 1; done
  return 1
}

docker_has_image()  { docker image inspect "$1" >/dev/null 2>&1; }
docker_has_container() { docker ps -a --format '{{.Names}}' 2>/dev/null | grep -qx "$1"; }
docker_running()    { docker ps    --format '{{.Names}}' 2>/dev/null | grep -qx "$1"; }

detect_php() {
  PHP_NATIVE=0
  if command -v php >/dev/null 2>&1; then
    if php -r 'exit(PHP_VERSION_ID >= 80401 ? 0 : 1);' 2>/dev/null \
       && php -m 2>/dev/null | grep -qi '^pdo_mysql$'; then
      PHP_NATIVE=1
      ok "using host PHP $(php -r 'echo PHP_VERSION;')"
    else
      warn "host PHP is < 8.4.1 or lacks pdo_mysql — falling back to Docker"
    fi
  fi
}

start_mysql() {
  if docker_running "$MYSQL_CONTAINER"; then
    ok "MySQL already running ($MYSQL_CONTAINER)"; return 0
  fi
  if port_open 3306 && ! docker_has_container "$MYSQL_CONTAINER"; then
    ok "using existing MySQL already listening on :3306"; return 0
  fi
  need_cmd docker
  if docker_has_container "$MYSQL_CONTAINER"; then
    log "starting existing $MYSQL_CONTAINER ..."
    docker start "$MYSQL_CONTAINER" >/dev/null
  else
    docker_has_image "$MYSQL_IMAGE" || { log "pulling $MYSQL_IMAGE ..."; docker pull "$MYSQL_IMAGE" >/dev/null; }
    log "creating MySQL container ($MYSQL_IMAGE) ..."
    docker run -d --name "$MYSQL_CONTAINER" --network host \
      -e MYSQL_ALLOW_EMPTY_PASSWORD=yes \
      -e MYSQL_DATABASE="$DB_NAME" \
      -v "${MYSQL_VOLUME}:/var/lib/mysql" \
      "$MYSQL_IMAGE" >/dev/null
  fi
  log "waiting for MySQL to accept connections ..."
  local i=0
  until docker exec "$MYSQL_CONTAINER" mysqladmin ping -h127.0.0.1 -uroot --silent >/dev/null 2>&1; do
    i=$((i+1)); [ "$i" -ge 90 ] && die "MySQL did not become ready in time"
    sleep 2
  done
  ok "MySQL ready"
}

# Run a scalar SQL query against the app database; prints the value or returns 1.
db_scalar() {
  if docker_running "$MYSQL_CONTAINER"; then
    docker exec "$MYSQL_CONTAINER" mysql -h127.0.0.1 -uroot -N -e "$1" "$DB_NAME" 2>/dev/null
  elif command -v mysql >/dev/null 2>&1; then
    mysql -h127.0.0.1 -uroot -N -e "$1" "$DB_NAME" 2>/dev/null
  else
    return 1
  fi
}

ensure_php_runtime() {
  [ "$PHP_NATIVE" = 1 ] && return 0
  need_cmd docker
  if ! docker_has_image "$PHP_IMAGE"; then
    log "building $PHP_IMAGE (php 8.4 + pdo_mysql) ..."
    local tmp; tmp="$(mktemp -d)"
    cat >"$tmp/Dockerfile" <<'EOF'
FROM php:8.4-cli
RUN docker-php-ext-install pdo_mysql
EOF
    docker build -t "$PHP_IMAGE" "$tmp" >/dev/null
    rm -rf "$tmp"
  fi
  ok "PHP runtime ready ($PHP_IMAGE)"
}

# artisan wrapper: host PHP if available, otherwise the Docker PHP image.
artisan() {
  if [ "$PHP_NATIVE" = 1 ]; then
    ( cd "$BACKEND" && php artisan "$@" )
  else
    docker run --rm -u "$(id -u):$(id -g)" -v "$BACKEND":/app -w /app \
      --network host "$PHP_IMAGE" php artisan "$@"
  fi
}

ensure_composer_deps() {
  if [ -d "$BACKEND/vendor" ]; then ok "backend dependencies present"; return 0; fi
  log "installing backend PHP dependencies ..."
  if command -v composer >/dev/null 2>&1; then
    ( cd "$BACKEND" && composer install --no-interaction --prefer-dist --no-progress )
  else
    need_cmd docker
    docker_has_image "$COMPOSER_IMAGE" || docker pull "$COMPOSER_IMAGE" >/dev/null
    docker run --rm -u "$(id -u):$(id -g)" -v "$BACKEND":/app -w /app \
      "$COMPOSER_IMAGE" install --no-interaction --prefer-dist --no-progress
  fi
}

ensure_env() {
  if [ ! -f "$BACKEND/.env" ]; then
    log "creating backend/.env from .env.example"
    cp "$BACKEND/.env.example" "$BACKEND/.env"
  fi
  if ! grep -q '^APP_KEY=base64:' "$BACKEND/.env"; then
    log "generating APP_KEY"
    artisan key:generate --force --no-interaction >/dev/null
  fi
}

setup_database() {
  log "running migrations ..."
  artisan migrate --force --no-interaction
  artisan migrate --path=database/migrations/attendance --force --no-interaction

  local users
  if users="$(db_scalar 'SELECT COUNT(*) FROM users')"; then
    users="${users:-0}"
    if [ "$users" -eq 0 ]; then
      log "seeding base data ..."
      artisan db:seed --force --no-interaction
      log "seeding demo data ..."
      artisan db:seed --class=DemoDataSeeder --force --no-interaction
      ok "database seeded"
    else
      ok "database already seeded ($users user(s))"
    fi
  else
    warn "could not read the database to check seed state — skipping auto-seed"
  fi
}

# Relative symlink so it resolves both on the host and inside the mounted container.
ensure_storage_link() {
  local link="$BACKEND/public/storage"
  if [ -L "$link" ] && [ "$(readlink "$link")" = "../storage/app/public" ]; then
    ok "public/storage link present"; return 0
  fi
  if [ -e "$link" ] || [ -L "$link" ]; then rm -f "$link"; fi
  ln -s ../storage/app/public "$link" && ok "public/storage link ready" \
    || warn "could not create public/storage link"
}

ensure_frontend_deps() {
  if [ -x "$FRONTEND/node_modules/.bin/vite" ]; then ok "frontend dependencies present"; return 0; fi
  need_cmd npm
  log "installing frontend dependencies ..."
  ( cd "$FRONTEND" && NODE_ENV=development npm install --include=dev --no-audit --no-fund )
}

start_backend() {
  if docker_running "$BACKEND_CONTAINER"; then ok "backend already running"; return 0; fi
  docker rm -f "$BACKEND_CONTAINER" >/dev/null 2>&1 || true
  port_open "$BACKEND_PORT" && die "port $BACKEND_PORT is already in use"
  log "starting backend on :$BACKEND_PORT ..."
  local router="$BACKEND/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php"
  if [ "$PHP_NATIVE" = 1 ]; then
    ( cd "$BACKEND/public" && php -S "0.0.0.0:$BACKEND_PORT" "$router" ) \
      >"$RUN_DIR/backend.log" 2>&1 &
    echo $! >"$RUN_DIR/backend.pid"
  else
    docker run --rm --name "$BACKEND_CONTAINER" -u "$(id -u):$(id -g)" \
      -v "$BACKEND":/app -w /app/public --network host \
      "$PHP_IMAGE" php -S "0.0.0.0:$BACKEND_PORT" \
      /app/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php \
      >"$RUN_DIR/backend.log" 2>&1 &
    echo $! >"$RUN_DIR/backend.pid"
  fi
  BACKEND_STARTED=1
}

start_frontend() {
  if http_ok "$WEB_URL/"; then ok "frontend already responding on :$FRONTEND_PORT"; return 0; fi
  port_open "$FRONTEND_PORT" && die "port $FRONTEND_PORT is already in use"
  need_cmd npm
  log "starting frontend on :$FRONTEND_PORT ..."
  ( cd "$FRONTEND" && NODE_ENV=development npm run dev -- --host 0.0.0.0 --port "$FRONTEND_PORT" --strictPort ) \
    >"$RUN_DIR/frontend.log" 2>&1 &
  echo $! >"$RUN_DIR/frontend.pid"
  FRONTEND_STARTED=1
}

cleanup() {
  trap - EXIT INT TERM
  echo
  log "shutting down app servers ..."
  if [ "$FRONTEND_STARTED" = 1 ] && [ -f "$RUN_DIR/frontend.pid" ]; then
    kill "$(cat "$RUN_DIR/frontend.pid")" 2>/dev/null || true
    rm -f "$RUN_DIR/frontend.pid"
  fi
  if [ "$BACKEND_STARTED" = 1 ]; then
    if [ "$PHP_NATIVE" = 1 ] && [ -f "$RUN_DIR/backend.pid" ]; then
      kill "$(cat "$RUN_DIR/backend.pid")" 2>/dev/null || true
    fi
    docker stop "$BACKEND_CONTAINER" >/dev/null 2>&1 || true
    rm -f "$RUN_DIR/backend.pid"
  fi
  ok "stopped (MySQL left running — data is preserved; use ./run.sh --stop to stop it)"
}

stop_all() {
  log "stopping app servers and MySQL ..."
  if command -v docker >/dev/null 2>&1; then
    docker stop "$BACKEND_CONTAINER" >/dev/null 2>&1 || true
    docker stop "$MYSQL_CONTAINER" >/dev/null 2>&1 || true
  fi
  if [ -f "$RUN_DIR/frontend.pid" ]; then
    kill "$(cat "$RUN_DIR/frontend.pid")" 2>/dev/null || true
    rm -f "$RUN_DIR/frontend.pid"
  fi
  ok "stopped"
}

usage() {
  sed -n '2,22p' "${BASH_SOURCE[0]}" | sed 's/^# \{0,1\}//'
}

main() {
  log "ERP stack starting from $ROOT"
  detect_php
  start_mysql
  ensure_php_runtime
  ensure_composer_deps
  ensure_env
  setup_database
  ensure_storage_link
  ensure_frontend_deps

  start_backend
  start_frontend
  trap cleanup EXIT INT TERM

  wait_http "$API_URL/api/branding" 90 || die "backend did not respond on $API_URL (see $RUN_DIR/backend.log)"
  ok "backend ready:  $API_URL/api"
  wait_http "$WEB_URL/" 90 || die "frontend did not respond on $WEB_URL (see $RUN_DIR/frontend.log)"
  ok "frontend ready: $WEB_URL"

  cat <<EOF

  ────────────────────────────────────────────────
   ERP is up
   Frontend : $WEB_URL
   API      : $API_URL/api
   Login    : superadmin@example.com / SuperSecret123

   Logs     : $RUN_DIR/backend.log  |  $RUN_DIR/frontend.log
   Stop     : Ctrl+C   (or ./run.sh --stop to stop MySQL too)
  ────────────────────────────────────────────────

EOF

  log "streaming logs — press Ctrl+C to stop"
  tail -n 0 -F "$RUN_DIR/backend.log" "$RUN_DIR/frontend.log"
}

case "${1:-}" in
  ""|--run) main ;;
  --stop)   stop_all ;;
  -h|--help) usage ;;
  *) die "unknown option: $1 (try --help)" ;;
esac
