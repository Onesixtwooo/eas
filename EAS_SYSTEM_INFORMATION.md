# EAS — System Information

## 1. System identity

EAS is a Laravel web application for managing student excuse requests and related academic attendance workflows. The current implementation is centered on the electronic excuse-slip process and supports students, instructors, advisers, program heads, and administrators.

The application uses the configured `APP_NAME` as its display name. If no application name is supplied in `.env`, Laravel's default name is used. The database seed data identifies the institution as OLSHCO and the default program data as BS Information Technology (BSIT).

## 2. Purpose and scope

EAS provides one controlled place to:

- register and verify student accounts;
- maintain students, faculty, courses, sections, subjects, and instructor assignments;
- submit, review, approve, return, reject, and complete electronic excuse requests;
- upload and securely serve supporting documents;
- issue printable, verifiable excuse slips with QR/reference verification;
- record status history, issued-slip snapshots, and later amendments;
- report daily absences to advisers;
- allow eligible student–staff messaging;
- provide role-specific dashboards and operational archives.

The system is not a general learning-management system or a grade-management system. Subject enrollment and instructor assignment data are used to determine who may process an excuse request.

## 3. User roles and access

| Role | Main responsibilities |
|---|---|
| Student | Register, verify email, maintain profile, select eligible subjects, create/edit/submit/cancel excuse requests, attach evidence, view request history and approved slips, message eligible staff. |
| Faculty / Instructor | View requests assigned to their subjects, view confirmed student records, acknowledge or act on eligible attendance records, and communicate with eligible students. |
| Adviser | View assigned advisory students, inspect daily absences, add comments, and mark an absence acknowledged, resolved, or incorrectly flagged. |
| Program head | Review requests, make workflow decisions, issue or amend slips, manage request settings, and communicate with students. |
| Administrator | Manage students, faculty accounts, instructor profiles and assignments, subjects, accounts, archives, and all administrative request operations. |

Users with multiple assigned roles can switch their active access mode through the access-mode screen. Route middleware protects authenticated pages and role-restricted actions.

## 4. Main modules

### Authentication and registration

- Login and logout.
- Student self-registration.
- Registration email/OTP verification.
- Registration approval or decline by administration.
- Password reset by email.
- Profile details and password updates.
- Active-account checks, session invalidation, and interaction timeout protection.

### Student and academic records

- Courses and active/inactive status.
- Academic years and current semester.
- Sections grouped by course, year level, and block.
- Student number, address, student type, course, section, and year level.
- Regular and irregular student subject enrollment.
- Subjects and instructor/facilitator records.
- Instructor assignments scoped by course, subject, year level, and optionally section.

### Electronic excuse requests

Students can submit an absence or late-attendance request with:

- absence date and optional start/end time;
- one or more assigned subjects;
- reason category;
- explanation;
- optional guardian information;
- one supporting document;
- academic year and semester captured from the configured current period.

The system prevents duplicate active requests for the same student, absence date, and selected subject set. Students may edit a draft or returned request, replace a draft attachment, submit, or cancel when the request is still eligible for those actions.

### Review, approval, and slip issuance

Authorized reviewers can inspect the request, its history, evidence, and academic placement. Approval generates a unique reference number and captures an immutable slip snapshot. The resulting slip is printable and publicly verifiable through `/verify/{reference}`.

If an already-issued approval needs a correction, the original slip remains preserved and the correction is stored as a slip amendment. Historical or reconstructed slips are labeled in the data captured by the workflow service.

### Advising and daily attendance

Advisers are scoped to a configured year level. They can search assigned students, inspect absence reports by date, comment on a report, and mark it acknowledged, resolved, or incorrectly flagged.

### Messaging

Messaging supports student–instructor and student–administration conversations where the relationship is permitted by the application. Messages support polling updates, read tracking, editing, unsending, conversation archiving, and per-user conversation deletion. Archived or former-account threads remain available according to the access rules implemented by the message controller.

### Dashboards and archives

Dashboards show role-specific request totals, recent activity, status distribution, and time-based metrics. Administration can view account archives and excuse-request archives, including export and authorized file access.

## 5. Functional capability reference

### Student capabilities

An active student can:

1. Create an account and verify the registration email/OTP.
2. Sign in, sign out, update profile details, and change the password.
3. View the dashboard and request list relevant to the student's account.
4. Start an excuse request for an absence or late attendance.
5. Select one or multiple subjects for the same absence when those subjects are assigned to the student through course, year, section, or irregular-subject enrollment rules.
6. Enter the absence date, optional time range, reason, explanation, and guardian details.
7. Upload an eligible supporting image and replace it while the request is still a draft.
8. Save a draft, edit a returned request, submit it, or cancel it when permitted.
9. View the full request record, official remarks, status history, attached document, and review outcome.
10. View and print an approved excuse slip and use its reference/QR verification link.
11. Message eligible instructors or administration, edit or unsend messages, and archive conversations.

### Instructor capabilities

An active instructor can:

- see approved, acknowledged, and completed requests connected to the instructor's assignments;
- inspect relevant student and subject information;
- view confirmed absence activity for assigned subjects;
- communicate with eligible students;
- participate in the instructor acknowledgment/attendance flow where the request is assigned to the instructor.

Instructor visibility is scoped by the `instructor_assignments` records. An instructor does not automatically see every student or every request in the system.

### Adviser capabilities

An adviser can:

- view the assigned advisory students for the configured year level;
- search students by name or student number;
- inspect daily absence reports by date and section;
- add, edit, or remove an adviser comment;
- mark an absence as acknowledged, resolved, or incorrectly flagged;
- retain the adviser action and timestamp for accountability.

### Program-head capabilities

A program head can:

- review submitted requests;
- move requests through the permitted review workflow;
- return a request for correction with remarks;
- reject or approve a request;
- issue a reference-numbered excuse slip;
- set the slip remark and issuer identity used on the issued slip;
- record an approval amendment without destroying the original issued slip;
- manage excuse-request settings;
- communicate with students;
- access administrative request records allowed by the role.

### Administrator capabilities

An administrator can:

- list, create, verify, decline, activate, deactivate, inspect, and remove student records according to the implemented safeguards;
- update student course, section, year level, and academic placement;
- maintain faculty and instructor accounts;
- reassign an instructor account or transfer records when an account identity changes;
- create and edit instructor profiles;
- create and edit subjects;
- create, update, activate, deactivate, and delete instructor assignments;
- inspect account and excuse-request archives;
- export authorized archive records and retrieve authorized archived files;
- review or delete requests where the route and role permit it;
- manage system-level request settings.

## 6. Detailed process behavior

### Registration process

The student registration process validates the submitted identity and account information, sends a verification code, records the registration state, and prevents unverified access from being treated as a normal active student account. Administration can verify or decline a registration. A decline notification can include the reason supplied by the reviewer.

### Request creation process

The application resolves the student's current academic placement and eligible instructor assignments before allowing subjects to be selected. It captures the current academic year and semester, validates the request fields, sanitizes the uploaded file, and writes the request plus its initial history in a transaction. Concurrent submissions are checked under a student lock to reduce duplicate requests.

### Review process

Reviewers see the request's student, academic placement, selected subject(s), facilitator(s), reason, explanation, evidence, and prior actions. Every transition writes a status-history record with the previous status, new status, acting user, remarks, and timestamp.

### Approval and verification process

Approval creates a unique reference number and stores the values printed on the slip in a snapshot. The public verification endpoint uses the reference number to show the verification result without exposing the general authenticated application. The slip remains available after approval, acknowledgment, or completion.

### Amendment and archival process

An issued slip is treated as historical output. If an approved record needs a change, the system preserves the original issuance and adds a separate amendment record. Account and request archives preserve historical record/file payloads for authorized administrative review.

## 7. Outputs and records produced

EAS can produce or display:

- student and faculty account records;
- course, section, subject, and assignment records;
- request forms and draft records;
- supporting-document metadata and protected file access;
- request status timelines;
- reviewer remarks and instructor/adviser actions;
- approved excuse slips;
- public slip-verification results;
- approval amendments;
- student–staff message histories;
- dashboard totals, status summaries, recent activity, and time-based metrics;
- account and request archive exports.

## 8. Validation and business rules

The current implementation enforces rules including:

- only authenticated users can access protected application pages;
- role middleware restricts adviser, student, program-head, and administrator functions;
- students can create requests only for eligible assigned subjects;
- absence dates cannot be in the future;
- an end time must be after a supplied start time;
- explanations have a minimum and maximum length;
- duplicate active requests for the same absence context are blocked;
- a student cannot edit an already-issued slip through the normal edit flow;
- invalid status transitions are rejected;
- issued-slip amendments require an explanation;
- new uploads are restricted, sanitized, and stored outside direct public access;
- request and account records use authorization checks before display, update, file access, or deletion.

## 9. What EAS does not currently do

Based on the current repository, EAS does not implement:

- grade computation or transcript generation;
- tuition, payment, or enrollment-fee processing;
- class scheduling or room scheduling;
- automatic integration with an external student-information system;
- automatic attendance capture from biometric, card, or classroom hardware;
- a native mobile application;
- unrestricted public access to student, faculty, or request records;
- new PDF uploads under the current upload policy.

## 10. Excuse-request workflow

The implemented request transitions are:

```text
draft ───────────────► submitted ─────► under_review ─────► approved
  │                         │                  │               │
  └────► cancelled          └────► cancelled   ├────► returned │
                                               └────► rejected │
                                                               │
approved ─────────► acknowledged ─────────► completed         │
approved ─────────► approved / rejected / under_review / returned
returned ─────────► submitted or cancelled
rejected ─────────► under_review, approved, or returned
```

The primary statuses used by the application are `draft`, `submitted`, `under_review`, `returned`, `approved`, `rejected`, `acknowledged`, `completed`, and `cancelled`. The workflow service prevents invalid transitions and protects an issued slip from being silently reopened or overwritten.

## 11. Important routes

### Public and guest routes

| Area | Routes |
|---|---|
| Authentication | `/login`, `/logout`, `/forgot-password`, `/reset-password/{token}` |
| Registration | `/register`, `/register/verify-email` |
| Verification | `/verify/{reference}` |

### Authenticated routes

| Area | Routes |
|---|---|
| Dashboard | `/dashboard` |
| Requests | `/requests`, `/requests/{id}`, `/requests/{id}/slip`, `/requests/create` |
| Messaging | `/messages`, `/messages/archived`, message update/history endpoints |
| Profile | `/profile` |
| Adviser | `/advisory`, `/advisory/absences` |
| Realtime | `/realtime/version`, `/realtime/presence` |

### Administrative routes

The `/admin` group is restricted to `admin` and `program_head` roles and includes student management, faculty and instructor accounts, subjects, instructor assignments, account archives, request archives, account creation/editing, student verification, academic placement, request review, and request settings.

## 12. Data model

The principal database entities are:

- `users`: authentication, role(s), active state, registration verification, and email verification data;
- `courses`, `academic_years`, `semesters`, and `sections`: academic structure;
- `students`: student identity, placement, student type, and enrolled subjects;
- `faculty`: instructor identity, employee number, and designation;
- `subjects`: subject code/name, course, year level, and active state;
- `instructor_assignments`: instructor-to-course/subject/year/section scope;
- `reason_categories`: configurable excuse reasons;
- `excuse_requests`: request content, academic context, status, review timestamps, remarks, and slip data;
- `excuse_request_subject`: multi-subject request relationships and subject-specific facilitator IDs;
- `supporting_documents`: private file metadata associated with a request;
- `request_status_histories`: auditable workflow changes and actors;
- `program_head_reviews` and `instructor_acknowledgments`: review and instructor action records;
- `slip_issuances` and `slip_amendments`: issued snapshots and post-issuance corrections;
- `daily_absence_reports`: attendance reports and adviser responses;
- `messages` and `message_conversation_states`: conversations, read state, archiving, and per-user visibility;
- `system_settings`: configurable values such as the program-head name;
- `account_archives` and `excuse_request_archives`: retained historical records and files.

Foreign keys and transactions are used for core relationships and workflow updates. Request status history and issued-slip snapshots are retained for traceability.

## 13. Seeded BSIT academic data

`BsitFacultySubjectSeeder` creates or updates:

- course `BSIT` — BS Information Technology;
- five year levels;
- blocks `A` through `G` for each year level;
- the configured BSIT faculty, subjects, and instructor assignments;
- block-specific assignments where supplied by the seed data.

The seeder intentionally does not overwrite a subject's changed course or year placement after its initial creation. It also uses `firstOrCreate` for assignments and sections to avoid duplicate records on repeated seeding.

Other seeders initialize reason categories and the current academic period. `DatabaseSeeder` also creates development administrator accounts; change or remove those credentials before production use.

## 14. Security and data protection

- Authentication and role middleware protect application areas.
- Login, registration, password, OTP, message, and realtime endpoints use throttling where appropriate.
- Session activity timeout and authenticated-page cache prevention are enabled.
- Supporting documents are served through authorized controller actions rather than direct public paths.
- New image uploads are sanitized, re-encoded, and limited to JPG/PNG, 5 MB maximum, 4000 pixels per side, and 8 megapixels total.
- New PDF uploads are not accepted; existing approved PDFs remain accessible to authorized users.
- Passwords are hashed by the model cast.
- OTP values and sensitive authentication fields are hidden from serialization.
- Deployment requires HTTPS and `SESSION_SECURE_COOKIE=true` in production.
- Existing `APP_KEY` values must be preserved after data exists.

## 15. Technology stack

- PHP and Laravel.
- Laravel Blade views with the application's CSS/JavaScript assets.
- Eloquent ORM and Laravel migrations/seeders.
- Session-based authentication.
- Database-backed academic and workflow records.
- Mail templates for registration, verification, account creation, and registration-decline notifications.
- Queue support for production background processing.
- PHPUnit feature and unit tests under `tests/`.

## 16. Local setup

1. Install PHP dependencies with Composer.
2. Copy `.env.example` to `.env` and configure the application, database, mail, and storage settings.
3. Generate an application key only for a new, empty installation.
4. Run migrations and seeders with `php artisan migrate --seed`.
5. Build frontend assets with the package scripts in `package.json`.
6. Start the application with the normal Laravel development server and keep a queue worker running when queued work is enabled.

For production, follow `DEPLOYMENT.md`. Back up the database and stored documents before deploying migrations.

## 17. Operational cautions and maintenance points

- Set a real production `APP_NAME`, `APP_URL`, mail configuration, database credentials, and secure session settings.
- Replace development seed credentials immediately.
- Keep the current academic year and semester configured before students create requests.
- Keep student course, year level, section, subject enrollment, and instructor assignment data synchronized; these records control request eligibility and visibility.
- Do not delete or rewrite issued-slip data when a correction is needed; use the amendment workflow.
- Back up private supporting documents together with the database.
- Run the test suite after changes to workflow, authorization, migrations, upload handling, or academic scoping.

## 18. Source of truth

This document summarizes the current implementation. The authoritative behavior remains in:

- `routes/web.php` for route and middleware access;
- `app/Http/Controllers` for request handling and authorization;
- `app/Services/RequestWorkflowService.php` for status transitions and slip issuance;
- `app/Models` for relationships and casts;
- `database/migrations` for the database schema;
- `database/seeders` for initial academic and administrative data;
- `tests/Feature` and `tests/Unit` for verified behavior.
