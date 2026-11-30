# BPDD GAPS

**Status date:** 29 November 2026  
**Live site:** https://bpdd.basilan.gov.ph/  
**Control documents:** [CHECKLIST.MD](CHECKLIST.MD) · [handoff.md](handoff.md)

This is the open-gap register. Closed work is recorded in **CHECKLIST.MD → DONE** and in the handoff. Nothing in this file is complete unless its status says so.

## Priority key

- **P0** — block before wider use or handover.
- **P1** — needed for an official, reliable service.
- **P2** — quality, depth or later improvement.

## Open gaps

| ID | Priority | Gap | Impact | Owner / next action | Status |
|---|---|---|---|---|---|
| G-01 | P0 | Hostinger account-level backups are unconfirmed. | A panel-side backup may not exist; the GitHub release is the only proven off-site copy. | Hostinger/hPanel owner: open **Websites → Backups** and confirm schedule/retention, or enable it. | Open |
| G-02 | P0 | Formal HR/PPDO authorization of the two `system_administrator` holders is missing. | Administrative access is technically valid but not formally approved. | PPDO/HR: name the authorized holders and retain a signed access approval. | Open |
| G-03 | P0 | The approved **Basilan PDPFP/PDIP** document is not available. | Indicator names, definitions, formulas, ranges, sub-sectors, table headings and units cannot be certified line by line. | PPDO: provide the approved PDF/Word file; then validate and sign off. | Open |
| G-04 | P1 | PPDO has not formally approved the applied ownership matrix. | 29 indicator assignments, 55 table owners and 63 map owners remain a mandate-based proposal. | PPDO: review the matrix, record exceptions, approve. | Open |
| G-05 | P1 | Computation methods, ranges and sub-sectors are provisional. | All 29 indicators have values, but they are not yet source-approved. | PPDO: validate against the approved PDPFP/PDIP; correct exceptions. | Open |
| G-07 | P1 | Most of the 63 maps have no uploaded image. | The map register is mostly metadata, not a usable map library. | Map owners: upload the approved images and confirm the responsible office. | Open |
| G-09 | P1 | Table headings and units have not been validated line by line against the approved source. | Historical wording and units may remain in the 55 templates. | PPDO: review the table register against the PDPFP/PDIP. | Open |
| G-10 | P1 | SMTP and scheduled mail/cron are unconfirmed on Hostinger. | Reminders and the mail queue may not send. | Hostinger/ICT: configure SMTP, run a test, enable the cron for `bpdd:remind` and `bpdd:mail`. | Open |
| G-11 | P1 | The restricted vault has only been tested with a local synthetic record. | Production key custody, DPO authorization and an actual restricted record are still untested. | DPO: test with a non-production restricted record on live; confirm `restricted.encrypt`, `restricted.key` and off-server key backup. | Partial |
| G-12 | P1 | Backup/deploy alerts only go to GitHub issues. | If issues are not monitored, a failed backup can go unnoticed. | ICT: set an external alert destination or confirm issue notifications are actively watched. | Open |
| G-13 | P2 | Live projects are 0; the five local `[SAMPLE]` projects were not migrated. | The project register has no official records. | PPDO: create official projects with funding, schedule, accomplishment and source documents. | Open |
| G-14 | P2 | The OSY demo observation remains an unpublished draft. | A known demo value sits in the observation list. | PSWDO/PPDO: delete it or replace it with an official OSY value. | Open |
| G-15 | P2 | Two published table submissions are labelled demo data. | `SOC-DF-001` and `SOC-DF-003` should not be treated as official statistics. | PPDO: replace with official data or unpublish/remove. | Open |
| G-16 | P2 | No formal data-retention, disposal or restricted-data custody approval. | Legal/records obligations are not documented. | DPO/Records: approve retention and disposal rules. | Open |
| G-17 | P2 | No accessibility audit, browser/E2E suite, staging environment or load test. | Quality and scale risks are unmeasured. | ICT: schedule accessibility, E2E, staging and load testing. | Open |
| G-18 | P2 | Uploaded files have MIME/type checks but no malware scanning. | A malicious upload could be stored and served. | ICT: add antivirus scanning or a documented compensating control. | Open |
| G-19 | P2 | Public pages have no application-level rate limiting or WAF beyond Hostinger. | Public endpoints are exposed to scraping/abuse. | ICT: decide on Hostinger WAF/rate limiting. | Open |
| G-20 | P0 | The live administrator account uses a weak default credential set at the owner's request, with no forced change. | Anyone who learns the default can sign in as system administrator. | Owner: rotate to a strong unique password before wider use or handover. | Open |

## Closed without a human decision

| ID | Closed | Evidence |
|---|---|---|
| G-06 | 29 Nov 2026 | Recovered the three map images from the local upload store, seeded them on live, verified each image route returns `200 image/png`, and confirmed the fresh 10.7 MB backup contains all **9** referenced map files. A temporary restore recreated **57 observations** and **9** map references. |
| G-08 | 29 Nov 2026 | Built the province boundary by dissolving the 13 city/municipality geometries with Shapely, imported it as the `Basilan` province feature, and verified `units.geojson` now contains **269 features including Basilan**. |
| G-11 | 29 Nov 2026 (partial) | Ran a local AES-256-GCM test: sealed a restricted-shaped row, confirmed plaintext fields were blanked, and revealed the value with the test key. Production key custody and a live restricted record remain open. |

## Closed decisions — not gaps

- Computed TOTAL rows are display-only and excluded from CSV/Excel exports.
- Percentage totals are unweighted averages; weighted percentages are deferred.
- Cross-cutting tags remain indicator-only; maps and projects are not tagged.
- The five `[SAMPLE]` projects were deliberately not migrated.
- The Summary report and dashboard table charts have tag filters.

## Change rule

When a gap closes, remove it from the open table, add the completed item to **CHECKLIST.MD → DONE**, and add an update-log row with the date and commit.
