# Dependencies

## Google reCAPTCHA v3

- **Purpose:** Protect the `/contact` form from automated spam.
- **Data sent off-domain:** Browser interaction metadata and the generated
  reCAPTCHA token are sent to Google. The backend sends the token and shared
  secret to Google for verification.
- **External endpoint:** `https://www.google.com/recaptcha/api/siteverify`
- **What breaks if unavailable or changed:** Contact form spam protection can
  fail, and submissions may be rejected until configuration or code is updated.
- **Self-hosting alternative:** Honeypot fields, rate limiting, and email
  verification. This avoids Google but provides weaker bot detection.
- **Required config:** `RECAPTCHA_SITE_KEY`, `RECAPTCHA_SECRET_KEY`,
  `RECAPTCHA_MIN_SCORE`

## PHPMailer

- **Purpose:** Send contact form submissions through authenticated SMTP.
- **Package:** `phpmailer/phpmailer`
- **Installed version:** `v7.1.1`
- **Data sent off-domain:** None by PHPMailer itself; it transports submitted
  contact form data through the configured SMTP provider.
- **What breaks if unavailable or changed:** Contact form email delivery can
  fail until the package or sending code is updated.
- **Self-hosting alternative:** Hand-written SMTP over PHP streams. This is
  riskier to maintain because TLS, authentication, headers, encoding, and
  injection protections are easy to get wrong.

## SMTP Provider

- **Purpose:** Deliver contact form submissions to the configured destination
  email address.
- **Data sent off-domain:** Contact form fields are sent through the configured
  SMTP service.
- **What breaks if unavailable or changed:** Successful form submissions may
  stop sending email if credentials, limits, pricing, or service availability
  change.
- **Self-hosting alternative:** Run and maintain a private mail server. This is
  operationally heavier and may have worse deliverability.
- **Required config:** `SMTP_HOST`, `SMTP_PORT`, `SMTP_ENCRYPTION`,
  `SMTP_USERNAME`, `SMTP_PASSWORD`, `SMTP_FROM_EMAIL`, `SMTP_FROM_NAME`,
  `CONTACT_TO_EMAIL`
- **Typical config:** Use the SMTP hostname, username, password, verified
  sender address, port, and TLS mode provided by your mail provider. Common
  combinations are `SMTP_PORT=465` with `SMTP_ENCRYPTION=smtps` or
  `SMTP_PORT=587` with `SMTP_ENCRYPTION=starttls`.
- **Not used by the contact form:** IMAP settings such as
  provider-specific incoming-mail hosts are only for reading mail in an email
  client. The contact form only sends outbound messages through SMTP.

## MySQL Database (Portable CMS)

- **Purpose:** Stores managed pages, navigation, blog, portfolio/gallery
  records, media blobs, forms, admin identities, public-user records, AI
  settings, syndication settings, and public read API content.
- **Data sent off-domain:** None — the database is queried directly via PDO.
- **External dependency:** A MySQL-compatible database instance configured via
  `DB_HOST`/`DB_NAME`/`DB_USER`/`DB_PASS`.
- **What breaks if unavailable or changed:** Database-backed public routes,
  public read APIs, and `/admin/*` become unavailable. Generic starter/error
  states may still render, but normal CMS operation requires MySQL.
- **Self-hosting alternative:** N/A — this is already self-hosted MySQL or an
  equivalent MySQL-compatible database. No third-party SaaS is introduced.
- **Required config:** `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`
- **Schema:** `php scripts/setup-database.php` is the single setup and
  alignment mechanism (idempotent, probe-guarded, for empty and existing
  databases); the dated SQL files are the documentation of record. Full
  procedure: [SETUP.md](../SETUP.md).
- **Media storage:** Uploaded/imported admin media is stored in `media_files`
  blobs and served publicly through `/media/[id]` and `/image/[id]`.
- **Upload limits:** `.htaccess` requests `upload_max_filesize=64M`,
  `post_max_size=72M`, `max_execution_time=120`, and `max_input_time=120`.
  If your host rejects `php_value` directives, configure those values in the
  host's PHP settings panel instead.

## AI Settings Encryption Key (Live Runtime, Required For AI Features)

- **Purpose:** Encrypts/decrypts AI vendor API keys stored in this app's own
  `user_ai_vendor_settings`/`user_ai_vendor_keys` tables. This is **not**
  migration-only — `ai_encryption_key()` in
  `public/app/helpers/encryption.php` reads it on every AI key
  encrypt/decrypt, so a brand-new site with nothing to migrate still needs
  it set before configuring any AI vendor profile.
- **Required config:** `AI_SETTINGS_ENCRYPTION_KEY` — a 32-byte key, given as
  hex, base64, or a raw 32-byte string. Generate one with
  `openssl rand -hex 32`.
- **Legacy name:** `PLATFORM_AI_SETTINGS_ENCRYPTION_KEY` is still read as a
  fallback if `AI_SETTINGS_ENCRYPTION_KEY` is unset, so already-deployed
  installs that set the old name keep working. New deployments should only
  set the new name — the `PLATFORM_` prefix was misleading here, since
  unlike the rest of this section it isn't migration-tooling-only.
- **What breaks if unavailable or changed:** AI vendor key encryption/
  decryption fails; AI text-improvement, alt-text, and piece-generation
  features become unusable until it's set correctly. Changing the value
  after keys have already been encrypted makes those existing keys
  undecryptable — treat it like any other secret key, not a value to
  rotate casually.

## GitHub OAuth (Admin Login)

- **Purpose:** Authenticates admin users for `/admin/*` via "Continue with
  GitHub".
- **Data sent off-domain:** The browser is redirected to GitHub for sign-in;
  the server exchanges the returned code with GitHub for an access token and
  fetches the user's GitHub id/login/email via the GitHub API.
- **External endpoints:** `https://github.com/login/oauth/authorize`,
  `https://github.com/login/oauth/access_token`,
  `https://api.github.com/user`, `https://api.github.com/user/emails`
- **What breaks if unavailable or changed:** Admins cannot sign in via GitHub
  (Google OAuth remains available as the other configured provider). No
  public-facing feature depends on this.
- **Self-hosting alternative:** A self-hosted password/credential login form.
  Avoids depending on GitHub but requires storing and protecting admin
  credentials directly.
- **Required config:** `GITHUB_CLIENT_ID`, `GITHUB_CLIENT_SECRET`,
  `ADMIN_GITHUB_USERNAMES` (comma-separated allowlist of GitHub usernames
  permitted to bootstrap an admin identity)
- **Callback URL to register:** `https://yourdomain.com/auth/github/callback`

## Google OAuth (Admin Login)

- **Purpose:** Authenticates admin users for `/admin/*` via "Continue with
  Google".
- **Data sent off-domain:** The browser is redirected to Google for sign-in;
  the server exchanges the returned code with Google for an access token and
  fetches the user's Google subject id/email/name via the OpenID Connect
  userinfo endpoint.
- **External endpoints:** `https://accounts.google.com/o/oauth2/v2/auth`,
  `https://oauth2.googleapis.com/token`,
  `https://openidconnect.googleapis.com/v1/userinfo`
- **What breaks if unavailable or changed:** Admins cannot sign in via Google
  (GitHub OAuth remains available as the other configured provider). No
  public-facing feature depends on this.
- **Self-hosting alternative:** A self-hosted password/credential login form.
  Avoids depending on Google but requires storing and protecting admin
  credentials directly.
- **Required config:** `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`,
  `ADMIN_GOOGLE_EMAILS` (comma-separated allowlist of Google account emails
  permitted to bootstrap an admin identity)
- **Callback URL to register:** `https://yourdomain.com/auth/google/callback`

## Microsoft OAuth (Login)

- **Purpose:** Authenticates members and admins via "Continue with
  Microsoft" (personal and organizational Microsoft accounts).
- **Data sent off-domain:** The browser is redirected to Microsoft for
  sign-in; the server exchanges the returned code for an access token and
  fetches the user's subject id/email/name via the Microsoft Graph OIDC
  userinfo endpoint (falling back to id_token claims).
- **External endpoints:**
  `https://login.microsoftonline.com/common/oauth2/v2.0/authorize`,
  `https://login.microsoftonline.com/common/oauth2/v2.0/token`,
  `https://graph.microsoft.com/oidc/userinfo`
- **What breaks if unavailable or changed:** Sign-in via Microsoft stops
  working; all other configured providers remain available. Existing
  Microsoft-linked accounts cannot log in until restored.
- **Self-hosting alternative:** The email magic-link login (uses your own
  SMTP) or a self-hosted credential form.
- **Required config:** `MICROSOFT_CLIENT_ID`, `MICROSOFT_CLIENT_SECRET`;
  `ADMIN_MICROSOFT_EMAILS` for admin access.
- **Callback URL to register:** `https://yourdomain.com/auth/microsoft/callback`

## Facebook OAuth (Login)

- **Purpose:** Authenticates members and admins via "Continue with Facebook".
- **Data sent off-domain:** The browser is redirected to Facebook for
  sign-in; the server exchanges the returned code for an access token and
  fetches the user's app-scoped id/name/email/picture from the Graph API.
  Users can decline the email permission — the account is then keyed on the
  app-scoped id alone.
- **External endpoints:** `https://www.facebook.com/v18.0/dialog/oauth`,
  `https://graph.facebook.com/v18.0/oauth/access_token`,
  `https://graph.facebook.com/v18.0/me`
- **What breaks if unavailable or changed:** Sign-in via Facebook stops
  working; other providers remain available. The Meta app must be in **Live
  mode** (with the email permission approved via App Review) for the general
  public to sign in — in Development mode only app-role holders can.
- **Self-hosting alternative:** The email magic-link login (uses your own
  SMTP) or a self-hosted credential form.
- **Required config:** `FACEBOOK_CLIENT_ID`, `FACEBOOK_CLIENT_SECRET`;
  `ADMIN_FACEBOOK_IDS` (numeric app-scoped user ids) for admin access.
- **Callback URL to register:** `https://yourdomain.com/auth/facebook/callback`

> **Email magic-link login** needs no separate external service: it reuses
> the outbound SMTP transport already documented for the contact form
> (`SMTP_*` config). `ADMIN_EMAILS` gates the admin variant.

## Tiptap (Rich Text Editor, via esm.sh CDN)

- **Purpose:** Provides the rich-text editing toolbar (headings, formatting,
  colors, links, images, iframe embeds, HTML source view) used by the page
  section editor at `/admin/pages/*/sections/*`.
- **Data sent off-domain:** None at runtime for editor content — page content
  is saved to the local database via the admin form. The editor's JavaScript
  modules themselves (`@tiptap/core`, `@tiptap/starter-kit`, and the
  `@tiptap/extension-*` packages) are fetched from `esm.sh` by the admin's
  browser when an admin page loads.
- **External endpoint:** `https://esm.sh/@tiptap/*@2` (import-mapped in
  `app/views/admin/layout.php`)
- **What breaks if unavailable or changed:** If esm.sh is unreachable or
  changes these package exports, the section-content textarea on
  `/admin/pages/*/sections/*` falls back to a plain `<textarea>` (raw HTML)
  instead of the rich-text toolbar — content can still be edited and saved as
  HTML. No public-facing page is affected.
- **Self-hosting alternative:** Bundle the same `@tiptap/*` packages locally
  (e.g. via npm + a build step) and serve them from `/assets/js/` instead of
  the CDN. Avoids the esm.sh dependency at the cost of adding a JS build
  pipeline to this otherwise no-build PHP project.
- **Required config:** None — the importmap in `app/views/admin/layout.php`
  is static.

## A-Frame Runtime (Self-Hosted)

- **Purpose:** Runs generated experimental A-Frame art pieces in previews,
  public piece views, embeds, immersive views, thumbnail capture, and offline
  piece ZIP exports. The public runtime is self-hosted, and offline exports
  package the pinned runtime locally instead of relying on the live site or a
  CDN.
- **Package/runtime file:** A-Frame `1.6.0` (`aframe-master.min.js`),
  vendored as `/assets/js/aframe.min.js`; the first-party model shim is
  `/assets/js/aframe-model-runtime.js` and is packaged as
  `runtime/aframe-model-runtime.js` in exports.
- **Data sent off-domain:** None at runtime. Browsers load the runtime from
  this site's own public assets, and offline exports load the packaged copy
  from the ZIP bundle.
- **What breaks if unavailable or changed:** Saved A-Frame pieces can fail to
  render in public pages, embeds, admin previews/capture, and the direct live
  immersive stage until the runtime file or A-Frame-specific renderer code is
  restored. Offline exports can also stop rendering or exporting screenshots
  correctly if the pinned runtime becomes inconsistent with the packaging
  logic. GLB pieces additionally need the model shim to parse extensionless
  `/media/{id}` responses, fit and center arbitrary model bounds, and surface
  useful load failures.
- **Self-hosting alternative:** This is already self-hosted. Updating A-Frame
  requires intentionally replacing the vendored runtime file and testing
  generated A-Frame previews, embeds, fullscreen/immersive behavior, and
  capture.
- **Required config:** None.

The model shim deliberately uses the A-Frame model component's own loader and
binary `parse()` path; it does not add a package, CDN, route, schema, or vendor
dependency. Immersive exports set a bundle-local runtime path because a
root-absolute `/assets/...` URL resolves to the wrong place when an archive is
opened from `file://`.

## GuzzleHTTP 7

- **Purpose:** Shared HTTP client for PHP syndication adapters.
- **Package:** `guzzlehttp/guzzle`
- **Data sent off-domain:** None by itself. Adapter calls send post content,
  media URLs, access tokens, and metadata to the selected syndication service.
- **What breaks if unavailable or changed:** Syndication publishing and token
  refresh actions fail until the package or adapter code is updated.
- **Self-hosting alternative:** PHP stream/cURL wrappers per adapter. This is
  possible but duplicates timeout, header, body, and error handling.
- **Testing rule:** Adapter tests must use mocked HTTP clients or dry-run
  payload checks. Verification must not perform real outbound publish calls
  unless explicitly requested.

## Syndication Services

- **Purpose:** Optional owner-triggered distribution of PHP blog posts to
  external services from `/admin/platform-connections`.
- **Services:** Bluesky, WordPress.com, self-hosted WordPress, Blogger,
  Substack, LinkedIn, Facebook, and Instagram.
- **Data sent off-domain:** Post title, HTML/text content, canonical URL,
  featured image URL, categories/hashtags, platform credentials or tokens,
  and service-specific metadata.
- **What breaks if unavailable or changed:** Publishing to the affected
  service fails. Local posts, feeds, admin editing, and already-synced records
  remain available.
- **Self-hosting alternative:** Do not syndicate automatically; use exported
  feeds or manual copy/paste into each service.
- **Required config:** Service credentials are stored per connection in the
  current PHP database and encrypted with `AI_SETTINGS_ENCRYPTION_KEY`
  semantics (AES-256-GCM, same key/derivation as AI vendor keys).
- **Testing rule:** Use mocked service responses. Do not use live credentials
  or perform real posts during route, migration, or deletion-readiness checks.

## Platform OAuth Providers

- **Purpose:** Interactive OAuth authentication for WordPress.com, Blogger, LinkedIn, Facebook, and Instagram connections.
- **Data sent off-domain:** The browser is redirected to the provider's OAuth consent screen; the server exchanges the returned code for an access token and refresh token with the provider's token endpoint.
- **What breaks if unavailable or changed:** OAuth-based credential acquisition fails for the affected platform. Existing saved connections remain stored locally.
- **Self-hosting alternative:** Continue using credential types that do not require provider OAuth apps (for example Bluesky app passwords, Substack session cookies, or WordPress application passwords).
- **Required config:** Provider app credentials are stored in the PHP site's own `platform_oauth_apps` table through `/admin/platform-connections`, not in environment variables.
- **Callback URLs to register:** `https://yourdomain.com/admin/platform-connections/auth/{platform}/callback` where `{platform}` is one of `wordpress-com`, `blogger`, `linkedin`, `facebook`, `instagram`.

## Piece Renderer Runtimes

- **Purpose:** PHP piece pages, standard embed routes, immersive gallery/exhibit
  viewer views, and downloadable piece exports render generative sketches. P5,
  C2, and Three.js use client-side dynamic libraries loaded from CDNs in the
  CMS runtime. Downloadable piece ZIP exports vendor pinned local runtime files
  so they can be rehosted without the live site or CDN access. A-Frame is
  already self-hosted in the CMS runtime and is also bundled into exports.
- **External endpoints:**
  - P5.js: `https://cdnjs.cloudflare.com/ajax/libs/p5.js/1.9.0/p5.min.js`
  - C2.js: `https://cdn.jsdelivr.net/npm/c2.js@1.0.9/dist/c2.min.js`
  - Three.js Core: `https://cdn.jsdelivr.net/npm/three@0.160.0/build/three.module.js`
  - Three.js OrbitControls: `https://cdn.jsdelivr.net/npm/three@0.160.0/examples/jsm/controls/OrbitControls.js`
  - Three.js GLTFLoader: `https://cdn.jsdelivr.net/npm/three@0.160.0/examples/jsm/loaders/GLTFLoader.js`
  - Three.js BufferGeometryUtils: `https://cdn.jsdelivr.net/npm/three@0.160.0/examples/jsm/utils/BufferGeometryUtils.js`
  - A-Frame export runtime source: `https://aframe.io/releases/1.6.0/aframe.min.js`
- **Data sent off-domain:** The browser requests the runtime script from the CDN for CMS-hosted piece pages and embeds. Piece content and database data are not sent by the PHP server. Downloaded ZIP exports send nothing off-domain when rehosted or opened directly from their bundled local files.
- **Direct-open export note:** The exported bundle still ships ordinary runtime
  files for editing/rehosting, but the single-entry-point `index.html` path
  also loads vendored runtime/media-safe equivalents where needed so supported
  interactive pieces can render and take screenshots when opened directly from
  a local file. Three.js direct-open exports use classic local global scripts
  for Three.js, OrbitControls, and GLTFLoader rather than Blob-module URLs.
  Immersive-origin exports additionally load the patched immersive renderer,
  local Three.js/OrbitControls/GLTFLoader/DeviceOrientationControls globals,
  and ZIP-local ES module sources for editable/rehosted runtime paths.
- **Immersive export note:** `surface=immersive` downloads are piece ZIP
  exports for individual immersive piece pages. Platform collection walls and
  collection slideshow overlays use `/collections/{slug}/download` instead;
  those downloaded bundles include the full collection wall with all supported
  items, serialized camera/selection state, fullscreen, slideshow/full-view
  behavior, and PNG controls.
- **Capture-safe media note:** Supported same-origin CMS media references
  (`/image/{id}`, `/api/media-assets/{id}`, `/media/...`) are rewritten into
  capture-safe forms for public PNG downloads and direct-open exported
  screenshots. A-Frame normalization covers both generated `<a-assets><img>`
  texture references and common legacy/manual direct texture forms such as
  `src="/image/2"` and `material="src: /api/media-assets/7"`.
- **Media-inlining size/kind limits (2026-07-13):** `piece_build_media_manifest()`
  no longer unconditionally base64-inlines every referenced media file as a
  `data:` URI. Live-request contexts (immersive piece/collection views, the
  admin preview iframe) skip inlining for 3D-model MIME types and anything
  over a small byte-size ceiling — inlining a large binary there previously
  produced a raw, unhandled PHP `memory_limit` fatal error that blanked the
  entire piece for every visitor. Export contexts (single-piece and
  collection ZIP downloads) pass `$allowLargeInline = true` and still inline
  large models, because a page opened via `file://` cannot `fetch()`/XHR any
  local file at all — even a relative, co-bundled one — so it has no other
  way to load one offline; `PiecesController::download()` and
  `CollectionsController::download()` raise PHP's `memory_limit` for just
  that one request to afford it.
- **Bundled local-server launcher (2026-07-13):** Every single-piece and
  collection ZIP export now includes `start-server.py` plus `.command`
  (macOS/Linux, executable) and `.bat` (Windows) wrappers at the archive
  root — a small, dependency-free script (Python 3 only) that serves the
  extracted folder over `http://127.0.0.1` and opens it in the default
  browser. Added after establishing that some camera-dependent behavior can
  differ between a raw `file://` open and a real HTTP origin; kept as a
  convenience/fallback rather than the fix for hand-control bugs found the
  same session, which turned out to be real code defects reproducible over
  plain HTTP too (see DECISIONS.md, 2026-07-13).
- **A-Frame capture note:** Reliable A-Frame PNG export depends on a
  document-local WebGL context shim that forces `preserveDrawingBuffer` before
  A-Frame creates its renderer, plus a last-moment forced render and nonblank
  pixel validation/retry during capture. The older idea of putting
  `preserveDrawingBuffer` on the scene's `renderer` attribute is not the
  active contract.
- **What breaks if unavailable or changed:** P5, C2, and Three.js-based piece
  pages, embeds, and immersive views fail to render until local runtime copies
  are served. Downloaded piece ZIP exports depend on the vendored runtime files
  checked into this repo; if those pinned files are missing or replaced
  incompatibly, regular and immersive exported bundles may stop working until
  the owner updates the packaged runtime set. The three ES-module-to-classic-
  global conversions (`piece_export_three_global_source()`,
  `piece_export_gltfloader_global_source()`,
  `piece_export_orbitcontrols_global_source()` in `piece-render.php`) now
  fail loudly with a `RuntimeException` at export-generation time if a
  vendored file's `export`/`import` syntax shape doesn't match what the
  conversion expects, rather than silently shipping a download that throws
  in the user's browser — a real instance of this (a missed mid-file
  `export function` in `BufferGeometryUtils.js`) previously broke GLTFLoader
  in every direct-open Three.js export undetected.
- **Self-hosting alternative:** Store p5.js, c2.min.js, three.module.js,
  OrbitControls.js, GLTFLoader.js, BufferGeometryUtils.js, and aframe.min.js
  under a repo-owned runtime/vendor path and bundle them into offline piece
  ZIP exports. This is the chosen export strategy. Maintenance of pinned
  runtime files is an owner responsibility.


## Three.js DeviceOrientationControls (Self-Hosted)

- **Purpose:** Gyroscope-driven camera look for Three.js immersive pieces
  (`mountThreeImmersivePiece()`'s `setupGyroControls()`, `immersive-gallery.js`)
  — the Three.js equivalent of what A-Frame's `look-controls` already
  provides for free. Active by default once motion permission is granted (or
  immediately on a device with no permission gate); falls back to today's
  drag/pan + wheel-zoom unchanged on denial or no sensor.
- **Package/runtime file:** three.js's own `DeviceOrientationControls`,
  vendored as `/assets/js/three-device-orientation-controls.js`, sourced from
  three.js's GitHub repo at tag `r132` — the last release that still shipped
  this module before its removal from later versions' examples bundle.
- **Why self-hosted instead of CDN:** an earlier attempt loaded this as a
  static top-level `import` from `three@0.160.0`'s own CDN bundle, which
  404'd (the module had been removed) and broke loading of all of
  `immersive-gallery.js` — every immersive piece type, not just Three.js —
  until reverted (see DECISIONS.md, "Regression: Gyroscope Import 404 Broke
  All Immersive Piece Rendering on Desktop"). Self-hosting removes the live
  CDN risk; `setupGyroControls()` also loads it via a *dynamic* `import()`
  inside a try/catch (not a static one), so even a missing/broken local file
  can only disable this one feature, never the rest of the module — guarded
  by a regression test in `tests/three-runtime-consistency.php`.
- **Data sent off-domain:** None at runtime. Browsers load this file from
  this site's own public assets; the underlying Three.js core module it
  imports from is the same already-existing CDN dependency listed above.
- **What breaks if unavailable or changed:** Three.js immersive pieces fall
  back to drag/pan + wheel-zoom only, identical to before this feature
  existed — no other rendering is affected.
- **Self-hosting alternative:** This is already self-hosted.
- **Required config:** None.

## AI Piece Generation (Multi-Vendor)

- **Purpose:** Allow generating and repairing art pieces using external LLM
  models (`p5`, `c2`, `c2_interactive`, `three`, `svg`, and experimental
  `aframe`). `c2_interactive` is a generation mode only and persists as
  `engine='c2'`; A-Frame persists as `engine='aframe'` only after its
  preview/capture validation gate.
- **External endpoints:**
  - OpenRouter: `https://openrouter.ai/api/v1/chat/completions`
  - DeepSeek: `https://api.deepseek.com/chat/completions`
  - Mistral / Mistral Vibe: `https://api.mistral.ai/v1/chat/completions`
  - Google Gemini: `https://generativelanguage.googleapis.com/v1beta/models`
  - OpenCode Zen: `https://opencode.ai/zen/v1/*` (gateway for various provider endpoints)
  - OpenCode Go: `https://opencode.ai/zen/go/v1/*` (gateway for various provider endpoints)
- **Data sent off-domain:** User-provided creative prompts and system instructions (for the target engine) are sent to the selected vendor API along with the decrypted API key for authorization. OpenCode Go requests also carry an `x-opencode-session` header: a random ID (`ses_` plus 32 hex characters) that the server creates for each client instance, which OpenCode requires to route the request and cache prompts. It is not derived from any user, account, login session, key or prompt, and it is not stored. A reference image the user attaches beside the prompt is also sent to the configured AI provider, as base64 inside the same generation or change request (S3-04). It is sent only when the user attaches one. When that run writes a piece version record, this app keeps a copy on the record, shows it only to the user who ran it, and removes it when the record is deleted (S3-05). What the provider retains is set by that provider's terms.
- **What breaks if unavailable or changed:** AI piece generation and version repair via affected profiles will fail (already-saved pieces/versions are stored locally and are unaffected).
- **Self-hosting alternative:** Configure a local proxy endpoint (e.g. Ollama) running self-hosted models as a custom vendor profile in the database.
- **Required config:** API keys are stored in `user_ai_vendor_keys.encrypted_api_key`, encrypted/decrypted via AES-256-GCM using `AI_SETTINGS_ENCRYPTION_KEY`. Vendor settings are configured in `user_ai_vendor_settings`.

## md-to-pdf (CI Only — ALGORITHMS.pdf Publishing)

- **Purpose:** Converts `ALGORITHMS.md` to a formatted PDF and publishes it as
  a GitHub Release asset. Runs only in the
  `.github/workflows/publish-algorithms-pdf.yml` GitHub Actions workflow — not
  installed in the project or on developer machines.
- **Package:** `md-to-pdf` (npm), which uses Puppeteer (headless Chromium) —
  the same rendering engine as the VS Code "Markdown PDF" extension.
- **Data sent off-domain:** None. The conversion runs entirely inside the
  GitHub Actions runner. The resulting PDF is uploaded to GitHub Releases via
  the `gh` CLI using the workflow's `GITHUB_TOKEN`.
- **What breaks if unavailable or changed:** Automated PDF publishing stops.
  `ALGORITHMS.md` (the source of truth) and the rest of the site are
  unaffected. The PDF can still be generated locally using the VS Code
  "Markdown PDF" extension and uploaded manually via the GitHub Releases UI.
- **Self-hosting alternative:** Generate the PDF locally with the VS Code
  extension (or any markdown-to-PDF tool) and upload it manually to the
  `algorithms-latest` release on GitHub.
- **Required config:** None — the workflow uses the built-in `GITHUB_TOKEN`
  secret, which requires no manual setup.

## Tone.js (self-hosted)

- **Purpose:** Sonification engine, shared across every sound-bearing surface
  via `public/assets/js/sonic-controller.js` (`window.CreatrSonicController`).
  The engine runs three concurrent voices per piece — an ambient idle-note
  ticker, a movement-triggered voice (camera/pointer motion), and a melodic
  voice driven by an on-screen piano keyboard, the physical keyboard (A S D F
  G H J K L ; for white keys, W E T Y U O P for sharps), or camera
  hand-tracking (see the MediaPipe entry below) — all mixed through one
  shared volume/filter chain. Configured by optional version-level
  `sonic_params` created via generation or AI Refine (tempo/scale/instrument/
  feel) plus a mechanical, non-AI-authored `extras` sub-object (per-voice
  public-visibility toggles, default volume, and admin-only octave range/
  filter cutoff/resonance — edited in the piece admin's "Interact" tab
  (renders only when the version has `sonic_params`), never sent to the AI).
  Live in the immersive viewer (every engine) and the regular `/pieces/[id]`
  view (every engine can carry `sonic_params`; Three.js/A-Frame sonify camera
  motion, c2_interactive sonifies pointer motion, p5/plain C2/SVG have no
  motion signal there and get an idle random-note pattern); bundled into
  standalone, immersive, and
  collection exports for fully offline playback. The plucked-string
  instrument (`plucksynth`) is a hand-built Karplus-Strong voice (noise burst
  through a feedback delay/filter loop) rather than Tone's own `PluckSynth`,
  which requires an AudioWorklet that browsers refuse to load under `file://`
  — the hand-built voice sounds identical in the web, immersive, and offline
  export contexts. `extras.synth` also carries an admin-only `effects`
  sub-object (all default off): `distortion`, `chorus`, `tremolo`,
  `pitch_shift`, and `bitcrusher` wrap Tone's own effect classes; `flanger`
  and `ring_mod` are hand-built from Tone's `Delay`/`LFO`/`Gain`/`Oscillator`
  primitives (Tone ships no named classes for those two) — evaluated instead
  of adding Pizzicato.js, which covers the same effect list but nothing
  Tone.js can't already build itself. Visitors can also independently
  override which instrument plays on each of the three voices from the sound
  popover — client-side only (localStorage, keyed per piece), never written
  to `sonic_params`.
- **Package:** `tone` (Web Audio framework).
- **Delivery:** **Self-hosted / vendored** at
  `public/assets/vendor/tone/Tone.js` (UMD build, sets `window.Tone`), loaded
  by `sonic-controller.js` — lazy-loaded only when a user enables sound, so it
  never affects pages that don't use it. In bundle-mode exports (standalone,
  immersive, and collection ZIPs) the same source is packaged as
  `runtime/tone/Tone.js` and `sonic-controller.js` itself as
  `runtime/sonic-controller.js`, both loaded as local classic scripts, so a
  sound-bearing export needs no network and avoids `blob:null` direct-open
  origin failures.
- **Data sent off-domain:** None. Vendored locally; no runtime CDN call.
- **What breaks if unavailable or changed:** Only sonification. The runtime
  loads it inside a try/catch; if the file is missing or fails to parse,
  pieces render silently and everything else is unaffected.
- **Self-hosting alternative:** N/A — already self-hosted. (The raw Web Audio
  API is the lower-level fallback, at the cost of reimplementing synthesis,
  scheduling, and scales.)
- **Update procedure:** Replace `public/assets/vendor/tone/Tone.js` with the
  pinned UMD build from the `tone` package and re-verify the immersive audio
  enable flow, the regular-view toggle, the piano keyboard, and the offline
  export bundles.

## MediaPipe HandLandmarker (self-hosted)

Camera theremin and visual hand motion share one granted camera stream and
inference pipeline when used together. Full piece ZIPs include the existing
vendored model/WASM when either capability needs it; Non-Camera ZIPs omit
those assets. This introduces no new vendor or external service.

- **Purpose:** Camera-driven hand tracking, powering two independent
  controls. (1) A "theremin" input mode for `sonic-controller.js`'s melodic
  voice — tracks one hand via the device camera; wrist height controls pitch
  (continuously, gliding rather than discrete note triggers) and
  wrist-to-fingertip spread controls that voice's volume. Enabled per piece
  by the admin (piece editor's "Interact" tab, "Public sound controls"
  fieldset, "Hand-tracking" checkbox) — a sound-voice setting, so it only
  exists on pieces that have a sound design. (2) "Hand control" — camera-
  steered navigation (with a device-tilt fallback needing no MediaPipe) on
  the steerable engines (Three.js, A-Frame, interactive C2). Hand control is
  a *camera* capability, not a sound one: it's available whenever either the
  hand-tracking voice above **or** the piece's independent `camera_overlay`
  permission (Metadata tab) is on, so a piece with no sound design at all can
  still offer camera steering — the admin can turn it off per piece via the
  "Public camera controls" fieldset's checkbox (default on). Both are exposed
  to visitors as toggles in the "Piece controls" popover on the regular
  `/pieces/[id]` view, the mounted immersive single-piece view, and
  standalone ZIP exports of steerable pieces. A third, independent capability
  — the "Show camera" mirrored video feed with an opacity slider — needs no
  MediaPipe at all (it is a raw `getUserMedia` feed with no inference), works
  on every engine and surface (p5/C2/SVG regular views get a DOM-positioned
  overlay; Three.js/A-Frame render it on a camera-attached blended quad
  behind the scene; the mounted immersive gallery room projects it onto the
  room's back wall behind the framed art), and is gated purely by
  `camera_overlay`; see `piece_sound_capability_contract()` in ALGORITHMS.md
  §3.10. Per-piece inference is never enabled for the exhibit-wall/collection
  multiplex (performance: no parallel inference for wall tiles; UX: no camera
  prompts on an unfocused tile). A live immersive collection may expose one
  feature-flagged, visitor-activated **room** hand-navigation controller. It
  loads this same self-hosted model only after the visitor selects “Walk the
  room” and never attaches inference to individual pieces.
- **Package:** `@mediapipe/tasks-vision` (WASM inference engine) +
  Google's pre-trained `hand_landmarker` (float16) model.
- **Delivery:** **Self-hosted / vendored** at
  `public/assets/vendor/mediapipe-hands/` — `vision_bundle.mjs` (~137KB ES
  module loader), `vision_wasm_internal.js` + `.wasm` (~11.1MB, the SIMD WASM
  inference engine), and `hand_landmarker.task` (~7.8MB model) — **~19.4MB
  total**. `sonic-controller.js` loads the `.mjs` bundle via a dynamic
  `import()` (valid even from a classic, non-module script in evergreen
  browsers, avoiding the need for a UMD build MediaPipe doesn't ship), lazy,
  only when a user actually activates hand-tracking or hand-control mode; a
  sound-less piece's hand-control engine instance runs `sonic-controller.js`
  silently (`opts.allowHandControl`, no Tone.js load) purely for the shared
  camera + landmark pipeline. **Works in both the live regular and mounted
  immersive pages plus single-piece ZIP exports** (immersive and
  non-immersive/standalone alike) — `piece_export_sonic_script()`'s
  self-built popover (used for standalone single-piece exports) mirrors the
  live keyboard/hand/steering/background toggle, and both export paths
  bundle `runtime/mediapipe-hands/*` whenever *either* capability needs it —
  `piece_export_version_has_hand_tracking($version) ||
  $capabilities['hand_control']` — so a camera-only steerable piece's
  offline "Steer the piece" button isn't dead weight for lack of the model.
  The downloader-facing "choose what's in my ZIP" picker on the regular
  `/pieces/[id]` view (`piece_export_apply_requested_voices()`) offers a
  hand-tracking checkbox whenever the admin allowed it, narrowing (never
  expanding) that ceiling for the downloader's specific ZIP.
  **Collection (exhibit-wall) ZIP exports are the one exception**: every
  piece inside a collection ZIP has both hand-tracking and hand control
  forced off regardless of its own admin config
  (`piece_export_force_voice_off()`, set via
  `collection_export_build_manifest()`'s `'exclude_hand_tracking' => true`,
  which forces off both voices together since either alone would still pull
  in the model) — a solo single-piece download of that same piece still gets
  them. This is a deliberate simplicity/size tradeoff: each piece would
  otherwise duplicate its own ~19.4MB copy inside the collection ZIP (a real
  bug once found — a handful of hand-tracking-enabled pieces in one
  collection would blow past 100MB), and collection-root deduplication was
  judged more engineering than the feature is worth there. The camera
  overlay itself (no model needed) stays available in collection exports
  regardless.
- **Data sent off-domain:** None at runtime — video frames are processed
  entirely client-side inside the browser's WASM sandbox and never leave the
  device; only the vendored model/WASM assets are fetched, and those come
  from this site's own server, not Google's CDN.
- **What breaks if unavailable or changed:** Only the hand-tracking input
  mode. Failed initialization is retried once without caching a rejected
  promise; direct-video inference then falls back to a throttled canvas frame
  source. If the model still cannot run, camera theremin becomes explicitly
  unavailable and steering offers clearly labeled device tilt. Movement,
  keyboard, ambient voices, and manual navigation remain unaffected. No second
  vision vendor or model is loaded.
- **Self-hosting alternative:** N/A — already self-hosted (not loaded from
  Google's `storage.googleapis.com`/CDN at runtime).
- **Runtime Fallbacks (for downloaded exports):** When opened via `file://` or if local assets fail to load/fetch due to browser CORS or sandbox constraints, the runtime attempts a fallback to CORS-enabled public CDNs:
  - Tone.js falls back to CDNjs: `https://cdnjs.cloudflare.com/ajax/libs/tone/14.8.49/Tone.js`
  - MediaPipe Tasks-Vision falls back to jsDelivr: `https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.8/...`
  - MediaPipe Task Model falls back to Google: `https://storage.googleapis.com/mediapipe-models/hand_landmarker/hand_landmarker/float16/1/hand_landmarker.task`
  If both local and CDN paths fail (or if `getUserMedia` is blocked due to secure-context rules), a premium notification banner is displayed instructing the user on how to run a local HTTP server.
- **Update procedure:** Re-download `vision_bundle.mjs`,
  `vision_wasm_internal.js`/`.wasm` from the pinned `@mediapipe/tasks-vision`
  npm version (via jsDelivr, e.g.
  `https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@<version>/...`), and
  `hand_landmarker.task` from
  `https://storage.googleapis.com/mediapipe-models/hand_landmarker/hand_landmarker/float16/1/hand_landmarker.task`,
  replacing the files under `public/assets/vendor/mediapipe-hands/` and
  re-verifying the camera-permission flow and export bundling.
