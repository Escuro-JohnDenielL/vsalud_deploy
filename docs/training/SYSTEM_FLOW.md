# Villa Salud Catering
## Booking and Reservation System
### System Flow — Quick Guide

| Document control | |
|---|---|
| Document title | Villa Salud Catering — System Flow Quick Guide |
| Version | 1.0 |
| Date | 2 December 2026 |
| Companion document | `TRAINING_MANUAL.md` (page-by-page instructions) |
| Purpose | Show how the patron and admin processes connect, including status changes, decisions, and handoffs |

> This guide is deliberately shorter than the training manual. It does not repeat every page. Use it to explain the process in a meeting, to onboard staff quickly, or to verify that the end-to-end flow works before a client demo.

---

## 1. Actors

| Actor | What they do | What they use |
|---|---|---|
| **Patron** | Browses, requests a date, pays, tracks, cancels, reviews | Public website; no login |
| **Admin staff** | Reviews inquiries, confirms bookings, verifies payments, handles cancellations, moderates feedback | Admin console with MFA and page permissions |
| **Super Admin / IT** | Manages admin accounts, page permissions, and the reservation form builder | Admin console with `super_admin` role |
| **Automated system** | Sends emails, derives stages, sweeps waitlist offers, records audit entries | Background jobs and web-triggered sweeps |

---

## 2. High-level swimlane

```text
PATRON                                ADMIN                              SYSTEM
──────                                ─────                              ──────
Browse landing / packages
        │
        ▼
Choose date + fill form
        │
        ▼
Submit inquiry ──────────────────────► Review inquiry
        │                                   │
        │                                   ├─ Reply / ask questions
        │                                   ├─ In Progress
        │                                   └─ Confirm reservation ────► Create reservation
        │                                                                  Send confirmation email
        ▼                                                                  Derive stage: Confirmed
Receive confirmation
        │
        ▼
Pay + upload receipt ────────────────► Review receipt
        │                                   │
        │                                   ├─ Approve ───────────────► Payment approved
        │                                   ├─ Reject ────────────────► Patron notified
        │                                   └─ Refund ────────────────► Patron notified
        ▼
Track booking
        │
        ├─ Need to cancel? ───────────► Review cancellation
        │                                   │
        │                                   ├─ Approve ───────────────► Cancel reservation + inquiry
        │                                   │                            Offer date to waitlist
        │                                   └─ Deny ──────────────────► Booking stays
        ▼
After the event
Submit review ───────────────────────► Moderate review ──────────────► Publish / unpublish
```

---

## 3. Patron flow

```text
START
  │
  ▼
Landing page (/)
  │  browse venues, reviews, about, contact
  ▼
Packages (/home)
  │  inspect package, inclusions, estimate, venue rates
  ▼
Make Reservation (/mreserve)
  │
  ├─ Date available?
  │     ├─ YES → complete form → accept privacy notice → submit
  │     └─ NO  → join waitlist (name + email + consent)
  │
  ▼
Tracking code received (screen + email)
  │
  ▼
Wait for admin review
  │
  ├─ Admin cancels inquiry → patron email → END
  │
  └─ Admin confirms reservation → patron email
        │
        ▼
      Payment (/payment)
        │  enter name + booking email + reservation code
        │  choose Full Payment / Downpayment
        │  choose Cash / GCash / Bank Transfer
        │  accept refund policy
        │  upload JPG/PNG receipt (max 5 MB)
        ▼
      Payment pending → admin review
        │
        ├─ Approved → paid amount counts
        ├─ Rejected → patron notified → contact admin
        └─ Refunded → patron notified
        │
        ▼
      Track Booking (/vreserve)
        │
        ├─ Need to cancel? → Cancel Reservation (/cancel-reservation)
        │     → request pending → admin decision → patron email
        │
        ▼
      Event day → admin marks reservation Completed
        │
        ▼
      Feedback (/feedback)
        ├─ Verified review (completed booking only) → pending approval → published
        └─ General feedback → internal
        ▼
      END
```

### Patron entry points

| Need | Page |
|---|---|
| Learn about Villa Salud | Landing page `/` |
| Compare packages | Packages `/home` |
| Request a date | Make Reservation `/mreserve` |
| Join a waitlist | Make Reservation calendar → waitlist dialog |
| Pay | Payment `/payment` |
| Check status | Track Booking `/vreserve` |
| Cancel | Cancel Reservation `/cancel-reservation` |
| Read rules | Guidelines `/guidelines` |
| Quick answers | FAQs `/faq` |
| Send feedback or review | Feedback `/feedback` |
| Read privacy notice | Privacy `/privacy` |

---

## 4. Admin flow

```text
START
  │
  ▼
Admin login (/admin/login)
  │  email + password
  ▼
MFA challenge (/admin/mfa/challenge)
  │  email code or authenticator code
  │  (first-time users go to MFA setup)
  ▼
Dashboard (/admin/report)
  │  choose period; review KPIs and charts
  ▼
Maintain the catalog
  ├─ Packages (/admin/home)
  ├─ Venues (/admin/venues)
  └─ Payment Settings (/admin/payment-settings)
  ▼
Control availability
  └─ Booking Calendar (/admin/reserve)
        set Available / Half Full / Nearly Full / Full / Closed
        or No Status to remove an override
  ▼
Handle bookings
  └─ Reservations (/admin/reservations)
        review → In Progress → Confirm reservation
        record total → mark Completed after the event
  ▼
Handle money
  └─ Payment Logs (/admin/payment-logs)
        open receipt → Approved / Rejected / Refunded
  ▼
Handle changes
  └─ Cancellation Requests (/admin/cancellations)
        Approve (refund decision + reason) or Deny (reason)
  ▼
Monitor
  ├─ Waitlist (/admin/waitlist)
  ├─ Customer Feedback (/admin/feedback)
  ├─ Audit Logs (/admin/audit-logs)
  └─ Incident Logs (/admin/incident-logs)
  ▼
END
```

---

## 5. Booking lifecycle

### 5.1 Inquiry status

```text
Pending ──► In Progress ──► Completed (confirm reservation)
   │             │                  │
   └─────────────┴──────────────────┴──► Cancelled
```

> **Important:** inquiry status **Completed** means "the inquiry was confirmed and converted into a reservation." It does **not** mean the event is done.

### 5.2 Reservation status

```text
active ──► completed
   │
   └────► cancelled
```

### 5.3 Derived stage

| Situation | Stage |
|---|---|
| No reservation, inquiry Pending | **Inquiry** |
| No reservation, inquiry In Progress | **In Progress** |
| Reservation active, no approved payment | **Confirmed** |
| Reservation active, approved payment < total | **Pencil Booked** |
| Reservation active, approved payment ≥ total | **Booked** |
| Reservation active, total not recorded but money in | **Pencil Booked** |
| Reservation completed | **Completed** |
| Reservation cancelled, no refunded payment | **Cancelled** |
| Reservation cancelled, a payment refunded | **Refunded** |
| Reservation deleted, inquiry remains | **Reservation removed** |

### 5.4 Lifecycle diagram

```text
INQUIRY
  │
  ├─ cancelled ──────────────────────────────► Cancelled
  │
  └─ confirmed
        │
        ▼
   RESERVATION ACTIVE
        │
        ├─ payment approved
        │     ├─ less than total ────────────► Pencil Booked
        │     └─ covers total ───────────────► Booked
        │
        ├─ cancelled ────────────────────────► Cancelled
        │     └─ refunded payment ───────────► Refunded
        │
        ├─ completed ────────────────────────► Completed
        │
        └─ deleted ──────────────────────────► Reservation removed
```

---

## 6. Payment flow

```text
Reservation active
  │
  ▼
Patron enters:
  full name
  booking email
  reservation code
  payment type (Full / Downpayment)
  payment method (Cash / GCash / Bank Transfer)
  │
  ▼
Generate Payment Instructions
  │
  ├─ GCash: QR + account name + mobile
  ├─ Bank: bank + account name + QRPH + tracking code note
  └─ Cash: onsite instructions
  │
  ▼
Read + accept refund policy
  │
  ▼
Upload JPG/PNG receipt (max 5 MB)
  │
  ▼
Payment status: pending
  │
  ▼
Admin review in Payment Logs
  │
  ├─ Approved → counts toward Paid So Far → patron email
  ├─ Rejected → patron email → contact admin
  └─ Refunded → written note required → patron email
  │
  ▼
Totals:
  Paid So Far = sum of approved payments
  Remaining   = total − Paid So Far
  Confirmation label:
    Fully paid
    Downpayment received
    No payment yet
  Pending = number of pending payments
```

### Payment guardrails

- A receipt is accepted only for an **active** reservation.
- The booking email must match the reservation.
- If no total is recorded, only the first receipt is accepted until the total is saved.
- Once a total is recorded, additional receipts can be submitted while a balance remains.
- Only approved payments count toward the paid total.

---

## 7. Cancellation and refund flow

```text
Patron opens Cancel Reservation
  │
  ▼
Enter reservation code + booking email
  │
  ▼
System resolves the booking and freezes the refund determination
  │
  ▼
Patron sees the refund summary
  │
  ▼
Optional reason → confirm "Send cancellation request?"
  │
  ▼
Request status: pending
  │
  ├─ Admin approves
  │     ├─ refund decision: Policy / Refund / No refund
  │     ├─ per-payment decision: void or leave for review
  │     ├─ required reason (min 5 characters)
  │     ├─ request: approved
  │     ├─ reservation: cancelled
  │     ├─ inquiry: Cancelled
  │     ├─ patron email: Cancellation approved
  │     └─ freed date may be offered to the waitlist
  │
  └─ Admin denies
        ├─ required reason
        ├─ request: denied
        ├─ booking stays as it is
        └─ patron email: Cancellation denied
```

### Refund decisions

| Decision | Meaning |
|---|---|
| **Policy** | Keep the frozen policy determination. |
| **Refund** | Override and refund; recorded as an override. |
| **No refund** | Override and do not refund; recorded as an override. |

> A request already approved or denied cannot be processed again.

---

## 8. Waitlist flow

```text
Date is Full or Closed
  │
  ▼
Patron joins waitlist
  → status: waiting
  │
  ▼
A slot frees up
  → next waiting patron is offered
  → status: notified
  → email: Waitlist slot available
  → 24-hour window
  │
  ├─ Patron submits a booking for that date
  │     → status: claimed
  │
  └─ Window expires
        → status: expired
        → email: Waitlist slot expired
        → next waiting patron is offered
```

### Waitlist rules

- Only one offer per date is open at a time.
- The offer is held for 24 hours.
- Expired offers are checked when the calendar loads, when a patron joins the waitlist, or when a cancellation is approved.
- The sweep runs at most once every five minutes.
- The admin Waitlist page is read-only.

---

## 9. Review flow

```text
Reservation status: completed
  │
  ▼
Patron submits review:
  tracking code
  booking email
  rating 1–5
  message 10–2,000 characters
  │
  ▼
Review status: pending approval
  │
  ▼
Admin moderates in Customer Feedback
  │
  ├─ Approve → published on the landing page (first name only)
  └─ Unpublish → hidden from the landing page
```

### Review rules

- Only a **completed** reservation can be reviewed.
- One review per booking.
- The booking email must match.
- General feedback is separate and is not published.

---

## 10. Availability and calendar flow

```text
Confirmed reservations
  │
  ▼
Automatic availability count
  │
  ▼
Calendar legend:
  Available
  Limited
  Nearly Full
  Full
  Closed
  │
  ▼
Admin override on Booking Calendar
  Available / Half Full / Nearly Full / Full / Closed
  → replaces the automatic count
  No Status → removes the override
```

### Availability guardrails

- **Available** is refused when the date already holds the daily limit of confirmed reservations.
- Closing a date that still has bookings requires a reason and a confirmation of the booking count.
- Closing a date does not cancel existing bookings.
- The patron legend uses **Limited**; the admin status panel uses **Half Full** for the same middle state.

---

## 11. Notification map

| Event | Email | Recipient |
|---|---|---|
| Inquiry submitted | Reservation submitted | Patron |
| Inquiry confirmed | Reservation confirmed | Patron |
| Inquiry cancelled | Inquiry cancelled | Patron |
| Cancellation approved | Cancellation approved | Patron |
| Cancellation denied | Cancellation denied | Patron |
| Payment approved | Payment approved | Patron |
| Payment rejected | Payment rejected | Patron |
| Payment refunded | Payment refunded | Patron |
| Payment still pending (3+ days old) | Payment reminder | Patron |
| Event 7 days away | Event reminder | Patron |
| Waitlist offer | Waitlist slot available | Patron |
| Waitlist offer expired | Waitlist slot expired | Patron |
| Admin MFA | MFA code | Admin |
| Admin password change | Password reset code | Admin |

> Email delivery depends on the deployment mail configuration. Confirm the test inbox during a demo.

---

## 12. Exception flows

| Situation | Flow |
|---|---|
| **Patron submits a duplicate request** | The system refuses a request when the venue, date, and period are already held by an active reservation or an open inquiry. The patron should use Track Booking. |
| **Date becomes full while the form is open** | The Date field is cleared and a notice appears. The patron chooses another date or joins the waitlist. |
| **Venue slot is taken at confirmation** | The admin cannot confirm; choose another venue/date or resolve the existing booking. |
| **Daily cap reached** | The date cannot be set to Available; use Full/Closed or review the bookings. |
| **Reservation has no period** | The confirmation dialog asks for AM or PM before creating the reservation. |
| **Receipt rejected** | The patron is notified. The admin explains the next step. If the reservation still awaits payment, a new receipt can be submitted. |
| **Cancellation request pending** | The patron cannot submit another request for the same booking. Wait for the decision. |
| **Waitlist offer expires** | The patron can rejoin. The next person is offered automatically. |
| **Reservation deleted** | The inquiry remains; the stage becomes **Reservation removed**. The date may be offered to the waitlist. |
| **Form unpublished** | The system cannot load the published form for submission. Publish it in Form Builder. |
| **Admin lands on a 403 after login** | The account's permissions do not include Packages, but the default landing page is `/admin/home`. | Use a permitted menu item such as Dashboard or Reservations. See the manual, Appendix E. |
| **Admin loses access** | The Super Admin checks the account status and page permissions. MFA is mandatory. |
| **Security incident** | Report to `security@villasalud.com` and record it in Incident Logs. |

---

## 13. One-page summary for the client meeting

```text
PATRON: browse → request → wait → pay → track → (cancel) → event → review
ADMIN : sign in → review → confirm → record total → verify payment → complete → report
SYSTEM: sends emails, derives stages, manages waitlist offers, records audit trail
```

### The five things to verify before the meeting

1. **A patron can submit an inquiry** and receives a tracking code.
2. **An admin can confirm the inquiry** and the patron receives a confirmation email.
3. **A patron can upload a receipt** only after the reservation is active.
4. **An admin can approve the payment** and the totals/stage update.
5. **A cancellation can be approved or denied** with a reason, and the patron is notified.

If all five work, the core end-to-end process is ready to demonstrate. Use the full checklist in `TRAINING_MANUAL.md` Appendix A for the remaining pages.

---

*End of system flow guide.*