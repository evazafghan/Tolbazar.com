#!/usr/bin/env bash
# TolBazar — restore drill. Proves a backup can actually be restored.
#
# Downloads the newest (or a named) backup from off-site storage, verifies its
# checksum, decrypts it with the age PRIVATE key, restores it into a throwaway
# PostgreSQL container with NO network, and checks:
#   • pg_restore completes with zero errors
#   • schema fingerprint (tables, indexes, constraints, triggers, functions,
#     extensions) equals the one recorded at backup time
#   • double-entry ledger balances (if journal_lines exists)
#   • the storage volume archive (photos, documents), if the backup has one: checksum,
#     decryption, and the number of files equals the count recorded at backup time
#
#   AGE_IDENTITY_FILE=~/tolbazar-backup.key BACKUP_ENV=... infra/backup/restore-test.sh [backup-base-name]
#
# Never restores into a running environment. Production restores follow BACKUP_RECOVERY.md.
set -Eeuo pipefail
umask 077
BACKUP_ENV="${BACKUP_ENV:-/etc/tolbazar/backup.env}"
# shellcheck source=/dev/null
. "$BACKUP_ENV"
: "${STACK_NAME:?}" "${PG_DATABASE:?}" "${RCLONE_REMOTE:?}" "${AGE_IDENTITY_FILE:?set AGE_IDENTITY_FILE to the private key}"
RCLONE_FLAGS=(--config "${RCLONE_CONFIG:-/etc/tolbazar/rclone.conf}")
PG_IMAGE="${RESTORE_PG_IMAGE:-postgis/postgis:16-3.4}"
WORK="$(mktemp -d)"; CTR="${RESTORE_CONTAINER:-tolbazar-restore-test-$$}"
cleanup() {   # KEEP_CONTAINER=1 leaves the restored DB running for investigation
  if [[ "${KEEP_CONTAINER:-0}" == 1 ]]; then log "kept container $CTR"; else docker rm -f "$CTR" >/dev/null 2>&1 || true; fi
  rm -rf "$WORK"
}
trap cleanup EXIT
log() { printf '%s %s\n' "$(date -u +%FT%TZ)" "$*"; }
die() { log "RESTORE TEST FAILED: $*"; exit 1; }
START=$(date +%s)

BASE="${1:-}"
if [[ -z "$BASE" ]]; then
  BASE=$(rclone lsf "${RCLONE_FLAGS[@]}" --include "${STACK_NAME}_${PG_DATABASE}_*.manifest.json" "$RCLONE_REMOTE" | sort | tail -1)
  BASE="${BASE%.manifest.json}"
fi
[[ -n "$BASE" ]] || die "no backups found at $RCLONE_REMOTE"
log "restore test of $BASE from $RCLONE_REMOTE"

rclone copy "${RCLONE_FLAGS[@]}" --include "$BASE.*" "$RCLONE_REMOTE" "$WORK"
M="$WORK/$BASE.manifest.json"; [[ -s "$M" ]] || die "manifest missing"
DUMP="$WORK/$(jq -r .files.dump.name "$M")"; GLOBALS="$WORK/$(jq -r .files.globals.name "$M")"
[[ "$(sha256sum "$DUMP" | cut -d' ' -f1)" == "$(jq -r .files.dump.sha256 "$M")" ]] || die "dump checksum mismatch (corrupted or tampered)"
[[ "$(sha256sum "$GLOBALS" | cut -d' ' -f1)" == "$(jq -r .files.globals.sha256 "$M")" ]] || die "globals checksum mismatch"
log "checksums ok"

age --decrypt -i "$AGE_IDENTITY_FILE" -o "$WORK/db.dump" "$DUMP" || die "decryption failed (wrong key?)"
age --decrypt -i "$AGE_IDENTITY_FILE" -o "$WORK/globals.sql" "$GLOBALS" || die "globals decryption failed"
log "decrypted"

docker run -d --name "$CTR" --network none -e POSTGRES_PASSWORD="$(openssl rand -hex 16)" \
  -e POSTGRES_DB=init_scratch "$PG_IMAGE" >/dev/null
# The image restarts once after init, and its init adds extra PostGIS extensions to
# POSTGRES_DB, so we wait for the final server and restore into a clean template0 copy.
for _ in $(seq 1 90); do
  docker logs "$CTR" 2>&1 | grep -q "PostgreSQL init process complete" \
    && docker exec "$CTR" pg_isready -U postgres -d postgres >/dev/null 2>&1 && break
  sleep 1
done
docker exec "$CTR" createdb -U postgres -T template0 "$PG_DATABASE" || die "could not create restore database"
q() { docker exec "$CTR" psql -U postgres -d "$PG_DATABASE" -XtAq -v ON_ERROR_STOP=1 -c "$1"; }

# Roles first (ignore "already exists" for postgres itself), then the database.
docker exec -i "$CTR" psql -U postgres -d postgres -Xq < "$WORK/globals.sql" >/dev/null 2>"$WORK/globals.err" || true
grep -v 'already exists' "$WORK/globals.err" | grep -q ERROR && die "globals restore errors: $(grep ERROR "$WORK/globals.err" | head -3)"
docker cp "$WORK/db.dump" "$CTR:/tmp/db.dump"
docker exec "$CTR" pg_restore -U postgres -d "$PG_DATABASE" --exit-on-error /tmp/db.dump 2>"$WORK/restore.err" \
  || die "pg_restore failed: $(head -5 "$WORK/restore.err")"
log "pg_restore ok"

FP=$(q "SELECT json_build_object(
  'tables',      (SELECT count(*) FROM pg_class c JOIN pg_namespace n ON n.oid=c.relnamespace
                   WHERE c.relkind IN ('r','p') AND n.nspname NOT IN ('pg_catalog','information_schema') AND n.nspname NOT LIKE 'pg_toast%'),
  'indexes',     (SELECT count(*) FROM pg_indexes WHERE schemaname NOT IN ('pg_catalog','information_schema')),
  'constraints', (SELECT count(*) FROM pg_constraint co JOIN pg_namespace n ON n.oid=co.connamespace WHERE n.nspname NOT IN ('pg_catalog','information_schema')),
  'triggers',    (SELECT count(*) FROM pg_trigger WHERE NOT tgisinternal),
  'functions',   (SELECT count(*) FROM pg_proc p JOIN pg_namespace n ON n.oid=p.pronamespace WHERE n.nspname='public'),
  'extensions',  (SELECT json_agg(extname ORDER BY extname) FROM pg_extension),
  'server_version', current_setting('server_version'))")
EXPECTED=$(jq -c '.schema_fingerprint | del(.server_version)' "$M")
ACTUAL=$(jq -c 'del(.server_version)' <<<"$FP")
[[ "$EXPECTED" == "$ACTUAL" ]] || die "schema fingerprint mismatch: expected $EXPECTED got $ACTUAL"
log "schema fingerprint matches $ACTUAL"

if [[ "$(q "SELECT to_regclass('public.journal_lines') IS NOT NULL")" == t ]]; then
  [[ "$(q "SELECT COALESCE(SUM(debit_amount),0) = COALESCE(SUM(credit_amount),0) FROM journal_lines")" == t ]] \
    || die "restored ledger does not balance"
  log "ledger balanced ($(q "SELECT count(*) FROM journal_lines") lines)"
fi
if [[ "$(jq -r '.files.storage // empty | .name' "$M")" != "" ]]; then
  SA="$WORK/$(jq -r .files.storage.name "$M")"
  [[ "$(sha256sum "$SA" | cut -d' ' -f1)" == "$(jq -r .files.storage.sha256 "$M")" ]] || die "storage archive checksum mismatch"
  age --decrypt -i "$AGE_IDENTITY_FILE" "$SA" | tar -tvf - > "$WORK/storage.list" || die "storage archive unreadable"
  GOT=$(grep -c '^-' "$WORK/storage.list" || true)
  [[ "$GOT" == "$(jq -r .files.storage.file_count "$M")" ]] || die "storage archive has $GOT files, expected $(jq -r .files.storage.file_count "$M")"
  log "storage archive ok ($GOT files)"
fi
log "tables with rows: $(q "SELECT count(*) FROM pg_stat_user_tables WHERE n_live_tup > 0") (estimate)"
log "RESTORE TEST PASSED for $BASE in $(( $(date +%s) - START ))s (dump $(jq .files.dump.bytes "$M") bytes)"
