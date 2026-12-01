# Changelog

All notable changes to this project are documented here. Format: [Keep a Changelog](https://keepachangelog.com/).

## [Unreleased]

### Added — Phase 1 (Architecture & Planning), 2026-12-01
- System architecture, ADRs, and domain designs (multi-vendor orders, three-model delivery, auction lifecycle, Stars lifecycle, double-entry finance).
- Database ERD, data dictionary (with proposed table consolidations), retention and index policy.
- Reference PostgreSQL DDL for integrity-critical tables (`docs/schema/reference_core.sql`) and a 54-check validation harness (`docs/schema/validate_core.sh`).
- API v1 contract, authentication and authorization architecture.
- Module dependency map and build order.
- Security policy and threat model.
- Design system and tokens sampled from owner-supplied brand references (`docs/brand/references/`).
- 16-phase roadmap with acceptance-scenario mapping; development status report.
