# BPDD Handoff

**Project:** Basilan Provincial Development Data Bank (BPDD)  
**Handoff date:** 29 November 2026  
**Live site:** https://bpdd.basilan.gov.ph/  
**Repository:** private GitHub repository `alnaimhussin/bpdd`, branch `main`  
**Stack:** CodeIgniter 4.7.4, PHP 8.3/8.4, MySQL 8, Bootstrap/AdminLTE, Leaflet, Chart.js  
**Database prefix:** `bpdd_`

This handoff records the current state, the operational setup, the known gaps, and the work the next owner should do first. It is not a substitute for the formal data-protection and records-retention approvals of the Provincial Government of Basilan.

**Companion documents:** [CHECKLIST.MD](CHECKLIST.MD) separates DONE from UNDONE; [GAPS.MD](GAPS.MD) is the open-gap register.

---

## 1. What the system does

BPDD is a source-attributed provincial development data bank. It brings together:

- **Sectors → sub-sectors → indicators → observations**
- **Data tables** built from questions/columns, filled by offices, checked, submitted, reviewed, validated and published
- **Projects** with funding, schedule, accomplishment and source documents
- **Maps** — a PDPFP/PDIP map register plus imported geographic boundaries over OpenStreetMap
- **Cross-cutting tags** — GAD/GESI, climate adaptation, DRRM, SDGs, vulnerable groups, peace sensitivity, municipal equity and underserved communities
- **Reports** — overview, data dashboard, summary report, submission progress, data register report, print/PDF and CSV/Excel exports
- **Governance** — role-based access, classification (public/internal/confidential/restricted), export approvals, audit log, revision history and backups

### Working chain

`Register table → define questions → office fills rows → validate → submit → PPDO review → validate → approve/publish → reports`

A data-table question can be linked to an indicator. When the table is published, numeric linked answers become **draft observations** (subject to geography and office assignment). The review screen also has **Sync linked values** for links added after publication.

---

## 2. Environments and access

### Live

- URL: `https://bpdd.basilan.gov.ph/`
- Host: Hostinger, SSH + MySQL
- Deploy path: `domains/bpdd.basilan.gov.ph/public_html/`  
  (overridable with repository variable `TARGET_DIR`)
- PHP: 8.3/8.4; required extensions include `intl`, `mbstring`, `mysqli`, `zip`, `gd`, `dom`, `xml`
- HTTPS and secure session cookies enabled
- Admin username: `administrator` — password rotated on 29 Nov 2026; keep it in the approved password manager

### Local

- WAMP path: `D:\wamp64\www\bpdd`
- Local URL: `http://localhost/bpdd/`
- Local MySQL database: `bpdd`; test database: `bpdd_test`
- Local PHP CLI: 8.4
- Test suite: PHPUnit 11

### Repository and deployment

- GitHub: private `alnaimhussin/bpdd`
- Workflows:
  - `.github/workflows/ci.yml` — lint + PHPUnit against MySQL
  - `.github/workflows/deploy.yml` — SSH/rsync deploy, writes production `.env`, runs migrations, smoke-tests `/login`
  - `.github/workflows/backup.yml` — nightly `php spark bpdd:backup` and off-server artifact upload
- Deployment secrets held only in GitHub Actions: `SSH_HOST`, `SSH_USERNAME`, `SSH_PRIVATE_KEY`, `SSH_HOST_KEY`, `SSH_PORT` (optional), `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `ENCRYPTION_KEY`
- Never commit `.env`; production `.env` lives on the server only.

---

## 3. Current inventory (live snapshot, 29 Nov 2026)

| Item | Count |
|---|---:|
| Sectors | 6 |
| Sub-sectors | 20 |
| Offices (including ICT Division) | 26 |
| Active indicators | 29 |
| Indicator observations | 56 published + 1 demo draft |
| Reporting periods | 1 — 2026 Annual (due 31 Jan 2027) |
| Cross-cutting tags | 8 |
| Indicator-tag assignments | 52 |
| Data tables | 55 |
| Published table submissions | 3 |
| Rows in published tables | 28 |
| Projects | 0 |
| Maps | 63 |
| Maps with uploaded image | 9 referenced images; most records still missing |
| Geographic units | 269 |
| Units with boundaries drawn | **269 of 269** |
| User accounts | 59 active; 57 with one-time temporary passwords |

Verify these counts on the **Dashboard**, **Data register report** and **Geography map** before quoting them in an official report; users may add records after this handoff.

### Important data context

- The 56 official observations are published from the PSA-sourced population table; one OSY demo observation remains an unpublished draft.
- Only **3 table submissions** are published. The remaining tables are registered templates with little or no data.
- Decision: the **5 [SAMPLE] projects were not migrated**; live projects remain 0 until PPDO supplies official records.
- Boundary coverage is complete: the province boundary was rebuilt on 29 Nov 2026 and live geography now has **269 of 269** boundaries.
- Map responsible offices have been assigned across PPDO, PDRRMO, OPAG, PEO, PHO, PGSO, PIO, PTO, PVET and PSWDO. PPDO still needs to formally approve the matrix.

---

## 4. What works

- Sign-in, role routing and office-scoped access
- CSRF protection, login throttling (5 attempts / 10-minute lockout), secure production cookies
- Classification and restricted-data access rules
- Export approval workflow for confidential/restricted downloads
- Observation entry, edit, validation, publication, revision snapshots and audit events
- Data-table versioning, CSV/Excel templates, upload checks, row storage and workflow
- Linked table values into indicator observations (publish + manual sync)
- Automatic TOTAL rows, including comma formatting, currency formatting (`PHP 1,234.50`) and percentage averaging
- Cross-cutting tag administration, indicator tagging, Summary and dashboard tag filters, data-register tag filter/column/CSV/print
- Map register with responsible office as Source, image upload/serve and geography boundaries
- Summary report, data dashboard, submission progress, data register report, print/PDF/CSV
- User guide, 18-slide presentation, printable help
- CI and production deployment through GitHub Actions
- Server-side backup command

---

## 5. Known gaps and risks

### P0 — fix before expanding use

1. **Credential hygiene**
   - The administrator password was rotated on 29 Nov 2026; the old password is refused and the new one works.
   - 57 accounts still accepted the shared temporary password `password`; all 57 were disabled and their password hashes were replaced on 29 Nov 2026.
   - All 57 were then reactivated with unique one-time temporary passwords and `must_change_password = 1`; the handout is kept outside Git in `writable/account-reactivation-2026-11-29.csv`.
   - A full post-cleanup run matched **0** accounts for either the shared password or the old administrator password.
   - PPDO/HR still must confirm which accounts are needed and formally authorise the two `system_administrator` holders.
   - Store the live admin password in the approved password manager, not in the repository or chat.

2. **Backup restore tested; map files recovered**
   - The latest ZIP is stored off-server as the private GitHub release asset `bpdd-backup-latest`.
   - A restore drill on 29 Nov 2026 recreated **32 tables and 1,195 rows**, exactly matching `meta.json`, in a temporary test database.
   - Six uploaded map images were present in the first drill; the three missing images were recovered and seeded on 29 Nov 2026, and a fresh backup now contains **9** map files.
   - The temporary test database was dropped after verification.
   - Backup failure alerts, a daily backup monitor and a monthly restore-drill issue workflow are in place.
   - Still open: confirm Hostinger account backups in hPanel and add an external alert destination if GitHub issues are not monitored.

3. **Data ownership matrix needs formal sign-off**
   - A mandate-based matrix was applied on 29 Nov 2026: 29 indicators, 55 tables and 63 maps.
   - **Number of Out of School Youth** and its table are now PSWDO.
   - PPDO must review and formally approve the matrix; where no specialist provincial office exists (education, population, land use), PPDO remains owner.
   - PPDO must formally approve the applied **indicator_office_assignments**, data-table **owner_office_id** values and map responsible offices.

4. **Official data is still limited**
   - 56 population observations are published.
   - One OSY demo observation remains an unpublished draft.
   - All observations are public; no restricted observation or encrypted payload exists yet. The restricted vault is reviewed but has not been exercised with real data.
   - 3 published table submissions.
   - 55 tables, most empty.
   - Do not present the current counts as an official provincial statistical release.

5. **Map images and map ownership**
   - Most of the 63 maps have no uploaded image.
   - Map responsible offices are now assigned by subject (PPDO, PDRRMO, OPAG, PEO, PHO, PGSO, PIO, PTO, PVET, PSWDO). PPDO should confirm them.

### P1 — next improvement cycle

6. **Catalog metadata filled provisionally; source review pending**
   - All 29 indicators now have a computation method, a minimum/maximum range and a sub-sector.
   - `NOSY` is normalized to `BAS-NOSY`; `BAS-TOUR` is under Peace and Tourism Development.
   - The 2026 Annual due date is 31 January 2027.
   - The approved Basilan PDPFP/PDIP was not available for line-by-line validation; the only PDPFP PDF present is La Union. PPDO must approve the provisional formulas and mappings.
   - See `docs/catalog-validation-2026-11-29.md`.

7. **Table register is normalized; source validation still pending**
   - All 55 tables have a supplying office; 25 City/Municipality/Barangay questions were converted to GEOGRAPHY; 14 obvious questions were linked to indicators.
   - `PDPFP-DF-01` is the first official population table, sourced to PSA 2015/2020.
   - `SOC-DF-001` and `SOC-DF-003` remain explicitly labelled demo data; no rows were deleted.
   - Headings and units still require line-by-line verification against the approved Basilan PDPFP/PDIP.
   - See `docs/table-register-validation-2026-11-29.md`.
   - Verify each table’s title, headings, units, geography and source against the approved Basilan PDPFP/PDIP.
   - The Out of School Youth table is a useful test case: its City column should be a **Geography** question, not Text, and its supplying office should be clarified.

8. **Totals semantics — decided**
   - Computed TOTAL rows are display/print only and are not stored.
   - CSV/Excel exports exclude them and contain only stored rows.
   - Percentage totals are unweighted averages; weighted percentages are not required now.

9. **Linked indicator edge cases**
   - Linked values require a geography and an office assignment.
   - A link added after publication requires **Sync linked values** on the review page.
   - Draft observations still need the normal observation validation/publication workflow.

10. **Cross-cutting tags — filtered, indicator-only**
   - Tags are not attached to maps or projects; that is the agreed scope for now.
   - The Summary report has a global tag filter; table metrics and indicator metrics filter, maps stay unfiltered.
   - The Data dashboard’s table charts filter by tag; maps stay unfiltered.

11. **External alerting and Hostinger panel backups**
    - GitHub issue alerts, a daily backup monitor and a monthly restore-drill workflow are in place.
    - Restore has been proven; the remaining backup gaps are the three missing map files, Hostinger account-level backups, and an external alert destination if GitHub issues are not monitored.

12. **Email and scheduled reminders**
    - SMTP settings and cron for `bpdd:remind` / `bpdd:mail` must be confirmed on Hostinger.
    - The Mail queue is not useful until outbound mail is configured and tested.

13. **Performance and scale**
    - Geography geometry is stored in MySQL and rendered client-side.
    - Report/data queries should be load-tested with realistic row counts.
    - No pagination issue at current volume, but totals over 100,000 rows are loaded for display totals.

### P2 — quality, accessibility and product depth

14. No formal accessibility audit; color/contrast and keyboard behavior should be tested.
15. English only; no Filipino/local-language labels.
16. No staging environment; changes go from local to live.
17. No browser/E2E test suite; tests are PHPUnit and CI-based.
18. One reporting period only; no trend/historical comparison views.
19. Official projects are not yet created; the five local `[SAMPLE]` records were deliberately not migrated.
20. Map code numbering is manual; adding a map in the middle of the sequence requires a controlled renumber.
21. Uploaded files need a malware-scanning policy; MIME/type checks exist, but that is not antivirus.
22. Data retention, records disposal and restricted-data custody require formal approval.
23. Public pages have no rate limiting or CDN/WAF beyond Hostinger.
24. The OSY demo observation remains an unpublished draft.
25. Two published table submissions (`SOC-DF-001`, `SOC-DF-003`) are labelled demo data.

---

## 6. Suggested roadmap

### First 72 hours

1. Obtain the approved Basilan PDPFP/PDIP; without it catalog and table validation cannot close.
2. Confirm Hostinger account backups in hPanel.
3. Obtain formal HR/PPDO authorization for the two system administrators.
4. Confirm SMTP/cron and send a test mail.
5. Review the applied ownership matrix with PPDO.

### First two weeks

1. Validate the 55 table templates against the official PDPFP/PDIP.
2. Upload the missing map images; the province boundary is complete at 269 of 269.
3. Review the two demo submissions and the OSY demo observation.
4. Create official project records with funding, schedule, accomplishment and source documents.
5. Test the restricted vault with a non-production record if restricted data will be collected.

### Next quarter

1. Weighted percentage support is deferred; add only if PPDO requires it.
2. Add staging, browser tests and repeat restore drills.
3. Extend tags to projects/maps only if cross-cutting reporting requires it.
4. Add historical reporting periods and trend views.
5. Formalize data protection, retention and access-review procedures.

---

## 7. Operations runbook

### Deploy

Push to `main`; the deploy workflow:

1. installs Composer production dependencies,
2. writes the production `.env` from GitHub secrets,
3. rsyncs to `TARGET_DIR`,
4. creates/repairs `writable/` directories,
5. runs `php spark migrate`,
6. checks `/login`.

Manual deployment should use the same steps; never upload `.env` from local.

### Migrations

```bash
php spark migrate
php spark migrate:status
```

Take a database backup first. The live workflow runs migrations automatically; for a manual release, run them over SSH.

### Backup

```bash
cd ~/domains/bpdd.basilan.gov.ph/public_html
php spark bpdd:backup
```

Backups are written to `writable/backups/`. Copy them off-server. Restore with `php spark bpdd:restore` on a test copy first.

### Logs and failures

```bash
tail -100 writable/logs/log-$(date +%F).log
php spark routes
php spark migrate:status
```

GitHub Actions runs and artifacts are the first place to check deploy/backup failures.

### Smoke test after deploy

- `/login` loads over HTTPS
- admin can sign in
- dashboard counts
- one table page, one map page, one report page
- print/PDF/CSV
- export approval for a restricted file
- `.env` is not downloadable

---

## 8. Testing

- CI: `.github/workflows/ci.yml` runs PHP lint and PHPUnit against MySQL 8.
- Local test DB: `bpdd_test`; configure `tests/bootstrap.php`.
- Current test areas include access rules, data forms, totals, display formatting, backup/restore, encryption, mail settings and code generation.
- Add browser-level tests for sign-in, table entry, publish, maps and print views.
- Do not treat the sample data as a test fixture for production.

```bash
php vendor/phpunit/phpunit/phpunit --no-coverage
```

---

## 9. Important file map

| Path | Purpose |
|---|---|
| `app/Controllers/` | Workflow, reports, maps, catalog, admin |
| `app/Models/` | Forms, submissions, users, indicators |
| `app/Libraries/FormUploader.php` | Table checks, imports, exports |
| `app/Libraries/FormTotals.php` | TOTAL row calculations |
| `app/Libraries/Display.php` | Number/currency/observation formatting |
| `app/Libraries/TagSummary.php` | Cross-cutting tag totals |
| `app/Views/data_forms/` | Table entry and review |
| `app/Views/data_tables/` | Published tables and print |
| `app/Views/reports/` | Summary, register and observation print/PDF |
| `app/Views/presentation/` | 18-slide Briefing |
| `app/Views/help/guide.php` | User guide |
| `app/Database/Migrations/` | Schema, catalog seeds and data fixes |
| `.github/workflows/` | CI, deploy and backup |
| `docs/deploy-hostinger.md` | Deployment runbook |
| `env.production.example` | Production `.env` template |

---

## 10. Cautions and decisions to preserve

- **Do not** put `.env`, database passwords, SSH keys, encryption keys or backup archives in Git.
- The live repository and backup artifacts contain personal data; keep them private.
- `TOTAL` is a display flag, not a stored row. Percentage totals are averages, not weighted rates.
- Geography answers are stored as place names while the row keeps `geography_id`.
- Linked table values become **draft** observations; they must go through review/publication.
- Map Source means **responsible office**, not source document/page.
- The presentation and guide are maintained in the repository; update both when behavior changes.

---

## 11. Ownership

- **Business owner:** Provincial Planning and Development Office (PPDO)
- **Platform/development:** Information Communication Technology (ICT) Division
- **Data protection:** Data Protection Officer
- **Hosting and database:** Hostinger account owner / ICT

Replace this section with named individuals, contact details and an escalation path during the formal turnover.
