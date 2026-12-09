# Nahya Luxury Motors

A complete car showroom management system built with **Laravel 12**, **MariaDB / MySQL** and a dependency-free **trilingual interface** (Arabic, English and Hebrew).

The project was delivered as a Software Engineering course project and demonstrates a REST API, a normalised relational database with advanced SQL objects (views, stored procedures, functions and triggers), and a working web interface for both the public catalogue and the showroom administrator.

---

## Highlights

| Area | Implementation |
|---|---|
| Backend | Laravel 12.74, PHP 8.3, service layer, API resources |
| Database | MariaDB 11.4 / MySQL 8 — 11 tables in 3NF |
| Advanced SQL | 5 views · 3 stored procedures · 3 triggers · 2 functions |
| API | 35 REST endpoints under `/api/v1`, Sanctum bearer tokens, OpenAPI 3.0 |
| Interface | Blade + hand-written CSS, Arabic / English / Hebrew, automatic RTL/LTR, light + dark themes, no CDN required |
| Catalogue | Complete Yad2 Israel brand/model dataset — 127 brands, 1,118 models with Hebrew names |
| Gallery | Up to 10 photos per car, primary image, ordering, thumbnails, keyboard navigation |
| Settings | Editable showroom phone, city and separate street address, email and weekly opening hours; the footer shows the combined address and the home page shows the selected city. Administrators can also replace the four site logos (dark and light lockups, square mark, favicon) with live previews and restore the bundled defaults |
| Accounts | Multiple administrator and staff accounts managed from the panel with role assignment, suspend/reactivate, self and last-admin guards, and a personal profile page |
| Testing | 93 automated feature tests, 59 manual test cases |
| Documentation | SRS, design + UML, test plan, final report, slides, Postman collection |

---

## Quick start

### Prerequisites

- PHP **8.2+** with the `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd` extensions
- Composer 2
- MySQL 8 **or** MariaDB 10.6+
- A modern browser

### 1. Install dependencies

```bash
composer install
```

### 2. Configure the environment

```bash
cp .env.example .env
php artisan key:generate
```

Edit `.env` and set the database connection:

```env
APP_URL=http://127.0.0.1:8100

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nahya_luxury_motors
DB_USERNAME=root
DB_PASSWORD=
```

### 3. Create the database

```sql
CREATE DATABASE nahya_luxury_motors
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
```

> Alternatively, import the ready-made dump, which already contains the schema, the SQL objects and the demo data:
>
> ```bash
> mysql -u root -p nahya_luxury_motors < database/nahya_luxury_motors.sql
> ```

### 4. Migrate and seed (skip if you imported the dump)

```bash
php artisan migrate --seed
php artisan storage:link
```

### 5. Run the application

```bash
php artisan serve --host=127.0.0.1 --port=8100
```

- Showroom catalogue — <http://127.0.0.1:8100>
- Administrator login — <http://127.0.0.1:8100/login>
- API base URL — <http://127.0.0.1:8100/api/v1>

> Two one-click scripts are provided in the project root:
>
> - **`start.bat`** — starts MariaDB, starts the application server and opens the showroom in the browser.
> - **`stop.bat`** — stops the application server and MariaDB.
>
> The server runs in the background on `http://127.0.0.1:8100`; its process id is kept in `storage/framework/server.pid` and its output in `storage/logs/`.

---

## Demo credentials

| Role | Email | Username | Password |
|---|---|---|---|
| Administrator | `admin@nahya.com` | `admin` | `Admin@12345` |
| Staff | `staff@nahya.com` | `staff` | `Staff@12345` |

The sign-in form accepts either the email address or the username, so `admin` and `admin@nahya.com` both open the same administrator account (usernames are case-insensitive).

The public catalogue does **not** require an account. Visitors can browse cars, open details and submit an inquiry. Additional administrator and staff accounts can be created from **Users** in the panel.

---

## Roles

The system implements **three user classes**:

1. **Administrator** — full access. Any number of administrator accounts can share the role. An administrator can create, edit and delete cars, upload images, register customers, open a customer profile with every deal and its payment breakdown, edit customer details, record sales, manage inquiries, read every report, open the activity log, manage showroom settings and create or manage other accounts.
2. **Staff** — daily operations only. A staff account can do everything above except open showroom settings, the activity log or manage accounts; those links are hidden and the routes return **403**.
3. **Public visitor** — unauthenticated. Can browse only `available` cars, view their details and submit an inquiry. No edit capability of any kind.

The role is chosen when an account is created and can be changed by an administrator, while the last active administrator is always protected.

Sold and reserved cars are automatically hidden from the public catalogue.

---

## Vehicle data and photographs

Each of the 12 seeded cars carries the performance figures published for the model — engine,
horsepower, torque (Nm), drivetrain (4x4/4x2), seats — plus the
number of previous owners. Prices are shown in Israeli new shekels (`₪`).

Every car has **two photographs** (24 images in total), stored in `storage/app/public/cars/`
and served through the public storage link. The detail page renders a full gallery: a large main
photo, clickable thumbnails, previous/next controls, a photo counter and keyboard navigation, all
with no external JavaScript library. Administrators can add up to ten photos per car and manage
the order and primary image from the car form.

On the car form, **brand and model are searchable pickers** rather than long native drop-downs.
Typing filters the full 127-brand catalogue by English or Hebrew name; the model list reloads for
the chosen brand and is searched the same way, with keyboard navigation and an empty-state message.
The form also records the **number of previous owners**, which is shown on the public detail page
and exposed as `previous_owners` in the API.

The complete **Yad2 Israel catalogue** is imported from a captured snapshot stored in
`database/data/yad2/`: **127 manufacturers and 1,118 unique models** (from 1,119 Yad2 entries). Brand and model names are kept in
English (`name`) and Hebrew (`name_he`); the Hebrew interface displays the Hebrew names
automatically. Re-run the import at any time with `php artisan catalog:import-yad2` — it upserts
the catalogue without touching existing cars or their links.

The photographs come from **Wikimedia Commons** and
are used under the licence recorded per file; the full attribution table is kept with the project
in `docs/05-credits/IMAGE_CREDITS.md`. They illustrate the model type, not the specific vehicle in
stock. Uploading the showroom's own photographs from the admin panel replaces them without any
code change.

The supplied Nahya emblem is part of the interface: the full `nahya-lockup-light.png` lockup
(emblem, wordmark and "Luxury Motors Ltd.") appears in the public header, footer, sign-in card and
admin sidebar, the emblem crop is available as `nahya-emblem.png`, and `nahya-mark.png` is the
application/favicon mark. The transparent lockup is generated from the original artwork by
`php tools/build_brand_assets.php "path/to/emblem.png"`.

The interface ships with a **light and dark theme**. The moon/sun switch in the public header, the
sign-in card and the admin sidebar stores the choice in `localStorage`, so every page keeps the
selected theme. Dark mode swaps the CSS custom properties (background, surfaces, borders, text and
badge colours) while keeping the gold brand accent and the navy hero.

---

## Project structure

```
car trade/
├── app/
│   ├── Http/Controllers/Api/       REST API controllers
│   ├── Http/Controllers/Admin/     Admin panel controllers
│   ├── Http/Controllers/           Public catalogue and lead controllers
│   ├── Http/Middleware/            EnsureAdmin, EnsureAdminWeb, SetLocale
│   ├── Http/Resources/             JSON resource transformations
│   ├── Models/                     Eloquent models and query scopes
│   └── Services/                   SaleService (calls sp_create_sale) and ActivityLogger
├── database/
│   ├── migrations/                 Schema + advanced SQL objects
│   ├── seeders/                    Yad2 catalogue, brands, cars, customers, sales, leads
│   ├── data/yad2/                  Cached Yad2 manufacturers and model catalogue
│   └── nahya_luxury_motors.sql     Full dump with routines and triggers
├── lang/ar|en|he/ui.php            Interface translations
├── resources/views/                Blade templates (public + admin)
├── public/css/app.css              RTL/LTR design system (no CDN)
├── public/images/brand/            Nahya emblem, full lockup and app mark
├── routes/api.php, web.php         Route definitions
├── tests/Feature/                  ApiTest, LocaleTest, CarGalleryTest, SalesAndIdentityTest, CustomerProfileTest, WorkingHoursTest, BrandLogoTest, AdminUserManagementTest
├── docs/                           All project documentation
├── start.bat, stop.bat             One-click start/stop for database + app
└── tools/                          build_docs.php and build_brand_assets.php
```

---

## Advanced SQL objects

### Views

| View | Purpose |
|---|---|
| `v_available_cars` | Available cars with brand, model, primary image and age |
| `v_inventory_value` | Inventory count and value grouped by brand |
| `v_sales_summary` | Sales joined with car, brand, customer and seller |
| `v_monthly_sales` | Monthly revenue, car count and average sale |
| `v_customer_purchases` | Purchases and total spending per customer |

### Stored procedures

| Procedure | Behaviour |
|---|---|
| `sp_create_sale` | Validates availability with `FOR UPDATE`, generates the invoice, inserts the sale and its payment rows (one per method), sets the paid/partial/pending status, marks the car sold |
| `sp_monthly_report` | Returns cars sold, revenue, average sale and top sale for a month |
| `sp_brand_stock` | Returns stock statistics for one brand |

### Triggers

| Trigger | Guarantee |
|---|---|
| `trg_sales_after_insert` | A sold car can never remain available; every sale is audited |
| `trg_cars_price_audit` | Every price or status change is written to `audit_logs` |
| `trg_inquiries_after_insert` | Audits every inquiry |

### Functions

| Function | Returns |
|---|---|
| `fn_car_age(year)` | Age of a car in years |
| `fn_profit_margin(price, cost)` | Profit margin percentage |

---

## API

| Item | Value |
|---|---|
| Base URL | `http://127.0.0.1:8100/api/v1` |
| Authentication | `Authorization: Bearer <token>` (Laravel Sanctum) |
| Success envelope | `{ "success": true, "message": "...", "data": ... }` |
| Error envelope | `{ "success": false, "message": "...", "errors": ... }` |
| Localisation | Send `Accept-Language: ar|en|he` or append `?locale=en` |

```bash
# Obtain a token (email or username both work)
curl -X POST http://127.0.0.1:8100/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin","password":"Admin@12345"}'

# Browse the public catalogue in English
curl "http://127.0.0.1:8100/api/v1/cars?sort=price_asc&max_price=1200000&locale=en"

# Record a sale (protected)
curl -X POST http://127.0.0.1:8100/api/v1/sales \
  -H "Authorization: Bearer <token>" \
  -H "Content-Type: application/json" \
  -d '{"car_id":2,"national_id":"034567891","sale_price":775000,"discount":15000,"payments":[{"method":"bank_transfer","amount":700000,"reference":"TRX-88421"},{"method":"check","amount":60000,"reference":"Cheque 1042"}]}'
```

**API documentation**

- `docs/api/openapi.yaml` — OpenAPI 3.0 contract
- `docs/api/index.html` — Swagger UI. Browsers block `fetch()` on `file://`, so serve the folder first:

  ```bash
  php -S 127.0.0.1:8200 -t docs/api
  ```

  then open <http://127.0.0.1:8200>. The Swagger UI assets are vendored in `docs/api/vendor/`, so no internet connection is required.
- `docs/postman/Nahya_Luxury_Motors.postman_collection.json` — Postman collection; run **Auth → Login** first, the token is stored automatically

---

## Testing

```bash
php artisan test
```

Expected result: **93 passed, 415 assertions**.

The test suite uses a separate MySQL/MariaDB database. Create it once:

```sql
CREATE DATABASE nahya_luxury_motors_test
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
```

Connection settings for tests live in `phpunit.xml`.

---

## Documentation

| Document | Markdown | Printable HTML |
|---|---|---|
| Software Requirements Specification | `docs/01-requirements/SRS.md` | `docs/01-requirements/SRS.html` |
| System Design (UML, ERD, SQL, API) | `docs/02-design/Design.md` | `docs/02-design/Design.html` |
| Test Plan and Test Cases | `docs/03-testing/TestPlan.md` | `docs/03-testing/TestPlan.html` |
| Final Project Report | `docs/04-final-report/FinalReport.md` | `docs/04-final-report/FinalReport.html` |
| Presentation (13 slides) | — | `docs/05-presentation/Presentation.html` |
| API contract | `docs/api/openapi.yaml` | `docs/api/index.html` |

UML sources are PlantUML files in `docs/02-design/diagrams/`; the rendered SVGs are in `docs/02-design/images/`.

To rebuild the printable HTML after editing a Markdown document:

```bash
php tools/build_docs.php
```

The presentation is a self-contained HTML deck: open it in a browser and use the arrow keys.

---

## Languages and localisation

The showroom is localised to Israel and served in three languages:

| Language | Code | Direction | Notes |
|---|---|---|---|
| Arabic | `ar` | RTL | Default language |
| English | `en` | LTR | |
| Hebrew | `he` | RTL | |

- Switch language from the header (public site), the sidebar (admin) or the login page.
- The choice is stored in the session; `GET /language/{locale}` performs the switch.
- `?locale=en` forces a language for one request; API clients may use `Accept-Language`.
- All strings live in `lang/{ar,en,he}/ui.php`; views contain no hard-coded copy.
- Prices use the Israeli new shekel (`₪`) and the time zone is `Asia/Jerusalem`.
- Contact details: 42 Rothschild Blvd, Tel Aviv-Yafo, 03-555-0180, sales@nahya.co.il.
- Phone numbers are stored as local digits (`0521234567`) and displayed with dashes (`052-123-4567`); customer lookup uses the 9-digit Israeli national ID.

---

## Screens

| Page | Route |
|---|---|
| Public catalogue | `/` |
| Car details | `/cars/{id}` |
| Administrator login | `/login` |
| Dashboard | `/admin` |
| Inventory | `/admin/cars` |
| Sales | `/admin/sales` |
| Customers | `/admin/customers` |
| Customer profile | `/admin/customers/{id}` |
| Bookings & inquiries | `/admin/bookings` |
| Reports & audit log | `/admin/reports` |
| Activity log | `/admin/activity` |
| Showroom settings | `/admin/settings` |
| Users | `/admin/users` |
| My account | `/admin/account` |

---

## Security notes

- Passwords hashed with bcrypt; plain text is never stored.
- CSRF token on every web form; the API is stateless and token-based.
- `EnsureAdmin` (API) and `EnsureAdminWeb` (web) verify both the role and the active flag and admit administrators and staff; `EnsureSuperAdmin` guards showroom settings and account management for administrators only.
- Administrator accounts use unique emails and an eight-character minimum password; an administrator cannot suspend or delete their own account, cannot change their own role, the last active administrator is always preserved, and changing a password requires the current one.
- Server-side validation on every write operation; `$fillable` restricts mass assignment.
- PDO prepared statements and bound procedure parameters prevent SQL injection.
- Uploads are validated as images (JPEG, PNG or WebP, max 5 MB each, at most 10 per car) and served through a storage symlink.

---

## Deployment (Render + Supabase)

Production runs as a Docker web service on [Render](https://render.com) with a
free-tier PostgreSQL database and object storage on [Supabase](https://supabase.com).

- `Dockerfile` builds `php:8.3-apache` with `pdo_pgsql`, `pdo_mysql`, `mbstring`,
  `intl`, `zip`, `bcmath`, `gd` and OPcache, document root `public/` and `mod_rewrite`.
- `docker/entrypoint.sh` listens on Render's `$PORT`, caches config, routes and
  views, runs `php artisan migrate --force` and then starts Apache. Set
  `RUN_MIGRATIONS=false` to skip migrations and `SEED_DATABASE=true` to load the
  demo data once on an empty database.
- `docker/apache-vhost.conf` and `docker/php.ini` hold the Apache virtual host
  template and production PHP settings.
- The public media disk switches to Supabase Storage when `SUPABASE_STORAGE_BUCKET`
  is set (`config/filesystems.php`); without it, the local `storage/app/public`
  disk is used as before.
- Migrations are driver-aware: MySQL-only objects (procedures, triggers, `ENUM`
  changes) are skipped on PostgreSQL and replaced by the PostgreSQL equivalents
  in `2026_12_07_000000_create_postgresql_sql_objects.php`.

Required Render environment variables:

| Variable | Value |
| --- | --- |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_KEY` | `php artisan key:generate --show` |
| `APP_URL` | `https://<service>.onrender.com` |
| `DB_CONNECTION` | `pgsql` |
| `DB_HOST` / `DB_PORT` | Supabase pooler host / `5432` |
| `DB_DATABASE` / `DB_USERNAME` / `DB_PASSWORD` | Supabase database, user and password |
| `DB_SSLMODE` | `require` |
| `SESSION_DRIVER` / `CACHE_STORE` / `QUEUE_CONNECTION` | `database` |
| `LOG_CHANNEL` | `stderr` |
| `SUPABASE_STORAGE_*` | bucket, S3 key/secret, region, endpoint and public URL |

### Thank-you messages and PDF invoices

Every completed sale sends the customer a **Hebrew** thank-you email and SMS. The
email includes the sale invoice as a PDF attachment, and the same PDF can be
downloaded from the invoice number in **Admin → Sales**. Invoices are rendered
with mPDF using a Hebrew-safe bundled font; the Docker image enables `gd` for it.
Message failures are logged and never block the sale.

| Variable | Value |
| --- | --- |
| `SALE_THANK_YOU_ENABLED` | `true` (set `false` to stop automatic messages) |
| `MAIL_MAILER` / `MAIL_HOST` / `MAIL_PORT` / `MAIL_USERNAME` / `MAIL_PASSWORD` / `MAIL_FROM_ADDRESS` | SMTP mailbox used for the thank-you email |
| `SMS_DRIVER` | `log` (default), `twilio` or `none` |
| `TWILIO_ACCOUNT_SID` / `TWILIO_AUTH_TOKEN` / `TWILIO_FROM` | Twilio credentials when `SMS_DRIVER=twilio` |

---

## Future work

The following items were intentionally excluded from the 48-hour scope and are documented in the final report:

1. Granular per-module permissions beyond the shared Administrator and Staff roles.
2. Online payment gateway and financing calculator.
3. Mobile application consuming the same API.
4. Multi-branch inventory.

---

## License

Developed for academic purposes. The name, branding and data are fictional.

