---
paths:
  - "Modules/School/**"
---
# School module style

The School module uses more layers than Restaurant and Shop. Follow it there:

- Controller → Form Request → Service. Controllers stay thin: they validate through
  `Http/Requests/<Entity>/{Store,Update}<Entity>Request.php`, then call `Services/<Entity>/<Entity>Service.php`
  (injected in the constructor).
- Business logic and queries go in the service, not the controller.
- Controller actions catch `Throwable`, `Log::error('<Entity> <action> failed', [...])` it, and redirect back
  with a friendly `error` flash. Use `ModelNotFoundException` for 404s.
- Statuses and roles are PHP enums in `app/Enums`. Don't use magic strings.
- Record important changes with `Services/ActivityLog/ActivityLogService`.
- School models are scoped by `company_id` too. Note that the class model is `ClassroomModel` because `Class` is a
  reserved word.
- Route names are prefixed `school.` (e.g. `school.admin.classrooms.index`). The areas are admin, teacher and student.
