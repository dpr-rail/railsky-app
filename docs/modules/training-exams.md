# Training & Exam Organization

Feature codes: `training_management`, `exam_organization` (both under `personal_management`).

## Training management

Admin defines training content (with duration measured in hours/shifts/days/count),
route/location knowledge requirements per deployment location, professional-experience
types, and learning-unit types (e.g. self-drive, watch video, night drive). A training
manager assigns training assignments to employees, which auto-select the required
learning units; trainees log completed units (with internal or external trainer
sign-off, including a signature pad for external trainers) and see their progress on a
dashboard, mirrored to trainers/managers.

## Exam organization

Once an employee has completed enough training content, they can register for an exam.
Admin defines exam part sequences (e.g. simulator, first attempt, 1st/2nd retake), an
exam organization manager admits/rejects registrations, exams get scheduled with
examiners, and a protocol (Niederschrift, format defined by admin) requires
multi-examiner approval before a certificate is assembled from multiple exam parts.

See the project's `CLAUDE.md` for the full step-by-step workflow specification.
