# Villa Salud Catering
## Booking and Reservation System
### Training Manual

| Document control | |
|---|---|
| Document title | Villa Salud Catering — Booking and Reservation System Training Manual |
| Version | 1.0 |
| Date | 2 December 2026 |
| Prepared for | Villa Salud Catering staff, administrators, and client-acceptance reviewers |
| System scope | Every page in the public/patron portal and the admin console |
| Source of truth | The running website and the routes/controllers in this repository |
| Classification | Internal training document |

> **Purpose of this manual**
> This manual explains, page by page, what each screen is for, who can use it, what to click, and what result to expect. It is written so that a facilitator can walk through the system with the client, and so that a new staff member can learn the process without guessing.
>
> Read **Part I** for the patron experience, **Part II** for the admin experience, and **Part III** for the end-to-end flow. The appendices contain a page-coverage checklist, a pre-meeting demo script, troubleshooting, and a glossary.

---

## How to use this manual

1. **If you are a patron or a client reviewer:** read Part I first. It follows the same order a customer would use the website.
2. **If you are admin staff:** read Part II. Each admin page has its own section with the exact menu path, required permission, step-by-step instructions, and expected result.
3. **If you are facilitating a meeting:** use Appendix B (pre-client-meeting demo script). It gives a 30–45 minute sequence that exercises every major process.
4. **If you are converting this manual to DOCX:** follow `CLAUDE_DOCX_INSTRUCTIONS.md` in this folder.

### Suggested training paths

| Audience | Time | Recommended path |
|---|---|---|
| Patron or client reviewer | 20–30 minutes | P-01 → P-02 → P-03 → P-05 → P-04 → P-06 → P-09 |
| Admin staff | 60–90 minutes | A-01 → A-03 → A-04 → A-07 → A-08 → A-09 → A-10 → A-11 → A-12 |
| Super Admin / IT | 30–45 minutes | A-17 → A-18 → A-19 → A-16 → A-13 → A-14 |
| Facilitator / client meeting | 45–60 minutes | Appendix B (demo script) with Appendix A (coverage checklist) |

### Conventions used in this manual

| Convention | Meaning |
|---|---|
| **Bold text** | A button, menu item, field label, or other UI element. |
| `Code text` | A URL, status value, file name, or technical value. |
| → | "Then" or "leads to". |
| **Note** | Helpful context or a rule that is easy to miss. |
| **Warning** | An action that changes data or cannot be undone. |
| **Tip** | A faster or safer way to do the task. |
| Page ID (for example `P-03`) | A stable reference used in the page-coverage checklist and demo script. |

---

## Contents

- **Part 0 — System at a glance**
  - 0.1 What the system does
  - 0.2 Access levels
  - 0.3 Before you start
  - 0.4 One-page process flow
- **Part I — Patron and public pages**
  - P-01 Landing page
  - P-02 Packages page
  - P-03 Make Reservation
    - P-03A Waitlist
  - P-04 Payment
  - P-05 Track Booking
  - P-06 Cancel Reservation
  - P-07 Guidelines
  - P-08 FAQs
  - P-09 Feedback
  - P-10 Privacy Notice
  - P-11 Error pages
- **Part II — Admin console**
  - A-01 Admin login
  - A-02 MFA setup
  - A-03 MFA challenge
  - A-04 Dashboard (Report)
  - A-05 Packages
  - A-06 Venues
  - A-07 Booking Calendar
  - A-08 Reservations
  - A-09 Payment Logs
  - A-10 Cancellation Requests
  - A-11 Waitlist
  - A-12 Customer Feedback
  - A-13 Audit Logs
  - A-14 Incident Logs
  - A-15 Payment Settings
  - A-16 Admin Profile
  - A-17 IT Management
  - A-18 Page Permissions
  - A-19 Form Builder
  - A-20 Account menu, Report an Issue, and Logout
  - A-21 Legacy redirect pages
- **Part III — System flow**
  - F-01 Patron journey
  - F-02 Admin journey
  - F-03 Booking lifecycle
  - F-04 Payment lifecycle
  - F-05 Cancellation and refund flow
  - F-06 Waitlist flow
  - F-07 Review flow
  - F-08 Availability and calendar flow
  - F-09 Notifications and emails
  - F-10 Status reference
  - F-11 Roles and permissions
  - F-12 Daily and weekly admin routine
- **Appendices**
  - A. Page coverage checklist
  - B. Pre-client-meeting demo script
  - C. Troubleshooting
  - D. Glossary
  - E. Facilitator notes and current limitations

---

# PART 0 — SYSTEM AT A GLANCE

## 0.1 What the system does

Villa Salud Catering's system handles the full booking journey:

1. A patron browses venues, packages, and verified reviews on the public website.
2. The patron sends a reservation request (an **inquiry**) for a date, period, venue, event type, and theme.
3. Admin staff review the inquiry. They may reply, ask for more information, move it to **In Progress**, or confirm it.
4. Confirming an inquiry creates a **reservation** and checks that the venue and date are still available.
5. The patron pays and uploads a receipt. Admin staff verify the receipt in **Payment Logs**.
6. The patron can track the booking, request a cancellation, join a waitlist for a full date, and leave a verified review after the event.
7. Admin staff manage packages, venues, availability, payments, cancellations, feedback, incidents, audit logs, reports, and staff accounts.

The system is a **web application**. Patrons do not create an account. Their identity is the **reservation/tracking code plus the email address used to book**. Admin users have accounts, a password, and mandatory multi-factor authentication (MFA).

## 0.2 Access levels

| Access level | How to enter | What they can do |
|---|---|---|
| **Public visitor** | Open the website root `/` | Browse the landing page, venues, packages, reviews, guidelines, FAQs, and privacy notice. Start a reservation. Track a booking with a code and email. Request a cancellation. Send feedback. |
| **Patron (customer)** | Same public website; no login | Everything a public visitor can do, plus use the code and email from their own booking to track, pay, cancel, or review. |
| **Admin** | `/admin/login` with email, password, and MFA | Use only the pages granted by their **page permissions**. Default new accounts have no page access until permissions are assigned. |
| **Super Admin** | An admin account whose role is `super_admin` | Everything an admin can do, plus **IT Management**, **Form Builder**, and **Page Permissions**. The role is created in the database, not through the normal admin UI. |
| **Automated system** | Background behavior | Sends booking, payment, cancellation, waitlist, reminder, MFA, and password emails; sweeps expired waitlist offers; records audit entries; derives reservation stages. |

> **Important:** there is no patron sign-up or patron login in this version. A patron proves ownership of a booking with the **tracking/reservation code** and the **booking email**. Staff should never ask a patron for a password, because patrons do not have one.

## 0.3 Before you start

### For patrons

- A valid email address that the patron can open (the tracking code and status emails are sent there).
- The event date, preferred period (AM or PM), venue, event type, and theme.
- A clear photo or screenshot of the payment receipt (JPG or PNG, up to 5 MB) when paying.
- A browser with JavaScript enabled. The calendar, package dialogs, and forms are interactive.

### For admin staff

- An admin account created by the Super Admin or IT section.
- A working email inbox for the MFA code (if the account uses the email method) or an authenticator app (if the account uses the authenticator method).
- The page permissions for the task. If a menu item is missing, the account probably does not have that page permission.
- The correct role for the task. Only a Super Admin can manage admin accounts, permissions, and the reservation form builder.

### For the facilitator

- A test patron email address that the team can open.
- A test event date in the future that is not blocked by a real booking.
- A sample receipt image (not a real customer's receipt).
- A test admin account with a known MFA method.
- A printed or on-screen copy of Appendix B (demo script) and Appendix A (page coverage checklist).

## 0.4 One-page process flow

```text
PATRON
Landing page
  → Packages / venue photos
  → Make Reservation (choose date, fill form, accept privacy notice)
  → Receive tracking code on screen and by email
  → Wait for admin review (status: Inquiry / Pending)
  → Admin confirms → patron receives confirmation email
  → Payment page (enter code + email, choose type/method, upload receipt)
  → Admin verifies receipt → payment Approved
  → Event day → admin marks reservation Completed
  → Patron submits a verified review

ADMIN
Login → MFA
  → Dashboard (reports)
  → Packages + Venues + Payment Settings (set up the catalog)
  → Booking Calendar (set date availability, create walk-in/admin bookings)
  → Reservations (review inquiry → In Progress → Confirm reservation)
  → Payment Logs (review receipt → Approved / Rejected / Refunded)
  → Cancellation Requests (Approve or Deny, with a reason)
  → Waitlist (monitor automatic offers)
  → Customer Feedback (approve or unpublish reviews)
  → Audit Logs + Incident Logs (records and security)
  → Reports (monitor inquiries, reservations, themes, categories)
```

> The detailed, page-by-page instructions begin in Part I. The full flow, including decision points and status transitions, is in Part III.

---

# PART I — PATRON AND PUBLIC PAGES

> **Who this part is for:** patrons, client reviewers, and any staff member who needs to understand the customer experience. No login is required for any page in this part.

## P-01 · Landing page (`/`)

### Purpose

The landing page is the public front door. It introduces Villa Salud Catering, shows venue photos and verified reviews, explains the venue, and lets a visitor choose the **Patron** portal or the **Admin** portal.

### Who can use it

Anyone with the website address. No login.

### What you see

| Area | What it contains |
|---|---|
| Top navigation | **Venues**, **Reviews**, **About us**, **Contact us**, and a menu button on mobile. |
| Hero section | The Villa Salud Catering title and a **Choose your portal** area. |
| Patrons portal | Opens the Packages page (`/home`). |
| Admin portal | Opens the admin login (`/admin/login`). |
| Venues section | Venue cards with a cover photo, name, capacity, average rating, description, and a **Make a reservation** link. |
| Reviews section | Approved reviews from verified patrons, with rating, review text, display name, venue, event type, and month. |
| About us | A short description of Villa Salud and the booking system. |
| Contact us | Contact details and social links. |

### Step-by-step

1. Open the website root `/`.
2. Scroll through the hero and read the **Choose your portal** options.
3. To browse packages, select **Patrons**. To open the staff console, select **Admin**.
4. To inspect a venue, scroll to **Explore our venues**, read the capacity and rating, then select **Make a reservation** on the venue card. This opens the reservation page with that venue in context.
5. To read reviews, scroll to **Reviews from verified patrons**. Reviews are shown only after admin approval, and only from patrons with a completed booking.
6. To contact Villa Salud, scroll to **Contact us** or use the contact details in the footer.

### What you should see after

- Selecting **Patrons** opens `/home` (the Packages page).
- Selecting **Admin** opens `/admin/login`.
- Selecting **Make a reservation** on a venue opens `/mreserve` with the venue available in the form.
- Every review shown has a star rating and a "Completed booking" label.

### Notes and common questions

- **Why can't I see my review?** New reviews are private until staff approve them on **Customer Feedback**. Only reviews from completed bookings are accepted.
- **Why is a venue missing?** The venue may be inactive or may not have photos yet. Contact the admin.
- **Is the price final?** No. Package prices shown here are **venue rental estimates**. The final quote is confirmed by Villa Salud.

---

## P-02 · Packages page (`/home`)

### Purpose

The Packages page lets a patron compare event packages, see what each package includes, check venue rental estimates and venue rates, and view venue photos before making a reservation.

### Who can use it

Anyone. No login.

### What you see

| Area | What it contains |
|---|---|
| Page header | **Packages** and a short welcome message. |
| **View venue pictures** | Opens the venue gallery with chips for each venue. |
| Package cards | One card per package, with photo, name, description, up to three inclusions, a venue rental estimate, and a **View Package** button. |
| **View Package** dialog | Larger photo, package name, full description, all inclusions, venue rental estimate, and a **View venue rates** button when rates exist. |
| Venue rates dialog | A venue picker and a table of rates by period. |
| Photo zoom | Opens the package photo at a larger size. |

### Step-by-step

1. Open **Packages** from the top navigation, or select **Patrons** on the landing page.
2. Read the package cards. Swipe horizontally on a phone or use the scroll bar on a desktop to see more packages.
3. Select **View Package** on the package you want to inspect.
4. In the dialog, review:
   - the full description,
   - every inclusion,
   - the **venue rental estimate**,
   - the venue list.
5. Select **View venue rates** to compare rates for the venues linked to that package.
6. Choose a venue in the **Choose a venue** selector. The rate table updates.
7. Select **Done** to close the rates dialog, then close the package dialog.
8. Select **View venue pictures** to open the gallery and switch between venues with the chips.
9. When ready, select **Make Reservation** in the top navigation to start a booking.

### What you should see after

- The package dialog shows the photo, description, inclusions, and estimate.
- The rates dialog shows the rates that match the selected venue and period.
- The venue gallery shows the photos uploaded by the admin for each venue.

### Notes and common questions

- **The estimate is a range.** It is computed from the venue rates linked to the package. It is not a final quotation.
- **No rate shown?** The venue may not have pricing options yet. The page displays "Contact us for venue pricing" or a note for unpriced venues.
- **Prices changed?** Existing bookings keep the price snapshot saved when they were made. New estimates use the current rates.
- **Missing package?** The admin may have deleted it, or it may not have been saved yet.

---

## P-03 · Make Reservation (`/mreserve`)

### Purpose

This is the main booking request page. The patron chooses a date, checks availability, completes the reservation form, accepts the privacy notice and reservation rules, and submits **one** request. The request is an **inquiry** until admin staff confirm it.

### Who can use it

Anyone. No login. The patron needs a valid email address and the event details.

### What you see

| Area | What it contains |
|---|---|
| Page information | A short **How to reserve a date** guide. |
| Policies | Data Privacy Notice, Reservation & Payment Policy, Catering Coverage, Function Set-up, Safety and Security, Swimming Pool Rental Terms, Outside Caterers, and Force Majeure. |
| Calendar | Month navigation, date cells colored by availability, and a legend. |
| Venue panel | The venues that are still free on the selected date. |
| Reservation form | Dynamic fields from the published reservation form. |
| Consent | A data privacy consent checkbox linked to the privacy notice. |
| Submit button | **Submit Inquiry**. |

### The calendar legend

| Legend label | Meaning for the patron |
|---|---|
| **Available** | The date can be requested. |
| **Limited** | Some slots are taken, but the date can still be requested. |
| **Nearly Full** | Few slots remain. Request early. |
| **Full** | The date is at the daily limit. The patron can join the waitlist. |
| **Closed** | The date is blocked by the admin. The patron can join the waitlist. |

> Only **confirmed reservations** count toward the automatic availability shown in the calendar. An inquiry does not change the calendar count, but it can still block a duplicate request for the same venue, date, and period.

### Step-by-step

1. Open **Make Reservation** from the top navigation.
2. Read the **Data Privacy Notice and Reservation Guidelines** and the other policy sections. They are the same rules the patron is accepting.
3. Use the calendar arrows to find the event month.
4. Select an available date.
5. Check the **Venues on this date** panel. It shows which venues are still free.
6. If the date is **Full** or **Closed**, go to the waitlist steps below instead of filling the form.
7. Complete the reservation form:

| Field | Required? | What to enter |
|---|---|---|
| **Name** | Yes | The patron's full name. |
| **Email** | Yes | An email address the patron can open. The tracking code is sent here. |
| **Contact Number** | Yes | A reachable mobile or landline number. |
| **Date** | Yes | The event date. Selecting a full or closed date shows a notice and clears the field. |
| **Select Period** | Yes | **AM** or **PM**. |
| **Time Slot** | Yes | The available time slot for the chosen period. |
| **Venue** | Yes | The venue. Choose **Others** and type the name if it is not listed. |
| **Event Type** | Yes | The event type. Choose **Others** and type it if it is not listed. |
| **Theme / Motif** | Yes | The theme. Choose **Others** and type it if it is not listed. |
| **Other Request** | No | Any special instructions or questions. |

> The exact fields and options may change if a Super Admin updates the published reservation form in **Form Builder**. The fields above are the standard seeded form.

8. Read the data privacy consent and tick the checkbox. The form cannot be submitted without consent.
9. Select **Submit Inquiry** once. Do not double-click or submit again while the page is processing.
10. Save the **tracking code** shown on the success screen. It is also sent to the email address on the form.

### P-03A · Waitlist (when the date is full or closed)

1. Select the **Full** or **Closed** date on the calendar.
2. In the **Date Not Available** dialog, enter the patron's **Name** and **Email**.
3. Accept the data privacy consent for the waitlist.
4. Select the join-waitlist button.
5. The page shows **You're on the Waitlist!**
6. The patron's waitlist status becomes `waiting`.
7. When a slot frees up, the system emails the next person and changes the status to `notified`. The offer is held for **24 hours**.
8. If the patron submits a booking for that date within the window, the status becomes `claimed`.
9. If the window passes, the status becomes `expired` and the next person is offered the date. An expired patron may join again.

### What you should see after

- A success panel titled **Request received**.
- A tracking code in the format shown on screen (for example, `VS-XXXXXX`).
- An email confirming that the inquiry was submitted.
- The booking status is **Pending** (shown as **Inquiry** in the admin panel). The date is **not confirmed** yet.

### Notes and common questions

- **Is my date booked?** Not yet. The request must be reviewed and confirmed by Villa Salud.
- **Can I submit another request for the same date?** If the venue, date, and period are already held by an active reservation or an open inquiry, the system refuses the duplicate. Check **Track Booking** first. The final availability check runs again when admin confirms.
- **Why did the date field clear?** The selected date became full or closed. Choose another date or join the waitlist.
- **Why is the form unavailable?** The published reservation form may be unavailable. Contact the admin.
- **What if I made a mistake?** Contact Villa Salud with the tracking code. Do not submit a duplicate request.
- **Where do I pay?** Wait for the confirmation email and reservation code, then use the **Payment** page.

---

## P-04 · Payment (`/payment`)

### Purpose

The Payment page lets a patron submit proof of payment for a **confirmed, active reservation**. The patron chooses a payment type and method, follows the payment instructions, accepts the refund policy, and uploads a receipt. Admin staff then review the receipt in **Payment Logs**.

### Who can use it

A patron whose reservation is already **active** (confirmed by admin) and who has the **reservation code** and the **booking email**.

### What you see

| Area | What it contains |
|---|---|
| Form | Full Name, Email Address, Reservation Code, Payment Type, Payment Method. |
| **Generate Payment Instructions** | Reveals the instructions for the chosen method and loads the refund policy. |
| GCash panel | QR code, account name, and mobile number. |
| Bank Transfer (QRPH) panel | Bank name, account name, QRPH code, and a reminder to include the tracking code. |
| Cash panel | Onsite payment instructions. |
| Refund policy | The policy text, version, and an acknowledgement checkbox. |
| Receipt upload | A JPG or PNG file picker. |
| **Submit Receipt** | Sends the receipt for review. |

### Step-by-step

1. Open **Payment Order** from the **Manage Booking** menu.
2. Enter the **Full Name** used on the booking.
3. Enter the **Email Address** used on the booking.
4. Enter the **Reservation Code** from the confirmation email or the tracking screen.
5. Choose the **Payment Type**:
   - **Full Payment**, or
   - **Downpayment** (the configured percentage; 25% by default).
6. Choose the **Payment Method**:
   - **Cash (Onsite)**,
   - **GCash**, or
   - **Bank Transfer (QRPH)**.
7. Select **Generate Payment Instructions**.
8. Follow the instructions for the chosen method:
   - **GCash:** scan the QR code, confirm the account name and mobile number, then pay.
   - **Bank Transfer:** use the bank details and QRPH code, and include the reservation code in the payment note.
   - **Cash:** pay in person at the Villa office and ask for the official receipt.
9. Read the **Refund policy** that appears for the reservation.
10. Tick **I have read and accept the refund policy above.**
11. Upload the receipt:
    - accepted formats: **JPG or PNG**,
    - maximum size: **5 MB**.
12. Select **Submit Receipt** once.
13. Wait for the success message: **Submission Successful!** Your receipt is under review.

### What you should see after

- A success panel confirming the upload.
- A new payment record with status **Pending**.
- The payment appears in the admin **Payment Logs** page for verification.
- The patron can check the payment status with **Track Booking**.

### Notes and common questions

- **Why does it say the reservation cannot be found?** The code and email must match an **active** reservation. Check the confirmation email. If the reservation is still an inquiry, wait for admin confirmation.
- **Can I pay before confirmation?** No. The system accepts a payment only for an active reservation.
- **What if the receipt is rejected?** Contact Villa Salud. The admin may ask for a clearer receipt or explain the next step.
- **What does "refundable" mean?** The refund policy is based on the event date and the time of the request. The policy text shown on this page is the version the patron accepts.
- **Is cash accepted?** Yes, but the patron still uploads a photo of the official receipt so the payment can be recorded and verified.

---

## P-05 · Track Booking (`/vreserve`)

### Purpose

Track Booking lets a patron view the details and status of a booking using the reservation code and the booking email. It is the patron's main "where is my booking?" page.

### Who can use it

Anyone who has a valid reservation/tracking code and the matching booking email.

### What you see

| Area | What it contains |
|---|---|
| Form | **Email Address** and **Reservation Code**. |
| **View Details** | Looks up the booking. |
| Details dialog | Name, email, contact, booking status, date, time, venue, event type, theme, status, payment status, and the answers submitted on the form. |

### Step-by-step

1. Open **Track Booking** from the top navigation or the **Manage Booking** menu.
2. Enter the **Email Address** used to book.
3. Enter the **Reservation Code** exactly as received.
4. Select **View Details**.
5. Read the reservation details and statuses.
6. If the booking needs a payment, go to **Payment**.
7. If the booking must be cancelled, go to **Cancel Reservation**.

### What you should see after

- A details dialog with the booking information.
- The current booking status and payment status.
- The answers the patron submitted, including any "Others" venue, event type, or theme.

### Notes and common questions

- **No record found?** Check the code and email. The email must be the one used on the booking.
- **Can I see someone else's booking?** No. Both the code and the email must match.
- **Why is the status still "Pending"?** The admin has not confirmed the inquiry yet.
- **What does the booking status mean?** It is the same stage the admin panel shows. **Confirmed** means the reservation exists but no payment has been approved yet. **Pencil Booked** means a down payment was approved but the agreed total is not covered. **Booked** means the approved payments cover the agreed total.
- **Where is the payment status?** It appears in the details when a payment record exists.

---

## P-06 · Cancel Reservation (`/cancel-reservation`)

### Purpose

This page lets a patron request cancellation of a confirmed reservation. The request goes to admin staff for review. The reservation is **not cancelled automatically**.

### Who can use it

A patron with a confirmed reservation, the reservation code, and the booking email.

### What you see

| Area | What it contains |
|---|---|
| Lookup form | **Reservation Code** and **Email Address**. |
| **Look Up Reservation** | Finds the booking. |
| Reservation details | The booking summary and the refund determination. |
| Reason field | An optional **Reason for Cancellation**. |
| **Submit Cancellation Request** | Opens a confirmation dialog. |
| Confirmation dialog | **Send cancellation request?** with a reminder that the reservation is not cancelled until approved. |

### Step-by-step

1. Open **Cancel Reservation** from the **Manage Booking** menu.
2. Enter the **Reservation Code**.
3. Enter the **Email Address** used to book.
4. Select **Look Up Reservation**.
5. Review the reservation details and the **Refund** section:
   - **Refundable** or **Non-refundable** according to the policy,
   - the policy text.
6. Enter a **Reason for Cancellation** (optional, but helpful to the admin).
7. Select **Submit Cancellation Request**.
8. In the confirmation dialog, confirm that the request should be sent.
9. Wait for the request to be recorded. The status becomes **Pending**.
10. Admin staff will approve or deny the request. The patron receives an email with the decision.

### What you should see after

- A confirmation that the cancellation request was submitted.
- The request is visible in the admin **Cancellation Requests** page with status **Pending**.
- The reservation remains active until an admin approves the request.

### Notes and common questions

- **Is my booking cancelled now?** No. It is cancelled only after an admin approves the request.
- **Can I cancel twice?** A reservation with an open cancellation request cannot submit another one. A cancelled reservation cannot be cancelled again.
- **What happens to my refund?** The admin chooses whether to follow the policy, refund, or not refund. The decision and the reason are recorded.
- **What if the date is close?** The policy may make the booking non-refundable. The page shows the determination before the patron submits.
- **Will someone else get my date?** If the cancellation is approved, the freed date may be offered automatically to the next person on the waitlist.

---

## P-07 · Guidelines (`/guidelines`)

### Purpose

The Guidelines page is the public reference for Villa Salud's reservation, payment, catering, setup, safety, pool, supplier, and force majeure rules. It mirrors the policies shown on the reservation page.

### Who can use it

Anyone. No login.

### What you see

| Section | What it covers |
|---|---|
| Contact Information | Phone, email, address, and office hours. |
| Reservation & Payment Policy | Reservation fee, down payment, payment deadlines, and refund rules. |
| Catering Coverage & Policies | What is included, food take-out, and related rules. |
| Food Take-Out Policy | Rules for taking food out after the event. |
| Function Set-up | Setup time, ingress, and egress rules. |
| Safety and Security | Safety rules, prohibited items, and security responsibilities. |
| Swimming Pool Rental Terms | Pool-specific rules, safety, and liability. |
| Guidelines for Outside Caterers & Suppliers | Requirements for external suppliers. |
| Force Majeure Clause | What happens when an uncontrollable event prevents performance. |

### Step-by-step

1. Open **Guidelines** from the **Help** menu.
2. Read the section relevant to the question.
3. Use the contact information at the top if a rule needs clarification.
4. Before submitting a reservation, confirm that the patron accepts these rules on the reservation page.

### Notes and common questions

- **Are these rules part of the booking?** Yes. The reservation form asks the patron to agree to the privacy notice and reservation rules.
- **Can the guidelines change?** Yes. The website version is the current reference. The reservation page shows the current text at the time of booking.

---

## P-08 · FAQs (`/faq`)

### Purpose

The FAQs page answers common patron questions about booking, payment, cancellations, and events.

### Who can use it

Anyone. No login.

### What you see

- A **Frequently Asked Questions** title.
- Expandable question-and-answer items.
- Contact details for questions that are not covered.

### Step-by-step

1. Open **FAQs** from the **Help** menu.
2. Select a question to expand the answer.
3. Read the answer and follow any linked instructions (for example, use **Track Booking** or **Payment**).
4. If the answer is not available, use the contact details or the **Feedback** page.

### Notes and common questions

- **The FAQ does not mention my situation.** Contact Villa Salud with the tracking code so staff can check the booking.
- **Is the FAQ the official policy?** The **Guidelines** page is the detailed policy reference. The FAQ is a quick-help summary.

---

## P-09 · Feedback (`/feedback`)

### Purpose

The Feedback page has two separate forms:

1. **Verified review** — for patrons with a **completed booking**. These reviews can appear on the public landing page after approval.
2. **General feedback** — for any comment, question, or suggestion. This goes to admin staff and is not published.

### Who can use it

Anyone can send general feedback. A verified review requires a completed booking and the matching tracking code and booking email.

### What you see

| Area | What it contains |
|---|---|
| **Leave a verified review** | Booking tracking code, booking email address, rating (1–5), review text, and a submit button. |
| **We'd Love to Hear From You** | Full name, email address, feedback message, and a submit button. |
| Visit Us | Contact and location information. |

### Step-by-step — verified review

1. Open **Feedback** from the **Help** menu.
2. In **Leave a verified review**, enter the **Booking tracking code**.
3. Enter the **Booking email address**.
4. Choose a rating from **1** to **5**.
5. Write the review (at least 10 characters, up to 2,000 characters).
6. Select **Submit verified review**.
7. Wait for the confirmation: the review will appear once approved.

### Step-by-step — general feedback

1. Scroll to **We'd Love to Hear From You**.
2. Enter the **Full Name**.
3. Enter the **Email Address**.
4. Write the **Feedback** message.
5. Accept the data privacy consent.
6. Select **Send Feedback**.
7. Wait for the confirmation.

### What you should see after

- **Verified review:** a "thank you" message. The review is stored with status **Pending approval**. It appears on the landing page only after an admin approves it.
- **General feedback:** a confirmation. The message appears in the admin **Customer Feedback** page.

### Notes and common questions

- **Why was my review rejected?** The system accepts a review only when the tracking code and booking email match a booking whose reservation status is **completed**. A review can be submitted only once per booking.
- **Will my full name be published?** No. The public review shows the first name only, or "Verified patron" if no name is available.
- **Can I edit a review?** Not from this page. Contact the admin if a correction is needed.
- **Is general feedback published?** No. It is for internal follow-up.

---

## P-10 · Privacy Notice (`/privacy`)

### Purpose

The Privacy Notice explains how Villa Salud collects, uses, stores, shares, and retains personal data, and what rights patrons have. It is linked from forms that collect personal data.

### Who can use it

Anyone. No login.

### What you see

| Section | What it covers |
|---|---|
| When this notice applies | The forms and situations covered. |
| What we collect | The personal data collected. |
| Why we collect it | The purposes of processing. |
| How it is stored and used | Storage, access, and use. |
| Who can access it | Staff and service providers with a need to know. |
| How long we keep it | Retention rules. |
| Your rights | Data Privacy Act rights, including access, correction, and objection. |
| Contact us | The privacy contact. |

### Step-by-step

1. Open the Privacy Notice from a form link or directly at `/privacy`.
2. Read the section relevant to the question.
3. Use **Contact us** for a data privacy request.
4. When a form asks for consent, tick the consent checkbox only after reading the notice.

### Notes and common questions

- **Is consent recorded?** Yes. The system records the form, notice version, and time of consent.
- **Can a patron book without consent?** No. The forms that collect personal data require consent before submission.
- **Does this page collect data?** No. It is an informational page.

---

## P-11 · Error pages (`403`, `404`, `419`, `429`, `500`, `503`)

### Purpose

Error pages tell the user that a request could not be completed and what to do next. They are part of the system even though they are not in the navigation.

### What each error means

| Error | Meaning | What the user should do |
|---|---|---|
| **403 — Forbidden** | The user does not have permission, or the session does not allow the action. | Return to the previous page. If you are admin staff, ask the Super Admin to check your page permissions. |
| **404 — Not found** | The page or record does not exist, or the link is wrong. | Check the address, return to the home page, or use the correct menu. |
| **419 — Page expired** | The security token expired, usually after a long idle time. | Refresh the page and submit again. If prompted, sign in again. |
| **429 — Too many requests** | A rate limit was reached (for example, repeated feedback, payment, or lookup attempts). | Wait and try again later. Do not repeatedly resubmit. |
| **500 — Server error** | The server could not complete the request. | Try again. If it repeats, contact the admin or support with the time and the action. |
| **503 — Maintenance** | The service is temporarily unavailable. | Wait and try again later. |

### Notes for facilitators

- During a demo, avoid triggering rate limits. Use one test code and one test receipt, and do not repeatedly submit forms.
- If a 419 appears during a long demo, refresh the page and sign in again. This is normal session security, not a system bug.

---

# PART II — ADMIN CONSOLE

> **Who this part is for:** admin staff, Super Admins, IT staff, and client reviewers who need to see the staff-side process.
>
> **Before you start:** every admin page requires a signed-in admin account with a verified MFA session. The menu only shows the pages the account is allowed to open. If a menu item described below is missing, the account does not have that page permission.

## Admin navigation map

| Menu | Items | Notes |
|---|---|---|
| **Dashboard** | Dashboard (the Report page) | Requires the **Reports** permission. |
| **Reservations** | Booking Calendar, Reservations, Payment Logs, Cancellation Requests, Waitlist | Each item has its own permission. The menu appears when at least one is granted. |
| **Packages** | Packages | Requires the **Packages** permission. |
| **Venues** | Venues | Appears with the Packages permission group. |
| **Records** | Customer Feedback, Audit Logs, Incident Logs | Each item has its own permission. |
| **Settings** | Payment Settings; Form Builder and IT Management for Super Admins | Each item has its own permission or role. |
| **Home** | Opens the public landing page in the same signed-in session | Does not sign the admin out. |
| **Account menu** (avatar) | Admin Profile, Report an Issue, Logout | Available to every signed-in admin. |

---

## A-01 · Admin login (`/admin/login`)

### Purpose

The login page authenticates admin staff. There is **no public admin sign-up**. Accounts are created by the Super Admin in **IT Management**.

### Required access

None. The page is public by design, so an admin can sign in.

### What you see

| Element | What it does |
|---|---|
| **Email** | The admin email address. |
| **Password** | The admin password. |
| Eye icon | Shows or hides the password. |
| **Sign in** | Submits the credentials. |
| Error message | Explains an invalid login or a rate limit. |

### Step-by-step

1. Open `/admin/login`, or select the **Admin** portal on the landing page.
2. Enter the **Email** address of the admin account.
3. Enter the **Password**.
4. Use the eye icon if you need to check the password before submitting.
5. Select **Sign in**.
6. If the account already has MFA, the system opens the **MFA challenge** page.
7. If the account has never set up MFA, the system opens the **MFA setup** page.
8. After MFA, the system opens:
   - the page you originally tried to open, or
   - **Packages** (`/admin/home`) for an admin with page permissions, or
   - **Admin Profile** if the account has no page permissions yet.

### What you should see after

- A signed-in admin session.
- The admin navigation with only the permitted pages.
- The account avatar and name in the account menu.
- The system opens the page you originally tried to open. Otherwise it opens **Packages** (`/admin/home`) when the account has the Packages permission, or **Admin Profile** when the account has no page permissions at all.
- If the account has permissions but **not** Packages (for example, the **View Only**, **Reservation Handler**, or **Customer Service** preset), the default `/admin/home` can show the 403 page. Use a permitted menu item such as **Dashboard** or **Reservations**. See Appendix E.

### Notes and common questions

- **I forgot my password.** There is no self-service "forgot password" link on the login page. Contact the Super Admin or IT section. A signed-in admin can change their own password from **Admin Profile**.
- **Too many login attempts.** The login is rate-limited to five attempts. Wait for the timer shown in the message before trying again.
- **I signed in but only see my profile.** The account has no page permissions yet. Ask the Super Admin to assign a preset or individual pages on **Page Permissions**.
- **I do not have an account.** Accounts are created by the Super Admin in **IT Management**. New accounts always start as the regular `admin` role with no page access.

---

## A-02 · MFA setup (`/admin/mfa/setup`)

### Purpose

MFA setup is mandatory on first login. The admin chooses an MFA method, verifies it, and enables it for future logins.

### Required access

A signed-in admin account that has not yet completed MFA setup.

### What you see

| Element | What it does |
|---|---|
| Method choices | **Email** or **Authenticator app**. |
| Email setup | A **Send Verification Code** link, a 6-digit code field, and a status/timer message. |
| Authenticator setup | A QR code and/or secret, plus a 6-digit code field. |
| **Verify & Enable** | Confirms the code and enables MFA. |
| Development code box | Only appears in non-production/testing setups that show the code on the page. Do not rely on it in production. |

### Step-by-step — email method

1. Sign in with the admin email and password.
2. On the MFA setup page, select **Email**.
3. Select **Send Verification Code**.
4. Open the admin email inbox and find the 6-digit code.
5. Enter the code in the **000000** field.
6. Select **Verify & Enable**.
7. The account is now protected by email MFA.

### Step-by-step — authenticator method

1. Sign in with the admin email and password.
2. On the MFA setup page, select **Authenticator app**.
3. Open the authenticator app and scan the QR code, or enter the secret manually.
4. Enter the current 6-digit code from the authenticator app.
5. Select **Verify & Enable**.
6. The account is now protected by authenticator MFA.

### What you should see after

- A confirmation that MFA is enabled.
- The next login asks for a code on the **MFA challenge** page.
- The **Admin Profile** page shows **Two-Factor Authentication: Enabled** and the method.

### Notes and common questions

- **The email code did not arrive.** Check the spam folder, confirm the email address on the account, and use the resend link after the cooldown. If it still fails, contact the Super Admin.
- **The authenticator code is rejected.** Make sure the phone's time is set automatically. Codes rotate every 30 seconds.
- **Can MFA be disabled?** The profile page states that two-factor authentication is mandated. Do not tell staff they can turn it off. If an account has a device or method problem, contact the Super Admin/IT.
- **How long does an MFA session last?** Six hours. After that, the system asks for a new code.

---

## A-03 · MFA challenge (`/admin/mfa/challenge`)

### Purpose

The challenge page verifies the second factor after a correct password. It keeps the admin account protected even if the password is known.

### Required access

A signed-in admin account with MFA enabled whose six-hour verification has expired or is missing.

### What you see

| Element | What it does |
|---|---|
| Heading | **Check your email** for the email method, or **Enter your code** for the authenticator method. |
| 6-digit code field | Accepts the one-time code. |
| **Verify** | Submits the code. |
| **Resend code** | Sends a new email code, subject to a cooldown. |
| Status message | Shows send/verify feedback. |
| Development code box | Only in non-production/testing setups. |

### Step-by-step

1. Sign in with email and password.
2. On the challenge page, open the email inbox (email method) or the authenticator app.
3. Enter the 6-digit code.
4. Select **Verify**.
5. If the code is accepted, the system opens the intended admin page.
6. If the code did not arrive, select **Resend code** after the cooldown and check the inbox again.

### What you should see after

- Access to the admin console.
- A six-hour MFA session before the next challenge.

### Notes and common questions

- **The code expired.** Request a new one. Do not reuse an old code.
- **The resend link is disabled.** Wait for the cooldown shown on the page.
- **The page keeps returning to the challenge.** Check that the server time and the authenticator device time are correct. If the problem continues, contact the Super Admin.
- **I closed the browser.** Sign in again; a new challenge is expected.

---

## A-04 · Dashboard — Report (`/admin/report`)

### Purpose

The Dashboard is the reporting page. It summarizes inquiries, reservations, themes, and inquiry categories for a selected period. It is the first page most staff open at the start of a shift.

### Required access

**Reports** permission (`reports`). The menu item is **Dashboard**.

### What you see

| Area | What it contains |
|---|---|
| Page header | **Report Dashboard** and a short description. |
| **Download Summary** | Downloads the KPIs and chart data for the selected period. |
| **Refresh Data** | Reloads the dashboard data. |
| **Last updated** | The time the data was generated. |
| **Period** selector | **This Week**, **This Month**, **Last 3 Months**, **This Year**, **All Time**. |
| KPI cards | **Total Inquiries** and **Total Reservations**, each with a percentage change versus the previous period. |
| Chart: Inquiries by date submitted | Inquiry patterns over time, with **Peak** and **Average Daily** statistics. |
| Chart: Reservations by event date | Bookings by event date, with **Best period** and **Growth Rate** statistics. |
| Chart: Theme Popularity | Most requested themes and packages, with **Most Popular** and **Total Themes** statistics. |
| Chart: Inquiry Categories | Breakdown by inquiry type, with **Top Category** and **Total Categories** statistics. |

### Step-by-step

1. Open **Dashboard** from the admin navigation.
2. Choose a **Period**.
3. Read the two KPI cards and their percentage changes.
4. Review each chart and its footer statistics.
5. Hover over or select chart points to inspect values, depending on the chart.
6. Select **Refresh Data** to reload the dashboard if the page has been open for a while.
7. Select **Download Summary** to download the same period's data for a report or meeting.
8. Use the result to decide what needs attention (for example, a spike in inquiries or a popular theme).

### What you should see after

- The KPIs and charts update for the selected period.
- The **Last updated** time refreshes.
- The export file matches the selected period.

### Notes and common questions

- **The numbers look different from the Reservations page.** The dashboard is a period summary. The Reservations page lists individual records and has its own filters.
- **A chart is empty.** There may be no records in the selected period. Try **All Time**.
- **The export includes what?** The KPIs and chart data for the current period. It is a summary, not a full transaction export.
- **Who can see this?** Only admins with the **Reports** permission. The **Reports Only** preset includes Reports and Packages.

---

## A-05 · Packages (`/admin/home`)

### Purpose

The Packages page manages the packages shown on the patron Packages page. A package has a name, description, main photo, inclusions, and one or more linked venues. Venue rental pricing is managed on the **Venues** page.

### Required access

**Packages** permission (`packages`). The menu item is **Packages**.

### What you see

| Area | What it contains |
|---|---|
| Page information | A short **How packages work** guide. |
| Package cards | The current packages, each with a photo, name, description, inclusions, linked venues, and a **View** action. |
| Overflow menu | **Edit** and **Delete** for each package. |
| **+ Add New Package** | Opens the create dialog. |
| **Manage venue photos** | Opens the **Venues** page. |
| View Package dialog | Photo, description, inclusions, venue rental estimate, and venue rates. |
| Add/Edit dialogs | Name, description, photo, venue checkboxes, and inclusions. |

### Step-by-step — add a package

1. Open **Packages** from the admin navigation.
2. Select **+ Add New Package**.
3. Enter the **Package name** (required).
4. Enter the **Description**.
5. Upload the **main photo**:
   - JPEG, PNG, or GIF,
   - maximum 2 MB.
6. Tick the **venue(s)** where the package is offered.
7. Add **inclusions**:
   - type an inclusion in the row,
   - use the add control to add more,
   - use the arrow controls to reorder,
   - remove a row if it is not needed.
8. Select **Add Package**.
9. Confirm that the package appears in the grid.

### Step-by-step — edit a package

1. Open the overflow menu on the package card.
2. Select **Edit**.
3. Change the name, description, venues, or inclusions.
4. Upload a new main photo only if the photo should change. Leaving the photo field empty keeps the current photo.
5. Select **Save Changes**.

### Step-by-step — delete a package

1. Open the overflow menu on the package card.
2. Select **Delete**.
3. Confirm the deletion.

> **Warning:** deleting a package also removes its photo files. It cannot be undone from this page.

### What you should see after

- The package appears, updates, or disappears on the admin grid.
- The patron **Packages** page reflects the change.
- The venue rental estimate uses the rates linked to the package's venues.

### Notes and common questions

- **Where do I set the price?** On **Venues → Venue pricing options**. Packages do not store their own rental price.
- **Why is the photo missing?** The upload may have failed, or the file may have been deleted. Edit the package and upload the photo again.
- **Can I have more than one photo per package?** The current package form uses one main package photo. Venue photos are managed separately on the **Venues** page.
- **Can I delete a package that patrons are using?** The package will disappear from the public page. Existing bookings keep their saved data and price snapshot.
- **Why does the patron page say "Contact us for venue pricing"?** The linked venue has no pricing options yet.

---

## A-06 · Venues (`/admin/venues`)

### Purpose

The Venues page manages the venue catalog: name, capacity, description, photo gallery, active status, and pricing options. Venue photos are uploaded once and reused by every package linked to that venue.

### Required access

**Packages** permission group; the menu item is **Venues**.

### What you see

| Area | What it contains |
|---|---|
| Page information | A short **How venue galleries work** guide. |
| **Add a venue** | Name, capacity, and description. |
| Venue cards | Venue name, capacity, description, photo gallery, pricing options, and actions. |
| Photo gallery | Photos with selection checkboxes, a **Make cover** action, and delete actions. |
| Upload control | Adds photos to the venue. |
| **Edit venue** | Updates the name, capacity, description, active status, and rates. |
| **Venue pricing options** | One or more options, each with a label, period (Any/AM/PM), and price. |
| Delete venue | Removes the venue and its gallery, subject to the package rule. |

### Step-by-step — add a venue

1. Open **Venues**.
2. In **Add a venue**, enter the **Venue name** (required and unique).
3. Enter the **Capacity (pax)** if known.
4. Enter the **Description**.
5. Select **Add venue**.
6. On the new venue card, upload photos:
   - JPEG, PNG, JPG, or WebP,
   - maximum 4 MB per photo.
7. Use **Make cover** on the photo that should be the first/cover photo.
8. Add **Venue pricing options**:
   - **Option name** (for example, "Air-conditioned AM"),
   - **Period**: **Any**, **AM**, or **PM**,
   - **Price (₱)**.
9. Save the venue changes.

### Step-by-step — manage photos

1. Open the venue card.
2. Select one or more photos with the checkboxes.
3. Use **Delete selected** to remove multiple photos, or the single-photo delete action.
4. Use **Make cover** on another photo to change the cover.
5. Confirm destructive actions when prompted.

### Step-by-step — edit venue details and rates

1. Open the venue card's edit area.
2. Change the name, capacity, description, or **Active** status.
3. Edit the pricing option rows:
   - leave **Period** blank for an "any time" rate,
   - set **AM** or **PM** for a slot-specific rate.
4. Select **Save changes**.

### Step-by-step — delete a venue

1. Select the venue's delete action.
2. Confirm the deletion.
3. If the venue still has packages linked to it, the system refuses the deletion. Move those packages to another venue first.

### What you should see after

- The venue appears on the landing page, the Patron Packages page gallery, and the reservation page's venue options (according to the form configuration).
- The venue photos are reused by every linked package.
- Rate changes affect **new estimates only**. Existing bookings keep their saved price snapshot.

### Notes and common questions

- **Why can't I delete this venue?** Packages are still linked to it. Edit the packages and remove the venue link first.
- **Why is the cover photo not the first one I uploaded?** The cover is whichever photo has the cover flag. Use **Make cover** to change it.
- **Why did my rate not change an old booking?** That is intentional. Old bookings keep their price snapshot.
- **What does "Any" period mean?** The rate applies regardless of AM or PM. Use AM/PM rates when the price depends on the slot.

---

## A-07 · Booking Calendar (`/admin/reserve`)

### Purpose

The Booking Calendar is the admin's date-control and manual-booking page. It shows how full each date is, lets staff override a date's status, shows which venues are free, and lets staff create a booking request on a patron's behalf.

### Required access

**Reservations** permission (`reservations`). The menu item is under **Reservations → Booking Calendar**.

### What you see

| Area | What it contains |
|---|---|
| Page information | A short **How to create a reservation** guide. |
| Calendar | Month view with the availability legend. |
| Date status panel | Opens when a date is selected. |
| Status selector | **No Status**, **Available**, **Half Full**, **Nearly Full**, **Full**, **Closed**. |
| Status reason and confirmation | Shown when closing a date that still has bookings. |
| Venue panel | The venues that are still free on the selected date. |
| Reservation form | The same dynamic reservation form used by patrons. |
| Submit button | **Submit Inquiry**. |

### The availability legend

| Status | Meaning |
|---|---|
| **Available** | The date can be requested. |
| **Limited** | Some slots are taken. |
| **Nearly Full** | Few slots remain. |
| **Full** | The date is at the daily limit. |
| **Closed** | The admin has blocked the date. |

> Only **confirmed reservations** count toward the automatic availability. An inquiry does not change the automatic count, but it can block a duplicate request for the same venue, date, and period. A manual status override replaces the automatic count.

### Step-by-step — set a date's status

1. Open **Booking Calendar**.
2. Select a date on the calendar.
3. In the status panel, choose:
   - **Available**,
   - **Half Full**,
   - **Nearly Full**,
   - **Full**, or
   - **Closed**.
4. If the date is being closed and still has bookings, enter a **reason** and confirm the booking count notice.
5. Select **Save**.
6. To remove an override, choose **No Status** and save. The date returns to the automatic count.

### Step-by-step — create a reservation for a patron

1. Select the date on the calendar.
2. Check the **Venues on this date** panel.
3. Complete the reservation form with the patron's details.
4. If the date is full or closed, the Date field shows a notice and is cleared. Choose another date or handle the request through the waitlist.
5. Select **Submit Inquiry**.
6. The new request appears in **Reservations** with the stage **Inquiry**.

### What you should see after

- The date's color/legend updates.
- The override is saved and visible to patrons on the reservation calendar.
- A manually created booking appears in the **Reservations** panel as an inquiry.

### Notes and common questions

- **Available is refused.** The date already holds the daily limit of confirmed reservations. Use **Full** or **Closed** instead, or check the existing bookings.
- **Closing a date does not cancel bookings.** It only blocks new requests. Existing confirmed bookings remain.
- **Why did the form clear my date?** The date is full or closed. This is a safety check, not a data loss bug.
- **Why can I open a full or closed date?** Staff need to inspect the date's status and bookings. The status panel is still available.
- **Who can use this page?** Admins with **Reservations** permission. The inquiry actions may also require the **Inquiries** permission, and the record actions may require **Reservations – record actions** depending on the preset.

---

## A-08 · Reservations (`/admin/reservations`)

### Purpose

The Reservations panel is the main booking workspace. One row represents one booking request (an inquiry), with its reservation (if any) and approved payments folded in. The **stage** is derived from the inquiry status, the reservation status, and the approved payment total.

### Required access

Any of **Reservations**, **Reservations – inquiry actions**, or **Reservations – record actions** (`reservations`, `inquiries`, `reserve-logs`). The menu item is under **Reservations → Reservations**.

### What you see

| Area | What it contains |
|---|---|
| Page information | A short **How the reservations panel works** guide. |
| Search | Name, email, contact, code, venue, or event type. |
| **Stage** filter | All stages, Inquiry, In Progress, Confirmed, Pencil Booked, Booked, Completed, Cancelled, Refunded, Reservation removed. |
| **From** and **To** | Date filters. |
| Table columns | **Patron**, **Code**, **Event**, **Venue**, **Stage**, **Payment**, **Status**, **Actions**. |
| **Export CSV** | Downloads the current filter. |
| Record drawer | Opens from **View** and shows details, payments, cancellation, consent, and activity history. |
| Reply dialog | Opens from **Reply**; includes **AI Draft Reply**. |
| AI Event Brief | Generates a short handoff summary for a reservation. |
| Delete reservation | Removes the reservation while keeping the inquiry. |

### The nine stages

| Stage | What it means |
|---|---|
| **Inquiry** | A new request with no reservation yet, typically status **Pending**. |
| **In Progress** | Staff are working on the inquiry. |
| **Confirmed** | The inquiry was confirmed and a reservation exists, but no approved payment has been recorded. |
| **Pencil Booked** | A down payment was received and approved, but the agreed total is not covered yet. A down payment lands here. |
| **Booked** | The approved payments cover the agreed total in full. |
| **Completed** | The reservation status is **completed** (the event is done). |
| **Cancelled** | The reservation was cancelled and there is no refunded payment. |
| **Refunded** | The reservation was cancelled and a payment is marked **refunded**. |
| **Reservation removed** | The reservation row was deleted, but the inquiry remains. |

### Step-by-step — review and progress an inquiry

1. Open **Reservations**.
2. Use the **Stage** filter to find **Inquiry**, or search by the patron's name, email, or code.
3. Select **View** to open the record drawer and read the submitted details.
4. If the request is being worked on, change the status dropdown from **Inquiry** to **In Progress**.
5. Use **Reply** if the patron needs a question answered or more information.

### Step-by-step — confirm a reservation

1. Open the record with no reservation yet.
2. In the **Status** column, choose **Confirm reservation** (the `Completed` inquiry status).
3. If the inquiry has no AM or PM period, choose the period in the dialog.
4. The system checks:
   - the venue slot,
   - the daily cap.
5. If the slot is available, the system creates the reservation, sets it to **Active**, and sends the patron a confirmation email.
6. The row stage becomes **Confirmed**.

### Step-by-step — record the reservation total

1. Open the record with **View**.
2. In the record drawer, find **Reservation total**.
3. Enter the agreed total (for example, `125000.00`).
4. Select **Save total**.
5. If approved payments exist without a recorded amount, confirm the prompt to record them.
6. The stage can now move from **Pencil Booked** to **Booked** when the approved payments cover the total.

### Step-by-step — change the reservation status

1. For a row with a reservation, use the **Status** dropdown.
2. Choose:
   - **Active**,
   - **Completed**, or
   - **Cancelled**.
3. Confirm the change.
4. Cancelling a reservation also marks the linked inquiry as **Cancelled**.

### Step-by-step — reply to an inquiry

1. Select **Reply** on the row (or **Reply** in the record drawer).
2. Read the patron's message and event details.
3. Select **AI Draft Reply** if a starting draft is helpful.
4. **Review and edit the AI draft before sending.** It uses the patron's name, event details, and message, but it can be wrong or incomplete.
5. Select **Send Reply**.
6. The patron receives the reply at the booking email.

### Step-by-step — view the record and history

1. Select **View**.
2. Review:
   - patron and event details,
   - inquiry status and reservation status,
   - total and approved paid amount,
   - payments,
   - cancellation request (if any),
   - consent record,
   - the full activity history.
3. Use the history to explain what happened without checking multiple pages.

### Step-by-step — generate an AI Event Brief

1. Select **AI Event Brief** from the row's overflow menu.
2. Wait for the brief.
3. Use it as a handoff summary for the event team. Verify the details against the record before relying on it.

### Step-by-step — delete a reservation

1. Open the overflow menu on a row with a reservation.
2. Select **Delete reservation**.
3. Confirm the deletion.
4. The reservation is removed, but the inquiry remains. The stage becomes **Reservation removed**.
5. Deleting an active reservation notifies the waitlist automatically, because the date may have freed up.

### Step-by-step — export

1. Apply the filters you need.
2. Select **Export CSV**.
3. The file downloads with the current filter. The export is written to the audit trail.

### What you should see after

- The row's stage, status, payment, and actions reflect the change.
- The patron receives the relevant email (confirmation, cancellation, reply, or payment notice).
- The audit log records the action.

### Notes and common questions

- **Why is the stage different from the inquiry status?** The stage is a read-only summary. It gives the reservation precedence over the inquiry status because the reservation is what occupies the venue and what payments are measured against.
- **Why does a down payment show "Pencil Booked"?** The approved payment is less than the agreed total, so the reservation is only pencilled in. Record the total in the drawer, then verify more payments or mark the balance as paid; once the approved payments cover the total the stage becomes **Booked**.
- **Why is the payment column "no total"?** The reservation total has not been recorded yet.
- **Can I undo a confirmation?** You can cancel the reservation, but that also cancels the inquiry. Deleting the reservation leaves the inquiry behind as **Reservation removed**.
- **Why can't I change the status?** The account may have view-only permissions, or the row may have no reservation and the inquiry actions are not granted.

---

## A-09 · Payment Logs (`/admin/payment-logs`)

### Purpose

Payment Logs is where staff verify patron receipts and manage payment status. It groups payments by patron/reservation and shows the total, approved paid amount, remaining balance, confirmation count, and pending count.

### Required access

**Payment Logs** permission (`payment-logs`). The menu item is under **Reservations → Payment Logs**.

### What you see

| Area | What it contains |
|---|---|
| Page title | **Payment Logs**. |
| Search | Name, email, or reservation code. |
| Info button | Opens **Understanding payment totals**. |
| Summary table | Name / Reservation, Email, Total, Paid So Far, Remaining, Confirmation, Pending, Payment Details. |
| Payment rows | Payment Type, Payment Method, Tracking Code, Amount, Status, Receipt. |
| Status dropdown | Pending, Approved, Rejected, Refunded. |
| Receipt viewer | Opens the uploaded image or PDF. |
| Status confirmation dialog | Explains the change and, for refunds, requires a written note. |

### Step-by-step — review a receipt

1. Open **Payment Logs**.
2. Search by name, email, or reservation code.
3. Find the payment row.
4. Select **View Receipt** to open the receipt viewer.
5. Compare the receipt with:
   - the patron name,
   - the reservation code,
   - the amount,
   - the payment method.
6. Close the viewer.

### Step-by-step — approve a payment

1. Open the payment's **Status** dropdown.
2. Choose **Approved**.
3. Confirm the change in the dialog.
4. The approved amount counts toward **Paid So Far**.
5. The patron receives a payment approval email.

### Step-by-step — reject a payment

1. Choose **Rejected** in the status dropdown.
2. Add a note explaining the decision if the dialog asks for one.
3. Confirm.
4. The patron receives a payment rejection email.

### Step-by-step — refund a payment

1. Choose **Refunded**.
2. Enter a written note. Refunding always requires an explanation.
3. Confirm.
4. The patron receives a refund email.
5. The reservation stage may become **Refunded** if the reservation is cancelled and a payment is refunded.

### What you should see after

- The payment status changes.
- The summary totals update:
  - **Paid So Far** = sum of approved payments,
  - **Remaining** = total minus approved paid,
  - **Confirmation** and **Pending** counts update.
- The audit log records the change.
- The patron is notified for the notifiable statuses.

### Notes and common questions

- **Why is "Paid So Far" less than the receipt amount?** Only **approved** payments count. Pending or rejected payments do not.
- **Why is the receipt missing?** The patron may not have uploaded one, or the file may be unavailable. Use the reservation code to contact the patron.
- **What if an approved payment has no amount?** The system may ask for confirmation when the reservation total is saved. Check the record in **Reservations → View**.
- **Can I change a payment after approving it?** Yes, the status dropdown allows a later change, but it is audited and may notify the patron. Use it carefully.
- **Who can see receipts?** Admins with **Payment Logs** permission. Receipts are streamed through the admin route, not exposed as a public link.

---

## A-10 · Cancellation Requests (`/admin/cancellations`)

### Purpose

Cancellation Requests is where staff review patron cancellation requests, decide the refund outcome, and approve or deny the request. Approval cancels the reservation and its inquiry; denial keeps the booking.

### Required access

**Cancellation Requests** permission (`cancellations`). The menu item is under **Reservations → Cancellation Requests**.

### What you see

| Area | What it contains |
|---|---|
| Page information | A short **How cancellation requests are reviewed** guide. |
| Search | Name, email, or reservation code. |
| Table columns | **ID**, **Patron**, **Reservation Code**, **Date**, **Venue**, **Reason**, **Refund**, **Status**, **Requested**, **Processed by**, **Actions**. |
| **Approve** | Opens the approval dialog. |
| **Deny** | Opens the denial dialog. |
| Approve dialog | Refund summary, refund decision, per-payment decisions (when needed), and a required reason. |
| Deny dialog | A required reason. |

### Step-by-step — approve a cancellation

1. Open **Cancellation Requests**.
2. Find the **Pending** request.
3. Select **Approve**.
4. Review the **Refund** summary:
   - the policy determination,
   - the refund amount (if applicable),
   - the policy version.
5. Choose the **Refund decision**:
   - **Policy** (keep the frozen policy determination),
   - **Refund**, or
   - **No refund**.
6. If the dialog asks about pending payments, choose one option per payment:
   - void it, or
   - leave it for review.
7. Enter a **reason** (required; at least 5 characters). The reason is recorded in the audit trail.
8. Confirm the approval.
9. The system:
   - marks the request **Approved**,
   - marks the reservation **Cancelled**,
   - marks the inquiry **Cancelled**,
   - records the refund decision,
   - emails the patron,
   - may offer the freed date to the next waitlist entry.

### Step-by-step — deny a cancellation

1. Select **Deny** on the pending request.
2. Enter a **reason** (required; at least 5 characters).
3. Confirm the denial.
4. The booking stays as it is.
5. The patron receives a cancellation denial email.

### What you should see after

- The request status becomes **Approved** or **Denied**.
- The **Processed by** column shows the admin.
- The reservation and inquiry reflect the decision.
- The patron receives the decision email.
- The audit log records the decision and reason.

### Notes and common questions

- **Can I process the same request twice?** No. Only a **Pending** request can be approved or denied.
- **What does "policy" mean?** The system freezes the refund determination when the request is made. Choosing **Policy** keeps that determination. Choosing **Refund** or **No refund** overrides it and is recorded as an override.
- **What happens to pending receipts?** The server requires a decision for each pending payment before approval. Void it or leave it for review.
- **Does approval always refund?** No. The refund decision is separate from the cancellation decision.
- **Will the date be offered to the waitlist?** Yes, approval can trigger an automatic offer to the next person on the waitlist.

---

## A-11 · Waitlist (`/admin/waitlist`)

### Purpose

The Waitlist page is a read-only monitor of patrons waiting for full or closed dates. Entries are created by patrons from the reservation calendar. Staff do not add or remove entries here.

### Required access

**Waitlist** permission (`waitlist`). The menu item is under **Reservations → Waitlist**.

### What you see

| Area | What it contains |
|---|---|
| Page information | A short **How the waitlist works** guide. |
| Search | Patron name or email. |
| Table columns | **Patron Name**, **Email**, **Status**, **Joined**, **Notified At**, **Claimed At**. |
| Status values | `waiting`, `notified`, `claimed`, `expired`. |

### Step-by-step — monitor the waitlist

1. Open **Waitlist**.
2. Search for a patron if needed.
3. Read the status:
   - **waiting** — in line, no offer yet,
   - **notified** — an offer was emailed; the 24-hour window is running,
   - **claimed** — the patron submitted a booking for that date,
   - **expired** — the window passed; the next person is offered the date.
4. Use the timestamps to confirm when the offer was sent and claimed.
5. Do not manually add or edit entries. The system manages the queue.

### What you should see after

- The list reflects the current queue.
- A newly joined patron appears as **waiting**.
- A patron who submits a booking for the offered date becomes **claimed**.
- An expired offer becomes **expired**.

### Notes and common questions

- **Why is the page read-only?** The waitlist is automatic. Manual edits would break the one-offer-per-date rule.
- **When is an offer sent?** When a slot frees up, for example after a cancellation approval or a reservation deletion.
- **How long is the offer?** 24 hours. Only one offer per date is open at a time.
- **When are expired offers checked?** When the calendar is loaded, when a patron joins the waitlist, or when a cancellation is approved. The sweep runs at most once every five minutes.
- **Can an expired patron rejoin?** Yes. An expired entry can be changed back to `waiting`.

---

## A-12 · Customer Feedback (`/admin/feedback`)

### Purpose

Customer Feedback has two jobs:

1. **Moderate verified booking reviews** — approve them for the public landing page or unpublish them.
2. **Review general feedback** — read, search, and delete messages sent through the patron Feedback page.

### Required access

**Feedback** permission (`feedback`). The menu item is under **Records → Customer Feedback**.

### What you see

| Area | What it contains |
|---|---|
| **Verified booking reviews** | Patron, Rating, Review, Status, Submitted, Action. |
| Review status | **Published** or **Pending approval**. |
| Review action | **Approve** or **Unpublish**. |
| General feedback search | Name, email, or message. |
| General feedback table | Checkbox, Name, Email, Message, Submitted At, Actions. |
| **Delete selected** | Bulk delete for selected feedback. |
| View dialog | Full feedback details. |

### Step-by-step — approve or unpublish a review

1. Open **Customer Feedback**.
2. In **Verified booking reviews**, read the patron, rating, and review.
3. Select **Approve** for a pending review.
4. To remove a published review from the public page, select **Unpublish**.
5. Confirm the change.

### Step-by-step — review general feedback

1. Use the search box to find a message.
2. Select **View** to read the full message.
3. Close the dialog when done.
4. To delete one message, use its delete action and confirm.
5. To delete several, tick the checkboxes and select **Delete selected**, then confirm.

### What you should see after

- An approved review appears on the public landing page (first name only).
- An unpublished review disappears from the public page.
- Deleted feedback is removed from the list.

### Notes and common questions

- **Why don't I see tracking codes or booking emails on reviews?** The page deliberately hides them; reviews show the display name only.
- **Can I edit a review?** No. You can approve, unpublish, or delete it.
- **Why is a review "Pending approval"?** New reviews stay private until staff approve them.
- **Is general feedback published?** No. It is internal.
- **What is "verified"?** The patron supplied a tracking code and booking email that match a **completed** reservation. One review is allowed per booking.

---

## A-13 · Audit Logs (`/admin/audit-logs`)

### Purpose

Audit Logs is a read-only trail of admin and system actions. It answers "who did what, when, from which IP, and on which route?" Use it for investigations, accountability, and client questions.

### Required access

**Audit Logs** permission (`audit-logs`). The menu item is under **Records → Audit Logs**.

### What you see

| Area | What it contains |
|---|---|
| Search | Description, action, admin, IP, or route. |
| Category filter | The audit category. |
| Admin filter | The admin account. |
| **From** and **To** | Date range. |
| Table columns | **When**, **Admin**, **Type**, **Activity**, **Details**, **IP address**, **Actions**. |
| **Export CSV** | Downloads the audit log. |
| Detail modal | When, admin, category, activity, subject, request, IP, log ID, description, user agent. |

### Step-by-step — find an audit entry

1. Open **Audit Logs**.
2. Use the search box for a description, action, admin name, IP, or route.
3. Narrow the results with **Category**, **Admin**, **From**, and **To**.
4. Select **View** on a row.
5. Read the detail modal, including the description and user agent.
6. Close the modal.

### Step-by-step — export

1. Apply the filters.
2. Select **Export CSV**.
3. The export is written to the audit trail as well.

### What you should see after

- The filtered list updates.
- The detail modal shows the full entry.
- The export matches the filters.

### Notes and common questions

- **Can I edit or delete an audit entry?** No. The log is read-only.
- **Why is an action missing?** Not every background event is an audit entry. The audit log focuses on admin actions and important system events.
- **What does the IP address mean?** The address the request came from. It may be a proxy or NAT address.
- **Who can see audit logs?** Admins with the **Audit Logs** permission. The **View Only** preset does **not** include Audit Logs. Use **Full Access** or grant the permission explicitly.

---

## A-14 · Incident Logs (`/admin/incident-logs`)

### Purpose

Incident Logs records security or operational incidents, their severity, status, detection time, resolution, and who reported them. It supports the security review and the **Report an Issue** process.

### Required access

**Incident Logs** permission (`incident-logs`). The menu item is under **Records → Incident Logs**.

### What you see

| Area | What it contains |
|---|---|
| **+ Log Incident** | Opens the create dialog. |
| Stat cards | **Resolved / Closed** and **Critical (Unresolved)**. |
| Table columns | **ID**, **Title**, **Severity**, **Status**, **Detected**, **Resolved**, **Reported By**, **Actions**. |
| Create dialog | Title, description, severity, detected at, reported by. |
| View dialog | Incident details. |
| Resolve dialog | Status, resolution, resolved at. |
| Delete action | Removes the incident after confirmation. |

### Step-by-step — log an incident

1. Open **Incident Logs**.
2. Select **+ Log Incident**.
3. Enter a **Title** (for example, "Unauthorized login attempt detected").
4. Enter a **Description**: what happened, how it was detected, and any immediate action.
5. Choose the **Severity**:
   - **Low**,
   - **Medium**,
   - **High**,
   - **Critical**.
6. Set **Detected at** (defaults to now).
7. Enter **Reported by** (for example, the admin name, a walk-in patron, or a system alert).
8. Select **Log Incident**.

### Step-by-step — resolve an incident

1. Find the incident.
2. Select the resolve action.
3. Choose the **Status**:
   - **Open**,
   - **Investigating**,
   - **Resolved**,
   - **Closed**.
4. Enter the **Resolution** (how it was resolved or what remediation was done).
5. Set **Resolved at**.
6. Select **Update Incident**.

### Step-by-step — delete an incident

1. Select the delete action.
2. Confirm the deletion.

### What you should see after

- The incident appears with its severity and status.
- The resolved date and resolution are recorded.
- The incident is available for the security review and the audit trail.

### Notes and common questions

- **What is the difference between Audit Logs and Incident Logs?** Audit Logs are the automatic trail of actions. Incident Logs are the human-written record of a security or operational event.
- **Should I log every error?** Log security-relevant events, suspicious activity, data issues, and operational incidents. Routine user errors belong in support notes, not necessarily here.
- **How do I report a security issue?** Use **Report an Issue** in the account menu. It shows the security contact and response time, and reminds staff to record the incident in **Incident Logs**.
- **Can I edit an incident?** Yes. Open the incident and use the update/resolve flow to change its status, resolution notes, and resolved time. Keep the record factual.

---

## A-15 · Payment Settings (`/admin/payment-settings`)

### Purpose

Payment Settings controls the GCash, bank transfer, and cash instructions that patrons see on the Payment page. It also stores the contact information shown with those instructions.

### Required access

**Payment Settings** permission (`payment-settings`). The menu item is under **Settings → Payment Settings**.

### What you see

| Section | What it contains |
|---|---|
| Page information | A short **How payment settings work** guide. |
| **GCash** | Account name, mobile number, and a QR image upload. |
| **Bank Transfer (QRPH)** | Bank name, account name, and a QR image upload. |
| **Cash Payment** | Cash instructions. |
| **Contact Information** | Contact details shown to patrons. |
| **Save Settings** | Applies the changes immediately. |

### Step-by-step

1. Open **Payment Settings**.
2. Update the **GCash** details:
   - account name,
   - mobile number,
   - upload a replacement QR image if needed.
3. Update the **Bank Transfer** details:
   - bank name,
   - account name,
   - upload a replacement QR image if needed.
4. Update the **Cash Payment** instructions.
5. Update the **Contact Information**.
6. For each QR upload:
   - accepted formats: JPG, JPEG, PNG, or WebP,
   - maximum 2 MB.
   - Leave the file field empty to keep the current image.
7. Select **Save Settings**.
8. Open the patron **Payment** page to confirm the new instructions.

### What you should see after

- The patron Payment page shows the new details and QR codes.
- The changes apply immediately.
- Existing payment records are not changed.

### Notes and common questions

- **I uploaded a QR but it does not show.** Check the file format and size. Save again, then refresh the patron Payment page.
- **Can I remove a QR?** Upload a replacement, or clear the setting according to the field behavior. If unsure, keep the old image until the new one is ready.
- **Does this change the refund policy?** No. Refund policy is separate and versioned. Payment Settings only controls the payment instructions and contact details.
- **Who can change this?** Admins with **Payment Settings** permission. Be careful: these details are shown to patrons.

---

## A-16 · Admin Profile (`/admin/profile`)

### Purpose

Admin Profile is the signed-in admin's account page. It shows profile information, MFA status, and admin history, and lets the admin edit their details and change their password.

### Required access

Every signed-in admin. The account menu item is **Admin Profile**.

### What you see

| Area | What it contains |
|---|---|
| Profile card | Profile picture, name, email, phone, username, password status. |
| **Edit Profile** | Name, email, phone, and read-only username. |
| **Two-Factor Authentication (2FA)** | Status (**Enabled** or **Not Set Up**), method, and a six-hour session note. |
| **Set Up Two-Factor Authentication** | Shown when MFA is not set up. |
| **Admin History** | Filter, **Clear History**, stats (total, today, this week), activity list, **Load More**. |
| **Change Password** | Current password, email code, new password, confirmation. |
| Logout | In the account menu. |

### Step-by-step — edit profile

1. Open the account menu and select **Admin Profile**.
2. Select **Edit Profile**.
3. Change the **Name**, **Email**, or **Phone**.
4. The **Username** is read-only.
5. Select **Save**.
6. Confirm the success message.

### Step-by-step — change password

1. On **Admin Profile**, select **Change** next to **Password**.
2. Enter the **Current Password**.
3. Select **Send Code to Email**.
4. Open the admin email inbox and copy the 6-digit code.
5. Enter the **Reset Code**.
6. Enter the **New Password**:
   - at least 8 characters,
   - at least one uppercase letter,
   - at least one number,
   - at least one special character.
7. Enter the **Confirm New Password**.
8. Select the save/change button.
9. The system signs out the other active sessions; the current session can continue.

### Step-by-step — review admin history

1. In **Admin History**, choose a filter:
   - **All Activities**,
   - **Login/Logout**,
   - **Profile Changes**,
   - **System Actions**,
   - **Security**.
2. Read the stats and the activity list.
3. Select **Load More** to see older entries.
4. Use **Clear History** only if you are sure. It clears the visible admin history for the account.

### What you should see after

- The profile information updates.
- The password change succeeds and the old password stops working.
- The history list refreshes with the latest activity.

### Notes and common questions

- **The profile picture does not change.** In the current version, the profile update saves the name, email, and phone. Treat the profile picture control as display-only unless the deployment has a working upload. See Appendix E.
- **MFA is "Not Set Up".** Select **Set Up Two-Factor Authentication** and complete the setup. Access to other admin pages is blocked until MFA is set up.
- **I cannot disable MFA.** The profile page states that two-factor authentication is mandated. Do not promise staff that it can be turned off.
- **I forgot my current password.** A signed-in admin needs the current password to change it. If it is forgotten, contact the Super Admin/IT for an account reset.
- **The email code expired.** Request a new code. The code has a short validity window and a limited number of attempts.

---

## A-17 · IT Management (`/admin/it/dashboard`)

### Purpose

IT Management is the Super Admin's staff-account page. It creates admin accounts, edits them, deactivates or restores them, deletes them permanently, and opens page permissions.

### Required access

`super_admin` role only. The menu item is under **Settings → IT Management**.

### What you see

| Area | What it contains |
|---|---|
| Stats | **Active Admins**, **Deactivated**, **Total Accounts**. |
| **+ Create New Admin** | Opens the create dialog. |
| Table columns | **ID**, **Name**, **Email**, **Phone**, **Role**, **Status**, **Actions**. |
| Actions | Edit, Permissions, Deactivate, Restore, Delete Forever. |
| Create/Edit dialog | First name, last name, email, phone, password, confirm password, profile picture. |

### Step-by-step — create an admin account

1. Open **IT Management**.
2. Select **+ Create New Admin**.
3. Enter the **First Name** and **Last Name**.
4. Enter the **Email**.
5. Enter the **Phone** (up to 11 characters).
6. Enter a **Password** and **Confirm Password**. The password must:
   - be at least 8 characters,
   - contain an uppercase letter,
   - contain a number,
   - contain a special character.
7. Choose a **Profile Picture** if the option is available.
8. Select **Create Admin**.
9. The new account is created with the regular `admin` role and **no page permissions**.
10. Give the account page permissions on **Page Permissions**.
11. Ask the new admin to sign in and complete MFA setup.

### Step-by-step — edit an admin

1. Select **Edit** on the account.
2. Change the name, email, phone, or password.
3. Leave the password blank to keep the current password.
4. The role is shown but cannot be changed to `super_admin` through this page. The Super Admin role is database-only.
5. Save.

### Step-by-step — deactivate, restore, or delete

1. **Deactivate**: temporarily disables the account. The admin can no longer sign in.
2. **Restore**: reactivates a deactivated account.
3. **Delete Forever**: permanently removes the account. This cannot be undone.
4. Confirm each action in the dialog.

### What you should see after

- The account list and stats update.
- A deactivated account shows as **Deactivated**.
- A restored account shows as **Active**.
- A deleted account is removed from the list.

### Notes and common questions

- **Why can't I create a Super Admin?** The UI always creates the regular `admin` role. The `super_admin` role is created in the database for safety.
- **Why can't I deactivate or delete a Super Admin?** The system protects the Super Admin account from these actions.
- **Why can't the new admin see any pages?** New accounts start with the **No Access** preset. Assign permissions on **Page Permissions**.
- **The new admin cannot sign in.** Check that the account is active, the email is correct, and the password meets the policy. The new admin must complete MFA setup on first login.

---

## A-18 · Page Permissions (`/admin/it/permissions/{id}`)

### Purpose

Page Permissions controls which admin pages an account can open. Unchecked pages are hidden from the navigation and blocked on the server.

### Required access

`super_admin` role only. Open it from **IT Management → Permissions** on an admin row.

### What you see

| Area | What it contains |
|---|---|
| Page header | **Page Permissions** and a description. |
| **Presets** | Full Access, View Only, Reports Only, Reservation Handler, Customer Service, No Access. |
| **Available pages** | Checkboxes for the 12 page permissions. |
| **Save Permissions** | Applies the checked pages. |

### The available pages

| Permission label | What it unlocks |
|---|---|
| **Packages** | Packages page and the venue management group. |
| **Reservations (calendar and records)** | Booking Calendar, the Reservations panel, and reservation actions. |
| **Reservations – inquiry actions** | Inquiry status changes, reply, and AI draft. |
| **Reservations – record actions** | Reservation total, reservation status, delete, AI brief, and export. |
| **Payment Logs** | Payment verification and status changes. |
| **Cancellation Requests** | Approve and deny cancellation requests. |
| **Waitlist** | Read-only waitlist monitor. |
| **Incident Logs** | Create, view, resolve, and delete incidents. |
| **Audit Logs** | Read-only audit trail and export. |
| **Reports** | Dashboard and report export. |
| **Feedback** | Review moderation and general feedback. |
| **Payment Settings** | GCash, bank, cash, and contact settings. |

### The presets

| Preset | Pages included |
|---|---|
| **Full Access** | All 12 pages. |
| **View Only** | Inquiries, record actions, Payment Logs, Feedback, Reports. |
| **Reports Only** | Reports and Packages. |
| **Reservation Handler** | Reservations, record actions, Payment Logs, inquiry actions. |
| **Customer Service** | Inquiries, Feedback, record actions, Payment Logs. |
| **No Access** | No pages. The account can still open its profile. |

### Step-by-step — apply a preset

1. Open the admin's **Page Permissions** page.
2. Select a preset.
3. Read the confirmation dialog. It explains what the preset includes.
4. Confirm.
5. The checkboxes update to match the preset.

### Step-by-step — set individual pages

1. Tick or untick the pages in **Available pages**.
2. Select **Save Permissions**.
3. Confirm the success message.
4. Ask the admin to refresh the page or sign in again if the menu does not update.

### What you should see after

- The navigation shows only the permitted pages.
- Direct access to an unpermitted page is blocked on the server.
- The permission change is recorded.

### Notes and common questions

- **Why can't I edit a Super Admin's permissions?** The Super Admin always has full access, and the permissions page refuses to edit that role.
- **Do permissions apply immediately?** Yes. The server checks the permission on every request. The navigation updates on the next page load.
- **Why does the menu show a parent item but no child?** The parent appears when at least one child permission is granted. Check the child permissions.
- **What happens if I choose No Access?** The admin can still open **Admin Profile** but cannot open any operational page. Use this for a new or suspended account.

---

## A-19 · Form Builder (`/admin/forms`)

### Purpose

Form Builder manages the dynamic reservation form used by patrons and by admin staff on the Booking Calendar. It controls the fields, their order, their options, and whether the form is published.

### Required access

`super_admin` role only. The menu item is under **Settings → Form Builder**.

### What you see

| Area | What it contains |
|---|---|
| **Form Builder** title | A short description: changes only affect published forms. |
| Form cards | Form name, description, field count, and status (**Published** or **Draft (unpublished changes)**). |
| **Edit Fields** | Opens the field editor. |
| Field editor | Field list (drag to reorder), Edit, Disable, and an **Add New Field** section. |
| Add New Field | Label, name, field type, placeholder, required, options. |
| Edit Field | The same fields, prefilled. |
| Publish control | Publishes or unpublishes the form. |
| Preview | Opens a read-only preview of the form. |

### Step-by-step — add a field

1. Open **Form Builder**.
2. Select **Edit Fields** on the reservation form.
3. In **Add New Field**, enter a **Label** (for example, "Guest Count").
4. Enter a **Name** (the internal field key).
5. Choose the **Field Type**.
6. Enter a **Placeholder** if helpful.
7. Mark it **Required** if needed.
8. For a select field, add the options:
   - option label,
   - option value.
9. Select **+ Add Field**.
10. The form becomes a **Draft**. Publish it when the change is ready.

### Step-by-step — edit a field

1. Select **Edit** next to the field.
2. Change the label, type, placeholder, required flag, or options.
3. Fixed fields keep their internal name. Changing a fixed field's name is not allowed.
4. Select **Save Changes**.
5. Publish the form when ready.

### Step-by-step — disable a field

1. Select **Disable** next to the field.
2. Read the confirmation. The field is deactivated, not deleted, so existing submitted values are preserved.
3. Confirm.
4. Publish the form when ready.

### Step-by-step — reorder fields

1. Drag the field rows into the desired order.
2. The order saves.
3. Reordering does not unpublish the form. Open **Preview** to confirm the new order, and publish only if the form status is **Draft**.

### Step-by-step — publish or unpublish

1. Select the publish control.
2. **Published** means the live reservation pages use the form.
3. **Draft (unpublished changes)** means the changes are not live.
4. Open **Preview** to check the form before publishing.

### What you should see after

- The field list updates.
- The form status changes to **Draft** after a structural change.
- The live form uses the published version.
- The patron reservation page and the admin Booking Calendar form both reflect the published form.

### Notes and common questions

- **Why did the form become a Draft?** Adding, editing, or disabling a field unpublishes the form so a Super Admin can review the change. Reorder operations save the order; check the status.
- **Can I delete a fixed field?** No. Fixed fields can be edited but not removed. Disabling keeps the historical data.
- **What happens to old submissions?** Disabling preserves the stored values. Deleting fields is intentionally avoided.
- **The patron form says it is unavailable.** Check that the reservation form is **Published**. The system loads the published form when a patron submits.
- **Who can use Form Builder?** Only a Super Admin.

---

## A-20 · Account menu, Report an Issue, and Logout

### Purpose

The account menu contains the admin's personal actions: profile, security reporting, and logout.

### What you see

| Item | What it does |
|---|---|
| **Admin Profile** | Opens the profile page. |
| **Report an Issue** | Opens a security reporting dialog. |
| **Logout** | Ends the admin session. |

### Step-by-step — report an issue

1. Open the account menu (avatar).
2. Select **Report an Issue**.
3. Read the security contact and response time:
   - email: `security@villasalud.com`,
   - response: within 48 hours on business days.
4. Select **Send Email** to open the mail client, or copy the address.
5. After reporting, record the incident in **Incident Logs** for tracking.

### Step-by-step — logout

1. Open the account menu.
2. Select **Logout**.
3. The session ends and the login page opens.

### Notes and common questions

- **Does Home sign me out?** No. The **Home** menu item opens the public landing page in the same session.
- **What should I report?** Suspected unauthorized access, data exposure, phishing, device loss, or any security event. Do not include sensitive data in a public channel.
- **Is the report itself the incident record?** No. The email is the report; the Incident Log is the internal record. Do both.

---

## A-21 · Legacy redirect pages (`/admin/inquiry`, `/admin/reserve-logs`)

### Purpose

These older URLs are kept so bookmarks and links do not break. They redirect to the merged **Reservations** panel.

### What happens

| Old URL | Behavior |
|---|---|
| `/admin/inquiry` | Redirects to `/admin/reservations` with the same query string. |
| `/admin/reserve-logs` | Redirects to `/admin/reservations` with the same query string. |
| `/admin/reserve-logs/export` | Still exports the reservation log CSV. |
| `/admin/audit-logs/export` | Exports the audit log. |
| `/admin/reservations/export` | Exports the current reservations filter. |

### Step-by-step

1. If a bookmark opens one of the old URLs, let it redirect.
2. Use the **Reservations** panel for the merged view.
3. Use the export actions for CSV files.

### Notes and common questions

- **The old inquiry page looks different.** It is a redirect now. The merged panel has the same records plus the reservation and payment information.
- **Where did the reservation logs go?** They are part of **Reservations**. Use **View** to open a record and its history.
- **Why do exports still exist?** Reports and audits need downloadable evidence. The export is written to the audit trail.

---

# PART III — SYSTEM FLOW

> This part shows how the pages connect. The page-by-page details are in Parts I and II. The flow does not need to repeat every page; it focuses on the decisions and handoffs that matter.

## F-01 · Patron journey

```text
1. Discover
   Landing page (/)
   → browse venues, reviews, about, contact
   → open Packages (/home)

2. Choose
   Packages page
   → inspect package, inclusions, venue rental estimate, venue rates
   → choose a venue and event date

3. Request
   Make Reservation (/mreserve)
   → choose an available date
   → check venue availability panel
   → complete the form (name, email, contact, date, period, time, venue, event type, theme)
   → accept privacy notice and reservation rules
   → submit once
   → receive tracking code on screen and by email
   → status: Pending / stage: Inquiry

4. Wait for review
   Admin reviews the inquiry
   → may reply, ask questions, or move it to In Progress
   → may confirm it (creates the reservation) or cancel it

5. Pay
   After the reservation is active:
   Payment (/payment)
   → enter full name, booking email, reservation code
   → choose Full Payment or Downpayment
   → choose Cash, GCash, or Bank Transfer
   → follow the instructions
   → accept the refund policy
   → upload the receipt (JPG/PNG, up to 5 MB)
   → status: Pending
   → admin verifies → Approved / Rejected / Refunded

6. Track
   Track Booking (/vreserve)
   → enter booking email + reservation code
   → view booking details, status, and payment status

7. Change plans (optional)
   Cancel Reservation (/cancel-reservation)
   → look up the booking
   → read the refund determination
   → submit a cancellation request
   → admin approves or denies
   → if approved: reservation + inquiry cancelled, email sent, date may be offered to waitlist

8. After the event (optional)
   Feedback (/feedback)
   → verified review (completed booking only)
   → pending approval → published after admin approval
   → or general feedback (internal)
```

### Patron decision points

| Decision | What the patron does | What the system does |
|---|---|---|
| Date is available | Complete the form | Creates an inquiry with status **Pending**. |
| Date is full or closed | Join the waitlist | Creates a waitlist entry with status **waiting**. |
| Waitlist offer received | Submit a booking for that date within 24 hours | Marks the entry **claimed**. |
| Offer expires | Rejoin if still interested | Marks the entry **expired**; offers the date to the next person. |
| Reservation confirmed | Go to Payment | Accepts a receipt only for an **active** reservation. |
| Receipt rejected | Contact the admin for the next step | Keeps the payment **Rejected** and notifies the patron. |
| Booking must be cancelled | Submit a cancellation request | Keeps the reservation active until an admin approves. |
| Event completed | Submit a verified review | Accepts one review per completed booking; holds it for approval. |

---

## F-02 · Admin journey

```text
1. Sign in
   /admin/login → email + password → MFA challenge (or first-time MFA setup)

2. Orient
   Dashboard (/admin/report)
   → choose period
   → read Total Inquiries / Total Reservations
   → review the four charts
   → export the summary if needed

3. Maintain the catalog
   Packages (/admin/home)
   → create/edit packages, photo, inclusions, linked venues
   Venues (/admin/venues)
   → create/edit venues, photo gallery, pricing options
   Payment Settings (/admin/payment-settings)
   → GCash, bank, cash instructions, contact details

4. Control availability
   Booking Calendar (/admin/reserve)
   → set a date to Available / Half Full / Nearly Full / Full / Closed
   → remove an override with No Status
   → create a booking for a patron if needed
   → closing a date with bookings requires a reason

5. Handle the booking
   Reservations (/admin/reservations)
   → find the inquiry
   → View the record
   → Reply if needed (AI Draft Reply is optional)
   → move to In Progress
   → Confirm reservation (choose AM/PM if missing)
   → record the reservation total in the View drawer
   → later mark the reservation Completed after the event

6. Handle money
   Payment Logs (/admin/payment-logs)
   → open the receipt
   → compare name, code, amount, method
   → Approved / Rejected / Refunded (refund needs a note)
   → totals update; patron is notified

7. Handle changes
   Cancellation Requests (/admin/cancellations)
   → approve with refund decision + reason
   → or deny with reason
   → approval cancels reservation + inquiry and may offer the date to the waitlist

8. Monitor
   Waitlist (/admin/waitlist) — read-only queue
   Customer Feedback (/admin/feedback) — approve/unpublish reviews; delete general feedback
   Audit Logs (/admin/audit-logs) — read-only trail
   Incident Logs (/admin/incident-logs) — log and resolve incidents
```

### Admin decision points

| Decision | Action | Result |
|---|---|---|
| Is the inquiry complete? | Reply or move to **In Progress** | The patron is contacted; the record stays open. |
| Is the date/venue still free? | **Confirm reservation** | The system re-checks the venue slot and daily cap before creating the reservation. |
| Is the period missing? | Choose **AM** or **PM** in the confirmation dialog | The reservation is created with the correct period. |
| What is the agreed total? | Enter **Reservation total** in the View drawer | The stage can move from **Pencil Booked** to **Booked** when approved payments cover it. |
| Is the receipt valid? | **Approved** or **Rejected** | The patron is notified; the totals update. |
| Is a refund needed? | **Refunded** with a written note | The payment is refunded; the patron is notified. |
| Should the cancellation be approved? | **Approve** with refund decision + reason | Reservation and inquiry are cancelled; the date may be offered to the waitlist. |
| Should the cancellation be denied? | **Deny** with reason | The booking stays as it is; the patron is notified. |
| Is the event done? | Reservation status **Completed** | The stage becomes **Completed**; the patron can submit a verified review. |

---

## F-03 · Booking lifecycle

### Inquiry status (the request)

```text
Pending
  → In Progress
  → Completed  ← this is the "Confirm reservation" action
  → Cancelled
```

> **Critical wording:** the inquiry status **Completed** means "the inquiry is complete and has been converted into a reservation." It does **not** mean the event is done. In the Reservations panel, the dropdown label for this option is **Confirm reservation** (or **Completed (no reservation)** when the reservation was removed).

### Reservation status (the confirmed booking)

```text
active
  → completed   (event done)
  → cancelled   (cancelled directly or through an approved cancellation request)
```

### Derived stage (what the list shows)

```text
No reservation:
  Pending inquiry ─────────────→ Inquiry
  In Progress ─────────────────→ In Progress
  Cancelled ───────────────────→ Cancelled
  Completed (no reservation) ──→ Reservation removed

With a reservation:
  active + no approved payment ─────────────→ Confirmed
  active + approved payment < total ────────→ Pencil Booked
  active + approved payment ≥ total ────────→ Booked
  active + total not recorded + money in ───→ Pencil Booked
  completed ────────────────────────────────→ Completed
  cancelled + no refunded payment ──────────→ Cancelled
  cancelled + a refunded payment ───────────→ Refunded
```

### Full booking flow

```text
Patron submits inquiry
  │
  ├─ Admin cancels inquiry ──────────────→ Inquiry Cancelled → patron email
  │
  └─ Admin confirms reservation
        │
        ├─ Reservation active
        │     │
        │     ├─ Patron pays → receipt pending
        │     │     ├─ Admin approves → Confirmed/Pencil Booked/Booked
        │     │     ├─ Admin rejects → patron notified; receipt may be resubmitted if still awaiting payment
        │     │     └─ Admin refunds → Refunded (with note)
        │     │
        │     ├─ Admin cancels reservation ─→ inquiry Cancelled
        │     │
        │     └─ Admin marks completed ────→ Completed
        │
        └─ Admin deletes reservation
              └─ Inquiry remains → stage: Reservation removed
```

### What the patron sees at each major point

| Point | Patron sees | Email |
|---|---|---|
| Inquiry submitted | Success screen + tracking code | Reservation submitted |
| Inquiry confirmed | Track Booking shows an active reservation | Reservation confirmed |
| Payment uploaded | Payment success screen | None (unless a status changes) |
| Payment approved/rejected/refunded | Track Booking payment status | Payment approved/rejected/refunded |
| Cancellation requested | Request submitted | None (unless the admin decides) |
| Cancellation approved/denied | Track Booking status | Cancellation approved/denied |
| Event completed | Reservation status completed | Event reminder before the event |
| Review submitted | Thank-you message | None |

---

## F-04 · Payment lifecycle

```text
Reservation is active
  │
  ├─ Patron opens Payment
  │     → enters name, booking email, reservation code
  │     → chooses Full Payment or Downpayment
  │     → chooses Cash / GCash / Bank Transfer
  │     → Generate Payment Instructions
  │     → accepts refund policy
  │     → uploads JPG/PNG receipt (max 5 MB)
  │     → payment status: pending
  │
  ├─ Admin opens Payment Logs
  │     → opens the receipt
  │     → compares the details
  │     ├─ Approved → counts toward Paid So Far
  │     ├─ Rejected → patron notified
  │     └─ Refunded → written note required; patron notified
  │
  └─ Totals
        Paid So Far = sum of approved payments
        Remaining  = reservation total − Paid So Far
        Confirmation label:
          Fully paid
          Downpayment received
          No payment yet
        Pending = number of pending payments
```

### Payment rules to remember

- A receipt is accepted only for an **active** reservation whose booking email matches.
- The system prevents a second receipt when no total is recorded and an approved payment already exists. Record the total first if more payments are expected.
- Once a total is recorded, the patron can submit additional receipts while a balance remains.
- Only **approved** payments count toward the paid amount.
- A refund always requires a written note.
- The payment status change is audited and, for approved/rejected/refunded, the patron is notified.

---

## F-05 · Cancellation and refund flow

```text
Patron opens Cancel Reservation
  → enters reservation code + booking email
  → system resolves the booking and freezes the refund determination
  → patron sees the refund summary
  → patron enters an optional reason
  → patron confirms "Send cancellation request?"
  → request status: pending
        │
        ├─ Admin approves
        │     → choose refund decision: Policy / Refund / No refund
        │     → decide each pending payment: void or leave for review
        │     → required reason (min 5 characters)
        │     → request: approved
        │     → reservation: cancelled
        │     → inquiry: Cancelled
        │     → patron email: Cancellation approved
        │     → the freed date may be offered to the waitlist
        │
        └─ Admin denies
              → required reason
              → request: denied
              → booking stays as it is
              → patron email: Cancellation denied
```

### Refund decision meanings

| Decision | Meaning |
|---|---|
| **Policy** | Keep the refund determination that was frozen when the patron submitted the request. |
| **Refund** | Override the policy and refund. Recorded as an override. |
| **No refund** | Override the policy and do not refund. Recorded as an override. |

> A request that is already **approved** or **denied** cannot be processed again.

---

## F-06 · Waitlist flow

```text
Date is Full or Closed
  → patron joins waitlist (name, email, consent)
  → status: waiting
        │
        ├─ A slot frees up
        │     → next waiting patron is offered the date
        │     → status: notified
        │     → email: Waitlist slot available
        │     → 24-hour window starts
        │           │
        │           ├─ Patron submits a booking for that date
        │           │     → status: claimed
        │           │
        │           └─ Window expires
        │                 → status: expired
        │                 → email: Waitlist slot expired
        │                 → next waiting patron is offered
        │
        └─ Patron re-joins after expiry
              → status: waiting again
```

### Waitlist rules

- Only one offer per date is open at a time.
- An offer is held for **24 hours**.
- Expired offers are checked when the calendar loads, when a patron joins the waitlist, or when a cancellation is approved.
- The sweep runs at most once every five minutes.
- The **Waitlist** admin page is read-only.

---

## F-07 · Review flow

```text
Reservation status: completed
  → Patron opens Feedback
  → enters tracking code + booking email
  → chooses rating 1–5
  → writes 10–2,000 characters
  → submits
  → review stored as pending approval
  → admin opens Customer Feedback
        ├─ Approve → published on the landing page (first name only)
        └─ Unpublish → hidden from the landing page
```

### Review rules

- Only a **completed** reservation can be reviewed.
- One review per booking.
- The booking email must match.
- General feedback is separate and is not published.

---

## F-08 · Availability and calendar flow

```text
Confirmed reservations
  → automatic availability count
  → calendar legend:
        Available
        Limited
        Nearly Full
        Full
        Closed

Admin override on Booking Calendar
  → Available / Half Full / Nearly Full / Full / Closed
  → replaces the automatic count for that date
  → No Status removes the override

Safety rules
  → Available is refused when the date already holds the daily limit of confirmed reservations
  → Closing a date that still has bookings requires a reason and a confirmation of the booking count
  → Closing does not cancel existing bookings
```

> The patron legend uses **Limited**. The admin status panel uses **Half Full** for the same middle state.

---

## F-09 · Notifications and emails

| Email | Trigger | Recipient |
|---|---|---|
| **Reservation submitted** | A patron or admin submits a reservation inquiry. | Patron |
| **Reservation confirmed** | An inquiry is confirmed and a reservation is created. | Patron |
| **Inquiry cancelled** | An inquiry is cancelled. | Patron |
| **Cancellation approved** | A cancellation request is approved. | Patron |
| **Cancellation denied** | A cancellation request is denied. | Patron |
| **Payment approved** | A payment status changes to approved. | Patron |
| **Payment rejected** | A payment status changes to rejected. | Patron |
| **Payment refunded** | A payment status changes to refunded. | Patron |
| **Payment reminder** | Daily command for reservations 3+ days old with a pending payment. | Patron |
| **Event reminder** | Daily command for reservations 7 days away. | Patron |
| **Waitlist slot available** | A slot frees up and the next patron is offered the date. | Patron |
| **Waitlist slot expired** | A waitlist offer passes the 24-hour window. | Patron |
| **MFA code** | Admin signs in or sets up email MFA. | Admin |
| **Password reset code** | Admin requests a password change code from the profile. | Admin |

> Email delivery depends on the deployment's mail configuration. If an email does not arrive, check the spam folder and the account's email address first. In local/testing setups, a development code may be shown on the page; do not rely on that in production.

---

## F-10 · Status reference

### Inquiry status

| Status | Meaning |
|---|---|
| **Pending** | New request, not yet worked on. |
| **In Progress** | Staff are reviewing or communicating with the patron. |
| **Completed** | The inquiry was confirmed and converted into a reservation. In the panel this option is labeled **Confirm reservation**. |
| **Cancelled** | The request was cancelled. |

### Reservation status

| Status | Meaning |
|---|---|
| **active** | The booking is confirmed and occupies the venue/date. |
| **completed** | The event is done. |
| **cancelled** | The booking was cancelled. |

### Derived stage

| Stage | Meaning |
|---|---|
| **Inquiry** | No reservation; inquiry is Pending. |
| **In Progress** | No reservation; inquiry is In Progress. |
| **Confirmed** | Reservation active; no approved payment yet. |
| **Pencil Booked** | Reservation active; approved payment is less than the total (or no total is recorded but money is in). A down payment lands here. |
| **Booked** | Reservation active; approved payment covers the total in full. |
| **Completed** | Reservation completed. |
| **Cancelled** | Reservation cancelled; no refunded payment. |
| **Refunded** | Reservation cancelled; at least one payment is refunded. |
| **Reservation removed** | Reservation deleted; inquiry remains with status Completed. |

### Payment status

| Status | Meaning |
|---|---|
| **pending** | Receipt uploaded, waiting for admin review. |
| **approved** | Payment verified; counts toward the paid total. |
| **rejected** | Payment not accepted; patron notified. |
| **refunded** | Payment refunded; written note required; patron notified. |

### Cancellation request status

| Status | Meaning |
|---|---|
| **pending** | Waiting for admin decision. |
| **approved** | Cancellation approved; reservation and inquiry cancelled. |
| **denied** | Cancellation denied; booking stays. |

### Waitlist status

| Status | Meaning |
|---|---|
| **waiting** | In line for the date. |
| **notified** | Offer emailed; 24-hour window running. |
| **claimed** | Patron submitted a booking for the offered date. |
| **expired** | Offer window passed; the next person is offered. |

### Review status

| Status | Meaning |
|---|---|
| **Pending approval** | Submitted, not yet public. |
| **Published** | Approved and visible on the landing page. |

### Date availability status

| Status | Meaning |
|---|---|
| **Available** | Can be requested. |
| **Limited / Half Full** | Some slots taken; still requestable. The patron legend says **Limited**; the admin panel says **Half Full**. |
| **Nearly Full** | Few slots remain. |
| **Full** | At the daily limit; waitlist available. |
| **Closed** | Blocked by admin; waitlist available. |
| **No Status** | Admin override removed; automatic count applies. |

### Security and session status

| Item | Value |
|---|---|
| Admin MFA session | 6 hours |
| Login attempt limit | 5 attempts, then a timed lockout |
| MFA methods | Email code or authenticator app |
| Admin password policy | Minimum 8 characters, uppercase, number, special character |
| Patron identity | Reservation/tracking code + booking email (no patron password) |

---

## F-11 · Roles and permissions

### Page permission map

| Permission slug | Pages / actions | Page IDs |
|---|---|---|
| `packages` | Packages, Venues | A-05, A-06 |
| `reservations` | Booking Calendar, Reservations panel, reservation actions, export | A-07, A-08 |
| `inquiries` | Inquiry status, reply, AI draft | A-08 |
| `reserve-logs` | Record actions: total, reservation status, delete, AI brief, export | A-08 |
| `payment-logs` | Payment Logs, receipt viewer, payment status | A-09 |
| `cancellations` | Cancellation Requests | A-10 |
| `waitlist` | Waitlist monitor | A-11 |
| `incident-logs` | Incident Logs | A-14 |
| `audit-logs` | Audit Logs and export | A-13 |
| `reports` | Dashboard and report export | A-04 |
| `feedback` | Customer Feedback | A-12 |
| `payment-settings` | Payment Settings | A-15 |
| — (signed-in) | Admin Profile | A-16 |
| `super_admin` role | IT Management, Page Permissions, Form Builder | A-17, A-18, A-19 |

### Presets

| Preset | Pages |
|---|---|
| **Full Access** | All 12 page permissions. |
| **View Only** | `inquiries`, `reserve-logs`, `payment-logs`, `feedback`, `reports`. |
| **Reports Only** | `reports`, `packages`. |
| **Reservation Handler** | `reservations`, `reserve-logs`, `payment-logs`, `inquiries`. |
| **Customer Service** | `inquiries`, `feedback`, `reserve-logs`, `payment-logs`. |
| **No Access** | No page permissions; profile only. |

> The **View Only** preset does not include Audit Logs or Incident Logs. Grant those explicitly if the role needs them.

---

## F-12 · Daily and weekly admin routine

### Start of day (10–15 minutes)

1. Open **Dashboard** and check the period KPIs and charts.
2. Open **Reservations** and filter **Stage = Inquiry**. Review new requests.
3. Open **Payment Logs** and check **Pending** payments.
4. Open **Cancellation Requests** and check **Pending** requests.
5. Open **Waitlist** and check **notified** entries that are close to expiry.
6. Check **Incident Logs** if an incident was reported overnight.

### During the day

1. Reply to patron questions from **Reservations → Reply**.
2. Move worked inquiries to **In Progress**.
3. Confirm reservations only after checking the date, venue, and period.
4. Record the **Reservation total** in the View drawer.
5. Verify receipts in **Payment Logs** and set the correct status.
6. Approve or deny cancellations with a clear reason.
7. Update **Booking Calendar** when a date must be closed or reopened.
8. Log security or operational incidents in **Incident Logs**.

### End of day

1. Check that no new inquiry is left without a first review.
2. Check that no pending payment is left unopened.
3. Check that no cancellation request is left pending.
4. Confirm that any date closure has a reason.
5. Review the **Audit Logs** if an unusual action occurred.

### Weekly

1. Review **Dashboard** trends for the week.
2. Moderate **Customer Feedback** reviews.
3. Review **Packages** and **Venues** for outdated photos, descriptions, and rates.
4. Review **Page Permissions** for staff who changed roles.
5. Spot-check **Audit Logs** for unexpected changes.
6. Review **Incident Logs** and close resolved incidents.

---

# APPENDICES

## Appendix A — Page coverage checklist

Use this checklist before the client meeting. Tick a page only after you have opened it and confirmed the behavior described in the manual.

### Patron and public pages

| Done | ID | Page | URL | Menu path | Manual section |
|---|---|---|---|---|---|
| [ ] | P-01 | Landing page | `/` | Public site | P-01 |
| [ ] | P-02 | Packages | `/home` | Top navigation → Packages | P-02 |
| [ ] | P-03 | Make Reservation | `/mreserve` | Top navigation → Make Reservation | P-03 |
| [ ] | P-03A | Waitlist dialog | `/mreserve` (full/closed date) | Calendar → waitlist | P-03 |
| [ ] | P-04 | Payment | `/payment` | Manage Booking → Payment Order | P-04 |
| [ ] | P-05 | Track Booking | `/vreserve` | Manage Booking → Track Booking | P-05 |
| [ ] | P-06 | Cancel Reservation | `/cancel-reservation` | Manage Booking → Cancel Reservation | P-06 |
| [ ] | P-07 | Guidelines | `/guidelines` | Help → Guidelines | P-07 |
| [ ] | P-08 | FAQs | `/faq` | Help → FAQs | P-08 |
| [ ] | P-09 | Feedback | `/feedback` | Help → Feedback | P-09 |
| [ ] | P-10 | Privacy Notice | `/privacy` | Linked from forms | P-10 |
| [ ] | P-11 | Error pages | Various | N/A | P-11 |

### Admin pages

| Done | ID | Page | URL | Menu path | Manual section |
|---|---|---|---|---|---|
| [ ] | A-01 | Admin login | `/admin/login` | Landing → Admin | A-01 |
| [ ] | A-02 | MFA setup | `/admin/mfa/setup` | First login | A-02 |
| [ ] | A-03 | MFA challenge | `/admin/mfa/challenge` | After login | A-03 |
| [ ] | A-04 | Dashboard (Report) | `/admin/report` | Dashboard | A-04 |
| [ ] | A-05 | Packages | `/admin/home` | Packages | A-05 |
| [ ] | A-06 | Venues | `/admin/venues` | Venues | A-06 |
| [ ] | A-07 | Booking Calendar | `/admin/reserve` | Reservations → Booking Calendar | A-07 |
| [ ] | A-08 | Reservations | `/admin/reservations` | Reservations → Reservations | A-08 |
| [ ] | A-09 | Payment Logs | `/admin/payment-logs` | Reservations → Payment Logs | A-09 |
| [ ] | A-10 | Cancellation Requests | `/admin/cancellations` | Reservations → Cancellation Requests | A-10 |
| [ ] | A-11 | Waitlist | `/admin/waitlist` | Reservations → Waitlist | A-11 |
| [ ] | A-12 | Customer Feedback | `/admin/feedback` | Records → Customer Feedback | A-12 |
| [ ] | A-13 | Audit Logs | `/admin/audit-logs` | Records → Audit Logs | A-13 |
| [ ] | A-14 | Incident Logs | `/admin/incident-logs` | Records → Incident Logs | A-14 |
| [ ] | A-15 | Payment Settings | `/admin/payment-settings` | Settings → Payment Settings | A-15 |
| [ ] | A-16 | Admin Profile | `/admin/profile` | Account menu → Admin Profile | A-16 |
| [ ] | A-17 | IT Management | `/admin/it/dashboard` | Settings → IT Management | A-17 |
| [ ] | A-18 | Page Permissions | `/admin/it/permissions/{id}` | IT Management → Permissions | A-18 |
| [ ] | A-19 | Form Builder | `/admin/forms` | Settings → Form Builder | A-19 |
| [ ] | A-20 | Account menu / Report an Issue / Logout | Various | Account menu | A-20 |
| [ ] | A-21 | Legacy redirects | `/admin/inquiry`, `/admin/reserve-logs` | N/A | A-21 |

### Behavior checklist

| Done | Check | Expected |
|---|---|---|
| [ ] | Package created | Appears on the patron Packages page. |
| [ ] | Venue photo uploaded | Appears in the venue gallery and on linked packages. |
| [ ] | Venue rate saved | New package estimates use the rate. |
| [ ] | Date set to Full | Patrons see a waitlist option for that date. |
| [ ] | Inquiry submitted | Appears in Reservations as **Inquiry**. |
| [ ] | Inquiry confirmed | Reservation is created; patron receives a confirmation email. |
| [ ] | Reservation total recorded | Payment stage can become Pencil Booked/Booked. |
| [ ] | Receipt uploaded | Appears in Payment Logs as Pending. |
| [ ] | Payment approved | Paid So Far increases; patron receives an email. |
| [ ] | Payment rejected | Patron receives an email; payment is not counted. |
| [ ] | Cancellation approved | Reservation and inquiry are Cancelled; patron receives an email. |
| [ ] | Cancellation denied | Booking stays; patron receives an email. |
| [ ] | Waitlist joined | Appears as waiting. |
| [ ] | Waitlist offer sent | Appears as notified with a 24-hour window. |
| [ ] | Review approved | Appears on the landing page. |
| [ ] | Review unpublished | Disappears from the landing page. |
| [ ] | Incident logged | Appears with severity and status. |
| [ ] | Audit export | Downloads and is recorded in the audit trail. |
| [ ] | Report export | Downloads the selected period summary. |
| [ ] | Permission removed | Menu item disappears; direct URL is blocked. |
| [ ] | Form unpublished | Reservation form is not available for submission. |

---

## Appendix B — Pre-client-meeting demo script

> **Goal:** show the end-to-end process in 30–45 minutes and prove that every major page works before the client acts as the reviewer.
>
> **Prepare:** a test patron email, a test admin account with MFA, a future test date, a sample receipt image, and a test package/venue. Do not use real customer data.

### Before the meeting

- [ ] Confirm the test admin can sign in and complete MFA.
- [ ] Confirm the test admin has **Full Access** or the needed pages.
- [ ] Confirm the test date is not already blocked by a real booking.
- [ ] Confirm the mail configuration can send to the test patron email.
- [ ] Prepare a test receipt image (JPG/PNG, under 5 MB).
- [ ] Have the page coverage checklist (Appendix A) ready.

### Demo sequence

| Step | Actor | Action | Expected result | Page ID |
|---|---|---|---|---|
| 1 | Everyone | Open the landing page. | Venues, reviews, about, and contact sections load. | P-01 |
| 2 | Patron | Open **Packages**. | Package cards and venue pictures load. | P-02 |
| 3 | Patron | Open a package and view venue rates. | Dialog shows inclusions, estimate, and rates. | P-02 |
| 4 | Patron | Open **Make Reservation**. | Calendar and form load. | P-03 |
| 5 | Patron | Choose an available date. | Venue panel shows free venues. | P-03 |
| 6 | Patron | Complete the form and accept consent. | Submit button is available. | P-03 |
| 7 | Patron | Submit once. | Success screen with tracking code; confirmation email. | P-03 |
| 8 | Patron | Open **Track Booking** and look up the code. | Details show the new inquiry. | P-05 |
| 9 | Admin | Sign in, complete MFA. | Admin navigation loads. | A-01–A-03 |
| 10 | Admin | Open **Dashboard**. | KPIs and charts load. | A-04 |
| 11 | Admin | Open **Reservations**, find the test inquiry. | Row shows **Inquiry**. | A-08 |
| 12 | Admin | Open **View**. | Drawer shows details, history, and total field. | A-08 |
| 13 | Admin | Move the inquiry to **In Progress**. | Status updates. | A-08 |
| 14 | Admin | Confirm the reservation. | Reservation created; confirmation email; stage **Confirmed**. | A-08 |
| 15 | Admin | Enter the reservation total and save. | Total is recorded. | A-08 |
| 16 | Patron | Open **Payment Order** with the code and email. | Instructions and refund policy load. | P-04 |
| 17 | Patron | Upload the sample receipt and submit. | Success message; payment pending. | P-04 |
| 18 | Admin | Open **Payment Logs**, open the receipt. | Receipt viewer shows the image. | A-09 |
| 19 | Admin | Approve the payment. | Paid So Far increases; patron email. | A-09 |
| 20 | Patron | Open **Track Booking** again. | Payment status shows approved. | P-05 |
| 21 | Patron | Request a cancellation. | Request submitted; status pending. | P-06 |
| 22 | Admin | Open **Cancellation Requests**. | Pending request is visible. | A-10 |
| 23 | Admin | Approve with a refund decision and reason. | Reservation and inquiry cancelled; patron email; date may be offered to waitlist. | A-10 |
| 24 | Admin | Open **Waitlist**. | Queue is visible; statuses are correct. | A-11 |
| 25 | Patron | Submit a verified review if a completed booking exists. | Review pending approval. | P-09 |
| 26 | Admin | Open **Customer Feedback**, approve the review. | Review appears on the landing page. | A-12 |
| 27 | Admin | Open **Audit Logs**, view an entry, export. | Detail modal and CSV download. | A-13 |
| 28 | Admin | Open **Incident Logs**, log a test incident, resolve it. | Incident appears with status/resolution. | A-14 |
| 29 | Admin | Open **Payment Settings**. | GCash, bank, cash, and contact sections load. | A-15 |
| 30 | Admin | Open **Admin Profile**, review MFA and history. | Profile and history load. | A-16 |
| 31 | Super Admin | Open **IT Management**, **Page Permissions**, **Form Builder**. | Admin list, permission checkboxes, form fields load. | A-17–A-19 |
| 32 | Admin | Open **Dashboard** and select **Download Summary**. | The summary downloads for the selected period. | A-04 |

### After the demo

- [ ] Reset the test data or mark it clearly as test data.
- [ ] Record any mismatch between this manual and the live screen.
- [ ] Update Appendix E (limitations) if a feature behaves differently.
- [ ] Give the client the page coverage checklist and the flow summary.
- [ ] Confirm the next meeting date and the sign-off owner.

---

## Appendix C — Troubleshooting

### Patron issues

| Symptom | Likely cause | What to do |
|---|---|---|
| "No record found" on Track Booking | The code or email is wrong, or the email is not the booking email. | Recheck the code and email. Use the exact email from the booking. |
| Payment page says the reservation cannot be found | The reservation is not active yet, or the code/email is wrong. | Wait for admin confirmation. Check the confirmation email. |
| Date field clears when selected | The date is full or closed. | Choose another date or join the waitlist. |
| Cannot submit the reservation form | Consent is missing, a required field is empty, or the form is unpublished. | Complete all required fields, tick consent, and contact the admin if the form is unavailable. |
| Waitlist offer expired | The 24-hour window passed. | Rejoin the waitlist if still interested. |
| Review rejected | The booking is not completed, the code/email is wrong, or a review already exists. | Check the completed booking and use the correct code/email. One review per booking. |
| Receipt upload fails | The file is not JPG/PNG, is over 5 MB, or the reservation is not awaiting payment. | Use a JPG/PNG under 5 MB. Confirm the reservation is active and the balance is open. |
| Cancellation request fails | The reservation is already cancelled, or an open request already exists. | Check Track Booking. Contact the admin if unsure. |
| 419 error | Session/token expired. | Refresh the page and submit again. |
| 429 error | Rate limit reached. | Wait and try again later. Do not repeatedly submit. |

### Admin issues

| Symptom | Likely cause | What to do |
|---|---|---|
| Cannot sign in | Wrong email/password, inactive account, or too many attempts. | Check the credentials and account status. Wait for the lockout timer. Contact the Super Admin. |
| MFA code not received | Email delivery issue, wrong email, or cooldown. | Check spam, confirm the account email, resend after the cooldown. |
| Menu item missing | The account lacks the page permission. | Ask the Super Admin to grant the page or a preset. |
| Direct URL blocked | The page permission is missing. | Same as above. Permissions are enforced on the server. |
| Cannot confirm a reservation | The venue slot is taken, the daily cap is reached, or the period is missing. | Choose another date/venue, or choose AM/PM when prompted. |
| Cannot set a date to Available | The date already holds the daily limit of confirmed reservations. | Use Full/Closed or review the existing bookings. |
| Cannot close a date | The date still has bookings and needs a reason/confirmation. | Enter the reason and confirm the booking count. |
| Payment receipt will not open | The file is missing or the storage link is unavailable. | Check the record; ask the patron to re-upload if needed. |
| Cannot approve a cancellation | Pending payments need a void/leave-for-review decision, or the reason is missing. | Choose a decision for each pending payment and enter a reason. |
| Review not on the landing page | It is still pending approval. | Approve it in Customer Feedback. |
| Cannot delete a venue | Packages are still linked. | Remove the venue link from those packages first. |
| Changes to the reservation form do not appear | The form is in Draft. | Publish the form in Form Builder. |
| Profile picture does not change | The current version does not persist the profile picture. | Use the name/email/phone fields; see Appendix E. |
| Audit log missing an action | Not every background event is an audit entry. | Check the audit category and date range. |

---

## Appendix D — Glossary

| Term | Meaning |
|---|---|
| **Inquiry** | A booking request before it is confirmed. It has a tracking code and a status. |
| **Reservation** | A confirmed booking created from an inquiry. It has `active`, `completed`, or `cancelled` status and a total. |
| **Tracking code / reservation code** | The code the patron uses with the booking email to track, pay, cancel, or review. |
| **Stage** | The derived summary shown in the Reservations panel; it is not a stored status. |
| **Period** | AM or PM. |
| **Venue** | The physical space (for example, Villa I, Villa II, Elizabeth Hall, Private Pool, Sabrina Hall). |
| **Package** | An event offering with a name, description, photo, inclusions, and linked venues. |
| **Venue rate** | A pricing option on a venue, with an optional AM/PM period. |
| **Downpayment** | A partial payment, configured by the payment settings. |
| **Approved payment** | A verified receipt that counts toward the paid total. |
| **Waitlist** | The queue for a full or closed date. |
| **Notified** | A waitlist offer was emailed; the 24-hour window is running. |
| **Claimed** | The patron submitted a booking for the offered date. |
| **Expired** | The waitlist offer passed the 24-hour window. |
| **MFA** | Multi-factor authentication; a second proof of identity after the password. |
| **Super Admin** | The role that can manage admin accounts, permissions, and the form builder. |
| **Page permission** | The grant that lets an admin open a page and use its actions. |
| **Audit log** | The read-only trail of admin/system actions. |
| **Incident log** | The human-written record of a security or operational incident. |
| **Consent record** | The stored evidence that a patron accepted a privacy notice/form. |
| **AI Draft Reply** | A generated draft of a reply to a patron inquiry; always review before sending. |
| **AI Event Brief** | A generated handoff summary for a reservation; verify before relying on it. |

---

## Appendix E — Facilitator notes and current limitations

Use this section during the client meeting to avoid promising behavior that the current build does not support.

1. **Patrons do not have accounts.** The booking identity is the tracking/reservation code plus the booking email. Do not describe a patron login or patron password.
2. **MFA is mandatory for admins.** The profile page states that two-factor authentication cannot be disabled. Do not offer to turn it off.
3. **The inquiry status "Completed" means "confirmed/converted."** It does not mean the event is done. The reservation status **completed** means the event is done. Explain this distinction to the client.
4. **Payment requires an active reservation.** A patron cannot complete the Payment page while the request is only an inquiry.
5. **Profile picture changes may not persist.** The profile page has a picture control, but the profile update currently saves the name, email, and phone. Treat the picture as display-only unless the deployment is confirmed to support upload.
6. **The package help text mentions optional extra photos, but the current package form uses one main package photo.** Venue photos are managed separately on the Venues page.
7. **The patron legend says "Limited"; the admin status panel says "Half Full".** They refer to the same middle availability state.
8. **The legacy inquiry and reserve-log URLs redirect.** The merged Reservations panel is the source of truth.
9. **The "View Only" permission preset does not include Audit Logs or Incident Logs.** Grant those explicitly if the role needs them.
10. **There is no self-service "forgot password" on the admin login page.** A signed-in admin can change the password from the profile with an email code. A locked-out admin must contact the Super Admin/IT.
11. **Trusted-device records exist in the backend, but there is no visible trusted-device management screen in the current admin UI.** If a device needs to be revoked, contact the Super Admin/IT.
12. **Email delivery depends on the deployment mail configuration.** During a demo, confirm the test inbox can receive the booking and MFA emails. In local/testing setups, a development code may be shown on the page; do not present that as production behavior.
13. **The reservation form must remain published.** If it is unpublished in Form Builder, the system cannot load the form for submission. Publish it before a patron demo.
14. **The daily availability count is based on confirmed reservations.** An inquiry does not change the automatic calendar count, but it can still block a duplicate request for the same venue, date, and period. Explain both points if the client expects an inquiry to hold the date.
15. **Closing a date does not cancel existing bookings.** It only prevents new requests.
16. **AI features are drafts, not decisions.** Always review AI Draft Reply and AI Event Brief before using them.
17. **The audit log is read-only.** Do not promise the ability to edit or delete entries.
18. **Some fields are fixed in the form builder.** Fixed fields can be edited but not deleted; disabling preserves historical data.
19. **The system is designed for the current single-property workflow.** Multi-property, multi-tenant, or patron-account features are not part of this manual.
20. **Test data must be cleaned up.** After the client demo, remove or clearly mark test bookings and test payments so they do not distort reports.
21. **The default post-login landing page is Packages (`/admin/home`).** An account with page permissions but without the **Packages** permission (for example, the **View Only**, **Reservation Handler**, or **Customer Service** preset) can land on the 403 page after login. Use the navigation to open a permitted page such as Dashboard or Reservations. Do not describe this as a login failure; it is a landing-page UX issue to fix in a future iteration.

---

*End of manual.*
