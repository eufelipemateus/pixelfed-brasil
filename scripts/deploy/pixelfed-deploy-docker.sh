#!/usr/bin/env bash
set -Eeuo pipefail

DEPLOY_SCRIPT_VERSION="2026-12-24.1"
echo "Pixelfed deploy script version: $DEPLOY_SCRIPT_VERSION"

DEPLOY_LOCK="${DEPLOY_LOCK:-/var/lock/pixelfed-deploy.lock}"
exec 9>"$DEPLOY_LOCK"
if ! flock -n 9; then
  echo "Another Pixelfed deployment is already running." >&2
  exit 1
fi

usage() {
  echo "Usage: $0 --sha <sha> --registry-image <registry/repo> [--registry-username <user>] [--registry-password <pass>]" >&2
  exit 1
}

SHA=""
REGISTRY_IMAGE=""
REGISTRY_USERNAME_ARG=""
REGISTRY_PASSWORD_ARG=""

while [[ $# -gt 0 ]]; do
  case "$1" in
    --sha)
      SHA="${2:-}"
      shift 2
      ;;
    --registry-image)
      REGISTRY_IMAGE="${2:-}"
      shift 2
      ;;
    --registry-username)
      REGISTRY_USERNAME_ARG="${2:-}"
      shift 2
      ;;
    --registry-password)
      REGISTRY_PASSWORD_ARG="${2:-}"
      shift 2
      ;;
    *)
      usage
      ;;
  esac
done

[[ -n "$SHA" && -n "$REGISTRY_IMAGE" ]] || usage

INFISICAL_CONFIG="${INFISICAL_CONFIG:-/etc/pixelfed/infisical.env}"
INFISICAL_ENV="${INFISICAL_ENV:-prod}"
INFISICAL_API_URL="${INFISICAL_API_URL:-https://app.infisical.com}"
DEPLOY_STATE_DIR="${DEPLOY_STATE_DIR:-/var/lib/pixelfed-deploy}"
HEALTH_TIMEOUT="${HEALTH_TIMEOUT:-120}"
PIXELFED_NETWORK="${PIXELFED_NETWORK:-pixelfed-network}"
HOST_LOG_DIR="${HOST_LOG_DIR:-/var/lib/pixelfed/logs}"
HOST_LOG_UID="${HOST_LOG_UID:-33}"
HOST_LOG_GID="${HOST_LOG_GID:-33}"
HOST_PASSPORT_DIR="${HOST_PASSPORT_DIR:-/etc/pixelfed/passport}"
HOST_PASSPORT_UID="${HOST_PASSPORT_UID:-33}"
HOST_PASSPORT_GID="${HOST_PASSPORT_GID:-33}"
APP_HTTP_PORT="${APP_HTTP_PORT:-8080}"

NEW_IMAGE="$REGISTRY_IMAGE:sha-$SHA"
PREVIOUS_IMAGE=""
REPLACEMENT_STARTED=false

for command_name in docker flock; do
  command -v "$command_name" >/dev/null 2>&1 || {
    echo "$command_name command not found" >&2
    exit 1
  }
done

if [[ -f "$INFISICAL_CONFIG" ]]; then
  set -a
  . "$INFISICAL_CONFIG"
  set +a
fi

[[ -n "$REGISTRY_USERNAME_ARG" ]] && REGISTRY_USERNAME="$REGISTRY_USERNAME_ARG"
[[ -n "$REGISTRY_PASSWORD_ARG" ]] && REGISTRY_PASSWORD="$REGISTRY_PASSWORD_ARG"

required=(
  INFISICAL_PROJECT_ID
  INFISICAL_CLIENT_ID
  INFISICAL_CLIENT_SECRET
  REGISTRY_USERNAME
  REGISTRY_PASSWORD
)

for variable in "${required[@]}"; do
  [[ -n "${!variable:-}" ]] || {
    echo "$variable is not defined" >&2
    exit 1
  }
done

[[ -d "$HOST_LOG_DIR" ]] || {
  echo "Log directory does not exist: $HOST_LOG_DIR" >&2
  exit 1
}

passport_key_files=(
  "$HOST_PASSPORT_DIR/oauth-private.key"
  "$HOST_PASSPORT_DIR/oauth-public.key"
)

for key_file in "${passport_key_files[@]}"; do
  [[ -f "$key_file" && -s "$key_file" ]] || {
    echo "Passport key is missing or empty: $key_file. Restore the existing key pair on the host before deploying." >&2
    exit 1
  }
done

# Keep the same signing keys across releases and rollbacks. Never generate or
# rotate them during deployment; all services read the host's existing pair.
chown "$HOST_PASSPORT_UID:$HOST_PASSPORT_GID" "$HOST_PASSPORT_DIR" "${passport_key_files[@]}"
chmod 0700 "$HOST_PASSPORT_DIR"
chmod 0600 "${passport_key_files[@]}"

chown -R "$HOST_LOG_UID:$HOST_LOG_GID" "$HOST_LOG_DIR"
chmod 0775 "$HOST_LOG_DIR"

common_mounts=(
  -v "$HOST_LOG_DIR:/app/storage/logs"
  --mount "type=bind,src=$HOST_PASSPORT_DIR/oauth-private.key,dst=/app/storage/oauth-private.key,readonly"
  --mount "type=bind,src=$HOST_PASSPORT_DIR/oauth-public.key,dst=/app/storage/oauth-public.key,readonly"
)

printf '%s' "$REGISTRY_PASSWORD" |
  docker login "${REGISTRY_IMAGE%%/*}" \
    -u "$REGISTRY_USERNAME" \
    --password-stdin

echo "Pulling $NEW_IMAGE before changing running services..."
docker pull "$NEW_IMAGE"
docker image inspect "$NEW_IMAGE" >/dev/null
NEW_IMAGE_ID="$(docker image inspect -f '{{.Id}}' "$NEW_IMAGE")"
echo "Pulled image: $NEW_IMAGE ($NEW_IMAGE_ID)"

docker network inspect "$PIXELFED_NETWORK" >/dev/null 2>&1 ||
  docker network create "$PIXELFED_NETWORK"

connect_optional_container() {
  local container_name="$1"

  [[ -n "$container_name" ]] || return 0
  docker inspect "$container_name" >/dev/null 2>&1 || {
    echo "Configured container does not exist: $container_name" >&2
    exit 1
  }

  docker inspect -f '{{json .NetworkSettings.Networks}}' "$container_name" |
    grep -q "\"$PIXELFED_NETWORK\"" ||
    docker network connect "$PIXELFED_NETWORK" "$container_name"
}

connect_optional_container "${DB_CONTAINER:-}"
connect_optional_container "${REDIS_CONTAINER:-}"

wait_for_health() {
  local label="$1"
  local started
  local now

  shift
  started="$(date +%s)"

  until "$@"; do
    now="$(date +%s)"

    (( now - started < HEALTH_TIMEOUT )) || {
      echo "Timeout waiting for $label (${HEALTH_TIMEOUT}s)." >&2
      return 1
    }

    sleep 3
  done

  echo "$label is healthy."
}

common_env=(
  -e INFISICAL_ENABLE=true
  -e INFISICAL_PROJECT_ID="$INFISICAL_PROJECT_ID"
  -e INFISICAL_ENV="$INFISICAL_ENV"
  -e INFISICAL_API_URL="$INFISICAL_API_URL"
  -e INFISICAL_CLIENT_ID="$INFISICAL_CLIENT_ID"
  -e INFISICAL_CLIENT_SECRET="$INFISICAL_CLIENT_SECRET"
)

runtime() {
  docker run --rm \
    --network "$PIXELFED_NETWORK" \
    "${common_mounts[@]}" \
    "${common_env[@]}" \
    -e RUN_MIGRATIONS=false \
    "$NEW_IMAGE" \
    "$@"
}

echo "Running Pixelfed preflight in the new image..."
runtime php artisan --version

echo "Applying forward-only migrations..."
runtime php artisan migrate --force --no-interaction

if docker inspect pixelfed-app >/dev/null 2>&1; then
  PREVIOUS_IMAGE="$(docker inspect -f '{{.Config.Image}}' pixelfed-app)"

  if [[ -n "$PREVIOUS_IMAGE" ]]; then
    docker image inspect "$PREVIOUS_IMAGE" >/dev/null
  fi
fi

mkdir -p "$DEPLOY_STATE_DIR"

if [[ -n "$PREVIOUS_IMAGE" ]]; then
  printf '%s\n' "$PREVIOUS_IMAGE" > "$DEPLOY_STATE_DIR/previous-image"
fi

app_healthy() {
  [[ "$(docker inspect -f '{{.State.Running}}' pixelfed-app 2>/dev/null)" == true ]] || return 1
  [[ "$(docker inspect -f '{{.State.Restarting}}' pixelfed-app 2>/dev/null)" == false ]] || return 1

  docker exec pixelfed-app sh -lc \
    "curl -fsS http://127.0.0.1:8080/up >/dev/null 2>&1"
}

app_stable() {
  local restart_count

  app_healthy || return 1
  restart_count="$(docker inspect -f '{{.RestartCount}}' pixelfed-app 2>/dev/null)" || return 1

  sleep 6

  app_healthy || return 1
  [[ "$(docker inspect -f '{{.RestartCount}}' pixelfed-app 2>/dev/null)" == "$restart_count" ]]
}

worker_healthy() {
  docker exec pixelfed-worker php artisan horizon:status >/dev/null 2>&1
}

scheduler_healthy() {
  docker exec pixelfed-scheduler sh -lc '
    for cmdline in /proc/[0-9]*/cmdline; do
      [ -r "$cmdline" ] || continue

      if tr "\0" " " < "$cmdline" 2>/dev/null | grep -q "[a]rtisan schedule:work"; then
        exit 0
      fi
    done

    exit 1
  ' >/dev/null 2>&1
}

remove_services() {
  docker rm -f \
    pixelfed-app \
    pixelfed-worker \
    pixelfed-scheduler \
    >/dev/null 2>&1 || true
}

start_services() {
  local image="$1"

  docker run -d \
    --name pixelfed-app \
    --restart unless-stopped \
    --network "$PIXELFED_NETWORK" \
    -p "127.0.0.1:${APP_HTTP_PORT}:8080" \
    "${common_mounts[@]}" \
    "${common_env[@]}" \
    "$image" \
    app

  docker run -d \
    --name pixelfed-worker \
    --restart unless-stopped \
    --network "$PIXELFED_NETWORK" \
    "${common_mounts[@]}" \
    "${common_env[@]}" \
    "$image" \
    worker

  docker run -d \
    --name pixelfed-scheduler \
    --restart unless-stopped \
    --network "$PIXELFED_NETWORK" \
    "${common_mounts[@]}" \
    "${common_env[@]}" \
    "$image" \
    scheduler
}

verify_service_images() {
  local image="$1"
  local expected_image_id
  local container
  local actual_image_id

  expected_image_id="$(docker image inspect -f '{{.Id}}' "$image")"

  for container in pixelfed-app pixelfed-worker pixelfed-scheduler; do
    actual_image_id="$(docker inspect -f '{{.Image}}' "$container")"

    if [[ "$actual_image_id" != "$expected_image_id" ]]; then
      echo "$container uses $actual_image_id, expected $expected_image_id from $image." >&2
      return 1
    fi
  done

  echo "All Pixelfed services use $image ($expected_image_id)."
}

validate_services() {
  if ! wait_for_health application app_healthy; then
    docker inspect pixelfed-app \
      --format 'application state={{.State.Status}} running={{.State.Running}} restarting={{.State.Restarting}} exit={{.State.ExitCode}} restarts={{.RestartCount}} error={{.State.Error}}' \
      >&2 || true
    docker exec pixelfed-app sh -lc \
      'curl -sS -o /dev/null -w "application health HTTP %{http_code}\n" --max-time 5 http://127.0.0.1:8080/up' \
      >&2 || true
    docker logs --tail 100 pixelfed-app >&2 || true
    return 1
  fi

  wait_for_health Horizon worker_healthy

  if ! wait_for_health scheduler scheduler_healthy; then
    docker inspect pixelfed-scheduler \
      --format 'scheduler state={{.State.Status}} exit={{.State.ExitCode}} restarts={{.RestartCount}} error={{.State.Error}}' \
      >&2 || true
    docker logs --tail 100 pixelfed-scheduler >&2 || true
    return 1
  fi

  if ! wait_for_health "stable application" app_stable; then
    docker inspect pixelfed-app \
      --format 'application state={{.State.Status}} exit={{.State.ExitCode}} restarts={{.RestartCount}} error={{.State.Error}}' \
      >&2 || true
    docker logs --tail 100 pixelfed-app >&2 || true
    return 1
  fi
}

rollback() {
  local status="$1"

  trap - ERR

  echo "Removing failed release containers; migrations will NOT be rolled back." >&2
  remove_services

  if [[ -z "$PREVIOUS_IMAGE" ]]; then
    echo "No previous image exists; automatic rollback is impossible." >&2
    exit "$status"
  fi

  echo "Restoring $PREVIOUS_IMAGE..." >&2

  if start_services "$PREVIOUS_IMAGE" && validate_services; then
    echo "Application rollback succeeded. Verify forward-migration compatibility." >&2
  else
    echo "CRITICAL: rollback is unhealthy. A migration may be incompatible; manual recovery is required." >&2
  fi

  exit "$status"
}

handle_error() {
  local status="$?"

  if [[ "$REPLACEMENT_STARTED" == true ]]; then
    rollback "$status"
  fi

  echo "Deploy aborted before replacement; previous services remain active." >&2
  exit "$status"
}

trap handle_error ERR

echo "Replacing Pixelfed services after pull, preflight and migrations..."

docker stop -t 30 \
  pixelfed-worker \
  pixelfed-scheduler \
  pixelfed-app \
  >/dev/null 2>&1 || true

remove_services
REPLACEMENT_STARTED=true

start_services "$NEW_IMAGE"
verify_service_images "$NEW_IMAGE"
validate_services

printf '%s\n' "$NEW_IMAGE" > "$DEPLOY_STATE_DIR/current-image"

trap - ERR

echo "Pixelfed deployment completed: $NEW_IMAGE"
