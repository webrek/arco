# Changelog

All notable changes to `webrek/arco` are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.0.0/), and the project adheres
to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Fixed

- Persist a transactionally allocated consent sequence to break identical timestamp ties consistently in latest/history queries.
- Roll back sequence allocation and fail the operation when a model event cancels a consent insert.

### Added

- An `arco-upgrade-migrations` migration for existing installations, with a deterministic legacy backfill and deployment guidance. New installations receive the sequence schema through `arco-migrations`.

## [1.0.0] - 2026-06-29

### Added

- Framework-agnostic core (PHP + nesbot/carbon only): `ArcoService` and
  `ConsentService`, the `ArcoRequest` and `ConsentRecord` entities, a `Subject`
  value object, business-day deadline arithmetic, and the
  `ArcoRequestRepository` / `ConsentRepository` storage interfaces.
- ARCO requests for the four rights (Acceso, Rectificación, Cancelación,
  Oposición) with a legal deadline computed in business days (configurable,
  skipping weekends and holidays), the request lifecycle, overdue detection, and
  `ArcoRequestReceived` / `ArcoRequestResolved` events.
- An append-only consent ledger (`grant`, `revoke`, `granted`, `history`) with
  proof metadata and `ConsentGranted` / `ConsentRevoked` events.
- Optional Laravel bridge: Eloquent repository implementations, service
  provider, `Arco` and `Consent` facades, the `HasDataRights` trait, the
  `arco:pending` command, and publishable config and migrations. Supports
  Laravel 12 and 13 on PHP 8.2+.

[Unreleased]: https://github.com/webrek/arco/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/webrek/arco/releases/tag/v1.0.0
