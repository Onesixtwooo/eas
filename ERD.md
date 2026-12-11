# Excuse and Attendance System — Entity Relationship Diagram

This ERD reflects the Laravel migrations through `2026_11_20_000005`.
Instead of one crowded diagram, the schema is divided into four related views.
Entities such as `users`, `students`, and `faculty` appear in more than one view
only to show where the modules connect.

> PK = primary key, FK = foreign key, UK = unique key. Conventional
> `created_at` and `updated_at` columns are omitted for readability.

## 1. Accounts, academic structure, and enrollment

```mermaid
---
config:
  layout: elk
  elk:
    mergeEdges: false
    nodePlacementStrategy: LINEAR_SEGMENTS
    nodePlacementAlignment: NONE
    straightenEdges: true
---
erDiagram
    direction LR

    users {
        bigint id PK
        string role
        json roles
        tinyint adviser_year_level
        string name
        string email UK
        boolean is_active
        timestamp registration_verified_at
        timestamp registration_declined_at
        text registration_decline_reason
        timestamp email_verified_at
        string email_verification_otp
        timestamp email_verification_otp_expires_at
        string password
        string remember_token
    }

    students {
        bigint id PK
        bigint user_id FK,UK
        string student_number UK
        string student_type
        text address
        bigint course_id FK
        bigint section_id FK
        tinyint year_level
        string assessment_form_path
        string assessment_form_name
        timestamp assessment_form_approved_at
        string assessment_form_status
    }

    faculty {
        bigint id PK
        bigint user_id FK,UK
        string employee_number UK
        string name
        string designation
        timestamp archived_at
        json archive_metadata
    }

    courses {
        bigint id PK
        string code UK
        string name
        boolean is_active
    }

    sections {
        bigint id PK
        bigint course_id FK
        string name
        tinyint year_level
        boolean is_active
    }

    subjects {
        bigint id PK
        string code UK
        string name
        bigint course_id FK
        tinyint year_level
        tinyint semester
        bigint facilitator_id FK
        boolean is_active
    }

    student_subject {
        bigint id PK
        bigint student_id FK
        bigint subject_id FK
    }

    instructor_assignments {
        bigint id PK
        bigint faculty_id FK
        bigint course_id FK
        bigint subject_id FK
        tinyint year_level
        bigint section_id FK
        boolean is_active
        timestamp retired_at
    }

    academic_years {
        bigint id PK
        string name UK
        boolean is_current
    }

    semesters {
        bigint id PK
        string name
        boolean is_current
    }

    student_assessment_forms {
        bigint id PK
        bigint student_id FK
        bigint academic_year_id FK
        bigint semester_id FK
        string path
        string original_name
        string status
        timestamp approved_at
    }

    users ||--o| students : "student profile"
    users o|--o| faculty : "faculty profile"

    courses ||--o{ sections : contains
    courses ||--o{ students : enrolls
    sections ||--o{ students : groups
    courses ||--o{ subjects : offers
    faculty o|--o{ subjects : facilitates

    students ||--o{ student_subject : enrolls
    subjects ||--o{ student_subject : includes

    faculty ||--o{ instructor_assignments : receives
    courses ||--o{ instructor_assignments : scopes
    subjects ||--o{ instructor_assignments : assigns
    sections o|--o{ instructor_assignments : narrows

    students ||--o{ student_assessment_forms : uploads
    academic_years ||--o{ student_assessment_forms : academic_year
    semesters ||--o{ student_assessment_forms : semester
```

## 2. Excuse-request workflow

```mermaid
---
config:
  layout: elk
  elk:
    mergeEdges: false
    nodePlacementStrategy: LINEAR_SEGMENTS
    nodePlacementAlignment: NONE
    straightenEdges: true
---
erDiagram
    direction TB

    excuse_requests {
        bigint id PK
        string reference_number UK
        string legacy_reference_number
        bigint student_id FK
        bigint subject_id FK
        bigint facilitator_id FK
        bigint academic_year_id FK
        bigint semester_id FK
        bigint reason_category_id FK
        bigint reviewed_by FK
        date absence_date
        string attendance_type
        time start_time
        time end_time
        text explanation
        string guardian_name
        string guardian_contact
        string status
        text official_remarks
        string slip_remark
        string slip_issuer_name
        tinyint reported_year_level
        bigint reported_section_id
        string reported_section_name
        string reported_course_code
        timestamp submitted_at
        timestamp reviewed_at
        timestamp approved_at
        timestamp rejected_at
        timestamp acknowledged_at
        timestamp completed_at
    }

    students {
        bigint id PK
        bigint user_id FK
        string student_number UK
    }

    subjects {
        bigint id PK
        string code UK
        string name
    }

    faculty {
        bigint id PK
        bigint user_id FK
        string name
    }

    users {
        bigint id PK
        string name
        string email UK
    }

    academic_years {
        bigint id PK
        string name UK
    }

    semesters {
        bigint id PK
        string name
    }

    reason_categories {
        bigint id PK
        string name UK
        boolean is_active
    }

    excuse_request_subject {
        bigint id PK
        bigint excuse_request_id FK
        bigint subject_id FK
        bigint facilitator_id FK
    }

    supporting_documents {
        bigint id PK
        bigint excuse_request_id FK
        string disk
        string path
        string original_name
        string mime_type
        bigint size
    }

    request_status_histories {
        bigint id PK
        bigint excuse_request_id FK
        bigint action_by FK
        string previous_status
        string new_status
        text remarks
    }

    program_head_reviews {
        bigint id PK
        bigint excuse_request_id FK
        bigint reviewer_id FK
        string decision
        text remarks
    }

    instructor_acknowledgments {
        bigint id PK
        bigint excuse_request_id FK,UK
        bigint faculty_id FK
        text remarks
        boolean admitted
        boolean allow_missed_activities
    }

    slip_issuances {
        bigint id PK
        bigint excuse_request_id FK,UK
        json snapshot
    }

    slip_amendments {
        bigint id PK
        bigint excuse_request_id FK
        bigint action_by FK
        string slip_remark
        text remarks
    }

    students ||--o{ excuse_requests : submits
    subjects ||--o{ excuse_requests : "legacy primary subject"
    faculty ||--o{ excuse_requests : "legacy facilitator"
    academic_years ||--o{ excuse_requests : academic_year
    semesters ||--o{ excuse_requests : semester
    reason_categories ||--o{ excuse_requests : reason
    users o|--o{ excuse_requests : reviews

    excuse_requests ||--o{ excuse_request_subject : covers
    subjects ||--o{ excuse_request_subject : selected
    faculty ||--o{ excuse_request_subject : facilitates

    excuse_requests ||--o{ supporting_documents : attachments
    excuse_requests ||--o{ request_status_histories : status_history
    users o|--o{ request_status_histories : actor

    excuse_requests ||--o{ program_head_reviews : reviews
    users ||--o{ program_head_reviews : reviewer
    excuse_requests ||--o| instructor_acknowledgments : acknowledgment
    faculty ||--o{ instructor_acknowledgments : instructor

    excuse_requests ||--o| slip_issuances : issued_slip
    excuse_requests ||--o{ slip_amendments : amendments
    users o|--o{ slip_amendments : actor
```

## 3. Attendance and messaging

```mermaid
---
config:
  layout: elk
  elk:
    mergeEdges: false
    nodePlacementStrategy: LINEAR_SEGMENTS
    nodePlacementAlignment: NONE
    straightenEdges: true
---
erDiagram
    direction LR

    users {
        bigint id PK
        string name
        string email UK
        json roles
        tinyint adviser_year_level
    }

    students {
        bigint id PK
        bigint user_id FK
        string student_number UK
        tinyint year_level
        bigint section_id FK
    }

    instructor_assignments {
        bigint id PK
        bigint faculty_id FK
        bigint course_id FK
        bigint subject_id FK
        bigint section_id FK
        tinyint year_level
        boolean is_active
        timestamp retired_at
    }

    daily_absence_reports {
        bigint id PK
        bigint instructor_assignment_id FK
        bigint student_id FK
        date report_date
        string attendance_status
        text comment
        text adviser_comment
        bigint adviser_commented_by FK
        timestamp adviser_commented_at
        string adviser_action
        bigint adviser_action_by FK
        timestamp adviser_action_at
        tinyint reported_year_level
        bigint reported_section_id
        string reported_section_name
        string reported_course_code
    }

    messages {
        bigint id PK
        bigint student_id FK
        bigint sender_id FK
        bigint recipient_id FK
        text body
        timestamp read_at
        timestamp edited_at
        timestamp unsent_at
    }

    message_conversation_states {
        bigint id PK
        bigint user_id FK
        bigint student_id FK
        bigint partner_id
        timestamp archived_at
        bigint deleted_before_message_id
        bigint last_read_message_id
    }

    instructor_assignments ||--o{ daily_absence_reports : reports
    students ||--o{ daily_absence_reports : attendance
    users o|--o{ daily_absence_reports : adviser_commenter
    users o|--o{ daily_absence_reports : adviser_actor

    students ||--o{ messages : conversation
    users ||--o{ messages : sender
    users o|--o{ messages : recipient

    users ||--o{ message_conversation_states : owner
    students ||--o{ message_conversation_states : conversation
```

## 4. Settings and historical archives

These tables deliberately stand alone because their stored IDs are historical values,
not enforced foreign keys.

```mermaid
---
config:
  layout: elk
  elk:
    mergeEdges: false
    nodePlacementStrategy: LINEAR_SEGMENTS
    nodePlacementAlignment: NONE
    straightenEdges: true
---
erDiagram
    direction LR

    system_settings {
        bigint id PK
        string key UK
        text value
    }

    account_archives {
        bigint id PK
        uuid archive_id UK
        bigint original_user_id
        string account_name
        string account_email
        string account_role
        bigint archived_by_id
        string archived_by_name
        string outcome
        longtext records
        longtext files
    }

    excuse_request_archives {
        bigint id PK
        uuid archive_id UK
        bigint original_request_id
        string reference_number
        string legacy_reference_number
        string status
        bigint archived_by_id
        string archived_by_name
        longtext records
        longtext files
    }
```

## Important constraints and interpretation

- `students.user_id` is required and unique: a user has at most one student profile.
- `faculty.user_id` is nullable and unique: an instructor may exist without a login.
- `student_subject` is unique on `(student_id, subject_id)`.
- `instructor_assignments` is unique on
  `(faculty_id, course_id, subject_id, year_level, section_id)`.
- `excuse_request_subject` is unique on `(excuse_request_id, subject_id)` and is the
  current many-subject mapping. The direct `subject_id` and `facilitator_id` on
  `excuse_requests` are retained as legacy primary values.
- `student_assessment_forms` is unique on
  `(student_id, academic_year_id, semester_id)`.
- `daily_absence_reports` is unique on
  `(instructor_assignment_id, student_id, report_date)`.
- `message_conversation_states` is unique on
  `(user_id, student_id, partner_id)`.
- `reported_section_id`, `partner_id`, message cursor IDs, and IDs in archive tables
  are intentionally not foreign keys. They preserve historical snapshots or
  application-level references after related data changes.
- `account_archives` and `excuse_request_archives` are immutable JSON/text snapshots.

## Laravel infrastructure tables

These operational tables are intentionally excluded from the domain diagrams:

| Table | Purpose |
|---|---|
| `sessions` | User session payloads; `user_id` is indexed but not FK-constrained |
| `password_reset_tokens` | Password-reset tokens keyed by email |
| `cache`, `cache_locks` | Application cache and distributed locks |
| `jobs`, `job_batches`, `failed_jobs` | Queue processing and failure tracking |

