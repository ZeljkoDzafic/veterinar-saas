#!/bin/sh
# Dev compose only: runs once when the postgres volume is created (docker-entrypoint-initdb.d).
# Creates veterinar_app / veterinar_system via db/bootstrap.sql. Production uses the same file,
# executed by the DBA with a real secret: psql -v app_password="$(openssl rand -hex 24)" -f db/bootstrap.sql
set -e
psql -v ON_ERROR_STOP=1 -v app_password="${APP_DB_PASSWORD:-veterinar_app_dev}" \
  --username "$POSTGRES_USER" --dbname "$POSTGRES_DB" -f /bootstrap/bootstrap.sql
