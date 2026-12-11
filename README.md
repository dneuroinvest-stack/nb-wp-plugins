# NB WordPress Plugins

Small, dependency-free WordPress plugins I use on my own and client sites.
No page builders, no third-party libraries, no telemetry, no external calls.

## Plugins

### [NB SMTP](nb-smtp/)
Routes `wp_mail()` through your SMTP server using WordPress's bundled PHPMailer.

- Settings page under **Settings → NB SMTP** (host, port, SSL/TLS, credentials, From, timeout)
- Password encrypted at rest with `AUTH_KEY`, or supplied through constants so it never touches the database
- "Send test email" button
- Constants override for production: `NB_SMTP_HOST`, `NB_SMTP_PORT`, `NB_SMTP_ENCRYPTION`, `NB_SMTP_USER`, `NB_SMTP_PASS`, `NB_SMTP_FROM`, `NB_SMTP_FROM_NAME`

### [NB Security](nb-security/)
Lightweight hardening, all optional and reversible from **Settings → NB Security**.

- Login attempt limiting (per IP, transient-backed)
- XML-RPC and pingback off
- User enumeration blocked (`?author=N` and the public `/wp/v2/users` routes)
- Security headers: `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`
- WordPress version removed from `<head>` and feeds

## Install

Copy the plugin folder into `wp-content/plugins/` and activate it, or zip the folder and upload it from **Plugins → Add New → Upload Plugin**.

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
- Prefer constants in `wp-config.php` over the database for SMTP credentials.
- Login limiting keys on `REMOTE_ADDR`; behind a CDN or reverse proxy configure the real client IP first.

## License

MIT — see [LICENSE](LICENSE).

## Author

Nikolaos Benveniste · [nbenveniste.gr](https://nbenveniste.gr/)
