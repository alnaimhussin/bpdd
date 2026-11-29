# BPDD CHECKLIST

**Basilan Provincial Development Data Bank — live checklist**
**Status date:** 29 November 2026
**Live site:** https://bpdd.basilan.gov.ph/
**Repository:** private `alnaimhussin/bpdd`, branch `main`
**Latest deployed commit:** `003793c` at the time of this update

This is the working control sheet for gaps, missing work and suggested improvements. It is also the go-live checklist.

**How to maintain it**

- `[ ]` open
- `[x]` done
- `[!]` known failure or blocker
- When something is finished, tick it and add a row to **Update log** with the date and commit/deploy reference.
- Do not delete closed items; mark them done so the history stays visible.
- Reopen an item if it regresses.

---

## 0. Current snapshot

| Item | Count / state |
|---|---:|
| Live site | 200 at `/login` |
| Sectors | 6 |
| Sub-sectors | 20 |
| Offices | 26 |
| Active indicators | 29 |
| Observations | 57, mostly drafts |
| Data tables | 55 |
| Published table submissions | 3 |
| Table rows | 28 |
| Reporting periods | 1 — 2026 Annual |
| Cross-cutting tags | 8 |
| Indicator-tag assignments | 48 |
| Projects | 0 live |
| Maps | 63 |
| Maps with images | about 10; most missing |
| Geographic units | 269 |
| Units with boundary geometry | 268 of 269 |
| User accounts | 59 active · 57 with one-time temporary passwords |
| CI | passing |
| Deploy | passing |
| Nightly backup ZIP | created on server |
| Off-site backup | `[x]` latest ZIP stored as a private GitHub release asset |

---

## 1. P0 — close before expanding use

### 1.1 Credentials and access

- [x] Rotated the live `administrator` password on 29 Nov 2026; old password is refused, new one works.
- [x] Existing imported accounts have `must_change_password = 1` and are forced to change their password at first sign-in.
- [x] Disabled 57 accounts that still accepted the shared temporary password and replaced each matching password hash on 29 Nov 2026.
- [x] Rotated the password hashes of all matching accounts, including disabled ones; a full post-cleanup run matched **0** accounts for either shared or old administrator passwords.
- [x] Reactivated all 57 accounts with unique temporary passwords and forced change on 29 Nov 2026.
- [x] Reviewed all 59 accounts for role, office and active status; 59 are active and the review is in `writable/account-review-2026-11-29.csv`.
- [ ] PPDO/HR must formally confirm the role and office assignments.
- [ ] Disable departed or reassigned users; no HR/PPDO departure list has been supplied yet.
- [ ] Confirm only formally authorised people have `system_administrator`. Current holders: `Administrator` and `PPDO administrator` (`ppdo_admin`).
- [x] Confirmed `.env` and `app/Config/Database.php` return **403** over HTTPS.
- [ ] Confirm production encryption key is stored in the approved password manager.
- [ ] Test restricted-data access with a non-DPO account.
- [ ] Test an export approval for a confidential/restricted file.
- [ ] Decide whether administrator MFA or IP allow-listing is required.

### 1.2 Backups — restored and monitored; Hostinger backups unconfirmed

- [x] Replaced the failing Actions artifact upload with a private GitHub release asset (`bpdd-backup-latest`).
- [x] Confirmed a 5.02 MB `bpdd-latest-backup.zip` was uploaded successfully (29 Nov 2026).
- [x] Confirmed the server ZIP exists under `writable/backups/`.
- [x] Confirmed the latest backup is available off-server.
- [x] Restored the 29 Nov backup into a test database: **32 tables and 1,195 rows**, matching `meta.json`.
- [x] Verified the restored schema and key data: 59 users, 29 indicators, 55 data forms, 3 submissions, 28 rows, 63 maps, 57 observations.
- [x] Verified **6 uploaded map images** were present and readable after extraction.
- [!] Three map image paths in the restored database had no file in the backup (`1795566957...`, `1795566973...`, `1795567023...`). The database restored, but those map files were already missing from the backup source.
- [x] Dropped the temporary restore database after verification.
- [ ] Confirm Hostinger account backups are enabled. **Not verifiable from SSH; the hPanel owner must check.**
- [x] Added an issue alert on backup failure in `.github/workflows/backup.yml`.
- [x] Added a daily `Backup monitor` workflow that checks the latest backup and opens/updates an issue on failure or no success in 26 hours.
- [x] Added a monthly `Monthly restore drill` workflow that opens an issue on the 1st of each month; first issue created (#1).
- [ ] Close the monthly drill issue after each completed restore.

### 1.3 Data ownership

- [x] Applied one responsible office to every indicator (29) and removed duplicate PPDO co-assignments.
- [x] Corrected all 55 data-table supplying offices.
- [x] Corrected all 63 map responsible offices; ICT Division is no longer the default owner.
- [x] Resolved **Number of Out of School Youth** and its table to **PSWDO** (previously PVO).
- [ ] PPDO must formally approve the applied office matrix; the mapping is a best-effort mandate-based proposal, not yet a signed decision.

---

## 2. Gaps and missing work

### 2.1 Catalog and indicators

Validation report: [docs/catalog-validation-2026-11-29.md](docs/catalog-validation-2026-11-29.md)

- [x] Structural validation completed: 6 active sectors, 20 active sub-sectors, 29 active indicators, no duplicate codes/names.
- [ ] Validate names, definitions and classifications against the **approved Basilan PDPFP/PDIP** — blocked because that document is not available; only the La Union PDPFP PDF is present.
- [x] Checked every indicator code, name, unit, definition, computation, range and classification.
- [x] Filled computation methods and sensible ranges for all 29 indicators on 29 Nov 2026 (provisional until PPDO validates them).
- [x] Assigned sub-sectors to all 29 indicators (provisional; confirm against the PDPFP/PDIP).
- [x] Normalized `NOSY` to `BAS-NOSY` with unit `persons` and a fuller definition; moved `BAS-TOUR` to Peace and Tourism Development.
- [x] No duplicate codes/names and no inactive sample indicators were found; nothing was removed.
- [x] Reviewed 8 tags and **52** assignments (not 48); all 29 indicators have at least one tag. SDG remains on all 29 — a tagging policy decision is still open.
- [x] Confirmed only **2026 Annual** is open; due date set to **31 January 2027**.
- [ ] PPDO must formally approve the provisional computation methods, ranges and sub-sector map.

### 2.2 Data tables

Report: [docs/table-register-validation-2026-11-29.md](docs/table-register-validation-2026-11-29.md)

- [x] Inventoried all 55 templates; added the table-register validation report.
- [ ] Validate every heading and unit against the approved Basilan PDPFP/PDIP — blocked because that document is not available.
- [x] Removed the last explicit La Union wording (`PDPFP-T-03`) and the La Union note on the population table.
- [x] Confirmed every table has an assigned supplying office from the ownership pass.
- [x] Converted **25** City/Municipality/Barangay text questions to **GEOGRAPHY**.
- [x] Linked **14** obvious table questions to indicators; tables without a matching indicator were left unlinked.
- [x] Published `PDPFP-DF-01` as the first official population table with a PSA census source.
- [x] Tested **Sync linked values** on submission 20: 0 new observations, 56 values skipped as expected.
- [x] Decided to keep `SOC-DF-001` and `SOC-DF-003` as explicitly labelled demo data; no rows deleted.
- [ ] Confirm the new GEOGRAPHY types and remaining demo labels with PPDO.

### 2.3 Indicator observations

Report: [docs/observation-review-2026-11-29.md](docs/observation-review-2026-11-29.md)

### 2.3 Indicator observations

Report: [docs/observation-review-2026-11-29.md](docs/observation-review-2026-11-29.md)

- [x] Published **56** observations from the official `PDPFP-DF-01` population table after review.
- [x] Withheld/discarded the single demo OSY observation (source `SOC-DF-003`); it remains an unpublished draft, not an official figure.
- [x] Confirmed all **56 official observations** have a non-empty source and a geographic unit.
- [x] Confirmed table-created observations followed the normal workflow: submitted by the administrator, validated by `ppdo-reviewer`, published by the administrator; each step is audited.
- [x] All 57 observations are classified **public**; there are **no restricted observations and no encrypted payloads**.
- [ ] Test the restricted vault when the first genuinely restricted observation is created.
- [ ] Review the remaining demo draft and either delete it or return it to the office for official validation.

### 2.4 Maps and geography

- [!] **268 of 269 geographic units have boundaries.** Complete the missing boundary.
- [ ] Upload images for all 63 maps; only about 10 have images.
- [x] Assigned a responsible office to every map; ICT Division is no longer the default Source.
- [ ] Review map code/title sequence after the recent renumbering.
- [ ] Test image upload, OpenStreetMap view, print and mobile layout.

### 2.5 Projects

- [x] Decided **not to migrate** the 5 local `[SAMPLE]` projects; they are demonstration records with invented funding.
- [x] Live projects remain **0** until PPDO supplies official project records.
- [ ] Create official project records (title, office, sector, funding source, approved amount, schedule, accomplishment).
- [ ] Review funding, schedule, accomplishment and source documents once official projects exist.

### 2.6 Cross-cutting tags

- [x] Tags extended to the dashboard tag table.
- [x] Tags extended to the Summary report/PDF.
- [x] Tag filter, Tags column and CSV/print metadata added to the Data register report.
- [x] Added a global tag filter to the Summary report; tables and indicator metrics filter by tag, maps stay unfiltered.
- [x] Added tag filtering to the Data dashboard’s table charts.
- [x] Decided **not to tag maps or projects** for now; the cross-cutting lens remains indicator-based.


### 2.7 Totals, numbers and exports

- [x] Number values use comma separators.
- [x] Currency values use `PHP 1,234.50`.
- [x] TOTAL rows supported on entry, published, public and printed tables.
- [x] Percentage totals are averaged rather than summed.
- [x] Manual Total rows are excluded from automatic totals.
- [x] Decided computed TOTAL rows stay **out of CSV/Excel exports**; exports contain stored rows only.
- [x] Decided weighted percentages are **not required now**; percentage totals remain unweighted averages.
- [x] Documented that computed total rows are display-only and not stored, in the README.

### 2.8 Reports and UX

- [ ] Open and smoke-test Summary, Data dashboard, Submission progress and Data register.
- [ ] Print every report and check page breaks, headings and totals.
- [ ] Test PDF/CSV/Excel downloads.
- [ ] Test phone and tablet layouts.
- [ ] Run accessibility/contrast and keyboard checks.
- [x] First-open login shows no false “Cannot sign in” popup.
- [ ] Do a final content review of the user guide and 18-slide presentation.

### 2.9 Operations

- [ ] Confirm GitHub deploy variables `TARGET_DIR` and `APP_URL`.
- [ ] Confirm SSL/HTTPS redirect and secure cookies.
- [ ] Confirm PHP version and required extensions on Hostinger.
- [ ] Confirm `writable/` permissions after deploy.
- [ ] Configure SMTP and send a test mail.
- [ ] Schedule `bpdd:remind` and `bpdd:mail` if reminders/mail are used.
- [ ] Add staging before the next major change.
- [ ] Add browser/E2E tests for sign-in, table entry, publish, maps and print.
- [ ] Load-test dashboard/report/map with realistic volumes.

---

## 3. Suggestions

### First 72 hours

- [x] Rotate the administrator password (done 29 Nov 2026).
- [x] Replace/disable accounts still using the shared temporary password — 57 disabled 29 Nov 2026.
- [x] Fix off-site backup storage (private release asset).
- [x] Prove a restore from the latest release asset: 32 tables, 1,195 rows, 6 uploaded files; 3 referenced map files missing.
- [ ] Confirm SMTP and cron.
- [ ] Resolve indicator/table office ownership.
- [x] Decided sample data stays labelled as demo; official population table published.

### First two weeks

- [ ] Validate the 55 table templates.
- [ ] Upload missing map images (responsible offices now assigned).
- [ ] Complete the 269th boundary.
- [x] Published 56 official observations; 1 demo OSY draft withheld.
- [x] Decided not to migrate the 5 sample projects; create official records.
- [x] Added tag filtering to Summary and dashboard table charts.

### Next quarter

- [ ] Weighted percentages deferred; computed totals excluded from exports.
- [ ] Staging environment and browser tests.
- [ ] Formal data-retention and access-review procedure.
- [x] Add monthly restore-drill reminders and backup monitoring; run the first drill (29 Nov 2026).
- [ ] Historical reporting periods and trend views.

---

## 4. Go-live gate

- [ ] PPDO accepts the catalog and table templates.
- [ ] Data Protection Officer accepts classification and restricted-data controls.
- [ ] ICT accepts deployment, backups and monitoring.
- [ ] At least one table and one observation are published end to end.
- [ ] All P0 items are closed.
- [ ] Sign-off dated and filed.

**Signed:** ____________________  **Role:** ____________________  **Date:** __________

**Signed:** ____________________  **Role:** ____________________  **Date:** __________

---

## 5. Update log

| Date | Update | Commit / reference |
|---|---|---|
| 2026-11-25 | Handoff and first live checklist created | `83ed1e9` |
| 2026-11-26 | Geography values changed from `geo:18` tokens to place names | `ad48187` |
| 2026-11-26 | Number/currency formatting and percentage display | `9b6fd07` |
| 2026-11-26 | Linked indicator sync and admin indicator visibility | `eb96d14`, `175b692` |
| 2026-11-29 | First-open login popup fixed; root route now sends guests to `/login` | `9eda313` |
| 2026-11-29 | Nightly backup now stored off-server as a private GitHub release asset; first 5.02 MB upload verified | `88fadaf` |
| 2026-11-29 | Administrator password rotated; `.env` exposure checked (403); role counts reviewed | live change |
| 2026-11-29 | 57 accounts disabled and their password hashes rotated; full recheck matched 0 accounts for shared or old admin passwords | live change |
| 2026-11-29 | 57 accounts reactivated with unique temporary passwords; all 59 reviewed; formal HR/system-admin sign-off remains open | live change |
| 2026-11-29 | Restored backup to test DB: 32 tables / 1,195 rows exact; 6 files verified; 3 map files missing; test DB dropped | local restore |
| 2026-11-29 | Added backup failure alerts, daily backup monitor and monthly restore-drill issue; monitor/reminder workflows tested | `e8bbace` |
| 2026-11-29 | Applied ownership matrix: 29 indicators, 55 tables, 63 maps; OSY/NOSY set to PSWDO; PPDO sign-off still required | `ca290e7` |
| 2026-11-29 | Filled computations, ranges and sub-sectors for all 29 indicators; normalized BAS-NOSY; moved BAS-TOUR to PET; set 2026 Annual due date | `7290934` |
| 2026-11-29 | Normalized 25 geography questions, applied 14 indicator links, labelled demo submissions and tested linked sync | `40c69e3` |
| 2026-11-29 | Published 56 official population observations; withheld 1 demo OSY draft; restricted vault had no data | live review |
| 2026-11-29 | Added Summary and dashboard tag filters; decided no project migration, no project/map tags, unweighted totals and no total rows in exports | `003793c` |
| 2026-11-29 | Checklist renamed to `CHECKLIST.MD` and refreshed | this commit |

**Next reviewer:** update this table when the next item is closed.
