# PRD – Print Delivery Platform (Hostel & Campus Print-on-Demand)

Version 1.0 | Owner: Asad Faizee (NISS) | Stack: PHP + MySQL + HTML/CSS/JS (no framework)

## 1. Problem Statement

- Girls living in hostels often cannot step out alone to a print shop, especially in the evening or when they are in a hurry before an exam, assignment submission or interview.
- Shops near colleges are overcrowded, charge high rates (₹5–10 per page), and many are not trustworthy with personal documents.
- Students waste 30–60 minutes for a 10-page print, plus travel cost.
- Local print shops have spare capacity but no way to reach hostel customers.

**Opportunity:** In this city, print rates can be much lower (₹1–3 per B/W page). A simple “order like food” flow with doorstep delivery to the hostel solves convenience, safety and price together.

## 2. Product Vision

“Upload. Pay. Get your print at the hostel gate.”

A web platform (PWA) where a student uploads documents, selects print options, sees the price instantly, places an order, and a nearby print shop owner prints it and delivers it to the hostel, collecting payment on delivery (UPI/cash) or online.

## 3. Goals & Non-Goals

**Goals (v1)**

- Student places an order in under 2 minutes.
- Shop owner receives, prints, and delivers with a simple order queue.
- Transparent per-page pricing and fixed hostel delivery fee.
- Strong privacy and safety (documents auto-deleted, masked phone numbers, OTP delivery).
- Single city launch; multiple shops supported; multi-tenant ready.

**Non-goals (v1)**

- Native apps, real-time GPS tracking, courier integrations, online document editing, AI features.

## 4. Users & Roles

| Role | Description |
| --- | --- |
| Customer (Student) | Registers with phone OTP, selects hostel/college, uploads files, places orders, pays, tracks status. |
| Shop Owner | Runs a print shop on the platform. Sets rates, accepts orders, prints, marks delivered, collects money. |
| Delivery Person (optional) | Staff of the shop who delivers. Can be the owner himself in v1. |
| Super Admin | Asad/NISS. Manages shops, hostels, pricing rules, payouts, disputes. |

## 5. Technical Constraints (MUST FOLLOW)

- Backend: **plain PHP 8.1+** (no Laravel/CodeIgniter/Symfony), PDO prepared statements only.
- Database: **MySQL 8 / MariaDB**, InnoDB, utf8mb4.
- Frontend: **HTML5, CSS3, vanilla JS (ES6+)**. No React/Vue/Bootstrap/Tailwind build. Hand-written responsive CSS with CSS variables.
- Allowed CDN libraries only: **pdf.js** (page count and preview in browser), Chart.js (reports), Google Fonts.
- No Composer or Node required. Must run on shared hosting (Hostinger, Apache, `.htaccess`, cron job via hPanel).
- Front controller (`index.php`) with a small custom router; MVC-style folders.
- Mobile-first PWA (manifest + service worker). Owner panel must also be very usable on a phone.

## 6. Core User Flows

### 6.1 Customer Flow

1. Open site → login with **mobile number + OTP** (SMS/WhatsApp provider, pluggable; fallback email OTP).
2. Select or confirm **delivery location**: City → College (optional) → Hostel → Room/Block (text).
3. **New Order**: upload one or more files (PDF, JPG, PNG, DOC/DOCX, PPT/PPTX; max 20 MB per file, 50 MB per order).
4. Per file, choose options: B/W or Color, single/double side, paper size (A4/A3/Legal), number of copies, page range (e.g. 1-5, 8), pages per sheet (1/2/4), orientation, binding (none/staple/spiral/hard), lamination, paper type (normal/bond).
5. Instant **price summary**: printing + binding + delivery fee + platform fee (if any) = total.
6. Choose **delivery slot** (ASAP / today 6–8 PM / tomorrow morning) and **payment mode** (Cash on delivery / UPI on delivery / Online – Phase 2).
7. Add optional note (e.g. “Colour only on page 3”). Place order.
8. Track status: Placed → Accepted → Printing → Out for delivery → Delivered. Notification at each stage.
9. At handover, shares a **4-digit delivery OTP** with delivery person (shown in her app). Pay via UPI QR or cash.
10. Rate order (1–5) and reorder in one tap.

### 6.2 Shop Owner Flow

1. Login, set shop **online/offline** toggle.
2. New order arrives with sound + browser notification (polling every 10s; WhatsApp message link in Phase 2).
3. Opens order: previews files (download or open), sees options, verifies page count and price.
4. **Accept** (with estimated delivery time) or **Reject** (with reason).
5. If file has an issue (corrupt, unreadable, wrong page range), taps **Request Change** → customer is notified and can re-upload or confirm.
6. Marks **Printing** → **Ready** → **Out for Delivery**.
7. Delivers to hostel, enters customer OTP, collects cash/UPI, marks **Delivered**.
8. Dashboard shows today’s orders, earnings, pending cash, pages printed.

### 6.3 Batch Delivery (important for efficiency)

Owner can group multiple orders for the same hostel into a **delivery run**, print one combined route sheet (hostel, student name, room, amount to collect). Orders for the same hostel and slot are suggested for batching automatically.

## 7. Features

### 7.1 MVP (Phase 1)

**A. Authentication**

- Customer: phone OTP login, profile (name, hostel, room, optional college ID last 4 digits).
- Shop owner/admin: email + password.
- Session security, OTP rate limit (max 5/hour/number), 5-minute OTP expiry.

**B. Hostel & Location Management (Super Admin)**

- City → College → Hostel master list (name, type: girls/boys/PG, address, delivery fee, serving shop(s), delivery cut-off time, handover point such as “Main gate / Warden desk”).
- Girls hostel safety rules: delivery only until configurable time (e.g. 9 PM), handover only at the gate/reception unless the hostel allows entry.

**C. Shop Setup (Owner)**

- Shop profile, address, timings, phone, UPI ID, UPI QR upload, service area (hostels served), minimum order value, delivery fee per hostel.
- **Rate card** with full control:
  - B/W per page: single / double side, per paper size, with **slab discounts** (e.g. 1–20 pages ₹2, 21–100 ₹1.5, 100+ ₹1).
  - Color per page: normal / photo quality.
  - Binding, lamination, passport photos, scanning, spiral, thesis binding as add-on services with price.
  - Express surcharge.

**D. Order Creation**

- Drag-and-drop and camera/gallery upload on mobile. Upload progress bar. Multiple files.
- Browser-side page counting for PDFs (pdf.js) and images. For DOC/DOCX/PPT where page count cannot be reliably detected on shared hosting: customer enters pages (or “let shop confirm”); order is marked **“price to be confirmed by shop”** and the owner confirms the final price before accepting.
- Preview thumbnails of first page (PDF/images).
- Live price calculation (JS) mirrored by server-side calculation (server is source of truth).
- Saved addresses, reorder, cart of multiple documents in one order.

**E. Order Management & Status Lifecycle** `placed → accepted → printing → ready → out_for_delivery → delivered` Exceptions: `rejected`, `cancelled` (by customer before printing), `change_requested`, `failed_delivery`.

- Status history timeline with timestamps.
- Customer can cancel free before **Accepted**; after that only with owner approval.

**F. Payments (v1)**

- Cash on delivery and **UPI on delivery** (owner’s UPI QR shown to customer; owner marks paid).
- Payment status: unpaid / paid / partially paid. Cash collection ledger for the owner.
- Phase 2: prepaid online via Razorpay, wallet, refunds.

**G. Delivery**

- Delivery OTP verification at handover (prevents fake “delivered” marking).
- Delivery fee per hostel; free-delivery threshold (e.g. above ₹100).
- Delivery person record (name, phone) assigned per run; customer sees first name and masked contact via click-to-call through shop number only.

**H. Notifications**

- In-app status updates and PWA web-push.
- WhatsApp click-to-chat links for owner ↔ customer (no personal number exposure beyond what the shop chooses).
- SMS/WhatsApp API integration as a pluggable provider class (MSG91 / Twilio / Meta Cloud API), disabled by default.

**I. Privacy & Safety (high priority)**

- Uploaded files are **auto-deleted 48 hours after delivery** (configurable) by cron job; owner can delete sooner. Customer can delete files anytime.
- Files stored outside the public web root or in a protected folder served only through an authenticated PHP download script with signed, expiring URLs.
- Customer phone number is never shown to other customers; shop sees only name, hostel, room, and a call button.
- Sensitive documents notice (Aadhaar, PAN, marksheets): reminder text and optional “Confidential order” flag that triggers immediate file deletion after printing.
- Block abusive/illegal content: terms of service acceptance, report button, owner can reject order, Super Admin can ban users.
- Delivery only at defined handover points; girls hostel orders are delivered by a registered delivery person with verified profile (name + photo shown to customer).

**J. Reviews & Support**

- Rating + comment after delivery. Complaint button per order (wrong print, late, quality). Admin dashboard to resolve.

**K. Owner Reports**

- Daily/weekly orders, revenue, pages printed (B/W vs color), cash pending, top hostels. Export CSV.

**L. Super Admin Panel**

- Dashboard: orders, GMV, active shops, customers, cancellations.
- CRUD: shops, hostels/colleges, users, pricing defaults, banners/offers, coupons.
- Moderation: reviews, complaints, banned users.
- Settlements: commission report per shop, mark settled.
- Global settings: OTP provider keys, SMTP, platform fee, file retention days, delivery cut-off.

### 7.2 Phase 2

- Online prepayment (Razorpay), wallet with cashback, refunds.
- Subscription plans for shops, plus student **print pass** (e.g. ₹199/month for 150 B/W pages).
- Coupons, referral rewards (“invite a roommate”).
- Group orders for a floor/class (one delivery, split payment).
- Auto page-count for DOCX/PPTX via server conversion (LibreOffice on VPS).
- Live order tracking, delivery person app view with route list.
- Multi-city, multiple shops competing per hostel (shop selection with price/rating/ETA).
- Extra services: notes xerox, project/thesis printing, stationery add-ons, photo prints, visiting cards.
- Hindi/Urdu/Marathi UI.

## 8. Business Model

- **Option A (recommended for launch):** Commission per order (e.g. ₹2–5 flat or 5–10%) plus delivery fee split.
- **Option B:** Monthly SaaS subscription for shops (₹499–999/month) with zero commission.
- **Option C:** Hybrid – low subscription + small per-order fee.
- Student side: free to use; delivery fee ₹5–15 per hostel (free above threshold); optional express fee.
- Make model switchable per shop via Super Admin settings.

## 9. Pricing Engine Rules

- Price per file = pages\_selected × copies × rate(mode, side, size, slab) × pages\_per\_sheet adjustment + binding + lamination.
- Double-sided counts sheets for slab purposes (shop-configurable: per page or per sheet).
- Order total = sum(files) + delivery fee + platform fee − coupon.
- All prices stored in paise (integers). Rounded to nearest rupee for cash collection.
- Price snapshot saved with the order (later rate changes must not affect old orders).
- Server recalculates price on submit and rejects mismatches.

## 10. Database Schema (MySQL)

All tables: `id BIGINT UNSIGNED AUTO_INCREMENT PK`, `created_at`, `updated_at`. Index all foreign keys.

- **users**: name, phone (unique), email, password\_hash (owner/admin), role ENUM(customer, owner, delivery, super\_admin), hostel\_id, room\_info, status, last\_login\_at.
- **otp\_codes**: phone, code\_hash, expires\_at, attempts, used\_at, ip.
- **cities**: name, state, is\_active.
- **colleges**: city\_id, name.
- **hostels**: city\_id, college\_id, name, type ENUM(girls, boys, pg, other), address, handover\_point, delivery\_cutoff\_time, is\_active.
- **shops**: owner\_id, name, slug, phone, address, upi\_id, upi\_qr\_image, is\_online, opens\_at, closes\_at, min\_order\_paise, commission\_type, commission\_value, status.
- **shop\_hostels**: shop\_id, hostel\_id, delivery\_fee\_paise, free\_delivery\_above\_paise.
- **rate\_cards**: shop\_id, color\_mode, side, paper\_size, min\_pages, max\_pages, price\_paise.
- **services**: shop\_id, name (binding/lamination/etc.), price\_paise, unit.
- **orders**: order\_no (unique, e.g. PD-20261218-0001), customer\_id, shop\_id, hostel\_id, room\_info, status, payment\_mode, payment\_status, subtotal\_paise, delivery\_fee\_paise, platform\_fee\_paise, discount\_paise, total\_paise, delivery\_slot, delivery\_otp\_hash, notes, confidential TINYINT, price\_confirmed TINYINT, delivered\_at, files\_delete\_at.
- **order\_files**: order\_id, original\_name, stored\_name, mime, size, page\_count, page\_range, color\_mode, side, paper\_size, copies, pages\_per\_sheet, orientation, binding, lamination, line\_price\_paise, file\_deleted\_at.
- **order\_status\_history**: order\_id, status, changed\_by, note, created\_at.
- **delivery\_runs**: shop\_id, delivery\_user\_id, hostel\_id, status, started\_at, completed\_at; **delivery\_run\_orders**: run\_id, order\_id.
- **payments**: order\_id, mode, amount\_paise, status, reference, collected\_by, collected\_at.
- **reviews**: order\_id, rating, comment.
- **complaints**: order\_id, user\_id, type, description, status, resolution.
- **coupons**, **notifications**, **settings**, **audit\_logs**, **rate\_limits**.

## 11. Pages & Routes

**Customer:** `/` landing, `/login`, `/new-order`, `/orders`, `/orders/{order_no}`, `/profile`, `/support`, `/reorder/{id}`.

**Shop owner (`/shop/...`):** dashboard, live order queue, order detail, delivery runs, rate card, services, hostels & delivery fees, earnings/cash ledger, reports, settings.

**Super admin (`/admin/...`):** dashboard, shops, customers, cities/colleges/hostels, orders, complaints, coupons, settlements, settings, logs.

**API (JSON, CSRF protected):**

- `POST /api/auth/send-otp`, `POST /api/auth/verify-otp`
- `POST /api/upload` (chunk-safe, MIME checked), `POST /api/price/quote`
- `POST /api/orders`, `POST /api/orders/{id}/cancel`, `GET /api/orders/{id}/status`
- `POST /api/shop/orders/{id}/accept|reject|status|request-change`
- `POST /api/shop/orders/{id}/deliver` (requires OTP)
- `GET /api/shop/orders/poll?since=` (queue refresh), `POST /api/payments/mark-paid`
- `GET /file/{token}` (signed, expiring, auth required)

## 12. Security & Compliance

- Prepared statements, CSRF tokens, output escaping, bcrypt/argon2 for passwords, secure cookies.
- Upload checks: extension whitelist + `finfo` MIME verification, random filenames, no execution in upload dir, size limits, optional ClamAV hook on VPS.
- Tenant isolation: shop owners access only their own orders; customers only their own.
- Rate limits on OTP, login, upload, quote and order APIs.
- Audit log for status changes, deletions, price overrides.
- Cron jobs: file auto-deletion, OTP cleanup, stale-order auto-cancel (shop did not respond within 15 min → reassign/notify).
- Legal pages: Terms, Privacy Policy, Refund/Cancellation policy, content policy (no illegal/copyrighted-piracy/obscene material).
- Follow India’s DPDP Act principles: consent, purpose limitation, deletion on request.

## 13. Non-Functional Requirements

- Page load under 2 seconds on 4G; upload resilience on weak mobile networks (retry, progress).
- Owner queue usable on a basic Android phone.
- Capacity: 50 shops, 5,000 orders/day on shared hosting/small VPS.
- Daily DB backup instructions; uploaded files excluded from backup (short retention).

## 14. UI/UX Guidelines

- Food-delivery-like simplicity: big primary button, stepper (Upload → Options → Delivery → Confirm), sticky price bar at bottom on mobile.
- Friendly, safe tone for girls hostel users; trust badges (“Files deleted after 48 hrs”, “OTP delivery”).
- Colors: calm blue/teal primary with warm accent; large readable type; status chips with colors.
- Order tracking as vertical timeline.
- Owner panel: card-based queue, one-tap status buttons, sound alert, “Cash to collect” highlighted.

## 15. Build Plan for Antigravity (Milestones)

Give one milestone at a time; test before moving on.

1. **Foundation**: folders, `.htaccess`, router, config, `schema.sql`, helpers (DB, CSRF, session, validation).
2. **Auth**: customer OTP login (mock provider first), owner/admin login, roles, middleware.
3. **Admin masters**: cities, colleges, hostels, shops CRUD.
4. **Shop setup**: profile, rate card, services, hostel delivery fees.
5. **Order creation**: upload, pdf.js page count, options UI, price engine (JS + PHP), place order.
6. **Customer order tracking**: order list, detail, timeline, cancel, reorder.
7. **Owner queue**: polling, accept/reject, status updates, change request, file download.
8. **Delivery & payment**: OTP handover, cash/UPI marking, cash ledger, delivery runs/route sheet.
9. **Privacy jobs**: signed file access, cron auto-delete, confidential flag.
10. **Reviews, complaints, notifications, owner reports.**
11. **Super admin dashboard, settlements, coupons, settings.**
12. **Landing page, PWA, legal pages, security hardening, README/deployment guide.**

## 16. Acceptance Criteria (MVP)

- A student can upload a 20-page PDF, choose B/W double-sided, and see the correct price in under 2 minutes.
- Order appears in the owner’s queue within 15 seconds with an alert.
- Order cannot be marked delivered without the correct customer OTP.
- A customer can never access another customer’s order or files (URL/ID tampering tested).
- Files are unavailable after the retention period; confidential orders delete immediately after printing.
- Price on server always equals price shown; rate changes do not alter old orders.
- Owner can see cash to collect and total earnings per day accurately.
- Orders to a girls hostel are blocked after the hostel’s delivery cut-off time.

## 17. Launch Plan

- **Pilot:** 1 shop + 2–3 hostels, owner delivers himself, free delivery for first 2 weeks.
- Measure: orders/day, average delivery time, repeat rate, complaints.
- Grow via hostel wardens, college WhatsApp groups, posters with QR code at hostel gates.
- Add shops and hostels only after pilot delivery time is under 45 minutes.

## 18. Master Prompt for Antigravity

> You are building a Print Delivery Platform where students upload documents, order prints, and a local print shop prints and delivers to hostels, collecting payment on delivery. Use **plain PHP 8 (no framework), MySQL with PDO, and vanilla HTML/CSS/JS** only. Follow the PRD strictly: front controller with custom router, MVC-style folders, prepared statements, CSRF protection, role-based access, tenant isolation, server-side price calculation as the source of truth, signed expiring file URLs, delivery OTP, and cron-based file deletion. Mobile-first PWA UI with hand-written CSS variables. Build only the milestone I specify, update `schema.sql` per milestone, comment the code, and list manual test steps at the end. Target shared hosting (Hostinger, Apache, no SSH, no Node).

## 19. Open Decisions

- Brand name and domain.
- Commission vs subscription model for shops.
- Delivery fee per hostel and free-delivery threshold.
- OTP/SMS provider (MSG91, Twilio, WhatsApp Cloud API).
- File retention period (48 hours suggested).
- Whether to include boys hostels and PGs at launch or girls hostels only.
- Who delivers in pilot: owner himself or a hired delivery person.
