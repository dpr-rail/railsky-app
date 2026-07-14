# Training & Exam Organization

Feature codes: `training_management`, `exam_organization` (both under `personal_management`).

## Training management

### Setup order

Configuration here has real dependencies — set things up in this order or later steps
won't have anything to reference:

1. **Training content types** — Settings → Training → Inhalte & Lerneinheiten. Each has
   a measurement unit for its duration (hours, shifts, days, count) and a minimum
   duration.
2. **Learning unit types** — the concrete ways a unit can be learned (e.g. self-drive,
   watch video, night drive), same section.
3. **Professional experience types** — used to determine how many repetitions of a
   learning unit/route a given trainee needs based on their prior experience.
4. **Routes and locations** — Settings → Training → Orte & Strecken. Define the
   routes/locations that need to be known, optionally with sections per route, and up
   to 5 custom metadata fields per route/location.
5. **Requirements matrix** — for each route/location/deployment-location combination,
   set how often it must be learned per experience type and learning-unit type (route
   requirements apply separately to each direction of travel).
6. **Feedback forms** — Settings → Training → Feedback & Organisation, if trainees
   and/or trainers should submit structured feedback (text, number, date, Likert scale,
   checkbox, dropdown — with "bad result" flags configurable per field) after a learning
   unit.
7. **Training manager assignments** — assign which employee functions a training
   manager is responsible for, same section.

### Workflow

A training manager assigns a training assignment to an employee — required learning
units auto-populate based on the matrix from step 5; the manager can add/remove items
(reducing scope requires a justification). The trainee logs completed units (choosing
an internal trainer from the employee list, or entering an external trainer's name/
company with a signature pad); internal trainers confirm the trainee's entries in their
own dashboard. Both dashboards track progress against the required scope.

## Exam organization

### Setup order

1. **Exam part sequence** — Settings → Exams. Define the ordered sequence of exam parts
   (e.g. simulator, first attempt, 1st retake, 2nd retake) — a candidate's next eligible
   part depends on which attempts they've already failed.
2. **Registration form fields** — what additional info (including file uploads)
   candidates provide when registering.
3. **Protocol (Niederschrift) layout** — the fields examiners fill in after an exam.
4. **Certificate layout** — how a certificate is assembled from multiple exam parts once
   they're all passed.

### Workflow

Once a trainee has met the required training content thresholds, they register for an
exam. An exam organization manager admits or rejects the registration (rejections
require a reason, and both the trainee and training manager are notified). Admitted
candidates get scheduled with examiners; after the exam, examiners jointly complete and
approve the protocol, then the exam organization manager gives final approval and — once
enough parts are passed — assembles the certificate.

See the project's `CLAUDE.md` for the full step-by-step workflow specification.
