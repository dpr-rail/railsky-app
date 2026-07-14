# Personnel Management

Module code: `personal_management`.

Core features (available as soon as the module is enabled):
- Employee records, functions, competencies, and operational divisions (Betriebsteile —
  unlimited)
- Medical and psychological examinations with age-based validity
- Monitoring cycles/events (Überwachungszyklen) with responsibility tracking
- Suspensions with configurable reasons and action plans
- Train driver (Triebfahrzeugführer) function management with licenses and
  additional certificates
- Automatic archiving with a 10-year deletion deadline
- Notification templates and GDPR-compliant audit trails

## Setting up the core structure

Do this configuration before creating employees — most of it feeds into required fields
on the employee form.

1. **Operational divisions** (Betriebsteile) — Settings → Divisions. Every employee
   belongs to one. See [`administration/first-steps.md`](../administration/first-steps.md)
   for the minimum fields.
2. **Employee functions** — Settings → Personnel → Grunddaten → Funktionen. Each
   function has a code, name, and three flags that drive downstream behavior:
   `is_driver_function` (marks it as a Triebfahrzeugführer function — pulls in the
   additional-certificate workflow), `requires_medical_exam`, and `is_safety_critical`.
   Set these correctly the first time — they're what other features key off of, not
   just descriptive labels.
3. **Qualification types** — Settings → Personnel → Grunddaten. Optionally categorize a
   qualification type as "Zusatzbescheinigung" (additional certificate) with a section
   (Fahrzeuge/Infrastruktur) — qualifications without a category don't show up on the
   additional certificate at all, so only tag the ones that should.
4. **Medical/psychological examination types** and **monitoring cycles** — Settings →
   Personnel → Grunddaten / Überwachung — define what examinations exist and how often
   monitoring events recur before assigning them to employees.
5. **Suspension reasons** — Settings → Personnel → Sperrungen & Aktionspläne, if you
   plan to use the suspension workflow.

Once this is in place, create employees (sidebar → Personalmanagement → Mitarbeiter) and
assign them a division, functions, and qualifications from the employee's own detail
tabs.

## Add-on features (toggle individually)

- **`training_management`** — Onboarding/training plans: content types, learning unit
  types, route/location knowledge requirements per deployment location, trainee/trainer
  workflow with feedback forms.
- **`exam_organization`** — Multi-stage exam registration, admission, scheduling,
  protocols with multi-examiner approval, and certificate assembly.
- **`personal_drivermanagement`** — extended train driver function management.

See [`training-exams.md`](training-exams.md) for the training/exam setup sequence, and
the project's `CLAUDE.md` for the full workflow specification.
