# Changelog

Railsky's history prior to this point was tracked internally during its SaaS-era
development. This changelog begins with the open-source, single-tenant release.

Each entry is tagged with the module/feature code(s) it affects, using the same codes
as `installed_modules`/`ModuleAccessService` (e.g. `personal_management`,
`infrastructure_module`, `training_management`, `zlb`), plus `core` for
framework/security/cross-cutting changes with no specific module. These same tags are
copied into the corresponding GitHub release notes, so Railsky's update checker can
tell admins which of their enabled modules a new release affects.

## [Unreleased]

- [core] Open-sourced Railsky as a self-hosted, single-tenant application under
  AGPL-3.0. See `docs/README.md` for the full documentation index.
