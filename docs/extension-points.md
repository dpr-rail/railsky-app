# Extension points

Railsky's open-source core and its optional, separately-licensed extension packages are kept
strictly separate: **no extension package ships with the core, and none is required to run
Railsky.** The core does, however, contain a small number of deliberately neutral, currently
unused hooks and reserved fields that such a package can attach to if (and only if) an
administrator has explicitly installed one — this page documents what they are and why they
exist, so a reviewer never has to wonder.

This is the same pattern used by many open-source projects with a commercial plugin ecosystem
(WordPress hook/filter points, Statamic/Craft CMS add-ons): the core stays fully open and
functional on its own, and openly documents its extension surface, without describing what any
specific commercial add-on does internally.

## What's reserved, and why

- **Config namespace `railsky-addons.*`** (`config/railsky-addons.php`, ships empty in core) —
  an installed add-on's service provider may add its own entries here at boot time.
- **`installed_modules` feature codes ending in `_ext<n>`** (e.g. `inf_timetable_management_ext2`)
  — sibling entries under an existing module/feature, registered by an add-on's own migration
  (never by core's `InstalledModuleSeeder`), so the corresponding toggle only appears on the
  **Module & Features** settings page once that add-on is actually installed.
- **A handful of `public static ?\Closure` / `public static ?string` properties** on specific
  core classes (documented per-class below) — `null` by default, optionally set by an add-on's
  service provider. Core always checks for `null` before using them, so behaviour is unchanged
  without an add-on installed.
- **A few extra, currently-unreferenced nullable database columns** on shared tables — reserved
  for an add-on to populate; always `NULL` without one installed, and not exposed anywhere in
  core's own UI.
- **`class_exists()`-guarded Filament Resource registration** in `AdminPanelProvider.php`
  (`getOptionalAddonResources()`) — see "A note for extension authors" below for why this one
  case needs an actual class reference in core.

## Current reserved hooks

| Location | Reserved for |
|---|---|
| `App\Filament\Admin\Resources\InfTrainPathResource::$stopsPreviewResolver` / `$stopsPreviewHeader` | An optional, non-persisted preview column in the train path stops table, recalculated live whenever stops are (re-)calculated. |
| `App\Services\InfBuchfahrplanPdfService::$stopColumnResolver` / `$stopColumnHeader` | An optional, persisted extra column in the Buchfahrplan PDF export. |
| `App\Models\ZlbBook` / `ZlbEntry` — `Model::resolveRelationUsing('commands', ...)` | An optional `commands()` relation, injected by an add-on rather than defined in core. |
| `App\Models\InfDefect` — `km_from`/`km_to`/`section_length_m`/`sensor_code`/`value_min`/`value_max` columns | Reserved for an add-on that can generate defects covering a km-range (e.g. from a sensor threshold violation) rather than a single point. Always `NULL` without one installed. |
| `App\Support\ModuleContexts` / `AdminPanelProvider::getOptionalAddonResources()` | Extra top-bar module contexts and `class_exists()`-guarded Filament resources of an optional package (used by `../railsky-regulations`). |
| `App\Providers\Filament\AdminPanelProvider::getOptionalAddonResources()` | `class_exists()`-guarded list of add-on Filament Resource classes (see below). |

None of these do anything on their own — each is `null`/absent until an add-on's service
provider sets it.

## A note for extension authors: Filament Resources need a core-side reference

Most extension points above work purely through Laravel's own mechanisms (events, closures,
config merging) and need **no** reference to the add-on's classes anywhere in core — the add-on's
service provider does all the wiring itself, one direction only (add-on → core).

A full Filament **Resource** (with its own CRUD pages/routes) is the one exception: Filament
builds a panel's resource routes once, when the panel itself is constructed
(`PanelProvider::panel()`), not dynamically per request. Registering a resource from an add-on's
own service provider (e.g. via `Filament::serving()`) adds it to the panel's resource list, but
too late for its routes to exist for the current request. There is currently no way around this
other than a `class_exists()`-guarded reference in `AdminPanelProvider.php` itself:

```php
protected function getOptionalAddonResources(): array
{
    return array_values(array_filter([
        class_exists(\Vendor\Package\SomeResource::class) ? \Vendor\Package\SomeResource::class : null,
    ]));
}
```

If your add-on only needs Livewire components or its own plain routes, neither is affected by
this limitation — both resolve correctly regardless of when your service provider's `boot()`
runs relative to routing, so no core-side reference is needed for those.
