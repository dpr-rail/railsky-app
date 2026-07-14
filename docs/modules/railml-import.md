# RailML Import

Railsky's infrastructure schema is a full PostgreSQL conversion of the RailML 3.3
schema (infrastructure, interlocking, timetable, rollingstock, visualizations) —
snake_case naming, BIGSERIAL IDs with a separate RailML-ID column, lookup tables for
enumerations with German localization, JSONB for rare/optional attributes, and
table comments indicating whether a table belongs to Infrastructure or Personnel
(used to scope the API/Swagger documentation).

## Track geometry measurement import (GLM)

Under the `inf_track_geometry` feature: sidebar → Infrastrukturmanagement →
Gleismessdaten (GLM) → New. This is a configurable delimited-file importer, not a
strict RailML-XML-only importer — set the field separator, decimal separator, file
encoding, distance unit, and GPS coordinate format to match your measurement vehicle's
export format before uploading.

After upload you get a **preview page** to check the parsed data and column mapping
before committing — nothing is written to the database until you confirm from the
preview. Defects can be auto-flagged from threshold violations found in the imported
measurement rows; each imported file is tied to a line and a measurement date so
historical runs stay comparable.

## Data model conventions (for anyone extending the schema)

- Coordinates are plain columns, not PostGIS geometry types
- Frequently-used optional attributes are nullable columns; rare ones live in a JSONB
  `additional_attributes` column instead of a sparse wide table
- Complex/reusable structures (e.g. validity periods, administrative info) get their own
  shared tables rather than being duplicated per parent table
- Every table and RailML ComplexType is localizable — this is enforced project-wide, not
  optional per table

See the project's `CLAUDE.md` for the complete schema-conversion ruleset.
