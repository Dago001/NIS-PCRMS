#!/usr/bin/env bash
# NIS-PCRMS Verified Database Restoration Script
# Usage: ./scripts/restore-db.sh /path/to/nis_pcrms_YYYYMMDD_HHMMSS.sql.gz.enc [target_db]
set -euo pipefail

if [[ $# -lt 1 ]]; then
    echo "Usage: $0 <encrypted_backup_file> [target_database]"
    exit 1
fi

BACKUP_FILE="$1"
TARGET_DB="${2:-nis_pcrms}"
DB_USER="${DB_USERNAME:-nis_pcrms}"
PASSPHRASE_FILE="${NIS_BACKUP_KEY_FILE:-/etc/nis-pcrms/backup-passphrase.key}"

if [[ -f "${BACKUP_FILE}.sha256" ]]; then
    echo "Verifying SHA-256 backup checksum..."
    sha256sum -c "${BACKUP_FILE}.sha256"
fi

echo "Decrypting and restoring into database '${TARGET_DB}'..."
openssl enc -d -aes-256-cbc -pbkdf2 -iter 100000 -pass "file:${PASSPHRASE_FILE}" -in "${BACKUP_FILE}" \
    | gunzip \
    | mysql -u "${DB_USER}" "${TARGET_DB}"

echo "Restoration completed. Run 'php artisan audit:verify' immediately to validate ledger integrity."
