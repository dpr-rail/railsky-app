# Settings Overview

The Settings page (Administration → Settings) is organized in tabs, each showing only
what's relevant for the modules currently enabled. This page is a map of what's where —
for how to actually configure any given area, see the linked guide.

- **General** — cards linking to Users, Roles & Permissions (see
  [`first-steps.md`](first-steps.md) for setting up your first role), Design & Theme,
  Module & Features (see [`modules-and-features.md`](modules-and-features.md)), System
  Settings (contact info, address, imprint, default nationality, design theme), Audit
  Log, API Documentation, API Key Management, Mobile App Setup, and **About Railsky**
  (version, license, update status, imprint).
- **Divisions** — operational divisions and deployment locations; see
  [`first-steps.md`](first-steps.md) for creating your first one.
- **Personnel** — employee functions, qualification types, medical examination types,
  monitoring cycles/events, suspension reasons, authority report settings. See
  [`../modules/personnel-management.md`](../modules/personnel-management.md) for the
  setup order.
- **Training** — training content types, learning unit types, training locations/routes,
  feedback forms (only visible if `training_management` is enabled). See
  [`../modules/training-exams.md`](../modules/training-exams.md).
- **Exams** — exam types, assessments, certificates (only visible if `exam_organization`
  is enabled). See [`../modules/training-exams.md`](../modules/training-exams.md).
- **Infrastructure** — line network, timetable/train path data, inspection cycles, ZLB
  configuration, TrassenFlix integration (only visible if `infrastructure_module` is
  enabled; sub-sections depend on which infrastructure features are on). See
  [`../modules/infrastructure.md`](../modules/infrastructure.md),
  [`../modules/zlb.md`](../modules/zlb.md), and [`../modules/buvne.md`](../modules/buvne.md).

## Imprint (Impressum)

Under **System Settings**, fill in the "Impressum / Rechtliches" field. This text is
shown on the **About Railsky** page and — without requiring login — at `/legal/imprint`.
Railsky itself has no fixed legal notice; as the operator of this installation, you are
responsible for the accuracy and legal sufficiency of this text for your own
organization.
