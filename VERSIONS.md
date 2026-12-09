# Version history, v1 to v61

This project was built as 61 consecutive packages between 1 and 9 December 2026. Each package is **one commit** in this repository with a **tag** carrying a sequential number, with no gaps and no sub-versions. This file records the whole arc: the phases, what each version changed, and the problem it solved.

## How to read this file

- **Each version is a commit plus a tag.** `git checkout v40` restores the project exactly as it was at that point. `git log --oneline` lists the versions in order.
- **The notes come from the code diffs.** Every line here comes from the `git diff` between a version and the one before it, from the changelog that shipped inside the package (`CHANGELOG.md`), and from migration names. No note is stated without a visible change in the tree.
- **Publishing rules on every commit.** No `tests/`, no `.github/`, no `phpunit*.xml`, no `phpstan.neon`, no `public/build` (build output), and no internal development notes (`docs/CHANGELOG-full.md`, `docs/archive/`, Lighthouse and audit reports).
- **The package** for each version is attached to the Release on its tag, with the same version number.
- **Numbering is sequential.** Every package has one number from v1 to v61, in the order it was actually built, with no gaps and no sub-versions.
- **Build stamp.** From **v45** on there is a `config/clinic.php` with `CLINIC_BUILD`, and the footer shows it in `layouts/admin` and `layouts/app`. In every version the stamp carries that version's number (`v45 · 2026-12-05` through `v61 · 2026-12-09`). Before v45 the file does not exist and the footer shows no number, so there is no stamp to fix.
- **Version numbers inside the code.** Code comments, changelogs and READMEs in every package use the same sequential numbering. The code itself was not changed; the `CLINIC_BUILD` stamp (the version number only) is the one code line that differs.
- **Commit dates.** v45 to v51 come from the `CLINIC_BUILD` stamp inside the package (day only). v52 to v61 come from the package file's own date. **v1 to v44 carry no timestamp at all** (every zip entry is normalised to the same time), so their dates are spread between 1 and 5 December in version order. The order is confirmed by the code; the hour of day is approximate.

## Coverage

| Range | Code in the repo | Note |
|---|---|---|
| v1 to v61 | Commit + tag | Every version with its own code; the stamp (from v45) matches its number |

---

## Phase 1: Foundation (v1 to v3)

| Version | What changed and the problem it solved |
|---|---|
| **v1** | The base: online booking (booking form and confirmation page) and an admin area with four screens (dashboard, login, doctors, services), 5 migrations and 11 views. No `config/clinic.php` and no build stamp. |
| **v2** | Patient accounts, roles and notifications: 3 migrations (roles on `users`, appointment linked to a user, notifications table), login, registration and password-reset controllers, `EnsureOwner`/`EnsureStaff`/`EnsurePatient` middleware replacing `EnsureAdmin`, full Arabic translation (`lang/ar`), and screens for patient accounts and user management. `README-V2-AR` holds the permission table: the secretary cannot see patient accounts (403) or their emails. |
| **v3** | The first upgradeable version: the `v3_security_and_staff` migration plus `status_history_and_activity_log` (appointment status history and an activity log), and a documented upgrade path from v2 with a backup before any step. The widest change of the phase: 84 files changed. |

## Phase 2: Roles and data (v4 to v7)

| Version | What changed and the problem it solved |
|---|---|
| **v4** | One large migration: `admin`/`doctor` roles, a `specialties` table, the doctor schedule (breaks, vacations, exception days), `settings`, cash payments and staff 2FA, converting v3 data automatically. Plus 28 new files (`StaffController`, `TwoFactorController`, `ScheduleController`, `ReportController`, `AuthController` and others). |
| **v5** | Staff avatars, doctor ordering and featuring on the home page, and performance indexes that are added only when missing (safe on a database that already has older indexes), with shared modals and CSS/JS updates. |
| **v6** | Patients choose a payment method when booking and leave a reference number or receipt (Cash/InstaPay/Wallet/Manual gateways). The migration is idempotent: every step checks before it runs, so re-running it after an interruption continues without errors. |
| **v7** | Wider service icon column. The day states on the booking page now come from the server (open, or closed for a vacation or a closed clinic day) instead of being computed in the page, plus changes to modals and actions. The changelog records it as cash-only: online payment methods switched off and payment taken at the clinic. |

## Phase 3: Security and reminders (v8 to v10)

| Version | What changed and the problem it solved |
|---|---|
| **v8** | A printable booking slip (a standalone `slip` page with print styles), a reminder message editable from settings with placeholders for name, doctor, day, time and code, better CSV export, and changes to the booking table. |
| **v9** | 3 migrations (`phase1`, encryption of `staff_notes` with the old values migrated, and linking a waitlist entry to its appointment). Waitlist isolation (a doctor sees only their own list), a tracking page by booking code, staff notifications, a calendar, reception booking, and an in-app backup (`DatabaseBackup`). |
| **v10** | A rewrite of the tracking page and its controller: less data exposed, an attempt limit and one generic message, with changes to backup and the waitlist. |

## Phase 4: Prescriptions and doctor permissions (v11 to v20)

| Version | What changed and the problem it solved |
|---|---|
| **v11** | Prescriptions for the doctor on their own appointments (draft then publish, encrypted), doctors blocked from creating appointments, optional OTP, automatic reminders every 15 minutes, a privacy page with mandatory consent, a daily backup, and the seeder refused in production without explicit confirmation. Migrations: `prescriptions`, `phase3_otp_reminders_privacy`. |
| **v12** | A two-layer emergency kill switch for prescriptions (`PRESCRIPTIONS_ENABLED` for the developer plus `prescriptions_mode` for the owner), one decision point in `App\Support\Prescriptions`, middleware on every prescription route, a 503 page for patients, and `clinic:prescriptions` commands. Migrations: `prescription_attachments` (paper prescription image), `patient_email`, `indexes_and_login_tracking`. |
| **v13** | Two tables, `prescription_requests` and `prescription_deliveries`, the reception prescription desk (status only, verified by code and name), prescription requests from the doctor, and a `clinic:rx-expire` command. Also an `#m-page` panel that saves forms in the same page, and an error toast. |
| **v14** | A fix to same-page saving: the form inside the panel stays open with its input when validation fails, and the page refreshes after saving instead of the panel closing empty. |
| **v15** | `doctors.can_prescribe` and an allow/revoke prescriptions button in the doctors list; writing and publishing now require this permission as a third layer. Migration: `rx3_doctor_can_prescribe`. |
| **v16** | The `can_prescribe` gate was removed again from `Prescriptions::canWrite` and the button from the doctors page (deferred to a later phase), with adjustments to the reception booking page and the doctors list. |
| **v17** | A UI pass: one button system, the appointment detail panel loaded on open instead of injected into every row, modal and prescription-desk cleanup, and faster `SlotService` queries. |
| **v18** | A Today screen (`/admin/today`) with an arrived button, a waiting counter and a printable day sheet, a grouped sidebar, `/book/days` cut from 79 queries to 6, next-available times on doctor cards, a public page per doctor, and SEO with a sitemap. |
| **v19** | `DEMO_MODE` with a daily reset, an English public site and booking flow (`lang/en.json` plus LTR), an English README, `Dockerfile` and `docker-compose.yml`, and `docs/deploy-checklist.md`. |
| **v20** | Doctor vacations (migrations `w4_leave_origin`, `w4_archived_flags`, `doctor_schedule_lock`, `doctor_closed_case`), data retention and archiving, prescription buttons after a visit is marked done, patient contact details hidden from the doctor at the model level, and screens removed at the clinic owner's request (today, reminders, waitlist, backups, system status, activity log). |

## Phase 5: Reports and analytics (v21 to v25)

| Version | What changed and the problem it solved |
|---|---|
| **v21** | Owner revenue reports (clinic share and doctors' share) computed when the report opens from the current percentage rather than stored figures, a clinic percentage in settings with an optional per-doctor override, an in-page notification bell panel, fixed weekly days off for a doctor, and two owner switches for working hours and vacations. Migration: `doctor_clinic_percent`. |
| **v22** | The doctor card says why a doctor is unavailable instead of "no slots available", reception booking has a centred two-card layout, the global search was removed from the header, the reports page has a self-applying filter bar and 4 KPI cards, modal layering was fixed, and the doctor's "my schedule" was rebuilt. |
| **v23** | The reports filters became a five-column grid with `min-w-0`, so nothing overflows at 390, 820 or 1180, and the service price now wins over the doctor's fee in `Revenue::amountOf` when it is above zero. |
| **v24** | Custom select controls (`.sel`) and an Arabic date/month/time picker (`.dp`) that work from the keyboard and fall back to the native `select`/`input` when JavaScript is off, a 12/24-hour format (`App\Support\TimeFmt`), and separator and icon cleanup. Migration: `service_is_checkup`. |
| **v25** | A doctor gets a single notification when a case is assigned to them personally, `BellText` keeps patient data out of the bell, "done" is limited to the owner or the doctor who owns the case (403 for reception), and the red error banner became an error inside the card plus a toast. |

## Phase 6: Polish and tuning (v26 to v35)

| Version | What changed and the problem it solved |
|---|---|
| **v26** | Deployment safety: the entrypoint seeds only when `DEMO_MODE=true` is explicit, the owner sees a warning banner while mail is still on the `log` driver, guest bookings get a per-IP daily cap and a bot trap, and flaky vacation and availability tests were fixed. |
| **v27** | Package cleanup (one README, a short `CHANGELOG`, `docs/archive`), payment tables marked `@deprecated`, `AppointmentPolicy` and `PrescriptionPolicy` replacing scattered controller conditions, and `PermissionMatrixTest` (4 roles by 11 screens). |
| **v28** | The hero counter shows the real count instead of "X+", every `<img>` has dimensions so the layout does not jump, `/media` uses ETag/304 and a thumbnail, and the CSP no longer needs `unsafe-inline`. |
| **v29** | Documentation and configuration only: `.env.example` now has `QUEUE_CONNECTION=sync` with a note that `database` needs a worker, and the README was updated. |
| **v30** | Price follows the service (`Service::priceFor`), the bookings board has an analytics layout, the doctor shows on calendar chips, and the time picker is an hour grid plus a minute grid. |
| **v31** | The dashboard was restructured rather than recoloured: one today strip with separated figures, a next-appointment card, week and status bars, a smaller time picker (244px, hour then minute then done), and `DashboardController` prepares the next appointment. |
| **v32** | Booking order is service, then specialty, then doctor, on the public site and at reception. Reports use the price agreed at booking time (`amount_due`), so a price change no longer moves old months, and a guard test pins the booking page at 8 queries or fewer. |
| **v33** | The "mail is not configured" banner was removed from the whole site (it covered form titles), no `/book/days` request is made without a doctor, requests time out after 8 seconds, and `LogSlowRequests` logs any request over 1.5 seconds. |
| **v34** | Fixes the page jumping to the top when editing a doctor: the modal observer treated "a modal is open" as a boolean, and when the modal was replaced through `innerHTML` the boolean stayed wrong. |
| **v35** | Restores the original font sizes. Nothing about the typeface changed between v28 and v34; newer components had used different sizes. |

## Phase 7: Bookings board and menus (v36 to v48)

| Version | What changed and the problem it solved |
|---|---|
| **v36** | The bookings section was rebuilt as a day-grouped timeline instead of heavy banners, the figures became a small metadata line, and the filters sit in one sticky bar. Migration: soft deletes on appointments. |
| **v37** | Editing a service or specialty now requires only the fields in the form (before, editing the price alone was rejected with "this field is required"), and validation messages use field names. |
| **v38** | Booking reads live data (no cache on specialties), the specialty filter really filters at reception, the doctors page was rebuilt, and statuses depend on the role. |
| **v39** | Dropdown menus are moved to `body` when opened (a portal) so they are not trapped inside any sticky or stacking context. |
| **v40** | Styling only: one spacing, size and colour for the dropdown caret, so it no longer shifts with long labels or on focus. |
| **v41** | The "clear filters" control is hidden when no filter is active (removed from the dashboard and the registry). |
| **v42** | One controller for every menu and popover: only one menu open at a time, closed by an outside click, Esc or scroll, with focus returning to the button that opened it. |
| **v43** | `App\Support\ArabicPlural` for correct Arabic plural forms (one booking, two, several), applied to the counters on the dashboard, the registry, reception booking and the booking page. |
| **v44** | The bookings filter bar height is measured into a CSS variable, so any scroll-to stops exactly under the bar when it wraps to two lines. |
| **v45** | The consultation fee is now `min:1`, the server rejects a seventh doctor marked "show on site" (the limit is 6), and doctor colours were adjusted. |
| **v46** | A build stamp bump with a CSS adjustment. |
| **v47** | Changes to the registry screen, the row action menu and the public header, with `CHANGELOG` and `INSTALL-AR` updates. |
| **v48** | The booking-row action cluster stays in place: the column is now `minmax(0,1fr) 1.9rem 1.9rem 4.375rem`, so a long button no longer pushes the call, WhatsApp and "more" icons. |

## Phase 8: The sale build (v49 to v61)

| Version | What changed and the problem it solved |
|---|---|
| **v49** | "Prescription" in "More" opens the same view the patient sees (the same partial, not two copies), reception viewing is now an owner setting (off by default, 403), and the duplicate contact entry was removed from "More". |
| **v50** | The "all doctors" page was removed from the code entirely (`/doctors` is a clean 404), the admin header is sticky, the search and filter bar is one surface, and the dropdown sits above both and below the modal. |
| **v51** | One border geometry for the sticky bar in light and dark mode (dark only changes colours), and nothing overlaps it. |
| **v52** | A geometry audit across 28 pages (20 admin, 8 public) in both themes, and the prescription desk removed from reception entirely with a server-side 403. |
| **v53** | Services, specialties and providers separated: provider types (doctor, lab, radiology, physiotherapy, unit), booking mode, price and duration per provider per service, re-examination counted from the completion date, appointments stored as a historical snapshot, and overlap prevention by time range. |
| **v54** | Rolling back the migration no longer drops the pivot tables (`doctor_service`, `doctor_specialty`, `service_specialty`), and the service form checkboxes can be turned off again (a hidden `value=0` before each box). |
| **v55** | Doctors appear only after a specialty is actually chosen (site and reception), and changing the service resets the specialty to empty. |
| **v56** | Fixes the provider after the sixth disappearing (`data-extra`/`is-shown`), so services such as ultrasound and radiology show a provider again. |
| **v57** | The price on the card and in the list is the service price at that provider (the same `BookingRules::price`), not the doctor's consultation fee. |
| **v58** | "New consultation" is always the first service in the list, and the page starts with no doctors until a specialty is chosen. |
| **v59** | The "amount due" box uses the same rule as the card, so the two numbers cannot differ. |
| **v60** | Fixes https links behind a proxy (`trustProxies`), removes test files from `storage`, adds a proprietary licence, rewrites the Arabic install guide, and puts the migrations whose dates were in the future into a normal sequence. |
| **v61** | Fixes demo login: the seeder now reads `config('clinic.demo')` instead of `env('DEMO_MODE') === 'true'` (Laravel returns a boolean, so the comparison failed), and the password shown in the banner is now the one that actually works. |

---

## Numbering

The numbering runs from **v1** to **v61** with no gaps: every number has a commit, a tag and a package.
