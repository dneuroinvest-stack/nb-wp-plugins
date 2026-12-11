# NB WordPress Plugins

Small, dependency-free WordPress plugins I use on my own and client sites.
No page builders, no third-party libraries, no telemetry, no external calls.

## Plugins

### [NB SMTP](nb-smtp/) — 1.0.0
Routes all WordPress email through your SMTP server using the PHPMailer that
ships with WordPress core. No extra libraries.

- **Settings → NB SMTP**: host, port, SSL/TLS, mailbox username and password, From address and name
- **Send a test email** with the real PHPMailer error captured and shown
- `wp-config.php` constants override and lock the fields, so the password never touches the database: `NB_SMTP_HOST`, `NB_SMTP_PORT`, `NB_SMTP_SECURE`, `NB_SMTP_USER`, `NB_SMTP_PASS`, `NB_SMTP_FROM`, `NB_SMTP_FROM_NAME`
- Aligns `wp_mail_from` / `wp_mail_from_name` with the authenticated mailbox for deliverability

### [NB Security](nb-security/) — 1.1.0
Lightweight hardening, every switch optional and reversible from **Settings → NB Security**.

- **Login limiting** per real client IP (Cloudflare / `X-Forwarded-For` aware), configurable attempts and lockout, with a rolling log of the last 20 lockouts
- **Hide login URL** behind a custom slug; `/wp-login.php` and `/wp-admin` return 404 to guests, `admin-ajax.php` and `admin-post.php` stay open
- **XML-RPC off**, including pingbacks and the `X-Pingback` header
- **File editor off** (`DISALLOW_FILE_EDIT`)
- **WordPress version removed** from the head and feeds
- **User enumeration blocked**: `?author=N`, `/author/username/` and the public `/wp/v2/users` routes
- **Comments off**: closed everywhere, hidden, removed from admin, feeds and REST (stored comments are kept)
- **Public registration off**, including WooCommerce signup

## Install

Copy a plugin folder into `wp-content/plugins/` and activate it, or zip the folder and upload it from **Plugins → Add New → Upload Plugin**.

```bash
cd wp-content/plugins
git clone https://github.com/dneuroinvest-stack/nb-wp-plugins.git
```

Each plugin lives in its own folder and can be zipped independently.

## Requirements

- WordPress 6.0+
- PHP 7.4 – 8.3

## Security notes

- Nothing is sent anywhere: both plugins run entirely inside WordPress.
- NB SMTP stores a password saved through the settings page in the options table, in plain form, like every other SMTP plugin. For production use the `wp-config.php` constants instead.
- Login limiting keys on the real client IP; behind a proxy make sure the forwarding headers are set by your host.

## License

GPL-2.0-or-later — see [LICENSE](LICENSE).

## Author

Nikolaos Benveniste · [nbenveniste.gr](https://nbenveniste.gr/)
