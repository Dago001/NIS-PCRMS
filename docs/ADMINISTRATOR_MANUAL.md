# NIS-PCRMS System Administrator Manual

**Audience:** System Administrators & NIS ICT Governance Officers

---

## 1. Controlled First-Time Administrator Provisioning

NIS-PCRMS ships with **no default administrator password**. Provision the initial administrator via CLI on the server:

```bash
php artisan nis:provision-admin
```

You will be prompted for full name, official NIS email, unique NIS service number, rank, and a 12+ character strong password. Immediately enrol TOTP Multi-Factor Authentication under **Officer Profile → MFA Security** on first login.

## 2. Officer Account & RBAC Governance

Navigate to **User Management**:
- **Individual Accountability:** Every officer must have an individual account tied to their unique NIS Service Number. Shared accounts are prohibited.
- **Role Assignment (Least Privilege):**
  1. `System Administrator` — Full system configuration, user provisioning, and technical oversight.
  2. `Unit Commander` — Command oversight, external transfer approval, hold lifting, release approval, duplicate exceptions, reports, and audit review.
  3. `Records Officer` — Passport registration, draft finalisation, supporting document uploads, foreign agency directory, and QR label printing.
  4. `Custody Officer` — Physical storage hierarchy management, vault placement/relocation, retrieval/transfer initiation, returns, and physical inventory reconciliation.
  5. `Investigating Officer` — Investigation case dossiers, exhibit linking, investigative/legal hold imposition, forensic notes, and evidence uploads.
  6. `Release Officer` — Release request creation, claimant identity & entitlement verification, automated hold checks, physical handover, and official receipt issuance.
  7. `Audit Officer` — Read-only access across all operational modules, unmasked inspection (audited), report exports, and SHA-256 audit chain verification.
- **Deactivation / Unlocking:** Never delete historical officer accounts (referenced by custody and audit records). Set status to `inactive` or `suspended` to immediately revoke access on the next request.

## 3. Physical Storage Vault Configuration

Navigate to **Storage Management → Add Storage Units**:
- Configure the 5-level physical hierarchy: **Room → Cabinet → Shelf → Box → Envelope/Pouch**.
- Assign responsible custodians at Room and Cabinet levels.
- Single-capacity pouches (`capacity = 1`) are protected at the database level against concurrent double-booking.

## 4. System Security & Workflow Settings

Navigate to **System Settings** to tune:
- Maximum failed login attempts & lockout duration.
- Minimum password length & rotation policy.
- Separation of Duties toggle (keep **ON** in production to prevent self-approval).
- Multi-level release approval depth (`1` or `2+` distinct approving supervisors).
- Temporary issuance return window & secondary email notification toggle.

## 5. Audit Integrity Verification & Backup Drills

- Click **Verify SHA-256 Hash Chain** on the **Audit Trail** page or execute `php artisan audit:verify` daily via cron.
- Review **Authentication & Failed Login Monitor** and **Document Access Logs** regularly for anomalies.
- Execute quarterly encrypted database restoration drills using `scripts/restore-db.sh` into an isolated staging database and confirm `audit:verify` returns `AUDIT CHAIN VALID`.
