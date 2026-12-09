---
name: web-security
description: "Mandatory web security, session management, anti-dorking, and server-side access control standards for internal web applications (especially Laravel + Vue.js). Use whenever building, reviewing, or hardening authentication, sessions, routing, file uploads/downloads, HTTP headers, or deployment configuration."
---

# Web Security & Session Management Skill

Apply these rules by default on every internal web application. Security is enforced on the **server**; frontend guards are UX conveniences only.

## 1. Session Management

- **Server-Side Sessions**: Store sessions server-side (database or Redis) with a tracking table (`user_sessions`) recording `session_id`, `user_id`, `ip_address`, `user_agent`, `last_activity_at`, `expires_at`, and `revoked_at`.
- **Cookie Flags**: Always configure session cookies with `HttpOnly=true`, `SameSite=lax` (or `strict`), and `Secure=true` in HTTPS/production.
- **Session Fixation Protection**: Regenerate session ID immediately after successful login (`$request->session()->regenerate()`) and after privilege/role changes.
- **Idle & Absolute Timeouts**: Enforce both idle timeout (default 30 minutes) and absolute session lifetime (8–12 hours) in server middleware. Reject expired sessions and force re-authentication.
- **Logout & Force Logout**: Destroy the server session, mark `revoked_at`, and clear cookies on logout. When an admin deactivates a user, resets a password, or revokes sensitive access, immediately revoke all active sessions for that user.

## 2. Anti Direct URL / Domain Access (Default-Deny Auth Guard)

- **Default-Deny Web & API Routes**: Every application page, API endpoint, and export route MUST sit behind server-side authentication middleware. Only `/login` (and minimal public login assets) may be unauthenticated.
  - Unauthenticated web requests to protected routes return `302` redirect to `/login` (validate any `redirect` parameter so it only allows relative internal paths — prevent open redirects).
  - Unauthenticated API/AJAX requests return `401 Unauthorized` with zero data payload.
- **Server-Side Authorization (RBAC / Page Permissions)**: Check page and action permissions (`view`, `create`, `edit`, `delete`, `approve`) in server middleware on every request. Return `403 Forbidden` when unauthorized.
- **Private File Protection (Anti Direct File Access)**: Never store sensitive uploads (scans, policies, payslip PDFs) in `public/`. Store them in private storage (`storage/app/private`) and serve them only via authenticated, permission-checked streamed download endpoints.
- **Anti-IDOR**: Verify object-level access on every ID-based route.
- **Anti Back-Button Cache Leak**: Send `Cache-Control: no-store, no-cache, must-revalidate, private` and `Pragma: no-cache` on all authenticated responses.

## 3. Anti-Dorking & Anti-Reconnaissance

- **Block Search Engine Indexing**:
  - Serve `public/robots.txt` with `User-agent: *` and `Disallow: /`.
  - Send `X-Robots-Tag: noindex, nofollow, noarchive, nosnippet` on all HTTP responses.
  - Include `<meta name="robots" content="noindex, nofollow">` in HTML templates.
- **Disable Directory Listing & Block Sensitive Files**:
  - Disable directory indexing (`Options -Indexes` in Apache `.htaccess`, `autoindex off` in Nginx).
  - Block web access to dotfiles and sensitive files (`.env`, `.git`, `.agents`, `composer.json`, `package.json`, `*.sql`, `*.bak`, `*.zip`, `*.log`).
- **Error Hardening & Anti-Fingerprinting**:
  - Keep `APP_DEBUG=false` in production. Use generic custom `403`, `404`, and `500` error pages without stack traces, framework versions, or file paths.
  - Strip `X-Powered-By` and minimize `Server` headers.
  - Never expose Swagger/OpenAPI, Telescope, Debugbar, or `phpinfo()` in production.
- **Anti-User Enumeration**: Return a single generic login failure message (e.g., *"Username atau password salah"*).

## 4. Defense in Depth (OWASP Top 10)

- **Brute-Force & Rate Limiting**: Throttle login endpoints (e.g., max 5 failed attempts per username+IP in 15 minutes) and log attempts to `login_attempts` and `audit_logs`.
- **SQLi / XSS / CSRF**: Use Eloquent/parameterized queries exclusively; rely on Vue/Blade auto-escaping; enforce CSRF tokens on all state-changing requests.
- **Upload Hardening**: Validate real MIME type and extension (e.g., PDF/JPG/PNG only), enforce max file size, randomize stored filenames, and keep uploads outside `public/`.
- **Security Headers**: Set `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: no-referrer`, `Permissions-Policy`, `Content-Security-Policy`, and `Strict-Transport-Security` (when HTTPS).
- **Sensitive Data**: Hash passwords with Argon2id/bcrypt; encrypt sensitive fields (salary, PIN) at rest; never log secrets or pass them in URL query strings.
