# Changelog

All notable changes to this project are documented here. Format: [Keep a Changelog](https://keepachangelog.com/).

## [Unreleased]

### Added — Phase 3 (Backend & Authentication), 2026-12-03
- Laravel 13 API in `backend/`: modular monolith (`Shared`, `Geography`, `Identity`) with architecture tests enforcing module boundaries.
- Shared kernel: RFC 9457 problem responses with stable codes and ps/fa/en titles, request ids, locale negotiation, UUIDv7 public ids, append-only partitioned audit log, transactional outbox with idempotent consumers, SMS abstraction (dev/test drivers refused in production).
- Identity: phone + SMS-code registration/login, per-app Sanctum tokens and device sessions, logout / logout-all, profile and language, verified phone change, push tokens, delivery addresses (pin + landmark + province), global roles, admin password + TOTP login, `identity:create-admin` command.
- 34 Afghan provinces as reference data; `GET /geo/provinces` with ETag.
- OpenAPI 3.1 spec generated to `backend/openapi/openapi.json`; backend CI workflow (Pint, Pest on PostGIS + Redis, spec drift check).
- 110 automated tests (scenarios 1 and 22 for identity), `TESTING_STRATEGY.md`.


### Added — Phase 2 (Infrastructure, server-independent part), 2026-12-01
- Read-only VPS inspection script and dry-run-by-default Ubuntu hardening script (UFW, SSH, fail2ban, unattended upgrades, swap, Docker).
- Docker Compose data stack (PostgreSQL 16 + PostGIS, Redis 7.2, Meilisearch) on internal networks with least-privilege DB roles.
- Edge Nginx for production and staging hosts: TLS, security headers, rate limits, honest 503 pages, staging protection.
- Let's Encrypt issuance/renewal scripts and systemd timers.
- Encrypted (age) off-site (rclone) PostgreSQL backups with automated restore drill.
- Edge smoke tests (30 checks) and GitHub Actions infra CI.
- `NAMECHEAP_DEPLOYMENT.md`, `BACKUP_RECOVERY.md`, `.gitignore`.

### Added — Phase 1 (Architecture & Planning), 2026-12-01
- System architecture, ADRs, and domain designs (multi-vendor orders, three-model delivery, auction lifecycle, Stars lifecycle, double-entry finance).
- Database ERD, data dictionary (with proposed table consolidations), retention and index policy.
- Reference PostgreSQL DDL for integrity-critical tables (`docs/schema/reference_core.sql`) and a 54-check validation harness (`docs/schema/validate_core.sh`).
- API v1 contract, authentication and authorization architecture.
- Module dependency map and build order.
- Security policy and threat model.
- Design system and tokens sampled from owner-supplied brand references (`docs/brand/references/`).
- 16-phase roadmap with acceptance-scenario mapping; development status report.
