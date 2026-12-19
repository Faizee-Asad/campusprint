# Security Policy

## Reporting a Vulnerability

If you find a security issue in CampusPrint, please report it privately
instead of opening a public issue:

- Open a [private security advisory](https://github.com/Faizee-Asad/campusprint/security/advisories/new), or
- Contact the author via [asadfaizee.is-a.dev](https://asadfaizee.is-a.dev/)

Please include steps to reproduce and the affected page/route. You can expect
an acknowledgement within a few days.

## Built-in Protections

- PDO prepared statements everywhere; bcrypt password hashing
- CSRF tokens with rotation on login; secure sessions
- OTP rate limiting (5/hr/phone, 5-min expiry); DB-backed rate limiter
- Uploads MIME-validated into private storage, served only via HMAC-signed, expiring, user-bound links
- Confidential orders deleted immediately after delivery; all files auto-deleted within 48h
- Delivery handover verified with an encrypted + hashed 4-digit OTP
- CSP security headers; audit logging across admin and shop actions

## Deployment Reminder

Never commit real credentials. Production secrets belong in
`app/config/config.local.php` (gitignored). Do not import `seed_dev.sql`
in production, and replace the mock OTP provider before public launch.
