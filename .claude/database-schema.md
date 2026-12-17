# Database Schema Documentation

This document provides a comprehensive overview of the database structure for the Stripe Payment Learning Management System.

## 🔍 Quick Reference

**Core Models:**
- `Team` → Organizational unit (e.g., "Drive"). Users belong to a team via `current_team_id`
- `User` → `Instructor` or `Student` (polymorphic via `role`), belongs to `Team`
- `Instructor` → Creates `Packages`, Teaches `Lessons`, Receives `Payouts`
- `Student` → Purchases `Orders` → Contains `Lessons`
- `Order` = Student + Instructor + Package
- `ResourceFolder` → Nested folders (self-referencing) → Contains `Resource` items (videos, PDFs)
- `ResourceWatch` → Tracks which resources a user has watched (user_id + resource_id, unique)
- `StudentPickupPoint` → Pickup/drop-off locations per student (geocoded)
- `StudentChecklistItem` → Progress tracking items per student (theory test, practical test, etc.)
- `MockTestQuestion` → Theory test question bank. Pupils only get the 758 `Car` questions; Motorcycle/LGV-PCV/ADI rows are kept unused
- `MockTest` → Student test session (score, pass/fail, timestamps)
- `MockTestAnswer` → Individual answers per test (right/wrong, for category performance tracking)
- `HazardPerceptionVideo` → Hazard perception video clips with categorisation, recap flag, and optional recap video; admin-uploaded to S3
- `HazardPerceptionScoringZone` → Per-video, per-hazard scoring time blocks: one start/end block per score value (5 → 1)
- `HazardPerceptionAttempt` → Student attempt scores per video (response times, per-hazard scores); practice (no test FK) or part of a test session
- `HazardPerceptionTest` → Test-mode session: random video selection (default 14, optional topic filter) with persisted playback order, rolled-up score on completion

**Key Relationships:**
```
Team (1) → (Many) Users

User (instructor) → Instructor → Packages
                              → Orders (assigned)
                              → Lessons (teaches)
                              → Payouts (receives)

User (student) → Student → Orders → Lessons → LessonPayments
                                            → Payouts
```

**Payment Modes:**
- `upfront`: Single Stripe charge → all lessons unlocked
- `weekly`: Stripe Subscription → lessons unlock per payment

## Overview

This is a Laravel-based application for managing instructor-student relationships, lesson packages, orders, and payments integrated with Stripe. Phase 1 of the onboarding flow adds new tables and fields to support a multi-step enquiry process for learners.

## Entity Relationship Diagram (Text)

```
Teams (1) ──── (Many) Users
                       │
Users (1) ──┬── (1) Instructors ──┬── (Many) Packages
            │                     │
            │                     ├── (Many) Orders
            │                     │
            │                     ├── (Many) Lessons ────┐
            │                     │                      │
            │                     ├── (Many) Payouts     │
            │                     │                      │
            │                     ├── (Many) Calendars ──┼── (Many) CalendarItems ── (0..1) SlotOffers
            │                     │                      │
            │                     └── (Many) Contacts    │
            │                                            │
            └── (1) Students ──── (Many) Orders ──── (Many) Lessons ──┬── (1) LessonPayments
                      │                  │              │              │
                      │                  │              └──────────────┤
                      │                  │                             └── (1) Payouts
                      │                  │
                      ├── (Many) Contacts└── (1) Packages
                      │
                      └─────────────┐
                                    │
                          Instructors (Many)

Students (Many) ──── (0..1) Orders   [students.test_pass_guarantee_order_id]

Students (1) ──── (Many) StudentTests ──── (0..1) CalendarItems   [student_tests.calendar_item_id]
InstructorFinances (Many) ──── (0..1) Students / (0..1) Lessons   [instructor_finances.student_id / lesson_id, import only]
LessonDeletionRequests (Many) ──── (0..1) Lessons / Instructors / Students / Users   [lesson_id nulled when the lesson is deleted; one pending per lesson]
ImportRuns (1) ──── (Many) ImportStagedRows   [temporary, emptied after each run]
Students (1) ──── (Many) LearnerTermsAcceptances (Many) ──── (1) LearnerTermsVersions
```

---

## Key Tables & Relationships

### Core Entities

1. **teams** - Organizational teams
   - Users belong to a team via `current_team_id`
   - Has JSON `settings` column for team-specific configuration (lesson defaults, permissions, etc.)
   - Default team is "Drive" (id=1)

2. **users** - Central user table
   - Polymorphic based on `role` enum: `owner`, `instructor`, `student`
   - Has one-to-one relationship with either `instructors` or `students` table
   - Belongs to a `team` via `current_team_id` (nullable foreign key)
   - `password_change_required` (boolean, default false) — set to true when a temporary password is issued (instructor-created pupils, onboarding, admin reset); cleared when user changes password via API
   - `welcome_email_pending` (boolean, default false) — set to true when a brand-new user is created and a welcome email is pending dispatch. Two writers today: (a) web onboarding (`CreateUserAndStudentFromEnquiryAction`) — cleared atomically by `SendOrderConfirmationEmailAction`; (b) instructor creation (`InstructorService::createInstructor`, `BulkImportInstructorsAction`) — cleared by `SendInstructorWelcomeEmailAction` after the password-setup email queues successfully. Left at `true` when sending fails so admins can resend from the Instructor Show page.
   - `welcome_email_last_sent_at` (timestamp, nullable) — stamped by `SendInstructorWelcomeEmailAction` each time the instructor onboarding email queues successfully (first send and admin resends). Shown as "Last sent" next to the Resend onboarding email button. Admins can resend while the instructor hasn't signed up (`password_change_required = true`) or the send failed (`welcome_email_pending = true`); throttled to one send per instructor per 2 minutes.

2. **instructors** - Instructor profiles
   - One-to-one with `users` (via `user_id`)
   - One-to-many with `packages` (creates bespoke packages)
   - One-to-many with `orders` (assigned to student orders)
   - One-to-many with `lessons` (conducts lessons)
   - One-to-many with `payouts` (receives payments)

3. **students** - Student profiles
   - One-to-one with `users` (via `user_id`)
   - Many-to-one with `instructors` (assigned instructor - nullable)
   - One-to-many with `orders` (purchases packages)

4. **packages** - Lesson packages (platform or instructor-created)
   - Many-to-one with `instructors` (nullable - null = platform package)
   - One-to-many with `orders` (purchased by students)

5. **orders** - Student enrollments
   - Many-to-one with `students` (who purchased)
   - Many-to-one with `instructors` (who teaches)
   - Many-to-one with `packages` (what was purchased)
   - One-to-many with `lessons` (lessons in the order)

6. **lessons** - Individual lessons
   - Many-to-one with `orders` (parent order)
   - Many-to-one with `instructors` (who conducts)
   - Many-to-one with `calendar_items` (scheduled time slot; NULL while banked)
   - Many-to-one with `users` (`banked_by_user_id`, who banked it to rebook later)
   - One-to-one with `lesson_payments` (payment tracking for weekly mode)
   - One-to-one with `payouts` (instructor payout)
   - One-to-one with `reflective_logs` (student's reflective log)
   - Many-to-many with `resources` (via `lesson_resource` pivot)

7. **lesson_payments** - Payment tracking (weekly mode)
   - One-to-one with `lessons` (payment for specific lesson)

8. **payouts** - Instructor payments
   - One-to-one with `lessons` (payout for completed lesson)
   - Many-to-one with `instructors` (recipient)

9. **activity_logs** - Activity tracking (polymorphic)
   - Morphs to `instructors` or `students`
   - Tracks all significant activities with categories

10. **instructor_finances** - Instructor payments and expenses
    - Many-to-one with `instructors` (via `instructor_id`)
    - Tracks payments received and expenses incurred
    - Supports recurring entries (weekly, monthly, yearly)
    - Config-backed `category` + `payment_method` slugs; optional receipt file on private S3

11. **mileage_logs** - Instructor mileage records (business/personal)
    - Many-to-one with `instructors` (via `instructor_id`)
    - Separate ledger from `instructor_finances`; fuel expenses are NOT linked here

### Support Tables

10. **webhook_events** - Stripe webhook logging
11. **password_reset_tokens** - Laravel password resets
12. **sessions** - Laravel session storage
13. **cache** - Laravel cache
14. **jobs** - Laravel queue jobs
15. **email_templates** - Staff-editable copy for instructor and learner transactional emails (subject, greeting, body, salutation, button label). Keys, audience, and placeholders live in `App\Mail\EmailTemplateCatalog`; sending falls back to those defaults if a row is missing.

### email_templates

Owner-only CRM screen at `/email-templates`. Staff can change wording only — recipients, triggers, and action URLs stay in code.

| Column | Type | Nullable | Description |
|--------|------|----------|-------------|
| id | bigint PK | No | Auto-increment |
| key | string | No | Catalog key, e.g. `learner.welcome`. Unique. Used as the route key. |
| subject | text | No | Subject line. Supports `{{placeholders}}`. |
| greeting | text | Yes | Optional MailMessage greeting. |
| body | longtext | No | Body copy (markdown). `{{action_button}}` marks where the CTA is injected. |
| salutation | text | Yes | Optional sign-off. |
| action_text | string | Yes | Button label. The URL is supplied by the sender, not stored here. |
| created_at / updated_at | timestamp | Yes | |

**Constraints:** UNIQUE (key)
**Notes:** `SyncEmailTemplatesAction` inserts missing catalog keys and never overwrites staff edits. `RenderEmailTemplateAction` uses catalog defaults when the table or row is absent, so sending does not depend on this table being migrated yet.

**Data migrations:** Copy changes to catalog defaults do not reach rows that already exist, so they ship as data-only migrations that patch the stored `body` only where the default wording is still intact:
- `2026_09_23_150837_update_instructor_welcome_link_expiry_copy` — instructor welcome link expiry wording.
- `2026_09_24_150000_add_cost_breakdown_to_payment_email_templates` — inserts `{{cost_breakdown}}` into `learner.payment_link`, `learner.payment_due_soon` and `learner.lesson_payment_received` so learners see the lesson / booking fee / digital fee split. No schema change.
- `2026_09_29_100000_update_payment_link_template_for_pay_at_booking` — `learner.payment_link` gets `{{amount_label}}: {{total}}` ("First week" for weekly orders) and `{{pay_by_line}}` (the hold deadline) in place of "This payment link will expire after 24 hours." No schema change.
- `2026_10_14_103000_update_instructor_payment_received_email_to_lesson_fee` — `instructor.lesson_payment_received` drops the amount from the opening line and relabels "Amount: {{amount}}" as "Lesson fee: {{amount}}"; `{{amount}}` is now the lesson fee the instructor is paid (`lessons.amount_pence`), not the pupil's fee-inclusive total. No schema change.
- `2026_10_15_160000_convert_email_template_blocks_to_editable_text` — replaces code-built block placeholders (`{{intro}}`, `{{payment_block}}`, `{{first_lesson_line}}`, `{{booked_for_line}}`, `{{pay_by_line}}`, `{{amount_label}}`, `{{refund_line}}`, `{{lesson_word}}`/`{{lesson_noun}}` in cancellations, `{{lesson_time_line}}`, `{{instructor_notes_block}}`, `{{payout_line}}`, `{{notes_block}}`, `{{lesson_when}}`, `{{lessons_block}}`, `{{lessons_line}}`) with equivalent editable text built from simple placeholders and `{{#if condition}}…{{else}}…{{/if}}` sections, in every text column of every row (default or staff-edited). Also rewrites `{{lesson_time}}` (feedback request) and `{{file_size}}` (year-end archive), whose values no longer carry surrounding brackets. `down()` reverses the conversion where the converted text is still intact. No schema change.
- `2026_10_15_162422_split_email_template_cost_breakdown_into_placeholders` — replaces `{{cost_breakdown}}` (order confirmation, payment link, payment due soon, lesson payment reminder, lesson payment received) with editable lines built from `{{lesson_cost}}`, `{{booking_fee}}`, `{{digital_fee}}`, `{{guarantee_fee}}` and the `has_fees` / `guarantee_included_free` conditions, and `{{lesson_word}}` (learner + instructor bulk reschedule) with `{{#if multiple_lessons}}lessons{{else}}lesson{{/if}}`. Also fixes the learner bulk-reschedule singular grammar ("lesson has") where the default wording is intact. `down()` reverses it. No schema change.
- `2026_11_17_180000_add_lesson_details_to_booking_email_templates` — in `learner.payment_link`, `learner.order_confirmation` and `learner.cash_booking_confirmed`, the "First lesson: {{first_lesson_date}}" line becomes a **Your lessons:** list from `{{lesson_details}}` (`Order::lessonDetailsList()`: date, start time, duration, instructor and the learner's default pickup point from `student_pickup_points`, per non-cancelled lesson with a date, so banked lessons are skipped; UK date and 24-hour time; missing parts omitted), falling back to the first-lesson line when empty. Only where the default line is intact. `down()` reverses it. No schema change.

**Template syntax:** `{{placeholder}}` (case-insensitive, spaces and triple braces tolerated) and nestable `{{#if name}}…{{else}}…{{/if}}`. Unknown placeholders render blank, unknown conditions are false, unbalanced tags are dropped (`App\Mail\EmailTemplateInterpolator`). Available placeholders and conditions per template are declared in `EmailTemplateCatalog` and listed in the admin editor.

### Relationship Summary

```
Team → Has many Users (via current_team_id)

User (role=instructor) → Instructor → Creates Packages
                                   → Assigned to Orders
                                   → Conducts Lessons
                                   → Receives Payouts
                                   → Has ActivityLogs (morphMany)
                                   → Has Contacts (morphMany)
                                   → Has Notes (morphMany)

User (role=student) → Student → Purchases Orders → Contains Lessons → Has LessonPayments
                             → Assigned to Instructor                → Has Payouts
                             → Has ActivityLogs (morphMany)
                             → Has Contacts (morphMany)
                             → Has Notes (morphMany)
                             → Has StudentPickupPoints (hasMany)
                             → Has StudentChecklistItems (hasMany)

Package → Used in Orders

Order = Student + Instructor + Package → Creates Lessons

ActivityLog → Morphs to Instructor or Student
Contact → Morphs to Instructor or Student
Note → Morphs to Instructor or Student

Message → Belongs to User (sender via 'from') + Belongs to User (recipient via 'to')

ResourceFolder → Self-referencing (parent/children) → Has many Resources
                 visibility: student | instructor | both (default both)
Resource → Belongs to ResourceFolder (videos, PDFs stored on S3)
       → Many-to-many with Lessons (via lesson_resource pivot)

ReflectiveLog → Belongs to Lesson (one-to-one, unique on lesson_id)
LessonResource (pivot) → Lesson + Resource (many-to-many)
```

---

## Tables

### 0. **teams**

Organizational teams for grouping users. The default team is "Drive" (id=1). The `settings` JSON column stores team-specific configuration such as default lesson duration, permissions, and rules.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY, AUTO_INCREMENT | Unique team identifier |
| `uuid` | char(36) | NOT NULL, UNIQUE | UUID for external references |
| `name` | varchar(255) | NOT NULL | Team name (e.g., "Drive") |
| `settings` | json | NULLABLE | Team settings (lesson defaults, permissions, rules) |
| `created_at` | timestamp | - | Record creation timestamp |
| `updated_at` | timestamp | - | Record update timestamp |

**Known `settings` keys (default team id=1):**
- `default_lesson_duration_minutes` (int, seeded 60)
- `low_availability` (object, optional — admin-editable in Settings → Low Availability): `{ "weeks": 4, "min_slots_per_week": 1 }`. An active, Stripe-connected instructor is flagged as low availability when any of the next `weeks` rolling 7-day weeks has fewer than `min_slots_per_week` diary slots added: `item_type = slot` that are open (`is_available = true`) or hold a lesson, so a fully booked week is not short (`GetWeeklyAvailableSlotsAction`). Defaults apply when the key is missing (`GetLowAvailabilitySettingsAction`).

**Relationships:**
- Has many `Users` (via `users.current_team_id`)

**Seeded Data:**
- id=1: "Drive" (default team for all new registrations)

---

### 1. **users**

Core user table storing all users in the system (owners, instructors, and students).

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY, AUTO_INCREMENT | Unique user identifier |
| `name` | varchar(255) | NOT NULL | User's full name |
| `email` | varchar(255) | NOT NULL, UNIQUE | User's email address |
| `email_verified_at` | timestamp | NULLABLE | Email verification timestamp |
| `password` | varchar(255) | NOT NULL | Hashed password |
| `password_change_required` | boolean | DEFAULT false | Forces password reset on next login (set when a temp password is issued) |
| `welcome_email_pending` | boolean | DEFAULT false | True between new-user creation and the welcome email being dispatched. Cleared by `SendOrderConfirmationEmailAction` (web onboarding) or `SendInstructorWelcomeEmailAction` (instructor invite). Stays `true` if sending fails so admins can resend. |
| `welcome_email_last_sent_at` | timestamp | NULLABLE | When the instructor onboarding (password-setup) email was last queued — first send or admin resend. Set by `SendInstructorWelcomeEmailAction`. Null for users never sent one (and for sends before 2026-11-03). Added 2026-11-03. |
| `exclude_from_emails` | boolean | DEFAULT false | Never email this user. Set on users with a placeholder address (imported pupils with no real email: `no-email+<ref>@drive-plus.co.uk`, the first import's `no-email+…@just-drive.co.uk`, the legacy `example@<id>-student.com`) by the importer and `users:exclude-placeholder-emails`. The mail guard (`App\Listeners\DropMailToExcludedRecipients`, on `MessageSending`) drops every email to a flagged user or placeholder address, whatever sends it; welcome emails skip them. Added 2026-11-13. |
| `imported_at` | timestamp | NULLABLE, INDEXED | Set when the account was created by the legacy importer (Data Import page). No emails go out at import; `import:send-welcome-emails` sends the welcome email to every imported user still `welcome_email_pending = true`. |
| `role` | enum('owner', 'instructor', 'student') | DEFAULT 'student' | User role in the system |
| `owner_access` | varchar(20) | DEFAULT 'all' | Admin-area access level (`OwnerAccess` enum), only meaningful when `role = owner`. `all` = entire admin area; `restricted` = Instructors, Students, Transfer Student, Support Messages, Enquiries and own Settings only (enforced by `RestrictOwnerAccess` middleware). Managed by full-access owners on the Owner Access page (`/owners`); owners cannot change their own value. Added 2026-10-01. |
| `stripe_customer_id` | varchar(255) | NULLABLE, INDEXED | Stripe customer ID |
| `current_team_id` | bigint unsigned | NULLABLE, FK → teams.id (ON DELETE SET NULL) | Current team assignment |
| `remember_token` | varchar(100) | NULLABLE | Remember me token |
| `created_at` | timestamp | - | Record creation timestamp |
| `updated_at` | timestamp | - | Record update timestamp |

**Relationships:**
- Belongs to `Team` (via `current_team_id`)
- Has one `Instructor` profile (if role is instructor)
- Has one `Student` profile (if role is student)
- Has many `Orders` (through Student)
- Has many `PersonalAccessTokens` (Sanctum API tokens)
- Has many `AccountDeletionRequests`

**Enums:**
- Role: `owner`, `instructor`, `student`
- Owner access: `all`, `restricted`

---

### 2. **instructors**

Extended profile for users with instructor role.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY, AUTO_INCREMENT | Unique instructor identifier |
| `user_id` | bigint unsigned | FOREIGN KEY (users.id), UNIQUE, ON DELETE CASCADE | Reference to user |
| `stripe_account_id` | varchar(255) | NULLABLE, INDEXED | Stripe Connect account ID |
| `onboarding_complete` | boolean | DEFAULT false | Stripe onboarding completion status |
| `charges_enabled` | boolean | DEFAULT false | Stripe charges enabled status |
| `payouts_enabled` | boolean | DEFAULT false | Stripe payouts enabled status |
| `app_onboarding_step` | tinyint unsigned | DEFAULT 0 | Highest completed step of the mobile app onboarding slider (0 = not started, 5 = finished). NOT the Stripe flow. |
| `app_onboarding_completed_at` | timestamp | NULLABLE | When the mobile app onboarding slider was finished (step 5 completed). Null = not complete. Set server-side by `CompleteAppOnboardingStepAction`. |
| `bio` | text | NULLABLE | Instructor biography for display |
| `phone` | varchar(20) | NULLABLE | Instructor phone number |
| `pin` | varchar(10) | NULLABLE, UNIQUE | Instructor PIN code for student attachment. Auto-generated as a unique 6-digit numeric string on create (`Instructor::booted` creating hook) unless already set; existing non-archived instructors backfilled by `2026_11_04_140000_backfill_instructor_pins`. Cleared to NULL on account deletion. |
| `calendar_feed_token` | varchar(64) | NULLABLE, UNIQUE | Secret in the instructor's subscribable calendar feed URL (`GET /calendar/feed/{token}.ics`). 40 random characters, created the first time the instructor themselves views the feed URL (instructor page or `GET /api/v1/instructor/calendar-feed`, `EnsureCalendarFeedTokenAction`) or when staff press "Create calendar link" — an owner opening the instructor page does not create one; replaced by Reset (`RegenerateCalendarFeedTokenAction`), which revokes the old URL. Hidden from model serialisation. Migration `2026_11_18_160000_add_calendar_feed_token_to_instructors_table` |
| `rating` | float(3,2) | NULLABLE | Instructor rating (0.00-5.00) |
| `transmission_type` | enum('manual', 'automatic') | NOT NULL | Vehicle transmission type |
| `status` | varchar(50) | DEFAULT 'active' | Instructor status |
| `merged_into_instructor_id` | bigint unsigned | NULLABLE, FK → instructors.id, NULL ON DELETE | Set when this (retired) profile was merged into another instructor account by `MergeInstructorAccountsAction`. Added 2026-11-19 |
| `merged_by_user_id` | bigint unsigned | NULLABLE, FK → users.id, NULL ON DELETE | Owner who ran the merge (null when run from the `instructor:merge` console command) |
| `merged_at` | timestamp | NULLABLE | When the merge ran. Non-null = merged away (status is also `archived`) |
| `merged_original_email` | varchar(255) | NULLABLE | The login email this profile's user had before the merge rewrote it to `merged-instructor-{id}@deleted.invalid` |
| `pdi_status` | varchar(50) | NULLABLE | PDI certification status |
| `priority` | boolean | DEFAULT false | Priority listing flag |
| `address` | text | NULLABLE | Instructor address (street/city) |
| `meta` | json | NULLABLE | Additional metadata in JSON format |
| `postcode` | varchar(10) | NULLABLE | Instructor postcode |
| `latitude` | decimal(10,8) | NULLABLE | Instructor location latitude |
| `longitude` | decimal(11,8) | NULLABLE | Instructor location longitude |
| `business_type` | varchar(32) | NULLABLE | HMRC tax-profile business type (`sole_trader`, `partnership`, `limited_company`) |
| `vat_registered` | boolean | DEFAULT false | Instructor / business is VAT-registered |
| `vrn` | varchar(9) | NULLABLE, UNIQUE | VAT Registration Number (9 digits, unique where present) |
| `utr` | varchar(10) | NULLABLE | Unique Taxpayer Reference (10 digits) — sole trader / partnership |
| `nino` | text | NULLABLE, ENCRYPTED | National Insurance Number — encrypted at rest (PII); plaintext is 9 chars |
| `companies_house_number` | varchar(8) | NULLABLE | Companies House registration number — limited company only |
| `tax_profile_completed_at` | timestamp | NULLABLE | When the instructor first completed their HMRC tax profile |
| `mtd_itsa_status` | varchar(32) | DEFAULT 'unknown' | MTD ITSA enrolment state machine: `unknown`, `not_signed_up`, `income_source_missing`, `not_authorised`, `missing_scope`, `signed_up_voluntary`, `mandated` |
| `mtd_itsa_status_checked_at` | timestamp | NULLABLE | When `mtd_itsa_status` was last refreshed against HMRC |
| `created_at` | timestamp | - | Record creation timestamp |
| `updated_at` | timestamp | - | Record update timestamp |

**Indexes:**
- `stripe_account_id`
- Composite index on `(latitude, longitude)` named `instructors_coordinates_index`
- `pin` (unique)
- `calendar_feed_token` (unique — MySQL allows multiple NULLs)
- `vrn` (unique — MySQL allows multiple NULLs)

**Relationships:**
- Belongs to one `User`
- Has many `Packages` (bespoke packages)
- Has many `Orders`
- Has many `Lessons`
- Has many `Payouts`
- Belongs to `Instructor` as `mergedInto` (`merged_into_instructor_id`) and to `User` as `mergedBy` (`merged_by_user_id`)

**Business Logic:**
- Instructors must complete Stripe onboarding before receiving payouts
- **Account merge** (admin *Merge Instructors* page `/instructor-merges`, full-access owners only, or `php artisan instructor:merge`): `MergeInstructorAccountsAction` re-points every row the old profile/login owns onto the kept one in one transaction — `students`, `orders` + `lessons` (except orders with a paid-out lesson, which stay with their `payouts`), `packages`, `calendars`/`calendar_items` (old empty availability removed, shared days merged), `slot_offers`, `locations` (sectors the kept account already covers are dropped, their `import_mappings` re-pointed), `vehicles`, `instructor_finances`, `mileage_logs`, `student_tests`, `student_progress` (mapped onto the kept tracker; old `progress_categories` dropped), morphs (`activity_logs`, `contacts`, `notes`), `import_mappings` (entity `instructor`) and the login's user-id columns (`messages.from/to`, `notes.user_id`, `orders.booked_by_user_id`, `lessons.banked_by_user_id`, `lessons.cancelled_by_user_id`, `lesson_payments.alternative_payment_confirmed_by`, `support_ticket_archives`, `resource_watches`). No amount, Stripe id or payment status changes. The old profile is then archived with the `merged_*` columns set and its login locked (email rewritten, password randomised, tokens/sessions/push token removed). `GetInstructorMergeChecksAction` blocks merges whose old profile has a Stripe Connect account, HMRC data, year-end archives, unmappable progress, unsigned lessons tied to a paid-out order (checked even with `--leave-stripe`), a pending deletion, or is a `booking.instructor_ids` target, and merges where either side is archived or already merged. The checks run again inside the merge transaction after both instructor rows and both user rows are locked (id order) and reloaded; any blocker, or a warning set that differs from the one the owner acknowledged (`acknowledged_warnings_token`, a hash of the warning keys returned by preview), rolls the merge back.
- Can create bespoke packages for their students
- `app_onboarding_*` columns track the 5-step mobile app onboarding slider (progress only — the slides save data via existing endpoints). Distinct from Stripe `onboarding_complete`. No backfill: instructors existing before this feature start at step 0.

---

### 3. **students**

Extended profile for users with student role.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY, AUTO_INCREMENT | Unique student identifier |
| `user_id` | bigint unsigned | FOREIGN KEY (users.id), UNIQUE, ON DELETE CASCADE | Reference to user |
| `instructor_id` | bigint unsigned | FOREIGN KEY (instructors.id), NULLABLE, ON DELETE SET NULL, INDEXED | Assigned instructor |
| `first_name` | varchar(255) | NULLABLE | Learner's first name |
| `surname` | varchar(255) | NULLABLE | Learner's surname |
| `email` | varchar(255) | NULLABLE | Learner's email |
| `phone` | varchar(50) | NULLABLE | Learner's phone |
| `date_of_birth` | date | NULLABLE | Learner's date of birth. Optional; edited by staff on the web pupil profile (`PUT /students/{student}`) or by the pupil / their instructor in the app (`PUT /api/v1/students/{student}`). Pupils have no address column — their address is the default pickup point (`student_pickup_points.is_default`) |
| `contact_first_name` | varchar(255) | NULLABLE | Booker's first name (if different) |
| `contact_surname` | varchar(255) | NULLABLE | Booker's surname |
| `contact_email` | varchar(255) | NULLABLE | Booker's email |
| `contact_phone` | varchar(50) | NULLABLE | Booker's phone |
| `terms_accepted` | boolean | DEFAULT false | Learner accepted terms |
| `allow_communications` | boolean | DEFAULT false | Learner marketing consent |
| `contact_terms` | boolean | NULLABLE | Booker accepted terms |
| `contact_communications` | boolean | NULLABLE | Booker marketing consent |
| `owns_account` | boolean | DEFAULT true | Learner owns this account |
| `cash_payments_enabled` | boolean | DEFAULT false | Shown as **"Alternative payment method"** in the CRM. Owner has turned on alternative (e.g. cash) payments for this pupil. Also lets instructors confirm bookings / sign off unpaid weekly lessons as paid by an alternative method (`App\Support\AlternativePayments`), and stops the automatic release of staff/instructor weekly bookings. Off by default, including for pupils created by the importer. Only a full-access owner can change it (`PATCH /students/{student}/cash-payments`, `SetStudentCashPaymentsAction`), for any pupil — imported or not. Required (with a full-access owner booking) by `CashBookings::allowedFor` |
| `status` | varchar(50) | DEFAULT 'active' | Student status (active, inactive, on_hold, passed, failed, completed) |
| `inactive_reason` | text | NULLABLE | Reason for status change (e.g., why student was made inactive) |
| `test_pass_guarantee_at` | timestamp | NULLABLE | When the student got Pass Your Test Guarantee (free or paid). NULL = no guarantee. Set by `GrantTestPassGuaranteeAction` only after the covering payment is confirmed. Drives the "Pass Your Test Guarantee" badge in the admin pupil views. |
| `test_pass_guarantee_order_id` | bigint unsigned | FOREIGN KEY (orders.id), NULLABLE, ON DELETE SET NULL | Booking-form order that gave the guarantee |
| `app_last_active_at` | timestamp | NULLABLE | Last time the student made an authenticated mobile-app API request. NULL means they have never used the app. Drives the "App" / has_app indicator on the instructor pupils view. Stamped (throttled to every 15 min) by the `ResolveApiProfile` middleware. |
| `created_at` | timestamp | - | Record creation timestamp |
| `updated_at` | timestamp | - | Record update timestamp |
| `deleted_at` | timestamp | NULLABLE | Soft-delete timestamp. Staff "delete learner" sets this so the profile disappears from listings. The row is kept because `orders.student_id` cascades on hard delete and would wipe lessons, invoices, and payouts. |

**Indexes:**
- `instructor_id`

**Relationships:**
- Belongs to one `User`
- Belongs to one `Instructor` (optional - assigned instructor)
- Has many `Orders`
- Belongs to one `Order` via `test_pass_guarantee_order_id` (optional - `testPassGuaranteeOrder`)
- Has many `StudentPickupPoints`
- Has many `StudentChecklistItems`

**Status Values:**
- `active` (default), `inactive`, `on_hold`, `passed`, `failed`, `completed`

**Business Logic:**
- Students can be assigned to a specific instructor
- A learner is added to an instructor's contact list (`students.instructor_id`) only after a booking's first payment is confirmed (`AssignStudentOnPaidBookingAction`). Website checkout creates the student and the unpaid hold without setting `instructor_id`. An existing assignment is left unchanged until that payment. Instructor-created pupils, admin assignment, and PIN attach still assign immediately.
- Students inherit instructor assignments from their orders once those orders are paid
- Status change to `inactive` should include a reason in `inactive_reason`
- Removing a student from an instructor sets `instructor_id = null` (soft-remove). This does **not** delete the profile.
- Staff delete (`DELETE /students/{student}`, owners or the assigned instructor) soft-deletes the student (`deleted_at`), detaches `instructor_id`, sets `status = inactive` / `inactive_reason = Profile deleted by staff`, removes the profile picture, and locks the linked `users` row (tokens revoked, sessions cleared, password randomised, email rewritten to `deleted-student-{student_id}@deleted.invalid`). Historical `belongsTo` student relations use `withTrashed()` so invoices and lessons still resolve. This is separate from user-requested GDPR deletion (`ProcessAccountDeletionAction`), which anonymises PII in place without setting `deleted_at`.

---

### 4. **packages**

Lesson packages (both platform defaults and instructor bespoke packages).

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY, AUTO_INCREMENT | Unique package identifier |
| `instructor_id` | bigint unsigned | FOREIGN KEY (instructors.id), NULLABLE, ON DELETE CASCADE | Instructor who created this bespoke package (null for platform packages) |
| `name` | varchar(255) | NOT NULL | Package name |
| `total_price_pence` | integer | NOT NULL | Total package price in pence |
| `lessons_count` | integer | NOT NULL | Number of lessons included |
| `promoted` | boolean | DEFAULT false | Onboarding step 3: shown first with a "Top Choice" ribbon. Set on the Drive 10 hour package by data migration `2026_12_17_111057`; no CRM UI to change it |
| `lesson_price_pence` | integer | NOT NULL | Price per lesson in pence (auto-calculated) |
| `stripe_product_id` | varchar(255) | NULLABLE | Stripe product ID |
| `stripe_price_id` | varchar(255) | NULLABLE | Stripe price ID |
| `active` | boolean | DEFAULT true | Whether package is available for new bookings. Instructors hide packages from the CRM admin (Details → Packages) by setting this to false. The row is kept so `orders.package_id` and `slot_offers.package_id` stay valid. Mobile and booking UIs only list `active = true`. Do not hard-delete packages: `orders.package_id` is `ON DELETE RESTRICT` (since 2026-11-11) and `DeletePackageAction` refuses a package with orders; `slot_offers.package_id` still cascades. |
| `is_one_off` | boolean | DEFAULT false | True for reusable short-notice "One-Off Package" rows created from Offer Slot |
| `visible_to_pupils` | boolean | DEFAULT true, NOT NULL | Whether pupils can choose this package. `true` (the default, including every existing row) lists it in pupil package pickers. `false` keeps it private: hidden from website onboarding (unless staff are booking on a pupil's behalf), hidden from `GET /api/v1/student/packages`, and rejected when a pupil tries to book or price it. Instructors and admins still see it and can book it for a pupil. |
| `created_at` | timestamp | - | Record creation timestamp |
| `updated_at` | timestamp | - | Record update timestamp |

**Indexes:**
- Composite index on `(active, instructor_id)`

**Relationships:**
- Belongs to one `Instructor` (nullable - if null, it's a platform package)
- Has many `Orders`

**Business Logic:**
- Platform packages have `instructor_id` = NULL
- Bespoke packages are created by instructors for specific students
- `lesson_price_pence` is automatically calculated on save: `total_price_pence / lessons_count`
- Prices are stored in pence (GBP smallest unit)
- `is_one_off` packages are 1-lesson instructor packages created when offering a slot at a custom price. The same instructor + price combination is reused on later offers.
- `visible_to_pupils` defaults to true so existing packages stay on pupil lists. Set it false for a private price (for example friends and family). Private packages stay on instructor and admin package screens and can still be used when staff book on a pupil's behalf. Pupils cannot select them during onboarding or checkout, and the student package API omits them.
- Admin delete (`DELETE /packages/{package}` → `DeletePackageAction`) only works on a package with no orders; otherwise 422 "can't be deleted because it has N bookings". The DB FK `orders.package_id` RESTRICT backs this up.
- Instructor-created packages are hidden, not deleted: `DELETE /instructors/{id}/packages/{package}` sets `active = false`. `PATCH .../restore` sets `active = true`. Lessons and `lesson_payments` have no `package_id` — they belong to orders, which snapshot package name and prices.

---

### 5. **orders**

Student enrollments/purchases of lesson packages.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY, AUTO_INCREMENT | Unique order identifier |
| `student_id` | bigint unsigned | FOREIGN KEY (students.id), ON DELETE CASCADE | Student who made the order |
| `instructor_id` | bigint unsigned | FOREIGN KEY (instructors.id), NULLABLE, ON DELETE CASCADE | Assigned instructor |
| `package_id` | bigint unsigned | FOREIGN KEY (packages.id), ON DELETE RESTRICT | Purchased package (template reference). Was CASCADE until 2026-11-11, when deleting platform package 55 wiped 253 orders with their lessons, payments and payouts; a package with orders can no longer be deleted. |
| `package_name` | varchar(255) | NULLABLE | Snapshot: package name at time of order |
| `package_total_price_pence` | integer | NULLABLE | Snapshot: total price in pence at time of order |
| `package_lesson_price_pence` | integer | NULLABLE | Snapshot: per-lesson price in pence at time of order |
| `package_lessons_count` | integer | NULLABLE | Snapshot: number of lessons at time of order |
| `booking_fee_pence` | integer unsigned | DEFAULT 0 | Booking fee in pence (e.g., £19.99 = 1999) |
| `digital_fee_pence` | integer unsigned | DEFAULT 0 | Total digital fee in pence (£3.99 × lessons) |
| `total_price_pence` | integer unsigned | NULLABLE | Total charge amount in pence (package + booking fee + digital fees - discounts + paid `test_pass_guarantee_pence`). Sent to Stripe. |
| `includes_test_pass_guarantee` | boolean | DEFAULT false | Order includes Pass Your Test Guarantee (free or paid). Booking form only. |
| `test_pass_guarantee_pence` | integer unsigned | DEFAULT 0 | Amount charged for the guarantee add-on. 0 when not included or when it was free (10+ booked hours paid in full). Included in `total_price_pence`. |
| `payment_mode` | enum('upfront', 'weekly') | DEFAULT 'upfront' | Payment method chosen |
| `total_price_pence` | integer unsigned | NULLABLE | Total charge amount in pence (package + booking fee + digital fees - discounts). Sent to Stripe. |
| `payment_mode` | enum('upfront', 'weekly', 'imported', 'cash') | DEFAULT 'upfront' | Payment method chosen. `imported` = lessons brought in from another system by the legacy importer — settled outside the platform, no Stripe IDs, no lesson_payments, never paid out. `cash` = pupil (with cash payments turned on) pays the instructor in cash at each lesson (migration `2026_10_17_163438_add_cash_to_orders_payment_mode`) — see Business Logic. |
| `status` | enum('pending', 'active', 'completed', 'cancelled', 'expired') | DEFAULT 'pending' | Order status. `cancelled` = cancelled by instructor/admin (lessons kept as `cancelled`). `expired` = unpaid booking released when its hold ran out (lessons deleted). `Order::isExpired()`, `Order::isClosed()` (cancelled or expired). |
| `stripe_payment_intent_id` | varchar(255) | NULLABLE | Stripe Payment Intent ID (for upfront payments) |
| `stripe_charge_id` | varchar(255) | NULLABLE | Stripe Charge ID that funded this upfront order (the PaymentIntent's `latest_charge`). Persisted at payment time (`checkout.session.completed` / `payment_intent.succeeded` webhooks) so per-lesson payout Transfers can cite it as `source_transaction`, letting Stripe draw against that specific charge instead of the general available balance. Nullable for legacy orders created before this column existed. |
| `stripe_subscription_id` | varchar(255) | NULLABLE | Stripe Subscription ID (for weekly payments) |
| `stripe_checkout_session_id` | varchar(255) | NULLABLE | Stripe Checkout Session ID. For weekly orders, the session that takes the first week's payment. |
| `payment_hold_expires_at` | timestamp | NULLABLE | When an unpaid (`pending`) booking is released if its first payment hasn't been made. Set at booking: +10 min (learner via booking form or app; on the booking form this is when they press Pay at step 6, as step 4 only remembers the chosen slot and no longer drafts diary items), UK midnight (bookings team) or 48h before the first lesson (instructor/admin diary). Emailed-link holds are never less than 15 minutes. Not extended by a resend. `null` for legacy/imported orders. Rules in `App\Support\BookingPayments` / `config/booking_payments.php`. |
| `invoice_sent_at` | timestamp | NULLABLE, INDEX | When the bookings team's payment-link email was first sent for a staff booking. Set once by `OrderService::sendPaymentLink` (staff sends only); resends don't change it. Backfilled from `created_at` for existing staff bookings. |
| `purchase_tracked_at` | timestamp | NULLABLE | When the success page (onboarding complete or payment-link success) first pushed this order's GTM `purchase` dataLayer event. Claimed atomically by `ClaimPurchaseEventAction` so the conversion fires once per order. Backfilled from `updated_at` for orders already active/completed when the column was added. |
| `booked_by_user_id` | bigint unsigned | FOREIGN KEY (users.id), NULLABLE, ON DELETE SET NULL | Bookings-team user who booked this order on the student's behalf ("Book lessons for a student" form). Copied from the enquiry's `data.staff_booking.user_id` by `CreateOrderFromEnquiryAction`. `null` = booked by the learner, app or instructor. `Order::isStaffBooking()`. |
| `source` | varchar(32) | NULLABLE | Where the order was booked from (`App\Enums\OrderSource`): `website` (learner booking form), `bookings_team` (staff "Book lessons for a student"), `crm` (web CRM, `PupilController::storeOrder`), `learner_app` / `instructor_app` (`POST /api/v1/students/{student}/orders`, by the caller's role; short-notice slot offers accepted in the app are `learner_app`), `imported` (legacy importer). Set at creation by `CreateOrderFromEnquiryAction`, `OrderService::bookLessons` and `ResolveImportedOrderAction`. Backfilled for `imported`, `bookings_team` and `website` (enquiry step 6 `order_id`); other legacy orders are `null`, shown as "Instructor / App". |
| `created_at` | timestamp | - | Record creation timestamp |
| `updated_at` | timestamp | - | Record update timestamp |

**Indexes:**
- Composite index on `(student_id, status)`
- Composite index on `(instructor_id, status)`
- Composite index on `(status, payment_hold_expires_at)` (used by `orders:release-expired-holds`)
- Index on `created_at` ("Lessons booked" → All bookings date filter)

**Relationships:**
- Belongs to one `Student`
- Belongs to one `Instructor`
- Belongs to one `Package` (template reference — pricing should be read from snapshot columns)
- Belongs to one `User` as `bookedBy` (nullable — bookings-team user for staff bookings)
- Has many `Lessons`
- Has many `LessonPayments` (through Lessons)

**Enums:**
- Payment Mode: `upfront`, `weekly`, `imported`, `cash`
- Status: `pending`, `active`, `completed`, `cancelled`, `expired`
- Source: `website`, `bookings_team`, `crm`, `learner_app`, `instructor_app`, `imported` (nullable for legacy orders)

**Business Logic:**
- **Pay at booking:** every order is created `pending` with `draft` lessons and `draft` calendar items. Nothing is confirmed (no confirmation/welcome email) until the first payment lands.
- Upfront payment: the full amount via Stripe Checkout. On payment, the order becomes `active` and all its calendar items `booked`.
- Weekly payment: the first week (plus a paid guarantee) via Stripe Checkout, which marks the first `lesson_payments` row `paid`. On payment, the order becomes `active`, that week's item becomes `booked` and the rest `reserved`. Later weeks are invoiced by email when the previous lesson is signed off, due 48h before the lesson.
- **Release:** `orders:release-expired-holds` (every minute) expires the Stripe session, then deletes the lessons (lesson_payments cascade), returns the slots to availability and marks the order `expired`. A payment landing on a closed (`cancelled`/`expired`) order alerts Head Office to refund it. The order is kept if Stripe reports the session already paid. The midnight `calendar:cleanup-drafts` skips items belonging to pending orders with a hold.
- **Pass Your Test Guarantee (booking form only):** free when booked hours (lessons × slot length from step 4) ≥ `config('test_pass_guarantee.free_minimum_hours')` (10) and `payment_mode = upfront`. Otherwise the learner can opt in on the payment step (step 6) for `config('test_pass_guarantee.price')` (£50). Upfront: charged as a separate Stripe Checkout line item. Weekly: added in full to the first `lesson_payments` row (see `lesson_payments.test_pass_guarantee_pence`); the rest of the total is spread evenly as usual. Rules live in `App\Support\TestPassGuarantee`.
- **Imported orders** (`payment_mode = imported`): one per imported student, on a hidden (`active = false`) per-instructor "Imported lessons" package with £0 totals. Lessons on them report `payment_status = paid` / `is_paid = true` so they can be signed off in the app and CRM. `SignOffLessonAction` skips the Stripe onboarding + payment guards and creates **no Payout**; `LessonSignOffService` also skips the student feedback email, next-invoice and resource recommendations. `Order::isImported()`, `Order::isPrepaid()` (confirmed upfront, imported or cash).
- **Cash orders** (`payment_mode = cash`): only for pupils with `students.cash_payments_enabled = true` (imported or not), only booked by a full-access owner from the CRM pupil page (`App\Support\CashBookings::allowedFor`, enforced in `StoreOrderRequest` and `OrderService::bookLessons`). `booking_fee_pence = 0`, `digital_fee_pence = 0`, `total_price_pence = package_total_price_pence`, no guarantee. Confirmed on booking by `ConfirmCashOrderAction`: `active` straight away, `payment_hold_expires_at = null`, all calendar items `booked`, lessons `pending`. **No `lesson_payments` rows at booking** — `RecordCashLessonPaymentAction` creates one `paid` row per lesson at sign-off (amount = lesson price). So reminders, invoices and the invoice-due report never see cash lessons, and cancelling one is the "unpaid" outcome. `SignOffLessonAction` skips the Stripe onboarding + payment guards and creates **no Payout**; unlike imported, the feedback email and recommendations still run. `Order::isCash()`.
- **Alternative payment method** (`students.cash_payments_enabled = true`, weekly orders only — `App\Support\AlternativePayments`, `AlternativePaymentService`): bookings stay normal card bookings. While a weekly order is `pending`, the pupil's instructor (or staff on the web) can confirm the pupil pays by an alternative method: the Checkout session is closed (refused if paid / can't close), then `ConfirmAlternativePaymentBookingAction` makes the order `active`, lessons `pending`, diary items `reserved` (none are paid yet) and sets the first lesson payment's `alternative_payment_confirmed_*`. No confirmation email, guarantee or Bird "payment taken". At sign-off an unpaid lesson needs `alternative_payment_confirmed = true`: any open invoice is voided (if Stripe says it is paid, the payment is recorded paid by card and the sign-off pays out as normal), then `RecordAlternativeLessonPaymentAction` records it paid (`payment_method = alternative`, lesson price). `SignOffLessonAction` skips the Stripe onboarding guard and creates **no Payout** for it. `orders:release-expired-holds` skips pending weekly orders of these pupils unless the learner booked them (`source` website / learner_app), so the hold stays set (draft cleanup still skips them). Turning the flag off puts them back in the normal flow: `SetStudentCashPaymentsAction` also clears `alternative_payment_confirmed_*` on the pupil's still-`due` lesson payments, so they are invoiced and chased again (paid rows keep theirs).
- **Staff bookings:** orders with `booked_by_user_id` set are listed on the admin "Lessons booked" page (`ListStaffBookedLessonsAction`) so unpaid ones can be chased.
- **All bookings:** the "Lessons booked" page's All bookings tab (`ListAllBookedLessonsAction`) lists every non-imported order by `created_at`, with its `source`.
- **Price snapshot:** `package_name`, `package_total_price_pence`, `package_lesson_price_pence`, and `package_lessons_count` are copied from the package at order creation time. Always use these snapshot columns for pricing/display — never read live from `packages` table via the `package` relationship for pricing data.

---

### 6. **lessons**

Individual lessons within an order. Each lesson represents a scheduled session with date, time, and calendar slot information.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY, AUTO_INCREMENT | Unique lesson identifier |
| `order_id` | bigint unsigned | FOREIGN KEY (orders.id), ON DELETE CASCADE | Parent order |
| `instructor_id` | bigint unsigned | FOREIGN KEY (instructors.id), NULLABLE, ON DELETE CASCADE | Assigned instructor |
| `amount_pence` | integer | NOT NULL | Lesson price in pence |
| `date` | date | NULLABLE | Scheduled lesson date |
| `start_time` | time | NULLABLE | Scheduled start time |
| `end_time` | time | NULLABLE | Scheduled end time |
| `calendar_item_id` | bigint unsigned | FOREIGN KEY (calendar_items.id), NULLABLE, ON DELETE SET NULL | Associated calendar slot |
| `is_practical_test` | boolean | NOT NULL, DEFAULT false | **Paid driving test** (`OrderService::bookPracticalTest`): the lesson of a 1-lesson pay-in-full order sitting on a `calendar_items.item_type = practical_test` entry. Date/times are the test appointment (not the full prep→buffer block). Shown as "Driving test" on lesson lists; can't be banked. Migration `2026_11_11_160153_add_is_practical_test_to_lessons_table` |
| `completed_at` | datetime | NULLABLE | When lesson was completed |
| `summary` | text | NULLABLE | Instructor's summary of the lesson (written at sign-off, used for AI resource matching). Shown to the pupil once signed off, unless `summary_from_import` |
| `summary_from_import` | boolean | NOT NULL, DEFAULT false | `summary` is still the note the importer brought over from the old system's diary (`ImportDiaryItemAction`, `FillImportedLessonSummaryAction`). Cleared by `SaveLessonSummaryAction` (sign-off). Hides the note from the pupil (`is_imported` on lesson detail). Added 2026-11-12; backfilled for importer-created lessons with a summary and no sign-off activity log |
| `cancellation_reason` | text | NULLABLE | Free-text details the canceller added (required when the reason is `other`). Retained for history. Before 2026-10-19 this held the whole free-text reason |
| `cancellation_reason_code` | varchar(50) | NULLABLE | Structured cancellation reason, cast to `App\Enums\LessonCancellationReason` (`pupil_request`, `pupil_unwell`, `pupil_no_show`, `pupil_stopped_lessons`, `instructor_unavailable`, `instructor_unwell`, `vehicle_problem`, `weather`, `other`, and system-only `banked_expired`). Each reason maps to who cancelled (pupil / instructor / other). NULL for lessons cancelled before 2026-10-19 |
| `cancelled_at` | timestamp | NULLABLE | When the lesson was cancelled |
| `cancelled_by_user_id` | bigint | NULLABLE, FK → users.id (nullOnDelete) | Owner who **deleted** a signed-off or past lesson that never took place (`CancelBookingAction::deleteSignedOffLesson`, `Lesson::cancelledBy()`). NULL for every other cancellation. Migration `2026_11_18_201937_add_cancelled_by_user_id_to_lessons_table` |
| `provisional_at` | timestamp | NULLABLE, INDEX | Set when the lesson was booked as a **later week of a package** onto a time that already clashed with something in the instructor's diary (another lesson or hold, blocked-out time, a practical test). The lesson is booked anyway as its own diary item, stacked next to what it clashes with, and the DRIVE bookings team rearranges it with the pupil. Cleared when the lesson is moved, cancelled or marked confirmed from the Clashes report. NULL = not provisional |
| `banked_at` | timestamp | NULLABLE, INDEX | Set when the lesson is **banked** ("Rebook later (keep in package)"): taken out of the diary without being cancelled, so the pupil keeps it in their booking at the price they paid. While set (and `status = pending`) `date`, `start_time`, `end_time` and `calendar_item_id` are NULL. Cleared when the lesson is rebooked. Migration `2026_10_27_115423_add_banked_columns_to_lessons_table` |
| `banked_reason` | varchar(1100) | NULLABLE | Reason label plus any details given when banking (`LessonCancellationReason::describe`). Cleared on rebook |
| `banked_by_user_id` | bigint unsigned | FOREIGN KEY (users.id), NULLABLE, ON DELETE SET NULL | Who banked it. Cleared on rebook |
| `mileage` | unsigned integer | NULLABLE | Miles driven during this lesson |
| `student_lesson_number` | unsigned integer | NOT NULL, INDEX | Per-student running lesson number — starts at 1 for each student and increments across all their orders. Used as the user-facing lesson reference for support queries. Stable for life (cancelled / cleaned drafts keep their number; gaps are allowed). |
| `status` | enum('draft', 'pending', 'completed', 'cancelled') | DEFAULT 'pending' | Lesson status |
| `created_at` | timestamp | - | Record creation timestamp |
| `updated_at` | timestamp | - | Record update timestamp |

**Indexes:**
- Composite index on `(order_id, status)`
- Index on `instructor_id`
- Index on `calendar_item_id`
- Index on `student_lesson_number`
- Index on `provisional_at`
- Index on `banked_at`

**Relationships:**
- Belongs to one `Order`
- Belongs to one `Instructor`
- Belongs to one `User` as `bankedBy` (nullable — who banked it)
- Belongs to one `CalendarItem` (optional - links to specific calendar slot)
- Has one `LessonPayment`
- Has one `Payout`
- Has many `InstructorFinance` (`instructorFinances()`, via `instructor_finances.lesson_id`)
- Has many `LessonDeletionRequest` (`deletionRequests()`); has one pending (`pendingDeletionRequest()`)

**Enums:**
- Status: `draft`, `pending`, `completed`, `cancelled`

**Business Logic:**
- Created as `draft` for upfront orders (pre-payment) or `pending` for weekly orders
- Transitions from `draft` → `pending` when Stripe confirms payment (via ConfirmCalendarItemsAction)
- Draft lessons are filtered out of all API responses and cleaned up by the nightly `calendar:cleanup-drafts` command
- Number of lessons matches the package's `lessons_count`
- Scheduling information (date, start_time, end_time) can be set when booking lesson
- Links to calendar_item for slot availability tracking
- Instructor gets paid after lesson is completed
- **Paid driving tests** (`is_practical_test = true`): the instructor prices the test with one of their active 1-lesson packages or a one-off price (private One-Off Package). The order is `upfront`, `package_name = 'Driving test'`, held like any instructor booking and paid by payment link. The `practical_test` calendar item goes `draft` → `booked` on payment; if the hold expires (`ReleaseDraftCalendarItemsAction`) or the lesson is cancelled (`ReopenCancelledLessonSlotAction`) it goes back to a plain unpaid test (`status = NULL`, `is_available = false`), never to availability. The test pass guarantee is never added. Takes a `student_lesson_number` like any lesson
- A booking (draft/reserved/booked lesson) can be cancelled from the instructor schedule: `status` → `cancelled`, `cancellation_reason` + `cancelled_at` set, and `calendar_item_id` nulled so the lesson is retained for history while its calendar slot goes back to open availability (`is_available = true`, `status = NULL`) for re-booking. `cancellation_reason_code` + `cancellation_reason` (details) are set from the reason picked. Cancelling **never** creates a `Payout`: every paid cancelled lesson is emailed to Head Office for review (reason, who cancelled, hours' notice, late flag when under `booking_payments.late_cancellation_hours`), who refund the pupil or pay the instructor by hand. Each cancelled lesson adds an instructor `notes` row starting `Cancelled/Refund review` or `Cancelled/Unpaid` (older notes may say `Cancelled/Refunded` or `Cancelled/Paid`). Cancellation never touches `completed` lessons or lessons with a `Payout`. **Owner delete** (`POST /students/{student}/lessons/{lesson}/delete-signed-off`, `EnsureOwner`, `CancelBookingAction::deleteSignedOffLesson`): a `completed` or started `pending` lesson that never took place is cancelled as above (with `cancelled_by_user_id` set), its diary item deleted (not reopened), no pupil email, and an order with other signed-off lessons is marked `completed` instead of cancelled. **Refused** when Stripe money is tied to the lesson: any `Payout` (pending/paid/failed), or a card `lesson_payments` row that is `paid`/`refunded` (or an upfront order with no payment row). Cash, imported and alternative-method lessons are allowed
- `summary` is written by the instructor at sign-off time; used by AI (AWS Bedrock Nova) to match against resource tags and recommend relevant videos/PDFs to the student
- `mileage` is recorded by the instructor after the lesson is completed, via the schedule view
- **Provisional lessons** (`provisional_at` set): `FlagProvisionalLessonsAction` flags a new booking's lessons whose diary item overlaps a blocker (`CalendarItem::blocksBooking()`) straight after the lessons are created (`CreateOrderFromApiAction`, `CreateOrderFromEnquiryAction`). Only the later booking is flagged; what it clashes with is never changed. `Lesson::isProvisional()` / `scopeProvisional()` only count open (`draft` / `pending`) lessons still in the diary. Moving the lesson (`UpdateCalendarItemAction`, single or with future lessons) clears it. Cancelling clears it and **deletes** the lesson's diary item (and travel block) when the booking created it (`created_by_hold = true`) instead of reopening it as availability. `ConfirmProvisionalLessonAction` (Clashes report "Mark confirmed") clears it. No status or payment change
- **Banked lessons** ("Rebook later (keep in package)", `BankLessonsAction`, `Lesson::isBanked()` / `scopeBanked()` / `canBeBanked()`): only an open (`pending`) lesson on an **active** order with no payout can be banked (this lesson, or this + later lessons in the order). Any open Stripe invoice is voided first (one found paid is recorded paid); then `date`/times/`calendar_item_id`/`provisional_at` are nulled, `banked_*` set, the slot reopened (or deleted when it was a provisional hold), and every `due` lesson payment gets `stripe_invoice_id`, `invoice_cancelled_at` and `due_date` cleared. `status`, `amount_pence` and paid payments are untouched. With no date the lesson is never invoiced, reminded or overdue-voided (all those queries need `lessons.date`), `hasStarted()` is false and every sign-off path refuses it. It keeps the order open (not completed / cancelled), is numbered after dated lessons, moves with the pupil on a transfer and is listed on the Banked lessons report. **Expiry:** `Lesson::bankedExpiresAt()` = `banked_at` + `booking_payments.banked_lesson_expiry_months` (12); the daily `lessons:expire-banked` command cancels expired ones via `CancelBookingAction::cancelBankedLesson` with reason `banked_expired` (system-only, excluded from `LessonCancellationReason::options()`) and no actor, so paid ones go to Head Office to refund. `RebookBankedLessonAction` puts it back: slot via `CreateDraftCalendarItemsAction` (clash-checked), marked `booked` (or `reserved` for an unpaid weekly lesson), overlapped empty availability consumed, `banked_*` cleared, weekly `due_date` recalculated. `CancelBookingAction::cancelBankedLesson` cancels one outright (normal cancel outcome)
- `student_lesson_number` is assigned at lesson creation time inside the order's transaction. Computed as `MAX(student_lesson_number) + 1` over the student's existing lessons (across all orders), with `lockForUpdate()` on the existing rows to serialise concurrent same-student order creations. Numbers are immutable after assignment — a cancelled or cleaned-up draft lesson keeps its number, so gaps in the sequence are expected and intentional

---

### 7. **lesson_payments**

Tracks payment status for individual lessons (used in weekly payment mode). Cash orders also get one row
per lesson, created `paid` at sign-off by `RecordCashLessonPaymentAction` (no Stripe IDs, `amount_pence` = the
lesson price). A cash order never has a `due` row.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY, AUTO_INCREMENT | Unique payment identifier |
| `lesson_id` | bigint unsigned | FOREIGN KEY (lessons.id), ON DELETE CASCADE | Associated lesson |
| `amount_pence` | integer | NOT NULL | Payment amount in pence |
| `test_pass_guarantee_pence` | integer unsigned | DEFAULT 0 | Portion of `amount_pence` that pays for Pass Your Test Guarantee. Only ever set on the first weekly payment of a booking-form order that opted in. Itemised separately on the Stripe invoice; when this payment's `invoice.paid` webhook lands the student is flagged. |
| `status` | enum('due', 'paid', 'refunded') | DEFAULT 'due' | Payment status |
| `payment_method` | varchar(20) | NULLABLE | `App\Enums\LessonPaymentMethod`. `null` = card (Stripe) or a row written before this column existed (not backfilled). `alternative` = the instructor confirmed at sign-off that the pupil paid outside Stripe (e.g. cash); no payout. Migration `2026_10_20_145537_add_alternative_payment_to_lesson_payments_table` |
| `alternative_payment_confirmed_at` | timestamp | NULLABLE | When an instructor (or staff) confirmed this lesson is paid by an alternative method and accepted the risk. Set when a booking is confirmed by alternative payment (first lesson) and at an alternative sign-off. A `due` row with this set is never invoiced (`SendLessonInvoices`, `OrderService::sendNextDueInvoice`) or sent a 48h payment reminder |
| `alternative_payment_confirmed_by` | bigint unsigned | NULLABLE, FOREIGN KEY (users.id), ON DELETE SET NULL | Who confirmed it |
| `due_date` | date | NULLABLE | When payment is due (`BookingPayments::weeklyPaymentDueDate`, 48 hours before the lesson). Recalculated when the lesson is moved, while the row is still `due` and not yet invoiced (`UpdateCalendarItemAction`), so a lesson moved earlier is picked up by `lessons:send-invoices` in time |
| `paid_at` | datetime | NULLABLE | When payment was received |
| `stripe_invoice_id` | varchar(255) | NULLABLE | Stripe Invoice ID |
| `invoice_cancelled_at` | timestamp | NULLABLE | When `lessons:cancel-overdue-invoices` voided this lesson's Stripe invoice because it was still `due` a week after the lesson date (`booking_payments.overdue_invoice_cancel_days`, default 7). Failsafe for lessons that didn't go ahead but were never cancelled; the lesson itself is not changed. `stripe_invoice_id` is kept (it points at the void invoice), the row stays `due`, staff can't resend it. Moving the lesson (`UpdateCalendarItemAction`) clears this and `stripe_invoice_id` so it is invoiced afresh. Migration `2026_10_22_193435_add_invoice_cancelled_at_to_lesson_payments_table` |
| `stripe_charge_id` | varchar(255) | NULLABLE | Stripe Charge ID that funded this weekly lesson payment (the Invoice's `charge`, falling back to its payment intent's `latest_charge`). Persisted at payment time (`invoice.paid` webhook) so the lesson's payout Transfer can cite it as `source_transaction`, letting Stripe draw against that specific charge instead of the general available balance. 1:1 — one invoice charge funds one lesson payout. Nullable for legacy payments created before this column existed. |
| `created_at` | timestamp | - | Record creation timestamp |
| `updated_at` | timestamp | - | Record update timestamp |

**Indexes:**
- Composite index on `(lesson_id, status)`

**Relationships:**
- Belongs to one `Lesson`
- Belongs to one `User` as `alternativePaymentConfirmedBy` (nullable)

**Enums:**
- Status: `due`, `paid`, `refunded`
- Payment method: `card`, `alternative` (nullable; only `alternative` is written today)

**Business Logic:**
- Created for each lesson in weekly payment mode
- Weekly payments are charged via Stripe Subscriptions/Invoices
- Payment must be completed before lesson can be marked as completed
- **Overdue invoices**: no invoice is ever sent for a lesson dated more than 7 days ago (`SendLessonInvoices`,
  `OrderService::sendNextDueInvoice`, cutoff `BookingPayments::overdueInvoiceCutoffDate()`), and an open invoice
  still unpaid 7 days after its lesson is voided hourly by `lessons:cancel-overdue-invoices`
  (`CancelOverdueLessonInvoiceAction`, sets `invoice_cancelled_at`, logs a `payment` activity on the student)
- **Alternative payment method** (pupils with `students.cash_payments_enabled = true`, weekly orders only, rules in
  `App\Support\AlternativePayments`): confirming an unpaid booking sets the first lesson's
  `alternative_payment_confirmed_*`; an alternative sign-off voids any open invoice, then sets `status = paid`,
  `payment_method = alternative`, `paid_at`, `amount_pence` = the lesson price (booking/digital fees waived) and
  `test_pass_guarantee_pence = 0`. See Business Logic → Alternative payment method.

---

### 8. **payouts**

Tracks instructor payouts for completed lessons.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY, AUTO_INCREMENT | Unique payout identifier |
| `lesson_id` | bigint unsigned | FOREIGN KEY (lessons.id), UNIQUE, ON DELETE CASCADE | Associated lesson |
| `instructor_id` | bigint unsigned | FOREIGN KEY (instructors.id), ON DELETE CASCADE | Instructor receiving payout |
| `amount_pence` | integer | NOT NULL | Payout amount in pence |
| `status` | enum('pending', 'paid', 'failed') | DEFAULT 'pending' | Payout status |
| `failure_code` | varchar(255) | NULLABLE | Stripe error code when the transfer failed (e.g. `balance_insufficient`). Kept after a manual mark-as-paid |
| `failure_message` | text | NULLABLE | Stripe error message when the transfer failed. Owner-only; hidden from instructors for platform-balance shortfalls. Kept after a manual mark-as-paid |
| `stripe_transfer_id` | varchar(255) | NULLABLE | Stripe Transfer ID. NULL on a payout paid manually outside the platform |
| `manual_payment_reference` | varchar(255) | NULLABLE | Reference of the manual payment (Stripe transfer ID or bank reference) entered by the owner when marking a failed payout as paid. NULL on automatic payouts |
| `paid_at` | datetime | NULLABLE | When payout was sent, or when an owner marked it as paid manually |
| `created_at` | timestamp | - | Record creation timestamp |
| `updated_at` | timestamp | - | Record update timestamp |

**Indexes:**
- Composite index on `(instructor_id, status)`

**Relationships:**
- Belongs to one `Lesson` (one-to-one)
- Belongs to one `Instructor`

**Enums:**
- Status: `pending`, `paid`, `failed`

**Business Logic:**
- Created after lesson is completed and payment received
- Transferred to instructor's Stripe Connect account
- One payout per lesson
- **Platform-balance shortfall:** if the Stripe transfer fails because the platform balance is too low (`StripeTransferFailure::isPlatformBalanceShortfall`), the payout is saved as `failed` with `failure_code`/`failure_message`, the lesson sign-off still completes, and head office (`HEAD_OFFICE_EMAIL`) is emailed. Instructors see such a payout as `pending` (`Payout::statusForInstructor()`). Any other transfer failure rolls the sign-off back
- **Manual payout:** an owner can mark a `failed` payout as paid (`MarkPayoutPaidManuallyAction`) after paying the instructor outside the platform. Requires a payment reference, stored in `manual_payment_reference` (not verified against Stripe). Sets `status = paid` and `paid_at = now()`; no Stripe call, `stripe_transfer_id` stays NULL and the failure details are kept. `Payout::wasPaidManually()` = paid + no transfer ID + failure message present

---

### 9. **activity_logs**

Polymorphic activity logging for instructors and students. Tracks all significant activities with categorization.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY, AUTO_INCREMENT | Unique log identifier |
| `loggable_type` | varchar(255) | NOT NULL, INDEXED | Model type (App\Models\Instructor or App\Models\Student) |
| `loggable_id` | bigint unsigned | NOT NULL, INDEXED | Model ID |
| `category` | varchar(50) | NOT NULL, INDEXED | Activity category |
| `message` | text | NOT NULL | Full audit message — self-contained (who, what, to whom) |
| `display_message` | varchar(255) | NULLABLE | Short user-friendly message for UI timelines. Falls back to `message` when null (all rows created before 2026-07-09 are null) |
| `metadata` | json | NULLABLE | Additional context data in JSON format |
| `deleted_at` | timestamp | NULLABLE | Soft delete timestamp |
| `created_at` | timestamp | - | Record creation timestamp |
| `updated_at` | timestamp | - | Record update timestamp |

**Indexes:**
- Composite index on `(loggable_type, loggable_id, deleted_at)` named `activity_logs_loggable_index`
- Index on `category`
- Index on `created_at`

**Relationships:**
- Morphs to one `Instructor` or `Student` (polymorphic)

**Categories:**
- `lesson` - Lesson-related activities (completed, cancelled, rescheduled)
- `booking` - Booking changes (new booking, confirmation, updates)
- `message` - Messages sent/received
- `payment` - Payment activities (received, refunded, failed)
- `profile` - Profile updates (details changed, onboarding)
- `package` - Package activities (created, updated, purchased)
- `student` - Student-related activities (for instructor logs)
- `instructor` - Instructor-related activities (for student logs)
- `system` - System-generated events

**Business Logic:**
- Soft deletes enabled for audit trail
- Queued creation via LogActivityJob for performance
- Searchable by message content
- Filterable by category
- Used for activity timelines in UI

---

### 10. **contacts**

Polymorphic emergency contacts for instructors and students. Supports a primary contact designation per entity.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY, AUTO_INCREMENT | Unique contact identifier |
| `contactable_type` | varchar(255) | NOT NULL | Model type (App\Models\Instructor or App\Models\Student) |
| `contactable_id` | bigint unsigned | NOT NULL | Model ID |
| `name` | varchar(255) | NOT NULL | Emergency contact full name |
| `relationship` | varchar(100) | NOT NULL | Relationship to the person |
| `phone` | varchar(50) | NOT NULL | Phone number |
| `email` | varchar(255) | NULLABLE | Email address |
| `address` | text | NULLABLE | Contact's address |
| `is_primary` | boolean | DEFAULT false | Whether this is the primary contact |
| `created_at` | timestamp | - | Record creation timestamp |
| `updated_at` | timestamp | - | Record update timestamp |

**Indexes:**
- Composite index on `(contactable_type, contactable_id)` named `contacts_contactable_index`

**Relationships:**
- Morphs to one `Instructor` or `Student` (polymorphic)

**Relationship Values:**
- Spouse, Parent, Child, Sibling, Friend, Doctor, Other

**Business Logic:**
- Only one contact per entity can be `is_primary = true`
- When setting a new primary, all others for that entity are unset
- Used for emergency contact display in UI

---

### 11. **notes**

Polymorphic notes for instructors and students. Supports soft deletes for audit trail.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY, AUTO_INCREMENT | Unique note identifier |
| `noteable_type` | varchar(255) | NOT NULL | Model type (App\Models\Instructor or App\Models\Student) |
| `noteable_id` | bigint unsigned | NOT NULL | Model ID |
| `user_id` | bigint unsigned | NULLABLE, FK → users.id (null on delete) | Author of the note (added 2026-08-20; null for older notes) |
| `note` | text | NOT NULL | Note content |
| `is_internal` | boolean | NOT NULL, DEFAULT false | Admin-only internal CRM note (added 2026-08-20) |
| `created_at` | timestamp | - | Record creation timestamp |
| `updated_at` | timestamp | - | Record update timestamp |
| `deleted_at` | timestamp | NULLABLE | Soft delete timestamp |

**Indexes:**
- Composite index on `(noteable_type, noteable_id, deleted_at)` named `notes_noteable_index`

**Relationships:**
- Morphs to one `Instructor` or `Student` (polymorphic)
- Belongs to one `User` (author, nullable)

**Business Logic:**
- Soft deletes enabled for audit trail
- Creating a regular note triggers an activity log entry (category: `note`);
  internal notes skip the activity log because the student Log subtab is
  visible to instructors and would leak the content
- Regular notes (`is_internal = false`): instructor-facing notes about their
  own pupils; owners can also see/manage them
- Internal notes (`is_internal = true`): owner/admin-only CRM notes, enforced
  in `PupilController::authorizeNoteAccess()` — instructors can never list,
  create, or delete them (403)

---

### 12. **webhook_events**

Logs Stripe webhook events for debugging and idempotency.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY, AUTO_INCREMENT | Unique event identifier |
| `stripe_event_id` | varchar(255) | UNIQUE, NOT NULL | Stripe event ID |
| `type` | varchar(255) | NOT NULL, INDEXED | Event type (e.g., 'payment_intent.succeeded') |
| `payload` | json | NULLABLE | Full webhook payload |
| `processed_at` | timestamp | DEFAULT CURRENT_TIMESTAMP | When event was processed |
| `created_at` | timestamp | - | Record creation timestamp |
| `updated_at` | timestamp | - | Record update timestamp |

**Indexes:**
- Index on `type`

**Business Logic:**
- Prevents duplicate webhook processing
- Useful for debugging payment flows

---

### 11. **password_reset_tokens**

Laravel's password reset token storage.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `email` | varchar(255) | PRIMARY KEY | User's email |
| `token` | varchar(255) | NOT NULL | Reset token |
| `created_at` | timestamp | NULLABLE | Token creation time |

---

### 12. **enquiries** (New - Phase 1 Onboarding)

Stores all onboarding and booking session data.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | uuid | PRIMARY KEY | Unique identifier, used in URLs |
| `data` | json | NULLABLE | Complete enquiry payload (step JSON, prefill, discount) |
| `current_step` | integer | NOT NULL, DEFAULT 1 | Last completed/active step |
| `max_step_reached` | integer | NOT NULL, DEFAULT 1 | Furthest step user has reached |
| `privacy_consent` | boolean | NOT NULL, DEFAULT false | User ticked the required Terms / Privacy / Cookie box at step 1 |
| `marketing_consent` | boolean | NOT NULL, DEFAULT false | Marketing-list flag. Currently always `true` on successful step-1 submission — the client opted for a bundled-consent model with small print under the submit button ("By submitting your details you agree to being contacted about driving lessons") instead of a separate opt-in box. The schema retains the column so the policy can be reverted to a proper unbundled opt-in without a migration. |
| `consented_at` | timestamp | NULLABLE | When the step-1 consent decisions were recorded |
| `created_at` | timestamp | - | Record creation timestamp |
| `updated_at` | timestamp | - | Record update timestamp |

**Business Logic:**
- UUID is generated on creation (`/booking` or `/onboarding` entry point)
- `data` field stores the JSON structure for all steps
- `current_step` is denormalised for quick queries
- `privacy_consent` and `marketing_consent` are promoted out of `data` JSON so subject-access / right-to-be-forgotten requests can be served with a simple `where` clause without parsing JSON
- For booking enquiries, this is the **permanent legal record** of consent (no Student row is created); for onboarding enquiries, the values are copied into `students.terms_accepted` / `students.allow_communications` when the Student row is created
- Bird CRM sync (`SyncBookingEnquiryToBirdJob`) always upserts the contact for operational follow-up; `subscribedEmail` / `subscribedSms` and marketing-list membership reflect `marketing_consent` — which under the current bundled-consent policy is always `true` for submitted enquiries

---

### 13. **locations** (New - Phase 1 Onboarding)

Links instructors to postcode sectors they cover.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY, AUTO_INCREMENT | Unique location identifier |
| `instructor_id` | bigint unsigned | FOREIGN KEY (instructors.id), ON DELETE CASCADE | Reference to instructor |
| `postcode_sector` | varchar(10) | NOT NULL, INDEXED | e.g., "TS7", "NE1" |
| `created_at` | timestamp | - | Record creation timestamp |
| `updated_at` | timestamp | - | Record update timestamp |

**Indexes:**
- Index on `postcode_sector`

**Relationships:**
- Belongs to one `Instructor`

**Business Logic:**
- An instructor can have multiple location records
- Postcode sector format: area + district, e.g., "TS7", "NE12"

---

### 14. **calendars** (New - Phase 1 Onboarding)

Defines available dates per instructor.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY, AUTO_INCREMENT | Unique calendar identifier |
| `instructor_id` | bigint unsigned | FOREIGN KEY (instructors.id), ON DELETE CASCADE | Reference to instructor |
| `date` | date | NOT NULL | Available date |
| `created_at` | timestamp | - | Record creation timestamp |
| `updated_at` | timestamp | - | Record update timestamp |

**Unique Constraints:**
- Unique on (`instructor_id`, `date`)

**Relationships:**
- Belongs to one `Instructor`
- Has many `CalendarItems`

---

### 15. **calendar_items** (New - Phase 1 Onboarding)

Defines time slots within a calendar date.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY, AUTO_INCREMENT | Unique calendar item identifier |
| `calendar_id` | bigint unsigned | FOREIGN KEY (calendars.id), ON DELETE CASCADE | Reference to calendar |
| `start_time` | time | NOT NULL | Slot start time |
| `end_time` | time | NOT NULL | Slot end time |
| `is_available` | boolean | DEFAULT true | Availability flag |
| `status` | enum('draft', 'reserved', 'booked', 'completed') | NULLABLE | Booking lifecycle status |
| `item_type` | varchar(20) | DEFAULT 'slot', INDEXED | Calendar item type: 'slot' (lesson), 'travel' (travel time), or 'practical_test' (driving test slot) |
| `travel_time_minutes` | smallint unsigned | NULLABLE | Travel time in minutes (15, 30, 45, or 60) set on the parent slot |
| `parent_item_id` | bigint unsigned | FOREIGN KEY (calendar_items.id), NULLABLE, ON DELETE SET NULL | Links travel blocks to their parent lesson slot |
| `student_id` | bigint unsigned | FOREIGN KEY (students.id), NULLABLE, INDEXED, ON DELETE SET NULL | Student assigned to a practical-test slot; links the slot to the student's `book_practical_test` checklist item |
| `notes` | text | NULLABLE | General notes about this calendar slot |
| `unavailability_reason` | text | NULLABLE | Reason for marking slot unavailable (only when is_available = false) |
| `recurrence_pattern` | varchar(20) | DEFAULT 'none' | Recurrence pattern: none, weekly, biweekly, monthly |
| `recurrence_end_date` | date | NULLABLE | End date for the recurrence series |
| `recurrence_group_id` | uuid | NULLABLE, INDEXED | Groups all instances of a recurring slot together |
| `created_by_hold` | boolean | NULLABLE | Set when a booking holds the slot: `true` = the hold created it (no availability existed), `false` = it took over an existing availability slot. `null` for items not held by a booking, or held before this column existed |
| `created_at` | timestamp | - | Record creation timestamp |
| `updated_at` | timestamp | - | Record update timestamp |

**Relationships:**
- Belongs to one `Calendar`
- Optionally belongs to one `Student` (practical-test slots, via `student_id`)

**Enums:**
- Status: `draft` (tentative hold during onboarding), `reserved` (weekly payment pending), `booked` (fully paid), `completed` (lesson finished)
- RecurrencePattern: `none` (single slot), `weekly` (every week), `biweekly` (every 2 weeks), `monthly` (every month)

**Business Logic:**
- Multiple time slots per calendar date
- `is_available` allows blocking slots without deletion
- `item_type = 'practical_test'`: blocks a 2.5hr window (1hr prep + 1hr test + 30min buffer), always `is_available = false`
- Practical-test slots store the assigned `student_id`. Creating one carries the test date onto that student's `book_practical_test` checklist item (date set, item checked); deleting one clears that checklist date (date nulled, item unchecked)
- `status` tracks the booking lifecycle: `draft` → `reserved`/`booked` → `completed`
- A `draft` hold (checkout reached, payment not taken) is shown without the pupil's name. The name is attached once the slot becomes `reserved` or `booked` after the first payment.
- Draft items are cleaned up by `calendar:cleanup-drafts` command if abandoned
- Releasing a draft (unpaid hold released or cleaned up) **deletes** items with `created_by_hold = true` (and their travel blocks) and puts all other drafts back on offer (`is_available = true`, `status` and `created_by_hold` cleared). An unpaid booking therefore never leaves availability the instructor did not offer
- A booking is refused if the **first** week's lesson time overlaps another lesson (`draft`/`reserved`/`booked`/`completed`), a blocked-out slot (`is_available = false`) or a practical test on the same calendar (`CalendarItem::blocksBooking()`). Later weeks that clash are still held as their own item, alongside what is already there, and their lessons are flagged provisional (`lessons.provisional_at`)
- Editing an item without changing its date or times skips the overlap check, so stacked (provisional) items and what they sit next to stay editable
- Recurring slots: materialized instances pattern — each occurrence is a separate row linked by `recurrence_group_id`
- Individual occurrences can be modified/deleted without affecting the rest of the series
- Deleting "this and all future" removes all items in the group from the selected date forward (excluding those with lessons)
- An empty available slot may have at most one `slot_offers` row. Open offers are cancelled when the slot is booked (Add Booking or a student accepting the offer). Deleting the slot cascades the offer away. When a booking in the slot is cancelled, a `booked` offer is set to `cancelled` so the reopened slot can be offered again.

---

### 15b. **slot_offers**

Short-notice lesson offers created from an empty diary slot ("Offer Slot"). Students of that instructor see these as **Short Notice Lesson Available**.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY, AUTO_INCREMENT | Unique offer identifier |
| `calendar_item_id` | bigint unsigned | FOREIGN KEY (calendar_items.id), UNIQUE, ON DELETE CASCADE | The empty diary slot being offered |
| `instructor_id` | bigint unsigned | FOREIGN KEY (instructors.id), ON DELETE CASCADE | Instructor whose students receive the offer |
| `package_id` | bigint unsigned | FOREIGN KEY (packages.id), ON DELETE CASCADE | Package charged when a student books (1-lesson, including reused One-Off Packages) |
| `student_id` | bigint unsigned | FOREIGN KEY (students.id), NULLABLE, ON DELETE SET NULL | Student who accepted/booked the offer |
| `message` | text | NULLABLE | Bespoke message shown with the offer and used in the push body when set |
| `status` | varchar(20) | DEFAULT `open` | `open`, `booked`, or `cancelled` |
| `booked_at` | timestamp | NULLABLE | When a student accepted the offer |
| `created_at` | timestamp | - | Record creation timestamp |
| `updated_at` | timestamp | - | Record update timestamp |

**Indexes:**
- Unique on `calendar_item_id` (one offer row per slot; re-offering reuses the row)
- Composite on `(instructor_id, status)`
- Index on `status`

**Relationships:**
- Belongs to one `CalendarItem`
- Belongs to one `Instructor`
- Belongs to one `Package`
- Optionally belongs to one `Student` (the student who booked it)

**Business Logic:**
- Only empty availability slots can be offered
- Selecting a multi-lesson package stores a 1-lesson One-Off Package at that package's `lesson_price_pence`
- A one-off price find-or-creates `name = One-Off Package`, `lessons_count = 1`, `is_one_off = true` for that instructor and price
- Push notifications are queued for the instructor's active students who have an Expo token
- Accepting the offer books the slot immediately (before payment). Concurrent accepts are serialised with `lockForUpdate` on the offer and calendar item; the loser receives 422
- The slot stops being available when the **booking is created**, not when payment completes

---

### 16. **messages**

Stores broadcast and direct messages between users. Supports soft deletes for audit trail.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY, AUTO_INCREMENT | Unique message identifier |
| `from` | bigint unsigned | FOREIGN KEY (users.id), ON DELETE CASCADE, INDEXED | Sender user ID |
| `to` | bigint unsigned | FOREIGN KEY (users.id), ON DELETE CASCADE, INDEXED | Recipient user ID |
| `message` | text | NOT NULL | Message content |
| `type` | varchar(40) | DEFAULT 'direct' | Message kind: `direct`, `broadcast`, `lesson_on_way`, `lesson_arrived` (`App\Enums\MessageType`) — drives which notifications `MessageObserver` fires |
| `meta` | json | NULLABLE | Type-specific context (e.g. `{"lesson_id": 123}` for lesson status messages) |
| `read_at` | timestamp | NULLABLE | When the recipient read the message (`NULL` = unread) |
| `deleted_at` | timestamp | NULLABLE | Soft delete timestamp |
| `created_at` | timestamp | - | Record creation timestamp |
| `updated_at` | timestamp | - | Record update timestamp |

**Indexes:**
- Index on `from`
- Index on `to`
- Composite index on `(to, read_at)` — unread lookups/counts per recipient

**Relationships:**
- Belongs to one `User` as sender (via `from`)
- Belongs to one `User` as recipient (via `to`)

**Business Logic:**
- Used for broadcast messages from instructors to their students
- Soft deletes enabled for audit trail
- One record created per recipient in a broadcast
- **Notification pipeline (`MessageObserver`):** every created row fires the appropriate email + push notification + activity log from a single observer on `Message::created` — call sites only create the row and must NOT dispatch their own comms (they would duplicate). `direct`/`broadcast` send the generic new-message email/push (broadcast skips per-row activity logs in favour of the caller's summary entry); `lesson_on_way`/`lesson_arrived` send the lesson-specific email (routed to learner email ?: contact email) + push + instructor activity log, using `meta.lesson_id`. Students **without** a user account can't have a message row (`to` is a users FK) — the on-way/arrived flow falls back to a direct email + inline activity log for them.
- **Read receipts:** each row is one sender → one recipient, so `read_at` is exact per-message/per-recipient read tracking (broadcasts included — one row each). `NULL` = unread; marking read is an idempotent bulk `UPDATE` that never overwrites an existing `read_at`. Viewing a conversation does NOT auto-mark it read — the mobile app calls the explicit mark-read endpoints.
- **Support inbox (shared):** the admin "Support Messages" page is a team inbox shared by every owner (admin). From the mobile app, students/instructors send to a single admin user id (1 in the default seeded data) via `POST /api/v1/messages`, so the inbox (`GetSupportConversationsAction`) loads every conversation between **any** owner and a non-owner participant, grouped by participant. The thread (`GetSupportThreadAction`) shows all messages between the participant and any owner; admin replies are sent from the replying admin's own user id. No schema change.
- **Support read state + sidebar badge:** opening a thread on the Support Messages page (or closing the ticket) marks the participant's unread messages to any owner as read (`MarkSupportConversationReadAction`). The admin sidebar badge is the shared Inertia prop `supportInbox.unread_count` = number of distinct participants with unread messages to any owner (`CountUnreadSupportConversationsAction`, one `COUNT(DISTINCT from)` query using the `(to, read_at)` index, owners only, not cached).
- **Closing tickets:** an owner can "close" (archive) a support conversation. Archive state lives in `support_ticket_archives` (see below) — a conversation is treated as archived only while `archived_at >= latest message`, so a newer message from the participant auto-reopens the ticket to the Inbox.

---

### 16a. **support_ticket_archives**

Archive (closed) state for support conversations, evaluated team-wide. A "ticket" is a conversation between an owner and one other user; this table records when that ticket was closed. There is no per-message state — archiving is evaluated against the conversation's latest message so a new reply automatically reopens it.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY, AUTO_INCREMENT | Unique archive identifier |
| `owner_id` | bigint unsigned | FOREIGN KEY (users.id), ON DELETE CASCADE | The owner/admin who archived the conversation |
| `participant_id` | bigint unsigned | FOREIGN KEY (users.id), ON DELETE CASCADE | The conversation partner (student/instructor) |
| `archived_at` | timestamp | NOT NULL | When the ticket was closed |
| `created_at` | timestamp | - | Record creation timestamp |
| `updated_at` | timestamp | - | Record update timestamp |

**Constraints:**
- Unique on (`owner_id`, `participant_id`) — one archive row per conversation per owner

**Relationships:**
- Belongs to one `User` as `owner` (via `owner_id`)
- Belongs to one `User` as `participant` (via `participant_id`)

**Business Logic:**
- `owner_id` records which admin closed the ticket; archive state is **shared** — a conversation is archived when the latest `archived_at` for that participant (from any owner) is at or after the latest message
- A conversation is **archived** (shown in the "Archived" folder, hidden from Inbox) only while `archived_at >= latest message.created_at`
- Closing a ticket: `updateOrCreate` with `archived_at = now()` (`ArchiveConversationAction`)
- Reopening a ticket: delete every archive row for the participant (`ReopenConversationAction`)
- A later message from the participant pushes `latest message.created_at` past `archived_at`, so the ticket auto-reopens with no extra write

---

### 17. **resource_folders**

Hierarchical folder structure for organising resources (videos, PDFs). Self-referencing `parent_id` enables unlimited nesting depth. Owner-only feature.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY, AUTO_INCREMENT | Unique folder identifier |
| `parent_id` | bigint unsigned | FOREIGN KEY (self), NULLABLE, ON DELETE CASCADE | Parent folder (NULL = root level) |
| `name` | varchar(255) | NOT NULL | Folder display name |
| `slug` | varchar(255) | NOT NULL | URL-friendly name (auto-generated) |
| `sort_order` | integer | DEFAULT 0 | Display ordering within parent |
| `visibility` | varchar(20) | NOT NULL, DEFAULT 'both' | Who can see this folder in the mobile apps: `student`, `instructor`, or `both` |
| `created_at` | timestamp | - | Record creation timestamp |
| `updated_at` | timestamp | - | Record update timestamp |

**Indexes:**
- Index on `parent_id`
- Unique constraint on `(parent_id, slug)`
- Index on `visibility`

**Relationships:**
- Belongs to one `ResourceFolder` as parent (optional — NULL = root)
- Has many `ResourceFolder` children (self-referencing)
- Has many `Resource` items (videos, PDFs)

**Business Logic:**
- Root folders have `parent_id = NULL`
- Deleting a folder cascades to all sub-folders and resources within
- Slug is auto-generated from name on create/update
- Example hierarchy: `Roundabouts` → `Turning right at roundabout`, `Turning left at roundabout`
- `sort_order` is the admin-defined display position among sibling folders (same `parent_id`). Owners drag-and-drop folders on `/resources`; `POST /resources/folders/{folder}/reorder` (or `/resources/folders/root/reorder`) writes 0-based positions. New folders append (`max + 1`). Queries order by `sort_order` then `name`. Existing rows default to `0` (alphabetical) until first reordered.
- `visibility` is independent of `resources.audience`. A folder can be instructor-only even if it still contains student-audience files (those files will not appear in the pupil library tree). Existing folders default to `both`.
- Student mobile endpoints only return folders with `visibility` in (`student`, `both`). Instructor tree endpoints only return folders with `visibility` in (`instructor`, `both`). The admin Resources screen always shows every folder.

---

### 18. **resources**

Stores uploaded files (videos, PDFs) or video links (Vimeo/YouTube) with metadata, descriptions, and tags for AI-powered search. Files stored on S3; video links store only the URL. Owner-only feature.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY, AUTO_INCREMENT | Unique resource identifier |
| `resource_folder_id` | bigint unsigned | FOREIGN KEY (resource_folders.id), ON DELETE CASCADE | Parent folder |
| `title` | varchar(255) | NOT NULL | Resource display title |
| `description` | text | NULLABLE | Text description (used for AI search) |
| `tags` | json | NULLABLE | Array of tag strings (used for AI search) |
| `resource_type` | varchar(20) | NOT NULL, DEFAULT 'file' | Type of resource: 'file' or 'video_link' |
| `video_url` | varchar(500) | NULLABLE | Vimeo/YouTube URL (only for video_link type) |
| `file_path` | varchar(500) | NULLABLE | S3 storage path (only for file type) |
| `file_name` | varchar(255) | NULLABLE | Original filename at upload (only for file type) |
| `file_size` | bigint unsigned | NULLABLE | File size in bytes (only for file type) |
| `mime_type` | varchar(100) | NULLABLE | File MIME type (only for file type) |
| `thumbnail_path` | varchar(500) | NULLABLE | S3 thumbnail path (optional) |
| `thumbnail_url` | varchar(500) | NULLABLE | External thumbnail URL (for video_link resources) |
| `sort_order` | integer | DEFAULT 0 | Display ordering within folder |
| `status` | varchar(255) | DEFAULT 'published' | Resource visibility: 'published' or 'draft' |
| `audience` | varchar(20) | NOT NULL, DEFAULT 'student' | Who this resource is for: 'student' or 'instructor' |
| `created_at` | timestamp | - | Record creation timestamp |
| `updated_at` | timestamp | - | Record update timestamp |

**Indexes:**
- Index on `resource_folder_id`
- Index on `audience`

**Relationships:**
- Belongs to one `ResourceFolder`

**Business Logic:**
- Two resource types: `file` (uploaded to S3) and `video_link` (Vimeo/YouTube URL stored in `video_url`)
- For `file` type: supports video files (video/mp4, video/webm, etc.) and PDFs (application/pdf), stored on S3
- For `video_link` type: file columns (`file_path`, `file_name`, `file_size`, `mime_type`) are NULL
- Tags stored as JSON array of strings, e.g. `["roundabout", "right turn", "signalling"]`
- Description and tags will be used for AI-powered video/document suggestions at a later date
- `resource_type` + `mime_type` determines rendering: embedded player for video links, video player for uploaded videos, PDF viewer/download for PDFs
- Deleting a file-type resource also removes the file from S3; deleting a video_link resource only removes the DB record
- `thumbnail_url` stores an external image URL for video link resources (e.g. YouTube thumbnail)
- `audience` partitions resources between the student and instructor mobile apps. Admins must pick one on create/edit (and in the CSV import). The generic `GET /api/v1/resources` endpoint accepts `?audience=student|instructor`; omit to return all. Existing rows default to `student`.
- `sort_order` is the admin-defined display position within the parent folder. Owners drag-and-drop files on `/resources`; `POST /resources/folders/{folder}/resources/reorder` writes 0-based positions. New uploads, video links, and CSV imports append (`max + 1`). Queries order by `sort_order` then `title`. Existing rows default to `0` (alphabetical by title) until first reordered — this is why "Moving Off & Stopping Intro" previously appeared near the bottom of its folder.

---

### 19. **student_pickup_points**

Stores pickup/drop-off locations for students. Each student can have multiple pickup points with one designated as default. Postcode is geocoded to lat/lng via postcodes.io API.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY, AUTO_INCREMENT | Unique pickup point identifier |
| `student_id` | bigint unsigned | FOREIGN KEY (students.id), ON DELETE CASCADE | Reference to student |
| `label` | varchar(255) | NOT NULL | Location name (e.g., "Home", "School", "Work") |
| `address` | text | NOT NULL | Full address line |
| `postcode` | varchar(10) | NOT NULL | UK postcode |
| `latitude` | decimal(10,8) | NULLABLE | Geocoded latitude from postcode |
| `longitude` | decimal(11,8) | NULLABLE | Geocoded longitude from postcode |
| `is_default` | boolean | DEFAULT false | Whether this is the default pickup point |
| `created_at` | timestamp | - | Record creation timestamp |
| `updated_at` | timestamp | - | Record update timestamp |

**Indexes:**
- Index on `student_id`

**Relationships:**
- Belongs to one `Student`

**Business Logic:**
- Only one pickup point per student can be `is_default = true`
- When setting a new default, all others for that student are unset
- Postcode is geocoded on create/update via postcodes.io API (free, no API key)
- Points added by `import:pickup-points` (legacy `student_locations.csv`) are **not geocoded**: `latitude`/`longitude` stay NULL until `php artisan pickup-points:geocode` fills them (postcodes.io bulk, batches of ≤100 with a pause; only rows missing coordinates)
- Used for lesson scheduling and instructor route planning

---

### 20. **student_checklist_items**

Tracks progress through standard checklist items for each student (e.g., theory test booking, practical test, licence checks). Items are lazy-seeded from a default list on first access.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY, AUTO_INCREMENT | Unique checklist item identifier |
| `student_id` | bigint unsigned | FOREIGN KEY (students.id), ON DELETE CASCADE | Reference to student |
| `key` | varchar(100) | NOT NULL | Unique slug identifier (e.g., "book_theory_test") |
| `label` | varchar(255) | NOT NULL | Display label (e.g., "Book theory test") |
| `category` | varchar(100) | NOT NULL | Category grouping (e.g., "Theory Test", "Practical Test", "General") |
| `is_checked` | boolean | DEFAULT false | Whether the item has been completed |
| `date` | date | NULLABLE | Associated date (e.g., when theory test is booked for) |
| `notes` | text | NULLABLE | Optional notes about this item |
| `sort_order` | integer | DEFAULT 0 | Display ordering |
| `created_at` | timestamp | - | Record creation timestamp |
| `updated_at` | timestamp | - | Record update timestamp |

**Indexes:**
- Unique constraint on `(student_id, key)`
- Index on `student_id`

**Relationships:**
- Belongs to one `Student`

**Default Items:**
- **Theory Test**: Book theory test, Sit theory test
- **Practical Test**: Schedule mock test, Sit mock test, Book practical test, Sit practical test
- **General**: Agreed terms, Driving licence number, Eyesight checked

**Business Logic:**
- Default items are seeded lazily on first access (if student has no checklist items)
- Checking an item opens a date picker modal; instructor adds a date and optional notes
- Unchecking an item clears the date and notes
- Items are grouped by category in the UI (3-column grid)

---

### 22. **instructor_finances**

Tracks payments received and expenses incurred by instructors. Supports recurring entries, category classification, payment method, and an optional receipt attachment (private S3).

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY, AUTO_INCREMENT | Finance record ID |
| `instructor_id` | bigint unsigned | FOREIGN KEY → instructors.id, CASCADE DELETE, INDEXED | Owning instructor |
| `vehicle_id` | bigint unsigned | NULLABLE, FOREIGN KEY → vehicles.id, NULL ON DELETE | Vehicle this row belongs to. Nullable because non-vehicle categories (advertising, phone, accountant fees, business insurance, etc.) don't carry one. Populated by `BackfillPrimaryVehicleAction` for historical rows. |
| `student_id` | bigint unsigned | NULLABLE, FOREIGN KEY → students.id, NULL ON DELETE | The pupil this row was for, as recorded by the legacy system (Go Roadie import only). Bookkeeping only — nothing in the payment pipeline reads it. Added 2026-11-13. |
| `lesson_id` | bigint unsigned | NULLABLE, FOREIGN KEY → lessons.id, NULL ON DELETE | The lesson this row was for, as recorded by the legacy system (Go Roadie import only). Bookkeeping only. Added 2026-11-13. |
| `type` | enum('payment','expense') | NOT NULL | Whether this is income or an expense |
| `category` | varchar(64) | NOT NULL, DEFAULT 'none' | Slug from `config/finances.php` — `expense_categories` when type=expense, `payment_categories` when type=payment. Joined to `category_tax_mapping.category` for HMRC bucket + VAT treatment + method-dependence. |
| `payment_method` | varchar(32) | NULLABLE | Slug from `config('finances.payment_methods')` |
| `description` | varchar(255) | NOT NULL | Description of the payment/expense |
| `amount_pence` | integer | NOT NULL | Amount in pence (e.g., 3500 = £35.00) |
| `is_recurring` | boolean | NOT NULL, DEFAULT false | Whether this is a recurring entry |
| `recurrence_frequency` | varchar(255) | NULLABLE | Frequency: `weekly`, `monthly`, `yearly` (labels in `config('finances.recurrence_frequencies')` — `yearly` displays as "Annually") |
| `recurrence_iterations` | smallint unsigned | NULLABLE | Total number of occurrences in the series, **including the first** (1–60). Set on every record in the series. |
| `recurrence_group_id` | uuid (char 36) | NULLABLE, INDEXED | Shared UUID linking all records generated as one recurring series |
| `date` | date | NOT NULL | Date of the payment/expense |
| `notes` | text | NULLABLE | Additional notes |
| `receipt_path` | varchar(255) | NULLABLE | Private S3 path — viewed via temporary signed URLs |
| `receipt_original_name` | varchar(255) | NULLABLE | Original filename for display/download |
| `receipt_mime_type` | varchar(64) | NULLABLE | Upload MIME (PDF/JPG/PNG) |
| `receipt_size_bytes` | int unsigned | NULLABLE | Upload size, bytes |
| `receipt_status` | varchar(20) | NULLABLE | `ReceiptStatus` enum: `processing` (JPEG/PNG stored as uploaded, `ProcessFinanceReceiptImageJob` queued to shrink it) or `ready`. NULL = no receipt, or a receipt from before 2026-11-03 / import — treated as `ready`. Set by `UploadFinanceReceiptAction` (PDFs go straight to `ready`); the job sets `ready` after swapping in the shrunk file, or keeps the original and sets `ready` if processing fails. Added 2026-11-03. |
| `receipt_thumbnail_path` | varchar(255) | NULLABLE | Private S3 path of the ~320px JPEG thumbnail created by the shrink job. NULL while processing, for PDFs, imported receipts and failed shrinks. Deleted with the receipt. Added 2026-11-03. |
| `created_at` | timestamp | NULLABLE | Created timestamp |
| `updated_at` | timestamp | NULLABLE | Updated timestamp |

**Indexes:** `(instructor_id, type)`, `(instructor_id, date)`, `(instructor_id, category)`, `(vehicle_id, date)`, `(recurrence_group_id)`

**Relationships:**
- `instructor_finances.instructor_id` → `instructors.id` (CASCADE DELETE)
- `instructor_finances.vehicle_id` → `vehicles.id` (NULL ON DELETE)

**Notes:**
- Category slugs are config-backed (`config/finances.php`), not enum'd in the DB — lists can grow without migration. Validation at controller level gates the slug by `type`.
- Receipts live on the private S3 disk. The `receipt_url` accessor returns a time-limited signed URL (TTL from `config('finances.receipt.signed_url_ttl_minutes')`).
- Existing pre-migration rows were backfilled to `category = 'none'`.
- **Lesson income is not stored here.** The CRM Finances tab adds it read-only on the fly (`GetInstructorLessonIncomeAction`, returned as `lesson_income` by `GET /instructors/{instructor}/finances`): paid `payouts` plus cash / alternative-payment signed-off lessons (`GetInstructorCashLessonsAction`), the same figures as the Reports tab. Never copy them into this table — they would double count.
- `imported` ("Imported (legacy)") is the catch-all for rows brought in by the legacy importer — present in both category lists, tax-treated like `none` (`outside_scope`, not claimable, no ITSA bucket) and hidden from the picker (`selectable_in_picker = false`).
- **Recurring series are materialised upfront at creation** (`CreateInstructorFinanceAction`): a recurring create generates `recurrence_iterations` records (first on `date`, subsequent dates stepped by frequency using no-overflow month/year arithmetic), all sharing a `recurrence_group_id`. Updates/deletes affect single records only — no series regeneration. Receipts attach to individual records (typically the first).

---

### 22a. **student_tests**

A pupil's theory or practical test and its result. Filled by the data import (Go Roadie `tests.csv`) for now; no UI yet. Separate from `calendar_items` (`item_type = practical_test`), which is the diary slot — a practical test row links to its slot. Added 2026-11-13.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY, AUTO_INCREMENT | Test ID |
| `student_id` | bigint unsigned | FK → students.id, CASCADE ON DELETE | The pupil |
| `instructor_id` | bigint unsigned | NULLABLE, FK → instructors.id, NULL ON DELETE | Instructor at the time |
| `calendar_item_id` | bigint unsigned | NULLABLE, FK → calendar_items.id, NULL ON DELETE | The diary slot (practical tests) |
| `type` | varchar(16) | NOT NULL | `StudentTestType`: `theory`, `practical` |
| `date` | date | NOT NULL | Test date |
| `time` | time | NULLABLE | Test time |
| `test_centre` | varchar(255) | NULLABLE | Test centre name |
| `result` | varchar(16) | NOT NULL | `StudentTestResult`: `booked` (not yet sat), `pass`, `fail`, `cancelled` |
| `driving_faults` / `serious_faults` / `dangerous_faults` | smallint unsigned | NULLABLE | Fault counts from the test report |
| `notes` | text | NULLABLE | Free text |
| `created_at` / `updated_at` | timestamp | - | Timestamps |

**Indexes:** `(student_id, date)`
**Relationships:** belongs to `Student` (`Student::tests()`), `Instructor`, `CalendarItem`.

---

### 23. **mileage_logs**

Separate ledger for instructor mileage — not a sub-type of `instructor_finances`. Business vs personal classification for HMRC tax reporting. Fuel expenses are logged independently in `instructor_finances` with `category = 'fuel'`; there is no foreign-key link between the two.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY, AUTO_INCREMENT | Mileage log ID |
| `instructor_id` | bigint unsigned | FOREIGN KEY → instructors.id, CASCADE DELETE, INDEXED | Owning instructor |
| `vehicle_id` | bigint unsigned | NULLABLE, FOREIGN KEY → vehicles.id, NULL ON DELETE | Vehicle this trip was driven in. Nullable on creation to allow backfill of historical rows by `BackfillPrimaryVehicleAction`; new rows enforce non-null at the application layer. |
| `date` | date | NOT NULL | Date of the trip |
| `start_mileage` | int unsigned | NOT NULL | Starting odometer reading |
| `end_mileage` | int unsigned | NULLABLE | Ending odometer reading (must be ≥ start_mileage when set — enforced in validation). NULL = incomplete trip, finish reading not logged yet. |
| `miles` | int unsigned | NOT NULL | Denormalised `end - start`, set server-side (`MileageLog::calculateMiles()`). `0` while `end_mileage` is NULL, so totals that `SUM(miles)` count incomplete trips as 0. |
| `type` | enum('business','personal') | NOT NULL | Trip classification |
| `notes` | text | NULLABLE | Optional notes |
| `created_at` | timestamp | NULLABLE | Created timestamp |
| `updated_at` | timestamp | NULLABLE | Updated timestamp |

**Indexes:** `(instructor_id, date)`, `(instructor_id, type)`, `(vehicle_id, date)`

**Imported trips:** `import:mileage` (legacy `mileage.csv`) creates trips with `vehicle_id` NULL and the legacy registration in `notes` (`Vehicle: <reg>`, plus `End date: dd/mm/yyyy` for multi-day trips). No vehicles are created; the instructor's primary-vehicle setup (`BackfillPrimaryVehicleAction`) tags them later.

**Relationships:**
- `mileage_logs.instructor_id` → `instructors.id` (CASCADE DELETE)
- `mileage_logs.vehicle_id` → `vehicles.id` (NULL ON DELETE)

---

### 21. **sessions**

Laravel's session storage.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | varchar(255) | PRIMARY KEY | Session ID |
| `user_id` | bigint unsigned | NULLABLE, INDEXED | Associated user |
| `ip_address` | varchar(45) | NULLABLE | Client IP |
| `user_agent` | text | NULLABLE | Client user agent |
| `payload` | longtext | NOT NULL | Session data |
| `last_activity` | integer | INDEXED | Last activity timestamp |

---

### 20. **cache**

Laravel's cache storage.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `key` | varchar(255) | PRIMARY KEY | Cache key |
| `value` | mediumtext | NOT NULL | Cached value |
| `expiration` | integer | NOT NULL | Expiration timestamp |

---

### 21. **cache_locks**

Laravel's cache locking mechanism.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `key` | varchar(255) | PRIMARY KEY | Lock key |
| `owner` | varchar(255) | NOT NULL | Lock owner identifier |
| `expiration` | integer | NOT NULL | Lock expiration timestamp |

---

### 22. **jobs**

Laravel's queue system for background job processing.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY, AUTO_INCREMENT | Unique job identifier |
| `queue` | varchar(255) | INDEXED | Queue name |
| `payload` | longtext | NOT NULL | Job payload data |
| `attempts` | unsigned tinyint | NOT NULL | Number of attempts |
| `reserved_at` | unsigned integer | NULLABLE | When job was reserved |
| `available_at` | unsigned integer | NOT NULL | When job becomes available |
| `created_at` | unsigned integer | NOT NULL | Job creation timestamp |

---

### 23. **job_batches**

Laravel's job batching system.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | varchar(255) | PRIMARY KEY | Batch identifier |
| `name` | varchar(255) | NOT NULL | Batch name |
| `total_jobs` | integer | NOT NULL | Total jobs in batch |
| `pending_jobs` | integer | NOT NULL | Pending jobs count |
| `failed_jobs` | integer | NOT NULL | Failed jobs count |
| `failed_job_ids` | longtext | NOT NULL | IDs of failed jobs |
| `options` | mediumtext | NULLABLE | Batch options |
| `cancelled_at` | integer | NULLABLE | When batch was cancelled |
| `created_at` | integer | NOT NULL | Batch creation timestamp |
| `finished_at` | integer | NULLABLE | When batch finished |

---

### 24. **failed_jobs**

Laravel's failed jobs storage.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY, AUTO_INCREMENT | Unique failed job identifier |
| `uuid` | varchar(255) | UNIQUE, NOT NULL | Job UUID |
| `connection` | text | NOT NULL | Queue connection |
| `queue` | text | NOT NULL | Queue name |
| `payload` | longtext | NOT NULL | Job payload |
| `exception` | longtext | NOT NULL | Exception details |
| `failed_at` | timestamp | DEFAULT CURRENT_TIMESTAMP | When job failed |

---

### 25. **personal_access_tokens**

Laravel Sanctum's API token storage. Each row is a single API token issued to a user (typically one per mobile device).

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY, AUTO_INCREMENT | Unique token identifier |
| `tokenable_type` | varchar(255) | NOT NULL | Polymorphic model type (e.g., `App\Models\User`) |
| `tokenable_id` | bigint unsigned | NOT NULL | Polymorphic model ID (user ID) |
| `name` | varchar(255) | NOT NULL | Token name (device name, e.g., "iPhone 15") |
| `token` | varchar(64) | UNIQUE, NOT NULL | SHA-256 hash of the plain-text token |
| `abilities` | text | NULLABLE | JSON array of token abilities/scopes |
| `last_used_at` | timestamp | NULLABLE | When the token was last used |
| `expires_at` | timestamp | NULLABLE | Optional token expiration |
| `created_at` | timestamp | - | Record creation timestamp |
| `updated_at` | timestamp | - | Record update timestamp |

**Indexes:**
- Unique on `token`
- Index on `(tokenable_type, tokenable_id)`

**Relationships:**
- Belongs to a `User` (via polymorphic `tokenable`)

---

### 26. **reflective_logs**

Leftover four-prompt student reflection per lesson. **Not part of sign-off.** Instructors sign off with `lessons.summary` only (admin CRM and mobile API). `has_reflective_log` on lesson payloads must not gate Needs Sign Off.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY, AUTO_INCREMENT | Unique reflective log identifier |
| `lesson_id` | bigint unsigned | FOREIGN KEY → lessons(id) ON DELETE CASCADE, UNIQUE | The lesson this log belongs to |
| `what_i_learned` | text | NULLABLE | What the student learned |
| `what_went_well` | text | NULLABLE | What went well during the lesson |
| `what_to_improve` | text | NULLABLE | Areas to improve |
| `additional_notes` | text | NULLABLE | Any additional notes |
| `created_at` | timestamp | - | Record creation timestamp |
| `updated_at` | timestamp | - | Record update timestamp |

**Indexes:**
- Unique on `lesson_id` (enforces one-to-one)

**Relationships:**
- Belongs to `Lesson` (one-to-one)

---

### 27. **lesson_resource** (pivot)

Many-to-many pivot table linking lessons to resources. Allows attaching multiple resources to a lesson.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY, AUTO_INCREMENT | Unique pivot identifier |
| `lesson_id` | bigint unsigned | FOREIGN KEY → lessons(id) ON DELETE CASCADE | The lesson |
| `resource_id` | bigint unsigned | FOREIGN KEY → resources(id) ON DELETE CASCADE | The resource |
| `created_at` | timestamp | - | Record creation timestamp |
| `updated_at` | timestamp | - | Record update timestamp |

**Indexes:**
- Unique on `(lesson_id, resource_id)` (prevents duplicates)

**Relationships:**
- Belongs to `Lesson`
- Belongs to `Resource`

---

### 28. **resource_watches**

Tracks which resources a user has marked as watched. Used to display "Watched" badges in the student mobile app resource library.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY, AUTO_INCREMENT | Unique identifier |
| `user_id` | bigint unsigned | FOREIGN KEY → users(id) ON DELETE CASCADE | The user who watched |
| `resource_id` | bigint unsigned | FOREIGN KEY → resources(id) ON DELETE CASCADE | The resource that was watched |
| `created_at` | timestamp | NULLABLE | When the resource was marked as watched |

**Indexes:**
- Unique on `(user_id, resource_id)` (prevents duplicates, enables idempotent marking)

**Relationships:**
- Belongs to `User`
- Belongs to `Resource`

---

### 29. **discount_codes**

Discount codes for the website onboarding flow, managed in Mission Control → Discount Codes. A learner types
the `code` at onboarding step 6 (Apply / Remove), or a link `/onboarding?discount=<id>` pre-applies it.
A code is either a percentage or a fixed £ amount off the **package price** (incl. any instructor uplift),
never off the booking or digital fee. It comes off before the price is split into lessons, so lesson prices
(and instructor payouts) carry the discount. Codes have no expiry or usage limit and are **never deleted**,
only deactivated (`active = false`). One code per booking.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | uuid | PRIMARY KEY | Unique identifier, used in discount links |
| `code` | varchar(32) | NULLABLE, UNIQUE | What learners type, stored upper case (e.g. `FEEDBACK10`). Null on old link-only codes |
| `label` | varchar(255) | NOT NULL | Internal description |
| `type` | varchar(20) | DEFAULT 'percentage' | `percentage` or `amount` (`App\Enums\DiscountType`) |
| `percentage` | unsigned tinyint | NULLABLE | Percentage off the package price (1–100) when `type = percentage` |
| `amount_pence` | unsigned int | NULLABLE | Pence off the package price when `type = amount` (capped at the package price) |
| `active` | boolean | DEFAULT true | Inactive codes are rejected at step 6 and re-checked when the order is created |
| `created_at` | timestamp | - | Record creation timestamp |
| `updated_at` | timestamp | - | Record update timestamp |

**Relationships:**
- Has many `Orders` (via `orders.discount_code_id`). A "use" = an order in `active`, `completed` or `cancelled`
  (`DiscountCode::USED_ORDER_STATUSES`); pending/expired orders were never paid.

---

### Orders Table — Discount Fields (added)

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `discount_code_id` | uuid | NULLABLE, FK → discount_codes.id (ON DELETE SET NULL) | Discount code used |
| `discount_percentage` | unsigned tinyint | NULLABLE | Snapshot of discount percentage at time of order (null for £ codes) |
| `discount_code` | varchar(255) | NULLABLE | Snapshot of the code used (or the label for link-only codes). Set on every discounted onboarding order since 2026-11-26 |
| `discount_pence` | unsigned int | NULLABLE | Pence taken off the package price. `package_total_price_pence` is already net of it |
| `credit_applied_pence` | unsigned int | DEFAULT 0 | Gift credit used on this order (see Orders Table — Gift Credit Field) |

---

### 29a. Per-Instructor Price Uplift (replaces the dropped `area_pricing` table)

Customer feedback (2026-08-25) replaced postcode/transmission area pricing with a single **per-instructor, per-lesson uplift**. The `area_pricing` table was dropped (`2026_08_25_drop_area_pricing_table`).

**Instructors Table — added field:**

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `price_uplift_pence` | int | DEFAULT 0 | Per-lesson uplift (pence) added to Drive platform package prices during website onboarding when this instructor is selected at Step 2. 0 = base pricing; negative = discount. |

**Orders Table — added field (replaces `area_outcode`/`area_premium_pence`):**

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `price_uplift_pence` | int | DEFAULT 0 | Per-lesson uplift applied at purchase (snapshot; already included in `package_total_price_pence`) |

**Business Logic:**
- Resolved from the enquiry's Step 2 `instructor_id` (`ResolveEnquiryPriceUpliftAction`); applied at onboarding Steps 3/5/6 display and snapshotted onto the order (`CreateOrderFromEnquiryAction`) — Stripe charges the order total via `price_data`, so the charge follows the snapshot.
- Uplift applies ONLY to Drive platform packages bought through website onboarding. Instructor bespoke packages — the only packages students buy in-app — are NEVER uplifted; `PriceUpliftService::applyUpliftToPackage()` and `CreateOrderFromEnquiryAction` guard on package type.
- Managed on the instructor Details → Packages sub-tab (owner-only, `PUT /instructors/{id}/price-uplift`).

---

### 30. **lesson_reminders**

Idempotency/control table for scheduled reminder notifications (miles, payment-due and learner lesson-tomorrow). One row per `(lesson_id, type)` records that a given reminder has been dispatched, so the `reminders:send` scheduled command never sends the same reminder twice — even after downtime, the unique key guarantees at-most-once delivery. Audit history is still written separately to `activity_logs`; this table holds delivery *state* only.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY, AUTO_INCREMENT | Unique reminder identifier |
| `lesson_id` | bigint unsigned | FOREIGN KEY (lessons.id), ON DELETE CASCADE | Lesson the reminder relates to |
| `type` | varchar(255) | NOT NULL | Reminder type (`ReminderType` value): `miles_start`, `miles_end`, `payment_due_48h`, `lesson_day_before` |
| `sent_at` | timestamp | NULLABLE | When the reminder delivery was queued |
| `created_at` | timestamp | - | Record creation timestamp |
| `updated_at` | timestamp | - | Record update timestamp |

**Indexes:**
- Unique constraint on `(lesson_id, type)` — the at-most-once idempotency guarantee
- Index on `(type, created_at)`

**Relationships:**
- Belongs to one `Lesson`
- `Lesson` has many `LessonReminder` (via `lessons.reminders()`)

**Enums:**
- Type (`App\Enums\ReminderType`): `miles_start`, `miles_end`, `payment_due_48h`, `lesson_day_before`

**Business Logic:**
- Written by the `SendMilesReminderAction` / `SendPaymentReminderAction` after a delivery is queued (`updateOrCreate` keyed on `lesson_id` + `type`).
- The scheduled command (`reminders:send`, every 5 minutes) matches due candidates via `whereDoesntHave('reminders', type=…)` so existing rows suppress repeats.
- `lesson_day_before` is written by `SendLessonDayBeforeReminderAction` (command `reminders:lesson-day-before`) in the same transaction as the learner's queued push, with the lesson row locked. Unlike the other types it only suppresses repeats while `sent_at` is on/after UK midnight at the start of the day before the lesson's current date, so a lesson moved to another day is reminded again (the row's `sent_at` is updated). No schema change: the existing unique `(lesson_id, type)` row is reused.

---

### 31. **account_deletion_requests**

In-app account deletion with a 30-day grace period (App Store Guideline 5.1.1(v) / Google Play compliance). One row per request; a user may have many rows over time (e.g. request → cancel → request again) but at most one `pending` at a time (enforced in the controller, not by constraint).

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY, AUTO_INCREMENT | Unique deletion request identifier |
| `user_id` | bigint unsigned | FOREIGN KEY (users.id), ON DELETE CASCADE | User requesting deletion |
| `requested_by_user_id` | bigint unsigned | NULLABLE, FK → users.id (NULL ON DELETE) | Staff member who scheduled it from the CRM. NULL = the user asked themselves (app) |
| `status` | varchar(20) | DEFAULT 'pending' | `AccountDeletionRequestStatus`: `pending`, `cancelled`, `completed` |
| `reason` | text | NULLABLE | Optional free-text reason supplied by the user ("Deleted by staff" for CRM deletes) |
| `previous_instructor_status` | varchar(20) | NULLABLE | Staff delete only: the instructor's status before it was set to `suspended`, restored on cancel |
| `requested_at` | timestamp | NOT NULL | When the request was made |
| `scheduled_for` | timestamp | NOT NULL | `requested_at` + 30 days — when the hard delete becomes due |
| `cancelled_at` | timestamp | NULLABLE | When the request was cancelled (if it was) |
| `completed_at` | timestamp | NULLABLE | When the hard delete was processed (if it was) |
| `created_at` | timestamp | - | Record creation timestamp |
| `updated_at` | timestamp | - | Record update timestamp |

**Indexes:**
- Composite index on `(user_id, status)` — pending/latest lookups per user
- Composite index on `(status, scheduled_for)` — daily due-request sweep

**Relationships:**
- Belongs to one `User`
- Belongs to one `User` as `requestedBy` (`requested_by_user_id`, staff deletes only)
- `User` has many `AccountDeletionRequest` (via `users.accountDeletionRequests()`)

**Enums:**
- Status (`App\Enums\AccountDeletionRequestStatus`): `pending`, `cancelled`, `completed`

**Business Logic:**
- Created by `POST /api/v1/account/deletion-request` (both roles); tokens are NOT revoked during the grace period so the user can log in and cancel.
- Daily scheduled command `account:process-deletion-requests` (01:00) processes rows where `status = pending` and `scheduled_for <= now`.
- Processing **anonymises** rather than deletes (users.id cascades would destroy lesson/payment history other parties need): scrubs user name/email/password/push token, revokes all Sanctum tokens, scrubs profile PII (student contact fields; instructor bio/phone/address/pin/nino/utr/vrn etc.), detaches an instructor's students (`students.instructor_id = null`), then sets `status = completed`.
- **Staff instructor delete** (CRM Delete Instructor, owner only, `ScheduleInstructorDeletionAction`): creates a request due in 30 days with `requested_by_user_id` set (or takes over the user's own pending request, keeping its date), stores `previous_instructor_status`, sets the instructor `suspended` (out of public booking search), revokes Sanctum tokens and web sessions, sends no email. While such a request is pending the user cannot log in (API `LoginAction` + web Fortify). The owner can cancel from the instructor page (`CancelInstructorDeletionAction`): request `cancelled`, status restored if still `suspended`, no email. Upcoming lessons are left as they are (the CRM only warns with a count). The nightly command processes it like any other request (status → `archived`, pupils unassigned).
- Distinct from **staff learner-profile delete** (`DeleteStudentAction`): that soft-deletes the `students` row and locks the login so duplicates disappear from CRM lists, but it does not scrub historical student names on invoices.

---

### 31a. **lesson_deletion_requests**

An instructor's request to **permanently delete** a past lesson logged by mistake (duplicate, or never happened). Owners and the bookings team (restricted owners) approve or reject it on the CRM page **Instructors → Lesson Deletion Requests** (`/instructors/lesson-deletion-requests`). Approving hard-deletes the lesson; the row is kept as the audit record, so it snapshots everything needed to show it after the lesson is gone. Migration `2026_11_20_100000_create_lesson_deletion_requests_table`.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY, AUTO_INCREMENT | Request identifier |
| `lesson_id` | bigint unsigned | NULLABLE, FK → lessons.id (NULL ON DELETE), INDEX with `status` | The lesson. NULL once the lesson has been deleted |
| `pending_lesson_id` | bigint unsigned | NULLABLE, UNIQUE | Copy of `lesson_id` while `status = pending`, NULL otherwise. The unique key allows **one pending request per lesson** at database level |
| `instructor_id` | bigint unsigned | NULLABLE, FK → instructors.id (NULL ON DELETE) | Instructor who asked (the lesson's instructor) |
| `student_id` | bigint unsigned | NULLABLE, FK → students.id (NULL ON DELETE) | The lesson's pupil |
| `order_id` | bigint unsigned | NULLABLE, INDEX (no FK) | The lesson's order, kept after the lesson is deleted |
| `requested_by_user_id` | bigint unsigned | NULLABLE, FK → users.id (NULL ON DELETE) | User who submitted it (the instructor's user) |
| `status` | varchar(20) | DEFAULT 'pending', INDEX | `LessonDeletionRequestStatus`: `pending`, `approved`, `rejected`, `cancelled` (withdrawn by the instructor) |
| `reason` | text | NOT NULL | Instructor's reason |
| `instructor_name` | varchar(255) | NULLABLE | Snapshot at request time |
| `student_name` | varchar(255) | NULLABLE | Snapshot at request time |
| `lesson_date` | date | NULLABLE | Snapshot at request time |
| `lesson_start_time` | time | NULLABLE | Snapshot at request time |
| `lesson_end_time` | time | NULLABLE | Snapshot at request time |
| `lesson_snapshot` | json | NULLABLE | Written on approval, just before the delete: lesson ids, amount, status, date/times, payment mode, the lesson payment (id, amount, status, due date, Stripe invoice id) and whether a reflective log existed |
| `requested_at` | timestamp | NULLABLE | When the instructor asked |
| `decided_by_user_id` | bigint unsigned | NULLABLE, FK → users.id (NULL ON DELETE) | Owner / bookings team member who approved or rejected |
| `decided_at` | timestamp | NULLABLE | When it was approved or rejected |
| `cancelled_at` | timestamp | NULLABLE | When the instructor withdrew it |
| `created_at` / `updated_at` | timestamp | - | |

**Relationships:**
- Belongs to `Lesson` (nullable), `Instructor`, `Student`, `User` as `requestedBy` and `User` as `decidedBy`
- `Lesson` has many `deletionRequests()` and has one `pendingDeletionRequest()`

**Enums:**
- Status (`App\Enums\LessonDeletionRequestStatus`): `pending`, `approved`, `rejected`, `cancelled`

**Business Logic:**
- Eligibility (`GetLessonDeletionBlockerAction`) is checked when the instructor asks **and again on approval** (inside the transaction, lesson row locked): the lesson is `pending` (not signed off, cancelled or draft), not banked, has started (UK), and has no money tied to it — no `payouts` row, no `paid`/`refunded` `lesson_payments`, no open Stripe invoice, not on an upfront-paid or imported order, no `instructor_finances` row. Cash lessons qualify.
- **Approve** (`ApproveLessonDeletionRequestAction` → `PermanentlyDeleteLessonAction`): writes `lesson_snapshot`, sets `approved` / `decided_*`, then deletes the `due` `lesson_payments` row, `lesson_reminders`, `reflective_logs`, `lesson_resource` links, the lesson's `import_mappings` row (`entity = lesson`; the `diary` mapping is kept so a re-import doesn't recreate the lesson), nulls `instructor_finances.lesson_id` and other requests' `lesson_id`, deletes the lesson and its diary `calendar_items` row (unless another lesson uses it). Afterwards: an active order with no open lessons left is set `completed` (if any lesson was signed off) or `cancelled`; the pupil's `student_lesson_number`s are recalculated; the instructor's diary cache is cleared.
- **Invoicing**: a lesson with a pending request is never invoiced. `lessons:send-invoices` and `OrderService::sendNextDueInvoice()` exclude it (the latter moves on to the order's next eligible lesson), and `SendLessonInvoiceAction` locks the `lesson_payments` row (`FOR UPDATE`) and re-checks it (still exists, `due`, uninvoiced, no pending request) before calling Stripe, holding the lock until `stripe_invoice_id` is saved. Request creation and approval lock the same row before their eligibility check, so an invoice being created is always seen (→ "open invoice") and a payment deleted by an approval is never invoiced. After a reject or withdrawal the lesson can be invoiced again as normal.
- **Reject**: `rejected` / `decided_*`; lesson untouched. **Cancel** (instructor): `cancelled` / `cancelled_at`.
- Every decision clears `pending_lesson_id`, writes activity logs (instructor; pupil on approve/reject, naming the approver) and, on approve/reject, queues a push to the instructor (`lesson_deletion_approved` / `lesson_deletion_rejected`). No pupil emails.
- Merged by `MergeInstructorAccountsAction` (`instructor_id`, `requested_by_user_id`, `decided_by_user_id`).

---

### 32. **import_runs**

One execution of the legacy importer: a Data Import page upload, or an `import:*` command run against a single CSV (e.g. `import:lessons`).

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY, AUTO_INCREMENT | Run ID |
| `user_id` | bigint unsigned | NULLABLE, FK → users.id (NULL ON DELETE) | Owner who uploaded it |
| `source` | varchar(16) | NOT NULL | `upload` (Data Import page) or `command` (`import:lessons` and other single-file import commands) |
| `file_name` | varchar(255) | NULLABLE | Original zip file name (CSV basename for `command` runs) |
| `status` | varchar(16) | DEFAULT 'running' | `queued` (waiting for `ImportBundleJob`; imports run one at a time), `running`, `completed`, `failed` |
| `dry_run` | boolean | DEFAULT false | A check-only run: reads and plans the zip, reports what an import would do, writes nothing to Drive's tables. Added 2026-11-13. |
| `stage` | varchar(32) | NULLABLE | Stage running now in a staged (multi-job) import, e.g. `students`, `diary`. Added 2026-11-13. |
| `totals` | json | NULLABLE | Counts created: instructors_created, instructors_linked, locations, students, students_skipped, lessons, lessons_skipped, diary_blocks, finances, receipts. While `running` also `instructors_done` / `instructors_to_import` (progress). `import:lessons` runs: rows, already_imported, lessons, lessons_already_in_diary, lessons_marked_completed, skipped_* |
| `stage_totals` | json | NULLABLE | Per-stage progress and counts in a staged import: `{stage: {jobs_done, jobs_total, added, filled, skipped, …}}`. Added 2026-11-13. |
| `error` | text | NULLABLE | Exception message when `failed` (instructors before the failure stay imported) |
| `completed_at` | timestamp | NULLABLE | When the run finished (either outcome) |
| `created_at` / `updated_at` | timestamp | - | Timestamps |

**Relationships:** belongs to `User`; has many `ImportMapping`; has many `ImportStagedRow`.

---

### 32a. **import_staged_rows**

Temporary holding area for an uploaded import zip. Every CSV row is read in once, then the import jobs work through it a few instructors at a time. Rows are deleted when the run finishes; they never leave the database (the upload bucket is public). Added 2026-11-13.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY, AUTO_INCREMENT | Row ID |
| `import_run_id` | bigint unsigned | FK → import_runs.id, CASCADE ON DELETE | The run the row belongs to |
| `file` | varchar(32) | NOT NULL | Bundle section, e.g. `students`, `diary`, `progress` |
| `instructor_ref` | varchar(64) | NULLABLE | The row's instructor ref (how jobs split the work) |
| `source_ref` | varchar(191) | NULLABLE | The row's own ref (diary_ref, test_ref …) |
| `line` | int unsigned | NOT NULL | Line number in the CSV, for the report |
| `row` | json | NOT NULL | The CSV row (header => value) |

**Indexes:** `(import_run_id, file, instructor_ref)`, `(import_run_id, file, source_ref)`. No timestamps.

---

### 33. **import_mappings**

The permanent record of everything the importer brought in. Links a legacy system's reference to the row created for it and the run that created it. Makes re-runs idempotent: a ref already mapped is skipped, not duplicated. "Was this row imported?" → `ImportMapping::wasImported($entity, $id)` (a mapping with `action = created`).

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY, AUTO_INCREMENT | Mapping ID |
| `import_run_id` | bigint unsigned | NULLABLE, FK → import_runs.id (NULL ON DELETE) | Run that created/linked the row |
| `entity` | varchar(32) | NOT NULL | `instructor` (→ instructors.id), `location` (→ locations.id, ref `{instructor_ref}:{sector}`), `student` (→ students.id), `diary` (→ calendar_items.id), `lesson` (→ lessons.id, ref = diary_ref), `finance` (→ instructor_finances.id), `mileage` (→ mileage_logs.id, ref = mileage_ref; `import:mileage`), `test` (→ student_tests.id, ref = test_ref), `progress` (→ student_progress.id, ref = `{student_ref}:{category}:{skill}`), `reflective_log` (→ reflective_logs.id, ref = log_ref), `pickup_point` (→ student_pickup_points.id, ref = `{student_ref}:{position}`) — the last four added 2026-11-13 for the Go Roadie export. `ImportMapping::modelIdsFor()` resolves many refs in one query |
| `source_ref` | varchar(191) | NOT NULL | The legacy system's own ID for the row |
| `model_id` | bigint unsigned | NOT NULL | ID of the row (no FK — polymorphic by `entity`) |
| `action` | varchar(16) | DEFAULT 'created' | `created` by the import, or `linked` (an existing instructor matched by email — not created, not changed) |
| `created_at` / `updated_at` | timestamp | - | Timestamps |

**Indexes:** unique `(entity, source_ref)`, index `(entity, model_id)`

**Converted practical tests:** `import:practical-tests` deletes an imported lesson that was really a driving test and its `lesson` mapping; the `diary` mapping stays, pointing at the calendar item (now `item_type = practical_test`, `student_id` set).

**Duplicate lesson report (2026-11-19, trimmed 2026-11-24):** `lessons:find-duplicates` (read-only) writes a review CSV of duplicated lessons — same GoRoadie ref (lesson mapping, or a lesson on the diary mapping's item; refs compared trimmed and case-insensitive), same instructor + pupil + date + start time, or an imported lesson at the date/time a Drive Plus lesson was moved from (the pupil's reschedule `activity_logs` row: `metadata.lesson_id` / `anchor_lesson_id` + `old_date` / `old_start_time`). There is no built-in removal command: the reviewed CSV is acted on by a one-off script (cancel, never hard-delete — lesson delete cascades `lesson_payments` / `payouts`; skip any lesson with Stripe money). The diary importer (`ImportDiaryItemAction::studentHasLessonAt`) also skips a row when the pupil's open lesson was moved in Drive Plus away from that date + start time.

**Other imported markers:** `users.imported_at` (accounts — set only by the importer; shown as an "Imported" badge on the pupil's Actions tab; has no effect on cash payments), `orders.payment_mode = imported` (imported lessons' orders), `instructor_finances.category = imported` (finance rows with no category given). Imported receipts are stored exactly like manual uploads (`instructors/{id}/finance-receipts/{financeId}/…` on s3).

---

### 34. **learner_terms_versions** (added 2026-11-25)

Versions of the DRIVE+ Learner Terms shown in the student app, managed in CRM Settings → Learner Terms (owners). One editable draft at a time (`published_at` NULL). Publishing stamps `published_at` and the row is never edited again. The **current version** is the latest published row (`published_at` desc, `id` desc). With no published row, nobody is asked to accept.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY, AUTO_INCREMENT | Version ID |
| `version` | varchar(20) | UNIQUE | Label shown to learners, e.g. `1.0` |
| `body` | longtext | NOT NULL | Terms text in Markdown (sent raw to the app; rendered with CommonMark for the CRM preview) |
| `published_at` | timestamp | NULLABLE, INDEXED | When it was published. NULL = draft |
| `created_by_user_id` | bigint unsigned | FK → users.id, NULLABLE, NULL ON DELETE | Who created the draft |
| `published_by_user_id` | bigint unsigned | FK → users.id, NULLABLE, NULL ON DELETE | Who published it |
| `created_at` / `updated_at` | timestamp | - | Timestamps |

### 35. **learner_terms_acceptances** (added 2026-11-25)

A learner tapping "I agree" on the app's terms screen (`POST /api/v1/student/terms/accept`). The legal record that replaces the GoRoadie agreement. Web checkout does **not** write here — its tick box accepts the separate long `/terms-of-service` page and only sets `students.terms_accepted`.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY, AUTO_INCREMENT | Acceptance ID |
| `student_id` | bigint unsigned | FK → students.id, CASCADE ON DELETE | The learner (students are soft-deleted, so rows survive staff delete) |
| `learner_terms_version_id` | bigint unsigned | FK → learner_terms_versions.id, RESTRICT ON DELETE | Exact version accepted |
| `accepted_at` | timestamp | NOT NULL | Server time of acceptance (UTC; shown in Europe/London) |
| `platform` | varchar(10) | NOT NULL | `ios` or `android` |
| `app_version` | varchar(30) | NULLABLE | App version string sent by the app, e.g. `2.4.1` |
| `created_at` / `updated_at` | timestamp | - | Timestamps |

**Indexes:** unique `(student_id, learner_terms_version_id)` (`lta_student_version_unique`), index `(student_id, accepted_at)`

**Relationships:** `Student` hasMany `learnerTermsAcceptances`, hasOne `latestLearnerTermsAcceptance`; `LearnerTermsVersion` hasMany `acceptances`.

**Shown in:** CRM pupil profile header ("Terms accepted: v1.0, 28 Oct 2026 14:02" / "Terms not accepted") and the Students CSV export (`GET /pupils/export`).

---

### 36. **gift_voucher_purchases** (added 2026-12-07, Gift vouchers V1)

One row per attempt to buy a gift voucher on the public page (`/gift-vouchers/buy`). Created **before** Stripe Checkout; it is not a voucher. The voucher only exists once Stripe confirms payment.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | uuid | PRIMARY KEY | Sent to Stripe as `metadata.gift_voucher_purchase_id` |
| `amount_pence` | unsigned int | NOT NULL | One of the fixed amounts (`config/gift_vouchers.php`) |
| `stripe_price_id` | varchar(255) | NOT NULL | Stripe Price used (Sam's products) |
| `buyer_name` / `buyer_email` | varchar | NOT NULL | Buyer (no DRIVE account needed) |
| `send_as_gift` | boolean | DEFAULT false | Email the voucher to the recipient instead of the buyer |
| `recipient_name` / `recipient_email` | varchar | NULLABLE | Required when `send_as_gift` |
| `message` | text | NULLABLE | Plain-text personal message (max `gift_vouchers.message_max_length`, default 500) |
| `status` | varchar(20) | DEFAULT 'pending', INDEX | `pending`, `paid`, `expired` (`App\Enums\GiftVoucherPurchaseStatus`) |
| `stripe_checkout_session_id` | varchar | NULLABLE, UNIQUE | Checkout Session |
| `stripe_payment_intent_id` | varchar | NULLABLE, INDEX | Set when paid |
| `paid_at` / `expired_at` | timestamp | NULLABLE | |

**Relationships:** hasOne `GiftVoucher`.

---

### 37. **gift_vouchers** (added 2026-12-07)

A paid voucher and its code. `gift_voucher_purchase_id` and `stripe_checkout_session_id` are UNIQUE, so one Stripe payment can only ever create one voucher (fulfilment also locks the purchase row).

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY | |
| `gift_voucher_purchase_id` | uuid | UNIQUE, FK → gift_voucher_purchases.id | |
| `code` | char(8) | UNIQUE | Random, alphabet `ABCDEFGHJKLMNPQRSTUVWXYZ23456789` (no O/0/I/1). Valid until `expires_at` |
| `amount_pence` | unsigned int | NOT NULL | Value paid |
| `remaining_pence` | unsigned int | NOT NULL | Unclaimed: full value less refunds. Claimed: what is left of the learner's credit lot for this voucher |
| `refunded_pence` | unsigned int | DEFAULT 0 | Refunded through Stripe |
| `expired_pence` | unsigned int | DEFAULT 0 | Value that lapsed at expiry (unclaimed value, or the learner's unspent credit from it). Added 2026-12-10 |
| `status` | varchar(20) | DEFAULT 'unclaimed', INDEX | `unclaimed`, `claimed` (claimed / partly spent), `spent`, `cancelled`, `expired` (added 2026-12-10) |
| `stripe_checkout_session_id` | varchar | UNIQUE | |
| `stripe_payment_intent_id` | varchar | NULLABLE, INDEX | Used for refunds and search |
| `claimed_by_student_id` | bigint unsigned | NULLABLE, FK → students.id (SET NULL) | |
| `claimed_at` | timestamp | NULLABLE | |
| `cancelled_at` / `cancelled_by_user_id` / `cancellation_reason` | | NULLABLE | |
| `voucher_emailed_at` / `receipt_emailed_at` | timestamp | NULLABLE | Set once sent; the reconcile command retries unsent emails |
| `purchased_at` | timestamp | INDEX | When Stripe confirmed payment |
| `expires_at` | timestamp | NULLABLE, INDEX | `purchased_at` + `gift_vouchers.validity_months` (12). Claimed credit keeps this date. NULL on rows created before 2026-12-10 (never expire). Added 2026-12-10 |
| `expired_at` | timestamp | NULLABLE | When `gift-vouchers:expire` (hourly) lapsed it. Added 2026-12-10 |

**Relationships:** belongsTo `GiftVoucherPurchase`, `claimedBy` Student, `cancelledBy` User; hasMany `GiftVoucherEvent`; hasOne `LearnerCreditLot`.

---

### 38. **gift_voucher_events** (added 2026-12-07)

Audit log for a voucher (GV-24): purchased, emailed, resent, claimed, cancelled, refunded, expired (unclaimed vouchers only; lapsed claimed credit is a `learner_credit_entries` `expired` row).

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY | |
| `gift_voucher_id` | bigint unsigned | FK → gift_vouchers.id (CASCADE) | |
| `type` | varchar(40) | INDEX | `App\Enums\GiftVoucherEventType` |
| `amount_pence` | unsigned int | NULLABLE | |
| `actor_user_id` | bigint unsigned | NULLABLE, FK → users.id (SET NULL) | Staff member, when a person did it |
| `actor_source` | varchar(20) | NOT NULL | `learner`, `staff`, `system`, `stripe`, `buyer` (`App\Enums\CreditActorSource`) |
| `reason` | varchar(500) | NULLABLE | Required for cancel / refund |
| `stripe_reference` | varchar | NULLABLE | Payment intent / refund id |
| `metadata` | json | NULLABLE | e.g. `{ "to": "email" }` for sends |

---

### 39. **learner_credit_accounts** (added 2026-12-07)

One per learner. **This row is locked (`SELECT … FOR UPDATE`) for every credit change**, so two checkouts at once can't spend the same credit. Unsigned columns: the balance can never go below zero.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY | |
| `student_id` | bigint unsigned | UNIQUE, FK → students.id | |
| `available_pence` | unsigned int | DEFAULT 0 | Spendable balance (what the app shows) |
| `reserved_pence` | unsigned int | DEFAULT 0 | Set aside for checkouts still being paid |

**Relationships:** belongsTo `Student` (`Student::learnerCreditAccount()`); hasMany `LearnerCreditLot`, `LearnerCreditEntry`.

---

### 40. **learner_credit_lots** (added 2026-12-07)

Where the credit came from: one lot per claimed voucher, manual add, or grace return after a cancellation. Spending takes from the lot that expires soonest first (then oldest), so each voucher's remaining balance is known. Lots past `expires_at` are lapsed by `ExpireLearnerCreditAction` (hourly command, before every reserve, after every release, and on balance reads).

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY | |
| `learner_credit_account_id` | bigint unsigned | FK | |
| `source` | varchar(20) | NOT NULL | `voucher`, `manual`, or `restored` (credit returned after a cancellation when the original lot had expired or had under 30 days left) |
| `gift_voucher_id` | bigint unsigned | NULLABLE, UNIQUE, FK → gift_vouchers.id | Voucher lots |
| `original_pence` | unsigned int | NOT NULL | |
| `remaining_pence` | unsigned int | NOT NULL | Not yet set aside or spent |
| `created_by_user_id` | bigint unsigned | NULLABLE, FK → users.id (SET NULL) | Owner, for manual adds |
| `reason` | varchar(500) | NULLABLE | Manual add reason |
| `expires_at` | timestamp | NULLABLE | Voucher lots: the voucher's `expires_at`. Manual: created + 12 months. Restored: cancellation + 30 days. NULL = never expires (only rows created before 2026-12-10). Added 2026-12-10 |

Indexes: `learner_credit_lots_account_remaining_index` (`learner_credit_account_id`, `remaining_pence`), `learner_credit_lots_account_expires_index` (`learner_credit_account_id`, `expires_at`).

---

### 41. **learner_credit_allocations** (added 2026-12-07)

Which lots pay for which order. `reserved` while the learner pays, then `spent` when the order is confirmed or `released` back to the lots (payment failed / abandoned / hold expired / cancelled unpaid).

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY | |
| `order_id` | bigint unsigned | FK → orders.id | |
| `learner_credit_lot_id` | bigint unsigned | FK → learner_credit_lots.id | |
| `amount_pence` | unsigned int | NOT NULL | |
| `restored_pence` | unsigned int | DEFAULT 0 | Returned after cancellations with enough notice (GV-15) |
| `status` | varchar(20) | INDEX | `reserved`, `spent`, `released` |

Index: (`order_id`, `status`).

---

### 42. **learner_credit_entries** (added 2026-12-07)

The learner's credit ledger and audit log (GV-10, GV-20, GV-24). One row per change, with the balance after it.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | bigint unsigned | PRIMARY KEY | |
| `learner_credit_account_id` | bigint unsigned | FK | |
| `type` | varchar(30) | INDEX | `claimed`, `manual_added`, `reserved`, `released`, `spent`, `restored`, `voucher_cancelled`, `voucher_refunded`, `expired` (added 2026-12-10) |
| `amount_pence` | unsigned int | NOT NULL | Always positive; direction comes from `type` |
| `available_after_pence` / `reserved_after_pence` | unsigned int | NOT NULL | Balance after this entry |
| `gift_voucher_id` | bigint unsigned | NULLABLE, FK (SET NULL) | |
| `order_id` | bigint unsigned | NULLABLE, FK (SET NULL) | |
| `lesson_id` | bigint unsigned | NULLABLE, FK (SET NULL) | Restores |
| `actor_user_id` | bigint unsigned | NULLABLE, FK → users.id (SET NULL) | |
| `actor_source` | varchar(20) | NOT NULL | `App\Enums\CreditActorSource` |
| `reason` | varchar(500) | NULLABLE | |
| `metadata` | json | NULLABLE | |

Indexes: `learner_credit_entries_account_created_index` (`learner_credit_account_id`, `created_at`), (`type`, `created_at`).

---

### Orders Table — Gift Credit Field (added 2026-12-07)

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `credit_applied_pence` | unsigned int | DEFAULT 0 | Learner gift credit set aside / spent on this order. `total_price_pence` is unchanged; Stripe charges `total_price_pence - credit_applied_pence` (`Order::amountDueByCardPence()`). Only learner self-service pay-in-full orders; never weekly, cash or payment links |

---


## Key Business Flows

### 1. Student Purchase Flow (Upfront Payment)

1. Student selects a package
2. Creates order with `payment_mode = 'upfront'` and `status = 'pending'`
3. Redirects to Stripe Checkout
4. Webhook `checkout.session.completed` updates order to `status = 'active'`
5. Creates N lessons (where N = package's `lessons_count`)
6. Assigns instructor to order and lessons

### 2. Student Purchase Flow (Weekly Payment)

1. Student selects a package and weekly payment
2. Creates order with `payment_mode = 'weekly'` and `status = 'pending'`
3. Creates Stripe Subscription
4. Webhook `checkout.session.completed` updates order to `status = 'active'`
5. Creates N lessons with corresponding `LessonPayment` records
6. Each week, Stripe charges the student and fires `invoice.paid` webhook
7. Webhook updates `LessonPayment.status = 'paid'`

### 2a. Pass Your Test Guarantee (Booking Form)

1. Step 6 (payment) shows the add-on next to the payment mode choice. The learner's tick is posted with the payment form (`test_pass_guarantee`) and stored in the enquiry as `steps.step6.test_pass_guarantee` before the order is built. Step 5 (summary) only notes that it's free when paid in full.
2. Step 6 `CreateOrderFromEnquiryAction` resolves it with `TestPassGuarantee::resolveForEnquiry()`:
   - 10+ booked hours and paid in full → `includes_test_pass_guarantee = true`, `test_pass_guarantee_pence = 0` (free, tick ignored)
   - Otherwise, ticked → `includes_test_pass_guarantee = true`, `test_pass_guarantee_pence = 5000`, added to `total_price_pence`
   - Otherwise → not included
3. The student is flagged (`students.test_pass_guarantee_at`, `test_pass_guarantee_order_id`) by `GrantTestPassGuaranteeAction` once payment is confirmed:
   - Upfront: `checkout.session.completed` / `payment_intent.succeeded` webhooks, and the onboarding checkout success redirect
   - Weekly: `invoice.paid` for the lesson payment with `test_pass_guarantee_pence > 0`
4. The grant is idempotent: the first one wins.

### 3. Lesson Completion & Payout Flow

1. Instructor marks lesson as completed (`status = 'completed'`, sets `completed_at`)
2. System verifies lesson payment is received
3. Creates `Payout` record with `status = 'pending'`
4. Transfers funds to instructor's Stripe Connect account
5. Webhook `transfer.created` updates `Payout.status = 'paid'`

### 4. Instructor Onboarding Flow

1. Instructor registers (creates User with `role = 'instructor'`)
2. Creates Instructor record with default flags (all false)
3. Redirects to Stripe Connect onboarding
4. Webhook `account.updated` updates Instructor fields:
   - `onboarding_complete = true`
   - `charges_enabled = true`
   - `payouts_enabled = true`

### 5. Bulk Lesson Reschedule Flow (Drag-and-Drop)

When an admin drags a lesson on the calendar that has future un-signed-off siblings in the same order, they're prompted: *"Move just this lesson, or this and N future lessons in this booking?"* If they pick "all", the dragged lesson is the **anchor** and every future sibling snaps to the same day-of-week/time at weekly intervals from the new anchor date.

1. Admin drags a calendar item containing a lesson booking. Frontend reads `future_siblings_count` from the calendar payload (computed in `GetInstructorCalendarAction` from the lesson's order siblings).
2. If count > 0 → modal prompt; else → existing single-item behaviour.
3. POST to `PUT /instructors/{id}/calendar/items/{calendarItem}` with `apply_to_future_in_order: true`.
4. `MoveLessonAndFutureSiblingsAction` runs in a DB transaction:
   - Resolves siblings: `order_id = anchor.order_id AND date > anchor.original_date AND status != COMPLETED AND no Payout row`.
   - Calls the existing `UpdateCalendarItemAction` for the anchor (moves calendar_item to new Calendar via `Calendar::firstOrCreate`, updates start/end times, `syncLessonDates` updates the lesson row, `syncTravelBlock` shifts the travel item).
   - For each sibling (chronologically), `new_date = anchor_new_date + (index × 7 days)` with `start_time` and `end_time` matching the anchor's new times. Calls `UpdateCalendarItemAction` for each.
5. After commit:
   - Two `activity_logs` rows (student + instructor) with metadata `{order_id, anchor_lesson_id, affected_lesson_ids, old_date, old_start_time, old_end_time, new_date, new_start_time, new_end_time, moved_by_user_id}`.
   - Two queued summary notifications: `LessonsBulkRescheduledStudentNotification`, `LessonsBulkRescheduledInstructorNotification`. **One email per party**, NOT one per lesson.
6. **Single-mode** (the existing path) is unchanged: `InstructorService::updateCalendarItem` continues to fire per-lesson `LessonRescheduledNotification` for the dragged item only.

Clashes with the destination diary are tolerated — the calendar already supports overlapping items. No schema changes, no migrations.

### 6. Student Transfer Flow (Owner Only)

Moves a student from one instructor to another. No money is moved at transfer time — Stripe routing happens later when each lesson is signed off, based on the lesson row's current `instructor_id`. Past completed lessons and their `Payout` records stay attached to the original instructor (immutable financial history).

1. Owner picks a Student and a destination Instructor on `/student-transfers`. Destination dropdown is filtered to instructors with `payouts_enabled = true AND stripe_account_id IS NOT NULL` so the next lesson sign-off can complete a Stripe Transfer.
2. In a single DB transaction:
   - All future lessons (`date >= today AND no Payout record`) currently with the source instructor are re-pointed: `lessons.instructor_id` → destination.
   - `students.instructor_id` → destination.
3. **`orders.instructor_id` is intentionally NOT updated** — it records who originated the sale (sales attribution) and stays as historical fact. Money attribution is handled per-lesson via `Payout.instructor_id`.
4. Three `activity_logs` rows are written (polymorphic) with shared metadata `{from_instructor_id, to_instructor_id, transferred_by_user_id, affected_lesson_ids, clashing_lesson_ids}`:
   - On the Student (`category = 'instructor_transfer'`)
   - On the source Instructor (`category = 'student_lost'`)
   - On the destination Instructor (`category = 'student_gained'`)
5. Three queued email notifications fire (student, source instructor, destination instructor). The destination instructor's email lists any lessons that clash with their existing diary so they can rebook.
6. **Sign-off mechanics enforce correctness automatically:**
   - Weekly lessons cannot be signed off until paid → no orphaned earnings on moved lessons.
   - `CreateLessonPayoutAction` reads `$lesson->instructor` at the moment of sign-off → the source instructor cannot draw down on a lesson now owned by the destination.

No new tables and no schema changes — the feature reuses `lessons.instructor_id`, `students.instructor_id`, and `activity_logs`.

---

## Data Integrity Rules

1. **Cascading Deletes:**
   - Deleting a User cascades to Instructor/Student profiles
   - Deleting a Student hard-deletes cascaded Orders (and therefore Lessons, LessonPayments, and Payouts). Staff must never hard-delete a student row; use SoftDeletes + login lock instead.
   - Deleting an Order cascades to all Lessons
   - Deleting a Lesson cascades to LessonPayments and Payouts
   - Deleting a Package cascades to Orders and SlotOffers. Never hard-delete a package row; deactivate it (`active = false`) so payment history stays intact.

2. **Nullable Foreign Keys:**
   - `packages.instructor_id` - NULL = platform package
   - `students.instructor_id` - Student may not have assigned instructor yet

3. **Price Storage:**
   - All prices stored in pence (integer) to avoid floating-point precision issues

4. **Uniqueness Constraints:**
   - `users.email` - Each email can only have one account
   - `instructors.user_id` - One instructor profile per user
   - `students.user_id` - One student profile per user
   - `payouts.lesson_id` - One payout per lesson
   - `webhook_events.stripe_event_id` - Prevent duplicate webhook processing

---

## Indexes for Performance

- **users:** `email` (unique), `stripe_customer_id`
- **instructors:** `stripe_account_id`, `(latitude, longitude)` composite named `instructors_coordinates_index`
- **students:** `instructor_id`
- **packages:** `(active, instructor_id)` composite
- **orders:** `(student_id, status)`, `(instructor_id, status)` composites
- **lessons:** `(order_id, status)`, `instructor_id`, `calendar_item_id`
- **lesson_payments:** `(lesson_id, status)` composite
- **payouts:** `(instructor_id, status)` composite
- **activity_logs:** `(loggable_type, loggable_id, deleted_at)` composite named `activity_logs_loggable_index`, `category`, `created_at`
- **contacts:** `(contactable_type, contactable_id)` composite named `contacts_contactable_index`
- **notes:** `(noteable_type, noteable_id, deleted_at)` composite named `notes_noteable_index`
- **webhook_events:** `type`
- **enquiries:** None (uses UUID primary key)
- **locations:** `postcode_sector`
- **calendars:** Unique constraint on `(instructor_id, date)`
- **calendar_items:** `recurrence_group_id`
- **messages:** `from`, `to`
- **resource_folders:** `parent_id`, `visibility`, unique on `(parent_id, slug)`
- **resources:** `resource_folder_id`
- **student_pickup_points:** `student_id`
- **student_checklist_items:** `student_id`, unique on `(student_id, key)`
- **sessions:** `user_id`, `last_activity`
- **jobs:** `queue`

---

## Notes for LLM Understanding

1. **Multi-tenancy:** The system supports multiple instructors, each with their own students and packages.

2. **Payment Flexibility:** Students can choose between upfront payment (single charge) or weekly payments (subscription).

3. **Stripe Integration:** Heavy integration with Stripe for:
   - Customer management (`stripe_customer_id`)
   - Connect accounts (`stripe_account_id`)
   - Payment Intents (upfront)
   - Subscriptions (weekly)
   - Transfers (payouts)

4. **Status Tracking:** Multiple status enums track the lifecycle of orders, lessons, payments, and payouts.

5. **Money Handling:** All monetary values stored in pence (smallest currency unit) as integers to prevent precision errors.

6. **Webhook Idempotency:** `webhook_events` table ensures each Stripe event is processed exactly once.

---

## Mock Test System Tables

### mock_test_questions

Theory test question bank imported from DVSA Excel files. 1,462 rows (as of 2026-11-20):
- **`Car` (758): the only bank pupils get.** Source of truth is the DVSA "Car (Cat B) QB Feb 2026" spreadsheet (`database/seeders/data/car-cat-b-qb-feb-2026.xlsx`), which has 445 `AB` (shared car/motorcycle) and 313 `BB` (car-only) codes. Sync with `php artisan mock-tests:import-car-bank [path] [--dry-run]`. It upserts by `item_code`, sets `category = Car` and never deletes. `MockTestQuestion::scopeInBank()` / `BANK_CATEGORY` is the filter every pupil-facing query uses.
- **`Motorcycle` (165 `AA`), `LGV-PCV` (485), `ADI` (54): kept but unused**, so past `mock_test_answers` still resolve. No data migration, no schema change.
- Image URLs are `{MOCK_TEST_IMAGE_BASE_URL}/{category}/{file}`, so every Car question loads images from the bucket's `Car/` folder (all 312 present).

| Column | Type | Nullable | Description |
|--------|------|----------|-------------|
| id | bigint PK | No | Auto-increment |
| item_code | varchar(20) | No | Original question code (e.g. AB2001). Unique index. |
| category | varchar(50) | No | Top-level category: Car, ADI, Motorcycle, LGV-PCV. Indexed. Only `Car` is served to pupils (see above). |
| topic | varchar(100) | No | Sub-category/topic (e.g. "Alertness", "Road and traffic signs"). Indexed. |
| stem | text | No | The question text |
| option_a | text | Yes | Option A text (null if image-only option) |
| option_b | text | Yes | Option B text |
| option_c | text | Yes | Option C text |
| option_d | text | Yes | Option D text |
| correct_answer | char(1) | No | A, B, C, or D |
| explanation | text | Yes | Explanation shown after answering |
| stem_image | varchar(255) | Yes | Image filename for the question |
| option_a_image | varchar(255) | Yes | Image filename for option A |
| option_b_image | varchar(255) | Yes | Image filename for option B |
| option_c_image | varchar(255) | Yes | Image filename for option C |
| option_d_image | varchar(255) | Yes | Image filename for option D |
| created_at | timestamp | Yes | |
| updated_at | timestamp | Yes | |

**Relationships:** HasMany → MockTestAnswer

### mock_tests

One row per test attempt by a student. Stores the final score and pass/fail result.

| Column | Type | Nullable | Description |
|--------|------|----------|-------------|
| id | bigint PK | No | Auto-increment |
| student_id | bigint FK | No | References students.id. Cascade on delete. |
| category | varchar(50) | No | Which question bank was used. Indexed. |
| mode | varchar(20) | No | `mock` or `practice` (default `mock`). Indexed. Practice runs are excluded from summary stats, dashboard stats, and badges, and are never pass/fail. Added 2026-07-14 (`add_mode_to_mock_tests_table`). |
| topic | varchar(100) | Yes | If filtered to a specific topic (null = mixed). Indexed. |
| total_questions | smallint unsigned | No | Number of questions (default 50) |
| correct_answers | smallint unsigned | No | Final correct count (default 0) |
| passed | boolean | No | Mock mode: score >= ceil(86% of total_questions) — 43/50 on a full test. Always false for practice mode (API serialises it as null). |
| started_at | timestamp | No | When the test was started |
| completed_at | timestamp | Yes | When submitted (null = in progress) |
| created_at | timestamp | Yes | |
| updated_at | timestamp | Yes | |

**Indexes:** (student_id, completed_at) composite index for summary queries; mode index.
**Relationships:** BelongsTo → Student, HasMany → MockTestAnswer

### mock_test_answers

Individual answers per test. Enables category performance tracking and test review.

| Column | Type | Nullable | Description |
|--------|------|----------|-------------|
| id | bigint PK | No | Auto-increment |
| mock_test_id | bigint FK | No | References mock_tests.id. Cascade on delete. |
| mock_test_question_id | bigint FK | No | References mock_test_questions.id. Cascade on delete. |
| selected_answer | char(1) | No | What the student chose (A/B/C/D) |
| is_correct | boolean | No | Whether the answer was correct |
| created_at | timestamp | Yes | |
| updated_at | timestamp | Yes | |

**Unique constraint:** (mock_test_id, mock_test_question_id) — one answer per question per test.
**Relationships:** BelongsTo → MockTest, BelongsTo → MockTestQuestion

---

### hazard_perception_videos

Hazard perception video clips. Each clip has 1 or 2 developing hazards; each hazard's scoring is defined by explicit per-score time blocks in `hazard_perception_scoring_zones`. Videos are categorised by category (Car, ADI, Motorcycle, LGV-PCV) and topic for filtered browsing. Admin-uploaded files are stored on the `s3` disk (Laravel Cloud bucket `drivecrm_main`, **public** bucket-level visibility — R2 has no per-object ACLs) with their path in the URL columns; API resources resolve paths to permanent public URLs (`AWS_URL` + path) at serialization time (full http(s) values pass through unchanged).

| Column | Type | Nullable | Description |
|--------|------|----------|-------------|
| id | bigint PK | No | Auto-increment |
| title | varchar(255) | No | Video title |
| description | text | Yes | Brief description of the clip scenario |
| category | varchar(50) | No | Category: Car, ADI, Motorcycle, LGV-PCV |
| topic | varchar(100) | No | Topic within category (e.g., Junctions, Roundabouts) |
| video_url | varchar(255) | No | S3 path (admin uploads) or full URL (legacy) to the video file |
| duration_seconds | int unsigned | No | Video length in seconds |
| is_double_hazard | boolean | No | Whether this clip has two hazards (default false) |
| thumbnail_url | varchar(255) | Yes | Optional thumbnail image path/URL |
| has_recap | boolean | No | Whether a recap (explainer) step exists — the app skips the recap when false (default false) |
| recap_video_url | varchar(255) | Yes | Explainer video offered after the clip is completed |
| created_at | timestamp | Yes | |
| updated_at | timestamp | Yes | |

**Indexes:** category, topic, is_double_hazard
**Relationships:** HasMany → HazardPerceptionScoringZone, HasMany → HazardPerceptionAttempt, BelongsToMany → HazardPerceptionTest (via hazard_perception_test_videos)

> **Migration note (2026-07-29):** `hazard_1_start/end` and `hazard_2_start/end` were dropped in `refactor_hazard_perception_videos_scoring_columns`. Existing windows were backfilled into `hazard_perception_scoring_zones` as 5 equal bands, preserving the previous scoring behaviour.

### hazard_perception_scoring_zones

Explicit scoring time blocks per video hazard: one row per score value (5 → 1), each with its own start/end time. A tap inside a zone earns that zone's points; outside every zone scores 0. Replaces the old computed 5-equal-bands scoring.

| Column | Type | Nullable | Description |
|--------|------|----------|-------------|
| id | bigint PK | No | Auto-increment |
| hazard_perception_video_id | bigint FK | No | References hazard_perception_videos.id. Cascade on delete. |
| hazard_number | tinyint unsigned | No | 1 or 2 (double hazard clips) (default 1) |
| score | tinyint unsigned | No | Points awarded for a tap inside this zone (1-5) |
| start_seconds | decimal(6,2) | No | Seconds into video when this scoring zone opens |
| end_seconds | decimal(6,2) | No | Seconds into video when this scoring zone closes |
| created_at / updated_at | timestamp | Yes | |

**Unique constraint:** (hazard_perception_video_id, hazard_number, score) `hp_scoring_zones_video_hazard_score_unique` — one block per score per hazard.
**FK name:** `hp_scoring_zones_video_id_foreign` — shortened like `hp_test_videos_*`; the auto-generated name exceeds MySQL's 64-char identifier limit.
**Relationships:** BelongsTo → HazardPerceptionVideo

### hazard_perception_attempts

Records each student attempt at a hazard perception video. Stores response times and calculated scores per hazard.

An attempt is either a **practice** attempt (`hazard_perception_test_id` null) or part of a **test session** (`hazard_perception_test_id` set). Score stats (summary average/best, resource-dashboard hazard stats, `perfect_hazard` badge) count TEST attempts only — practice runs never set a personal best.

Scoring: Each hazard has explicit scoring zones (see `hazard_perception_scoring_zones`) — one time block per score, 5 points (earliest) down to 1 point (latest). A tap inside a zone earns that zone's points; outside every zone = 0. Single hazard clips max 5 points, double hazard clips max 10 points.

| Column | Type | Nullable | Description |
|--------|------|----------|-------------|
| id | bigint PK | No | Auto-increment |
| student_id | bigint FK | No | References students.id. Cascade on delete. |
| hazard_perception_video_id | bigint FK | No | References hazard_perception_videos.id. Cascade on delete. |
| hazard_perception_test_id | bigint FK | Yes | References hazard_perception_tests.id. Cascade on delete. Null = practice attempt. |
| hazard_1_response_time | decimal(6,2) | Yes | Seconds into video when student flagged hazard 1 (null = missed) |
| hazard_1_score | tinyint unsigned | No | Score 0-5 for hazard 1 (default 0) |
| hazard_2_response_time | decimal(6,2) | Yes | Seconds into video when student flagged hazard 2 (null = missed or single hazard) |
| hazard_2_score | tinyint unsigned | Yes | Score 0-5 for hazard 2 (null if single hazard clip) |
| total_score | tinyint unsigned | No | Combined score: h1 + h2 (max 5 single, max 10 double) |
| completed_at | timestamp | Yes | When attempt was completed |
| created_at | timestamp | Yes | |
| updated_at | timestamp | Yes | |

**Indexes:** (student_id, hazard_perception_video_id) composite index, hazard_perception_test_id (`hp_attempts_test_id_foreign`)
**Relationships:** BelongsTo → Student, BelongsTo → HazardPerceptionVideo, BelongsTo → HazardPerceptionTest

### hazard_perception_tests

A test-mode session: the server randomly selects N videos (default 14, `config('hazard_perception.videos_per_test')`, optionally filtered by topic) and the student completes them one after another. The selection and playback order are persisted in `hazard_perception_test_videos` so the test can be resumed and cannot be re-rolled. Submitting the final video sets `completed_at` and rolls `total_score` up from the attempts.

| Column | Type | Nullable | Description |
|--------|------|----------|-------------|
| id | bigint PK | No | Auto-increment |
| student_id | bigint FK | No | References students.id. Cascade on delete. |
| topic | varchar(100) | Yes | Topic filter used when the test was generated (null = whole bank) |
| total_videos | tinyint unsigned | No | Number of clips selected at start (≤ configured count if the bank is smaller) |
| total_score | smallint unsigned | No | Sum of attempt scores, rolled up on completion (default 0) |
| max_score | smallint unsigned | No | Fixed at start: 5 per single-hazard clip + 10 per double (default 0) |
| started_at | timestamp | No | When the test was started |
| completed_at | timestamp | Yes | Set when the final video is submitted |
| created_at | timestamp | Yes | |
| updated_at | timestamp | Yes | |

**Indexes:** topic, (student_id, completed_at) composite index
**Relationships:** BelongsTo → Student, BelongsToMany → HazardPerceptionVideo (via hazard_perception_test_videos, withPivot position), HasMany → HazardPerceptionAttempt

### hazard_perception_test_videos

Pivot: the videos selected for a test session, in playback order.

| Column | Type | Nullable | Description |
|--------|------|----------|-------------|
| id | bigint PK | No | Auto-increment |
| hazard_perception_test_id | bigint FK | No | References hazard_perception_tests.id. Cascade on delete. |
| hazard_perception_video_id | bigint FK | No | References hazard_perception_videos.id. Cascade on delete. |
| position | tinyint unsigned | No | 1-based playback order within the test |
| created_at / updated_at | timestamp | Yes | |

**Unique constraints:** (test_id, video_id) `hp_test_videos_test_video_unique`, (test_id, position) `hp_test_videos_test_position_unique`. FK/index names are shortened (`hp_test_videos_*`) — the auto-generated names exceed MySQL's 64-char identifier limit.

## Progress Tracker Tables

Per-instructor progress tracking framework. Each instructor owns their own editable copy of a default template (seeded from `config/progress_tracker.php` on instructor creation and via `php artisan progress-tracker:backfill`). Students are scored 1–5 on each subcategory. Soft deletes on categories/subcategories preserve historical student scores while removing the items from the instructor's editable framework.

### progress_categories

Top-level progress-tracker category, owned by a single instructor.

| Column | Type | Nullable | Description |
|--------|------|----------|-------------|
| id | bigint PK | No | Auto-increment |
| instructor_id | bigint FK | No | References instructors.id. Cascade on delete. |
| name | varchar(100) | No | Category name (e.g. "Junctions") |
| sort_order | int unsigned | No | Display order within the instructor's framework (default 0) |
| created_at / updated_at | timestamp | Yes | |
| deleted_at | timestamp | Yes | Soft delete — hides from framework but keeps history |

**Indexes:** (instructor_id, sort_order) composite
**Relationships:** BelongsTo → Instructor, HasMany → ProgressSubcategory

### progress_subcategories

Second-level item inside a category. Scoring happens at this level.

| Column | Type | Nullable | Description |
|--------|------|----------|-------------|
| id | bigint PK | No | Auto-increment |
| progress_category_id | bigint FK | No | References progress_categories.id. Cascade on delete. |
| name | varchar(100) | No | Subcategory name (e.g. "Left Turn") |
| sort_order | int unsigned | No | Display order within the category (default 0) |
| created_at / updated_at | timestamp | Yes | |
| deleted_at | timestamp | Yes | Soft delete — hides from framework but keeps history |

**Indexes:** (progress_category_id, sort_order) composite
**Relationships:** BelongsTo → ProgressCategory, HasMany → StudentProgress

### student_progress

One row per (student, subcategory) pair. Upserted on save — no history is kept.

| Column | Type | Nullable | Description |
|--------|------|----------|-------------|
| id | bigint PK | No | Auto-increment |
| student_id | bigint FK | No | References students.id. Cascade on delete. |
| progress_subcategory_id | bigint FK | No | References progress_subcategories.id. Cascade on delete. |
| score | tinyint unsigned | No | 1 = Introduced, 2 = Instructed, 3 = Prompted, 4 = Seldom prompted, 5 = Independent |
| created_at / updated_at | timestamp | Yes | |

**Indexes:** UNIQUE (student_id, progress_subcategory_id) — also the upsert target
**Relationships:** BelongsTo → Student, BelongsTo → ProgressSubcategory
**Business rule:** `SaveStudentProgressAction` silently ignores attempts to score against a soft-deleted subcategory or one that does not belong to the student's current instructor.

---

## HMRC MTD Integration Tables (Phase 1: OAuth foundation)

These tables back the OAuth + Hello World round-trip against HMRC's sandbox. All HMRC token material is encrypted at rest via Laravel's `encrypted` cast on top of the application key.

### hmrc_oauth_states

Short-lived per-user CSRF + PKCE state for the in-flight OAuth handshake. One row is created at the start of an authorization request and deleted on successful exchange (or swept after expiry).

| Column | Type | Nullable | Description |
|--------|------|----------|-------------|
| id | bigint PK | No | Auto-increment |
| user_id | bigint FK | No | References users.id. Cascade on delete. |
| state | string | No | Opaque CSRF token returned by HMRC on callback. **Unique.** |
| code_verifier | text | No | PKCE verifier paired with the stored `state`. |
| scopes | json | No | Array of scopes requested for this authorization. |
| redirect_uri | string | No | Snapshot of the redirect URI used (must match the token exchange). |
| expires_at | timestamp | No | Typically ~10 minutes from creation. Indexed for sweep. |
| created_at | timestamp | Yes | Created timestamp. |

**Indexes:** UNIQUE (state); INDEX (expires_at)
**Relationships:** BelongsTo → User

### hmrc_tokens

The instructor's persistent HMRC OAuth token pair. Single row per user (UNIQUE on `user_id`). Access and refresh tokens are encrypted at rest.

| Column | Type | Nullable | Description |
|--------|------|----------|-------------|
| id | bigint PK | No | Auto-increment |
| user_id | bigint FK | No | References users.id. **Unique.** Cascade on delete. |
| access_token | text (encrypted) | No | Bearer token for HMRC API calls. ~4-hour lifetime. |
| refresh_token | text (encrypted) | No | Refresh token. ~18-month lifetime, rotated on every refresh. |
| token_type | string | No | Defaults to `bearer`. |
| scopes | json | No | Array of scopes currently granted by HMRC. |
| expires_at | timestamp | No | Access-token expiry. |
| refresh_expires_at | timestamp | No | Refresh-token expiry — instructor must re-auth after this. |
| last_refreshed_at | timestamp | Yes | Set every time the access token is refreshed. |
| last_expiry_warning_at | timestamp | Yes | Used by `MonitorHmrcTokenExpiry` to dedupe T-30/T-7 warnings. |
| connected_at | timestamp | No | First successful connection time (preserved across refreshes). |
| created_at / updated_at | timestamp | Yes | |

**Indexes:** UNIQUE (user_id)
**Relationships:** BelongsTo → User; HasMany → HmrcTokenRefreshLog

### hmrc_device_identifiers

Stable per-user device identifier used for HMRC's `Gov-Client-Device-ID` fraud-prevention header. **Persists across token churn** — kept in its own table so disconnect/reconnect does not mint a new device ID. Mirrored to a long-lived secure cookie (`hmrc_device_id`).

| Column | Type | Nullable | Description |
|--------|------|----------|-------------|
| id | bigint PK | No | Auto-increment |
| user_id | bigint FK | No | References users.id. **Unique.** Cascade on delete. |
| device_id | uuid | No | UUID generated client-side on first OAuth visit, mirrored server-side on first sight. |
| first_seen_at | timestamp | No | When the row was created. |
| last_seen_at | timestamp | No | Updated on every interactive HMRC action. |
| created_at / updated_at | timestamp | Yes | |

**Indexes:** UNIQUE (user_id)
**Relationships:** BelongsTo → User

### hmrc_token_refresh_logs

Append-only log of every refresh attempt for ops monitoring. Powers the failure-rate dashboard and per-user diagnostics.

| Column | Type | Nullable | Description |
|--------|------|----------|-------------|
| id | bigint PK | No | Auto-increment |
| user_id | bigint FK | No | References users.id. Cascade on delete. |
| outcome | enum | No | `success`, `failure_invalid_grant`, `failure_network`, `failure_other`. |
| error_code | string | Yes | HMRC error code if HMRC returned one. |
| attempted_at | timestamp | No | Time of the refresh attempt. |
| created_at / updated_at | timestamp | Yes | |

**Indexes:** INDEX (outcome, attempted_at)
**Relationships:** BelongsTo → User

### hmrc_client_fingerprints

Browser-side device fingerprint captured immediately before any interactive HMRC call requiring fraud-prevention headers. One row per `hmrc_token_id`; refreshed on each interactive submit-flow entry so the sent values reflect the device the instructor is actually using right now.

| Column | Type | Nullable | Description |
|--------|------|----------|-------------|
| id | bigint PK | No | Auto-increment |
| hmrc_token_id | bigint FK | No | Unique. References hmrc_tokens.id. Cascade on delete. |
| screens | json | No | Array of `{width, height, scaling-factor, colour-depth}` — one entry per monitor. |
| window_size | json | No | `{width, height}` of the browser window when captured. |
| timezone | json | No | `{iana, offset_minutes}` — server formats `UTC±hh:mm` for `Gov-Client-Timezone`. |
| browser_user_agent | text | No | `navigator.userAgent` from the originating browser, sent as `Gov-Client-Browser-JS-User-Agent`. |
| captured_at | timestamp | No | When the fingerprint was collected. Used to enforce freshness on submit flows. |
| created_at / updated_at | timestamp | Yes | |

**Constraints:** UNIQUE (hmrc_token_id)
**Relationships:** BelongsTo → HmrcToken (and via HmrcToken to User)
**Notes:** WEB_APP_VIA_SERVER does not require `Local-IPs`, `Browser-Plugins`, or `Browser-Do-Not-Track`, so we don't capture them. See `.claude/hmrc-fraud-headers.md`.

### hmrc_itsa_businesses

Cache of self-employment / property businesses returned by HMRC's Business Details API. Refreshed by `SyncHmrcItsaObligations` daily and on demand when the user opens the ITSA page.

| Column | Type | Nullable | Description |
|--------|------|----------|-------------|
| id | bigint PK | No | Auto-increment |
| user_id | bigint FK | No | References users.id. Cascade on delete. |
| instructor_id | bigint FK | Yes | References instructors.id. Null on delete (we keep the audit row even if the instructor profile is detached). |
| business_id | string(64) | No | HMRC's businessId. Indexed. |
| type_of_business | string(32) | No | `self-employment` / `uk-property` / `foreign-property`. |
| trading_name | string(160) | Yes | Business trading name. |
| accounting_type | string(16) | Yes | `CASH` / `ACCRUALS`. |
| commencement_date | date | Yes | When the business started. |
| cessation_date | date | Yes | When the business ended (if ceased). |
| latency_details | json | Yes | HMRC's `latencyDetails` block — opaque structure used by HMRC for back-period eligibility. |
| last_synced_at | timestamp | No | When this row was last refreshed from HMRC. |
| created_at / updated_at | timestamp | Yes | |

**Constraints:** UNIQUE (user_id, business_id)
**Relationships:** BelongsTo → User, BelongsTo → Instructor

### hmrc_itsa_obligations

Cached open and recently-fulfilled quarterly obligations. Drives the deadline countdown banner on the dashboard, the Phase 3f reminder cron, and the obligations list on the ITSA page.

| Column | Type | Nullable | Description |
|--------|------|----------|-------------|
| id | bigint PK | No | Auto-increment |
| user_id | bigint FK | No | References users.id. Cascade on delete. |
| business_id | string(64) | No | HMRC businessId. Indexed. |
| period_key | string(64) | No | HMRC's identifier for the obligation period. Indexed. |
| period_start_date | date | No | First day of the period. |
| period_end_date | date | No | Last day of the period. |
| due_date | date | No | When the quarterly update must be filed. |
| received_date | date | Yes | When HMRC marked the obligation fulfilled. |
| status | string(16) | No | `Open` / `Fulfilled`. |
| obligation_type | string(64) | No | Defaults to `Quarterly Update`. |
| last_reminder_sent_at | timestamp | Yes | Used by the reminder cron to dedupe sends within a 30/14/7/1-day upcoming window. Historical and overdue Open periods are not reminded. |
| last_synced_at | timestamp | No | When this row was last refreshed from HMRC. |
| created_at / updated_at | timestamp | Yes | |

**Constraints:** UNIQUE (user_id, business_id, period_key, obligation_type)
**Indexes:** INDEX (status, due_date)
**Relationships:** BelongsTo → User; soft-relates to HmrcItsaBusiness via (user_id, business_id).

### hmrc_itsa_quarterly_updates

Permanent audit record per quarterly submission. The row's current values represent the *latest* state of that period (post-amendments); the immutable history is in `hmrc_itsa_quarterly_update_revisions`.

| Column | Type | Nullable | Description |
|--------|------|----------|-------------|
| id | bigint PK | No | Auto-increment |
| user_id | bigint FK | No | References users.id. Cascade on delete. |
| instructor_id | bigint FK | Yes | References instructors.id. Null on delete. |
| business_id | string(64) | No | HMRC businessId. Indexed. |
| period_key | string(64) | No | HMRC's period identifier. Indexed. |
| period_start_date | date | No | First day of the period. |
| period_end_date | date | No | Last day of the period. |
| turnover_pence | bigInteger | No | Income — turnover in pence. Default 0. |
| other_income_pence | bigInteger | No | Income — other in pence. Default 0. |
| consolidated_expenses_pence | bigInteger | Yes | Mutually exclusive with itemised expense fields below. |
| cost_of_goods_pence | bigInteger | Yes | Itemised. |
| payments_to_subcontractors_pence | bigInteger | Yes | Itemised. |
| wages_and_staff_costs_pence | bigInteger | Yes | Itemised. |
| car_van_travel_expenses_pence | bigInteger | Yes | Itemised. |
| premises_running_costs_pence | bigInteger | Yes | Itemised. |
| maintenance_costs_pence | bigInteger | Yes | Itemised. |
| admin_costs_pence | bigInteger | Yes | Itemised. |
| business_entertainment_costs_pence | bigInteger | Yes | Itemised. |
| advertising_costs_pence | bigInteger | Yes | Itemised. |
| interest_on_bank_other_loans_pence | bigInteger | Yes | Itemised. |
| finance_charges_pence | bigInteger | Yes | Itemised. |
| irrecoverable_debts_pence | bigInteger | Yes | Itemised. |
| professional_fees_pence | bigInteger | Yes | Itemised. |
| depreciation_pence | bigInteger | Yes | Itemised. |
| other_expenses_pence | bigInteger | Yes | Itemised. |
| submission_id | string(128) | Yes | HMRC's submission identifier from the most recent successful submit/amend. |
| correlation_id | string(128) | Yes | HMRC's `X-CorrelationId` for support traceability. |
| submitted_at | timestamp | Yes | When the latest successful submit/amend completed. |
| request_payload | json | Yes | Last request JSON sent to HMRC. |
| response_payload | json | Yes | Last response JSON received from HMRC. |
| digital_records_attested_at | timestamp | Yes | Last time the user ticked the digital-records attestation. |
| digital_records_attested_by_user_id | bigint FK | Yes | Whoever clicked submit (supports staff-assisted submissions). Null on delete. |
| created_at / updated_at | timestamp | Yes | |

**Constraints:** UNIQUE (user_id, business_id, period_key)
**Relationships:** BelongsTo → User; BelongsTo → Instructor; HasMany → HmrcItsaQuarterlyUpdateRevision.

### hmrc_itsa_quarterly_update_revisions

Append-only audit trail for the 6-year retention requirement. Every successful submission writes revision 1; every amendment writes revision N+1; failed submissions/amendments are recorded too with `kind` = `failed_*`. **Never updated, never deleted.**

| Column | Type | Nullable | Description |
|--------|------|----------|-------------|
| id | bigint PK | No | Auto-increment |
| quarterly_update_id | bigint FK | No | References hmrc_itsa_quarterly_updates.id. Cascade on delete. |
| user_id | bigint FK | No | References users.id. Cascade on delete. |
| revision_number | unsigned int | No | 1, 2, 3, ... per parent row. |
| kind | string(32) | No | `submission`, `amendment`, `failed_submission`, `failed_amendment`. |
| request_payload | json | No | Exact payload sent to HMRC. |
| response_payload | json | Yes | Exact response received (null only if a network error prevented even getting one). |
| submission_id | string(128) | Yes | HMRC's submission identifier when present. |
| correlation_id | string(128) | Yes | HMRC's `X-CorrelationId`. |
| submitted_at | timestamp | No | When this revision was attempted. |
| submitted_by_user_id | bigint FK | No | Whoever clicked submit/amend. Cascade on user delete. |
| digital_records_attested_at | timestamp | Yes | Attestation timestamp captured per revision. |
| created_at / updated_at | timestamp | Yes | |

**Constraints:** UNIQUE (quarterly_update_id, revision_number)
**Indexes:** INDEX (user_id, submitted_at) — used by the audit-log export.
**Relationships:** BelongsTo → HmrcItsaQuarterlyUpdate, BelongsTo → User (twice — owner and submitter).

### hmrc_itsa_calculations

Triggered tax calculations (Phase 3.5). One row per `(user, calculation_id)`. HMRC issues a fresh calculationId for every trigger; we keep the history for audit and to let the user re-review prior calculations before submitting the final declaration. Phase 3.5 only triggers the `finalDeclaration` flavour, but the schema holds the other variants for future preview/in-year features.

| Column | Type | Nullable | Description |
|--------|------|----------|-------------|
| id | bigint PK | No | Auto-increment |
| user_id | bigint FK | No | References users.id. Cascade on delete. |
| nino | string(32) | No | Frozen at trigger time so a profile change doesn't break re-fetch. |
| tax_year | string(16) | No | HMRC's dash form, e.g. `2025-26`. |
| calculation_id | string(128) | No | HMRC's identifier returned by the trigger endpoint. |
| calculation_type | string(32) | No | Cast to `ItsaCalculationType` (`inYear`, `intentToCrystallise`, `crystallisation`, `finalDeclaration`). |
| status | string(16) | No | Cast to `ItsaCalculationStatus` (`pending`, `processed`, `errored`). |
| triggered_at | timestamp | No | When the trigger POST returned 202. |
| processed_at | timestamp | Yes | First time we observed `IS_PROCESSED`. |
| summary_payload | json | Yes | The `liabilityAndCalculation` block (or equivalent) from HMRC. |
| detail_payload | json | Yes | The full retrieve response, kept as the source for future drill-downs. |
| error_payload | json | Yes | HMRC `errors[]` when status is `errored`. |
| created_at / updated_at | timestamp | Yes | |

**Constraints:** UNIQUE (user_id, calculation_id)
**Indexes:** INDEX (calculation_id), INDEX (user_id, tax_year)
**Relationships:** BelongsTo → User; HasOne → HmrcItsaFinalDeclaration via `calculation_id`.

### hmrc_itsa_supplementary_data

Latest figures for each supplementary submission type per (user, tax year). HMRC accepts repeat PUTs that overwrite the previous figures — we mirror this by upserting on the unique key. The full v1 form payload lives in `payload` so adding new fields later doesn't require a migration.

| Column | Type | Nullable | Description |
|--------|------|----------|-------------|
| id | bigint PK | No | Auto-increment |
| user_id | bigint FK | No | References users.id. Cascade on delete. |
| tax_year | string(16) | No | HMRC's dash form, e.g. `2025-26`. |
| type | string(32) | No | Cast to `ItsaSupplementaryType` (`reliefs`, `disclosures`, `savings`, `dividends`, `individual_details`). |
| payload | json | No | Exact JSON we PUT to HMRC for this type. |
| submission_id | string(128) | Yes | When HMRC echoes one. |
| correlation_id | string(128) | Yes | HMRC's `X-CorrelationId`. |
| submitted_at | timestamp | Yes | Last successful PUT for this row. |
| response_payload | json | Yes | Last response body for the row. |
| created_at / updated_at | timestamp | Yes | |

**Constraints:** UNIQUE (user_id, tax_year, type)
**Relationships:** BelongsTo → User.

### hmrc_itsa_final_declarations

Permanent record of a Final Declaration submission. Created only on a successful `POST /final-declaration`. Failed attempts are reflected on the linked `hmrc_itsa_calculations` row's `error_payload` rather than as a row here. 6-year retention.

| Column | Type | Nullable | Description |
|--------|------|----------|-------------|
| id | bigint PK | No | Auto-increment |
| user_id | bigint FK | No | References users.id. Cascade on delete. |
| nino | string(32) | No | Frozen at submission time. |
| tax_year | string(16) | No | HMRC's dash form. |
| calculation_id | bigint FK | Yes | References hmrc_itsa_calculations.id. NullOnDelete. |
| submitted_at | timestamp | No | When HMRC accepted the declaration. |
| correlation_id | string(128) | Yes | HMRC's `X-CorrelationId` for audit. |
| request_payload | json | Yes | We POST an empty body — the calculationId we asserted is captured here for the audit trail. |
| response_payload | json | Yes | Full response body (HMRC returns 204 with headers; we capture what we have). |
| digital_records_attested_at | timestamp | Yes | Attestation timestamp captured at submit. |
| digital_records_attested_by_user_id | bigint FK | Yes | Whoever clicked submit. NullOnDelete. |
| created_at / updated_at | timestamp | Yes | |

**Constraints:** UNIQUE (user_id, tax_year)
**Relationships:** BelongsTo → User, BelongsTo → HmrcItsaCalculation (`calculation_id`), BelongsTo → User (`digital_records_attested_by_user_id`).

### hmrc_vat_obligations

Cached VAT obligations refreshed by the daily `SyncHmrcItsaObligations` cron (which despite its name covers both ITSA and VAT for connected, scope-granted instructors). Drives the open-obligations list and the deadline-reminder notifications.

| Column | Type | Nullable | Description |
|--------|------|----------|-------------|
| id | bigint PK | No | Auto-increment |
| user_id | bigint FK | No | References users.id. Cascade on delete. |
| vrn | string(9) | No | Indexed. The instructor's VAT number. |
| period_key | string(16) | No | HMRC's identifier for the period — used in submit/retrieve. |
| period_start_date | date | No | |
| period_end_date | date | No | |
| due_date | date | No | |
| received_date | date | Yes | Populated once HMRC marks the obligation `Fulfilled`. |
| status | string(16) | No | `Open` or `Fulfilled`. |
| last_reminder_sent_at | timestamp | Yes | Idempotency for the 30/14/7/1-day upcoming reminder cron. Overdue/historical Open periods are skipped. |
| last_synced_at | timestamp | No | Last sync from HMRC. |
| created_at / updated_at | timestamp | Yes | |

**Constraints:** UNIQUE (user_id, vrn, period_key)
**Indexes:** INDEX (status, due_date) for the dashboard banner / reminder queries.
**Relationships:** BelongsTo → User.

### hmrc_vat_returns

Permanent audit record of a 9-box VAT return submission. **Immutable on HMRC's side** — there is no amendment endpoint, so this row is the single source of truth and corrections happen via a future-period adjustment. 6-year retention.

| Column | Type | Nullable | Description |
|--------|------|----------|-------------|
| id | bigint PK | No | Auto-increment |
| user_id | bigint FK | No | References users.id. Cascade on delete. |
| instructor_id | bigint FK | Yes | References instructors.id. NullOnDelete. |
| vrn | string(9) | No | Indexed. |
| period_key | string(16) | No | Indexed. |
| vat_due_sales_pence | bigint | No | Box 1 — VAT due on sales. |
| vat_due_acquisitions_pence | bigint | No | Box 2 — VAT due on EU acquisitions (typically 0 for sole-trader DI). |
| total_vat_due_pence | bigint | No | Box 3 = Box 1 + Box 2. |
| vat_reclaimed_curr_period_pence | bigint | No | Box 4 — VAT reclaimed on purchases. |
| net_vat_due_pence | bigint | No | Box 5 = abs(Box 3 − Box 4). Non-negative. |
| total_value_sales_ex_vat_pence | bigint | No | Box 6 (whole pounds at HMRC; stored in pence here). |
| total_value_purchases_ex_vat_pence | bigint | No | Box 7 (whole pounds). |
| total_value_goods_supplied_ex_vat_pence | bigint | No | Box 8 (whole pounds). |
| total_acquisitions_ex_vat_pence | bigint | No | Box 9 (whole pounds). |
| finalised | boolean | No | Always `true` in v1 — HMRC's binding declaration that the return is final. |
| submitted_at | timestamp | Yes | When HMRC accepted the return. |
| processing_date | timestamp | Yes | HMRC's `processingDate` from the response. |
| form_bundle_number | string(32) | Yes | HMRC's `formBundleNumber` for charge tracking. |
| charge_ref_number | string(32) | Yes | When HMRC echoes one (often present when net VAT > 0). |
| payment_indicator | string(8) | Yes | HMRC's `paymentIndicator` (`DD` for direct debit, etc.). |
| correlation_id | string(128) | Yes | HMRC's `X-CorrelationId`. |
| request_payload | json | Yes | Exact payload sent to HMRC (audit). |
| response_payload | json | Yes | Exact response body received. |
| digital_records_attested_at | timestamp | Yes | Attestation captured at submit. |
| digital_records_attested_by_user_id | bigint FK | Yes | Whoever clicked submit. NullOnDelete. |
| created_at / updated_at | timestamp | Yes | |

**Constraints:** UNIQUE (user_id, vrn, period_key) — represents the single authoritative submission per period.
**Relationships:** BelongsTo → User, BelongsTo → Instructor, BelongsTo → User (`digital_records_attested_by_user_id`).

## HMRC Vehicles + Category Tax Mapping (Phase 6)

These tables back per-vehicle Simplified vs Advanced (Actual) method choice and the method-aware expense picker. See `.claude/tasks/vehicles-and-method-choice.md` for the workshop decisions and full Phase 6/7/9 plan.

### vehicles

One row per instructor vehicle. The vehicle is the spine of ITSA derivation — every fuel receipt, every insurance row, every mileage entry, every quarterly calculation either belongs to a vehicle or is explicitly non-vehicle. Disposal is signalled by `disposed_on` (no soft-deletes). HMRC's lifetime-method-per-vehicle rule is captured via `method` + `lifetime_method_locked_at`; switching after the lock is a soft-warning, not a hard block.

| Column | Type | Nullable | Description |
|--------|------|----------|-------------|
| id | bigint PK | No | Auto-increment |
| instructor_id | bigint FK | No | References instructors.id. Cascade on delete. |
| display_name | string(100) | No | User-facing name, e.g. "My tuition car". |
| registration | string(16) | Yes | Vehicle registration plate. |
| engine_size_cc | smallint unsigned | Yes | Reserved for future VAT fuel scale charges. |
| method | string(16) | No | `simplified` or `actual`. Default `simplified`. Cast to `App\Enums\VehicleMethod`. |
| business_use_percentage | decimal(5,2) | No | Default 95.00. Seeded by `CreateVehicleAction` from `config('hmrc.actual_default_business_use_pct')`. Not UI-exposed in v1. |
| acquired_on | date | No | When the instructor acquired the vehicle. Used for "year of acquisition" projection in MethodComparison. |
| disposed_on | date | Yes | When the vehicle was disposed of. Hidden from active pickers when set; historical rows remain. |
| lifetime_method_locked_at | timestamp | Yes | Set after the first successful ITSA quarterly submission for this vehicle. Triggers the soft-lock dialog on method change. |
| created_at / updated_at | timestamp | Yes | |

**Indexes:** INDEX (instructor_id, disposed_on); INDEX (instructor_id, method)
**Relationships:** BelongsTo → Instructor; HasMany → InstructorFinance; HasMany → MileageLog.

### category_tax_mapping

Lookup table joining DRIVE's finance-category slugs to the HMRC ITSA expense bucket, VAT treatment, and behaviour flags that drive the method-aware expense picker and Phase 7 auto-derivation. Seeded by the migration; mutations are migration-driven only (no admin UI in v1). The DRIVE-to-HMRC mapping rules are documented in `.claude/hmrc-category-mapping.md` and the client-facing summary in `.claude/hmrc-tax-categories-client-summary.md`.

| Column | Type | Nullable | Description |
|--------|------|----------|-------------|
| id | bigint PK | No | Auto-increment |
| category | string(64) | No | DRIVE slug (e.g. `fuel`, `vehicle_insurance`, `advertising`). **Unique** — primary join key against `instructor_finances.category`. |
| vat_treatment | string(32) | No | `standard`, `exempt`, `zero`, or `outside_scope`. Reserved for the Phase 4 VAT auto-derivation pass; Phase 6 reads it only opportunistically. Default `exempt`. |
| itsa_bucket | string(64) | Yes | One of the 15 HMRC ITSA bucket camelCase keys (e.g. `carVanTravelExpenses`, `advertisingCosts`, `professionalFees`). Null when the category is excluded from HMRC payloads (e.g. `hmrc_tax`, `food_drink`, `none`). |
| claimable | bool | No | Whether this category contributes to the HMRC payload at all. False for personal/excluded categories. |
| method_dependent | bool | No | True for vehicle running costs (fuel, MOT, servicing, repairs, road tax, vehicle insurance, breakdown cover). When true, the row is excluded from HMRC payloads for any vehicle on the `simplified` method (the mileage allowance covers them). Default false. |
| selectable_in_picker | bool | No | Default true. Set false to hide a category from the expense form going forward while preserving historical rows (`food_drink` is the v1 example). |
| created_at / updated_at | timestamp | Yes | |

**Constraints:** UNIQUE (category)
**Notes:**
- Seeded baseline (migration `2026_05_19_075511_create_category_tax_mapping_table`): the 18 slugs from `config/finances.php` as of Phase 6.
- Phase 6 additions (migration `2026_05_19_075511_update_finance_categories_for_method_aware_picker`): `servicing`, `repairs`, `road_tax`, `breakdown_cover`, `vehicle_insurance` (method-dependent vehicle running costs); `business_insurance`, `phone`, `accountant_fees` (general); plus `food_drink.selectable_in_picker = false`.
- Migration `2026_11_17_094000_move_franchise_fee_to_expense_categories`: adds `franchise_fee` (expense, `exempt`, `professionalFees`, claimable, not method-dependent) and sets `franchise_payout.selectable_in_picker = false`. Existing `type=payment` rows keep `franchise_payout` and are not migrated.
- The legacy `insurance` slug remains in the table for historical-row integrity but new rows should use `vehicle_insurance` or `business_insurance`. The one-time `InsuranceReview` UI re-tags existing rows.

### year_end_archives

Tracks the asynchronous build, delivery, and 6-year HMRC-retention lifecycle of each per-instructor, per-tax-year ZIP archive. One archive row covers one UK tax year (6 Apr–5 Apr). Status transitions: `queued` → `building` → `ready` (file present, signed download available) → `expired` (file purged after 6-year retention, row kept so UI can offer "Regenerate"). Failures land as `failed` with `error_message` populated; the user can retry by deleting + recreating the row from the UI.

| Column | Type | Nullable | Description |
|--------|------|----------|-------------|
| id | bigint PK | No | Auto-increment |
| instructor_id | bigint FK | No | References instructors.id. Cascade on delete. |
| tax_year_start | smallint unsigned | No | The 4-digit year the tax year begins (e.g. `2026` = 2026/27 = 6 Apr 2026 to 5 Apr 2027). Unique with `instructor_id`. |
| status | string(16) | No | `queued`, `building`, `ready`, `failed`, `expired`. Default `queued`. |
| file_path | string | Yes | Relative path on the `local` disk: `archives/{instructor_id}/{tax_year_start}.zip`. Null until `status = ready`. Cleared on `expired`. |
| file_size_bytes | bigint unsigned | Yes | Size of the ZIP at build time. Useful for the UI table. |
| counts | json | Yes | `{ finances: N, mileage_logs: N, receipts: N, submissions: N }` snapshot at build time. Backs the index page's at-a-glance numbers. |
| error_message | text | Yes | When `status = failed`, the human-readable reason. |
| queued_at | timestamp | Yes | When the build job was queued. |
| generated_at | timestamp | Yes | When the build finished successfully. |
| expires_at | timestamp | Yes | 6 years after the end of the tax year. Used by `archive:prune` to decide when to purge the file. |
| purged_at | timestamp | Yes | When the underlying file was deleted by the retention sweeper. |
| created_at / updated_at | timestamp | Yes | |

**Constraints:** UNIQUE (instructor_id, tax_year_start)
**Indexes:** INDEX (status); INDEX (expires_at) for the daily pruning cron.
**Relationships:** BelongsTo → Instructor.

## Bird AI Conversations Mirror

Read-only local mirror of Bird AI Employee (chatbot) conversations, populated exclusively by the `bird:sync` artisan command (scheduled nightly at 02:30, plus a "Sync now" button and one-off `bird:sync --full` backfill). Nothing in the app writes to Bird — the sync only GETs from the Bird Conversations API and upserts here. Both tables use Bird's own UUIDs as primary keys, making every sync idempotent. Powers the /integrations/bird screen (table, transcript sheet, client-side CSV exports).

### bird_conversations

| Column | Type | Nullable | Description |
|--------|------|----------|-------------|
| id | uuid PK | No | Bird's conversation UUID (not auto-generated). |
| contact_name | string | No | Customer display name from Bird's featured contact participant. Default ''. |
| contact_email | string | No | Contact identifier when identifierKey = emailaddress. Default ''. |
| contact_phone | string | No | Contact identifier when identifierKey = phonenumber (WhatsApp/SMS). Default ''. |
| last_message | text | Yes | Preview text of the most recent message. |
| status | string | No | Bird conversation status (active, closed, …). Default ''. |
| channel_id | uuid | Yes | Bird channel the conversation lives on (e.g. WhatsApp - Bookings). |
| last_activity_at | timestamp | Yes | Bird's updatedAt — drives table sort and the incremental sync watermark. |
| created_at / updated_at | timestamp | Yes | Row updated_at = when this row was last synced. |

**Indexes:** INDEX (last_activity_at)
**Relationships:** HasMany → BirdMessage.

### bird_messages

| Column | Type | Nullable | Description |
|--------|------|----------|-------------|
| id | uuid PK | No | Bird's message UUID (not auto-generated). |
| bird_conversation_id | uuid FK | No | References bird_conversations.id. Cascade on delete. |
| sender_type | string | No | Bird participant type: `contact` = customer, `bot` = AI Employee. Default ''. |
| sender_name | string | No | e.g. "Andrew @ DRIVE" or the customer's name. Default ''. |
| text | text | Yes | Message text ("[image message]"-style placeholder for non-text payloads). |
| sent_at | timestamp | Yes | Bird's createdAt — messages render in true chronological order. |
| created_at / updated_at | timestamp | Yes | |

**Indexes:** INDEX (sent_at); FK index on bird_conversation_id.
**Relationships:** BelongsTo → BirdConversation (as `conversation`).
