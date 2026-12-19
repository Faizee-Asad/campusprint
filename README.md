<p align="center">
  <img src="docs/assets/banner.svg" alt="CampusPrint — Hostel & Campus Print-on-Demand Platform. Upload. Pay. Get your print at the hostel gate." width="100%">
</p>

<h1 align="center">CampusPrint</h1>

<p align="center">
  <strong>Upload. Pay. Get your print at the hostel gate.</strong><br>
  A print-on-demand platform for hostels and campuses — students upload documents from their phone,
  pay by UPI, and collect prints at the gate, while campus print shops run their whole queue online.
</p>

<p align="center">
  <img alt="PHP 8.1+" src="https://img.shields.io/badge/PHP-8.1%2B-777BB4?style=for-the-badge&logo=php&logoColor=white">
  <img alt="MySQL 8" src="https://img.shields.io/badge/MySQL-8-4479A1?style=for-the-badge&logo=mysql&logoColor=white">
  <img alt="No framework" src="https://img.shields.io/badge/Framework-None%20Needed-ea580c?style=for-the-badge">
  <img alt="UPI payments" src="https://img.shields.io/badge/Payments-UPI-16a34a?style=for-the-badge">
  <img alt="PWA" src="https://img.shields.io/badge/PWA-Offline%20Ready-5A0FC8?style=for-the-badge&logo=pwa&logoColor=white">
</p>

<p align="center">
  <a href="#-features">Features</a> ·
  <a href="#-how-it-works">How It Works</a> ·
  <a href="#-who-its-for">Who It's For</a> ·
  <a href="#local-quick-start-xampp--php-built-in-server">Local Setup</a> ·
  <a href="#hostinger-shared-hosting-deployment-no-ssh--no-node">Deployment</a> ·
  <a href="#production-security-checklist">Security</a>
</p>

> **Built for real-world hosting:** plain PHP 8.1+ and MySQL, **zero framework, zero Composer, zero Node** — it runs directly on shared hosting (Hostinger), so a campus print shop can go online without a DevOps team.

---

## ✨ Features

| Area | What you get |
|---|---|
| 📱 **Student OTP Login** | Mobile OTP login for students (pluggable provider — MSG91 / Twilio / WhatsApp), email + password for owners, delivery staff & admins |
| 📄 **Smart Uploads** | Drag-and-drop / mobile upload (20 MB/file, 50 MB/order), browser-side PDF page counting & thumbnails, MIME-validated private storage |
| 🧮 **Instant Pricing** | Rate-card slabs (page vs sheet basis), colour/B&W, binding, lamination, photos, express surcharge — server-side pricing engine is the source of truth |
| 💳 **UPI Payments** | Shop UPI ID + QR display, cash/UPI collection ledger, free cancel before the shop accepts |
| 🖨️ **Shop Queue** | Mobile-first live queue with chime + browser notifications, accept/reject/request-change, WhatsApp/call links |
| 🚪 **Gate Delivery** | Batch delivery runs by hostel + slot, printable route sheet, **4-digit OTP-verified handover**, girls-hostel cut-off & gate rules built in |
| 🔐 **Privacy by Design** | Confidential orders deleted right after delivery, all files auto-deleted in 48h, signed expiring file links |
| 📊 **Reports & Ratings** | Chart.js owner reports, CSV export, post-delivery star ratings, complaint tickets, in-app notifications |
| 🛡️ **Super Admin** | Cities, colleges, hostels & shops, GMV/orders dashboard, coupons, commission settlements, audit logs |
| 📲 **PWA Ready** | Installable student app feel with offline page, legal pages (terms/privacy/refunds) and CSP security headers |

## 🔄 How It Works

1. **Student logs in with mobile OTP** and picks their college, hostel and print shop.
2. **Uploads the document** — pages are counted in the browser, price is quoted instantly (binding, lamination, express — all optional).
3. **Pays by UPI** (or cash on delivery) and tracks the order live with a status timeline.
4. **Shop prints from its live queue** — new orders chime in, price changes for DOCX/PPTX are confirmed first.
5. **Delivery run reaches the hostel gate** — student shares the 4-digit OTP, print is handed over, and the file is auto-deleted for privacy.

## 🎓 Who It's For

- **Students** who need notes, assignments and project reports printed without standing in a shop queue
- **Campus print shops** that want online orders, a managed queue, delivery runs and a payments ledger
- **Hostel/campus operators** who want cut-off times, gate handover rules and commission settlements handled in one panel

## 🏗️ Tech Stack

- **Backend:** Plain PHP 8.1+ (no framework, no Composer), custom regex router, MVC, PDO prepared statements only
- **Database:** MySQL 8 / MariaDB (`InnoDB`, `utf8mb4`)
- **Frontend:** Vanilla HTML5, CSS3, ES6+ JavaScript, `pdf.js` for page counting, Chart.js for reports
- **Hosting:** Shared hosting first — Apache `.htaccess`, hPanel Cron, no SSH or Node required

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

---

## 🗺️ Roadmap

- [ ] Live demo deployment with a sample campus & shop
- [ ] Screenshots & product tour in this README
- [ ] Production OTP provider (MSG91 / Twilio / WhatsApp Cloud API)
- [ ] Online payment gateway in addition to UPI QR + cash

## 👤 Author

**Asad Faizee** — builder of [UtilzyHub](https://utilzyhub.com/) (free online tools), [Awesome Online Tools](https://awesome-online-tools.com/) (community tools directory) and [Restaurant QR Menu SaaS](https://github.com/Faizee-Asad/qr-menu-saas).

- 🌐 Portfolio: [asadfaizee.is-a.dev](https://asadfaizee.is-a.dev/)
- 🐙 GitHub: [@Faizee-Asad](https://github.com/Faizee-Asad)
- 🐦 X / Twitter: [@faizee_asad](https://twitter.com/faizee_asad)

## 📄 License

All rights reserved © Asad Faizee. This is a commercial platform — please contact the author before reusing the code.
