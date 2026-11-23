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
| `geographic_units` | Parent-child hierarchy and official code slot. No boundary geometry is invented or seeded. |
| `reporting_periods` | Period label/type, start/end, due date, and open/closed state. |
| `cross_cutting_tags`, `indicator_tags` | GAD/GESI, vulnerable groups, climate, DRRM, peace sensitivity, SDGs, municipal equity, and underserved areas. |

## Observations and governance

| Table | Purpose |
|---|---|
| `indicator_observations` | Current observation value/state, indicator, period, geography, submitting office, source citation, classification, workflow status, and submit/review/publish timestamps. A unique key prevents duplicates for the same indicator, period, geography, and office. |
| `observation_revisions` | Append-only JSON snapshots with revision number, actor, reason, and timestamp. |
| `workflow_events` | Append-only create/submit/return/validate/publish events and comments. |
| `audit_logs` | Sign-in/out, record, publication, access, and administration events. |
| `source_documents` | Private file/URL metadata attached to observations or projects. The table exists; upload/download screens are not implemented. |

`value_state` recognizes `reported`, `estimated`, `provisional`, `not_applicable`, `not_reported`, `suppressed`, and `restricted`. Numeric zero remains a valid numeric value. Non-numeric states require a null numeric field. `source_method` is set to `manual` by the form and `imported_csv` by the CSV import. API methods are reserved for later integrations.

`workflow_status` currently uses `draft`, `submitted`, `returned_for_correction`, `validated`, and `published`. Published state alone does not make a record public: classification must also be `public`. Executive accounts see published public/internal records; public-viewer accounts see published public records; office contributors are scoped to their office; restricted records are limited to system administrators and the data protection officer role.

## Planning and GIS link tables

`plan_frameworks` and `plan_targets` hold adopted plan frameworks and indicator targets. `projects` and `indicator_project_links` hold a planning-level PPA/project summary and links to indicators. They are not substitutes for official procurement, accounting, budgeting, or project-management records. `spatial_layers` stores layer metadata and a private storage path; it does not yet ingest GIS geometry or render maps.

## Classification rules

Use `public` only after publication authorization; `internal` for routine provincial planning use; `confidential` for restricted office/PPDO access; and `restricted` for data requiring a separate privacy/security review. The current implementation applies role checks to restricted observations, but it does not yet provide the separate restricted-data store required for household-level, CBMS, personal, or sensitive incident data. Do not enter those records in BPDD until that architecture is approved and implemented.
