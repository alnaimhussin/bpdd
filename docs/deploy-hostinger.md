# Deploy BPDD to Hostinger from GitHub

This guide takes the repository from GitHub to a live Hostinger site. It assumes
the app lives at the domain root, e.g. `https://bpdd.basilan.gov.ph/`.

## 1. What you need

- A Hostinger plan with **PHP 8.2 or newer**, **MySQL**, and either **SSH** or
  **SSH** access (recommended) or FTP.
- The domain or subdomain already pointed at Hostinger.
- A GitHub repository containing this project.
- The GitHub repository must not contain `.env` (it is git-ignored).

Hostinger Business/Cloud/VPS plans provide SSH. SSH is strongly recommended for
the first setup and for the included deployment workflow.

## 2. Push the project to GitHub

From the project folder:

```bash
git remote add origin https://github.com/<your-account>/<your-repo>.git
git branch -M main
git push -u origin main
```

If the repository already exists, replace the remote URL and push.

## 3. Create the Hostinger database

In **hPanel → Databases → MySQL Databases**:

1. Create a database, e.g. `u123456_bpdd`.
2. Create a database user with a strong password.
3. Give the user all privileges on that database.
4. Record the host (usually `localhost`), database name, user and password.

The database tables use the `bpdd_` prefix; the app sets that automatically.

## 4. Configure the live `.env`

On the server, create `.env` in the application root (not in `public_html` if you
can set the domain root; otherwise in `public_html`). Start from
`env.production.example` in this repository and change:

```ini
CI_ENVIRONMENT = production
app.baseURL = 'https://your-domain.example/'
app.forceGlobalSecureRequests = true

database.default.hostname = localhost
database.default.database = u123456_bpdd
database.default.username = u123456_bpdd
database.default.password = 'the-strong-password'
database.default.DBDriver = MySQLi
database.default.port = 3306
database.default.charset = utf8mb4
database.default.DBCollat = utf8mb4_unicode_ci

encryption.key = hex2bin:...
session.cookieSecure = true
session.cookieHTTPOnly = true
session.cookieSameSite = 'Lax'
```

Generate a fresh encryption key locally:

```bash
php -r "echo 'hex2bin:' . bin2hex(random_bytes(32)) . PHP_EOL;"
```

Never copy the local development key or the local `.env` to production.

## 5. Deploy the code

### Option A — GitHub Actions over SSH (recommended)

The repository includes:

- `.github/workflows/deploy.yml` — deploys `main` over SSH (rsync), writes the
  production `.env`, runs migrations and smoke-tests `/login`;
- `.github/workflows/backup.yml` — runs `php spark bpdd:backup` nightly and
  copies the newest ZIP off the server as an artifact.

Add these **repository secrets** under **GitHub → Settings → Secrets and
variables → Actions → Secrets**:

| Secret | Value |
|---|---|
| `SSH_HOST` | Hostinger SSH host |
| `SSH_USERNAME` | Hostinger SSH username |
| `SSH_PRIVATE_KEY` | private key whose public key is in hPanel → Advanced → SSH Access |
| `SSH_HOST_KEY` | Hostinger's public host key, from `ssh-keyscan -p 65002 <host>` |
| `DB_DATABASE` | e.g. `u123456_bpdd` |
| `DB_USERNAME` | e.g. `u123456_bpdd` |
| `DB_PASSWORD` | database password |
| `ENCRYPTION_KEY` | `hex2bin:...` generated for production |

Optional **repository variables**:

| Variable | Default |
|---|---|
| `TARGET_DIR` | `domains/bpdd.basilan.gov.ph/public_html/` |
| `APP_URL` | `https://bpdd.basilan.gov.ph/` |
| `OFFSITE_BACKUP` | set to `off` to stop uploading backup artifacts |

The deploy workflow:

1. checks the secrets,
2. installs Composer production dependencies,
3. writes the production `.env` from the secrets,
4. syncs the app to Hostinger with rsync, excluding `.git`, `.github`, tests,
   docs, tools and `writable/`,
5. runs `php spark migrate` over SSH,
6. requests `/login` and fails if the site does not answer.

Create the `writable/` folders once on the server (step 6); they are never
overwritten by deployments. The backup ZIP contains database data and uploads,
so keep this repository and its Actions artifacts **private**.

### Option B — Hostinger Git deployment (VPS/Cloud)

In **hPanel → Advanced → Git** (or the equivalent on your plan):

1. Add the GitHub repository URL.
2. Choose branch `main`.
3. Set the deploy path to the application root (`public_html` for a root domain).
4. Add the Hostinger deploy key to the GitHub repository if it is private.

Then use SSH for the one-time setup:

```bash
cd ~/domains/your-domain.example/public_html
composer install --no-dev --optimize-autoloader
cp /path/to/your/env.production.example .env
# edit .env with the database details and a fresh encryption key
php spark migrate --all
```

## 6. First-run server setup

### Create writable folders

The web server must be able to write to:

```text
writable/cache
writable/debugbar
writable/logs
writable/session
writable/uploads
writable/backups
```

Set permissions (SSH):

```bash
mkdir -p writable/{cache,debugbar,logs,session,uploads,backups}
chmod -R 775 writable
```

On shared hosting where you only have File Manager, create the folders and set
permissions to `775`.

### Create the database tables

Preferred, with SSH:

```bash
php spark migrate --all
```

Without SSH, create a dump from the local working database and import it through
phpMyAdmin:

```bash
mysqldump -u root bpdd > bpdd.sql
```

Then import `bpdd.sql` into the Hostinger database. Do not import a dump that
contains local test accounts you do not want in production without reviewing it.

### Create the administrator account

```bash
php spark bpdd:create-admin
```

or sign in with the account already present in the imported database and change
its password immediately.

### Set up cron (optional, for reminders and mail)

```bash
php /home/u123456/domains/your-domain.example/public_html/spark bpdd:remind
php /home/u123456/domains/your-domain.example/public_html/spark bpdd:mail
```

Run them daily from **hPanel → Advanced → Cron Jobs**.

## 7. Domain, SSL and PHP version

1. In **hPanel → Websites**, set the domain document root to the folder that
   contains `index.php` and `.htaccess`. This repository is designed to serve
   from its root; the root `.htaccess` blocks `app/`, `system/`, `vendor/`,
   `writable/`, `.env` and the other private folders.
2. Set **PHP 8.3** (or 8.4) in hPanel.
3. Enable the free SSL certificate and force HTTPS.
4. Confirm `app.baseURL` uses the final HTTPS URL with a trailing slash.

## 8. Verify the live site

- `/login` loads over HTTPS.
- Sign in as the administrator.
- Dashboard counts and charts load.
- Enter a test observation, submit it, review and publish it.
- Open **Published tables**, a map and **Summary report**.
- Download a CSV/PDF.
- Check **Administration → Backups** if the account is a system administrator.
- Confirm `https://your-domain/.env` returns 403/404, not the file.

## 9. Updating the live site

Every push to `main` triggers the GitHub Action. After deployment:

- Database migrations are not run automatically. Run `php spark migrate --all`
  over SSH after pulling a release that contains migrations.
- If you do not have SSH, apply new migrations locally and import them, or run
  the equivalent SQL manually.
- Never deploy `.env`; keep it on the server only.

## 10. Troubleshooting

| Symptom | Likely cause |
|---|---|
| 500 on every page | PHP version below 8.2, missing `intl`/`mbstring`/`mysqli`/`zip`/`gd`, or `writable/` not writable |
| “Database connection error” | Wrong host/name/user in `.env`, or the DB user lacks privileges |
| 403 on `/exports` | Expected; the route is `export-approvals` and `exports/` is blocked |
| Login redirects back to login | `app.baseURL` or `session.cookieSecure` does not match HTTPS |
| Uploads fail | PHP `upload_max_filesize` / `post_max_size` too low; the repository `.htaccess` raises them where `php_module` is available |
| CSS/JS missing | `assets/` was not uploaded, or the document root is one level too deep |
| Migrations fail | The database user needs ALTER/CREATE rights, or the DB is not empty |

### Quick SSH health check

```bash
php -v
php spark migrate:status
php spark routes | head
tail -100 writable/logs/log-$(date +%F).log
```

## 11. Security checklist

- `.env` exists only on the server; never commit it.
- `CI_ENVIRONMENT=production` and `app.forceGlobalSecureRequests=true`.
- Fresh production `encryption.key`, not the development key.
- Database user limited to the BPDD database.
- `writable/` outside the public document root where the plan allows it;
  otherwise confirm the root `.htaccess` is active and blocks it.
- Delete the local `bpdd.sql` after import.
- Rotate SSH and database passwords if they were ever shared.
- Keep `vendor/` built by Composer; do not commit it.
- Enable Hostinger backups in addition to the in-app backup command.
