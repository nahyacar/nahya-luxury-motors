# Luxury Showroom

A complete, white-label car showroom management system built with **Laravel 12**, **MySQL / MariaDB** (or PostgreSQL) and a dependency-free **bilingual interface** (Hebrew and Arabic, with Hebrew as the automatic default).

Every showroom installs its own copy with its own domain and database, then configures its name, logos, colours, copy, contact details, hours, default language and social links from the admin panel — no code changes required.

---

## Highlights

| Area | Implementation |
|---|---|
| Backend | Laravel 12, PHP 8.3, service layer, API resources |
| Database | MySQL 8 / MariaDB 10.6+ / PostgreSQL with migrations and advanced SQL objects |
| Public site | Bilingual catalogue (Hebrew / Arabic, Hebrew default) with RTL layout, home-screen search and filters (keyword, brand, body type, max price, sorting), light and dark themes, car gallery, inquiry form, WhatsApp contact and about modal |
| Admin | Inventory with admin-only license plate lookup (official Israeli Ministry of Transport open data on `data.gov.il`, including engine displacement and horsepower), photo management, customers, sales with split payments, tax documents registry with CSV export, inquiries, reports, activity log and account management |
| Branding | First-run `/setup` wizard (including the showroom's tax identity) plus editable showroom name, tagline, about text, logos, primary colour, contact details, hours, default language and social links |
| Invoices & messages | Automatic Hebrew thank-you email and SMS after a sale, internal Israeli tax documents (tax invoice, tax invoice/receipt, tax invoice for exempt dealers, receipts, credit notes) rendered as a Hebrew PDF with an editable **שולם** stamp, and document regeneration from the sales list |
| Finance & tools | Bilingual finance calculator, VAT tracks (standard, margin, exempt) with allocation numbers, accessibility toolbar with statement page, and AI advisor that answers from live inventory (optional OpenAI-compatible key via `ADVISOR_API_KEY`) |
| API | REST endpoints under `/api/v1`, Sanctum bearer tokens, OpenAPI contract in `docs/api` |
| Testing | 213 automated feature tests (2052 assertions) |
| Packaging | Dockerfile, Render + Supabase free-tier deployment guidance and no external CDN requirement |

---

## Quick start

Detailed shared-hosting, VPS, Docker and Render instructions are in **[INSTALL.md](INSTALL.md)**.

### Prerequisites

- PHP **8.2+** with `pdo_mysql` (or `pdo_pgsql`), `mbstring`, `openssl`, `fileinfo`, `gd`, `zip`, `intl`, `bcmath`
- Composer 2
- MySQL 8 / MariaDB 10.6+ / PostgreSQL 14+
- A web server whose document root points to `public/` (Apache, Nginx, LiteSpeed or `php artisan serve`)

### Install in seven steps

```bash
# 1. Install PHP dependencies
composer install --no-dev --optimize-autoloader

# 2. Create the environment file and application key
cp .env.example .env
php artisan key:generate
```

Edit `.env` and set `APP_URL` and the database connection, for example:

```env
APP_URL=https://www.yourshowroom.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=luxury_showroom
DB_USERNAME=your_db_user
DB_PASSWORD=your_db_password
```

```sql
-- 3. Create the database (example for MySQL / MariaDB)
CREATE DATABASE luxury_showroom CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

```bash
# 4. Create the tables and storage link
php artisan migrate --force
php artisan storage:link

# 5. Optional: load the brand/model reference catalogue
php artisan db:seed --force

# 6. Local development only
php artisan serve --host=127.0.0.1 --port=8100

# 7. Open the first-run wizard
# http://127.0.0.1:8100/setup
```

The `/setup` wizard creates the first administrator, saves your showroom identity and contact details, chooses the default language and accent colour, then signs you in and locks itself. There are no default administrator accounts and no sample customers, sales or cars in the package.

> On Windows, the optional `start.bat` / `stop.bat` helpers can start a portable MariaDB folder and the PHP server. Set `MARIA_HOME` to the folder containing `bin\mariadbd.exe` when it is not in `%LOCALAPPDATA%\LuxuryShowroom\mariadb`.

---

## First-run setup wizard

On a fresh database, visiting `/login` redirects to `/setup`, which asks for:

- Administrator name, email and password
- Showroom name, optional tagline and default language (Hebrew or Arabic; Hebrew pre-selected)
- Primary accent colour
- Contact phone, email, city and street address
- Business type (`עוסק מורשה`, `חברה בע״מ` or `עוסק פטור`) and business number (`ע.מ` / `ח.פ`, 9 digits with check digit)

When submitted, the wizard creates the administrator account, signs you in, stores all settings (including the tax identity with default 18% VAT and 5,000 ₪ allocation threshold) and records `setup.completed_at`. The wizard is then permanently locked and `/setup` redirects to `/login`. All of these values can be changed later from **Admin → Settings**.

---

## Customising your showroom (no code)

Sign in and open **Admin → Settings**. Only administrators (`admin` role) can change these settings; staff accounts manage day-to-day inventory, customers and sales.

| Panel | What you can change |
|---|---|
| Identity & language | Showroom name (one field used across the public site, admin, emails, SMS and invoices), optional tagline, default language for new visitors, and the about text in Hebrew and Arabic using `:name` and `:city` placeholders |
| Logos | Upload your own dark-background and light-background lockups, square mark and favicon with live previews; reset any asset to the bundled placeholder |
| Brand colour | One primary accent colour; lighter, darker, text-safe and document shades are derived automatically while the navy hero and footer sections stay intact |
| Contact & hours | Phone, email, city and street address, plus opening hours for each day |
| Tax & business identity | Business type (`עוסק מורשה`, `חברה בע״מ`, `עוסק פטור`), business number (`ע.מ` / `ח.פ`), VAT rate (18% by law since 1.1.2025) and allocation-number threshold (default 5,000 ₪ before VAT). Tax invoices are disabled until a valid business type and number are saved |
| Social links | Instagram, Facebook and TikTok profile links or handles; an empty field hides that icon, and links open in a new tab |
| Test email | Send a test message to verify your SMTP settings before going live |

The bundled logo and default `info@example.com` / `050-000-0000` contact values are neutral placeholders. Replace them with the showroom's real branding during or after setup.

---

## Roles

1. **Administrator** — full access: inventory, photos, customers, sales, invoices, inquiries, reports, activity log, settings, users and account management. Multiple administrators are supported; the last active administrator is protected.
2. **Staff** — daily operations: inventory, photos, customers, sales, invoices, inquiries, reports and personal account. Settings, activity log and user management are hidden and return **403**.
3. **Public visitor** — unauthenticated. Can browse available cars, view details and submit an inquiry. Sold and reserved cars are hidden from the public catalogue.

The login form accepts either the email address or the username (case-insensitive).

---

## Vehicle catalogue and photographs

- Cars support up to 10 photos each with primary image selection, ordering, thumbnails and keyboard gallery navigation.
- Brand and model pickers are searchable and load the brand/model catalogue imported from the bundled Yad2 snapshot (`database/data/yad2/`): 127 manufacturers and 1,118 models with English and Hebrew names. Re-run the import at any time with `php artisan catalog:import-yad2`.
- Specifications include engine, horsepower, drivetrain (`4×4` / `4×2`), seats, previous owners, condition, transmission, fuel and body type.
- Prices are shown in Israeli new shekels (`₪`) and the timezone is `Asia/Jerusalem`.
- New photos are uploaded through **Admin → Cars** and stored on the public media disk (`storage/app/public` by default, or S3-compatible storage when configured).

---

## Languages and localisation

| Language | Code | Direction | Notes |
|---|---|---|---|
| Hebrew | `he` | RTL | Automatic default (also in `.env.example`); can be changed in setup/settings |
| Arabic | `ar` | RTL | Available from the language switcher |

- New visitors receive the default language saved by the administrator (Hebrew unless changed); visitors can switch between Hebrew and Arabic from the header, admin sidebar or login page.
- The choice is stored in the session; `GET /language/{locale}` switches it.
- `?locale=he` or `?locale=ar` forces a language for one request; API clients may use `Accept-Language: he` or `ar`. Unsupported locales (including English) fall back to the saved default, which is Hebrew by default.
- Interface copy lives in `lang/{he,ar}/ui.php`; editable showroom copy lives in the database settings.
- Phone numbers are stored as local digits (`0521234567`) and displayed with dashes (`052-123-4567`); customer lookup uses the 9-digit Israeli national ID.

---

## Post-sale invoices and thank-you messages

Every completed sale automatically sends the customer a **Hebrew** thank-you email and SMS, and issues the appropriate Hebrew legal document inside the showroom app. The email includes the sale invoice as a PDF attachment, and the same PDF can be downloaded or regenerated from the invoice number in **Admin → Sales**.

- Invoices use bundled open fonts: **Selawik** (Latin) and **Noto Sans Hebrew** (Hebrew) under the SIL Open Font License; `resources/fonts/mpdf/OFL.txt` contains the licence.
- Arabic customer names are shaped correctly in the PDF.
- Paid documents show a **שולם** stamp rendered as an image; you can replace its artwork without touching the layout.
- Message failures are logged and never block the sale.
- The PDF invoice, email and SMS all use the showroom name, tagline, logo, colours, address, phone and email from Settings.

### Israeli tax documents

The showroom app itself issues the legal documents — no external provider is required:

| Document | When it is issued |
|---|---|
| `חשבונית מס/קבלה` (`tax_invoice_receipt`) | Sale paid in full at signing (standard or margin track) |
| `חשבונית מס` (`tax_invoice`) | Sale with partial payments; one `קבלה` receipt is issued for each payment |
| `חשבונית עסקה` (`business_invoice`) | Sale by an exempt dealer (`עוסק פטור`); receipts are issued per payment |
| `קבלה` (`receipt`) | Each payment recorded against a `חשבונית מס` or `חשבונית עסקה` |
| `תעודת זיכוי` (`credit_note`) | Cancelling a sale or returning a sold car to stock; linked to the original cancelled document |
| `אישור מכירה` (`sale_confirmation`) | Internal-only fallback while the tax identity is not configured; no receipts and no tax invoice |

- **Tax tracks:** standard (`18%` VAT included in the price), margin (VAT on the profit only, for cars bought from a private seller; requires a purchase cost), and exempt (zero VAT for an exempt dealer). The track is chosen for each car from its purchase source (`purchased_from`: private seller, dealer or auction), and a car's `cost_price` / purchase date / purchase invoice number are stored in the inventory form.
- **Allocation numbers:** for a business customer on the standard track whose net taxable amount exceeds the threshold (default 5,000 ₪ before VAT), a 9-digit allocation number from the Israel Tax Authority is required. If it is not entered yet the document is issued with a clear "allocation number required" warning; the number can be entered when recording the sale. Margin-track buyers cannot deduct input VAT, so no allocation number is required.
- **Numbering and immutability:** each document is numbered gap-free per year and type (`YYYY-NNNNNN`, `E-…`, `R-…`, `C-…`, `S-…`). Issued documents store immutable seller, customer and vehicle snapshots (including the admin-only license plate in the document snapshot) and cannot be edited or deleted. Cancellation marks the original as cancelled and issues a credit note dated on the cancellation date.
- **Documents registry:** **Admin → Documents** lists all issued documents with filters by type, status, month, date range and search, VAT totals, allocation warnings, a Hebrew PDF original and copy, and an accountant-friendly CSV export (UTF-8 with BOM, business name/number columns and cancellation status).
- **Legacy invoices:** sales and invoices created before this feature keep their original numbers and data. An administrator can issue a proper tax document for such a sale from the sales list, dated on the day of issuance.
- **Before going live:** have your accountant (`רו״ח`) review a sample invoice and the showroom's tax configuration. This software is not a substitute for professional tax advice.

---

## Settings reference

All customisation is stored in the `settings` table under these keys:

| Key | Purpose |
|---|---|
| `showroom.name` | Showroom display name |
| `showroom.tagline` | Optional tagline |
| `showroom.default_locale` | Default language (`he`, `ar`) |
| `showroom.about.{he,ar}` | About text per language |
| `showroom.primary_color` | Primary accent colour (`#rrggbb`) |
| `showroom.phone`, `showroom.email`, `showroom.city`, `showroom.address` | Contact details |
| `tax.business_type` | Business type: `licensed` (עוסק מורשה), `company` (חברה בע״מ) or `exempt` (עוסק פטור) |
| `tax.business_number` | 9-digit ע.מ / ח.פ validated with Israeli check digit |
| `tax.vat_rate` | VAT percentage (default `18`) |
| `tax.allocation_threshold` | Net taxable threshold above which a business customer on the standard track needs an allocation number (default `5000`) |
| `working_hours.0` … `working_hours.6` | Opening hours overrides per weekday |
| `brand.dark`, `brand.light`, `brand.mark`, `brand.favicon` | Uploaded logo paths; empty falls back to bundled placeholders |
| `social.instagram`, `social.facebook`, `social.tiktok` | Social profile URLs; empty hides the icon |
| `setup.completed_at` | Locks the first-run wizard |

Empty identity/logo/colour fields are removed from the table so the bundled defaults apply again.

---

## API

| Item | Value |
|---|---|
| Base URL | `http://127.0.0.1:8100/api/v1` |
| Authentication | `Authorization: Bearer <token>` (Laravel Sanctum) |
| Success envelope | `{ "success": true, "message": "...", "data": ... }` |
| Error envelope | `{ "success": false, "message": "...", "errors": ... }` |
| Localisation | Send `Accept-Language: he\|ar` or append `?locale=he` / `?locale=ar` (unknown values fall back to Hebrew) |

```bash
# Log in with the administrator email or username
curl -X POST http://127.0.0.1:8100/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@example.com","password":"your-admin-password"}'

# Browse the public catalogue in Hebrew (use locale=ar for Arabic)
curl "http://127.0.0.1:8100/api/v1/cars?sort=price_asc&max_price=1200000&locale=he"
```

- OpenAPI contract: `docs/api/openapi.yaml`; Swagger UI: `docs/api/index.html` (serve locally with `php -S 127.0.0.1:8200 -t docs/api`).
- Public endpoints: login, cars list/details, brands, inquiry submission.
- Protected endpoints: cars, brands, customers, sales, inquiries, reports and audit logs.

---

## Project structure

```
.
├── app/
│   ├── Http/Controllers/           Public, auth, setup and admin controllers
│   ├── Http/Controllers/Api/       REST API controllers
│   ├── Http/Middleware/            Role, locale and audit context middleware
│   ├── Models/                     Eloquent models and query scopes
│   ├── Notifications/              Sale thank-you email/SMS notification
│   └── Services/                   Sale service, tax calculator, document issuer/numberer/PDF, activity logger
├── config/                         Laravel and showroom configuration
├── database/
│   ├── migrations/                 Schema and SQL objects (MySQL/MariaDB/PostgreSQL)
│   ├── seeders/                    Yad2 brand/model reference catalogue
│   └── data/yad2/                  Bundled manufacturers and model snapshot
├── docs/api/                       OpenAPI contract and Swagger UI
├── lang/he|ar/ui.php               Interface translations
├── public/
│   ├── css/app.css                 RTL/LTR design system (no CDN)
│   ├── images/brand/               Bundled placeholder logos
│   └── favicon.png / favicon.ico   Bundled placeholder favicon
├── resources/
│   ├── fonts/mpdf/                 Selawik and Noto Sans Hebrew open fonts
│   └── views/                      Blade templates (public, auth, setup, admin)
├── routes/api.php, web.php         Route definitions
├── tests/Feature/                  Automated feature tests
├── Dockerfile, docker/             Production container configuration
├── start.bat, stop.bat             Optional Windows local helpers
└── tools/                          Maintenance/build scripts
```

---

## Advanced SQL objects

The migrations create these objects on MySQL/MariaDB and PostgreSQL equivalents where supported:

- **Views:** `v_available_cars`, `v_inventory_value`, `v_sales_summary`, `v_monthly_sales`, `v_customer_purchases`
- **Stored procedures:** `sp_create_sale`, `sp_monthly_report`, `sp_brand_stock`
- **Triggers:** `trg_sales_after_insert`, `trg_cars_price_audit`, `trg_inquiries_after_insert`
- **Functions:** `fn_car_age(year)`, `fn_profit_margin(price, cost)`

---

## Testing

Create a separate test database (default name in `phpunit.xml` is `luxury_showroom_test`) and run:

```bash
php artisan test
```

Expected result: **213 passed, 2052 assertions**. Adjust `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD` in `phpunit.xml` or your local `.env` if your test database differs.

---

## Deployment

### Docker / Render + Supabase

- `Dockerfile` builds `php:8.3-apache` with `pdo_pgsql`, `pdo_mysql`, `mbstring`, `intl`, `zip`, `bcmath`, `gd` and OPcache; document root is `public/`.
- `docker/entrypoint.sh` listens on the platform `$PORT`, caches config/routes/views, runs migrations and starts Apache. Set `RUN_MIGRATIONS=false` to skip migrations; set `SEED_DATABASE=true` to load the brand/model catalogue on an empty database.
- `docker/apache-vhost.conf` and `docker/php.ini` hold the Apache template and production PHP limits.
- `config/filesystems.php` switches the public media disk to S3-compatible storage (including Supabase Storage) when `SUPABASE_STORAGE_BUCKET` is set; otherwise local `storage/app/public` is used.
- Migrations are driver-aware: MySQL-specific objects are skipped on PostgreSQL and replaced by PostgreSQL equivalents.

Required production environment variables:

| Variable | Value |
|---|---|
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_KEY` | `php artisan key:generate --show` |
| `APP_URL` | `https://your-showroom-domain` |
| `APP_LOCALE` | `he` or `ar` (only the pre-setup default; Hebrew is initial, and the wizard stores the real default) |
| `DB_CONNECTION` | `pgsql` or `mysql` |
| `DB_HOST` / `DB_PORT` | Database host / port |
| `DB_DATABASE` / `DB_USERNAME` / `DB_PASSWORD` | Database credentials |
| `DB_SSLMODE` | `require` when using a managed PostgreSQL service that requires SSL |
| `SESSION_DRIVER` / `CACHE_STORE` / `QUEUE_CONNECTION` | `database` |
| `LOG_CHANNEL` | `stderr` |
| `MAIL_*` | SMTP mailbox for thank-you emails and the settings test-email button |
| `SMS_DRIVER` | `log`, `twilio` or `none` |
| `TWILIO_ACCOUNT_SID` / `TWILIO_AUTH_TOKEN` / `TWILIO_FROM` | Required when `SMS_DRIVER=twilio` |
| `SUPABASE_STORAGE_*` | Optional S3-compatible bucket, key, secret, region, endpoint and public URL |

### Shared hosting / VPS

See **[INSTALL.md](INSTALL.md)** for document-root, permissions, database, SMTP, cron/queue and hardening steps.

---

## Security notes

- Passwords are hashed with bcrypt; plain text is never stored.
- CSRF protection on every web form; the API is stateless and token-based.
- Role middleware verifies both role and active status; settings, activity log and user management require an administrator.
- Server-side validation on every write operation; `$fillable` restricts mass assignment.
- PDO prepared statements and bound procedure parameters prevent SQL injection.
- Uploads are validated as images (JPEG, PNG or WebP, max 5 MB each, at most 10 per car) and served through a storage symlink or configured media disk.
- The setup wizard is only available while no administrator exists and `setup.completed_at` is unset.

---

## Credits and third-party components

- Laravel framework and Sanctum (MIT).
- mPDF and bundled fonts Selawik + Noto Sans Hebrew (SIL Open Font License, see `resources/fonts/mpdf/OFL.txt`).
- Brand/model catalogue data bundled in `database/data/yad2/` is included as reference data for vehicle pickers; all trademarks belong to their respective owners. This product is not affiliated with Yad2 or any vehicle manufacturer.

---

## License

Sold under the **Luxury Showroom Single-Site Commercial License**. See **[LICENSE](LICENSE)**.

In short: one purchase covers one showroom business on one domain, including customisation and a private staging copy. Redistribution, resale, sublicensing, public source publication and multi-showroom/SaaS use are not permitted without a separate licence.
