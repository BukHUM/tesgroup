---
description: OWASP Top 10:2025 mapped to concrete Laravel rules (access control, config, supply chain, crypto, injection, auth, integrity, logging, error handling). Read before routes, controllers, requests, auth, uploads or views.
globs: app/**/*.php, routes/**/*.php, resources/views/**/*.blade.php, resources/js/**/*.js, config/**/*.php, bootstrap/**/*.php
alwaysApply: false
---

# Security — OWASP Top 10:2025 for Laravel

Default stance: **deny by default, validate every input, escape every output, log security events.**

## A01 Broken Access Control
- Every route that is not public sits behind `auth` (and `verified` if used) middleware.
- Every model exposed to users has a Policy; every controller action calls `authorize()` / `Gate`
  or the Form Request `authorize()` returns a real check (never just `true` for protected actions).
- Load user-owned records through the owner: `$request->user()->orders()->findOrFail($id)` or scoped
  route bindings (`->scopeBindings()`), never `Order::find($request->id)`.
- Public identifiers are ULIDs (`public_id`), not sequential IDs.
- Mass assignment: explicit `$fillable`; never `$guarded = []`; never `$model->fill($request->all())`
  — use `$request->validated()`.
- Test for each protected route: owner allowed, other user forbidden (403/404), guest redirected/401.

## A02 Security Misconfiguration
- Production: `APP_ENV=production`, `APP_DEBUG=false`, Telescope/Debugbar not installed or disabled.
- Session/cookies: `SESSION_SECURE_COOKIE=true`, `http_only=true`, `same_site=lax` (or `strict`),
  `SESSION_ENCRYPT=true`.
- Security headers middleware on web routes: `Content-Security-Policy` (no `unsafe-inline` for scripts —
  use Vite nonce), `Strict-Transport-Security`, `X-Content-Type-Options: nosniff`,
  `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`, `frame-ancestors 'self'`.
- CORS (`config/cors.php`) lists explicit origins only.
- Web server serves only `public/`; `.env`, `storage/`, `.git` are never web-reachable.
- Alpine: use the CSP build (`@alpinejs/csp`) when CSP forbids `unsafe-eval`.

## A03 Software Supply Chain Failures
- Commit `composer.lock` and `package-lock.json`. Install with `composer install --no-dev` / `npm ci` in CI/prod.
- Run `composer audit` and `npm audit` after any dependency change and in CI.
- New package = state purpose, maintenance status, licence, and why the framework can't do it.
- No abandoned packages; no copying code from unknown sources.

## A04 Cryptographic Failures
- Passwords only via `Hash::make()` (bcrypt/argon2id). Never MD5/SHA1 for secrets.
- Sensitive columns (national ID, bank account, tokens) use the `encrypted` cast; store a
  separate hash column if you need to search by them.
- HTTPS everywhere (`URL::forceScheme('https')` in production). Secrets only in `.env` / secret manager.
- Key rotation via `APP_PREVIOUS_KEYS`. Never log or return secrets/tokens.
- Local copies of credentials only in git-ignored `docs/credentials/` (see `.ai/rules/90-docs.md`); never in code or other docs.

## A05 Injection
- SQL: Eloquent/Query Builder with bindings only. Sort/filter columns from a whitelist.
- XSS: Blade `{{ }}` always. `{!! !!}` is forbidden except for HTML sanitised by a trusted
  purifier, with a comment explaining why. Alpine: no `x-html` with user data; use `x-text`.
- No `eval`, `exec`, `shell_exec`, `system`, `passthru`, `unserialize()` on user input.
  Use `Process` with an argument array if a shell command is unavoidable.
- File uploads: validate `mimes`/`mimetypes` + `max` size, store on a non-public disk with a
  generated name, serve through a controller that authorizes, never trust the client filename.
- Header/redirect injection: redirect only to named routes or validated same-host URLs.

## A06 Insecure Design
- Each requirement lists abuse cases in `docs/security/threat-model.md` (who could misuse it, how).
- Business limits enforced server-side (amount caps, state transitions via enum + guard).
- Rate limit sensitive flows (login, OTP, password reset, export, search) with `RateLimiter::for()`.

## A07 Authentication Failures
- Use Laravel's first-party auth (starter kit / Fortify / Sanctum). Never roll your own.
- `Password::defaults()` set once: min 12, mixed case, numbers, `uncompromised()` in production.
- Throttle login (e.g. 5/min per email+IP); regenerate session on login; invalidate on logout
  and on password change (`Auth::logoutOtherDevices`). Offer MFA for admin roles.
- Generic auth error messages ("อีเมลหรือรหัสผ่านไม่ถูกต้อง") — never reveal which part failed.

## A08 Software or Data Integrity Failures
- Webhooks: verify signature + timestamp; reject replays. Signed URLs (`URL::signedRoute`) for
  one-off links. Queue payloads carry IDs, not whole trusted objects from outside.
- CSRF protection stays on for all web forms (`@csrf`); never exclude routes without an ADR.

## A09 Security Logging and Alerting Failures
- Log (channel `security`): login success/fail, lockout, password/MFA change, permission denied,
  role changes, data export, admin actions — with user id, IP, user agent, time.
- Business audit trail in `{prefix}audit_logs` for create/update/delete of important records.
- Never log passwords, tokens, full card/ID numbers, or full request bodies with PII.
- Alerts for spikes of failed logins / 403s / 5xx (see `docs/ops/monitoring.md`).

## A10 Mishandling of Exceptional Conditions
- Production error pages are generic; details go to logs only.
- Fail closed: if an authorization/external check errors, deny.
- Never swallow exceptions (`catch (\Throwable) {}`); handle, log, or rethrow.
- External HTTP calls: `Http::timeout(5)->retry(2, 200)`; handle failure paths explicitly.
- Multi-step writes in `DB::transaction()` so partial failure leaves no half-written data.
- Validate everything returned from external systems before using it.
