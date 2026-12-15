# Deploying Easy Loans to Afrihost

Deployment follows the EasyQuote and NkazTech approach: GitHub Actions checks the code, uploads it by FTP to Afrihost cPanel hosting, then checks the live site. **Deployment is manual:** pushing code never deploys, you start it yourself (see below). **Database scripts are applied by hand**; the deployment never touches the database.

## One-time setup on Afrihost (cPanel)

1. **Domain and folder.** The domain is served from `public_html` (`/home/<user>/public_html`, FTP path `/public_html/`), and the whole project is uploaded there. Any other folder in the account, such as an empty `example.com` folder, is not used.
   - Best, if cPanel allows it: set the domain's document root to `public_html/public` (cPanel > Domains > Manage).
   - If cPanel will not let you change it, leave the document root as `public_html`. That is fully supported: the `.htaccess` in the project root sends every request to `public/` and blocks `app`, `config`, `storage`, `vendor`, `bin`, `tests`, `docs` and hidden files such as `.env`. It was tested against a copy of the app served from the project root: the site and assets load, every private path returns 403 or 404, and the AutoSSL `.well-known` check files stay reachable.
2. **PHP.** MultiPHP Manager: PHP 8.2 or newer. MultiPHP INI Editor: `upload_max_filesize = 6M`, `post_max_size = 8M`. Extensions: pdo_mysql, mbstring, curl, gd, fileinfo, openssl.
3. **Database.** MySQL Databases: create a database and a user with all privileges, and add the user to the database. Note the prefixed names (for example `acct_easyloans`).
4. **Mailbox for sending email.** Email Accounts: create `noreply@example.com` (or any mailbox you prefer). Use its SMTP details in `.env`. Add SPF and DKIM for the domain (Email Deliverability in cPanel).
5. **FTP account** limited to the site folder (cPanel > FTP Accounts). Use FTPS if available.
6. **Create `.env` on the server once** (File Manager), at `/public_html/.env`, based on `.env.example`. The deployment never uploads or overwrites it. It is blocked from the web by the project `.htaccess`; check that `https://www.example.com/.env` gives 403 (see the checks at the end).
   - `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://www.example.com`
   - database settings from step 3 (`DB_HOST=localhost`, `DB_PORT=3306`)
   - `APP_KEY`: generate with `php bin/generate-key.php` on any machine. Keep a copy somewhere safe, separate from the database. If it is lost, stored ID and bank numbers cannot be read.
   - SMTP settings from step 4 (`MAIL_TRANSPORT=smtp`)
   - `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `RECAPTCHA_SITE_KEY`, `RECAPTCHA_SECRET_KEY` (see the README)
7. **Cron jobs** (cPanel > Cron Jobs). Use the PHP path cPanel shows (for example `/usr/local/bin/ea-php82`):
   - Daily 07:00: `/usr/local/bin/ea-php82 /home/<user>/public_html/bin/send-reminders.php`
   - Daily 01:00: `/usr/local/bin/ea-php82 /home/<user>/public_html/bin/expire-offers.php`

## Database: applied manually

The SQL files in `database/` stay in the repository and are **not uploaded** to the server. Apply them with phpMyAdmin (select the database, then **Import**, or paste into the **SQL** tab).

**First time:** run every file in `database/migrations/`, in number order, `001` to the last one.

**Every later release:** run only the migration files that are new since the last release, in order. Release notes (the commit list) show which numbers were added. Never edit a migration that has already been applied; add a new numbered file instead.

Write migrations so the old code keeps working until the new files are uploaded: add columns and tables, and do not drop or rename in the same release. Apply the new SQL first, then deploy.

**Company and branding:** migration `020_create_settings.sql` adds the settings table and is imported by hand in phpMyAdmin like the others. Uploaded logos and icons are stored in `storage/branding/`, which is excluded from deploys and must stay writable by the web server, like `storage/documents`.

**First administrator:** after the migrations, create one administrator with `database/seeders/first_admin.sql`.
1. On your own computer: `docker compose exec web php bin/hash-password.php --admin you@example.com First Last` and type a long password when asked.
2. It prints a ready-made SQL statement containing a password hash, not the password. Paste it into phpMyAdmin > SQL and run it. It does nothing if an administrator already exists.
3. Sign in. Administrators have full access: you change loan products, approval limits and roles directly. Consultants and finance officers send change requests that you approve under Admin > Change requests.

## One-time setup on GitHub

Repository **Settings > Secrets and variables > Actions**:

| Name | Type | Value |
|---|---|---|
| `FTP_HOST` | secret | Afrihost FTP host |
| `FTP_USER` | secret | FTP user from step 5 |
| `FTP_PASS` | secret | FTP password |
| `FTP_SERVER_DIR` | secret | `/public_html/` (with both slashes) |
| `SITE_URL` | variable | `https://www.example.com` |

Create an environment called `production` (Settings > Environments). Add required reviewers there if you want a person to approve each deployment.

## How to deploy`n`nGitHub > Actions > **Deploy Easy Loans to Afrihost** > **Run workflow**. Leave `ref` empty to deploy the latest `main`. Every push and pull request still runs the checks and tests (`ci.yml`), so you can see whether `main` is healthy before you deploy. If you want a person to confirm each deployment, add required reviewers to the `production` environment.`n`n## What a deployment does

1. **CI** (`ci.yml`): PHP syntax check, then the full test suite in Docker (login and Google sign-in, public website, accounts and API, the whole loan lifecycle). It runs again at the start of a deployment, and a failure stops the deployment.
2. **Build:** `composer install --no-dev` so the PDF library is included, and a `VERSION` file with the commit.
3. **Upload** by FTP. Only changed files are sent after the first run. `.env`, uploaded documents, logs and cache are never touched. The `database/` folder, `bin/migrate.php`, `bin/seed.php`, tests, docs and Docker files are not uploaded.
4. **Smoke test:** the live `/api/v1/public/health` must report the commit that was just deployed, and the home, loans and login pages must load.

## Rolling back

Actions > Deploy Easy Loans to Afrihost > Run workflow, and enter an earlier commit or tag in `ref`. Files go back to that version. The database is not changed, so keep migrations backward compatible.

## Backups

cPanel Backup (daily database dump) and a weekly copy of `storage/documents` to somewhere off the server. The documents and the `APP_KEY` are the two things that cannot be rebuilt.

## Checks after the first deployment

- `https://www.example.com/api/v1/public/health` shows `"status":"ok"` and the commit.
- These all return 403 or 404, never a file or listing: `/.env`, `/app/Core/Router.php`, `/config/company.php`, `/storage/`, `/vendor/autoload.php`, `/composer.json`.
- Register a test applicant: the confirmation email arrives, and the Google button and "I'm not a robot" box appear on the sign-in page.
- Sign in as the administrator, open Admin > Loan products, and enter the company's verified rates and limits. The website loan calculator shows a product only once you switch it on.
