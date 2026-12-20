#!/usr/bin/env bash
# TolBazar — encrypted, off-site PostgreSQL backup.
#
#   infra/backup/pg-backup.sh                       # uses /etc/tolbazar/backup.env
#   BACKUP_ENV=/path/backup.env infra/backup/pg-backup.sh
#
# Pipeline: pg_dump (custom format) ─► age (public-key encryption) ─► local file
#           ─► sha256 + manifest ─► rclone upload ─► verify remote ─► retention.
# Also, when it exists, the app's `storage` volume (product photos, vendor verification
# documents): a full tar, encrypted the same way (STORAGE_VOLUME, default <STACK_NAME>_storage).
# The age PRIVATE key is never on the server: a compromised VPS cannot decrypt
# backups. See BACKUP_RECOVERY.md. Exit code != 0 on any failure (cron alerts).
set -Eeuo pipefail
umask 077

BACKUP_ENV="${BACKUP_ENV:-/etc/tolbazar/backup.env}"
# shellcheck source=/dev/null
. "$BACKUP_ENV"
: "${STACK_NAME:?}" "${PG_DATABASE:?}" "${AGE_RECIPIENTS_FILE:?}" "${RCLONE_REMOTE:?}" "${LOCAL_DIR:?}"
PG_CONTAINER="${PG_CONTAINER:-${STACK_NAME}-postgres-1}"
LOCAL_KEEP="${LOCAL_KEEP:-2}"
REMOTE_RETENTION_DAYS="${REMOTE_RETENTION_DAYS:-35}"
RCLONE_FLAGS=(--config "${RCLONE_CONFIG:-/etc/tolbazar/rclone.conf}" --retries 5 --low-level-retries 10)

log()  { printf '%s %s\n' "$(date -u +%FT%TZ)" "$*"; }
ping_hc() { [[ -n "${HEALTHCHECK_URL:-}" ]] && curl -fsS -m 10 --retry 3 "$HEALTHCHECK_URL$1" >/dev/null 2>&1 || true; }
fail() { log "BACKUP FAILED: $*"; ping_hc /fail; exit 1; }
trap 'fail "line $LINENO: $BASH_COMMAND"' ERR

[[ -s "$AGE_RECIPIENTS_FILE" ]] || fail "no age recipients in $AGE_RECIPIENTS_FILE"
if grep -q "AGE-SECRET-KEY" "$AGE_RECIPIENTS_FILE"; then fail "$AGE_RECIPIENTS_FILE contains a PRIVATE key — only public keys belong on the server"; fi
docker inspect -f '{{.State.Running}}' "$PG_CONTAINER" 2>/dev/null | grep -qx true || fail "container $PG_CONTAINER not running"

install -d -m 700 "$LOCAL_DIR"
exec 9>"$LOCAL_DIR/.lock"
flock -n 9 || fail "another backup is running"
ping_hc /start

TS="$(date -u +%Y%m%dT%H%M%SZ)"
BASE="${STACK_NAME}_${PG_DATABASE}_${TS}"
DUMP="$LOCAL_DIR/$BASE.dump.age"
GLOBALS="$LOCAL_DIR/$BASE.globals.sql.age"
MANIFEST="$LOCAL_DIR/$BASE.manifest.json"
STORAGE_VOLUME="${STORAGE_VOLUME:-${STACK_NAME}_storage}"
STORAGE="$LOCAL_DIR/$BASE.storage.tar.age"
psql_q() { docker exec "$PG_CONTAINER" psql -U postgres -d "$PG_DATABASE" -XtAq -v ON_ERROR_STOP=1 -c "$1"; }

log "start $BASE"
START=$(date +%s)

# 1) Schema fingerprint for restore verification (catalog counts are stable for a given schema).
FINGERPRINT=$(psql_q "SELECT json_build_object(
  'tables',      (SELECT count(*) FROM pg_class c JOIN pg_namespace n ON n.oid=c.relnamespace
                   WHERE c.relkind IN ('r','p') AND n.nspname NOT IN ('pg_catalog','information_schema') AND n.nspname NOT LIKE 'pg_toast%'),
  'indexes',     (SELECT count(*) FROM pg_indexes WHERE schemaname NOT IN ('pg_catalog','information_schema')),
  'constraints', (SELECT count(*) FROM pg_constraint co JOIN pg_namespace n ON n.oid=co.connamespace WHERE n.nspname NOT IN ('pg_catalog','information_schema')),
  'triggers',    (SELECT count(*) FROM pg_trigger WHERE NOT tgisinternal),
  'functions',   (SELECT count(*) FROM pg_proc p JOIN pg_namespace n ON n.oid=p.pronamespace WHERE n.nspname='public'),
  'extensions',  (SELECT json_agg(extname ORDER BY extname) FROM pg_extension),
  'server_version', current_setting('server_version'))")

# 2) Database dump, encrypted on the fly (plaintext never touches disk).
docker exec "$PG_CONTAINER" pg_dump -U postgres -d "$PG_DATABASE" --format=custom --compress=6 --no-sync \
  | age --encrypt -R "$AGE_RECIPIENTS_FILE" -o "$DUMP.partial"
mv "$DUMP.partial" "$DUMP"

# 3) Roles/global objects (contain password hashes → encrypted too).
docker exec "$PG_CONTAINER" pg_dumpall -U postgres --globals-only \
  | age --encrypt -R "$AGE_RECIPIENTS_FILE" -o "$GLOBALS.partial"
mv "$GLOBALS.partial" "$GLOBALS"

# 3b) Files volume (photos, verification documents), read-only mount in a throwaway container of the
# Postgres image (already on the server; no network). Photo and document names are unique and never
# rewritten, so a tar taken while the site runs is consistent enough; tar exit 1 ("file changed") is
# tolerated, anything worse fails the backup.
STORAGE_JSON=null
if docker volume inspect "$STORAGE_VOLUME" >/dev/null 2>&1; then
  PG_IMAGE_ID="$(docker inspect -f '{{.Image}}' "$PG_CONTAINER")"
  STORAGE_FILES=$(docker run --rm --network none -v "$STORAGE_VOLUME:/data:ro" --entrypoint sh "$PG_IMAGE_ID" \
    -c 'find /data -type f | wc -l')
  docker run --rm --network none -v "$STORAGE_VOLUME:/data:ro" --entrypoint sh "$PG_IMAGE_ID" \
    -c 'tar -C /data -cf - . ; rc=$?; [ "$rc" -le 1 ]' \
    | age --encrypt -R "$AGE_RECIPIENTS_FILE" -o "$STORAGE.partial"
  mv "$STORAGE.partial" "$STORAGE"
  STORAGE_JSON=$(jq -n --arg name "$(basename "$STORAGE")" --arg sha "$(sha256sum "$STORAGE" | cut -d' ' -f1)" \
    --argjson bytes "$(stat -c %s "$STORAGE")" --argjson count "$STORAGE_FILES" --arg vol "$STORAGE_VOLUME" \
    '{name:$name, sha256:$sha, bytes:$bytes, file_count:$count, volume:$vol}')
  log "storage volume $STORAGE_VOLUME: $STORAGE_FILES files"
else
  log "no volume $STORAGE_VOLUME (application not deployed yet): database only"
fi

# 4) Manifest with checksums.
DUMP_SHA=$(sha256sum "$DUMP" | cut -d' ' -f1)
GLOBALS_SHA=$(sha256sum "$GLOBALS" | cut -d' ' -f1)
jq -n --arg base "$BASE" --arg ts "$TS" --arg db "$PG_DATABASE" --arg stack "$STACK_NAME" \
      --arg dump "$(basename "$DUMP")" --arg dsha "$DUMP_SHA" --argjson dsize "$(stat -c %s "$DUMP")" \
      --arg glob "$(basename "$GLOBALS")" --arg gsha "$GLOBALS_SHA" \
      --argjson fp "$FINGERPRINT" --argjson storage "$STORAGE_JSON" \
      '{backup:$base, created_utc:$ts, stack:$stack, database:$db, encryption:"age",
        files:({dump:{name:$dump, sha256:$dsha, bytes:$dsize}, globals:{name:$glob, sha256:$gsha}}
               + (if $storage == null then {} else {storage:$storage} end)),
        schema_fingerprint:$fp}' > "$MANIFEST"

# 5) Upload off-site, then verify what arrived.
rclone copy "${RCLONE_FLAGS[@]}" --include "$BASE.*" "$LOCAL_DIR" "$RCLONE_REMOTE"
rclone check "${RCLONE_FLAGS[@]}" --one-way --include "$BASE.*" "$LOCAL_DIR" "$RCLONE_REMOTE" \
  || fail "off-site copy does not match local files"
REMOTE_SIZE=$(rclone lsjson "${RCLONE_FLAGS[@]}" "$RCLONE_REMOTE/$(basename "$DUMP")" | jq '.[0].Size')
[[ "$REMOTE_SIZE" == "$(stat -c %s "$DUMP")" ]] || fail "remote size mismatch ($REMOTE_SIZE)"

# 6) Retention: remote by age, local keeps only the newest N sets (the VPS copy is a convenience, never the only copy).
rclone delete "${RCLONE_FLAGS[@]}" --min-age "${REMOTE_RETENTION_DAYS}d" --include "${STACK_NAME}_${PG_DATABASE}_*" "$RCLONE_REMOTE"
mapfile -t old < <(find "$LOCAL_DIR" -maxdepth 1 -name "${STACK_NAME}_${PG_DATABASE}_*.manifest.json" -printf '%f\n' | sort -r | tail -n +"$((LOCAL_KEEP + 1))")
for m in "${old[@]}"; do rm -f "$LOCAL_DIR/${m%.manifest.json}".*; done

log "ok $BASE dump=$(stat -c %s "$DUMP")B sha256=${DUMP_SHA:0:16}… duration=$(( $(date +%s) - START ))s remote=$RCLONE_REMOTE"
ping_hc ""
