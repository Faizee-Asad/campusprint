# CampusPrint — Hostel & Campus Print-on-Demand Platform

> “Upload. Pay. Get your print at the hostel gate.”

Built strictly per the PRD: **plain PHP 8.1+ (no framework), MySQL 8 / MariaDB (InnoDB, utf8mb4, PDO prepared statements only), vanilla HTML5/CSS3/ES6 JS, zero Composer, zero Node**. Designed to run directly on shared hosting (**Hostinger, Apache, `.htaccess`, hPanel Cron**).

---

## Features Implemented (v1.0 — Milestones 1–12)

- **Foundation (M1):** Front controller, custom regex router, MVC structure, PDO singleton wrapper, CSRF tokens, secure sessions (with auto fallback to `storage/sessions`), validator, DB rate limiter, audit logging.
- **Auth (M2):** Student mobile OTP login (pluggable `OtpProviderInterface` + `MockOtpProvider` for dev), owner/delivery/admin email + password login, bcrypt hashing, session ID regeneration, CSRF rotation, OTP rate limiting (5/hr/phone, 5-min expiry).
- **Admin Masters (M3):** Cities, Colleges, Hostels (with girls hostel cut-off time & gate/reception handover rules), and Shops CRUD (inline owner creation + commission/subscription model per shop).
- **Shop Setup (M4):** Online/offline toggle, shop timings, `page` vs `sheet` slab basis, express surcharge, UPI ID + validated QR image upload, rate card slabs (with starter preset loader), add-on services (binding/lamination/photos/scan), and per-hostel delivery fees & free-delivery threshold.
- **Order Creation (M5):** Drag-and-drop & mobile upload (20 MB/file, 50 MB/order, `finfo` MIME validation into private `storage/uploads/`), browser-side `pdf.js` page counting & thumbnails, mirrored JS + PHP `PricingEngine` (server is source of truth), girls hostel cut-off enforcement, confidential flag, and atomic `PD-YYYYMMDD-0001` order creation with encrypted + hashed 4-digit delivery OTP.
- **Customer Order Tracking (M6):** Order history `/orders`, vertical status timeline, live 15s polling, UPI QR display, free cancel before `Accepted`, one-tap `/reorder/{id}`, and customer-initiated file deletion.
- **Owner Queue (M7):** Card-based mobile-first queue with 10s polling, synthesized Web Audio chime + browser notifications, accept/reject/request-change, price confirmation for DOCX/PPTX, one-tap status progression, WhatsApp/call links.
- **Delivery & Payment (M8):** 4-digit OTP-verified handover (`POST /api/shop/orders/{id}/deliver`), immediate file deletion for confidential orders, cash/UPI collection ledger, batch delivery runs grouped by hostel + slot, and printable combined route sheet.
- **Privacy Jobs (M9):** HMAC-SHA256 signed, expiring, user-bound `/file/{token}` streaming, and Hostinger CLI cron script (`cron/maintenance.php`) for 48h auto-delete, temp/OTP/rate-limit cleanup, and 15-min stale-order auto-cancel.
- **Engagement & Reports (M10):** Post-delivery 1–5 star ratings, complaint tickets, `/support`, in-app `/notifications` with unread badge, **Chart.js** owner reports (`/shop/reports`), and CSV export.
- **Super Admin Panel (M11):** GMV/orders/complaints dashboard, user ban/unban, complaint resolution, coupon CRUD, shop commission settlements, global settings editor, and audit logs viewer.
- **Launch & PWA (M12):** Student landing page, `manifest.webmanifest`, SVG icons, static-only privacy-safe `sw.js`, `offline.html`, legal pages (`/terms`, `/privacy`, `/refunds`), and CSP security headers.

---

## Local Quick Start (XAMPP / PHP Built-in Server)

1. Copy `app/config/config.example.php` → `app/config/config.local.php` and set your MySQL credentials and a strong random `app_key`:
   ```bash
   php -r "echo bin2hex(random_bytes(32));"
   ```
2. Create a database (`print_delivery`, collation `utf8mb4_unicode_ci`) and import:
   - `database/schema.sql`
   - *(Local testing only)* `database/seed_dev.sql`
3. Start the local server:
   ```bash
   php -S 127.0.0.1:8000 -t public
   ```
4. Dev seed accounts (**remove/change before production**):
   - Super Admin: `admin@campusprint.local` / `Admin@1234`
   - Shop Owner: `owner@campusprint.local` / `Owner@1234`
   - Students: login with any valid 10-digit Indian phone number; mock OTP displays in dev mode and logs to `storage/logs/otp-dev.log`.

---

## Hostinger Shared Hosting Deployment (No SSH / No Node)

1. **Upload files:** Upload the project into `public_html/` (root `.htaccess` blocks `app/`, `config/`, `database/`, `storage/`, `cron/` and forwards traffic to `public/`). If your plan lets you set document root directly, point it to `public_html/public`.
2. **Database:** In hPanel → Databases → create a MySQL DB (`utf8mb4_unicode_ci`), then import `database/schema.sql` via phpMyAdmin. **Do NOT import `seed_dev.sql` in production.**
3. **Config:** Upload `app/config/config.local.php` with:
   - `'env' => 'production'`
   - `'debug' => false`
   - `'app_key' => '<64-char random hex>'`
   - Hostinger MySQL host (`localhost`), DB name, user, password
   - `'session' => ['secure' => true]` (once SSL is active)
4. **Create first Super Admin (via phpMyAdmin SQL):**
   Generate a bcrypt hash locally with `php -r "echo password_hash('YourStrongPass!', PASSWORD_BCRYPT);"` and run:
   ```sql
   INSERT INTO users (name, phone, email, password_hash, role, status)
   VALUES ('Asad Faizee', '9000000001', 'your@email.com', '<BCRYPT_HASH>', 'super_admin', 'active');
   ```
5. **Permissions:** Ensure `storage/uploads/`, `storage/logs/`, `storage/sessions/`, and `public/uploads/qr/` are writable (`755` or `700`).
6. **SSL:** Enable free Let's Encrypt SSL in hPanel and force HTTPS.
7. **Cron Job (hPanel → Advanced → Cron Jobs, every 15 minutes):**
   ```
   /usr/bin/php /home/USERNAME/domains/YOURDOMAIN/public_html/cron/maintenance.php
   ```
8. **Backups:** Enable daily **MySQL database** backups in hPanel. Exclude `storage/uploads/` from backups (short 48h retention).

---

## Production Security Checklist

- [ ] `config.local.php`: `env = 'production'`, `debug = false`, strong unique `app_key`
- [ ] HTTPS enforced & `session.secure = true`
- [ ] `seed_dev.sql` NOT imported in production
- [ ] Confirm `/app/bootstrap.php`, `/database/schema.sql`, `/storage/uploads/`, and `/cron/maintenance.php` return `403 Forbidden`
- [ ] Cron job runs cleanly (`storage/logs/cron.log` shows `OK`)
- [ ] Replace `MockOtpProvider` with MSG91 / Twilio / Meta WhatsApp Cloud API class in `app/services/OtpService.php::resolveProvider()` before public launch
- [ ] Confirm brand name, commission terms, delivery fees, and cut-off times under `/admin/settings` and `/admin/shops`

---

## Key Routes

| Area | Routes |
| --- | --- |
| Public | `/`, `/health`, `/login`, `/terms`, `/privacy`, `/refunds` |
| Customer | `/new-order`, `/orders`, `/orders/{order_no}`, `/reorder/{id}`, `/profile`, `/support`, `/notifications` |
| Shop Owner | `/shop`, `/shop/orders`, `/shop/orders/{id}`, `/shop/runs`, `/shop/runs/{id}/sheet`, `/shop/ledger`, `/shop/reports`, `/shop/reports/export`, `/shop/rate-card`, `/shop/services`, `/shop/hostels`, `/shop/settings` |
| Super Admin | `/admin`, `/admin/orders`, `/admin/users`, `/admin/complaints`, `/admin/shops`, `/admin/hostels`, `/admin/colleges`, `/admin/cities`, `/admin/coupons`, `/admin/settlements`, `/admin/settings`, `/admin/logs` |
| Files & APIs | `/file/{token}`, `/api/auth/*`, `/api/upload`, `/api/price/quote`, `/api/orders`, `/api/orders/{id}/status|cancel`, `/api/shop/orders/poll`, `/api/shop/orders/{id}/accept|reject|request-change|status|deliver`, `/api/payments/mark-paid` |
