#!/usr/bin/env bash
# Writes the normalized schema-only dump of a MIGRATED database to stdout (db/schema.sql format).
#
#   scripts/dump-schema.sh > db/schema.sql         regenerate (after changing a migration)
#   scripts/dump-schema.sh | diff -u db/schema.sql -   what the CI job `schema-drift` does
#
# Needs pg_dump 17 (same major as the server) and the usual PG* variables (PGHOST, PGPORT, PGUSER,
# PGPASSWORD, PGDATABASE). With Docker and no local client:
#   PG_DUMP="docker run --rm --network host -e PGPASSWORD postgres:17-alpine pg_dump" scripts/dump-schema.sh
#
# Normalization (so the file is stable and reviewable): no owners/privileges (roles are created
# by db/bootstrap.sql), the random \restrict token and the "Dumped from/by" version lines are
# dropped, and the date-dependent monthly audit_logs partitions (audit_logs_p2YYYYMM) are
# excluded: they are created by `php artisan audit:partitions`, not by migrations. The DEFAULT
# partition and the partitioned parent are part of the snapshot.
set -euo pipefail

PG_DUMP="${PG_DUMP:-pg_dump}"

# shellcheck disable=SC2086
$PG_DUMP --schema-only --no-owner --no-privileges -T 'audit_logs_p2*' \
  | grep -v -E '^\\(un)?restrict |^-- Dumped (from|by) ' \
  | sed -e 's/[[:space:]]*$//'
