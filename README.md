# Basilan Provincial Development Data Bank (BPDD)

**PPDO Socio-Economic Profile and Planning Information System**

BPDD is a planning data repository for validated, source-attributed provincial development information. It is not a replacement for PSA, CBMS, DILG, national-agency, procurement, budgeting, accounting, or project-management systems.

## Operating documents

- [Handoff](handoff.md) — current state, ownership, known gaps and runbook
- [Live checklist](CHECKLIST.MD) — completed work separated from open work
- [Open gaps](GAPS.MD) — prioritised gap register with owners and next actions
- [Hostinger deployment guide](docs/deploy-hostinger.md)

## Current implementation

The initial increment provides a CodeIgniter 4.7.4 application shell, environment-driven MySQL/MariaDB connection, core catalogs and observation schema, six sector and cross-cutting tag records, a PPDO office and province-level geography placeholder without an invented PSGC code, first administrator bootstrap command, catalog/user administration with editable roles and office assignments, cross-cutting tag administration with indicator assignment, dashboard reminders for closing periods, unsent required tables and ageing reviews, printable PDF reports for published tables and observations, a restricted-data register limited to the administrator and data protection officer with audited exports, geography import (CSV or GeoJSON) and a boundary map, database and upload backups with a guarded CLI restore, export approvals for confidential and restricted downloads, an audit-log viewer, an email notification outbox, a project register with source documents, anonymous pages for published observations, tag filters on the observation list, office-scoped observation entry, revision snapshots, review/return/validation/publication actions, role and data-classification checks, sign-in throttling, audit events, framework error pages, CSV and Excel template/import/export with row-level validation and error reports, and a data-table module of administrator-defined questions with submission, review and publication.

The work is ready for deployment preparation. Remaining before go-live: production configuration, scheduled off-server backups and CI activation (see the deployment checklist below). Restricted-field encryption is available as an opt-in; key custody and rotation remain operational decisions.

## Data tables

Beyond single-value indicators, BPDD can hold matrix-shaped data: a table whose **columns are the questions** an office answers in each row, for one reporting period. Administrators define the table and its questions; the owning office fills it with a CSV generated from those questions.

1. **Administration → Table register → Add a table** — title, sector, supplying office, classification.
2. **Questions** — add columns one by one, or paste the headings from a document or spreadsheet and let the types be guessed. Each question has a heading, key, type, unit, required/total flags, optional bounds, list options, and help text.
3. **Office: Data tables → open the table** — choose the reporting period, download the template (CSV or Excel), upload the filled sheet, then **Check the sheet** before anything is saved. If the sheet's headings do not match the questions, a mapping screen lets each column be assigned to a question (required questions must be mapped) before the check runs. The check matches headings forgivingly, refuses unknown or missing required columns, validates every value against its type, and writes nothing unless the whole file passes. Rows can also be typed one at a time on the same screen.
4. Saved data can be exported as CSV or Excel, cleared, and is recorded with an upload history; supporting documents (PDF, Word, Excel, CSV, images) can be attached to the submission as evidence. The table must cite its source (name, optional link and notes) before it can be sent; sending it to PPDO locks the rows.
5. **Data reviews** — a reviewer validates or returns the table with a note; an approver publishes it. A submitter cannot validate its own table, and a validator cannot publish its own validation unless it is the system administrator. Each submission keeps a JSON snapshot of the rows it was reviewed on.
6. **Published tables** — under *Data services → Published tables*, published tables are readable by the permitted audience (public viewers see public; executives see public and internal; PPDO sees published tables at every classification). Tables published as `public` are also readable anonymously at `/published-tables`, with a CSV download and search.

### Totals, exports and tags

- A computed **TOTAL** row is a display/print aid. It is not stored as a data row and is **not included in CSV or Excel exports**; exports contain only the rows the office saved.
- A manually entered total row is a stored row and will export like any other row.
- Percentage totals are **unweighted averages**. There is no weight column or weighted-average formula; add one only if PPDO formally requires weighted shares.
- Cross-cutting tags apply to **indicators** only. Tables and indicators can be filtered by tag in the Summary report and on the Data dashboard’s table charts. Maps and projects are not tagged.

Changing a table's questions after it has submissions creates a **new version**, so earlier submissions stay readable against the shape they were filled with. A question can be linked to an indicator: when the table is published, each numeric value in that column becomes a **draft observation** for the linked indicator, which then goes through the normal observation review. Values are skipped when the indicator is not assigned to the office, the row has no geography, or the observation already exists.

## Requirements

- PHP 8.2 or later with `intl`, `mbstring`, `mysqli`, `zip`, and `gd` enabled (the last two for Excel workbooks);
- Composer 2;
- MySQL 8.0+ or a compatible MariaDB release with InnoDB and `utf8mb4`;
- HTTPS for any shared or production deployment.

For production, set `app.forceGlobalSecureRequests = true` and `session.cookieSecure = true` in `.env` after HTTPS has been configured.

## Local setup

1. Install dependencies in this directory with `composer install`.
2. Copy `env` to `.env`; set `app.baseURL` and the database host, database name, username, and password. Generate an application encryption key with `php spark key:generate`. Do not commit `.env`.
3. Create an empty database and grant the BPDD database user only the permissions needed for that database.
4. Ensure `writable/` and its cache, log, session, and upload directories are writable by the web-server account.
5. Run the schema migration with `php spark migrate`.
6. Set `BPDD_ADMIN_EMAIL`, `BPDD_ADMIN_NAME`, and a one-time `BPDD_ADMIN_PASSWORD` of at least 8 characters in the process environment, then run `php spark bpdd:create-admin`. Remove the password variable after the command succeeds.
7. For local WAMP access under `http://localhost/bpdd/`, the project-root front controller and `.htaccess` route requests into CodeIgniter and block direct access to private folders. Apache `mod_rewrite` and `AllowOverride All` must be enabled. For production, set `app.baseURL` to the production HTTPS URL. On shared Hostinger hosting, serve the application root (the folder with `index.php` and `.htaccess`) as the document root; the root `.htaccess` blocks `app/`, `system/`, `vendor/`, `writable/` and `.env`.

On Windows PowerShell, the initial password can be entered through a secure credential prompt for the current shell only:

```powershell
$credential = Get-Credential -Message 'Enter the initial BPDD administrator credentials'
$env:BPDD_ADMIN_EMAIL = $credential.UserName
$env:BPDD_ADMIN_NAME = Read-Host 'Administrator full name'
$env:BPDD_ADMIN_PASSWORD = $credential.GetNetworkCredential().Password
php spark bpdd:create-admin
Remove-Item Env:BPDD_ADMIN_PASSWORD
Remove-Item Env:BPDD_ADMIN_EMAIL
Remove-Item Env:BPDD_ADMIN_NAME
```

No default account or sample statistical values are seeded. The migration creates the PPDO office and a province-level Basilan geography entry without an invented PSGC code. An administrator can configure offices, geographic units, indicators, sub-sectors, reporting periods, office-indicator assignments, and user accounts from the catalog screens.

## Testing

Install the development dependencies once, then run the suite from the project root:

```bash
composer install
vendor/bin/phpunit
```

The suite has two parts. The unit and route tests run anywhere and need no
database. The integration and feature tests exercise the data-table pipeline,
shape versioning, tag administration, geography import, restricted access and
backups against a real MySQL schema:

```sql
CREATE DATABASE bpdd_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON bpdd_test.* TO 'bpdd_app'@'localhost';
```

`tests/bootstrap.php` points the test connection at `bpdd_test`. When that
database is not reachable the database-backed tests are skipped and the rest
of the suite still runs. The GitHub Actions workflow starts a MySQL 8 service,
creates `bpdd_test`, and runs the whole suite against it.

## User accounts

Create accounts at **Administration → User accounts**: full name, an optional
email or username (one is required), role, office (required for office
submitter/steward), and a temporary password of at least 8 characters. The page shows what each role can reach and
lets an administrator change the role/office, reset the temporary password, or
deactivate an account. PPDO administrators cannot create or change system
administrator, PPDO administrator or data protection officer accounts — only the
system administrator can.

## Initial roles

The code recognizes `system_administrator`, `ppdo_administrator`, `ppdo_reviewer`, `ppdo_approver`, `office_data_steward`, `office_submitter`, `executive_read_only`, `public_viewer`, and `data_protection_officer`. Route filters and observation queries enforce server-side role and office scope. Production use requires a formally approved role assignment process.

## Data and security notes

- A numeric zero is stored separately from states such as not reported, not applicable, suppressed, or restricted.
- Published records retain source, period, geography, classification, and workflow status.
- Revisions are stored as JSON snapshots and are not overwritten by correction actions.
- Restricted values are access-filtered in this increment but do not yet have a separate restricted-data store. Do not load household-level CBMS records, personal data, or sensitive security information until the approved privacy architecture and separate storage controls are implemented.
- Source URLs can be recorded; uploaded source documents are not yet implemented.
- `env.example` is a sample configuration. Use the root `env` template and a local `.env` file for deployment-specific values.
- Sign-in accepts either the account's username or its e-mail address. An account with no email signs in with its username.
- Source documents for an observation or a data-table submission are stored under writable/uploads/source-documents (outside the web root) and downloaded through a permission-checked route; allowed types are PDF, Word, Excel, CSV and images up to 10 MB.\n- Front-end assets exist twice: `public/assets` and `public/img` are used when the document root is `public/`, while the project-root `assets/` and `img/` copies serve the `/bpdd/` local WAMP URL. Update both copies when changing CSS, JavaScript, fonts, or images.

## Backup and restore

`php spark bpdd:backup` writes a ZIP under `writable/backups` containing:

- `database.sql` — full schema (DROP + CREATE) and data;
- `meta.json` — time, database, table and row counts;
- `uploads/…` — source documents and other files under `writable/uploads`.

The newest `backup.keep` archives are kept (`backup.keep` in `.env`, default 10).
Administrators can create, download and delete backups at **Administration → Backups**;
creating, downloading and deleting are audited.

Restore is command-line only because it replaces the database:

```bash
php spark down
php spark bpdd:restore bpdd-backup-YYYYmmdd-HHMMSS-abcdef.zip --force
php spark up
```

A safety backup is taken automatically before the chosen archive is applied, and
uploads are merged back into `writable/uploads`. Backups contain sensitive data:
keep the folder out of the web root, protect it like the database, and copy it
off the server (for example with a nightly scheduled task or cron job).
## Notifications and geography imports

### Email notifications

Every notification is written to the `mail_outbox` table first. Configure SMTP in
**Administration → Mail queue → SMTP settings** (stored in the database, password
encrypted with the application key) or, as a fallback, in `.env`:

```
email.SMTPHost = smtp.example.com
email.SMTPPort = 587
email.SMTPUser = ...
email.SMTPPass = ...
email.SMTPCrypto = tls
email.fromEmail = no-reply@bpdd.example
email.fromName = BPDD
```

Then schedule:

```bash
php spark bpdd:remind   # queue closing-period, missing-table, review-ageing and pending-approval reminders
php spark bpdd:mail     # try sending queued messages (default 50)
```

Without SMTP, messages stay queued with an error note; **Administration → Mail queue**
shows them and can retry individual messages. The settings page has a
**Send a test message** button; failed attempts keep the SMTP error in the queue. Export requests notify the
administrator/data protection officer, and decisions notify the requester.

### PSGC geography

A single **city, municipality or barangay** can be added at
**Administration → Geography map → Add a city or municipality** (or under
Catalogs and offices). The map importer accepts CSV/GeoJSON in the browser, or
from the command line:

```bash
php spark bpdd:geography path/to/psgc.csv
```

Basilan municipal and barangay boundaries copied from PENMS are kept under
`assets/geo/` (the `*-bpdd.geojson` files carry `name`, `level` and
`parent_name`); import them with `php spark bpdd:geography assets/geo/basilan-municipalities-bpdd.geojson`
and the barangay file to draw the map.

Use the official PSA PSGC file (`psgc_code,name,level,parent_psgc`); no codes are
invented by BPDD. The province and its 13 cities/municipalities are enough for
provincial reporting; barangays can be added with the same file.
### Restricted-field encryption (opt-in)

Set in `.env`:

```
restricted.encrypt = true
restricted.key = <base64 of 32 random bytes>
restricted.keyId = k1
```

Generate the key with `php -r "echo base64_encode(random_bytes(32));"`. Store it
**outside the repository and off the server**: without it the sealed values are
unreadable. Encrypting existing rows is a separate, deliberate step:

```bash
php spark bpdd:encrypt-restricted          # report what would be sealed
php spark bpdd:encrypt-restricted --apply  # takes a backup, then seals values and revision snapshots
```

When enabled, restricted observations keep `numeric_value`, `source_name`,
`source_url` and `quality_note` in an AES-256-GCM payload; the plaintext columns
are cleared, and revision snapshots are sealed too. The administrator and data
protection officer see the decrypted values; everyone else never receives the
rows. Each payload records its key id; rotating the key currently means sealing
with the new key and re-encrypting decrypted rows — plan that as a maintenance
window. Source-document files live outside the database and are not covered by
this field encryption.
## PDPFP table templates

The table structures of a PDPFP can be registered as draft forms without data:

```bash
pdftotext -layout pdpfp.pdf pdpfp.txt
php spark bpdd:pdpfp-tables pdpfp.txt            # list what was found
php spark bpdd:pdpfp-tables pdpfp.txt --apply    # register as draft templates
```

Each `Table N` caption becomes a `PDPFP-T-NN` form in the **Table register**
(status `draft`, no submission). Columns are detected from the extracted header
line and are TEXT by default, so an administrator should review the questions
before activating a template. The command skips codes that already exist, and
Table 1 is already registered with Basilan data as `PDPFP-DF-01`.
## Sample data for demos and checks

```bash
php spark bpdd:sample-data            # load
php spark bpdd:sample-data --remove   # remove
```

The dataset follows the usual PDPFP/PDIP sections — population and growth,
poverty and service access, infrastructure (roads, electricity, water),
environment, institutional capacity and an investment programme:

- 13 indicators across the six sectors, with cross-cutting tags (GAD, climate,
  DRRM, SDG, underserved areas);
- 13 published observations for 2025 (public, internal and one restricted
  record) with an illustrative source note;
- three reporting periods (2024, 2025 closed; 2026 open);
- one published data table, **Municipal road inventory**, with four LGU rows;
- five sample projects with funding, status and accomplishment; and
- five sample LGU geographies so the table and projects have places.

Every row is labelled `[SAMPLE]` or `SMP-` and cites
“Illustrative figure — not an official statistic”. Remove it before entering
real data; never treat it as official.
## Deployment checklist

1. **Configuration** — copy `env` to `.env`, set `CI_ENVIRONMENT = production`,
   the real `app.baseURL`, `app.indexPage = ''`, force HTTPS, secure session
   cookies, log threshold, and rotate the database password and encryption key.
2. **Database** — create the production schema with the least-privileged user,
   then run `php spark migrate`.
3. **First data** — create the administrator with the bootstrap command, import
   the PSGC geography (CSV or GeoJSON) on **Administration → Geography map**, and
   create the first reporting period.
4. **Backups** — schedule `php spark bpdd:backup` (cron or Task Scheduler), copy
   archives off the server, and verify a `bpdd:restore` on a staging copy.
5. **Web server** — point the document root at the application root; the shipped
   `.htaccess` also blocks `app`, `system`, `vendor`, `writable`, `exports`,
   `.env`, `composer.*` and `spark`. Keep `writable/` outside the web root.
6. **Smoke test** — sign in, enter and submit one observation, submit one data
   table, review/validate/publish, open the anonymous published pages, download a
   CSV/PDF, request and approve an export, and open the audit log.
7. **CI** — enable `.github/workflows/ci.yml` when the repository is ready; it
   runs lint and the MySQL-backed test suite.
8. **Hostinger** — follow `docs/deploy-hostinger.md`; the `.github/workflows/deploy.yml`
   and `backup.yml` workflows use SSH secrets and a production `.env` generated
   from GitHub secrets.
## Design and discovery

See [docs/discovery-and-design.md](docs/discovery-and-design.md) for the discovery report, initial data model, workflow, and decisions requiring Provincial confirmation. See [docs/data-dictionary.md](docs/data-dictionary.md) for initial table meanings and data-state/classification behavior.
