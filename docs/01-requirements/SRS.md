# Software Requirements Specification (SRS)

## Nahya Luxury Motors — Car Showroom Management System

| | |
|---|---|
| **Project** | Nahya Luxury Motors |
| **Document** | Software Requirements Specification |
| **Version** | 1.2 |
| **Prepared by** | Software Engineering Project Team |
| **Date** | 1 December 2026 |
| **Standard** | IEEE 830 (adapted) |

---

## 1. Introduction

### 1.1 Purpose

This document specifies the functional and non-functional requirements of **Nahya Luxury Motors**, a web-based car showroom management system with a REST API and a MySQL relational database. It is the reference for design, implementation, testing and acceptance of the system.

### 1.2 Scope

The system supports the daily operations of a luxury car showroom:

- Publishing cars for sale in a public catalogue.
- Letting visitors browse, filter and inspect car details.
- Receiving customer inquiries.
- Allowing administrators and staff to manage the inventory, customers and sales; users are created from the admin panel with an Administrator or Staff role.
- Producing sales and inventory reports.
- Exposing all data operations through a documented REST API.

The system **does not** process online payments, manage auctions, or support multiple showroom branches. These are recorded in the "Future Work" section of the final report.

### 1.3 Definitions

| Term | Meaning |
|---|---|
| **Showroom** | The car dealership that owns the inventory (Nahya Luxury Motors). |
| **Administrator** | The highest authenticated role; one or more administrator accounts manage every business operation, showroom settings and other accounts. |
| **Staff** | An authenticated role limited to daily operations: inventory, sales, customers, inquiries and reports. Staff cannot open showroom settings, the activity log or manage accounts. |
| **Public Visitor** | An unauthenticated user who browses the catalogue. |
| **Car listing** | A vehicle offered for sale, identified by a unique stock number. |
| **Stock number** | Human-readable identifier of a car, e.g. `NLM-0001`. |
| **Sale** | A completed transaction linking one car, one customer and one invoice. |
| **View / Procedure / Trigger** | Advanced database objects implemented in MySQL. |

### 1.4 References

- IEEE Std 830-1998, *Recommended Practice for Software Requirements Specifications*.
- Laravel 12 documentation — <https://laravel.com/docs>.
- MySQL 8 / MariaDB 11 reference manual — <https://mariadb.com/kb/en/documentation/>.
- OpenAPI Specification 3.0.3 — <https://spec.openapis.org/oas/v3.0.3>.

---

## 2. Overall Description

### 2.1 Product Perspective

Nahya Luxury Motors is a boutique luxury-car showroom based in Tel Aviv, Israel. The system replaces spreadsheet-based inventory tracking and supports the showroom in three languages: Arabic, English and Hebrew. It is a three-tier application:

1. **Presentation tier** — a responsive trilingual Blade interface (Arabic, English and Hebrew) plus a documented REST API consumed by tools such as Postman or Swagger UI.
2. **Application tier** — Laravel 12 controllers, services, validation and Eloquent models.
3. **Data tier** — a MySQL/MariaDB database containing 11 tables, 5 views, 3 stored procedures, 3 triggers and 2 functions.

### 2.2 Product Functions

| # | Function | Actor |
|---|---|---|
| 1 | Browse and search the public car catalogue | Public Visitor |
| 2 | View full car details | Public Visitor |
| 3 | Submit an inquiry about a car | Public Visitor |
| 4 | Authenticate as administrator or staff | Administrator, Staff |
| 6 | Create, update, delete and feature cars | Administrator, Staff |
| 7 | Upload car images | Administrator, Staff |
| 8 | Register customers | Administrator, Staff |
| 9 | Record a sale (invoice + payment) | Administrator, Staff |
| 10 | Follow up on inquiries | Administrator, Staff |
| 11 | View inventory, sales and customer reports | Administrator, Staff |
| 12 | Edit showroom settings and manage accounts | Administrator |

### 2.3 User Classes and Characteristics

| User class | Technical skill | Frequency | Privileges |
|---|---|---|---|
| Public Visitor | Low | Occasional | Read-only access to available cars and submit inquiries |
| Staff | Medium | Daily | Full operational access to inventory, sales, customers, inquiries and reports; no showroom settings, activity log or account management |
| Administrator | Medium | Daily | Full access to the admin dashboard, showroom settings, account management and the protected API endpoints |

### 2.4 Operating Environment

- **Server:** Windows 10/11, PHP ≥ 8.2, MariaDB 11.4 / MySQL 8, Laravel 12.
- **Client:** Any modern browser (Chrome, Edge, Firefox, Safari); Postman or Swagger UI for the API.
- **Network:** HTTP on port `8100` for development; the API is stateless and token-based.

### 2.5 Design and Implementation Constraints

- The database must be relational and normalised to the third normal form (3NF).
- Advanced SQL objects (views, stored procedures, triggers) are mandatory for the course.
- Two authenticated roles are required: Administrator (all operations) and Staff (daily operations without showroom settings or account management); public users must not authenticate.
- All monetary values are stored as `DECIMAL(12,2)` and presented in Israeli new shekels (ILS), formatted as `₪950,000`.
- The interface shall be available in Arabic (default), English and Hebrew. Arabic and Hebrew are right-to-left; English is left-to-right.
- Customer national IDs shall be validated with the Israeli check-digit algorithm and stored uniquely.

### 2.6 Assumptions and Dependencies

- The showroom owns a single branch in Tel Aviv and one or more administrator and staff accounts.
- Car images are supplied by the administrator; seeded data uses freely licensed photographs from Wikimedia Commons (see `docs/05-credits/IMAGE_CREDITS.md`).
- The server has write access to `storage/app/public`.
- Prices are quoted in Israeli new shekels and include tax.

### 2.7 Localisation

| Item | Value |
|---|---|
| Country | Israel |
| Default language | Arabic (`ar`), right-to-left |
| Additional languages | English (`en`, LTR), Hebrew (`he`, RTL) |
| Currency | Israeli new shekel (ILS), symbol `₪` |
| Showroom address | 42 Rothschild Blvd, Tel Aviv-Yafo |
| Telephone | 03-555-0180 |
| Time zone | Asia/Jerusalem |

The active language is selected with the header switcher, stored in the session, and can also be forced per request with `?locale=ar|en|he`. API clients may send `Accept-Language`. Phone numbers are stored and displayed locally with dashes (for example `052-123-4567`).

---

## 3. Functional Requirements

Priority: **M** = mandatory, **S** = should have, **C** = could have.

### 3.1 Public Catalogue

| ID | Requirement | Priority |
|---|---|---|
| FR-01 | The system shall display all cars whose status is `available` on the home page. | M |
| FR-02 | The system shall allow filtering by brand, body type, maximum price and sorting by price, year or mileage. | M |
| FR-03 | The system shall allow free-text search by title, stock number or brand. | M |
| FR-04 | The system shall paginate results with 9 cars per page in the UI and 12 in the API. | M |
| FR-05 | The system shall display a detail page containing specifications, images, price and status. | M |
| FR-06 | The system shall show up to three similar cars from the same brand. | S |
| FR-07 | Sold and reserved cars shall not appear in the public catalogue. | M |

### 3.2 Customer Interaction

| ID | Requirement | Priority |
|---|---|---|
| FR-08 | A visitor shall submit an inquiry (name, phone, email, message, optional car). | M |
| FR-09 | A visitor inquiry shall capture name, phone, email and message; phone numbers shall be validated as Israeli numbers. | M |
| FR-10 | Customer records shall be searchable by Israeli national ID. | M |
| FR-11 | The system shall validate national IDs with the Israeli check-digit algorithm and enforce uniqueness. | M |
| FR-12 | The system shall confirm submissions with a success message. | M |

### 3.3 Authentication and Authorisation

| ID | Requirement | Priority |
|---|---|---|
| FR-13 | The administrator shall log in with an email address or a username and a password. | M |
| FR-14 | The system shall hash passwords with bcrypt and never store plain text. | M |
| FR-15 | The system shall protect admin pages with a session guard and CSRF tokens. | M |
| FR-16 | The system shall issue a Sanctum bearer token for API clients. | M |
| FR-17 | The system shall reject API requests without a valid token with HTTP 401. | M |
| FR-18 | The system shall reject users whose `is_active` flag is false with HTTP 403. | M |

### 3.4 Inventory Management

| ID | Requirement | Priority |
|---|---|---|
| FR-19 | The administrator shall create a car with brand, model, year, price, mileage, previous owners, transmission, fuel, body type, colour, engine, horsepower, torque, drivetrain (4x4 or 4x2), seats, condition and status. | M |
| FR-20 | The system shall generate a unique stock number when none is provided. | M |
| FR-21 | The administrator shall upload up to ten images per car (JPEG/PNG/WebP, max 5 MB each), choose the primary image, reorder the gallery and delete individual images. | M |
| FR-22 | The administrator shall edit and soft-delete cars. | M |
| FR-23 | The system shall prevent deleting a car that has sales records (HTTP 409). | M |
| FR-24 | The administrator shall mark a car as `available`, `reserved` or `sold`. | M |
| FR-25 | The administrator shall mark a car as featured so it is ordered first. | S |
| FR-19a | The car form shall offer searchable brand and model pickers that filter the catalogue by English or Hebrew name and reload the model list for the chosen brand. | S |

### 3.5 Sales Management

| ID | Requirement | Priority |
|---|---|---|
| FR-26 | The administrator shall register a sale by selecting an available car, a customer, price, discount and payment method. | M |
| FR-27 | The system shall generate a unique invoice number of the form `INV-YYYYMMDD-#####`. | M |
| FR-28 | The system shall compute the total amount as `sale_price − discount` and reject negative totals. | M |
| FR-29 | The system shall mark the car as `sold` automatically after the sale. | M |
| FR-30 | The system shall create a payment record for every sale. | M |
| FR-31 | The system shall refuse to sell a car that is not `available`. | M |
| FR-32 | The system shall record an audit entry for every sale. | S |

### 3.6 Customers

| ID | Requirement | Priority |
|---|---|---|
| FR-33 | The administrator shall register and search customers. | M |
| FR-34 | The system shall show the number and total value of purchases per customer. | S |
| FR-35 | The system shall prevent deleting a customer with sales records. | M |

### 3.7 Reporting

| ID | Requirement | Priority |
|---|---|---|
| FR-36 | The system shall provide dashboard KPIs: inventory, revenue, customers and new inquiries. | M |
| FR-37 | The system shall provide inventory value grouped by brand. | M |
| FR-38 | The system shall provide monthly sales totals and averages. | M |
| FR-39 | The system shall provide a monthly report for a selected year and month. | M |
| FR-40 | The system shall rank customers by total spending. | S |
| FR-41 | The system shall expose the latest audit-log entries together with the name of the user who performed each operation. | S |

### 3.8 Localisation

| ID | Requirement | Priority |
|---|---|---|
| FR-42 | The system shall display the interface in Arabic, English or Hebrew, selected from a language switcher and remembered in the session. | M |
| FR-43 | The system shall set `dir="rtl"` for Arabic and Hebrew and `dir="ltr"` for English. | M |
| FR-44 | The system shall present all prices in Israeli new shekels with the `₪` symbol. | M |
| FR-45 | The system shall validate customer national IDs with the Israeli check-digit algorithm and enforce uniqueness. | M |
| FR-46 | The system shall store phone numbers in local Israeli format starting with `0` and display them with dashes. | S |

### 3.9 Catalogue Data

| ID | Requirement | Priority |
|---|---|---|
| FR-47 | The system shall provide the complete Yad2 Israel brand and model catalogue (127 brands, 1,118 unique models), storing English names in `name` and Hebrew names in `name_he`, and display the Hebrew names automatically in the Hebrew interface. | M |

### 3.10 Showroom Settings and Accounts

| ID | Requirement | Priority |
|---|---|---|
| FR-48 | The administrator shall edit the showroom's weekly opening hours (opening and closing time per day, or closed) from the admin panel, and the public footer shall display the saved hours in the active language. | M |
| FR-49 | The administrator shall edit the showroom phone number, city (chosen from a fixed list of Israeli cities) and the rest of the address separately, plus the email; the public footer shall show the street address and city combined, while the home page and car cards shall show only the selected city. | M |
| FR-50 | The administrator shall create, edit, suspend, reactivate and delete additional accounts from the admin panel, choosing the Administrator or Staff role, with a unique email, an optional unique username (generated from the email when left empty) and a password of at least eight characters. The system shall prevent an administrator from suspending, deleting or changing the role of their own account and shall keep at least one active administrator. | M |
| FR-51 | The authenticated user shall update their own name, email and phone number and change their password from a personal account page by supplying the current password. | M |
| FR-52 | A Staff account shall access inventory, images, sales, customers, inquiries and reports, but shall be denied the showroom settings, activity log and account-management pages and their navigation links. | M |
| FR-53 | The administrator shall replace the site's four logos (dark-background lockup, light-background lockup, square mark and browser favicon) from the showroom settings page, preview the current asset, upload a PNG, JPG or WebP file, or restore the bundled default; the public site, login page and admin panel shall use the selected logos immediately. | M |

---

## 4. Non-Functional Requirements

| ID | Category | Requirement |
|---|---|---|
| NFR-01 | Performance | Any catalogue page shall respond in under 1 second for 1,000 cars on a local machine. |
| NFR-02 | Performance | Indexes shall exist on `cars(status, price)`, `cars(brand_id, status)`, `cars(year)`, `sales(sale_date)` and `customers(phone)`. |
| NFR-03 | Security | Passwords hashed with bcrypt; CSRF protection on all web forms; Sanctum tokens for API. |
| NFR-04 | Security | All inputs validated server-side; mass-assignment restricted through `$fillable`. |
| NFR-05 | Security | SQL injection prevented by PDO prepared statements and parameter binding. |
| NFR-06 | Usability | Trilingual interface (Arabic, English, Hebrew) with automatic RTL/LTR direction, responsive from 360 px to 1920 px. |
| NFR-07 | Reliability | Database integrity enforced by foreign keys, enums and triggers. |
| NFR-08 | Maintainability | MVC + service layer, PSR-12 formatting, typed models and resource classes. |
| NFR-09 | Portability | Runs on MariaDB 11.4 or MySQL 8 without code changes. |
| NFR-10 | Testability | Automated feature tests cover the critical API flows. |
| NFR-11 | Documentation | The API is described with OpenAPI 3.0 and a Postman collection. |
| NFR-12 | Localisation | Every user-facing string is translatable through `lang/{ar,en,he}/ui.php`; prices use the ILS symbol and Israeli formatting. |

---

## 5. Use Cases

### UC-01 — Browse Catalogue

**Actor:** Public Visitor
**Precondition:** None.
**Main flow:**
1. The visitor opens the home page.
2. The system retrieves all cars with status `available`.
3. The system displays the first page of results with image, title, year, mileage and price.
4. The visitor optionally applies filters or sorting.
5. The system refreshes the result set.
**Alternate flow:** No results → the system displays an empty-state message.

### UC-02 — View Car Details

**Actor:** Public Visitor
**Main flow:**
1. The visitor selects a car.
2. The system loads brand, model, images and specifications.
3. The system displays price, status and similar cars.
4. If the car is available, the inquiry form is shown.

### UC-03 — Look Up a Customer by National ID

**Actor:** Administrator, Staff
**Main flow:**
1. The operator enters the customer's 9-digit Israeli national ID on the sale page.
2. The system validates the check digit and looks up the customer.
3. If found, the customer's name and phone are loaded into the sale.
4. If not found, the operator can quick-add a customer with name and phone.
**Alternate flow:** The national ID fails validation → an inline error is shown and the form is not submitted.

### UC-04 — Submit an Inquiry

**Actor:** Public Visitor
**Main flow:**
1. The visitor writes a message.
2. The system stores the inquiry with status `new`.
3. An `AFTER INSERT` trigger writes an audit entry.
4. The system confirms submission.

### UC-05 — Administrator Login

**Actor:** Administrator
**Main flow:**
1. The administrator submits email and password.
2. The system verifies the credentials with `Hash::check`.
3. The system verifies `role = admin` and `is_active = true`.
4. The session is regenerated and the dashboard is displayed.
**Alternate flow:** Invalid credentials → HTTP 422 with a validation message.

### UC-06 — Manage Cars

**Actor:** Administrator
**Main flow:**
1. The administrator opens *Manage Cars*.
2. The system lists cars with filters and pagination.
3. The administrator creates or edits a car and uploads images.
4. The system validates, stores and redirects with a success message.
5. When the price changes, a trigger records old and new values in `audit_logs`.

### UC-07 — Record a Sale

**Actor:** Administrator
**Precondition:** The car is `available` and a customer exists.
**Main flow:**
1. The administrator selects car, customer, price, discount and payment method.
2. The system calls `sp_create_sale`.
3. The procedure verifies availability, creates the invoice, creates the payment and marks the car sold.
4. The trigger `trg_sales_after_insert` writes an audit entry.
5. The system redirects to the sales list with the invoice number.
**Alternate flow:** The car is not available → the procedure raises an error; the system shows a message.

### UC-08 — View Reports

**Actor:** Administrator
**Main flow:**
1. The administrator opens *Reports*.
2. The system queries the views `v_inventory_value`, `v_monthly_sales` and `v_customer_purchases`.
3. The administrator selects a year and month; the system executes `sp_monthly_report`.
4. The system displays the results and the latest audit entries.

---

## 6. External Interface Requirements

### 6.1 User Interfaces

| Page | Route | Description |
|---|---|---|
| Home / catalogue | `/` | Hero, filters, car grid, pagination |
| Car details | `/cars/{id}` | Gallery, specifications and inquiry form |
| Login | `/login` | Administrator or staff authentication |
| Dashboard | `/admin` | KPIs, recent sales, monthly sales, inventory by brand |
| Cars | `/admin/cars` | List, filters, create, edit, delete |
| Sales | `/admin/sales` | Invoice list and sale registration |
| Customers | `/admin/customers` | Customer directory and registration |
| Customer profile | `/admin/customers/{id}` | Contact details, deal history and per-deal payment breakdown; editing is restricted to administrators |
| Inquiries | `/admin/bookings` | Customer inquiries with status updates |
| Reports | `/admin/reports` | Views, stored-procedure report, audit log |
| Settings | `/admin/settings` | Showroom contact details, weekly opening hours and site logos (administrator only) |
| Users | `/admin/users` | Administrator and staff accounts (administrator only) |
| My account | `/admin/account` | Profile and password for any authenticated account |

### 6.2 API Interface

- Base URL: `http://127.0.0.1:8100/api/v1`
- Authentication: `Authorization: Bearer <token>` (Laravel Sanctum)
- Content type: `application/json`
- Success envelope: `{ "success": true, "message": "...", "data": ... }`
- Error envelope: `{ "success": false, "message": "...", "errors": ... }`
- Full contract: `docs/api/openapi.yaml` and Swagger UI at `docs/api/index.html`.

### 6.3 Database Interface

- Engine: InnoDB, charset `utf8mb4`, collation `utf8mb4_unicode_ci`.
- 11 tables, 5 views, 3 stored procedures, 3 triggers, 2 functions.
- Access exclusively through PDO prepared statements.

---

## 7. Acceptance Criteria

The system is accepted when:

1. A visitor can browse, filter and open any available car without logging in.
2. An inquiry is stored and visible to the administrator.
3. A customer can be looked up by national ID and quick-added when missing.
4. The administrator can log in and reach the dashboard.
5. The administrator can create a car with an image and see it in the public catalogue.
6. Recording a sale produces an invoice, supports multiple payment methods and changes the car status to `sold`.
7. Selling the same car twice is refused.
8. The reports page displays the stored-procedure result, the views and the audit log.
9. The activity page shows structured old → new values with user and IP information.
10. A staff account can complete daily operations but is denied showroom settings, activity log and account management.
11. All automated tests pass.
11. The OpenAPI document validates and the Postman collection runs end-to-end.
