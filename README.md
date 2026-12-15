# Easy Loans

Loan management system with an optional public website, a product by NkazTech. Standalone PHP 8.2 MVC application on MySQL, for Afrihost Linux hosting. `docs/SPECIFICATION.md` is the original specification the project started from, kept for reference; Easy Loans diverges from it.

## Status
The platform is built end to end: public website, applicant portal, consultant and admin portals, credit assessment and approvals, offers and e-signed agreements, maker-checker disbursement, repayments, reconciliation, settlement figures, notifications, reports and audit log.

Earlier phases: MVC core, migrations, roles, email/password and Google sign-in, audit log, the full corporate website (home, about, loans, how it works, contact with enquiry form, FAQ, privacy, terms, disclaimer, sitemap and robots), a portal shell with role dashboards (placeholders), and a Docker test environment.

The UI follows the EasyQuote pattern: vanilla CSS design tokens, Inter font, inline SVG icons, sidebar portal layout, per-page SEO tags with JSON-LD, noindex on private pages, and reCAPTCHA that switches on when keys are set.

## Local development and login testing (Docker)

```
docker compose up -d --build
docker compose exec web php tests/auth_smoke.php      # login tests
docker compose exec web php tests/website_smoke.php   # website and enquiry tests
```

| Service | URL |
|---|---|
| App | http://localhost:8180 |
| Mock Google (fake OAuth server) | http://localhost:8195 |
| phpMyAdmin | http://localhost:8181 |

Seeded users (development only, password `ChangeMe!12345`): `applicant@`, `consultant@`, `admin@`, `finance@` `easyloans.local`.

"Continue with Google" in Docker uses the mock server, which shows an account picker. Real Google is used whenever `GOOGLE_AUTH_URL`, `GOOGLE_TOKEN_URL` and `GOOGLE_USERINFO_URL` are not set.

## Real Google sign-in
1. In Google Cloud Console create an OAuth client (Web application).
2. Add the redirect URI `{APP_URL}/auth/google/callback`.
3. Set `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET` in `.env`.

New Google users become applicants. A Google sign-in for an existing email links to that account only when Google reports the email as verified. If the existing account's email was never verified, its password is removed on linking so a pre-registered attacker cannot keep access.

## Production (Afrihost)
1. Copy `.env.example` to `.env` and fill in database details. Set `APP_ENV=production`.
2. Create a MySQL database in cPanel. Database scripts are applied by hand with phpMyAdmin: import the files in `database/migrations/` in number order, then create the first administrator with `database/seeders/first_admin.sql`. The deploy workflow never touches the database. See `docs/DEPLOYMENT.md`.
3. Point the domain's document root at `public/`. If cPanel does not allow that, the root `.htaccess` forwards requests to `public/` and blocks the other directories.
4. Create the first admin from `database/seeders/first_admin.sql` (or `bin/create-admin.php` if you have a shell). `bin/seed.php` refuses to run in production.

## Layout
`app/` code (Core, Controllers, Services, Repositories, Middleware), `routes/`, `resources/views/`, `database/migrations/`, `public/` web root, `storage/` private files and logs, `bin/` CLI scripts, `tests/`.

## Content that needs company sign-off
Edit config/company.php (NCR number, office address), config/loans.php and config/faq.php. The NCR number and address only appear on the site once set. The Privacy Policy, Terms and About copy are drafts and need legal review before launch.

## Google sign-in and I'm not a robot keys
The keys are not in the repository. On the server, put these four values in .env (they can be the ones already used by EasyQuote):

- GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET
- RECAPTCHA_SITE_KEY and RECAPTCHA_SECRET_KEY

Before they work on this site, in the Google consoles:
- Google Cloud Console, the OAuth client: add the authorized redirect URI https://www.example.com/auth/google/callback. The consent screen will show the name and logo of that client's project, so a separate client per brand is better long term.
- reCAPTCHA admin, the v2 checkbox key: add your domain, with and without www, to its domains.

Docker uses a fake Google server and Google's public reCAPTCHA test keys, so login can be tested without real keys. The captcha shows on sign-in, registration and the contact form.

## Loan lifecycle

1. **Applicant** registers, completes a profile (ID and bank details are encrypted), starts a draft, uploads documents, submits.
2. **Admin** allocates the application to a consultant.
3. **Consultant** verifies documents (or rejects them and requests replacements), completes the income and expense assessment, and recommends approve, decline or escalate.
4. **Approver** (an admin or consultant with an approval limit, never the person who assessed or recommended it) approves within their limit and an offer is issued, or declines.
5. **Applicant** reviews the offer and signs the agreement by typing their full name.
6. **Finance** verifies the beneficiary bank details, a maker records the transfer with proof of payment, and a different checker verifies it. The loan and repayment schedule are then created.
7. **Finance** records repayments, which are allocated to the oldest instalment, and a second officer reconciles them. The loan settles when fully paid.

Roles and what each can see are enforced on the server. Applicants only ever see their own records.

## Setup notes
- Generate the encryption key: `php bin/generate-key.php` and put the APP_KEY line in .env. Back it up separately.
- Products start switched off with no rates. Set limits, rates and fees in Admin > Loan products. Nothing is published on the public site.
- Cron (daily): `php bin/expire-offers.php` expires offers that were not accepted in time.
- Afrihost PHP settings: upload_max_filesize at least 6M and post_max_size at least 8M (cPanel > MultiPHP INI Editor).
- Sample product values in Docker are test numbers, not company rates.
- Tests: `docker compose exec web php tests/loan_flow.php` runs the whole lifecycle. Run the test scripts one at a time, not in parallel.

## Local test accounts (Docker only)

Sign in at http://localhost:8180/login. Password for every account: `ChangeMe!12345`. They are created by `bin/seed.php`, which refuses to run when `APP_ENV=production`.

| Portal | Email | Notes |
|---|---|---|
| Applicant | applicant@easyloans.local | Sample applicant with no profile yet |
| Consultant | consultant@easyloans.local | No approval authority |
| Consultant | consultant2@easyloans.local | Approval limit R15 000 |
| Administrator | admin@easyloans.local | Approval limit R500 000 |
| Administrator | admin2@easyloans.local | Approval limit R100 000. A second administrator account for testing |
| Finance | finance@easyloans.local | Use as the maker |
| Finance | finance2@easyloans.local | Use as the checker and reconciler |

Other local tools: mail inbox http://localhost:8125 (every email the app sends, including confirmation and reset links), database http://localhost:8181, fake Google at http://localhost:8195. "Continue with Google" shows a picker of test Google accounts.

## Tests

Run them one at a time, in this order. Together they cover about 300 checks.

```
docker compose exec web php tests/auth_smoke.php      # sign-in, Google, I'm not a robot
docker compose exec web php tests/website_smoke.php   # public website and enquiry form
docker compose exec web php tests/account_flow.php    # email verification, password reset, API, reminders
docker compose exec web php tests/loan_flow.php       # the whole loan lifecycle
```

GitHub Actions runs all four on every push and pull request (`.github/workflows/ci.yml`).

## Deployment

`.github/workflows/deploy.yml` deploys to Afrihost by FTP after the tests pass, then checks the live site. It only runs when you start it (Actions > Deploy Easy Loans to Afrihost > Run workflow), never on push, and it does not run any database scripts. Setup steps, secrets and rollback are in `docs/DEPLOYMENT.md`.

## Features added since the first release

- Email confirmation and password reset (links are one-time, hashed in the database, and expire).
- Signed agreements as PDF (needs `composer install`, which the deploy workflow does).
- Administrators have full access and change products, approval limits and roles directly. Consultants and finance officers cannot, but can send change requests that an administrator approves or rejects.`n- Public loan calculator (`/calculator`) that uses the products an administrator has switched on. Interest can be quoted per month or per year, and the initiation fee can be added to the loan or charged on top.
- Repayment reminders and overdue notices (`bin/send-reminders.php`, daily cron).
- Public API: `GET /api/v1/public/products`, `POST /api/v1/public/enquiries`, and read-only applicant endpoints under `/api/v1/applicant/`.
- SMTP email sending, with a local mail catcher in Docker.

## Not built yet
SMS notifications, more than one business per applicant, and the remaining API groups in the specification (consultant, credit, finance, admin).