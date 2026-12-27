# Changelog

All notable changes to **Appointment Booking** are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html):

- **x.x.0** — new features (minor bump)
- **x.x.1** — bug fixes and small enhancements (patch bump)
- **x.0.0** — breaking changes (major bump)

Booking is licensed per site by [Mottershead IT Services](https://mottershead.it).

---

## [1.12.0] — 2026-12-26

### Added
- **License requirement**: booking is enabled per site with a license key from Mottershead IT Services (Settings → License). Keys are validated against the license store at `https://mottershead.it/wp-json/wclm/v1/validate`.
  - `domain` is sent only on deliberate activation, so re-checks never burn activation slots.
  - Results are cached for 24 hours; a daily cron re-check (that re-queues itself) notices revocations even on quiet sites.
  - 7-day grace window covers license-store outages — earned only by transport failures, never by revocation, expiry or activation-limit responses.
  - License screen shows status (lifetime/expiry, "last verified … ago"), with Activate / Re-check now / Deactivate actions and a friendly message for every failure code. The key is only ever displayed masked.
- Uninstall now removes all plugin options, including the stored license, and clears the license cron.

### Changed
- Plugin author is now **Mottershead IT Services**.

---

## [1.11.0] — 2026-12-08

### Added
- Switchable **Booking type** (Settings → Booking type): Appointments/Services, **Rooms** (hotels & guest houses), **Meeting rooms** (offices & venues), or **Equipment hire**.
- The chosen mode changes the wording across the customer booking form (step label, intro question, Book button), admin screens (new/edit/detail/list/calendar), the customer portal and confirmation emails — e.g. customers pick a "Room" instead of a "Service".
- Mode-specific placeholder examples in Settings (e.g. `Double Room, 1440` for hotels, `Boardroom, 60` for meeting rooms, `Projector, 60` for hire).

---

## [1.10.0] — 2026-12-07

### Added
- **Appointment Calendar** (Appointments → Calendar): month view of pending and confirmed appointments, colour-coded per staff member, with staff and status filters and month navigation.
- **Click-to-book**: a **+** button on any future day opens a modal to create an appointment with live, availability-checked time slots (respects business hours, staff working days and holidays). Creating from the calendar returns to the same month.

### Fixed
- `assets/js/admin.js` was enqueued but missing from the plugin package; it is now included (photo media frame + calendar script).

---

## [1.9.1] — 2026-12-07

### Fixed
- Staff member selected on the appointment details page is now saved — `staff_id` was missing from the updatable-fields allow list in `ABP_Bookings::update_appointment()`, so the value was silently dropped.

---

## [1.9.0] — 2026-12-07

### Added
- **Multiple staff members**: add staff under Appointments → Staff with name, email, phone, role and working hours.
- **Per-staff working days and hours**: the booking calendar and slot availability only offer days/times the selected staff member works.
- **Holidays**: define closed dates (or date ranges) that block bookings for everyone; managed on the Staff page.
- Staff member can be selected on the front-end booking form (optional step, or "Any available staff") and on the admin new/edit appointment forms; the appointments list shows who the appointment is with.

---

## [1.8.1] — 2026-12-07

### Fixed
- Photo uploads rejected with "Only JPG, PNG, GIF and WEBP images are allowed" on servers that cannot determine the uploaded file's MIME type — the check now falls back to verifying the actual image contents.

---

## [1.8.0] — 2026-12-07

### Added
- **Payment modes**: no payment at booking, full payment at booking, deposit at booking, or pay after the appointment (Settings → Payments).
- Deposit mode charges a configurable percentage at booking; the booking is confirmed once the deposit is paid and shows "Deposit paid" until the balance is collected.
- Pay-after mode: customers book without paying and receive a WooCommerce payment link by email.
- Marking the WooCommerce order complete updates a deposit booking's payment status to paid.

---

## [1.7.0] — 2026-12-07

### Added
- **WooCommerce payments**: link services to WooCommerce products (per-service or a default product); customers are redirected to WooCommerce checkout after booking and the appointment is confirmed automatically when payment completes.
- Payment status column in the appointments list and a Payment panel on the appointment detail screen with a direct link to the WooCommerce order.
- Service prices shown on the front-end booking form.
- Refunded orders cancel the associated appointment.

---

## [1.6.1] — 2026-12-07

### Fixed
- Fatal error in the manual reminder send handler.

---

## [1.6.0] — 2026-12-07

### Added
- **Note editing**: admin notes can be updated and deleted from the appointment detail screen.
- **My Appointments front end**: `[abp_my_appointments]` shortcode — customers enter their email and receive a private link to view and manage their appointments without an account.
- **Reminders**: automatic email reminders before upcoming appointments, plus a manual "Send reminders now" action; configurable lead time in Settings.

---

## [1.5.0] — 2026-12-07

### Changed
- **Photos are customer-specific**: photos attach to the customer's record rather than a single appointment, so history builds up across bookings.

---

## [1.4.0] — 2026-12-07

### Changed
- **Notes are customer-specific**: notes attach to the customer's record rather than a single appointment, giving a running history per customer.

---

## [1.3.0] — 2026-12-07

### Added
- **Service selection with per-service durations**: customers pick a service as the first step of booking; each service can carry its own duration (e.g. "Haircut, 30"), and slot availability respects it.

---

## [1.2.0] — 2026-12-07

### Added
- **Manual appointment creation from the admin**: staff can add appointments on behalf of customers (Appointments → Add New), including contact details and address.

---

## [1.1.0] — 2026-12-07

### Added
- **Interactive booking calendar wizard**: customers pick a day on a calendar, see the available times for that day, click a time, then complete their details — all in one front-end flow.

---

## [1.0.0] — 2026-12-06

### Added
- Initial release: customer-facing appointment booking via the `[abp_booking_form]` shortcode with an admin panel for managing appointments, notes, photos, contact details and addresses. Statuses (pending/confirmed/cancelled/completed), business hours, search/filter/pagination, customer confirmation emails.

[1.12.0]: https://github.com/chrism2015a/appointment-booking/releases/tag/v1.12.0
[1.11.0]: https://github.com/chrism2015a/appointment-booking/releases/tag/v1.11.0
[1.10.0]: https://github.com/chrism2015a/appointment-booking/releases/tag/v1.10.0
[1.9.1]: https://github.com/chrism2015a/appointment-booking/releases/tag/v1.9.1
[1.9.0]: https://github.com/chrism2015a/appointment-booking/releases/tag/v1.9.0
[1.8.1]: https://github.com/chrism2015a/appointment-booking/releases/tag/v1.8.1
[1.8.0]: https://github.com/chrism2015a/appointment-booking/releases/tag/v1.8.0
[1.7.0]: https://github.com/chrism2015a/appointment-booking/releases/tag/v1.7.0
[1.6.1]: https://github.com/chrism2015a/appointment-booking/releases/tag/v1.6.1
[1.6.0]: https://github.com/chrism2015a/appointment-booking/releases/tag/v1.6.0
[1.5.0]: https://github.com/chrism2015a/appointment-booking/releases/tag/v1.5.0
[1.4.0]: https://github.com/chrism2015a/appointment-booking/releases/tag/v1.4.0
[1.3.0]: https://github.com/chrism2015a/appointment-booking/releases/tag/v1.3.0
[1.2.0]: https://github.com/chrism2015a/appointment-booking/releases/tag/v1.2.0
[1.1.0]: https://github.com/chrism2015a/appointment-booking/releases/tag/v1.1.0
[1.0.0]: https://github.com/chrism2015a/appointment-booking/releases/tag/v1.0.0