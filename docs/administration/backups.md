# Backups

- Daily and monthly automated backups are expected at the infrastructure level
  (Railsky does not currently provide an in-app manual backup trigger).
- Retention: 30 days for daily backups, 12 months for monthly backups.
- Soft-deleted records are recoverable for 90 days before permanent deletion.
- Admins can export data via the resources' built-in CSV/Excel export actions;
  a dedicated full-installation export is not yet implemented.

This mirrors the backup/retention policy described in the project's `CLAUDE.md`. Set up
your own scheduled `pg_dump` (or equivalent) job at the infrastructure level to satisfy
these retention targets — Railsky does not manage the underlying database backups
itself.
