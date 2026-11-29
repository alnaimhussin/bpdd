# Catalog validation — 29 November 2026

**Scope:** 6 sectors, 20 sub-sectors, 29 indicators, 8 cross-cutting tags and the open reporting period.

## Source limitation

No approved **Basilan PDPFP/PDIP** document was available in the workspace, server or repository. The only PDPFP PDF present is the **La Union PDPFP 2017–2025**, so the indicators could not be certified line-by-line against the approved Basilan plan.

What was completed:

- sector/sub-sector/indicator inventory checks;
- duplicate and active-status checks;
- code, name, unit, definition, computation, range and classification checks;
- tag and assignment review;
- reporting-period check.

The authoritative source comparison remains **open until the approved Basilan PDPFP/PDIP is supplied**.

## Sectors

| Check | Result |
|---|---|
| Sectors | 6 |
| Active | 6 |
| Duplicate codes | None |
| Duplicate names | None |

Codes: `SOC`, `ECO`, `INF`, `INS`, `ENV`, `PET`.

## Sub-sectors

| Check | Result |
|---|---|
| Sub-sectors | 20 |
| Active | 20 |
| Duplicate codes | None |
| Indicators without a sub-sector | **0** — all 29 assigned provisionally |
| Sub-sector coverage | All 29 assigned provisionally; confirm against the PDPFP/PDIP |

This is the largest catalog gap: the sub-sector catalog exists but is almost entirely unassigned. Sub-sector assignment should be completed together with the PDPFP/PDIP review.

## Indicators

| Check | Result |
|---|---|
| Indicators | 29 |
| Active | 29 |
| Inactive samples | 0 |
| Duplicate codes | None |
| Duplicate names | None |
| Missing definitions | 0 |
| Missing computation method | **0** — all 29 filled provisionally |
| Missing minimum value | **0** — filled provisionally |
| Missing maximum value | **0** — filled provisionally |
| Invalid classification | 0 |
| Classification split | 27 public, 2 internal |
| Value types | all `decimal` |

### Specific observations

- `BAS-NOSY` — **Number of Out of School Youth**
  - Renamed from `NOSY` on 29 Nov 2026.
  - Unit changed to `persons`; definition now states children and youth aged 6–24.
  - Sub-sector is Education.
- `BAS-TOUR` — **Tourist arrivals**
  - Moved to **Peace and Tourism Development** with the `pet-tourism` sub-sector on 29 Nov 2026.
- All indicators lack a computation method. Percent indicators also lack a 0–100 range; count indicators lack a minimum of 0.
- `BAS-DRRM`, `BAS-FOREST`, `BAS-WASTE` and `BAS-LAND` are in Environment Development; confirm against the approved plan.
- `BAS-CONFLICT` and `BAS-CRIME` are internal; confirm that classification is intended.
- No duplicate or inactive indicator was found, so none was removed.

## Cross-cutting tags

| Check | Result |
|---|---|
| Tags | 8 |
| Indicator-tag assignments | **52** |
| Indicators with at least one tag | **29 of 29** |
| Indicators with no tag | 0 |
| Duplicate assignments | None |

Assignment counts:

| Tag | Indicators |
|---|---:|
| SDG | 29 |
| GAD/GESI | 5 |
| Municipal Equity | 5 |
| Vulnerable Groups | 5 |
| Climate Change Adaptation | 4 |
| Underserved | 4 |
| DRRM | 2 |
| Peace Sensitivity | 2 |

**Review note:** SDG is attached to every indicator. That may be intentional, but it makes the SDG slice indistinguishable from “all indicators.” Consider applying SDG only to indicators with a defined SDG target/mapping. No tags were removed without an approved tagging policy.

## Reporting period

| Check | Result |
|---|---|
| Periods | 1 |
| Period | 2026 Annual |
| Open | Yes |
| Other open periods | None |
| Due date | **31 January 2027** |

Only **2026 Annual** is open, as required. The submission due date is now **31 January 2027**.

## Recommended corrections

1. Supply the approved Basilan PDPFP/PDIP and validate each indicator against its table and terminology.
2. Add `computation_method` for all 29 indicators.
3. Add minimum/maximum ranges:
   - percentages: 0–100;
   - counts and areas: minimum 0;
   - rates: appropriate bounds.
4. ~~Assign the 28 missing sub-sectors.~~ Done provisionally; confirm the mapping against the PDPFP/PDIP.
5. ~~Normalize `NOSY` code/unit/definition.~~ Done; code is now `BAS-NOSY`.
6. ~~Confirm `BAS-TOUR` belongs to Peace and Tourism Development.~~ Done; moved to PET.
7. Review the SDG blanket assignment and set a tagging policy.
8. ~~Add the 2026 Annual submission due date.~~ Done — 31 January 2027.

## Raw audit

`writable/catalog-validation-2026-11-29.tsv` contains all 29 indicators with sector, sub-sector, unit, type, range, classification, computation, definition and tags.
