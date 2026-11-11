# Modules & Features

Railsky has three independently toggleable modules; the personnel and infrastructure
modules have optional add-on features.
Betriebsteile (personnel) and Strecken (infrastructure) are unlimited — there is no
quota system.

**Modules**
- `personal_management` — Personnel management
- `infrastructure_module` — Infrastructure management
- `report_builder` — Reports: build, save, share, export and schedule your own charts and
  pivot tables ([details](../modules/report-builder.md)). Standalone; the data sources of
  a disabled module are simply not offered.

**Features** (each tied to a parent module, except `api_access` and `mobile_app_access`
which are global)
- `training_management`, `exam_organization`, `personal_drivermanagement` — under Personnel
- `inf_inspection_management`, `inf_track_geometry`, `inf_level_crossing`,
  `inf_timetable_management`, `inf_train_control` — under Infrastructure
- `api_access` — global, enables the Swagger/OpenAPI documentation menu items
- `sso` — global, enables OpenID Connect single sign-on (see [sso.md](sso.md))
- `mobile_app_access` — global, master switch for the Flutter mobile app; when off, the
  mobile API rejects login and onboarding regardless of the other module/feature toggles

Toggle these on the **Module & Features** page (`/module-settings`, reached via
Administration → Settings → General). This page also serves as the mandatory first-run
setup wizard.

## Danger zone

For a currently disabled module, the admin can permanently delete all of its data from
the same page. This requires typing a confirmation word and cannot be undone.
