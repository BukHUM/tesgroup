---
description: OWASP Mobile Top 10 (2024) mapped to concrete Flutter rules with MASVS 2.1 control groups (credentials, supply chain, auth, input/output, network, privacy, binary protection, configuration, storage, crypto), plus OWASP Top 10:2025 notes for web targets. Read before auth, storage, networking, permissions, deep links, WebViews or platform folders.
globs: lib/**/*.dart, android/**, ios/**, web/**, pubspec.yaml, pubspec.lock
alwaysApply: false
---

# Security — OWASP Mobile Top 10 (2024) + MASVS 2.1 for Flutter

Default stance: **the client is untrusted, the server decides; store nothing secret you can avoid;
validate every input and every response; log security events without personal data.**
MASVS group in brackets after each heading.

## M1 Improper Credential Usage [MASVS-AUTH, MASVS-STORAGE]
- No secrets in the app: no API secret keys, client secrets, signing keys, admin passwords — not in code,
  assets, `--dart-define`, or `env/*.json`. Anything in the binary is public. Use a backend endpoint instead.
- Access tokens only in `TokenStore` (`flutter_secure_storage`: Keychain / Android Keystore). Never in
  drift, files, `shared_preferences`, logs, analytics or crash reports.
- Tokens are short-lived and revoked on logout (call the revoke endpoint, then clear `TokenStore`).
- Credentials for local tooling live only in git-ignored `docs/credentials/` (see `.ai/rules/90-docs.md`).

## M2 Inadequate Supply Chain Security [MASVS-CODE]
- Commit `pubspec.lock` and `ios/Podfile.lock`; CI uses `flutter pub get --enforce-lockfile`.
- Run `osv-scanner scan source -L pubspec.lock` and `flutter pub outdated` after any dependency change and in CI.
- New package = state publisher (prefer verified publishers), pub points, last release date, licence,
  platforms, and why the SDK or an existing dependency can't do it. No discontinued packages,
  no git dependencies on moving branches, no copying code from unknown sources.
- Pin CI tooling (Flutter version file or explicit version in CI config).

## M3 Insecure Authentication / Authorization [MASVS-AUTH]
- The server enforces every permission. The client hides UI by ability (`CurrentUser.can('orders.approve')`)
  only for usability, and still handles 403 from the API.
- Routes behind login use a go_router `redirect` guard; guests go to `/login`, unknown abilities to a 403 screen.
- Session expiry (401) clears the session and returns to login; never retry a 401 in a loop.
- Re-authenticate (password or biometric via `local_auth`, by ADR) before high-risk actions (payments, exports,
  changing email/password). Biometrics only unlock a token already in secure storage — never replace server auth.
- Generic login errors ("อีเมลหรือรหัสผ่านไม่ถูกต้อง") — never reveal which part failed.

## M4 Insufficient Input/Output Validation [MASVS-CODE, MASVS-PLATFORM]
- Validate form input on the client for UX and rely on the server for truth (422 mapped to fields).
- Parse every API response into typed DTOs with explicit checks (pattern matching / `FormatException`);
  unknown enum values map to a safe fallback, never crash or trust blindly.
- Deep links / app links: only routes listed in `app_router.dart`; parameters validated (ULID format, whitelists);
  guard runs before any data loads.
- Launch external URLs only via `url_launcher` with `https` scheme from `ExternalLinks` or validated data.
- WebView: avoid. If required (ADR), load only https allow-listed hosts, no JavaScript channels to untrusted
  content, no file access.
- Never build SQL with string interpolation (see `.ai/rules/20-data.md`); never `eval`-like dynamic code paths.

## M5 Insecure Communication [MASVS-NETWORK]
- HTTPS only. `AppConfig.apiBaseUri()` rejects `http` except localhost/emulator hosts in debug.
- Android: no `usesCleartextTraffic="true"`; any network security config change needs an ADR.
  iOS: keep App Transport Security on — no `NSAllowsArbitraryLoads`.
- Never accept invalid certificates (`badCertificateCallback` returning true is forbidden — convention test).
- Certificate/public-key pinning only by ADR (with a rotation plan and backup pins).

## M6 Inadequate Privacy Controls [MASVS-PRIVACY]
- Collect the minimum personal data; document purpose and retention per feature (PDPA).
- Ask permissions just in time, with a Thai rationale screen first; handle "denied" and "denied forever".
- No personal data in logs, analytics events, crash reports or push payloads; mask IDs (last 4 digits) in UI.
- Screens showing sensitive data (ID card, bank account) hide content in the app switcher (platform channel or
  documented plugin, by ADR). Clipboard copy only for non-secret values.
- Store listing privacy labels (Play Data safety, App Store privacy) updated in the same change as data collection.

## M7 Insufficient Binary Protections [MASVS-RESILIENCE]
- Release builds: `--obfuscate --split-debug-info=build/symbols`; symbols stored privately (CI artifact / crash tool),
  never committed. Android R8 stays enabled for release.
- No debug menus, test accounts or feature flags that bypass auth in release (`kReleaseMode` guards + tests).
- High-risk apps (payments, health): add Play Integrity / App Attest and root/jailbreak signals via ADR;
  the server decides what to do with the result.

## M8 Security Misconfiguration [MASVS-PLATFORM]
- Android: `android:allowBackup="false"` or backup rules that exclude tokens and databases; every component
  `android:exported` set explicitly; release is not `debuggable`; minimal permissions.
- iOS: minimal entitlements and `Info.plist` usage descriptions in Thai; no unused background modes.
- Flavors (`dev`, `staging`, `prod`) with separate app ids and API hosts; prod never points to test servers.
- Production error UI is generic; details go to `AppLog` only.

## M9 Insecure Data Storage [MASVS-STORAGE]
- Secrets/tokens → `TokenStore` only. The drift database holds no secrets.
- Personal data stored offline (ID numbers, health, finance) requires an encrypted database (SQLCipher setup
  documented by drift) decided in an ADR; otherwise do not persist it.
- Do not write sensitive data to temporary files, image caches, or logs. Delete exported files after sharing.
- Logout deletes: tokens, user-scoped tables, cached responses, in-memory providers (`ref.invalidate`).

## M10 Insufficient Cryptography [MASVS-CRYPTO]
- No home-made crypto. Use platform keystores via `flutter_secure_storage`; server does password hashing.
- Randomness for security: `Random.secure()`. Never MD5/SHA-1 for security decisions.
- No hard-coded keys or IVs.

## Logging, errors and alerting
- `AppLog` records: login success/failure (no password), logout, permission denied (403), session expiry,
  integrity failures — with user public id and app version, never tokens or personal data.
- Business audit trail is the backend's job; the client sends the action, the server writes `{prefix}audit_logs`.
- Never swallow exceptions (`catch (_) {}`); handle, log via `AppLog`, or rethrow. Fail closed: if an
  authorization/integrity check errors, deny.
- External calls: dio timeouts (connect 5 s, receive 10 s) and retry only idempotent requests (see `.ai/rules/40-networking.md`).

## When `web` is a target — also OWASP Top 10:2025
- Same API-side rules as the backend kit (server authorization, CSRF/cookie rules if cookie auth is used).
- Tokens on web: prefer httpOnly cookie sessions from the backend; `flutter_secure_storage` on web is not equivalent
  to Keychain/Keystore — decide in an ADR.
- Serve with security headers (CSP, HSTS, `X-Content-Type-Options`, `frame-ancestors`) from the web server config.

## Tests (required)
- Each protected screen/action: allowed user ✔, forbidden user (403 handling / hidden action) ✔, guest redirected ✔.
- `test/conventions/architecture_test.dart` blocks `badCertificateCallback`, `http://` URLs, `print`, secrets-like
  literals (`sk_live_`, `-----BEGIN ... PRIVATE KEY`) in `lib/`.
