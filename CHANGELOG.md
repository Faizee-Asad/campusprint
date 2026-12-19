# Changelog

All notable changes to **CampusPrint** are documented here.
The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [1.0.0] - 2026-12-19

### Added
- Student mobile OTP login (pluggable provider) + owner/delivery/admin email login
- Admin masters: cities, colleges, hostels (girls-hostel cut-off & gate rules) and shops with commission/subscription models
- Shop setup: online/offline toggle, timings, rate-card slabs, add-on services, UPI QR, per-hostel delivery fees
- Order creation: drag-and-drop upload, PDF page counting, server-side pricing engine, confidential flag, delivery OTP
- Customer order tracking with live polling, UPI QR, free cancel before acceptance, reorder
- Owner live queue with chime + browser notifications and WhatsApp/call links
- Batch delivery runs by hostel + slot, printable route sheet, OTP-verified handover, cash/UPI ledger
- Privacy jobs: signed expiring file links, 48h auto-delete, stale-order auto-cancel via cron
- Ratings, complaint tickets, notifications, Chart.js reports and CSV export
- Super Admin panel: GMV dashboard, coupons, settlements, settings, audit logs
- PWA manifest + offline page, legal pages, CSP security headers
- Hostinger shared-hosting deployment guide (no SSH / no Node)
