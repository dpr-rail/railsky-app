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

- [core] Two-factor authentication now uses Filament's built-in multi-factor login: authenticator app
  (with recovery codes) or e-mail code, enforced at the web login. Existing authenticator setups keep working.
  Previously the second factor was never asked for at web login.
- [sso] New optional feature "Single Sign-On (OIDC)": log in through an OpenID Connect identity
  provider, linking to existing users by verified e-mail (no auto-provisioning); configured under
  Settings → Single Sign-On. See `docs/administration/sso.md`.
- [report_builder] New module "Reports": a report builder with drag & drop designer —
  pivot, detail list, distribution, time series (incl. burn-up/burn-down) and KPI reports,
  19 chart types (Apache ECharts, bundled, no CDN), automatic joins across related tables,
  type-aware filters with relative dates and category pickers, 30 ready-made templates,
  saving/sharing/pinning to module dashboards, CSV/XLSX/PDF/PNG export and scheduled
  e-mail reports (each recipient gets the report computed with their own permissions).
  See `docs/modules/report-builder.md`.
- [core] Personnel data (lists, dashboard figures, reports) now defaults to all divisions the
  user may access instead of auto-selecting the first one; users without admin rights are
  also restricted to their own divisions in the "all divisions" view.

- [core] Open-sourced Railsky as a self-hosted, single-tenant application under
  AGPL-3.0. See `docs/README.md` for the full documentation index.
