#!/usr/bin/env bash
# Runs ONCE when the PostgreSQL volume is first initialised.
# Least-privilege roles (SECURITY_POLICY.md §4):
#   tolbazar_owner    owns schema objects; used only by migrations
#   tolbazar_app      runtime role for the Laravel app: DML only, no DDL
#   tolbazar_readonly reporting / analytics, SELECT only
set -euo pipefail

psql -v ON_ERROR_STOP=1 --username "$POSTGRES_USER" --dbname "$POSTGRES_DB" \
  -v owner_pw="$PG_OWNER_PASSWORD" -v app_pw="$PG_APP_PASSWORD" -v ro_pw="$PG_READONLY_PASSWORD" <<'SQL'
CREATE EXTENSION IF NOT EXISTS postgis;
CREATE EXTENSION IF NOT EXISTS pgcrypto;
CREATE EXTENSION IF NOT EXISTS citext;
CREATE EXTENSION IF NOT EXISTS btree_gist;
CREATE EXTENSION IF NOT EXISTS pg_stat_statements;

CREATE ROLE tolbazar_owner    LOGIN PASSWORD :'owner_pw';
CREATE ROLE tolbazar_app      LOGIN PASSWORD :'app_pw' CONNECTION LIMIT 80;
CREATE ROLE tolbazar_readonly LOGIN PASSWORD :'ro_pw'  CONNECTION LIMIT 10;

REVOKE ALL ON SCHEMA public FROM PUBLIC;
ALTER SCHEMA public OWNER TO tolbazar_owner;
GRANT USAGE ON SCHEMA public TO tolbazar_app, tolbazar_readonly;

-- Objects created later by the owner (migrations) get the right grants automatically.
ALTER DEFAULT PRIVILEGES FOR ROLE tolbazar_owner IN SCHEMA public
  GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO tolbazar_app;
ALTER DEFAULT PRIVILEGES FOR ROLE tolbazar_owner IN SCHEMA public
  GRANT USAGE, SELECT ON SEQUENCES TO tolbazar_app;
ALTER DEFAULT PRIVILEGES FOR ROLE tolbazar_owner IN SCHEMA public
  GRANT EXECUTE ON FUNCTIONS TO tolbazar_app;
ALTER DEFAULT PRIVILEGES FOR ROLE tolbazar_owner IN SCHEMA public
  GRANT SELECT ON TABLES TO tolbazar_readonly;

ALTER ROLE tolbazar_app      SET statement_timeout = '30s';
ALTER ROLE tolbazar_app      SET idle_in_transaction_session_timeout = '60s';
ALTER ROLE tolbazar_readonly SET statement_timeout = '120s';
ALTER ROLE tolbazar_readonly SET default_transaction_read_only = on;
SQL

# Tighten the image's default pg_hba (which trusts ALL loopback connections):
# only the postgres superuser may use the local socket without a password
# (health checks, backups via `docker exec`); every other path needs SCRAM.
cat > "$PGDATA/pg_hba.conf" <<'HBA'
# TYPE  DATABASE  USER      ADDRESS   METHOD
local   all       postgres            trust
local   all       all                 scram-sha-256
host    all       all       all       scram-sha-256
HBA

# preload pg_stat_statements for slow-query analysis
echo "shared_preload_libraries = 'pg_stat_statements'" >> "$PGDATA/postgresql.conf"
