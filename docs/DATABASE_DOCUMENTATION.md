# NIS-PCRMS Database Architecture Documentation

**Engine:** MySQL 8.4 LTS (`InnoDB`, `utf8mb4_unicode_ci`)  
**Migration Strategy:** Normalised Laravel Migrations with verified forward (`up`) and rollback (`down`) procedures.

---

## 1. Entity Relationship Overview

```mermaid
erDiagram
    COUNTRIES ||--o{ PASSPORT_HOLDERS : nationality
    COUNTRIES ||--o{ PASSPORTS : issuing_country
    COUNTRIES ||--o{ RECOVERY_RECORDS : recovery_country
    COUNTRIES ||--o{ FOREIGN_AGENCIES : located_in
    COUNTRIES ||--o{ DIPLOMATIC_MISSIONS : hosted_in
    PASSPORT_TYPES ||--o{ PASSPORTS : classifies
    PASSPORT_HOLDERS ||--o{ PASSPORTS : holds
    PASSPORTS ||--|| RECOVERY_RECORDS : documented_by
    PASSPORTS ||--o{ PASSPORT_DOCUMENTS : has_vault_files
    PASSPORTS ||--o{ STORAGE_LOCATIONS : stored_at
    STORAGE_ROOMS ||--o{ STORAGE_CABINETS : contains
    STORAGE_CABINETS ||--o{ STORAGE_SHELVES : contains
    STORAGE_SHELVES ||--o{ STORAGE_BOXES : contains
    STORAGE_BOXES ||--o{ STORAGE_ENVELOPES : contains
    STORAGE_ENVELOPES ||--o{ STORAGE_LOCATIONS : assigned_to
    PASSPORTS ||--o{ CUSTODY_ASSIGNMENTS : held_by
    PASSPORTS ||--o{ CUSTODY_TRANSACTIONS : movement_ledger
    PASSPORTS ||--o{ TRANSFER_REQUESTS : transfer_workflow
    TRANSFER_REQUESTS ||--o{ TRANSFER_APPROVALS : approved_by
    INVESTIGATION_CASES ||--o{ INVESTIGATION_PASSPORTS : links
    PASSPORTS ||--o{ INVESTIGATION_PASSPORTS : subject_of
    INVESTIGATION_CASES ||--o{ INVESTIGATION_DOCUMENTS : evidence
    PASSPORTS ||--o{ RELEASE_REQUESTS : release_workflow
    RELEASE_REQUESTS ||--o{ VERIFICATION_RECORDS : verified_by
    RELEASE_REQUESTS ||--o{ RELEASE_APPROVALS : authorised_by
    RELEASE_REQUESTS ||--o| RELEASE_RECEIPTS : issues
```

## 2. Core Data Integrity & Concurrency Controls

1. **Surrogate Primary Keys Only:** Passport numbers are **never** primary keys (`passports.id` is `BIGINT UNSIGNED AUTO_INCREMENT`, paired with unique `tracking_number` e.g. `DFU-2026-000001` and opaque 48-char `qr_token`).
2. **Encryption at Rest + Indexed Deduplication:**
   - `passports.passport_number_encrypted` stores Laravel AES-256-CBC ciphertext.
   - `passports.passport_number_hash` stores HMAC-SHA256 of the normalized uppercase number for exact indexed search and duplicate evaluation across `(issuing_country_id, passport_type_id, passport_number_hash)`.
   - `passports.unique_document_guard` enforces database-level uniqueness while allowing authorised supervisor duplicate/replacement exceptions (`duplicate_exception_approved = true` sets guard to `NULL` and links `duplicate_of_passport_id`).
   - `passports.passport_number_masked` displays redacted values (`A0****89`) in listings and summaries.
3. **Database-Enforced Single Active Storage & Single Active Custodian:**
   - `storage_locations.active_passport_id` (`UNIQUE NULLABLE`) makes it physically impossible for a passport to hold two active storage locations concurrently.
   - `storage_locations.active_envelope_id` (`UNIQUE NULLABLE`) prevents two passports from simultaneously occupying a single-capacity envelope/pouch.
   - `custody_assignments.active_passport_id` (`UNIQUE NULLABLE`) makes it physically impossible for a passport to have two active custodians simultaneously.
   - All custody and storage mutations execute inside `DB::transaction()` with `SELECT ... FOR UPDATE` row-level locks.
4. **Strict Historical Preservation (Zero Cascade Deletes):**
   - Foreign keys on `passports`, `storage_locations`, `custody_transactions`, `investigation_passports`, `release_requests`, `release_receipts`, and `audit_logs` use `RESTRICT ON DELETE`.
5. **Immutable Audit Ledger (`audit_logs`):**
   - Sequential `sequence_number`, SHA-256 `previous_hash` + `record_hash` canonical JSON hash chain, Eloquent model guards blocking `updating`/`deleting`, and MySQL `BEFORE UPDATE` / `BEFORE DELETE` triggers raising `SQLSTATE '45000'`.

## 3. Complete Table Inventory (33+ Required Tables)

| # | Table | Purpose |
|---|---|---|
| 1 | `users` | Individual NIS officer accounts (service number, rank, formation, MFA, lockout) |
| 2 | `roles` | Spatie RBAC roles (7 mandatory institutional roles) |
| 3 | `permissions` | Granular server-side RBAC permissions (`role_has_permissions`, `model_has_roles`) |
| 4 | `passports` | Core digital inventory with encrypted serials, opaque QR tokens, status & hold flags |
| 5 | `passport_holders` | Holder biographical identity with encrypted contact/national ID fields |
| 6 | `passport_types` | Standard, Official, Diplomatic, ETC, Foreign Ordinary/Official/Diplomatic, etc. |
| 7 | `countries` | ISO-3166 country/nationality reference directory |
| 8 | `recovery_records` | Overseas recovery/seizure circumstances, foreign references, diplomatic dispatch |
| 9 | `recovery_categories` | Seized, Lost, Found, Recovered, Abandoned, Surrendered, Other |
| 10 | `foreign_agencies` | Foreign border/police/immigration authorities (encrypted contacts) |
| 11 | `diplomatic_missions` | Nigerian Embassies, High Commissions, and Consulates General |
| 12 | `formations` | NIS Headquarters, Airport Commands, Border & State Commands |
| 13–17 | `storage_rooms`, `storage_cabinets`, `storage_shelves`, `storage_boxes`, `storage_envelopes` | 5-level physical vault hierarchy |
| 18 | `storage_locations` | Active & historical passport physical placement records |
| 19 | `custody_transactions` | Immutable movement ledger for all 11 custody transaction types |
| 20 | `custody_assignments` | Active/historical custodian assignments & expected return dates |
| 21 | `transfer_requests` | Two-step handover requests awaiting approval or recipient acknowledgement |
| 22 | `transfer_approvals` | Supervisor approval decisions on external transfers |
| 23–25 | `investigation_cases`, `investigation_passports`, `investigation_documents` | Forensic cases, linked exhibits, active legal/investigative holds, evidence vault |
| 26–28 | `release_requests`, `release_approvals`, `verification_records` | Controlled 11-step release governance, claimant verifications, multi-level SoD approvals |
| 29 | `passport_documents` | Encrypted private vault metadata & SHA-256 integrity digests |
| 30 | `release_receipts` | Official numbered collection receipts with acknowledgement hashes |
| 31 | `notifications` | Internal officer operational alerts |
| 32 | `audit_logs` | Append-only SHA-256 hash-chained audit ledger |
| 33 | `system_settings` | Configurable security, workflow, and operational parameters |
| + | `login_histories`, `investigation_notes`, `document_access_logs`, `storage_reconciliations`, `activity_log` | Supporting security telemetry, case notes, document access audit, physical reconciliations |
