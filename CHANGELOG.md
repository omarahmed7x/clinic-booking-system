### v61: demo login fix, the password the banner shows is the one that works
- **Fault**: `database/seeders/DatabaseSeeder.php` compared `env('DEMO_MODE') === 'true'`. Laravel returns a boolean `true` when `.env` holds `DEMO_MODE=true`, so the comparison always failed, accounts took a random password, and the visitor read `password123` in the banner with nobody able to sign in. Confirmed by experiment: `env('DEMO_MODE')` returned `bool(true)` while the seeder printed a random password (`edyn6UjNkNCnb7`).
- **Fix**: the seeder now reads `config('clinic.demo')`, one source of truth, the same key the banners and `clinic:demo-reset` read.
- **`config/clinic.php`**: `filter_var(env('DEMO_MODE', false), FILTER_VALIDATE_BOOLEAN)` instead of `(bool) env(...)`, so `"false"`, `"0"` and `"no"` are read as false instead of turning into true.
- **A second fault from the same assumption**: the `APP_ENV=production` branch held an unconditional `Str::random(12)`, so a demo running on a production environment still took a random password even with demo mode on. It is now guarded by the demo flag.
- No change to the interface, the design, the routes or migrations. The banner keeps the same text.
- Tests: `tests/Feature/V61DemoTest.php` (3 tests). The main one posts a real `POST /admin/login` with `owner` / `password123` and checks it reaches `/admin`, one checks the banner shows exactly what works, and one covers how the value is read (`true` / `"true"` / `"1"` / `"on"` and `false` / `"false"` / `"0"` / `""`).

### v60: sale build, https fix behind a proxy plus cleanup (items 1 to 5)
- **https behind a proxy**: `bootstrap/app.php` now has `$middleware->trustProxies(at: ['127.0.0.1', '::1'])`, so Laravel reads `X-Forwarded-Proto` and `X-Forwarded-Host` from a proxy on the same machine (cloudflared or nginx) and builds asset, form and redirect URLs over https. Before this they came out as http and the browser blocked them as mixed content, so the page opened with no CSS behind any TLS-terminating proxy.
- If requests arrive from external addresses (Cloudflare proxied DNS), change the value on that same line to `'*'`.
- No change to the CSP or the security headers: the nonce is untouched, and HSTS was already conditional on `$request->isSecure()`, so it now appears over https, which is correct. On plain http there is no forced https and no redirect loop.
- Verified on `php artisan serve`: with the header the URLs are https and `/admin` goes to https, without it everything behaves as before, and removing the line brings the fault back. The full suite is green and `pint --test` is clean.
- (1) Safe flags for every `json_encode` inside `<script>`: `partials/prescription-card` had none, and `home` plus `doctor` (JSON-LD blocks) now use `JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT`. `admin/prescription` was already correct.
- (2) **Test files removed from `storage`**: `backups/*.gz` (one file), `thumbs/*.jpg` (7 images), `receipts/test.txt`, `avatars/doc-1.jpg` and `framework/testing/` (two files). The folders and `.gitkeep` / `.gitignore` are unchanged. `avatars/demo` never existed in the project.
- (3) `composer.json`: `"license": "proprietary"`, and a `LICENSE` file in the root with a proprietary text: one clinic, no resale or distribution without written permission, with `[ owner name ]` and `[ buyer name ]` left blank for the owner to fill in.
- (4) **Documentation cleanup**: `docs/CHANGELOG-full.md` and `docs/archive/` were deleted (internal development notes). `INSTALL-AR.md` was rewritten from scratch as a real server install guide (cPanel or VPS) and Laragon: upload, `composer install --no-dev`, `.env`, `key:generate`, `migrate --force`, `clinic:owner`, permissions, the scheduler cron, and a post-install checklist. Every mention of "v45" and of pasting over the old install was removed from the documentation.
- (5) **Migration names**: the three whose dates were in the future (`2026_12_20/21/22`) became `2026_12_15_000300`, `000400` and `000500` in the same relative order. Safe on an existing database: every step inside them is guarded by `Schema::hasColumn` / `hasTable`, so `migrate` after the rename passes with no change and repeats no data. No code or test refers to the old names.

### v59: the amount due now follows the same rule as the card
- **Fix**: the amount due box in a new examination took the doctor's `fee` only, while the card took the first linked price, the way `priceForProvider` does. A doctor with fee 0 and a linked price of 300 showed 300 on the card and a dash in the box. The linked price now wins in both places under one rule, so the two numbers cannot differ.
- No change to ordering, gating, design or migrations.
- Tests: `tests/Feature/V59Test.php` (2) and the suite 64/64 on MySQL 8 and SQLite.

### v58: new examination is always the first service, and the page starts with no doctors
- **Service order**: the service list on `/book` and in reception booking now puts new examination first, then re-examination, then the rest in a fixed order (category, then name). Before this the order was category then name, so re-examination came before new examination.
- **Gating guaranteed**: because new examination is now the first service and it requires a specialty, the page opens with no doctor card and no doctor in the list until a specialty is chosen. A service that does not require a specialty, such as ultrasound, shows its doctors straight away, and with no service selected there are no doctors at all.
- No design change, no new fields, no migration.
- Tests: `tests/Feature/V58Test.php` (4) and the suite 62/62 on MySQL 8 and SQLite.

### v57: card and list price equal the selected service's price at the provider
- **Fix**: the provider card on `/book` and the doctor list in reception booking showed `doctors.fee`, so a 300 service such as ultrasound appeared as 0 on the card of a provider with fee 0. The price is now the service price at that provider: the linked price when it exists, otherwise the service price, and new examination uses the doctor's examination fee. It is the same `BookingRules::price` the booking records with.
- A free service shows as free rather than 0, and one with no price at all shows a dash. The price updates when the service or the specialty changes, on the site and in reception.
- No new design, no new fields, no migration: same components and same hooks.
- Tests: `tests/Feature/V57Test.php` (6) and the suite 58/58 on MySQL 8 and SQLite.

### v56: providers after the first six no longer disappear, and doctors appear only after a specialty is chosen
- **Fix**: `.doctor-card[data-extra]:not(.is-shown)` in `app.css` hid the last two providers in the booking list and nothing ever added `is-shown`, so a service such as ultrasound or plain X-ray, whose only provider is Hoda Kamal, appeared with no doctor at all. Every provider matching the filter now gets `is-shown` and appears.
- (v55) For a service that requires a specialty, doctors stay hidden and the specialty field reads "choose a specialty" until a real specialty is picked, then only that specialty's doctors appear. For a service that does not require one, doctors appear straight away.
- (v55) Changing the service clears the specialty, and reception follows the same rule.
- (v54) `down()` no longer drops the pivot tables, and the service option checkboxes can be switched off again.
- Tests: `tests/Feature/V55Test.php` (6) and the suite 52/52 on MySQL 8 and SQLite.

### v55: doctors appear only after a specialty is chosen (site and reception)
- For a service that requires a specialty, the doctor list is empty and the specialty field reads "choose a specialty" until a real specialty is picked, then only that specialty's doctors appear. For a service that does not require one, doctors appear straight away.
- Changing the service clears the specialty, so the doctors disappear again until a specialty is chosen.
- Specialty field label: "choose a specialty" when the service requires one, "all specialties" when it does not. Same component, same styling.
- Reception follows the same rule, and server-side validation is unchanged.
- With it, the two v54 fixes: `down()` no longer drops the pivot tables, and the service option checkboxes can be switched off.
- Tests: `tests/Feature/V55Test.php` and the full suite 51/51 on MySQL 8 and SQLite.

### v54: two fixes only (no visual change, no new migration)
- **Rollback no longer drops the pivot tables**: `down()` in the v53 migration dropped `doctor_service`, `doctor_specialty` and `service_specialty`, so one rollback lost every provider's price and duration and the service-to-specialty links. It now removes only the new columns, the tables and their data stay, and re-running the migration does not duplicate any link.
- **Form checkboxes can be switched off**: visible on the site, requires a specialty, requires a doctor, re-examination and price is set could be switched on but never off, because a missing field in the request was ignored, so a service could not be hidden from the site. A hidden `value=0` was added before each checkbox.
- Tests: `tests/Feature/V54ReceptionTest.php` (9 reception scenarios) and the full suite green on MySQL 8 and SQLite.
