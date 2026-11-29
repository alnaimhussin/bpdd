# Data-table register validation — 29 November 2026

**Scope:** all 55 data tables, their headings, units, supplying offices, geography questions, indicator links and the three published submissions.

## Source limitation

The approved **Basilan PDPFP/PDIP** is still not available in the workspace, server or repository. The only PDPFP PDF present is the **La Union PDPFP 2017–2025**. Headings and units therefore cannot be certified line-by-line against the approved Basilan document; that remains an open PPDO action.

## Completed normalization

| Check | Result |
|---|---:|
| Tables in register | 55 |
| Table supplying offices | Corrected in the ownership pass |
| Geography columns converted from Text | **25** |
| Rows backfilled with `geography_id` | 0 — existing rows already had geography or no matching place |
| Indicator links applied | **14** |
| Published submissions | 3 |
| Sample submissions labelled | 2 |
| First official population table | `PDPFP-DF-01` |

### Geography questions

All matching City / Municipality / Barangay / District questions were changed from `TEXT` to `GEOGRAPHY`, so inline entry and import now use the geographic catalog instead of free text. Examples:

- `PDPFP-T-55` — Municipality / City
- `PDPFP-T-59` — District / Municipality / City
- `PDPFP-T-54` — Municipality / City
- Hazard, exposure, agriculture and road tables with municipality/barangay columns

### Indicator links

Linked where the table question clearly represents an existing indicator:

- `PDPFP-DF-01` — land area, population 2020, growth rate, density 2020
- `SOC-DF-001` — population, households, land area
- `SOC-DF-003` — age 10–18 → Number of Out of School Youth
- `PDPFP-T-41` — fish production
- `PDPFP-T-42` — livestock production
- `PDPFP-T-43` — tourist arrivals
- `PDPFP-T-52` — households
- `PDPFP-T-55` — electrification percentage
- `PDPFP-T-59` — population 2020

Other tables have headings that are rates, ranks, risk scores or narrative values without a matching active indicator; they were left unlinked rather than forced.

## La Union wording and sample data

- Removed the last explicit La Union description from `PDPFP-T-03`.
- Replaced the `PDPFP-DF-01` note with its PSA census source.
- **Decision:** keep the other two published submissions as explicitly labelled demo data, not as official statistics:
  - `SOC-DF-001` — population by municipality, source Wikipedia/PSA
  - `SOC-DF-003` — Out of School Youth, source PSWDO
- No rows were deleted. `PDPFP-DF-01` is treated as the first official population table because its source is PSA 2015/2020 census data.

## First official table and sync test

- `PDPFP-DF-01 — Land Area, Population, Density and Doubling Time by City / Municipality` is published.
- Its source is now **PSA 2015 and 2020 Census of Population and Housing**; the La Union note is gone.
- **Sync linked values** was tested on submission 20:
  - result: **0 new observations, 56 values skipped**
  - skips were expected because the linked values already have observations or lack the required geography.
- OSY linked-indicator sync was previously verified end to end with a draft observation.

## Still open

1. Obtain the approved Basilan PDPFP/PDIP and verify every heading and unit.
2. Review the remaining table titles that still contain historical years or wording inherited from the source template.
3. Decide whether the two demo submissions should eventually be replaced by official figures or removed.
4. Confirm the new `GEOGRAPHY` column types with PPDO before importing more data.
5. Add links only where a table question has a defined indicator.
