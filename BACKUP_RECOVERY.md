# TolBazar — Backup & Disaster Recovery

> Phase 2. The backup and restore scripts have been tested locally against PostgreSQL 16 with real data (see §6). They are **not yet running on the VPS**, which is pending access and an off-site storage choice.

## 1. Principles
1. **Never keep the only backup on the VPS.** Every backup is uploaded off-site and verified before it counts.
2. **Encrypted before it leaves the database container.** `age` public-key encryption; plaintext never touches disk.
3. **The decryption key is not on the server.** A stolen or compromised VPS cannot read past backups. The backup script refuses to run if a private key is found in its recipients file.
4. **A backup is only real once a restore has been tested.**

## 2. What is backed up

| Data | Method | Frequency | Retention |
|---|---|---|---|
| PostgreSQL (all business data) | `pg_dump -Fc` + `pg_dumpall --globals-only`, age-encrypted | every 6 h (systemd timer) | 35 days off-site; newest 2 on VPS |
| Product photos and vendor verification documents (VPS disk by owner decision; the app's `storage` volume, `<stack>_storage`) | the same backup job (Phase 15): a full tar of the volume, read-only, age-encrypted, in the same set and manifest (file count + SHA-256). Full every time: fine for the pilot; when the archive grows past a few GB, move to object storage with versioning or to incremental file backups | every 6 h | 35 days off-site; newest 2 on VPS |
| Search index | **not backed up**: `php artisan search:reindex` rebuilds it from PostgreSQL | none | none |
| Redis | **not backed up**: cache and queues only; jobs are re-creatable from PostgreSQL via the outbox | none | none |
| Meilisearch | **not backed up**: rebuilt from PostgreSQL | none | none |
| Configuration (`/etc/tolbazar/*.env`, htpasswd) | owner keeps an encrypted copy in a password manager | on change | none |
| Code / infra | Git (GitHub) | every push | forever |

## 3. Recovery objectives

| | Now (Phase 2) | Before real payments (Phase 9) |
|---|---|---|
| **RPO** (max data loss) | ≤ 6 h | ≤ 5 min |
| **RTO** (time to restore service) | ≤ 4 h (new VPS + restore) | ≤ 2 h |
| Mechanism | logical dumps | **WAL archiving + point-in-time recovery** (pgBackRest or WAL-G to the same off-site storage) |

A 6-hour RPO is acceptable while no real orders exist. **It is not acceptable for live money**, so the PITR upgrade is a Phase 9 entry criterion.

## 4. One-time setup (owner + dev team)

1. **Create the encryption key on a trusted laptop** (not the VPS):

   ```bash
   age-keygen -o tolbazar-backup.key        # prints the public key: age1…
   ```

   Store `tolbazar-backup.key` in **two** offline places, e.g. a password manager plus an encrypted USB drive kept by a second trusted person. **If this key is lost, every backup is unreadable.**

2. **Off-site storage:** create a bucket at an S3-compatible provider in a *different* company and region from the VPS.
   - Enable **object lock / versioning**, so a compromised server can't delete history.
   - Create credentials limited to that bucket, with write access and no delete if the provider supports it.
3. **On the VPS:**

   ```bash
   echo "age1…public…" | sudo tee /etc/tolbazar/backup-recipients.txt       # PUBLIC key only
   sudo rclone config --config /etc/tolbazar/rclone.conf                     # remote named "offsite"
   sudo install -m 600 infra/backup/backup.env.example /etc/tolbazar/backup-prod.env && sudoedit /etc/tolbazar/backup-prod.env
   sudo cp infra/systemd/tolbazar-backup@.* /etc/systemd/system/ && sudo systemctl daemon-reload
   sudo systemctl start tolbazar-backup@prod.service && journalctl -u tolbazar-backup@prod -n 20   # first run
   sudo systemctl enable --now tolbazar-backup@prod.timer
   ```

4. Set `HEALTHCHECK_URL` to a dead-man's-switch check. If backups stop or fail, someone gets an e-mail.

## 5. Restore drill (monthly, and after any backup-script change)

Run it on the owner's laptop or a separate machine; the private key must not be on the VPS.

```bash
BACKUP_ENV=./backup-prod.env AGE_IDENTITY_FILE=~/tolbazar-backup.key infra/backup/restore-test.sh
```

The drill:
1. Downloads the newest backup and verifies its SHA-256 (detects corruption or tampering).
2. Decrypts it.
3. Restores it into a **network-isolated throwaway** PostgreSQL in a clean database.
4. Checks that `pg_restore` had zero errors.
5. Checks that the schema fingerprint (tables, indexes, constraints, triggers, functions, extensions) matches the one recorded at backup time.
6. Checks that the double-entry ledger still balances.
7. If the set has a storage archive: checks its SHA-256, decrypts it and checks that it holds as many files as were counted at backup time.
8. Removes the container.

Record each drill (date, backup name, duration, result) in the table below.

| Date | Backup | Result | Duration | By |
|---|---|---|---|---|
| 2026-12-01 | local test data (dev) | PASSED | 5 s | Claude (local verification, not the VPS) |
| 2026-12-20 | local test data (dev) with a storage volume of 6 files | PASSED (and FAILED as expected when the manifest's file count was changed) | 5 s | Claude (local verification, not the VPS) |

## 6. Verification performed in Phase 2 (local, 2026-12-01)

| Check | Result |
|---|---|
| Backup of a DB with Phase 1 schema, 5,000 users, 1,000 ledger lines, live auction | ✅ uploaded and verified off-site (`rclone check`, size match) |
| Dump unreadable without key (no `PGDMP` header or user data in plain text) | ✅ |
| Restore drill | ✅ passed: fingerprint match, ledger balanced |
| Restored data identical to source (row-level md5 of users, journal_lines, auctions, auction_bids) | ✅ |
| Roles and ledger immutability trigger survive restore | ✅ |
| Wrong private key | ✅ rejected |
| One byte of the dump altered | ✅ detected (checksum mismatch) |
| Private key placed in recipients file on server | ✅ backup refuses to run |
| Retention: newest 2 kept locally, older removed; off-site kept per policy | ✅ |

Off-site storage in this test was rclone's `local` backend, the same code path as S3. A real-provider test is pending the owner's storage choice.

## 7. Disaster scenarios

| Scenario | Response |
|---|---|
| Accidental data change (e.g. bad migration) | Stop writes (maintenance mode). Restore the latest backup into a **side** database, extract or compare the affected rows, and repair with reviewed SQL. Never restore over prod without owner approval |
| VPS lost / compromised | 1. New VPS → §1–3 of `NAMECHEAP_DEPLOYMENT.md`. 2. Rotate **all** secrets (new env files). 3. Restore the latest backup (below). 4. Point DNS to the new IP. 5. Re-issue certificates |
| Off-site provider outage | Backups fail loudly (dead-man's switch). Local copies cover the gap; add a second remote if the outage lasts |
| Encryption key lost | Generate a new key immediately and take a fresh backup; old backups are unrecoverable. This is why two copies are mandatory |

**Full production restore** requires owner approval and runs on a **new or empty** stack only:

```bash
# on the target server, with the private key temporarily provided via a mounted file
rclone copy offsite:tolbazar-backups/prod/<base>.* ./restore/
age -d -i tolbazar-backup.key -o db.dump      ./restore/<base>.dump.age
age -d -i tolbazar-backup.key -o globals.sql  ./restore/<base>.globals.sql.age
infra/scripts/stack.sh prod up -d --wait postgres          # fresh, empty volume
docker exec -i tolbazar-prod-postgres-1 psql -U postgres -d postgres < globals.sql   # "already exists" errors for roles are expected
docker cp db.dump tolbazar-prod-postgres-1:/tmp/db.dump
docker exec tolbazar-prod-postgres-1 pg_restore -U postgres -d tolbazar --clean --if-exists --exit-on-error /tmp/db.dump
# photos and documents (if the set has <base>.storage.tar.age), into the fresh, empty volume
age -d -i tolbazar-backup.key ./restore/<base>.storage.tar.age \
  | docker run --rm -i --network none -v tolbazar-prod_storage:/data --entrypoint tar postgis/postgis:16-3.4 -C /data -xf -
docker run --rm --network none -v tolbazar-prod_storage:/data --entrypoint chown postgis/postgis:16-3.4 -R 82:82 /data   # www-data in the API image
shred -u db.dump globals.sql tolbazar-backup.key            # remove plaintext + key from the server
```
