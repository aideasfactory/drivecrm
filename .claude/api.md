# Drive CRM — Mobile API Reference

> **Cheat sheet for mobile app developers.** Paste this into your mobile project for a complete reference of every API endpoint, expected request data, and response format.

---

## Table of Contents

- [Authentication Setup](#authentication-setup)
- [Making API Calls](#making-api-calls)
- [Error Handling](#error-handling)
- [Endpoints](#endpoints)
  - [Auth](#auth)
  - [Account](#account)
    - [Request Deletion](#post-apiv1accountdeletion-request)
    - [Deletion Status](#get-apiv1accountdeletion-request)
    - [Cancel Deletion](#delete-apiv1accountdeletion-request)
  - [Instructor](#instructor)
    - [App Onboarding (Status)](#get-apiv1instructoronboarding)
    - [App Onboarding (Complete Step)](#post-apiv1instructoronboardingstep)
    - [Stripe Connect (Get Onboarding Link)](#post-apiv1instructorstripeonboarding)
    - [Stripe Connect (Status)](#get-apiv1instructorstripestatus)
    - [Profile](#put-apiv1instructorprofile)
    - [Profile Picture](#post-apiv1instructorprofilepicture)
    - [Students](#get-apiv1instructorstudents)
    - [Lessons](#get-apiv1instructorlessonsdate)
    - [Notify On Way](#post-apiv1instructorlessonslessonnotify-on-way)
    - [Notify Arrived](#post-apiv1instructorlessonslessonnotify-arrived)
    - [Update Mileage](#patch-apiv1instructorlessonslessonmileage)
    - [Lesson Deletion Request (Create)](#post-apiv1instructorlessonslessondeletion-request)
    - [Lesson Deletion Request (Cancel)](#delete-apiv1instructorlessonslessondeletion-request)
    - [Packages (List)](#get-apiv1instructorpackages)
    - [Packages (Create)](#post-apiv1instructorpackages)
    - [Packages (Update)](#put-apiv1instructorpackagespackage)
    - [Packages (Remove)](#delete-apiv1instructorpackagespackage)
    - [Calendar Items](#get-apiv1instructorcalendaritems)
    - [Rebook Later / Bank Lesson](#post-apiv1instructorcalendaritemscalendaritembank)
    - [Banked Lessons (List)](#get-apiv1instructorbanked-lessons)
    - [Rebook Banked Lesson](#post-apiv1instructorlessonslessonrebook)
    - [Cancel Banked Lesson](#post-apiv1instructorlessonslessoncancel-banked)
    - [Offer Slot (Create)](#post-apiv1instructorcalendaritemscalendaritemoffers)
    - [Offer Slot (Withdraw)](#delete-apiv1instructorcalendaritemscalendaritemoffers)
    - [Calendar Feed (Links)](#get-apiv1instructorcalendar-feed)
    - [Calendar Feed (Reset)](#post-apiv1instructorcalendar-feedreset)
    - [Finances (Config)](#get-apiv1instructorfinancesconfig)
    - [Finances (Summary)](#get-apiv1instructorfinancessummary)
    - [Finances (Export CSV)](#post-apiv1instructorfinancesexport)
    - [Finances (List)](#get-apiv1instructorfinances)
    - [Finances (Show)](#get-apiv1instructorfinancesfinance)
    - [Finances (Create)](#post-apiv1instructorfinances)
    - [Finances (Update)](#put-apiv1instructorfinancesfinance)
    - [Finances (Delete)](#delete-apiv1instructorfinancesfinance)
    - [Finances — Upload Receipt](#post-apiv1instructorfinancesfinancereceipt)
    - [Finances — Delete Receipt](#delete-apiv1instructorfinancesfinancereceipt)
    - [Mileage (List)](#get-apiv1instructormileage)
    - [Mileage (Show)](#get-apiv1instructormileagemileagelog)
    - [Mileage (Create)](#post-apiv1instructormileage)
    - [Mileage (Update)](#put-apiv1instructormileagemileagelog)
    - [Mileage (Delete)](#delete-apiv1instructormileagemileagelog)
    - [Vehicles (List)](#get-apiv1instructorvehicles)
  - [Student Home](#student-home)
    - [Instructor Profile](#get-apiv1studentinstructor)
    - [Dashboard](#get-apiv1studentdashboard)
    - [Slot Offers (List)](#get-apiv1studentslot-offers)
    - [Slot Offers (Accept)](#post-apiv1studentslot-offersslotofferaccept)
  - [Package Pricing](#get-apiv1packagespackagepricing)
  - [Students](#students)
    - [Attach to Instructor](#post-apiv1studentsattach)
    - [CRUD](#post-apiv1students)
    - [Profile Picture (Upload)](#post-apiv1studentsstudentprofile-picture)
    - [Profile Picture (Delete)](#delete-apiv1studentsstudentprofile-picture)
    - [Resend Invite](#post-apiv1studentsstudentresend-invite)
    - [Lessons](#get-apiv1studentsstudentlessons)
    - [Lesson Detail](#get-apiv1studentsstudentlessonslesson)
    - [Lesson Sign-Off](#post-apiv1studentsstudentlessonslessonsign-off)
    - [Lesson Resources](#post-apiv1studentsstudentlessonslessonresources)
    - [Notes](#get-apiv1studentsstudentnotes)
    - [Checklist Items](#get-apiv1studentsstudentchecklist-items)
    - [Pickup Points (List)](#get-apiv1studentsstudentpickup-points)
    - [Pickup Points (Create)](#post-apiv1studentsstudentpickup-points)
    - [Pickup Points (Update)](#put-apiv1studentsstudentpickup-pointspickuppoint)
    - [Pickup Points (Delete)](#delete-apiv1studentsstudentpickup-pointspickuppoint)
    - [Pickup Points (Set Default)](#patch-apiv1studentsstudentpickup-pointspickuppointdefault)
    - [Orders](#post-apiv1studentsstudentorders)
    - [Orders (Resend Payment Link)](#post-apiv1studentsstudentordersorderresend-payment-link)
    - [Orders (Confirm Alternative Payment)](#post-apiv1studentsstudentordersorderalternative-payment)
  - [Resources](#get-apiv1resources)
    - [Instructor Resource Tree](#get-apiv1instructorresources)
    - [Resource Detail](#get-apiv1resourcesresource)
  - [Messages](#messages)
    - [Conversations List](#get-apiv1messagesconversations)
    - [Conversation with Instructor (Student)](#get-apiv1messagesconversationsinstructor)
    - [Conversation by User ID](#get-apiv1messagesconversationsuser)
    - [Send Message](#post-apiv1messages)
    - [Unread Count](#get-apiv1messagesunread-count)
    - [Mark Conversation Read](#post-apiv1messagesconversationsuserread)
    - [Mark Instructor Conversation Read (Student)](#post-apiv1messagesconversationsinstructorread)
    - [Mark Single Message Read](#post-apiv1messagesmessageread)
  - [Push Notifications](#push-notifications)
    - [Store Push Token](#post-apiv1push-token)
    - [Remove Push Token](#delete-apiv1push-token)
  - [Mock Tests](#mock-tests)
    - [Test History (List)](#get-apiv1studentmock-tests)
    - [Summary](#get-apiv1studentmock-testssummary)
    - [Categories Index](#get-apiv1studentmock-testscategories)
    - [Revision Questions (List)](#get-apiv1studentmock-testsquestions)
    - [Single Question](#get-apiv1studentmock-testsquestionsmocktestquestion)
    - [Start Test](#post-apiv1studentmock-testsstart)
    - [Submit Test](#post-apiv1studentmock-testsmocktestsubmit)
    - [Review Test](#get-apiv1studentmock-testsmocktestreview)
  - [Hazard Perception](#hazard-perception)
    - [Videos (List)](#get-apiv1studenthazard-perceptionvideos)
    - [Submit Practice Attempt](#post-apiv1studenthazard-perceptionvideoshazardperceptionvideosubmit)
    - [Summary](#get-apiv1studenthazard-perceptionsummary)
    - [Test History](#get-apiv1studenthazard-perceptiontests)
    - [Start Test](#post-apiv1studenthazard-perceptiontestsstart)
    - [Test Detail / Results](#get-apiv1studenthazard-perceptionteststhazardperceptiontest)
    - [Submit Test Video](#post-apiv1studenthazard-perceptionteststhazardperceptiontestvideoshazardperceptionvideosubmit)
  - [Student Activity Log](#get-apiv1studentactivity-logs)
- [Profile Object by Role](#profile-object-by-role)
- [Appendix: User Roles](#appendix-user-roles)
- [Progress Tracker](#progress-tracker)
- [Changelog](#changelog)

---

## Authentication Setup

### Stack

| Layer | Package | Purpose |
|-------|---------|---------|
| Token Auth | **Laravel Sanctum** | Issues and validates Bearer tokens for mobile |
| Auth Features | **Laravel Fortify** | Registration, login, password reset, 2FA |
| Guard | `auth:sanctum` | Protects all API routes |

### How It Works

1. Mobile app sends `email`, `password`, `device_name`, and `role` to `/api/v1/auth/login`
2. Server validates credentials and returns a **plain-text Bearer token**
3. Mobile app stores the token securely (Keychain on iOS, EncryptedSharedPreferences on Android)
4. Every subsequent request includes the token in the `Authorization` header
5. On logout, the token is revoked server-side

### Token Rules

- Tokens do **not expire** by default (can be configured in `config/sanctum.php`)
- Each device gets its own token (identified by `device_name`)
- Users can have multiple active tokens (one per device)
- Logging out revokes **only the current token**, not all tokens
- The plain-text token is only returned **once** at login — it cannot be retrieved again

---

## Making API Calls

### Base URL

```
https://drivecrm.test/api/v1
```

> Production URL will differ. Always use the base URL from your environment config.

### Headers (Every Request)

```http
Accept: application/json
Content-Type: application/json
Authorization: Bearer {token}
```

> The `Accept: application/json` header is **critical**. Without it, Laravel will return HTML error pages instead of JSON errors.

### Multipart Requests

For file uploads (e.g., profile picture), use `multipart/form-data` instead of `application/json`:

```http
Accept: application/json
Content-Type: multipart/form-data
Authorization: Bearer {token}
```

### Example (cURL)

```bash
# Login (no token needed)
curl -X POST https://drivecrm.test/api/v1/auth/login \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"email": "user@example.com", "password": "secret", "device_name": "iPhone 15", "role": "instructor"}'

# Authenticated request
curl -X GET https://drivecrm.test/api/v1/auth/user \
  -H "Accept: application/json" \
  -H "Authorization: Bearer 1|abc123def456..."
```

### Example (JavaScript/React Native)

```javascript
const API_BASE = 'https://drivecrm.test/api/v1';

// Store token after login
const login = async (email, password) => {
  const response = await fetch(`${API_BASE}/auth/login`, {
    method: 'POST',
    headers: {
      'Accept': 'application/json',
      'Content-Type': 'application/json',
    },
    body: JSON.stringify({
      email,
      password,
      device_name: 'My App - iPhone 15',
      role: 'instructor', // or 'student'
    }),
  });
  const data = await response.json();
  // Store data.token securely
  return data;
};

// Authenticated request helper
const apiRequest = async (endpoint, options = {}) => {
  const token = await getStoredToken(); // Your secure storage getter
  return fetch(`${API_BASE}${endpoint}`, {
    ...options,
    headers: {
      'Accept': 'application/json',
      'Content-Type': 'application/json',
      'Authorization': `Bearer ${token}`,
      ...options.headers,
    },
  });
};
```

---

## Error Handling

### Standard Error Response Format

All API errors follow a consistent JSON format:

#### 401 Unauthorized (invalid/missing token)
```json
{
  "message": "Unauthenticated."
}
```

#### 403 Forbidden (valid token, insufficient permissions)
```json
{
  "message": "This action is unauthorized."
}
```

#### 404 Not Found
```json
{
  "message": "No query results for model [App\\Models\\Student] 999."
}
```

#### 422 Validation Error
```json
{
  "message": "The email field is required.",
  "errors": {
    "email": [
      "The email field is required."
    ],
    "password": [
      "The password field is required."
    ]
  }
}
```

#### 429 Too Many Requests
```json
{
  "message": "Too Many Attempts.",
  "retry_after": 60
}
```

#### 500 Server Error
```json
{
  "message": "Server Error"
}
```

### HTTP Status Code Summary

| Code | Meaning | When |
|------|---------|------|
| 200 | OK | Successful GET, PUT, PATCH |
| 201 | Created | Successful POST (resource created) |
| 204 | No Content | Successful DELETE |
| 401 | Unauthorized | Missing/invalid token |
| 403 | Forbidden | Token valid but user lacks permission |
| 404 | Not Found | Resource doesn't exist |
| 422 | Unprocessable Entity | Validation failed |
| 429 | Too Many Requests | Rate limited |
| 500 | Server Error | Something broke |

---

## Endpoints

---

### Auth

---

#### `POST /api/v1/auth/login`

**Auth required:** No

Login and receive a Bearer token for subsequent API calls.

**Request Body:**
```json
{
  "email": "instructor@example.com",
  "password": "password123",
  "device_name": "iPhone 15 Pro",
  "role": "instructor"
}
```

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| `email` | string | Yes | User's email address |
| `password` | string | Yes | User's password |
| `device_name` | string | Yes | Human-readable device identifier (e.g., "John's iPhone 15") |
| `role` | string | Yes | Must be `student` or `instructor`. The user's actual role must match, otherwise login is rejected. |

**Success Response:** `200 OK`
```json
{
  "token": "1|abc123def456ghi789jkl012mno345pqr678stu901vwx",
  "user": {
    "id": 1,
    "name": "John Smith",
    "email": "instructor@example.com",
    "role": "instructor",
    "password_change_required": false,
    "has_push_token": true,
    "email_verified_at": "2026-03-14T10:00:00.000000Z",
    "created_at": "2026-01-15T08:30:00.000000Z",
    "profile": {
      "id": 1,
      "bio": null,
      "transmission_type": "manual",
      "status": "active",
      "phone": "07700900001",
      "address": "1 High Street",
      "postcode": "TS7 0AB",
      "pin": "482731",
      "onboarding_complete": false,
      "charges_enabled": false,
      "payouts_enabled": false,
      "app_onboarding_step": 0,
      "app_onboarding_complete": false,
      "profile_picture_url": null
    }
  }
}
```

> **Note:** The `profile` object contains role-specific data. For `instructor` users it returns instructor fields; for `student` users it returns student fields. See [Profile Object by Role](#profile-object-by-role) below.
>
> **Note:** `has_push_token` is `true` when an Expo push token is stored on the account. Only one token is stored per user (the last device to call `POST /push-token` wins), so the app can compare it with its local toggle — e.g. it becomes `false` after the user turns pushes off on another device.

> **Note:** When `password_change_required` is `true`, the mobile app should force the user to change their password before proceeding. This is set when a temporary password is issued (e.g., instructor-created student accounts, admin resets). Use `POST /api/v1/auth/change-password` to update.
**Error Response (bad credentials):** `422 Unprocessable Entity`
```json
{
  "message": "The provided credentials are incorrect.",
  "errors": {
    "email": [
      "The provided credentials are incorrect."
    ]
  }
}
```

**Error Response (scheduled for deletion by staff):** `422 Unprocessable Entity` — checked after the password, before
the role. Staff deleted this account from the CRM; it is removed after a 30-day grace period and only staff can cancel.
Show the message; there is nothing the user can do in the app. (A self-service deletion request does **not** block login.)
```json
{
  "message": "This account is scheduled for deletion. Please contact Drive support.",
  "errors": {
    "email": [
      "This account is scheduled for deletion. Please contact Drive support."
    ]
  }
}
```

**Error Response (role mismatch):** `422 Unprocessable Entity`
```json
{
  "message": "Your account is not registered as a instructor.",
  "errors": {
    "role": [
      "Your account is not registered as a instructor."
    ]
  }
}
```

> This occurs when a student tries to log in via the instructor flow (or vice versa). The mobile app should direct the user to the correct login flow for their account type.

---

#### `POST /api/v1/auth/logout`

**Auth required:** Yes (Bearer token)

Revokes the current token. Other device tokens remain active.

**Request Body:** None

**Success Response:** `200 OK`
```json
{
  "message": "Logged out successfully."
}
```

---

#### `POST /api/v1/auth/change-password`

**Auth required:** Yes (Bearer token)

Change the authenticated user's password. Validates the current password, updates to the new password, and clears the `password_change_required` flag. Use this endpoint to complete the forced password change flow after logging in with a temporary password.

**Request Body:**
```json
{
  "current_password": "temporaryPassword123",
  "password": "newSecurePassword456",
  "password_confirmation": "newSecurePassword456"
}
```

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| `current_password` | string | Yes | User's current password (the temporary password they received) |
| `password` | string | Yes | New password (must meet Laravel's default password rules) |
| `password_confirmation` | string | Yes | Must match `password` |

**Success Response:** `200 OK`
```json
{
  "success": true
}
```

**Error Response (wrong current password):** `422 Unprocessable Entity`
```json
{
  "message": "The provided password does not match your current password.",
  "errors": {
    "current_password": [
      "The provided password does not match your current password."
    ]
  }
}
```

**Error Response (validation):** `422 Unprocessable Entity`
```json
{
  "message": "The password field confirmation does not match.",
  "errors": {
    "password": [
      "The password field confirmation does not match."
    ]
  }
}
```

---

#### `GET /api/v1/auth/user`

**Auth required:** Yes (Bearer token)

Returns the authenticated user's profile with role-specific data.

**Request Body:** None

**Success Response:** `200 OK`
```json
{
  "data": {
    "id": 1,
    "name": "John Smith",
    "email": "instructor@example.com",
    "role": "instructor",
    "password_change_required": false,
    "has_push_token": true,
    "email_verified_at": "2026-03-14T10:00:00.000000Z",
    "created_at": "2026-01-15T08:30:00.000000Z",
    "profile": {
      "id": 1,
      "bio": null,
      "transmission_type": "manual",
      "status": "active",
      "phone": "07700900001",
      "address": "1 High Street",
      "postcode": "TS7 0AB",
      "pin": "482731",
      "onboarding_complete": false,
      "charges_enabled": false,
      "payouts_enabled": false,
      "app_onboarding_step": 0,
      "app_onboarding_complete": false,
      "profile_picture_url": null
    },
    "learner_terms": null
  }
}
```

**`learner_terms`** (added 2026-11-25) — `null` for instructors. For students it is the Learner Terms gate,
also returned on `POST /auth/login` and `POST /auth/register/student`:

```json
"learner_terms": {
  "requires_acceptance": true,
  "is_update": false,
  "current_version": "1.0",
  "current_published_at": "2026-11-25T09:00:00+00:00",
  "accepted_version": null,
  "accepted_at": null
}
```

| Field | Type | Notes |
|-------|------|-------|
| `requires_acceptance` | bool | `true` → show the full-screen terms screen before the home screen. `false` when the learner has accepted the current version, or when no version has been published yet |
| `is_update` | bool | `true` when they accepted an **older** version → use the "We've updated our Learner Terms…" sub-text |
| `current_version` | string\|null | Latest published version, `null` if none |
| `current_published_at` | ISO 8601\|null | UK time |
| `accepted_version` | string\|null | Version of their most recent acceptance |
| `accepted_at` | ISO 8601\|null | When they accepted it, UK time |

See [Student Learner Terms](#student-learner-terms) for the text and accept endpoints.

---

#### `POST /api/v1/auth/register/student`

**Auth required:** No

Register a new student account. Creates a base user record with the `student` role and an associated student profile. Returns a Bearer token for immediate use.

**Request Body:**
```json
{
  "name": "Jane Doe",
  "email": "jane@example.com",
  "password": "Password123!",
  "password_confirmation": "Password123!",
  "phone": "07700900000",
  "device_name": "iPhone 15"
}
```

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| `name` | string | Yes | Full name (split into first_name/surname for student record) |
| `email` | string | Yes | Must be unique across all users |
| `password` | string | Yes | Must meet password policy (min 8 chars) |
| `password_confirmation` | string | Yes | Must match `password` |
| `phone` | string | No | Student's phone number (max 20 chars) |
| `device_name` | string | Yes | Human-readable device identifier (max 255 chars) |

**Success Response:** `201 Created`
```json
{
  "token": "2|xyz789abc123def456ghi789jkl012mno345pqr678stu",
  "user": {
    "id": 5,
    "name": "Jane Doe",
    "email": "jane@example.com",
    "role": "student",
    "email_verified_at": null,
    "created_at": "2026-03-15T12:00:00.000000Z",
    "profile": {
      "id": 1,
      "first_name": "Jane",
      "surname": "Doe",
      "phone": "07700900000",
      "status": "active",
      "instructor_id": null
    }
  }
}
```

**Error Response:** `422 Unprocessable Entity`
```json
{
  "message": "The email has already been taken.",
  "errors": {
    "email": [
      "The email has already been taken."
    ]
  }
}
```

---

#### `POST /api/v1/auth/register/instructor`

**Auth required:** No

Register a new instructor account. Creates a base user record with the `instructor` role and an associated instructor profile. Returns a Bearer token for immediate use. The instructor will still need to complete onboarding (Stripe Connect, etc.) separately.

**Request Body:**
```json
{
  "name": "John Smith",
  "email": "john@example.com",
  "password": "Password123!",
  "password_confirmation": "Password123!",
  "phone": "07700900001",
  "postcode": "TS7 0AB",
  "address": "1 High Street",
  "transmission_type": "manual",
  "device_name": "Pixel 8"
}
```

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| `name` | string | Yes | Instructor's full name (max 255 chars) |
| `email` | string | Yes | Must be unique across all users (max 255 chars) |
| `password` | string | Yes | Must meet password policy (min 8 chars) |
| `password_confirmation` | string | Yes | Must match `password` |
| `phone` | string | No | Instructor's phone number (max 20 chars) |
| `postcode` | string | No | Business postcode (max 10 chars) |
| `address` | string | No | Business address (max 255 chars) |
| `transmission_type` | string | No | One of: `manual`, `automatic`, `both` |
| `device_name` | string | Yes | Human-readable device identifier (max 255 chars) |

**Success Response:** `201 Created`
```json
{
  "token": "3|mno345pqr678stu901vwx234abc567def890ghi123jkl",
  "user": {
    "id": 6,
    "name": "John Smith",
    "email": "john@example.com",
    "role": "instructor",
    "password_change_required": false,
    "has_push_token": true,
    "email_verified_at": null,
    "created_at": "2026-03-15T12:05:00.000000Z",
    "profile": {
      "id": 1,
      "bio": null,
      "transmission_type": "manual",
      "status": null,
      "phone": "07700900001",
      "address": "1 High Street",
      "postcode": "TS7 0AB",
      "pin": "482731",
      "onboarding_complete": false,
      "charges_enabled": false,
      "payouts_enabled": false,
      "app_onboarding_step": 0,
      "app_onboarding_complete": false,
      "profile_picture_url": null
    }
  }
}
```

**Error Response:** `422 Unprocessable Entity`
```json
{
  "message": "The email has already been taken.",
  "errors": {
    "email": [
      "The email has already been taken."
    ]
  }
}
```

---

### Account

Account-level endpoints shared by **both roles** (student and instructor). The user is resolved from the Bearer token — no role namespacing, no IDs in the URL or body.

---

#### `POST /api/v1/account/deletion-request`

Creates a pending account-deletion request with a **30-day grace period** (App Store 5.1.1(v) / Google Play in-app deletion compliance). The hard delete runs via the daily `account:process-deletion-requests` scheduled command once `scheduled_for` passes.

**Auth required:** Yes (Bearer token — student or instructor)

**Request body:**

```json
{
  "reason": "No longer learning to drive"
}
```

| Field | Rules |
|-------|-------|
| `reason` | `nullable\|string\|max:1000` — optional; the app currently sends `{}` |

**Behaviour:**
- Creates the request with `status = "pending"` and `scheduled_for = now + 30 days`.
- Queues a confirmation email ("scheduled for deletion on {date} — cancel if this wasn't you").
- Tokens are **not** revoked and login is **not** blocked during the grace period — the user must be able to open the app to cancel.
- When the grace period elapses, the daily command anonymises the user (name/email/password/push token scrubbed, profile PII scrubbed, Sanctum tokens revoked), detaches an instructor's students (`students.instructor_id = null`), and sets `status = "completed"`.

**Response 201:**

```json
{
  "data": {
    "id": 12,
    "status": "pending",
    "reason": "No longer learning to drive",
    "requested_at": "2026-07-28T14:32:00.000000Z",
    "scheduled_for": "2026-08-27T14:32:00.000000Z"
  }
}
```

**Response 422 (a request is already pending):**

```json
{
  "message": "A deletion request is already pending for this account.",
  "errors": {
    "account": ["A deletion request is already pending for this account."]
  }
}
```

---

#### `GET /api/v1/account/deletion-request`

Returns the authenticated user's **latest** deletion request regardless of status (`pending` | `cancelled` | `completed`), or `data: null` if they have never made one. The app calls this on Settings load to reconcile its locally stored flag across devices — only `status = "pending"` should be treated as active.

**Auth required:** Yes (Bearer token — student or instructor)

**Response 200 (active request):**

```json
{
  "data": {
    "id": 12,
    "status": "pending",
    "reason": null,
    "requested_at": "2026-07-28T14:32:00.000000Z",
    "scheduled_for": "2026-08-27T14:32:00.000000Z"
  }
}
```

**Response 200 (no request ever made):**

```json
{ "data": null }
```

---

#### `DELETE /api/v1/account/deletion-request`

Cancels the authenticated user's pending deletion request (`status` → `"cancelled"`) and queues a cancellation confirmation email.

**Auth required:** Yes (Bearer token — student or instructor)

**Response 200:**

```json
{ "message": "Deletion request cancelled successfully." }
```

**Response 404 (no pending request):**

```json
{ "message": "No pending deletion request found." }
```

---

### Instructor

---

#### `GET /api/v1/instructor/onboarding`

**Auth required:** Yes (Bearer token — instructor only)

Get the authenticated instructor's **mobile app onboarding slider** progress. Use this (or the `app_onboarding_*` fields on the profile object returned at login) to decide whether to drop the instructor back onto the onboarding screen when the app loads.

> **Not Stripe.** This is the 5-step in-app onboarding slider. It is unrelated to the Stripe Connect flow reported by `onboarding_complete` on the profile object.

**Request Body:** None

**Success Response:** `200 OK`
```json
{
  "data": {
    "current_step": 2,
    "total_steps": 5,
    "completed": false,
    "completed_at": null
  }
}
```

| Field | Type | Description |
|-------|------|-------------|
| `current_step` | integer | Highest step completed so far (0 = not started, 5 = all done). Resume the slider at `current_step + 1`. |
| `total_steps` | integer | Always `5` |
| `completed` | boolean | Whether the whole slider is finished |
| `completed_at` | string\|null | ISO 8601 timestamp of completion, null until finished |

---

#### `POST /api/v1/instructor/onboarding/step`

**Auth required:** Yes (Bearer token — instructor only)

Mark an onboarding step as complete for the authenticated instructor. Call this after the instructor finishes each slide. The slides themselves save their data through the existing endpoints (e.g. add pupil, add diary record) — this endpoint only records progress.

**Server-side rules:**
- Steps must be completed in order — sending a step more than one ahead of `current_step` returns a 422.
- Re-sending an already-completed step is an **idempotent no-op** (200, unchanged state) — safe to retry.
- Completing step 5 sets `completed` / `completed_at` automatically. The client never sends a completion flag.

**Request Body:**
```json
{
  "step": 3
}
```

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| `step` | integer | Yes | The step just completed, `1`–`5` |

**Success Response:** `200 OK`
```json
{
  "data": {
    "current_step": 3,
    "total_steps": 5,
    "completed": false,
    "completed_at": null
  }
}
```

**Success Response (final step):** `200 OK`
```json
{
  "data": {
    "current_step": 5,
    "total_steps": 5,
    "completed": true,
    "completed_at": "2026-08-07T15:30:00+00:00"
  }
}
```

**Error Response (skipping ahead):** `422 Unprocessable Entity`
```json
{
  "message": "Cannot complete step 4 before completing step 3.",
  "errors": {
    "step": ["Cannot complete step 4 before completing step 3."]
  }
}
```

---

#### `POST /api/v1/instructor/stripe/onboarding`

**Auth required:** Yes (Bearer token — instructor only)

Start (or resume) **Stripe Connect onboarding** for the authenticated instructor. Creates their Stripe Express account on first call, then returns a fresh onboarding link. Open the returned `url` in an **in-app browser**.

> **The link is single-use and expires after a few minutes.** Always call this endpoint immediately before opening the browser — never cache or reuse a URL. Calling it again is safe and idempotent: the existing Stripe account is kept and only a new link is minted, so this same endpoint also powers a "Continue setup" button for a partially-onboarded instructor.

**In-app browser flow:**

1. `POST /api/v1/instructor/stripe/onboarding` → get `url`
2. Open `url` in the in-app browser
3. When the instructor exits the Stripe flow, the browser is sent to a hosted "return" page which immediately redirects to the deep link **`drive-app://stripe-onboarding?status=return`** — register this scheme in the app and close the in-app browser when it fires. (The page also shows a "Return to app" button and a close-this-window hint, so a manual dismissal is fine too.)
4. Whether the deep link fired or the instructor dismissed the browser manually, **always** call `GET /api/v1/instructor/stripe/status` to find out what actually happened — reaching the return page does **not** mean onboarding finished.

Other deep-link values you may receive: `drive-app://stripe-onboarding?status=refresh_failed` — the link expired mid-flow and the backend couldn't mint a replacement; call this endpoint again and reopen the browser. (Normal mid-flow expiry is handled server-side: the instructor is transparently redirected to a fresh Stripe link and never leaves the browser.)

**Request Body:** None

**Success Response:** `200 OK`
```json
{
  "data": {
    "url": "https://connect.stripe.com/setup/e/acct_1O9XXXXXXXXXX/aBcDeFgHiJkL",
    "stripe_account_id": "acct_1O9XXXXXXXXXX"
  }
}
```

| Field | Type | Description |
|-------|------|-------------|
| `url` | string | Stripe-hosted onboarding URL — open in the in-app browser straight away |
| `stripe_account_id` | string | The instructor's Stripe Connect account ID (created on first call) |

**Error Response:** `500` — Stripe account or link creation failed.

When the saved Connect account does not exist on this platform, `message` is a support instruction and does **not** include Stripe's raw `No such account` text or the account id:

```json
{
  "message": "We couldn't find this Stripe account. Please contact support so they can reset your Stripe connection. After that, connecting again creates a new account."
}
```

Show that `message`. An owner resets the connection from the instructor profile in Drive CRM (nothing is deleted on Stripe). The next call creates a new account.

Other Stripe failures still look like:

```json
{
  "message": "Failed to create onboarding link: <stripe error>"
}
```

---

#### `GET /api/v1/instructor/stripe/status`

**Auth required:** Yes (Bearer token — instructor only)

Get the authenticated instructor's **live** Stripe Connect status. This performs a real-time sync against Stripe (it does not just read cached flags), so it is the source of truth for "did they finish onboarding?" — call it every time the in-app browser closes.

An instructor is fully connected and able to take payments when **`onboarding_complete && charges_enabled`** — check both, not just one. If either is still `false`, show a "Continue setup" state that re-calls `POST /instructor/stripe/onboarding`.

> The same three flags also appear on the instructor profile object (login / `GET /auth/user`), but those are cached values updated by webhooks — fine for cold-start routing, but use this endpoint for the moment-of-truth check after the browser closes.

**Request Body:** None

**Success Response:** `200 OK`
```json
{
  "data": {
    "connected": true,
    "onboarding_complete": true,
    "charges_enabled": true,
    "payouts_enabled": true
  }
}
```

| Field | Type | Description |
|-------|------|-------------|
| `connected` | boolean | Whether a Stripe account exists at all (`false` = onboarding never started) |
| `onboarding_complete` | boolean | Whether the instructor submitted all details Stripe asked for |
| `charges_enabled` | boolean | Whether Stripe will accept charges for this account |
| `payouts_enabled` | boolean | Whether Stripe will pay out to the instructor's bank |

**Error Response:** `500` — Stripe account lookup failed
```json
{
  "message": "Failed to retrieve Stripe account: <stripe error>"
}
```

---

#### `PUT /api/v1/instructor/profile`

**Auth required:** Yes (Bearer token — instructor only)

Update the authenticated instructor's own profile. The instructor is derived from the Bearer token — no instructor ID is accepted in the request.

**Request Body:**
```json
{
  "bio": "Experienced driving instructor with 10 years of teaching.",
  "transmission_type": "both",
  "phone": "07700900001",
  "address": "10 High Street",
  "postcode": "TS7 0AB"
}
```

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| `bio` | string\|null | No | Instructor biography (max 1000 chars) |
| `transmission_type` | string\|null | No | One of: `manual`, `automatic`, `both` |
| `phone` | string\|null | No | Instructor's contact / mobile phone number (max 20 chars) |
| `address` | string\|null | No | Business address (max 255 chars) |
| `postcode` | string\|null | No | Business postcode (max 10 chars) |

> **Note:** All fields are optional. Only fields included in the request body will be updated. Fields not included remain unchanged.

**Success Response:** `200 OK`
```json
{
  "data": {
    "id": 1,
    "bio": "Experienced driving instructor with 10 years of teaching.",
    "transmission_type": "both",
    "status": "active",
    "phone": "07700900001",
    "address": "10 High Street",
    "postcode": "TS7 0AB",
    "pin": "482731",
    "onboarding_complete": false,
    "charges_enabled": false,
    "payouts_enabled": false,
    "app_onboarding_step": 0,
    "app_onboarding_complete": false,
    "profile_picture_url": null
  }
}
```

**Error Response (not an instructor):** `403 Forbidden`
```json
{
  "message": "This action is unauthorized."
}
```

**Error Response (validation):** `422 Unprocessable Entity`
```json
{
  "message": "The transmission type field must be one of: manual, automatic, both.",
  "errors": {
    "transmission_type": [
      "The transmission type field must be one of: manual, automatic, both."
    ]
  }
}
```

> **Security:** An instructor can only update their own profile. The policy ensures the authenticated user's instructor record matches the target — there is no way to update another instructor's profile via this endpoint.

---

#### `POST /api/v1/instructor/profile/picture`

**Auth required:** Yes (Bearer token — instructor only)

Upload or replace the instructor's profile picture. Uses `multipart/form-data` encoding.

**Request Body (multipart/form-data):**

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| `profile_picture` | file | Yes | Image file. Accepted formats: `jpg`, `jpeg`, `png`, `webp`. Max size: 5 MB. |

**Example (cURL):**
```bash
curl -X POST https://drivecrm.test/api/v1/instructor/profile/picture \
  -H "Accept: application/json" \
  -H "Authorization: Bearer 1|abc123..." \
  -F "profile_picture=@/path/to/photo.jpg"
```

**Success Response:** `200 OK`
```json
{
  "data": {
    "id": 1,
    "bio": "Experienced driving instructor.",
    "transmission_type": "manual",
    "status": "active",
    "phone": "07700900001",
    "address": "10 High Street",
    "postcode": "TS7 0AB",
    "pin": "482731",
    "onboarding_complete": false,
    "charges_enabled": false,
    "payouts_enabled": false,
    "app_onboarding_step": 0,
    "app_onboarding_complete": false,
    "profile_picture_url": "https://drivecrm.test/storage/instructor-profile-pictures/abc123.jpg"
  }
}
```

**Error Response (validation):** `422 Unprocessable Entity`
```json
{
  "message": "The profile picture field must be an image.",
  "errors": {
    "profile_picture": [
      "The profile picture field must be an image."
    ]
  }
}
```

> **Note:** If a profile picture already exists, it is replaced. The old file is deleted from storage.

---

#### `DELETE /api/v1/instructor/profile/picture`

**Auth required:** Yes (Bearer token — instructor only)

Delete the instructor's profile picture.

**Request Body:** None

**Success Response:** `200 OK`
```json
{
  "data": {
    "id": 1,
    "bio": "Experienced driving instructor.",
    "transmission_type": "manual",
    "status": "active",
    "phone": "07700900001",
    "address": "10 High Street",
    "postcode": "TS7 0AB",
    "pin": "482731",
    "onboarding_complete": false,
    "charges_enabled": false,
    "payouts_enabled": false,
    "app_onboarding_step": 0,
    "app_onboarding_complete": false,
    "profile_picture_url": null
  }
}
```

**Error Response (not an instructor):** `403 Forbidden`
```json
{
  "message": "This action is unauthorized."
}
```

---

#### `GET /api/v1/instructor/students`

**Auth required:** Yes (Bearer token — instructor only)

Returns the authenticated instructor's students grouped by status, plus a recent activity list.

**Request Body:** None

**Query Parameters:**

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `active_only` | boolean | No | Default `false` (unchanged grouped list for the pupils screen). When `1`/`true`, every group holds only `status = "active"` students: `passed` and `inactive` are `[]`, and `recent_activity` is the 5 most recently updated students with non-active ones removed (so it can hold fewer than 5). Not a boolean → `422`. |

> **Add-booking pupil picker:** when an instructor picks a pupil to book (`POST /students/{student}/orders`, including Add Booking from a diary slot), call `GET /instructor/students?active_only=1` and list `data.active` only. Pupils who are `inactive`, `on_hold`, `passed`, `failed` or `completed` must not be offered. Keep the general pupils screen on the default call.

**Success Response:** `200 OK`
```json
{
  "data": {
    "active": [
      {
        "id": 1,
        "first_name": "Jane",
        "surname": "Doe",
        "email": "jane@example.com",
        "phone": "07700900000",
        "status": "active",
        "has_app": true,
        "app_last_active_at": "2026-03-17T09:55:00+00:00",
        "updated_at": "2026-03-17T10:30:00+00:00"
      }
    ],
    "passed": [
      {
        "id": 2,
        "first_name": "Tom",
        "surname": "Brown",
        "email": "tom@example.com",
        "phone": "07700900001",
        "status": "passed",
        "has_app": true,
        "app_last_active_at": null,
        "updated_at": "2026-03-16T14:00:00+00:00"
      }
    ],
    "inactive": [],
    "recent_activity": [
      {
        "id": 1,
        "first_name": "Jane",
        "surname": "Doe",
        "email": "jane@example.com",
        "phone": "07700900000",
        "status": "active",
        "has_app": true,
        "app_last_active_at": "2026-03-17T09:55:00+00:00",
        "updated_at": "2026-03-17T10:30:00+00:00"
      }
    ]
  }
}
```

| Group | Description |
|-------|-------------|
| `active` | Students with `status = "active"` |
| `passed` | Students with `status = "passed"` |
| `inactive` | Every student who is not active or passed: `status` is `"inactive"`, `"on_hold"`, `"failed"` or `"completed"`. Use each student's `status` to tell them apart (e.g. an On Hold tab shows `status = "on_hold"`). |
| `recent_activity` | 5 most recently updated students (any status), ordered by `updated_at` descending |

**Student Object Fields:**

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Student record ID |
| `first_name` | string | Student's first name |
| `surname` | string | Student's surname |
| `email` | string\|null | Student's email (falls back to user email) |
| `phone` | string\|null | Student's phone number |
| `status` | string\|null | Student status (e.g., `active`, `passed`, `inactive`) |
| `has_app` | boolean | Whether the student has a linked user **account**. This is `true` as soon as the account exists — it does **not** mean the student has ever opened the app. |
| `alternative_payment_allowed` | boolean | Head Office has turned on alternative payments for this pupil (pays the instructor directly, e.g. cash). Show a badge; the per-lesson flags say what can be done |
| `app_last_active_at` | string\|null | ISO 8601 timestamp of the student's last authenticated app activity, or `null` if they have **never used the app**. Updated server-side on authenticated API requests (throttled to ~once / 15 min). Use this — not `has_app` — to decide whether a pupil has actually started using the app. |
| `updated_at` | string\|null | ISO 8601 timestamp of last update |

> **Note:** Students are automatically scoped to the authenticated instructor. No instructor ID is accepted in the request — it is derived from the Bearer token.

> **Unpaid checkout is not a contact.** A learner who reaches checkout but does not pay is **not** in this list. `students.instructor_id` is set when the booking's first payment is confirmed (upfront or the first weekly payment). Until then the learner has an account and a held slot, but they are absent from the instructor's pupils / contact list. Instructor-created pupils, admin assignment, and PIN attach still appear immediately.

> **`has_app` vs `app_last_active_at` (important for "resend invite" UIs):** `has_app` only tells you an account exists; an invited pupil who never opened the app still has `has_app: true`. To gate a "Resend Invite" affordance on *"hasn't started using the app yet"*, check `app_last_active_at === null`. (The web admin's pupils list happens to expose a `has_app` flag derived from `app_last_active_at`, which is why its naming differs — on the mobile API the two are distinct fields.)

---

#### `DELETE /api/v1/instructor/pupils/{student}`

**Auth required:** Yes (Bearer token — instructor only)

Removes one of the authenticated instructor's own pupils from their list. This **only unassigns** the pupil (`students.instructor_id` → `null`). The pupil record, user account, orders, payments, lessons (past or future) and pickup points are **not** deleted or changed. The removal is written to the pupil's activity log (`Student removed from instructor {name}`, category `student`).

**URL Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `student` | integer | The pupil's student record ID (`id` from `GET /instructor/students`) |

**Request Body:** None

**Success Response:** `200 OK`
```json
{
  "message": "Pupil removed"
}
```

**Error Responses:**

| Status | When | Body |
|--------|------|------|
| `401` | Missing / invalid token | `{"message": "Unauthenticated."}` |
| `403` | Caller is not an instructor | `{"message": "You do not teach this pupil."}` |
| `403` | The pupil is not assigned to the caller (another instructor's pupil, or already unassigned) | `{"message": "This action is unauthorized."}` |
| `404` | No student with that ID (or the profile has been deleted) | `{"message": "..."}` |
| `422` | The pupil still has open lessons with this instructor | `{"message": "This pupil still has lessons with you that are not signed off or cancelled. Sign off or cancel them before removing the pupil."}` |

> **Open lessons block removal.** "Open" = a lesson with this instructor in status `draft` or `pending`, on a `pending` or `active` order for this pupil, **whatever its date**: future, banked (no date), or past but not yet signed off. Past lessons count because sign-off needs the pupil to still be assigned to the instructor; removing first would leave them unsignable and their payout stuck. Completed and cancelled lessons never block, nor do lessons on completed, cancelled or expired orders. Nothing is cancelled, signed off or refunded automatically — the instructor must sign off or cancel those lessons first, then retry.

> **App behaviour:** after `200`, drop the pupil from the local list / refetch `GET /instructor/students`. Show the `message` from a `422` as-is.

> **Relationship to `DELETE /api/v1/students/{student}`:** both use the same student lookup, `StudentPolicy@delete` ownership check and soft remove (`StudentService::remove()` → `RemoveStudentFromInstructorAction`, same activity log entry). This endpoint differs only in that it is instructor-only, returns `422` while open lessons remain, and returns `{"message": "Pupil removed"}` instead of the student resource. **The instructor app should use this endpoint** to remove pupils.

---

#### `GET /api/v1/instructor/lessons`

**Auth required:** Yes (Bearer token — instructor only)

Range version of `GET /instructor/lessons/{date}` for the weekly diary. Returns exactly the lesson set the day route returns for each date in the range (drafts and cancelled lessons excluded), with the same lesson object.

**Query Parameters:**

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `from` | string | **Yes** | Range start, `Y-m-d`, inclusive |
| `to` | string | **Yes** | Range end, `Y-m-d`, inclusive, `>= from`. Span at most **31 days**. |

**Example:** `GET /api/v1/instructor/lessons?from=2026-09-21&to=2026-09-27`

**Success Response:** `200 OK` — same envelope and lesson object as `GET /instructor/lessons/{date}` (see below). Ordered by `date`, then `start_time`. `date` is always a non-null `Y-m-d`. Days with no lessons are absent. No pagination.

**Error Responses:** `422` when `from` or `to` is missing, not `Y-m-d`, `to` is before `from` (`"The to date must be on or after from."`), or the span exceeds 31 days (`"The range may not be longer than 31 days."`).

---

#### `GET /api/v1/instructor/lessons/{date}`

**Auth required:** Yes (Bearer token — instructor only)

Returns the authenticated instructor's lessons for a specific date, ordered by start time. Each lesson includes the student details, calendar item data, payment/payout status, and resource counts — designed for a day-view screen in the mobile app.

**URL Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `date` | string | Date in `YYYY-MM-DD` format (e.g., `2026-03-20`). Must be a valid date. |

**Request Body:** None

**Success Response:** `200 OK`
```json
{
  "data": [
    {
      "id": 1,
      "student_lesson_number": 11,
      "order_id": 1,
      "date": "2026-03-20",
      "start_time": "09:00",
      "end_time": "10:00",
      "status": "pending",
      "completed_at": null,
      "summary": null,
      "amount_pence": 3500,
      "payment_breakdown": {
        "total_pence": 4099,
        "lesson_pence": 3500,
        "booking_fee_pence": 200,
        "digital_fee_pence": 399,
        "test_pass_guarantee_pence": 0
      },
      "student": {
        "id": 1,
        "first_name": "Jane",
        "surname": "Doe",
        "email": "jane@example.com",
        "phone": "07700900000",
        "status": "active"
      },
      "package_name": "10 Hour Package",
      "payment_status": "paid",
      "payment_mode": "upfront",
      "payout_status": null,
      "has_payout": false,
      "calendar_item": {
        "id": 5,
        "start_time": "09:00:00",
        "end_time": "10:00:00",
        "status": "booked",
        "item_type": "slot",
        "notes": null
      },
      "has_reflective_log": false,
      "resources_count": 0
    }
  ]
}
```

**Day Lesson Object Fields:**

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Lesson record ID (internal — used for routing) |
| `student_lesson_number` | integer | Per-student running lesson number (1, 2, 3, …). Increments across all of the student's orders and is the user-facing reference shown in the UI |
| `is_practical_test` | boolean | `true` when this lesson is a **paid driving test** booked by the instructor. Show it as "Driving test" (e.g. a badge on the card). Its date/times are the test appointment. It can't be kept to rebook later. |
| `order_id` | integer | The order this lesson belongs to |
| `date` | string\|null | Lesson date (YYYY-MM-DD) |
| `start_time` | string\|null | Start time (HH:MM) |
| `end_time` | string\|null | End time (HH:MM) |
| `status` | string | Lesson status: `pending`, `completed`, or `cancelled` |
| `completed_at` | string\|null | ISO 8601 timestamp when lesson was completed |
| `summary` | string\|null | Instructor lesson summary/notes |
| `awaiting_payment` | boolean\|null | `true` when the booking is still waiting for its **first payment** (order `pending`, not imported). Cancelling any lesson then cancels the **whole booking** and `scope` is ignored, so the cancel sheet should hide the "this one / and future" choice and warn: *"This booking hasn't been paid yet, so the whole booking will be cancelled."* `null` for availability slots |
| `amount_pence` | integer\|null | Lesson price in pence, **before fees** (e.g., 3500 = £35.00). This is not what the pupil paid — use `payment_breakdown` for that |
| `payment_breakdown` | object | What the pupil pays for this lesson, itemised. See **Payment Breakdown Object** under `GET /students/{student}/lessons` |
| `student` | object\|null | Student details (see Student Object below) |
| `package_name` | string\|null | Name of the package the lesson is part of |
| `payment_status` | string\|null | Payment status: `paid`, `due`, `refunded`, or null |
| `payment_mode` | string\|null | Package payment mode: `upfront` or `weekly` |
| `alternative_payment_allowed` | boolean\|null | Head Office has turned on alternative payments for the pupil (pays the instructor directly, e.g. cash) **and** this is a weekly or pay-in-full booking. Show a "Pays by alternative method" badge. `null` when there is no lesson |
| `can_confirm_alternative_payment` | boolean\|null | Booking is still awaiting its first payment and the instructor can confirm the pupil is paying by an alternative method → show the action that calls `POST /students/{student}/orders/{order_id}/alternative-payment`. `null` when there is no lesson |
| `can_sign_off_with_alternative_payment` | boolean\|null | Lesson is pending and not paid by card yet, so sign-off is allowed with the instructor's confirmation → show the "I confirm the pupil paid by an alternative method and accept the risks" tick and send `alternative_payment_confirmed: true`. `null` when there is no lesson |
| `paid_by_alternative_method` | boolean\|null | Lesson was recorded as paid by an alternative method (no payout): at sign-off for weekly bookings, or when a pay-in-full booking was confirmed. `null` when there is no lesson |
| `is_provisional` | boolean | **Provisional (clashing) lesson.** A later week of a package booked onto a time that was already taken. It is listed alongside the item it clashes with (same or overlapping time). Show it with the provisional treatment and the label *"Provisional booking – DRIVE team speaking to customer"*. The instructor doesn't need to do anything. `false` when there is no lesson. Clears when the lesson is moved or cancelled, or when the DRIVE team confirms it |
| `provisional_handled_by` | string\|null | Who rearranges a provisional lesson. `instructor` when the instructor booked the clash themselves (instructor app, or the CRM signed in as the instructor): label *"Double booked – please rearrange with the pupil"* and ask the instructor to contact the pupil. `drive_team` otherwise (pupil, website or bookings team): keep *"Provisional booking – DRIVE team speaking to customer"*. `null` when the lesson is not provisional |
| `payout_status` | string\|null | Instructor payout status: `pending`, `paid`, `failed`, or null |
| `has_payout` | boolean | Whether a payout has been created for this lesson |
| `calendar_item` | object\|null | Calendar item data (see Calendar Item Object below) |
| `has_reflective_log` | boolean | Leftover four-prompt log present and complete. **Do not** gate sign-off on this — use `status` / `card_status` / `summary` |
| `resources_count` | integer | Number of resources attached to this lesson |

**Nested Student Object Fields:**

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Student record ID |
| `first_name` | string | Student first name |
| `surname` | string | Student surname |
| `email` | string\|null | Student email (falls back to user email) |
| `phone` | string\|null | Student phone number |
| `status` | string\|null | Student status |

**Nested Calendar Item Object Fields:**

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Calendar item ID |
| `start_time` | string | Slot start time (HH:MM:SS) |
| `end_time` | string | Slot end time (HH:MM:SS) |
| `status` | string\|null | Booking lifecycle status: `draft`, `reserved`, `booked`, `completed` |
| `item_type` | string\|null | Calendar item type: `slot`, `travel`, `practical_test` |
| `notes` | string\|null | Notes about this calendar slot |

**Error Response (invalid date):** `422 Unprocessable Entity`
```json
{
  "message": "The date must be a valid date in Y-m-d format.",
  "errors": {
    "date": [
      "The date must be a valid date in Y-m-d format."
    ]
  }
}
```

> **Note:** Lessons are automatically scoped to the authenticated instructor. Lessons are sorted by start time ascending for chronological day-view display.

> **Note:** `draft` (awaiting payment) and `cancelled` lessons are **excluded** from this endpoint — a cancelled lesson has had its calendar slot freed, so it must not appear in the instructor's day view (this mirrors the admin diary, which never shows cancelled lessons). In practice the `status` returned here will be `pending` or `completed`.

---

#### `POST /api/v1/instructor/lessons/{lesson}/notify-on-way`

**Auth required:** Yes (Bearer token — instructor only)

Notifies the student that the instructor is on their way to the lesson.

When the student has a user account, this creates a message row (`type: "lesson_on_way"`, `meta: {"lesson_id": ...}`) and `MessageObserver` fires the full pipeline from it:
- Emails the student (`InstructorOnWayNotification`), routed to the learner's email, falling back to the contact email.
- Queues a push notification — **only** when the student's user account has a registered Expo push token (delivered by the `push:send-queued` scheduler).
- Writes an activity log entry for the instructor's timeline.
- The message appears in the student's conversation thread and unread counts.

When the student has **no** user account (a message row is impossible — `to` is a users FK), the endpoint falls back to sending the email directly and writing the activity log inline; no push or message row is possible.

**URL Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `lesson` | integer | Lesson ID. Must belong to the authenticated instructor. |

**Request Body:** None

**Success Response:** `200 OK`
```json
{
  "message": "On-way notification sent successfully."
}
```

**Error Response (not your lesson):** `403 Forbidden`
```json
{
  "message": "This lesson does not belong to you."
}
```

> **Note:** Push delivery is best-effort — a student with no push token simply receives the email only. Email goes to the learner address (or contact email if the learner has none); if neither exists, only the activity log is written.

---

#### `POST /api/v1/instructor/lessons/{lesson}/notify-arrived`

**Auth required:** Yes (Bearer token — instructor only)

Notifies the student that the instructor has arrived at the lesson pickup point.

When the student has a user account, this creates a message row (`type: "lesson_arrived"`, `meta: {"lesson_id": ...}`) and `MessageObserver` fires the full pipeline from it:
- Emails the student (`InstructorArrivedNotification`), routed to the learner's email, falling back to the contact email.
- Queues a push notification — **only** when the student's user account has a registered Expo push token (delivered by the `push:send-queued` scheduler).
- Writes an activity log entry for the instructor's timeline.
- The message appears in the student's conversation thread and unread counts.

When the student has **no** user account (a message row is impossible — `to` is a users FK), the endpoint falls back to sending the email directly and writing the activity log inline; no push or message row is possible.

**URL Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `lesson` | integer | Lesson ID. Must belong to the authenticated instructor. |

**Request Body:** None

**Success Response:** `200 OK`
```json
{
  "message": "Arrived notification sent successfully."
}
```

**Error Response (not your lesson):** `403 Forbidden`
```json
{
  "message": "This lesson does not belong to you."
}
```

> **Note:** Push delivery is best-effort — a student with no push token simply receives the email only. Email goes to the learner address (or contact email if the learner has none); if neither exists, only the activity log is written.

---

#### `PATCH /api/v1/instructor/lessons/{lesson}/mileage`

**Auth required:** Yes (Bearer token — instructor only)

Records or updates the mileage (miles driven) for a lesson. The lesson must belong to the authenticated instructor.

**URL Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `lesson` | integer | Lesson ID. Must belong to the authenticated instructor. |

**Request Body:**

| Field | Type | Required | Validation | Description |
|-------|------|----------|------------|-------------|
| `mileage` | integer\|null | No | min:0, max:9999 | Miles driven during the lesson. Send `null` to clear. |

**Example Request:**
```json
{
  "mileage": 42
}
```

**Success Response:** `200 OK`
```json
{
  "message": "Mileage updated successfully.",
  "mileage": 42
}
```

**Error Response (not your lesson):** `403 Forbidden`
```json
{
  "message": "This lesson does not belong to you."
}
```

**Error Response (validation):** `422 Unprocessable Entity`
```json
{
  "message": "The mileage field must be an integer.",
  "errors": {
    "mileage": ["The mileage field must be an integer."]
  }
}
```

---

#### `POST /api/v1/instructor/lessons/{lesson}/deletion-request`

**Auth required:** Yes (Bearer token — instructor only)

Asks Head Office to permanently delete a past lesson that was logged by mistake (a duplicate, or a lesson that never happened). The lesson is **not** deleted now: it stays in the diary with a "Deletion pending" tag until an owner or the bookings team approves (lesson deleted) or rejects (lesson kept) it in the CRM. The instructor gets a push either way (see **Push payloads** below). Pupils are never emailed. While the request is pending the lesson is not invoiced to the pupil; if it is rejected or withdrawn, normal weekly invoicing resumes.

Only lessons where `can_request_deletion` is `true` can be requested. The rules are checked here **and again when Head Office approves**:

- The lesson belongs to the instructor and has already started (UK time).
- It is still `pending` — not signed off (`completed`), not cancelled, not a draft (unconfirmed) booking, not banked for rebooking.
- No money has moved: no payout, no paid or refunded payment, no open Stripe invoice, not part of a booking paid upfront, not imported as paid, no instructor finance row linked to it. Cash lessons qualify (cash is only recorded at sign-off).
- No other request for this lesson is pending.

**Throttle:** 30 requests / minute.

**URL Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `lesson` | integer | Lesson ID. Must belong to the authenticated instructor. |

**Request Body:**

| Field | Type | Required | Validation | Description |
|-------|------|----------|------------|-------------|
| `reason` | string | Yes | min:3, max:1000 | Why the lesson should be deleted. Field placeholder: *"Why should this lesson be deleted?"* |

**Example Request:**
```json
{
  "reason": "Duplicate - I logged this lesson twice."
}
```

**Success Response:** `201 Created`
```json
{
  "data": {
    "id": 12,
    "lesson_id": 345,
    "status": "pending",
    "reason": "Duplicate - I logged this lesson twice.",
    "requested_at": "2026-11-20T10:08:22.000000Z",
    "decided_at": null,
    "cancelled_at": null
  }
}
```

**Error Response (not your lesson):** `403 Forbidden`
```json
{
  "message": "This lesson does not belong to you."
}
```

**Error Response (reason missing / too short / too long):** `422 Unprocessable Entity`
```json
{
  "message": "Please say why this lesson should be deleted.",
  "errors": {
    "reason": ["Please say why this lesson should be deleted."]
  }
}
```

**Error Response (lesson not eligible, or already pending):** `422 Unprocessable Entity` — always under the `lesson` key. Show `message` as is.
```json
{
  "message": "This lesson has been paid for, so it can't be deleted.",
  "errors": {
    "lesson": ["This lesson has been paid for, so it can't be deleted."]
  }
}
```

Possible `lesson` messages:

| Message |
|---------|
| A deletion request is already pending for this lesson. |
| This lesson has been cancelled, so there is nothing to delete. |
| This lesson has been signed off, so it can't be deleted. |
| This lesson's booking hasn't been confirmed, so it can't be deleted. |
| This lesson is waiting to be rebooked, so it can't be deleted. |
| This lesson hasn't happened yet. Cancel it from the diary instead. |
| This lesson has an instructor payout, so it can't be deleted. |
| This lesson has been paid for, so it can't be deleted. |
| This lesson has a refunded payment, so it can't be deleted. |
| This lesson has an open invoice the pupil could still pay, so it can't be deleted until the invoice is cancelled. |
| This lesson was paid for upfront as part of its booking, so it can't be deleted. |
| This lesson was imported as paid from the previous system, so it can't be deleted. |
| This lesson has a payment recorded in the instructor's finances, so it can't be deleted. |

**Deletion fields on lesson payloads (additive).** Returned on every instructor-facing lesson object: `GET /instructor/lessons`, `GET /instructor/lessons/{date}`, `GET /students/{student}/lessons`, `GET /students/{student}/lessons/{lesson}` and `GET /instructor/calendar/items` (on the calendar item, for its lesson). For pupils, and for calendar items without a lesson, the fields are always `false` / `null`.

| Field | Type | Description |
|-------|------|-------------|
| `deletion_pending` | boolean | A deletion request is waiting for Head Office. Show the **"Deletion pending"** tag and keep the lesson visible. |
| `deletion_request` | object\|null | The pending request: `{ "id": 12, "status": "pending", "reason": "…", "requested_at": "2026-11-20T10:08:22.000000Z" }`. `null` when nothing is pending. |
| `can_request_deletion` | boolean | Show the **"Request deletion"** button. `true` only for the lesson's own instructor, when nothing is pending and the lesson meets the rules above. |
| `deletion_blocked_reason` | string\|null | Why the lesson can't be deleted (one of the messages above, except "already pending"). `null` when it can be requested or a request is pending. Optional to show; useful as helper text. |

---

#### `DELETE /api/v1/instructor/lessons/{lesson}/deletion-request`

**Auth required:** Yes (Bearer token — instructor only)

Withdraws the instructor's pending deletion request. The lesson stays as it is and the "Deletion pending" tag goes away (`deletion_pending: false`, `can_request_deletion` back to `true` if the lesson still qualifies). The withdrawn request is kept for the audit trail with status `cancelled`. No push is sent.

**Throttle:** 30 requests / minute.

**Request Body:** None

**Success Response:** `200 OK`
```json
{
  "message": "Deletion request cancelled."
}
```

**Error Response (not your lesson):** `403 Forbidden`
```json
{
  "message": "This lesson does not belong to you."
}
```

**Error Response (nothing pending — e.g. Head Office already decided):** `404 Not Found`
```json
{
  "message": "No pending deletion request found for this lesson."
}
```

**Push payloads (instructor).** Queued to the instructor's user when Head Office decides, only when they have an Expo token; delivered by `push:send-queued`.

| Decision | Title | Body | `data` |
|----------|-------|------|--------|
| Approved | Lesson deleted | Your request was approved. The lesson with {pupil} on {Tue 17 Nov at 10:00} has been deleted. | `{ "type": "lesson_deletion_approved", "lesson_deletion_request_id": 12, "lesson_id": 345, "student_id": 7, "lesson_date": "2026-11-17", "lesson_start_time": "10:00" }` |
| Rejected | Deletion request rejected | Your request to delete the lesson with {pupil} on {Tue 17 Nov at 10:00} was rejected. The lesson has been kept. | `{ "type": "lesson_deletion_rejected", "lesson_deletion_request_id": 12, "lesson_id": 345, "student_id": 7, "lesson_date": "2026-11-17", "lesson_start_time": "10:00" }` |

On `lesson_deletion_approved` the lesson no longer exists (`lesson_id` is for matching only; fetching it returns `404`) — refresh the diary or the pupil's lesson list. On `lesson_deletion_rejected`, open the lesson (`GET /students/{student_id}/lessons/{lesson_id}`) or refresh the diary for `lesson_date`. `student_id` may be `null` if the pupil record was removed.

---

#### `GET /api/v1/instructor/packages`

**Auth required:** Yes (Bearer token — instructor only)

Returns all active packages for the authenticated instructor.

**Request Body:** None

**Success Response:** `200 OK`
```json
{
  "data": [
    {
      "id": 1,
      "name": "10 Hour Package",
      "description": "Ten one-hour driving lessons",
      "total_price_pence": 35000,
      "lessons_count": 10,
      "lesson_price_pence": 3500,
      "formatted_total_price": "£350.00",
      "formatted_lesson_price": "£35.00",
      "booking_fee": "£19.99",
      "digital_fee": "£39.90",
      "total_price": "£409.89",
      "weekly_payment": "£40.99",
      "active": true,
      "is_one_off": false,
      "visible_to_pupils": true,
      "has_stripe_price": true
    }
  ]
}
```

**Package Object Fields:**

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Package record ID |
| `name` | string | Package name |
| `description` | string\|null | Package description |
| `total_price_pence` | integer | Base package price in pence, **before fees** (e.g., 35000 = £350.00) |
| `lessons_count` | integer | Number of lessons in the package |
| `lesson_price_pence` | integer | Base price per lesson in pence, before fees |
| `formatted_total_price` | string | Base package price, **before fees** (e.g., "£350.00") — instructor-facing only |
| `formatted_lesson_price` | string | Base per-lesson price, before fees (e.g., "£35.00") |
| `booking_fee` | string | One-off booking fee per order, formatted (e.g., "£19.99") |
| `digital_fee` | string | Digital fee for the whole package (£3.99 × lessons), formatted (e.g., "£39.90") |
| `total_price` | string | **What the pupil pays**: package + booking fee + digital fee, formatted (e.g., "£409.89") |
| `weekly_payment` | string | Per-lesson amount when paying weekly, fees included (`total_price ÷ lessons_count`), formatted |
| `active` | boolean | Whether the package is active |
| `is_one_off` | boolean | `true` for reusable short-notice "One-Off Package" rows created from Offer Slot |
| `visible_to_pupils` | boolean | `true` when pupils can choose this package. `false` is a private package (friends and family). Instructor lists still include it. Pupil package lists omit it. Defaults to `true` when omitted on create. |
| `has_stripe_price` | boolean | Whether a Stripe price is configured for this package |

> **Note:** Only active packages are returned. Private packages (`visible_to_pupils: false`) are included here so the instructor app can show the toggle. Packages without a Stripe price (`has_stripe_price: false`) cannot be used for upfront payments.

> **Pricing shown to pupils:** Any screen a pupil (or an instructor booking on a pupil's behalf) uses to choose a package must show `total_price` / `weekly_payment` and itemise `booking_fee` + `digital_fee` — never `formatted_total_price` alone, which excludes the fees the pupil is charged. Use `GET /api/v1/packages/{package}/pricing` for raw numeric values.

---

#### `POST /api/v1/instructor/packages`

**Auth required:** Yes (Bearer token — instructor only)

Creates a new bespoke package for the authenticated instructor. The instructor must have completed Stripe Connect onboarding (`charges_enabled: true`). A Stripe Product and Price are automatically created during this process.

**Request Body:**

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `name` | string | Yes | Package name (max 255 characters) |
| `description` | string | No | Package description |
| `total_price_pence` | integer | Yes | Total price in pence (e.g., 35000 = £350.00). Min: 0 |
| `lessons_count` | integer | Yes | Number of lessons in the package. Min: 1 |
| `visible_to_pupils` | boolean | No | `true` (default) shows the package to pupils. `false` keeps it private to instructors and admins. Omit to leave the default. |

**Example Request:**
```json
{
  "name": "5 Hour Starter Package",
  "description": "Five one-hour driving lessons for beginners",
  "total_price_pence": 17500,
  "lessons_count": 5,
  "visible_to_pupils": false
}
```

**Success Response:** `201 Created`
```json
{
  "data": {
    "id": 12,
    "name": "5 Hour Starter Package",
    "description": "Five one-hour driving lessons for beginners",
    "total_price_pence": 17500,
    "lessons_count": 5,
    "lesson_price_pence": 3500,
    "formatted_total_price": "£175.00",
    "formatted_lesson_price": "£35.00",
    "booking_fee": "£19.99",
    "digital_fee": "£19.95",
    "total_price": "£214.94",
    "weekly_payment": "£42.99",
    "active": true,
    "is_one_off": false,
    "visible_to_pupils": false,
    "has_stripe_price": true
  }
}
```

**Error Responses:**

`422 Unprocessable Entity` — Validation failed:
```json
{
  "message": "The name field is required.",
  "errors": {
    "name": ["Package name is required"]
  }
}
```

`422 Unprocessable Entity` — Stripe onboarding incomplete:
```json
{
  "message": "Stripe must be connected before packages can be created for this instructor.",
  "errors": {
    "package": ["Stripe must be connected before packages can be created for this instructor."]
  }
}
```

---

#### `PUT /api/v1/instructor/packages/{package}`

**Auth required:** Yes (Bearer token — instructor only)

Updates an existing package owned by the authenticated instructor. Returns `403` if the package does not belong to the instructor.

**URL Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `package` | integer | Package ID |

**Request Body:**

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `name` | string | Yes | Package name (max 255 characters) |
| `description` | string | No | Package description |
| `total_price_pence` | integer | Yes | Total price in pence (e.g., 35000 = £350.00). Min: 0 |
| `lessons_count` | integer | Yes | Number of lessons in the package. Min: 1 |
| `visible_to_pupils` | boolean | No | `true` shows the package to pupils. `false` keeps it private. Omit to leave the current value unchanged. |

**Example Request:**
```json
{
  "name": "5 Hour Starter Package (Updated)",
  "description": "Five one-hour driving lessons — now with free resources",
  "total_price_pence": 16000,
  "lessons_count": 5,
  "visible_to_pupils": true
}
```

**Success Response:** `200 OK`
```json
{
  "data": {
    "id": 12,
    "name": "5 Hour Starter Package (Updated)",
    "description": "Five one-hour driving lessons — now with free resources",
    "total_price_pence": 16000,
    "lessons_count": 5,
    "lesson_price_pence": 3200,
    "formatted_total_price": "£160.00",
    "formatted_lesson_price": "£32.00",
    "booking_fee": "£19.99",
    "digital_fee": "£19.95",
    "total_price": "£199.94",
    "weekly_payment": "£39.99",
    "active": true,
    "is_one_off": false,
    "visible_to_pupils": true,
    "has_stripe_price": true
  }
}
```

**Error Responses:**

`403 Forbidden` — Package not owned by this instructor:
```json
{
  "message": "You do not own this package."
}
```

`422 Unprocessable Entity` — Validation failed:
```json
{
  "message": "The name field is required.",
  "errors": {
    "name": ["Package name is required"]
  }
}
```

---

#### `DELETE /api/v1/instructor/packages/{package}`

**Auth required:** Yes (Bearer token — instructor only)

Removes one of the authenticated instructor's own packages. This is the same action as **Remove Package** in the CRM (`DELETE /instructors/{instructor}/packages/{package}` on the web, `InstructorService::deactivatePackage()`): the package is set to `active: false`, so it drops out of `GET /instructor/packages`, `GET /student/packages` and booking. It is **not** deleted. Existing orders, lessons and payments keep their history and are not changed. The change is logged in the instructor's activity log. Restoring is **web only** (CRM package list → Restore). Removing an already-removed package returns `200` with no change.

**URL Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `package` | integer | Package ID |

**Request Body:** None

**Success Response:** `200 OK`
```json
{
  "data": {
    "id": 12,
    "name": "5 Hour Starter Package",
    "description": "Five one-hour driving lessons",
    "total_price_pence": 16000,
    "lessons_count": 5,
    "lesson_price_pence": 3200,
    "formatted_total_price": "£160.00",
    "formatted_lesson_price": "£32.00",
    "booking_fee": "£19.99",
    "digital_fee": "£19.95",
    "total_price": "£199.94",
    "weekly_payment": "£39.99",
    "active": false,
    "is_one_off": false,
    "visible_to_pupils": true,
    "has_stripe_price": true
  },
  "message": "Package removed."
}
```

**Error Responses:**

`403 Forbidden` — Package not owned by this instructor (includes platform packages), or the token is not an instructor:
```json
{
  "message": "You do not own this package."
}
```

`404 Not Found` — Unknown package ID (Laravel default body; key off the status code, not the text):
```json
{
  "message": "No query results for model [App\\Models\\Package] 99999"
}
```

> **App action:** confirm before calling (mirror the CRM dialog: "This hides {name} from booking and the mobile app. Existing orders, lessons, and payments keep their history and are not changed."). On `200`, drop the package from the list (or re-fetch `GET /instructor/packages`). Do not offer Restore in the app; tell the instructor it can be restored from the web portal.

---

### Instructor Calendar Feed

A private, subscribable iCalendar (`.ics`) feed of the instructor's booked lessons and driving tests, for Google, Apple and Outlook Calendar. Read-only: the calendar app polls the feed URL (typically every few hours, Google up to ~24h), so changes in the diary — moves, cancellations, new bookings — appear on the next refresh. Nothing is written back.

**Calendar Feed Object:**

| Field | Type | Description |
|-------|------|-------------|
| `url` | string | `https://…/calendar/feed/{token}.ics` — the feed itself. Show it with a Copy button (for Outlook or "subscribe by URL"). |
| `webcal_url` | string | Same URL with the `webcal://` scheme. Opening it on iOS/macOS offers to subscribe in Apple Calendar. |
| `google_url` | string | `https://calendar.google.com/calendar/r?cid=<url-encoded webcal_url>` — opens Google Calendar's "Add calendar" for this feed. |

**What the feed contains:** one event per diary item from 30 days ago to 12 months ahead (UK dates): reserved, booked and completed lessons; holds the instructor or Head Office made (shown as tentative); and practical tests. Cancelled lessons, open/blocked-out slots, travel time and a pupil's own unpaid website/app checkout holds are left out. Each event's title is `Lesson - {pupil name}` or `Driving test - {pupil name}` (`Driving test` alone when no pupil is linked). Times are `Europe/London` (with a `VTIMEZONE`). The location is the pupil's default pickup point when they have one. No phone numbers, emails or payment details are included. A paid driving test shows the test appointment itself (the lesson's times); an unpaid test shows the whole diary block, which for tests booked in Drive+ includes the 1hr prep and 30min buffer. Event UIDs are stable (`lesson-{id}` for lessons, `calendar-item-{id}` for driving tests), so a moved lesson updates rather than duplicates and a test keeps its event when it is paid or its payment is cancelled.

**Public feed endpoint (no Bearer token):** `GET /calendar/feed/{token}.ics` → `200 text/calendar`; unknown or reset token → `404`. Rate limited to 30 requests/min per feed and 120/min per IP (`429`). The app never needs to call it — hand the URLs to the calendar app.

---

#### `GET /api/v1/instructor/calendar-feed`

**Auth required:** Yes (Bearer token — instructor only)

Returns the instructor's feed links. The secret token is created on the first call, so the links are stable across calls until reset.

**Success Response:** `200 OK`
```json
{
  "data": {
    "url": "https://app.drive-plus.co.uk/calendar/feed/Xr4b9QdT1mZk0aVnW3sLpE7yGh2cJ8uFo5iBqN6t.ics",
    "webcal_url": "webcal://app.drive-plus.co.uk/calendar/feed/Xr4b9QdT1mZk0aVnW3sLpE7yGh2cJ8uFo5iBqN6t.ics",
    "google_url": "https://calendar.google.com/calendar/r?cid=webcal%3A%2F%2Fapp.drive-plus.co.uk%2Fcalendar%2Ffeed%2FXr4b9QdT1mZk0aVnW3sLpE7yGh2cJ8uFo5iBqN6t.ics"
  }
}
```

**Error Responses:**

`403 Forbidden` — token is not an instructor:
```json
{
  "message": "Only instructors have a calendar feed."
}
```

---

#### `POST /api/v1/instructor/calendar-feed/reset`

**Auth required:** Yes (Bearer token — instructor only)

Replaces the secret token. The old URL returns `404` straight away, so any calendar subscribed to it stops updating and the instructor must add the new link. No request body. Rate limited to 10/min. Logged in the instructor's activity log.

**Success Response:** `200 OK` — same shape as `GET`, with the new links:
```json
{
  "data": {
    "url": "https://app.drive-plus.co.uk/calendar/feed/N0vA7kq2RtYs5LmXc9WbZ3pHf1gJd8eUo4iCyT6r.ics",
    "webcal_url": "webcal://app.drive-plus.co.uk/calendar/feed/N0vA7kq2RtYs5LmXc9WbZ3pHf1gJd8eUo4iCyT6r.ics",
    "google_url": "https://calendar.google.com/calendar/r?cid=webcal%3A%2F%2Fapp.drive-plus.co.uk%2Fcalendar%2Ffeed%2FN0vA7kq2RtYs5LmXc9WbZ3pHf1gJd8eUo4iCyT6r.ics"
  }
}
```

**Error Responses:** `403` as above; `429 Too Many Requests` over the limit.

> **App action:** on a "Calendar sync" screen call `GET`, then offer "Add to Apple Calendar" (open `webcal_url`), "Add to Google Calendar" (open `google_url` in the browser) and "Copy link" (`url`). Offer "Reset link" behind a confirm ("The current link stops working and any calendar using it stops updating."), then replace the shown links with the response. Tell the instructor to keep the link private: anyone with it can see pupil names.

---

### Instructor Finances

Payments and expenses tracking. Every finance record has an optional receipt (PDF/JPG/PNG) on private S3 — the `receipt.url` field is a short-lived signed URL (20-minute TTL), re-fetch the record to get a fresh URL before rendering.

**Finance Object (shared across all Finance endpoints):**

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Finance record ID |
| `type` | string | `payment` or `expense` |
| `category` | string | Slug from `/finances/config`. Default `none` (uncategorised). Valid list depends on `type`: expense categories for expenses, payment categories for payments. |
| `category_label` | string\|null | Human-readable label (e.g., `"Fuel"`). `null` only when `category` is set to an unknown slug. |
| `vehicle_id` | integer\|null | When the row is attached to a vehicle (e.g. fuel, vehicle insurance, MOT, servicing, repairs, road tax, breakdown cover). `null` for non-vehicle categories (advertising, phone, accountant fees, business insurance, etc.). See `category_meta.{slug}.method_dependent` in `/finances/config` to decide when to require it. |
| `payment_method` | string\|null | Slug from `/finances/config` (e.g., `bank_transfer`, `card`). `null` when unspecified. |
| `payment_method_label` | string\|null | Human-readable label (e.g., `"Bank Transfer"`). |
| `description` | string | Description (max 255 chars) |
| `amount_pence` | integer | Amount in pence (e.g., 3500 = £35.00) |
| `formatted_amount` | string | Human-readable GBP amount (e.g., `"£35.00"`) |
| `is_recurring` | boolean | Whether this record is part of a recurring series. **On create, the backend generates the full series upfront** — see Finances (Create). |
| `recurrence_frequency` | string\|null | `weekly`, `monthly`, `yearly`, or `null` when not recurring. Labels come from `/finances/config` → `recurrence_frequencies` (`yearly` displays as "Annually"). |
| `recurrence_frequency_label` | string\|null | Human-readable label (e.g., `"Annually"`). `null` when not recurring. |
| `recurrence_iterations` | integer\|null | Total occurrences in the series, **including the first record** (1–60). `null` when not recurring. |
| `recurrence_group_id` | string\|null | UUID shared by every record generated as one recurring series. `null` for standalone records (including recurring records created before series generation existed, or single-iteration ones). |
| `date` | string | YYYY-MM-DD |
| `notes` | string\|null | Free-text notes (max 1000 chars) |
| `receipt` | object\|null | `null` when no receipt. Object has `url` (signed S3 URL, 20-min TTL), `original_name`, `mime_type`, `size_bytes`, `status` and `thumbnail_url` — see **Receipt processing** under `POST /finances/{finance}/receipt`. |
| `created_at` | string | ISO 8601 |
| `updated_at` | string | ISO 8601 |

---

#### `GET /api/v1/instructor/finances/config`

**Auth required:** Yes (Bearer token — instructor only)

Returns the dropdown options used by the finance screens **plus** the per-category HMRC metadata and the instructor's active vehicles. **Cache this client-side on login and refresh after the user has been on the web app** (vehicles can change there).

**Request Body:** None

**Success Response:** `200 OK`
```json
{
  "expense_categories": {
    "none": "None",
    "fuel": "Fuel",
    "insurance": "Insurance",
    "mot": "MOT",
    "repairs": "Repairs",
    "advertising": "Advertising",
    "franchise_fee": "Franchise Fee"
  },
  "payment_categories": {
    "none": "None",
    "franchise_payout": "Franchise Payout",
    "hmrc_tax": "HMRC Tax",
    "referral": "Referral"
  },
  "payment_methods": {
    "bank_transfer": "Bank Transfer",
    "card": "Card",
    "cash": "Cash",
    "cheque": "Cheque",
    "direct_debit": "Direct Debit",
    "paypal": "PayPal",
    "standing_order": "Standing Order"
  },
  "mileage_types": {
    "business": "Business",
    "personal": "Personal"
  },
  "recurrence_frequencies": {
    "weekly": "Weekly",
    "monthly": "Monthly",
    "yearly": "Annually"
  },
  "recurrence": {
    "max_iterations": 60
  },
  "receipt": {
    "max_size_kb": 20480,
    "allowed_mimes": ["pdf", "jpg", "jpeg", "png"]
  },
  "category_meta": {
    "fuel":       { "method_dependent": true,  "claimable": true,  "selectable_in_picker": true, "itsa_bucket": "carVanTravelExpenses" },
    "mot":        { "method_dependent": true,  "claimable": true,  "selectable_in_picker": true, "itsa_bucket": "carVanTravelExpenses" },
    "advertising":{ "method_dependent": false, "claimable": true,  "selectable_in_picker": true, "itsa_bucket": "advertisingCosts" },
    "food_drink": { "method_dependent": false, "claimable": false, "selectable_in_picker": false, "itsa_bucket": null },
    "franchise_fee":    { "method_dependent": false, "claimable": true, "selectable_in_picker": true,  "itsa_bucket": "professionalFees" },
    "franchise_payout": { "method_dependent": false, "claimable": true, "selectable_in_picker": false, "itsa_bucket": "professionalFees" }
  },
  "vehicles": [
    {
      "id": 14,
      "display_name": "My tuition car",
      "registration": "AB12 CDE",
      "engine_size_cc": 1600,
      "method": "simplified",
      "method_label": "Simplified",
      "business_use_percentage": 95.0,
      "acquired_on": "2024-09-01",
      "disposed_on": null,
      "method_locked": false,
      "created_at": "2026-05-19T08:00:00+00:00",
      "updated_at": "2026-05-19T08:00:00+00:00"
    }
  ]
}
```

Category + payment-method keys above are illustrative — the full list lives in `config/finances.php` on the server. When creating or updating a record, send the **slug** (e.g., `"fuel"`), not the label.

**`category_meta` flags (per slug):**

| Flag | Meaning |
|------|---------|
| `method_dependent` | `true` for vehicle running costs (fuel, MOT, servicing, repairs, road tax, vehicle insurance, breakdown cover). When `true`, the expense form **must show a vehicle picker** and `vehicle_id` should be sent on POST/PUT. When the picked vehicle has `method = "simplified"`, show a warning that the row will be kept for records but excluded from HMRC payloads (mileage allowance covers it). |
| `claimable` | `false` for categories that never reach HMRC (`hmrc_tax`, `food_drink`, internal `our_account`, etc.). |
| `selectable_in_picker` | `false` for categories that are kept in the table for historical-row integrity but hidden from new entry. Filter your dropdown by this. Current hidden slugs: `food_drink`, `imported`, `franchise_payout`. When **editing** a record that already uses a hidden slug, keep that slug as an option (or leave `category` out of the PUT) so the record still saves. |

**Franchise fees:** log them as `type: "expense"`, `category: "franchise_fee"` (label "Franchise Fee"). The old `franchise_payout` payment slug is hidden (`selectable_in_picker: false`) but stays in `payment_categories` so existing payment rows keep their "Franchise Payout" label and can still be edited.
| `itsa_bucket` | The HMRC ITSA expense bucket (camelCase) this category maps to. Informational — the mobile app does not need to send this anywhere. `null` when the category is excluded from HMRC payloads. |

**`vehicles` list:**

Active vehicles only (`disposed_on IS NULL`). If the instructor has no vehicles yet, the array is empty — the mobile app should still allow logging non-vehicle expenses (`category_meta.{slug}.method_dependent === false`) but should prompt the user to set up a vehicle on the web before logging anything vehicle-related. Use `/api/v1/instructor/vehicles?include_disposed=1` to retrieve disposed vehicles as well (e.g. for displaying historical rows that reference them).

---

#### `GET /api/v1/instructor/finances/summary`

**Auth required:** Yes (Bearer token — instructor only)

Overview screen: finances + mileage for the date range, plus aggregate stats. Designed as a single call the app makes when the finance dashboard loads.

**Query Params:**

| Param | Type | Required | Description |
|-------|------|----------|-------------|
| `from` | string | No | YYYY-MM-DD. Defaults to 30 days before `to`. |
| `to` | string | No | YYYY-MM-DD. Defaults to today. |

When both `from` and `to` are omitted, the response covers **the last 30 days** and returns `date_range.default_applied: true` so the app can show a "Last 30 days" badge.

**Success Response:** `200 OK`
```json
{
  "date_range": {
    "from": "2026-03-25",
    "to": "2026-04-24",
    "default_applied": true
  },
  "finances": [
    { "id": 12, "type": "expense", "category": "fuel", "category_label": "Fuel", "payment_method": "card", "payment_method_label": "Card", "description": "BP Fillup", "amount_pence": 7500, "formatted_amount": "£75.00", "is_recurring": false, "recurrence_frequency": null, "recurrence_frequency_label": null, "recurrence_iterations": null, "recurrence_group_id": null, "date": "2026-04-22", "notes": null, "receipt": { "url": "https://...", "original_name": "receipt.pdf", "mime_type": "application/pdf", "size_bytes": 45123, "status": "ready", "thumbnail_url": null }, "created_at": "2026-04-22T08:12:00+00:00", "updated_at": "2026-04-22T08:12:00+00:00" }
  ],
  "lesson_income": [
    { "key": "payout-311", "source": "payout", "description": "Lesson – Sarah Jones", "package_name": "Test Ready", "date": "2026-04-20", "amount_pence": 3500, "formatted_amount": "£35.00" },
    { "key": "lesson-982", "source": "cash", "description": "Lesson – Tom Reid", "package_name": null, "date": "2026-04-18", "amount_pence": 4000, "formatted_amount": "£40.00" }
  ],
  "mileage": [
    { "id": 5, "date": "2026-04-22", "start_mileage": 45210, "end_mileage": 45250, "miles": 40, "is_complete": true, "finish_mileage_needed": false, "type": "business", "type_label": "Business", "notes": null, "created_at": "2026-04-22T16:00:00+00:00", "updated_at": "2026-04-22T16:00:00+00:00" }
  ],
  "stats": {
    "total_records": 42,
    "total_lesson_income_pence": 7500,
    "total_lesson_income_formatted": "£75.00",
    "total_payments_pence": 123456,
    "total_payments_formatted": "£1,234.56",
    "total_expenses_pence": 65432,
    "total_expenses_formatted": "£654.32",
    "net_balance_pence": 58024,
    "net_balance_formatted": "£580.24",
    "total_trips": 15,
    "business_miles": 450,
    "personal_miles": 80,
    "total_miles": 530
  }
}
```

**Notes:**
- `/summary` is unpaginated within its date range — intended for the overview screen where stats need to reflect the full window.
- For infinite-scroll through history, use `/finances` and `/mileage` list endpoints instead, which cursor-paginate.
- `stats.total_records` counts finance rows only (not mileage, not lesson income).
- `lesson_income` is the money the instructor received for lessons in the date range (by lesson date), newest first. It is **read-only** and derived on the fly, not stored as finance records, so it has no `id` and can't be edited, deleted or given a receipt. `source`: `payout` (card lesson, Stripe payout paid), `cash` or `alternative` (pupil paid the instructor directly, lesson signed off). Card lessons appear only once their payout is paid. Never `POST` these to `/finances`, as they would be counted twice.
- `stats.total_payments_pence` and `stats.net_balance_pence` **include** lesson income (matches the CRM Finances tab). `stats.total_lesson_income_pence` gives the lesson-income part on its own.

---

#### `POST /api/v1/instructor/finances/export`

**Auth required:** Yes (Bearer token — instructor only). Rate limited to 10 requests per minute.

Exports the instructor's payments (manual payments **and** lesson income), expenses and mileage in a date range as one CSV. Same rows as `/finances/summary` for that range. The instructor is always taken from the token, so only their own data is exported.

**Request Body (JSON):**

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `from` | string | Yes | YYYY-MM-DD, inclusive. |
| `to` | string | Yes | YYYY-MM-DD, inclusive. Must be on or after `from`. |
| `delivery` | string | No | `email` (default) or `download`. |

```json
{ "from": "2026-04-06", "to": "2026-11-15", "delivery": "email" }
```

**Success Response — `delivery: "email"`:** `202 Accepted`. The CSV is queued as an attachment to the instructor's account email.
```json
{
  "message": "Your finance export has been emailed to sam@example.com.",
  "email": "sam@example.com",
  "from": "2026-04-06",
  "to": "2026-11-15",
  "counts": { "payments": 132, "expenses": 82, "mileage": 96 }
}
```

**Success Response — `delivery: "download"`:** `200 OK`, body is the CSV file.
- `Content-Type: text/csv; charset=UTF-8`
- `Content-Disposition: attachment; filename="finances-2026-04-06-to-2026-11-15.csv"`

**CSV format:** UTF-8 with BOM (opens cleanly in Excel), comma-separated, one header row. Rows come in three blocks, each oldest first: payments, then expenses, then mileage. An empty range returns just the header row. Fields are RFC 4180 quoted (embedded `"` doubled). Text cells starting with `=`, `+`, `-`, `@`, tab or CR are prefixed with `'` so spreadsheets don't run them as formulas; numeric cells are never prefixed.

| Column | Payments | Expenses | Mileage |
|--------|----------|----------|---------|
| `record_type` | `payment` | `expense` | `mileage` |
| `date` | YYYY-MM-DD | YYYY-MM-DD | YYYY-MM-DD |
| `source` | `manual` (finance record), or `payout` / `cash` / `alternative` (lesson income) | `manual` | empty |
| `category` | Category label (e.g. `Lesson income`, `Referral`) | Category label (e.g. `Fuel`) | empty |
| `description` | Description (lesson income: `Lesson – <pupil name>`) | Description | empty |
| `amount_gbp` | e.g. `35.00` | e.g. `75.00` | empty |
| `payment_method` | Payment method label, or empty | Payment method label, or empty | empty |
| `mileage_type` | empty | empty | `Business` / `Personal` |
| `start_mileage` | empty | empty | Odometer start |
| `end_mileage` | empty | empty | Odometer finish, or empty if not logged yet |
| `miles` | empty | empty | Miles (`0` while finish is missing) |
| `notes` | Notes (lesson income: package name) | Notes | Notes |

**Error Responses:**
- `401` — missing/invalid token.
- `403` — the user is not an instructor: `{ "message": "Only instructors can export finances." }`
- `422` — validation, e.g. `{ "message": "The to field must be a date after or equal to from.", "errors": { "to": ["The to field must be a date after or equal to from."] } }`
- `429` — more than 10 exports in a minute.

**Notes:**
- Prefer `email`: no file handling needed in the app. Use `download` only if the app wants to save/share the file itself.
- The email subject is "Your finance export for <period>" and is editable in the admin email templates (`instructor.finance_export`).

---

#### `GET /api/v1/instructor/finances`

**Auth required:** Yes (Bearer token — instructor only)

Cursor-paginated list of finance records, ordered by date descending. Intended for the "all finances" scrolling view.

**Query Params:**

| Param | Type | Required | Description |
|-------|------|----------|-------------|
| `type` | string | No | Filter to `payment` or `expense`. Omit for both. |
| `from` | string | No | YYYY-MM-DD. Defaults to 30 days before `to`. |
| `to` | string | No | YYYY-MM-DD. Defaults to today. |
| `cursor` | string | No | Opaque cursor from a previous response (`next_cursor`). |
| `per_page` | integer | No | 1–100. Default 25. |

**Success Response:** `200 OK`
```json
{
  "data": [
    { "id": 12, "type": "expense", "category": "fuel", "category_label": "Fuel", "payment_method": "card", "payment_method_label": "Card", "description": "BP Fillup", "amount_pence": 7500, "formatted_amount": "£75.00", "is_recurring": false, "recurrence_frequency": null, "recurrence_frequency_label": null, "recurrence_iterations": null, "recurrence_group_id": null, "date": "2026-04-22", "notes": null, "receipt": null, "created_at": "2026-04-22T08:12:00+00:00", "updated_at": "2026-04-22T08:12:00+00:00" }
  ],
  "path": "https://example.test/api/v1/instructor/finances",
  "per_page": 25,
  "next_cursor": "eyJpZCI6MTIsImRhdGUiOiIyMDI2LTA0LTIyIn0",
  "next_page_url": "https://example.test/api/v1/instructor/finances?cursor=eyJpZCI6MTIsImRhdGUiOiIyMDI2LTA0LTIyIn0",
  "prev_cursor": null,
  "prev_page_url": null
}
```

**Pagination protocol:**
1. First call: omit `cursor`.
2. Response includes `next_cursor`. If it is `null`, there are no more results.
3. Otherwise, make the next call with `?cursor=<next_cursor>` (plus the same `from`/`to`/`type` params) to get the next page.

---

#### `GET /api/v1/instructor/finances/{finance}`

**Auth required:** Yes (Bearer token — instructor only)

Fetch a single finance record by ID. The record must belong to the authenticated instructor (403 otherwise). Useful for detail screens or to refresh a stale `receipt.url`.

**URL Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `finance` | integer | Finance record ID |

**Success Response:** `200 OK`
```json
{
  "data": {
    "id": 12,
    "type": "expense",
    "category": "fuel",
    "category_label": "Fuel",
    "payment_method": "card",
    "payment_method_label": "Card",
    "description": "BP Fillup",
    "amount_pence": 7500,
    "formatted_amount": "£75.00",
    "is_recurring": false,
    "recurrence_frequency": null,
    "recurrence_frequency_label": null,
    "recurrence_iterations": null,
    "recurrence_group_id": null,
    "date": "2026-04-22",
    "notes": null,
    "receipt": {
      "url": "https://s3.../receipt.pdf?X-Amz-Signature=...",
      "original_name": "bp-fillup.pdf",
      "mime_type": "application/pdf",
      "size_bytes": 45123,
      "status": "ready",
      "thumbnail_url": null
    },
    "created_at": "2026-04-22T08:12:00+00:00",
    "updated_at": "2026-04-22T08:12:00+00:00"
  }
}
```

**Error Response (not owned):** `403 Forbidden`
```json
{ "message": "You do not own this finance record." }
```

---

#### `POST /api/v1/instructor/finances`

**Auth required:** Yes (Bearer token — instructor only)

Creates a finance record. Preferred flow: create first (JSON), then upload a receipt separately via `POST /finances/{finance}/receipt` — this keeps the create call small and makes receipt upload independently retryable over flaky networks.

**Single-request alternative (multipart):** the same fields may be sent as `multipart/form-data` with an optional `receipt` file (same rules as the receipt endpoint: `pdf`, `jpg`, `jpeg`, `png`, max `/finances/config.receipt.max_size_kb`, 20 MB by default). Booleans may be `true`/`false`/`1`/`0` strings, and empty strings or `"null"` count as null for `vehicle_id`, `payment_method`, `recurrence_frequency`, `recurrence_iterations` and `notes`. The record is always saved **before** the receipt goes to S3. If storing the receipt fails, the response is still `201`, `receipt` is `null` and `meta.receipt_upload_failed` is `true`. Retry with `POST /finances/{finance}/receipt` and do **not** re-create the record.

**Recurring series:** when `is_recurring=true`, the backend creates the **entire series upfront** — `recurrence_iterations` records in total (the first on `date`, subsequent ones stepped by `recurrence_frequency` with no-overflow month/year arithmetic, e.g. 31 Jan + 1 month = 28 Feb). All records share a `recurrence_group_id` UUID. The response returns the **first** record only — refetch `GET /finances` to display the series. Updates and deletes always target single records (no series-wide operations). A receipt uploaded afterwards attaches to the first record only.

**Request Body:**

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `type` | string | Yes | `payment` or `expense` |
| `category` | string | Yes | Slug from `/finances/config`. Must be a key of `expense_categories` (when `type=expense`) or `payment_categories` (when `type=payment`). Use `"none"` for uncategorised. |
| `vehicle_id` | integer | Conditional | Required when `category_meta.{category}.method_dependent === true` (fuel, MOT, vehicle insurance, servicing, repairs, road tax, breakdown cover). Must be one of the vehicles returned by `/finances/config.vehicles`. Send `null` or omit for non-vehicle categories. |
| `payment_method` | string | No | Slug from `/finances/config.payment_methods`. Omit for unspecified. |
| `description` | string | Yes | Max 255 chars |
| `amount_pence` | integer | Yes | Min 1 |
| `is_recurring` | boolean | No | Default false. When true, triggers upfront series generation (see above). |
| `recurrence_frequency` | string | Conditional | Required when `is_recurring=true`. One of `weekly`, `monthly`, `yearly` (labels in `/finances/config.recurrence_frequencies`). |
| `recurrence_iterations` | integer | Conditional | Required when `is_recurring=true`. Total occurrences **including the first** (1 to `recurrence.max_iterations` from config, default 60). |
| `date` | string | Yes | YYYY-MM-DD — date of the first occurrence |
| `notes` | string | No | Max 1000 chars |
| `receipt` | file | No | Multipart only. PDF, JPG/JPEG, or PNG, max `/finances/config.receipt.max_size_kb` (20 MB default). See "Single-request alternative" above. |

**Example Request (recurring monthly expense, 12 occurrences):**
```json
{
  "type": "expense",
  "category": "franchise_fee",
  "payment_method": "bank_transfer",
  "description": "Franchise fee",
  "amount_pence": 25000,
  "is_recurring": true,
  "recurrence_frequency": "monthly",
  "recurrence_iterations": 12,
  "date": "2026-08-01"
}
```
Creates 12 records dated 2026-08-01 through 2027-07-01, all sharing one `recurrence_group_id`.

**Example Request (vehicle-bound expense):**
```json
{
  "type": "expense",
  "category": "fuel",
  "vehicle_id": 14,
  "payment_method": "card",
  "description": "BP fill-up",
  "amount_pence": 7500,
  "date": "2026-04-24"
}
```

**Example Request (non-vehicle expense):**
```json
{
  "type": "expense",
  "category": "advertising",
  "payment_method": "card",
  "description": "Facebook ads",
  "amount_pence": 4500,
  "date": "2026-04-24"
}
```

**Success Response:** `201 Created` — returns the created record in the same shape as `GET /finances/{finance}`, plus `meta`:
```json
{ "data": { "id": 812, "type": "expense", "category": "repairs", "receipt": { "url": "https://...", "original_name": "photo-1793639953752.jpg", "mime_type": "image/jpeg", "size_bytes": 3145728, "status": "processing", "thumbnail_url": null }, "...": "..." }, "meta": { "receipt_upload_failed": false } }
```

**Error Responses:**
- `422 Unprocessable Entity` — `errors` object keyed by field (e.g. `errors.receipt: ["The receipt is too large. The maximum size is 20 MB."]`, `errors.category: ["The selected category is invalid."]`).
- `413 Payload Too Large` — the whole request body exceeded the server's PHP `post_max_size`; JSON `{ "message": "...", "errors": { "receipt": ["..."] } }`. A body rejected by the web server (nginx `client_max_body_size`) never reaches Laravel and returns an nginx HTML 413.

All `/instructor/finances*` errors are JSON, even when the request has no `Accept: application/json` header.

---

#### `PUT /api/v1/instructor/finances/{finance}`

**Auth required:** Yes (Bearer token — instructor only)

Updates a finance record. All fields optional. Category validation uses the **effective** type (either the new `type` in the payload or the record's current type).

**URL Parameters:** `finance` (integer)

**Request Body:** any subset of the `POST` fields. Notes specific to a few:

- `vehicle_id`: send an integer to attach, or `null` to detach (e.g. when changing category from `fuel` to `advertising`). Omitting the key leaves the existing value untouched.
- `is_recurring` / `recurrence_frequency` / `recurrence_iterations`: **metadata-only on update** — changing them edits this single record's fields and never regenerates, extends, or shortens a series. `recurrence_group_id` is not updatable.

**Success Response:** `200 OK` — returns the updated record.

**Error Response (not owned):** `403 Forbidden`

---

#### `DELETE /api/v1/instructor/finances/{finance}`

**Auth required:** Yes (Bearer token — instructor only)

Deletes a finance record. If a receipt is attached, it is deleted from S3 automatically.

**Success Response:** `200 OK`
```json
{ "message": "Finance record deleted successfully." }
```

**Error Response (not owned):** `403 Forbidden`

---

#### `POST /api/v1/instructor/finances/{finance}/receipt`

**Auth required:** Yes (Bearer token — instructor only)

Uploads (or replaces) a receipt for a finance record. Multipart request. If a receipt already exists on the record (with its thumbnail), it is replaced; the old files are deleted only after the new one is stored.

**URL Parameters:** `finance` (integer)

**Multipart Field:**

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `receipt` | file | Yes | PDF, JPG/JPEG, or PNG (checked by file content, not just the name). Max size from `/finances/config.receipt.max_size_kb` (default 20 MB; the server lowers it automatically if PHP's upload limits are lower, so always read it from config). Send photos **untouched** — the server rotates, shrinks and thumbnails them. |

**Receipt processing (photos):** the file is stored on private S3 as uploaded and the response returns straight away. JPEG/PNG photos come back with `receipt.status: "processing"` and `receipt.thumbnail_url: null`; a background job then:
1. rotates the photo upright from its EXIF orientation tag and strips metadata,
2. shrinks it to 1600px on the long edge (JPEG), and creates a 320px JPEG thumbnail,
3. swaps them in — `receipt.url` then serves the shrunk JPEG, `mime_type` becomes `image/jpeg`, `size_bytes` the new size, `original_name` gets a `.jpg` extension, `thumbnail_url` is set and `status` becomes `"ready"`.

This normally takes a few seconds. There is no status endpoint: re-fetch the record (`GET /finances/{finance}`, the list, or the summary) when the screen is shown again. While `processing`, `receipt.url` already serves the original upload, so the receipt can be opened; show a "Processing…" placeholder rather than a thumbnail.

If shrinking fails (after 3 attempts), the original is kept and `status` still becomes `"ready"`, with `thumbnail_url: null` — never an error for the user. PDFs are `"ready"` immediately with `thumbnail_url: null`. Receipts uploaded before 2026-11-03 or imported are `"ready"` with `thumbnail_url: null`.

| `receipt.status` | `receipt.thumbnail_url` | App shows |
|---|---|---|
| `processing` | `null` | "Processing…" placeholder (receipt can still be opened via `url`) |
| `ready` | string | Thumbnail image (signed URL, 20-min TTL — re-fetch the record rather than caching it) |
| `ready` | `null` | File icon (PDF, older/imported receipt, or a photo that couldn't be shrunk) |

**Success Response:** `200 OK` — returns the updated record with the new `receipt` object populated.

```json
{ "data": { "id": 812, "type": "expense", "category": "repairs", "receipt": { "url": "https://...", "original_name": "photo-1793639953752.jpg", "mime_type": "image/jpeg", "size_bytes": 6291456, "status": "processing", "thumbnail_url": null }, "...": "..." } }
```

After processing, the same record returns:

```json
{ "receipt": { "url": "https://...", "original_name": "photo-1793639953752.jpg", "mime_type": "image/jpeg", "size_bytes": 284311, "status": "ready", "thumbnail_url": "https://..." } }
```

**Error Responses (always JSON):**
- `403 Forbidden` — record not owned.
- `422 Unprocessable Entity` — `errors.receipt` with one of: `Please attach a receipt file.`, `The receipt must be one of: PDF, JPG, JPEG, PNG.`, `The receipt is too large. The maximum size is 20 MB.`, `The receipt could not be uploaded. Make sure it is a PDF, JPG, JPEG, PNG file under 20 MB and try again.` (the last one when PHP rejected the file, e.g. over `upload_max_filesize`).
- `413 Payload Too Large` — body over PHP `post_max_size` (JSON), or over nginx `client_max_body_size` (nginx HTML page; nginx may also close the connection before the app has sent the whole file, which shows up on the phone as a timeout or lost connection).

---

#### `DELETE /api/v1/instructor/finances/{finance}/receipt`

**Auth required:** Yes (Bearer token — instructor only)

Removes the receipt from a finance record. The record itself is unaffected; only the attachment is cleared. No-op if there's no receipt.

**Success Response:** `200 OK` — returns the updated record with `receipt: null`.

**Error Response (not owned):** `403 Forbidden`

---

### Instructor Mileage

Mileage logs are a separate ledger from finances. Fuel expenses are **not** linked to mileage logs — they're independent records. Business vs personal classification supports HMRC tax reporting.

**Mileage Log Object:**

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Mileage log ID |
| `date` | string | YYYY-MM-DD |
| `vehicle_id` | integer\|null | The vehicle the trip was driven in. Nullable on historical rows from before vehicles existed; required on new business trips for HMRC mileage allowance calculations. |
| `start_mileage` | integer | Starting odometer reading |
| `end_mileage` | integer\|null | Ending odometer reading (≥ start). `null` while the trip is incomplete (finish not logged yet). |
| `miles` | integer | Server-calculated `end - start`. Always `0` while `end_mileage` is `null`, so incomplete trips add nothing to totals. |
| `is_complete` | boolean | `true` when `end_mileage` is set. |
| `finish_mileage_needed` | boolean | Inverse of `is_complete`. Use it to label the trip "Finish mileage needed". |
| `type` | string | `business` or `personal` |
| `type_label` | string | `"Business"` or `"Personal"` |
| `notes` | string\|null | Free-text notes (max 1000 chars) |
| `created_at` | string | ISO 8601 |
| `updated_at` | string | ISO 8601 |

---

#### `GET /api/v1/instructor/mileage`

**Auth required:** Yes (Bearer token — instructor only)

Cursor-paginated list of mileage logs, ordered by date descending.

**Query Params:**

| Param | Type | Required | Description |
|-------|------|----------|-------------|
| `from` | string | No | YYYY-MM-DD. Defaults to 30 days before `to`. |
| `to` | string | No | YYYY-MM-DD. Defaults to today. |
| `cursor` | string | No | Opaque cursor from a previous response. |
| `per_page` | integer | No | 1–100. Default 25. |

**Success Response:** `200 OK` — same cursor-paginated envelope as `/finances` (see above), with `data` as an array of mileage logs.

---

#### `GET /api/v1/instructor/mileage/{mileageLog}`

**Auth required:** Yes (Bearer token — instructor only)

Fetch a single mileage log by ID. 403 if not owned.

**Success Response:** `200 OK`
```json
{
  "data": {
    "id": 5,
    "date": "2026-04-22",
    "start_mileage": 45210,
    "end_mileage": 45250,
    "miles": 40,
    "is_complete": true,
    "finish_mileage_needed": false,
    "type": "business",
    "type_label": "Business",
    "notes": "Lesson with Jane",
    "created_at": "2026-04-22T16:00:00+00:00",
    "updated_at": "2026-04-22T16:00:00+00:00"
  }
}
```

---

#### `POST /api/v1/instructor/mileage`

**Auth required:** Yes (Bearer token — instructor only)

Creates a mileage log. `miles` is calculated server-side from `end_mileage - start_mileage`. `end_mileage` can be omitted or `null` to log the start reading before work and add the finish later with `PUT` (the trip is saved with `miles: 0`, `is_complete: false`).

**Request Body:**

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `date` | string | Yes | YYYY-MM-DD |
| `vehicle_id` | integer | Recommended | The vehicle this trip was driven in. Must be one of the vehicles in `/finances/config.vehicles`. Nullable for backward compatibility, but business trips with `vehicle_id = null` are excluded from HMRC mileage-allowance calculations. |
| `start_mileage` | integer | Yes | Starting odometer reading (min 0) |
| `end_mileage` | integer\|null | No | Ending odometer reading (min 0). When sent, must be ≥ `start_mileage`. |
| `type` | string | Yes | `business` or `personal` |
| `notes` | string | No | Max 1000 chars |

**Example Request:**
```json
{
  "date": "2026-04-22",
  "vehicle_id": 14,
  "start_mileage": 45210,
  "end_mileage": 45250,
  "type": "business",
  "notes": "Lesson with Jane"
}
```

**Success Response:** `201 Created` — returns the created mileage log.

**Error Response (validation):** `422 Unprocessable Entity` — `errors.end_mileage`: `"Finishing mileage must be the same as or higher than starting mileage."` when end < start.

---

#### `PUT /api/v1/instructor/mileage/{mileageLog}`

**Auth required:** Yes (Bearer token — instructor only)

Updates a mileage log. All fields optional. `miles` is recomputed whenever either `start_mileage` or `end_mileage` changes. When the **effective** end is set it must be ≥ the effective start, so you can send only `end_mileage` (e.g. to complete a trip logged with just a start reading) and the server validates against the stored `start_mileage`. `end_mileage: null` makes the trip incomplete again (`miles: 0`).

`vehicle_id` can be set (integer), cleared (`null`), or left alone (omit the key).

**Success Response:** `200 OK` — returns the updated log.

**Error Responses:**
- `403 Forbidden` — not owned.
- `422 Unprocessable Entity` — `errors.end_mileage`: `"Finishing mileage must be the same as or higher than starting mileage."` if effective end < effective start.

---

#### `DELETE /api/v1/instructor/mileage/{mileageLog}`

**Auth required:** Yes (Bearer token — instructor only)

**Success Response:** `200 OK`
```json
{ "message": "Mileage log deleted successfully." }
```

**Error Response (not owned):** `403 Forbidden`

---

### Instructor Vehicles

Read-only in v1. The mobile app needs the vehicle list to power the vehicle picker on the expense form (for method-dependent categories like `fuel`, `vehicle_insurance`, `mot`) and to render historical rows that reference a vehicle. Vehicle CRUD lives on the web app — instructors set up Simplified vs Advanced (per HMRC's lifetime-per-vehicle rule) there. v2 may expose write endpoints; for now, the app can read but cannot edit.

The same vehicle list is also embedded in `/finances/config.vehicles` for convenience — call this endpoint separately only when you need disposed vehicles too.

**Vehicle Object:**

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Vehicle ID |
| `display_name` | string | User-facing name (e.g. `"My tuition car"`) |
| `registration` | string\|null | Vehicle registration plate |
| `engine_size_cc` | integer\|null | Reserved for future VAT fuel scale charges |
| `method` | string | `"simplified"` or `"actual"`. Lifetime per vehicle once a quarterly has been filed (`method_locked`). |
| `method_label` | string | UI label — `"Simplified"` or `"Advanced"` (note: internally `actual` maps to the user-facing `"Advanced"`). |
| `business_use_percentage` | float | 0–100. Only used for Advanced-method calculations; informational on Simplified. |
| `acquired_on` | string\|null | YYYY-MM-DD |
| `disposed_on` | string\|null | YYYY-MM-DD when the vehicle is no longer in service. Disposed vehicles stay attached to historical rows but cannot be selected on new ones. |
| `method_locked` | boolean | `true` once a quarterly has been filed against this vehicle. Method changes from this point are a "soft-lock" — possible, but warned against. |
| `created_at` | string | ISO 8601 |
| `updated_at` | string | ISO 8601 |

---

#### `GET /api/v1/instructor/vehicles`

**Auth required:** Yes (Bearer token — instructor only)

List vehicles owned by the authenticated instructor.

**Query Params:**

| Param | Type | Required | Description |
|-------|------|----------|-------------|
| `include_disposed` | boolean | No | Default `false` — active only. Set `1`/`true` to include disposed vehicles for historical context. |

**Success Response:** `200 OK`
```json
{
  "data": [
    {
      "id": 14,
      "display_name": "My tuition car",
      "registration": "AB12 CDE",
      "engine_size_cc": 1600,
      "method": "simplified",
      "method_label": "Simplified",
      "business_use_percentage": 95.0,
      "acquired_on": "2024-09-01",
      "disposed_on": null,
      "method_locked": false,
      "created_at": "2026-05-19T08:00:00+00:00",
      "updated_at": "2026-05-19T08:00:00+00:00"
    }
  ]
}
```

**Notes:**
- Empty `data` array means the instructor has no vehicles set up. Direct them to the web app to create one — vehicle CRUD is not exposed on the API in v1.
- Method choice (`simplified` vs `actual`) drives whether vehicle running-cost expenses (`fuel`, `vehicle_insurance`, `mot`, etc.) get included in the HMRC quarterly payload — Simplified uses a flat mileage allowance instead. When the user picks a Simplified vehicle on a method-dependent category, show an inline warning that the row will be kept for records but excluded from HMRC payloads.

---

### Package Pricing

#### `GET /api/v1/packages/{package}/pricing`

**Auth required:** Yes (Bearer token — any role)

Returns the full pricing breakdown for a package, including booking fee, digital fee, promo discount, and calculated totals. **This is the single source of truth for all fee calculations** — the mobile app should never hardcode fee values.

A **student** token receives **404** when the package is private (`visible_to_pupils: false`). Instructor tokens can still price a private package so they can book it for a pupil.

**Query Parameters:**

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `promo_code` | string | No | Promo code to apply (e.g., `SAVE10`, `SAVE20`) |

**Success Response:** `200 OK`
```json
{
  "data": {
    "package_price_pence": 35000,
    "package_price": 350.00,
    "booking_fee": 19.99,
    "digital_fee_per_lesson": 3.99,
    "digital_fee_total": 39.90,
    "lessons_count": 10,
    "promo_code": null,
    "promo_discount": 0,
    "subtotal": 409.89,
    "total": 409.89,
    "total_pence": 40989,
    "weekly_payment": 40.99
  }
}
```

**With promo code:** `GET /api/v1/packages/1/pricing?promo_code=SAVE10`
```json
{
  "data": {
    "package_price_pence": 35000,
    "package_price": 350.00,
    "booking_fee": 19.99,
    "digital_fee_per_lesson": 3.99,
    "digital_fee_total": 39.90,
    "lessons_count": 10,
    "promo_code": "SAVE10",
    "promo_discount": 35.00,
    "subtotal": 409.89,
    "total": 374.89,
    "total_pence": 37489,
    "weekly_payment": 37.49
  }
}
```

**Pricing Object Fields:**

| Field | Type | Description |
|-------|------|-------------|
| `package_price_pence` | integer | Base package price in pence |
| `package_price` | float | Base package price in pounds |
| `booking_fee` | float | Flat booking fee (currently £19.99) |
| `digital_fee_per_lesson` | float | Digital fee per lesson (currently £3.99) |
| `digital_fee_total` | float | Total digital fee (`digital_fee_per_lesson × lessons_count`) |
| `lessons_count` | integer | Number of lessons in the package |
| `promo_code` | string\|null | Applied promo code (uppercase), or `null` if none |
| `promo_discount` | float | Discount amount from promo code (applied to package price only) |
| `subtotal` | float | `package_price + booking_fee + digital_fee_total` (before discounts) |
| `total` | float | `subtotal - promo_discount` |
| `total_pence` | integer | Total in pence (for Stripe) |
| `weekly_payment` | float | `total ÷ lessons_count` |

> **Important for mobile developers:** Always use this endpoint to display pricing — never hardcode fee values. The booking fee, digital fee, and promo codes are managed server-side and may change without an app update.

> **Promo codes:** Currently supported: `SAVE10` (10% off package price), `SAVE20` (20% off package price). Invalid codes are silently ignored (pricing returns without discount).

---

#### `GET /api/v1/instructor/calendar/items`

**Auth required:** Yes (Bearer token — instructor only)

Returns the authenticated instructor's calendar items for a specific date, **or** across an inclusive date range (week view). By default, returns only available slots (excluding travel and practical test items). Set `available_only=false` to return all items for the day.

**Query Parameters:**

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `date` | string | **Yes, unless `from`/`to` sent** | Single day, `Y-m-d` (e.g., `2026-03-24`). When present, `from`/`to` are ignored. |
| `from` | string | With `to` | Range start, `Y-m-d`, inclusive |
| `to` | string | With `from` | Range end, `Y-m-d`, inclusive, `>= from`. Span at most **31 days** (`to - from <= 30`). |
| `available_only` | boolean | No | `true` (default) = available slots only; `false` = all items |
| `exclude_drafts` | boolean | No | `true` (default) = hide `draft` items; `false` = include them |

**Example (day):** `GET /api/v1/instructor/calendar/items?date=2026-03-24&available_only=false`

**Example (week):** `GET /api/v1/instructor/calendar/items?from=2026-09-21&to=2026-09-27&available_only=0&exclude_drafts=0`

**Range behaviour:** same envelope and item object as the single-day call, with the same filtering applied per day. Items are ordered by `date`, then `start_time`; `date` is always set; days with no items are simply absent (`data: []` is valid). No pagination. Range results are not cached (single-day results are).

**Range validation (422):** only one of `from`/`to` sent; either not `Y-m-d`; `to` before `from` (`"The to date must be on or after from."`); span longer than 31 days (`"The range may not be longer than 31 days."`, on `to`). A request with `date` never 422s on `from`/`to`.

**Response (200):**
```json
{
  "data": [
    {
      "id": 1,
      "date": "2026-03-24",
      "start_time": "09:00",
      "end_time": "10:00",
      "is_available": true,
      "status": "draft",
      "item_type": "slot",
      "travel_time_minutes": 15,
      "parent_item_id": null,
      "notes": "Morning lesson",
      "unavailability_reason": null,
      "recurrence_pattern": "weekly",
      "recurrence_end_date": "2026-06-24",
      "recurrence_group_id": "a1b2c3d4-e5f6-7890-abcd-ef1234567890"
    },
    {
      "id": 2,
      "date": "2026-03-24",
      "start_time": "10:00",
      "end_time": "10:15",
      "is_available": false,
      "status": null,
      "item_type": "travel",
      "travel_time_minutes": null,
      "parent_item_id": 1,
      "notes": null,
      "unavailability_reason": null,
      "recurrence_pattern": "none",
      "recurrence_end_date": null,
      "recurrence_group_id": null
    }
  ]
}
```

> **Note:** When `available_only=true` (default), travel and practical test items are excluded and only `is_available=true` items are returned. Use `available_only=false` to see the full day schedule.

**Booking-context fields:** every item also includes the following keys. They are populated for the whole **active-booking family** — `booked`, `completed`, `draft` (upfront, awaiting payment) and `reserved` (weekly) — so the app can drive the unified move / cancel UI identically across all booking statuses. They are `null`/`0` for plain availability slots:

| Field | Type | Description |
|-------|------|-------------|
| `lesson_id` | integer\|null | The lesson backing the slot (booked / completed / draft / reserved) |
| `order_id` | integer\|null | The order the lesson belongs to |
| `student_id` | integer\|null | The pupil's student ID (the `{student}` in pupil-scoped routes). Use it with `order_id` to call `POST /students/{student_id}/orders/{order_id}/alternative-payment` from the diary when `can_confirm_alternative_payment` is `true`. Populated for `booked`, `completed` and `reserved`, and for a `draft` the instructor or Head Office booked — the same rule as `student_name`. **`null` on a `draft` from the pupil's own website/app checkout** (first payment not taken). |
| `student_name` | string\|null | Full name of the student the slot is for. Populated for `booked`, `completed` and `reserved`, and for a `draft` the instructor or Head Office booked (so always set when `can_confirm_alternative_payment` is `true`). **`null` on a `draft` from the pupil's own website/app checkout** (first payment not taken) so the diary shows a hold rather than a named booking. |
| `is_paid` | boolean\|null | `true` when the lesson is paid (weekly per-lesson payment settled, or a confirmed upfront order). **A `draft` is upfront-but-awaiting-payment, so it returns `false`.** Use this to show a paid/refund hint on cancel. |
| `is_late_cancellation` | boolean\|null | `true` when cancelling now is **less than 48 hours** before the lesson starts (UK time). Informational only: late cancellations are never paid out to the instructor, and Head Office is told how much notice was given. `null` for availability slots and completed lessons |
| `awaiting_payment` | boolean\|null | `true` when the booking is still waiting for its **first payment** (order `pending`, not imported). Cancelling any lesson then cancels the whole booking (`scope` is ignored). `null` for availability slots |
| `payment_hold_expires_at` | string\|null | ISO 8601 time the unpaid booking is **released** (lessons removed, slots freed) if the first payment still hasn't been made. Set only when `awaiting_payment` is `true`, otherwise `null`. Show it on the lesson, in UK time, e.g. *"Awaiting payment: cancels at 18:00"* (add the day when it isn't today, e.g. *"cancels at 18:00 on Fri 20 Nov"*). Same value as `payment_hold_expires_at` on the order object. How long the hold lasts: instructor bookings until 48 hours before the first lesson; booked inside 48 hours, until **2 hours** before it; booked inside 2 hours, 15 minutes from booking. Head Office bookings until UK midnight (min. 15 minutes). Learners' own checkout 10 minutes |
| `is_paid` | boolean\|null | `true` when the lesson is paid (weekly per-lesson payment settled, a confirmed upfront order, an imported order, or a **cash** order). **A `draft` is upfront-but-awaiting-payment, so it returns `false`.** Use this to show a paid/refund hint on cancel. |
| `is_cash` | boolean\|null | `true` when the pupil pays the instructor **in cash** at the lesson (order `payment_mode: "cash"`, no Stripe). Show "Cash – collect £X" using `amount_pence`, and **never** show the Refund Lesson tickbox for it (nothing was paid through us — the server ignores `refund_lesson` for cash lessons). `null` for availability slots |
| `alternative_payment_allowed` | boolean\|null | Head Office has turned on alternative payments for the pupil (pays the instructor directly, e.g. cash) **and** this is a weekly or pay-in-full booking. Show a "Pays by alternative method" badge. `null` when there is no lesson |
| `can_confirm_alternative_payment` | boolean\|null | Booking is still awaiting its first payment and the instructor can confirm the pupil is paying by an alternative method → show the action that calls `POST /students/{student}/orders/{order_id}/alternative-payment`. `null` when there is no lesson |
| `can_sign_off_with_alternative_payment` | boolean\|null | Lesson is pending and not paid by card yet, so sign-off is allowed with the instructor's confirmation → show the "I confirm the pupil paid by an alternative method and accept the risks" tick and send `alternative_payment_confirmed: true`. `null` when there is no lesson |
| `paid_by_alternative_method` | boolean\|null | Lesson was recorded as paid by an alternative method (no payout): at sign-off for weekly bookings, or when a pay-in-full booking was confirmed. `null` when there is no lesson |
| `is_provisional` | boolean | **Provisional (clashing) lesson.** A later week of a package booked onto a time that was already taken. It is listed alongside the item it clashes with (same or overlapping time). Show it with the provisional treatment and the label *"Provisional booking – DRIVE team speaking to customer"*. The instructor doesn't need to do anything. `false` when there is no lesson. Clears when the lesson is moved or cancelled, or when the DRIVE team confirms it |
| `can_bank` | boolean | The lesson can be taken out of the diary but kept in its booking to rebook later (`POST /calendar/items/{calendarItem}/bank`). `true` only for an open lesson on a confirmed booking with no payout; `false` for unpaid bookings and when there is no lesson. Show "Rebook later (keep in package)" on the lesson's action sheet when `true` |
| `booked_by_head_office` | boolean | The booking was made by Head Office (the bookings team, e.g. staff onboarding a learner) — not by the instructor or the learner. `false` when there is no lesson |
| `can_cancel` | boolean | Whether the signed-in user may cancel this booking. `false` for an instructor when `booked_by_head_office` is `true`: hide **Cancel** and show **Reschedule** instead, which first shows *"This lesson can only be rearranged, to cancel please contact support."* and then opens the normal move flow (`PUT /calendar/items/{calendarItem}`). `true` when there is no lesson. Other rules (completed / paid-out lessons) still apply |
| `package_name` | string\|null | The lesson's package. Use it on the cancel sheet: *"This lesson leaves the {package_name} booking for good"* |
| `provisional_handled_by` | string\|null | Who rearranges a provisional lesson. `instructor` when the instructor booked the clash themselves (instructor app, or the CRM signed in as the instructor): label *"Double booked – please rearrange with the pupil"* and ask the instructor to contact the pupil. `drive_team` otherwise (pupil, website or bookings team): keep *"Provisional booking – DRIVE team speaking to customer"*. `null` when the lesson is not provisional |
| `is_late_cancellation` | boolean\|null | `true` when cancelling now is **less than 48 hours** before the lesson starts (UK time). When `true` **and** `is_paid` is `true`, the cancel sheet shows a **Refund Lesson** tickbox (sent as `refund_lesson` on DELETE). `null` for availability slots and completed lessons |
| `amount_pence` | integer\|null | Lesson price in pence, **before fees** (e.g., 3500 = £35.00). This is not what the pupil paid — use `payment_breakdown` for that |
| `payment_breakdown` | object\|null | What the pupil pays for the lesson, itemised (see **Payment Breakdown Object** under `GET /students/{student}/lessons`). `null` for availability slots |
| `mileage` | integer\|null | Recorded mileage (completed lessons) |
| `future_siblings_count` | integer | Number of future un-signed-off lessons in the same booking. When `> 0`, prompt "just this one / this and all future lessons" before a move (`apply_to_future_in_order` on PUT) or a cancel (`scope=future` on DELETE). |
| `has_open_offer` | boolean | `true` when this empty availability slot has an active short-notice offer (`GET /student/slot-offers`). `false` for booked items and slots with no offer. |

> **Note:** `draft` items are only returned when you pass `available_only=false&exclude_drafts=false`.

---

#### `POST /api/v1/instructor/calendar/items`

**Auth required:** Yes (Bearer token — instructor only)

Creates a new calendar item (time slot) for the authenticated instructor. Supports all options available in the admin area: travel time, practical tests, recurrence, and unavailability.

**Request Body:**

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `date` | string | **Yes** | Date in `Y-m-d` format. Cannot be in the past. |
| `start_time` | string | **Yes** | Start time in `H:i` format (e.g., `09:00`). Must be at or after `00:00`. Any minute is accepted; the app should offer starts in 15-minute steps (`:00`, `:15`, `:30`, `:45`) to match the admin diary. |
| `end_time` | string | **Yes** | End time in `H:i` format. Must be after `start_time` and at or before `23:59`. |
| `is_available` | boolean | No | Whether the slot is available for booking. Default: `true`. |
| `notes` | string\|null | No | Optional notes (max 1000 characters) |
| `unavailability_reason` | string\|null | No | Optional reason for unavailability (max 500 chars). May be supplied when `is_available=false`; not required. |
| `recurrence_pattern` | string | No | One of: `none` (default), `weekly`, `biweekly`, `monthly` |
| `recurrence_end_date` | string\|null | No | End date for recurring series in `Y-m-d` format. Must be after `date`. If omitted, defaults to 6 months from `date`. |
| `travel_time_minutes` | integer\|null | No | Travel time block after the slot: `15`, `30`, `45`, or `60` minutes. Creates a separate travel item. |
| `is_practical_test` | boolean | No | If `true`, creates a practical test slot. Blocks 1 hour before `start_time` and 30 minutes after `end_time`. Automatically marked unavailable. Cannot be combined with a `recurrence_pattern` other than `none` (422 on `recurrence_pattern`). |
| `student_id` | integer\|null | No | Student assigned to a practical test. Must exist in `students`. When supplied with `is_practical_test=true`, the test `date` is carried over to that student's `book_practical_test` checklist item (its `date` is set and the item is marked checked). Ignored for non-practical slots. |
| `package_id` | integer\|null | No | **Charge the pupil for the test** with one of the instructor's own active **1-lesson** packages. Only with `is_practical_test=true` and a `student_id` (the pupil must be the instructor's). Cannot be sent with `one_off_price_pence`. 422 on `package_id` for another instructor's, inactive or multi-lesson package. |
| `one_off_price_pence` | integer\|null | No | **Charge the pupil for the test** at a one-off price (pence, min 1). Same rules as `package_id`. Creates/reuses a private One-Off Package (never listed for pupils to buy). |

**Paid driving test:** when `package_id` or `one_off_price_pence` is sent, the test is added to the diary and booked as a 1-lesson **pay in full** order (`package_name: "Driving test"`). The pupil is emailed the normal payment link (price + booking fee + digital fee). The diary entry is held until the payment is due (48 hours before the test); if it isn't paid the booking is released and the entry stays as a plain unpaid test. Cancelling follows the normal lesson rules. The test pass guarantee is never added. Without either field the test is a diary entry only, as before.

Paid test response (`201`):
```json
{
  "data": { "id": 4521, "item_type": "practical_test", "status": "draft", "...": "CalendarItemResource" },
  "order_id": 18412,
  "payment_link_sent": true
}
```

**Example — Single slot with travel time:**
```json
{
  "date": "2026-03-25",
  "start_time": "09:00",
  "end_time": "10:00",
  "is_available": true,
  "notes": "Morning lesson",
  "travel_time_minutes": 15
}
```

**Response (201):**
```json
{
  "data": {
    "id": 42,
    "date": "2026-03-25",
    "start_time": "09:00",
    "end_time": "10:00",
    "is_available": true,
    "status": "draft",
    "item_type": "slot",
    "travel_time_minutes": 15,
    "parent_item_id": null,
    "notes": "Morning lesson",
    "unavailability_reason": null,
    "recurrence_pattern": "none",
    "recurrence_end_date": null,
    "recurrence_group_id": null
  },
  "has_travel_item": true
}
```

**Example — Recurring weekly slot:**
```json
{
  "date": "2026-03-25",
  "start_time": "14:00",
  "end_time": "15:00",
  "is_available": true,
  "recurrence_pattern": "weekly",
  "recurrence_end_date": "2026-06-25"
}
```

**Response (201):**
```json
{
  "data": {
    "id": 43,
    "date": "2026-03-25",
    "start_time": "14:00",
    "end_time": "15:00",
    "is_available": true,
    "status": "draft",
    "item_type": "slot",
    "travel_time_minutes": null,
    "parent_item_id": null,
    "notes": null,
    "unavailability_reason": null,
    "recurrence_pattern": "weekly",
    "recurrence_end_date": "2026-06-25",
    "recurrence_group_id": "a1b2c3d4-e5f6-7890-abcd-ef1234567890"
  },
  "recurring_count": 13
}
```

**Example — Practical test:**
```json
{
  "date": "2026-04-10",
  "start_time": "11:00",
  "end_time": "12:00",
  "is_practical_test": true,
  "student_id": 1
}
```

**Example — Unavailable slot:**
```json
{
  "date": "2026-03-26",
  "start_time": "12:00",
  "end_time": "13:00",
  "is_available": false,
  "unavailability_reason": "Lunch break"
}
```

**Validation errors (422):**
- Overlapping time slots (including travel time and practical test buffers) are rejected.
- `unavailability_reason` is optional and may be omitted when `is_available=false`.
- `start_time` before `00:00` or `end_time` after `23:59` is rejected (allowed diary window is `00:00`–`23:59`, governed by `config/diary.php`). The visible window in the admin UI extends to 24:00; the bookable upper bound is 23:59 because HH:MM cannot represent 24:00.

---

#### `POST /api/v1/instructor/calendar/fill-slots`

**Auth required:** Yes (Bearer token — instructor only)

Bulk-fills the authenticated instructor's diary with **available** 2-hour lesson slots across a date range — the mobile counterpart of the admin "Fill Available Time Slots" sheet. For each selected day, the server walks candidate start times in 15-minute steps from `day_start_time`, creating a 2-hour available slot (plus a travel block when `travel_time_minutes` is set) whenever the whole window — **including travel time** — is clash-free, then jumps past the created block. Candidates that clash with existing diary items are skipped (not errors), so days with existing bookings are filled around them. On today's date, start times that have already passed are skipped. Reuses the same `InstructorService::fillAvailableCalendarSlots` + `FillAvailableCalendarSlotsAction` as the web admin — no parallel logic.

Created slots are plain independent items (`recurrence_pattern: none`, no `recurrence_group_id`) — each is edited/deleted individually.

**Request Body:**

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `start_date` | string | **Yes** | First date of the range in `Y-m-d` format. Cannot be in the past. |
| `weeks` | integer | **Yes** | Number of weeks to fill from `start_date` (1–12). |
| `days` | integer[] | **Yes** | ISO weekdays to fill: `1` = Monday … `7` = Sunday. At least one required. |
| `day_start_time` | string | **Yes** | Earliest slot start each day, `H:i` format. Must be at or after `00:00`. Any minute is accepted; the app should offer starts in 15-minute steps (`:00`, `:15`, `:30`, `:45`) to match the admin diary. |
| `day_end_time` | string | **Yes** | Latest slot **end** each day, `H:i` format. Must be after `day_start_time`, at or before `23:59`, and at least 2 hours after `day_start_time` (must fit one slot). |
| `travel_time_minutes` | integer\|null | No | Travel block after **each** created slot: `15`, `30`, `45`, or `60` minutes. Omit or `null` for none. |

**Example — fill Mon–Fri, 08:00–18:00, for 4 weeks with 30-min travel:**
```json
{
  "start_date": "2026-08-24",
  "weeks": 4,
  "days": [1, 2, 3, 4, 5],
  "day_start_time": "08:00",
  "day_end_time": "18:00",
  "travel_time_minutes": 30
}
```

**Response (201):**
```json
{
  "created_count": 80,
  "days_filled": 20
}
```

- `created_count` — total lesson slots created (travel blocks are not counted).
- `days_filled` — number of distinct dates that received at least one new slot.
- `created_count: 0` is a valid success response — it means every candidate in the range clashed with existing items. The app should refetch `GET /calendar/items` for visible dates rather than expecting item payloads here.

**Validation errors (422):**
- `start_date` in the past, `weeks` outside 1–12, empty `days`, or a day value outside 1–7.
- `day_end_time` not after `day_start_time`, or a daily window shorter than 2 hours ("The daily window must be at least 2 hours to fit a lesson slot.").
- `travel_time_minutes` not one of `15`, `30`, `45`, `60`.

---

#### `PUT /api/v1/instructor/calendar/items/{calendarItem}`

**Auth required:** Yes (Bearer token — instructor only)

Updates a calendar item belonging to the authenticated instructor — used to **move**, **edit**, or **reschedule** a slot. This mirrors the admin schedule edit flow exactly and reuses the same Service/Action layer, so reschedule notifications to the student (and, for bulk moves, the instructor) fire identically.

**Two modes:**
- **Single** (default): moves/edits one slot. If the slot has a booked lesson, the lesson's date/time is synced and the student is notified (`LessonRescheduledNotification`). For available slots it also edits availability, notes, reason, and travel time.
- **Bulk** (`apply_to_future_in_order=true`): reschedules the lesson on this slot **plus every future un-signed-off lesson in the same order**, snapping them to the same day-of-week and time at weekly intervals from the new date. Sends `LessonsBulkRescheduled{Student,Instructor}Notification`.

**Path Parameters:**

| Field | Type | Description |
|-------|------|-------------|
| `calendarItem` | integer | Calendar item ID (must belong to the authenticated instructor) |

**Request Body:**

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `date` | string | **Yes** | New date in `Y-m-d` format. Cannot be in the past. |
| `start_time` | string | **Yes** | New start time in `H:i` format. Must be at or after `00:00`. Any minute is accepted; the app should offer starts in 15-minute steps (`:00`, `:15`, `:30`, `:45`) to match the admin diary. |
| `end_time` | string | **Yes** | New end time in `H:i` format. Must be after `start_time` and at or before `23:59`. |
| `is_available` | boolean | No | New availability. Omit to leave unchanged. |
| `notes` | string\|null | No | Notes (max 1000 chars). Omit to leave unchanged. |
| `unavailability_reason` | string\|null | No | Reason (max 500 chars). Omit to leave unchanged. |
| `travel_time_minutes` | integer\|null | No | Travel block: `0` (remove), `15`, `30`, `45`, or `60`. Omit to leave unchanged. |
| `apply_to_future_in_order` | boolean | No | `true` = bulk-reschedule the whole booking (see Bulk mode). Default `false`. |

> **Reschedule-only items:** booked **and paid** lessons should only send `date`/`start_time`/`end_time` (the app hides the rest). Completed lessons cannot be moved. A slot with booked lessons cannot be deleted — only moved.

**Example — Single move/edit:**
```json
{
  "date": "2026-07-01",
  "start_time": "10:00",
  "end_time": "12:00",
  "is_available": true,
  "notes": null,
  "unavailability_reason": null,
  "travel_time_minutes": 0
}
```

**Response — Single (200):**
```json
{
  "data": {
    "id": 42,
    "date": "2026-07-01",
    "start_time": "10:00",
    "end_time": "12:00",
    "is_available": true,
    "status": "booked",
    "item_type": "slot",
    "travel_time_minutes": null,
    "parent_item_id": null,
    "notes": null,
    "unavailability_reason": null,
    "recurrence_pattern": "none",
    "recurrence_end_date": null,
    "recurrence_group_id": null,
    "lesson_id": 88,
    "order_id": 17,
    "student_id": 31,
    "student_name": "Jamie Doe",
    "is_paid": true,
    "amount_pence": 6000,
    "mileage": null,
    "future_siblings_count": 0
  },
  "mode": "single"
}
```

**Example — Bulk reschedule of the whole booking:**
```json
{
  "date": "2026-07-01",
  "start_time": "10:00",
  "end_time": "12:00",
  "is_available": false,
  "apply_to_future_in_order": true
}
```

**Response — Bulk (200):**
```json
{
  "data": {
    "id": 42,
    "date": "2026-07-01",
    "start_time": "10:00",
    "end_time": "12:00",
    "is_available": false,
    "status": "booked",
    "item_type": "slot",
    "travel_time_minutes": null,
    "parent_item_id": null,
    "notes": null,
    "unavailability_reason": null,
    "recurrence_pattern": "none",
    "recurrence_end_date": null,
    "recurrence_group_id": null,
    "lesson_id": 88,
    "order_id": 17,
    "student_id": 31,
    "student_name": "Jamie Doe",
    "is_paid": true,
    "amount_pence": 6000,
    "mileage": null,
    "future_siblings_count": 0
  },
  "mode": "bulk",
  "moved_count": 4
}
```

**Validation errors (422):**
- Overlapping time slots are rejected (the slot's own row — and its own travel block — are excluded from the check), **except** when moving a **booked** item onto **empty availability** (see below).
- `start_time` before `00:00` or `end_time` after `23:59` is rejected; `end_time` must be after `start_time`; `date` cannot be in the past.

> **Rescheduling onto empty availability (consume-on-move):** when the item being moved has a booked lesson and its new window overlaps an **open, unbooked availability slot** (`item_type: slot`, `is_available: true`, no status, no lessons) — or the travel block belonging to one — the move is **allowed** and the booking **takes over** that slot: the overlapped availability slot and its travel block are **deleted** as part of the move. Anything else overlapping (another booking, a practical test, an unavailable block, a travel block tied to a booking) still 422s. Applies to single and bulk modes (bulk sibling moves consume in the same way). The app should refetch `GET /calendar/items` for the affected date(s) after a move — the consumed slot will be gone. Same behaviour on the admin web diary.

**Error — Not found / not owned (404):**
```json
{
  "message": "Calendar item not found."
}
```

---

#### `DELETE /api/v1/instructor/calendar/items/{calendarItem}`

**Auth required:** Yes (Bearer token — instructor only)

Deletes a calendar item belonging to the authenticated instructor. Behaviour depends on whether the item is a plain availability slot or an active booking:

- **Availability slot (no lesson attached):** removed from the diary. For recurring items, `scope` controls single-occurrence vs all-future deletion.
- **Booking slot (a draft / reserved / booked lesson is attached):** the booking is **cancelled**. Send a `reason_code` (from `GET /api/v1/instructor/lesson-cancellation-reasons`) and, when that reason needs them (`other`), `reason` details. `scope=single` cancels just this lesson; `scope=future` cancels this lesson and every future un-signed-off lesson in the same booking. The lesson rows are kept for history with `status = cancelled` and detached from the diary, but **the slot stays open**: it goes back to empty availability (`is_available: true`, no status — its travel block stays) so the instructor can offer it to other pupils. Future weekly invoices stop automatically. The student is always emailed a cancellation confirmation.

  **What happens to the money (per lesson):**

  | Lesson | Outcome | Instructor profile note |
  |---|---|---|
  | Paid (any notice) | **Nothing is refunded or paid out automatically.** Head Office is emailed the reason, who cancelled, any details and the hours' notice (flagged **LATE** under 48 hours). They contact the pupil and instructor, then refund the pupil (everything except the booking fee) or pay the instructor by hand. The pupil's email says Head Office will be in touch. | `Cancelled/Refund review` |
  | Not paid | Nothing to refund or pay out | `Cancelled/Unpaid` |

  Notes are added to the instructor's profile notes (one per cancelled lesson), including the reason.

  **Unpaid bookings (`awaiting_payment: true`):** the whole booking is cancelled whatever `scope` says. Its Stripe payment page is closed first, so the learner can no longer pay. If the payment lands at that moment the booking is confirmed instead and the cancel is refused; if Stripe can't be reached the cancel is refused. Either way nothing changes and the instructor can retry.

  **Open weekly invoices:** each cancelled lesson's unpaid Stripe invoice is voided. An invoice found already paid is treated as a paid lesson (Head Office review above). If an invoice can't be voided the cancel is refused and nothing changes.

**Path Parameters:**

| Field | Type | Description |
|-------|------|-------------|
| `calendarItem` | integer | Calendar item ID |

**Body / Query Parameters:**

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `scope` | string | No | `single` (default) or `future`. For availability slots, `future` = this + all future items in the recurrence group. For bookings, `future` = this + all future lessons in the same booking. |
| `reason_code` | string | **Yes for bookings (new apps)** | One of the `value`s from `GET /api/v1/instructor/lesson-cancellation-reasons`, e.g. `pupil_request`, `instructor_unwell`, `other`. **Temporarily optional** so older app versions keep working: when omitted it is stored as `other`. Will become required once the updated app has shipped. Ignored for availability slots. |
| `reason` | string | When `reason_code` is `other` **or omitted** | Free-text details (max 1000 chars). Optional for every other reason. Shown to the student after the reason label in their cancellation email, and to Head Office. Ignored for availability slots. |
| `refund_lesson` | boolean | No | **Deprecated, ignored.** Accepted so older app versions don't get a 422. Late cancellations are never paid out. |

> Send `scope`, `reason_code` and `reason` in the JSON request body for booking cancellations (or `scope` as a query param for availability deletes). `reason_code`/`reason` are only validated when the target item has a lesson attached.

**Example (availability slot):** `DELETE /api/v1/instructor/calendar/items/42?scope=future`

**Example (cancel a booking):**
```json
DELETE /api/v1/instructor/calendar/items/42
{
  "scope": "single",
  "reason_code": "pupil_unwell",
  "reason": "Pupil phoned in the morning with flu."
}
```

**Response — Single availability delete (200):**
```json
{
  "message": "Calendar item removed successfully."
}
```

**Response — Recurring future delete (200):**
```json
{
  "message": "5 recurring calendar item(s) removed successfully.",
  "deleted_count": 5
}
```

**Response — Booking cancelled (200):**
```json
{
  "message": "3 lesson(s) cancelled. The student has been notified.",
  "cancelled_count": 3,
  "refund_required_count": 1,
  "payout_count": 0
}
```

| Field | Type | Description |
|-------|------|-------------|
| `cancelled_count` | integer | Number of lessons cancelled (1 for `scope=single`, more for `scope=future`). |
| `refund_required_count` | integer | How many of the cancelled lessons were paid for and sent to Head Office for review. `0` when nothing was paid. |
| `payout_count` | integer | **Deprecated, always `0`.** Cancelling never pays out to the instructor. |

**Error — Missing details (422):** `reason_code` is `other` (or omitted) and no `reason` was sent.
```json
{
  "message": "Please add details for this cancellation.",
  "errors": {
    "reason": ["Please add details for this cancellation."]
  }
}
```

**Error — Unknown reason (422):**
```json
{
  "message": "Please choose a valid cancellation reason.",
  "errors": {
    "reason_code": ["Please choose a valid cancellation reason."]
  }
}
```

**Error — Payment couldn't be stopped (400):** nothing was cancelled; show the message and let the instructor retry.
```json
{ "message": "We couldn't close the payment page for this booking. Please try again in a minute." }
```
Other messages with the same shape: `"Payment for this booking has just come through. Refresh and cancel again to refund it."` and `"We couldn't cancel the payment request for the lesson on 12 Nov 2026. Please try again in a minute."`

**Error — Booked by Head Office (403):** an instructor can't cancel a booking Head Office made (`can_cancel: false` on the diary item); nothing is cancelled. Show the message and offer Reschedule. `reason_code` / `reason` are still validated first, so a request without them gets the 422s above.
```json
{ "message": "This lesson can only be rearranged, to cancel please contact support." }
```

**Error — Not found / not owned (404):**
```json
{
  "message": "Calendar item not found."
}
```

> **Note:** Completed lessons and lessons that already have a payout (signed off) are never cancelled — they are excluded from the `scope=future` cascade. If every non-completed lesson in the order ends up cancelled, the order itself is marked cancelled.

Empty availability deletes and booking cancellations both reuse the same `InstructorService` paths as the admin diary (`removeCalendarItem` / `cancelBooking` → `CancelBookingAction`). The instructor is **not** emailed on cancel. Head Office receives `CancelledPaidLessonsReviewNotification` whenever paid lessons are cancelled. Refunds and any instructor payment are manual.

---

#### `GET /api/v1/instructor/lesson-cancellation-reasons`

**Auth required:** Yes (Bearer token — instructor only)

The reasons an instructor can pick when cancelling a booked lesson. Show them as a single-choice list on the cancel sheet and send the chosen `value` as `reason_code` on `DELETE /api/v1/instructor/calendar/items/{calendarItem}`. Fetch the list rather than hardcoding it, so options can change without an app release.

**Response (200):**
```json
{
  "data": [
    { "value": "pupil_request", "label": "Pupil asked to cancel", "cancelled_by": "pupil", "details_required": false },
    { "value": "pupil_unwell", "label": "Pupil unwell", "cancelled_by": "pupil", "details_required": false },
    { "value": "pupil_no_show", "label": "Pupil didn't turn up", "cancelled_by": "pupil", "details_required": false },
    { "value": "pupil_stopped_lessons", "label": "Pupil no longer needs lessons", "cancelled_by": "pupil", "details_required": false },
    { "value": "instructor_unavailable", "label": "Instructor unavailable", "cancelled_by": "instructor", "details_required": false },
    { "value": "instructor_unwell", "label": "Instructor unwell", "cancelled_by": "instructor", "details_required": false },
    { "value": "vehicle_problem", "label": "Car problem", "cancelled_by": "instructor", "details_required": false },
    { "value": "weather", "label": "Weather / unsafe conditions", "cancelled_by": "other", "details_required": false },
    { "value": "other", "label": "Other", "cancelled_by": "other", "details_required": true }
  ]
}
```

| Field | Type | Description |
|-------|------|-------------|
| `value` | string | Send as `reason_code` |
| `label` | string | Text to show |
| `cancelled_by` | string | `pupil`, `instructor` or `other`. Useful for grouping the list |
| `details_required` | boolean | When `true`, the details box (`reason`) must be filled in |

---

#### `POST /api/v1/instructor/calendar/items/{calendarItem}/bank`

**Auth required:** Yes (Bearer token — instructor only)

**"Rebook later (keep in package)".** Takes a booked lesson out of the diary **without cancelling it**, so the pupil keeps it in their booking at the price they paid (e.g. a Drive introductory-rate package). Use it when the lesson can't go ahead but there's no new date yet; use `PUT /calendar/items/{calendarItem}` when there is one, and `DELETE` only to cancel for good.

Offer it on the lesson's action sheet whenever the diary item has `can_bank: true` (a confirmed booking: `false` for unpaid bookings, completed or paid-out lessons). Uses the same reasons as cancelling (`GET /api/v1/instructor/lesson-cancellation-reasons`).

What happens to each banked lesson:

- It stays `pending` with its price and payment unchanged (paid stays paid; a weekly lesson still owed stays owed). Nothing is refunded, charged or paid out.
- Its `date`, `start_time`, `end_time` become `null`, it leaves the diary and **the slot goes back to open availability** (as on a cancel). It no longer appears in `GET /calendar/items` or `GET /instructor/lessons`.
- An open weekly invoice is voided first. If it turns out already paid, the lesson is banked as paid. If Stripe can't be reached nothing is banked (400).
- While banked it is never invoiced or reminded, and **it can't be signed off** (422).
- **It expires after 12 months** (`booking_payments.banked_lesson_expiry_months`). A lesson still not rebooked is cancelled automatically by the daily `lessons:expire-banked` job (reason `banked_expired`, *"Not rebooked in time"*): the pupil gets the normal cancellation email and a paid lesson goes to Head Office to refund (everything except the booking fee). The pupil's "rebook later" email states the rebook-by date.
- The pupil is emailed ("your lesson will be rebooked, it stays in your booking at the price you booked"). A `Banked/Rebook later` note is added to the instructor's profile.
- It shows on `GET /api/v1/instructor/banked-lessons`, on the pupil's lessons with `is_banked: true` / `card_status: "banked"`, and on Head Office's Banked lessons report until rebooked.

**Path Parameters:**

| Field | Type | Description |
|-------|------|-------------|
| `calendarItem` | integer | Calendar item ID of the booked lesson |

**Request Body:**

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `reason_code` | string | Yes | A `value` from `GET /api/v1/instructor/lesson-cancellation-reasons` |
| `reason` | string | When the reason has `details_required` (`other`) | Free-text details, max 1000 chars. The pupil sees it in their email |
| `scope` | string | No | `single` (default) = this lesson; `future` = this lesson and every later open lesson in the same booking |

**Example:**
```json
POST /api/v1/instructor/calendar/items/42/bank
{
  "reason_code": "instructor_unavailable",
  "reason": "Away on a course that week.",
  "scope": "single"
}
```

**Response (200):**
```json
{
  "message": "1 lesson(s) kept in the booking to rebook later. The student has been emailed.",
  "banked_count": 1,
  "banked_lesson_ids": [318]
}
```

**Error — Can't be banked (400):** unpaid booking, completed / paid-out lesson, or Stripe couldn't void an invoice. Nothing changed.
```json
{ "message": "This booking hasn't been paid yet, so its lessons can't be kept to rebook later. Move it or cancel it instead." }
```

**Error — Validation (422):** missing / unknown `reason_code`, or `reason` missing for `other`.

**Error — Not found / not owned (404):** `{ "message": "Calendar item not found." }`

---

#### `GET /api/v1/instructor/banked-lessons`

**Auth required:** Yes (Bearer token — instructor only)

The authenticated instructor's lessons waiting to be rebooked, longest waiting first. Use it for a "Lessons to rebook" list so instructors are prompted to rebook them.

**Response (200):**
```json
{
  "data": [
    {
      "id": 318,
      "student_lesson_number": 9,
      "order_id": 77,
      "student_id": 12,
      "student_name": "Jo Bloggs",
      "package_name": "10 Lesson Introductory Offer",
      "amount_pence": 3200,
      "payment_mode": "upfront",
      "payment_status": "paid",
      "banked_at": "2026-10-27T11:02:13.000000Z",
      "expires_at": "2027-10-27T11:02:13.000000Z",
      "banked_reason": "Instructor unavailable: Away on a course that week.",
      "banked_by_name": "Sam Smith"
    }
  ]
}
```

| Field | Type | Description |
|-------|------|-------------|
| `payment_status` | string\|null | `paid`, `due` or `null`, as on the lessons list |
| `banked_at` | string | When it was taken out of the diary (ISO 8601) |
| `expires_at` | string | Rebook by this date (ISO 8601) or it is cancelled and refunded automatically |
| `banked_reason` | string\|null | Reason label plus details |

---

#### `POST /api/v1/instructor/lessons/{lesson}/rebook`

**Auth required:** Yes (Bearer token — instructor only; the lesson must be theirs)

Puts a banked lesson back in the diary. An open slot at exactly that time is used, otherwise a new one is created. A clash with another lesson, blocked-out time or a practical test is refused (422). Empty availability the lesson overlaps is taken over. The slot becomes `booked`, or `reserved` for a weekly lesson not yet paid; a weekly lesson still owed is invoiced as normal (48 hours before). Price and payment are unchanged. The pupil is emailed the new date.

**Which lesson is rebooked (2026-12-01):** `{lesson}` only identifies the booking. The server rebooks that booking's best lesson waiting with this instructor: **paid lessons first, then the oldest**. So the response's `lesson_id` may be a different lesson from `{lesson}`. Use the response, not the tapped lesson, for any follow-up.

**Request Body:**

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `date` | string | Yes | `Y-m-d`, today or later |
| `start_time` | string | Yes | `H:i` |
| `end_time` | string | Yes | `H:i`, after `start_time` |

**Response (200):**
```json
{
  "message": "Lesson rebooked. The student has been emailed.",
  "lesson_id": 318,
  "calendar_item_id": 9051,
  "date": "2026-11-10",
  "start_time": "10:00",
  "end_time": "11:00"
}
```

**Error — Not banked / time taken (422):**
```json
{
  "message": "This time is no longer available on Tuesday 10 November 2026. Please choose another time.",
  "errors": { "first_lesson_date": ["This time is no longer available on Tuesday 10 November 2026. Please choose another time."] }
}
```
Also `errors.lesson`: `"This lesson is not waiting to be rebooked."`.

**Error — Not your lesson (403).**

---

#### `POST /api/v1/instructor/lessons/{lesson}/cancel-banked`

**Auth required:** Yes (Bearer token — instructor only; the lesson must be theirs)

Cancels a banked lesson for good instead of rebooking it. Same outcome as cancelling a booked lesson: a paid lesson is sent to Head Office to refund the pupil (everything except the booking fee), an unpaid one is simply cancelled, the pupil is emailed, nothing is paid to the instructor.

**Request Body:** `reason_code` (required) and `reason` (required for `other`), as on the bank endpoint.

**Response (200):**
```json
{
  "message": "1 lesson cancelled. The student has been notified.",
  "cancelled_count": 1,
  "refund_required_count": 1
}
```

**Error (422):** `{ "message": "This lesson is not waiting to be rebooked." }`, or validation errors. **403** when not your lesson.

**Error — Booked by Head Office (403):** `{ "message": "This lesson can only be rearranged, to cancel please contact support." }`. The banked lesson's `can_cancel` is `false` (on `GET /instructor/banked-lessons`); hide "Cancel lesson" and keep Rebook.

---

#### `POST /api/v1/instructor/calendar/items/{calendarItem}/offers`

**Auth required:** Yes (Bearer token — instructor only)

Offers an **empty available diary slot** to all of the instructor's active students at short notice. Same behaviour as the admin **Offer Slot** sheet. Reuses `SlotOfferService::createOffer` → `CreateSlotOfferAction`.

The instructor identity is taken from the Bearer token. The slot must belong to that instructor and must still be empty availability (`item_type: slot`, `is_available: true`, no status, no lesson).

Supply **either** an existing `package_id` **or** a `one_off_price_pence`, not both.

- A **1-lesson** package is stored on the offer as-is.
- A **multi-lesson** package is not booked as a full course against this single slot. The server find-or-creates a reusable `One-Off Package` (`is_one_off: true`, `lessons_count: 1`) at that package's `lesson_price_pence`.
- A **one-off price** find-or-creates a reusable `One-Off Package` at that price for this instructor. Later offers at the same price reuse it.

Once created, the offer is `open`. Active students with an Expo push token are queued a **Short Notice Lesson Available** notification. Students list the offer from `GET /api/v1/student/slot-offers`. Re-offering the same slot while it is still empty updates the existing offer row (message/package) and notifies again. A booked offer cannot be reused.

**Path Parameters:**

| Field | Type | Description |
|-------|------|-------------|
| `calendarItem` | integer | Empty diary slot ID (must belong to the authenticated instructor) |

**Request Body:**

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `message` | string\|null | No | Bespoke message (max 1000 chars). Used as the push body when set; otherwise a date/time default is used. |
| `package_id` | integer | **Yes without** `one_off_price_pence` | One of this instructor's active packages. Prohibited when `one_off_price_pence` is sent. |
| `one_off_price_pence` | integer | **Yes without** `package_id` | Price in pence (min 1). Prohibited when `package_id` is sent. |

**Example — existing package:**
```json
{
  "message": "Free this afternoon if anyone wants it",
  "package_id": 12
}
```

**Example — one-off price:**
```json
{
  "message": "Last-minute lesson at 3pm",
  "one_off_price_pence": 4500
}
```

**Response (201):**
```json
{
  "data": {
    "id": 8,
    "message": "Free this afternoon if anyone wants it",
    "status": "open",
    "package": {
      "id": 12,
      "name": "One-Off Package",
      "description": "Short-notice one-off lesson",
      "total_price_pence": 4500,
      "lessons_count": 1,
      "lesson_price_pence": 4500,
      "formatted_total_price": "£45.00",
      "formatted_lesson_price": "£45.00",
      "booking_fee": "£19.99",
      "digital_fee": "£3.99",
      "total_price": "£68.98",
      "weekly_payment": "£68.98",
      "active": true,
      "is_one_off": true,
      "visible_to_pupils": true,
      "has_stripe_price": false
    },
    "calendar_item": {
      "id": 42,
      "date": "2026-09-04",
      "start_time": "15:00",
      "end_time": "17:00"
    },
    "booked_at": null,
    "created_at": "2026-09-02T14:00:00+00:00"
  },
  "notified_count": 3
}
```

| Field | Type | Description |
|-------|------|-------------|
| `notified_count` | integer | How many of the instructor's active students had a push token and were queued a notification |

**Validation errors (422):**
- Neither `package_id` nor `one_off_price_pence` supplied, or both supplied.
- Slot is not empty availability, already booked, or no longer available.
- `package_id` is not one of this instructor's active packages.
- Slot is shorter than 2 hours (`errors.calendar_item`: "Lessons are 2 hours. Only a 2-hour slot can be offered.").

**Error — Not found / not owned (404):**
```json
{
  "message": "Calendar item not found."
}
```

---

#### `DELETE /api/v1/instructor/calendar/items/{calendarItem}/offers`

**Auth required:** Yes (Bearer token — instructor only)

Withdraws an **open** short-notice offer without deleting the diary slot. Same as cancelling an offer from the admin diary. Reuses `SlotOfferService::cancelOffer` → `CancelSlotOfferAction`.

The slot stays available. Students no longer see the offer. A new offer can be created on the same slot afterwards (the existing row is reused).

**Path Parameters:**

| Field | Type | Description |
|-------|------|-------------|
| `calendarItem` | integer | Diary slot ID that currently has an open offer |

**Request Body:** None

**Response (200):**
```json
{
  "message": "Short-notice offer withdrawn.",
  "data": {
    "id": 8,
    "message": "Free this afternoon if anyone wants it",
    "status": "cancelled",
    "package": {
      "id": 12,
      "name": "One-Off Package",
      "is_one_off": true
    },
    "calendar_item": {
      "id": 42,
      "date": "2026-09-04",
      "start_time": "15:00",
      "end_time": "17:00"
    },
    "booked_at": null,
    "created_at": "2026-09-02T14:00:00+00:00"
  }
}
```

**Validation errors (422):**
```json
{
  "message": "There is no open offer on this diary slot.",
  "errors": {
    "calendar_item_id": ["There is no open offer on this diary slot."]
  }
}
```

**Error — Not found / not owned (404):**
```json
{
  "message": "Calendar item not found."
}
```

---

### Student Booking (attached instructor)

These endpoints expose the authenticated student's **attached instructor's** packages and available calendar slots, so the student mobile app can render its booking sheet without needing access to instructor-scoped endpoints. The student must be attached to an instructor (via `POST /students/attach`) before calling these routes.

---

#### `GET /api/v1/student/packages`

**Auth required:** Yes (Bearer token — student only)

Returns the active packages belonging to the authenticated student's attached instructor that are **visible to pupils** (`visible_to_pupils: true`). Private packages are omitted. Response shape matches `GET /api/v1/instructor/packages` exactly (same resource) — see the field table there. `total_price_pence` / `formatted_total_price` are the base price **before fees**. Show the pupil `total_price` (fee-inclusive) with `booking_fee` and `digital_fee` itemised, and `weekly_payment` for weekly.

**Example:** `GET /api/v1/student/packages`

**Success Response:** `200 OK`
```json
{
  "data": [
    {
      "id": 1,
      "name": "10 Hour Package",
      "description": null,
      "total_price_pence": 35000,
      "lessons_count": 10,
      "lesson_price_pence": 3500,
      "formatted_total_price": "£350.00",
      "formatted_lesson_price": "£35.00",
      "booking_fee": "£19.99",
      "digital_fee": "£39.90",
      "total_price": "£409.89",
      "weekly_payment": "£40.99",
      "active": true,
      "is_one_off": false,
      "visible_to_pupils": true,
      "has_stripe_price": true
    }
  ]
}
```

**Error Response — no attached instructor (422):**
```json
{
  "message": "You must be attached to an instructor before you can view packages."
}
```

**Error Response — student profile missing (404):**
```json
{
  "message": "Student profile not found for the authenticated user."
}
```

> Use `GET /api/v1/packages/{package}/pricing` to get the full fee breakdown for a selected package before showing the confirmation screen.

---

#### `GET /api/v1/student/calendar/items`

**Auth required:** Yes (Bearer token — student only)

Returns available calendar slots for the authenticated student's attached instructor on a given date. Unlike the instructor endpoint, this route always filters to **available slots only** and **excludes drafts** — students cannot see travel items, practical test items, unavailable slots, draft items, or slots shorter than 2 hours (lessons are always 2 hours).

**Query Parameters:**

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `date` | string | **Yes** | Date in `Y-m-d` format (e.g., `2026-04-10`) |

**Example:** `GET /api/v1/student/calendar/items?date=2026-04-10`

**Success Response:** `200 OK`
```json
{
  "data": [
    {
      "id": 42,
      "date": "2026-04-10",
      "start_time": "09:00",
      "end_time": "10:00",
      "is_available": true,
      "status": "published",
      "item_type": "slot",
      "travel_time_minutes": null,
      "parent_item_id": null,
      "notes": null,
      "unavailability_reason": null,
      "recurrence_pattern": "none",
      "recurrence_end_date": null,
      "recurrence_group_id": null
    }
  ]
}
```

**Error Response — no attached instructor (422):**
```json
{
  "message": "You must be attached to an instructor before you can view available slots."
}
```

**Error Response — validation (422):**
```json
{
  "message": "The date field is required.",
  "errors": {
    "date": ["The date field is required."]
  }
}
```

---

#### `GET /api/v1/student/slot-offers`

**Auth required:** Yes (Bearer token — student only)

Returns **open** short-notice lesson offers from the authenticated student's attached instructor that are still bookable. This is the **Short Notice Lesson Available** list for the student app.

The student identity is taken from the Bearer token. Offers are included only when:

- `status` is `open`
- the diary slot is still empty availability
- the slot date is today or in the future

Once another student accepts an offer, it disappears from this list. Do **not** treat a stale client-side list as availability — accepting an offer that has already been taken returns **422**. The backend decides whether the slot is still free.

**Request Body:** None

**Success Response:** `200 OK`
```json
{
  "data": [
    {
      "id": 8,
      "message": "Free this afternoon if anyone wants it",
      "status": "open",
      "package": {
        "id": 12,
        "name": "One-Off Package",
        "description": "Short-notice one-off lesson",
        "total_price_pence": 4500,
        "lessons_count": 1,
        "lesson_price_pence": 4500,
        "formatted_total_price": "£45.00",
        "formatted_lesson_price": "£45.00",
        "booking_fee": "£19.99",
        "digital_fee": "£3.99",
        "total_price": "£68.98",
        "weekly_payment": "£68.98",
        "active": true,
        "is_one_off": true,
        "visible_to_pupils": true,
        "has_stripe_price": false
      },
      "calendar_item": {
        "id": 42,
        "date": "2026-09-04",
        "start_time": "15:00",
        "end_time": "17:00"
      },
      "booked_at": null,
      "created_at": "2026-09-02T14:00:00+00:00"
    }
  ]
}
```

An empty `data` array means there are no bookable short-notice offers.

**Error — student profile missing (404):**
```json
{
  "message": "Student profile not found for the authenticated user."
}
```

---

#### `POST /api/v1/student/slot-offers/{slotOffer}/accept`

**Auth required:** Yes (Bearer token — student only)

> **Gift credit:** optional `use_credit` / `expected_credit_pence`, response adds `payment_required`. See [Using credit when booking](#using-credit-when-booking).

Books the short-notice lesson for the authenticated student. Availability is decided on the **booking**, not on payment.

Reuses `SlotOfferService::acceptOffer` → `AcceptSlotOfferAction` → `OrderService::bookLessonsFromCalendarItem` (the same booking path as admin Add Booking). Concurrent accepts are serialised with `lockForUpdate` on the diary slot and the offer row. The first successful booking wins; the second student receives **422**.

The slot is held (draft) as soon as the order/lessons are created, for the learner hold window (10 minutes). If the student does not pay in that time, `orders:release-expired-holds` releases the booking: the lessons are deleted, the order becomes `expired` and the diary slot becomes open availability again. The offer itself stays `booked` and is **not** re-published to other students.

Payment behaviour matches a student-initiated `POST /api/v1/students/{student}/orders`. A Stripe Checkout URL is always returned as `checkout_url` for the in-app browser:

- `upfront` (default): Checkout charges the full amount. One-off packages without a Stripe product use Stripe `product_data` rather than a Connect product ID.
- `weekly`: Checkout charges the first week (plus the Pass Your Test Guarantee if included). Later weeks are invoiced by email, due 48 hours before each lesson.

**Path Parameters:**

| Field | Type | Description |
|-------|------|-------------|
| `slotOffer` | integer | Offer ID from `GET /api/v1/student/slot-offers` |

**Request Body:**

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `payment_mode` | string | No | `upfront` (default) or `weekly` |

**Example:**
```json
{
  "payment_mode": "upfront"
}
```

**Response — upfront or weekly (201):**
```json
{
  "message": "Lesson held. Open the checkout URL to complete payment.",
  "checkout_url": "https://checkout.stripe.com/c/pay/cs_test_abc123...",
  "data": {
    "id": 91,
    "student_id": 4,
    "instructor_id": 1,
    "package_id": 12,
    "package_name": "One-Off Package",
    "package_total_price_pence": 4500,
    "package_lesson_price_pence": 4500,
    "package_lessons_count": 1,
    "booking_fee_pence": 1999,
    "digital_fee_pence": 399,
    "total_price_pence": 6898,
    "payment_mode": "upfront",
    "status": "pending",
    "payment_hold_expires_at": "2026-09-02T14:15:00+00:00",
    "lessons_count": 1,
    "created_at": "2026-09-02T14:05:00.000000Z"
  }
}
```

A `weekly` accept returns the same shape, with `payment_mode: "weekly"` and `status: "pending"`; the `checkout_url` takes the first week.

**Error — already taken / no longer open (422):**
```json
{
  "message": "This short-notice lesson is no longer available.",
  "errors": {
    "slot_offer": ["This short-notice lesson is no longer available."]
  }
}
```

Other 422 cases use the same `slot_offer` key: the offer is not for this student's instructor, the slot was booked another way, or the package is inactive.

**Error — student profile missing (404):**
```json
{
  "message": "Student profile not found for the authenticated user."
}
```

---

#### `GET /api/v1/student/instructor`

**Auth required:** Yes (Bearer token — student only)

Returns the public profile of the authenticated student's attached instructor. The student must be attached to an instructor (via PIN).

**Request Body:** None

**Success Response:** `200 OK`
```json
{
  "data": {
    "id": 1,
    "name": "Michael Roberts",
    "bio": "ADI qualified instructor with 15 years experience...",
    "profile_picture_url": "https://s3.example.com/instructor-pictures/abc.jpg",
    "phone": "07700900001"
  }
}
```

`phone` is the instructor's contact number as stored on their profile (`string|null` — `null` when the instructor has not set one). Used by the student app's tap-to-call buttons.

**Error Response — no attached instructor (422):**
```json
{
  "message": "You must be attached to an instructor to view their profile."
}
```

---

#### `GET /api/v1/student/dashboard`

**Auth required:** Yes (Bearer token — student only)

Returns aggregated dashboard data for the student home screen. Includes practice hours and suggested learning resources from lesson sign-offs.

**Request Body:** None

**Success Response:** `200 OK`
```json
{
  "data": {
    "practice_hours": {
      "completed": 24.5,
      "total": 40.0
    },
    "suggested_resources": [
      {
        "id": 2,
        "title": "Parallel Parking Tutorial",
        "resource_type": "video_link",
        "thumbnail_url": "https://img.youtube.com/vi/abc123/mqdefault.jpg",
        "folder_name": "Manoeuvres",
        "is_watched": false,
        "suggested_at": "2026-04-10T10:30:00.000000Z"
      },
      {
        "id": 10,
        "title": "Highway Code Summary",
        "resource_type": "file",
        "thumbnail_url": null,
        "folder_name": "Theory",
        "is_watched": true,
        "suggested_at": "2026-04-08T14:00:00.000000Z"
      }
    ]
  }
}
```

**Practice Hours Calculation:**
- `completed` — sum of duration (hours) of all lessons with status `completed`
- `total` — sum of duration (hours) of ALL non-draft lessons across all orders (completed + pending + cancelled)

Duration is derived from each lesson's `start_time` and `end_time`.

**Suggested Resources:**
- Derived from the `lesson_resource` pivot — resources attached to the student's lessons via sign-offs
- Each resource includes an `is_watched` boolean based on the `resource_watches` table
- Ordered by most recently suggested first
- Returns all suggested resources (not paginated)

---

### Student Learner Terms

The DRIVE+ Learner Terms and Conditions every learner must accept in the app. The text is written and versioned
in the CRM (Settings → Learner Terms). A published version is never edited; publishing a new one sets
`learner_terms.requires_acceptance` back to `true` for everyone. Web checkout does **not** count as accepting
these terms, so a learner who booked on the website still sees the screen on their first app sign-in.

---

#### `GET /api/v1/student/terms`

**Auth required:** Yes (Bearer token — student only; `403` for instructors)

The current terms text and the learner's own acceptance. Used by the onboarding terms screen and the read-only
Profile → Terms and Conditions page.

**Success Response:** `200 OK`
```json
{
  "data": {
    "version": "1.0",
    "published_at": "2026-11-25T09:00:00+00:00",
    "body_markdown": "# DRIVE+ Learner Terms and Conditions\n\n## 1. About us\n\n1.1 DRIVE Driving School ...",
    "privacy_policy_url": "https://drivecrm.test/privacy-policy",
    "requires_acceptance": false,
    "is_update": false,
    "acceptance": {
      "version": "1.0",
      "accepted_at": "2026-11-25T14:02:11+00:00",
      "platform": "ios",
      "app_version": "2.4.1"
    }
  }
}
```

| Field | Notes |
|-------|-------|
| `version`, `published_at`, `body_markdown` | `null` when nothing is published yet (then `requires_acceptance` is `false`) |
| `body_markdown` | CommonMark: `#`/`##`/`###` headings, paragraphs, `**bold**`, `-`/`1.` lists, links. Render with a Markdown component that respects the device font scale |
| `privacy_policy_url` | Open in an in-app browser |
| `acceptance` | The learner's most recent acceptance (may be an older version), or `null` |

---

#### `POST /api/v1/student/terms/accept`

**Auth required:** Yes (Bearer token — student only; `403` for instructors)

Records that the learner tapped **I agree**. The server stamps the time. Accepting the same version twice is
safe and returns the original record.

**Request Body:**
```json
{
  "version": "1.0",
  "platform": "ios",
  "app_version": "2.4.1"
}
```

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| `version` | string | Yes | The `version` the screen showed (from `GET /student/terms`) |
| `platform` | string | Yes | `ios` or `android` |
| `app_version` | string | No | App version string, max 30 chars |

**Success Response:** `200 OK` — same body as `GET /api/v1/student/terms`, now with `requires_acceptance: false`
and `acceptance` filled in.

**Error Responses:**

| Status | When | Body |
|--------|------|------|
| `409` | A newer version was published while the learner was reading (or none is published) | `{ "message": "Our Learner Terms have been updated. Please read the latest version and accept again.", "current_version": "1.1" }` — reload `GET /student/terms`, scroll state resets |
| `422` | Validation (missing `version`, bad `platform`) | Standard validation error |
| `403` | Not a student | `{ "message": "This action is unauthorized." }` |

**App action:** on any non-2xx (or no network) show *"Something went wrong, please try again"* and keep the
learner on the terms screen. Only leave the screen after a `200`.

---

### Student Resources

---

#### `GET /api/v1/student/resource-summary`

**Auth:** Bearer token (student only)

Returns an aggregated summary of the authenticated student's resource activity for the Resources tab dashboard. One call powers the entire screen.

**Success Response:** `200 OK`

```json
{
  "data": {
    "recent_activity": [
      {
        "id": 2,
        "title": "Parallel Parking Tutorial",
        "type": "video",
        "watched_at": "2026-04-14T14:30:00.000000Z"
      },
      {
        "id": 10,
        "title": "Highway Code Summary",
        "type": "file",
        "watched_at": "2026-04-13T09:15:00.000000Z"
      }
    ],
    "stats": {
      "total_videos": 30,
      "total_files": 15,
      "videos_watched": 24,
      "files_opened": 8,
      "mock_tests_taken": 12,
      "mock_test_average": "41/50",
      "mock_test_percentage": 82,
      "hazard_attempts_taken": 15,
      "hazard_perception_average": "3.8/5",
      "hazard_perception_percentage": 76
    },
    "study_progress": [
      {
        "folder_name": "Manoeuvres",
        "total": 12,
        "watched": 9,
        "percentage": 75
      },
      {
        "folder_name": "Road Safety",
        "total": 8,
        "watched": 6,
        "percentage": 75
      }
    ],
    "recommended": [
      {
        "id": 5,
        "title": "Roundabout Navigation",
        "resource_type": "video_link",
        "thumbnail_url": null,
        "folder_name": "Road Safety"
      }
    ],
    "badges": {
      "first_test": {
        "earned": true,
        "earned_at": "2026-04-10T09:30:00+00:00"
      },
      "top_score": {
        "earned": false,
        "earned_at": null
      },
      "seven_day_streak": {
        "earned": false,
        "earned_at": null,
        "current_streak_days": 4
      },
      "expert": {
        "earned": false,
        "earned_at": null,
        "criteria": {
          "perfect_mock": false,
          "perfect_hazard": false,
          "all_resources_watched": false
        }
      }
    },
    "study_tip": "Practice hazard perception tests regularly. The more scenarios you see, the better you'll recognise potential dangers on the road."
  }
}
```

**Field Breakdown:**

| Section | Description |
|---------|-------------|
| `recent_activity` | Last 10 resource interactions (newest first). `type` is `video` or `file` derived from `resource_type`. |
| `stats.total_videos` | Count of published resources where `resource_type = 'video_link'`. |
| `stats.total_files` | Count of published resources where `resource_type = 'file'`. |
| `stats.videos_watched` | Count of `video_link` resources this student has watched. |
| `stats.files_opened` | Count of `file` resources this student has watched. |
| `stats.mock_tests_taken` | Number of mock tests the student has completed (`completed_at IS NOT NULL`). |
| `stats.mock_test_average` | Average correct/total across completed mock tests, formatted as `"{correct}/{total}"`. Returns `"0/50"` if none taken. |
| `stats.mock_test_percentage` | Average score percentage across completed mock tests. `0` if none taken. |
| `stats.hazard_attempts_taken` | Number of hazard perception TEST attempts the student has made (practice attempts excluded — mirrors mock stats counting `mode = 'mock'` only). |
| `stats.hazard_perception_average` | Average score across TEST attempts, normalised to a /5 scale — double-hazard attempts (max 10) are halved before averaging, so the denominator is always `/5`. Format `"{avg}/5"` to 1 decimal. Returns `"0/5"` if none. |
| `stats.hazard_perception_percentage` | Normalised hazard average as a percentage of the max (`/5`). `0` if no test attempts taken. |
| `study_progress` | Per top-level folder: total resources (including children), watched count, percentage. Only folders with ≥1 resource. Instructor-only folders (`visibility = instructor`) are omitted; child folders hidden from pupils are excluded from the totals. |
| `recommended` | Resources suggested via lesson sign-offs (`lesson_resource` pivot). Unwatched first, then watched. Limit 5. |
| `badges.first_test` | Earned when the student has ≥1 completed mock test. `earned_at` = `completed_at` of the earliest completed test. |
| `badges.top_score` | Earned when the student has any completed mock test where `correct_answers = total_questions`. `earned_at` = earliest such test's `completed_at`. |
| `badges.seven_day_streak` | Earned when the student has taken ≥1 completed mock test on each of 7 consecutive calendar days (hazard perception attempts do **not** count). `earned_at` = the 7th day of the first qualifying run. `current_streak_days` counts the ongoing run ending today or yesterday; any missed day resets it to `0`. Once earned, stays earned — a broken streak does not revoke the badge. |
| `badges.expert` | Earned when **all three** `criteria` are true: `perfect_mock` (any 50/50 mock test), `perfect_hazard` (any hazard TEST attempt where `total_score` = max for that clip — 5 single, 10 double; practice attempts don't count), `all_resources_watched` (a `resource_watches` row exists for every published **pupil-visible** student-audience resource — folders with `visibility = instructor` are excluded from the denominator). `earned_at` = latest of the three timestamps. |
| `study_tip` | Random driving study tip from a pool of 20. |

**Error Responses:**

| Status | When |
|--------|------|
| 401 | Missing or invalid Bearer token |
| 403 | Authenticated user is not a student |

---

#### `GET /api/v1/student/resources`

**Auth required:** Yes (Bearer token — student only)

Returns the full resource library for the student. The response contains two top-level keys:

- **`folders`** — the folder tree visible to pupils, with published student-audience resources nested inside. Each resource includes `is_suggested` (assigned to the student via a lesson sign-off) and `is_watched` booleans. Folders with `visibility` of `instructor` are omitted. Empty folders (no remaining student resources and no non-empty children) are pruned.
- **`my_resources`** — a flat array of resources specifically suggested to this student (via `lesson_resource` pivot), for the "My Resources" tab.

**Request Body:** None

**Success Response:** `200 OK`
```json
{
  "data": {
    "folders": [
      {
        "id": 1,
        "name": "Learn to Drive",
        "slug": "learn-to-drive",
        "sort_order": 0,
        "visibility": "both",
        "children": [
          {
            "id": 3,
            "name": "Moving Off & Stopping",
            "slug": "moving-off-stopping",
            "sort_order": 0,
            "visibility": "student",
            "resources": [
              {
                "id": 2,
                "title": "Moving Off & Stopping - Introduction",
                "description": "In this video, we introduce you to the topic of moving off & stopping.",
                "resource_type": "video_link",
                "thumbnail_url": null,
                "tags": ["moving off and stopping", "moving off", "stopping"],
                "sort_order": 0,
                "is_suggested": true,
                "is_watched": false
              }
            ]
          }
        ],
        "resources": []
      }
    ],
    "my_resources": [
      {
        "id": 2,
        "title": "Moving Off & Stopping - Introduction",
        "resource_type": "video_link",
        "thumbnail_url": null,
        "folder_name": "Moving Off & Stopping",
        "is_watched": false,
        "suggested_at": "2026-03-22T18:30:00.000000Z"
      }
    ]
  }
}
```

**Folder Object Fields:**

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Folder ID |
| `name` | string | Folder display name (e.g. "Manoeuvres") |
| `slug` | string | URL-safe slug |
| `sort_order` | integer | Admin-defined display position among sibling folders (0-based after a reorder) |
| `children` | array | Nested child folders (same structure, recursive), ordered by `sort_order` then name |
| `resources` | array | Published resources in this folder, ordered by `sort_order` then title |
| `visibility` | string | `student`, `instructor`, or `both`. This endpoint only returns `student` and `both`. Included so the app can hide folders client-side if it caches a mixed tree. |
| `children` | array | Nested child folders (same structure, recursive) |
| `resources` | array | Published resources in this folder |

**Resource Object Fields (within folders):**

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Resource ID |
| `title` | string | Resource title |
| `description` | string\|null | Resource description |
| `resource_type` | string | `video_link` or `file` |
| `thumbnail_url` | string\|null | Thumbnail image URL |
| `tags` | array\|null | Tag strings for search/filtering |
| `sort_order` | integer | Admin-defined display position within the folder (0-based after a reorder) |
| `is_suggested` | boolean | Whether this resource was assigned to the student via a lesson |
| `is_watched` | boolean | Whether the student has marked this resource as watched |

**My Resources Object Fields:**

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Resource ID |
| `title` | string | Resource title |
| `resource_type` | string | `video_link` or `file` |
| `thumbnail_url` | string\|null | Thumbnail image URL |
| `folder_name` | string\|null | Name of the parent folder |
| `is_watched` | boolean | Whether the student has watched this resource |
| `suggested_at` | string | ISO 8601 timestamp of when the resource was assigned |

> **Note:** `video_url` and `file_url` are intentionally excluded from this endpoint to keep the payload lightweight. Use `GET /student/resources/{resource}` to retrieve the actual content URL when the user taps a resource.
>
> **Ordering:** `folders`, `children`, and `resources` arrays are returned in the admin-defined order (`sort_order` ascending, then name/title). Render them in array order — do not re-sort by title. Until a folder is reordered in Drive CRM, existing rows may all have `sort_order = 0` and will fall back to name/title. `my_resources` stays suggestion-order (newest first) and has no `sort_order`.
> **Folder visibility:** Admin sets `visibility` on each folder (`student` | `instructor` | `both`, default `both`). This endpoint is hard-filtered server-side to folders visible to pupils (`student` or `both`). Instructor-only folders such as VTS or Standards Check Success are omitted entirely — not returned as empty folders. Empty folders (no remaining student-audience resources after the audience filter) are also pruned. `my_resources` excludes items whose parent folder is not pupil-visible. No client-side folder filtering is required, but `visibility` is still present on every folder object.

---

#### `GET /api/v1/student/resources/{resource}`

**Auth required:** Yes (Bearer token — student only)

Returns a single resource with its full details including the actual content URL. For `video_link` resources, this is the YouTube/Vimeo URL. For `file` resources, this is a time-limited signed S3 URL (valid for 30 minutes).

**URL Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `resource` | integer | Resource ID |

**Request Body:** None

**Success Response:** `200 OK`

**Video link example:**
```json
{
  "data": {
    "id": 2,
    "title": "Moving Off & Stopping - Introduction",
    "description": "In this video, we introduce you to the topic of moving off & stopping.",
    "resource_type": "video_link",
    "video_url": "https://youtu.be/a3BEcrNZOkE?si=qpoSxbKfpm75SFnk",
    "file_url": null,
    "thumbnail_url": null,
    "file_name": null,
    "tags": ["moving off and stopping", "moving off", "stopping"],
    "sort_order": 0,
    "is_watched": true
  }
}
```

**File example:**
```json
{
  "data": {
    "id": 10,
    "title": "Highway Code Summary",
    "description": "A quick-reference PDF of the Highway Code.",
    "resource_type": "file",
    "video_url": null,
    "file_url": "https://drivecrm.s3.eu-west-2.amazonaws.com/resources/highway-code.pdf?X-Amz-Expires=1800&...",
    "thumbnail_url": null,
    "file_name": "highway-code.pdf",
    "tags": ["highway code", "theory"],
    "sort_order": 1,
    "is_watched": false
  }
}
```

**Resource Detail Fields:**

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Resource ID |
| `title` | string | Resource title |
| `description` | string\|null | Full description |
| `resource_type` | string | `video_link` or `file` |
| `video_url` | string\|null | YouTube/Vimeo URL (video_link resources only) |
| `file_url` | string\|null | Signed S3 URL, valid 30 minutes (file resources only) |
| `thumbnail_url` | string\|null | Thumbnail image URL |
| `file_name` | string\|null | Original file name (file resources only) |
| `tags` | array\|null | Tag strings |
| `sort_order` | integer | Admin-defined display position within the parent folder |
| `is_watched` | boolean | Whether the student has watched this resource |

**Error Response — resource not found:** `404 Not Found` (unpublished, instructor-audience, or the parent folder is not visible to pupils)
```json
{
  "message": "No query results for model [App\\Models\\Resource] 999."
}
```

---

#### `POST /api/v1/student/resources/{resource}/watched`

**Auth required:** Yes (Bearer token — student only)

Marks a resource as watched by the authenticated student. This endpoint is **idempotent** — calling it multiple times for the same resource will not create duplicate records or return an error.

Call this endpoint when the student finishes watching a video or opens a PDF document.

**URL Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `resource` | integer | Resource ID |

**Request Body:** None

**Success Response:** `200 OK`
```json
{
  "message": "Resource marked as watched."
}
```

**Error Response — resource not found:** `404 Not Found` (unpublished, instructor-audience, or the parent folder is not visible to pupils)
```json
{
  "message": "No query results for model [App\\Models\\Resource] 999."
}
```

---

### Students

---

#### `POST /api/v1/students/attach`

**Auth required:** Yes (Bearer token — student only)

Attaches the authenticated student to an instructor using the instructor's PIN code. The student must not already be attached to an instructor.

**Request Body:**
```json
{
  "pin": "482731"
}
```

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| `pin` | string | Yes | Instructor's unique PIN code — 6 digits for every instructor (validation still accepts up to 10 characters) |

**Success Response (200):**
```json
{
  "message": "You're all set! Your instructor can't wait to get you on the road.",
  "instructor": {
    "id": 12,
    "name": "Jane Smith",
    "avatar": "https://s3.eu-west-2.amazonaws.com/drivecrm/instructors/12/avatar.jpg"
  }
}
```

| Field | Type | Notes |
|-------|------|-------|
| `message` | string | Randomly selected thank-you message (one of 5) — display this to the user after successful attachment |
| `instructor.id` | integer | Instructor's ID |
| `instructor.name` | string | Instructor's full name |
| `instructor.avatar` | string\|null | Public URL of instructor's profile picture, or `null` if not set |

**Error Response — already attached (422):**
```json
{
  "message": "You are already attached to an instructor."
}
```

**Error Response — invalid PIN (422):**
```json
{
  "message": "The PIN you entered does not match any instructor."
}
```

**Error Response — validation (422):**
```json
{
  "message": "The pin field is required.",
  "errors": {
    "pin": ["The pin field is required."]
  }
}
```

---

#### `POST /api/v1/students`

**Auth required:** Yes (Bearer token — instructor only)

Creates a new student with a user account and assigns them to the authenticated instructor. A welcome email is sent to the student with their temporary login credentials.

**Request Body:**
```json
{
  "first_name": "Jane",
  "surname": "Doe",
  "email": "jane@example.com",
  "phone": "07700900000",
  "owns_account": true
}
```

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| `first_name` | string | Yes | Student's first name (max 255) |
| `surname` | string | Yes | Student's surname (max 255) |
| `email` | string | Yes | Student's email address (must be unique across all users) |
| `phone` | string | No | Student's phone number (max 50) |
| `owns_account` | boolean | No | Whether the student owns the account (default: true) |

**Success Response:** `201 Created`
```json
{
  "data": {
    "id": 3,
    "first_name": "Jane",
    "surname": "Doe",
    "email": "jane@example.com",
    "phone": "07700900000",
    "status": "active",
    "has_app": true,
    "app_last_active_at": null,
    "updated_at": "2026-03-23T10:00:00+00:00"
  }
}
```

**Error Response (not instructor):** `403 Forbidden`
```json
{
  "message": "This action is unauthorized."
}
```

**Error Response (validation):** `422 Unprocessable Entity`
```json
{
  "message": "The first name field is required.",
  "errors": {
    "first_name": ["The first name field is required."],
    "surname": ["The surname field is required."]
  }
}
```

**Error Response (duplicate email):** `422 Unprocessable Entity`
```json
{
  "message": "The email has already been taken.",
  "errors": {
    "email": ["The email has already been taken."]
  }
}
```

> **Note:** The student is automatically assigned to the authenticated instructor. A user account is created with the `student` role and a randomly generated temporary password. A welcome email is sent to the student with their login credentials. The student should change their password after first login.

**Side Effects:**
- Creates a `User` record with `role = "student"` and a random temporary password
- Creates a `Student` record linked to the new user and assigned to the instructor
- Sends a `WelcomeStudentNotification` email with the temporary password (queued)

---

#### `GET /api/v1/students/{student}`

**Auth required:** Yes (Bearer token — student or instructor)

Returns a single student record. Access is controlled by a policy:
- **Students** can only view their own record (user_id must match the authenticated user).
- **Instructors** can only view students assigned to them (instructor_id must match the authenticated instructor).

**URL Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `student` | integer | The student record ID |

**Request Body:** None

**Success Response:** `200 OK`
```json
{
  "data": {
    "id": 1,
    "first_name": "Jane",
    "surname": "Doe",
    "email": "jane@example.com",
    "phone": "07700900000",
    "status": "active",
    "has_app": true,
    "app_last_active_at": "2026-03-17T09:55:00+00:00",
    "updated_at": "2026-03-17T10:30:00+00:00"
  }
}
```

**Error Response (not authorised):** `403 Forbidden`
```json
{
  "message": "This action is unauthorized."
}
```

**Error Response (not found):** `404 Not Found`
```json
{
  "message": "No query results for model [App\\Models\\Student] 999."
}
```

---

#### `PUT /api/v1/students/{student}`

**Auth required:** Yes (Bearer token — student or instructor)

Updates an existing student record. Access is controlled by the same policy as the view endpoint.

When the student has a linked user account, `first_name`/`surname` and `email` changes are synced to the user record (`users.name` = `first_name surname`, `users.email` = student email), so app login and re-sent invites always use the latest address. `contact_*` fields are never synced (they are not the login identity).

**URL Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `student` | integer | The student record ID |

**Request Body (all fields optional):**
```json
{
  "first_name": "Janet",
  "surname": "Smith",
  "email": "janet@example.com",
  "phone": "07700900099",
  "date_of_birth": "2007-05-14"
}
```

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| `first_name` | string | No | Student's first name (max 255) |
| `surname` | string | No | Student's surname (max 255) |
| `email` | string\|null | No | Student's email address. If the student has a linked user account, must not belong to another user (422 otherwise); a non-empty value is synced to the login email |
| `phone` | string\|null | No | Student's phone number (max 50) |
| `date_of_birth` | string\|null | No | Date of birth, `YYYY-MM-DD`. Must be in the past (after 1900-01-01). `null` clears it |
| `contact_first_name` | string\|null | No | Booker's first name (max 255) |
| `contact_surname` | string\|null | No | Booker's surname (max 255) |
| `contact_email` | string\|null | No | Booker's email |
| `contact_phone` | string\|null | No | Booker's phone (max 50) |
| `owns_account` | boolean\|null | No | Whether the student owns the account |
| `status` | string\|null | No | One of: `active`, `inactive`, `on_hold`, `passed`, `failed`, `completed` |

> Only send the fields you want to update. Omitted fields remain unchanged.

**Success Response:** `200 OK`
```json
{
  "data": {
    "id": 1,
    "first_name": "Janet",
    "surname": "Smith",
    "email": "janet@example.com",
    "phone": "07700900099",
    "date_of_birth": "2007-05-14",
    "status": "active",
    "has_app": true,
    "app_last_active_at": "2026-03-17T09:55:00+00:00",
    "updated_at": "2026-03-19T10:05:00+00:00"
  }
}
```

**Error Response (not authorised):** `403 Forbidden`
**Error Response (not found):** `404 Not Found`
**Error Response (email taken by another user):** `422 Unprocessable Entity`
```json
{
  "message": "This email address is already in use by another account.",
  "errors": {
    "email": ["This email address is already in use by another account."]
  }
}
```

---

#### `DELETE /api/v1/students/{student}`

**Auth required:** Yes (Bearer token — student or instructor)

Removes a student from their assigned instructor. This is a **soft remove** — the student record and user account are preserved, but the `instructor_id` is set to `null`. Access is controlled by the same policy.

> **Instructors:** use `DELETE /api/v1/instructor/pupils/{student}` instead. It runs the same remove logic but also blocks (`422`) while the pupil has open lessons (not signed off or cancelled). This endpoint has no such check and is kept unchanged for existing callers (including a student detaching themselves).

**URL Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `student` | integer | The student record ID |

**Request Body:** None

**Success Response:** `200 OK`
```json
{
  "data": {
    "id": 1,
    "first_name": "Jane",
    "surname": "Doe",
    "email": "jane@example.com",
    "phone": "07700900000",
    "status": "active",
    "has_app": true,
    "app_last_active_at": null,
    "updated_at": "2026-03-23T11:00:00+00:00"
  }
}
```

**Error Response (not authorised):** `403 Forbidden`
**Error Response (not found):** `404 Not Found`

> **Note:** This does NOT permanently delete the student. It removes the student from the instructor's list by setting `instructor_id` to null. The student's user account, lessons, orders, and other data are preserved. An activity log entry is created recording the removal.

---

#### `POST /api/v1/students/{student}/profile-picture`

**Auth required:** Yes (Bearer token — the student themselves, or their assigned instructor)

Upload or replace a student's profile picture. Uses `multipart/form-data` encoding. Access is controlled by the student `update` policy: the request is allowed when the authenticated user **is** that student, or is the instructor the student is assigned to. In the student mobile app, pass the student's own record ID (the `id` on the `profile` object returned at login / `GET /api/v1/auth/user`).

**URL Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `student` | integer | The student record ID |

**Request Body (multipart/form-data):**

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| `profile_picture` | file | Yes | Image file. Accepted formats: `jpg`, `jpeg`, `png`, `webp`. Max size: 5 MB. |

**Example (cURL):**
```bash
curl -X POST https://drivecrm.test/api/v1/students/1/profile-picture \
  -H "Accept: application/json" \
  -H "Authorization: Bearer 1|abc123..." \
  -F "profile_picture=@/path/to/photo.jpg"
```

**Success Response:** `200 OK`
```json
{
  "data": {
    "id": 1,
    "first_name": "Jane",
    "surname": "Doe",
    "email": "jane@example.com",
    "phone": "07700900000",
    "status": "active",
    "has_app": true,
    "app_last_active_at": "2026-06-30T09:55:00+00:00",
    "profile_picture_url": "https://drivecrm.test/storage/students/1/profile/abc123.png",
    "updated_at": "2026-07-01T10:00:00+00:00"
  }
}
```

**Error Response (validation):** `422 Unprocessable Entity`
```json
{
  "message": "The profile picture field must be an image.",
  "errors": {
    "profile_picture": [
      "The profile picture field must be an image."
    ]
  }
}
```

**Error Response (not authorised):** `403 Forbidden`

> **Note:** These are **public** images. If a profile picture already exists, it is replaced and the old file is deleted from storage. Read the current avatar from the `profile_picture_url` field on the student profile object (returned at login, `GET /api/v1/auth/user`, and every student-returning endpoint); `null` means no picture is set.

---

#### `DELETE /api/v1/students/{student}/profile-picture`

**Auth required:** Yes (Bearer token — the student themselves, or their assigned instructor)

Delete a student's profile picture. Same authorisation rules as the upload endpoint.

**URL Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `student` | integer | The student record ID |

**Request Body:** None

**Success Response:** `200 OK`
```json
{
  "data": {
    "id": 1,
    "first_name": "Jane",
    "surname": "Doe",
    "email": "jane@example.com",
    "phone": "07700900000",
    "status": "active",
    "has_app": true,
    "app_last_active_at": "2026-06-30T09:55:00+00:00",
    "profile_picture_url": null,
    "updated_at": "2026-07-01T10:00:00+00:00"
  }
}
```

**Error Response (not authorised):** `403 Forbidden`

---

#### `POST /api/v1/students/{student}/resend-invite`

**Auth required:** Yes (Bearer token — the student's assigned instructor)

Resends the app login invite (welcome email) to a student. Because the original temporary password is never stored, this issues a **fresh temporary password**, flags the user to change it on next sign-in (`password_change_required`), and re-sends the welcome notification with the new credentials. Use this when the original invite was lost or never actioned.

**URL Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `student` | integer | The student record ID. Must be assigned to the authenticated instructor. |

**Request Body:** None

**Success Response:** `200 OK`
```json
{
  "message": "Invite has been resent."
}
```

**Error Response (no user account):** `422 Unprocessable Entity`
```json
{
  "message": "Student does not have a user account."
}
```

**Error Response (no instructor assigned):** `422 Unprocessable Entity`
```json
{
  "message": "Student is not assigned to an instructor."
}
```

**Error Response (not authorised):** `403 Forbidden`
```json
{
  "message": "This action is unauthorized."
}
```

> **Security:** Authorised via the student `update` policy — only the student's assigned instructor may resend the invite. The student ID identifies the target pupil being managed (not the caller); the instructor is always derived from the Bearer token.
>
> **Side effect:** This resets the student's password to a new temporary one. If the student has already set up their account, they will be forced to change their password on next sign-in. An activity log entry is recorded against both the student and the instructor.

---

#### `GET /api/v1/students/{student}/lessons`

**Auth required:** Yes (Bearer token — student or instructor)

Returns lessons for a given student across all their orders. Supports optional filtering, sorting, and limiting via query parameters.

**URL Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `student` | integer | The student record ID |

**Query Parameters (all optional):**

| Parameter | Type | Default | Description |
|-----------|------|---------|-------------|
| `status` | string | — | Filter by lesson status: `pending` or `completed` (also `draft` when `include_drafts=true`, `cancelled` when `include_cancelled=true`). Without `include_cancelled`, `cancelled` yields an empty list. |
| `from_date` | string | — | Only return lessons on or after this date (YYYY-MM-DD) |
| `sort` | string | `desc` | Sort direction by date/time: `asc` or `desc` |
| `limit` | integer | — | Maximum number of results to return |
| `include_drafts` | boolean | `false` | When `true`, include **draft** (upfront or weekly booking awaiting its first payment) lessons in the response. Off by default so student-facing views are unaffected — the instructor's pupil view passes this. Draft lessons are returned with `card_status: "draft"` and `status: "draft"`. |
| `include_cancelled` | boolean | `false` | When `true`, include **cancelled** lessons, returned with `status: "cancelled"`, `card_status: "cancelled"` and the `cancelled_at` / `cancellation_reason_label` / `cancellation_reason` fields. Off by default so older app builds and student-facing views are unaffected — the instructor's pupil lessons list passes this. A cancelled lesson that was banked first has `date`, `start_time` and `end_time` all `null`: show a dash. A cancelled lesson keeps its old `student_lesson_number` while open lessons are renumbered, so it can repeat an open lesson's number: don't show it. `payment_status: "due"` on a cancelled lesson means it was never paid (its invoice was voided), not that anything is owed: show "Unpaid" and no resend action. `"paid"` means Head Office reviews a refund by hand, so it stays `"paid"` after any refund. Cancelled lessons count towards `limit`. Cancelled lessons are not tappable (the detail endpoint still returns 404 for them) and must not be counted as upcoming or completed. |

**Request Body:** None

**Example:** `GET /api/v1/students/5/lessons?status=pending&from_date=2026-04-10&sort=asc&limit=3`

**Example (instructor pupil view, includes drafts):** `GET /api/v1/students/5/lessons?include_drafts=true&sort=asc`

**Example (instructor pupil view, includes drafts and cancelled):** `GET /api/v1/students/5/lessons?include_drafts=true&include_cancelled=true&sort=asc`

**Success Response:** `200 OK`
```json
{
  "data": [
    {
      "id": 1,
      "student_lesson_number": 11,
      "order_id": 1,
      "instructor_name": "John Smith",
      "instructor_avatar": "https://s3.example.com/instructor-pictures/abc.jpg",
      "package_name": "10 Hour Package",
      "date": "2026-03-20",
      "start_time": "09:00",
      "end_time": "10:00",
      "status": "pending",
      "completed_at": null,
      "card_status": "current",
      "has_reflective_log": false,
      "resources_count": 0,
      "payment_status": "paid",
      "payment_mode": "weekly",
      "payment_breakdown": {
        "total_pence": 4099,
        "lesson_pence": 3500,
        "booking_fee_pence": 200,
        "digital_fee_pence": 399,
        "test_pass_guarantee_pence": 0
      }
    },
    {
      "id": 2,
      "student_lesson_number": 10,
      "order_id": 1,
      "instructor_name": "John Smith",
      "instructor_avatar": "https://s3.example.com/instructor-pictures/abc.jpg",
      "package_name": "10 Hour Package",
      "date": "2026-03-18",
      "start_time": "14:00",
      "end_time": "15:00",
      "status": "completed",
      "completed_at": "2026-03-18T15:05:00.000000Z",
      "card_status": "signed_off",
      "has_reflective_log": true,
      "resources_count": 2,
      "payment_status": "paid",
      "payment_mode": "weekly",
      "payment_breakdown": {
        "total_pence": 4099,
        "lesson_pence": 3500,
        "booking_fee_pence": 200,
        "digital_fee_pence": 399,
        "test_pass_guarantee_pence": 0
      }
    }
  ]
}
```

**Lesson List Object Fields:**

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Lesson record ID (internal — used for routing) |
| `student_lesson_number` | integer | Per-student running lesson number (1, 2, 3, …). Increments across all of the student's orders and is the user-facing reference shown in the UI |
| `is_practical_test` | boolean | `true` when this lesson is a **paid driving test** booked by the instructor. Show it as "Driving test" (e.g. a badge on the card). Its date/times are the test appointment. It can't be kept to rebook later. |
| `order_id` | integer | The order this lesson belongs to |
| `instructor_name` | string\|null | Instructor's full name |
| `instructor_avatar` | string\|null | Instructor's profile picture URL (S3) |
| `package_name` | string\|null | Name of the package the lesson is part of |
| `date` | string\|null | Lesson date (YYYY-MM-DD) |
| `start_time` | string\|null | Start time (HH:MM) |
| `end_time` | string\|null | End time (HH:MM) |
| `status` | string | Lesson status: `pending`, `completed`, `draft` (only when `include_drafts=true`) or `cancelled` (only when `include_cancelled=true`) |
| `has_started` | boolean | The lesson's start time (UK) has been reached. `false` for a banked lesson; `true` for a lesson with no date. **This is the sign-off rule** (same as the CRM and enforced by `POST .../sign-off`): show Sign Off when `status === "pending"` && `has_started` && (`payment_status === "paid"` \|\| `can_sign_off_with_alternative_payment`). Don't wait for the end time, and don't use `card_status === "needs_sign_off"` (that only appears the day after) |
| `completed_at` | string\|null | ISO 8601 timestamp when lesson was completed |
| `cancelled_at` | string\|null | ISO 8601 timestamp when the lesson was cancelled. `null` for lessons that aren't cancelled, and for older cancellations recorded before this was stored |
| `cancellation_reason_label` | string\|null | Human label of the cancellation reason, e.g. `"Pupil unwell"`. `null` when not cancelled or no reason code was recorded |
| `cancellation_reason` | string\|null | Free-text cancellation details entered by whoever cancelled it. `null` when none |
| `card_status` | string | Computed UI card status (see Card Status Logic below) |
| `has_reflective_log` | boolean | Leftover four-prompt log present and complete. **Do not** gate sign-off on this — use `status` / `card_status` / `summary` |
| `resources_count` | integer | Number of resources attached to this lesson |
| `payment_status` | string\|null | Payment status: `paid`, `due`, `refunded`, or null |
| `payment_mode` | string\|null | `upfront`, `weekly`, `imported` or `cash` |
| `alternative_payment_allowed` | boolean\|null | Head Office has turned on alternative payments for the pupil (pays the instructor directly, e.g. cash) **and** this is a weekly or pay-in-full booking. Show a "Pays by alternative method" badge. `null` when there is no lesson |
| `can_confirm_alternative_payment` | boolean\|null | Booking is still awaiting its first payment and the instructor can confirm the pupil is paying by an alternative method → show the action that calls `POST /students/{student}/orders/{order_id}/alternative-payment`. `null` when there is no lesson |
| `can_sign_off_with_alternative_payment` | boolean\|null | Lesson is pending and not paid by card yet, so sign-off is allowed with the instructor's confirmation → show the "I confirm the pupil paid by an alternative method and accept the risks" tick and send `alternative_payment_confirmed: true`. `null` when there is no lesson |
| `paid_by_alternative_method` | boolean\|null | Lesson was recorded as paid by an alternative method (no payout): at sign-off for weekly bookings, or when a pay-in-full booking was confirmed. `null` when there is no lesson |
| `is_provisional` | boolean | **Provisional (clashing) lesson.** A later week of a package booked onto a time that was already taken. Show the *"Potential clash – the DRIVE team will be in touch"* card. Clears when the lesson is moved or cancelled, or when the DRIVE team confirms it |
| `is_banked` | boolean | **Kept to rebook later.** The instructor took the lesson out of the diary but kept it in the booking at the price paid. `date`, `start_time`, `end_time` are `null` and `card_status` is `banked` until the instructor rebooks it. It can't be signed off |
| `booked_by_head_office` | boolean | The booking was made by Head Office (bookings team), not the instructor or the learner |
| `can_cancel` | boolean | Whether the signed-in user may cancel the lesson. `false` for the instructor when `booked_by_head_office` is `true`: show **Reschedule** (with *"This lesson can only be rearranged, to cancel please contact support."*) instead of Cancel. Always `true` for pupils and owners |
| `banked_at` | string\|null | When it was banked (ISO 8601) |
| `banked_expires_at` | string\|null | Rebook-by date (ISO 8601): not rebooked by then, it is cancelled and refunded automatically |
| `provisional_handled_by` | string\|null | Who rearranges a provisional lesson. `instructor` when the pupil's instructor booked the clash: show *"Potential clash – your instructor will be in touch"*. `drive_team` otherwise: keep *"Potential clash – the DRIVE team will be in touch"*. `null` when the lesson is not provisional |
| `payment_breakdown` | object | What the pupil pays for this lesson, itemised (see below) |

**Payment Breakdown Object** (`payment_breakdown`, also returned on lesson detail, instructor day lessons and instructor calendar items):

| Field | Type | Description |
|-------|------|-------------|
| `total_pence` | integer | What the pupil pays for this lesson, **fees included**. Weekly: the lesson's instalment. Upfront: the lesson's equal share of the order total paid at checkout |
| `lesson_pence` | integer | Lesson cost portion |
| `booking_fee_pence` | integer | This lesson's share of the one-off booking fee |
| `digital_fee_pence` | integer | This lesson's share of the digital fee |
| `test_pass_guarantee_pence` | integer | Pass Your Test Guarantee charged with this lesson. Only the **first** lesson of a web-onboarding order that bought the guarantee carries it (weekly: added to the first instalment; upfront: attributed to the first lesson); `0` otherwise. Non-refundable |

The parts always add up to `total_pence`. They are pro-rated from the order's stored totals, so they can differ from `amount_pence` by a penny or two. Upfront lessons paid before fees were split per lesson are recalculated from the order, so older and newer lessons are consistent. Imported and legacy orders with no stored total return the lesson price with zero fees.

> **Rule — never hide a fee from the pupil.** Any pupil-facing screen that shows what a lesson, package or order costs must show the **full breakdown** (lesson/package cost, booking fee, digital fee, and the Pass Your Test Guarantee when included) alongside the fee-inclusive total. Never show a base price on its own. Use `payment_breakdown` for lessons, `total_price` + `booking_fee` + `digital_fee` for packages, and `package_total_price_pence` + `booking_fee_pence` + `digital_fee_pence` + `total_price_pence` for orders.

**Card Status Logic:**

| Value | Color | Condition |
|-------|-------|-----------|
| `signed_off` | Green | Past lesson that has been completed/signed off |
| `needs_sign_off` | Red | Past lesson not yet signed off (`completed_at` is null). **Do not** gate this on `has_reflective_log` — that four-prompt log is leftover and is not part of sign-off. |
| `current` | Orange | The next lesson (today or future) — the one to sign off next. On the lesson day it can be signed off once `has_started` is `true` |
| `upcoming` | Blue | Future lessons beyond the next one |
| `draft` | Grey | Booking (upfront or weekly) awaiting its first payment. Only returned when `include_drafts=true`. Draft lessons never consume the `current` slot — the "next lesson to sign off" is still the next non-draft lesson. |
| `banked` | Grey | Kept in the booking to rebook later (`is_banked: true`, no date). Pupil: *"Your instructor will rebook this lesson. It stays in your booking at the price you paid."* Instructor: show a **Rebook** action. Never offer sign-off. |
| `cancelled` | Grey/Red | Lesson was cancelled (`status: "cancelled"`). Only returned when `include_cancelled=true`. Show a **Cancelled** badge with `cancelled_at` / reason. Never offer sign-off or rebook, and never consumes the `current` slot. |

---

#### `GET /api/v1/students/{student}/lessons/{lesson}`

**Auth required:** Yes (Bearer token — student or instructor)

Returns full detail for a single lesson belonging to a student. The lesson must belong to the student via one of their orders — otherwise a 404 is returned. Access: the pupil, the pupil's current instructor, **or the instructor the lesson belongs to** (so a former instructor can open a lesson they taught before a transfer, e.g. from their diary, to sign it off). The former instructor only gets *that* lesson; the lessons index stays current-instructor only.

**Draft lessons ARE returned by this endpoint** (unlike the index, which requires `include_drafts=true`). Tapping a draft card from the instructor's pupil view therefore resolves. Cancelled lessons still return 404. A draft lesson comes back with `status: "draft"` and `card_status: "draft"`. For `payment_mode: "upfront"`, `payment_status` is `null` (no payment record exists until Stripe Checkout completes — same as the index). For `payment_mode: "weekly"`, `payment_status` is `"due"` (the weekly payment rows are created at booking). Sign-off remains impossible for drafts: `POST .../sign-off` only accepts `pending` lessons and returns 404 for a draft.

**Pupil: lesson notes.** This is the endpoint for the pupil's "tap a past lesson, see the instructor's notes" screen. The notes are `summary` — the same text the instructor writes when signing the lesson off (app sign-off or Drive CRM). When the caller is the pupil (`role: student`):
- `summary` is only returned once the lesson is signed off (`status: "completed"` / `card_status: "signed_off"`); for any other lesson it is `null`. `summary` can also be `null` on a signed-off lesson if the instructor left no notes — show an empty state.
- `summary` is always `null` while it is still the note the importer brought over from the old system (`is_imported: true`): those came from the old diary and are not shared. Show *"This lesson was imported, so there are no notes"*. Notes written here are shown as normal, including when the instructor signs off a lesson on an imported booking (sign-off replaces the imported note and `is_imported` becomes `false`).
- `payout_status` is always `null` and `has_payout` always `false` (instructor payout data is not shared with the pupil).
- The pupil can only open their own lessons: `{student}` must be their own student ID (`profile.id` from `GET /auth/user`), otherwise `403`; a lesson that isn't on one of their bookings returns `404`.

Instructor responses are unchanged.

**URL Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `student` | integer | The student record ID (pupil: their own `profile.id`) |
| `lesson` | integer | The lesson record ID (`id` from `GET /students/{student}/lessons`) |

**Request Body:** None

**Success Response:** `200 OK`
```json
{
  "data": {
    "id": 2,
    "student_lesson_number": 10,
    "order_id": 1,
    "instructor_id": 1,
    "instructor_name": "John Smith",
    "package_name": "10 Hour Package",
    "amount_pence": 3500,
    "payment_breakdown": {
      "total_pence": 4099,
      "lesson_pence": 3500,
      "booking_fee_pence": 200,
      "digital_fee_pence": 399,
      "test_pass_guarantee_pence": 0
    },
    "date": "2026-03-18",
    "start_time": "14:00",
    "end_time": "15:00",
    "status": "completed",
    "has_started": true,
    "completed_at": "2026-03-18T15:05:00.000000Z",
    "summary": "Good progress on parallel parking. Needs more practice with mirrors.",
    "is_imported": false,
    "payment_status": "paid",
    "payment_mode": "upfront",
    "payout_status": "paid",
    "has_payout": true,
    "calendar_date": "2026-03-18",
    "card_status": "signed_off",
    "has_reflective_log": true,
    "reflective_log": {
      "id": 1,
      "what_i_learned": "How to parallel park between two cars",
      "what_went_well": "Managed to park first time in a tight space",
      "what_to_improve": "Need to check mirrors more frequently",
      "additional_notes": null,
      "created_at": "2026-03-18T15:10:00.000000Z"
    },
    "resources": [
      {
        "id": 5,
        "title": "Parallel Parking Guide",
        "description": "Step-by-step guide to parallel parking",
        "resource_type": "file",
        "video_url": null,
        "file_path": "resources/parallel-parking-guide.pdf",
        "file_name": "parallel-parking-guide.pdf",
        "file_size": 245760,
        "mime_type": "application/pdf",
        "thumbnail_url": null,
        "sort_order": 0
      }
    ]
  }
}
```

**Lesson Detail Object Fields:**

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Lesson record ID (internal — used for routing) |
| `student_lesson_number` | integer | Per-student running lesson number (1, 2, 3, …). Increments across all of the student's orders and is the user-facing reference shown in the UI |
| `is_practical_test` | boolean | `true` when this lesson is a **paid driving test** booked by the instructor. Show it as "Driving test" (e.g. a badge on the card). Its date/times are the test appointment. It can't be kept to rebook later. |
| `order_id` | integer | The order this lesson belongs to |
| `instructor_id` | integer | The instructor's record ID |
| `instructor_name` | string\|null | Instructor's full name |
| `package_name` | string\|null | Name of the package the lesson is part of |
| `amount_pence` | integer\|null | Lesson price in pence, **before fees** (e.g., 3500 = £35.00). This is not what the pupil paid — use `payment_breakdown` for that |
| `payment_breakdown` | object | What the pupil pays for this lesson, itemised. See **Payment Breakdown Object** under `GET /students/{student}/lessons` |
| `date` | string\|null | Lesson date (YYYY-MM-DD) |
| `start_time` | string\|null | Start time (HH:MM) |
| `end_time` | string\|null | End time (HH:MM) |
| `status` | string | Lesson status: `pending`, `completed`, or `draft` (upfront booking awaiting payment). **Cancelled lessons return 404, so `cancelled` never appears.** |
| `has_started` | boolean | The lesson's start time (UK) has been reached. `false` for a banked lesson; `true` for a lesson with no date. Same rule the CRM uses to show **Sign Off**: show it when `status === "pending"` && `has_started` && (`payment_status === "paid"` \|\| `can_sign_off_with_alternative_payment`). `card_status` only becomes `needs_sign_off` the day after, so use this for same-day sign-off |
| `completed_at` | string\|null | ISO 8601 timestamp when lesson was completed |
| `summary` | string\|null | Instructor's lesson summary/notes (written at sign-off). **Pupil:** `null` until the lesson is signed off, and always `null` when `is_imported` is `true` |
| `is_imported` | boolean | `summary` is the note the importer brought over from the old system and has not been replaced by a sign-off here. Returned to every caller. `false` when the importer left no note, and for every lesson booked or signed off here. **Pupil:** show *"This lesson was imported, so there are no notes"* instead of the notes |
| `payment_status` | string\|null | Payment status: `paid`, `due`, `refunded`, or null. **Always `null` for `draft` lessons** (no payment record exists until checkout completes) |
| `payment_mode` | string\|null | Package payment mode: `upfront` or `weekly` |
| `alternative_payment_allowed` | boolean\|null | Head Office has turned on alternative payments for the pupil (pays the instructor directly, e.g. cash) **and** this is a weekly or pay-in-full booking. Show a "Pays by alternative method" badge. `null` when there is no lesson |
| `can_confirm_alternative_payment` | boolean\|null | Booking is still awaiting its first payment and the instructor can confirm the pupil is paying by an alternative method → show the action that calls `POST /students/{student}/orders/{order_id}/alternative-payment`. `null` when there is no lesson |
| `can_sign_off_with_alternative_payment` | boolean\|null | Lesson is pending and not paid by card yet, so sign-off is allowed with the instructor's confirmation → show the "I confirm the pupil paid by an alternative method and accept the risks" tick and send `alternative_payment_confirmed: true`. `null` when there is no lesson |
| `paid_by_alternative_method` | boolean\|null | Lesson was recorded as paid by an alternative method (no payout): at sign-off for weekly bookings, or when a pay-in-full booking was confirmed. `null` when there is no lesson |
| `is_provisional` | boolean | **Provisional (clashing) lesson.** A later week of a package booked onto a time that was already taken. Show the *"Potential clash – the DRIVE team will be in touch"* card. Clears when the lesson is moved or cancelled, or when the DRIVE team confirms it |
| `is_banked` | boolean | **Kept to rebook later.** The instructor took the lesson out of the diary but kept it in the booking at the price paid. `date`, `start_time`, `end_time` are `null` and `card_status` is `banked` until the instructor rebooks it. It can't be signed off |
| `booked_by_head_office` | boolean | The booking was made by Head Office (bookings team), not the instructor or the learner |
| `can_cancel` | boolean | Whether the signed-in user may cancel the lesson. `false` for the instructor when `booked_by_head_office` is `true`: show **Reschedule** (with *"This lesson can only be rearranged, to cancel please contact support."*) instead of Cancel. Always `true` for pupils and owners |
| `banked_at` | string\|null | When it was banked (ISO 8601) |
| `banked_expires_at` | string\|null | Rebook-by date (ISO 8601): not rebooked by then, it is cancelled and refunded automatically |
| `provisional_handled_by` | string\|null | Who rearranges a provisional lesson. `instructor` when the pupil's instructor booked the clash: show *"Potential clash – your instructor will be in touch"*. `drive_team` otherwise: keep *"Potential clash – the DRIVE team will be in touch"*. `null` when the lesson is not provisional |
| `payout_status` | string\|null | Instructor payout status: `pending`, `paid`, `failed`, or null. **Pupil:** always `null` |
| `has_payout` | boolean | Whether a payout has been created for this lesson. **Pupil:** always `false` |
| `calendar_date` | string\|null | Calendar date for the lesson slot (YYYY-MM-DD) |
| `card_status` | string | Computed UI card status: `signed_off`, `needs_sign_off`, `current`, `upcoming`, `draft`, `banked`. Draft lessons never consume the `current` slot |
| `has_reflective_log` | boolean | Leftover four-prompt log present and complete. **Do not** gate sign-off on this — use `status` / `card_status` / `summary` |
| `reflective_log` | object\|null | The reflective log data (see below) |
| `resources` | array | List of resources attached to this lesson (see below) |

**Reflective Log Object Fields:**

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Reflective log ID |
| `what_i_learned` | string\|null | What the student learned |
| `what_went_well` | string\|null | What went well during the lesson |
| `what_to_improve` | string\|null | Areas to improve |
| `additional_notes` | string\|null | Any additional notes |
| `created_at` | string\|null | ISO 8601 timestamp when the log was created |

**Lesson Resource Object Fields:**

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Resource ID |
| `title` | string | Resource title |
| `description` | string\|null | Resource description |
| `resource_type` | string | Type: `video_link` or `file` |
| `video_url` | string\|null | Video URL (for video_link type) |
| `file_path` | string\|null | File storage path |
| `file_name` | string\|null | Original file name |
| `file_size` | integer\|null | File size in bytes |
| `mime_type` | string\|null | MIME type of the file |
| `thumbnail_url` | string\|null | Thumbnail URL if available |
| `sort_order` | integer | Admin-defined display position within the resource's library folder |

> **Note:** If the lesson exists but belongs to a different student, a 404 is returned (not 403), preventing information leakage. Lesson `resources` are ordered by library `sort_order` then title.

**Instructor app: "Open lesson" from the diary.** A booked / reserved / draft / completed item from `GET /instructor/calendar/items` carries `lesson_id` and `student_id`. When both are non-null, open the lesson with `GET /students/{student_id}/lessons/{lesson_id}`, sign it off with `POST /students/{student_id}/lessons/{lesson_id}/sign-off`, and read / write the pupil's notes with `GET|POST|PUT|DELETE /students/{student_id}/notes`. Pickup address: `GET /students/{student_id}/pickup-points`. The lesson's own notes are `summary` (written at sign-off). Items with `lesson_id: null` (available / unavailable slots, travel) have no lesson to open, and a `draft` from the pupil's own checkout has `student_id: null`, so it has no lesson to open either. A `draft` the instructor or Head Office booked opens, but its lesson is `status: "draft"`, so never show Sign Off for it. If the pupil has since been transferred to another instructor, the lesson show returns `403`; show "This pupil has moved to another instructor" rather than an error.

---

#### `POST /api/v1/students/{student}/lessons/{lesson}/sign-off`

**Auth required:** Yes (Bearer token — instructor only)

**Who may sign off:** the pupil's current instructor, **or the instructor the lesson belongs to** (`lessons.instructor_id`). The second covers a lesson taught before the pupil was transferred to someone else. The payout always goes to the lesson's instructor. Anyone else gets `403`.

Sign off a lesson as completed. **Same contract and pipeline as admin CRM:** body is `{ "summary": "..." }` only. The four-prompt reflective log is leftover and is **not** required — do not collect it or gate on `has_reflective_log`.

The mobile API runs the existing `LessonSignOffService` (the same code the admin job uses) **in this request**, then returns the lesson. Admin still queues `ProcessLessonSignOffJob`; that job and the payout/onboarding/payment guards are unchanged.

Unpaid weekly lessons, unpaid upfront orders, and instructors who are not Stripe-onboarded return `422` with the service message. A non-pending lesson (draft / already completed) returns `404` from the pending-only lookup — same as before.

**URL Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `student` | integer | The student record ID |
| `lesson` | integer | The lesson record ID |

**Request Body:**
```json
{
  "summary": "Good progress today. Practiced roundabouts and dual carriageway driving.",
  "alternative_payment_confirmed": true
}
```

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| `summary` | string | Yes | Lesson summary / what was covered (max 5000 characters). Used by AI to recommend learning resources — same field as admin Sign Off Lesson. |
| `alternative_payment_confirmed` | boolean | Only when `can_sign_off_with_alternative_payment` is `true` | The instructor confirms the pupil paid them by an alternative method (e.g. cash) and accepts the risks. Ignored for every other lesson. |

**Alternative payment method.** When the lesson has `can_sign_off_with_alternative_payment: true` (Head Office turned on alternative payments for the pupil, weekly booking, lesson not paid by card yet), sign-off **requires** `alternative_payment_confirmed: true`. Then, before the lesson is completed:
1. The lesson's open Stripe invoice (if any) is cancelled so it can't be paid by card. If Stripe says the pupil **has just paid it**, the lesson is signed off as a normal card-paid lesson (payout as usual).
2. Otherwise the lesson is recorded as **paid by an alternative method**: `payment_status: "paid"`, `paid_by_alternative_method: true`, amount = the lesson price (booking and digital fees waived). **No payout** is made and the instructor does not need Stripe set up.

The confirmation (who, when) is written to the pupil's and instructor's activity log. Each lesson stands alone: if the pupil pays the next week's invoice by card, that lesson signs off normally.

**Success Response:** `200 OK`
```json
{
  "message": "Lesson signed off.",
  "data": {
    "id": 2,
    "status": "completed",
    "completed_at": "2026-09-18T15:12:00.000000Z",
    "card_status": "signed_off",
    "summary": "Good progress today. Practiced roundabouts and dual carriageway driving."
  }
}
```

`data` is the same lesson-detail object as `GET /students/{student}/lessons/{lesson}`. If `data.status === "completed"` or `data.card_status === "signed_off"`, apply that payload and clear Needs Sign Off. If a client still receives the old `{ "message": "Lesson sign-off is being processed." }` body, refetch the lesson.

**Error Response (not authorised):** `403 Forbidden`
```json
{
  "message": "This action is unauthorized."
}
```

**Error Response (validation / not ready):** `422 Unprocessable Entity`
```json
{
  "message": "The summary field is required.",
  "errors": {
    "summary": [
      "The summary field is required."
    ]
  }
}
```

**Not started yet:** `422` with `This lesson can't be signed off until it has started (19 Nov 2026 at 14:00).` Sign-off opens at the lesson's **start time** (UK), the same rule as the CRM. It does not wait for the end time, so an instructor can finish a few minutes early and write the notes up with the pupil. Use `has_started` on the lesson to decide whether to show Sign Off. Checked before anything changes (no invoice voided, no payout).

Other 422 messages are the existing pipeline messages (unpaid weekly/upfront, instructor not onboarded for payouts).

**Alternative payment 422s** (`errors.alternative_payment_confirmed`):
- Missing / `false` on a lesson that needs it: `This lesson hasn't been paid by card. To sign it off, confirm the pupil paid you by an alternative method and that you accept the risks.` — show the confirmation and resend with `true`.
- Stripe couldn't cancel the invoice (e.g. a card payment is going through): `We couldn't cancel the pupil's card payment request for this lesson. If they are paying by card right now, wait for it to go through. Otherwise try again in a minute.` Nothing was changed.

> **Important:** The lesson must have `status = "pending"` and belong to the specified student. On this endpoint a `200` means the shared service has already completed the lesson (summary saved, `completed_at` set, payout attempted). AI recommendations still queue from `summary` as they do in admin.

---

#### `POST /api/v1/students/{student}/lessons/{lesson}/resources`

**Auth required:** Yes (Bearer token — instructor only)

Assign learning resources to a lesson. Sends an email notification to the student with the assigned resources.

**URL Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `student` | integer | The student record ID |
| `lesson` | integer | The lesson record ID |

**Request Body:**
```json
{
  "resource_ids": [1, 5, 12]
}
```

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| `resource_ids` | array | Yes | Array of resource IDs (min 1 item) |
| `resource_ids.*` | integer | Yes | Each must be a valid resource ID (exists in `resources` table) |

**Success Response:** `200 OK`
```json
{
  "message": "Resources assigned successfully.",
  "data": [
    {
      "id": 1,
      "title": "Highway Code - Roundabouts",
      "description": "Official Highway Code section on roundabouts",
      "resource_type": "file",
      "video_url": null,
      "file_path": "resources/highway-code-roundabouts.pdf",
      "file_name": "highway-code-roundabouts.pdf",
      "file_size": 102400,
      "mime_type": "application/pdf",
      "thumbnail_url": null,
      "sort_order": 0
    },
    {
      "id": 5,
      "title": "Parallel Parking Guide",
      "description": "Step-by-step guide to parallel parking",
      "resource_type": "video_link",
      "video_url": "https://www.youtube.com/watch?v=example",
      "file_path": null,
      "file_name": null,
      "file_size": null,
      "mime_type": null,
      "thumbnail_url": "https://img.youtube.com/vi/example/hqdefault.jpg",
      "sort_order": 1
    }
  ]
}
```

**Error Response (not instructor):** `403 Forbidden`
```json
{
  "message": "This action is unauthorized."
}
```

**Error Response (validation):** `422 Unprocessable Entity`
```json
{
  "message": "The resource ids field is required.",
  "errors": {
    "resource_ids": [
      "The resource ids field is required."
    ]
  }
}
```

> **Note:** The lesson must belong to the specified student. The instructor must be the student's assigned instructor.

---

#### `GET /api/v1/students/{student}/notes`

**Auth required:** Yes (Bearer token — student or instructor)

Returns all notes for a given student, ordered by most recent first. Access is controlled by a policy:
- **Students** can only view their own notes.
- **Instructors** can only view notes for students assigned to them.

**URL Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `student` | integer | The student record ID |

**Request Body:** None

**Success Response:** `200 OK`
```json
{
  "data": [
    {
      "id": 2,
      "note": "Needs more practice with parallel parking.",
      "created_at": "2026-03-18T14:30:00+00:00",
      "updated_at": "2026-03-18T14:30:00+00:00"
    },
    {
      "id": 1,
      "note": "Good progress on roundabouts today.",
      "created_at": "2026-03-17T10:00:00+00:00",
      "updated_at": "2026-03-17T10:00:00+00:00"
    }
  ]
}
```

**Note Object Fields:**

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Note record ID |
| `note` | string | The note content |
| `created_at` | string | ISO 8601 timestamp when the note was created |
| `updated_at` | string | ISO 8601 timestamp when the note was last updated |

**Error Response (not authorised):** `403 Forbidden`
**Error Response (not found):** `404 Not Found`

---

#### `POST /api/v1/students/{student}/notes`

**Auth required:** Yes (Bearer token — student or instructor)

Creates a new note on a student record. Access is controlled by the same policy as the notes list.

**URL Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `student` | integer | The student record ID |

**Request Body:**
```json
{
  "note": "Great lesson today - nailed the bay parking."
}
```

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| `note` | string | Yes | Note content (max 5000 characters) |

**Success Response:** `201 Created`
```json
{
  "data": {
    "id": 3,
    "note": "Great lesson today - nailed the bay parking.",
    "created_at": "2026-03-18T15:00:00+00:00",
    "updated_at": "2026-03-18T15:00:00+00:00"
  }
}
```

**Error Response (validation):** `422 Unprocessable Entity`
```json
{
  "message": "The note field is required.",
  "errors": {
    "note": [
      "The note field is required."
    ]
  }
}
```

**Error Response (not authorised):** `403 Forbidden`

---

#### `PUT /api/v1/students/{student}/notes/{note}`

**Auth required:** Yes (Bearer token — student or instructor)

Updates an existing note on a student record. The note must belong to the specified student. Access is controlled by the same policy as the notes list:
- **Students** can only update notes on their own record.
- **Instructors** can only update notes on students assigned to them.

**URL Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `student` | integer | The student record ID |
| `note` | integer | The note record ID |

**Request Body:**
```json
{
  "note": "Updated note content with corrections."
}
```

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| `note` | string | Yes | Note content (max 5000 characters) |

**Success Response:** `200 OK`
```json
{
  "data": {
    "id": 3,
    "note": "Updated note content with corrections.",
    "created_at": "2026-03-18T15:00:00+00:00",
    "updated_at": "2026-03-24T09:30:00+00:00"
  }
}
```

**Error Response (validation):** `422 Unprocessable Entity`
```json
{
  "message": "The note field is required.",
  "errors": {
    "note": [
      "The note field is required."
    ]
  }
}
```

**Error Response (not authorised):** `403 Forbidden`
**Error Response (note not found on student):** `404 Not Found`

---

#### `DELETE /api/v1/students/{student}/notes/{note}`

**Auth required:** Yes (Bearer token — student or instructor)

Soft deletes an existing note on a student record. The note must belong to the specified student. Access is controlled by the same policy as the notes list:
- **Students** can only delete notes on their own record.
- **Instructors** can only delete notes on students assigned to them.

**URL Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `student` | integer | The student record ID |
| `note` | integer | The note record ID |

**Request Body:** None

**Success Response:** `204 No Content`

**Error Response (not authorised):** `403 Forbidden`
**Error Response (note not found on student):** `404 Not Found`

---

#### `GET /api/v1/students/{student}/checklist-items`

**Auth required:** Yes (Bearer token — student or instructor)

Returns all checklist items for a given student. If the student has no checklist items yet, default items are automatically seeded on first access. Access is controlled by a policy:
- **Students** can only view their own checklist items.
- **Instructors** can only view checklist items for students assigned to them.

**URL Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `student` | integer | The student record ID |

**Request Body:** None

**Success Response:** `200 OK`
```json
{
  "data": [
    {
      "id": 1,
      "key": "book_theory_test",
      "label": "Book theory test",
      "category": "Theory Test",
      "is_checked": false,
      "date": null,
      "notes": null,
      "sort_order": 1
    },
    {
      "id": 2,
      "key": "sit_theory_test",
      "label": "Sit theory test",
      "category": "Theory Test",
      "is_checked": true,
      "date": "2026-03-10",
      "notes": "Passed first time",
      "sort_order": 2
    }
  ]
}
```

**Checklist Item Object Fields:**

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Checklist item record ID |
| `key` | string | Unique key identifier (e.g., `book_theory_test`) |
| `label` | string | Human-readable label |
| `category` | string | Category grouping (e.g., `Theory Test`, `Practical Test`, `General`) |
| `is_checked` | boolean | Whether the item is checked/completed |
| `date` | string\|null | Associated date (YYYY-MM-DD), e.g., when the item was completed |
| `notes` | string\|null | Additional notes |
| `sort_order` | integer | Display order |

> **Note:** Items are returned ordered by `sort_order` ascending. On first access for a student with no checklist items, default items are automatically seeded.

**Error Response (not authorised):** `403 Forbidden`
**Error Response (not found):** `404 Not Found`

---

#### `PUT /api/v1/students/{student}/checklist-items/{checklistItem}`

**Auth required:** Yes (Bearer token — student or instructor)

Updates a single checklist item for a student. The checklist item must belong to the specified student — otherwise a 404 is returned.

**URL Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `student` | integer | The student record ID |
| `checklistItem` | integer | The checklist item record ID |

**Request Body (all fields optional):**
```json
{
  "is_checked": true,
  "date": "2026-03-18",
  "notes": "Passed first time"
}
```

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| `is_checked` | boolean | No | Whether the item is checked/completed |
| `date` | string\|null | No | Associated date (YYYY-MM-DD format) |
| `notes` | string\|null | No | Additional notes (max 1000 characters) |

> All fields are optional — you can send a partial update with only the fields you want to change.

**Success Response:** `200 OK`
```json
{
  "data": {
    "id": 2,
    "key": "sit_theory_test",
    "label": "Sit theory test",
    "category": "Theory Test",
    "is_checked": true,
    "date": "2026-03-18",
    "notes": "Passed first time",
    "sort_order": 2
  }
}
```

**Error Response (not authorised):** `403 Forbidden`
```json
{
  "message": "This action is unauthorized."
}
```

**Error Response (checklist item not found or not owned by student):** `404 Not Found`
```json
{
  "message": "Not Found"
}
```

**Error Response (validation failed):** `422 Unprocessable Entity`
```json
{
  "message": "The is checked field must be true or false.",
  "errors": {
    "is_checked": [
      "The is checked field must be true or false."
    ]
  }
}
```

> **Note:** If the checklist item exists but belongs to a different student, a 404 is returned (not 403), preventing information leakage.

---

#### `GET /api/v1/students/{student}/pickup-points`

**Auth required:** Yes (Bearer token — student or instructor)

Returns all pickup points for a given student, ordered by default first then alphabetically by label. Access is controlled by a policy:
- **Students** can only view their own pickup points.
- **Instructors** can only view pickup points for students assigned to them.

**URL Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `student` | integer | The student record ID |

**Request Body:** None

**Success Response:** `200 OK`
```json
{
  "data": [
    {
      "id": 1,
      "label": "Home",
      "address": "1 High Street, Middlesbrough",
      "postcode": "TS1 1AA",
      "latitude": "54.57623000",
      "longitude": "-1.23456000",
      "is_default": true,
      "created_at": "2026-03-10T09:00:00+00:00",
      "updated_at": "2026-03-10T09:00:00+00:00"
    },
    {
      "id": 2,
      "label": "School",
      "address": "50 Borough Road, Middlesbrough",
      "postcode": "TS1 2HJ",
      "latitude": "54.57500000",
      "longitude": "-1.23000000",
      "is_default": false,
      "created_at": "2026-03-12T14:30:00+00:00",
      "updated_at": "2026-03-12T14:30:00+00:00"
    }
  ]
}
```

**Pickup Point Object Fields:**

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Pickup point record ID |
| `label` | string | Human-readable label (e.g., "Home", "School") |
| `address` | string\|null | Full address |
| `postcode` | string\|null | UK postcode |
| `latitude` | string\|null | Latitude coordinate (decimal, 8 places) |
| `longitude` | string\|null | Longitude coordinate (decimal, 8 places) |
| `is_default` | boolean | Whether this is the student's default pickup point |
| `created_at` | string\|null | ISO 8601 timestamp |
| `updated_at` | string\|null | ISO 8601 timestamp |

---

#### `POST /api/v1/students/{student}/pickup-points`

**Auth required:** Yes (Bearer token — student or instructor)

Creates a new pickup point for a student. The postcode is geocoded automatically. Access requires `update` permission on the student (same policy as editing the student).

**URL Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `student` | integer | The student record ID |

**Request Body:**

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `label` | string | Yes | Human-readable label (e.g., "Home", "School"). Max 255 chars |
| `address` | string | Yes | Full address. Max 1000 chars |
| `postcode` | string | Yes | Valid UK postcode. Max 10 chars |
| `is_default` | boolean | No | Set as default pickup point (unsets any existing default) |

```json
{
  "label": "Home",
  "address": "1 High Street, Middlesbrough",
  "postcode": "TS1 1AA",
  "is_default": true
}
```

**Success Response:** `201 Created`
```json
{
  "data": {
    "id": 3,
    "label": "Home",
    "address": "1 High Street, Middlesbrough",
    "postcode": "TS1 1AA",
    "latitude": "54.57623000",
    "longitude": "-1.23456000",
    "is_default": true,
    "created_at": "2026-03-25T10:00:00+00:00",
    "updated_at": "2026-03-25T10:00:00+00:00"
  }
}
```

**Validation Errors:** `422 Unprocessable Entity`
```json
{
  "message": "A label for this pickup point is required.",
  "errors": {
    "label": ["A label for this pickup point is required."]
  }
}
```

> **Note:** Pickup points are ordered with the default point first, then alphabetically by label. If no pickup points exist, `data` will be an empty array.

**Error Response (not authorised):** `403 Forbidden`
**Error Response (not found):** `404 Not Found`

---

#### `PUT /api/v1/students/{student}/pickup-points/{pickupPoint}`

**Auth required:** Yes (Bearer token — student or instructor)

Updates an existing pickup point. The postcode is re-geocoded only when it changes (normalised, case- and whitespace-insensitive). If `is_default: true` is provided, any other default pickup point for the same student is unset. Access requires `update` permission on the student (same dual-role policy as Create / Delete / Set Default — students may only edit their own; instructors may only edit pickup points of students assigned to them).

**URL Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `student` | integer | The student record ID |
| `pickupPoint` | integer | The pickup point ID to update |

**Request Body:**

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `label` | string | Yes | Human-readable label (e.g., "Home", "School"). Max 255 chars |
| `address` | string | Yes | Full address. Max 1000 chars |
| `postcode` | string | Yes | Valid UK postcode. Max 10 chars |
| `is_default` | boolean | No | Set as default pickup point (unsets any existing default for this student) |

```json
{
  "label": "Home",
  "address": "1 High Street, Middlesbrough",
  "postcode": "TS1 1AA",
  "is_default": true
}
```

**Success Response:** `200 OK`
```json
{
  "data": {
    "id": 3,
    "label": "Home",
    "address": "1 High Street, Middlesbrough",
    "postcode": "TS1 1AA",
    "latitude": "54.57623000",
    "longitude": "-1.23456000",
    "is_default": true,
    "created_at": "2026-03-25T10:00:00+00:00",
    "updated_at": "2026-04-28T14:00:00+00:00"
  }
}
```

**Validation Errors:** `422 Unprocessable Entity`
```json
{
  "message": "A label for this pickup point is required.",
  "errors": {
    "label": ["A label for this pickup point is required."],
    "postcode": ["Please enter a valid UK postcode."]
  }
}
```

**Error Response (not authorised):** `403 Forbidden`
```json
{
  "message": "This action is unauthorized."
}
```

**Error Response (wrong student):** `404 Not Found`
```json
{
  "message": "Pickup point not found for this student."
}
```

> **Note:** The response shape is identical to `POST /api/v1/students/{student}/pickup-points`. The mobile app uses the same `PickupPoint` type for both flows.

---

#### `DELETE /api/v1/students/{student}/pickup-points/{pickupPoint}`

**Auth required:** Yes (Bearer token — student or instructor)

Deletes a pickup point for a student. Access requires `update` permission on the student.

**URL Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `student` | integer | The student record ID |
| `pickupPoint` | integer | The pickup point ID |

**Success Response:** `200 OK`
```json
{
  "message": "Pickup point deleted successfully."
}
```

**Error Response (not authorised):** `403 Forbidden`
**Error Response (wrong student):** `404 Not Found`
```json
{
  "message": "Pickup point not found for this student."
}
```

---

#### `PATCH /api/v1/students/{student}/pickup-points/{pickupPoint}/default`

**Auth required:** Yes (Bearer token — student or instructor)

Sets a pickup point as the default (primary) for a student. Automatically unsets any other default pickup point for the same student. Access requires `update` permission on the student.

**URL Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `student` | integer | The student record ID |
| `pickupPoint` | integer | The pickup point ID to set as default |

**Success Response:** `200 OK`
```json
{
  "data": {
    "id": 3,
    "label": "Home",
    "address": "1 High Street, Middlesbrough",
    "postcode": "TS1 1AA",
    "latitude": "54.57623000",
    "longitude": "-1.23456000",
    "is_default": true,
    "created_at": "2026-03-25T10:00:00+00:00",
    "updated_at": "2026-03-31T14:00:00+00:00"
  }
}
```

**Error Response (not authorised):** `403 Forbidden`
**Error Response (wrong student):** `404 Not Found`
```json
{
  "message": "Pickup point not found for this student."
}
```

---

#### `POST /api/v1/students/{student}/orders`

**Auth required:** Yes (Bearer token — student or instructor)

> **Gift credit:** a student caller paying in full can send `use_credit` / `expected_credit_pence`; student responses add `payment_required`, and the order adds `credit_applied_pence` / `amount_to_pay_by_card_pence`. Instructor callers can't use credit. See [Using credit when booking](#using-credit-when-booking).

Book lessons — creates an order, calendar items, and lessons.

The **same** `OrderService::bookLessons` / `bookLessonsFromCalendarItem` path is used by the admin diary **Add Booking** sheet and by this endpoint. Do not implement a separate mobile booking flow.

Nothing is confirmed until the first payment is made — the full amount for `upfront`, or the first week (plus the Pass Your Test Guarantee if included) for `weekly`. Until then the order is `pending`, the lessons and diary slots are `draft`, and no confirmation or welcome email is sent. The hold deadline is returned as `payment_hold_expires_at`; when it passes, `orders:release-expired-holds` (every minute) deletes the lessons, frees the slots and cancels the order. Stripe Checkout cannot expire in under 30 minutes, so an open Checkout page does **not** extend the hold: once `payment_hold_expires_at` has passed the slots are freed even if that page is still open. A later payment on the released booking is not re-confirmed; Head Office is emailed to refund it. Cancelling Checkout before the deadline does not release the hold — the learner can try again. Loading the website booking calendar or the CRM diary also releases any holds that have already expired. When the booking is confirmed, the pupil is emailed a Stripe invoice for the Checkout payment, and both the pupil and the instructor are emailed that the lesson was paid.
Nothing is confirmed until the first payment is made — the full amount for `upfront`, or the first week (plus the Pass Your Test Guarantee if included) for `weekly`. Until then the order is `pending`, the lessons and diary slots are `draft`, and no confirmation or welcome email is sent. The hold deadline is returned as `payment_hold_expires_at`; when it passes, `orders:release-expired-holds` (every minute) deletes the lessons, frees the slots, marks the order `expired` and closes the payment link.

How the first payment is taken depends on who is booking (the same for both payment modes):
- **Student (mobile app):** the Stripe Checkout URL is returned in the response as `checkout_url`. The mobile app should load this URL in an in-app browser. The lessons are held for **10 minutes**.
- **Instructor (mobile app or admin diary Add Booking):** a payment link is emailed to the student (or their contact person). No `checkout_url` is returned. The lessons are held until **48 hours before the first lesson**, and never less than 15 minutes.

For `weekly` orders, each later week is invoiced by email and due **48 hours before the lesson**.

**Booking against a specific open diary slot:** send `calendar_item_id` instead of `first_lesson_date` / `start_time` / `end_time`. Date and time are taken from that slot. The slot must belong to the student's instructor and still be empty availability. The first lesson claims that slot (under a row lock); remaining lessons in a multi-lesson package are placed weekly at the same time, reusing matching empty slots where they exist. Any open short-notice offer on a claimed slot is closed.

**Choosing the pupil (instructor):** the pupil picker for this booking must list only active pupils — use `GET /instructor/students?active_only=1` (`data.active`). This endpoint itself does not check `students.status`.

**Private packages:** a student token that sends a `package_id` with `visible_to_pupils: false` receives **404** (same as an unknown or inactive package). An instructor token can still book that package for the pupil. Short-notice offers are unchanged: if an instructor offers a private package, the pupil still sees that offer.

**URL Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `student` | integer | The student record ID |

**Request Body — date/time (existing flow):**
```json
{
  "package_id": 1,
  "payment_mode": "upfront",
  "first_lesson_date": "2026-04-01",
  "start_time": "09:00",
  "end_time": "10:00"
}
```

**Request Body — from a diary slot (Add Booking / short-notice):**
```json
{
  "package_id": 1,
  "payment_mode": "weekly",
  "calendar_item_id": 42
}
```

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| `package_id` | integer | Yes | Package ID to book (must exist in `packages` table and be active) |
| `payment_mode` | string | Yes | One of: `upfront`, `weekly` |
| `calendar_item_id` | integer | No | Open diary slot to use as the first lesson. When set, `first_lesson_date`, `start_time`, and `end_time` are omitted. |
| `first_lesson_date` | string | Yes without `calendar_item_id` | First lesson date (YYYY-MM-DD, `after_or_equal:today` — same-day short-notice bookings are allowed) |
| `start_time` | string | Yes without `calendar_item_id` | Lesson start time (HH:MM format) |
| `end_time` | string | Yes without `calendar_item_id` | Lesson end time (HH:MM format, must be after start_time) |
| `ignore_unscheduled_lessons` | boolean | No | Instructor bookings only. Send `true` after the booker chose **Book a new lesson anyway** on the unscheduled-lessons warning (see the error below). Default `false`. Ignored for student tokens. |

**Success Response (upfront payment — student-initiated):** `201 Created`
```json
{
  "message": "Order created. Open the checkout URL to complete payment.",
  "checkout_url": "https://checkout.stripe.com/c/pay/cs_test_abc123...",
  "data": {
    "id": 1,
    "student_id": 1,
    "instructor_id": 1,
    "package_id": 1,
    "package_name": "10 Hour Package",
    "package_total_price_pence": 35000,
    "package_lesson_price_pence": 3500,
    "package_lessons_count": 10,
    "booking_fee_pence": 1999,
    "digital_fee_pence": 3990,
    "total_price_pence": 40989,
    "payment_mode": "upfront",
    "status": "pending",
    "payment_hold_expires_at": "2026-03-23T10:15:00+00:00",
    "lessons_count": 10,
    "created_at": "2026-03-23T10:00:00.000000Z"
  }
}
```

> The `checkout_url` field is only included when the request is authenticated as a **student**, for both `upfront` and `weekly` orders. If Stripe session creation fails, `checkout_url` will be `null` — the client should treat this as an error and not proceed to the in-app browser.

**Success Response (upfront or weekly — instructor-initiated):** `201 Created`
```json
{
  "message": "Order created. A payment link has been emailed to the student.",
  "data": {
    "id": 1,
    "student_id": 1,
    "instructor_id": 1,
    "package_id": 1,
    "package_name": "10 Hour Package",
    "package_total_price_pence": 35000,
    "package_lesson_price_pence": 3500,
    "package_lessons_count": 10,
    "booking_fee_pence": 1999,
    "digital_fee_pence": 3990,
    "total_price_pence": 40989,
    "payment_mode": "upfront",
    "status": "pending",
    "payment_hold_expires_at": "2026-03-30T07:00:00+00:00",
    "lessons_count": 10,
    "created_at": "2026-03-23T10:00:00.000000Z"
  }
}
```

A student-initiated `weekly` booking returns the same shape as the student-initiated upfront example (`checkout_url` for the first week, `status: "pending"`, `payment_mode: "weekly"`).

**Order Object Fields:**

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Order record ID |
| `student_id` | integer | Student record ID |
| `instructor_id` | integer | Instructor record ID |
| `package_id` | integer | Package record ID |
| `package_name` | string | Name of the booked package |
| `package_total_price_pence` | integer | Base package price in pence (before fees) |
| `package_lesson_price_pence` | integer | Per-lesson price in pence |
| `package_lessons_count` | integer | Number of lessons in the package |
| `booking_fee_pence` | integer | Booking fee in pence (e.g., 1999 = £19.99) |
| `digital_fee_pence` | integer | Total digital fee in pence (£3.99 × lessons) |
| `total_price_pence` | integer | Total charge amount sent to Stripe (package + booking fee + digital fees) |
| `payment_mode` | string | `upfront` or `weekly` |
| `status` | string | Order status: `pending` (awaiting first payment), `active`, `completed`, `cancelled` (cancelled by the instructor/admin) or `expired` (not paid before `payment_hold_expires_at`; lessons deleted and slots released). Treat `expired` as gone: hide it, its lessons no longer exist. |
| `payment_hold_expires_at` | string\|null | ISO 8601 time the unpaid booking is released if the first payment hasn't been made. `null` for legacy/imported orders |
| `lessons_count` | integer\|null | Number of lessons created |
| `created_at` | string\|null | ISO 8601 timestamp |

**Error Response (student has no instructor):** `422 Unprocessable Entity`
```json
{
  "message": "Student must have an assigned instructor before booking."
}
```

**Error Response (validation):** `422 Unprocessable Entity`
```json
{
  "message": "The package id field is required.",
  "errors": {
    "package_id": ["The package id field is required."],
    "payment_mode": ["The payment mode field is required."]
  }
}
```

**Error Response (pupil still has unscheduled lessons):** `422 Unprocessable Entity`

> **Switched off until the app is ready (2026-12-17).** This check only runs when the server setting `UNSCHEDULED_LESSONS_CHECK_IN_APP=true` (`config/lessons.php`). It is off by default, so until it is turned on this endpoint never returns `errors.unscheduled_lessons` and `ignore_unscheduled_lessons` has no effect. Build the app handling below now; Head Office turns the check on once that app release is live. The CRM always warns.

Instructor tokens only (a pupil booking for themselves is never asked). When the pupil still has **unscheduled
lessons** (lessons kept in a booking with no date yet: `is_banked: true`, listed by `GET /instructor/banked-lessons`),
the booking is refused and nothing is held or charged, unless the request has `ignore_unscheduled_lessons: true`. This
check runs only once every other field is valid. The message says how many unscheduled lessons there are and how many
are already paid:

```json
{
  "message": "This pupil has already booked and paid for 2 lessons they have remaining. Would you like to use these instead?",
  "errors": {
    "unscheduled_lessons": ["This pupil has already booked and paid for 2 lessons they have remaining. Would you like to use these instead?"]
  }
}
```

When only some are paid: `This pupil has already booked 3 lessons they have remaining (1 already paid). Would you like to use these instead?`

**App action:** on `errors.unscheduled_lessons`, show the message with two buttons: **Use an unscheduled lesson**
(open the pupil's unscheduled lessons and the existing Rebook flow) and **Book a new lesson anyway** (send the same
request again with `ignore_unscheduled_lessons: true`).

**Error Response (lesson shorter than 2 hours):** `422 Unprocessable Entity`

Every lesson is 2 hours (only driving tests are shorter, and they're booked through the diary, not this endpoint). A
`calendar_item_id` slot shorter than 120 minutes returns the error on `calendar_item_id`. Typed `start_time` /
`end_time` less than 120 minutes apart return it on `end_time`.
```json
{
  "message": "Lessons are 2 hours. This slot is too short — please choose a 2-hour slot.",
  "errors": {
    "calendar_item_id": ["Lessons are 2 hours. This slot is too short — please choose a 2-hour slot."]
  }
}
```

**Error Response (diary slot no longer available):** `422 Unprocessable Entity`
```json
{
  "message": "This diary slot is no longer available.",
  "errors": {
    "calendar_item_id": ["This diary slot is no longer available."]
  }
}
```

The same `calendar_item_id` error is returned when the slot belongs to a different instructor. Concurrent bookings of the same slot are serialised with `lockForUpdate`; the loser receives this 422.

**Error Response (a lesson time is already taken):** `422 Unprocessable Entity`

Only the **first** week is refused. If the first lesson's time overlaps another lesson (held, reserved, booked or completed), a blocked-out period or a practical test on the instructor's diary, the **whole booking is refused** and nothing is held or charged. Back-to-back lessons are allowed; travel blocks don't count as clashes.

**Later weeks that clash are booked anyway (since 2026-10-21).** The lesson gets its own diary item next to whatever is already there (which is never changed) and is flagged **provisional**: `is_provisional: true` on the lesson and calendar item responses. The DRIVE bookings team contacts the pupil to rearrange it. The order response is unchanged, and the booking, payment and hold work exactly as for any other booking.

```json
{
  "message": "This time is no longer available on Tuesday 13 October 2026. Please choose another time.",
  "errors": {
    "first_lesson_date": ["This time is no longer available on Tuesday 13 October 2026. Please choose another time."]
  }
}
```

The error key is `calendar_item_id` when the booking was made from a chosen diary slot, and `first_lesson_date` otherwise. Show the message and ask the learner to pick another time.

> **Mobile App Flow (student booking via mobile app — upfront or weekly):**
> 1. POST to create order as an authenticated student → response includes `checkout_url`
> 2. Open `checkout_url` in an in-app browser so the student can complete Stripe Checkout (full amount, or the first week)
> 3. After payment, Stripe redirects to `/orders/{order}/payment-link/success`, which confirms payment server-side (the `checkout.session.completed` webhook does the same)
> 4. On success, the order becomes `active`, the slots are confirmed and a confirmation email is sent
> 5. If not paid within 10 minutes, the booking is released
>
> **Mobile App Flow (instructor booking on behalf of a student — upfront or weekly):**
> 1. POST to create order as an authenticated instructor → no `checkout_url` returned
> 2. A payment link to `/orders/{order}/payment-link/pay` (signed URL) is emailed to the student. Each click opens a Stripe Checkout session
> 3. The student completes Stripe Checkout before the hold (48 hours before the first lesson) runs out
> 4. On success, the order becomes `active` and a confirmation email is sent. After the hold, the link shows a "no longer available" page
>
> **Weekly payments after the first week:**
> 1. On confirmation, the paid week's slot becomes `booked` and the rest `reserved`
> 2. Each subsequent invoice + payment-link email is sent **when the previous lesson is signed off**, for the next earliest unpaid lesson, due **48 hours before that lesson**
> 3. Stripe webhooks (`invoice.paid`) automatically mark lesson payments as paid
>
> Whenever the payment-reminder email is sent, an **additive push notification** is also queued for the student's user — but only when an Expo push token is registered on that user. If the student does not own the account (parent/contact booked on their behalf) or has not registered a push token, the email still goes out and no push is queued. Push delivery is processed by the every-minute `push:send-queued` cron and uses payload `{ type: "lesson_payment", lesson_payment_id, lesson_id, hosted_invoice_url }`.
>
> The legacy `lessons:send-invoices` command remains as a manual fallback to sweep any LessonPayments that slipped through (e.g. if a Stripe call failed during the event-driven send) but is no longer scheduled.

---

#### `POST /api/v1/students/{student}/orders/{order}/resend-payment-link`

**Auth required:** Yes (Bearer token — instructor or the student themselves; same student policy as the other student-management routes)

Re-sends the payment-link email for an order that is still awaiting its first payment (upfront or weekly order with `status: "pending"` whose hold has not run out). Use this when the student lost or never received the original payment-link email sent at booking time.

Behaviour:
- The email links to the signed `/orders/{order}/payment-link/pay` page, which reuses the order's open Stripe Checkout session or creates a fresh one on click. Earlier emailed links keep working until the hold runs out.
- **The hold is not extended** — `payment_hold_expires_at` is unchanged.
- The email goes to the **booker**: the student's own email when they own their account, otherwise the contact (parent/guardian) email — same recipient logic as the original booking email.
- An **additive push notification** is queued for the student's user when the student owns their account and has a registered Expo push token (mirrors the weekly payment-reminder behaviour). Payload: `{ type: "payment_link_resent", order_id, checkout_url }`. No token / contact-owned account → email only, no push, still 200.
- **Rate limited per order: one send every 3 minutes.** A second tap inside the cooldown returns `429` and sends nothing.

**URL Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `student` | integer | The student record ID |
| `order` | integer | The order record ID (must belong to the student) |

**Request Body:** None

**Success Response:** `200 OK`
```json
{
  "message": "Payment link re-sent to parent@example.com"
}
```

The recipient email is embedded in `message` so the app can surface it in a toast.

**Error Responses:**

`404 Not Found` — the order does not exist **or belongs to a different student** (mirrors the lesson-show no-information-leak convention: never a 403 revealing the order exists).

`422 Unprocessable Entity` — the order is not awaiting its first payment:
```json
{
  "message": "This order has already been paid.",
  "errors": {
    "order": ["This order has already been paid."]
  }
}
```

| Condition | Message |
|-----------|---------|
| Imported order | `Payment links do not apply to imported orders.` |
| Upfront order `active` / `completed` | `This order has already been paid.` |
| Weekly order `active` / `completed` | `This booking is already confirmed. Weekly lesson invoices are sent separately.` |
| Order `cancelled` | `This order has been cancelled.` |
| Order `expired` (released unpaid booking) | `The time to pay for this booking ran out and the lessons were released.` |
| Hold has run out (release pending) | `The time to pay for this booking has passed, so the lessons are being released. Please book again.` |
| Hold has run out, pupil has alternative payments on (booking is **not** released) | `The time to pay by card has passed. If the pupil is paying another way, confirm the alternative payment.` — offer `POST /students/{student}/orders/{order}/alternative-payment` |
| Package no longer available | `The package for this order is no longer available, so a payment link cannot be generated.` |
| No email on file for the booker | `No email address is on file for this student, so the payment link could not be sent.` |

`429 Too Many Requests` — cooldown active (one send per order per 3 minutes):
```json
{
  "message": "A payment link was sent moments ago. Please wait a few minutes before re-sending."
}
```

---

#### `POST /api/v1/students/{student}/orders/{order}/alternative-payment`

**Auth required:** Yes (Bearer token — the pupil's instructor only)

Confirm a booking that is still **awaiting its first payment** as paid by an **alternative method** (the pupil pays the instructor directly, e.g. cash). Only works when Head Office has turned on alternative payments for the pupil (`alternative_payment_allowed`), only for **weekly** (pay-as-you-go) and **pay-in-full** (`payment_mode: "upfront"`) bookings, and only for bookings made by the instructor or Head Office (not ones the pupil made and is paying for in the app). Use `can_confirm_alternative_payment` on the lesson / calendar item to decide whether to show the action.

What it does, in order:
1. Closes the booking's Stripe payment page so the pupil can no longer pay it by card. If Stripe reports it has just been paid, the booking is confirmed as a normal card booking and this returns `422` (refetch).
2. Confirms the booking exactly as a first card payment would: order `active`, every lesson `pending` (so they can be signed off), diary items `reserved` (shown with the pupil's name).
3. **Weekly:** marks the **first lesson's** payment as confirmed, so the pupil is never invoiced or sent payment reminders for it. **Pay in full:** records **every lesson** as paid by an alternative method (see below).

**Weekly:** nothing is marked paid here — the first lesson is recorded as paid by an alternative method when it is signed off (with `alternative_payment_confirmed: true`).

**Pay in full:** the pupil has paid the instructor for the whole block, so every lesson comes back `payment_status: "paid"`, `paid_by_alternative_method: true`, amount = the lesson price (booking and digital fees waived, no Pass Your Test Guarantee). Lessons are then signed off normally (no `alternative_payment_confirmed` needed, `can_sign_off_with_alternative_payment` stays `false`) and **no payout** is made. Only confirm once the instructor has the full amount. In the app, word the confirmation for pay in full (e.g. "I confirm the pupil has paid in full by an alternative method") and don't say later lessons will be invoiced.

No confirmation email is sent to the pupil. The confirmation (who, when) is written to the pupil's and instructor's activity log.

Bookings of pupils with alternative payments on are **never released automatically** while awaiting payment (except bookings the pupil made themselves), so this can be done any time up to the lesson, including on the day.

**URL Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `student` | integer | The student record ID |
| `order` | integer | The order ID (`order_id` on the lesson or calendar item) |

**Request Body:**
```json
{
  "accept_risks": true
}
```

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| `accept_risks` | boolean | Yes | Must be `true`. The instructor confirms the pupil will pay them directly and accepts that they are not paid through Drive for these lessons and that late cancellations / no-shows aren't covered. |

**Success Response:** `200 OK`
```json
{
  "message": "Booking confirmed. The pupil is paying you by an alternative method.",
  "data": {
    "id": 812,
    "payment_mode": "weekly",
    "status": "active"
  }
}
```

`data` is the standard order object. Refetch the pupil's lessons / diary afterwards: the lessons are now `pending`.

**Error Responses:**

`403 Forbidden` — not the pupil's instructor.

`404 Not Found` — the order doesn't belong to this pupil.

`422 Unprocessable Entity` — `accept_risks` missing/false:
```json
{
  "message": "Please confirm you accept the risks of an alternative payment.",
  "errors": { "accept_risks": ["Please confirm you accept the risks of an alternative payment."] }
}
```

`422` — can't be confirmed (`errors.order`), one of:
- `Alternative payments are not turned on for this pupil. Ask Head Office.`
- `Only pay-as-you-go or pay-in-full bookings can be paid by an alternative method.`
- `This booking is no longer waiting for payment.`
- `The pupil booked this themselves, so it must be paid by card.`
- `The pupil has just paid for this booking by card, so it is already confirmed.`
- `We couldn't close the card payment page for this booking. Please try again in a minute.`

---

#### `GET /api/v1/orders/{order}/checkout/verify`

**Auth required:** Yes (Bearer token — student or instructor)

Verify a Stripe Checkout payment and activate the order. Call this after the user completes payment in the Stripe Checkout flow. Works for both `upfront` and `weekly` (first week) orders. The booking is confirmed **once**, whichever of this call, the payment-link success page or the Stripe webhook arrives first, and only that first confirmation sends the confirmation email. Calling it again (or after the webhook) returns `verified: true` without sending anything. If the booking was released before the payment landed, it returns `verified: false` with a "time to pay ran out" message and Head Office is alerted to refund it.

**URL Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `order` | integer | The order record ID |

**Query Parameters:**

| Parameter | Type | Required | Notes |
|-----------|------|----------|-------|
| `session_id` | string | Yes | The Stripe Checkout session ID (returned by Stripe after payment) |

**Example Request:**
```
GET /api/v1/orders/1/checkout/verify?session_id=cs_test_abc123...
```

**Success Response (payment verified):** `200 OK`
```json
{
  "verified": true,
  "message": "Payment verified and order activated.",
  "data": {
    "id": 1,
    "student_id": 1,
    "instructor_id": 1,
    "package_id": 1,
    "package_name": "10 Hour Package",
    "package_total_price_pence": 35000,
    "package_lesson_price_pence": 3500,
    "package_lessons_count": 10,
    "payment_mode": "upfront",
    "status": "active",
    "lessons_count": 10,
    "created_at": "2026-03-23T10:00:00.000000Z"
  }
}
```

**Error Response (payment not completed):** `422 Unprocessable Entity`
```json
{
  "verified": false,
  "message": "Payment not completed.",
  "data": {
    "id": 1,
    "status": "pending"
  }
}
```

**Error Response (booking expired before payment):** `422 Unprocessable Entity`. The hold ran out, the lessons were deleted and the slots released. Any payment taken is refunded by Head Office. Send the learner back to book again.
```json
{
  "verified": false,
  "message": "The time to pay for this booking ran out and the lessons were released. Any payment taken will be refunded.",
  "data": {
    "id": 1,
    "status": "expired"
  }
}
```

**Error Response (missing session_id):** `422 Unprocessable Entity`
```json
{
  "message": "Session ID is required."
}
```

---

### Resources

---

#### `GET /api/v1/resources`

**Auth required:** Yes (Bearer token)

Returns published learning resources, optionally filtered by audience. Resources can be videos or files (PDFs, documents, images, etc.). Use this endpoint to power either a student-only or instructor-only resource library in the mobile app.

**Query Parameters:**

| Param | Type | Required | Description |
|-------|------|----------|-------------|
| `audience` | string | No | `student` → only student resources. `instructor` → only instructor resources. Omit to return both. |

**Request Body:** None

**Success Response:** `200 OK`
```json
{
  "data": [
    {
      "id": 1,
      "title": "Highway Code - Roundabouts",
      "description": "Official Highway Code section on roundabouts",
      "tags": ["roundabouts", "junctions", "highway code"],
      "audience": "student",
      "resource_type": "file",
      "video_url": null,
      "file_path": "resources/highway-code-roundabouts.pdf",
      "file_name": "highway-code-roundabouts.pdf",
      "file_size": 102400,
      "mime_type": "application/pdf",
      "thumbnail_url": null,
      "sort_order": 0
    },
    {
      "id": 2,
      "title": "Instructor Training — Managing Nervous Pupils",
      "description": "Coaching techniques for first-time drivers",
      "tags": ["coaching", "soft skills"],
      "audience": "instructor",
      "resource_type": "video_link",
      "video_url": "https://www.youtube.com/watch?v=example",
      "file_path": null,
      "file_name": null,
      "file_size": null,
      "mime_type": null,
      "thumbnail_url": "https://img.youtube.com/vi/example/hqdefault.jpg",
      "sort_order": 0
    }
  ]
}
```

**Resource Object Fields:**

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Resource ID |
| `title` | string | Resource title |
| `description` | string\|null | Resource description |
| `tags` | array | Array of tag strings for categorisation |
| `audience` | string | `student` or `instructor` — who this resource is intended for |
| `resource_type` | string | Type: `video_link` or `file` |
| `video_url` | string\|null | Video URL (for `video_link` type) |
| `file_path` | string\|null | File storage path (for `file` type) |
| `file_name` | string\|null | Original file name |
| `file_size` | integer\|null | File size in bytes |
| `mime_type` | string\|null | MIME type (e.g., `application/pdf`, `image/png`) |
| `thumbnail_url` | string\|null | Thumbnail URL if available |
| `sort_order` | integer | Admin-defined display position within the parent folder |

**Validation Errors:** `422 Unprocessable Entity`
- `audience` must be `student` or `instructor` if provided.

> **Notes:**
> - Only published resources are returned.
> - The list is ordered by `resource_folder_id`, then `sort_order`, then `title`. Prefer the folder-tree endpoints when rendering a library — they keep siblings in the admin-defined order.
> - The instructor mobile app should call `GET /api/v1/resources?audience=instructor`; the student app can either call this with `?audience=student` or use the richer `/api/v1/student/resources` tree view.
> - All `/api/v1/student/...` resource endpoints (`/student/resources`, `/student/resources/{resource}`, `/student/resource-summary`) are hard-filtered server-side to `audience = 'student'`. Instructor resources never appear in the student app, even if dropped into a shared folder. No client-side filtering needed.
> - When `audience` is supplied, resources whose **parent folder** is not visible to that audience are also omitted (`visibility` of `instructor` hidden from `audience=student`, and `visibility` of `student` hidden from `audience=instructor`). Omit `audience` to return every published resource regardless of folder visibility.

---

#### `GET /api/v1/instructor/resources`

**Auth required:** Yes (Bearer token — instructor)

Returns the resource library as a nested folder tree (folders → child folders → resources), mirroring `GET /api/v1/student/resources` **but not scoped to `audience = 'student'`**. By default both student and instructor resources are returned so the instructor app's audience pills keep working client-side, alongside the folder/sub-folder category filter. Pass the optional `audience` param to narrow server-side.

Differences from `/student/resources`:
- **Not audience-filtered by default** — returns both audiences.
- Every resource keeps its `audience` field (a shared folder can mix student/instructor resources and the app can still filter correctly).
- **No `my_resources` array** and **no `is_watched` / `is_suggested` flags** (those are student-scoped concepts).
- Each resource carries the full field set (`video_url`, `file_path`, `file_name`, `file_size`, `mime_type`, etc.) — same shape as `GET /api/v1/resources`.

**Query Parameters:**

| Param | Type | Required | Description |
|-------|------|----------|-------------|
| `audience` | string | No | `student` → only student resources. `instructor` → only instructor resources. Omit to return both. |

**Request Body:** None

**Success Response:** `200 OK`
```json
{
  "data": {
    "folders": [
      {
        "id": 1,
        "name": "Learn to Drive",
        "slug": "learn-to-drive",
        "sort_order": 0,
        "visibility": "both",
        "children": [
          {
            "id": 3,
            "name": "Moving Off & Stopping",
            "slug": "moving-off-stopping",
            "sort_order": 0,
            "visibility": "both",
            "resources": [
              {
                "id": 2,
                "title": "Moving Off & Stopping - Introduction",
                "description": "In this video, we introduce the topic.",
                "tags": ["moving off", "stopping"],
                "audience": "student",
                "resource_type": "video_link",
                "video_url": "https://www.youtube.com/watch?v=example",
                "file_path": null,
                "file_name": null,
                "file_size": null,
                "mime_type": null,
                "thumbnail_url": null,
                "sort_order": 0
              }
            ],
            "children": []
          }
        ],
        "resources": []
      }
    ]
  }
}
```

**Folder Object Fields:**

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Folder ID |
| `name` | string | Folder name |
| `slug` | string | URL-friendly slug |
| `sort_order` | integer | Admin-defined display position among sibling folders |
| `children` | array | Nested child folders (same shape). `[]` when none. Ordered by `sort_order` then name. |
| `resources` | array | Published resources directly in this folder. `[]` when none. Ordered by `sort_order` then title. |
| `visibility` | string | `student`, `instructor`, or `both`. This endpoint only returns `instructor` and `both`. |
| `children` | array | Nested child folders (same shape). `[]` when none. |
| `resources` | array | Published resources directly in this folder. `[]` when none. |

**Resource Object Fields (within folders):** same as `GET /api/v1/resources` — `id`, `title`, `description`, `tags`, `audience`, `resource_type`, `video_url`, `file_path`, `file_name`, `file_size`, `mime_type`, `thumbnail_url`, `sort_order`.

**Validation Errors:** `422 Unprocessable Entity`
- `audience` must be `student` or `instructor` if provided.

> **Notes:**
> - Only published resources are returned.
> - **Folder visibility:** Admin sets `visibility` on each folder (`student` | `instructor` | `both`, default `both`). This endpoint is hard-filtered to folders visible to instructors (`instructor` or `both`). Pupil-only folders are omitted. `visibility` is still present on every returned folder so the app can hide folders client-side if needed.
> - **Empty folders are pruned**: child folders with no resources (after the optional audience filter) are dropped, and top-level folders left with neither their own resources nor any non-empty children are omitted — so the app never renders empty category pills.
> - `folders`, `children`, and `resources` are in admin-defined order (`sort_order` then name/title). Render in array order — do not re-sort by title. Until a folder is reordered in Drive CRM, existing rows may all have `sort_order = 0`.
> - `video_url` / `file_path` are included here, but use `GET /api/v1/resources/{resource}` to get a freshly signed S3 URL when opening a file resource.

---

#### `GET /api/v1/resources/{resource}`

**Auth required:** Yes (Bearer token — any authenticated user)

Returns a single published resource with its full details including the actual content URL. For `video_link` resources, this is the YouTube/Vimeo URL. For `file` resources, this is a time-limited signed S3 URL (valid for 30 minutes).

Unlike `GET /api/v1/student/resources/{resource}`, this endpoint is **not student-scoped** — no `is_watched` / `is_suggested` flags are returned, and instructors can call it. Use this from the instructor mobile app (or whenever the caller is not a student).

**URL Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `resource` | integer | Resource ID |

**Request Body:** None

**Success Response:** `200 OK`

**Video link example:**
```json
{
  "data": {
    "id": 2,
    "title": "Instructor Training — Managing Nervous Pupils",
    "description": "Coaching techniques for first-time drivers.",
    "tags": ["coaching", "soft skills"],
    "audience": "instructor",
    "resource_type": "video_link",
    "video_url": "https://www.youtube.com/watch?v=example",
    "file_url": null,
    "file_name": null,
    "thumbnail_url": null,
    "sort_order": 0
  }
}
```

**File example:**
```json
{
  "data": {
    "id": 10,
    "title": "Highway Code — Roundabouts",
    "description": "Official Highway Code section on roundabouts.",
    "tags": ["roundabouts", "junctions"],
    "audience": "student",
    "resource_type": "file",
    "video_url": null,
    "file_url": "https://drivecrm.s3.eu-west-2.amazonaws.com/resources/highway-code-roundabouts.pdf?X-Amz-Expires=1800&...",
    "file_name": "highway-code-roundabouts.pdf",
    "thumbnail_url": null,
    "sort_order": 1
  }
}
```

**Resource Detail Fields:**

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Resource ID |
| `title` | string | Resource title |
| `description` | string\|null | Full description |
| `tags` | array\|null | Tag strings |
| `audience` | string | `student` or `instructor` |
| `resource_type` | string | `video_link` or `file` |
| `video_url` | string\|null | YouTube/Vimeo URL (video_link resources only) |
| `file_url` | string\|null | Signed S3 URL, valid 30 minutes (file resources only) |
| `file_name` | string\|null | Original file name (file resources only) |
| `thumbnail_url` | string\|null | Thumbnail image URL |
| `sort_order` | integer | Admin-defined display position within the parent folder |

**Error Response — resource not found or unpublished:** `404 Not Found`
```json
{
  "message": "No query results for model [App\\Models\\Resource] 999."
}
```

---

### Messages

---

#### `GET /api/v1/messages/conversations`

**Auth required:** Yes (Bearer token — instructor or student)

Returns all conversations for the authenticated user, grouped by the other participant. Each conversation includes the latest message preview and the number of unread messages the authenticated user has in that conversation. Ordered by most recent message first.

**Request Body:** None

**Success Response:** `200 OK`
```json
{
  "data": [
    {
      "user": {
        "id": 5,
        "name": "Jane Doe"
      },
      "student_id": 3,
      "chat_type": "student",
      "latest_message": {
        "id": 42,
        "message": "See you at 9am tomorrow!",
        "is_own": true,
        "is_read": false,
        "created_at": "2026-03-22T18:30:00+00:00"
      },
      "unread_count": 0
    },
    {
      "user": {
        "id": 8,
        "name": "Tom Brown"
      },
      "student_id": 5,
      "chat_type": "student",
      "latest_message": {
        "id": 38,
        "message": "Thanks for the feedback on today's lesson.",
        "is_own": false,
        "is_read": false,
        "created_at": "2026-03-21T15:00:00+00:00"
      },
      "unread_count": 3
    }
  ]
}
```

**Conversation Object Fields:**

| Field | Type | Description |
|-------|------|-------------|
| `user.id` | integer | The other participant's **user ID** (users table — not a student ID) |
| `user.name` | string | The other participant's name |
| `student_id` | integer\|null | When the authenticated user is an **instructor** and this participant is one of **their** students: that student's ID (students table — matches `GET /api/v1/instructor/students`). `null` otherwise (admin/owner participants, students of other instructors, or when the authenticated user is a student). |
| `chat_type` | string | Which kind of chat this row is: `"support"` (the other participant is an admin/owner — the shared support thread; messages with every admin are collapsed into one row whose `user` is the admin who sent/received the latest message), `"student"` (a pupil) or `"instructor"` (seen by a student). Pass it as `type` when opening/marking the thread: `support` → `{user}` = `user.id`; `student` → `{user}` = `student_id`; `instructor` → `{user}` = `user.id`. |
| `latest_message.id` | integer | Message ID |
| `latest_message.message` | string | Message content |
| `latest_message.is_own` | boolean | Whether the authenticated user sent this message |
| `latest_message.is_read` | boolean | Whether the recipient has read this message. When `is_own` is `true` this is your read receipt; when `false` it reflects whether *you* have read it. |
| `latest_message.created_at` | string | ISO 8601 timestamp |
| `unread_count` | integer | Number of messages from this participant the authenticated user has **not** read yet |

> **Note:** Conversations are automatically scoped to the authenticated user.

---

#### `GET /api/v1/messages/conversations/instructor`

**Auth required:** Yes (Bearer token — **student only**)

Convenience endpoint for students. Returns paginated messages between the authenticated student and their assigned instructor. The instructor is resolved automatically from the student's `instructor_id` — no ID parameter needed.

Messages are ordered newest first for pagination (30 per page).

**Request Body:** None

**Success Response:** `200 OK`
```json
{
  "data": [
    {
      "id": 42,
      "sender_id": 1,
      "sender_name": "John Smith",
      "recipient_id": 5,
      "message": "See you at 9am tomorrow!",
      "is_own": false,
      "is_read": false,
      "read_at": null,
      "created_at": "2026-03-22T18:30:00+00:00"
    },
    {
      "id": 41,
      "sender_id": 5,
      "sender_name": "Jane Doe",
      "recipient_id": 1,
      "message": "What time is my lesson tomorrow?",
      "is_own": true,
      "is_read": true,
      "read_at": "2026-03-22T18:28:00+00:00",
      "created_at": "2026-03-22T18:25:00+00:00"
    }
  ]
}
```

**Message Object Fields:**

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Message ID |
| `sender_id` | integer | Sender's user ID |
| `sender_name` | string\|null | Sender's name |
| `recipient_id` | integer | Recipient's user ID |
| `message` | string | Message content |
| `type` | string | Message kind: `direct` (normal DM), `broadcast`, `lesson_on_way`, `lesson_arrived` (lesson status updates sent by the "On my way" / "I've arrived" buttons). Render status types as system-style bubbles if desired. |
| `meta` | object\|null | Type-specific context — lesson status messages carry `{"lesson_id": 123}` for deep-linking; `null` for normal DMs |
| `is_own` | boolean | Whether the authenticated user sent this message |
| `is_read` | boolean | Whether the **recipient** has read the message. On your own messages (`is_own: true`) this is your read receipt. |
| `read_at` | string\|null | ISO 8601 timestamp of when the recipient read the message, or `null` if unread |
| `created_at` | string | ISO 8601 timestamp |

> **Note:** Messages are returned newest first. The mobile app should reverse the order for chronological display in the chat UI.

**Error Response (no instructor assigned):** `404 Not Found`
```json
{
  "message": "No instructor assigned."
}
```

**Error Response (not authorised):** `403 Forbidden`
```json
{
  "message": "This action is unauthorized."
}
```

---

#### `GET /api/v1/messages/conversations/{user}`

**Auth required:** Yes (Bearer token — instructor or student)

Returns paginated messages between the authenticated user and the specified user. Messages are ordered newest first for pagination (30 per page). Authorization requires an instructor-student relationship between the two users.

> **Support thread (admin/owner):** when `{user}` is an owner (e.g. the app's support user id `1`), the thread includes messages exchanged with **every** owner, so replies from any admin appear here. Each message's `sender_id` / `sender_name` is the admin who actually wrote it; `is_own` is unaffected.

> **Tip for students:** Prefer `GET /api/v1/messages/conversations/instructor` — it resolves the instructor automatically so you don't need to know their user ID.

**URL Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `user` | integer | **Instructors:** the pupil's **student ID** (students table — `student_id` on conversation / unread-count objects, `id` from `GET /instructor/students`). **Students:** the other participant's **user ID**. Admin/owner (support) is matched by user ID. |

**Query Parameters:**

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `type` | string | No (recommended) | `student`, `support` or `instructor` (same values as `chat_type`) — which kind of ID `{user}` is. Student IDs and user IDs share a number range (an admin's user ID can equal a pupil's student ID), so the app should always send it. |

**ID resolution:**

| `type` | `{user}` means | Not found |
|--------|----------------|-----------|
| `support` | An admin/owner **user ID** (e.g. support user `1`). Returns the shared support thread. Any role. | `404` "Support user not found." if that user isn't an owner |
| `student` | **Instructors only:** one of the instructor's **own** students, by **student ID** | `404` "Student not found." (also for student-authenticated callers) |
| `instructor` | **Students:** their instructor's **user ID** | `404` "Instructor not found." if that user isn't an instructor; `403` if it isn't the pupil's own instructor |
| omitted (legacy builds) | Instructors: own student by student ID first, then owner by user ID, then any student ID. Students: owner by user ID, else user ID. | `404` / `403` as before |

Invalid `type` → `422` (`errors.type`: "The chat type must be student, support or instructor."). Unknown query params are ignored, not rejected. The same `type` param and rules apply to `POST /conversations/{user}/read`, and as `recipient_type` on `POST /messages`.

**Request Body:** None

**Success Response:** `200 OK`
```json
{
  "data": [
    {
      "id": 42,
      "sender_id": 1,
      "sender_name": "John Smith",
      "recipient_id": 5,
      "message": "See you at 9am tomorrow!",
      "is_own": true,
      "is_read": false,
      "read_at": null,
      "created_at": "2026-03-22T18:30:00+00:00"
    },
    {
      "id": 41,
      "sender_id": 5,
      "sender_name": "Jane Doe",
      "recipient_id": 1,
      "message": "What time is my lesson tomorrow?",
      "is_own": false,
      "is_read": true,
      "read_at": "2026-03-22T18:28:00+00:00",
      "created_at": "2026-03-22T18:25:00+00:00"
    }
  ]
}
```

**Message Object Fields:**

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Message ID |
| `sender_id` | integer | Sender's user ID |
| `sender_name` | string\|null | Sender's name |
| `recipient_id` | integer | Recipient's user ID |
| `message` | string | Message content |
| `type` | string | Message kind: `direct` (normal DM), `broadcast`, `lesson_on_way`, `lesson_arrived` (lesson status updates sent by the "On my way" / "I've arrived" buttons). Render status types as system-style bubbles if desired. |
| `meta` | object\|null | Type-specific context — lesson status messages carry `{"lesson_id": 123}` for deep-linking; `null` for normal DMs |
| `is_own` | boolean | Whether the authenticated user sent this message |
| `is_read` | boolean | Whether the **recipient** has read the message. On your own messages (`is_own: true`) this is your read receipt. |
| `read_at` | string\|null | ISO 8601 timestamp of when the recipient read the message, or `null` if unread |
| `created_at` | string | ISO 8601 timestamp |

> **Note:** Messages are returned newest first. The mobile app should reverse the order for chronological display in the chat UI.

**Error Response (not authorised):** `403 Forbidden`
```json
{
  "message": "This action is unauthorized."
}
```

---

#### `POST /api/v1/messages`

**Auth required:** Yes (Bearer token — instructor or student)

Send a new message to another user. Authorization ensures only instructor-student pairs can message each other.

- **Instructors** must provide `recipient_id` (the student ID from the students table, or the support user ID with `recipient_type: "support"`).
- **Students** may omit `recipient_id` — the backend automatically resolves their assigned instructor.
- Send `recipient_type` (`student` | `support`) so the ID can't be misread — same rules as `type` on `GET /messages/conversations/{user}`.

**Request Body (instructor):**
```json
{
  "recipient_id": 5,
  "recipient_type": "student",
  "message": "Great lesson today! Keep up the good work."
}
```

**Request Body (student — recipient_id optional):**
```json
{
  "message": "What time is my lesson tomorrow?"
}
```

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| `recipient_id` | integer | Instructors: Yes. Students: only with `recipient_type` | For instructors: the student ID from the students table (or the support user ID with `recipient_type: "support"`). For students: omit to auto-resolve instructor, or pass the instructor's / support user's user ID. |
| `recipient_type` | string | No (recommended) | `student`, `support` or `instructor`. `student` → `recipient_id` must be one of the instructor's own students (else `404`); `support` → `recipient_id` must be an admin/owner user ID (else `404`); `instructor` → `recipient_id` must be the pupil's own instructor's user ID (`404` / `403`). Omitted keeps legacy resolution. Invalid → `422`. |
| `message` | string | Yes | Message content (max 5000 characters) |

**Success Response:** `201 Created`
```json
{
  "data": {
    "id": 43,
    "sender_id": 1,
    "sender_name": "John Smith",
    "recipient_id": 5,
    "message": "Great lesson today! Keep up the good work.",
    "type": "direct",
    "meta": null,
    "is_own": true,
    "is_read": false,
    "read_at": null,
    "created_at": "2026-03-22T19:00:00+00:00"
  }
}
```

> **Note:** Every message row created in the system fires a single notification pipeline (`MessageObserver`): recipient email, push notification (when they have a registered Expo push token), and activity logging. Message objects everywhere include `type` (`direct`, `broadcast`, `lesson_on_way`, `lesson_arrived`) and `meta` (e.g. `{"lesson_id": 123}` on lesson status messages) — conversation threads therefore now also contain the "On my way" / "I've arrived" status messages.

**Error Response (no instructor assigned — student without recipient_id):** `404 Not Found`
```json
{
  "message": "No instructor assigned."
}
```

**Error Response (no instructor-student relationship):** `403 Forbidden`
```json
{
  "message": "This action is unauthorized."
}
```

**Error Response (validation):** `422 Unprocessable Entity`
```json
{
  "message": "A recipient is required.",
  "errors": {
    "recipient_id": ["A recipient is required."],
    "message": ["A message is required."]
  }
}
```

**Custom Validation Messages:**
- `recipient_id.required`: "A recipient is required." (instructors only)
- `recipient_id.exists`: "The selected recipient does not exist."
- `message.required`: "A message is required."
- `message.max`: "The message must not exceed 5000 characters."

---

#### `GET /api/v1/messages/unread-count`

**Auth required:** Yes (Bearer token — instructor or student)

Returns the authenticated user's total unread message count plus a per-conversation breakdown. Designed for app badge counts and conversation-list polling — cheap enough to call frequently (single indexed grouped query, never cached).

**Request Body:** None

**Success Response:** `200 OK`
```json
{
  "total": 5,
  "conversations": [
    {
      "user_id": 8,
      "student_id": 5,
      "chat_type": "student",
      "unread_count": 3
    },
    {
      "user_id": 5,
      "student_id": 3,
      "chat_type": "student",
      "unread_count": 2
    }
  ]
}
```

| Field | Type | Description |
|-------|------|-------------|
| `total` | integer | Total unread messages across all conversations |
| `conversations` | array | Per-conversation breakdown, highest unread count first |
| `conversations[].user_id` | integer | The **sender's user ID** (the other participant) |
| `conversations[].student_id` | integer\|null | When the authenticated user is an **instructor** and the sender is one of **their** students: that student's ID (students table — matches `GET /api/v1/instructor/students`). `null` otherwise (admin/owner senders, students of other instructors, or when the authenticated user is a student). |
| `conversations[].chat_type` | string\|null | `"support"` (sender is an admin/owner), `"student"` or `"instructor"` — same values as `chat_type` on `GET /messages/conversations`. `null` only if the sender's account no longer exists. |
| `conversations[].unread_count` | integer | Unread messages from that sender |

> **Note:** `user_id` here is always a **user** ID (matching `sender_id` on message objects and `user.id` on conversation objects) — not a student ID. Use `student_id` to map a conversation onto the instructor app's student list.

---

#### `POST /api/v1/messages/conversations/{user}/read`

**Auth required:** Yes (Bearer token — instructor or student)

Marks **every unread message sent by the other participant to the authenticated user** in this conversation as read. Call it when the user opens (or is viewing) the conversation — fetching a conversation does **not** mark it read automatically.

Idempotent: messages already read keep their original `read_at`; repeat calls return `"marked_read": 0`.

When `{user}` is an owner (admin/support), unread messages from **every** owner are marked read — matching the shared support thread returned by the GET.

**URL Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `user` | integer | Same convention as `GET /api/v1/messages/conversations/{user}`: for **instructors** this is the **student ID** (from the students table); for **students** it is the other participant's **user ID**. Admin/owner is always matched by user ID. |

**Query Parameters:** `type` (`student` | `support`, optional but recommended) — identical rules to `GET /api/v1/messages/conversations/{user}`.

**Request Body:** None

**Success Response:** `200 OK`
```json
{
  "marked_read": 3
}
```

| Field | Type | Description |
|-------|------|-------------|
| `marked_read` | integer | Number of messages newly marked as read by this call |

**Error Response (not authorised):** `403 Forbidden`
```json
{
  "message": "This action is unauthorized."
}
```

---

#### `POST /api/v1/messages/conversations/instructor/read`

**Auth required:** Yes (Bearer token — **student only**)

Convenience endpoint for students, mirroring `GET /api/v1/messages/conversations/instructor`. Marks every unread message **from the student's assigned instructor** as read — the instructor is resolved automatically from the student's `instructor_id`.

Idempotent — repeat calls return `"marked_read": 0`.

**Request Body:** None

**Success Response:** `200 OK`
```json
{
  "marked_read": 2
}
```

**Error Response (no instructor assigned):** `404 Not Found`
```json
{
  "message": "No instructor assigned."
}
```

---

#### `POST /api/v1/messages/{message}/read`

**Auth required:** Yes (Bearer token — instructor or student, **recipient of the message only**)

Marks a single message as read. Only the message's **recipient** can mark it read — a sender can never set a read receipt on their own message (returns `403`). Useful when handling a push-notification tap for one specific message.

Idempotent — an already-read message keeps its original `read_at` timestamp.

**URL Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `message` | integer | The message ID |

**Request Body:** None

**Success Response:** `200 OK` — the updated message object
```json
{
  "data": {
    "id": 42,
    "sender_id": 1,
    "sender_name": "John Smith",
    "recipient_id": 5,
    "message": "See you at 9am tomorrow!",
    "is_own": false,
    "is_read": true,
    "read_at": "2026-07-08T15:45:00+00:00",
    "created_at": "2026-03-22T18:30:00+00:00"
  }
}
```

**Error Response (not the recipient):** `403 Forbidden`
```json
{
  "message": "This action is unauthorized."
}
```

**Error Response (message not found):** `404 Not Found`
```json
{
  "message": "No query results for model [App\\Models\\Message]."
}
```

> **Tip:** For normal chat UX, prefer the conversation-level endpoint — one call marks the whole thread read. Read receipts then appear to the sender as `is_read: true` / `read_at` on their own messages next time they fetch the conversation.

---

### Push Notifications

#### `POST /api/v1/push-token`

**Auth required:** Yes (Bearer token)

Stores the user's Expo push token for receiving push notifications. If the user already has a token stored, it will be overwritten with the new one. Works for both instructors and students.

**Request Body:**
```json
{
  "expo_push_token": "ExponentPushToken[xxxxxxxxxxxxxxxxxxxxxx]"
}
```

| Field | Type | Required | Rules | Description |
|-------|------|----------|-------|-------------|
| `expo_push_token` | string | Yes | Must match format `ExponentPushToken[...]` | The Expo push token obtained from the device |

**Success Response:** `200 OK`
```json
{
  "message": "Push token stored successfully."
}
```

**Error Response (validation):** `422 Unprocessable Entity`
```json
{
  "message": "The expo push token field is required.",
  "errors": {
    "expo_push_token": ["The expo push token field is required."]
  }
}
```

**Error Response (invalid format):** `422 Unprocessable Entity`
```json
{
  "message": "The expo push token field format is invalid.",
  "errors": {
    "expo_push_token": ["The expo push token field format is invalid."]
  }
}
```

**Error Response (unauthenticated):** `401 Unauthorized`
```json
{
  "message": "Unauthenticated."
}
```

**Mobile Integration Notes:**
- Call this endpoint after login and whenever the Expo push token changes (e.g., app reinstall, token refresh).
- The token is stored directly on the user record (`expo_push_token` column).
- Only one token per user is stored — the latest call wins.
- When the in-app Push Notifications toggle is switched off, or on logout, call [`DELETE /api/v1/push-token`](#delete-apiv1push-token).

#### `DELETE /api/v1/push-token`

**Auth required:** Yes (Bearer token)

Removes the user's stored Expo push token so no more push notifications are sent. Call it when the user switches the Push Notifications toggle off, and on logout **before** `POST /api/v1/auth/logout` (the Bearer token is still needed). Works for both instructors and students.

**Request Body:**
```json
{
  "expo_push_token": "ExponentPushToken[xxxxxxxxxxxxxxxxxxxxxx]"
}
```

| Field | Type | Required | Rules | Description |
|-------|------|----------|-------|-------------|
| `expo_push_token` | string | Yes | Must match format `ExponentPushToken[...]` | The token of the device turning notifications off |

**Behaviour:**
- The stored token is cleared **only if it matches** the token sent. Only one token is stored per user and the last device to register wins, so an old device cannot switch off pushes for the user's current one.
- When the token matches, every **pending** (unsent) row in `push_notifications` for the user is marked `cancelled`, so nothing is delivered by the next `push:send-queued` run.
- Idempotent: if the token doesn't match, or no token is stored, the call still returns `200` and nothing changes.

**Success Response:** `200 OK` (returned whether or not the token matched)
```json
{
  "message": "Push token removed successfully."
}
```

**Error Responses:**
- `401` — unauthenticated (`{ "message": "Unauthenticated." }`)
- `422` — `expo_push_token` missing or not in `ExponentPushToken[...]` format (same messages as `POST /push-token`)

**Mobile Integration Notes:**
- To check the server's real state, read `has_push_token` from `GET /api/v1/auth/user`.
- Turning the toggle back on is just `POST /api/v1/push-token` again.

**Events that queue a push notification (additive — fires only when `expo_push_token` is set on the recipient):**

| Event | Title | Body | Data payload |
|-------|-------|------|--------------|
| New in-app message received | `"New message from {sender name}"` | First 140 chars of the message text | `{ type: "message", message_id, from_user_id }` |
| Weekly-payment reminder issued (booking-time and on prior-lesson sign-off) | `"Time to pay for your lesson"` | `"Check your email to pay for your upcoming lesson on {Day D Mon}."` | `{ type: "lesson_payment", lesson_payment_id, lesson_id, hosted_invoice_url }` |
| Lesson tomorrow (learner) — once per lesson, queued between 18:00 and 21:00 UK time the evening before (`reminders:lesson-day-before`) | `"Driving lesson tomorrow"` (`"Driving test tomorrow"` when `is_practical_test`) | `"Your lesson with {Instructor name} is tomorrow, {Friday 20 November}, at {HH:MM}. Pickup: {address, postcode}"` (test: `"Your driving test with …"`; instructor and pickup parts left out when unknown) | `{ type: "lesson_reminder", lesson_id, student_id, date: "YYYY-MM-DD", start_time: "HH:MM", end_time: "HH:MM"\|null, is_practical_test, instructor_name\|null, pickup\|null }` — open the lesson with `GET /api/v1/students/{student_id}/lessons/{lesson_id}` |
| Lesson marked as paid (instructor) — weekly lesson invoice paid, first weekly payment, or pay-in-full booking paid | `"Lesson paid"` (`"Lessons paid"` for pay in full) | `"{Pupil name} has paid for their lesson on {Day D Mon} at {HH:MM}."` — pay in full: `"{Pupil name} has paid for {n} lessons, starting {Day D Mon} at {HH:MM}."` | `{ type: "lesson_paid", lesson_id, lesson_ids, lesson_payment_ids, student_id }` (`lesson_id` is the earliest paid lesson) |

**Direct in-app messages** (pupil ↔ instructor, and support chats) are pushed **immediately** when the message is sent, at Expo `priority: "high"` so Android doesn't defer them in Doze; the row is still recorded in `push_notifications` (`sent` / `failed`). A failed immediate send is not retried. All other pushes — including broadcast messages and the "on my way" / "arrived" lesson status messages — are queued to the `push_notifications` table and delivered by the every-minute `push:send-queued` cron (so up to ~60s latency is normal; rows younger than 15s wait for the next run). Email and in-app delivery are unaffected by push success or failure — push is a strictly additive layer.

---

### Student Gift Credit (Gift vouchers V1)

Gift voucher credit for the signed-in learner. The learner is always taken from the token (`user.student`); no student id is sent. All money is integer pence (GBP). Instructors never see it.

**Expiry (since 2026-12-10):** a voucher is valid for 12 months from the day it was bought. Claiming it does not restart the clock: the credit keeps the voucher's end date. Credit added by DRIVE expires 12 months after it was added. Credit returned after a cancelled lesson keeps its original end date, unless that date has passed or is less than 30 days away, in which case it is valid for 30 days from the cancellation. Expired credit is taken off the balance automatically (an `expired` history entry). The balance and checkout preview never include expired credit, and the soonest-expiring credit is always spent first. All dates are ISO 8601 (UTC); show them in UK time.

**Error shape** for every credit error (redeem and booking with credit):

```json
{ "message": "Human readable reason", "reason": "not_found" }
```

| `reason` | HTTP | When |
|----------|------|------|
| `not_found` | 404 | No voucher with that code |
| `already_claimed` | 409 | Code already claimed (by anyone, including this learner) |
| `cancelled` | 410 | Voucher was cancelled or fully refunded |
| `expired` | 410 | Voucher not claimed within 12 months of purchase. The message includes the date it expired |
| `too_many_attempts` | 429 | 5 failed redeems per learner (or per device/IP) in 15 min. Body adds `retry_after_seconds`; `Retry-After` header set |
| `credit_balance_changed` | 409 | Booking sent `expected_credit_pence` but the credit that would apply now differs (e.g. spent on another device). Body adds `expected_credit_pence`, `credit_to_apply_pence`. Refresh the preview and ask again |
| `credit_not_allowed_weekly` | 422 | `use_credit: true` with `payment_mode: weekly` |
| `credit_not_allowed` | 422 | `use_credit: true` on a booking that isn't the learner's own app checkout (instructor / bookings-team links) |

---

#### `GET /api/v1/student/credit`

**Auth required:** Yes (Bearer token — student only)

Current balance, when it expires, and the last 100 learner-facing history entries (newest first). Internal set-aside / returned-from-checkout entries are not listed.

**Success Response:** `200 OK`
```json
{
  "data": {
    "balance_pence": 30000,
    "reserved_pence": 0,
    "currency": "GBP",
    "next_expiry": {
      "amount_pence": 25000,
      "expires_at": "2027-12-07T13:50:02+00:00"
    },
    "expiring": [
      {
        "amount_pence": 25000,
        "expires_at": "2027-12-07T13:50:02+00:00",
        "source": "voucher",
        "source_label": "Gift voucher",
        "voucher_code": "K7MXQ2PA"
      },
      {
        "amount_pence": 5000,
        "expires_at": "2027-12-09T10:12:44+00:00",
        "source": "manual",
        "source_label": "Added by DRIVE",
        "voucher_code": null
      }
    ],
    "history": [
      {
        "id": 12,
        "type": "spent",
        "label": "Spent on lessons",
        "direction": 0,
        "amount_pence": 5000,
        "balance_after_pence": 25000,
        "reason": null,
        "voucher_code": null,
        "order_id": 881,
        "package_name": "2 Hour Lesson",
        "created_at": "2026-12-07T14:02:11+00:00"
      },
      {
        "id": 9,
        "type": "claimed",
        "label": "Voucher claimed",
        "direction": 1,
        "amount_pence": 30000,
        "balance_after_pence": 30000,
        "reason": null,
        "voucher_code": "K7MXQ2PA",
        "order_id": null,
        "package_name": null,
        "created_at": "2026-12-07T13:55:40+00:00"
      }
    ]
  }
}
```

`next_expiry`: the soonest end date on the balance and the total that expires that day, or `null` when the balance is £0. `expiring`: the balance split by end date, soonest first. Each row's `amount_pence` adds up to `balance_pence`. `source` is `voucher`, `manual` (added by DRIVE) or `restored` (returned after a cancellation with 30 days' grace). `voucher_code` is set only for `voucher`. Credit set aside for a checkout in progress (`reserved_pence`) is not listed.

`type` values shown to learners: `claimed` (voucher), `manual_added` (added by DRIVE), `spent`, `restored` (returned after a cancellation with enough notice), `voucher_cancelled` / `voucher_refunded` (removed by staff), `expired` (credit passed its end date and was taken off the balance; `reason` is e.g. `"Voucher K7MXQ2PA expired"` or `"Credit expired"`). `direction`: `1` added, `-1` removed, `0` spent (the credit was already set aside, so `balance_after_pence` doesn't move on the `spent` row). Show `label` and `amount_pence`.

**Errors:** `404` student profile not found.

---

#### `POST /api/v1/student/credit/redeem`

**Auth required:** Yes (Bearer token — student only)

Claims a voucher code onto the learner's credit. Codes are 8 characters from `ABCDEFGHJKLMNPQRSTUVWXYZ23456789`; input is upper-cased and spaces/dashes are ignored. Several vouchers stack into one balance.

**Request Body:**
```json
{ "code": "K7MX-Q2PA" }
```

**Success Response:** `200 OK`
```json
{
  "message": "Gift voucher added to your credit.",
  "claimed_pence": 30000,
  "expires_at": "2027-12-07T13:50:02+00:00",
  "credit": { "balance_pence": 30000, "reserved_pence": 0, "currency": "GBP", "next_expiry": { ... }, "expiring": [ ... ], "history": [ ... ] }
}
```

`expires_at`: when the claimed credit expires (12 months from the voucher's purchase, not from today). Show it in the success message, e.g. "£300 added. Use it by 7 December 2027."

**Errors:** `422` missing `code`; `404 not_found`; `409 already_claimed`; `410 cancelled`; `410 expired`; `429 too_many_attempts` (see table). No balance changes on any error.

---

#### `POST /api/v1/student/credit/checkout-preview`

**Auth required:** Yes (Bearer token — student only)

Pay-in-full figures for one of the learner's packages or an open short-notice offer, using the same pricing the order is created with. Call it when the checkout opens, after the learner toggles credit, and after a redeem at checkout (GV-28).

**Request Body:** exactly one of `package_id` / `slot_offer_id`.

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| `package_id` | integer | one of | Active package visible to pupils |
| `slot_offer_id` | integer | one of | Open offer from the learner's instructor |
| `use_credit` | boolean | no | Default `true`. `false` = full price, balance untouched |

**Success Response:** `200 OK`
```json
{
  "data": {
    "payment_mode": "upfront",
    "total_pence": 34600,
    "discount_pence": 0,
    "booking_fee_pence": 1000,
    "digital_fee_pence": 600,
    "balance_pence": 30000,
    "use_credit": true,
    "credit_to_apply_pence": 30000,
    "amount_to_pay_pence": 4600,
    "credit_left_after_pence": 0,
    "payment_required": true
  }
}
```

`total_pence` includes booking and digital fees (credit can pay all of it). The app has no discount codes today, so `discount_pence` is `0`; it is there so a discount (applied before credit) fits without a shape change. `use_credit` is `false` when the balance is `0` — show no credit offer, but still allow typing a code. Send `credit_to_apply_pence` as `expected_credit_pence` when booking. Weekly has no preview: credit is pay-in-full only. Credit never leaves less than Stripe's 30p card minimum to pay: if it would, less credit is applied so the card pays exactly 30p (e.g. £50.10 total, £50 balance → £49.80 credit, £0.30 by card).

**Errors:** `422` validation, package not available, or offer no longer available.

---

#### Using credit when booking

`POST /api/v1/students/{student}/orders` (student caller, `payment_mode: upfront`) and `POST /api/v1/student/slot-offers/{slotOffer}/accept` accept two optional fields:

| Field | Type | Notes |
|-------|------|-------|
| `use_credit` | boolean | Default `false` (existing behaviour). `true` puts the learner's credit towards this booking |
| `expected_credit_pence` | integer \| null | The `credit_to_apply_pence` the learner was shown. If it no longer matches, `409 credit_balance_changed` and nothing is booked |

The credit is set aside in the same database transaction as the booking (learner credit row locked), so two devices can't spend the same credit.

- **Credit covers everything:** booking confirmed straight away (same emails, diary, instructor notification as a card payment). Response has `payment_required: false`, `checkout_url: null`, `order.status: "active"`.
- **Card top-up needed:** response as today with `checkout_url` (Stripe charges only `order.amount_to_pay_by_card_pence`) and `payment_required: true`. The usual 10-minute hold applies; if the payment fails, is abandoned or the hold expires, the set-aside credit goes back to the balance automatically.
- `payment_mode: weekly` + `use_credit: true` → `422 credit_not_allowed_weekly`. Show "Credit can be used when paying in full" on the weekly option.

New additive fields on the order object (every order response): `credit_applied_pence` (int, `0` when none) and `amount_to_pay_by_card_pence` (int). `total_price_pence` is unchanged (the booking's price).

Cancelling a credit-paid lesson with enough notice returns that lesson's credit share to the balance automatically (history `type: "restored"`). The card-paid part follows the normal refund process.

---

## Profile Object by Role

The `profile` key in user responses contains role-specific data. The shape depends on the user's `role`:

### Instructor Profile

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Instructor record ID |
| `bio` | string\|null | Instructor biography |
| `transmission_type` | string\|null | `manual`, `automatic`, or `both` |
| `status` | string\|null | Instructor status |
| `phone` | string\|null | Instructor's contact / mobile phone number |
| `address` | string\|null | Business address |
| `postcode` | string\|null | Business postcode |
| `pin` | string\|null | Instructor's attach PIN — a unique 6-digit numeric string, generated automatically when the instructor is created. Students enter this on the mobile app to link themselves to the instructor (`POST /api/v1/students/attach`). `null` only for deleted (archived) accounts |
| `onboarding_complete` | boolean | Whether Stripe onboarding is done |
| `charges_enabled` | boolean | Whether Stripe charges are enabled |
| `payouts_enabled` | boolean | Whether Stripe payouts are enabled |
| `app_onboarding_step` | integer | Highest completed step of the mobile app onboarding slider (0–5). Use to route the instructor back into onboarding on app load. |
| `app_onboarding_complete` | boolean | Whether the 5-step app onboarding slider is finished (distinct from Stripe `onboarding_complete`) |
| `profile_picture_url` | string\|null | URL to profile picture (null if not set) |

### Student Profile

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Student record ID |
| `first_name` | string | Student's first name |
| `surname` | string | Student's surname |
| `phone` | string\|null | Student's phone number |
| `status` | string\|null | Student status (e.g., `active`) |
| `instructor_id` | integer\|null | Assigned instructor ID (null if unassigned) |

---

## Appendix: User Roles

The system has three user roles. The mobile app will likely serve **instructors** and **students**.

| Role | Value | Description |
|------|-------|-------------|
| Owner | `owner` | System admin, manages instructors and all data |
| Instructor | `instructor` | Driving instructor, manages students, lessons, calendar |
| Student | `student` | Learner driver, views lessons, packages, resources |

The `role` field is always returned in user responses. Use it to determine which screens/features to show in the mobile app.

---

## Quick Route Reference

| Method | Path | Auth | Role | Description |
|--------|------|------|------|-------------|
| POST | `/api/v1/auth/login` | No | Any | Login |
| POST | `/api/v1/auth/register/student` | No | — | Register student |
| POST | `/api/v1/auth/register/instructor` | No | — | Register instructor |
| POST | `/api/v1/auth/logout` | Yes | Any | Logout |
| POST | `/api/v1/auth/change-password` | Yes | Any | Change password (clears forced-change flag) |
| GET | `/api/v1/auth/user` | Yes | Any | Get current user |
| POST | `/api/v1/instructor/stripe/onboarding` | Yes | Instructor | Get a fresh Stripe Connect onboarding link (creates account on first call) |
| GET | `/api/v1/instructor/stripe/status` | Yes | Instructor | Live Stripe Connect status (call after in-app browser closes) |
| PUT | `/api/v1/instructor/profile` | Yes | Instructor | Update profile |
| POST | `/api/v1/instructor/profile/picture` | Yes | Instructor | Upload profile picture |
| DELETE | `/api/v1/instructor/profile/picture` | Yes | Instructor | Delete profile picture |
| GET | `/api/v1/instructor/students` | Yes | Instructor | List students (grouped) |
| GET | `/api/v1/instructor/lessons?from=&to=` | Yes | Instructor | Week view lessons (range, max 31 days) |
| GET | `/api/v1/instructor/lessons/{date}` | Yes | Instructor | Day view lessons |
| PATCH | `/api/v1/instructor/lessons/{lesson}/mileage` | Yes | Instructor | Update lesson mileage |
| GET | `/api/v1/instructor/packages` | Yes | Instructor | List packages |
| POST | `/api/v1/instructor/packages` | Yes | Instructor | Create package |
| PUT | `/api/v1/instructor/packages/{package}` | Yes | Instructor | Update package |
| DELETE | `/api/v1/instructor/packages/{package}` | Yes | Instructor | Remove (hide) package — restore is web only |
| GET | `/api/v1/instructor/calendar/items` | Yes | Instructor | List calendar items for a date, or a `from`/`to` range (max 31 days) |
| POST | `/api/v1/instructor/calendar/items` | Yes | Instructor | Create calendar item |
| POST | `/api/v1/instructor/calendar/fill-slots` | Yes | Instructor | Bulk-fill diary with available slots (skips clashes) |
| PUT | `/api/v1/instructor/calendar/items/{calendarItem}` | Yes | Instructor | Update / move / reschedule calendar item (single or bulk) |
| DELETE | `/api/v1/instructor/calendar/items/{calendarItem}` | Yes | Instructor | Delete empty slot, or cancel a booking (`reason_code` + optional `reason` details) |
| GET | `/api/v1/instructor/lesson-cancellation-reasons` | Yes | Instructor | Reasons to pick from when cancelling a booking |
| POST | `/api/v1/instructor/calendar/items/{calendarItem}/bank` | Yes | Instructor | Rebook later: take a booked lesson out of the diary but keep it in the booking |
| GET | `/api/v1/instructor/banked-lessons` | Yes | Instructor | Lessons waiting to be rebooked |
| POST | `/api/v1/instructor/lessons/{lesson}/rebook` | Yes | Instructor | Put a banked lesson back in the diary |
| POST | `/api/v1/instructor/lessons/{lesson}/cancel-banked` | Yes | Instructor | Cancel a banked lesson for good |
| POST | `/api/v1/instructor/calendar/items/{calendarItem}/offers` | Yes | Instructor | Offer an empty diary slot at short notice |
| DELETE | `/api/v1/instructor/calendar/items/{calendarItem}/offers` | Yes | Instructor | Withdraw an open short-notice offer |
| GET | `/api/v1/instructor/calendar-feed` | Yes | Instructor | Subscribable calendar (.ics) feed links: `url`, `webcal_url`, `google_url` |
| POST | `/api/v1/instructor/calendar-feed/reset` | Yes | Instructor | Replace the calendar feed link (old one stops working) |
| GET | `/api/v1/instructor/finances` | Yes | Instructor | List finance records |
| POST | `/api/v1/instructor/finances` | Yes | Instructor | Create finance record |
| PUT | `/api/v1/instructor/finances/{finance}` | Yes | Instructor | Update finance record |
| DELETE | `/api/v1/instructor/finances/{finance}` | Yes | Instructor | Delete finance record |
| GET | `/api/v1/student/packages` | Yes | Student | List attached instructor's packages |
| GET | `/api/v1/student/calendar/items` | Yes | Student | List attached instructor's available slots |
| GET | `/api/v1/student/slot-offers` | Yes | Student | List active Short Notice Lesson Available offers |
| POST | `/api/v1/student/slot-offers/{slotOffer}/accept` | Yes | Student | Accept/book a short-notice offer (first booking wins) |
| GET | `/api/v1/student/credit` | Yes | Student | Gift credit balance, expiry + history |
| POST | `/api/v1/student/credit/redeem` | Yes | Student | Claim a gift voucher code |
| POST | `/api/v1/student/credit/checkout-preview` | Yes | Student | Pay-in-full figures with/without credit |
| GET | `/api/v1/student/instructor` | Yes | Student | View attached instructor's public profile |
| GET | `/api/v1/student/dashboard` | Yes | Student | Student dashboard data (practice hours, suggested resources) |
| GET | `/api/v1/student/terms` | Yes | Student | Current Learner Terms text + the learner's acceptance |
| POST | `/api/v1/student/terms/accept` | Yes | Student | Accept the current Learner Terms version |
| GET | `/api/v1/student/resource-summary` | Yes | Student | Aggregated resource dashboard (recent activity, stats, progress, tips) |
| GET | `/api/v1/student/resources` | Yes | Student | Full resource library (folder tree + my resources + watched flags) |
| GET | `/api/v1/student/resources/{resource}` | Yes | Student | Single resource detail with video/file URL |
| POST | `/api/v1/student/resources/{resource}/watched` | Yes | Student | Mark resource as watched (idempotent) |
| POST | `/api/v1/students` | Yes | Instructor | Create student |
| POST | `/api/v1/students/attach` | Yes | Student | Attach to instructor via PIN |
| GET | `/api/v1/students/{student}` | Yes | Both | View student |
| PUT | `/api/v1/students/{student}` | Yes | Both | Update student |
| DELETE | `/api/v1/students/{student}` | Yes | Both | Remove student (soft) |
| GET | `/api/v1/students/{student}/lessons` | Yes | Both | List lessons |
| GET | `/api/v1/students/{student}/lessons/{lesson}` | Yes | Both | Lesson detail |
| POST | `/api/v1/students/{student}/lessons/{lesson}/sign-off` | Yes | Instructor | Sign off lesson (summary only, same pipeline as admin; returns completed lesson) |
| POST | `/api/v1/students/{student}/lessons/{lesson}/resources` | Yes | Instructor | Assign resources |
| GET | `/api/v1/students/{student}/notes` | Yes | Both | List notes |
| POST | `/api/v1/students/{student}/notes` | Yes | Both | Create note |
| PUT | `/api/v1/students/{student}/notes/{note}` | Yes | Both | Update note |
| DELETE | `/api/v1/students/{student}/notes/{note}` | Yes | Both | Delete note (soft) |
| GET | `/api/v1/students/{student}/checklist-items` | Yes | Both | List checklist |
| PUT | `/api/v1/students/{student}/checklist-items/{item}` | Yes | Both | Update checklist item |
| GET | `/api/v1/students/{student}/pickup-points` | Yes | Both | List pickup points |
| POST | `/api/v1/students/{student}/pickup-points` | Yes | Both | Create pickup point |
| PUT | `/api/v1/students/{student}/pickup-points/{pickupPoint}` | Yes | Both | Update pickup point |
| DELETE | `/api/v1/students/{student}/pickup-points/{pickupPoint}` | Yes | Both | Delete pickup point |
| PATCH | `/api/v1/students/{student}/pickup-points/{pickupPoint}/default` | Yes | Both | Set default pickup point |
| POST | `/api/v1/students/{student}/orders` | Yes | Both | Create order/booking (optional `calendar_item_id` for a specific slot) |
| POST | `/api/v1/students/{student}/orders/{order}/resend-payment-link` | Yes | Both | Re-send payment-link email (pending orders still inside their hold; hold not extended; 3-min cooldown) |
| POST | `/api/v1/students/{student}/orders/{order}/alternative-payment` | Yes | Instructor | Confirm a weekly or pay-in-full booking awaiting payment as paid by an alternative method (closes Stripe payment page, activates booking; pay in full marks every lesson paid) |
| GET | `/api/v1/orders/{order}/checkout/verify` | Yes | Both | Verify payment |
| GET | `/api/v1/packages/{package}/pricing` | Yes | Any | Package pricing breakdown |
| GET | `/api/v1/resources` | Yes | Any | List resources |
| GET | `/api/v1/resources/{resource}` | Yes | Any | Resource detail with signed file URL |
| GET | `/api/v1/messages/conversations` | Yes | Both | List conversations |
| GET | `/api/v1/messages/conversations/instructor` | Yes | Student | View conversation with assigned instructor |
| GET | `/api/v1/messages/conversations/{user}` | Yes | Both | View conversation by user ID |
| POST | `/api/v1/messages` | Yes | Both | Send message (students: recipient_id optional) |
| GET | `/api/v1/messages/unread-count` | Yes | Both | Total + per-conversation unread counts |
| POST | `/api/v1/messages/conversations/{user}/read` | Yes | Both | Mark conversation read (instructors pass student ID) |
| POST | `/api/v1/messages/conversations/instructor/read` | Yes | Student | Mark conversation with assigned instructor read |
| POST | `/api/v1/messages/{message}/read` | Yes | Both | Mark single message read (recipient only) |
| GET | `/api/v1/student/mock-tests` | Yes | Student | Paginated test history (filters: category, mode) |
| GET | `/api/v1/student/mock-tests/summary` | Yes | Student | Mock test dashboard summary (mock-mode tests only) |
| GET | `/api/v1/student/mock-tests/categories` | Yes | Student | Question-bank index — category names + topics with question counts |
| GET | `/api/v1/student/mock-tests/questions` | Yes | Student | Paginated revision questions for a category (includes correct answers) |
| GET | `/api/v1/student/mock-tests/questions/{mockTestQuestion}` | Yes | Student | Single question with full detail (includes correct answer) |
| POST | `/api/v1/student/mock-tests/start` | Yes | Student | Start a new test (random questions; `mode` mock/practice, `question_count` 5–50, default 50) |
| POST | `/api/v1/student/mock-tests/{mockTest}/submit` | Yes | Student | Submit answers for a mock test |
| GET | `/api/v1/student/mock-tests/{mockTest}/review` | Yes | Student | Review a completed mock test |
| GET | `/api/v1/student/hazard-perception/videos` | Yes | Student | List HPT videos grouped by category → topic |
| POST | `/api/v1/student/hazard-perception/videos/{hazardPerceptionVideo}/submit` | Yes | Student | Submit a practice attempt (taps → server-side scoring) |
| GET | `/api/v1/student/hazard-perception/summary` | Yes | Student | HPT performance summary (score stats = test attempts only) |
| GET | `/api/v1/student/hazard-perception/tests` | Yes | Student | Paginated completed HPT test history (filters: topic, per_page) |
| POST | `/api/v1/student/hazard-perception/tests/start` | Yes | Student | Start an HPT test — random 14 videos (optional `topic` filter) |
| GET | `/api/v1/student/hazard-perception/tests/{hazardPerceptionTest}` | Yes | Student | Test results/resume view (per-video scores + recaps) |
| POST | `/api/v1/student/hazard-perception/tests/{hazardPerceptionTest}/videos/{hazardPerceptionVideo}/submit` | Yes | Student | Score one video within a test |

---

## Mock Tests

Mock theory test system. Students take randomised 50-question tests from the **Car bank only**: the 758 questions in the DVSA "Car (Cat B) QB Feb 2026" spreadsheet (synced with `php artisan mock-tests:import-car-bank`). Motorcycle-only, LGV-PCV and ADI questions are still in the database so old answers keep working, but no endpoint serves them to pupils. Records every answer for per-topic performance tracking.

Two modes with different answer-visibility rules:
- **Test mode** (`start` → `submit` → `review`): questions are served WITHOUT correct answers; scoring is server-side; answers are revealed only in the post-submission review.
- **Revision mode** (`categories` → `questions` → `questions/{id}`): read-only browsing of the question bank WITH correct answers and explanations. No attempt is recorded and summary stats are unaffected.

Tests taken through `start`/`submit` carry a **`mode`** (`mock` | `practice`, default `mock`):
- **`mock`** — a real mock test. Counts toward summary stats, dashboard stats, and badges. `passed` = correct ≥ ceil(86% of the test's question count) — i.e. 43/50 on a full-length test; shorter tests (small topics, custom `question_count`) pass proportionally.
- **`practice`** — a practise run. Recorded (visible in test history and reviewable) but **excluded from all stats and badges**, and never pass/fail (`passed` is `null` in every response).
- **Exception:** the per-topic `category_performance` breakdown on the summary counts answers from BOTH modes — it is the "weak areas" learning signal, so practising a topic updates it. Flag if product wants this mock-only.

### `GET /api/v1/student/mock-tests`

Paginated history of the student's completed tests, newest first. Includes both mock and practice runs by default — filter with `mode` if you only want one.

**Auth:** Bearer token (student role)

**Query Parameters:**

| Param | Type | Required | Validation | Description |
|-------|------|----------|------------|-------------|
| category | string | No | `in:Car,ADI,Motorcycle,LGV-PCV,Mixed` | Filter by test category (`Mixed` = tests started without a category) |
| mode | string | No | `in:mock,practice` | Filter by test mode |
| per_page | integer | No | min:1, max:100 | Page size (default 20) |
| page | integer | No | — | Page number |

**Response (200):**

```json
{
  "data": [
    {
      "id": 46,
      "category": "Car",
      "mode": "mock",
      "topic": null,
      "total_questions": 50,
      "correct_answers": 43,
      "passed": true,
      "started_at": "2026-07-14T11:00:00+00:00",
      "completed_at": "2026-07-14T11:25:00+00:00"
    },
    {
      "id": 45,
      "category": "Car",
      "mode": "practice",
      "topic": "Alertness",
      "total_questions": 10,
      "correct_answers": 7,
      "passed": null,
      "started_at": "2026-07-14T09:00:00+00:00",
      "completed_at": "2026-07-14T09:06:00+00:00"
    }
  ],
  "links": { "first": "…", "last": "…", "prev": null, "next": null },
  "meta": { "current_page": 1, "last_page": 1, "per_page": 20, "total": 2 }
}
```

**Notes:**
- Only completed tests are returned — in-progress (unsubmitted) attempts never appear.
- `passed` is `null` for practice runs (practice is never pass/fail).

---

### `GET /api/v1/student/mock-tests/summary`

Returns aggregated mock test statistics for the authenticated student. Includes tests taken, average score, pass count, last 5 scores, a random test-taking tip, and per-category performance breakdown.

**Mode filtering:** tests_taken / average_score / tests_passed / recent_scores count **mock-mode tests only** — practice runs never inflate them. `category_performance` (per-topic correct %) counts answers from BOTH modes, since it measures topic ability and practising should update it.

**Auth:** Bearer token (student role)

**Query Parameters:**

| Param | Type | Required | Description |
|-------|------|----------|-------------|
| category | string | No | Filter to a specific category: `Car` or `Mixed` (old values `ADI`, `Motorcycle`, `LGV-PCV` only match old tests). `category_performance` only counts answers to Car-bank questions. |

**Response (200):**

```json
{
  "data": {
    "tests_taken": 12,
    "average_score": 84.5,
    "tests_passed": 9,
    "recent_scores": [
      {
        "id": 45,
        "category": "Car",
        "topic": null,
        "total_questions": 50,
        "correct_answers": 43,
        "passed": true,
        "started_at": "2026-04-14T10:00:00+00:00",
        "completed_at": "2026-04-14T10:30:00+00:00"
      }
    ],
    "tip": "Focus on understanding the 'why' behind each answer, not just memorising.",
    "category_performance": [
      {
        "topic": "Alertness",
        "total_answered": 15,
        "correct": 12,
        "percentage": 80.0
      },
      {
        "topic": "Road and traffic signs",
        "total_answered": 30,
        "correct": 18,
        "percentage": 60.0
      }
    ]
  }
}
```

---

### `GET /api/v1/student/mock-tests/categories`

Returns the question-bank index: every category with its total question count and its topics, each with a per-topic question count. Drives the practise/revision navigation UI — the app should read category names from here rather than hard-coding them, then pass the chosen `category` string to the `questions` or `start` endpoints. Cached server-side (10 min). `mock-tests:import-car-bank` clears this cache. Only returns the `Car` category.

**Auth:** Bearer token (student role)

**Response (200):**

```json
{
  "data": {
    "categories": [
      {
        "category": "Car",
        "total_questions": 758,
        "topics": [
          { "topic": "Alertness", "total_questions": 26 },
          { "topic": "Attitude", "total_questions": 38 },
          { "topic": "Road and traffic signs", "total_questions": 134 }
        ]
      }
    ]
  }
}
```

**Notes:**
- If the app only needs the category names (e.g. the practise section picker), use `data.categories[*].category` and ignore the counts.
- The only bank category is `Car` (since 2026-11-20). `Mixed` is not a bank category. It's only a label stored on tests started without a category, and those tests now draw from the Car bank too.

---

### `GET /api/v1/student/mock-tests/questions`

Returns ALL questions for a category (optionally narrowed to a topic), paginated, **including** `correct_answer` and `explanation` — revision mode. Ordered by topic then id, so pages are stable.

**Auth:** Bearer token (student role)

**Query Parameters:**

| Param | Type | Required | Validation | Description |
|-------|------|----------|------------|-------------|
| category | string | Yes | `in:Car` | Category to revise. Anything else returns `422`. |
| topic | string | No | max:100 | Narrow to one topic (e.g. "Alertness") |
| per_page | integer | No | min:1, max:100 | Page size (default 20) |
| page | integer | No | — | Page number (standard Laravel pagination) |

**Response (200):**

```json
{
  "data": [
    {
      "id": 123,
      "stem": "What should you do before making a U-turn?",
      "stem_image": null,
      "option_a": "Give an arm signal as well as using your indicators",
      "option_a_image": null,
      "option_b": "Check road markings to see that U-turns are permitted",
      "option_b_image": null,
      "option_c": "Look over your shoulder for a final check",
      "option_c_image": null,
      "option_d": "Select a higher gear than normal",
      "option_d_image": null,
      "topic": "Alertness",
      "explanation": "If you have to make a U-turn, slow down and make sure that the road is clear...",
      "correct_answer": "C"
    }
  ],
  "links": {
    "first": "https://drivecrm.test/api/v1/student/mock-tests/questions?category=Car&page=1",
    "last": "https://drivecrm.test/api/v1/student/mock-tests/questions?category=Car&page=37",
    "prev": null,
    "next": "https://drivecrm.test/api/v1/student/mock-tests/questions?category=Car&page=2"
  },
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 37,
    "path": "https://drivecrm.test/api/v1/student/mock-tests/questions",
    "per_page": 20,
    "to": 20,
    "total": 732
  }
}
```

**Notes:**
- Unlike the `start` endpoint, this response INCLUDES `correct_answer` — revision is a study surface, not an assessment. Never use this endpoint to serve an active test.
- No attempt records are created — browsing here does not affect summary stats or badges.
- `422` if `category` is missing or not one of the 4 bank categories.

---

### `GET /api/v1/student/mock-tests/questions/{mockTestQuestion}`

Returns a single question with full detail (same shape as one item of the revision list, including `correct_answer` and `explanation`). Use when the app deep-links into one question — e.g. the student taps a question they got right/wrong on a performance screen and the app only holds the question ID.

**Auth:** Bearer token (student role)

**URL Parameters:**

| Param | Type | Description |
|-------|------|-------------|
| mockTestQuestion | integer | The question ID |

**Response (200):**

```json
{
  "data": {
    "id": 123,
    "stem": "What should you do before making a U-turn?",
    "stem_image": null,
    "option_a": "Give an arm signal as well as using your indicators",
    "option_a_image": null,
    "option_b": "Check road markings to see that U-turns are permitted",
    "option_b_image": null,
    "option_c": "Look over your shoulder for a final check",
    "option_c_image": null,
    "option_d": "Select a higher gear than normal",
    "option_d_image": null,
    "topic": "Alertness",
    "explanation": "If you have to make a U-turn, slow down and make sure that the road is clear...",
    "correct_answer": "C"
  }
}
```

**Error Responses:**
- `404` — question ID does not exist

**Note:** the test review endpoint (`GET /mock-tests/{mockTest}/review`) already embeds the full question (stem, options, images, correct answer, explanation) inside each answer — when rendering a completed test's review screen the app does NOT need this endpoint. It exists for flows where only a question ID is held (per-topic performance drill-ins, notifications, deep links).

---

### `POST /api/v1/student/mock-tests/start`

Starts a new test. Generates random questions (default 50, configurable per request via `question_count`). If no category is provided, questions are drawn from all categories (stored as `"Mixed"`). Optionally filter by topic within a category. Returns the test ID and all questions (without correct answers).

**Auth:** Bearer token (student role)

**Request Body:**

| Field | Type | Required | Validation | Description |
|-------|------|----------|------------|-------------|
| category | string | No | `in:Car` | Question bank to draw from. Omit for a "Mixed" test, which is stored as `Mixed` but also draws only from the Car bank. Anything else returns `422`. |
| topic | string | No | max:100 | Filter to a specific topic (e.g. "Alertness", "Road and traffic signs") |
| mode | string | No | `in:mock,practice` | `mock` (default) counts toward stats/badges and is pass/fail; `practice` is excluded from stats/badges and never pass/fail. |
| question_count | integer | No | min:5, max:50 | Number of questions to generate (default: server config, normally 50). Use smaller values for short practise runs. |

**Response (201):**

```json
{
  "data": {
    "mock_test": {
      "id": 46,
      "category": "Car",
      "mode": "mock",
      "topic": null,
      "total_questions": 50,
      "correct_answers": 0,
      "passed": false,
      "started_at": "2026-04-14T11:00:00+00:00",
      "completed_at": null
    },
    "questions": [
      {
        "id": 123,
        "stem": "What should you do before making a U-turn?",
        "stem_image": null,
        "option_a": "Give an arm signal as well as using your indicators",
        "option_a_image": null,
        "option_b": "Check road markings to see that U-turns are permitted",
        "option_b_image": null,
        "option_c": "Look over your shoulder for a final check",
        "option_c_image": null,
        "option_d": "Select a higher gear than normal",
        "option_d_image": null,
        "topic": "Alertness",
        "explanation": "If you have to make a U-turn, slow down and make sure that the road is clear..."
      },
      {
        "id": 456,
        "stem": "Which instrument-panel warning light would show that headlights are on main beam?",
        "stem_image": null,
        "option_a": null,
        "option_a_image": "/storage/mock-test-images/Car/BB1591a.gif",
        "option_b": null,
        "option_b_image": "/storage/mock-test-images/Car/BB1591b.gif",
        "option_c": null,
        "option_c_image": "/storage/mock-test-images/Car/BB1591c.gif",
        "option_d": null,
        "option_d_image": "/storage/mock-test-images/Car/BB1591d.gif",
        "topic": "Attitude",
        "explanation": "You should be aware of all the warning lights and visual aids on the vehicle..."
      }
    ]
  }
}
```

**Notes:**
- Questions are returned WITHOUT the correct answer — the mobile app should not know the answer until submission
- If `option_a` is null but `option_a_image` is not, the answer is image-based — render the image instead of text
- Image URLs are relative to the API base URL (or absolute when using S3)
- `total_questions` may be lower than requested when the category/topic has fewer questions in the bank — always read it from the response rather than assuming 50
- Pass mark scales with test length: `passed = correct >= ceil(total_questions × 0.86)` (43/50 on a full test). Practice runs are never pass/fail (`passed: null` once completed).

---

### `POST /api/v1/student/mock-tests/{mockTest}/submit`

Submits all answers for a mock test. Scores the test, records each answer, and returns the full review with correct answers and explanations.

**Auth:** Bearer token (student role)

**URL Parameters:**

| Param | Type | Description |
|-------|------|-------------|
| mockTest | integer | The mock test ID (from the start endpoint) |

**Request Body:**

| Field | Type | Required | Validation | Description |
|-------|------|----------|------------|-------------|
| answers | array | Yes | min:1 | Array of answer objects |
| answers.*.question_id | integer | Yes | exists:mock_test_questions,id | Question ID |
| answers.*.selected_answer | string | Yes | in:A,B,C,D,a,b,c,d | Selected answer |

**Example Request:**

```json
{
  "answers": [
    { "question_id": 123, "selected_answer": "C" },
    { "question_id": 456, "selected_answer": "A" }
  ]
}
```

**Response (200):**

```json
{
  "data": {
    "id": 46,
    "category": "Car",
    "mode": "mock",
    "topic": null,
    "total_questions": 50,
    "correct_answers": 43,
    "passed": true,
    "started_at": "2026-04-14T11:00:00+00:00",
    "completed_at": "2026-04-14T11:25:00+00:00",
    "answers": [
      {
        "question_id": 123,
        "stem": "What should you do before making a U-turn?",
        "stem_image": null,
        "option_a": "Give an arm signal as well as using your indicators",
        "option_a_image": null,
        "option_b": "Check road markings to see that U-turns are permitted",
        "option_b_image": null,
        "option_c": "Look over your shoulder for a final check",
        "option_c_image": null,
        "option_d": "Select a higher gear than normal",
        "option_d_image": null,
        "topic": "Alertness",
        "selected_answer": "C",
        "correct_answer": "C",
        "is_correct": true,
        "explanation": "If you have to make a U-turn, slow down and make sure that the road is clear..."
      }
    ]
  }
}
```

**Notes:**
- `passed` reflects the proportional pass mark (≥ 86% of the test's own length; 43/50 full-length). For `mode: "practice"` tests, `passed` is always `null`.

**Error Responses:**
- `403` — Mock test does not belong to the authenticated student
- `422` — Test has already been submitted (`completed_at` is not null)

---

### `GET /api/v1/student/mock-tests/{mockTest}/review`

Returns the full review of a completed mock test, including all questions, the student's answers, correct answers, and explanations.

**Auth:** Bearer token (student role)

**URL Parameters:**

| Param | Type | Description |
|-------|------|-------------|
| mockTest | integer | The mock test ID |

**Response (200):** Same shape as the submit response (see above).

**Error Responses:**
- `403` — Mock test does not belong to the authenticated student

---

## Hazard Perception

Hazard perception video system for the student mobile app. Students watch video clips and identify developing hazards by tapping at the right moment. Each clip has 1 or 2 hazards with scored timing windows. Videos are categorised by category and topic.

**Two modes:**
- **Practice** — the student browses the full video list, picks a clip, and submits taps via `POST videos/{id}/submit`. Each attempt is standalone.
- **Test** — `POST tests/start` creates a server-side session with 14 randomly selected videos (optional `topic` filter — all HPT videos are Car category, so topic is the only filter axis). The student completes them one after another via `POST tests/{test}/videos/{video}/submit`; submitting the final video completes the test. `GET tests/{test}` serves both the resume state (in-progress) and the results view (per-video scores + recaps).

**Score counting rule:** summary `average_score` / `best_score`, the resource-dashboard hazard stats, and the `perfect_hazard` badge count **test attempts only** — a personal best in practice never counts. Activity fields (`attempts_taken`, `recent_attempts`) and `topic_performance` count both modes.

**Recap videos:** a clip may have a recap (explainer) video. Its URL is only revealed after the student completes the clip — the video list exposes just a `has_recap` boolean. The practice submit response, test results, and test-video submit response all include `recap_video_url` for completed clips.

**Scoring:** Each hazard has explicit per-score time blocks (scoring zones) stored per video — one block per score, 5 points (earliest) down to 1 point (latest). A tap inside a block scores that block's points; outside every block scores 0. Single hazard clips have a max score of 5, double hazard clips have a max score of 10. Zones are managed in the admin area and are **never sent to the client pre-attempt** (anti-cheat). After a clip is completed, the zones are revealed as `scoring_zones` in exactly the same places `recap_video_url` is revealed (practice submit response, test-video submit response, test detail breakdown) so the recap timeline can draw the 5→1 point bands.

---

#### `GET /api/v1/student/hazard-perception/videos`

**Auth required:** Yes (Bearer token — student only)

Returns all hazard perception videos grouped by category and topic. Optionally filter by category.

**Query Parameters:**

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `category` | string | No | Filter by category: `Car`, `ADI`, `Motorcycle`, `LGV-PCV` |

**Success Response:** `200 OK`
```json
{
  "data": {
    "Car": {
      "Junctions": [
        {
          "id": 1,
          "title": "Junction approach with pedestrian",
          "description": "A car approaching a T-junction with a pedestrian stepping into the road.",
          "category": "Car",
          "topic": "Junctions",
          "video_url": "hazard-perception/abc123.mp4",
          "duration_seconds": 60,
          "is_double_hazard": false,
          "thumbnail_url": null,
          "has_recap": true
        }
      ],
      "Roundabouts": [
        {
          "id": 2,
          "title": "Roundabout with cyclist",
          "description": "Approaching a roundabout with a cyclist merging from the left.",
          "category": "Car",
          "topic": "Roundabouts",
          "video_url": "hazard-perception/def456.mp4",
          "duration_seconds": 75,
          "is_double_hazard": true,
          "thumbnail_url": null,
          "has_recap": false
        }
      ]
    }
  }
}
```

**Video Object Fields:**

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Video record ID |
| `title` | string | Video title |
| `description` | string\|null | Brief scenario description |
| `category` | string | Category: Car, ADI, Motorcycle, LGV-PCV |
| `topic` | string | Topic within category |
| `video_url` | string | Path/URL to the video file |
| `duration_seconds` | integer | Video length in seconds |
| `is_double_hazard` | boolean | Whether this clip has two hazards (max score 10 instead of 5) |
| `thumbnail_url` | string\|null | Optional thumbnail image URL |
| `has_recap` | boolean | Whether a recap (explainer) video exists for this clip. The recap URL itself is only returned after the student completes the clip. |

> **Note:** Hazard scoring zones are NOT returned in this list (or anywhere else pre-attempt) — scoring is calculated server-side when the student submits response times. Zones are only revealed post-completion as `scoring_zones`, alongside `recap_video_url`.
>
> **Note:** For admin-uploaded clips, `video_url` / `thumbnail_url` (and `recap_video_url` on completion responses) are permanent public URLs on the Laravel Cloud bucket (bucket visibility is public; R2 has no per-object ACLs) — safe to cache client-side; legacy clips may return external URLs (e.g. Vimeo).

---

#### `POST /api/v1/student/hazard-perception/videos/{hazardPerceptionVideo}/submit`

**Auth required:** Yes (Bearer token — student only)

Submit all of the student's tap timestamps from the video. The mobile app sends every tap the user made during playback as an array of seconds. The backend looks up the video's scoring zones, finds the best-matching tap for each hazard, and calculates scores.

**Scoring algorithm:**
- Each hazard has explicit **scoring zones** stored per video (admin-managed, never sent pre-attempt): one time block per score, **5 points** (earliest) down to **1 point** (latest).
- A tap inside a zone scores that zone's points.
- A tap **outside** every zone = 0 points.
- If multiple taps land in zones, the **best-scoring** tap is used.
- For double hazard clips, each hazard is scored independently against its own zones (max 10 total).

**URL Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `hazardPerceptionVideo` | integer | The hazard perception video ID |

**Request Body:**

| Field | Type | Required | Validation | Description |
|-------|------|----------|------------|-------------|
| `taps` | array | Yes | array of numbers | Every tap timestamp in seconds (e.g., every time the user tapped the screen during the video) |
| `taps.*` | number | Yes | numeric, min:0 | Individual tap timestamp (seconds into the video) |

**Example Request:**
```json
{
  "taps": [3.20, 12.85, 23.50, 31.00, 45.20, 58.10]
}
```

**Success Response:** `201 Created`
```json
{
  "data": {
    "id": 1,
    "hazard_perception_video_id": 2,
    "hazard_1_response_time": "23.50",
    "hazard_1_score": 4,
    "hazard_2_response_time": "45.20",
    "hazard_2_score": 3,
    "total_score": 7,
    "completed_at": "2026-04-14T15:30:00+00:00",
    "recap_video_url": "hazard-perception/recaps/def456.mp4",
    "scoring_zones": {
      "hazard_1": [
        { "score": 5, "start": 22.0, "end": 23.1 },
        { "score": 4, "start": 23.1, "end": 24.2 },
        { "score": 3, "start": 24.2, "end": 25.3 },
        { "score": 2, "start": 25.3, "end": 26.4 },
        { "score": 1, "start": 26.4, "end": 27.5 }
      ],
      "hazard_2": [
        { "score": 5, "start": 44.0, "end": 45.1 },
        { "score": 4, "start": 45.1, "end": 46.2 },
        { "score": 3, "start": 46.2, "end": 47.3 },
        { "score": 2, "start": 47.3, "end": 48.4 },
        { "score": 1, "start": 48.4, "end": 49.5 }
      ]
    },
    "video": {
      "id": 2,
      "title": "Roundabout with cyclist",
      "description": "Approaching a roundabout with a cyclist merging from the left.",
      "category": "Car",
      "topic": "Roundabouts",
      "video_url": "hazard-perception/def456.mp4",
      "duration_seconds": 75,
      "is_double_hazard": true,
      "thumbnail_url": null,
      "has_recap": true
    }
  }
}
```

> **Note:** `hazard_1_response_time` / `hazard_2_response_time` are the specific taps the backend selected as the best match for each hazard window. They will be `null` if no tap fell within that hazard's window (score = 0).

> **Recap:** the student has just completed the clip, so `recap_video_url` is included (null if the clip has no recap). The app should offer a "watch recap" option when it is non-null.

> **Scoring zones (post-completion only):** because the attempt is locked in, the response also reveals `scoring_zones` — the 5→1 point time bands per hazard — so the recap timeline can draw the bands under the student's taps. Values are decimal seconds (2dp, same clock as `taps`), ordered 5 → 1. `hazard_2` is `null` for single-hazard clips. Bands are contiguous but treat each `start`/`end` as authoritative — do not assume equal widths. These zones are NEVER available before the clip is submitted.

**Attempt Object Fields:**

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Attempt record ID |
| `hazard_perception_video_id` | integer | The video this attempt is for |
| `hazard_1_response_time` | string\|null | The best-matching tap for hazard 1 (null if no tap hit the window) |
| `hazard_1_score` | integer | Score 0-5 for hazard 1 |
| `hazard_2_response_time` | string\|null | The best-matching tap for hazard 2 (null if single hazard or no tap hit the window) |
| `hazard_2_score` | integer\|null | Score 0-5 for hazard 2 (null if single hazard clip) |
| `total_score` | integer | Combined score (max 5 single, max 10 double) |
| `completed_at` | string | ISO 8601 timestamp |
| `recap_video_url` | string\|null | Recap video URL (null = no recap for this clip). Only present when the response includes the video (practice submit, test detail). |
| `scoring_zones` | object | Post-completion reveal of the hazard timing bands: `hazard_1` / `hazard_2`, each an array of `{ score, start, end }` (decimal seconds, score 5 → 1) or `null` when that hazard doesn't exist. Present in the same responses as `recap_video_url`. |
| `video` | object | The video object (present on practice submit and in test contexts) |

**Error Response (validation):** `422 Unprocessable Entity`

> **Practice attempts never count toward score stats** — summary `average_score`/`best_score`, dashboard stats, and the `perfect_hazard` badge are computed from test attempts only.

---

#### `GET /api/v1/student/hazard-perception/summary`

**Auth required:** Yes (Bearer token — student only)

Returns the student's hazard perception performance summary. Optionally filter by category.

**Score stats count TEST attempts only** — `average_score` and `best_score` are computed from attempts made within a test session; practice runs never set a personal best. `attempts_taken` and `recent_attempts` count both modes (activity), and `topic_performance` deliberately counts both (weak-areas learning signal — same exception as mock tests).

**Query Parameters:**

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `category` | string | No | Filter by category: `Car`, `ADI`, `Motorcycle`, `LGV-PCV` |

**Success Response:** `200 OK`
```json
{
  "data": {
    "attempts_taken": 15,
    "average_score": 3.8,
    "best_score": 5,
    "tests_taken": 2,
    "best_test_score": 48,
    "best_test_max_score": 70,
    "recent_attempts": [
      {
        "id": 15,
        "hazard_perception_video_id": 8,
        "hazard_1_response_time": "18.30",
        "hazard_1_score": 5,
        "hazard_2_response_time": null,
        "hazard_2_score": null,
        "total_score": 5,
        "completed_at": "2026-04-14T15:00:00+00:00"
      }
    ],
    "topic_performance": [
      {
        "topic": "Junctions",
        "total_attempts": 5,
        "average_score": 4.2
      },
      {
        "topic": "Roundabouts",
        "total_attempts": 3,
        "average_score": 3.0
      }
    ]
  }
}
```

**Summary Object Fields:**

| Field | Type | Description |
|-------|------|-------------|
| `attempts_taken` | integer | Total completed attempts (practice + test) |
| `average_score` | number | Average per-clip score across TEST attempts only (`0` if no tests yet) |
| `best_score` | integer | Highest single-clip score from TEST attempts only (`0` if no tests yet) |
| `tests_taken` | integer | Number of completed test sessions |
| `best_test_score` | integer | Highest completed-test `total_score` |
| `best_test_max_score` | integer | Highest completed-test `max_score` (denominator for `best_test_score` — varies with double-hazard mix) |
| `recent_attempts` | array | Last 10 completed attempts, both modes (most recent first) |
| `topic_performance` | array | Per-topic breakdown with attempt count and average score (counts both modes — weak-areas signal) |

---

#### `GET /api/v1/student/hazard-perception/tests`

**Auth required:** Yes (Bearer token — student only)

Paginated history of the student's **completed** hazard perception tests, newest first. In-progress tests are not listed (resume them via `GET tests/{id}` using the ID held by the app).

**Query Parameters:**

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `topic` | string | No | Filter by the topic the test was generated with (max 100 chars) |
| `per_page` | integer | No | Items per page, 1–100 (default `20`) |
| `page` | integer | No | Page number (default `1`) |

**Success Response:** `200 OK` — Laravel standard pagination (`data`, `links`, `meta`)
```json
{
  "data": [
    {
      "id": 4,
      "topic": null,
      "total_videos": 14,
      "is_complete": true,
      "total_score": 48,
      "max_score": 70,
      "started_at": "2026-07-14T10:00:00+00:00",
      "completed_at": "2026-07-14T10:22:41+00:00"
    }
  ],
  "links": { "first": "…", "last": "…", "prev": null, "next": null },
  "meta": { "current_page": 1, "last_page": 1, "per_page": 20, "total": 1 }
}
```

> History items are the header shape only — no `videos` / `next_video`. Fetch `GET tests/{id}` for the full per-video breakdown and recaps.

---

#### `POST /api/v1/student/hazard-perception/tests/start`

**Auth required:** Yes (Bearer token — student only)

Starts a test session: the server randomly selects **14** videos (`config('hazard_perception.videos_per_test')`, env `HAZARD_PERCEPTION_TEST_VIDEOS`) and fixes their playback order. The selection is persisted server-side, so the test can be resumed and cannot be re-rolled. If the (topic-filtered) bank holds fewer than 14 videos, the test uses every available video (`total_videos` reflects the real count); if it holds none, a `422` is returned.

**Request Body:**

| Field | Type | Required | Validation | Description |
|-------|------|----------|------------|-------------|
| `topic` | string | No | max:100 | Restrict the random selection to one topic (e.g. `Roundabouts`). All HPT videos are Car category, so topic is the only filter axis. |

**Success Response:** `201 Created`
```json
{
  "data": {
    "id": 5,
    "topic": null,
    "total_videos": 14,
    "is_complete": false,
    "completed_videos": 0,
    "total_score": 0,
    "max_score": 70,
    "started_at": "2026-07-14T11:00:00+00:00",
    "completed_at": null,
    "videos": [
      {
        "position": 1,
        "max_score": 5,
        "video": {
          "id": 1,
          "title": "Junction approach with pedestrian",
          "description": "A car approaching a T-junction with a pedestrian stepping into the road.",
          "category": "Car",
          "topic": "Junctions",
          "video_url": "hazard-perception/abc123.mp4",
          "duration_seconds": 60,
          "is_double_hazard": false,
          "thumbnail_url": null,
          "has_recap": true
        },
        "attempt": null,
        "recap_video_url": null,
        "scoring_zones": null
      }
    ],
    "next_video": {
      "id": 1,
      "title": "Junction approach with pedestrian",
      "category": "Car",
      "topic": "Junctions",
      "video_url": "hazard-perception/abc123.mp4",
      "duration_seconds": 60,
      "is_double_hazard": false,
      "thumbnail_url": null,
      "has_recap": true
    }
  }
}
```

**Test Object Fields:**

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Test session ID |
| `topic` | string\|null | Topic filter used at start (null = whole bank) |
| `total_videos` | integer | Number of clips in the test |
| `is_complete` | boolean | Whether the final video has been submitted |
| `completed_videos` | integer | Clips submitted so far (only present with the full breakdown) |
| `total_score` | integer | Running score while in progress; final rolled-up score once complete |
| `max_score` | integer | Fixed at start: 5 per single-hazard clip + 10 per double |
| `started_at` / `completed_at` | string\|null | ISO 8601 timestamps |
| `videos` | array | Per-video breakdown in playback order (see below) — start/detail/submit responses only |
| `next_video` | object\|null | The first unattempted video (in-progress tests only) — drives the "one after another" flow |

**Per-video breakdown item:**

| Field | Type | Description |
|-------|------|-------------|
| `position` | integer | 1-based playback order |
| `max_score` | integer | 5 (single hazard) or 10 (double) |
| `video` | object | Video object (no timing windows, `has_recap` flag) |
| `attempt` | object\|null | The attempt for this clip within this test (null = not yet played) |
| `recap_video_url` | string\|null | Recap URL — only non-null once the clip has been completed in this test AND the clip has a recap |
| `scoring_zones` | object\|null | Timing bands (`hazard_1` / `hazard_2` arrays of `{ score, start, end }`, decimal seconds, 5 → 1) — `null` until the clip has been completed in this test (same reveal rule as `recap_video_url`) |

**Error Response:** `422 Unprocessable Entity` — no videos available (empty bank or unknown topic).

---

#### `GET /api/v1/student/hazard-perception/tests/{hazardPerceptionTest}`

**Auth required:** Yes (Bearer token — student only, must own the test)

Returns the full test state — the same shape as the start response. Serves two purposes:

- **Resume** (in progress): `next_video` tells the app which clip to play next; `completed_videos` / running `total_score` drive the progress UI.
- **Results** (complete): the per-video breakdown lists every clip's score, and the student can manually pick any completed video and watch its recap via `recap_video_url`, with `scoring_zones` available to draw the timing bands on the recap timeline.

**Success Response:** `200 OK` — Test Object (see Start Test) with `videos` breakdown and, when in progress, `next_video`.

**Error Responses:**
- `403 Forbidden` — test belongs to another student.
- `404 Not Found` — unknown test ID.

---

#### `POST /api/v1/student/hazard-perception/tests/{hazardPerceptionTest}/videos/{hazardPerceptionVideo}/submit`

**Auth required:** Yes (Bearer token — student only, must own the test)

Scores one clip within a test session. Identical tap scoring to the practice submit. Submitting the last remaining clip completes the test (`completed_at` set, `total_score` rolled up).

**URL Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `hazardPerceptionTest` | integer | The test session ID |
| `hazardPerceptionVideo` | integer | The video being submitted — must be part of the test and not yet attempted in it |

**Request Body:** same as the practice submit — `taps` (array of numbers, seconds into the video).

**Success Response:** `201 Created`
```json
{
  "data": {
    "attempt": {
      "id": 31,
      "hazard_perception_video_id": 1,
      "hazard_1_response_time": "18.30",
      "hazard_1_score": 5,
      "hazard_2_response_time": null,
      "hazard_2_score": null,
      "total_score": 5,
      "completed_at": "2026-07-14T11:03:10+00:00",
      "recap_video_url": "hazard-perception/recaps/abc123.mp4",
      "scoring_zones": {
        "hazard_1": [ { "score": 5, "start": 17.2, "end": 18.4 }, { "…": "… down to score 1 …" } ],
        "hazard_2": null
      },
      "video": { "id": 1, "title": "Junction approach with pedestrian", "…": "…" }
    },
    "test": {
      "id": 5,
      "total_videos": 14,
      "is_complete": false,
      "completed_videos": 1,
      "total_score": 5,
      "max_score": 70,
      "videos": [ "… full per-video breakdown …" ],
      "next_video": { "id": 7, "…": "…" }
    }
  }
}
```

> The updated `test` object is returned with every submission — the app can drive the whole flow from it: play `next_video` until `is_complete` is true, then show the breakdown as the results screen.

**Error Responses:**
- `403 Forbidden` — test belongs to another student.
- `422 Unprocessable Entity` — test already completed, video not part of this test, or video already attempted in this test.

---

### Student Activity Log

---

#### `GET /api/v1/student/activity-logs`

**Auth required:** Yes (Bearer token — student only)

Returns paginated activity log entries for the authenticated student, newest first. The student is resolved from the token — no ID in the URL.

Entries are written automatically by the backend (lesson events, bookings, payments, notes, messages, notifications, profile changes, etc.) — this endpoint is read-only.

**Query Parameters:**

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `category` | string | No | Filter by category. Common values: `lesson`, `booking`, `payment`, `note`, `message`, `notification`, `profile`. Pass `all` or omit for no filter. |
| `search` | string | No | Case-insensitive substring match on the `message` or `display_message` fields. |
| `page` | integer | No | Page number (default `1`). Laravel standard pagination. |
| `per_page` | integer | No | Items per page (default `20`). |

**Request Body:** None

**Success Response:** `200 OK`
```json
{
  "data": [
    {
      "id": 482,
      "category": "payment",
      "message": "Paid £199.99 for 5-hour lesson package",
      "display_message": "Paid £199.99 for 5-hour lesson package",
      "metadata": {
        "invoice_url": "https://invoice.stripe.com/i/acct_xxx/test_xxx",
        "amount_pence": 19999,
        "order_id": 37
      },
      "created_at": "2026-04-20T14:12:05+00:00"
    },
    {
      "id": 481,
      "category": "lesson",
      "message": "Lesson completed with John Smith",
      "display_message": "Lesson completed with John Smith",
      "metadata": {
        "lesson_id": 204,
        "duration_minutes": 60
      },
      "created_at": "2026-04-20T10:45:00+00:00"
    },
    {
      "id": 480,
      "category": "message",
      "message": "Message sent to Sam: I am on my way",
      "display_message": "I am on my way",
      "metadata": null,
      "created_at": "2026-04-19T16:30:12+00:00"
    }
  ],
  "links": {
    "first": "https://drivecrm.test/api/v1/student/activity-logs?page=1",
    "last": "https://drivecrm.test/api/v1/student/activity-logs?page=8",
    "prev": null,
    "next": "https://drivecrm.test/api/v1/student/activity-logs?page=2"
  },
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 8,
    "path": "https://drivecrm.test/api/v1/student/activity-logs",
    "per_page": 20,
    "to": 20,
    "total": 156
  }
}
```

**Activity Log Object Fields:**

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Activity log record ID |
| `category` | string | Category bucket (e.g. `lesson`, `booking`, `payment`, `note`, `message`, `notification`, `profile`). Use for grouping / filtering in the UI. |
| `message` | string | Full audit description of the event — self-contained (who, what, to whom). |
| `display_message` | string | Short user-friendly description for UI timelines. Server falls back to `message` when no dedicated display text exists, so this field is always populated — **prefer this field when rendering**. |
| `metadata` | object\|null | Extra context keyed per category (e.g. `invoice_url`, `lesson_id`, `amount_pence`). Shape is not fixed — treat as opaque and check for keys you need. |
| `created_at` | string | ISO 8601 timestamp of when the event was logged. |

> **Pagination:** Response follows Laravel's standard `AnonymousResourceCollection` format (`data`, `links`, `meta`). Use `meta.current_page` / `meta.last_page` to drive load-more.

---

## Progress Tracker

Each instructor owns a personal framework of driving-skill categories and subcategories (seeded from `config/progress_tracker.php` on instructor creation). Instructors score their students 1–5 on each subcategory. Scores overwrite in place (no history kept). Soft-deleted subcategories are hidden from new scoring but still returned in the payload (with `archived: true`) if the student has an existing score against them, so the app can render past progress read-only.

The 1–5 scale labels are returned in the top-level `score_labels` field on every response:

```json
{
  "1": "Introduced",
  "2": "Instructed",
  "3": "Prompted",
  "4": "Seldom prompted",
  "5": "Independent"
}
```

### GET `/api/v1/student/progress`

Returns the authenticated student's progress across their instructor's framework.

**Auth:** Bearer token (student role). Fails with 404 if the authenticated user has no student profile.

**Response 200:**

```json
{
  "data": [
    {
      "id": 3,
      "name": "Junctions",
      "sort_order": 2,
      "subcategories": [
        { "id": 17, "name": "Left Turn", "sort_order": 0, "score": 4, "archived": false },
        { "id": 18, "name": "Right Turn", "sort_order": 1, "score": 3, "archived": false },
        { "id": 19, "name": "Emerging", "sort_order": 2, "score": null, "archived": false }
      ]
    }
  ],
  "score_labels": { "1": "Introduced", "2": "Instructed", "3": "Prompted", "4": "Seldom prompted", "5": "Independent" }
}
```

`score` is `null` when the student has not yet been scored on that subcategory.

### GET `/api/v1/instructor/students/{student}/progress`

Returns a specific student's progress for the authenticated instructor.

**Auth:** Bearer token (instructor role). Returns 403 if the target student is not taught by this instructor.

**Response:** Identical shape to `GET /api/v1/student/progress`.

### POST `/api/v1/instructor/students/{student}/progress`

Bulk-upserts scores for a student. One request per save click (payload holds every changed score at once).

**Auth:** Bearer token (instructor role). Returns 403 if the target student is not taught by this instructor.

**Request body:**

```json
{
  "scores": [
    { "progress_subcategory_id": 17, "score": 4 },
    { "progress_subcategory_id": 18, "score": 3 }
  ]
}
```

**Validation:**
- `scores` — required array, min 1 entry.
- `scores.*.progress_subcategory_id` — required, must exist in `progress_subcategories`.
- `scores.*.score` — required integer between 1 and 5.

**Silent filtering:** Entries whose subcategory is soft-deleted or belongs to a different instructor are silently skipped (not an error). The mobile app shouldn't attempt to POST archived items, but the server defends either way.

**Response 200:** Same shape as `GET /api/v1/instructor/students/{student}/progress` — returns the full refreshed progress payload so the app can replace its local state without a second round-trip.

---

## Changelog

| Date | Change | Endpoints Affected |
|------|--------|--------------------|
| 2026-03-14 | Initial API documentation created | Auth (login, logout, user) |
| 2026-03-15 | Added student and instructor registration endpoints | Auth (register/student, register/instructor) |
| 2026-03-17 | Added `profile` object to all user responses (role-specific data) | Auth (login, user, register/student, register/instructor) |
| 2026-03-17 | Login now requires `role` field; rejects role mismatches | Auth (login) |
| 2026-03-17 | Added grouped students endpoint for instructors | Instructor (students) |
| 2026-03-17 | Added individual student record endpoint with access policy | Student (show) |
| 2026-03-17 | Added student lessons list and lesson detail endpoints with access policy | Student (lessons index, lessons show) |
| 2026-03-17 | Added card_status, has_reflective_log, resources_count, payment_status to lesson list | Student (lessons index) |
| 2026-03-17 | Added card_status, reflective_log, resources, has_reflective_log to lesson detail | Student (lessons show) |
| 2026-03-17 | Fixed authorize bug in StudentLessonController (Gate::authorize) | Student (lessons index, lessons show) |
| 2026-03-19 | Added student create, update, and delete endpoints with policy enforcement | Student (store, update, destroy) |
| 2026-03-23 | Full API documentation audit — added all missing endpoints and fixed broken sections | All endpoints |
| 2026-03-23 | Student creation now creates a User account with temp password and sends welcome email; email field now required and unique | Student (store) |
| 2026-03-23 | DELETE student endpoint changed from hard delete (204) to soft remove (200) — sets instructor_id to null, preserves student data | Student (destroy) |
| 2026-03-24 | Added stub endpoints for instructor on-way and arrived notifications (activity log only, push TBD) | Instructor (notify-on-way, notify-arrived) |
| 2026-03-24 | Added update and delete endpoints for student notes (PUT and DELETE with soft delete) | Student Notes (update, destroy) |
| 2026-03-24 | Added calendar management API — GET (with available_only filter), POST (create with all options: travel, recurrence, practical test), DELETE (single or future recurring) | Instructor Calendar (index, store, destroy) |
| 2026-03-24 | Added package pricing endpoint — returns full fee breakdown (booking fee, digital fee per lesson, promo discounts, totals) as raw numeric values for mobile consumption | Package Pricing (show) |
| 2026-03-24 | Fixed Stripe charge amount — now includes booking fee (£19.99) + digital fees (£3.99 × lessons) in the total sent to Stripe. Added `booking_fee_pence`, `digital_fee_pence`, `total_price_pence` to order response. | Orders (store), Checkout |
| 2026-03-25 | Extended messages API for student mobile app — added `GET conversations/instructor` (auto-resolves instructor from student record), made `recipient_id` optional for students on `POST /messages` (auto-resolves to assigned instructor) | Messages (conversations/instructor, store) |
| 2026-03-30 | Added confirmation email for weekly and upfront API orders — weekly orders send email on creation, upfront orders send email after checkout verification. Matches web onboarding behaviour. Documented weekly payment flow in Orders endpoint. | Orders (store), Checkout (verify) |
| 2026-03-30 | Added mileage update endpoint for instructors — PATCH to record miles driven per lesson | Instructor Lessons (mileage) |
| 2026-03-31 | Added delete and set-default endpoints for student pickup points — reuses existing web Actions | Pickup Points (destroy, default) |
| 2026-03-31 | Added create and update endpoints for instructor packages — reuses existing CreateInstructorPackageAction and UpdatePackageAction, with ownership check on update | Instructor Packages (store, update) |
| 2026-03-31 | Added instructor finances API — CRUD endpoints for recording payments and expenses, with recurring support (weekly/monthly/yearly) | Instructor Finances (index, store, update, destroy) |
| 2026-03-31 | Added `status` as an updatable field on PUT students endpoint — accepts: active, inactive, on_hold, passed, failed, completed | Student (update) |
| 2026-04-06 | Added `password_change_required` field to users table and all user responses. Added `POST /api/v1/auth/change-password` endpoint for forced password change flow. Flag is set when temporary passwords are issued (instructor-created pupils, onboarding, admin resets) and cleared on password change. | Auth (login, user, change-password), User responses |
| 2026-03-31 | Upfront payment no longer returns `checkout_url` — instead emails the Stripe payment link to the student (or contact person). API response confirms email was sent. | Orders (store) |
| 2026-04-06 | Added student-to-instructor attach endpoint — student submits instructor PIN to link themselves. Requires `pin` column on instructors table (migration included). | Students (attach) |
| 2026-04-07 | Added student-scoped booking endpoints — `GET /student/packages` and `GET /student/calendar/items` expose the attached instructor's packages and available slots so the mobile app can render the student booking sheet. Student calendar endpoint always filters to available, non-draft slots. | Student Booking (packages, calendar/items) |
| 2026-04-07 | Upfront order creation now returns `checkout_url` when the request is student-initiated (mobile app loads it in an in-app browser) instead of emailing the payment link. Instructor-initiated upfront orders still email the link as before. | Orders (store) |
| 2026-04-08 | `POST /api/v1/students/attach` now returns a JSON object containing a randomly selected thank-you message (1 of 5) and the attached instructor's `id`, `name`, and `avatar` URL — replaces the previous `true` response. | Students (attach) |
| 2026-04-10 | Enhanced student lessons endpoint with query parameters: `status`, `from_date`, `sort`, `limit` for filtering/sorting/limiting. Added `instructor_avatar` field to lesson list responses. | Student Lessons (index) |
| 2026-04-10 | Added `GET /student/instructor` — returns attached instructor's public profile (name, bio, avatar). Returns 422 if no instructor attached. | Student Home (instructor) |
| 2026-04-10 | Added `GET /student/dashboard` — returns aggregated student dashboard data. Currently includes practice hours (completed vs total, derived from lesson durations). Designed to be extended with future sections. | Student Home (dashboard) |
| 2026-04-14 | Documented `POST /api/v1/push-token` endpoint — stores Expo push token on user record for push notification delivery. Accepts `expo_push_token` (must match `ExponentPushToken[...]` format). | Push Notifications (push-token) |
| 2026-04-14 | Added student resources API — `GET /student/resources` returns full folder tree with published resources (annotated with `is_suggested` and `is_watched` booleans) plus a flat `my_resources` array derived from `lesson_resource` pivot. `GET /student/resources/{resource}` returns single resource with video_url or signed S3 file_url. `POST /student/resources/{resource}/watched` marks a resource as watched (idempotent). New `resource_watches` table tracks watched state. | Student Resources (index, show, watched) |
| 2026-04-14 | Added `GET /student/resource-summary` — aggregated dashboard for Resources tab. Returns recent activity (last 10 watched), stats (total/watched counts, hardcoded mock test & hazard perception scores), per-folder study progress, recommended resources (from lesson sign-offs, unwatched first), and a random study tip from 20 seeded tips. | Student Resources (resource-summary) |
| 2026-04-14 | Extended `GET /student/dashboard` — now includes `suggested_resources` array alongside `practice_hours`. Uses existing `getMyResources()` from ResourceApiService to return resources suggested via lesson sign-offs, each with `is_watched` status. | Student Home (dashboard) |
| 2026-04-14 | Added hazard perception system — `GET /student/hazard-perception/videos` returns all clips grouped by category/topic. `POST /student/hazard-perception/videos/{id}/submit` records student response times and calculates 5-band scores per hazard. `GET /student/hazard-perception/summary` returns performance stats (attempts taken, avg/best score, per-topic breakdown). Supports double hazard clips (max 10 points). New tables: `hazard_perception_videos`, `hazard_perception_attempts`. | Hazard Perception (videos, submit, summary) |
| 2026-04-14 | Added mock test system — `GET /student/mock-tests/summary` returns dashboard stats (tests taken, avg score, pass count, last 5 scores, random tip, per-category performance). `POST /student/mock-tests/start` generates 50 random questions. `POST /student/mock-tests/{id}/submit` scores and records all answers. `GET /student/mock-tests/{id}/review` returns full test review with correct answers and explanations. New tables: `mock_test_questions` (2,923 questions), `mock_tests`, `mock_test_answers`. | Mock Tests (summary, start, submit, review) |
| 2026-04-21 | Added student activity log API — `GET /api/v1/student/activity-logs` exposes the existing `activity_logs` table for the mobile app. Student is resolved from the token (no ID in URL). Supports `category` / `search` / `page` / `per_page` query params. Read-only — activity entries are still written exclusively by the backend via `LogActivityAction`. | Student Activity Log (index) |
| 2026-04-21 | Extended `GET /student/resource-summary` — replaced hardcoded mock-test/hazard stats with live aggregates; split `total_resources` into `total_videos` + `total_files`; added `mock_tests_taken` and `hazard_attempts_taken`; normalised hazard average to a /5 scale (double-hazard scores halved before averaging); added `badges` object with earned/locked state + progress for First Test, Top Score, 7 Day Streak, and Expert. Streak badge, once earned, stays earned regardless of later gaps. | Student Resources (resource-summary) |
| 2026-04-22 | Added `audience` flag to resources (`student` or `instructor`). `GET /api/v1/resources` accepts `?audience=student\|instructor` (omit for all) and returns `audience` on every resource. All `/api/v1/student/...` resource endpoints are hard-filtered server-side to `audience=student` (folder tree, single resource, my_resources, random fallback, summary stats, Expert badge denominator). Admin upload/edit requires an audience; CSV import template gains an `audience` column. | Resources (index), Student Resources (index, show, summary) |
| 2026-04-22 | Added `GET /api/v1/resources/{resource}` — instructor-accessible single-resource endpoint. Reuses the 30-minute signed S3 URL logic from `GET /api/v1/student/resources/{resource}` but is not student-scoped: no `is_watched` / `is_suggested` fields, no policy restricting to students. 404 on unpublished resources. | Resources (show) |
| 2026-04-22 | Added progress-tracker API — instructors score their students 1–5 on driving-skill subcategories (framework is per-instructor, editable via admin). `GET /api/v1/student/progress` returns own scores; `GET /api/v1/instructor/students/{student}/progress` returns a specific student's scores; `POST` of the same URL bulk-upserts scores (scores overwrite — no history). Soft-deleted subcategories with existing scores are returned with `archived: true` for read-only display. New tables: `progress_categories`, `progress_subcategories`, `student_progress`. | Progress Tracker (student/progress, instructor/students/.../progress) |
| 2026-04-24 | Extended instructor finances API with `category` (type-gated, config-backed), `payment_method`, and receipt attachment. Added `GET /finances/config` (dropdown options for the app to cache), `GET /finances/summary` (overview with stats + full-range finances & mileage for a date range, default last 30 days), `GET /finances/{finance}` (single-record detail), `POST`/`DELETE /finances/{finance}/receipt` (multipart receipt upload + removal on private S3, 20-min signed URLs). List endpoint is now cursor-paginated with `type`/`from`/`to`/`per_page` filters. Added full instructor mileage API (`GET/POST /mileage`, `GET/PUT/DELETE /mileage/{mileageLog}`) — mileage is an independent ledger from finances (not linked to fuel expenses). | Instructor Finances (all), Instructor Mileage (all) |
| 2026-04-27 | `unavailability_reason` on calendar items is now fully optional — instructors can save an unavailable diary entry without entering a reason. Field still accepts up to 500 chars when supplied. | Instructor Calendar (store, update) |
| 2026-04-27 | Weekly-payment invoice + email is now event-driven: the first invoice is issued immediately at booking, and each subsequent invoice is issued immediately when the previous lesson is signed off. The hourly `lessons:send-invoices` cron has been unscheduled — the command is retained as a manual fallback only. No request/response shape changed; only documented side-effects updated on `POST /students/{student}/lessons/{lesson}/sign-off` and the weekly-payment booking flow. | Booking Flow (weekly), Lesson Sign-Off |
| 2026-04-27 | Push notifications are now queued additively alongside existing emails for two events: (1) new in-app messages — push is queued for the recipient when they have a registered Expo token; (2) weekly-payment reminders — push is queued for the student's user on every event-driven send (booking-time, on prior-lesson sign-off, and the manual fallback command), again only when an Expo token is present. Email + in-app delivery is unchanged and unaffected by push outcome. No request/response shape changes; documented in the Push Notifications section. | Push Notifications, Booking Flow (weekly), Lesson Sign-Off, Messages (any send) |
| 2026-04-27 | Widened the allowed diary time window from `08:00`–`18:00` to `06:00`–`21:00`. `start_time` must now be ≥ `06:00` and `end_time` ≤ `21:00` on `POST /api/v1/instructor/calendar/items` (and the matching web Form Requests). Bounds are sourced from `config/diary.php`; frontend mirror is `resources/js/lib/diary-hours.ts`. | Instructor Calendar (store) |
| 2026-04-28 | Added pickup-point update endpoint — closes the last missing CRUD on student pickup points. Reuses existing `UpdatePickupPointAction`, `UpdatePickupPointRequest`, `StudentPickupPointResource`, and the dual-role `PickupPointPolicy`. Postcode is re-geocoded only when it changes; setting `is_default: true` unsets any other default for the student. Response shape matches POST exactly. | Pickup Points (update) |
| 2026-04-28 | Added `student_lesson_number` field to lesson responses — a per-student running lesson number (starts at 1, increments across all the student's orders, immutable after assignment). Now exposed on `GET /api/v1/students/{student}/lessons`, `GET /api/v1/students/{student}/lessons/{lesson}`, and `GET /api/v1/instructor/lessons/{date}`. The internal `id` is retained for routing/internal references; `student_lesson_number` is the user-facing reference for support queries. Backed by a new `lessons.student_lesson_number` column populated via backfill migration. | Student Lessons (index, show), Instructor Lessons (day) |
| 2026-04-28 | Added `pin` field to the instructor profile object — surfaces the instructor's attach PIN (the same PIN students enter on `POST /api/v1/students/attach`) so the mobile app can display it after the instructor logs in. Returned on every endpoint that already returns the instructor profile object: login, `/auth/user`, instructor registration, `PUT /instructor/profile`, and the profile-picture upload/delete endpoints. | Auth (login, user, register/instructor), Instructor (profile, profile/picture) |
| 2026-05-19 | Vehicles exposed to the mobile API (Phase 6/7 — HMRC MTD). Added `vehicle_id` to the finance + mileage object, POST, and PUT (validated to belong to the authenticated instructor). Extended `/finances/config` with `category_meta` (per-slug `method_dependent` / `claimable` / `selectable_in_picker` / `itsa_bucket` flags) and an embedded active `vehicles` list. Added read-only `GET /api/v1/instructor/vehicles` (with optional `?include_disposed=1`) for the expense form's vehicle picker. Vehicle CRUD remains web-only in v1 — the app can read but not edit. | Finances (config, store, update), Finance object, Mileage (store, update), Mileage object, Vehicles (new) |
| 2026-06-17 | Widened the diary time window from `06:00`–`21:00` to a full midnight-to-midnight day. `start_time` must now be ≥ `00:00` and `end_time` ≤ `23:59` on `POST /api/v1/instructor/calendar/items` (and the matching web Form Requests). The visible admin grid renders all 48 half-hour rows; the bookable upper bound is `23:59` because HH:MM cannot represent `24:00`, so the latest 15-min start for a 2-hour lesson is `21:45` (end `23:45`). Bounds sourced from `config/diary.php`; frontend mirror is `resources/js/lib/diary-hours.ts`. | Instructor Calendar (store) |
| 2026-06-26 | Added `POST /api/v1/students/{student}/resend-invite` — re-sends the app login invite (welcome email) to a student. Issues a fresh temporary password, sets `password_change_required`, and re-sends `WelcomeStudentNotification`. Authorised via the student `update` policy (assigned instructor only). Reuses the shared `StudentService::resendInvite()` → `ResendStudentInviteAction`, which also powers the web `POST /students/{student}/resend-invite` route surfaced as a per-pupil "Resend Invite" button on the instructor Active Pupils tab. | Students (resend-invite) |
| 2026-06-26 | `PUT /api/v1/instructor/profile` now accepts `phone` (nullable string, max 20) — instructors can update their mobile/contact number. `phone` is also now returned in the instructor profile object on every endpoint that serializes it (login, `/auth/user`, register/instructor, `PUT /instructor/profile`, profile-picture upload/delete) via the shared `InstructorProfileResource`. | Instructor (profile), Instructor profile object (all) |
| 2026-06-26 | Added `app_last_active_at` (ISO 8601 or `null`) to `StudentResource` — surfaces the student's last authenticated app activity on every endpoint that returns a student object (`GET /instructor/students`, `GET/POST/PUT/DELETE /students/{student}`, profile-picture endpoints). `null` means the pupil has never opened the app; use this (not `has_app`, which only means "account exists") to gate "resend invite" UIs. | Student object (all student-returning endpoints) |
| 2026-06-26 | `POST /api/v1/instructor/calendar/items` (and the matching web `POST /instructors/{instructor}/calendar/items`) now accepts an optional `student_id` (nullable integer, `exists:students,id`). When supplied with `is_practical_test=true`, the booked test `date` is carried over to that student's `book_practical_test` checklist item — its `date` is set and the item is marked checked. Ignored for non-practical slots. | Instructor Calendar (store) |
| 2026-06-26 | `student_id` is now **persisted** on `calendar_items` (new nullable FK → `students`, `ON DELETE SET NULL`) for practical-test slots, replacing the earlier transient handling. As a result, deleting a practical-test slot — `DELETE /api/v1/instructor/calendar/items/{calendarItem}` and the web `DELETE /instructors/{instructor}/calendar/items/{calendarItem}` — now also clears the assigned student's `book_practical_test` checklist item (`date` nulled, item unchecked), the inverse of the create-time sync. | Instructor Calendar (store, destroy) |
| 2026-06-26 | Added `PUT /api/v1/instructor/calendar/items/{calendarItem}` — move / edit / reschedule a calendar item, mirroring the admin schedule edit flow. Single mode moves or edits one slot (syncs a booked lesson's date/time and sends `LessonRescheduledNotification`); `apply_to_future_in_order=true` bulk-reschedules the whole booking (the lesson plus every future un-signed-off lesson in the same order) and sends `LessonsBulkRescheduled{Student,Instructor}Notification`. Reuses the same `InstructorService::updateCalendarItem` + `MoveLessonAndFutureSiblingsAction` as the web UI — no parallel logic. Response is a `CalendarItemResource` with `mode` (`single`/`bulk`) and, for bulk, `moved_count`. `travel_time_minutes` accepts `0` (remove) in addition to `15/30/45`. Items with booked lessons can be moved but not deleted. | Instructor Calendar (update) |
| 2026-06-26 | `GET /api/v1/instructor/calendar/items` now returns booking-context fields on every item — `lesson_id`, `order_id`, `student_name`, `is_paid`, `amount_pence`, `mileage`, `future_siblings_count` — so the app can drive the status-dependent edit UI (paid lessons → reschedule-only; `future_siblings_count > 0` → "move this one / the whole booking" prompt). Populated for `booked`/`completed` items; `null`/`0` for availability slots. The endpoint now eager-loads the lesson/order/payment relations the resource needs. | Instructor Calendar (index) |
| 2026-06-26 | `GET /api/v1/instructor/calendar/items` `student_name` is now also populated for `draft` (upfront, awaiting payment) and `reserved` (weekly) slots, so the app can label a pending hold with who it's reserved for. The other booking-context fields stay `null`/`0` for draft/reserved. (Draft items require `available_only=false&exclude_drafts=false`.) | Instructor Calendar (index) |
| 2026-06-26 | `GET /api/v1/instructor/lessons/{date}` now **excludes `cancelled` lessons** (it already excluded `draft`). A cancelled lesson's calendar slot is freed, so it must not show in the instructor's day view — this brings the app in line with the admin diary, which never displays cancelled lessons. Returned `status` will be `pending` or `completed`. | Instructor (lessons by date) |
| 2026-06-26 | `GET /api/v1/instructor/calendar/items` booking-context fields (`lesson_id`, `order_id`, `is_paid`, `amount_pence`, `mileage`, `future_siblings_count`) are now populated for `draft` and `reserved` slots too — previously `booked`/`completed` only. This gives the app full parity so the unified move / cancel "this one / and all future" prompt works across the whole booking family. `is_paid` correctly returns `false` for `draft` (upfront awaiting payment). Same change applied to the admin web diary (`GetInstructorCalendarAction`) so both UIs behave identically. | Instructor Calendar (index) |
| 2026-06-26 | `DELETE /api/v1/instructor/calendar/items/{calendarItem}` now **cancels bookings** instead of blocking them. When the target slot has a lesson attached (draft/reserved/booked), the request must include a `reason` and `scope` (`single` = this lesson, `future` = this + all future un-signed-off lessons in the booking). Cancelled lessons are kept for history (`status = cancelled`), their diary slots/travel blocks are freed, future weekly invoices stop, and the student is emailed. Paid lessons trigger a Head Office refund-required email (no automatic Stripe refund). Response adds `cancelled_count` + `refund_required_count`. Availability-slot deletes are unchanged. Mirrored on the web `DELETE /instructors/{instructor}/calendar/items/{calendarItem}`. Reuses `InstructorService::cancelBooking` + `CancelBookingAction`. | Instructor Calendar (destroy) |
| 2026-06-26 | `GET /api/v1/students/{student}/lessons` now accepts `include_drafts` (boolean, default `false`). When `true`, **draft** (upfront booking awaiting payment) lessons are included — returned with `status: "draft"` and a new `card_status` value `draft`. Off by default so student-facing views are unaffected; the instructor's pupil Lessons tab passes it so pending bookings are visible. Draft lessons never consume the `current` card slot. Same draft concept as the calendar endpoints (`status: "draft"`, `is_paid: false`). | Student Lessons (index) |
| 2026-06-26 | **Cancelled lessons are now excluded from the student lessons endpoints** — `GET /api/v1/students/{student}/lessons` (index) never lists `cancelled` lessons, and `GET /api/v1/students/{student}/lessons/{lesson}` (show) returns `404` for a cancelled lesson. A cancelled lesson has had its diary slot freed, so it must never surface in any lesson view (mirrors the admin diary and the instructor day view). The `status` filter value `cancelled` therefore returns an empty list. | Student Lessons (index, show) |
| 2026-06-27 | **On-way / arrived notifications now actually notify the student** (previously activity-log stubs). Both endpoints email the student (`InstructorOnWayNotification` / `InstructorArrivedNotification`, routed to learner email, falling back to contact email) and queue a push notification — only when the student's user account has a registered Expo push token, delivered by the `push:send-queued` scheduler. The instructor activity log is still written. Success messages changed from "...logged successfully." to "...sent successfully." | Instructor (notify-on-way, notify-arrived) |
| 2026-06-30 | Added `GET /api/v1/instructor/resources` — instructor-accessible nested folder tree (folders → child folders → resources), mirroring `/student/resources` but **not** scoped to `audience = 'student'`. Returns both audiences by default (optional `?audience=student\|instructor` to narrow); each resource keeps its `audience` plus the full `ResourceResource` field set. No `my_resources`, no `is_watched` / `is_suggested` flags. Empty folders are pruned. Reuses a new `GetInstructorResourceFolderTreeAction` + `InstructorResourceFolderTreeResource`; cached per-audience and invalidated alongside the student tree. | Instructor Resource Tree (tree) |
| 2026-07-01 | Documented the existing `POST` / `DELETE /api/v1/students/{student}/profile-picture` endpoints (upload/replace and remove a student avatar). `multipart/form-data`, field `profile_picture` (image; `jpg,jpeg,png,webp`; max 5 MB); public images stored on S3 with the old file deleted on replace. Authorised via the student `update` policy — allowed when the authenticated user **is** that student or is their assigned instructor, so students can self-serve their own avatar in the student app. Both return the full `StudentResource` (`profile_picture_url` reflects the change). Mirrors the instructor `POST`/`DELETE /instructor/profile/picture` pattern. | Students (profile-picture) |
| 2026-07-08 | **Read receipts for messaging.** New nullable `read_at` on `messages` (`null` = unread; exact per-message/per-recipient since every row is one sender → one recipient). Message objects now include `is_read` + `read_at` (a sender's read receipt on `is_own` messages); conversation objects include `unread_count` and `latest_message.is_read`. New endpoints: `GET /messages/unread-count` (total + per-sender breakdown for badges/polling), `POST /messages/conversations/{user}/read` (bulk-mark thread read — same ID convention as the GET; idempotent, returns `marked_read`), `POST /messages/conversations/instructor/read` (student convenience variant), `POST /messages/{message}/read` (single message, recipient-only via new `MessagePolicy::markAsRead`; returns updated message). Fetching a conversation does **not** auto-mark it read — the app must call a mark-read endpoint. | Messages (all) |
| 2026-07-09 | **Unified message notification pipeline (`MessageObserver`) + lesson status messages in threads.** Every `messages` row now fires one pipeline from a `Message::created` observer — email, push (token-holders only), activity log — so creating the row IS sending the message; call sites no longer dispatch their own comms. New columns: `type` (`direct`/`broadcast`/`lesson_on_way`/`lesson_arrived`) + `meta` (json); message objects everywhere now include both (additive). On-way / arrived endpoints now create a typed message row (instructor → student, `meta.lesson_id`) so the status update appears in the student's conversation thread and unread counts, with the same lesson-specific email/push/activity as before fired by the observer; students **without** user accounts keep the direct-email + inline-activity fallback (no row possible). **Broadcast messages now email + push each recipient** (previously rows only, no notifications); per-row activity logs suppressed in favour of the caller's single summary entry. Request/response shapes otherwise unchanged. | Messages (all), Instructor (notify-on-way, notify-arrived, broadcast) |
| 2026-07-09 | **Added `student_id` to conversation objects** (additive — no existing fields changed). `GET /messages/unread-count`: each `conversations[]` item now includes `student_id`; `GET /messages/conversations`: each conversation object includes `student_id` next to `user`. Resolution: when the authenticated user is an **instructor** and the other participant is one of **their** students, it's that student's ID (students table — matches `GET /instructor/students`); otherwise `null` (admin/owner participants, students of other instructors, or student-authenticated users). Lets the instructor app map conversations onto its student-keyed Messages screen for per-pupil unread badges, sorting, and last-message previews. `user_id` / `user.id` remain **user** IDs. | Messages (conversations, unread-count) |
| 2026-07-14 | **Added mock test practise mode + full test history.** New `mode` field on `POST /mock-tests/start` (`mock` default \| `practice`): practice runs are recorded and reviewable but excluded from summary stats, resource-dashboard stats, and ALL badges (also closes a gaming hole where a short perfect practice run would earn Top Score / Expert perfect_mock), and are never pass/fail (`passed: null` in all responses). Exception: per-topic `category_performance` counts both modes (weak-areas signal). New `question_count` (5–50) on start for shorter runs. Pass mark is now proportional — `correct >= ceil(total × 0.86)` (still 43/50 full-length) — fixing the latent bug where tests shorter than 43 questions could never pass. `mode` added to all test objects. New `GET /student/mock-tests` — paginated completed-test history, newest first, filters `category` (incl. `Mixed`), `mode`, `per_page`. New indexed `mock_tests.mode` column (migration `add_mode_to_mock_tests_table`, default `mock` so existing rows stay counted). | Mock Tests (index NEW, start, submit, review, summary), Student Resources (resource-summary stats + badges) |
| 2026-07-14 | **Added mock test revision mode** — three new read-only endpoints so students can revise the question bank (practise section): `GET /student/mock-tests/categories` (question-bank index: category names + topics with counts — the app should source category names here, not hard-code them), `GET /student/mock-tests/questions` (paginated questions for a required `category`, optional `topic`, `per_page` ≤ 100; ordered topic→id) and `GET /student/mock-tests/questions/{id}` (single question deep-link). Revision responses INCLUDE `correct_answer` + `explanation` via new `MockTestRevisionQuestionResource` (extends the test-mode resource, which still hides answers). No attempt records are created; no schema changes. | Mock Tests (categories, questions index, question show) |
| 2026-07-09 | **Added `display_message` to activity log objects** (additive). New nullable `display_message` column on `activity_logs`: `message` stays the full self-contained audit sentence ("Message sent to Sam: hello"); `display_message` is the short user-friendly version for UI timelines ("hello"). The resource falls back to `message` when the column is null (all pre-existing rows), so the field is always a populated string — **prefer it when rendering**. `search` now matches either field. Populated so far for message-sent, welcome/booking-confirmation/payment-reminder emails, payment-reminder pushes, and lesson-cancellation entries; other categories fall back. | Student Activity Log (index) |
| 2026-07-14 | **Added hazard perception test mode + recap videos.** New test-session flow mirroring mock tests: `POST /student/hazard-perception/tests/start` picks 14 random videos (`config('hazard_perception.videos_per_test')`; optional `topic` filter — HPT is Car-only so topic is the only axis; selection + playback order persisted, fewer used if the bank is smaller, 422 if empty), `POST tests/{test}/videos/{video}/submit` scores one clip (same tap scoring; guards: ownership 403, test complete / video not in test / already attempted 422; final clip completes the test and rolls up `total_score`), `GET tests/{test}` doubles as resume (`next_video`) and results view, `GET tests` is paginated completed-test history. **Score-counting rule:** summary `average_score`/`best_score`, resource-dashboard hazard stats, and the `perfect_hazard` badge now count TEST attempts only — practice never sets a PB (`attempts_taken`, `recent_attempts`, `topic_performance` still count both). Summary gains `tests_taken`, `best_test_score`, `best_test_max_score`. **Recap videos:** new nullable `recap_video_url` on videos, revealed only after completing a clip (list shows `has_recap`); practice submit response now includes `recap_video_url` + `video`. New tables `hazard_perception_tests`, `hazard_perception_test_videos`; new nullable `hazard_perception_attempts.hazard_perception_test_id` (null = practice). | Hazard Perception (all), Student Resources (resource-summary stats + expert badge) |
| 2026-07-28 | **Added in-app account deletion (App Store 5.1.1(v) / Google Play compliance).** Three new endpoints shared by both roles under `/account`: `POST /account/deletion-request` creates a pending request with `scheduled_for = now + 30 days` (optional `reason`, max 1000 chars; 422 if one is already pending), `GET /account/deletion-request` returns the latest request for cross-device state sync (`data: null` if none — only `pending` is active), `DELETE /account/deletion-request` cancels the pending request (404 if none). Confirmation emails queued on request and cancel; tokens are NOT revoked during the grace period so the user can log in to cancel. Daily `account:process-deletion-requests` command (01:00) anonymises due accounts — user + profile PII scrubbed, Sanctum tokens revoked, instructor's students detached — and marks the request `completed`. New `account_deletion_requests` table. | Account (deletion-request POST/GET/DELETE — NEW) |
| 2026-07-28 | **Recurring finances now generate their full series.** New `recurrence_iterations` (total occurrences incl. the first, 1–60) and `recurrence_group_id` (series UUID) fields on the Finance object, plus `recurrence_frequency_label`. `POST /instructor/finances` with `is_recurring=true` now requires `recurrence_iterations` (alongside `recurrence_frequency`) and creates the entire series upfront — dates stepped weekly / monthly / annually with no-overflow arithmetic; response returns the first record only, refetch the list to display the series. Updates/deletes stay single-record (recurrence fields are metadata-only on update). `GET /instructor/finances/config` gains `recurrence_frequencies` labels (`yearly` → "Annually") and `recurrence.max_iterations`. | Finances (Config, List, Show, Create, Update) |
| 2026-07-29 | **HPT scoring zones + explicit recap flag + admin uploads.** Scoring refactored from computed 5-equal-bands (old `hazard_X_start/end` columns, now dropped) to explicit per-score time blocks in the new `hazard_perception_scoring_zones` table (one block per score 5→1 per hazard, admin-managed; existing windows backfilled as equal bands so scores are unchanged until edited). Submit endpoints' request/response shapes are **unchanged** — only the server-side score lookup changed. `has_recap` on video objects is now a real column set by the admin (previously derived from `recap_video_url IS NOT NULL`) — the app should skip the recap step when `false`. Videos are now uploaded from the owner web admin (`/hazard-perception`) to S3 with **public visibility**; for uploaded clips `video_url` / `thumbnail_url` / `recap_video_url` are permanent public S3 URLs resolved at response time (safe to cache; legacy full-URL clips pass through unchanged). | Hazard Perception (videos list, practice submit, test detail/submit) |
| 2026-08-07 | Added `phone` (string\|null) to `GET /student/instructor` response — instructor's contact number for the student app's tap-to-call buttons (Next Lesson and Your Instructor cards). `null` when the instructor has not set a phone. | Student Home (instructor) |
| 2026-08-07 | **Student updates now sync the linked user account (bug #13).** `PUT /students/{student}` changes to `first_name`/`surname` update `users.name` (`first_name surname`) and a non-empty `email` updates `users.email`, so re-sent invites and app login use the latest address. New 422 when the email belongs to another user account (`email.unique` against `users`, ignoring the student's own linked user; only enforced when a linked user exists). `contact_*` fields are never synced. | Student (update) |
| 2026-08-07 | Added instructor app onboarding progress tracking — GET status + POST step completion (5-step slider, ordered, idempotent, server-side completion); added `app_onboarding_step` / `app_onboarding_complete` to the instructor profile object | Instructor (onboarding, onboarding/step), Profile Object |
| 2026-08-10 | **Added mobile Stripe Connect onboarding.** `POST /instructor/stripe/onboarding` creates the instructor's Stripe Express account on first call and returns a fresh single-use onboarding link (idempotent — also powers "Continue setup"); open it in an in-app browser. `GET /instructor/stripe/status` live-syncs flags from Stripe (`connected` / `onboarding_complete` / `charges_enabled` / `payouts_enabled`) — call it every time the browser closes; it also triggers default-package creation on the transition to fully onboarded. New public **signed** web routes handle Stripe's return/refresh redirects sessionlessly: the return page deep-links back to the app (`drive-app://stripe-onboarding?status=return`, configurable via `STRIPE_MOBILE_RETURN_DEEPLINK`); mid-flow link expiry transparently 302s the instructor back into a fresh Stripe link. Reuses the same `StripeService` + default-package job as the web CRM flow. | Instructor (stripe/onboarding, stripe/status) |
| 2026-08-10 | **HPT scoring zones revealed post-completion (additive).** New `scoring_zones` field — `{ hazard_1, hazard_2 }`, each an array of `{ score, start, end }` bands (decimal seconds 2dp, ordered 5 → 1) or `null` — exposed in exactly the same places as `recap_video_url`: the attempt object on practice submit and test-video submit, and each per-clip breakdown item on test start/detail/submit (`null` until that clip is completed in the test). Lets the recap timeline draw the point windows under the student's tap flags. Zones remain hidden everywhere pre-attempt (videos list unchanged — anti-cheat). No schema changes. | Hazard Perception (practice submit, test start/detail/submit) |

| 2026-08-20 | Added `POST /api/v1/instructor/calendar/fill-slots` — bulk-fill the instructor's diary with available 2-hour slots (+ optional travel blocks) across selected ISO weekdays for 1–12 weeks from a start date, between a daily start/end time. Walks each day in 15-min steps, skipping any candidate whose window (incl. travel) clashes with existing items, and skipping already-started times today. Created slots are independent (no recurrence group). Returns `created_count` + `days_filled` only — refetch `GET /calendar/items` to render. Reuses `InstructorService::fillAvailableCalendarSlots` + `FillAvailableCalendarSlotsAction`, shared with the admin "Fill Available Time Slots" sheet. | Instructor Calendar (fill-slots — NEW) |

| 2026-08-20 | **Rescheduling a booked lesson onto an empty availability slot now succeeds and consumes it** (`PUT /api/v1/instructor/calendar/items/{calendarItem}`, single + bulk modes; mirrored on the admin web diary). Previously the overlap check 422'd ("This time slot overlaps with an existing time slot.") even when the target was the instructor's own open, unbooked slot. Now: moving an item **with a booked lesson**, overlapped items that are empty availability slots (`item_type: slot`, `is_available: true`, no status, no lessons) — or their travel blocks — no longer count as clashes; the move deletes them (slot + its travel block) so the diary stays clean. All other overlaps still 422. The moved item's **own travel block** is also now excluded from the overlap check. Implemented in the shared `UpdateCalendarItemAction` (+ new `CalendarItem::isEmptyAvailability()` / `isConsumableByReschedule()` helpers), so web drag-drop, web edit, app single reschedule, and bulk "move whole booking" all behave identically. Refetch `GET /calendar/items` after a move. | Instructor Calendar (update) |
| 2026-09-02 | **Instructor diary slot actions (admin + API).** Empty slots now open an action menu (Edit / Delete / Add Booking / Offer Slot / Close); booked slots open Move / Delete / Close. Add Booking reuses `OrderService::bookLessons` with optional `calendar_item_id` on `POST /students/{student}/orders` (date/time from the slot; `first_lesson_date` is now `after_or_equal:today`). Offer Slot creates a short-notice offer (`POST/DELETE /instructor/calendar/items/{id}/offers`) with package or one-off price (reusable `is_one_off` One-Off Package), pushes students, and exposes `GET /student/slot-offers` + `POST /student/slot-offers/{id}/accept`. Accept books immediately under `lockForUpdate` (not on payment); a second student receives 422. Calendar items include `has_open_offer`. Move/cancel APIs unchanged and still share `InstructorService::updateCalendarItem`, `MoveLessonAndFutureSiblingsAction`, and `CancelBookingAction` with the admin diary. | Instructor Calendar (offers — NEW), Student Slot Offers (NEW), Orders (store), Packages (`is_one_off`), Calendar Items (`has_open_offer`) |
| 2026-09-04 | **Draft lessons are now returned by `GET /api/v1/students/{student}/lessons/{lesson}` (show).** Previously the show lookup excluded drafts, so tapping "View Details" on a draft card (listed by the index with `include_drafts=true` since 2026-06-26) produced a raw 404. Show now always includes drafts — no query param needed — with `status: "draft"`, `card_status: "draft"` (new value on show), `payment_mode: "upfront"`, and `payment_status: null` (matches the index; no payment record exists until checkout completes). Cancelled lessons still 404. Sign-off remains impossible for drafts (sign-off only accepts `pending` lessons). Also fixed: draft lessons no longer consume the `current` card slot in the show endpoint's card-status computation (already true on the index). | Student Lessons (show) |
| 2026-09-04 | **Added `POST /api/v1/students/{student}/orders/{order}/resend-payment-link`** — re-send the upfront payment-link email for an order still awaiting payment (pending upfront order with draft lessons). Reuses the existing Stripe Checkout session while open, creates a fresh one when expired (old emailed link then stops working). Email goes to the booker (student or contact — same logic as the booking email); an additive push (`{ type: "payment_link_resent", order_id, checkout_url }`) is queued when the student owns the account and has an Expo push token, mirroring the weekly payment-reminder. 200 returns `{ "message": "Payment link re-sent to {email}" }`; 404 when the order isn't the student's (no-information-leak); 422 when the order is weekly/active/completed/cancelled or no link could be generated; 429 on the per-order 3-minute cooldown. Auth: student policy (assigned instructor or the student). | Orders (resend-payment-link — NEW) |
| 2026-09-10 | **Admin-defined resource/folder display order.** Existing `resources.sort_order` and `resource_folders.sort_order` columns are now writable from Drive CRM (`POST /resources/folders/root/reorder`, `POST /resources/folders/{folder}/reorder`, `POST /resources/folders/{folder}/resources/reorder` — owner web, not mobile). Tree endpoints already queried `sort_order` then name/title; they now also **return** `sort_order` on every folder and resource. Flat `GET /api/v1/resources` is ordered by folder, then `sort_order`, then title (was title only). Lesson-attached resources follow the same library order. Render `folders` / `children` / `resources` in array order — do not re-sort by title. Until a folder is reordered in admin, existing rows may all be `0` and fall back to name/title. New uploads/imports append (`max + 1`). Resource-library cache is invalidated on admin writes. `my_resources` / suggested lists stay suggestion-order and have no `sort_order`. | Resources (index, show), Instructor Resource Tree, Student Resources (index, show), Lesson Detail (resources) |
| 2026-09-10 | **Folder visibility for instructors and pupils.** New `resource_folders.visibility` (`student` \| `instructor` \| `both`, default `both`). Admin create/edit folder sheets set it. `GET /api/v1/student/resources` only returns folders visible to pupils and prunes empty folders (so instructor-only libraries such as VTS no longer appear as empty categories). `GET /api/v1/instructor/resources` only returns folders visible to instructors. Both tree folder objects now include `visibility`. Student show/watched 404 when the parent folder is instructor-only. `GET /api/v1/resources?audience=` also excludes resources whose parent folder is hidden from that audience. Student resource-summary study progress, recommended, stats, my_resources, and the Expert badge denominator all ignore instructor-only folders. | Resources (index), Student Resources (index, show, watched, summary), Instructor Resource Tree (tree) |
| 2026-09-18 | **Mobile lesson sign-off returns the completed lesson.** Same body as admin (`{ "summary": "..." }` only). The four-prompt reflective log is leftover and is not required — do not gate on `has_reflective_log`. The endpoint now runs the existing `LessonSignOffService` in-request (admin still queues the same job) and returns `{ "message": "Lesson signed off.", "data": <lesson> }` with `status: completed` / `card_status: signed_off`. Shared payout / onboarding / payment guards are unchanged. | Student Lessons (sign-off) |
| 2026-09-23 | **Imported lessons (legacy data importer).** Lessons brought in from another system by the Data Import page sit on orders with the new `payment_mode: "imported"` (lesson list/show, instructor day lessons, orders). They are settled outside the platform: `payment_status` is `"paid"` and calendar items report `is_paid: true`, so the existing Sign Off button shows with no app change. `POST /students/{student}/lessons/{lesson}/sign-off` on an imported lesson skips the Stripe onboarding + payment guards and creates **no payout** (no transfer, no next-invoice, no student feedback email, no resource recommendations); the lesson and its calendar item still go to `completed` and the response is unchanged. Treat `"imported"` as a display-only payment mode — never offer it when booking (order create / slot-offer accept still accept only `upfront` / `weekly`). No new endpoints. | Student Lessons (index, show, sign-off), Instructor Day Lessons, Calendar Items (`is_paid`), Orders (`payment_mode`) |
| 2026-09-24 | **Instructor diary weekly view — range queries.** `GET /instructor/calendar/items` now also accepts an inclusive `from` + `to` pair (max 31 days) instead of `date`; `date` still works unchanged and takes precedence. New `GET /instructor/lessons?from=&to=` returns the same lessons as the day route across a range. Both return the unchanged item/lesson objects ordered by `date` then `start_time`, omitting empty days. Replaces the app's 14-request week fan-out with 2. | Instructor Calendar (index), Instructor Lessons (new range) |
| 2026-09-24 | **Booking + digital fees shown wherever pupils see prices.** No request/response shape changes. Docs fix: the instructor package examples previously showed `total_price` equal to the base price — it has always been the fee-inclusive `£` string (package + booking fee + digital fee), and `booking_fee` / `digital_fee` / `weekly_payment` are `£`-formatted strings. Package pickers in the app must show `total_price` and itemise the fees (see note under `GET /instructor/packages`). The Stripe Checkout page opened from `checkout_url` (`POST /students/{student}/orders`, upfront) now itemises the package, booking fee and digital fee as separate line items (same total). Payment-link, weekly booking-confirmation, payment-due-soon and payment-confirmed emails now include the fee breakdown. Short-notice offer acceptance (`POST /student/slot-offers/{slotOffer}/accept`, upfront) uses the same itemised checkout. Weekly Stripe hosted invoices already itemise lesson cost, booking fee and digital fee. The upfront order confirmation email itemises lessons, booking fee and digital fee; the re-sent payment link uses the same template as the payment-link email. Internal only (not exposed by the API): upfront `lesson_payments` rows now store each lesson's fee-inclusive share. Lesson `amount_pence` in API responses is unchanged (lesson price before fees). | Instructor Packages (docs), Orders (store — checkout page), Slot Offers (accept — checkout page) |
| 2026-09-28 | **Pay at booking — nothing confirmed until the first payment.** Weekly orders are no longer activated at booking: both modes create a `pending` order with `draft` lessons/slots and take the first payment (full amount, or first week + guarantee) through Stripe Checkout. **Breaking for the app:** student-initiated `weekly` bookings (orders store and slot-offer accept) now return `checkout_url` and must open it exactly like upfront; the old "Order created and activated" message is gone. Unpaid bookings are held for 10 minutes (student), until 48 hours before the first lesson (instructor, min. 15 minutes) or until UK midnight (bookings team, min. 15 minutes), then released by `orders:release-expired-holds` (lessons deleted, slots freed, order `cancelled`). Orders expose the new `payment_hold_expires_at`. Emailed payment links now point to a signed `/orders/{order}/payment-link/pay` page. Resend works for weekly orders too and never extends the hold. Later weekly invoices are due 48 hours before each lesson (was 24). | Orders (store, resend-payment-link, order object), Student Slot Offers (accept) |
| 2026-09-28 | **Shorter learner hold.** Student-initiated bookings (orders store, slot-offer accept) are now held for **10 minutes** (was 15). The 15-minute minimum only applies to emailed-link holds. No request/response shape changes. (Web booking form: step 4 no longer holds the chosen time; the hold starts when the learner goes to payment.) | Orders (store), Student Slot Offers (accept) |
| 2026-09-29 | **Per-lesson fee breakdown (additive).** New `payment_breakdown` object (`total_pence`, `lesson_pence`, `booking_fee_pence`, `digital_fee_pence`, `test_pass_guarantee_pence`) on `GET /students/{student}/lessons`, `GET /students/{student}/lessons/{lesson}`, `POST /students/{student}/lessons/{lesson}/sign-off`, `GET /instructor/lessons/{date}`, `GET /instructor/lessons?from=&to=` and `GET /instructor/calendar/items` (plus the other calendar item responses). The lesson list also gains `payment_mode`. `amount_pence` is unchanged and documented as the lesson price **before fees**. Docs fix: the `GET /student/packages` example now shows the real response (same as instructor packages, with fee fields). `test_pass_guarantee_pence` is the Pass Your Test Guarantee charged with that lesson — only ever the first lesson of an order, and `0` everywhere else. New rule: pupil-facing price displays must itemise every fee (see the **Payment Breakdown Object** note). | Student Lessons (index, show, sign-off), Instructor Day Lessons, Instructor Calendar Items, Student Packages (docs) |
| 2026-09-29 | **Pay-at-booking hardening.** (1) **New 422 on `POST /students/{student}/orders` and slot-offer accept:** every week of a booking is now checked for clashes with other lessons (held/reserved/booked/completed), blocked-out periods and practical tests; any clash refuses the whole booking before anything is held or charged (`first_lesson_date` / `calendar_item_id`: "This time is no longer available on {date}. Please choose another time."). (2) Confirmation happens once: `GET /orders/{order}/checkout/verify`, the success pages and the webhook share one locked confirmation, so repeat verify calls no longer resend the confirmation email. (3) Weekly bookings paid at checkout now also send the week-1 "payment received" email (pupil) and "learner paid" email (instructor). (4) Released holds no longer turn slots the booking created into open availability. (5) Docs: a released slot-offer booking leaves the offer `booked`. No request or response fields changed. | Orders (store, verify), Student Slot Offers (accept) |
| 2026-09-30 | **Added `DELETE /api/v1/push-token`**. It removes the user's Expo push token only when it matches the one sent, so an old device cannot switch off pushes on the current device. It always returns 200 (idempotent) and 422 on a missing or invalid token. When the token is removed, pending `push_notifications` rows for the user are marked `cancelled` so the next `push:send-queued` run sends nothing. **Added `has_push_token` (boolean) to every user object** (`GET /auth/user`, login, register), which is additive. Logout is unchanged: the app calls DELETE first, then logout. | Push Notifications (push-token — NEW DELETE), Auth (user, login, register) |
| 2026-10-01 | **Lesson cancellation refunds (48-hour rule).** `DELETE /calendar/items/{calendarItem}` booking cancellations now **keep the slot open** (back to empty availability) instead of deleting it, accept optional `refund_lesson` (boolean), and return `payout_count`. Paid lessons cancelled 48+ hours out, or under 48 hours with `refund_lesson: true`, email Head Office that a refund is due; under 48 hours without it, the lesson is paid out to the instructor. Every cancelled lesson is noted on the instructor's profile (`Cancelled/Refunded`, `Cancelled/Paid` or `Cancelled/Unpaid`). Calendar items gain `is_late_cancellation` to drive the **Refund Lesson** tickbox. New 400 when a late cancellation can't be paid out. | `DELETE /api/v1/instructor/calendar/items/{calendarItem}`, `GET/PUT /api/v1/instructor/calendar/items` (resource field) |
| 2026-10-01 | **Pupil Checkout hold and paid emails.** A learner hold still starts when they press Pay and still lasts 10 minutes. An open Stripe Checkout page no longer keeps the slot after that: `orders:release-expired-holds`, the website booking calendar and the CRM diary free it even if Checkout is still open. Cancelling Checkout before the deadline is unchanged (the booking stays so they can retry). Confirming either payment mode emails the pupil a Stripe invoice (Checkout `invoice_creation`) plus the existing payment-received email, and emails the instructor that the pupil paid. No request or response fields changed. | Orders (store, verify), Student Slot Offers (accept) |
| 2026-10-12 | **Stale Stripe Connect accounts.** `POST /instructor/stripe/onboarding` still returns `500` when link creation fails, but if Stripe says the stored account does not exist the `message` is now a support instruction and no longer includes the raw `No such account` text or the account id. Show that `message`. An owner resets the connection from the instructor profile in Drive CRM (nothing is deleted on Stripe); the next call creates a new account. | Instructor (stripe/onboarding) |
| 2026-10-01 | **Unpaid checkout no longer adds a contact or names the hold.** `GET /instructor/students` only lists pupils whose `instructor_id` is set. Website checkout no longer sets it; `AssignStudentOnPaidBookingAction` sets it when the first payment confirms the order (upfront or weekly). A learner who abandons checkout is absent from the instructor's contact list. Pupils already assigned (instructor-created, admin, PIN, or a previous paid booking) stay assigned. **`student_name` on `GET /instructor/calendar/items` is now `null` for `draft` holds** (it remains set for `booked`, `completed`, and `reserved`). The app should keep rendering the existing Held / Unpaid treatment and must not fall back to another name field — there isn't one on the item. Other booking-context fields on drafts are unchanged. The admin diary uses the same rule and labels the block "Held". | Instructor Students (index), Instructor Calendar (index) |

| 2026-09-30 | **Instructor "lesson paid" push.** When a lesson is marked as paid (weekly `invoice.paid` webhook, first weekly payment at checkout, or a pay-in-full booking), the instructor is queued a push naming the pupil and the lesson date/time. Pay-in-full bookings send one summary push. New payload `type: "lesson_paid"`. No request or response fields changed. | Push Notifications |
| 2026-10-12 | **New order status `expired`.** Unpaid bookings released by `orders:release-expired-holds` when `payment_hold_expires_at` passes are now `expired` instead of `cancelled` (existing released orders were migrated). `cancelled` now only means a booking the instructor or admin cancelled. **App action:** handle `status: "expired"` on the order object, which `POST /students/{student}/orders`, `GET /orders/{order}/checkout/verify` and slot-offer accept return. Treat it as gone and hide it. Its lessons are deleted, so they never appear in any lessons endpoint. `GET /orders/{order}/checkout/verify` returns 422 with `data.status = "expired"` when the hold ran out before payment. Resend-payment-link returns 422 `The time to pay for this booking ran out and the lessons were released.` for an expired order. | Orders (order object, verify, resend-payment-link), Student Slot Offers (accept) |
| 2026-10-12 | **Package visibility for pupils.** New `visible_to_pupils` boolean on every package object (default `true`, so existing packages stay listed). `false` is a private package. `GET /instructor/packages` still returns private packages and includes the flag so the app can add a toggle. `POST` and `PUT /instructor/packages` accept optional `visible_to_pupils` (omit on update to leave it unchanged). `GET /student/packages` omits private packages. A student token gets **404** from `GET /packages/{package}/pricing` and `POST /students/{student}/orders` for a private package; an instructor token can still price and book it. Short-notice offers are unchanged. | Instructor Packages (list, create, update), Student Packages (list), Package Pricing (show), Orders (store) |
| 2026-10-15 | **Cancelled lessons can no longer be paid for.** Calendar items gain `awaiting_payment`. `DELETE /calendar/items/{calendarItem}` on a booking awaiting its first payment now cancels the **whole booking** (`scope` ignored) and closes its Stripe payment page first; open weekly invoices of cancelled lessons are voided. New 400 messages when Stripe can't stop the payment (nothing is cancelled). Mirrored on the web `DELETE /instructors/{instructor}/calendar/items/{calendarItem}`. | `DELETE /api/v1/instructor/calendar/items/{calendarItem}`, `GET/PUT /api/v1/instructor/calendar/items` (resource field) |
| 2026-10-19 | **Cancellations go to Head Office review; structured reasons.** `DELETE /calendar/items/{calendarItem}` booking cancellations no longer pay out late cancellations to the instructor: every paid cancelled lesson, whatever the notice, emails Head Office to decide by hand. New `reason_code` (temporarily optional, defaults to `other`); `reason` is now the free-text details, required only for `other` / no code. `refund_lesson` is deprecated and ignored; `payout_count` is always `0`; the "late cancellation can't be paid out" 400 is gone. New `GET /api/v1/instructor/lesson-cancellation-reasons`. `is_late_cancellation` is now informational only. | `DELETE /api/v1/instructor/calendar/items/{calendarItem}`, `GET /api/v1/instructor/lesson-cancellation-reasons` (new), calendar item resource |
| 2026-10-17 | **Cash orders (imported pupils).** New display-only `payment_mode: "cash"` on lesson list/show, instructor day lessons and orders: an imported pupil pays the instructor the lesson price in cash at each lesson, with no booking or digital fee and no Stripe. Only a full-access owner can create one, from Drive CRM (`POST /students/{student}/orders` on the **web** accepts `payment_mode: "cash"` + optional `cash_note`; the mobile order create and slot-offer accept still accept only `upfront` / `weekly`). Cash orders are `active` straight away (no `checkout_url`, no `payment_hold_expires_at`). Cash lessons report `payment_status: "paid"` and calendar items `is_paid: true`, so the existing Sign Off button shows. `POST /students/{student}/lessons/{lesson}/sign-off` on a cash lesson skips the Stripe onboarding + payment guards and creates **no payout**; unlike imported lessons the feedback email and resource recommendations still go out. Calendar items gain `is_cash` (additive). **App action:** show "Cash – collect £X" (`amount_pence`) on cash lessons and hide the Refund Lesson tickbox when `is_cash` is `true`; treat `"cash"` as a known `payment_mode` value. | Student Lessons (index, show, sign-off), Instructor Day Lessons, Calendar Items (`is_paid`, `is_cash` — NEW), Orders (`payment_mode`) |
| 2026-10-20 | **Alternative payment method.** For pupils Head Office has turned on alternative payments for (pays the instructor directly, e.g. cash), weekly bookings only. **New** `POST /students/{student}/orders/{order}/alternative-payment` (`{ "accept_risks": true }`, instructor only) confirms a booking awaiting its first payment: closes the Stripe payment page, makes the order `active` and its lessons `pending`, and stops the first lesson being invoiced or chased. `POST /students/{student}/lessons/{lesson}/sign-off` accepts optional `alternative_payment_confirmed`; it is **required** when the lesson has `can_sign_off_with_alternative_payment: true` (new 422 on `errors.alternative_payment_confirmed` otherwise). It voids the open invoice and records the lesson paid by an alternative method (lesson price, no payout); if the invoice turns out paid, it signs off as a normal card lesson. **New additive fields** `alternative_payment_allowed`, `can_confirm_alternative_payment`, `can_sign_off_with_alternative_payment`, `paid_by_alternative_method` on lesson list/show, instructor day/range lessons and calendar items; `alternative_payment_allowed` on the instructor's students list. These bookings are no longer released automatically while awaiting payment (unless the pupil booked them). | Orders (alternative-payment — NEW), Lesson Sign-Off, Student Lessons (index, show), Instructor Day Lessons, Calendar Items, Instructor Students |
| 2026-10-20 | **Resend-payment-link 422 for alternative-payment pupils.** When the payment window has passed on a booking of a pupil with alternative payments on (no longer released automatically), `POST /students/{student}/orders/{order}/resend-payment-link` now returns `The time to pay by card has passed. If the pupil is paying another way, confirm the alternative payment.` instead of the "lessons are being released" message. Other pupils unchanged. | Orders (resend-payment-link) |

| 2026-10-20 | **Pupil date of birth.** New optional `date_of_birth` (`YYYY-MM-DD`, must be in the past, `null` clears it) on `PUT /api/v1/students/{student}`. Every student resource response gains `date_of_birth` (string or `null`, additive). Staff can also edit it on the web pupil profile. Who can update is unchanged (the pupil or their instructor). **App action:** show and edit date of birth on the pupil details screen. | Students (update, and every response using the student resource) |
| 2026-10-20 | **Calendar items: `student_id`, and names on instructor-made drafts.** Every calendar item response (`GET /instructor/calendar/items` and the calendar item create/show/update responses) gains `student_id` (integer or `null`, additive), set for `booked`, `completed`, `draft` and `reserved` items. Use it with `order_id` to call `POST /students/{student}/orders/{order}/alternative-payment` from the diary. `student_name` is now also set on `draft` items the instructor or Head Office booked; it stays `null` on drafts from the pupil's own website/app checkout (the 2026-10-01 rule now only covers those). **App action:** show the confirm-alternative-payment action on diary items with `can_confirm_alternative_payment: true` using `student_id` + `order_id`, and label instructor-made drafts with `student_name`. | Calendar Items |
| 2026-10-21 | **Provisional (clashing) lessons.** `POST /students/{student}/orders` (and the website/bookings-team checkout) now refuses a booking only when the **first** lesson clashes. A later week that lands on a time already taken (another pupil's lesson or hold, blocked-out time, a practical test) is booked anyway. It gets its own diary item next to what it clashes with, which is never changed, and is flagged provisional. The DRIVE bookings team contacts the pupil and rearranges it from the new Clashes report. **New additive field `is_provisional` (boolean)** on `GET /instructor/calendar/items` (and every calendar item response), `GET /instructor/lessons/{date}`, `GET /instructor/lessons?from=&to=`, `GET /students/{student}/lessons`, `GET /students/{student}/lessons/{lesson}` and the sign-off response. It becomes `false` once the lesson is moved (single or with future lessons), cancelled, or confirmed by the DRIVE team. Diary items may now overlap: two items can share the same time on the same day. Updating a calendar item without changing its `date` / `start_time` / `end_time` no longer runs the overlap check, so a stacked item and the one next to it can still be edited. Moving to a time that clashes is still a 422. The instructor no longer gets the "scheduling clash" email for booking-created clashes. **App action:** see `.claude/tasks/app-developer-provisional-lessons.md` (instructor diary card + pupil lesson card). | Orders (store), Calendar Items (`is_provisional` — NEW, update overlap rule), Instructor Day/Range Lessons, Student Lessons (index, show, sign-off) |
| 2026-10-22 | **Alternative payment method: pay-in-full bookings.** `POST /students/{student}/orders/{order}/alternative-payment` now also accepts **pay-in-full** (`upfront`) bookings, not just weekly. Confirming one records **every lesson** as paid by an alternative method straight away (`payment_status: "paid"`, `paid_by_alternative_method: true`, lesson price, no fees, no guarantee); they sign off normally with no payout. `alternative_payment_allowed` and `can_confirm_alternative_payment` can now be `true` on pay-in-full lessons / calendar items. The "weekly only" 422 now reads `Only pay-as-you-go or pay-in-full bookings can be paid by an alternative method.` Staff/instructor pay-in-full bookings of these pupils are no longer released automatically while awaiting payment. **App action:** show the confirm action on pay-in-full bookings too, and use pay-in-full wording (all lessons marked paid, no later invoices). | Orders (alternative-payment), Student Lessons, Instructor Day Lessons, Calendar Items |
| 2026-10-27 | **Banked lessons ("Rebook later (keep in package)").** New `POST /instructor/calendar/items/{calendarItem}/bank` takes a booked lesson (or it + later ones, `scope=future`) out of the diary without cancelling it: the pupil keeps it in their booking at the price paid; no refund, charge or payout; open weekly invoice voided; the slot reopens. New `GET /instructor/banked-lessons`, `POST /instructor/lessons/{lesson}/rebook`, `POST /instructor/lessons/{lesson}/cancel-banked`. **New additive fields:** `can_bank` + `package_name` on every calendar item; `is_banked` + `banked_at` on `GET /students/{student}/lessons` and `/lessons/{lesson}`. `banked_expires_at` on student lessons and `expires_at` on banked lessons: banked lessons not rebooked within 12 months are cancelled automatically (daily `lessons:expire-banked`, reason `banked_expired` — system only, not in the reasons list) and paid ones go to Head Office to refund. **New `card_status` value `banked`** (no `date` / `start_time` / `end_time`) — treat unknown card statuses safely. Signing off a banked lesson returns 422 `This lesson is waiting to be rebooked, so it can't be signed off yet.` **App action:** see `.claude/tasks/app-developer-banked-lessons.md`. | Calendar Items (bank — NEW, `can_bank`, `package_name`), Instructor Banked Lessons (NEW), Lessons (rebook, cancel-banked — NEW), Student Lessons (`is_banked`, `banked_at`, `card_status`), Sign-off |
| 2026-10-28 | **Instructor-booked clashes.** New additive field `provisional_handled_by` (`instructor` \| `drive_team` \| `null`) next to every `is_provisional`: `GET /instructor/calendar/items` (and every calendar item response), `GET /instructor/lessons/{date}`, `GET /instructor/lessons?from=&to=`, `GET /students/{student}/lessons`, `GET /students/{student}/lessons/{lesson}` and the sign-off response. `instructor` when the instructor booked the clash themselves (order `source` = instructor app, or CRM booked by an instructor user); they rearrange it with the pupil. Booking, payment and the provisional rules are unchanged. **App action:** see `.claude/tasks/app-developer-provisional-lessons.md` ("Instructor-booked clashes"). | Calendar Items, Instructor Day/Range Lessons, Student Lessons (index, show, sign-off) |
| 2026-10-28 | **Lesson income in app Finances.** `GET /instructor/finances/summary` now returns a read-only `lesson_income` list (paid Stripe payouts + cash/alternative-payment sign-offs in the date range, by lesson date) and `stats.total_lesson_income_pence` / `_formatted`. `stats.total_payments_*` and `stats.net_balance_*` now **include** lesson income, matching the CRM Finances tab. Manual finance CRUD is unchanged. **App action:** show `lesson_income` rows (amount, pupil, date) on the Finances screen, read-only; see `.claude/tasks/finances-lesson-income.md` in the app repo. | Instructor Finances (summary) |
| 2026-10-30 | **Remove a pupil from the app.** New `DELETE /instructor/pupils/{student}` — instructor only, own assigned pupil only (`403` otherwise, `404` unknown ID). Unassigns the pupil (`instructor_id` → `null`) and logs it in the pupil's activity log; the pupil, orders, payments and lessons are kept. Returns `422` while the pupil has open lessons with this instructor (draft/pending on a pending or active order, any date — including past lessons not yet signed off). Success: `200 {"message": "Pupil removed"}`. Shares lookup, `StudentPolicy@delete` and `StudentService::remove()` with `DELETE /students/{student}` (unchanged). | Instructor Pupils (remove — NEW), Students (delete — note) |
| 2026-11-02 | **On-hold pupils no longer missing from the instructor app.** `GET /instructor/students` only grouped `active`, `passed` and `inactive`, so pupils with `on_hold` (and `failed` / `completed`) appeared in no group — e.g. imported On Hold pupils. The `inactive` group now holds every pupil who is not active or passed; each keeps their real `status`. Response shape unchanged; `active_only=1` unchanged. **App action:** if the app's On Hold tab reads only `status = "inactive"`, make it show `data.inactive` filtered by `status = "on_hold"` (and decide where `inactive` / `failed` / `completed` pupils go). | Instructor Students (index) |
| 2026-11-02 | **Shared support thread.** `GET /messages/conversations/{user}` and `POST /messages/conversations/{user}/read`: when `{user}` is an owner (admin/support), the thread and mark-read cover messages with **every** owner, not just that user id. The admin support inbox is shared across all admins, so replies from any admin now show in the app's support chat (which opens user id `1`). No request/response shape changes; `sender_id`/`sender_name` identify the replying admin. | Messages (support) |
| 2026-11-01 | **CRM instructor delete — 30-day grace period.** Removed the web `POST /instructors/{instructor}/request-deletion` (it returned plain JSON to an Inertia request and only emailed admins). Web `DELETE /instructors/{instructor}` (`instructors.destroy`, owner only) now **schedules** deletion 30 days ahead (an `account_deletion_requests` row with `requested_by_user_id`), suspends the instructor, revokes Sanctum tokens and web sessions, sends no email, and redirects to the instructor page. New web `POST /instructors/{instructor}/cancel-deletion` (`instructors.cancel-deletion`, owner only) cancels it and restores the previous status. The nightly `account:process-deletion-requests` anonymises + archives when due. **API change:** `POST /api/v1/auth/login` returns 422 `This account is scheduled for deletion. Please contact Drive support.` (`errors.email`) while a staff-scheduled deletion is pending; existing tokens are already revoked, so the app sees 401 on its next call. **App action:** none required — the message shows like any login error. | Auth (login) |
| 2026-11-02 | **Remove a package from the app.** New `DELETE /instructor/packages/{package}` — instructor only, own package only (`403` otherwise, `404` unknown ID). Same soft remove as the CRM Remove Package action (`InstructorService::deactivatePackage()`): sets `active: false`, keeps orders, lessons and payments, logs the change, clears the package cache. Success: `200 {"data": <package object, active: false>, "message": "Package removed."}`. Removed packages no longer appear in `GET /instructor/packages` or `GET /student/packages` (unchanged active filter). Restore stays web only. | Instructor Packages (remove — NEW) |
| 2026-10-31 | **Only active pupils in the add-booking picker.** `GET /instructor/students` takes an optional `active_only` boolean. With `active_only=1` every group holds only `status = "active"` students (`passed` / `inactive` empty, `recent_activity` filtered). Without it the response is unchanged. `POST /students/{student}/orders` is unchanged and does not check pupil status. **App action:** the instructor add-booking pupil picker (including Add Booking from a diary slot) must call `?active_only=1` and list `data.active` only; leave the general pupils screen as it is. | Instructor Students (index), Orders (store — docs note) |
| 2026-11-03 | **Expense create + receipt upload fixes.** `/finances/config.expense_categories` gains `servicing`, `repairs`, `road_tax`, `breakdown_cover`, `vehicle_insurance`, `business_insurance`, `phone`, `accountant_fees` (they were already in `category_meta`, but create/update rejected them with 422 "The selected category is invalid."). `POST /instructor/finances` also accepts `multipart/form-data` with an optional `receipt` file. The record is saved first, and a failed receipt store returns `201` with `meta.receipt_upload_failed: true` (new additive `meta` on the create response). String booleans (`"true"`/`"false"`) are accepted on create. `/finances/config.receipt.max_size_kb` is now the effective limit (config 10 MB, lowered if PHP limits are lower). All `/instructor/finances*` errors are JSON (422 with plain-English `errors.receipt` messages, 413 when the body is over PHP `post_max_size`). Replacing a receipt keeps the old one if the new upload fails. **App action:** read `max_size_kb`/`allowed_mimes` from config and check the file before sending; send `Accept: application/json`; if using the single multipart create, never re-create on retry; handle `meta.receipt_upload_failed`, 422 and 413 with the server message. | Instructor Finances (config, store, receipt upload) |
| 2026-11-03 | **Receipt photos processed on the server.** `/finances/config.receipt.max_size_kb` raised from 10 MB to 20 MB so the app can send untouched camera photos. JPEG/PNG receipts are stored as uploaded and returned with new additive fields `receipt.status: "processing"` and `receipt.thumbnail_url: null`; a background job rotates (EXIF), shrinks to 1600px JPEG, creates a 320px thumbnail and sets `status: "ready"` + `thumbnail_url`. After processing, `mime_type`/`size_bytes`/`original_name` describe the shrunk JPEG. PDFs, older and imported receipts are `ready` with `thumbnail_url: null`; a failed shrink keeps the original as `ready`. No status endpoint — re-fetch the record. **App action:** send photos untouched (Android `quality: 1`, iOS `0.7`); show "Processing…" while `status` is `processing`, the thumbnail when `thumbnail_url` is set, a file icon otherwise. | Instructor Finances (record object, config, store, receipt upload) |
| 2026-11-03 | **60-minute travel time.** `travel_time_minutes` now also accepts `60` (1 hour) on `POST /instructor/calendar/items`, `POST /instructor/calendar/fill-slots` (each created slot) and `PUT /instructor/calendar/items/{calendarItem}` (alongside `0` to remove). A 60 creates a 60-minute travel block after the slot and the overlap check reserves the full hour. Calendar item responses return `travel_time_minutes: 60` unchanged in shape. Validation message is now `Travel time must be 15, 30, 45, or 60 minutes.` (update: `0, 15, 30, 45, or 60`). **App action:** add a `60 min` option to Travel Time After on the Add/Edit Time Slot sheets and fill-slots, sending `travel_time_minutes: 60`. | Instructor Calendar (store, fill-slots, update) |
| 2026-11-03 | **15-minute diary starts (docs only, no API change).** `start_time` on `POST`/`PUT /api/v1/instructor/calendar/items` and `day_start_time` on `POST /calendar/fill-slots` already accept any `H:i` minute; the server never rounded to 30 minutes. The admin diary now offers :00/:15/:30/:45 starts everywhere (including clicking the weekly grid), and the app should offer the same 15-minute steps. Fill-slots walks candidates in 15-minute steps. | Instructor Calendar (store, update, fill-slots) |
| 2026-11-04 | **Instructor PINs are always 6 digits.** Every instructor now gets a unique 6-digit numeric `pin` on creation (all paths: registration, admin create, imports), and existing instructors without one were backfilled (deleted/archived accounts excluded; existing PINs unchanged). No shape change — `pin` in the instructor profile object is now non-null for live instructors. `POST /students/attach` unchanged. | Instructor profile object, Students (attach) |
| 2026-11-04 | **Cancelled lessons on the pupil lessons list (opt-in).** New `include_cancelled` query param (default `false`): when `true`, cancelled lessons are returned with `status: "cancelled"` and new `card_status: "cancelled"`. Three new nullable fields on every lesson list item: `cancelled_at`, `cancellation_reason_label`, `cancellation_reason`. Additive only — no fields removed, default response unchanged. Lesson detail still 404s for cancelled lessons. **App action:** on cancelled rows hide `student_lesson_number` (can repeat an open lesson's number) and show `payment_status: "due"` as "Unpaid" (invoice voided, nothing owed). | Student (lessons index) |
| 2026-11-04 | **Admin diary names instructor-made holds (web only, no mobile API change).** The web `GET /instructors/{instructor}/calendar` now sets `student_name` on `draft` items using the same rule as `GET /api/v1/instructor/calendar/items` (named when the instructor or Head Office booked; `null` for the pupil's own website/app checkout), and the diary labels them "Held - <name>" like the app. This supersedes the "labels the block Held" note in the 2026-10-01 entry. | Admin diary (web) |
| 2026-11-11 | **Practical tests can no longer repeat.** `POST /api/v1/instructor/calendar/items` (and the web `POST /instructors/{instructor}/calendar/items`) now returns 422 on `recurrence_pattern` ("Practical tests cannot repeat. Please add each test on its own.") when `is_practical_test=true` and `recurrence_pattern` is not `none`. Previously the recurring path ignored `is_practical_test` and saved a weekly series of bookable 1-hour *available* slots (found on Malik Arshad's diary). **App action:** hide the Repeat options when Practical test is ticked. | Instructor Calendar (store) |
| 2026-11-11 | **Mileage: finish reading optional.** `POST /instructor/mileage` no longer requires `end_mileage` (omit or `null`), so instructors can log the start reading before work and add the finish later with `PUT /instructor/mileage/{mileageLog}`. When sent, `end_mileage` must be ≥ `start_mileage`; the 422 message on `errors.end_mileage` is now `Finishing mileage must be the same as or higher than starting mileage.` (create and update). Mileage log responses: `end_mileage` is now `integer\|null`; `miles` is `0` while incomplete, so totals (`/finances/summary` stats, HMRC mileage allowance, year-end archive) count incomplete trips as 0. **New additive fields** `is_complete` and `finish_mileage_needed` (booleans) on every mileage log. **App action:** make finish mileage optional on the mileage form, label trips with `finish_mileage_needed: true` as "Finish mileage needed", and let the instructor edit them to add the finish reading. | Instructor Mileage (store, update, object), Instructor Finances (summary `mileage`) |
| 2026-11-11 | **Paid driving tests.** `POST /api/v1/instructor/calendar/items` (and web `POST /instructors/{instructor}/calendar/items`) accept `package_id` (instructor's active 1-lesson package) **or** `one_off_price_pence` with `is_practical_test=true` + `student_id`: the test is booked as a 1-lesson pay-in-full order and the pupil is emailed a payment link. New response fields `order_id`, `payment_link_sent` on that path. `is_practical_test` added to `GET /api/v1/students/{student}/lessons`, `GET /api/v1/students/{student}/lessons/{lesson}` and `GET /api/v1/instructor/lessons/{date}`. Banking a test lesson returns an error. Additive: free tests and every other request unchanged. **App action:** add the package / one-off price choice to Add Practical Test; show "Driving test" on lesson cards with `is_practical_test: true`; hide "Rebook later" for them (`can_bank` is already `false`). | Instructor Calendar (store), Lessons |
| 2026-11-12 | **Pupil lesson notes.** No new endpoint: the pupil reads the instructor's notes for a past lesson from `summary` on `GET /api/v1/students/{student}/lessons/{lesson}` (same field the instructor writes at sign-off). When the caller is the pupil, `summary` is now `null` unless the lesson is signed off (`status: "completed"`), and `payout_status` / `has_payout` are always `null` / `false`. Response shape and instructor responses are unchanged. **App action (pupil):** on tapping a past lesson, call the detail endpoint with the pupil's own `profile.id` and show `summary` as "Instructor's notes", with an empty state when it is `null`. | Student Lessons (show) |
| 2026-11-12 | **Pupil lesson notes: imported lessons.** New boolean `is_imported` on `GET /api/v1/students/{student}/lessons/{lesson}` (every caller; `true` only while `summary` is still the note the importer brought over from the old system's diary). When the caller is the pupil, `summary` is `null` while `is_imported` is `true`. Notes written here (sign-off, including on an imported booking) replace the imported note, set `is_imported` to `false` and show to the pupil. Instructor `summary` is unchanged. Additive only. **App action (pupil):** when `is_imported` is `true`, show "This lesson was imported, so there are no notes" instead of the notes empty state. | Student Lessons (show) |
| 2026-11-12 | **Instructor pupil chat opened the wrong thread.** For instructors, `{user}` on `GET /messages/conversations/{user}` and `POST /messages/conversations/{user}/read`, and `recipient_id` on `POST /messages`, now resolve to the instructor's **own student** first. Previously the backend checked "is this an owner user ID?" first, so a pupil whose student ID equalled an admin's user ID opened the (empty) support thread — the list showed their preview/unread badge, the chat said "No messages yet", mark-read never cleared the badge, and replies went to the admin (found on Mark Terry-Lush / Marni James). No shape changes. **App action:** none — keep passing `student_id` for pupil chats and the support user ID for support. *(Superseded by the next entry: always send the chat type.)* | Messages (conversation, mark read, send) |
| 2026-11-12 | **Explicit chat type for messages.** Removes the student-ID-vs-admin-user-ID ambiguity in both directions. New optional `?type=student\|support` on `GET /messages/conversations/{user}` and `POST /messages/conversations/{user}/read`, and `recipient_type` (`student`\|`support`) on `POST /messages`. `support` → `{user}` / `recipient_id` is an admin/owner **user ID** (shared support thread; `404` otherwise); `student` → one of the instructor's own students by **student ID** (`404` otherwise, incl. student callers). Omitted → legacy resolution (instructor's own student first, then owner user ID). New `chat_type` (`support`\|`student`\|`instructor`) on every `GET /messages/conversations` object and `GET /messages/unread-count` `conversations[]` item. Additive — no fields removed, no schema change. **App action:** read `chat_type` on list/unread rows; open/mark-read/send with `type=support` + `user.id` for support rows and `type=student` + `student_id` for pupil rows. | Messages (conversations, conversation, mark read, send, unread-count) |
| 2026-11-12 | **Chat type follow-up.** `type` / `recipient_type` now also accept `instructor` (pupil → their instructor, by user ID), so every `chat_type` value can be passed straight back; previously `instructor` returned `422`. `GET /messages/conversations` now returns **one** `support` row for all admins (it opens the shared support thread; `unread_count` covers every admin) instead of one row per admin. `GET /messages/unread-count` is unchanged — still one row per sending admin, so sum the `chat_type: "support"` rows for the support badge. | Messages (conversations, conversation, mark read, send) |
| 2026-11-17 | **Open lesson from the diary.** New read-only `has_started` (boolean) on the lesson-detail object, so the app can show Sign Off on the day of the lesson like the CRM does. Also documented the instructor "Open lesson" flow: a diary item's `lesson_id` + `student_id` lead to the existing lesson show, sign-off and pupil notes endpoints. Additive — no fields removed, no schema change, sign-off unchanged. **Diary `student_id` fix:** `GET /instructor/calendar/items` (and every endpoint returning calendar items) now returns `student_id: null` on a `draft` from the pupil's own checkout, matching `student_name`. Before, it leaked the ID of a learner who had not paid yet. `can_confirm_alternative_payment` is always `false` on those items, so no app action used it. | Student Lessons (show, sign-off response); Instructor Calendar items |
| 2026-11-15 | **Package create before Stripe is connected.** `POST /instructor/packages` for an instructor who hasn't finished Stripe onboarding (or has charges disabled) now returns `422` with `errors.package` and a readable `message`, instead of `500`. Same rule, nothing is created either way. **App action:** show `message` as the error. | Instructor Packages (create) |
| 2026-11-17 | **Franchise Fee is now an expense.** `/finances/config.expense_categories` gains `franchise_fee` ("Franchise Fee"), and `category_meta.franchise_fee` is `{ method_dependent: false, claimable: true, selectable_in_picker: true, itsa_bucket: "professionalFees" }`. POST/PUT accept `type: "expense", category: "franchise_fee"`. The `franchise_payout` payment slug now has `category_meta.franchise_payout.selectable_in_picker: false`. It is still in `payment_categories` and still valid, so existing payment rows keep their label and totals, and can still be edited. Existing rows are not migrated. Additive, no fields removed. **App action:** filter both category dropdowns by `category_meta.{slug}.selectable_in_picker`, but keep a hidden slug as an option when editing a record that already uses it. | Instructor Finances (config, store, update) |
| 2026-11-15 | **Instant message pushes.** Direct-message pushes (pupil ↔ instructor, support) are now sent immediately at Expo `priority: "high"` instead of waiting up to ~60s for `push:send-queued`. Broadcast and lesson status pushes are still queued. Title, body and data payload (`{ type: "message", message_id, from_user_id }`) are unchanged. No request/response changes. **App action:** none beyond handling the tap (open the chat). | Push notifications, Messages (send) |
| 2026-11-15 | **Finance export (CSV).** New `POST /api/v1/instructor/finances/export` with `from`, `to` (required, YYYY-MM-DD) and `delivery` (`email` default \| `download`). Exports the instructor's payments (incl. lesson income), expenses and mileage in the range as one CSV — same rows as `/finances/summary`. `email` → `202` JSON with `email`, `from`, `to`, `counts`; the CSV is emailed as an attachment. `download` → `200` `text/csv` attachment. Rate limited to 10/min. Additive only. **App action:** add an Export button to the Finances screen with a date-range picker that calls this endpoint (default `email`) and shows `message` on success. | Instructor Finances (export) |
| 2026-11-18 | **Calendar sync (subscribable .ics feed).** New `GET /api/v1/instructor/calendar-feed` → `{ "data": { "url", "webcal_url", "google_url" } }` and `POST /api/v1/instructor/calendar-feed/reset` (same shape, new links; old URL 404s; 10/min). The URL is a public, token-secured `GET /calendar/feed/{token}.ics` (`text/calendar`, no Bearer token, 30/min per feed) with the instructor's reserved/booked/completed lessons, instructor/Head Office holds (tentative) and practical tests from 30 days ago to 12 months ahead, titled `Lesson - {pupil}` / `Driving test - {pupil}`, `Europe/London` times, location = pupil's default pickup point. Learner unpaid checkout holds and cancelled lessons are excluded. Additive only. **App action:** add a Calendar sync screen (see the Instructor Calendar Feed section). | Instructor Calendar Feed (NEW) |
| 2026-11-18 | **Head Office bookings are reschedule-only for instructors.** A booking Head Office made (bookings team / staff onboarding: order `source = bookings_team` or a recorded `booked_by_user_id`) can no longer be cancelled by its instructor. `DELETE /instructor/calendar/items/{calendarItem}` (booking slot) and `POST /instructor/lessons/{lesson}/cancel-banked` return **403** `{ "message": "This lesson can only be rearranged, to cancel please contact support." }` for them; nothing is cancelled. Owners can still cancel from the CRM. Moving (`PUT /calendar/items/{calendarItem}`), banking and rebooking are unchanged. **New additive fields** `booked_by_head_office` (bool) and `can_cancel` (bool, for the signed-in user) on every calendar item (`GET /instructor/calendar/items`), `GET /instructor/lessons`, `GET /instructor/lessons/{date}`, `GET /instructor/banked-lessons`, `GET /students/{student}/lessons` and `GET /students/{student}/lessons/{lesson}`. **App action:** when `can_cancel` is `false`, hide Cancel and show **Reschedule**; tapping it shows *"This lesson can only be rearranged, to cancel please contact support."* then opens the existing move flow. Also handle the 403 by showing its `message`. | Calendar Items (destroy, index), Instructor Lessons, Banked Lessons (index, cancel-banked), Student Lessons (index, show) |
| 2026-11-19 | **Learner "lesson tomorrow" push.** New scheduled command `reminders:lesson-day-before` (every 5 min, only acts 18:00–21:00 Europe/London) queues one push per lesson to the learner's user (`order.student.user`) for tomorrow's lessons. Sent only for `pending` lessons with a date and start time that are not banked or provisional, on orders that are not cancelled/expired, and only when the learner has an Expo token (turning pushes off with `DELETE /push-token` stops it). Sent once per lesson date (recorded in `lesson_reminders`, type `lesson_day_before`); a lesson moved to another day is reminded again for the new day. Delivered by `push:send-queued` like other queued pushes. New payload `{ type: "lesson_reminder", lesson_id, student_id, date, start_time, end_time, is_practical_test, instructor_name, pickup }`. No endpoints added, no request/response changes, no migration. **App action (pupil):** on tap of `type: "lesson_reminder"`, open the lesson detail with `GET /students/{student_id}/lessons/{lesson_id}` (the pupil's own `profile.id` is `student_id`); `date`/`start_time` etc. can render a placeholder while it loads. If the lesson returns `404` or `status: "cancelled"`, show the lesson list instead. | Push Notifications |
| 2026-11-19 | **Longer payment window for short-notice instructor bookings + deadline on diary items.** An instructor booking (app or CRM, incl. paid driving tests) made less than 48 hours before the first lesson used to be held for only 15 minutes before it was released. It is now held until **2 hours before the lesson starts** (config `booking_payments.instructor_short_notice_hold_hours_before_lesson`). Bookings made 48+ hours out are unchanged (held until 48 hours before); bookings made under 2 hours out keep the 15-minute minimum. Learners' own checkout (10 minutes) and Head Office bookings (UK midnight) are unchanged. The payment-link email already shows the new "pay by" time. Existing unpaid bookings keep their old deadline. **New additive field** `payment_hold_expires_at` (ISO 8601 \| null) on every calendar item, set when `awaiting_payment` is `true`. **App action (instructor):** on unpaid diary lessons (`awaiting_payment: true`), show *"Awaiting payment: cancels at HH:mm"* from `payment_hold_expires_at` in UK time (add the day when it isn't today). | Instructor Calendar items (`GET/PUT /api/v1/instructor/calendar/items`, resource field), Orders (`payment_hold_expires_at` value), Calendar store (paid driving tests) |
| 2026-11-19 | **Lesson sign-off opens at the start time (app in line with the CRM).** `POST /students/{student}/lessons/{lesson}/sign-off` now refuses a lesson that hasn't started yet with `422` *"This lesson can't be signed off until it has started (…)"* — before, the endpoint had no time check (the app blocked sign-off until start + 2 hours on the phone only). Sign-off is allowed from the lesson's start time (UK) onwards, including later days, exactly as the CRM. **New additive field** `has_started` (boolean) on each lesson in `GET /students/{student}/lessons` (already on the show endpoint). Payout, invoicing and alternative-payment behaviour unchanged. **App action (instructor):** gate Sign Off on `has_started` instead of "lesson has ended", and offer it on `current` lessons on the day, not only `needs_sign_off`. | Student Lessons (index, sign-off) |
| 2026-11-20 | **Lesson deletion requests (instructor).** New `POST /api/v1/instructor/lessons/{lesson}/deletion-request` (required `reason`, `201` with the request) and `DELETE` on the same path (withdraw, `200`; `404` when nothing is pending). Only past, unpaid, not signed-off lessons with no payout, open invoice, upfront/imported payment or finance row qualify; the rules are checked again when Head Office approves. Owners and the bookings team approve (lesson **permanently deleted**) or reject (kept) in the CRM. **New additive fields** on instructor lesson payloads (`GET /instructor/lessons`, `/instructor/lessons/{date}`, `/students/{student}/lessons`, `/students/{student}/lessons/{lesson}`, `/instructor/calendar/items`): `deletion_pending`, `deletion_request`, `can_request_deletion`, `deletion_blocked_reason`. **New push types** `lesson_deletion_approved` / `lesson_deletion_rejected` to the instructor. No pupil emails. A lesson with a pending request is not invoiced (hourly job and next-invoice-on-sign-off skip it). **App action (instructor):** "Request deletion" button when `can_request_deletion`; reason sheet with placeholder *"Why should this lesson be deleted?"*; "Deletion pending" tag + "Cancel request" while `deletion_pending`; refresh on the two push types. | Instructor Lessons (deletion-request — NEW POST/DELETE), Instructor Lessons (range, day), Student Lessons (index, show), Instructor Calendar items, Push Notifications |
| 2026-11-20 | **Mock tests use the Car bank only.** The question bank is now the 758 questions in the DVSA "Car (Cat B) QB Feb 2026" spreadsheet. 462 were missing, and the 223 shared car/motorcycle questions were labelled `Motorcycle`. `start` (including tests with no category, stored as `Mixed`), `questions` and `categories` only use `Car` questions. Before, a mixed test drew motorcycle-only, lorry/bus and ADI questions too. `category` on `POST /mock-tests/start` and `GET /mock-tests/questions` now only accepts `Car`, so `ADI`/`Motorcycle`/`LGV-PCV` return `422`. `GET /mock-tests/categories` returns one category (`Car`). `category_performance` in the summary only counts answers to Car questions. History, review and single-question endpoints are unchanged, so old tests still open with their original questions. Response shapes are unchanged. **App action:** none if the category list is read from `/mock-tests/categories`. Remove any hard-coded Motorcycle/LGV-PCV/ADI options. | Mock Tests (start, questions, categories, summary) |
| 2026-11-25 | **Lessons must be 2 hours.** `POST /api/v1/students/{student}/orders` now returns 422 when the `calendar_item_id` slot (error on `calendar_item_id`) or the typed `start_time`/`end_time` (error on `end_time`) is shorter than 120 minutes. `POST /api/v1/instructor/calendar/items/{calendarItem}/offers` returns 422 (`calendar_item`) for a slot shorter than 2 hours. `GET /api/v1/student/calendar/items` no longer lists open slots shorter than 2 hours. Practical test items are exempt. Also server-side only: a slot freed by a cancelled or banked **imported** lesson that is shorter than 2 hours is now removed from the diary instead of reopened (cancel / bank endpoints unchanged). **App action:** show the 422 message as-is; instructor add-slot is already fixed at 120 minutes. | Orders (store), Slot offers (store), Student calendar (index) |
| 2026-11-25 | **Former instructor can sign off a lesson they taught before a transfer.** `GET /api/v1/students/{student}/lessons/{lesson}` and `POST /api/v1/students/{student}/lessons/{lesson}/sign-off` now also allow the instructor the lesson belongs to (`lessons.instructor_id`), not only the pupil's current instructor. Previously a pupil transferred before an un-signed-off lesson left it stuck (403). `GET .../lessons` (index) unchanged. No request/response shape change. **App action:** none required; tapping the lesson in the former instructor's diary now opens it and Sign off works. | Student lessons (show, sign-off) |
| 2026-11-25 | **Learner Terms acceptance.** New `GET /api/v1/student/terms` (current DRIVE+ Learner Terms as Markdown, privacy policy URL, the learner's acceptance) and `POST /api/v1/student/terms/accept` (`version`, `platform` ios\|android, `app_version`; `409` if a newer version was published meanwhile). **New additive field** `learner_terms` on the user object (`/auth/login`, `/auth/user`, `/auth/register/student`; `null` for instructors) with `requires_acceptance`, `is_update`, `current_version`, `current_published_at`, `accepted_version`, `accepted_at`. Terms are versioned in CRM Settings → Learner Terms; nobody is gated until the first version is published. Not enforced server-side on other endpoints yet. **App action (pupil):** full-screen terms gate after sign-in and on every app open while `learner_terms.requires_acceptance` is true; read-only Profile → Terms and Conditions page. See the user journey in `.claude/tasks/app-developer-learner-terms.md`. | Auth (login, user, register/student), Student Learner Terms (NEW show, accept) |
| 2026-11-26 | **Unscheduled lessons safety net.** `POST /api/v1/students/{student}/orders` from an **instructor** token now returns `422` on `errors.unscheduled_lessons` when the pupil still has unscheduled lessons (banked: in a booking, no date yet), e.g. *"This pupil has already booked and paid for 2 lessons they have remaining. Would you like to use these instead?"*. Nothing is held or charged. New optional request field `ignore_unscheduled_lessons` (boolean) books anyway. Student tokens are never asked. Same rule on the CRM Add Booking. No response shape change. **App action (instructor):** show the warning with **Use an unscheduled lesson** / **Book a new lesson anyway** (resend with `ignore_unscheduled_lessons: true`). Brief: `.claude/tasks/app-developer-unscheduled-lessons.md`. | Orders (store) |
| 2026-12-01 | **Head Office books unscheduled lessons from Transfer Student (CRM only).** Two new owner/bookings-team **web** routes, not part of the mobile API: `GET /student-transfers/free-slots?instructor_id=&student_id=` (the instructor's free 2-hour slots for the next 4 weeks + the pupil's unscheduled lessons with that instructor) and `POST /student-transfers/book-slot` (`lesson_id`, `calendar_item_id`; books the lesson into the first 2 hours of the slot through the normal rebook, a longer slot keeps the rest free as a new slot). No change to any `/api/v1` endpoint. **New push type** `lesson_booked_by_office` to the instructor: `{ type: "lesson_booked_by_office", lesson_id, student_id }`, title *"New lesson booked"*. The lesson already appears in the diary and lesson lists as a normal booked/reserved lesson. **App action (instructor, optional):** on tap, open the lesson with `GET /students/{student_id}/lessons/{lesson_id}`; until then the default push handling is fine. | Push Notifications |
| 2026-11-26 | **CRM only — owners can change or remove travel time.** New web route `PUT /instructors/{instructor}/calendar/items/{calendarItem}/travel-time` (session auth, owner role; instructors get `403`). Body `travel_time_minutes` (0, 15, 30, 45 or 60; `0` removes the travel block). `{calendarItem}` may be the slot / lesson or its travel block, and works for booked lessons. `422` on `travel_time_minutes` if the new block would overlap another diary item or run past midnight; `404` if the item isn't this instructor's. Response `{ "message": "Travel time updated." }`. Lessons, payments and the pupil are not touched. **App action:** none (no `/api/v1` change). | CRM diary (NEW travel-time) |
| 2026-12-01 | **Rebooking a banked lesson takes the paid one first.** `POST /api/v1/instructor/lessons/{lesson}/rebook` (and the CRM's rebook) now rebooks the booking's best waiting lesson with that instructor: paid lessons first, then the oldest, whichever one was tapped. This stops a paid lesson ending up last in the package. The response's `lesson_id` may therefore differ from `{lesson}`. No request/response shape change. **App action:** use `lesson_id` from the response (not the tapped lesson) if the app shows or refreshes that lesson afterwards. | Lessons (rebook) |
| 2026-12-07 | **Gift vouchers V1 (backend).** New `GET /api/v1/student/credit`, `POST /api/v1/student/credit/redeem` and `POST /api/v1/student/credit/checkout-preview`. `POST /students/{student}/orders` (student, upfront) and `POST /student/slot-offers/{slotOffer}/accept` accept optional `use_credit` + `expected_credit_pence`; student responses add `payment_required`. Order object adds `credit_applied_pence` and `amount_to_pay_by_card_pence`. Errors use `{ message, reason }` (`not_found`, `already_claimed`, `cancelled`, `too_many_attempts` + `retry_after_seconds`, `credit_balance_changed`, `credit_not_allowed_weekly`, `credit_not_allowed`). Additive only: without `use_credit` nothing changes. **App action:** credit screen + redeem; offer credit (on by default) at every pay-in-full checkout using the preview; skip the card step when `payment_required` is `false`; refresh on `409 credit_balance_changed`. | Student Gift Credit (NEW), Orders (store), Slot Offers (accept), Order object |
| 2026-12-10 | **Gift voucher and credit expiry (12 months).** `GET /api/v1/student/credit` adds `next_expiry` (`{ amount_pence, expires_at }` or `null`) and `expiring` (balance split by end date, soonest first). `POST /api/v1/student/credit/redeem` adds `expires_at` to the success response and a new error `410 expired`. New history `type`: `expired`. Credit is no longer "never expires": vouchers are valid 12 months from purchase (claimed credit keeps that date), DRIVE-added credit 12 months from when it was added, credit returned after a cancellation gets at least 30 days. Additive: no fields removed or renamed. **App action:** show the next expiry on the credit screen, the per-credit end dates, the `expires_at` after redeeming, handle `410 expired`, and remove any "never expires" text. | Student Gift Credit |
| 2026-12-17 | **Unscheduled lessons check in the app is switched off for now.** The 2026-11-26 `422` on `errors.unscheduled_lessons` from `POST /api/v1/students/{student}/orders` now only runs when the server setting `UNSCHEDULED_LESSONS_CHECK_IN_APP=true` (default off). Until then instructor bookings in the app behave as before. No request/response shape change. **App action (instructor):** build the warning handling as described; tell Head Office when that release is live so the check can be turned on. | Orders (store) |
---

> **IMPORTANT FOR DEVELOPERS:** This file is the single source of truth for the mobile API. Every new API feature MUST be documented here before it is considered complete. If the endpoint isn't in this file, it doesn't exist for the mobile app.
