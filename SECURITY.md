# Security Policy — Tug of War

## Supported Versions

Security fixes are applied to the `main` branch and deployed to `https://scovell.xyz/tug-of-war/`.

## Reporting a Vulnerability

Please do **not** open a public GitHub issue for security vulnerabilities.
Instead, report security issues privately via https://scovell.xyz/help.php?app=tug-of-war or GitHub private vulnerability reporting.

We aim to acknowledge reports within 72 hours and provide a remediation timeline once verified.

## Security Architecture & Controls

- **Session & Cookie Isolation:** Session cookie `tug_of_war_session` and survey completion cookies are scoped strictly to `/tug-of-war/` with `HttpOnly`, `SameSite=Lax`, and `Secure` (over HTTPS).
- **CSRF Protection:** All state-changing POST requests to `/tug-of-war/api/*` and `project.php` require a valid per-session CSRF token (`X-CSRF-Token` header or `csrf_token` field).
- **Tenant & Anonymity Isolation:** All project/wave queries verify `user_id` ownership via PDO prepared statements, and `api/get_results.php` enforces k-anonymity (`< 3` respondents masked).
- **Web Server Hardening:** `.htaccess` disables directory listings (`Options -Indexes`), blocks dotfiles (`.git`, `.env`, `.vscode`), blocks direct access to `config*.php`, `*.sql`, `*.md`, `*.pdf`, and sets `X-Content-Type-Options`, `X-Frame-Options`, and `Referrer-Policy` headers.
- **No Secrets in Git:** Database credentials use gitignored `config.local.php`, and no SFTP or editor secret files are stored in the repository.
