# BPDD Live Checklist

**Version:** 28 November 2026  
**Live site:** https://bpdd.basilan.gov.ph/  
**Use:** work top to bottom. `P0` means stop/expand only after it is done.

Legend: `[ ]` not done · `[x]` done · `[!]` known problem

---

## A. Security and access — P0

- [ ] Change the `administrator` password if it is still the migration/development password.
- [ ] Force every migrated account with `must_change_password = 1` to set a new password.
- [ ] Confirm no account still uses the temporary password `password`.
- [ ] List all 59 accounts and confirm each role and office with the PPDO/HR authority.
- [ ] Disable accounts for people who have left or changed duties.
- [ ] Confirm no user has `system_administrator` unless formally authorised.
- [ ] Confirm `.env` is present only on the server and is not downloadable.
- [ ] Confirm GitHub secrets are limited to the deployment/backup owners.
- [ ] Confirm production `encryption.key` is new and backed up in the approved password manager.
- [ ] Test restricted-data access with a non-DPO account.
- [ ] Test export approval for a confidential or restricted download.
- [ ] Confirm audit log entries appear for sign-in, edits, restricted access and export.
- [ ] Decide whether MFA or IP allow-listing is required for administrators.

---

## B. Catalog and ownership — P0/P1

- [ ] Validate the 6 sectors and 20 sub-sectors against the approved Basilan PDPFP/PDIP.
- [ ] Validate all 29 active indicators: code, name, unit, definition, computation, classification and range.
- [ ] Assign every indicator to the office that actually supplies it.
- [ ] Remove duplicate or unused indicators.
- [ ] Review the 8 cross-cutting tags and 48 indicator-tag assignments.
- [ ] Confirm only the 2026 Annual reporting period should be open.
- [ ] Decide whether the 5 local sample projects should be migrated or replaced with official projects. Live has 0 projects.
- [ ] Review the 26 offices, including the new ICT Division, and correct acronyms/names.

---

## C. Data tables — P1

- [ ] Review all 55 table titles, headings, units and questions against the official PDPFP/PDIP.
- [ ] Confirm each table has the correct **owner/supplying office**.
- [ ] Link the right questions to indicators where a table supplies indicator data.
- [ ] Make City/Municipality columns type **City / municipality / barangay**, not Text.
- [ ] Remove or clearly label sample data before official publication.
- [ ] Publish the first official table submission end to end.
- [ ] Test TOTAL on counts, currency, decimals and `%` columns.
- [ ] Confirm the TOTAL row excludes a manually entered Total row.
- [ ] Confirm percentage totals are understood as **unweighted averages** (or add weighted totals).
- [ ] Test linked-indicator **Sync linked values** on a published table.

---

## D. Indicator observations — P1

- [ ] Publish or discard the 57 draft observations after office validation.
- [ ] Confirm every published observation has a source and geography.
- [ ] Test manual observation entry as an office submitter and as an administrator.
- [ ] Confirm non-admin users see only their office’s indicators.
- [ ] Test observation validation and publication by two different approvers.
- [ ] Confirm observations created from tables become drafts and follow the same review.
- [ ] Review restricted observations and the restricted vault status.

---

## E. Maps and geography — P1

- [!] **268 of 269 geographic units have boundaries.** Complete the missing unit.
- [ ] Upload images for all 63 maps (only about 10 currently have images).
- [ ] Assign the correct **responsible office** to each map. All maps currently show ICT Division.
- [ ] Review map codes and titles; numbers 04 and 06 were used as deliberate gaps at one point.
- [ ] Confirm map Source displays the responsible office, not ICT by default.
- [ ] Test map image upload and the 8 MB limit.
- [ ] Test the Leaflet/OpenStreetMap view and mobile layout.
- [ ] Confirm the map register print/PDF and print-all-maps view.

---

## F. Reports and user experience — P1

- [ ] Open every report page: Summary, Data dashboard, Submission progress, Data register.
- [ ] Print each report and confirm headings, page breaks and totals.
- [ ] Download PDF, CSV and Excel for a table and an observation.
- [ ] Confirm numbers show commas and currency shows `PHP 1,234.50`.
- [ ] Confirm the data-register print includes tables, Projects and the map register.
- [ ] Confirm the data-register tag filter and Tags column.
- [ ] Add a global tag filter to the Summary report and dashboard charts if required.
- [ ] Decide whether computed TOTAL rows should be included in CSV/Excel exports.
- [ ] Test on a phone and a tablet.
- [ ] Run an accessibility/contrast and keyboard-navigation check.

---

## G. Deployment and backups — P0

- [!] **Backup artifact upload is failing** with GitHub Actions “Artifact storage quota has been hit”.
- [ ] Free or raise GitHub artifact storage, or send backups to approved off-server storage.
- [ ] Confirm the nightly backup workflow runs successfully after the change.
- [ ] Copy one backup ZIP to a separate machine/account.
- [ ] Restore a backup ZIP into a test database and verify tables and uploads.
- [ ] Confirm Hostinger’s own account backups are enabled.
- [ ] Confirm deploy workflow succeeds after a test commit.
- [ ] Confirm `TARGET_DIR` and `APP_URL` repository variables match the live domain/path.
- [ ] Confirm SSL, HTTPS redirect and secure cookies.
- [ ] Confirm PHP version and required extensions on Hostinger.
- [ ] Confirm `writable/` exists and is writable after each deploy.
- [ ] Test a rollback to the previous Git commit and previous database backup.
- [ ] Add alerting/monitoring for failed deploys and failed backups.

---

## H. Mail and scheduled jobs — P1

- [ ] Configure SMTP in Mail settings.
- [ ] Send a test message and confirm it leaves the Mail queue.
- [ ] Confirm cron for `php spark bpdd:remind` if reminders are required.
- [ ] Confirm cron for `php spark bpdd:mail`.
- [ ] Confirm the submission due-date reminders match the 2026 Annual period.

---

## I. Testing and release quality — P1

- [ ] CI is green on `main`.
- [ ] Run the full PHPUnit suite against a fresh `bpdd_test` database.
- [ ] Add browser/E2E tests for sign-in, table entry, publish, maps and print.
- [ ] Create a staging environment before the next major change.
- [ ] Load-test the dashboard, data register and map with realistic volumes.
- [ ] Review logs after each smoke test for warnings/errors.

---

## J. Documentation and training — P1

- [ ] Update **User guide** after any workflow/UI change.
- [ ] Update **Presentation** after any major feature change.
- [ ] Verify the 23 guide screenshots still match the live UI.
- [ ] Train one PPDO administrator, one reviewer and one approver.
- [ ] Train each office submitter on templates, geography columns and linked indicators.
- [ ] Hand over credentials through the approved password manager — never by chat or Git.
- [ ] Record data-protection, retention and export rules in the handoff folder.
- [ ] Complete `handoff.md` with named owners and contact details.

---

## K. Go-live sign-off

- [ ] PPDO accepts the catalog and table templates.
- [ ] Data Protection Officer accepts classification and restricted-data controls.
- [ ] ICT accepts deployment, backups and monitoring.
- [ ] At least one table and one observation are published end to end.
- [ ] All P0 items are closed.
- [ ] Sign-off dated and filed.

**Signed:** ____________________  **Role:** ____________________  **Date:** __________

**Signed:** ____________________  **Role:** ____________________  **Date:** __________
