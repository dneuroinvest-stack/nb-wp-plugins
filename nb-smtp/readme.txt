# NB SMTP

Lightweight SMTP for WordPress. Routes `wp_mail()` through your SMTP server
using the PHPMailer that already ships with WordPress core — no third-party
libraries, negligible overhead. A genuine, leaner alternative to heavy SMTP
plugins.

## Why
WordPress's default `mail()` is unreliable and often lands in spam. Authenticated
SMTP fixes deliverability. This plugin does exactly that job and nothing else.

## Install
1. Copy the `nb-smtp` folder to `wp-content/plugins/` (or upload the zip via
   Plugins → Add New → Upload).
2. Activate.
3. Go to **Settings → NB SMTP**, enter your SMTP details, Save.
4. Use **Send a test email** to confirm it works.

## Two ways to configure (you can mix)
- **Settings page** — convenient; stored in the database. Good for client sites
  and quick setups.
- **wp-config.php constants** — most secure; the password never touches the
  database or backups. When a constant is defined, it overrides and locks the
  matching field on the settings page. Recommended for production.

Constants:
```php
define( 'NB_SMTP_HOST',      'smtp.hostinger.com' );
define( 'NB_SMTP_PORT',      465 );      // 587 for TLS
define( 'NB_SMTP_SECURE',    'ssl' );    // 'tls' for 587
define( 'NB_SMTP_USER',      'info@yourdomain.com' );
define( 'NB_SMTP_PASS',      'your-mailbox-password' );
define( 'NB_SMTP_FROM',      'info@yourdomain.com' );
define( 'NB_SMTP_FROM_NAME', 'Your Brand' );
```

## Common SMTP settings
- **Hostinger:** host `smtp.hostinger.com`, port `465` (SSL) or `587` (TLS),
  username = full email address, password = the mailbox password (NOT the
  hPanel login).
- **Google Workspace:** `smtp.gmail.com`, `465`/SSL, an App Password (not your
  normal password).
- **Microsoft 365:** `smtp.office365.com`, `587`/TLS.

## Security note
WordPress has no built-in secret storage, so a password saved via the settings
page is stored in the options table in plain form (the same as every other SMTP
plugin). For sensitive/production sites, use the **wp-config constants** instead —
then the password lives only in `wp-config.php`, outside the database and your
DB backups.

## Troubleshooting
- **Test fails / "SMTP connect() failed":** wrong mailbox password, or wrong
  port. Try 587 + TLS if 465 + SSL fails (or vice-versa).
- **Sends but lands in spam:** ensure SPF/DKIM DNS records exist for your domain
  and the From address matches the authenticated mailbox.
- **Nothing happens:** confirm host, username, and password are all filled — if
  any is empty the plugin stays out of the way and WordPress uses default mail.

---
Built by Nikolaos Benveniste · nbenveniste.gr
