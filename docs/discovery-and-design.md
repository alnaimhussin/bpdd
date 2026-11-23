# BPDD discovery and initial design

**Discovery date:** 23 November 2026

## Existing workspace

The BPDD directory contained no application files or database artifacts. It contained only an empty directory layout copied from `www/penms`; therefore there are no BPDD features or records to migrate or preserve yet.

The PENMS reference application uses CodeIgniter 4.7.4, PHP 8.2+, MySQL migrations, controllers/models/views, session-based sign-in, role-aware page access, and Leaflet map views. Its framework runtime is stored in its local `system/` directory. PENMS domain modules and database configuration are not appropriate for reuse. PHP 8.4.15, Composer, and the required PHP extensions are available. The BPDD Composer dependencies are not installed, and no local `.env` database credentials or database have been configured, so application boot and migration execution remain pending.

## Initial architecture

- **Framework:** CodeIgniter 4; MySQL/MariaDB configuration is supplied through environment variables.
- **Catalogs:** sectors, sub-sectors, offices, indicators, units, reporting periods, and official geographic units are configurable reference data.
- **Observations:** one record per indicator, period, geography, and source submission. A state field distinguishes reported, estimated, provisional, suppressed, restricted, and missing values from numeric zero.
- **History:** observation revisions and workflow events are append-only records; changing a submitted value creates a new revision rather than overwriting its history.
- **Sources and access:** source documents and classification belong to the submission/observation. Role and office scope are checked on the server. Public access requires publication status and public classification.
- **Planning links:** plan outcomes/targets and PPAs/projects reference indicators and geographies without replacing the official budget, procurement, accounting, or project systems.

## Initial workflow

1. PPDO configures indicator definitions, reporting periods, geographic coverage, office assignments, and due dates.
2. A designated office submits an observation and source citation or document.
3. Server validation checks required metadata, numeric types, period/geography/indicator references, units, and duplicate scope.
4. PPDO reviews the source and consistency, then validates or returns the submission with comments.
5. A separate authorized approver publishes validated, appropriately classified observations.
6. Each action and revision is recorded with actor and timestamp; old revisions remain retrievable.

## First implementation increment

This increment establishes the CodeIgniter application shell and local framework runtime, environment-based database setup, initial relational schema, six sector and cross-cutting tag seeds, configurable catalog screens for offices/sub-sectors/indicators/periods/geographies/office assignments/users, office-scoped observation entry, revision snapshots, audit events, submit-review-return-validate-publish workflow, and CSV template/import/export with row-level validation. Excel workbooks, complete GIS editing, report builder, automated reminders, production identity lifecycle, and a separately stored privacy-reviewed restricted-data area remain later increments.

## Data model proposal

Core tables: `sectors`, `sub_sectors`, `offices`, `users` (including a single assigned office and role), `indicator_office_assignments`, `geographic_units`, `reporting_periods`, `indicators`, `indicator_observations`, `observation_revisions`, `source_documents`, `workflow_events`, `cross_cutting_tags`, `indicator_tags`, `plan_frameworks`, `plan_targets`, `projects`, `indicator_project_links`, `spatial_layers`, and `audit_logs`.

Observation uniqueness is scoped by indicator, period, geography, and submitting office. A separate value-state field prevents missing, suppressed, not-applicable, or restricted values from being encoded as numeric zero. Sensitive values and documents must remain server-side and must be filtered by both role and classification on every query/export.

## Operational decisions to confirm before production

- Official PSA/PSGC geographic codes and the authoritative Basilan boundary/barangay layers to load.
- Named PPDO approvers, office stewards, data retention periods, and publication approval rules.
- The provincial hosting domain, TLS termination, mail service, backup target, and approved database credentials.
- Which existing office spreadsheets are approved for import and the authorized source agreements for agency data.
