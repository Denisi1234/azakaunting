#!/usr/bin/env bash
set -euo pipefail

# OSPOS MySQL/MariaDB Automated Backup & Restore Drill Script
# Usage:
#   ./scripts/db_backup.sh                  # Create daily compressed backup & prune old backups
#   ./scripts/db_backup.sh --restore-test   # Also verify latest backup by restoring to a temp DB

DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PORT="${DB_PORT:-3306}"
DB_NAME="${DB_NAME:-ospos}"
DB_USER="${DB_USER:-root}"
DB_PASS="${DB_PASS:-}"
BACKUP_DIR="${BACKUP_DIR:-/var/backups/ospos}"
RETENTION_DAYS="${RETENTION_DAYS:-14}"
ENCRYPT_PASSPHRASE="${ENCRYPT_PASSPHRASE:-}"

mkdir -p "${BACKUP_DIR}"
TIMESTAMP="$(date +%Y%m%d_%H%M%S)"
DUMP_FILE="${BACKUP_DIR}/${DB_NAME}_${TIMESTAMP}.sql.gz"

export MYSQL_PWD="${DB_PASS}"

echo "[$(date -Iseconds)] Starting backup of ${DB_NAME} -> ${DUMP_FILE}"
mysqldump \
  --host="${DB_HOST}" \
  --port="${DB_PORT}" \
  --user="${DB_USER}" \
  --single-transaction \
  --routines \
  --triggers \
  --hex-blob \
  "${DB_NAME}" | gzip -9 > "${DUMP_FILE}"

if [[ -n "${ENCRYPT_PASSPHRASE}" ]]; then
  ENC_FILE="${DUMP_FILE}.enc"
  openssl enc -aes-256-cbc -pbkdf2 -salt -in "${DUMP_FILE}" -out "${ENC_FILE}" -pass env:ENCRYPT_PASSPHRASE
  rm -f "${DUMP_FILE}"
  DUMP_FILE="${ENC_FILE}"
  echo "[$(date -Iseconds)] Encrypted backup created: ${DUMP_FILE}"
else
  echo "[$(date -Iseconds)] Backup created: ${DUMP_FILE}"
fi

# Prune backups older than RETENTION_DAYS
find "${BACKUP_DIR}" -type f -name "${DB_NAME}_*.sql.gz*" -mtime +"${RETENTION_DAYS}" -delete

if [[ "${1:-}" == "--restore-test" ]]; then
  TEST_DB="${DB_NAME}_restore_drill_${TIMESTAMP}"
  echo "[$(date -Iseconds)] Running restore drill into ${TEST_DB}..."
  mysql --host="${DB_HOST}" --port="${DB_PORT}" --user="${DB_USER}" -e "CREATE DATABASE \`${TEST_DB}\`;"
  if [[ "${DUMP_FILE}" == *.enc ]]; then
    openssl enc -d -aes-256-cbc -pbkdf2 -in "${DUMP_FILE}" -pass env:ENCRYPT_PASSPHRASE | gunzip | mysql --host="${DB_HOST}" --port="${DB_PORT}" --user="${DB_USER}" "${TEST_DB}"
  else
    gunzip -c "${DUMP_FILE}" | mysql --host="${DB_HOST}" --port="${DB_PORT}" --user="${DB_USER}" "${TEST_DB}"
  fi
  TABLE_COUNT="$(mysql --host="${DB_HOST}" --port="${DB_PORT}" --user="${DB_USER}" -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='${TEST_DB}';")"
  echo "[$(date -Iseconds)] Restore drill succeeded: ${TABLE_COUNT} tables restored."
  mysql --host="${DB_HOST}" --port="${DB_PORT}" --user="${DB_USER}" -e "DROP DATABASE \`${TEST_DB}\`;"
fi
