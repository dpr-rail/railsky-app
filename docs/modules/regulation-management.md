# Regulation management (hidden module)

Module code: `regulation_management`. Shipped as the stand-alone package `../railsky-regulations` (sibling folder, own git repo, Composer path repository)
(`Railsky\Regulations`), port of the standalone "Kursbuch" regulations CCMS.

## Hidden by design

- The `installed_modules` row is created by the **package's own migration**, never by core's
  `InstalledModuleSeeder`. Without the package there is no toggle on "Module & Features".
- The Filament resource is registered through the `class_exists()`-guarded
  `AdminPanelProvider::getOptionalAddonResources()`.
- The top-bar context "Regelwerke/Regulations" is registered via `App\Support\ModuleContexts` and only shows
  when the module is enabled and the user may use it.
- Disabled by default; enable it on Administration → Module & Features, then grant `view_regulation`.

## Data model (phase 2)

All tables are prefixed `reg_` (comment `Area: Regulations.`), primary keys are UUIDs (a paragraph's id is its
stable identity). The former *tenant* of the Kursbuch maps to the **operating unit**:
`reg_regulations.operational_division_id` (NULL = visible installation-wide); visibility uses
`Regulation::visibleToUser()` on top of `OperationalDivisionAccessService`. There is no row-level security.

- Versions (`reg_paragraph_versions`, `reg_component_versions`) are immutable and form a linear chain
  (unique `previous_version_id`, one root per paragraph).
- Released editions and their snapshot rows are frozen. Both rules are enforced in the models and, on
  PostgreSQL, additionally by triggers.
- Auditing uses the core `Auditable` trait. The package migration widens `audit_logs.auditable_id` to a string so
  UUID subjects can be logged.
- Roles per regulation live in `reg_role_assignments` (reader, commenter, requester, editor, prechecker,
  committee_member, regulation_owner, administrator).

## What the module does

A paragraph-exact component content management system for regulations (internal and external rules).

- **Library** (`RegulationResource`): regulations with origin, publisher, operating unit, status. A user sees the
  regulations they hold a role for (the Railsky `admin` role sees all within their operating units).
- **Wizard "New regulation"**: basics, levels and numbering scheme with live preview, starting outline from text or
  from a Word file.
- **Outline editor**: nodes and paragraphs with computed numbers (`NumberingService`), validation hints, move,
  indent/outdent, omit/restore ("weggefallen" after a release keeps the number).
- **Paragraph editor**: TipTap text, margin note, tags (add/override), components, validity. Editing needs a 15 minute
  lock; saving writes a new immutable version. Shows checks, the change view (word diff) and the version history.
- **Editions**: draft → check (blockers/warnings) → release by the regulation owner. Release freezes numbers,
  versions and effective tags, ends the previous edition the day before, and queues HTML and PDF.
- **Publishing**: self-contained HTML (no scripts, no external resources, served with a strict CSP) and PDF.
  PDF uses DomPDF; set `REGULATIONS_PDF_COMMAND="weasyprint - -"` for paged media (running headers, page numbers).
  Files are stored on `REGULATIONS_STORAGE_DISK` (default `local`); generation runs as the queue job
  `GeneratePublication` — run a queue worker in production (`QUEUE_CONNECTION` other than `sync`).
- **Excerpts**: an edition can be generated for a taxonomy term (role): matching paragraphs plus their headings,
  original numbers, untagged paragraphs listed because they are missing from every excerpt.
- **Word import**: Heading 1–6 → outline, style "Randvermerk"/"Marginalie" → margin note, lists, bold/italic.
  Tables and images are reported, not imported. Importing into an existing regulation compares with the current
  state (unchanged / changed / new / removed), keeps ids and tags of continued paragraphs.

## Change requests (Änderungsanträge)

A request proposes a new text (and margin note) for one or more paragraphs, against the version they started from.
The **level** decides the route (the catalogue is created on first use: formal, content, safety-relevant, legally
binding; `reg_change_levels`):

- direct (formal): preliminary review → owner release → accepted | rejected
- committee: preliminary review → commenting → (safety check) → committee → accepted | rejected | postponed
- accepted → incorporated: the proposed texts are written as new paragraph versions (they name the request);
  tags are kept. It stops with "Base changed" if a paragraph was revised meanwhile, and while someone else edits it.

Four eyes: the requester takes none of the decisions on their own request, and the safety check needs a person other
than the preliminary reviewer. Rejecting, postponing and withdrawing need a reason; changing the proposed level too.
Every step is an insert-only event, comments are insert-only, everything is in the audit log.
The UI: tab "Requests" on a regulation (file, list), a request page (route, synopsis with word diff, comments, trail,
the actions the viewer may take) and "Request change" in the paragraph editor.

## Rights

Two layers: the Railsky permission `view_regulation` (and create/update) opens the module — assign it via a role;
the **role assignments per regulation** (reader, commenter, requester, editor, prechecker, committee_member,
regulation_owner, administrator; `RegulationAccess`) decide what a user sees and does. Only the regulation owner
releases an edition. The Railsky `admin` role administers and may create regulations but writes no content.
After installing the package on an existing installation run `php artisan db:seed --class=RolesAndPermissionsSeeder`.

## Not in this version

Committee meetings and minutes, comment rounds ("Gelbdruck") with consolidation, compliance evidence, web help portal, inline component references in the
editor (components are attached to a paragraph version and rendered by `componentRef` nodes if present), mobile.

## Status

Phases 1–10 done (scaffold and hidden mechanism, data model, numbering, content services, UI, outline editor,
paragraph editor, editions and publishing, excerpts, Word import) plus the change request process of the Kursbuch's
phase 2. The user interface has been exercised through
Livewire tests but not yet reviewed visually in a browser.
