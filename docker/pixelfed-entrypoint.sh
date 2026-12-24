#!/usr/bin/env sh
set -e

APP_DIR=${APP_DIR:-/app}
cd "$APP_DIR"

bool_true() {
    case "$(printf '%s' "${1:-}" | tr '[:upper:]' '[:lower:]')" in
        1|true|yes|on) return 0 ;;
        *) return 1 ;;
    esac
}

bootstrap_infisical() {
    if ! bool_true "${INFISICAL_ENABLE:-false}"; then
        return 0
    fi

    if [ "${INFISICAL_WRAPPED:-0}" = "1" ]; then
        return 0
    fi

    if ! command -v infisical >/dev/null 2>&1; then
        echo "infisical CLI nao encontrado no container" >&2
        exit 1
    fi

    if [ -z "${INFISICAL_TOKEN:-}" ]; then
        if [ -z "${INFISICAL_CLIENT_ID:-}" ] || [ -z "${INFISICAL_CLIENT_SECRET:-}" ]; then
            echo "INFISICAL_CLIENT_ID/INFISICAL_CLIENT_SECRET nao definidos para o servico" >&2
            exit 1
        fi

        echo "Autenticando no Infisical..."
        if [ -n "${INFISICAL_API_URL:-}" ]; then
            INFISICAL_TOKEN="$(infisical login \
                --method=universal-auth \
                --client-id "${INFISICAL_CLIENT_ID}" \
                --client-secret "${INFISICAL_CLIENT_SECRET}" \
                --domain "${INFISICAL_API_URL}" \
                --plain \
                --silent)"
        else
            INFISICAL_TOKEN="$(infisical login \
                --method=universal-auth \
                --client-id "${INFISICAL_CLIENT_ID}" \
                --client-secret "${INFISICAL_CLIENT_SECRET}" \
                --plain \
                --silent)"
        fi

        export INFISICAL_TOKEN
    fi

    if [ -z "${INFISICAL_PROJECT_ID:-}" ]; then
        echo "INFISICAL_PROJECT_ID nao definido" >&2
        exit 1
    fi

    echo "Carregando configuracao do Infisical..."

    if [ -n "${INFISICAL_API_URL:-}" ]; then
        INFISICAL_WRAPPED=1 exec infisical run \
            --token "${INFISICAL_TOKEN}" \
            --projectId "${INFISICAL_PROJECT_ID}" \
            --env "${INFISICAL_ENV:-prod}" \
            --domain "${INFISICAL_API_URL}" \
            -- /usr/local/bin/entrypoint "$@"
    fi

    INFISICAL_WRAPPED=1 exec infisical run \
        --token "${INFISICAL_TOKEN}" \
        --projectId "${INFISICAL_PROJECT_ID}" \
        --env "${INFISICAL_ENV:-prod}" \
        -- /usr/local/bin/entrypoint "$@"
}

prepare_directories() {
    mkdir -p \
        storage/app/public \
        storage/framework/cache \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache

    # Keep the bundled default avatars reachable at /storage/avatars/.
    # Relative links also repair paths copied from the previous installation.
    if [ -L public/storage ] || [ ! -e public/storage ]; then
        ln -sfn ../storage/app/public public/storage
    fi
}

configure_trusted_proxies() {
    # This image runs behind Cloudflare -> nginx -> Docker. Laravel's wildcard
    # trusts only the immediate peer, leaving earlier hops (e.g. ::1) as the IP.
    # Preserve explicit allowlists and disabled trust configured in Infisical.
    case "${TRUST_PROXIES-*}" in
        '*'|'**')
            TRUST_PROXIES="127.0.0.0/8,::1,10.0.0.0/8,172.16.0.0/12,192.168.0.0/16,fc00::/7"
            # https://www.cloudflare.com/ips/ (verified 2026-12-24)
            TRUST_PROXIES="$TRUST_PROXIES,103.21.244.0/22,103.22.200.0/22,103.31.4.0/22,104.16.0.0/13,104.24.0.0/14,108.162.192.0/18,131.0.72.0/22,141.101.64.0/18,162.158.0.0/15,172.64.0.0/13,173.245.48.0/20,188.114.96.0/20,190.93.240.0/20,197.234.240.0/22,198.41.128.0/17"
            TRUST_PROXIES="$TRUST_PROXIES,2400:cb00::/32,2606:4700::/32,2803:f800::/32,2405:b500::/32,2405:8100::/32,2a06:98c0::/29,2c0f:f248::/32"
            export TRUST_PROXIES
            ;;
    esac
}

wait_for_database() {
    case "$(printf '%s' "${DB_CONNECTION:-mysql}" | tr '[:upper:]' '[:lower:]')" in
        mysql|mariadb)
            php -r '
$host = getenv("DB_HOST") ?: "db";
$port = (int) (getenv("DB_PORT") ?: 3306);
$db = getenv("DB_DATABASE") ?: "pixelfed";
$user = getenv("DB_USERNAME") ?: "pixelfed";
$pass = (string) (getenv("DB_PASSWORD") ?? "");
$dsn = "mysql:host={$host};port={$port};dbname={$db}";
try {
    $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_TIMEOUT => 3, PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->query("SELECT 1");
    exit(0);
} catch (Throwable $e) {
    exit(1);
}
' >/dev/null 2>&1
            ;;
        pgsql|postgres|postgresql)
            php -r '
$host = getenv("DB_HOST") ?: "postgres";
$port = (int) (getenv("DB_PORT") ?: 5432);
$db = getenv("DB_DATABASE") ?: "postgres";
$user = getenv("DB_USERNAME") ?: "postgres";
$pass = (string) (getenv("DB_PASSWORD") ?? "");
$dsn = "pgsql:host={$host};port={$port};dbname={$db}";
try {
    $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_TIMEOUT => 3, PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->query("SELECT 1");
    exit(0);
} catch (Throwable $e) {
    exit(1);
}
' >/dev/null 2>&1
            ;;
        sqlite|sqlite3)
            return 0
            ;;
        *)
            echo "DB_CONNECTION nao suportado para o health check: ${DB_CONNECTION}" >&2
            return 0
            ;;
    esac
}

wait_for_redis() {
    php -r '
$host = getenv("REDIS_HOST") ?: "redis";
$port = (int) (getenv("REDIS_PORT") ?: 6379);
$pass = getenv("REDIS_PASSWORD");
$fp = @fsockopen($host, $port, $errno, $errstr, 2);
if (! $fp) {
    exit(1);
}
stream_set_timeout($fp, 2);
if (is_string($pass) && $pass !== "" && strtolower($pass) !== "null") {
    $auth = "*2\r\n$4\r\nAUTH\r\n$".strlen($pass)."\r\n{$pass}\r\n";
    fwrite($fp, $auth);
    $response = fgets($fp);
    if ($response === false || strpos($response, "+OK") !== 0) {
        fclose($fp);
        exit(1);
    }
}
fwrite($fp, "*1\r\n$4\r\nPING\r\n");
$response = fgets($fp);
fclose($fp);
if ($response === false || strpos($response, "+PONG") !== 0) {
    exit(1);
}
exit(0);
' >/dev/null 2>&1
}

wait_for_dependencies() {
    if ! bool_true "${WAIT_FOR_DEPENDENCIES:-true}"; then
        return 0
    fi

    timeout="${DEPENDENCY_TIMEOUT:-60}"
    case "$timeout" in
        ''|*[!0-9]*)
            echo "DEPENDENCY_TIMEOUT invalido: $timeout" >&2
            exit 1
            ;;
    esac

    start_ts=$(date +%s)

    echo "Aguardando banco em ${DB_HOST:-db}:${DB_PORT:-3306} (timeout ${timeout}s)..."
    until wait_for_database; do
        now_ts=$(date +%s)
        if [ $((now_ts - start_ts)) -ge "$timeout" ]; then
            echo "Timeout ao conectar no banco. Verifique DB_CONNECTION/DB_HOST/DB_PORT." >&2
            exit 1
        fi
        sleep 2
    done

    echo "Aguardando Redis em ${REDIS_HOST:-redis}:${REDIS_PORT:-6379} (timeout ${timeout}s)..."
    until wait_for_redis; do
        now_ts=$(date +%s)
        if [ $((now_ts - start_ts)) -ge "$timeout" ]; then
            echo "Timeout ao conectar no Redis. Verifique REDIS_HOST/REDIS_PORT e a rede Docker." >&2
            exit 1
        fi
        sleep 2
    done
}

refresh_caches() {
    php artisan optimize:clear --no-ansi || true

    if [ "$(printf '%s' "${APP_ENV:-production}" | tr '[:upper:]' '[:lower:]')" = "production" ]; then
        php artisan config:cache --no-ansi
        php artisan event:cache --no-ansi || true
        php artisan route:cache --no-ansi || true
        php artisan view:cache --no-ansi
    fi

}

run_optional_migrations() {
    if bool_true "${RUN_MIGRATIONS:-false}"; then
        if [ "${APP_ROLE:-app}" = "app" ]; then
            echo "Executando migracoes com RUN_MIGRATIONS=true..."
            php artisan migrate --force --no-interaction
        else
            echo "RUN_MIGRATIONS=true ignorado para APP_ROLE=${APP_ROLE:-unknown}."
        fi
    fi
}

run_app() {
    export APP_ROLE=app

    set -- php artisan octane:frankenphp \
        --host="${OCTANE_HOST:-0.0.0.0}" \
        --port="${OCTANE_PORT:-8080}" \
        --admin-host="${OCTANE_ADMIN_HOST:-127.0.0.1}" \
        --admin-port="${OCTANE_ADMIN_PORT:-2019}" \
        --workers="${OCTANE_WORKERS:-auto}" \
        --max-requests="${OCTANE_MAX_REQUESTS:-500}" \
        --log-level="${OCTANE_LOG_LEVEL:-warn}"

    if bool_true "${OCTANE_HTTPS:-false}"; then
        set -- "$@" --https
    fi

    if bool_true "${OCTANE_HTTP_REDIRECT:-false}"; then
        set -- "$@" --http-redirect
    fi

    if bool_true "${OCTANE_WATCH:-false}"; then
        set -- "$@" --watch
    fi

    if [ -n "${OCTANE_CADDYFILE:-}" ] && [ -f "${OCTANE_CADDYFILE}" ]; then
        set -- "$@" --caddyfile="${OCTANE_CADDYFILE}"
    fi

    "$@" &
    APP_PID=$!

    terminate() {
        if kill -0 "$APP_PID" >/dev/null 2>&1; then
            kill "$APP_PID" >/dev/null 2>&1 || true
        fi
    }

    trap terminate INT TERM

    exit_code=0
    while :; do
        if ! kill -0 "$APP_PID" >/dev/null 2>&1; then
            wait "$APP_PID" >/dev/null 2>&1 || exit_code=$?
            break
        fi
        sleep 1
    done

    terminate
    wait "$APP_PID" >/dev/null 2>&1 || true
    return "$exit_code"
}

run_horizon() {
    export APP_ROLE=horizon
    PHP_BINARY="$(command -v php)"
    export PHP_BINARY
    exec php artisan horizon --no-interaction
}

run_scheduler() {
    export APP_ROLE=scheduler
    exec php artisan schedule:work --no-interaction
}

role="${1:-app}"

bootstrap_infisical "$@"
configure_trusted_proxies
prepare_directories
wait_for_dependencies
refresh_caches

case "$role" in
    app)
        shift
        export APP_ROLE=app
        run_optional_migrations
        run_app "$@"
        ;;
    horizon|worker)
        shift
        export APP_ROLE=horizon
        run_horizon "$@"
        ;;
    scheduler)
        shift
        export APP_ROLE=scheduler
        run_scheduler "$@"
        ;;
    *)
        export APP_ROLE=custom
        run_optional_migrations
        exec "$@"
        ;;
esac
