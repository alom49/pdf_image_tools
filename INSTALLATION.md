# Installation & Hostinger Deployment Guide

This guide walks you through deploying **FilePro Tools** on Hostinger shared hosting (or any Apache + PHP 8.2+ + MySQL server).

---

## 1. PHP Version & Extension Requirements

In Hostinger hPanel → **Advanced → PHP Configuration**:
- Select **PHP 8.2** or **PHP 8.3**
- Ensure the following extensions are enabled:
  - `pdo_mysql` (required for production MySQL)
  - `gd` (image utilities)
  - `exif` (metadata inspection)
  - `fileinfo` (strict MIME upload validation)
  - `zip` (archive handling)
  - `mbstring` (UTF-8 handling)
  - `openssl` (SMTP & security tokens)
  - `curl` (optional integrations)

Recommended PHP limits (`Options` tab):
- `upload_max_filesize = 64M`
- `post_max_size = 64M`
- `memory_limit = 256M`
- `max_execution_time = 120`

---

## 2. Upload Files

1. Upload all project files to your domain directory (`public_html/`).
2. **Recommended**: Set the domain's document root to `public_html/public`.
   *(If you cannot change document root, the included root `.htaccess` automatically routes traffic to `public/` and blocks access to `app/`, `database/`, `storage/`, `uploads/`, and `.env`.)*

---

## 3. Create MySQL Database (Hostinger hPanel)

1. Go to **Databases → Management → Create a New MySQL Database**.
2. Save the **Database Name**, **Username**, **Password**, and **Host** (usually `localhost`).

---

## 4. Run the First-Time Setup Wizard (Option A — Recommended)

1. Visit `https://yourdomain.com/install.php`.
2. Enter your website name, site URL, MySQL database credentials, and **create your own Admin account** (no default password exists).
3. Click **Install FilePro Tools**.
4. The wizard creates all tables, seeds all 98 tools, legal pages, blog posts, and ad slots, writes `.env`, and creates `storage/installed.lock`.
5. **Immediately delete `public/install.php`** via File Manager for security.

### Manual Database Import (Option B)

1. Open **phpMyAdmin** and import `database/database.sql`.
2. Copy `.env.example` to `.env` and fill in your `DB_*` credentials and `APP_URL`.
3. Create your admin user using PHP CLI:
   ```bash
   php -r 'require "app/bootstrap.php"; $h = password_hash("YOUR_STRONG_PASSWORD", PASSWORD_DEFAULT); \App\Services\Database::pdo()->prepare("INSERT INTO admins (name,email,password_hash,role,created_at,updated_at) VALUES (?,?,?,?,NOW(),NOW())")->execute(["Admin","you@domain.com",$h,"superadmin"]);'
   ```
4. Delete `public/install.php`.

---

## 5. File Permissions

Set via SSH or File Manager:
- Directories: `755` (`0755`)
- PHP/CSS/JS files: `644` (`0644`)
- Writable directories: `uploads/temp`, `storage/logs`, `storage/backups`, `storage/db` (`755`)
- `.env`: `600` (`0600`)

---

## 6. Enable SSL / HTTPS

1. Enable free SSL in Hostinger hPanel → **Security → SSL**.
2. Uncomment the HTTPS redirect rules inside `public/.htaccess`.
3. Set `SESSION_SECURE=true` and `APP_URL=https://yourdomain.com` in `.env`.

---

## 7. Cron Job for Temporary File Cleanup

In Hostinger hPanel → **Advanced → Cron Jobs**, add a job running every 30 minutes:

```bash
*/30 * * * * /usr/bin/php /home/u123456789/domains/yourdomain.com/public_html/cron/cleanup_temp.php
```

*(Alternatively, call `https://yourdomain.com/api/cleanup?token=YOUR_CRON_SECRET` using the `CRON_SECRET` value from `.env`.)*

---

## 8. Google AdSense Setup

1. Publish your site with original About, Contact, Privacy Policy, Terms, Disclaimer, and Cookie Policy pages (editable at `/admin/pages`).
2. Apply at Google AdSense and wait for site review. *(Approval is decided solely by Google and is never guaranteed.)*
3. Once approved, open **`/admin/ads`**:
   - Paste your Publisher ID (`ca-pub-XXXXXXXXXXXXXXXX`).
   - Update `ads.txt` content (`google.com, pub-XXXXXXXXXXXXXXXX, DIRECT, f08c47fec0942fa0`).
   - Enable desired responsive ad slot locations and paste each slot ID.

---

## 9. Google Analytics & Search Console

- **GA4**: Enter your `G-XXXXXXXXXX` Measurement ID in `/admin/analytics`.
- **Search Console**: Paste your verification meta token in `/admin/seo`.
- **Sitemap**: Submit `https://yourdomain.com/sitemap.xml` in Google Search Console. It updates automatically whenever tools or blog posts are saved.

---

## 10. Troubleshooting

- **500 Error**: Check `storage/logs/php_errors.log`. Verify `.env` credentials and PHP ≥ 8.2.
- **404 on Tool Pages**: Confirm Apache `mod_rewrite` is enabled and `public/.htaccess` was uploaded.
- **Admin Locked Out**: Failed logins lock out for 15 minutes (rate limit protection). Remove the temporary `storage/logs/login_*.json` file if you need to reset immediately.
