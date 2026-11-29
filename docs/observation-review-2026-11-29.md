# Observation review — 29 November 2026

## Result

| Check | Result |
|---|---:|
| Draft observations before review | 57 |
| Published after review | **56** |
| Withheld demo draft | **1** |
| Missing source | 0 |
| Missing geography | 0 |
| Restricted observations | 0 |
| Encrypted restricted payloads | 0 |

The 56 published observations come from the first official population table, `PDPFP-DF-01`:

- Land area
- Population 2020
- Population growth rate 2015–2020
- Population density 2020

Each value is for one geographic unit and has a source name pointing to the data table.

## Workflow used

The table-generated observations went through the normal workflow:

1. Submitted by the administrator.
2. Validated by the `ppdo-reviewer` account.
3. Published by the administrator.

Workflow events and audit entries were recorded at each step.

## Withheld demo observation

The single observation created from `SOC-DF-003 — Out of School Youth` remains an **unpublished draft**. It was not published because the OSY table is still labelled demo data pending official PSWDO validation. It should be deleted or returned to the office for an official figure.

## Restricted data and vault

- All 57 observations were classified **public**.
- There were no confidential or restricted observations.
- No row had `is_encrypted = 1` or an `encrypted_payload`.
- Therefore the restricted vault was **reviewed but not exercised** with real data.

The vault is opt-in via:

```ini
restricted.encrypt = true
restricted.key = base64:<32-byte key>
restricted.keyId = production-2026
```

Before the first restricted observation is created, the DPO should confirm the key is present, backed up off-server and tested with a non-production record.

## Recommendation

- Keep the 56 population observations published.
- Delete the OSY demo draft, or return it for an official PSWDO value.
- Test the vault with a non-production restricted record when the first restricted dataset is approved.
- Continue requiring source and geography before an observation can be submitted.
