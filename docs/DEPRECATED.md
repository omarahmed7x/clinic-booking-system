# Deprecated

Nothing is deleted here. Anything in this file is **not used by any live code** and stays in the database until there is an explicit decision to remove it (after a backup that has been restored and verified).

## The `payments` table
- Created in `2026_12_03_000100_v4_roles_specialties_schedule_payments.php`.
- There is no `App\Models\Payment` model and no code reads or writes it (confirmed by searching `app/`, `resources/` and `routes/`).
- Why: online payments and paid/outstanding tracking were removed by the owner's decision. Payment is cash at the visit.
- The `ClinicV4Test` test confirms the upgrade path handles it correctly, and no endpoint writes to it.

## The related appointment columns
| Column | Status |
|---|---|
| `appointments.payment_method` | Used nominally only (always `cash`), part of the booking contract. No financial logic depends on it. |
| `appointments.payment_reference` | Unused (validation rejects any value: `max:0`). |
| `appointments.payment_receipt_path` | Never written anywhere. `App\Support\Retention` deletes old files if any exist and cleans the column: cleanup logic only, no display and no upload. |

## How to remove them later (if the owner agrees)
1. A full backup, plus a successful restore test.
2. A new migration (not an edit of the old one) guarded by `Schema::hasTable('payments')` / `hasColumn(...)`, refusing to drop while rows exist.
3. Run the full test suite, and `clinic:backup` and `clinic:restore` against a throwaway database.
