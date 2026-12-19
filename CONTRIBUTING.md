# Contributing to CampusPrint

Thanks for your interest. CampusPrint is MIT licensed (see `LICENSE`), so
contributions are welcome as pull requests. Please open an issue first for
anything larger than a small fix, so effort isn't wasted on changes that
don't fit the product direction.

## Local setup

Requirements: PHP 8.1+, MySQL 8, no framework, no Composer, no build step.

1. Copy `app/config/config.example.php` to `app/config/config.local.php`
   and set your MySQL credentials and a strong random `app_key`
   (`php -r "echo bin2hex(random_bytes(32));"`).
   **Never commit `config.local.php` or any real credentials.**
2. Create a database (`print_delivery`, collation `utf8mb4_unicode_ci`) and
   import `database/schema.sql`. For local testing only, also import
   `database/seed_dev.sql` — never import the seed in production.
3. Start the local server: `php -S 127.0.0.1:8000 -t public`

Full details, including shared-hosting deployment and the production
security checklist, are in the README.

## Branch and PR flow

1. Fork the repo and create a branch from `main`
   (`fix/...`, `feat/...`, `docs/...`).
2. Keep each PR focused on one change.
3. Make sure `php -l` passes on every PHP file you touched — CI runs a
   syntax check on PHP 8.1, 8.2 and 8.3 for every PR.
4. If tests are present (`tests/`), run `php tests/run.php` and make sure
   they pass; add tests for new pure logic (pricing, signed URLs,
   validation) where practical. Pricing changes must keep
   `app/services/PricingEngine.php` and `public/assets/js/new-order.js`
   in sync — the engine is the source of truth and the JS mirrors it.
5. Describe what changed, why, and how you tested it in the PR body.

## Coding style

Match the existing codebase:

- `declare(strict_types=1);` at the top of every PHP file.
- Plain PHP, no framework, no new Composer dependencies without discussing
  it in an issue first — the project must keep running on shared hosting.
- Layout: controllers in `app/controllers/`, models in `app/models/`,
  services in `app/services/`, core classes in `app/core/`, views in
  `app/views/`, global helpers in `app/helpers/functions.php`.
- All money values are integer paise — never floats for pricing.
- Escape all output in views with `e()`. Use prepared statements for every
  query. Include the CSRF field (`csrf_field()`) in every form.
- 4-space indentation, opening braces on their own line for classes/methods.

## Security

Never commit secrets, production data, student documents, or customer
information. Uploaded files are private by design — don't weaken signed-URL
checks, retention/deletion rules, or OTP verification. Report security
issues privately to the maintainer instead of opening a public issue
(see `SECURITY.md`).
