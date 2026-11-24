# BPDD initial data dictionary

This describes the initial schema in `app/Database/Migrations/2026_11_23_000001_CreateBpddCore.php`. The migration seeds sector and tag catalogs, the PPDO office, and a Basilan province geography entry without setting a PSGC code.

## Catalogs and access

| Table | Purpose |
|---|---|
| `sectors`, `sub_sectors` | Six provincial sectors and configurable sub-sector labels. |
| `offices` | Provincial offices, component cities, municipalities, and partners. |
| `users` | Named account, assigned office, role, password hash, activation, and forced password-change state. |
| `indicator_office_assignments` | Which office reports each indicator, with primary/alternate stewards and a due day. |
| `indicators` | Code, definition, calculation method, unit, numeric type, bounds, classification, and sector. |
| `geographic_units` | Parent-child hierarchy and official code slot. `geometry_json` holds an optional GeoJSON boundary imported by an administrator; no boundary is invented or seeded. |
| `reporting_periods` | Period label/type, start/end, due date, and open/closed state. |
| `cross_cutting_tags`, `indicator_tags` | GAD/GESI, vulnerable groups, climate, DRRM, peace sensitivity, SDGs, municipal equity, and underserved areas. Tags are administered at `admin/tags` and assigned to indicators there. |

## Observations and governance

| Table | Purpose |
|---|---|
| `indicator_observations` | Current observation value/state, indicator, period, geography, submitting office, source citation, classification, workflow status, and submit/review/publish timestamps. A unique key prevents duplicates for the same indicator, period, geography, and office. |
| `observation_revisions` | Append-only JSON snapshots with revision number, actor, reason, and timestamp. |
| `workflow_events` | Append-only create/submit/return/validate/publish events and comments. |
| `audit_logs` | Sign-in/out, record, publication, access, and administration events. |
| `export_approvals` | Requests to export confidential or restricted data: requester, dataset, table id, justification, status, decision actor/time and note. An approval covers its dataset or table for seven days. |
| `source_documents` | Private source files and links attached to an observation or a data-table submission: title, agency, URL, stored file name/mime/size, classification, uploader. Files live under `writable/uploads/source-documents` and are served through a permission-checked download route. |

`value_state` recognizes `reported`, `estimated`, `provisional`, `not_applicable`, `not_reported`, `suppressed`, and `restricted`. Numeric zero remains a valid numeric value. Non-numeric states require a null numeric field. `source_method` is set to `manual` by the form, `imported_csv` by the CSV or Excel import, and `form_table` when a linked data-table question produces a draft observation. API methods are reserved for later integrations.

`workflow_status` currently uses `draft`, `submitted`, `returned_for_correction`, `validated`, and `published`. Published state alone does not make a record public: classification must also be `public`. Executive accounts see published public/internal records; public-viewer accounts see published public records; office contributors are scoped to their office; restricted records are limited to system administrators and the data protection officer role.

## Planning and GIS link tables

`plan_frameworks` and `plan_targets` hold adopted plan frameworks and indicator targets. `projects` and `indicator_project_links` hold a planning-level PPA/project summary and links to indicators. They are not substitutes for official procurement, accounting, budgeting, or project-management records. `spatial_layers` stores layer metadata and a private storage path; it does not yet ingest GIS geometry or render maps.

## Data tables (matrix data)

| Table | Purpose |
|---|---|
| `data_forms` | A table an administrator defines: code, title, sector/sub-sector, supplying office, classification, required flag, status, and current shape version. |
| `form_versions` | The shape history. A form with submissions moves to a new version when its questions change, so older rows stay readable. |
| `form_columns` | The questions: heading, stable key, data type, unit, list options, bounds, required/total flags, help text, order, and an optional indicator link. |
| `form_submissions` | One office's copy of a table for one reporting period: classification, workflow status (draft, submitted, validated, returned for correction, published), reviewer note, source fields (a source name is required before submission), and submit/validate/publish actors and times. Unique per form, period, and office. |
| `form_rows` | The answers: `data_json` keyed by `column_key`, with the row label, resolved geography, and reference year lifted out for listing. |
| `form_revisions` | JSON snapshots of a submission's rows taken when it is sent for review, with revision number, actor, reason, and timestamp. |
| `form_uploads` | Every committed sheet: file name, column mapping, rows offered/written/replaced, and uploader. |

Column types are `TEXT`, `NUMBER`, `DECIMAL`, `PERCENT`, `CURRENCY`, `DATE`, `YEAR`, `SELECT`, and `GEOGRAPHY`. A `GEOGRAPHY` value must match an active `geographic_units` name or PSGC code; the resolved unit id is stored on the row. Imports accept CSV and Excel workbooks (`.xlsx`/`.xls`) and are all-or-nothing: the sheet is checked in full and nothing is written on any error. Templates and exports are offered in both formats. A question may carry a `linked_indicator_id`; publishing the table turns each numeric value in that column into a **draft** `indicator_observations` row (source method `form_table`), unless the indicator is not assigned to the office, the row has no geography, or the observation already exists.



## Classification rules

Use `public` only after publication authorization; `internal` for routine provincial planning use; `confidential` for restricted office/PPDO access; and `restricted` for data requiring a separate privacy/security review. The current implementation applies role checks to restricted observations, but it does not yet provide the separate restricted-data store required for household-level, CBMS, personal, or sensitive incident data. Do not enter those records in BPDD until that architecture is approved and implemented.
