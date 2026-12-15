# Easy Loans: product plan

Easy Loans is a NkazTech product: a loan management system with an optional public website, licensed to
lenders. It starts from the OLUDNAM INVESTMENT HOLDINGS code, imported from `sibonisozungu/oludnam` at
commit `0fb5b32`. OLUDNAM is the first customer.

## Decisions made

| Topic | Decision |
|---|---|
| Deployment model | One install per lender: own domain, own MySQL database, own `.env`. No multi-tenancy. |
| Code ownership | This repo is the product. Customers run it with their own settings, not their own copy of the code. Fixes are made once, here. |
| First customer | OLUDNAM. Its branding and content move out of the code into settings for its install. The `oludnam` repo stops receiving feature work once OLUDNAM runs on Easy Loans. |
| Stack | Unchanged: PHP 8.2, MySQL, own MVC, vanilla CSS, dompdf through Composer, cPanel/FTP hosting. |
| Database changes | Applied by hand in phpMyAdmin, as now. Deploys are manual (`workflow_dispatch`). |

## Open decisions

These need an answer before the phase that depends on them.

1. **Licence enforcement (phase 6).** Online check against a NkazTech server, or an offline signed key with an expiry date?
2. **Licence expiry behaviour (phase 6).** Warning banner, read-only portal, or full lock? Applicants must still be able to see their loans and repayments, whatever is chosen.
3. **Billing model (phase 6).** Once-off licence plus support, or monthly subscription?
4. **NkazTech credit (phase 1).** Always shown, or removable on a higher licence tier?
5. **Product name (phase 1).** "Easy Loans" for the product and the admin screens, with the lender's brand on everything customers see?
6. **Lender-specific rules (phase 4).** Which rules differ per lender and so must become settings? Candidates: maker-checker on payouts, the second person on repayments, workload allocation, offer expiry days, reminder days, the required documents per loan type.

## What is OLUDNAM-specific today

From a scan at import (case-insensitive "oludnam"):

| Area | Files |
|---|---|
| Company facts | `config/company.php` (name, tagline, email, phone, address, WhatsApp, NCR number, developer credit) |
| Website content | `resources/views/website/about.php` (founder, office photos), `home.php`, `contact.php`, `config/businesses.php` (group businesses), `config/faq.php`, `config/loans.php` (loan type copy) |
| Images | `public/assets/images/`: `logo.png`, `email-logo.png`, `favicon.png`, `apple-touch-icon.png`, `og-image.png`, `founder.jpg`, `office-1.jpg`, `office-2.jpg`, `oludnam-hr.jpg`, `mandulo.jpg` |
| Brand colours | `public/assets/css/app.css` (`--blue`, `--navy` and the palette derived from the OLUDNAM logo) |
| Code | `WebsiteController.php` (8 references), `EmailTemplate.php` (4), `TokenService.php` (3), `Mailer.php` (3), `AuthController.php` (3), `NotificationService.php` (2), `layouts/public.php` (3), `layouts/app.php` (2), `PublicApiController.php`, `CalculatorController.php`, `ContactController.php`, `auth/login.php`, `Session.php` (cookie name `oludnam_session`), `theme.js` and `app.js` (local storage key `oludnam-theme`) |
| Dev and tooling | `bin/seed.php` (7), `bin/hash-password.php`, `docker-compose.yml` (database, user and container names), `.env.example`, `.github/workflows/deploy.yml`, tests (`@oludnam.local` accounts) |
| Docs | `README.md`, `docs/SPECIFICATION.md`, `docs/DEPLOYMENT.md` |
| Legal text | Agreement body in the offer and agreement services, `website/privacy.php`, `website/terms.php`, disclaimer page |

## Phases

Each phase ends with all four test suites passing (`auth_smoke`, `website_smoke`, `account_flow`, `loan_flow`) and screenshots at 1280px and 390px of the pages it touched.

### Phase 0: Baseline (small)

- Commit the import as-is: "Import from oludnam 0fb5b32".
- Change the Docker ports so this stack can run next to the `oludnam` stack (for example web 8180, Mailpit 8125, phpMyAdmin 8181, mock Google 8195), and rename the Compose project, database, user and containers from `oludnam` to `easyloans`.
- Rename dev accounts from `@oludnam.local` to `@easyloans.local` in the seed and tests.
- Rename the session cookie and theme storage key to neutral names.
- **Check:** the stack starts beside the OLUDNAM stack and all tests pass.
- **Status:** done.

### Phase 1: Branding settings (medium)

- Migration: a `settings` table (key, JSON value, updated_by, updated_at) and a `Settings` service with a request cache. `company()` reads settings first, then falls back to `config/company.php` defaults.
- Admin page **Company and branding**:
  - legal name, short name, tagline;
  - email, phone, WhatsApp, website, physical address (with map on or off), registration number, NCR number;
  - logo upload (PNG or JPG, size and type checked) that generates the portal logo, email logo, favicon, Apple touch icon and social share image with GD;
  - brand colour picked automatically from the logo, with a manual colour picker and a contrast check against white and navy text.
- Theme: the CSS keeps its variables, and the layouts print a small `<style>` block overriding `--blue`, `--blue-hover`, `--cyan`, `--navy` and the related variables from the brand colour. The dark theme derives from the same colour.
- Replace every hard-coded company reference in code, emails, the agreement PDF and JSON-LD with settings.
- Neutral default branding ("Your Company", a placeholder logo, a neutral blue) so a fresh install looks finished.
- **Check:** a grep for "oludnam" in `app/`, `resources/`, `public/` and `config/` finds nothing. Changing the logo and colour in the admin page changes the website, portal, emails and PDF without a deploy.
- **Status:** done. Settings overrides and agreement-PDF branding are in. The colour is served as /brand/theme.css (not an inline <style> block) because the CSP blocks inline styles.

### Phase 2: Website content (medium)

- Content settings for the home hero, About text, founder or leadership section (name, title, photo, bio), office photos, group businesses, FAQ entries and loan type descriptions. These move from `config/*.php` and the views into the database.
- On/off switches per section: founder, group businesses, office gallery, calculator, map, WhatsApp button.
- Option to run **portal only**: the public site redirects to login, keeping the legal pages.
- Image uploads for content use the same checks as the logo.
- **Check:** a fresh install with no content shows a clean site with no empty sections.

### Phase 3: Legal and message templates (medium)

- Editable templates with placeholders (`{company.name}`, `{loan.amount}`, `{applicant.name}` and so on) for:
  - the loan agreement (snapshot rules unchanged: the signed copy stores the rendered text);
  - the privacy policy, terms and disclaimer pages;
  - email subjects and bodies for each notification.
- A preview with sample data, and a version history so the text of any past agreement is known.
- Defaults are neutral drafts marked "Have your legal adviser review this".
- **Check:** an agreement signed before a template change still shows the old text.

### Phase 4: Per-lender rules (small to medium, after open decision 6)

- Settings for the rules each lender may run differently.
- Defaults match today's OLUDNAM behaviour.
- **Check:** tests cover each setting both on and off.

### Phase 5: Setup wizard (medium)

- First run (no admin exists and the wizard is not finished): a `/setup` wizard that:
  1. checks PHP version, extensions, writable `storage/`, the database connection and the `APP_KEY`;
  2. lists the migrations that are not yet applied, and prints them for manual import in phpMyAdmin (no automatic migration, in line with the manual database rule);
  3. creates the first administrator;
  4. collects the phase 1 branding.
- The wizard locks itself once finished. `database/seeders/first_admin.sql` stays as a fallback.
- **Check:** a fresh database and empty `.env` values reach a working, branded site through the wizard alone.

### Phase 6: Licensing (medium, after open decisions 1 to 3)

- A licence key in `.env` or settings, holding the lender name, domain, expiry date and tier, signed with a NkazTech private key. The app checks it with the public key.
- Expiry behaviour as decided. The admin dashboard shows licence status and days left.
- If an online check is chosen: a daily cron call to a NkazTech endpoint, with a grace period when the server cannot be reached.
- NkazTech credit in the footers, as decided in open decision 4.
- **Check:** tests for a valid key, an expired key, a wrong domain and a tampered key.

### Phase 7: OLUDNAM migration (small)

- An OLUDNAM settings seed (SQL for phpMyAdmin) holding its branding, content, images and current legal text, taken from the `oludnam` repo.
- The OLUDNAM deploy workflow points at this repo, with the same `production` environment secrets.
- Run the screenshot comparison against the live OLUDNAM site before switching.
- Archive the `oludnam` repo once the switch is done.
- **Check:** the OLUDNAM site on Easy Loans looks and behaves the same as before.

### Phase 8: Product docs (small)

- `README.md` and `docs/` for the product: features, installation per lender, upgrade steps (which migrations to import), licensing, and a customer onboarding checklist.

## Not in scope (for now)

- Multi-tenancy (many lenders in one install).
- SMS (left out in the original build).
- A NkazTech admin console for managing licences across customers. This is only needed if online licensing is chosen, and would be a separate project.

## Carried over from OLUDNAM

- NCA compliance: the product must not publish rates or NCR claims a lender has not verified. Each lender is responsible for its own NCR registration and for staying within the NCA rate and fee caps. Product defaults must not suggest otherwise.
- Known gap: an early settlement payment does not close the loan, because the payment is applied as a normal repayment and the waived future interest and fees still show as owing. A fix was proposed and not yet built: a "settlement payment" option that writes off the remaining future interest and fees and settles the loan.
- The agreement PDF is locked with the applicant's ID number, but dompdf only supports 40-bit encryption. Stronger encryption needs a different PDF library.
