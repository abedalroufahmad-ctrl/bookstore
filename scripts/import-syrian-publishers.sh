#!/usr/bin/env bash
# Import Syrian publisher catalogs into api2 (MySQL).
# Source: اتحاد الناشرين السوريين (title, author, category, summary, pages, cover).
#
#   ./scripts/import-syrian-publishers.sh
#   ./scripts/import-syrian-publishers.sh kalam
#   ./scripts/import-syrian-publishers.sh --limit=10 "دار القلم"
#   ./scripts/import-syrian-publishers.sh --dry-run fikr
#
# With no publisher, the script seeds دار القلم (slug: kalam).
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT/api2"

if [[ $# -eq 0 ]]; then
  set -- kalam
fi

exec php artisan books:import-syrian-publishers "$@"
