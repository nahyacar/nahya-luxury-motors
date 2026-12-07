# Final Project Report

## Nahya Luxury Motors — Car Showroom Management System

**Software Engineering Course Project**

**Date:** 5 December 2026

---

## Abstract

Nahya Luxury Motors is a web-based management system for a luxury car showroom in Tel Aviv, Israel. The project delivers three integrated artefacts: a REST API built with Laravel 12, a relational database hosted on MariaDB/MySQL with advanced objects (views, stored procedures, functions and triggers), and a responsive trilingual interface — Arabic, English and Hebrew — for the public catalogue and the administrator dashboard. The system supports publishing cars, browsing and filtering the catalogue, receiving inquiries, managing customers by Israeli national ID, reviewing each customer's deals and per-deal payment breakdown, recording sales with split payment methods through a stored procedure, and producing analytical reports. Cars are priced in Israeli new shekels, and each listing carries official performance figures. A documented automated test suite plus manual test cases verifies the system. All requirements in the SRS are implemented and traceable to test evidence.

---

## 1. Introduction

### 1.1 Background

Luxury car showrooms handle high-value inventory where accurate tracking of price, availability and ownership is critical. Many small showrooms still rely on spreadsheets and phone calls, which causes duplicated listings, lost leads and unreliable sales figures.

### 1.2 Problem Statement

The showroom needs a single system that:

- publishes available cars to customers;
- captures customer interest without requiring customer accounts;
- guarantees that a car can only be sold once;
- gives the owner immediate visibility of revenue and stock value.

### 1.3 Objectives

1. Implement a relational database normalised to 3NF with at least 10 entities.
2. Implement advanced SQL objects: 5 views, 3 stored procedures, 3 triggers and 2 functions.
3. Expose every operation through a documented REST API secured by tokens.
4. Provide a trilingual interface — Arabic (default), English and Hebrew — with automatic RTL/LTR direction for visitors and the administrator.
5. Localise the showroom to Israel: shekel pricing, Tel Aviv contact details and Israeli customer records.
6. Validate the implementation with automated and manual testing.

### 1.4 Scope

Included: catalogue, car management, customers, sales, inquiries, reports, API and documentation.

Excluded (future work): online payments, multi-branch support, auctions, e-mail/SMS notifications, mobile application.

---

## 2. Methodology

An **incremental SDLC** was followed:

| Phase | Activities | Artefacts |
|---|---|---|
| Requirements | Elicitation, scope definition, IEEE 830 SRS | `docs/01-requirements/SRS.md` |
| Analysis | Use cases, class model, behaviour models | `docs/02-design/Design.md` |
| Design | ERD, three-tier architecture, API contract, UI design | Design document, OpenAPI |
| Implementation | Database, models, API, web UI | `app/`, `database/`, `routes/` |
| Testing | Automated feature tests, manual scenarios, SQL verification | `tests/`, Test Plan |
| Delivery | Report, presentation, SQL dump, Postman collection | `docs/` |

**Tools:** Laravel 12, MariaDB 11.4, Composer, PHPUnit, PlantUML (rendered via Kroki), Swagger UI, Postman, Git-friendly Markdown documentation.

---

## 3. Requirements Summary

The system has **53 functional requirements** grouped into ten areas: public catalogue, customer interaction, authentication, inventory, sales, customers, reporting, localisation, catalogue data and showroom settings/accounts. Twelve non-functional requirements cover performance, security, usability, reliability, maintainability, documentation and localisation.

Key business rules:

- A car appears publicly only while its status is `available`.
- A sale always creates an invoice, one or more payments and an audit entry.
- A car becomes `sold` automatically and cannot be sold twice.
- A customer is identified by a unique 9-digit Israeli national ID.
- A sale may use several payment methods and may be paid partially.

The complete list is in the SRS.

---

## 4. System Design

### 4.1 Architecture

![Component Diagram](../02-design/images/component.svg)

The presentation tier is a server-rendered Blade interface; the application tier contains controllers, services, models and middleware; the data tier holds tables plus views, procedures and triggers. API clients (Postman, Swagger UI) consume the same application tier through `/api/v1`.

### 4.2 Database

![ERD](../02-design/images/erd.svg)

The schema contains **11 tables** connected by foreign keys, with indexes on the columns used by filters, reports and the activity log.

### 4.3 Behaviour

![Sale Sequence](../02-design/images/sequence-sale.svg)

The sale sequence demonstrates the cooperation between the controller, the service, the stored procedure and the trigger: the procedure validates availability, writes the invoice and every payment row and computes the payment status, while the trigger enforces the car status and the audit trail.

---

## 5. Implementation

### 5.1 Project Structure

```
car trade/
├── app/
│   ├── Http/Controllers/          Web + Api controllers
│   ├── Http/Middleware/           EnsureAdmin, EnsureAdminWeb
│   ├── Http/Resources/            JSON resources
│   ├── Models/                    Eloquent models
│   └── Services/                  SaleService + ActivityLogger
├── database/
│   ├── migrations/                Schema + advanced SQL objects
│   ├── seeders/                   Brands, cars, customers, sales
│   └── nahya_luxury_motors.sql    Full dump with routines and triggers
├── docs/                          SRS, design, testing, report, API, slides
├── public/css/app.css             RTL design system
├── resources/views/               Blade templates
├── routes/web.php, api.php        Route definitions
└── tests/Feature/                 Automated feature tests
```

### 5.2 Modules

| Module | Implementation highlights |
|---|---|
| Catalogue | Eloquent query scopes, eager loading of brand/model/image, pagination with query-string preservation |
| Car details | Gallery, specification grid, similar cars and an inquiry form |
| Authentication | Session guard for the UI, Sanctum tokens for the API, role and active-flag checks, last-login tracking |
| Account management | Multiple administrator and staff accounts with create/edit/suspend/delete, usernames, role assignment, self and last-admin guards, personal profile and password page; sign-in accepts an email address or username, and staff are denied showroom settings and account management |
| Inventory | Full CRUD, searchable brand/model pickers, previous-owner count, multiple image upload, soft deletes, automatic stock numbers, featured flag |
| Sales | `SaleService` calls `sp_create_sale` with a JSON payment list; split methods and partial payment are supported; duplicate-sale protection is enforced twice (procedure and trigger) |
| Customers | Search by name, phone or national ID, purchase counts and totals through `withCount` / `withSum`, and quick-add from the sale page |
| Inquiries | Inquiry inbox with inline status updates |
| Activity log | Admin-only structured audit page with summary cards, filters, the acting user's name snapshot and readable old → new values, hiding sensitive fields |
| Reports | Five views, three procedures, audit log and KPI dashboard |
| Settings | Showroom phone, city (selected from a fixed Israeli city list), separate street address, email and weekly opening hours stored in `settings`, validated in the admin panel; the footer combines street and city while the home page and car cards show the selected city. The same page replaces the four site logos (dark and light lockups, square mark, favicon) with upload previews and a reset to the bundled artwork |

### 5.3 Seed Data

The seeder creates a realistic Israeli showroom: 12 showroom cars from 12 luxury brands (Mercedes-Benz, BMW, Audi, Porsche, Land Rover, Lexus, Bentley, Rolls-Royce, Ferrari, Lamborghini, Tesla, GMC), priced in shekels with official performance figures (power, torque and drive type), **two photographs per car** (24 images in total), 6 Israeli customers with valid unique national IDs and local phone numbers, 4 completed sales spread over four months and 2 inquiries. Every car carries a performance specification matching the manufacturer.

The brand and model picker is backed by a captured snapshot of the **Yad2 Israel** catalogue: **127 manufacturers and 1,118 unique models** (1,119 catalogue entries), imported by `php artisan catalog:import-yad2` and seeded through `Yad2CatalogSeeder`. Each record stores the English name in `name` and the original Hebrew name in `name_he`; a `display_name` accessor serves the Hebrew name in the Hebrew interface and the English name elsewhere. The import is idempotent and never deletes or reassigns existing cars — it only upserts the catalogue rows, so the showroom inventory survives a re-import.

The car form accepts **up to ten photographs per car**, with a live preview before saving and a gallery manager that can set the primary photo, reorder the gallery and delete individual images. The public detail page renders the same gallery with a large main photo, thumbnails, previous/next arrows, a localized photo counter and RTL-aware keyboard navigation, entirely in local CSS and JavaScript.

Two inventory fields were added for this iteration. The brand and model drop-downs became **searchable comboboxes**: typing filters the 127 brands by English or Hebrew name, choosing a brand loads its models, and the same search applies to the model list, with keyboard navigation and translated empty states. The form also records the **number of previous owners** (0 for a new car), which appears in the public specification grid and in the API as `previous_owners`.

### 5.4 Interface

The public site uses a white showroom theme with gold accents (`#cfa717`): a sticky white header carrying the full Nahya lockup, a navy gradient hero with a glass stats panel, a compact brand wall linking the most popular marques to their filtered inventory, 4:3 car cards with an in-card photo gallery, year and mileage pills, a showroom line, a gold starting price and an outlined details button, plus detailed specification pages. A moon/sun switch in the header, sign-in card and admin sidebar applies a complete dark palette and remembers the choice in `localStorage`. The supplied full lockup is also used in the footer, admin sidebar and favicon. The admin area uses a fixed charcoal sidebar, KPI cards, data tables and inline forms. The stylesheet is local, so the interface works without an internet connection. Prices are shown in shekels (`₪`), and the header switcher changes the language without reloading any external asset.

### 5.5 Localisation

All interface strings live in `lang/ar/ui.php`, `lang/en/ui.php` and `lang/he/ui.php`, grouped by screen (`home`, `car`, `admin`, `flash`, …). The `SetLocale` middleware resolves the language from the session, a `?locale=` parameter or the API `Accept-Language` header, then sets `dir` to `rtl` for Arabic and Hebrew and `ltr` for English. The CSS relies on logical properties (`text-align: start`) and direction-scoped rules, so a single template serves all three languages. Prices are formatted with the ILS symbol, phone numbers are normalised to the local form starting with `0` and displayed with dashes (`052-123-4567`), and national IDs are validated with the Israeli check-digit algorithm.

---

## 6. Database Implementation

### 6.1 Views

| View | Rows used by | Purpose |
|---|---|---|
| `v_available_cars` | API / UI catalogue | Pre-joined available cars |
| `v_inventory_value` | Dashboard, reports | Stock value per brand |
| `v_sales_summary` | Dashboard, API | Denormalised invoice view |
| `v_monthly_sales` | Dashboard, reports | Monthly KPIs |
| `v_customer_purchases` | Reports | Customer ranking |

### 6.2 Stored Procedures

`sp_create_sale` encapsulates the whole sales transaction: availability check with `FOR UPDATE`, invoice generation, sale insertion, one payment row per JSON payment method, paid/partial/pending status computation and car status update. `sp_monthly_report` and `sp_brand_stock` return ready-to-display aggregates.

### 6.3 Triggers

| Trigger | Guarantee |
|---|---|
| `trg_sales_after_insert` | A sold car can never remain `available`; every sale is audited with the acting user |
| `trg_cars_price_audit` | Every price or status change is traceable to the acting user |
| `trg_inquiries_after_insert` | Every inquiry is audited as a visitor entry |

### 6.4 Functions

`fn_car_age` and `fn_profit_margin` keep small calculations inside the database and are reused by views.

---

## 7. API Implementation

The API follows REST conventions under `/api/v1`, returns a consistent envelope, and separates public endpoints (catalogue and inquiries) from protected endpoints (inventory, customers, sales, reports).

- Authentication: `POST /api/v1/auth/login` returns a Sanctum token.
- Authorisation: `auth:sanctum` plus the `admin` middleware on every protected route.
- Validation: identical rules to the web layer, with JSON error messages.
- Localisation: `Accept-Language: ar|en|he` or `?locale=`; phone numbers use the local dashed format and national IDs are validated with the Israeli check-digit algorithm.
- Payments: a sale accepts a `payments` array with `method`, `amount` and `reference`; the API exposes each payment row.
- Prices: numeric `price` plus `formatted_price` (`₪950,000`) and `currency` (`ILS`).
- Documentation: OpenAPI 3.0 (`docs/api/openapi.yaml`), Swagger UI (`docs/api/index.html`) and a Postman collection (`docs/postman/`).

Example:

```bash
curl -X POST http://127.0.0.1:8100/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@nahya.com","password":"Admin@12345"}'
```

---

## 8. Testing

| Level | Result |
|---|---|
| Automated feature tests | 78 passed, 344 assertions |
| Manual test cases | 55 passed |
| SQL object verification | 9 objects verified |
| Traceability | Every functional requirement mapped to at least one test |

The evidence is recorded in `docs/03-testing/TestPlan.md`.

---

## 9. Challenges and Solutions

| Challenge | Solution |
|---|---|
| Preventing double sales across layers | Availability check inside the procedure plus an `AFTER INSERT` trigger |
| Validating customer identity with local rules | Israeli national-ID check-digit rule plus a unique index; phone normalisation to the local dashed format |
| Keeping a trilingual RTL/LTR design dependency-free | One hand-written CSS design system using logical properties and `html[dir]` rules, with translation keys in `lang/{ar,en,he}` |
| Making the audit trail readable without exposing secrets | Structured old → new JSON, translated field labels and sensitive-key filtering |
| Reporting queries becoming slow and duplicated | Centralised in views and procedures |
| Demonstrating the API without a SPA | Documented REST API + Postman collection + Swagger UI alongside the Blade UI |

---

## 10. Future Work

1. Granular per-module permissions beyond the shared Administrator and Staff roles.
2. Online payment gateway and financing calculator.
3. E-mail and SMS notifications for inquiries and sales.
4. Object storage for images and CDN delivery.
5. Mobile application consuming the same API.
6. Advanced analytics: profit per car, sales funnel, seasonality.
7. Multi-branch support with per-branch inventory.

---

## 11. Conclusion

The project delivers a complete, tested and documented showroom management system. It satisfies the course requirements for a relational database with advanced SQL objects, a REST API and a working user interface. The design separates concerns cleanly, business invariants are enforced inside the database itself, and every requirement is traceable to a test. The system is ready for demonstration and is structured so that future features can be added without redesign.

---

## References

1. IEEE Std 830-1998 — Software Requirements Specifications.
2. Laravel 12 Documentation. <https://laravel.com/docs>
3. MariaDB Documentation. <https://mariadb.com/kb/en/documentation/>
4. OpenAPI Specification 3.0.3. <https://spec.openapis.org/oas/v3.0.3>
5. PHPUnit Documentation. <https://docs.phpunit.de>

---

## Appendix A — Credentials

| Role | Email | Password |
|---|---|---|
| Administrator | `admin@nahya.com` | `Admin@12345` |
| Staff | `staff@nahya.com` | `Staff@12345` |

## Appendix B — How to Run

```bash
# 1. Start the database (MariaDB on port 3307)
# 2. Install dependencies
composer install

# 3. Configure .env (DB_PORT=3307, DB_DATABASE=nahya_luxury_motors)

# 4. Create the schema and demo data
php artisan migrate --seed
php artisan storage:link

# 5. Start the application
php artisan serve --port=8100
```

Open http://127.0.0.1:8100 for the showroom and http://127.0.0.1:8100/login for the dashboard.

## Appendix C — Documentation Index

| Document | Path |
|---|---|
| SRS | `docs/01-requirements/SRS.md` |
| Design (UML, ERD, SQL objects, API) | `docs/02-design/Design.md` |
| Test plan | `docs/03-testing/TestPlan.md` |
| Image attribution (licensing record) | `docs/05-credits/IMAGE_CREDITS.md` |
| API contract | `docs/api/openapi.yaml` |
| Postman collection | `docs/postman/Nahya_Luxury_Motors.postman_collection.json` |
| Presentation | `docs/05-presentation/Presentation.html` |
| SQL dump | `database/nahya_luxury_motors.sql` |

