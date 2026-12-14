# Villa Salud Catering — Website Video Walkthrough Flow

A short, non-technical video flow: visit each page once, show the screen briefly, and explain in 1–2 sentences what the page is for.

- **Target length:** 8–12 minutes
- **Order:** Public (patron) pages first, then Admin pages
- **Pace:** 20–30 seconds per page
- **Skipped in the video:** error pages, legacy redirect pages, and internal technical screens

> Tip: record in full screen with the browser zoom at 100–125 %, and move the cursor slowly while talking. No need to show every click — just the page and its main feature.

---

## 1. Public / Patron Website

| # | Page | URL | What to show | Short voiceover | Time |
|---|---|---|---|---|---|
| 1 | Landing page | `/` | Hero section, venue photos, verified reviews, about, contact, Patron/Admin buttons | "This is the public home page of the Villa Salud Catering booking system. It introduces the venue, shows verified customer reviews, and gives visitors two entry points: the Patron portal and the Admin portal." | 30s |
| 2 | Packages | `/home` | Package cards, open one package dialog, venue rates | "The Packages page lets customers compare event packages, see what each one includes, check venue rental estimates, and view venue photos before booking." | 30s |
| 3 | Make Reservation | `/mreserve` | Calendar with availability colors, form, submit area | "This is the main booking page. The customer picks an available date, fills in the event details, accepts the privacy notice and rules, and submits the request. They then receive a tracking code. If a date is full, they can join the waitlist instead." | 40s |
| 4 | Payment | `/payment` | Code + email fields, payment type/method options, upload receipt area | "The Payment page lets a patron submit proof of payment for a confirmed reservation — choosing full payment or downpayment, a method such as GCash, bank transfer, or cash, and uploading the receipt for admin review." | 30s |
| 5 | Track Booking | `/vreserve` | Lookup form and booking status area | "Track Booking is the patron's 'where is my booking?' page. Using the reservation code and booking email, they can check the booking details, status, and payment status." | 20s |
| 6 | Cancel Reservation | `/cancel-reservation` | Lookup form, refund notice, submit area | "This page lets a patron request cancellation of a confirmed booking. The request goes to admin staff for approval — it is not cancelled automatically." | 20s |
| 7 | Guidelines | `/guidelines` | Top of page and a few policy sections | "The Guidelines page is the public reference for reservation, payment, catering, setup, safety, and other venue rules." | 15s |
| 8 | FAQs | `/faq` | Question list | "The FAQs page answers common customer questions about booking, payment, cancellations, and events." | 15s |
| 9 | Feedback | `/feedback` | Both feedback forms | "The Feedback page has two forms: a verified review for completed bookings, and general feedback for the business." | 20s |
| 10 | Privacy Notice | `/privacy` | Top of page | "The Privacy Notice explains how Villa Salud collects, uses, stores, and protects personal data, and what rights customers have." | 15s |

**Public section total: ~4 minutes**

---

## 2. Admin Console

| # | Page | URL | What to show | Short voiceover | Time |
|---|---|---|---|---|---|
| 11 | Admin Login + MFA | `/admin/login`, `/admin/mfa/setup`, `/admin/mfa/challenge` | Login form, MFA screen | "Admin staff sign in with email, password, and multi-factor authentication. There is no public admin sign-up — accounts are created by the Super Admin." | 25s |
| 12 | Dashboard (Report) | `/admin/report` | Period selector, KPI cards, four charts, export button | "The Dashboard is the reporting page. It summarizes inquiries, reservations, themes, and inquiry categories for a selected period, and can export the summary." | 30s |
| 13 | Packages | `/admin/home` | Package list, add/edit form | "Here admins manage the packages shown on the public Packages page — names, descriptions, photos, inclusions, and linked venues." | 20s |
| 14 | Venues | `/admin/venues` | Venue list, photo gallery, pricing options | "The Venues page manages the venue catalog: capacity, descriptions, photo galleries, active status, and venue rental pricing." | 20s |
| 15 | Payment Settings | `/admin/payment-settings` | GCash, bank, cash, and contact sections | "Payment Settings controls the GCash, bank transfer, and cash instructions — and contact details — that patrons see on the Payment page." | 20s |
| 16 | Booking Calendar | `/admin/reserve` | Calendar with status colors, legend, availability panel | "The Booking Calendar is where staff control date availability, see which venues are free, and create a booking on behalf of a patron." | 25s |
| 17 | Reservations | `/admin/reservations` | List with stages, open the View drawer | "Reservations is the main booking workspace. Staff review inquiries, reply to patrons, confirm reservations, record the reservation total, and track each booking through its stages." | 35s |
| 18 | Payment Logs | `/admin/payment-logs` | Payment list, open a receipt viewer | "Payment Logs is where staff verify uploaded receipts and approve, reject, or refund payments, with the patron notified automatically." | 25s |
| 19 | Cancellation Requests | `/admin/cancellations` | Pending requests, approve/deny controls | "Cancellation Requests is where staff review patron cancellation requests, set the refund decision, and approve or deny the request with a reason." | 25s |
| 20 | Waitlist | `/admin/waitlist` | Waitlist queue and statuses | "The Waitlist page is a read-only monitor of patrons waiting for full or closed dates. The system automatically offers freed dates to the next in line." | 20s |
| 21 | Customer Feedback | `/admin/feedback` | Reviews list and general feedback | "Customer Feedback lets staff approve or unpublish verified reviews and review general feedback from patrons." | 20s |
| 22 | Audit Logs | `/admin/audit-logs` | Log list, open an entry, export | "Audit Logs is a read-only trail of who did what, when, and from where — used for accountability and investigations." | 20s |
| 23 | Incident Logs | `/admin/incident-logs` | List, log/resolve form | "Incident Logs records security and operational incidents, their severity, status, and resolution." | 20s |
| 24 | Admin Profile | `/admin/profile` | Profile details, password, MFA status, history | "Admin Profile shows the signed-in staff member's details, MFA status, and history, and lets them update their profile and password." | 20s |
| 25 | IT Management (Super Admin) | `/admin/it/dashboard` | Admin account list | "IT Management is the Super Admin's page for creating, editing, deactivating, or deleting admin accounts." | 20s |
| 26 | Page Permissions (Super Admin) | `/admin/it/permissions/{id}` | Permission checkboxes and presets | "Page Permissions controls which admin pages each account can open — unchecked pages are hidden and blocked." | 20s |
| 27 | Form Builder (Super Admin) | `/admin/forms` | Form fields list, publish toggle | "Form Builder manages the reservation form — its fields, order, options, and whether it is published." | 20s |
| 28 | Account menu | top-right menu | Profile, Report an Issue, Logout | "Finally, the account menu gives admins quick access to their profile, issue reporting, and logout." | 15s |

**Admin section total: ~7 minutes**

---

## 3. Suggested Closing Line

> "That covers every page of the Villa Salud Catering booking system — the public site for customers to browse, book, pay, track, and review, and the admin console for staff to manage packages, venues, availability, reservations, payments, cancellations, feedback, and records."

---

## Quick Recording Checklist

- [ ] Use a test patron email and a test future date (no real customer data on screen)
- [ ] Prepare a sample receipt image (JPG/PNG, under 5 MB)
- [ ] Have a test admin account with MFA ready
- [ ] Hide personal tabs/bookmarks before recording
- [ ] Visit pages in the order above; don't wait for every loading animation
- [ ] Record public pages first, then sign in for admin pages
