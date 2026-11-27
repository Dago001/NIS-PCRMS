#!/usr/bin/env bash
# NIS-PCRMS Encrypted Daily MySQL Database Backup Script
# Store encryption passphrase separately from backup destination!
set -euo pipefail

BACKUP_DIR="${NIS_BACKUP_DIR:-/var/backups/nis-pcrms/db}"
RETENTION_DAYS="${NIS_BACKUP_RETENTION_DAYS:-90}"
DB_NAME="${DB_DATABASE:-nis_pcrms}"
DB_USER="${DB_USERNAME:-nis_pcrms_backup}"
PASSPHRASE_FILE="${NIS_BACKUP_KEY_FILE:-/etc/nis-pcrms/backup-passphrase.key}"
TIMESTAMP="$(date +%Y%m%d_%H%M%S)"
OUT_FILE="${BACKUP_DIR}/${DB_NAME}_${TIMESTAMP}.sql.gz.enc"
LOG_FILE="/var/log/nis-pcrms-backup.log"

mkdir -p "${BACKUP_DIR}"
chmod 700 "${BACKUP_DIR}"

if [[ ! -f "${PASSPHRASE_FILE}" ]]; then
    echo "[$(date -Iseconds)] ERROR: Backup encryption key file not found: ${PASSPHRASE_FILE}" | tee -a "${LOG_FILE}"
    exit 1
fi

echo "[$(date -Iseconds)] Starting encrypted MySQL backup for ${DB_NAME}..." >> "${LOG_FILE}"

mysqldump --single-transaction --routines --triggers --quick \
    -u "${DB_USER}" "${DB_NAME}" \
    | gzip -9 \
    | openssl enc -aes-256-cbc -pbkdf2 -iter 100000 -salt -pass "file:${PASSPHRASE_FILE}" -out "${OUT_FILE}"

sha256sum "${OUT_FILE}" > "${OUT_FILE}.sha256"
chmod 600 "${OUT_FILE}" "${OUT_FILE}.sha256"

# Enforce retention policy
find "${BACKUP_DIR}" -type f -name "${DB_NAME}_*.sql.gz.enc*" -mtime "+${RETENTION_DAYS}" -delete

echo "[$(date -Iseconds)] SUCCESS: Encrypted database backup written to ${OUT_FILE}" >> "${LOG_FILE}"
