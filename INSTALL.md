# Azani ISP Portal — Installation Guide

## Quick Start (any fresh Linux machine, one command)
1. Make sure MariaDB/MySQL and PHP (with `pdo_mysql`) are installed:
   ```bash
   sudo apt install mariadb-server php php-mysql -y
   ```
2. Copy the deployment folder to the new machine, containing:
   - `index.php`
   - `schema.sql`
   - `procedures.sql`
   - `install.sh`
3. From inside that folder, run:
   ```bash
   chmod +x install.sh
   ./install.sh
   ```
   This single script will:
   - start/enable the database service
   - create the `azani_app` database user and `azani_isp` database
   - import the schema (tables + unique constraints)
   - import the stored procedures
   - create the `/var/backups/azani_isp` folder for nightly backups
   - automatically update `index.php`'s DB credentials to match
4. Start the app:
   ```bash
   php -S localhost:8000
   ```
5. Visit `http://localhost:8000/index.php`.

The script is safe to re-run — it uses `IF NOT EXISTS` / `CREATE OR REPLACE` style guards throughout, so running it again won't duplicate the database user or tables.

## Requirements
- PHP 8.0+ with the `pdo_mysql` extension enabled.
- MySQL 5.7+ or MariaDB 10.3+ (generated columns require 5.7+/10.2+).
- A Linux shell with `sudo` access (the script needs it once, to create the DB user).

## Before Deploying to Someone Else's Machine
- [ ] Open `install.sh` and change `DB_PASS="azani_pass123"` to a real password.
- [ ] Add an authentication layer (the portal currently has none — anyone reaching the URL can use it).
- [ ] Wrap all echoed user-supplied values in `htmlspecialchars()` to prevent stored XSS (not yet done).
- [ ] Set `error_reporting`/`display_errors` to off in production (`ini_set('display_errors', 0)`); log errors instead.
- [ ] Set up the nightly backup script via cron once `install.sh` has created `/var/backups/azani_isp`.
- [ ] Use HTTPS in front of Apache/Nginx if exposing this beyond localhost.

## Database Backup
Once `install.sh` has created the backup directory, schedule a nightly dump:
```bash
#!/bin/bash
BACKUP_DIR="/var/backups/azani_isp"
DATE_STAMP=$(date +%Y%m%d_%H%M%S)
mysqldump -u azani_app -p'azani_pass123' azani_isp > "$BACKUP_DIR/azani_backup_$DATE_STAMP.sql"
gzip "$BACKUP_DIR/azani_backup_$DATE_STAMP.sql"
find $BACKUP_DIR -type f -mtime +30 -delete
```
Save as `backup_azani.sh`, `chmod +x` it, then schedule with `crontab -e`:
```
0 2 * * * /path/to/backup_azani.sh
```
For production, prefer a MySQL credentials file over embedding the password in the script:
```ini
# ~/.my.cnf  (chmod 600)
[mysqldump]
user=azani_app
password=azani_pass123
```
then simplify the dump line to `mysqldump azani_isp > ...` (no inline password).

## File Structure
```
azani/
├── index.php          # Main application (UI + controllers + queries)
├── schema.sql          # Tables, indexes, unique constraints
├── procedures.sql      # RegisterInstitution, RecordRegistrationFee, ProcessMonthlyPayment
├── install.sh           # One-command setup script
├── backup_azani.sh      # Nightly backup script (create from snippet above)
└── docs/
    ├── README.md
    ├── USER_GUIDE.md
    ├── INSTALL.md
    └── DIAGRAMS.md
```
