#!/usr/bin/env bash
# NIS-PCRMS Encrypted Private Document Vault Backup Script
set -euo pipefail

VAULT_DIR="${NIS_DOCUMENT_STORAGE_PATH:-/var/www/nis-pcrms/storage/app/private/vault}"
BACKUP_DIR="${NIS_DOC_BACKUP_DIR:-/var/backups/nis-pcrms/documents}"
RETENTION_DAYS="${NIS_BACKUP_RETENTION_DAYS:-90}"
PASSPHRASE_FILE="${NIS_BACKUP_KEY_FILE:-/etc/nis-pcrms/backup-passphrase.key}"
TIMESTAMP="$(date +%Y%m%d_%H%M%S)"
OUT_FILE="${BACKUP_DIR}/vault_${TIMESTAMP}.tar.gz.enc"

mkdir -p "${BACKUP_DIR}"
chmod 700 "${BACKUP_DIR}"

tar -czf - -C "${VAULT_DIR}" . \
    | openssl enc -aes-256-cbc -pbkdf2 -iter 100000 -salt -pass "file:${PASSPHRASE_FILE}" -out "${OUT_FILE}"

sha256sum "${OUT_FILE}" > "${OUT_FILE}.sha256"
chmod 600 "${OUT_FILE}" "${OUT_FILE}.sha256"

find "${BACKUP_DIR}" -type f -name "vault_*.tar.gz.enc*" -mtime "+${RETENTION_DAYS}" -delete
echo "Encrypted document vault backup written to ${OUT_FILE}"
