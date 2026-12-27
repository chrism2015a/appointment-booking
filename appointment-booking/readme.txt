=== Appointment Booking ===
Contributors: chrism2015a, mottersheadit
Tags: appointment, booking, scheduling, reservations
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.12.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Customer-facing appointment booking with an admin panel for notes, photos, contact details and addresses.

== Description ==

Appointment Booking lets customers request appointments from your website and gives your team a full admin panel to manage them.

**Front end (customers)**

* Service selection as the first step of booking — each service has its own duration (e.g. Haircut 30 min, Full Head Colour 90 min) and slot availability respects it
* Interactive booking calendar via the `[abp_booking_form]` shortcode — customers pick a service, pick a day, see the available times for that day, click a time, then fill in a booking form with the date and time already set
* Days with no availability or outside opening hours are disabled on the calendar
* Time slots respect business hours, slot length and existing bookings; taken slots are hidden
* Optional staff selection — customers can pick a staff member when more than one is configured
* Optional service dropdown, address fields and free-text message
* AJAX submission with instant confirmation and an email confirmation to the customer
* No account required — guests can book
* Double-booking prevention: slots are re-checked server-side at submission time

**Admin panel (staff)**

* Staff management — staff members with their own working days and hours, plus a holidays list
* Appointments list with search, status and date filters, plus pagination
* Add appointments manually from the dashboard (e.g. phone bookings) with slot-conflict validation
* Appointment detail screen to edit every field and change status (pending, confirmed, completed, cancelled, no show)
* Customer notes: notes are attached to the customer, so they appear on every appointment for that person (with author and timestamp). Existing appointment notes are migrated automatically.
* Customer photos: uploads (JPG, PNG, GIF, WEBP) with captions are attached to the customer and appear on every appointment for that person
* Contact directory: names, emails, phones and addresses are saved automatically as customers book
* Settings page for services with per-service durations (e.g. "Haircut, 30"), default duration, notification email and business hours (opening/closing times, opening days, slot length)
* Pending-appointment count in the admin bar

== Installation ==

1. Upload the `appointment-booking` folder to `/wp-content/plugins/`.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Go to Appointments → Settings to configure services.
4. Add `[abp_booking_form]` to any page or post.

== Frequently Asked Questions ==

= Where is booking data stored? =

In four custom tables created by the plugin: `{prefix}abp_appointments`, `{prefix}abp_notes`, `{prefix}abp_photos` and `{prefix}abp_contacts`. Deleting the plugin removes them.

= Can customers book without an account? =

Yes. No user account is required.

== Changelog ==
For the full version history with dates and links, see CHANGELOG.md in the plugin folder.

= 1.12.1 =
* Added CHANGELOG.md — full, formatted version history (Keep a Changelog style) shipped with the plugin.

= 1.12.0 =
* New feature: **license requirement** — booking is enabled per site with a license key from Mottershead IT Services (Settings → License). The key is validated against the license store at mottershead.it; activations are claimed once at deliberate activation only, results are cached 24h, a daily cron re-check notices revocations, and a 7-day grace window covers store outages. The admin panel (including the license screen itself) stays reachable when unlicensed; only customer-facing booking and reminder sending are gated.
* Plugin author is now **Mottershead IT Services**.
* Uninstall now removes all plugin options including the stored license.

= 1.11.0 =
* New feature: switchable **Booking type** (Settings → Booking type) — Appointments/Services, **Rooms** (hotels & guest houses), **Meeting rooms** (offices & venues), or **Equipment hire**. The choice changes the wording across the customer booking form, admin screens, the customer portal and confirmation emails (e.g. "Room" instead of "Service"), including mode-specific examples in Settings.

= 1.10.0 =
* New feature: admin **Appointment Calendar** (Appointments → Calendar) — month view of pending/confirmed appointments with staff colour coding and staff/status filters.
* New feature: click the **+** on any future day to create an appointment straight from the calendar — a modal form with live, availability-checked time slots (respects business hours, staff working days and holidays).
* Fixed: `assets/js/admin.js` was enqueued but missing from the plugin package; it is now included (photo media frame + calendar script).

= 1.9.1 =
* Fix: staff member selected on the appointment details page is now saved — `staff_id` was missing from the updatable-fields allow list in `ABP_Bookings::update_appointment()`, so the value was silently dropped.

= 1.9.0 =
* Feature: Multiple staff members — add staff under Appointments → Staff with name, email, phone, role and hours.
* Feature: Per-staff working days and working hours; slots and the calendar only offer days/times that staff member works.
* Feature: Holidays — define closed dates (or date ranges) that block bookings for everyone; shown on the Staff page.
* Feature: Staff member can be selected on the front-end booking form (optional step) and chosen on the admin new/edit appointment forms; appointments list shows who the appointment is with.
* Feature: Customers can optionally skip staff selection ("Any available staff") when staff are configured.

= 1.8.1 =
* Fix: photo uploads rejected with "Only JPG, PNG, GIF and WEBP images are allowed" on servers that cannot determine the uploaded file's MIME type — the check now falls back to verifying the actual image contents

= 1.8.0 =
* New payment modes: no payment at booking, full payment at booking, deposit at booking, or pay after the appointment
* Deposit mode: charge a configurable percentage at booking; the booking is confirmed once the deposit is paid and shows "Deposit paid" until the balance is collected
* Pay-after mode: customers book without paying and receive a WooCommerce payment link by email (booking confirmation and reminders)
* Marking the WooCommerce order complete automatically updates a deposit booking's payment status to paid
* Payment mode and deposit percentage configured under Settings → Payments

= 1.7.0 =
* New: WooCommerce payments — link services to WooCommerce products (per-service or a default product), customers are redirected to WooCommerce checkout after booking, and the appointment is confirmed automatically when payment completes
* Payment status column in the appointments list and a Payment panel on the appointment detail screen with a direct link to the WooCommerce order
* Refunded orders cancel the associated appointment
* Service prices are shown on the front-end booking form
* Requires WooCommerce to be installed and active; the plugin works normally without it

= 1.6.1 =
* Fixed: fatal error ("critical error on this website") caused by invalid PHP syntax in the manual reminder-send handler introduced in 1.6.0

= 1.6.0 =
* Added: proper note editing — notes are editable inline in the admin panel (no more delete-and-retype)
* Added: customer-facing "My Appointments" area via the new [abp_my_appointments] shortcode — customers enter their email, receive a private link, and see all their appointments with status
* Added: automated appointment reminders — email reminders and SMS/WhatsApp reminders via a configurable HTTP gateway (POST JSON or GET with placeholders), with per-channel lead time and one-click manual send
* Reminders only fire for confirmed appointments, once per appointment per channel; upgrade adds the required columns automatically

= 1.5.0 =
* Changed: photos are now customer-specific — photo uploads are attached to the customer (by email) and appear on every appointment for that person. Existing photos are migrated automatically on upgrade.
* Photos are cleaned up only when a contact is deleted from the contact directory.

= 1.4.0 =
* Changed: notes are now customer-specific instead of appointment-specific — every appointment for the same customer shows the same notes. Existing notes are migrated automatically on upgrade.
* Notes are cleaned up only when a contact is deleted from the contact directory.

= 1.3.0 =
* New: services with individual durations (e.g. "Haircut, 30", "Full Head Colour, 90") configured in Settings.
* New: service selection is the first step of the customer booking flow; the calendar and time slots only show times where the full service duration fits.
* The service chosen on the front end and in the admin form sets the appointment duration automatically.

= 1.2.0 =
* New: add appointments manually from the admin dashboard (Appointments → Add New), with slot-conflict and business-hours validation. Useful for phone or walk-in bookings.

= 1.1.0 =
* New: interactive booking calendar — customers pick a day, view available time slots for that day, and click a slot to open the booking form with date/time pre-filled.
* New: business hours settings (opening/closing time, opening days, slot length) drive calendar availability.
* New: server-side double-booking prevention on both customer submission and admin edits.

= 1.0.0 =
* Initial release: frontend booking form shortcode, AJAX submission with email confirmation, admin appointments panel with notes, photos, contacts and settings.