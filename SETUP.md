# SETUP.md — Standing Up a Site From This Codebase

This is the exact, ordered procedure for taking a fresh copy of this codebase
to a working site. It is written to be executable by a human **or** an agent:
every step has a command and an expected outcome. The same procedure applies
whether this is the first deployment or a duplicate — each deployment differs
only in its MySQL database and its `.env` values.

For background on the architecture and schema-change conventions, see
[README.md](README.md).

---

## 1. Prerequisites

- **PHP ≥ 8.3** with the `pdo_mysql` and `openssl` extensions
  (`php -m | grep -E 'pdo_mysql|openssl'` should print both).
- **Composer** (https://getcomposer.org).
- **A MySQL 8+ server** you can create a database on (local or remote;
  Hostinger-style managed MySQL works — set `DB_SSL=true` if the host
  requires TLS).

Install PHP dependencies:

```sh
composer install
```

**Expected outcome:** `vendor/` exists at the repo root and the command exits 0.
(The repo also ships `public/vendor/` for the web runtime; `composer install`
keeps both consistent per `composer.json`.)

## 2. Create an empty database

On your MySQL server:

```sql
CREATE DATABASE my_site CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'my_site'@'%' IDENTIFIED BY '<strong password>';
GRANT ALL PRIVILEGES ON my_site.* TO 'my_site'@'%';
```

**Expected outcome:** an empty database the credentials below can reach.
Nothing else — the installer creates every table.

## 3. Configure the environment

```sh
cp env.example .env
```

Fill in `.env`. On the deployed Hostinger site, place it one level above
`public_html`, outside the document root. The local repo root is the parent
of `public/`. The file is annotated section by section; the short version:

| Variable | Required? | Purpose / failure mode if missing |
|---|---|---|
| `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` | **Required** | Database connection. Missing → installer aborts; site shows "This site isn't configured yet". |
| `DB_PORT` | Optional | Defaults to `3306`. |
| `DB_SSL` | Optional | `true` only if the host requires TLS to MySQL. |
| One complete sign-in method: `GITHUB_CLIENT_ID` + `GITHUB_CLIENT_SECRET` + `ADMIN_GITHUB_USERNAMES`, or the Google / Microsoft / Facebook equivalents, or `SMTP_*` + `ADMIN_EMAILS` (email magic-link) | **At least one method required** | Admin sign-in. Credentials are the toggle: blank values simply hide that provider's button; filled values activate it. Without one complete method + allowlist, no one can ever reach `/admin` and the public site stays behind the setup gate. |
| `APP_NAME` | Recommended | Fallback site name until Site Identity is configured (defaults to "My Site"). |
| `PUBLIC_SITE_URL` | Recommended | Canonical origin for feeds/OG/canonical URLs (falls back to the request Host header), and the base of email sign-in links (no fallback: if neither this nor Site Identity's Canonical Public URL is set, no sign-in mail is sent). Include `http://` or `https://`. No trailing slash. |
| `AI_SETTINGS_ENCRYPTION_KEY` | Recommended | AES-256-GCM key for encrypting AI vendor keys, platform tokens, and DB-stored reCAPTCHA secrets. Generate: `openssl rand -hex 32`. If unset when `RECAPTCHA_SECRET_KEY` is present, the installer warns and seeds form secrets as NULL. |
| `RECAPTCHA_SITE_KEY`, `RECAPTCHA_SECRET_KEY`, `RECAPTCHA_MIN_SCORE` | Optional | Contact form protection. Missing → form renders with a "configuration needed" notice and a disabled submit button. |
| `SMTP_HOST`, `SMTP_PORT`, `SMTP_ENCRYPTION`, `SMTP_USERNAME`, `SMTP_PASSWORD`, `SMTP_FROM_EMAIL`, `SMTP_FROM_NAME`, `CONTACT_TO_EMAIL` | Optional | Outbound contact-form email. Missing → submission fails with "configuration incomplete". |
| `CRON_SECRET` | Optional | Auth for scheduled-publish / feed-refresh cron endpoints. Generate: `openssl rand -hex 32`. |
| `SITE_TITLE` | Optional | OpenRouter dashboard attribution only. |
| `PLATFORM_*` (Section 3 of env.example) | **Omit on new sites** | Legacy one-time migration tooling. Exception: `PLATFORM_AI_SETTINGS_ENCRYPTION_KEY` is still read at runtime as a fallback for `AI_SETTINGS_ENCRYPTION_KEY` — see [docs/dependencies.md](docs/dependencies.md). |

Process environment variables always win over `.env`, so any value can be
overridden per-invocation without editing the file — for example, to target a
different database:

```sh
DB_HOST=127.0.0.1 DB_NAME=my_new_site DB_USER=root DB_PASS=... php scripts/setup-database.php
```

**Expected outcome:** `.env` exists above `public/` locally, or above `public_html`
on the deployed host, with at least the `DB_*`
values and one complete OAuth provider + allowlist.

## 4. Create the OAuth app(s)

All providers are free to register. Configure only the ones you want — a
provider with blank credentials simply doesn't appear on the login pages.

- **GitHub:** https://github.com/settings/developers → New OAuth App →
  callback URL `https://yourdomain.com/auth/github/callback`
  (local dev: `http://127.0.0.1:8080/auth/github/callback`).
- **Google:** https://console.cloud.google.com/apis/credentials →
  OAuth client → callback URL `https://yourdomain.com/auth/google/callback`.
- **Microsoft:** https://portal.azure.com → Microsoft Entra ID → App
  registrations → New registration (choose "Accounts in any organizational
  directory and personal Microsoft accounts") → redirect URI
  `https://yourdomain.com/auth/microsoft/callback`.
- **Facebook:** https://developers.facebook.com → Create app → Facebook
  Login → redirect URI `https://yourdomain.com/auth/facebook/callback`.
  The app must be switched to Live mode (free App Review for the `email`
  permission) before the general public can sign in.
- **Email magic-link:** no app to create — it activates when the `SMTP_*`
  values (shared with the contact form) are configured, plus `ADMIN_EMAILS`
  for the admin variant. The link is built from Site Identity's Canonical
  Public URL, then `PUBLIC_SITE_URL`, never from the request; with neither set,
  no mail is sent. If email is your only admin sign-in method, set
  `PUBLIC_SITE_URL` (locally, the local address) before the first sign-in,
  because Site Identity is behind `/admin`.

Put each client ID/secret in `.env`, and the matching admin allowlist:
`ADMIN_GITHUB_USERNAMES` (usernames), `ADMIN_GOOGLE_EMAILS` /
`ADMIN_MICROSOFT_EMAILS` / `ADMIN_EMAILS` (email addresses), or
`ADMIN_FACEBOOK_IDS` (numeric app-scoped ids) — only allowlisted identities
can become the site's admin on first login. The same providers also serve
public member sign-in at `/user/login`; the allowlists gate `/admin` only.

Verify at any time with `php scripts/check_oauth_setup.php`, which prints
each provider's enabled/disabled state and expected callback URLs.

**Expected outcome:** exactly one callback URL registered per configured
provider, and one allowlist names the person who will do the first login.

## 5. Run the database installer

Preview first (read-only):

```sh
php scripts/setup-database.php --dry-run
```

**Expected outcome:** "DRY RUN — no changes will be made. Target database:
…", then every manifest step listed as `✗ missing` on an empty database,
ending with "schema changes are pending".

Then apply:

```sh
php scripts/setup-database.php
```

**Expected outcome:** each step prints `✓ applied`, ending with
"✓ Done — schema is now up to date." The installer also seeds the baseline
`site_settings` row, the Contact/Newsletter forms, and the default art-piece
starter templates.

Notes:

- **Existing-data failsafe:** if the target database is not empty, the
  installer prints a summary of what it found ("3 admin identities, 42
  pages, …") and, when run interactively, asks for confirmation. Pass
  `--yes` to skip the prompt (non-interactive runs proceed automatically
  after printing the summary). The installer is additive and idempotent —
  it never deletes data.
- `--with-example-content` additionally seeds example `/`, `/services`, and
  `/notes` pages plus the Celestial theme code. Skip it for a blank new site:
  without it, the core routes render generic placeholder copy until you
  create real pages in the admin.
- Re-running the installer is the documented upgrade path after
  `git pull` — completed steps are skipped.

## 6. Verify readiness

```sh
php scripts/check-portable-launch-readiness.php
```

**Expected outcome:** exits 0 with "Portable launch readiness passed".
`FAIL` lines are blocking (missing env/DB/schema, including required
FULLTEXT search indexes and smoke checks); `WARN` lines are feature-gated
gaps (e.g. no `AI_SETTINGS_ENCRYPTION_KEY`) that can be resolved later. Fix
any `FAIL`, re-run the installer if schema-related, and re-check.

## 7. Run the site

Local development:

```sh
php scripts/serve-local.php
```

This is the only normal local-development launcher. It verifies that the
root `.env` can reach its configured live database before opening the server.
It has normal production write capability: admin edits, forms, comments,
profiles, and ordering changes affect that database. The snapshot/baseline
workflow is acceptance-only, never the default local launch path.

(Production: point the web server's docroot at `public/`.)

**Expected outcome:** before any admin exists, every public route returns
**503 "Site setup in progress"** (the setup gate) — this is correct. `/admin`
and `/auth/*` remain reachable.

## 8. First admin login

Visit `http://127.0.0.1:8080/admin` (or your domain) and sign in with any
allowlisted identity (GitHub, Google, Microsoft, Facebook, or an email
magic-link).

**Expected outcome:** the OAuth callback creates the first `admin_identities`
row, the 503 setup gate lifts immediately, and the public site renders
placeholder content: a starter homepage, placeholder Services/Notes copy, and
the contact form. `/admin/setup` shows the first-run checklist.

## 9. Configure the site

In the admin panel:

1. **`/admin/site-identity`** — site title, canonical public URL, theme,
   palette, logos. This replaces the "My Site"/`APP_NAME` fallback everywhere.
2. **`/admin/features`** — toggle feature groups (Pieces, Exhibits, Blog) and
   AI use cases (master switch, per-engine piece generation, theme
   generation, alt text, per-area text editing). All flags default to ON;
   disabling is content-safe (existing content keeps its URLs).
3. **`/admin/pages`** — create the real `home`, `services`, `notes`, and
   `contact` pages; they take over from the placeholders automatically.
4. **`/admin/navigation`** — adjust public navigation (falls back to a
   generic Home/Services/Notes/Blog/Contact/Portfolio set until then).
5. Optional: `/admin/user-profiles` (AI vendors + keys — requires
   `AI_SETTINGS_ENCRYPTION_KEY`), `/admin/forms` (recipient/reCAPTCHA per
   form), `/admin/platform-connections` (syndication).

**Expected outcome:** the public site shows your content and identity; the
`/admin/setup` checklist items are green.

## 10. Duplicating to another site

Nothing in the codebase is site-specific. To stand up another site:

1. Copy/clone the codebase as-is.
2. Create a new empty MySQL database (step 2).
3. Write a new `.env` (step 3) and new OAuth apps with that domain's
   callback URLs (step 4).
4. Repeat steps 5–9.

Do not skip step 6 on duplicates. It is the gate that proves the copied
deployment has the required schema, seed data, and FULLTEXT search support
for the ranked site-wide search feature.

To keep any deployment aligned after pulling code updates:

```sh
git pull && php scripts/setup-database.php --yes
```

### First check when a database-backed feature misbehaves

Run the dry run before debugging anything else:

```sh
php scripts/setup-database.php --dry-run
```

It writes nothing and lists every manifest step as either `already applied` or
`✗ missing`, ending with whether schema changes are pending.

**Why this is the first check, not a later one.** Features here are built to
degrade quietly when their table or column is absent — that is deliberate, so a
half-migrated deployment keeps serving instead of erroring. The cost is that an
un-applied migration and a genuine bug look identical from the outside. A
deployment that had never applied the 2026-07-13 media-refs migration silently
dropped every picked media reference, and it read for some time as a
generation failure. The dry run distinguishes the two in one command.

If it reports pending changes, apply them and re-test before investigating
further.

## Second local deployment (testing)

Two local deployments run side by side. They differ **only** by database and
`.env` — the code is identical, which is the same duplication story this CMS
uses for real deployments.

| Port | Folder | Role |
|---|---|---|
| **8080** | `augment-humankind` | Main / **public** deployment. The OAuth apps' callbacks are registered here. |
| **8081** | `ah-testing` | Testing deployment. **Never public.** |

### Sync the code

`ah-testing` is a plain folder, not a git repo or worktree, so it drifts the
moment main changes. Bring it up to date with:

```sh
scripts/sync-test-deployment.sh
```

Add `--dry-run` to see the file list first, or pass a different destination.

Three exclusions are load-bearing rather than tidiness:

- **`.env`** — a plain `cp -R` would carry the main folder's **live database
  credentials** into the copy, so the testing deployment would silently run
  against production while looking local. The destination keeps its own `.env`,
  which the script never overwrites.
- **`.git`** — the destination is a plain directory. A copied `.git` would be a
  dangling worktree pointer or a confusing second clone.
- Build artifacts and uploads — large, regenerable, or deployment-specific.

The script only ever **reads** the main folder. It refuses to run if the
destination is inside the source, or if the destination's `.env` points at a
non-local `DB_HOST`.

### Run it

```sh
cd ../ah-testing && php scripts/serve-local.php 8081
```

The launcher takes an optional port (default 8080) and still refuses `DB_*`
process overrides in both folders — each deployment's backend comes from its own
`.env`, never from the environment.

### Sign in on 8081 — not with OAuth

`shared_oauth_redirect_uri()` derives the callback from the request host with no
env override, so a server on 8081 produces
`http://127.0.0.1:8081/auth/<provider>/callback`, which the providers reject.
**Do not add callbacks or change OAuth apps for local testing.** The testing
`.env` deliberately carries no OAuth credentials, which is what keeps that
deployment incapable of public sign-in.

> **Set `ADMIN_EMAILS` in that folder's `.env` — not on the launch command.**
> `env.php` gives the **process environment precedence over `.env`**, so a
> server started as `ADMIN_EMAILS=… php -S …` ignores the `.env` value for the
> whole life of that process. Launching with an unsubstituted placeholder is the
> classic version of this: the real address in `.env` is then rejected with
> nothing but *"That account is not approved for admin access."* — the token
> validated fine, the allowlist did not match.
>
> `scripts/serve-local.php` now warns at startup whenever `ADMIN_EMAILS` arrives
> from the process environment, and names both values. If you see that warning,
> relaunch without the prefix. The same precedence applies to every variable,
> so prefer editing the deployment's `.env` over prefixing the command.

Instead mint a one-time admin token, from that deployment's folder:

```sh
php scripts/mint-local-admin-token.php
```

Open the printed URL. It is valid for 15 minutes and works once.

Both arguments are optional — `php scripts/mint-local-admin-token.php you@example.com 8081`
overrides the address (default: the first entry in `ADMIN_EMAILS`) and the port
(default: 8081).

The script exists because the equivalent shell one-liner had four ways to fail
*silently*, and it checks all of them up front instead:

1. It **refuses to run against a non-local `DB_HOST`**, so an admin session can
   never be minted against production.
2. It verifies the address is actually in `ADMIN_EMAILS`, turning a confusing
   post-click "not approved" into an up-front error that lists the allowlist.
3. It reuses the app's own `magic_link_normalize_email()` and
   `hash('sha256', …)`, so the identifier and hash cannot drift from what the
   verify route expects — no `echo`-versus-`printf` trailing-newline trap.
4. It generates the 64-lowercase-hex token the verify route regex-validates.

SMTP is **not** required — the mail check applies only to *requesting* a link,
not to verifying one.

If you would rather use real OAuth locally, register a **second** OAuth app with
the `:8081` callback and point that folder's env at it. Every client id and
secret is env-driven, so that needs no code change either.

## Adding a schema change (maintainers)

> Not part of deploying a site — this is for developers changing the database
> schema. It is the convention that keeps
> `git pull && php scripts/setup-database.php --yes` sufficient to align every
> deployment.

Every schema change must ship as **both**:

1. A new dated file `docs/migrations/YYYY-MM-DD-name.sql` — the documentation
   of record.
2. One probe-guarded step appended to the manifest in
   `scripts/setup-database.php` — the mechanism that applies it everywhere.

`schema.sql` is **frozen** — do not roll new changes into it. It remains the
bootstrap for the core tables only; everything after it is a manifest step.

The other `scripts/*.sql` files (`add-wrapper-class-column.sql`,
`add-exhibit-content-slide.sql`) and `scripts/migrate-home-nav-label.sql` are
**not** part of fresh-install setup — their columns already live in
`schema.sql` for new installs, and the nav-label script is a one-off content
fixup for this instance's pre-existing data.
