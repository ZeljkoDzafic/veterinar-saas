#!/usr/bin/env bash
# Ports the geo module (cities/countries of the former Yugoslavia) into another Laravel app.
#
#   scripts/port-geo.sh /path/to/other-repo/platform            # app root (the directory that contains artisan)
#   scripts/port-geo.sh /path/to/other-repo/platform --no-tests  # skip tests/Feature/Geo + tests/Support/GeoFixture.php
#
# Copies: app/Support/Geo (module + migration + views), config/geo.php, database/data/geo/geo.json,
# tests, docs/GEO.md (generic description; per-repo notes belong in docs/GEO-INTEGRATION.md, which is never touched). Registers GeoServiceProvider in
# bootstrap/providers.php. Idempotent: safe to run again to update the module or the dataset.
# It never touches app tables; wiring city_id columns into your own tables is a per-app migration (see docs/GEO.md).
set -euo pipefail

SRC="$(cd "$(dirname "${BASH_SOURCE[0]}")/../platform" && pwd)"
DEST="${1:-}"
WITH_TESTS=1
[[ "${2:-}" == "--no-tests" ]] && WITH_TESTS=0

if [[ -z "$DEST" || ! -f "$DEST/artisan" ]]; then
  echo "usage: $0 <laravel app root containing artisan> [--no-tests]" >&2
  exit 2
fi
DEST="$(cd "$DEST" && pwd)"
[[ "$SRC" == "$DEST" ]] && { echo "source and destination are the same" >&2; exit 2; }

mkdir -p "$DEST/app/Support" "$DEST/config" "$DEST/database/data/geo"
rsync -a --delete "$SRC/app/Support/Geo/" "$DEST/app/Support/Geo/"
cp "$SRC/app/Support/Geo/config.php" "$DEST/config/geo.php"
cp "$SRC/database/data/geo/geo.json" "$DEST/database/data/geo/geo.json"

if [[ $WITH_TESTS -eq 1 ]]; then
  mkdir -p "$DEST/tests/Feature/Geo" "$DEST/tests/Support"
  rsync -a "$SRC/tests/Feature/Geo/" "$DEST/tests/Feature/Geo/"
  cp "$SRC/tests/Support/GeoFixture.php" "$DEST/tests/Support/GeoFixture.php"
fi

DOCS="$DEST/../docs"
if [[ -d "$DOCS" && -f "$SRC/../docs/GEO.md" ]]; then
  cp "$SRC/../docs/GEO.md" "$DOCS/GEO.md"
fi

PROVIDERS="$DEST/bootstrap/providers.php"
if [[ -f "$PROVIDERS" ]]; then
  if ! grep -q 'GeoServiceProvider' "$PROVIDERS"; then
    python3 - "$PROVIDERS" <<'PY'
import re, sys
p = sys.argv[1]
s = open(p, encoding='utf-8').read()
s = re.sub(r'^(use )', r'use App\\Support\\Geo\\GeoServiceProvider;\n\1', s, count=1, flags=re.M)
s = re.sub(r'\n\];\s*$', '\n    GeoServiceProvider::class,\n];\n', s)
open(p, 'w', encoding='utf-8').write(s)
PY
    echo "registered GeoServiceProvider in bootstrap/providers.php"
  fi
else
  echo "NOTE: no bootstrap/providers.php; add App\\Support\\Geo\\GeoServiceProvider::class to config/app.php providers" >&2
fi

cat <<'MSG'
Next steps in the target app:
  1. php artisan migrate        # creates geo_countries / geo_regions / geo_cities (reference tables, no tenant data, no RLS)
  2. php artisan geo:seed       # idempotent
  3. classify the three geo_* tables as non-tenant/reference in the app's table inventory test (if any)
  4. in .env (optional): GEO_KOSOVO_MODE=serbia|separate  (default serbia: owner decision, see docs/GEO.md)
  5. show the attribution text from geo-data/ATTRIBUTION.md somewhere in the product
MSG
