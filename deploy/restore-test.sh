#!/usr/bin/env bash
# Uji restore bulanan (06 §9): pulihkan backup terbaru ke database sementara lalu cek jumlah tabel/baris penting.
set -euo pipefail
source /etc/gympemula-backup.env
LATEST=$(ls -1t "${BACKUP_DIR:-/var/backups/gympemula}"/gympemula-*.sql.gz | head -1)
TMPDB="${DB_NAME}_restore_test"

MYSQL_PWD="$DB_PASS" mysql -u "$DB_USER" -e "DROP DATABASE IF EXISTS \`$TMPDB\`; CREATE DATABASE \`$TMPDB\`"
gunzip -c "$LATEST" | MYSQL_PWD="$DB_PASS" mysql -u "$DB_USER" "$TMPDB"
MYSQL_PWD="$DB_PASS" mysql -u "$DB_USER" "$TMPDB" -e "SELECT 'users' t, COUNT(*) n FROM users UNION ALL SELECT 'workout_sessions', COUNT(*) FROM workout_sessions UNION ALL SELECT 'set_logs', COUNT(*) FROM set_logs"
MYSQL_PWD="$DB_PASS" mysql -u "$DB_USER" -e "DROP DATABASE \`$TMPDB\`"
echo "Restore OK dari $LATEST"
