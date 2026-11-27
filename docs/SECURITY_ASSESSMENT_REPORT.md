# NIS-PCRMS Security Assessment Report

**Security Engineering Target:** OWASP ASVS Level 2 & OWASP Top 10  
**Assessment Scope:** Authentication, RBAC/SoD, Cryptography, Private Document Vault, Audit Integrity, Transport & HTTP Hardening

---

## 1. Executive Security Posture

Security controls were designed and implemented from Phase 1 across every application layer rather than retrofitted. Automated security tests (`tests/Feature/SecurityAndAccessControlTest.php`) execute against MySQL InnoDB and verify enforcement of all critical controls.

## 2. OWASP ASVS Level 2 Control Matrix

| Control Area | Implementation in NIS-PCRMS | Verification |
|---|---|---|
| **V2 Authentication** | Individual officer accounts (email or NIS service number), bcrypt (12 rounds), minimum 12-char mixed/numeric/symbol passwords, configurable rate limiting + account lockout (`max_login_attempts`, `lockout_minutes`), `login_histories` telemetry, session regeneration on login/MFA, `Auth::logoutOtherDevices()` on password change, expiring 30-min reset tokens, RFC 6238 TOTP MFA with 8 one-time recovery codes. | Verified via `SecurityAndAccessControlTest` |
| **V4 Access Control** | Server-side Spatie RBAC across 7 least-privilege roles + Laravel Policies (`PassportPolicy`, `ReleaseRequestPolicy`, `InvestigationCasePolicy`) + `EnsureAccountActive` middleware. **Separation of Duties (SoD)** strictly prevents self-approval of release requests and external transfers. | Verified via RBAC & SoD automated tests |
| **V5 Input Validation** | Dedicated Form Requests (`StorePassportRequest`), strict allow-lists, Eloquent parameterised queries (zero raw unescaped SQL), Blade `{{ }}` auto-escaping preventing XSS, CSRF tokens on all state-changing routes. | Verified across all controllers |
| **V6 Cryptography & Data Protection** | Laravel AES-256-CBC encryption at rest for passport numbers (`passport_number_encrypted`), holder contact PII, claimant ID/contact PII, foreign agency contacts, MFA secrets, and private vault files. Passport numbers are masked (`SY*****01`) in listings and summaries; unmasked viewing requires `passports.view_unmasked` permission and is audited. | Verified via encryption & masking tests |
| **V7 Logging & Audit** | Append-only `audit_logs` ledger with sequential SHA-256 cryptographic hash chaining (`AuditService::verifyChain()`), PII/password/token redaction, Eloquent immutability hooks, and MySQL `BEFORE UPDATE` / `BEFORE DELETE` triggers. | Verified via SQL trigger & `audit:verify` |
| **V12 File Upload & Storage** | Private vault (`storage/app/private/vault`) completely outside `public/`. Extension allow-list, server-side MIME detection, binary magic-byte verification (rejects spoofed PHP/executable payloads), Intervention Image EXIF stripping, ClamAV hook, random UUID `.enc` filenames, AES encryption at rest, SHA-256 integrity verification on streaming download, and `document_access_logs`. | Verified via spoofed-upload & encrypted-disk tests |
| **V14 HTTP Security** | `SecurityHeadersMiddleware` sets CSP, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy`, `Strict-Transport-Security` (when HTTPS enabled), and `Cache-Control: no-store` for authenticated responses. Custom error views (`403`, `404`, `500`) prevent stack-trace disclosure. | Verified via header assertions |

## 3. Honest Audit Integrity Disclosure (Governance Note)

Ordinary relational database tables cannot be claimed to be unconditionally tamper-proof against a hostile OS root or MySQL DBA superuser. NIS-PCRMS mitigates tampering through defense-in-depth:
1. Application-layer append-only Eloquent guards.
2. MySQL `BEFORE UPDATE` and `BEFORE DELETE` triggers.
3. Cryptographic SHA-256 hash chaining (`previous_hash -> record_hash`) verified daily via `php artisan audit:verify` so any out-of-band tampering breaks the chain deterministically.
4. Production deployment guidance enforcing restricted database user privileges (`SELECT, INSERT` only on `audit_logs`) and periodic external write-once archiving of audit snapshots.

## 4. QR Code Privacy Architecture

Printed archival QR labels encode **only** the authenticated URL containing an opaque 48-character cryptographically random hex token (`/qr/resolve/{token}`). Zero passport numbers, holder names, dates of birth, or case details exist inside any QR code. Unauthenticated scans redirect to Officer Sign In.
