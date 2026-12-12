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

## [0.3.0] - 2026-12-12

- [core] Security: Composer and npm dependencies updated, closing 68 known advisories (Laravel framework, Filament,
  Guzzle, phpseclib, Symfony components, league/commonmark, Carbon and others). The nightly security scan is now clean.
  Update by pulling the new image or running `composer install` / `npm ci`.
- [core] The Docker image now runs on PHP 8.4 (CI too). PHP 8.3 is the minimum when you run Railsky without the image
  (the locked dependencies, e.g. league/csv and openspout, no longer support PHP 8.2); `composer.json` now requires `^8.3`.
- [core] PDF generation (additional certificate, authority reports) now uses TCPDF 7, which fixes a security advisory
  in TCPDF 6. The core PDF fonts ship in `resources/pdf-fonts`; the additional certificate looks the same as before.
  The employment declaration (HTML fallback without pdftk template) can now be generated; it failed with TCPDF 6.
- [inf_timetable_management] Fix for PostgreSQL installations: the settings column `reservail_settings` was missing
  (still named `trassenflix_settings`), which broke service orders and the Reservail integration. A migration renames
  it and keeps the data.
- [core] New weekly secret scan (gitleaks) in CI; automated tests now cover the 2FA login of the mobile API and PDF
  generation. The optional `setasign/fpdi` dependency was removed.

## [0.2.0] - 2026-11-22

- [inf_timetable_management] Pricing is now configured under Settings → Infrastructure → Pricing (only visible with the
  feature enabled) instead of the side menu: tariffs, discounts/surcharges, change/cancellation fees, distance prices and
  the price sheet link.
- [inf_timetable_management] The distance table is now edited per line as a symmetric matrix (operational points as rows
  and columns), with "calculate from line". The separate distance table resource was removed; data is kept.
- [inf_timetable_management] Service facilities (stabling tracks, power hydrants, water stands, disposal, ...):
  flag element types/elements as service facilities, order them in Reservail, process the orders in Railsky
  (offer/confirm/reject/cancel, capacity conflict check). See `docs/modules/service-facilities.md`.
- [inf_timetable_management] Flexible pricing system for service facilities and (optionally) train paths: tariffs with
  time/quantity/axle/wagon/length/km bases, rounding, time windows, free units, tiers, min/max, discounts, surcharges and
  voucher codes, change/cancellation fees by lead time, distance tables and prices, and a versioned price sheet for the
  network usage conditions with tracked changes. Existing per-km prices are migrated to tariffs; the engine for train
  paths is opt-in (`RAILSKY_TARIFF_ENGINE_TRAIN_PATHS`). See `docs/modules/pricing.md`.
- [inf_timetable_management] Train path prices are now charged for every operating day (price per run × number of
  operating days), both with the tariff engine and with the legacy per-km price.
- [inf_timetable_management] New API `POST/GET /api/v1/service-facilities/occupancy` for external systems (e.g. track
  sensors) reporting free/partial/occupied state, authenticated by integration tokens.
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
