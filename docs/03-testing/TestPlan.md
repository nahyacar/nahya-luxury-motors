# Test Plan and Test Cases

## Nahya Luxury Motors — Car Showroom Management System

**Version 1.3 — 5 December 2026**

---

## 1. Objectives

1. Verify that every functional requirement in the SRS is implemented and behaves as specified.
2. Verify the integrity rules enforced by the database (foreign keys, procedures, triggers).
3. Verify authentication and authorisation boundaries.
4. Provide evidence of testing for acceptance.

## 2. Scope

**In scope:** public catalogue, car details, inquiries, administrator login, inventory CRUD, image upload, customers, customer profiles with deal and payment history, national-ID lookup, sales with split payments, activity log, reports, REST API, SQL objects.

**Out of scope:** payment gateways, email delivery, load testing beyond a local machine, cross-browser pixel-perfect comparison.

## 3. Test Strategy

| Level | Technique | Tool |
|---|---|---|
| Unit / feature | Automated API tests with database refresh | PHPUnit 11 + Laravel TestCase |
| Integration | Stored procedures, views and triggers executed against MariaDB | Artisan / phpMyAdmin |
| System | Manual end-to-end scenarios through the web UI | Browser |
| API | Manual request collection | Postman / Swagger UI |
| Acceptance | Scenario walkthrough with the product owner (instructor) | Browser |

## 4. Test Environment

| Item | Value |
|---|---|
| Operating system | Windows 11 |
| PHP | 8.3.37 |
| Laravel | 12.74 |
| Database | MariaDB 11.4.8 (port 3307) |
| Test database | `nahya_luxury_motors_test` |
| Application URL | http://127.0.0.1:8100 |
| Browser | Microsoft Edge / Google Chrome |

## 5. Automated Test Results

Command: `php artisan test`

| # | Test | Requirement | Result |
|---|---|---|---|
| AT-01 | Public can browse available cars | FR-01, FR-07 | Pass |
| AT-02 | Public can view car details | FR-05 | Pass |
| AT-03 | Login returns a token | FR-13, FR-16 | Pass |
| AT-04 | Guests cannot manage cars | FR-17 | Pass |
| AT-05 | Admin can create a car | FR-19, FR-20 | Pass |
| AT-06 | Recording a sale marks the car as sold | FR-26, FR-29, FR-30, FR-32 | Pass |
| AT-07 | Car cannot be sold twice | FR-31 | Pass |
| AT-08 | Customer can be looked up and quick-added by national ID | FR-10, FR-11 | Pass |
| AT-09 | Inventory report is served from a view | FR-37 | Pass |
| AT-10 | Monthly report uses a stored procedure | FR-39 | Pass |
| AT-11 | Cars can be filtered by brand | FR-02 | Pass |
| AT-12 | Application home responds successfully | — | Pass |
| AT-13 | API returns shekels and formatted numbers | FR-44 | Pass |
| AT-14 | `?locale=` overrides `Accept-Language` | FR-46 | Pass |
| AT-15 | Default locale is Arabic and right-to-left | FR-42, FR-43 | Pass |
| AT-16 | English page is left-to-right | FR-42, FR-43 | Pass |
| AT-17 | Hebrew page is right-to-left | FR-42, FR-43 | Pass |
| AT-18 | Language switch stores the locale in the session | FR-42 | Pass |
| AT-19 | Unknown locale is rejected | FR-42 | Pass |
| AT-20 | Prices are formatted in shekels | FR-44 | Pass |
| AT-21 | Car detail page renders the full image gallery | FR-05, FR-21 | Pass |
| AT-22 | Gallery exposes thumbnails, counter and previous/next controls | FR-05, FR-21 | Pass |
| AT-23 | Admin can delete a single image | FR-21 | Pass |
| AT-24 | Admin can promote an image to primary | FR-21 | Pass |
| AT-25 | Admin can reorder images | FR-21 | Pass |
| AT-26 | Image actions are scoped to the owning car | FR-21, FR-17 | Pass |
| AT-27 | A car may not exceed ten images | FR-21 | Pass |
| AT-28 | API returns every image with its display order | FR-21 | Pass |
| AT-29 | Yad2 catalogue import is idempotent | FR-19, FR-47 | Pass |
| AT-30 | Import keeps Hebrew names and collapses duplicate spellings | FR-47 | Pass |
| AT-31 | Hebrew interface displays the Hebrew brand name | FR-42, FR-47 | Pass |
| AT-32 | Admin can save opening hours and the public footer reflects them | FR-48 | Pass |
| AT-33 | Invalid or all-closed opening hours are rejected | FR-48 | Pass |
| AT-34 | Admin can save the phone, city, street address and email; the footer combines street and city, and the home page shows the selected city | FR-49 | Pass |
| AT-35 | Admin can create, edit, suspend and delete accounts with Administrator or Staff roles, while self and last-admin guards hold | FR-50 | Pass |
| AT-36 | Admin can update their own profile and change their password | FR-51 | Pass |
| AT-37 | Admin can create a Staff account, and a Staff account can use the operational sections | FR-50, FR-52 | Pass |
| AT-38 | A Staff account is denied showroom settings, the activity log and account management, and their navigation links are hidden | FR-52 | Pass |
| AT-39 | A sale supports split payment methods and partial payment | FR-26–FR-32 | Pass |
| AT-40 | The activity page shows structured entries with user and IP and is admin-only | FR-41, FR-52 | Pass |
| AT-41 | A customer profile lists every deal with its payment methods, amounts, references and dates | FR-33, FR-35 | Pass |
| AT-42 | Staff can open a customer profile but only an administrator can edit it | FR-33, FR-52 | Pass |
| AT-43 | Admin can upload and reset each site logo, and the public site and panel use it immediately | FR-53 | Pass |
| AT-44 | Web and API login accept a username as well as an email address, case-insensitively | FR-13, FR-16 | Pass |
| AT-45 | Gallery, activity-log and login-back arrows point in the reading direction in Arabic, Hebrew and English | FR-43 | Pass |

**Summary: 93 tests passed, 415 assertions, 0 failures.**

## 6. Manual Test Cases

| ID | Scenario | Steps | Expected result | Req. | Status |
|---|---|---|---|---|---|
| TC-01 | Home page loads | Open `/` | Hero, stats panel, brand wall and 9 available car cards are displayed | FR-01, FR-04 | Pass |
| TC-02 | Filter by brand | Select a brand, apply | Only that brand's cars appear | FR-02 | Pass |
| TC-03 | Filter by maximum price | Enter `1000000`, apply | All results ≤ ₪1,000,000 | FR-02 | Pass |
| TC-04 | Sort by price ascending | Choose the option | Cheapest car first | FR-02 | Pass |
| TC-05 | Free-text search | Type `Porsche` | Matching car(s) only | FR-03 | Pass |
| TC-06 | Pagination | Open page 2 | Next set of cars, filters preserved | FR-04 | Pass |
| TC-07 | Sold cars hidden | Sell a car, reopen the catalogue | Car no longer visible | FR-07 | Pass |
| TC-08 | Car details | Open a car | Specifications, price, status, images | FR-05 | Pass |
| TC-09 | Similar cars | Open a Mercedes | Up to 3 Mercedes cars shown | FR-06 | Pass |
| TC-10 | Submit inquiry | Fill the inquiry form | Success message; row in `inquiries` | FR-08, FR-12 | Pass |
| TC-11 | Look up a customer by national ID | On the sale page, enter an existing 9-digit ID and click **Lookup** | The customer card is loaded with name and phone | FR-10 | Pass |
| TC-12 | Quick-add a missing customer | Enter an unused valid national ID, then name and phone | The customer is saved and selected for the sale | FR-10, FR-11 | Pass |
| TC-13 | Reject an invalid national ID | Enter a 9-digit ID with a wrong check digit | Validation error; no customer is created | FR-11 | Pass |
| TC-14 | Login success | Valid email or username with the correct password | Redirect to `/admin`, dashboard visible | FR-13, FR-15 | Pass |
| TC-15 | Login failure | Wrong password | Error message, no session | FR-13 | Pass |
| TC-16 | Protected page | Open `/admin` while logged out | Redirect to `/login` | FR-15 | Pass |
| TC-17 | API without token | `POST /api/v1/cars` | HTTP 401 | FR-17 | Pass |
| TC-18 | Create car | Search and choose a brand and model, enter the previous-owner count, submit with an image | Car listed with its image and previous-owner count; pickers filtered the catalogue | FR-19, FR-19a, FR-21 | Pass |
| TC-19 | Auto stock number | Leave the field empty | `NLM-00xx` generated | FR-20 | Pass |
| TC-20 | Edit price | Change the price | `audit_logs` entry with old/new price | FR-22, FR-32 | Pass |
| TC-21 | Delete car with sale | Attempt deletion | HTTP 409 / error message | FR-23 | Pass |
| TC-22 | Record sale | Select car, customer, price | Invoice created, car becomes sold | FR-26–FR-30 | Pass |
| TC-23 | Sell same car twice | Repeat TC-22 | Refused with an error | FR-31 | Pass |
| TC-24 | Add customer | Submit the customer form | Customer listed with 0 purchases | FR-33 | Pass |
| TC-25 | Dashboard KPIs | Open `/admin` | Revenue, inventory and counts match the database | FR-36 | Pass |
| TC-26 | Inventory view | Open `/admin/reports` | Table grouped by brand | FR-37 | Pass |
| TC-27 | Monthly procedure | Select year and month | `sp_monthly_report` values displayed | FR-39 | Pass |
| TC-28 | Audit log | Open `/admin/activity` | Latest entries listed, each showing the acting user's name | FR-41 | Pass |
| TC-29 | Split payment | Record a sale with cash and cheque rows below the invoice total | Both payment rows are stored; the sale is `mixed` and `partial` | FR-26–FR-32 | Pass |
| TC-30 | Inquiry status | Change to `replied` | Status badge updated | FR-08 | Pass |
| TC-31 | Switch to English | Click `English` in the header | Page reloads in English with `dir="ltr"` and the choice persists | FR-42, FR-43 | Pass |
| TC-32 | Switch to Hebrew | Click `עברית` in the header | Page reloads in Hebrew with `dir="rtl"` | FR-42, FR-43 | Pass |
| TC-33 | Shekel formatting | Open any car | Price shown as `₪950,000` in ILS | FR-44 | Pass |
| TC-34 | Local phone format | Save a customer with `+972 52 123 4567` | Stored as `0521234567` and displayed as `052-123-4567` | FR-46 | Pass |
| TC-35 | Photo gallery navigation | Open a car and click a thumbnail, then the arrows | Main photo changes; counter shows the current position | FR-05, FR-21 | Pass |
| TC-36 | Manage a car gallery | As admin, delete a photo, set another as primary and move one left | Gallery updates immediately and the public page reflects the change | FR-21 | Pass |
| TC-37 | Yad2 catalogue | Run `php artisan catalog:import-yad2`, then pick a brand in the admin form | 127 brands and 1,118 unique models available; Hebrew UI shows Hebrew names | FR-47 | Pass |
| TC-38 | Edit opening hours | As admin, open **Settings**, set Sunday to `08:30–20:00` and mark Friday and Saturday closed, then save | Success message; the public footer shows the new hours and "Closed" for the weekend | FR-48 | Pass |
| TC-39 | Reject invalid hours | Enter a closing time earlier than the opening time and save | Validation error is shown and the previous hours remain unchanged | FR-48 | Pass |
| TC-40 | Keep at least one open day | Mark all seven days as closed and save | Validation error asks for at least one working day | FR-48 | Pass |
| TC-41 | Edit showroom contact details | As admin, open **Settings**, change the phone, email, choose a city from the list and enter the street address separately, then save | Success message; the footer shows the street and city combined, while the home page and car cards show the selected city only | FR-49 | Pass |
| TC-42 | Create an administrator account | Open **Users**, click **Add user**, choose **Administrator**, fill the name, unique email, phone and matching password, then save | The new account appears in the table and can sign in with full access | FR-50 | Pass |
| TC-43 | Reject invalid account data | Reuse an existing email and use a password shorter than eight characters | Validation errors are shown and no account is created | FR-50 | Pass |
| TC-44 | Suspend, reactivate and delete an account | Use the action buttons on another account | The status badge changes and the deleted account disappears from the list | FR-50 | Pass |
| TC-45 | Protect your own account | Open your own row and try to suspend, delete or change your role | No suspend/delete buttons are shown for your row, and direct requests are rejected | FR-50 | Pass |
| TC-46 | Block a suspended account | Suspend a second account, then try to sign in with it | Login is refused with a clear message | FR-50 | Pass |
| TC-47 | Edit your own profile | Open **My account**, change the name, email and phone, then save | Success message; the sidebar and profile show the new values | FR-51 | Pass |
| TC-48 | Change your password | Open **My account**, enter the current password and a confirmed new password, then save | Success message; the new password works and the old one is rejected | FR-51 | Pass |
| TC-49 | Create a staff account | Open **Users**, click **Add user**, choose **Staff**, fill the details and save, then sign in with the new account | The dashboard opens with cars, sales, customers, inquiries and reports only | FR-50, FR-52 | Pass |
| TC-50 | Deny staff restricted sections | While signed in as staff, open `/admin/settings`, `/admin/activity` and `/admin/users` directly | All return **403**, and none of the links appears in the sidebar | FR-52 | Pass |
| TC-51 | Staff performs daily operations | As staff, publish a car, update an inquiry status and open the reports | Every operation succeeds | FR-52 | Pass |
| TC-52 | Manage site logos | As admin, open **Settings**, upload a new logo for each variant, save, then reload the public site and panel; afterwards tick **Restore the default logo** and save | The new logos appear in the header, footer, login page, sidebar and browser tab; resetting restores the bundled artwork and deletes the uploaded files | FR-53 | Pass |
| TC-53 | Sign in with a username | On `/login`, enter `admin` (or `ADMIN`) instead of the email and the correct password | The dashboard opens for the administrator account | FR-13 | Pass |
| TC-54 | Manage usernames | As admin, create a user with the username `frontdesk`, then edit another user and leave the username empty | The first user can sign in with `frontdesk`; the second username is generated from the email and displayed in the users table | FR-13, FR-50 | Pass |
| TC-55 | Change an account role | As an administrator, promote a staff account to administrator, then demote another administrator; try to demote the last active administrator | Roles change when another active administrator remains; the last administrator is protected | FR-50, FR-52 | Pass |
| TC-56 | Select the city separately | Open **Settings**, choose Herzliya and enter `Hamenofim St. 15` as the rest of the address, then save and open the home page in Arabic, English and Hebrew | The footer shows `Hamenofim St. 15, Herzliya` (localized city), and the hero, page title and car cards show Herzliya instead of Tel Aviv | FR-49 | Pass |
| TC-57 | Open a customer profile | As staff, open **Customers** and click **View profile** on a customer with sales | Contact details, the deal summary and every invoice with its payment methods, amounts, references and dates are displayed | FR-33, FR-35 | Pass |
| TC-58 | Edit a customer from the profile | As administrator, open the profile, expand **Edit details**, change the phone and save; repeat as staff | The administrator sees the update and a success message; staff sees no edit controls and a direct request returns 403 | FR-33, FR-52 | Pass |
| TC-59 | Mirror the carousel arrows | Switch to Arabic or Hebrew, open the home page and a car detail page, and compare the gallery and login-back arrows with English | The previous arrow sits on the right and points right, the next arrow sits on the left and points left, and the login back arrow points right; English keeps the opposite orientation | FR-43 | Pass |

## 7. Traceability Matrix

| Requirement | Test cases |
|---|---|
| FR-01, FR-04, FR-07 | AT-01, TC-01, TC-06, TC-07 |
| FR-02, FR-03 | AT-11, TC-02–TC-05 |
| FR-05, FR-06 | AT-02, TC-08, TC-09 |
| FR-08, FR-12 | TC-10, TC-30 |
| FR-09, FR-10, FR-11 | AT-08, TC-11–TC-13 |
| FR-13–FR-18 | AT-03, AT-04, AT-44, TC-14–TC-17, TC-53 |
| FR-19–FR-25 | AT-05, TC-18–TC-21 |
| FR-19a (searchable pickers) | TC-18 |
| FR-26–FR-32 | AT-06, AT-07, AT-39, TC-22, TC-23, TC-29 |
| FR-33–FR-35 | AT-41, AT-42, TC-24, TC-57, TC-58 |
| FR-36–FR-41 | AT-09, AT-10, AT-40, TC-25–TC-28 |
| FR-42–FR-46 | AT-13–AT-20, AT-45, TC-31–TC-34, TC-59 |
| FR-05, FR-21 (gallery) | AT-21–AT-28, TC-35, TC-36 |
| FR-19, FR-47 (Yad2 catalogue) | AT-29-AT-31, TC-37 |
| FR-48 (opening hours) | AT-32, AT-33, TC-38-TC-40 |
| FR-49 (contact details and city) | AT-34, TC-41, TC-56 |
| FR-50 (accounts and roles) | AT-35, AT-37, TC-42-TC-46, TC-49, TC-54, TC-55 |
| FR-51 (my account) | AT-36, TC-47, TC-48 |
| FR-52 (staff restrictions) | AT-37, AT-38, AT-40, TC-49-TC-51, TC-55 |
| FR-53 (site logos) | AT-43, TC-52 |

## 8. SQL Object Verification

| Object | Verification | Result |
|---|---|---|
| `v_available_cars` | Catalogue count equals the `available` cars count | Pass |
| `v_inventory_value` | Sum of `stock_value` equals the sum of unsold prices | Pass |
| `v_monthly_sales` | Monthly totals equal `SUM(total_amount)` per month | Pass |
| `sp_create_sale` | Sale + one or more payment rows + partial/paid status change in one call | Pass |
| `sp_monthly_report` | Returns one row with the correct totals | Pass |
| `trg_sales_after_insert` | Car becomes `sold`, audit row created with the acting user | Pass |
| `trg_cars_price_audit` | Price update writes old/new JSON with the acting user | Pass |
| `trg_inquiries_after_insert` | Inquiry audit row created as a visitor entry | Pass |

## 9. Known Limitations

| # | Limitation | Impact | Mitigation |
|---|---|---|---|
| 1 | Two shared roles (Administrator and Staff) | Staff share the same operational access | Granular per-module permissions documented as future work |
| 2 | No online payment gateway | Payment is recorded, not processed | Manual payment at the showroom |
| 3 | Images stored locally | Not suitable for multi-server deployment | Object storage in future work |
| 4 | No e-mail notifications | Customers are contacted manually | Notifications in future work |

