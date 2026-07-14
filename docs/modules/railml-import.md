# RailML Import

Railsky's infrastructure schema is a full PostgreSQL conversion of the RailML 3.3
schema (infrastructure, interlocking, timetable, rollingstock, visualizations) —
snake_case naming, BIGSERIAL IDs with a separate RailML-ID column, lookup tables for
enumerations with German localization, JSONB for rare/optional attributes, and
table comments indicating whether a table belongs to Infrastructure or Personnel
(used to scope the API/Swagger documentation).

Track geometry measurement data (GLM) is imported under the `inf_track_geometry`
feature.
