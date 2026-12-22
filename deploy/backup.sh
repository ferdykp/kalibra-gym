#!/usr/bin/env bash
# Backup harian MySQL (06 §9): simpan 14 hari lokal + salinan offsite via rclone.
# Cron (02:00 WIB):  0 2 * * * /var/www/kalibra/deploy/backup.sh >> /var/log/kalibra-backup.log 2>&1
# Variabel di /etc/kalibra-backup.env: DB_NAME, DB_USER, DB_PASS, BACKUP_DIR, RCLONE_REMOTE (opsional)
set -euo pipefail
source /etc/kalibra-backup.env

BACKUP_DIR="${BACKUP_DIR:-/var/backups/kalibra}"
mkdir -p "$BACKUP_DIR"
FILE="$BACKUP_DIR/kalibra-$(date +%F-%H%M).sql.gz"

MYSQL_PWD="$DB_PASS" mysqldump --single-transaction --quick --routines -u "$DB_USER" "$DB_NAME" | gzip > "$FILE"
find "$BACKUP_DIR" -name 'kalibra-*.sql.gz' -mtime +14 -delete

if [[ -n "${RCLONE_REMOTE:-}" ]]; then
    rclone copy "$FILE" "$RCLONE_REMOTE"
fi
echo "Backup selesai: $FILE ($(du -h "$FILE" | cut -f1))"
