# Infrastructure Management

Module code: `infrastructure_module`.

Core features: line network (Strecken — unlimited), line sections, elements/element
types, speed restrictions, railway operators.

## Setting up the core line network

Elements always belong to a line, so create the line first.

1. **Create a line.** Sidebar → Infrastrukturmanagement → Strecken → New. Required:
   code, name, line type, and the operational points (`InfElement`) it begins and ends
   at — since those don't exist yet on a brand-new installation, create the line first
   with placeholder begin/end points if needed, or create the first two elements as a
   bare-minimum line, then come back and set begin/end. Length in km and infrastructure
   manager are optional but recommended.
2. **Add elements.** From the line's page, add elements (stations, operational points,
   signals, etc. — the element type list is itself configurable under Settings →
   Infrastructure → Streckennetz → Elementtypen). Each element needs a code, name,
   element type, km position (`km_from`/`km_to`), and state (operational/planned/
   decommissioned). Parent/child element nesting is supported (e.g. a signal that
   belongs to a station). Latitude/longitude are optional but needed if you want
   elements to appear on the infrastructure map.
3. **Railway operators.** Settings → Infrastructure → Streckennetz → Eisenbahnunternehmen
   — the EVU customers who run trains on your lines; referenced by train paths and (if
   enabled) the Reservail integration.
4. **Speed restrictions** attach to a line/section and are managed from the line's own
   page — used by the travel-time calculation feature and inspection reporting.

## Add-on features (toggle individually)

- **`inf_inspection_management`** — inspection cycles, checklists, executions, defects.
  Set up an inspection cycle (Settings → Infrastructure → Inspektion & Mängel) with a
  recurrence interval, attach a checklist, and executions get generated/tracked against
  it automatically.
- **`inf_track_geometry`** — RailML-based track geometry measurement import (GLM). Import
  measurement files per line; defects can be auto-flagged from threshold violations in
  the imported data.
- **`inf_level_crossing`** — see [BÜV Ne](buvne.md).
- **`inf_timetable_management`** — train paths, timetable stops, Buchfahrplan/
  Bildfahrplan PDF export, Reservail integration. Configure stop types and default
  timetable/travel-time settings under Settings → Infrastructure → Fahrplan & Trassen
  before creating your first train path.
  Orderable [service facilities](service-facilities.md) (stabling tracks, power hydrants,
  water stands, disposal) and the flexible [pricing system](pricing.md) (tariffs, discounts,
  change/cancellation fees, price sheet for the network usage conditions) belong to this feature.
- **`inf_train_control`** — see [ZLB](zlb.md).

Underlying data model follows the RailML 3.3 schema (infrastructure, timetable,
rollingstock, interlocking, visualizations) converted to PostgreSQL conventions — see
[RailML import](railml-import.md).
