# Bird CRM Integration — Onboarding Field Matrix

Reference for the `/onboarding` flow sync to Bird CRM (`App\Services\BirdContactService` via `App\Jobs\SyncBookingEnquiryToBirdJob`).

**Mappings live in `config/bird.php`**: every Bird attribute key and select option ID is set there. If Bird renames a field or its option IDs change, update that file (then `php artisan config:cache` on the server). A missing mapping makes the sync fail loudly in the logs rather than send a blank key.

## How the sync works

1. **Upsert by email identifier**: Each sync sends a `PATCH` to Bird's Create or Update Contact by Identifier endpoint (`/workspaces/{workspaceId}/contacts/identifiers/emailaddress/{email}`). Step 1 creates the contact (or updates an existing one with the same email); later steps update that same contact.
2. **Two-request design**:
   - **Request 1** upserts core contact details (name, postcode, phone identifier, marketing consent/list, Google Ads tracking).
   - **Request 2** (`syncBookingDetails`) upserts the onboarding booking attributes below. It runs only for `/onboarding` enquiries — the short `/booking` coverage form is skipped (`$enquiry->isShortBookingForm()`).
3. **Never clears unknown fields**: Any attribute whose value is `null` (not captured yet) is omitted from the `PATCH` payload so Bird leaves existing values alone. The one exception is `alternativeBookingInfo`, which is sent as an empty string once Step 5 is answered "booking for myself", so an earlier "someone else" answer is cleared.
4. **Non-blocking**: `SyncBookingEnquiryToBirdJob::dispatchSafely()` queues after DB commit and swallows queue errors. If Request 2 fails or Bird rejects an attribute, the error is logged and the learner's onboarding is unaffected.
5. **Staff bookings excluded**: Enquiries started by an owner or flagged as `staff_booking` are skipped by `SyncBookingEnquiryToBirdJob::dispatchSafely()`.

---

## Onboarding Booking Attributes Matrix

These fields are sent on Request 2 (`attributes.*`) for `/onboarding` enquiries.

| Bird Attribute | Bird Path | Bird Type | Meaning | Onboarding Source | Exact Value Format Sent | First Populated | When Not Known Yet |
|---|---|---|---|---|---|---|---|
| **Instructor Availability** | `attributes.instructorAvailability` | Select (single value) | Whether an instructor covers the learner | Yes once `step2.instructor_id` is set (or prefilled); before that, whether any instructor covers the `step1.postcode` sector (`FindInstructorsByPostcodeSectorAction`) | Label `Yes` or `No` (this select takes labels, not option IDs) | Step 1 (`store`) | Omitted with no postcode |
| **Payment Taken?** | `attributes.paymentTaken` | Select (single value) | Whether payment for the booking has been confirmed | `Order.status` (from `step6.order_id`): `active` or `completed` = Yes; otherwise No | `option-1` (Yes) or `option-2` (No) | Step 1 (`option-2`), updated to `option-1` on payment confirmation | Sent as `option-2` (No) until paid |
| **Payment type** | `attributes.paymentType` | Select (single value) | Whether the learner chose Weekly or Upfront payment | `Order.payment_mode` (chosen on Step 6) | `option-1` (Weekly) or `option-3` (Upfront). `option-2` (Monthly) is unused | Step 6 (`store`) | Omitted (not cleared) |
| **Booking Value** | `attributes.bookingValue` | Text | Total order amount in GBP (package + fees + guarantee − discount) | `Order.total_price_pence` (created on Step 6) | Number string with 2 decimal places, no `£` sign, no commas, e.g. `350.00` | Step 6 (`store`) | Omitted (not cleared) |
| **Alternative Booking Info** | `attributes.alternativeBookingInfo` | Text | Learner's details when the booker is booking for someone else | `step5.booking_for_someone_else`, `learner_first_name`, `learner_last_name`, `learner_phone`, `learner_email`, `learner_dob` | Single string: `Name: X, Phone: X, Email: X, DOB: X` (only non-empty parts joined by `, `) | Step 5 (`store`, when booking for someone else) | Omitted before Step 5; sent as empty string when booking for self (clears any earlier value) |
| **Instructor** | `attributes.instructor` | Text | Full name of the selected driving instructor | `Instructor.user.name` from `step2.instructor_id` (also updated if changed on Step 4) | Instructor full name string, e.g. `Jane Smith` | Step 2 (`store`) — or Step 1 if instructor was prefilled via `?instructor_id=` | Omitted (not cleared) |
| **Date of first lesson** | `attributes.dateOfFirstLesson` | Date | Date of the learner's first scheduled lesson | `step4.date` (from selected calendar slot) | ISO date string `YYYY-MM-DD`, e.g. `2026-12-20` | Step 4 (`store`) | Omitted (not cleared) |
| **Booking URL** | `attributes.bookingUrl` | URL | Direct link to the onboarding checkout page for this enquiry | `route('onboarding.step6', ['uuid' => $enquiry->id])` | Full URL, e.g. `https://<host>/onboarding/<uuid>/step/6` (always sent, including after payment) | Step 1 (`store`) | Always sent for non-staff `/onboarding` enquiries |

### Deprecated / Unused Bird Attributes

- **Paid? (`attributes.assigned-instructor-name`)**: Old field with the wrong path — **do not use**. Use `attributes.paymentTaken` instead.
- **Payment type `option-2` (Monthly)**: Intentionally unused; Drive onboarding only supports Weekly (`option-1`) and Upfront (`option-3`).

---

## Core Contact Fields Matrix (Request 1)

For completeness, these core fields are sent on Request 1 for both `/onboarding` and `/booking` enquiries.

| Bird Field | Bird Path | Source | Exact Value Format Sent |
|---|---|---|---|
| Email (identifier) | URL path `.../identifiers/emailaddress/{email}` | `step1.email` | Trimmed email address |
| Phone (identifier) | `addIdentifiers` (`key: phonenumber`) | `step1.phone` | UK E.164 string, e.g. `+447700900123` (omitted if invalid length) |
| First Name | `attributes.firstName` | `step1.first_name` | Trimmed string |
| Last Name | `attributes.lastName` | `step1.last_name` | Trimmed string |
| Postal Code | `attributes.postalCode` | `step1.postcode` | Normalised UK postcode, e.g. `SW1A 1AA` |
| Marketing Subscriptions | `attributes.subscribedEmail`, `subscribedSms`, `subscribedWhatsApp` | `step1.marketing_consent` | Boolean (`true` / `false`) |
| Marketing List | `addToLists` | `config('services.bird.booking_list_id')` | Array containing list ID when `marketing_consent` is `true` |
| Source | `attributes.source` | `tracking.source` | String (e.g. `Google ads`) when present |
| GCLID | `attributes.gclid` | `tracking.gclid` | String when present |

*(Note: on Request 1, `attributes.instructorAvailability` and `attributes.transmission1` come from `step2.in_area` / `step1.transmission`, which only the short `/booking` form captures. `/onboarding` sends `instructorAvailability` on Request 2 instead (see the matrix above); `transmission1` is not sent for `/onboarding`.)*

---

## Step-by-Step Sync Trigger Points

| Onboarding Step | Controller / Service | What Becomes Known | Booking Attributes Sent on Request 2 |
|---|---|---|---|
| **Step 1** (Initial details) | `Onboarding\StepOneController::store` | Contact details, postcode (and instructor if prefilled) | `paymentTaken` (`option-2`), `bookingUrl` (step 6 URL), plus `instructor` if prefilled |
| **Step 2** (Select instructor) | `Onboarding\StepTwoController::store` | Selected instructor | + `instructor` |
| **Step 3** (Select package) | `Onboarding\StepThreeController::store` | Selected package | Same known attributes (keeps Bird up to date after Step 3) |
| **Step 4** (Date & time) | `Onboarding\StepFourController::store` | First lesson date (and updated instructor if switched) | + `dateOfFirstLesson` (and updated `instructor`) |
| **Step 5** (Review & learner details) | `Onboarding\StepFiveController::store` (non-auto-save) | Booking for someone else + learner details | + `alternativeBookingInfo` (learner details, or empty when booking for self) |
| **Step 6** (Checkout) | `Onboarding\StepSixController::store` | Order created (payment mode + total price) | + `paymentType` (`option-1` / `option-3`), `bookingValue` (`350.00`), `paymentTaken` (`option-2`) |
| **Payment confirmed** | `OrderService::syncPaidBookingToBird` | Order status becomes `active` or `completed` | `paymentTaken` updated to `option-1`, `bookingUrl` remains checkout URL |

> **Note on `bookingUrl` before Step 5**: If a learner clicks the `/onboarding/{uuid}/step/6` link before completing earlier steps, `ValidateStepAccess` redirects them to their current step to finish first.

---

## Manual Testing Checklist

Use a non-production/test email address and verify in Bird after each step:

- [ ] **After Step 1**: Bird contact exists with email, phone, name, postcode, `instructorAvailability = Yes` (covered postcode) or `No` (uncovered), `paymentTaken = No (option-2)`, and `bookingUrl = .../onboarding/{uuid}/step/6`.
- [ ] **After Step 2**: `instructor` shows the selected instructor's full name.
- [ ] **After Step 3**: Sync job runs without error; existing fields remain intact.
- [ ] **After Step 4**: `dateOfFirstLesson` shows `YYYY-MM-DD`; if instructor was changed on Step 4, `instructor` updates to match.
- [ ] **After Step 5 (booking for self)**: `alternativeBookingInfo` is empty.
- [ ] **Switch from someone else to self**: complete Step 5 as "someone else", go back, choose "myself" and continue: `alternativeBookingInfo` is cleared.
- [ ] **After Step 5 (booking for another person)**: `alternativeBookingInfo` shows `Name: ..., Phone: ..., Email: ..., DOB: ...`.
- [ ] **After Step 6 (before paying)**: `paymentTaken = No (option-2)`, `paymentType = Weekly (option-1)` or `Upfront (option-3)`, `bookingValue` is plain number e.g. `350.00` (no `£`), `bookingUrl` is still step 6 URL.
- [ ] **After Payment Confirmed**: `paymentTaken = Yes (option-1)`, `bookingValue` matches order total, `bookingUrl` is still present.
- [ ] **Short `/booking` form**: Submitting `/booking` still upserts the contact with coverage (`instructorAvailability`) and transmission (`transmission1`) and does not send onboarding booking attributes.
