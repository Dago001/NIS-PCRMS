# NIS-PCRMS Production Deployment & Operations Guide

**Target Environment:** Ubuntu Server 24.04 LTS on NIS-approved private infrastructure  
**Web Stack:** Nginx + PHP 8.3-FPM + MySQL 8.4 LTS (InnoDB) + Redis + Supervisor

---

## 1. Server Provisioning (Ubuntu Server LTS)

```bash
sudo apt-get update && sudo apt-get upgrade -y
sudo apt-get install -y nginx mysql-server redis-server supervisor ufw fail2ban clamav \
  php8.3-fpm php8.3-cli php8.3-mysql php8.3-redis php8.3-gd php8.3-mbstring \
  php8.3-xml php8.3-zip php8.3-curl php8.3-bcmath php8.3-intl unzip git
```

Configure UFW firewall to expose only HTTPS (443) and restricted management SSH:

```bash
sudo ufw default deny incoming
sudo ufw default allow outgoing
sudo ufw allow 22/tcp
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw enable
```

## 2. MySQL 8.4 LTS Setup & Restricted Privileges

1. Apply `deployment/mysql-hardening.cnf` to `/etc/mysql/mysql.conf.d/99-nis-pcrms.cnf` and restart MySQL.
2. Create dedicated application and backup database users (never use `root`):

```sql
CREATE DATABASE nis_pcrms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'nis_pcrms_app'@'127.0.0.1' IDENTIFIED BY '<STRONG_RANDOM_SECRET>';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, REFERENCES, TRIGGER ON nis_pcrms.* TO 'nis_pcrms_app'@'127.0.0.1';

-- Dedicated read-only backup account
CREATE USER 'nis_pcrms_backup'@'localhost' IDENTIFIED BY '<STRONG_BACKUP_SECRET>';
GRANT SELECT, LOCK TABLES, SHOW VIEW, EVENT, TRIGGER ON nis_pcrms.* TO 'nis_pcrms_backup'@'localhost';
FLUSH PRIVILEGES;
```

> **Production Audit Hardening:** After initial migrations complete, you may further restrict the runtime app user on `audit_logs` to `SELECT, INSERT` only, reinforcing the MySQL `BEFORE UPDATE` and `BEFORE DELETE` immutability triggers.

## 3. Redis Configuration

Edit `/etc/redis/redis.conf`:
- `bind 127.0.0.1 ::1`
- `requirepass <STRONG_REDIS_SECRET>`
- `appendonly yes`
Restart Redis: `sudo systemctl enable --now redis-server`.

## 4. Application Deployment

```bash
sudo mkdir -p /var/www/nis-pcrms
sudo chown -R www-data:www-data /var/www/nis-pcrms
# Clone repository into /var/www/nis-pcrms
cd /var/www/nis-pcrms
composer install --no-dev --optimize-autoloader
npm ci && npm run build

cp .env.example .env
php artisan key:generate
```

Configure mandatory production `.env` directives:
- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_URL=https://pcrms.immigration.gov.ng`
- `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`, `SESSION_SAME_SITE=strict`
- `NIS_ENFORCE_HTTPS=true`
- `NIS_ENFORCE_MFA=true`
- `NIS_ENCRYPT_DOCUMENTS=true`
- `NIS_CLAMAV_ENABLED=true` (when ClamAV daemon/signatures are active)

Run migrations, seed reference data (no demo users!), optimize caches, and provision the initial administrator:

```bash
php artisan migrate --force
php artisan db:seed --force
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Controlled First-Time System Administrator Provisioning
php artisan nis:provision-admin
```

## 5. File Permissions & Private Document Vault

```bash
sudo chown -R www-data:www-data /var/www/nis-pcrms/storage /var/www/nis-pcrms/bootstrap/cache
sudo chmod -R 750 /var/www/nis-pcrms/storage
sudo chmod 600 /var/www/nis-pcrms/.env
```

Private documents are stored in `storage/app/private/vault` (outside `public/`). Never create a symlink exposing `storage/app/private` to the web root.

## 6. Nginx HTTPS, Supervisor Queue Workers & Scheduler

1. Copy `deployment/nginx-nis-pcrms.conf` to `/etc/nginx/sites-available/nis-pcrms`, install NIS-approved TLS certificates at `/etc/ssl/nis-pcrms/`, enable the site, and run `sudo nginx -t && sudo systemctl reload nginx`.
2. Copy `deployment/supervisor-nis-pcrms.conf` to `/etc/supervisor/conf.d/nis-pcrms.conf`, then:
   ```bash
   sudo supervisorctl reread && sudo supervisorctl update && sudo supervisorctl start nis-pcrms-worker:*
   ```
3. Configure Laravel Scheduler cron under `www-data`:
   ```cron
   * * * * * cd /var/www/nis-pcrms && php artisan schedule:run >> /dev/null 2>&1
   ```

## 7. Encrypted Backups, Restoration & Proposed RPO / RTO

- **Proposed RPO (Recovery Point Objective):** 24 hours (daily automated encrypted backups; reducible to 1 hour with MySQL binary log archiving upon NIS technical management approval).
- **Proposed RTO (Recovery Time Objective):** 4 hours (subject to NIS technical management approval and quarterly restoration drills).
- **Key Separation:** Store `/etc/nis-pcrms/backup-passphrase.key` and `.env` (`APP_KEY`) in NIS ICT Hardware Security Module / offline sealed key vault — **strictly separated** from backup media.

Schedule daily encrypted backups via root cron:

```cron
0 1 * * * /var/www/nis-pcrms/scripts/backup-db.sh
30 1 * * * /var/www/nis-pcrms/scripts/backup-documents.sh
```

Test restoration quarterly into an isolated staging DB using `scripts/restore-db.sh` and immediately execute `php artisan audit:verify`.

## 8. Monitoring & Incident Response

- Monitor `/var/www/nis-pcrms/storage/logs/laravel-*.log`, `/var/log/nginx/nis-pcrms-error.log`, `/var/log/mysql/nis-pcrms-slow.log`, and `php artisan queue:failed`.
- **Incident Response Procedure:**
  1. Detect & triage alert (failed login spike, audit hash-chain failure, or storage discrepancy).
  2. Contain compromised officer account immediately via User Management (`suspended`/`locked`) or CLI.
  3. Preserve immutable `audit_logs`, `login_histories`, and Nginx logs; run `php artisan audit:verify`.
  4. Escalate to NIS Document Fraud Unit Commander and NIS ICT Cyber Incident Response Team (CIRT).
  5. Remediate, rotate affected credentials/keys if needed, and document post-incident report.
