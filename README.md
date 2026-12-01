# TOLBAZAR | ټول بازار

**Afghanistan's multi-vendor marketplace with delivery.** B2C stores, C2C auctions, three delivery models, Stars loyalty rewards, and vendor/driver ratings, available in Pashto, Dari and English.

🌐 https://tolbazar.com

> **Current status: Phase 1 approved. Phase 2 (infrastructure) in progress: scripts built and tested locally; waiting for VPS access.**
> No application code or live deployment exists yet. See [`DEVELOPMENT_STATUS.md`](DEVELOPMENT_STATUS.md).

## Platform at a glance

| Component | Technology | Address |
|---|---|---|
| Customer website | Next.js (TypeScript, Tailwind) | tolbazar.com |
| Vendor dashboard | Next.js | vendor.tolbazar.com |
| Admin dashboard | Next.js | admin.tolbazar.com |
| API | Laravel modular monolith, PostgreSQL, Redis | api.tolbazar.com |
| Customer / Vendor / Driver apps | Flutter (Android, iOS) | app stores |
| Hosting | Namecheap VPS, Docker Compose, Nginx | none |

## Documentation

| Document | Contents |
|---|---|
| [SYSTEM_ARCHITECTURE.md](SYSTEM_ARCHITECTURE.md) | Architecture, ADRs, order/delivery/auction/Stars/finance designs |
| [DATABASE_ERD.md](DATABASE_ERD.md) | Entity-relationship diagrams + DB-enforced invariants |
| [DATABASE_SCHEMA.md](DATABASE_SCHEMA.md) | Data dictionary, conventions, retention, indexes |
| [API_DOCUMENTATION.md](API_DOCUMENTATION.md) | REST v1 contract, auth flow, authorization model |
| [MODULE_DEPENDENCIES.md](MODULE_DEPENDENCIES.md) | Module graph and build order |
| [SECURITY_POLICY.md](SECURITY_POLICY.md) | Threat model and controls |
| [DEVELOPMENT_ROADMAP.md](DEVELOPMENT_ROADMAP.md) | 16 phases, exit criteria, acceptance-scenario mapping |
| [DEVELOPMENT_STATUS.md](DEVELOPMENT_STATUS.md) | Honest current status, blockers, open questions |
| [docs/DESIGN_SYSTEM.md](docs/DESIGN_SYSTEM.md) · [design/tokens.json](design/tokens.json) | UI/UX system and tokens |
| [NAMECHEAP_DEPLOYMENT.md](NAMECHEAP_DEPLOYMENT.md) | VPS inspection, hardening, stack, DNS/TLS runbook |
| [BACKUP_RECOVERY.md](BACKUP_RECOVERY.md) | Encrypted off-site backups, restore drills, disaster recovery |
| [CLAUDE.md](CLAUDE.md) | Rules for AI-assisted development in this repo |
| [CHANGELOG.md](CHANGELOG.md) | Change history |

## Validating the database design

The integrity-critical schema (ledger, inventory, delivery isolation, auctions, Stars, ratings) is in `docs/schema/reference_core.sql`. Its invariants are tested against a real PostgreSQL:

```bash
# requires a local PostgreSQL 16 superuser session
su postgres -c "bash docs/schema/validate_core.sh"
```

## Repository layout (planned)

```
backend/   Laravel API          web/      Next.js apps + shared packages
mobile/    Flutter apps + pkgs  design/   design tokens
infra/     Docker, Nginx, CI    docs/     brand refs, schema, ADRs
```

## License

See [LICENSE](LICENSE). The repository currently carries an MIT license. The owner should confirm this is intended for a commercial product (see open questions in `DEVELOPMENT_STATUS.md`).
