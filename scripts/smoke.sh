#!/usr/bin/env bash
# Smoke test za Moj Veterinar nakon deploya (samo citanje, bez prijave, bez pravih podataka).
# Upotreba: scripts/smoke.sh https://mojveterinar.net
# Izlazni kod: 0 = sve prosle, 1 = bar jedna provjera pala.
set -u
BASE="${1:-}"
if [ -z "$BASE" ]; then echo "Upotreba: $0 https://domena" >&2; exit 2; fi
BASE="${BASE%/}"
FAIL=0
TMP="$(mktemp -d)"; trap 'rm -rf "$TMP"' EXIT

ok()   { printf '  OK    %s\n' "$1"; }
bad()  { printf '  FAIL  %s\n' "$1"; FAIL=1; }

# status URL ocekivani_kod opis [dozvoljeni_alternativni_kod]
check_status() {
  local path="$1" want="$2" desc="$3" alt="${4:-}"
  local code accept="text/html"
  case "$path" in /api/*) accept="application/json";; esac
  code="$(curl -sS -H "Accept: $accept" -o /dev/null -m 20 -w '%{http_code}' "$BASE$path" 2>/dev/null || echo 000)"
  if [ "$code" = "$want" ] || { [ -n "$alt" ] && [ "$code" = "$alt" ]; }; then ok "$desc ($path -> $code)"; else bad "$desc ($path -> $code, ocekivano $want)"; fi
}

echo "== Smoke: $BASE"

echo "-- Zdravlje i javne stranice"
check_status /up 200 "health"
check_status / 200 "glavna stranica"
check_status /imenik 200 "javni imenik ustanova"
check_status /imenik/sitemap.xml 200 "sitemap"
check_status /robots.txt 200 "robots.txt"
check_status /api-docs 200 "API dokumentacija"
check_status /vlasnik/zahtjev 200 "zahtjev vlasnika (brisanje/izvoz podataka)"

echo "-- Prijava osoblja i vlasnika"
check_status /practice/login 200 "login ambulante (Filament)"
check_status /platform/login 200 "login platforme (Filament)"
check_status /moj-portal/prijava 200 "login vlasnika (portal)"
check_status /moj-portal/manifest.webmanifest 200 "PWA manifest"
check_status /moj-portal/sw.js 200 "PWA service worker"
check_status /moj-portal/offline 200 "PWA offline stranica"

echo "-- Javni API (hitni tok bez prijave)"
check_status /api/public/emergency-numbers 200 "hitni brojevi"
check_status /api/public/triage/red-flags 200 "crveni znakovi (trijaza)"
# Koordinate u URL-u moraju biti odbijene (pravilo: koordinate samo u POST tijelu).
check_status "/api/public/directory?lat=43.85&lng=18.41" 422 "koordinate u query stringu odbijene"
# Zasticene rute bez tokena
check_status /api/portal/me 401 "portal API bez tokena"

echo "-- Zaglavlja (/practice/login)"
curl -sS -D "$TMP/h" -o /dev/null -m 20 "$BASE/practice/login" 2>/dev/null || true
for h in x-content-type-options x-frame-options referrer-policy; do
  if grep -qi "^$h:" "$TMP/h"; then ok "zaglavlje $h"; else bad "zaglavlje $h nedostaje (provjeri Cloudflare/Traefik/SecurityHeaders)"; fi
done
# HSTS aplikacija ne salje sama; dolazi sa Cloudflare-a (SSL/TLS > Edge Certificates > HSTS) ili Traefik-a.
if grep -qi '^strict-transport-security:' "$TMP/h"; then ok "zaglavlje strict-transport-security"; else echo "  WARN  HSTS nedostaje (ukljuciti u Cloudflare-u nakon sto HTTPS potvrdis)"; fi
if grep -qi '^x-powered-by:' "$TMP/h"; then bad "X-Powered-By je izlozen"; else ok "X-Powered-By nije izlozen"; fi

echo "-- HTTPS i kolacici"
case "$BASE" in
  https://*)
    HOST="${BASE#https://}"
    code="$(curl -sS -o /dev/null -m 20 -w '%{http_code}' "http://$HOST/up" 2>/dev/null || echo 000)"
    case "$code" in 301|302|307|308) ok "HTTP -> HTTPS preusmjeravanje ($code)";; *) bad "HTTP /up -> $code (ocekivano 301/308)";; esac
    curl -sS -D "$TMP/c" -o /dev/null -m 20 "$BASE/practice/login" 2>/dev/null || true
    if grep -i '^set-cookie:' "$TMP/c" | grep -qvi 'secure'; then bad "postoji Set-Cookie bez Secure"; else ok "svi Set-Cookie imaju Secure"; fi
    ;;
  *) echo "  SKIP  HTTPS provjere (BASE nije https)";;
esac

echo "-- Ne smije biti javno"
check_status /horizon 403 "Horizon nije javan" 302
check_status /.env 404 ".env nije dostupan" 403
check_status /storage/logs/laravel.log 404 "log nije dostupan" 403

echo
if [ "$FAIL" -eq 0 ]; then echo "SMOKE: SVE PROSLO"; else echo "SMOKE: IMA GRESAKA (vidi FAIL gore)"; fi
exit "$FAIL"
