#!/bin/bash
# AZANI ISP ENTERPRISE SYSTEM NIGHTLY BACKUP MANAGER DISPATCH
BACKUP_DIR="/var/backups/azani_isp"
DATE_STAMP=$(date +%Y%m%d_%H%M%S)
mysqldump -u root -p'YOUR_DATABASE_PASSWORD_KEY' azani_isp > "$BACKUP_DIR/azani_backup_$DATE_STAMP.sql"
gzip "$BACKUP_DIR/azani_backup_$DATE_STAMP.sql"
find $BACKUP_DIR -type f -mtime +30 -delete