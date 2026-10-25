#!/usr/bin/env bash
# Runs once, on the first start with an empty data volume.
# Creates a least-privileged application role and the application/test databases.
# The image's superuser (POSTGRES_USER) is reserved for administration only.
set -euo pipefail

: "${SODEKAT_DB_APP_USER:?SODEKAT_DB_APP_USER is required}"
: "${SODEKAT_DB_APP_PASSWORD:?SODEKAT_DB_APP_PASSWORD is required}"
: "${SODEKAT_DB_DATABASE:?SODEKAT_DB_DATABASE is required}"
: "${SODEKAT_DB_TEST_DATABASE:?SODEKAT_DB_TEST_DATABASE is required}"

psql -v ON_ERROR_STOP=1 \
    --username "$POSTGRES_USER" \
    --dbname "$POSTGRES_DB" \
    -v app_user="$SODEKAT_DB_APP_USER" \
    -v app_password="$SODEKAT_DB_APP_PASSWORD" \
    -v app_db="$SODEKAT_DB_DATABASE" \
    -v test_db="$SODEKAT_DB_TEST_DATABASE" <<'SQL'
CREATE ROLE :"app_user" WITH LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION PASSWORD :'app_password';

CREATE DATABASE :"app_db" OWNER :"app_user";
CREATE DATABASE :"test_db" OWNER :"app_user";

REVOKE ALL ON DATABASE :"app_db" FROM PUBLIC;
REVOKE ALL ON DATABASE :"test_db" FROM PUBLIC;
SQL
