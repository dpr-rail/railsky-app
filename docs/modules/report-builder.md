# Report builder

Module code: `report_builder` (a module of its own, like `personal_management` and
`infrastructure_module`).

Build your own charts, pivot tables and lists from your data with drag & drop — no SQL,
no export-and-Excel detour. Reports can be saved, shared, pinned to dashboards, exported
and sent by e-mail on a schedule.

## Setting it up

1. **Enable the module.** Administration → Settings → Module & Features: switch on
   `report_builder` ("Reports").
2. **Grant the permission.** Roles need `view_report_builder` to open the report builder.
   Scheduling additionally uses `view/create/update/delete_report_schedule`. Tenant admins
   have them automatically after `php artisan db:seed --class=RolesAndPermissionsSeeder`
   (or `permissions:create`) has run on an existing installation.
3. **Run the scheduler** if you want scheduled reports (see [Installation](../installation.md)):
   `php artisan schedule:work` or the usual `schedule:run` cron entry.
4. **Switch to the Reports module** in the top bar ("Auswertungen"). The sidebar then shows
   *Report-Builder* and *Geplante Reports*.

## What you can build

A report always starts from a **data source** (a table such as employees, qualifications or
defects) and has one of five **analysis types**:

| Type | Use it for |
|------|-----------|
| **Pivot** | Group and summarise: rows × columns × values (count, count distinct, sum, average, min, max), with totals. A *Top N* limit gives rankings. |
| **Detail list** | Individual records with the fields you choose, filters, sorting and a row limit. |
| **Distribution** | How the values of a numeric field are spread: histogram (equal-width classes) or box plot (min, quartiles, median, max), optionally split by a category. |
| **Time series** | Values over time with several series on one axis. Each series has its own date field, aggregation, filters and an optional running total. A *difference* series gives **burn-up / burn-down** charts (scope vs. done vs. remaining). Gaps in time are filled so running totals stay continuous. |
| **KPI** | One key figure, optionally compared with the previous period (e.g. last 30 days vs. the 30 days before). |

**Chart types** (everything that can be derived from the result): table, bar, stacked bar,
horizontal bars, line, area, stacked area, pie/donut, funnel, gauge, scatter/bubble, radar,
parallel coordinates, heatmap, calendar heatmap, treemap, sunburst, sankey, box plot and KPI
tile. A chart that needs more than the report provides (e.g. a scatter plot needs two
numbers) says so instead of showing something misleading. Charts use a colour palette that
is checked for colour-blind safety and works in light and dark mode; every chart has a
table view.

### Combining tables

Data sources are joined automatically along many-to-one relations, up to two levels
(e.g. a qualification → its employee → the employee's supervisor or division). Fields of
joined tables appear in the field list under their relation name. To report on a
one-to-many relation, start from the "many" side (qualifications with employee fields
rather than employees with qualifications) — that way rows are never multiplied.

### Filters

The offered operators depend on the field type:

- **Category fields:** is / is not, *is one of* / *is none of* (pick from the values that
  actually exist, with counts and search), contains, is empty.
- **Numbers:** comparisons, is one of, is empty.
- **Yes/No:** a simple choice.
- **Dates:** on / not on / before / after / *between two dates*, and **relative dates** that
  move with today: today, this/last calendar week, month, quarter, year, calendar year to
  date, in the next/last *N* days, in the next/last *N* months (rolling), in the next/last
  *N* calendar months (full months).

Comparisons on dates are by whole day, so "on 10 May" also matches timestamps at any time.

## Templates

*Report-Builder → Templates* offers ready-made reports for personnel and infrastructure
(headcount development, expiring qualifications, overdue defects, defects burn-up,
monitoring-events burn-up, inspections per month, KPIs and more). **Use as a copy** opens a
template in the designer; nothing is stored until you save it as your own report. Templates
whose data source you cannot use (module or feature off, missing permission) are not shown.

## Saving, sharing, pinning

- **Save** a report under your name. **Share** it with everyone or with chosen roles.
  Sharing never widens access: whoever opens it runs it with *their own* permissions.
- **Pin** a report to the dashboards of the modules you choose (Personnel,
  Infrastructure, Reports); up to six per dashboard.

## Export

CSV (UTF-8 with BOM, `;` delimiter, decimal comma in German), Excel (XLSX), PDF (with the
current chart) and chart image (PNG). Exports contain exactly what the table view shows,
run with your own permissions, and are written to the audit log (who, which report, format,
number of rows — not the data). Text cells are protected against spreadsheet formula
injection.

## Scheduled reports

*Geplante Reports* send a saved report by e-mail daily, weekly or monthly at a chosen time
as PDF, XLSX or CSV.

- Recipients are **internal users** (directly or via a role) — there are no free-text
  addresses.
- **Every recipient gets the report computed with their own permissions**, modules and
  divisions. Someone who may not see the underlying data receives nothing; the schedule
  records who was skipped. A schedule can therefore never be used to hand data to people
  who could not open it themselves.
- A schedule keeps running only while its owner is active and still has access to the
  report builder and the report; otherwise it is paused. After five consecutive failures it
  is paused as well.
- After downtime a schedule catches up with one run, not with every missed run.
- *Send to me now* in the list sends a single test mail to yourself without touching the
  schedule.

## Data protection and limits

- Datasets come from what the user may already open (resource permissions, enabled modules
  and features) and are restricted to the divisions the user can access. Security-internal
  tables (API keys, audit/e-mail/security logs, roles, permissions, themes) are never
  offered.
- Sensitive columns are blocked (passwords, tokens, secrets; for employees also bank data,
  tax and social-security numbers, birth data, notes). Blocked columns can be neither
  selected, filtered nor listed in the value picker.
- Limits (see `config/reporting.php`): 10 000 result rows, 50 pivot columns, 1 000 rows in
  a detail list, 1 000 points on a time axis, 200 values in the picker.

## Configuration (`config/reporting.php`)

| Key | Meaning |
|-----|---------|
| `max_rows`, `max_pivot_columns`, `max_detail_rows`, `max_time_points`, `max_picker_values` | Result limits |
| `max_join_depth` | How many relation levels are joined (default 2) |
| `blocked_columns` | Column names/patterns never offered anywhere |
| `blocked_models` | Models never offered as data source |
| `joinable_without_permission` | Reference tables that may be joined even if the user cannot open them (organisational unit names) |
| `datasets.<Model>.blocked` / `.relations` | Per-model blocked columns / pinned joinable relations |
| `csv_delimiter`, `csv_decimal` | CSV format |

## For developers

- **Add a template:** add an entry to `App\Reporting\ReportTemplates::definitions()` and its
  texts under `railsky.report_templates.<key>` in `lang/de` and `lang/en`.
  `ReportTemplatesTest` checks that every template is valid against the real schema, runs,
  and is translated — a renamed column fails the test instead of silently breaking a template.
- **Hide a column or table:** extend `blocked_columns` / `blocked_models` /
  `datasets.<Model>.blocked`.
- **Report definitions are JSON** and are validated against the dataset by
  `ReportDefinitionValidator` before anything touches the database; field names never reach
  SQL unchecked and filter values are always bound parameters.
- Architecture in short: `DatasetRegistry` (what can be reported) → `ReportDefinitionValidator`
  → `ReportEngine` (pivot, detail, distribution, time series, KPI) → one result shape →
  designer, dashboard widget, `ReportExportService`, `ScheduledReportService`.
- The chart bundle (Apache ECharts) is built with Vite and served from your own server; no
  CDN is used. Licenses: see [`legal/THIRD_PARTY_COMPONENTS.md`](../legal/THIRD_PARTY_COMPONENTS.md).
