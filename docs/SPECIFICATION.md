> Historical note: this is the original OLUDNAM specification, kept for reference. Easy Loans diverges from it (neutral branding, per-customer logo and colours).

# OLUDNAM INVESTMENT HOLDINGS
## Corporate Website and Loan Management System: Technical Specification

| | |
|---|---|
| Company | OLUDNAM INVESTMENT HOLDINGS |
| Tagline | Driven by Growth. Defined by Success. |
| Website | www.oludnam.co.za |
| Email | investment@oludnam.co.za |
| Telephone | +27 63 507 0115 |
| Stack | Standalone PHP 8.2+ application, MySQL, Afrihost Linux hosting |
| Dependencies | No WordPress, no CMS |
| Reference project | `C:\Projects\NkazTech\nkaztech\easy-quote` (EasyQuote, same host, same author). See section 11. |

---

## 1. System scope

One integrated application with four components, one database and one hosting environment.

| Component | Purpose |
|---|---|
| Public website | Company information, loan products, enquiries, entry to applications |
| Applicant portal | Applications, uploads, tracking, offers, agreements, repayments |
| Consultant portal | Application processing, verification, assessments |
| Admin and finance portals | Management, approvals, payments, reconciliation, reporting |

## 2. Public corporate website

The website is a formal deliverable. It uses the same application, design system, database and service layer as the portals.

### 2.1 Navigation
Home | About Us | Our Loans | How It Works | Contact Us | Login | Apply Now

### 2.2 Pages

| Page | Content |
|---|---|
| Home | Hero section, company introduction, personal and business loan highlights, application process overview, benefits, FAQ, Apply Now calls to action |
| About Us | Background, vision and mission, values, business philosophy, corporate identity |
| Our Loans | Personal, Emergency, Business, Short-Term and Long-Term loans. Eligibility, required documents, Apply Now links |
| How It Works | Register, apply, upload documents, assessment, decision and offer, agreement and disbursement |
| Contact Us | Contact details, enquiry form, business email, telephone. Office address only once confirmed |
| Privacy Policy | POPIA-aligned notice |
| Terms and Conditions | Site and application terms |
| FAQ | Common questions |
| Login and registration | Entry to the applicant portal |
| Application entry point | Redirects to registration or the applicant dashboard |
| Disclaimer and credit disclosures | Site disclaimer and applicable credit disclosures |

### 2.3 Homepage direction
- Heading: "Your Financial Growth Starts Here."
- Sub-heading: "Finance solutions designed to support your personal ambitions and business goals."
- Tagline: "Driven by Growth. Defined by Success."
- Two product cards: Personal Loans (finance for personal needs) and Business Loans (finance for business needs).
- Call to action: "Explore our financial solutions".

### 2.4 Content restrictions
The site must not publish any of the following until verified and approved by the company:
- interest rates or fees
- loan limits
- guaranteed-approval claims
- NCR registration details
- payout-time promises

These values are held as unpublished configuration and render only when an administrator marks them verified.

### 2.5 SEO
Per-page title and meta description, Open Graph tags, generated `sitemap.xml` and `robots.txt`, and clean URLs.

## 3. Applicant portal
- Register, verify email, log in, reset password.
- Manage personal and business profiles.
- Apply for personal and business loans. Save and resume drafts.
- Upload ID, proof of address, bank statements and payslips. For businesses, upload registration and financial documents.
- Track application progress and respond to document requests.
- Receive decisions and offers. Review and accept agreements.
- View disbursement information. Track repayments and request settlement figures.
- Message consultants securely.

## 4. Consultant portal
- Personal dashboard and assigned application queue.
- Applicant profile and document access.
- Document verification checklist.
- Income and expense review and affordability assessment.
- Internal notes, applicant messaging, additional document requests.
- Recommendation and escalation.
- Application history and turnaround reports.

## 5. Admin and finance portals

### 5.1 Administrator
- Manage users, roles, applicants and consultants.
- Configure loan products and eligibility.
- Allocate applications and monitor approval pipelines.
- Configure approval authority.
- Manage agreements and reporting.
- Access audit logs and system settings.

### 5.2 Finance officer
- View approved loans awaiting payment.
- Verify beneficiary banking details.
- Record manual bank transfers, upload proof of payment, record bank references.
- Verify disbursements through maker-checker (the person who captures a disbursement cannot be the person who verifies it).
- Record and reconcile repayments.
- Generate statements and settlement records.

## 6. Technical architecture

| Layer | Implementation |
|---|---|
| Hosting | Afrihost Linux (cPanel shared hosting) |
| Web server | Apache with `.htaccess` |
| Backend | PHP 8.2+ |
| Database | MySQL, accessed through PDO with prepared statements and real (non-emulated) prepares |
| Frontend | HTML, vanilla CSS design system (tokens, no framework), vanilla JavaScript, inline SVG icons. Changed from Bootstrap 5 to follow EasyQuote: no CDN dependency, strict CSP. |
| Architecture | Custom PHP MVC |
| API | Custom REST API |
| Authentication | Secure PHP sessions, bcrypt or Argon2id password hashes |
| Document storage | Private storage outside the web root |
| Notifications | SMTP and SMS integration |
| PDF | dompdf (agreements, statements, settlement letters) |
| Version control | Git |

### 6.1 Application structure

```
oludnam/
├── app/
│   ├── Controllers/  Models/  Repositories/  Services/
│   ├── Middleware/   Validators/  Helpers/
├── config/
├── database/
│   ├── migrations/      numbered SQL files, e.g. 001_create_users.sql
│   └── seeders/
├── public/              the only web-accessible directory
│   ├── index.php        front controller
│   └── assets/ (css, js, images)
├── resources/views/     website, applicant, consultant, admin, finance
├── routes/              web.php, api.php
├── storage/             documents, logs, cache (outside web root, denied by Apache)
├── tests/
├── vendor/
├── composer.json
├── .env                 never committed
└── README.md
```

### 6.2 Hosting notes (Afrihost)
- **Document root.** The domain's document root must point at `public/`. If cPanel cannot change it, place the application one level above `public_html`, and put only the contents of `public/` in `public_html`.
- **Composer.** Shared hosting may not give SSH access. Run `composer install --no-dev` locally and deploy `vendor/` by FTP or Git.
- **Database.** cPanel prefixes database and user names (for example `account_oludnam`). Use the prefixed names in `.env`.
- **Cron.** Overdue-instalment checks, reminders and daily reports run from cPanel cron jobs that call CLI scripts.
- **Mail.** Use authenticated SMTP from the `oludnam.co.za` domain, with SPF, DKIM and DMARC set. PHP `mail()` is a fallback only.
- **Limits.** Confirm PHP version, `upload_max_filesize`, `post_max_size` and `max_execution_time` before Phase 4.

## 7. Database and API

### 7.1 Entities
Users, roles and permissions. Applicants and businesses. Loan products and eligibility rules. Applications and status history. Employment and financial information. Documents and verification history. Assignments and assessments. Approval decisions and approval authority. Offers and agreements. Loan accounts and repayment schedules. Disbursements and repayments. Messages and notifications. Enquiries. Audit logs. Settings.

Conventions:
- Money is stored as `DECIMAL(15,2)` in ZAR, never as floating point.
- Tables use `utf8mb4` and have `created_at` and `updated_at`.
- Schema changes are numbered SQL migrations, applied in order and tracked in a `migrations` table.
- Status changes and financial events are append-only history rows.

### 7.2 REST API
Base URL: `https://www.oludnam.co.za/api/v1/`

| Group | Responsibility |
|---|---|
| `/auth` | Registration and authentication |
| `/public` | Public enquiries and approved product information |
| `/applicant` | Applicant profile and applications |
| `/applications` | Application lifecycle |
| `/documents` | Uploads and reviews |
| `/consultant` | Consultant operations |
| `/credit` | Assessments and approvals |
| `/loans` | Loan accounts and agreements |
| `/finance` | Disbursement and repayment |
| `/admin` | Administration and reporting |

The public API exposes only approved public information. All other endpoints require authentication and a role permission check. Responses are JSON with a consistent error envelope. State-changing requests require a CSRF token.

## 8. Security, privacy and audit

Controls adopted from the reference project, extended for lending data:

- **Sessions.** HttpOnly, Secure, SameSite cookies. Strict mode. Idle timeout, absolute lifetime (12 hours), and session ID rotation every 15 minutes and on login.
- **Login protection.** Throttling after 5 failed attempts in 15 minutes. CAPTCHA on public forms (registration, enquiry, password reset).
- **CSRF.** Token on every state-changing request.
- **Headers.** CSP, `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, HSTS.
- **Authorisation.** Role-based access, enforced in middleware and again in services. Applicants can only reach their own records.
- **Uploads.** Check MIME type by content, allow-list extensions, enforce size limits, rename to random names, store outside the web root, and serve only through an authenticated controller that checks ownership or role. Optional malware scan.
- **Sensitive data.** ID numbers and bank account numbers are encrypted at rest with a key held in `.env`. They are masked in the UI and excluded from logs.
- **Audit log.** Records who did what, when and from which IP, for logins, status changes, approvals, disbursements and settings. Rows are never edited or deleted.
- **Maker-checker.** Disbursements and repayment reconciliation need a second finance officer. Administrators have full access and change products, roles and approval limits directly; other staff send change requests that an administrator approves.
- **POPIA.** Consent capture at registration, a privacy notice, a retention schedule, and data subject access and deletion handling. Confirm retention periods with the company's legal adviser.
- **Backups.** Daily database dump and weekly document backup, kept off the host.

## 9. Application lifecycle

`Draft → Submitted → Documents Pending → In Review → Assessment → Approval → Offer Issued → Offer Accepted → Agreement Signed → Awaiting Disbursement → Disbursed → Active → Settled`

Terminal and side states: Declined, Withdrawn, Expired, Written Off, In Arrears.

Each transition is validated by a service, checks the actor's role, writes a status-history row and an audit entry, and may send a notification.

## 10. Development milestones

| Phase | Deliverables | Duration |
|---|---|---|
| 1 | Afrihost setup, PHP MVC foundation, MySQL, migrations, auth core | 2 weeks |
| 2 | Public corporate website | 2 weeks |
| 3 | Registration and applicant portal | 2 weeks |
| 4 | Document management | 1 week |
| 5 | Consultant and admin portals | 2 weeks |
| 6 | Credit assessment and approvals | 2 weeks |
| 7 | Agreements, disbursements and repayments | 2 weeks |
| 8 | Testing, security and deployment | 1 week |
| | **Build total** | **14 weeks** |
| | Contingency for requirements approval, content sign-off and hosting issues | 3 weeks |
| | **Indicative calendar total** | **17 weeks** |

The original draft stated 17 weeks but its phases summed to 14. The extra 3 weeks are treated here as explicit contingency. Delivery depends on requirements approval, hosting capacity and receipt of the company's lending policies.

## 11. Lessons taken from the EasyQuote reference project

EasyQuote (`C:\Projects\NkazTech\nkaztech\easy-quote`) is a flat-file PHP and MySQL application already running on Afrihost cPanel hosting.

| Area | EasyQuote practice | Use in OLUDNAM |
|---|---|---|
| Hosting | Afrihost cPanel, subdomain document root, phpMyAdmin import, FTP or File Manager deploy (`DEPLOYMENT.md`) | Same process. Use the `public/` document root described in 6.2. |
| Database access | PDO, `utf8mb4`, exceptions on, emulated prepares off (`db.php`) | Same settings. |
| Sessions | Hardened cookies, idle and absolute timeouts, ID rotation, login throttling (`auth.php`) | Reuse the same limits and move them into `Middleware`. |
| Security headers | CSP, HSTS, nosniff, Referrer-Policy in `.htaccess`, Referrer-Policy `no-referrer` on tokenised pages | Same, in PHP. CSP allows only self, Google Fonts, and reCAPTCHA when enabled. |
| Bot protection | Google reCAPTCHA on public forms | Same on registration and enquiry forms. |
| Migrations | Numbered SQL files in `migrations/`, blocked from the web | Same naming. Add a `migrations` tracking table, because EasyQuote applies them by hand. |
| PDF | Vendored dompdf with a writable temp directory, blocked from the web | Same for agreements and statements. |
| Email | `mail()` with `-f` envelope sender, optional Brevo API | Use SMTP first. Keep Brevo as an optional transport. |
| Config | `config.php` with `.example` templates, secrets files denied in `.htaccess` | Use `.env` plus `.env.example`, and keep `.env` outside the web root. |
| Payments | PayFast integration | Not needed. Disbursements and repayments are recorded manually. Revisit if online card or EFT repayments are wanted later. |
| Tenancy | Multi-tenant | Not needed. OLUDNAM is single-tenant. |

Differences from EasyQuote: OLUDNAM uses MVC with Composer and a `public/` front controller, where EasyQuote has no framework, no Composer and many top-level PHP files. EasyQuote's dependency-free approach suits shared hosting, so keep Composer packages few and commit or deploy `vendor/`.

## 12. Final scope

| Component | Included |
|---|---|
| Corporate website, about and company information | Yes |
| Loan product pages | Yes |
| Enquiry and contact forms | Yes |
| Applicant registration | Yes |
| Personal and business loan applications | Yes |
| Secure document uploads | Yes |
| Applicant tracking | Yes |
| Consultant workspace | Yes |
| Admin dashboard | Yes |
| Credit assessment and approval workflow | Yes |
| Loan agreements | Yes |
| Manual disbursements | Yes |
| Repayment management | Yes |
| Management reporting | Yes |
| Audit and security | Yes |

Final technical direction: one custom PHP MVC application, one MySQL database, one Afrihost Linux hosting environment, one unified OLUDNAM digital platform.

## 13. Open items

| # | Item | Owner |
|---|---|---|
| 1 | NCR registration number and credit provider disclosures (required wording and placement) | Company |
| 2 | Verified interest rates, fees, loan limits and terms per product | Company |
| 3 | Lending policy: affordability rules, approval authority levels, collections process | Company |
| 4 | Office address | Company |
| 5 | SMS provider and sender ID | Company and developer |
| 6 | Logo, brand colours, photography and approved copy | Company |
| 7 | Retention periods and POPIA information officer details | Company and legal adviser |
| 8 | Whether cPanel allows changing the document root, and whether SSH is available | Developer |
| 9 | Agreement templates reviewed against the National Credit Act | Legal adviser |
| 10 | Whether online repayments (card or instant EFT) are wanted later | Company |
