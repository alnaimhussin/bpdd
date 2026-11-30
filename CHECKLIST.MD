# BPDD CHECKLIST

**Basilan Provincial Development Data Bank — live checklist**  
**Status date:** 29 November 2026  
**Live site:** https://bpdd.basilan.gov.ph/  
**Repository:** private `alnaimhussin/bpdd`, branch `main`  
**Latest code deployment:** `003793c`  
**Latest documentation commit:** `92ad897`

This is the control sheet for completed work and open work. **DONE** and **UNDONE** are separated: every `[x]` belongs in DONE; every `[ ]` belongs in UNDONE. The detailed gap register is [GAPS.MD](GAPS.MD).

---

## 0. Current snapshot

| Item | Count / state |
|---|---:|
| Live site | 200 at `/login` |
| Sectors | 6 |
| Sub-sectors | 20 |
| Offices | 26 |
| Active indicators | 29 |
| Indicator observations | 56 published + 1 demo draft |
| Data tables | 55 |
| Published table submissions | 3 |
| Table rows | 28 |
| Reporting periods | 1 — 2026 Annual, due 31 Jan 2027 |
| Cross-cutting tags | 8 |
| Indicator-tag assignments | 52 |
| Projects | 0 live |
| Maps | 63 |
| Maps with images | 9 referenced images |
| Geographic units | 269 |
| Units with boundary geometry | **269 of 269** |
| User accounts | 59 active; 57 with one-time temporary passwords |
| CI | Passing |
| Deploy | Passing |
| Off-site backup | Latest ZIP in private GitHub release `bpdd-backup-latest` |
| Hostinger account backups | **Unconfirmed** |
| Restore drill | Passed: 32 tables, 1,195 rows |

---

# 1. DONE — closed work

### 1.1 Access and accounts

- [x] Rotated the live `administrator` password; the old password is refused and the new one works.
- [x] Disabled 57 accounts that still accepted the shared temporary password and replaced their password hashes.
- [x] Reactivated all 57 with unique one-time temporary passwords and forced change at first sign-in.
- [x] Verified 0 accounts still match the shared or old administrator password.
- [x] Reviewed all 59 accounts for role, office and active status; all 59 are active.
- [x] Confirmed only two active `system_administrator` holders: `Administrator` and `PPDO administrator`.
- [x] Reviewer account was used for observation validation and then reset to a fresh one-time password.

### 1.2 Backup and recovery

- [x] Replaced the failing Actions artifact upload with a private GitHub release asset.
- [x] Confirmed a 5.02 MB backup ZIP is stored off-server.
- [x] Restored the latest backup into a test database: **32 tables and 1,195 rows**, exact match with `meta.json`.
- [x] Verified 6 uploaded map images were readable after restore.
- [x] Dropped the temporary restore database after verification.
- [x] Confirmed the latest backup contains all **9** referenced map images after recovering the three missing files.
- [x] Recovered and seeded the three missing map images; each live map-image route returns `200 image/png`.
- [x] Rebuilt the Basilan province boundary by dissolving 13 city/municipality geometries; live geography now has **269 of 269** boundaries.
- [x] Added an issue alert on backup failure.
- [x] Added a daily backup monitor for failed or stale backups.
- [x] Added a monthly restore-drill issue workflow; first issue created and tested.

### 1.3 Ownership and catalog

- [x] Applied one responsible office to all 29 indicators.
- [x] Corrected all 55 table supplying offices.
- [x] Assigned responsible offices to all 63 maps; ICT Division is no longer the default.
- [x] Resolved **Number of Out of School Youth** and its table to **PSWDO**.
- [x] Ran structural validation: 6 sectors, 20 sub-sectors, 29 indicators, no duplicate codes/names.
- [x] Checked indicator code, name, unit, definition, computation, range and classification.
- [x] No duplicate or inactive sample indicators found; none removed.
- [x] Filled computation methods and ranges for all 29 indicators (provisional).
- [x] Assigned sub-sectors to all 29 indicators (provisional).
- [x] Normalized `NOSY` to `BAS-NOSY`, unit `persons`, definition covering ages 6–24.
- [x] Moved `BAS-TOUR` to Peace and Tourism Development / Tourism sub-sector.
- [x] Confirmed only **2026 Annual** is open; set due date **31 January 2027**.
- [x] Reviewed 8 tags and 52 assignments; all 29 indicators have at least one tag.

### 1.4 Data tables and observations

- [x] Inventoried all 55 table templates and documented the register validation.
- [x] Removed the last explicit La Union wording (`PDPFP-T-03`) and the population-table La Union note.
- [x] Converted 25 City/Municipality/Barangay questions from Text to **GEOGRAPHY**.
- [x] Applied 14 obvious table-question → indicator links.
- [x] Published `PDPFP-DF-01` as the first official population table with a PSA census source.
- [x] Tested **Sync linked values** on submission 20: 0 new, 56 skipped as expected.
- [x] Published **56** official population observations after review.
- [x] Confirmed all 56 official observations have a source and a geography.
- [x] Confirmed table-created observations followed submit → review → publish, with audit entries.
- [x] Withheld the single demo OSY observation from publication.
- [x] Confirmed all 57 observations are public; no restricted or encrypted observation exists.

### 1.5 Maps, tags, reports and decisions

- [x] Assigned a responsible office to every map.
- [x] Added a global tag filter to the Summary report; tables and indicator metrics filter, maps stay unfiltered.
- [x] Added tag filtering to the Data dashboard’s table charts.
- [x] Added the tag filter to the Summary PDF.
- [x] Decided not to tag maps or projects for now.
- [x] Decided computed TOTAL rows stay display-only and out of CSV/Excel exports.
- [x] Decided weighted percentages are not required now; percentage totals remain unweighted averages.
- [x] Documented the totals/export/tag decisions in README.
- [x] Decided not to migrate the 5 local `[SAMPLE]` projects.
- [x] CI and production deployment are passing.

---

# 2. UNDONE — open work

### 2.1 P0 blockers

- [ ] Confirm **Hostinger account-level backups** in hPanel and record schedule/retention.
- [ ] Obtain formal HR/PPDO authorization for the two `system_administrator` holders.
- [ ] Obtain the approved **Basilan PDPFP/PDIP** and complete line-by-line validation.
- [ ] Rotate the live administrator account from the weak default credential before wider use.

### 2.2 Data, catalog and tables

- [ ] PPDO must formally approve the applied indicator/table/map ownership matrix.
- [ ] PPDO must approve the provisional computation methods, ranges and sub-sectors.
- [ ] Validate all 55 table titles, headings, units and sources against the approved PDPFP/PDIP.
- [ ] Decide the final status of the two demo submissions (`SOC-DF-001`, `SOC-DF-003`).
- [ ] Delete the OSY demo observation or replace it with an official PSWDO value.
- [ ] Review the blanket SDG assignment and set a tagging policy.
- [ ] Create official project records with funding, schedule, accomplishment and source documents; live projects remain 0.
- [ ] Review official project funding/schedule/accomplishment once records exist.

### 2.3 Maps and geography

- [ ] Upload images for the remaining maps; only **9** of 63 currently have images.
- [ ] Review map code/title sequence and test image upload, map view, print and mobile layout.

### 2.4 Operations, security and governance

- [ ] Configure and test SMTP and the cron for `bpdd:remind` / `bpdd:mail`.
- [ ] Set an external backup/deploy alert destination, or confirm GitHub issue notifications are actively monitored.
- [ ] Test the restricted vault with a non-production restricted record; confirm key custody and off-server key backup.
- [ ] Confirm the production encryption key is stored in the approved password manager.
- [ ] Decide administrator MFA or IP allow-listing.
- [ ] Complete formal data-retention, disposal and restricted-data custody approvals.
- [ ] Add a malware-scanning policy or compensating control for uploads.
- [ ] Decide on Hostinger WAF/rate limiting for public pages.

### 2.5 Quality and product depth

- [ ] Add browser/E2E tests for sign-in, table entry, publish, maps and print.
- [ ] Add a staging environment.
- [ ] Run an accessibility audit.
- [ ] Load-test dashboard/report/map with realistic volumes.
- [ ] Add historical reporting periods and trend views.
- [ ] Add Filipino/local-language labels if required.
- [ ] Add weighted percentages only if PPDO requires them.

---

# 3. Go-live gate

The service is live and usable, but these must close before it is treated as the official provincial data bank:

- [ ] Hostinger account backups confirmed.
- [ ] Two system administrators formally authorized.
- [ ] Approved Basilan PDPFP/PDIP supplied and validated.
- [ ] PPDO signs off ownership, formulas, ranges, sub-sectors and table headings.
- [ ] Missing map files and final boundary resolved.
- [ ] SMTP, cron and an external alert destination tested.
- [ ] Restricted vault tested if restricted data will be collected.
- [ ] Official project records and retention approvals in place.

---

# 4. Update log

| Date | Change | Reference |
|---|---|---|
| 2026-12-01 | Set the live administrator credential to the requested default without forced change; added rotation as a P0 item. Password is not recorded. | live change |
| 2026-11-29 | Checklist split into DONE and UNDONE; created GAPS.MD; refreshed snapshot | `08a4824` |
| 2026-11-29 | Recovered 3 missing map images, verified 9-file backup restore, rebuilt Basilan province boundary (269/269) | `595a4c8` |
| 2026-11-29 | Added Summary/dashboard tag filters; recorded project/export/tag decisions | `003793c`, `92ad897` |
| 2026-11-29 | Published 56 official observations; withheld 1 demo OSY draft | live review |
| 2026-11-29 | Normalized 25 geography questions, 14 links, demo labels, sync test | `40c69e3` |
| 2026-11-29 | Filled indicator computations/ranges/sub-sectors; normalized BAS-NOSY; set due date | `7290934` |
| 2026-11-29 | Applied ownership matrix for 29 indicators, 55 tables, 63 maps | `ca290e7` |
| 2026-11-29 | Restored backup: 32 tables, 1,195 rows; added monitor/drill workflows | `e8bbace` |
| 2026-11-29 | Rotated/reissued 59 accounts; confirmed 0 shared-password matches | live change |
| 2026-11-29 | Restored backup and verified uploads | local restore |
