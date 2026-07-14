# Infrastructure Management

Module code: `infrastructure_module`.

Core features: line network (Strecken — unlimited), line sections, elements/element
types, speed restrictions, railway operators.

## Add-on features (toggle individually)

- **`inf_inspection_management`** — inspection cycles, checklists, executions, defects.
- **`inf_track_geometry`** — RailML-based track geometry measurement import (GLM).
- **`inf_level_crossing`** — see [BÜV Ne](buvne.md).
- **`inf_timetable_management`** — train paths, timetable stops, Buchfahrplan/
  Bildfahrplan PDF export, TrassenFlix integration.
- **`inf_train_control`** — see [ZLB](zlb.md).

Underlying data model follows the RailML 3.3 schema (infrastructure, timetable,
rollingstock, interlocking, visualizations) converted to PostgreSQL conventions — see
[RailML import](railml-import.md).
