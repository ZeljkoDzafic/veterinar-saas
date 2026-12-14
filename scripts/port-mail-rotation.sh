#!/usr/bin/env bash
# Copies the mail rotation into another Laravel app and prints the manual registration steps.
#   scripts/port-mail-rotation.sh /path/to/other-laravel-app [--no-filament] [--dry-run]
# The target is the Laravel root (the directory with artisan). Existing files are never
# overwritten silently: a differing file is skipped and reported (delete it to re-copy).
set -euo pipefail

TARGET="${1:-}"
[ -n "$TARGET" ] && [ -f "$TARGET/artisan" ] || { echo "Usage: $0 /path/to/laravel-app [--no-filament] [--dry-run]" >&2; exit 2; }
shift
FILAMENT=1; DRY=0
for a in "$@"; do case "$a" in --no-filament) FILAMENT=0 ;; --dry-run) DRY=1 ;; *) echo "unknown option $a" >&2; exit 2 ;; esac; done

SRC="$(cd "$(dirname "$0")/../platform" && pwd)"
TARGET="$(cd "$TARGET" && pwd)"

# Filament part needs Filament 4 (optional): detect from the target's composer.lock.
if [ "$FILAMENT" = 1 ] && ! grep -q '"name": "filament/filament"' -A1 "$TARGET/composer.lock" 2>/dev/null; then
  echo "Filament not found in target composer.lock: skipping the admin page."; FILAMENT=0
elif [ "$FILAMENT" = 1 ] && ! grep -A1 '"name": "filament/filament"' "$TARGET/composer.lock" | grep -q '"version": "v4'; then
  echo "Filament is not v4 in the target: skipping the admin page (not tested on other versions)."; FILAMENT=0
fi

FILES=(
  config/mail_rotation.php
  database/migrations/0140_01_01_000001_create_mail_rotation_stats.php
)
while IFS= read -r f; do FILES+=("${f#"$SRC"/}"); done < <(find "$SRC/app/Support/MailRotation" "$SRC/tests/Feature/MailRotation" -type f | sort)
if [ "$FILAMENT" = 1 ]; then
  FILES+=(app/Filament/Platform/Pages/MailRotationPage.php resources/views/filament/platform/pages/mail-rotation.blade.php)
fi

copied=0; skipped=0
for f in "${FILES[@]}"; do
  [ -f "$SRC/$f" ] || { echo "missing in source: $f" >&2; exit 1; }
  if [ -f "$TARGET/$f" ] && ! cmp -s "$SRC/$f" "$TARGET/$f"; then echo "SKIP (differs, not overwritten): $f"; skipped=$((skipped+1)); continue; fi
  echo "copy: $f"
  if [ "$DRY" = 0 ]; then mkdir -p "$(dirname "$TARGET/$f")"; cp "$SRC/$f" "$TARGET/$f"; fi
  copied=$((copied+1))
done
echo "Done: $copied copied, $skipped skipped$([ "$DRY" = 1 ] && echo ' (dry run)')."

cat <<NEXT

Manual steps in $TARGET
1. bootstrap/providers.php: add  App\Support\MailRotation\MailRotationServiceProvider::class
   (it also registers the 'rotating' mailer in config/mail.php if absent; optionally add
   'rotating' => ['transport' => 'rotating'] to config/mail.php yourself).
2. .env / .env.production: copy the MAIL_ROTATION_* and MAIL_<PROVIDER>_* block from platform/.env.example,
   set MAIL_MAILER=rotating, enable at least one provider with PASSWORD and FROM_ADDRESS (a domain verified
   at THAT provider). Secrets only in env, never in the repo. Use a Redis cache store for quota counters
   (MAIL_ROTATION_CACHE_STORE=redis).
3. php artisan migrate   (creates mail_rotation_stats; if your repo keeps a schema snapshot, regenerate it)
4. Tag mails: add  use App\Support\MailRotation\Concerns\HasMailPriority;  to Mailables and call
   \$this->mailPriority(MessagePriority::Critical) for OTP / reset / security (Bulk for marketing, default Normal).
   Queued mailables: add Concerns\RetriesWhenMailUnavailable (retry until quota resets).
5. Filament page (if copied): set MAIL_ROTATION_PAGE_ROLE to a role your User::hasRole() knows; the page is
   auto-discovered only if your panel discovers App\Filament\Platform\Pages; otherwise register
   MailRotationPage in that panel's ->pages([...]).
6. Verify: php artisan mail:rotation:status ; php artisan mail:rotation:check ; run tests/Feature/MailRotation
   (the core tests need no database; MailRotationStatsTest and MailRotationPageTest need your test DB / Filament panel 'platform').
7. Adjust the namespace (sed -i 's/App\\\\/YourApp\\\\/') if the target does not use App\\.
Docs: docs/MAIL-ROTATION.md (copy it into the target repo as well).
NEXT
