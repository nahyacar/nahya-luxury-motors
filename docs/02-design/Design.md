# System Design Document

## Nahya Luxury Motors — Car Showroom Management System

**Version 1.1 — 1 December 2026**

---

## 1. Architecture Overview

The system follows a **three-tier architecture** with a clear separation between presentation, application and data layers.

![Component Diagram](images/component.svg)

| Tier | Responsibility | Technology |
|---|---|---|
| Presentation | Trilingual RTL/LTR web interface for visitors and the administrator | Blade templates, translation files, custom CSS, vanilla JavaScript |
| Application | Routing, authentication, validation, business rules, API resources | Laravel 12 (PHP 8.3), Sanctum |
| Data | Persistent storage, reporting views, business logic in procedures and triggers | MariaDB 11.4 / MySQL 8 |

**Design patterns used**

- **MVC** — controllers orchestrate, models encapsulate persistence, Blade renders.
- **Service layer** — `SaleService` isolates the stored-procedure call from the controller.
- **Repository-like queries** — Eloquent scopes (`available`, `search`, `filter`, `sortBy`) keep controllers thin.
- **API resources** — `CarResource`, `SaleResource`, etc. define the JSON contract.
- **Middleware** — `auth`, `admin`, `admin.web`, `SetLocale` and CSRF guard every protected route.

![Deployment Diagram](images/deployment.svg)

---

## 2. Technology Stack

| Layer | Technology | Version | Purpose |
|---|---|---|---|
| Language | PHP | 8.3 | Application runtime |
| Framework | Laravel | 12.74 | MVC, routing, ORM, validation |
| API auth | Laravel Sanctum | 4.5 | Bearer tokens |
| Database | MariaDB | 11.4.8 | Relational storage and SQL objects |
| Front end | Blade + CSS | — | Server-rendered trilingual interface (Arabic, English, Hebrew) |
| Testing | PHPUnit | 11.5 | Feature tests |
| API docs | OpenAPI 3.0 + Swagger UI | — | Interactive API documentation |
| Tooling | Composer | 2.x | Dependency management |

---

## 3. Database Design

### 3.1 Entity Relationship Diagram

![ERD](images/erd.svg)

### 3.2 Tables

| Table | Rows (seed) | Description |
|---|---|---|
| `users` | 1+ | Administrator and staff accounts with a unique email, username, role, active flag and last login time |
| `brands` | 127 | Car manufacturers imported from the Yad2 Israel catalogue |
| `car_models` | 1,118 | Unique models across all brands (1,119 Yad2 entries; two Hebrew spellings of the Hyundai Trajet collapse to one record) |
| `cars` | 12 | Showroom inventory with specifications, price and status |
| `car_images` | 24 | Two photographs per showroom car, with a primary flag and display order |
| `customers` | 6 | Showroom customers |
| `sales` | 4 | Invoices linking car, customer and administrator |
| `payments` | 4 | One or more payment records per sale |
| `inquiries` | 2 | Customer inquiries |
| `audit_logs` | 4+ | Structured activity history written by triggers and the activity logger |
| `settings` | 0–15 | Key/value configuration; contact rows, one JSON row per weekday once settings are saved, and up to four brand-logo rows |

Beyond the descriptive fields, `cars` stores the official performance figures displayed on the detail page:
`torque` (Nm) and `drivetrain` (`4x4` or `4x2`). These columns are nullable so that older or commercial
vehicles can be recorded without performance data. `previous_owners` (0–99) records how many owners the car had
before it reached the showroom; `0` is used for new cars. Customer records store an Israeli national ID
validated with the check-digit algorithm and a unique index, and every phone number is normalised to the
local form starting with `0` and displayed with dashes (for example `052-123-4567`).

The brand and model catalogue mirrors the public **Yad2 Israel** vehicle catalogue. A snapshot of
127 manufacturers and 1,119 model entries is cached in `database/data/yad2/`; the English model names
are stored once in `model_names_en.json` so the importer works offline. `brands` and `car_models` keep
the English name in `name` and the original Hebrew name in `name_he`. The `display_name` accessor
returns `name_he` when the active locale is Hebrew and `name` otherwise, which lets every Blade view
and API resource use one property. `php artisan catalog:import-yad2` upserts the catalogue inside a
transaction, looks models up by `name_he` first and never modifies existing cars or their links.
`car_models.body_type` is nullable because Yad2 does not publish body types for the catalogue.

### 3.3 Localisation Design

| Concern | Design |
|---|---|
| Strings | `lang/{ar,en,he}/ui.php`, nested keys such as `ui.car.price_note` |
| Locale resolution | `SetLocale` middleware: `?locale=` → session → `Accept-Language` (API) → `config('app.locale')` = `ar` |
| Direction | `locale_dir()` reads `config('app.locales.{locale}.dir')`; layouts render `<html lang dir>` and CSS uses `html[dir="rtl"]` / `html[dir="ltr"]` |
| Switcher | `GET /language/{locale}` stores the locale in the session and redirects back |
| Currency | `money()` formats with `number_format` and the `₪` symbol from `config('app.currency')` |
| Car content | Specifications only; no free-text description columns |
| Phone numbers | Normalised to local format (`05X…`) and displayed with dashes; Gmail compose link in the footer |
| Activity | Structured `audit_logs` entries with the acting user's id and a stored name snapshot, IP, user agent and old → new values |
| Dates/numbers | English digits and ISO dates; time zone `Asia/Jerusalem` |

### 3.4 Showroom Settings Design

Opening hours are stored in the `settings` key/value table as seven rows named
`working_hours.0` … `working_hours.6` (0 = Sunday). Each row holds a JSON object
`{"open":"09:00","close":"19:00"}`; the value `null` marks a closed day. When no row exists,
`working_schedule()` falls back to the defaults in `config('app.working_hours.day')`
(Sun–Thu 09:00–19:00, Fri 09:00–14:00, Sat closed). The administrator edits all seven days on one
screen (`GET/PUT admin/settings`, plus `PUT admin/settings/logos` for the brand assets); the controller validates that each open day has both times, that
closing is after opening, and that at least one day remains open. `working_schedule_lines()` groups
consecutive days with identical hours and translates the day names, so the public footer and the
dashboard summary always render the saved schedule in the active language.

The same screen edits the showroom contact details, stored as `showroom.phone`, `showroom.city`,
`showroom.address` and `showroom.email`. The city is chosen from a fixed list in
`config/showroom.php`, stored as a stable key (for example `herzliya`) and translated through
`showroom_city_name()` in the active language. The remaining address line is stored separately.
`showroom_full_address()` combines both only for the public footer, while the home hero, page title
and car-card kicker call `showroom_city_name()` so they show the selected city alone. The values are
validated (phone and address required, city must exist in the list, email must be valid) and
`showroom_contact()` reads them with the translated defaults in `ui.footer` as a fallback, so the
public pages update immediately without editing any view. `phone_href()` strips spaces and
punctuation before building the `tel:` link.

The same screen manages the four site logos: the dark-background lockup, the light-background
lockup, the square mark and the browser favicon. Each upload is validated as PNG, JPG or WebP
(maximum 4 MB, 1 MB for the favicon), stored on the `public` disk and referenced by a
`brand.<variant>` setting. `brand_asset_url()` resolves the stored file, appends its modification
time as a cache-buster and falls back to the bundled artwork when no upload exists or the file was
removed, so the public header, footer, login page, admin sidebar and browser tab always render a
valid logo. A reset checkbox deletes the uploaded file and restores the bundled default. Both
settings actions are restricted to administrators and recorded in the activity log.

### 3.5 Accounts and Roles Design

The `users` table stores two authenticated roles in the `role` column: `admin` and `staff`. The
`User` model exposes `isAdmin()` and `isStaff()`; the public visitor remains unauthenticated.
Any number of accounts can share either role. Accounts are managed from `GET/POST/PUT/PATCH/DELETE
admin/users` and `admin/users/create|edit|toggle|destroy`. The controller validates a unique email,
a unique lower-case username (letters, numbers, dots, dashes and underscores; generated from the
email when left empty), a role restricted to `admin` or `staff`, and a password of at least eight
characters (hashed by the `hashed` model cast). The role is never inherited from the request when
it is missing or invalid. The login form accepts either the email address or the username in the
same field; `LoginController` detects the `@` to choose the matching column and lower-cases
usernames, so entries such as `ADMIN` and `admin` resolve to the same account. The API login
endpoint applies the same rule.

Two middleware layers enforce the separation. `EnsureAdminWeb` lets any active administrator or
staff account into the panel, so staff can manage cars, images, sales, customers, inquiries and
reports. `EnsureSuperAdmin` guards showroom settings, the activity log and account management and admits only active
administrators; staff requests receive **403** and the sidebar and dashboard hide those links.
The API mirrors this with `EnsureAdmin`, which accepts both roles because no settings or account
endpoints exist under `/api/v1`.

Three invariants protect the panel: a user cannot change the role of their own account, cannot
suspend or delete their own account, and the last active administrator cannot be suspended,
demoted or deleted. `last_login_at` is written by `LoginController` after a successful
authentication and is shown in the account table.

The personal page (`GET/PUT admin/account`) updates the authenticated user's name, email, username
and phone, for both roles. A password change additionally requires the current password, verified with
`Hash::check`, so possessing an open session is not enough to take over the account. Both screens
use the same validation rules as account creation (unique email and username ignoring the current
user, minimum password length), and every change is rendered in the active language and theme.

### 3.6 Normalisation

- Every table has a single-column primary key.
- Repeating groups are removed (`car_images` instead of an image column; `payments` instead of payment columns).
- Brand and model names are stored once in `brands` and `car_models`, referenced by foreign keys.
- All non-key attributes depend on the whole key and nothing else → **3NF**.
- Referential integrity is enforced with `ON DELETE RESTRICT` / `CASCADE` / `NULL`.

### 3.7 Indexes

| Table | Index | Reason |
|---|---|---|
| `cars` | `(status, price)` | Catalogue filtering and sorting |
| `cars` | `(brand_id, status)` | Brand filter |
| `cars` | `year` | Model-year filter |
| `cars` | `stock_no` (unique) | Business identifier |
| `sales` | `sale_date` | Monthly reports |
| `sales` | `payment_status` | Payment filtering |
| `customers` | `(national_id)` (unique), `phone`, `full_name` | Search by national ID, phone or name |
| `audit_logs` | `(table_name, action, created_at)` | Activity log filtering |

---

## 4. Advanced SQL Objects

### 4.1 Views

| View | Purpose |
|---|---|
| `v_available_cars` | Available cars with brand, model, primary image and age |
| `v_inventory_value` | Inventory count and value grouped by brand |
| `v_sales_summary` | Sales joined with car, brand, customer and seller |
| `v_monthly_sales` | Monthly revenue, count and average sale |
| `v_customer_purchases` | Purchases and spending per customer |

```sql
CREATE OR REPLACE VIEW v_monthly_sales AS
SELECT
    DATE_FORMAT(s.sale_date, '%Y-%m') AS period,
    YEAR(s.sale_date) AS yr,
    MONTH(s.sale_date) AS mn,
    COUNT(*) AS cars_sold,
    SUM(s.total_amount) AS revenue,
    ROUND(AVG(s.total_amount), 2) AS avg_sale
FROM sales s
GROUP BY period, yr, mn;
```

### 4.2 Stored Procedures

| Procedure | Parameters | Behaviour |
|---|---|---|
| `sp_create_sale` | car, customer, user, price, discount, JSON payments, notes, **OUT** sale id | Validates availability, generates the invoice, inserts the sale and one row per payment, computes `paid`/`partial`/`pending`, marks the car sold |
| `sp_monthly_report` | year, month | Returns cars sold, revenue, average and top sale |
| `sp_brand_stock` | brand id | Returns stock statistics for one brand |

```sql
CREATE PROCEDURE sp_create_sale(
    IN p_car_id BIGINT, IN p_customer_id BIGINT, IN p_user_id BIGINT,
    IN p_sale_price DECIMAL(12,2), IN p_discount DECIMAL(12,2),
    IN p_payments JSON, IN p_notes TEXT, OUT p_sale_id BIGINT
)
BEGIN
    DECLARE v_status VARCHAR(20);
    SELECT status INTO v_status FROM cars WHERE id = p_car_id FOR UPDATE;
    IF v_status <> 'available' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Car is not available for sale';
    END IF;
    -- invoice generation, sale insert, JSON payment rows, paid/partial status, car update
END
```

### 4.3 Triggers

| Trigger | Event | Action |
|---|---|---|
| `trg_sales_after_insert` | AFTER INSERT on `sales` | Sets the car to `sold` and writes an audit entry with the acting user |
| `trg_cars_price_audit` | AFTER UPDATE on `cars` | Records old/new price and status with the acting user's name and IP |
| `trg_inquiries_after_insert` | AFTER INSERT on `inquiries` | Writes an audit entry for every inquiry (visitor) |

```sql
CREATE TRIGGER trg_sales_after_insert
AFTER INSERT ON sales
FOR EACH ROW
BEGIN
    UPDATE cars SET status = 'sold', updated_at = NOW() WHERE id = NEW.car_id;

    INSERT INTO audit_logs (user_id, user_name, action, table_name, record_id, description,
                            new_values, ip_address, user_agent, created_at)
    VALUES (@audit_user_id, @audit_user_name, 'SALE', 'sales', NEW.id,
            CONCAT('Sale ', NEW.invoice_no),
            JSON_OBJECT('invoice_no', NEW.invoice_no, 'total_amount', NEW.total_amount),
            @audit_ip, @audit_user_agent, NOW());
END;
```

### 4.4 Functions

| Function | Returns |
|---|---|
| `fn_car_age(year)` | Age of the car in years |
| `fn_profit_margin(price, cost)` | Profit margin percentage |

> The complete DDL is available in `database/nahya_luxury_motors.sql` and in the migration
> `2025_01_01_001300_create_advanced_sql_objects.php`.

---

## 5. UML Models

### 5.1 Use Case Diagram

![Use Case](images/use-case.svg)

### 5.2 Class Diagram

![Class Diagram](images/class.svg)

### 5.3 Sequence — Administrator Login

![Login Sequence](images/sequence-login.svg)

### 5.4 Sequence — Record a Sale

![Sale Sequence](images/sequence-sale.svg)

### 5.5 Activity — Car Listing Lifecycle

![Activity Diagram](images/activity-lifecycle.svg)

---

## 6. REST API Design

### 6.1 Conventions

| Aspect | Decision |
|---|---|
| Base path | `/api/v1` |
| Authentication | `Authorization: Bearer <token>` (Sanctum) |
| Pagination | `?page=`, `?per_page=` (default 15, cars 12) |
| Errors | `422` validation, `401` unauthenticated, `403` forbidden, `404` missing, `409` conflict |
| Envelope | `success`, `message`, `data` |

### 6.2 Endpoints

| Method | Endpoint | Access | Description |
|---|---|---|---|
| POST | `/auth/login` | Public | Obtain a bearer token |
| GET | `/auth/me` | Admin | Current administrator |
| POST | `/auth/logout` | Admin | Revoke the current token |
| GET | `/cars` | Public | List available cars with filters |
| GET | `/cars/{id}` | Public | Car details |
| POST | `/cars` | Admin | Create a car |
| PUT | `/cars/{id}` | Admin | Update a car |
| DELETE | `/cars/{id}` | Admin | Soft-delete a car |
| POST | `/cars/{id}/images` | Admin | Upload images |
| DELETE | `/cars/{id}/images/{image}` | Admin | Delete an image |
| GET | `/brands` | Public | Brands with models and car counts |
| POST | `/brands` | Admin | Create a brand |
| GET | `/customers` | Admin | List customers |
| POST | `/customers` | Admin | Create a customer |
| GET | `/customers/{id}` | Admin | Customer with purchase history |
| PUT | `/customers/{id}` | Admin | Update a customer |
| DELETE | `/customers/{id}` | Admin | Delete a customer |
| GET | `/sales` | Admin | List sales |
| GET | `/sales/{id}` | Admin | Sale with payments |
| POST | `/sales` | Admin | Record a sale through `sp_create_sale` |
| PATCH | `/inquiries/{id}/status` | Admin | Update inquiry status |
| POST | `/inquiries` | Public | Submit an inquiry |
| PATCH | `/inquiries/{id}/status` | Admin | Update inquiry status |
| GET | `/reports/dashboard` | Admin | KPI summary |
| GET | `/reports/inventory` | Admin | `v_inventory_value` |
| GET | `/reports/sales` | Admin | `v_sales_summary` (paginated) |
| GET | `/reports/monthly` | Admin | `v_monthly_sales` |
| GET | `/reports/monthly-procedure` | Admin | `sp_monthly_report` |
| GET | `/reports/brand-stock/{brandId}` | Admin | `sp_brand_stock` |
| GET | `/reports/customer-purchases` | Admin | `v_customer_purchases` |
| GET | `/audit-logs` | Admin | Latest trigger-generated entries |

### 6.3 Example — Create a Sale

```http
POST /api/v1/sales
Authorization: Bearer 1|zCIwVAWckc...
Content-Type: application/json

{
  "car_id": 2,
  "national_id": "034567891",
  "sale_price": 490000,
  "discount": 10000,
  "payments": [
    { "method": "bank_transfer", "amount": 300000, "reference": "TRX-8821" },
    { "method": "check", "amount": 180000, "reference": "CHQ-4410" }
  ]
}
```

```json
{
  "success": true,
  "message": "Sale completed successfully",
  "data": {
    "id": 5,
    "invoice_no": "INV-20261130-00005",
    "car": "BMW 740i M Sport",
    "customer": "Faisal Al-Harbi",
    "total_amount": 480000,
    "payment_status": "paid"
  }
}
```

---

## 7. Security Design

| Control | Implementation |
|---|---|
| Password storage | `bcrypt` via the `hashed` cast |
| Session security | Session regeneration on login, CSRF token on every form |
| API security | Sanctum personal access tokens, `auth:sanctum` + `admin` middleware (administrator or staff) |
| Authorisation | `EnsureAdmin` (API, administrator or staff), `EnsureAdminWeb` (panel, administrator or staff) and `EnsureSuperAdmin` (settings and accounts, administrator only) verify role and active flag |
| Account management | Unique email, minimum 8-character password, role limited to administrator or staff, no change to your own role, self-deletion/suspension guard, at least one active administrator always kept, current-password check when changing a password |
| Input validation | Form requests / `$request->validate()` on every write endpoint |
| Mass assignment | Explicit `$fillable` arrays |
| SQL injection | PDO prepared statements; stored procedures use bound parameters |
| File uploads | `image` rule, JPEG/PNG/WebP, 5 MB per file, at most 10 photos per car, stored outside the public root and served through a symbolic link |
| Audit trail | Triggers record price changes, sales and inquiries |

---

## 8. User Interface Design

| Principle | Implementation |
|---|---|
| Language | Arabic (default, RTL), English (LTR), Hebrew (RTL); switcher in the header and sidebar |
| Theme | White and charcoal showroom palette with gold accents (`#cfa717`), squircle-cornered cards and controls (`border-radius` plus `corner-shape: squircle`), navy gradient hero and navy footer; a moon/sun switch toggles a full dark palette stored in `localStorage` |
| Layout | Sticky white (or dark) header, navy gradient hero with a glass stats panel, a brand wall above the catalogue, responsive card grid |
| Components | Cards, badges, panels, data tables, tabs, pagination, searchable comboboxes for brand and model |
| Branding | Supplied emblem and full lockup used in the public header, footer, admin sidebar, sign-in card and favicon |
| Accessibility | Semantic headings, labels for every input, visible focus ring |
| Responsiveness | Breakpoints at 980 px, 720 px and 620 px |
| Dependencies | None at runtime — one local stylesheet, no CDN required |
| Direction | CSS uses logical properties (`text-align: start`) and direction-scoped rules, so the same markup serves RTL and LTR |

The car listing follows the reference showroom layout: a 4:3 photograph with an in-card gallery (previous/next arrows, dots and up to six photographs), a gold year pill and a white mileage pill, a gold showroom line, a centred two-line title, icon specifications, a gold "starting from" price and a full-width outlined details button. Status and featured badges appear only when relevant, so available listings stay clean. Above the catalogue, a brand wall lists the marques with the most available cars and links each one to its filtered inventory.

Every rectangular surface shares one squircle scale: cards and panels use a 24 px radius, inputs and buttons 14 px, chips and navigation items 10 px, and the sign-in card 30 px. `corner-shape: squircle` adds continuous superellipse curvature in browsers that support it, while the `border-radius` values remain the rounded fallback everywhere else.

The admin car form replaces the long native brand/model selects with accessible comboboxes. The
brand field filters all 127 manufacturers by English or Hebrew name; selecting a brand loads its
models, which are filtered in the same way. Arrow keys, Enter and Escape are supported, the list
shows a translated empty state, and the chosen ids are posted through hidden inputs so validation
and the controller stay unchanged.
