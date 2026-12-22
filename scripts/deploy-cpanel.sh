#!/usr/bin/env bash
# Sync local changes to https://bookstore.tabibsyria.com (cPanel: public_html + laravel).
#
#   cp deploy/cpanel/deploy.env.example deploy/cpanel/deploy.env   # once
#   ./scripts/deploy-cpanel.sh --build all                          # full refresh
#   ./scripts/deploy-cpanel.sh web                                  # storefront only
#   ./scripts/deploy-cpanel.sh api                                  # Laravel code + vendor
#   ./scripts/deploy-cpanel.sh file api2/app/Http/Controllers/Foo.php
#   ./scripts/deploy-cpanel.sh --dry-run all
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
ENV_FILE="$ROOT/deploy/cpanel/deploy.env"
ONLINE="$ROOT/online"
PUBLIC_SRC="$ONLINE/public_html"
LARAVEL_SRC="$ONLINE/laravel"

BUILD=0
SYNC_CHANGED=0
DRY=0
DELETE_FLAG=""
RSYNC_EXTRA=()

usage() {
  cat <<'EOF'
Usage: deploy-cpanel.sh [options] COMMAND [args]

Commands:
  all          Sync public_html and laravel (from online/ after build)
  web          Sync storefront only (public_html)
  api          Sync API only (laravel), keeps remote .env and user uploads
  zip          Upload bookstore-cpanel.zip to remote home (manual extract in cPanel)
  file PATH    Upload one file from api2/, online/, or web/dist/

Options:
  --build      Run scripts/build-online-package.sh first
  --sync       Run scripts/sync-online-changed.sh (incremental online/)
  --dry-run    Show rsync changes without applying
  -h, --help

Requires deploy/cpanel/deploy.env (see deploy.env.example).
EOF
}

while [[ $# -gt 0 ]]; do
  case "$1" in
    --build) BUILD=1; shift ;;
    --sync) SYNC_CHANGED=1; shift ;;
    --dry-run) DRY=1; shift ;;
    -h|--help) usage; exit 0 ;;
    *) break ;;
  esac
done

CMD="${1:-}"
shift || true

if [[ ! -f "$ENV_FILE" ]]; then
  echo "Missing $ENV_FILE — copy deploy/cpanel/deploy.env.example and set SSH user, host, and paths." >&2
  exit 1
fi

# shellcheck disable=SC1090
source "$ENV_FILE"

: "${DEPLOY_SSH_USER:?Set DEPLOY_SSH_USER in deploy.env}"
: "${DEPLOY_SSH_HOST:?Set DEPLOY_SSH_HOST in deploy.env}"
DEPLOY_SSH_PORT="${DEPLOY_SSH_PORT:-22}"
: "${DEPLOY_REMOTE_PUBLIC:?Set DEPLOY_REMOTE_PUBLIC in deploy.env}"
: "${DEPLOY_REMOTE_LARAVEL:?Set DEPLOY_REMOTE_LARAVEL in deploy.env}"

if [[ "${DEPLOY_RSYNC_DELETE:-false}" == "true" ]]; then
  DELETE_FLAG="--delete"
fi

SSH_BASE=(
  ssh -p "$DEPLOY_SSH_PORT"
  -o BatchMode=yes
  -o IdentitiesOnly=yes
  -o StrictHostKeyChecking=accept-new
)
if [[ -n "${DEPLOY_SSH_KEY:-}" ]]; then
  SSH_BASE+=(-i "$DEPLOY_SSH_KEY")
fi
# rsync reads RSYNC_RSH (not RSYNC_SSH); wrong var makes ssh try every agent key.
export RSYNC_RSH="${SSH_BASE[*]}"
REMOTE="${DEPLOY_SSH_USER}@${DEPLOY_SSH_HOST}"

RSYNC=(rsync -avz --human-readable --partial)
if [[ $DRY -eq 1 ]]; then
  RSYNC+=(--dry-run)
fi
if [[ -n "$DELETE_FLAG" ]]; then
  RSYNC+=("$DELETE_FLAG")
fi

LARAVEL_EXCLUDES=(
  --exclude '.env'
  --exclude '.git/'
  --exclude 'storage/logs/'
  --exclude 'storage/framework/cache/data/'
  --exclude 'storage/framework/sessions/*'
  --exclude 'storage/framework/views/*.php'
  --exclude 'bootstrap/cache/*.php'
)

PUBLIC_EXCLUDES=(
  --exclude '.git/'
)

run_build() {
  "$ROOT/scripts/build-online-package.sh"
}

run_sync_changed() {
  "$ROOT/scripts/sync-online-changed.sh"
}

ensure_public_online() {
  if [[ ! -d "$PUBLIC_SRC" ]] || { [[ ! -f "$PUBLIC_SRC/index.html" ]] && [[ ! -f "$PUBLIC_SRC/index.php" ]]; }; then
    echo "online/public_html is missing — run:" >&2
    echo "  ./scripts/sync-online-changed.sh   # incremental (fast)" >&2
    echo "  ./scripts/deploy-cpanel.sh --build web   # full package" >&2
    exit 1
  fi
}

ensure_laravel_online() {
  if [[ ! -d "$LARAVEL_SRC" ]] || [[ ! -f "$LARAVEL_SRC/artisan" ]]; then
    echo "online/laravel is missing — run:" >&2
    echo "  ./scripts/sync-online-changed.sh   # incremental (fast)" >&2
    echo "  ./scripts/deploy-cpanel.sh --build api   # full package" >&2
    exit 1
  fi
}

sync_public() {
  ensure_public_online
  echo "==> Sync public_html → $REMOTE:$DEPLOY_REMOTE_PUBLIC"
  "${RSYNC[@]}" "${PUBLIC_EXCLUDES[@]}" \
    "$PUBLIC_SRC/" "$REMOTE:$DEPLOY_REMOTE_PUBLIC/"
}

sync_laravel() {
  ensure_laravel_online
  echo "==> Sync laravel → $REMOTE:$DEPLOY_REMOTE_LARAVEL"
  "${RSYNC[@]}" "${LARAVEL_EXCLUDES[@]}" \
    "$LARAVEL_SRC/" "$REMOTE:$DEPLOY_REMOTE_LARAVEL/"
}

post_deploy_remote() {
  if [[ $DRY -eq 1 ]]; then
    echo "==> (dry-run) Would run remote: migrate + clear bootstrap/cache"
    return 0
  fi
  echo "==> Remote artisan migrate + clear config cache"
  "${SSH_BASE[@]}" "$REMOTE" "cd $(printf '%q' "$DEPLOY_REMOTE_LARAVEL") && php artisan migrate --force && rm -f bootstrap/cache/*.php"
}

upload_zip() {
  local zip="$ONLINE/bookstore-cpanel.zip"
  if [[ ! -f "$zip" ]]; then
    run_build
  fi
  echo "==> Upload $zip → $REMOTE:~/"
  rsync -avz --progress "$zip" "$REMOTE:~/bookstore-cpanel.zip"
  echo "Extract in cPanel File Manager or SSH: unzip -o ~/bookstore-cpanel.zip -d ~"
}

map_file_to_remote() {
  local input="$1"
  local rel remote_dir
  if [[ "$input" == "$ROOT/api2/"* ]]; then
    rel="${input#"$ROOT/api2/"}"
    remote_dir="$DEPLOY_REMOTE_LARAVEL"
  elif [[ "$input" == "$ROOT/online/laravel/"* ]]; then
    rel="${input#"$ROOT/online/laravel/"}"
    remote_dir="$DEPLOY_REMOTE_LARAVEL"
  elif [[ "$input" == "$ROOT/online/public_html/"* ]]; then
    rel="${input#"$ROOT/online/public_html/"}"
    remote_dir="$DEPLOY_REMOTE_PUBLIC"
  elif [[ "$input" == "$ROOT/web/dist/"* ]]; then
    rel="${input#"$ROOT/web/dist/"}"
    remote_dir="$DEPLOY_REMOTE_PUBLIC"
  else
    echo "Path must be under api2/, online/, or web/dist/: $input" >&2
    exit 1
  fi
  if [[ ! -f "$input" ]]; then
    echo "Not a file: $input" >&2
    exit 1
  fi
  echo "$remote_dir/$rel"
}

sync_one_file() {
  local path="$1"
  if [[ "$path" != /* ]]; then
    path="$ROOT/$path"
  fi
  local remote_target
  remote_target="$(map_file_to_remote "$path")"
  local remote_dir
  remote_dir="$(dirname "$remote_target")"
  echo "==> Upload $path → $REMOTE:$remote_target"
  "${SSH_BASE[@]}" "$REMOTE" "mkdir -p $(printf '%q' "$remote_dir")"
  rsync -avz "$path" "$REMOTE:$remote_target"
}

if [[ $BUILD -eq 1 ]]; then
  run_build
elif [[ $SYNC_CHANGED -eq 1 ]]; then
  run_sync_changed
fi

case "$CMD" in
  all)
    sync_public
    sync_laravel
    post_deploy_remote
    ;;
  web)
    sync_public
    ;;
  api)
    sync_laravel
    post_deploy_remote
    ;;
  zip)
    upload_zip
    ;;
  file)
    [[ -n "${1:-}" ]] || { echo "file requires a path" >&2; exit 1; }
    sync_one_file "$1"
    ;;
  '')
    usage
    exit 1
    ;;
  *)
    echo "Unknown command: $CMD" >&2
    usage
    exit 1
    ;;
esac

echo "Done. Site: https://bookstore.tabibsyria.com"