# Luxury Showroom — Installation Guide

This guide walks through installing **Luxury Showroom** on shared hosting, a VPS, Docker or Render. Each showroom gets its own copy of the files, its own domain and its own database.

> **Before you start:** you do not need to edit any code to brand the site. After installation, the `/setup` wizard and **Admin → Settings** handle your showroom name, logos, colours, copy, default language, contact details, hours and social links.

---

## 1. Requirements

### PHP

PHP **8.2 or newer** (8.3 recommended) with these extensions:

- `pdo_mysql` (for MySQL / MariaDB) **or** `pdo_pgsql` (for PostgreSQL)
- `mbstring`
- `openssl`
- `fileinfo`
- `gd` with FreeType and JPEG support (needed for invoice stamps and image handling)
- `zip`
- `intl`
- `bcmath`

### Other requirements

- Composer 2
- MySQL 8 / MariaDB 10.6+ / PostgreSQL 14+
- A web server with URL rewriting and document root set to `public/`
- HTTPS certificate recommended (required for reliable browser features and professional email)

### Free-tier hosting options

- **Render** web service (Docker) + **Supabase** PostgreSQL/Storage free tiers, or
- Any shared host/VPS with PHP 8.2+, MySQL/MariaDB and Composer/SSH.

---

## 2. Upload the files

Extract the package into your hosting account, for example `/var/www/luxury-showroom` or `~/luxury-showroom`.

The application entry point is `public/index.php`. Never expose the project root, `.env`, `storage/` or `vendor/` to the public web.

### Apache / shared hosting

Point the domain's **document root** to the `public/` folder. If your host does not let you change the document root, check whether it supports a subdirectory or create a rewrite from the domain root to `public/` (ask the host's support for the exact rule).

Make sure `mod_rewrite` is enabled. The bundled `public/.htaccess` already sends requests to `index.php` and forwards the `Authorization` header for API tokens.

### Nginx

Use a configuration equivalent to:

```nginx
server {
    listen 80;
    server_name your-showroom-domain.com;
    root /var/www/luxury-showroom/public;

    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

---

## 3. Install dependencies

From the project root:

```bash
composer install --no-dev --optimize-autoloader
```

For development or to run the automated tests, install dev dependencies with `composer install` instead.

---

## 4. Configure `.env`

```bash
cp .env.example .env
php artisan key:generate
```

Edit `.env`:

```env
APP_NAME="Your Showroom Name"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-showroom-domain.com
APP_LOCALE=he

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=luxury_showroom
DB_USERNAME=your_db_user
DB_PASSWORD=your_db_password
```

Notes:

- `APP_NAME` is only the Laravel application label; the public showroom name is entered in `/setup` and stored in the database.
- `APP_LOCALE` sets the initial pre-setup language (`he` or `ar`); Hebrew is the automatic default, and the wizard stores the real default language for visitors.
- Leave `APP_DEBUG=false` in production so stack traces are never shown to visitors.
- For PostgreSQL use `DB_CONNECTION=pgsql` and set `DB_PORT=5432` (plus `DB_SSLMODE=require` if your provider requires SSL).

### Create the database

MySQL / MariaDB:

```sql
CREATE DATABASE luxury_showroom
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

CREATE USER 'showroom_user'@'localhost' IDENTIFIED BY 'choose-a-strong-password';
GRANT ALL PRIVILEGES ON luxury_showroom.* TO 'showroom_user'@'localhost';
FLUSH PRIVILEGES;
```

PostgreSQL:

```sql
CREATE DATABASE luxury_showroom;
CREATE USER showroom_user WITH ENCRYPTED PASSWORD 'choose-a-strong-password';
GRANT ALL PRIVILEGES ON DATABASE luxury_showroom TO showroom_user;
```

---

## 5. Run migrations and link storage

```bash
php artisan migrate --force
php artisan storage:link
```

Optional: load the bundled brand/model reference catalogue so the vehicle pickers are ready:

```bash
php artisan db:seed --force
```

This seeds only manufacturers and models from `database/data/yad2/`. It does **not** create any users, customers, sales or sample cars.

Make these folders writable by the web server user (`www-data`, `apache`, or your host's PHP user):

```bash
chmod -R ug+rwX storage bootstrap/cache
```

Check file ownership on shared hosting if you see permission errors after uploading.

---

## 6. Cache configuration (production)

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

If you change `.env` later, run `php artisan config:clear` and cache again.

---

## 7. Run the first-run setup wizard

Open:

```
https://your-showroom-domain.com/setup
```

(The login page redirects here automatically on a fresh installation.)

Fill in:

1. **Administrator account** — your name, email and a strong password (minimum 8 characters).
2. **Showroom identity** — showroom name, optional tagline, default language (Hebrew / Arabic; Hebrew pre-selected) and primary accent colour.
3. **Contact details** — phone, email, city and street address.
4. **Tax identity** — business type (`עוסק מורשה`, `חברה בע״מ` or `עוסק פטור`) and business number (`ע.מ` / `ח.פ`, 9 digits with check digit). Tax invoices stay disabled until these are saved.

Submit the form. The wizard creates your administrator account, saves all settings, signs you in and opens **Admin → Dashboard**. The `/setup` page is now locked and cannot be reused.

> Keep your administrator email and password safe. Additional administrators and staff accounts can be created from **Admin → Users**.

---

## 8. Configure the showroom content

Open **Admin → Settings** to finish branding:

- **Identity & language:** change the name, tagline, default language and about text in each language. Use `:name` and `:city` in the about text to insert the showroom name and selected city automatically.
- **Logos:** upload your own dark/light lockups, square mark and favicon. The package ships with neutral “Luxury Showroom” placeholders; replace them with your real artwork.
- **Brand colour:** choose one primary accent colour; the rest of the palette is derived automatically.
- **Contact & hours:** phone, email, city, street address and opening hours for each day.
- **Tax & business identity:** business type, ע.מ / ח.פ, VAT rate (18% by law) and the allocation-number threshold. The issued Hebrew documents (tax invoice, invoice/receipt, exempt dealer invoice, receipts and credit notes) are listed under **Admin → Documents** with PDF downloads and CSV export. Have your accountant review a sample invoice before going live.
- **Social links:** paste Instagram, Facebook and TikTok profile URLs or handles. Empty fields hide that icon from the footer.
- **Test email:** send a test message after entering SMTP details.

Then add your vehicles and photos under **Admin → Cars**.

---

## 9. Email and SMS

### Thank-you email (SMTP)

Every completed sale automatically sends the customer a Hebrew thank-you email with the PDF invoice attached. Configure SMTP in `.env`:

```env
MAIL_MAILER=smtp
MAIL_SCHEME=null
MAIL_HOST=smtp.your-provider.com
MAIL_PORT=587
MAIL_USERNAME=your-smtp-username
MAIL_PASSWORD=your-smtp-password
MAIL_FROM_ADDRESS=verified-sender@your-domain.com
MAIL_FROM_NAME="${APP_NAME}"
```

Use a sender address verified by your provider. The **Admin → Settings → Test email** panel sends a test message using these credentials.

If you have not configured SMTP yet, `MAIL_MAILER=log` writes messages to `storage/logs/laravel.log` instead of sending them — useful for local testing.

### SMS (optional)

```env
SMS_DRIVER=twilio
TWILIO_ACCOUNT_SID=your_account_sid
TWILIO_AUTH_TOKEN=your_auth_token
TWILIO_FROM=+1234567890
```

Set `SMS_DRIVER=log` for local testing or `none` to disable SMS. Failed messages are logged and never block a sale.

If you use queues, keep `QUEUE_CONNECTION=database` and run a worker:

```bash
php artisan queue:work --tries=3
```

On shared hosting without a worker, keep the default synchronous behavior.

---

## 10. Media storage

By default, uploaded car photos and logos are stored in `storage/app/public` and served through the `public/storage` symlink created in step 5.

For ephemeral containers (Render, Docker) or large inventories, configure S3-compatible storage (for example Supabase Storage) in `.env`:

```env
SUPABASE_STORAGE_BUCKET=media
SUPABASE_STORAGE_KEY=your_key
SUPABASE_STORAGE_SECRET=your_secret
SUPABASE_STORAGE_REGION=eu-west-2
SUPABASE_STORAGE_ENDPOINT=https://<project-ref>.storage.supabase.co/storage/v1/s3
SUPABASE_STORAGE_URL=https://<project-ref>.storage.supabase.co/storage/v1/object/public/media
```

When `SUPABASE_STORAGE_BUCKET` is set, the public media disk uses S3-compatible storage automatically.

---

## 11. Docker / Render deployment

### Build and run locally

```bash
docker build -t luxury-showroom .
docker run -p 8080:8080 \
  -e APP_ENV=production \
  -e APP_DEBUG=false \
  -e APP_KEY="base64:..." \
  -e APP_URL=http://localhost:8080 \
  -e DB_CONNECTION=mysql \
  -e DB_HOST=host.docker.internal \
  -e DB_DATABASE=luxury_showroom \
  -e DB_USERNAME=root \
  -e DB_PASSWORD=secret \
  -e MAIL_MAILER=log \
  luxury-showroom
```

The container listens on `$PORT` (default `8080`), caches config/routes/views, runs migrations and starts Apache. Set `RUN_MIGRATIONS=false` to skip migrations on startup.

### Render

1. Create a Render **Web Service** from your repository or uploaded package using the `Dockerfile`.
2. Set the environment variables listed in the README's deployment section:
   `APP_KEY`, `APP_URL`, `APP_ENV=production`, `APP_DEBUG=false`, database credentials, mail credentials and optional Supabase/SMS values.
3. Deploy. Once healthy, open `https://your-service.onrender.com/setup` and complete the wizard.
4. Add your custom domain in Render and update `APP_URL` to match.
5. Because the container filesystem is ephemeral, configure Supabase Storage (or another persistent S3-compatible bucket) for uploaded logos and car photos.

Set `SEED_DATABASE=true` once if you want the brand/model catalogue loaded automatically on an empty database.

---

## 12. Post-install checklist

- [ ] `APP_ENV=production` and `APP_DEBUG=false`
- [ ] `APP_URL` matches the live HTTPS domain
- [ ] `/setup` wizard completed; `/setup` now redirects to `/login`
- [ ] Real showroom name, logo(s), colours, about text and contact details saved
- [ ] Business type and ע.מ / ח.פ saved in Settings; a sample tax invoice checked by your accountant (`רו״ח`)
- [ ] Each car's purchase source (`private`, `dealer`, `auction`) and purchase cost recorded so margin VAT is calculated correctly
- [ ] Default language chosen and tested in Hebrew and Arabic if needed
- [ ] SMTP configured and test email received
- [ ] Twilio configured if SMS is required (otherwise `SMS_DRIVER=log` or `none`)
- [ ] Storage link or S3-compatible bucket configured; test uploading a car photo and logo
- [ ] Database backup schedule configured
- [ ] `storage/` and `bootstrap/cache/` writable; `.env` not publicly accessible
- [ ] Removed unused files from host if you uploaded a development archive (never upload `.env`, `.git`, `vendor` from another machine, or old backups)

---

## 13. Updates and backups

Before updating:

1. Back up the database and `storage/app/public` (or your S3 bucket).
2. Replace application files with the new version, keeping `.env` and your uploaded media.
3. Run:

```bash
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

4. Check `/login`, a car page, an invoice PDF and **Admin → Settings**.

---

## 14. Troubleshooting

| Symptom | Fix |
|---|---|
| HTTP 500 after upload | Check `storage/logs/laravel.log`; ensure `storage/` and `bootstrap/cache/` are writable |
| Database connection error | Verify `DB_*` in `.env`; run `php artisan config:clear` after edits |
| Login redirects to `/setup` | Fresh database has no administrator yet — complete `/setup` |
| `/setup` redirects to `/login` | Already completed or an administrator exists; sign in and use Admin → Settings |
| CSS/images missing or broken links | Set `APP_URL` correctly, run `php artisan storage:link`, clear config cache |
| Uploaded photos not showing | Confirm `public/storage` link exists and app URL uses the right scheme/domain, or check S3 bucket public URL |
| 419 Page Expired | Session storage/cookies are misconfigured; ensure `SESSION_DRIVER=database`, `APP_KEY` is set and `storage/framework/sessions` is writable |
| Email not received | Run `php artisan config:clear`; use the Settings test-email panel; check spam and `storage/logs/laravel.log` |
| PDF invoice missing Hebrew text | Ensure `resources/fonts/mpdf/` is present and PHP `gd` is installed |
| Sale issues only an internal confirmation instead of a tax invoice | Save the business type and ע.מ / ח.פ in **Admin → Settings → Tax & business identity** |
| Invoice shows a missing allocation-number warning | Enter the 9-digit allocation number from the Israel Tax Authority for business customers on the standard track above the threshold |
| Setup wizard field validation fails for phone | Use a valid Israeli phone format such as `052-123-4567` or `+972 52 123 4567` |
| 403 on Settings or Users | Only administrator accounts can open those pages; staff accounts cannot |
| Large logo upload fails | Increase PHP `upload_max_filesize` / `post_max_size`; favicon max 1 MB, other logos max 4 MB |

---

## License reminder

This package is licensed for **one showroom business on one domain**. You may customise it freely for that showroom, but you may not resell, redistribute, publish the source code or use it for multiple showrooms without a separate licence. See **[LICENSE](LICENSE)**.
