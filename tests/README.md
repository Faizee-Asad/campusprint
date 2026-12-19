# Tests

Zero-dependency unit tests — no PHPUnit, no Composer, matching the
project's shared-hosting-friendly approach.

## Run

```bash
php tests/run.php
```

Exit code `0` means everything passed; `1` means failures (each is printed
as `FAIL` with its name). CI runs this automatically when the file is
present.

## Coverage

Pure logic that needs no database:

- `PricingEngine` — page-range parsing, slab rates (page- vs sheet-basis),
  N-up/copies, binding + lamination, delivery/free-delivery threshold,
  express fee, platform fee/discount, nearest-rupee rounding, and the
  rejection paths (no rate card, unavailable binding, bad page range)
- `SignedUrlService` — token create/verify, inline flag, tamper and
  malformed-token rejection, expiry (410), minimum TTL clamp
- `Security` — Indian phone normalization/masking, random tokens,
  HMAC sign/verify, encrypt/decrypt round-trip and tamper rejection,
  password hashing
- `Validator` — required/email/phone/min/max/int/numeric/min_val/max_val/
  in/time rules, optional-blank skipping, `validated()` filtering
- `Csrf` / `Session` — token generation/verification/rotation, flash
  messages, old-input secret stripping
- `functions.php` — `config()`, `e()`, `money()`, `url()`, `asset()`

Not covered yet: DB-backed code (models, controllers, rate limiting,
audit log, OTP service) — those need a MySQL test fixture, which is a
natural next step.
