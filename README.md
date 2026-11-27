# NIS Passport Custody and Records Management System (NIS-PCRMS)

**Classification:** Internal Government Records Management Application  
**Institution:** Nigeria Immigration Service (NIS) — Document Fraud Unit (DFU)

---

## Overview

**NIS-PCRMS** is an enterprise government records management and physical asset custody tracking platform engineered for the Nigeria Immigration Service Document Fraud Unit. It maintains an immutable digital inventory, exact hierarchical physical storage identification, controlled chain-of-custody transfers, investigation and legal-hold tracking, multi-level authorised release workflows, and cryptographically hash-chained audit logs for passports seized, recovered, found abandoned, surrendered, or reported lost abroad and received by the NIS.

## Approved Technology Stack

| Layer | Technology |
|---|---|
| Backend Framework | Laravel 13 (PHP 8.3+) — Modular MVC Monolith |
| Database | MySQL 8.4 LTS (InnoDB, normalised 33+ tables) |
| RBAC & Activity | Spatie Laravel Permission + Spatie Laravel Activitylog + Append-Only Hash-Chained `audit_logs` |
| Cache & Queues | Redis + Laravel Queues |
| Frontend | Laravel Blade, HTML5, CSS3, Vanilla ES6+ JS, Bootstrap 5 (custom NIS enterprise design system), Lucide Icons, Chart.js, ZXing JS |
| Documents & Exports | Simple QrCode, Laravel DomPDF, Laravel Excel, Intervention Image |
| Testing & API Docs | PHPUnit + Scribe |

> Strictly excludes React, Next.js, Vue, Angular, and Tailwind CSS.

## Core Modules

1. **User & Officer Management** — Individual accountable officer accounts (rank, service number, formation), 7 least-privilege roles, TOTP MFA, lockout controls, login monitoring.
2. **Management Dashboard** — 100% live database KPIs (all 11 operational statuses), Chart.js analytics, pending approvals, overdue returns, and vault occupancy.
3. **Passport Registration (Sections A–F)** — Full intake workflow supporting Nigerian & foreign passports, draft saving, duplicate prevention with supervisor exception governance, auto-generated `DFU-YYYY-NNNNNN` tracking numbers, opaque zero-PII QR tokens, and registration acknowledgements.
4. **Passport Search & QR Tracking** — Multi-filter server-side search with masked passport numbers by default, mobile camera ZXing QR scanning, manual lookup fallback, and printable archival labels.
5. **Physical Storage Management** — 5-level hierarchy (`Room → Cabinet → Shelf → Box → Envelope/Pouch`), database-enforced single active slot per passport, full placement history, and inventory reconciliation.
6. **Custody & Movement** — Retrievals, temporary issuances with overdue tracking, officer/unit/formation/foreign/diplomatic transfers, mandatory two-step recipient handover acknowledgement, and separation of duties.
7. **Investigation Management** — Forensic case dossiers, linked passport exhibits, encrypted evidence uploads, and legal/investigative holds that strictly lock release progression until lifted by authorised supervisors.
8. **Controlled Release Management** — 11-step workflow: claimant request, identity & entitlement verification, automated hold clearance, multi-level supervisor approval (no self-approval), physical handover, recipient acknowledgement, official PDF Release Receipt, and permanent archival preservation.
9. **Foreign Agencies & Diplomatic Missions** — Registry of international law enforcement/border agencies and Nigerian Embassies/High Commissions.
10. **Reports, Analytics & Immutable Audit Trail** — All 15 institutional reports with PDF/Excel/CSV audited exports and SHA-256 hash-chain integrity verification (`php artisan audit:verify`).

## Quick Installation (Development / Staging)

```bash
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
# Configure MySQL & Redis credentials in .env
php artisan migrate --seed

# Controlled first-time System Administrator provisioning (no hardcoded default password)
php artisan nis:provision-admin
```

For local non-production QA with **100% synthetic test data** only:

```bash
php artisan db:seed --class=SyntheticDemoSeeder
```

## Automated Testing & Audit Verification

```bash
php artisan test
php artisan audit:verify
```

## Documentation Suite

- [Deployment Guide](docs/DEPLOYMENT_GUIDE.md)
- [Database Documentation](docs/DATABASE_DOCUMENTATION.md)
- [Security Assessment Report](docs/SECURITY_ASSESSMENT_REPORT.md)
- [Administrator Manual](docs/ADMINISTRATOR_MANUAL.md)
- [Officer User Manual](docs/OFFICER_USER_MANUAL.md)
- [Production Readiness Report](docs/PRODUCTION_READINESS_REPORT.md)
- [Development Progress Report](docs/DEVELOPMENT_PROGRESS_REPORT.md)
