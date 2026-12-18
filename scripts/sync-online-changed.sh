#!/usr/bin/env bash
# Copy only files changed since BASE_REF into online/ (no full api2/vendor sync).
# Use when the server already has a full deploy and you want a small upload bundle.
#
#   ./scripts/sync-online-changed.sh                    # vs origin/bookstorebarnach
#   ./scripts/sync-online-changed.sh origin/main
#   ./scripts/sync-online-changed.sh --zip              # also zip online/ → changed-only.zip
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
API2="$ROOT/api2"
WEB="$ROOT/web"
CPANEL="$ROOT/deploy/cpanel"
ONLINE="$ROOT/online"
LARAVEL="$ONLINE/laravel"
PUBLIC="$ONLINE/public_html"
ZIP="$ONLINE/bookstore-changed-only.zip"
BASE_REF="origin/bookstorebarnach"
MAKE_ZIP=0

while [[ $# -gt 0 ]]; do
  case "$1" in
    --zip) MAKE_ZIP=1; shift ;;
    -h|--help)
      echo "Usage: sync-online-changed.sh [--zip] [BASE_REF]"
      exit 0
      ;;
    *)
      BASE_REF="$1"
      shift
      ;;
  esac
done

if ! git -C "$ROOT" rev-parse --verify "$BASE_REF" >/dev/null 2>&1; then
  echo "Unknown git ref: $BASE_REF" >&2
  exit 1
fi

mkdir -p "$LARAVEL" "$PUBLIC/storage"

mapfile -t CHANGED < <(
  {
    git -C "$ROOT" diff --name-only "$BASE_REF" -- .
    git -C "$ROOT" ls-files --others --exclude-standard
  } | sort -u \
    | grep -vE '^api/storage/app/public/|^api2/storage/app/public/|^web/public/storage/|^online/' \
    || true
)

if [[ ${#CHANGED[@]} -eq 0 ]]; then
  echo "No changed or new files vs $BASE_REF"
  exit 0
fi

laravel_count=0
web_touched=0
cpanel_touched=0
MANIFEST="$ONLINE/CHANGED.txt"

: >"$MANIFEST"
echo "# Changed since $BASE_REF ($(date -Iseconds))" >>"$MANIFEST"

install_cpanel_static() {
  cp "$CPANEL/public_html/index.php" "$PUBLIC/index.php"
  cp "$CPANEL/public_html/.htaccess" "$PUBLIC/.htaccess"
  cp "$CPANEL/public_html/robots.txt" "$PUBLIC/robots.txt"
  cp "$CPANEL/public_html/laravel-path.txt.example" "$PUBLIC/laravel-path.txt.example"
}

for path in "${CHANGED[@]}"; do
  case "$path" in
    api2/*)
      rel="${path#api2/}"
      if [[ "$rel" == public/storage || "$rel" == public/storage/* ]]; then
        continue
      fi
      mkdir -p "$(dirname "$LARAVEL/$rel")"
      if [[ -f "$API2/$rel" ]]; then
        cp -a "$API2/$rel" "$LARAVEL/$rel"
        echo "laravel/$rel" >>"$MANIFEST"
        laravel_count=$((laravel_count + 1))
      fi
      ;;
    web/src/*|web/vite.config.ts|web/index.html|web/tsconfig*.json|web/package.json)
      web_touched=1
      ;;
    deploy/cpanel/public_html/*)
      cpanel_touched=1
      ;;
    deploy/cpanel/laravel.env.cpanel.example)
      mkdir -p "$LARAVEL"
      cp "$CPANEL/laravel.env.cpanel.example" "$LARAVEL/.env.cpanel.example"
      echo "laravel/.env.cpanel.example" >>"$MANIFEST"
      cpanel_touched=1
      ;;
    deploy/cpanel/INSTALL.txt)
      cp "$CPANEL/INSTALL.txt" "$ONLINE/INSTALL.txt"
      cp "$CPANEL/INSTALL.txt" "$LARAVEL/INSTALL.txt"
      echo "INSTALL.txt" >>"$MANIFEST"
      ;;
  esac
done

if [[ $web_touched -eq 1 ]]; then
  echo "==> Web sources changed — production build"
  (cd "$WEB" && VITE_API_URL=/index.php/api/v1 npm run build)
  if [[ -L "$PUBLIC/storage" ]]; then
    rm "$PUBLIC/storage"
  fi
  rsync -a \
    --exclude 'storage' \
    --exclude 'index.php' \
    --exclude 'laravel-path.txt' \
    "$WEB/dist/" "$PUBLIC/"
  install_cpanel_static
  echo "public_html/(vite production build)" >>"$MANIFEST"
  web_touched=2
fi

if [[ $cpanel_touched -eq 1 && $web_touched -eq 0 ]]; then
  install_cpanel_static
  echo "public_html/index.php" >>"$MANIFEST"
  echo "public_html/.htaccess" >>"$MANIFEST"
fi

if [[ "${SYNC_STORAGE:-0}" == 1 && -d "$API2/storage/app/public" ]]; then
  echo "==> Sync API public disk into online bundle (SYNC_STORAGE=1)"
  mkdir -p "$LARAVEL/storage/app/public"
  rsync -a "$API2/storage/app/public/" "$LARAVEL/storage/app/public/"
  if [[ -L "$PUBLIC/storage" ]]; then
    rm "$PUBLIC/storage"
  fi
  ln -sfn ../laravel/storage/app/public "$PUBLIC/storage"
fi

if [[ $laravel_count -gt 0 && ! -f "$LARAVEL/artisan" ]]; then
  cp -a "$API2/artisan" "$LARAVEL/artisan"
fi

# Models and config may reference helpers that are new and still untracked in git.
if [[ $laravel_count -gt 0 && -f "$API2/app/Support/PublicStorage.php" ]]; then
  mkdir -p "$LARAVEL/app/Support"
  if ! cmp -s "$API2/app/Support/PublicStorage.php" "$LARAVEL/app/Support/PublicStorage.php" 2>/dev/null; then
    cp -a "$API2/app/Support/PublicStorage.php" "$LARAVEL/app/Support/PublicStorage.php"
    if ! grep -qx 'laravel/app/Support/PublicStorage.php' "$MANIFEST" 2>/dev/null; then
      echo "laravel/app/Support/PublicStorage.php" >>"$MANIFEST"
    fi
  fi
fi

if [[ -d "$LARAVEL/bootstrap/cache" ]]; then
  rm -f "$LARAVEL/bootstrap/cache/"*.php 2>/dev/null || true
fi

cat >"$ONLINE/README.txt" <<EOF
Incremental cPanel bundle (changed files only)

  Base ref: $BASE_REF
  Laravel files copied: $laravel_count
  Storefront: $([[ $web_touched -eq 2 ]] && echo rebuilt || echo unchanged)

Upload with:
  ./scripts/deploy-cpanel.sh api    # if laravel/ has files
  ./scripts/deploy-cpanel.sh web    # if public_html was rebuilt

Manifest: CHANGED.txt
Full refresh: ./scripts/build-online-package.sh
EOF

echo "==> Done: $laravel_count Laravel file(s), storefront $([[ $web_touched -eq 2 ]] && echo rebuilt || echo skipped)"
echo "    Manifest: $MANIFEST ($(wc -l <"$MANIFEST") lines)"

if [[ $MAKE_ZIP -eq 1 ]]; then
  rm -f "$ZIP"
  if [[ -f "$ONLINE/INSTALL.txt" ]]; then
    (cd "$ONLINE" && zip -rq "$(basename "$ZIP")" laravel public_html CHANGED.txt README.txt INSTALL.txt)
  else
    (cd "$ONLINE" && zip -rq "$(basename "$ZIP")" laravel public_html CHANGED.txt README.txt)
  fi
  echo "    Zip: $ZIP ($(du -h "$ZIP" | cut -f1))"
fi