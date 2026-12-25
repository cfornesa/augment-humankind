# DECISIONS.md

## 2026-12-25 — C-09 audit closure

The owner explicitly deferred piece 122 physical-hand acceptance and mic-sequence steering acceptance on pieces 122, 109 and 107 to the deferred-proofs track. Both remain REVIEW REQUIRED and neither blocks C-09. The locked audit is recorded in C-09; dependency remediation awaits a separate ruling.

Algorithm impact: not applicable. MEMORY.md confirmation is pending. Proposed lesson: deferred physical acceptance does not block independent audit work when the owner explicitly rules it out of scope.


<!-- Read at every session start. Older sessions are archived in
     docs/decisions-archive.md — the archive is the full record;
     this file holds the Project Profile, OPEN items, and recent
     sessions (current month). When archiving, always carry OPEN /
     REVIEW REQUIRED items forward into this file. -->

## 2026-12-23 (Dec 23, 2026): Improvement programme rulings

### Rulings

**C1, as amended by A2.** The programme proceeds in PHP in this repo. The live site is the PHP app. `augment-humankind-react-node` is a reference rewrite, not a target.

**C2.** GitHub issues, milestones, and `docs/ISSUES.md` in this repo are the tracker of record.

**C3.** Feature-flag precedence runs through the code registry, the Features page, and Public Copy.

**C4.** The Facebook and Microsoft OAuth routes are removed until credentials exist.

**C5.** Connections status reads CONNECTED only when the OAuth app is configured and a token check passes. Otherwise it reads NOT READY with the reason.

**C6.** There is one glossary. Sidebar labels match page titles. Old URLs redirect.

**C7.** The Jul 28, 2026 refactor-only rule in `BACKLOG.md` is lifted per slice and named in each slice record.

**C8.** The footer names Augment Humankind. Tool credits move to About.

**C9.** One ruling covers both halves: the grep-verified collation sweep on a pinned clone and the line-by-line read of `upsertMember`. The cleanup audit has since read `upsertMember` line by line and closed the duplicate-username class. The collation sweep remains owed.

**C10.** One deploy route is defined before any fix slice merges.

**C11.** The naming of Collection (exhibits) versus PlatformCollection (pieces) is fixed in the UI and docs only. Code class names stay.

**C12.** The Node repo's microphone issues #124 to #128 are not this programme's backlog (ruled after amendment A2).

**C13.** Both identity systems are kept, with the `ADMIN_EMAILS` bridge. The linking order is documented and the seam is tested.

### Approved gaps (12)

1. Atom feed entries have empty content; titles and links only; author names vary between entries.
2. /exhibits is a 404; exhibits live only under /portfolio/exhibits.
3. Dashboard counts disagree with their lists: Media 230 vs 332 files; Platform Collections 2 vs 4 rows; Trash 12 vs 3 visible; a "Dashboard 11" tile counts itself. Likely cause: two media stores, no canonical count function.
4. Public piece total 105 vs admin 108; the 3-piece gap is unverified.
5. Feed Sources admin is empty, yet a public Feeds page and nav item exist.
6. Screenshot capture gives no feedback; success unverified from the page.
7. Users table ROLE column is empty for both users, though the signed-in user is an admin.
8. Owner profile /user/cfornesa says "Nothing to show yet" despite owning the pieces and posts; no user workspace exists.
9. WITHDRAWN: cron endpoints fail closed, proven by the cleanup audit. Only whether a secret is set live remains unverified, and that check sits in Slice 1.
10. Facebook and Microsoft OAuth routes exist in code (member and admin) but are off live.
11. No AI run caps; BYOK keys are encrypted soundly; nothing limits run counts.
12. Art Media taxonomy is empty and unlinked, though pieces carry media types.

Two audit corrections go in the owner's favour: public lists are paginated, and search uses FULLTEXT.

### Cleanup approval

The 18 cleanup items were approved as a set on Dec 23, 2026. The same day, the FTPS switch and the branch deletions were closed in fact. The top-level manifest pass and the gitleaks history scan were also completed, as progress on two items that stay open. The register of record and Node future item closes with this pass.

### Email record

Hostinger suspended sending for contact@ on Aug 18, 2026. The Sovereign Engine is the only observed sender. DNS state: SPF is soft fail, DMARC is `p=none`, one DKIM key is empty, and the engine subdomain does not resolve.

### Tag correction

The repo's one tag is `algorithms-latest`. `v0.1.0` is a release name, not a tag.

Algorithm impact: not applicable (documents only).

## 2026-07-31 — Reset View never had a destination in the immersive room

### The defect
`Reset View` did nothing in the immersive room — reported against a downloaded
bundle, but the cause is not export-specific and not `file://`-specific.

`mountAFrameImmersivePiece()` captured its canonical home pose inside a single
`requestAnimationFrame` after mount. A-Frame has not necessarily created its
camera by then, so `getAFrameViewState()` returned `{}`,
`initialAFrameViewState` stored nothing, and `animateAFrameReset()` — which
bails when the stored state has no camera/target — returned `false` on every
click, forever. Nothing threw, so nothing surfaced.

`piece-runtime.js` already hit this exact failure and documents it: it captures
on `renderstart` **and** `loaded`, and handles `renderstart` having already
fired before the listener attached, because a large document can take long
enough to parse to miss a once-only event permanently. `immersive-gallery.js`
used `renderstart` only for pointer binding and referenced `renderStarted`
nowhere. One runtime learned the lesson; its twin did not.

### Decision
Mirror the proven pattern rather than invent a second one. Capture and apply
now both wait for the first rendered frame, and **move together**: an existing
test encodes that the canonical pose must be recorded before any downloaded
launch state is applied, or Reset returns to the shared view instead of the
piece's own starting pose. Deferring only the capture would have inverted that
silently.

### Correction on method
The first investigation "reproduced" the bug over HTTP and on the live site and
concluded the button was broken everywhere. That reproduction was invalid: the
Browser pane reported `visibilityState: "hidden"`, where `requestAnimationFrame`
never fires — so the capture never ran, the reset animation never ran, and the
drag test moved nothing. Every observation in that pass was an artifact of a
dead frame loop. The real diagnosis came from reading the two runtimes side by
side, not from the runtime probe.

### Verification
`tests/three-runtime-consistency.php` — a new parity case pinning that both
A-Frame runtimes capture on `renderstart`/`loaded` with a `renderStarted`
fallback, refuse an empty state, and capture once. Mutation-tested: reverting to
capture-in-rAF, storing an empty state, and inverting capture/apply order each
fail the suite. The third initially survived, because the pre-existing ordering
guard compares text positions across the file and cannot see a runtime
inversion; that guard was strengthened to check call order inside the function
that runs them. `run-tests.sh` — 17 suites, 0 failed.

### Not confirmed
**No browser has exercised the button.** The Browser pane cannot render (hidden,
no animation frames) and neither tool opens `file://`. The fix is verified by
source parity with a runtime where the same fix is known to work, and by
mutation — not by a click.

## 2026-07-31 — Hand steering in a double-clicked export, and a wrong diagnosis corrected

### The report, and what it actually was
The owner reported hand steering as a MAJOR REGRESSION after the export fixes.
It is not a regression. It never worked in a downloaded bundle, and the reason
was recorded wrongly in our own README.

Evidence, gathered before any change: every file implementing hand steering is
byte-identical to `main` (`sonic-controller.js`, `piece-runtime.js`,
`piece-fullscreen.js`, `immersive-gallery.js`, `immersive-chrome.php`); an
export built from a `main` worktree ships MediaPipe payloads with identical
MD5s; and the only camera-related line in the branch diff is README prose.

Why it surfaced now: piece 123 on `main` produced a 17.8 MB `index.html` that
would not open at all. Fixing that was the first time the piece loaded well
enough to reach the steering and find it missing.

### The wrong diagnosis, corrected
The export README said browsers "permanently block camera access for a raw
local file". That is false — Chrome treats `file://` as a secure context and
allows `getUserMedia`. The block is on **module loading**: sonic-controller
reaches the vision bundle with `await import(...)`, module scripts are fetched
with CORS applied, and a page loaded from disk has a null origin. Steering died
at the import, before the camera was ever requested. The same wall that blocked
the model, one file over — and the wrong explanation is what sent the first
investigation in the wrong direction.

### Decision
Give hand tracking the same offline treatment as the model:

- `vision_bundle.global.js` — the vision bundle converted to a classic script
  exposing `window.__CREATR_MEDIAPIPE_VISION`, since `<script src>` loads from
  `file://` where a module does not. Reuses the
  `piece_export_three_global_source()` idiom, with the pattern relaxed to
  tolerate the trailing sourceMappingURL comment on this minified vendor file.
- The three binaries ship registry copies, because MediaPipe reaches its wasm
  through `fetch`/XHR and its loader through a
  `<script crossOrigin="anonymous">` — all CORS-checked.
- The loader hands `HandLandmarker.createFromOptions()` a fileset built from
  Blob URLs, bypassing `forVisionTasks()`'s path join and its CORS-checked
  script tag.

`media-registry.js` was split out of `aframe-model-runtime.js` for this: offline
delivery is not an A-Frame concern, and hand tracking needs it whatever engine
the piece uses. Every bundle now ships it.

### Guardrails
Every offline branch is gated on `location.protocol === 'file:'`. A served
surface — live site, immersive gallery, `start-server` — keeps the exact path
it had, which the tests assert directly. Verified live after the change:
transport unpatched, classic build not loaded, module route intact.

Offline failure is now *reported* rather than silent: no pointless CDN retry,
and a message naming `start-server.command`. Silence is what made this look
like nothing was wrong.

### Cost
The hand-tracking payload roughly doubles: the ZIP for piece 123 goes 19 MB →
31 MB, extracted 75 MB, because the wasm (11.2 MB) and model (7.8 MB) each ship
raw *and* as base64. `index.html` stays 1.60 MB. Size estimates were updated to
count the registry copies rather than under-report by half.

### Verification
`tests/mediapipe-offline-export.php` (8 cases) and the renamed
`tests/media-registry.js` (15). The converted bundle was executed in a JS engine
and exposes all 19 exports including `FilesetResolver.forVisionTasks` and
`HandLandmarker.createFromOptions`; all three registry copies decode
byte-for-byte. Mutation-tested: a conversion that leaves the module export in
place, and a registry keyed on the wrapper path instead of the served path,
each fail the suite. `run-tests.sh` — 17 suites, 0 failed.

### Not confirmed
**No browser has opened the bundle.** Neither browser tool can load a `file://`
URL. Whether Chrome accepts a Blob URL for a `crossOrigin="anonymous"` script
tag is the one link proven only by reasoning — if it refuses, the new error
message says so instead of failing silently.

### Standing lesson
Three fixes in a row were verified against the thing changed and not against
the surface that broke. `BACKLOG.md` D-3 item 4 already said downloaded exports
have never been physically accepted; that gap is where all of this lived.

## 2026-07-30 — Exports load offline again, via a media registry script

### Correction
The previous entry's export fix was wrong, and the owner's screenshot showed
it: the scene rendered but the model failed with
`Failed to fetch`. Referencing `media/media-210.glb` traded a 17.8 MB
unloadable document for a bundle that loads without its model — exactly the
`file://` restriction the original inlining comment warned about. The inference
that a smaller `index.html` was sufficient was not tested before shipping.

### The asymmetry that resolves it
A page opened from `file://` cannot `fetch()` a neighbouring file, but it CAN
load `<script src="...">`. The bundle already proves this: A-Frame, Tone.js,
`sonic-controller.js` and `scripts/piece.js` all load from relative paths
offline. Only the model failed, because `aframe-model-runtime.js` reached it
through `fetch`.

### Decision
Large assets now ship **twice, with distinct jobs**:

- `media/<name>.<ext>` — the real file. Used when the bundle is served, and the
  file a person replaces to make the piece their own.
- `media/<name>.<ext>.js` — a classic script registering the same bytes as
  base64 on `window.__CREATR_MEDIA__`. Used only when the protocol is `file:`.

`aframe-model-runtime.js` patches `fetch` and `XMLHttpRequest.open` so any
request for a registered path is answered from memory, and the normal path
succeeds rather than failing into recovery.

**Why the transport and not the `src` attribute.** The first cut rewrote
attributes and was still wrong, which the owner's second report showed
precisely: the model *appeared* — recovery caught it — but Chrome still logged
a CORS failure for `media/media-210.glb`, and that failure raised the error
overlay across the finished piece. `<a-asset-item>` issues its request from
`connectedCallback`, synchronously, while the parser is still inside
`<a-assets>`: before the scene exists to be watched, and before any observer
callback (a microtask) could rewrite anything. No attribute-level fix can be
early enough. Intercepting where every consumer meets the network — A-Frame's
asset system, THREE's `GLTFLoader`, the piece's own code — has no such
ordering problem. The gate is `location.protocol === 'file:'`: served pages use the
real file, which streams and caches and is what an editor would swap. Recovery
may use the registry regardless, since a fallback that refuses to fall back is
not one.

### Why both copies, given the size
This serves the owner's stated goal — an open-source artwork that opens by
double-click, can be edited, and can be uploaded to a site unchanged. Keeping
only the registry would make swapping a model mean editing a 16 MB base64
string; keeping only the raw file breaks offline. `README.txt` now explains the
split and states that anyone publishing rather than browsing offline can delete
the `.js` copies to halve the folder.

The 4 MB inline bound from the previous entry stands: small assets are still
embedded in `index.html`, so ordinary pieces gain nothing to delete and are
unaffected.

### Verification
- Registry decoded from the real exported file is **byte-for-byte identical**
  to `media/media-210.glb` and carries a valid `glTF` magic — proven without a
  browser, since the browser tool was unavailable.
- Protocol gate exercised both ways: `file:` resolves to the registry,
  `https:` to the real file, recovery to the registry in both.
- `index.html` stays **1.60 MB**; the registry script is emitted before
  `runtime/aframe-model-runtime.js`, which is the ordering the resolver needs.
- Validation does not inspect media files, and the base64 payload contains no
  `import`/`export` substrings, so the module-syntax guard is unaffected.
- `scripts/run-tests.sh` — 15 suites, 0 failed.

Two supporting fixes came out of the same report: the runtime was emitted
twice (head *and* inline-runtime block, under identical conditions), which
re-evaluated the IIFE and discarded its decoded-Blob cache, re-decoding 12 MB
of base64; and lookup now accepts a fully resolved absolute URL with
percent-escapes decoded, since the failing URL was
`.../beating-heart%20(2)/media/media-210.glb` — a folder with a space in its
name is ordinary, not an edge case.

### Consequence for the stated goal
Bundles now open by double-clicking whatever their asset size. The
`start-server` scripts remain for camera-based features, which browsers block
for `file://` regardless, but they are no longer needed merely to see the
piece.

### Verification of the transport fix
`tests/aframe-model-registry.js` — 15 cases, covering decode fidelity,
single-decode caching, absolute-URL and percent-escape lookup, both directions
of the protocol gate, and pass-through for unregistered paths. Mutation-tested:
removing the transport install, dropping the protocol gate, and loosening the
suffix match to ignore the path separator each fail the suite. `run-tests.sh` —
16 suites, 0 failed.

### Not yet confirmed
**A browser has still not opened the regenerated bundle** — the browser tool
cannot open `file://` URLs. Everything above is proven by decode, by
simulation, and by mutation, not by observing a clean console. A copy is at
`~/Downloads/beating-heart-fixed/` for the owner to open.

## 2026-07-30 — Three field defects: generation timeout, cyan thumbnails, unusable exports

### Context
Three problems surfaced in real use after the release branch was cut. The
owner's first question was whether the branch caused them. **It did not**, and
that was established before anything was touched: the 120 s AI timeout dates
from `8c6da47` (2026-06-21), confirmed an ancestor of the branch base; the A-4
diff touches neither the timeout, `max_tokens`, the `thinking` param, nor the
request body; and a cURL timeout raises `GuzzleException`, caught *before* the
truncation retry is reachable, so A-4 structurally cannot fire on that path.

### 1. Generation timed out where refine succeeded
`generate()` and `themeGenerate()` passed **no** `timeoutOverride`, running at
the 120 s default, while `generateRegenerate()`, `refineAi()` and the theme
refine all carried 180 s. The parameter's own docblock records that refine got
180 s from "real timing data" — the two paths that build a complete piece from
nothing were never given the same allowance. A slow reasoning model
(Minimax M3) plus opencode's `max_tokens: 16384` plus a gateway that buffers
rather than streams exceeds 120 s; Mistral Vibe finishes inside it. That is the
whole reported asymmetry.

All five long-running call sites now share one named constant,
`AiProviderClient::CODE_GENERATION_TIMEOUT_SECONDS`, so the policy is visible
in one place instead of four loose literals. `aiProcessText()` and
`aiDescribeImage()` keep the default — short requests, never implicated.
`max_tokens`, `thinking` and the client default are unchanged.

### 2. Blank cyan thumbnails — the same root cause as the `c.easing` TypeError
Proven from stored data, not inferred:

- Piece 120 has **six** versions containing `easing: ease-in-out`, the CSS
  spelling. A-Frame delegates to anime.js, whose lookup returns `undefined`,
  so the tween throws `c.easing is not a function` during entity init.
- Its stored thumbnail is **100 % one colour, `#24caff`** — A-Frame's default
  sky. The scene drew its sky, the animation threw, nothing else appeared.
- Every Mistral version checked uses valid names.

Two independent defects compounded, both fixed:

- **Nothing validated `easing`.** Added `validate_aframe_animation_easings()`,
  wired into the A-Frame document preflight, plus a prompt rule naming the
  anime.js vocabulary. Run against the 20 most recent stored A-Frame versions
  it rejects exactly the 6 known-bad and accepts the other 14 — no false
  positives on real data. Closes I-13.
- **The capture's blank-frame guard was dark-only.** `flatLowInfo` already
  computed uniformity but then ANDed `nonDarkPixelRatio <= 0.01`, so a flat
  *bright* frame passed every check and was stored. Uniformity is the signal;
  brightness is not. Flagged frames now route into the existing
  `captureStableFrame` retry, and if still flat after five samples the capture
  **fails with a message** rather than silently storing a wrong thumbnail.

`three-runtime-consistency.php` pinned the dark-only clause as literal source
text — the test encoded the defect. Replaced with an `assert_not_contains` and
the reasoning, so it now pins the fix.

### 3. Downloaded exports were unloadable
Measured from the real export of piece 123: `index.html` was **17.77 MB**,
because a 12 MB GLB was inlined as a **16.2 MB base64 data URI**. The same
model also shipped as `media/media-210.glb` — **referenced zero times**. The
piece's own code is 649 B of HTML and 2.7 KB of JS, so the weight was one
asset, not element count.

The 64 MB export inline ceiling was deliberate and documented: `file://` blocks
fetching relative files, so exports inlined models "despite the size". Sound
reasoning, but unbounded — past a few MB the document is too large to parse, so
the piece failed either way, just more confusingly. The ceiling is now
`PIECE_MEDIA_INLINE_MAX_BYTES` (4 MB), matching the live-render path, and
inlined assets are no longer also written as files.

Deliberately size-only, not type-based: an export may still inline a **small**
GLB, which is what keeps a modest piece opening by double-click. The trade is
explicit — a piece with a large asset now needs the `start-server` scripts that
already ship in every export and that `README.txt` already documents.

Piece 123: `index.html` **17.77 → 1.60 MB**, ZIP 19.2 → 14.1 MB, extracted
50 → 34 MB, GLB present exactly once and referenced from
`<a-asset-item src="media/media-210.glb">`, small PNG/WebP/AVIF still inlined.

### Verification
- `scripts/run-tests.sh` — **15 suites, 0 failed**. `art-piece-generation`
  162 → **167**; `three-runtime-consistency` 148.
- Easing validator against 20 real stored versions: 6 rejected, 14 accepted,
  matching the known-bad set exactly.
- Capture guard against synthetic frames: flat cyan, white and black caught;
  varied artwork and a subtle gradient not. Mutation-tested — restoring the
  dark-only clause lets flat cyan through again.
- Export re-downloaded and measured end to end.
- Removing the preflight wiring fails a test.

### Not repaired
Piece 120's six stored versions still contain the invalid easing. Validation
prevents new ones; it does not rewrite existing rows. Regenerating or refining
that piece produces a valid version, and its thumbnail will then capture real
content rather than sky.

## 2026-07-29 — One verified live-database local launcher

### Decision (owner-approved)

Normal local development now begins with `php scripts/serve-local.php`, rather
than a direct `php -S` command. The launcher loads only the root `.env`,
refuses all process `DB_*` overrides, verifies DNS plus the application PDO
connection with read-only `SELECT 1` and `SELECT DATABASE()`, then starts the
same PHP server on `127.0.0.1:8080`.

This intentionally preserves the established live-database workflow: local
admin and visitor writes affect production data, and the launcher warns before
serving. Snapshot/baseline servers are acceptance-only, never a normal local
launch path. A failed preflight exits before serving with redacted DNS,
authentication, database-name, or connection guidance.

### Verification

- `tests/serve-local.php`: 5 passed, covering process-override rejection,
  hostname handling, redacted PDO diagnostics, and the server command.
- All remaining PHP suites and the Node suite passed; the long
  `art-piece-generation` suite exceeds this environment's execution window
  before its own summary, so it remains to be allowed to finish in a normal
  terminal.
- The current root `.env` Hostinger hostname does not resolve in this
  environment, so `php scripts/serve-local.php` correctly exits before opening
  a broken local server. Update the untracked `.env` only from Hostinger's
  current connection panel; do not substitute an IP or local DNS override.

## 2026-07-29 — Empty process environment values override `.env`

### Correction

`ah_load_env_file()` now treats process-variable presence, not a non-empty
value, as the override condition. This restores the documented contract that
process configuration wins over `.env`, including `DB_PASS=` for a passwordless
local MySQL user used by the isolated acceptance servers. No `.env`, database,
or Hostinger setting was changed.

### Verification

- `tests/env.php`: 2 passed, covering an intentional empty override and a
  missing value that correctly loads from `.env`.
- The exact acceptance environment retains an empty `DB_PASS` after loading
  `.env`; prior behavior incorrectly replaced it with the live password.

## OPEN ITEMS (carried forward from archived sessions)

Every item below is open either because a shipped fix lacks the user's
physical acceptance, or because the scenario was never tested. No in-body
"Verification" section elsewhere in this file (or the archive) closes any of
these; only the acceptance criterion stated here does.

1. **REVIEW REQUIRED — Piece 122 physical-hand acceptance is pending**
   The trace-first remediation is implemented: slow relative motion accumulates,
   router commands resolve the current hook, A-Frame traces mover/render-camera
   pose, Reset preserves its first valid pose, stream replacement retains video
   identity/leases, and the MediaPipe singleton has document lifetime. Automated
   behavioral/parity suites pass, but the issue must remain open until a physical
   hand visibly steers piece 122 in regular and immersive views and manual
   controls restore correctly after steering is disabled.
   *Acceptance:* the scripted pass at the bottom of this section, observed by
   the user on piece 122, regular then immersive.

2. **REVIEW REQUIRED — Mic-sequence steering failure (user's current lead)**
   The user reports steering fails after Sound → Mic → Camera → Steer; the mic
   — not the camera alone — appears to be the trigger. Candidate fixes are in
   the tree (muted-track revalidation + autoplay recovery in
   `acquireSharedCamera()`, WASM pre-warm via `preloadHandTracker()`,
   srcdoc-absolute MediaPipe URLs, module-scope landmarker singleton) but are
   UNACCEPTED.
   *Update 2026-07-28:* the mic dimension is now covered by automation for the
   first time — six cases in `tests/sonic-controller-behavior.js` drive the
   reported order and its inverse. **The bug did not reproduce.** The camera
   track stays live/unmuted across a mic toggle, hand frames keep flowing,
   steering still emits orbit commands with the mic live, and the mic capture
   still precedes the Tone load. All four guards were mutation-tested.
   That harness fakes media streams, so it **cannot** rule out a
   hardware-only fault — a real audio-session switch, a real track muting, a
   genuine permission interaction. The hypothesis is narrowed to that class,
   not eliminated. The item stays REVIEW REQUIRED.
   *Acceptance:* the automated matrix above stays green **and** the user
   performs a physical pass in the exact failing order, on pieces 122/109/107
   (regular + immersive) with a real mic + webcam, in a visible tab.

3. **Incidental-hand drift while steering is armed (residual)**
   Relative mapping eliminated static pinning, but moving false-positive
   detections (faces, resting hands near frame edges) still drift the camera
   while steering is armed. Flagged 07-18 as "revisit if disruptive"; never
   revisited.
   *Acceptance:* user judges drift non-disruptive during the physical pass, or
   a follow-up (e.g. stricter handedness/visibility gating) lands and passes
   the same matrix.

4. **Surfaces without physical acceptance: exports, collections, device tilt**
   Downloaded ZIP exports are covered only by code-parity suites; platform
   collections' room steering and the device-tilt fallback (mobile, iOS
   permission flow) have never been physically tested.
   *Acceptance:* one downloaded piece-122/109 export steers with a physical
   hand; one collection room walk works with the hand-control button; tilt
   steers on a real phone (or is explicitly descoped).

5. **WASM cold-start latency perception**
   Pre-warm on control-panel intent plus an accessible `role="status"`
   loading/ready message shipped 07-19; whether the loading state reads
   clearly enough during the 10–60s cold compile is unaccepted.
   *Acceptance:* user confirms the status message is visible and sufficient
   during a cold-cache activation.

**Scripted physical pass (5 minutes, closes items 1, 2, 5; spot-checks 3):**
on piece 122 regular view — Sound on → Mic on → Steer on → slow wrist sweep →
fast sweep → pinch-hold orbit → point-pinch travel → pinch zoom → Steer off →
mouse drag resumes at the steered pose → Reset view. Repeat on piece 122
immersive. Repeat once on piece 109 with Camera on before Steer (camera cells;
122 has no camera permission). Note any drift while armed (item 3). Then one
downloaded export + one collection room walk (item 4).

---

## ACCEPTANCE PASS — what to test, and where

### The layout (settled 2026-07-29)

| Port | Folder | Role |
|---|---|---|
| **8080** | `augment-humankind` | **Main / public deployment.** Has OAuth. Its `.git` and `.env` are not to be touched. |
| **8081** | `ah-testing` | **Testing deployment. Never public.** Own local `.env`, no OAuth credentials. |

Bring the testing deployment up to date first — it is a plain folder, not a
repo, and drifts the moment main changes:

```sh
scripts/sync-test-deployment.sh
```

It excludes `.env` and `.git`, never writes to main, and never overwrites the
destination's `.env`. **Do the manual testing on 8081**, launched from that
folder with `php scripts/serve-local.php 8081`.

**Admin sign-in on 8081 does not use OAuth.** `shared_oauth_redirect_uri()`
derives the callback from `$_SERVER['HTTP_HOST']` with no env override, so 8081
produces a redirect URI no provider will accept — and the testing `.env`
deliberately carries no OAuth credentials. Use the one-time token procedure
printed by the sync script. It requires `ADMIN_EMAILS` to be set in
`ah-testing/.env`; it is currently **empty**, so set it first or the login
silently fails.

### Start with the automated gate

```sh
scripts/run-tests.sh
```

14 suites green, exit 0, in **both** folders. If red, stop — the rest of the
pass is meaningless on a red suite.

### A. Highest priority — changed code with NO automated coverage

These are the real risks. Everything else has a suite behind it.

1. **Ordering, all four surfaces.** Art pieces, exhibits, collections, platform
   collections — move an item to first, middle, last, and back; reload each
   time. *Expect:* order sticks exactly as dropped. `tests/reorder.php` covers
   the logic against a fake database; nothing exercises the real tables or the
   admin UI.
   **Known broken, already diagnosed — see [I-11]:** the drag handle is
   hard-disabled below 1025 px (`main.js:9-11`), so at a narrow window it does
   nothing while still looking draggable. Test at a **wide** window until I-11
   ships, and do not read a narrow-window failure as a new regression.
   **Also do not reorder while a search or non-default sort is active** — that
   silently scrambles global order ([I-14]).
2. **Blog categories.** Category list, a category page, and the admin category
   screens. *Expect:* unchanged. `BlogCategory` had its probe method renamed and
   its `SHOW COLUMNS` call replaced; nothing tests this model.
3. **Comments.** Post one, delete one. *Expect:* unchanged. There is **no PHP
   test touching `Comment` at all**, and `Comment::toApiPayload()` is a
   documented API contract.
   **Reactions cannot be tested — they are not implemented** ([I-12]). There is
   no write path anywhere, so every "N reactions" is permanently `0`. Do not
   spend time on it.
4. **User profile save.** Save a profile with theme, palette, and several colour
   fields, from both `/user/*` and the admin user-profiles screen. *Expect:*
   every field persists. The column probing behind these was rewritten to a
   single batched query.

### B. Surfaces touched by the schema-probe batching

5. Upload an image and a video; set alt text and a poster. Confirm
   `/media/{id}` and `/image/{id}` still serve.
6. Open an art piece, save an edit, confirm version history is intact.
7. Load `/api/pages` — payload should be unchanged.

### C. AI pipeline

8. **Generate a piece with several deliberate problems at once** (e.g. code
   using `fetch` *and* `localStorage`). *Expect:* the repair prompt lists
   **every** violation as a bulleted "Also fix" list. This is the one place
   output *should* look different.
9. Generate a site theme with a deliberate fault; same collected behaviour, and
   a valid theme still applies.
10. Run AI Refine once. *Expect:* unchanged — the refine matcher was
    deliberately **not** changed, because collecting failures there would flip
    verdicts.
11. **Generate an A-Frame piece.** No suite covers this path, and it is where
    the `easing` runtime failure appeared ([I-13]). Two known, already-diagnosed
    failure modes that are **not** regressions: a `cURL error 28` 120 s timeout
    is the provider not answering, and `TypeError: c.easing is not a function`
    is an unvalidated easing value.
12. If a reply is ever cut off mid-generation, *expect* a quiet success on the
    retry rather than a truncation error.

### D. Rate limiting and cron

13. Submit the contact form 6 times within an hour. *Expect:* the 6th refused
    with a retry hint, the 5th not.
14. Confirm the scheduled `publish-posts` job still succeeds — it now also
    prunes expired rate-limit buckets, reporting
    `rate_limit_buckets_pruned` in its audit entry.

### E. Search

15. A multi-word query, a quoted phrase, and a 3-character token. *Expect:*
    identical results to before. Parsing is now memoized per request.

### F. Ordering data integrity

After any reordering, on the testing database:

```sh
mysql --protocol=tcp -h 127.0.0.1 -u root ah_base -e "SELECT 'art_pieces' t, COUNT(*) rows_, COUNT(DISTINCT sort_order) distinct_, MIN(sort_order) lo, MAX(sort_order) hi FROM art_pieces WHERE deleted_at IS NULL UNION ALL SELECT 'exhibits', COUNT(*), COUNT(DISTINCT sort_order), MIN(sort_order), MAX(sort_order) FROM exhibits WHERE deleted_at IS NULL UNION ALL SELECT 'collections', COUNT(*), COUNT(DISTINCT sort_order), MIN(sort_order), MAX(sort_order) FROM collections WHERE deleted_at IS NULL;"
```

Each row must satisfy `rows_ = distinct_`, `lo = 0`, `hi = rows_ - 1` — the
contiguity invariant. Note the testing `.env` still names the database
`ah_base`; substitute whatever it actually says.

### G. Once A-7, A-10 and A-8 land — not yet applicable

16. **A-7 syndication:** publish to two or more connected platforms; all
    deliver, and one deliberately broken connection still leaves the others
    delivered and recorded.
17. **A-10 render budget:** walk a large immersive room on a normal and a weak
    machine. No thrashing at the live/still boundary, no context-loss
    placeholders, sound handing over cleanly. **Visible tab only.** Confirm the
    overlay column count did not change — it shares the budget function.
18. **A-8 archives:** download a collection before and after and compare the
    **extracted entries**, not the ZIP bytes (those embed mtimes). Identical
    contents, working `Content-Length`, and a collection with a broken media
    reference still downloads.

### H. Then the physical steering pass

Run the scripted pass in OPEN ITEMS **last**. A-5 and A-11 were deliberately
held back so this pass measures the *current* steering code, which is what makes
its result diagnostic for OPEN ITEM 2.

---

## 2026-07-29 — Move buttons placed in the card corner; every reorder table covered

### Context
The owner reviewed the shipped ordering bundle in the **narrow card layout** and
found the placement wrong: the up arrow floated mid-card and the down arrow was
pushed to the far right. They also confirmed the buttons should be extended to
every remaining reorder table.

### Why it rendered spread out
`.admin-table td` in the card media query is
`display: flex; justify-content: space-between`, and `data-label` renders as a
`::before` pseudo-element. The move cell therefore held **three** flex items —
the label plus each button — and space-between flung them to opposite ends.

### Decisions
- **The move buttons take the corner the drag handle occupies.**
  `.admin-table td.drag-handle` was already
  `position: absolute; top: 0.5rem; right: 0.75rem`, so top-right is this
  codebase's established slot for a row's reorder affordance. The card
  breakpoint (`max-width: 1024px`) is **the same threshold** as the drag gate in
  `main.js`, so in the card layout drag is always unavailable and the handle
  always hidden — the corner is reliably free.
- **The `data-label` is suppressed in the card layout only.** That is what
  leaves two adjacent buttons instead of three spread items. The `aria-label`s
  carry the accessible name, so nothing is lost by dropping the visual one.
- **`data-reorder-narrow` was retired.** It existed only so the admin-nav-order
  table — then the only one with buttons — could still drag when narrow. With
  buttons on every table, narrow drag is redundant everywhere, and keeping it
  would have put an absolutely-positioned handle underneath the absolutely
  positioned button cell. The option remains in `main.js` with a comment
  recording that collision.
- **Navigation's buttons are gated on `$navigationReady`.** Those tbodies only
  carry `data-reorder-url` when that flag is true, and `main.js` binds only
  inside a tbody that has it — so buttons rendered in legacy mode would be
  permanently inert, which is precisely the "looks usable, does nothing" failure
  this whole bundle set out to remove.
- **`pages` and `categories` get no `data-reorder-enabled`.** Neither view has a
  search or sort, so their lists are always complete and in stored order.
  Emitting the attribute would imply a filter that does not exist.
- All nine reorder tables now render the shared partial, so the markup cannot
  drift into the one-screen-has-buttons state that caused this.

### A defect the first check missed
Geometry confirmed the buttons were adjacent in the corner, but absolute
positioning **reserves no space**, so they sat on top of the card's first field
and occluded its value — visible in the screenshot as `121` disappearing behind
the down arrow. Fixed with
`.admin-table tr:has(td.reorder-move-actions) { padding-top: 3rem; }`, which
reserves the strip on **only** the rows that carry the buttons. `:has()` was
chosen over a JS-applied class because the buttons are server-rendered, so a
pure-CSS fix does not depend on JS loading; `styles.css` already uses `:has()`,
so it is within the project's support baseline.

**Lesson worth keeping:** the geometry assertions all passed while the layout
was still visibly broken. Measuring the buttons' own position said nothing about
what they covered. The overlap only surfaced once the check asked whether any
in-flow cell *intersected* the button strip.

### Verification
- `scripts/run-tests.sh` — **15 suites, 0 failed**. `tests/main-js-reorder.js`
  passed **untouched**, which is the signal that this change stayed in markup
  and CSS and did not disturb the JS contract.
- `php -l` clean on all nine changed views plus the partial.
- Measured against the **real** `admin.css` in the browser at 820px, using the
  faithful pieces-card markup: cell `position: absolute`, label suppressed, up
  before down, 6px gap, **11px from the card top**, **15px from the right**,
  `occludedCells: []`, and content starting 15px below the buttons.
- At 1400px: the media query is off, the cell is a normal `static` table cell
  with no reserved padding, buttons still adjacent on one line, and the drag
  handle returns when `reorder-drag-unavailable` is absent.
- Sweep confirmed all ten reorder tables carry buttons and
  `data-reorder-narrow` no longer appears in any view.

### Authenticated pass — completed by the owner 2026-07-30
All **nine** reorder tables were exercised on the testing deployment against
real data, and **six separately drifted tables were repaired** in the process:
`platform_collections` (1-4 -> 0-3), `pages` (4 distinct over 0-20 -> 5 distinct
0-4), `categories` (all six at 0 -> 0-5), navigation visible
(0,1,2,3,6,8,9 -> 0-6), navigation hidden (0,2,2 with a duplicate -> 0-2), and
`page_sections` page 4 (1-3 -> 0-2). `art_pieces`, `exhibits` and `collections`
were already contiguous and their writes were confirmed via `updated_at`.
Nothing was corrupted.

That covers three distinct renumbering implementations — `Model::reorder()`, the
per-visibility-group `NavigationItem::reorder()`, and the page-scoped
`PageSection::reorder()` — so the buttons, the shared partial, the JS handler and
the existing routes are all confirmed against real data.

**Verification method worth reusing.** The contiguity query alone was not
sufficient: `COUNT`/`DISTINCT`/`MIN`/`MAX` over `sort_order` are
*permutation-invariant*, so a table that was already clean looks identical
whether it was reordered or never touched. Only the drifted tables carried
signal. For the clean ones, `updated_at` was the evidence — a full-group
renumber bumps every row in the group, which distinguishes a real reorder from
an unrelated single-row write. That distinction caught a false positive:
`navigation_items` had a recent write that turned out to be two page-backed rows
mirroring the `pages` reorder, not a navigation reorder at all.

**A wrong expectation was issued and corrected.** `navigation_items` was
initially predicted to end contiguous across all ten rows; it renumbers
*per visibility group*, so duplicate `sort_order` values across the two lists are
correct. The model should have been read before stating the target.

**The entire pass was performed below 1024px.** That is the card layout, where
`main.js` withdraws drag and hides the handle — so all nine tables were
reordered **using the up/down buttons only**, which is precisely the capability
the owner asked for and the case that was previously broken. It also means the
corner placement was exercised on every table, not just the one screenshot.

**Wide/desktop path passed (owner, 2026-07-30).** Above 1024px the drag handle
returns and dragging reorders and persists across a refresh. Both input paths
are therefore confirmed against real data: buttons in the card layout, drag in
the table layout.

**The three uncovered surfaces passed (owner, 2026-07-30):** blog categories
list/view/create/edit/delete, comment post and delete, and profile saves with
theme, palette and colour fields from both `/user/*` and admin user-profiles.
These were the highest-risk items in the pass — they exercise the schema-probe
batching and the `BlogCategory` probe rename from earlier sessions, none of
which has automated coverage.

### The acceptance pass is complete for the current tree
Everything in the uncommitted working tree has now been verified: 15 automated
suites, all nine reorder tables in both layouts and via both input methods, the
filtered-refusal guard, and the three uncovered surfaces. No regression was
found, and six drifted ordering tables were repaired as a side effect.

### Explicitly NOT covered by this pass
- **Steering** (OPEN ITEMS 1-5) still needs the scripted physical pass with a
  real webcam and microphone in a visible tab. A-5 and A-11 were held back
  precisely so that pass measures the current steering code.
- **A-7, A-10 and A-8** are not written yet, so the Tier 2 refactor program is
  unfinished.
- **Reactions remain unimplemented** (I-12) and **A-Frame `easing` is still
  unvalidated** (I-13); both are recorded, neither is a regression.
- Every §2 Improvement remains blocked by the standing constraint.

**Filtered-refusal check passed (owner, 2026-07-30).** On `/admin/pieces` with a
filter active, the explanation rendered, the buttons were disabled, and
`art_pieces` remained `107 rows / 107 distinct / 0-106` afterwards — no write
reached the database. This is the guard against the corruption path where a
filtered subset would be renumbered over the rows it never saw.

## 2026-07-29 — Admin reordering: five defects fixed, and JS made the authority

### Context
The owner reported reorder controls that "do not work" and asked for explicit
up/down buttons. Investigation found **five compounding defects** in one
subsystem, so the bundle fixes all five rather than adding buttons on top of a
broken foundation.

### Decisions
- **Correctness moved out of CSS and into JavaScript.** The old gate was
  `.drag-handles-hidden`, which set `visibility: hidden` on the handle cell —
  while `main.js` set `draggable="true"` on **every row** and never read that
  class. Rows stayed fully draggable behind an invisible handle, so a filtered
  list could be dragged into a global renumber. `main.js` now decides whether a
  row may move; CSS only stops the handle *advertising* a drag that would not
  work. This is the load-bearing decision: a stylesheet must never be the only
  thing preventing data corruption.
- **Absence of `data-reorder-enabled` means enabled.** There are **ten** reorder
  tables across eight view files. An opt-in attribute would have silently
  broken the six the owner never reported, so only the exact string `"false"`
  disables, and only the four changed screens ever emit it. Pinned by a test.
- **The width gate was deliberately kept for drag, not removed.** Below 1025 px
  these tables collapse to a card layout where dragging rows is a genuinely
  poor interaction, and HTML5 drag never fires on touch at all. So drag stays a
  wide-viewport enhancement, and the **up/down buttons became the primary
  control** — available at every width and on touch. That is what actually
  fixes the owner's complaint; removing the gate would not have.
- **Each view computes its own enabled condition.** They differ: `pieces` also
  has an engine filter, so its condition is
  `$q === '' && $engine === '' && $isDefaultSort` while the other three omit the
  engine term. Using one shared condition would have reintroduced the bug on
  `pieces`.
- **The handle markup was extracted to a partial**
  (`public/app/views/admin/_reorder-move-cell.php`). It was duplicated across
  nine views, which is exactly how one screen ended up with up/down buttons and
  eight did not.
- **A visible reason replaced silent unavailability.** Where reordering is
  withdrawn, the screen now says why and links to reset the view. The original
  report was partly a communication failure: a control that looks usable and
  does nothing reads as broken software.

### Verification
- `scripts/run-tests.sh` — **15 suites, 0 failed**. New `tests/main-js-reorder.js`
  contributes **17 assertions**; `main.js` previously had **zero** coverage,
  which is how five defects accumulated in it.
- **Mutation-tested all three new guards.** Forcing `reorderingEnabled()` true
  fails 2; ignoring `previousElementSibling` fails 1; dropping the
  `response.ok` check fails 1.
- **One mutation initially did not bite, and the test was wrong.** Removing the
  `response.ok` check left all assertions passing, because the error fixture
  made `json()` reject — so the `.catch()` masked the missing check. Fixed by
  making the 500 fixture return a **resolvable** body, which is the real case
  only `response.ok` can catch, and adding a separate fixture for the
  redirect-to-HTML case. The guard is now genuinely covered.
- `php -l` clean on all six changed PHP files, and every variable referenced in
  the four views (`$q`, `$engine`, `$isDefaultSort`, `$collectionIndexPath`) was
  confirmed defined above its use.
- On the running **testing deployment (8081)**, fetched the live assets and
  confirmed it serves `reorderingEnabled`, the `response.ok` check, the failure
  message, `applyDragAvailability`, and the new CSS rule — proving the sync
  path delivers code changes end to end.

### Not verified — needs the owner
The **authenticated** browser pass. Admin screens need a session, and the
documented path is for the owner to mint the one-time token. What remains
unconfirmed: that the buttons render and move rows against real data on all four
screens, that the six untouched reorder tables still work, and that the
contiguity invariant holds afterwards.

### Known gap, recorded not fixed
Five reorder tables (pages, page sections, categories, and navigation's visible
and hidden lists) still have drag only. Their narrow-screen **capability is
unchanged** — drag never worked there either — but the handle now correctly
hides rather than misleading, so those screens visibly offer no reorder path
when narrow. Recorded in BACKLOG.md §5; the partial and the generic handler
already exist, so each is a two-line view edit.

### Algorithm impact
`algorithms/ContentManagement.md` §7.2 updated: reordering is only meaningful
over a complete stored-order list, the enforcement now lives in JavaScript, and
the filtered-reorder corruption is recorded as a closed failure mode.

## 2026-07-29 — Three test findings investigated; testing deployment made a clean copy

### Context
The owner's acceptance pass on the testing server surfaced three issues: an
A-Frame generation failure, non-functional ordering controls, and reactions that
do not work. They asked for these to be recorded and planned, and for the
testing deployment to become a straight copy of main so the two stop diverging.

### Finding: none of the three is a regression from the refactor program
Established with evidence, and this is the load-bearing conclusion — the
refactor work is not implicated and nothing needs rolling back.

- **A-Frame, two unrelated problems.** `cURL error 28: timed out after 120002ms
  with 0 bytes` is the provider not answering inside the client's 120 s ceiling
  (`AiProviderClient.php:37`). A cURL timeout raises `GuzzleException`, caught
  at `:267`; the A-4 truncation retry at `:237` is only reachable on a 2xx, so
  **the new retry neither caused nor worsened it**. Separately,
  `TypeError: c.easing is not a function` is thrown inside anime.js's tween
  step: line 575 tells the model to use `animation` attributes but nothing
  constrains `easing`, and no preflight validates it. Pre-existing gap.
- **Ordering.** `main.js:9-11` hard-disables drag below 1025 px
  (`canDragRows()` returns `allowNarrowDrag || window.innerWidth > 1024`), while
  the handle still renders and is styled to look draggable. Only
  `navigation.php:293` opts out via `data-reorder-narrow`, and it is also the
  only screen that already has up/down buttons — so this was hit once before and
  patched in one place. **The server side is sound**; routes, controllers and
  models all work and the JS posts the correct encoding. Also found: HTML5 drag
  never fires on touch, and `saveOrder()` has no `.catch()`, so an expired
  session produces silence indistinguishable from a dead button.
- **Reactions were never implemented.** No route, controller, model method,
  form, or JS creates one. `Reaction.php` has only `recent()`,
  `countExisting()`, `delete()`, `tableExists()`; the sole route is
  `POST /admin/reactions/{id}/delete`. The table cannot hold rows, so every
  rendered count is permanently `0` and an admin can only delete what nothing
  creates. Not feature-flagged — no reactions key exists.

**Also found, unreported and worse than the above:** reordering while a search
is active **silently scrambles global order**. The controller lists by `created`
when a query is present, but the view derives `$isDefaultSort` from `$sort`
alone, so handles stay visible; the posted subset is then renumbered `0..n-1`,
colliding with excluded rows. Recorded as I-14.

### Decisions
- **The testing deployment is a copy, not a divergent baseline.**
  `../ah-testing` was still at commit `349abc6` — the code from *before* this
  program's changes — with **44 files differing** and all six untracked files
  absent. Whatever was being tested on 8081 was not the current code. That is
  why a `git worktree` or `git archive` cannot be the mechanism, and why file
  copying is correct.
- **`scripts/sync-test-deployment.sh` excludes `.env` by design, not by
  tidiness.** `.env` is gitignored but `cp -R` copies it anyway, which would
  carry the **live Hostinger credentials** into the copy and make it run against
  production while appearing local. The script also refuses to run when the
  destination's `.env` has a non-local `DB_HOST`, refuses a destination inside
  the source, never overwrites the destination's `.env`, and only ever reads the
  main folder — main's `.git` and `.env` are never touched, per the owner's
  explicit instruction.
- **OAuth apps were not modified, and will not be.**
  `shared_oauth_redirect_uri()` (`oauth.php:92-98`) derives the callback purely
  from `$_SERVER['HTTP_HOST']` with **no** env override — `PUBLIC_SITE_URL` is
  read only by `seo.php` and the AI client, and `canonical_public_url` is never
  consulted. So 8081 cannot do OAuth. The testing `.env` carrying zero OAuth
  credentials is what structurally guarantees that deployment is not publicly
  sign-in capable.
- **The owner's token-login procedure was verified against the code and is
  correct.** `verification_tokens` exists, `/auth/email/verify` routes via
  `router.php:211` → `SharedAuthController` → `AuthController::magicLinkVerify`,
  and the stored value is a **plain `hash('sha256', $token)`** with no HMAC or
  pepper (`magic-link.php:40`, consumed `:79`), so `printf '%s' | shasum -a 256`
  matches. SMTP is not required — the mail check guards only the request form.
  Four silent-failure caveats documented: 64-lowercase-hex token, no trailing
  newline in the hash, future `expires`, and `ADMIN_EMAILS` set — **which is
  currently empty in `ah-testing/.env`.**
- **`serve-local.php` gained an optional port argument only.** Its DB-override
  refusal and its "connected database must match `DB_NAME`" assertion are
  unchanged and still apply in both folders; the 8080 default is now correct
  because 8080 is the main/public deployment.

### Verification
- `scripts/run-tests.sh` — **14 suites, 0 failed** in **both** folders. (The
  count is 14, not 12: `env` and `serve-local` were already registered.)
- `tests/serve-local.php` extended from 5 to 10 assertions, covering the port
  argument, the rejection of unusable ports — the failure mode worth preventing
  is silently serving 8080 and hitting the *public* deployment — and local-host
  detection.
- Sync verified end to end: the 44 differing files went to **0**;
  `ah-testing/.env` byte-identical before and after; main's `git status`
  byte-identical before and after; zero deletions queued; re-running queues
  nothing; and all four guards fire (self-sync, destination-inside-source,
  remote `DB_HOST`, and a local destination accepted).

### Algorithm impact
Not applicable — no catalogued algorithm changed. A scope note was added to
`algorithms/CommentsReactions.md` §6 recording that every algorithm there is a
comment algorithm and that no reaction write algorithm exists, so the section
title describes the intended surface rather than the built one.

### Open for the owner
- Delete `../ah-testing/.git` — safe, it is only a 74-byte worktree pointer.
- Optionally `git worktree prune` in main to clear the stale `prunable` entry;
  skipped here because it writes to main's `.git`.
- `ah-testing/.env` still names the database `ah_base`, the old *baseline* name.
  Rename to `ah_test` or accept the mismatch — the docs say to substitute what
  the file actually contains.
- Set `ADMIN_EMAILS` in `ah-testing/.env` before attempting admin sign-in.

## 2026-07-28 — Standing constraint NOT lifted; §2 stays blocked

### Decision (owner)
The standing refactor-only constraint remains in force for **all** of
I-1 … I-10. None is authorized. The reasoning the owner accepted: the tree
holds several sessions of untested work, and schema changes are the one
category `git checkout` does not undo — once a migration runs against the live
database, reverting the code does not revert the column. Testing new behaviour
on top of a schema that no longer matches the last known-good state is the
wrong order.

**What happens next:** finish the remaining pure refactors (A-7, A-10, A-8),
then the owner runs one acceptance pass. §2 is revisited only after that.

### Note on scope
The owner observed, correctly, that the "non-invasive" rule was stated for
*Algorithmic* Planning only and was never extended to *Improvements* Planning
— that is precisely why those items were parked in §2 rather than being
narrowed. Lifting is per-item and mechanical: name the item, record
`LIFTED for I-n` in CONSTRAINTS.md with the boundary it may cross, flip its
status from `Blocked` to `Approved`. Rule 7, the dual-ship rule, and
tests-first continue to apply regardless.

Risk classes recorded for whenever that conversation resumes:
- **Reversible and self-contained:** I-1, I-5, I-6, I-9.
- **Large but staged:** I-2, I-7, I-8, I-10 — migration windows where both
  paths must work. I-2 is the largest: `/media/{id}` and `/image/{id}` are
  public URLs that must not break mid-cutover.
- **Genuinely dangerous:** I-3, where a mistake is unrecoverable rather than
  merely wrong — every stored secret must stay readable at every step, and
  nothing currently detects a key mismatch. I-4 is safer but touches live
  provider configuration, so a mistake breaks sign-in for everyone.

## 2026-07-28 — BACKLOG.md holds pending work only

### Decision (owner-stated)
A backlog item is **always cleared once it is no longer pending**. Completed
work is deleted from `BACKLOG.md` — not marked `Done`, not struck through, not
left as a historical row. A register that accumulates finished rows stops being
a register.

The permanent record of what shipped and why is `DECISIONS.md`; the behaviour
it produced is `algorithms/`. `BACKLOG.md` answers exactly one question: what
is still outstanding.

### Applied
Removed every completed row and its Planning entry — the A-1/A-12/A-13 cluster,
A-2, A-3, A-4, A-9, D-2, DT-1, DT-3, DT-4 — and rewrote the file's own status
vocabulary to drop `Done` entirely. Partly-completed items were deleted and
re-recorded at their true remaining scope rather than annotated: A-6 is now
concurrency-only (its caching half became [I-8]), DT-2 is now the profiling
question alone. §4 Memory is empty and says so. 1008 → 661 lines, with no
dangling anchors.

### Note
This supersedes the `Done (→ date)` status that BACKLOG.md previously
documented for itself. Three §2 entries added this session ([I-8], [I-9],
[I-10]) are *blocked*, which is a pending status, so they stay.

## 2026-07-28 — Backlog program part 1: A-3, A-4, A-2, and three tooling items

### Context
The owner asked to clear the remaining backlog before one consolidated test
pass. Mapping the eight candidate refactors against the code first changed the
picture materially — **three were not what the backlog claimed** — so the
program was rescoped before any code was written.

### Findings that overrode the backlog
- **"Aggregate reaction counts in SQL" was already done.**
  [`BlogPost.php:505-518`](public/app/models/BlogPost.php:505) already uses
  `GROUP BY`; the PHP after it is a re-key, not a count. Verified no other
  counting path exists. Folding it into the main post query would have *lost*
  the per-source `try/catch` that degrades `reaction_count` to 0 while the
  page still renders. **Closed as already satisfied — no refactor invented.**
- **Narrowing the ordering rewrite is not a refactor.** `updated_at` is
  `ON UPDATE CURRENT_TIMESTAMP(3)`, so every reorder bumps every active row
  today; writing only the changed slice changes which rows are bumped. Moved
  to §2 as [I-9]. The transaction half was done.
- **A-6 needs a schema change.** `feed_sources` has no validator column, so
  ETag/Last-Modified has nowhere to live. Auto-deferred to §2 as [I-8] per the
  standing policy. The concurrency half needs no schema and was noted as
  separable.
- **A-9's premise is false.** Exports resolve media blobs at build time, so a
  version's bytes change when an asset is replaced with no version-id change;
  vendored runtimes are unversioned inputs too. And **no cache layer exists
  anywhere in this codebase**. Deferred to §2 as [I-10] with a corrected
  scope (cache the validated manifest, not the ZIP).

### Decisions
- **A-3 was deliberately narrowed to verdict-neutral sites.** Collecting all
  failures is only safe where the checks are independent pure predicates —
  the banned-pattern table and the theme preflight. It was **not** applied to
  `art_piece_apply_refine_patches()` (each patch mutates the code the next is
  matched against, so collecting would flip verdicts both ways),
  `validate_aframe_media_references()` (early loops build the allow-lists the
  later loops consume), or the empty-JS branch of
  `art_piece_preflight_document()`. Failures render as a list, not a run-on
  sentence, because the messages carry their own punctuation and code samples.
- **A-4's retry is structurally bounded.** The non-2xx branch returns before
  the finish reason is read, so a transport error can never retry — a
  property of the control flow, not a rule to maintain. `retriedTruncation`
  is returned so callers can audit it. Also normalised `finishReason`, which
  the non-2xx branch omitted despite the docblock promising it.
- **The ordering transaction joins rather than nests.** PDO fatals on nested
  `beginTransaction()`, so the helper only manages a transaction it owns.

### Verification
- `scripts/run-tests.sh` — **12 suites passed, 0 failed, 0 skipped**, exit 0.
  `ai-provider-client` 11 → **17**; new `reorder` suite **9**.
- **Nine mutation checks, all confirmed to bite.** A-4: retrying twice → 2
  failures; retrying regardless of truncation → 1. A-2: no transaction → 2;
  no rollback → 1; nested transaction → 1; same-position no-op → 1. A-3 was
  verified by direct comparison instead, single-fault messages being
  byte-identical to the originals while a four-fault input lists all four.
- **New `tests/reorder.php` closes a real gap** — `reorder_shift_position()`
  is the ordering path behind four tables and had **no** coverage;
  `tests/art-piece-ordering.php` is a source-text test that never calls it.

### Algorithm impact
`AiProviderClient.md` §11.4 (retry added to the pseudocode; improvement bullet
replaced with the raise-the-budget follow-up), `ContentManagement.md` §7.2
(failure point now contained; narrowing reclassified as not-a-refactor),
`ArtPieces.md` §3.1 and §3.2 (collection semantics; the refine-matcher bullet
now records *why* it is hard), `SiteThemeGeneration.md` §10 (retired).

### To check during the owner's test pass
1. Generate a piece with several banned patterns at once — the repair prompt
   should list every violation, not just the first.
2. Reorder art pieces, exhibits, collections and platform collections; confirm
   ordering is contiguous and nothing else shifted.
3. If an AI reply is ever cut off, confirm it silently succeeds on the retry
   rather than surfacing a truncation error.

## 2026-07-28 — D-2 mic matrix, DT-4 hidden-tab refusal, and a test runner

### Context
Assessment of "most pressing" put the Tier 1 refactor queue behind OPEN ITEM 2,
the only open item describing a **failure** rather than an optimization. Three
findings drove the session: the harness needed to cover it already existed
(`tests/sonic-controller-behavior.js`), **nothing ran it** — no script,
workflow, or doc referenced it — and it structurally could not express the mic
dimension, because its fake `getUserMedia()` ignored its constraints and
returned a video-only stream with no `getAudioTracks()`.

### Decisions
- **Test-only scope, deliberately.** No production file was modified. This was
  chosen over continuing A-2..A-5 precisely because A-5 changes hand-inference
  cadence — the subsystem OPEN ITEMS 2 and 3 already implicate. Refactoring
  hand tracking while a steering defect is unreproduced is the riskiest
  available move; covering it first is the cheapest.
- **`requestAnimationFrame` now queues instead of dropping.** The fake
  previously returned an id and never invoked the callback, so the hand frame
  loop could not run at all. It now queues, and `pumpFrames()` drives it
  explicitly — tests that never pump behave exactly as before, so all eight
  pre-existing cases pass unmodified.
- **DT-4 was implemented test-side.** The controller has no `visibilitychange`
  handling and none was added. `requireVisibleTab()` makes frame-dependent
  cases refuse to report, counted as a third outcome (`⊘ SKIPPED`) distinct
  from pass and fail, so a hidden-tab run can neither look green nor look
  broken.
- **CI gating was left undone on purpose.** `scripts/run-tests.sh` exists and
  exits non-zero, but `.github/workflows/` still runs deploys and cron only.
  Wiring a test gate changes what can ship and needs its own sign-off.

### Result against OPEN ITEM 2 — the bug did NOT reproduce
Six matrix cases cover Sound → Mic → Camera → Steer and its inverse. Under the
faked-stream harness: the camera track stays `live` and unmuted across a mic
toggle, hand frames keep flowing after the mic is enabled, steering still emits
orbit commands with the mic live, disabling the mic leaves both intact, and the
mic's `getUserMedia({audio:true})` still precedes `Tone.start()` — the WebKit
transient-activation invariant.

**This narrows the hypothesis; it does not close the item.** A fake-stream
harness cannot reproduce a fault that requires real hardware — an actual audio
session switch, a real track muting, or a genuine permission interaction. If
the failure is real, it now lives in that class specifically. OPEN ITEM 2
remains open pending the owner's physical pass ([D-1]).

### Verification
- `scripts/run-tests.sh` — **11 suites passed, 0 failed, 0 skipped**, exit 0.
  The runner's own failure detection was proven by injecting a failing
  assertion into `tests/search.php`: it reported `✗ search FAILED` and exited
  **1**.
- `node tests/sonic-controller-behavior.js` — 14 passed (8 pre-existing
  unmodified + 6 new), 0 failed, 0 skipped.
- **Four mutation checks, all confirmed to bite:**
  1. Camera track ends when the mic is captured → 2 failures.
  2. Mic capture moved after the Tone load → the ordering assertion fails.
  3. A live mic starves the hand-frame subscriber → 3 failures, exactly the
     frame-flow and steering cases.
  4. Document hidden → 9 passed, 0 failed, **5 skipped** rather than passing.
- `git diff --stat public/` confirms `sonic-controller.js` is untouched; the
  only `public/` entries are prior sessions' uncommitted work.

### Algorithm impact
Not applicable — coverage only, no behaviour changed. The non-reproduction is
recorded here rather than in `algorithms/MovementSonification.md`, since no
documented behaviour, complexity, invariant, or failure mode changed.

## 2026-07-28 — A-1 complete: A-12 round trip, A-13 probe batching

### Context
Second half of A-1. A-12 (read the rate-limit count back from the upsert) was
deferred last session until the limiter had test coverage; it now does. A-13
covered the column-probe callers that the batched `ah_existing_columns()` had
not yet reached.

### Decisions
- **A-13 was done by warming the cache, not by rewriting call sites.** A single
  `ah_existing_columns()` call at each subsystem entry point leaves every
  `ah_column_exists()` call untouched; they then read the shared cache for
  free. This was chosen over the conversion the backlog assumed because it has
  two properties the conversion lacks: the literal-source assertions at
  `tests/three-runtime-consistency.php:911,913` need **no** modification —
  verified, the guard test's only diff this session is last session's
  `ini_set` — and no currently-lazy probe becomes eager in a way that could
  alter an answer. Recommended as the default technique for this shape of
  refactor.
- **No warm-up at bootstrap, despite the backlog item saying "at bootstrap".**
  `bootstrap_state.php` is required on every request from `index.php:108`,
  including public pages that issue zero column probes. Warming there would
  add queries to the common case to save them in the uncommon one. Recorded as
  a deliberate deviation rather than silently narrowed.
- **The `SHOW COLUMNS` bypasses were folded into `ah_column_exists()`.**
  `Category::hasCategoryScope()` and `BlogCategory::tableReady()` both probed
  `categories.category_scope` with their own `static` memo. The answer is
  provably identical — a missing table makes `SHOW COLUMNS` throw 42S02 which
  was caught as `false`, while `INFORMATION_SCHEMA` returns an empty set, also
  `false`. Two intended side effects: the two independent memos collapse into
  one shared answer, and the swallowed 42S02 is no longer thrown at all, which
  removes log noise on a database without the table. `LIKE` wildcard semantics
  are lost, which is strictly stricter and cannot produce a false positive.
- **`BlogCategory::tableReady()` was deliberately not renamed.** It probes a
  column, not a table, and callers read it as a table guard. Fixing the name is
  a readability change; keeping it out kept this refactor behaviour-only.
  Recorded in BACKLOG.md §5.
- **A-12's insert branch is distinguished by affected-row count.** With
  `request_count = LAST_INSERT_ID(request_count + 1)`, MySQL's insert id holds
  the count on the update branch but the new row's auto-increment id on the
  insert branch. `rowCount() === 1` identifies the insert, where the count is 1
  by construction. Reading `lastInsertId()` unconditionally is the obvious bug
  here and is now covered by a test.

### Verification
- `tests/rate-limit.php` — **14 passed, 0 failed**, with every pre-existing
  assertion unmodified. The fake PDO was taught MySQL's real `lastInsertId`
  and `rowCount` semantics (insert → row id 5000+, update → the count) so the
  branch logic is genuinely exercised rather than rubber-stamped.
- Two mutation checks confirmed the new tests bite: dropping the branch check
  makes a first request count **5001** and be denied (5 failures); reinstating
  the follow-up `SELECT` fails the round-trip assertion.
- `three-runtime-consistency` **148/0 with all seven pinned assertions
  untouched** — the headline check that the warm-up technique worked.
- All ten suites green: `art-piece-generation` 162/0, `search` 20/0,
  `feature-flags` 20/0, `media-kind` 8/0, `art-piece-ordering`,
  `ai-provider-client`, `system-page-identity`, `system-page-navigation`.
  `php -l` clean on all eight edited files.
- Against the **live** database: batched probes returned results identical to
  independently computed per-column loops for all four tables, with query
  counts `users` 16→1, `media_files` 5→1, `art_piece_versions` 4→1,
  `categories` 1→1, and follow-up per-column probes costing 0.
- **The live rate-limiter check that was blocked last session ran this time**
  and passed: calls 1–5 allowed, 6–7 denied, counts 1..7 exactly, confirming
  `LAST_INSERT_ID` behaves as assumed on real MySQL. Test rows were removed
  afterwards and the table verified back to its original 2 rows. This closes
  the gap recorded in the previous entry.

### Algorithm impact
`algorithms/SecurityInfrastructure.md` §9.2 — Logic and Efficiency now describe
one statement that both records and answers; the `LAST_INSERT_ID` improvement
bullet is retired. `algorithms/PlatformUtilities.md` §14.4 — records the
warm-then-check pattern and that the `SHOW COLUMNS` bypasses are gone.

### Backlog outcome
A-1 is **complete**. A-12 and A-13 done; the live-verification item closed; one
new item recorded (rename `BlogCategory::tableReady()`).

## 2026-07-28 — A-1 partial: stop repeating work within a request

### Context
Next Tier 1 algorithmic item after DT-1/DT-2. Exploration showed A-1's four
sub-items are not uniformly safe, so the owner scoped the session to steps 1,
3 and 4 (minimal), deferring step 2.

### Decisions
- **A new public cron endpoint was considered and deliberately not created.**
  A-1 step 3 as written would have added `POST /api/cron/prune-rate-limits`.
  That is a permanent public URL — a public-API change, which the Algorithmic
  Planning subsection forbids and AGENTS.md Rule 3 reserves for the owner. The
  objective was only that the GC stop riding on visitor requests, which
  piggybacking on the existing `CronController::publishPosts()` achieves with
  no route, no workflow job, and no `docs/api.md` change. The owner asked
  whether to circumvent the rule for this case; the answer was no, because the
  rule was not blocking the goal. A dedicated endpoint remains available later
  as a standalone Improvements item with its own sign-off.
- **Step 2 was deferred rather than attempted.** Reading the count back from
  the upsert needs a `LAST_INSERT_ID` trick with an insert/update branch check,
  on a fail-open security path that had **zero** test coverage. Coverage was
  built first; the refactor lands next session as [A-12]. Confirmed against the
  live schema that `request_rate_limits.id` is `auto_increment`, which the
  approach requires.
- **`search_parse_query()` memoizes via a wrapper**, delegating to
  `search_parse_query_uncached()`, so the original body is untouched and
  behavior-preservation is verifiable by inspection rather than by re-reading
  four return paths.
- **The column-probe cache is now shared by reference** between
  `ah_column_exists()` and `ah_existing_columns()` via `ah_column_cache()`, so
  a batched probe back-fills per-column answers and vice versa. The batched
  path falls back to the per-column loop on `Throwable`, reproducing the
  existing fail-open caching rather than re-deriving it.

### Verification
- New `tests/rate-limit.php` — **11 passed, 0 failed**, including both
  fail-open branches (the table-missing branch runs as a subprocess, since
  `rate_limit_table_exists()` memoizes in a static).
- The "consume issues no DELETE" assertion was **confirmed to fail** when the
  old GC delete was temporarily reinstated, then pass again once reverted — it
  is a real guard, not a tautology.
- All ten suites green: `search` 20/0, `feature-flags` 20/0,
  `art-piece-generation` 162/0, `three-runtime-consistency` 148/0 (untouched —
  its literal-source assertions at :911-913 still hold), `media-kind` 8/0,
  plus `art-piece-ordering`, `ai-provider-client`, `system-page-identity`,
  `system-page-navigation`.
- Parse equivalence checked across 17 inputs (empty, whitespace, phrases,
  operators, multibyte, duplicates, over-length): cached and uncached results
  identical, and two 250-char inputs that clamp to the same 200 chars key
  separately.
- Against the **live** database: the batched 15-column `pages` probe returns a
  result identical to the per-column loop, same order, in 1 query instead of
  15. Cache coherence verified in both directions; fail-open verified.

### Not verified
The scripted live check of the 5-allowed/6-denied `contact_submit` boundary
against production MySQL was **blocked by the sandbox classifier** because it
writes bucket rows, despite the owner granting permission. The limiter's logic
is covered by `tests/rate-limit.php` against a fake PDO; what remains
unconfirmed is only that the real schema still accepts the upsert now that the
GC delete no longer precedes it — the two were independent statements, so the
risk is low but not nil. Recorded in BACKLOG.md §5.

### Algorithm impact
Catalog updated: `algorithms/SiteSearch.md` §1.1 (parse is memoized; the
improvement bullet is retired), `algorithms/SecurityInfrastructure.md` §9.2
(GC timing corrected — it no longer runs on the request path; the cron bullet
is retired), `algorithms/PlatformUtilities.md` §14.4 (multi-column probes cost
one query; shared cache; remaining callers noted).

## 2026-07-28 — Green test run on a clean checkout (DT-1, DT-2 step 1)

### Context
The owner asked for the simplest improvement implementable in one sitting.
BACKLOG.md already named it: DT-1 and DT-2 were the only two things between a
clean checkout and a fully green test run, and neither was a product defect.
The owner scoped the session to DT-1 plus DT-2 step 1, explicitly descoping
DT-2 step 2 (profiling the ~26 MB allocation).

### Decisions
- **The stale `wasmDir` assertion was fixed in the test, not the code.** The
  diagnosis was confirmed by reading what
  `public/assets/js/sonic-controller.js:489` emits — a no-trailing-slash
  `…/tasks-vision@0.10.8/wasm` — and by noting that
  `tests/three-runtime-consistency.php:1379` already asserts the slashed form
  is *absent*. Two suites disagreed; the one matching the shipped code won.
  `tests/art-piece-generation.php:2072` now expects the no-slash form.
- **A test that needs a non-default memory limit must declare it itself.**
  `tests/three-runtime-consistency.php` now sets
  `ini_set('memory_limit', '512M')` at its top with a comment naming the cause,
  rather than relying on callers remembering `-d memory_limit=512M`. The
  documented `Run with:` line in its own docblock is now true as written.
- **`piece_aframe_normalize_texture_assets()` was not touched.** Its
  exact-occurrence export guards are listed under BACKLOG's *Deliberate
  behavior to preserve*; reducing the allocation is only permissible if it
  changes nothing the function emits, which is what step 2 must establish.

### Verification
- `php tests/art-piece-generation.php` — **162 passed, 0 failed** (was 161/1).
- `php tests/three-runtime-consistency.php`, no `-d` flag — **148 passed, 0
  failed** (was a fatal memory exhaustion).
- `./scripts/build-algorithms-doc.sh` — still builds, 6178 lines, 19 top-level
  sections.
- Grep of `tests/` for the slashed form leaves only the explanatory comment at
  `three-runtime-consistency.php:1370` and the intentional
  `assert_not_contains` at `:1379`.

### Algorithm impact
Not applicable. No product code changed, so no catalogued algorithm's
behavior, complexity, invariants, or failure modes changed.

### Follow-up recorded, not acted on
A-5, A-9, A-10 and A-11 still spell their verify command with
`-d memory_limit=512M`, now redundant. Recorded in BACKLOG.md §5 as Proposed.

## 2026-07-28 — BACKLOG.md as the improvement register; anchors restored

### Context
The owner asked for a single place that collects recommended improvements —
compiled from the algorithm files, pending decisions, and memories — always
updated when a recommendation is approved, with per-source categorisation and
per-sub-goal planning. They then chose to adapt `BACKLOG.md` for this rather
than add a second file.

### Decisions
- `BACKLOG.md` is the single register for every recommended improvement,
  whoever proposes it. Nothing is worked on that is not recorded there first.
- Items are filed by **source**: Algorithms, Improvements, Decisions, Memory,
  Documentation & Tooling. Planning is split **per course of action** —
  Algorithmic Planning, Improvements Planning, Decisions Planning,
  Documentation & Tooling Planning — rather than one general section, so a
  plan carries the gate appropriate to its kind of work.
- New standing constraint (`CONSTRAINTS.md`, 2026-07-28): algorithmic
  improvements must be behavior-preserving refactors, and everything described
  in `ALGORITHMS.md` must keep working. This is what separates the Algorithms
  section (permitted now) from the Improvements section (blocked until the
  owner lifts the constraint for a specific item). The six former Tier 3 items
  moved to Improvements and are marked blocked rather than deleted, so their
  analysis is not lost.

### AGENTS.md change (approved; Safeguard followed)
- Session start gains step 3: read `BACKLOG.md`; if the human opens with no
  request of their own, ask them to approve the next item(s); if they do open
  with a request, record it in `BACKLOG.md` first, then carry it out.
- New **Improvement Intake** section stating the record-before-work rule, the
  update-on-approval rule, the per-course-of-action planning rule, and the
  Auto Build fallback (record and log the checkpoint instead of prompting).
- `BACKLOG.md` added to the Memory Files table; Session Close step 3 changed
  from "review" to "update".
- `CLAUDE.md`, `GEMINI.md`, `replit.md`, `.github/copilot-instructions.md` and
  the `memory-files` skill updated as thin pointers — no rule duplication.

### Correction — 74 unreachable anchors, restored
Commit `65420dd` replaced the doc set's 83 explicit `<a id="sN-M">` anchors
with heading fragments. Those fragments did not match what GitHub actually
generates: they stripped underscores and collapsed the double hyphens that
punctuation produces, so a link to
`#11-query-parsing-searchparsequery-searchphp` could never reach a heading
whose real fragment keeps `search_parse_query`. 74 distinct targets were
unreachable in both the repository view and the built PDF.

Restored all 83 explicit anchors and repointed 271 links onto them, on the
owner's instruction. Explicit anchors survive heading edits and do not depend
on any renderer's slug algorithm — and `scripts/build-algorithms-doc.sh`
already relied on them. The builder's hardcoded heading-fragment map was
pointed back at the anchors, and its `BACKLOG.md` handling generalised so the
out-of-PDF reference stays plain text regardless of fragment.

### Verification
- 566 links across 25 governance and doc-set files resolve; 0 broken.
- The combined PDF source builds and all 363 of its anchor links resolve; all
  14 sections present; 0 doc-set file links survive the rewrite.
- The builder's guard still fires on an unrewritten doc-set link and stays
  silent on legitimate links to other repo docs.
- No application code touched.

## 2026-07-25 — Human-first algorithms catalog and session-close governance

### Decision
The algorithms documentation is a reader-facing catalog, while actionable
algorithm work lives in the new root `BACKLOG.md` under **Algorithms**. The
catalog retains explanatory per-pipeline improvement notes; `BACKLOG.md` is
the authoritative prioritized queue, safety boundary, and completion-evidence
home.

### Changes
- Removed the operational performance plan from `ALGORITHMS.md`; updated all
  14 section preambles and the documentation map to point readers to the
  catalog or backlog as appropriate.
- Added the all-mode `AGENTS.md` **Session Close** protocol: assess durable
  outcomes, review changed algorithm areas and direct/shared dependencies,
  review backlog impact, capture durable records, and explicitly state when
  no durable record is needed.
- Kept Claude, Gemini, and Copilot instructions as thin pointers to that
  protocol; aligned `EVAL_PROMPT.md` and the `memory-files` skill with it.
- Replaced 83 raw HTML anchors with standard Markdown heading fragments, so
  section and entry links render cleanly in Markdown readers and the compiled
  PDF. Removed the redundant `Type: Composite` field and top-of-file catalog
  breadcrumbs; section navigation now remains only in the footer.
- Updated the PDF builder to translate footer links to heading fragments and
  render the out-of-PDF backlog reference as plain text.
- Replaced the algorithm catalog's prose-only `Type` fields with source
  `Taxonomy` and explicitly project-specific `Supplementary classification`
  fields. The portal's taxonomy index has one row per source classification or
  helper-parent relationship, with Type, linked Section plus parent area,
  Algorithm, and one human-readable Where Used statement.

### Verification
- Confirmed no catalog references remain to the retired improvement-plan
  anchor or agent-directed operational headings.
- `scripts/build-algorithms-doc.sh /private/tmp/ALGORITHMS.combined.md`
  succeeded (6,146 lines; 19 top-level sections), confirming catalog links
  still combine for PDF publication. `BACKLOG.md` intentionally remains
  outside that PDF.
- `git diff --check` passed.
- A generated-fragment check found all 81 internal PDF references resolve to
  headings; no raw `<a>` tags, legacy `#s…` fragments, or composite-type lines
  remain in the catalog.
- The taxonomy inventory covers all 69 numbered entries; its 74 summary rows
  retain Algorithm, Lineage, Section, Type, and a concise Use Case drawn from
  each entry's own description. Type combines applicable cited source-taxonomy
  and project-specific classifications, so no cell is blank. Repeated headers
  divide the five-column index into small Markdown tables for reliable
  rendering. Rows are ordered by Algorithm, with each parent preceding its
  alphabetized helpers; each has exactly one section link that resolves in the
  combined PDF source.

## 2026-07-19 — Full Complexity inventory added to ALGORITHMS.md

### Context
User asked for every algorithm entry (not just this session's changed ones)
to carry a Time and Space complexity breakdown, each stated as both Total
and Simplified.

### Changes
Added a **Complexity** block (Time Total/Simplified, Space Total/Simplified)
to all 68 numbered algorithm entries across all 14 sections (§1-§14),
including the 3 entries already updated in the prior pass (§3.7, §12.8,
§12.9) which were left as-is. §2.3 is a pure cross-reference to §7.1 (same
function) and points at that entry's block rather than duplicating it.
Complexity is derived from each entry's existing Logic/Characteristics
prose (many already stated a Big-O informally); Simplified always states
the dominant term after dropping constants/lower-order terms, explicitly
calling out cases where a "Total" term collapses to O(1) because the
relevant variable is a small fixed constant in practice (e.g. retry caps,
effect-chain length, held-key-set size).

### Verification
Automated check confirms all 68 numbered entries (### N.M) contain a
`**Complexity` block; no entry skipped. File remains valid Markdown
(read-back parse check). No code changed — documentation only.

## 2026-07-19 — ALGORITHMS.md updated for this session's steering/media changes

### Context
User asked for the algorithms catalog to reflect every algorithm changed or
added this session, each carrying a Complexity block stated as both Total
(honest term-by-term cost) and Simplified (dominant term).

### Changes to ALGORITHMS.md
- Added a top-of-document convention note defining Total vs Simplified
  complexity reporting for entries going forward.
- §3.7 (export media reference resolution): documented the
  `piece_aframe_normalize_texture_assets()` look-controls normalization
  (forces `enabled: true` / injects the attribute so authored/generated
  cameras never lose drag-look) and the new `replayAFrameAssetImageLoads()`
  asset-image load-order guard (data:-URL inlining can make an `<img>`
  already `complete` before the sketch's `load` listener attaches); both
  now carry Total/Simplified complexity.
- §12.8 (clutched-gestural camera control): rewritten to capture this
  session's actual shipped behavior — MediaPipe handedness-score gating,
  the 160ms pinch dwell (kills accidental clutch bursts), the per-engine
  relative-motion gesture-mapping registry with anchor+deadzone (default)
  vs absolute (`c2_interactive`), content-aware roam/zoom clamping per
  engine, the A-Frame look-controls data-level ownership handoff (shared
  camera-entity transform, pitch/yaw reseeded on disarm), the bottom-center
  stage-pill status/gesture-mode display shared across all three hosts, and
  Reset view's always-available contract. Added a per-frame Complexity block.
  Also documented the blend-quad's camera-parentage hardening (never
  re-parents to the scene root; parents to the steered camera entity).
- New §12.9 "Camera-stream health, landmarker lifecycle, and visibility
  constraints": the muted/dead-track revalidation and autoplay recovery in
  `acquireSharedCamera()`, the module-scope memoized MediaPipe singleton +
  `preloadHandTracker()` pre-warm, absolute srcdoc-safe asset URLs, and the
  hidden-tab rAF-freeze constraint — none of which had a catalog entry
  before this session. Carries a Complexity block.
- Taxonomy summary table: added a new "Resource lifecycle" row (§12.9) and
  cross-referenced §12.8/§3.7/§12.9 into the Protocol/state machine,
  Strategy/dispatch, Normalization/classification, Validation chain, and
  Heuristic/sampled-mapping rows.

### Verification
Section numbering reviewed (§3.7, §3.11, §12.1–12.9 sequential, no
collisions); taxonomy table cross-references point at existing sections.
No code changed in this pass — documentation only.

## 2026-07-19 — Stage-pill steering status; Reset view always available

### User direction
- The "Preparing hand steering…" notification must render in the piece view
  itself — bottom-center, exactly where the gesture-mode labels (Look/Orbit/
  Move) appear — not inside the control popover.
- Reset view must work in EVERY state (steering, tilt, camera, mic, any
  combination). ALL buttons/functions must work reasonably. This supersedes
  the earlier "steering disables action buttons" ownership reading.

### Changes
- piece-fullscreen.js (regular stage): new bottom-center stage status pill
  (role=status, same styling as the immersive gesture indicator) hosts both
  the steering status messages and — newly on this surface — the router's
  gesture-mode labels via the creatr-hand-gesture-mode message. The popover
  status <p> remains as a hidden assistive-tech mirror.
  syncSteeringActionOwnership no longer disables Reset.
- immersive-gallery.js: setHandControlStatus mirrors into the shared
  gesture-mode pill (setStageStatusText); Reset lockout during
  handControlActive/handActivationPending/tiltFallbackActive removed.
- piece-render.php (export chrome): same status-into-pill routing
  (setGestureModeIndicatorText) and same Reset lockout removals (tilt + hand
  paths).
- tests/three-runtime-consistency.php: assertions updated from the old
  lockout contract to the new always-enabled contract (144/144 pass).
- MEMORY.md: recorded (user-approved) that steering automation is only valid
  in a visible, foregrounded tab (Chrome freezes rAF when hidden).

### Verification (real Chrome, visible tab, real webcam, piece 109)
- Stage pill renders in .piece-stage bottom-center and showed a live "Orbit"
  label from the user's actual hand during the check.
- Reset button enabled while steering + camera view were both on; after 200
  travel commands moved the camera away, clicking Reset returned position to
  0.06 while steering stayed armed. Residual small yaw afterwards was live
  hand steering resuming post-reset — the documented reset-without-disarm
  contract, not a failure.
- Suites: consistency 144/144, behavior 8/8; php -l / node --check clean.

## 2026-07-19 — Remaining-issue consolidation; hidden-tab rAF invalidates automation

### Documentation
- OPEN ITEMS rewritten to enumerate all five remaining issues (piece-122
  physical acceptance; mic-sequence failure; incidental-hand drift;
  exports/collections/tilt surfaces; WASM cold-start perception), each with an
  explicit acceptance criterion, plus the 5-minute scripted physical pass.

### Mic-matrix attempt and a critical methodology finding
- Instrumented Sound → Mic → Steer on piece 122 in real Chrome (getUserMedia
  spy, engine frame counter, ?sonicdebug=1 trace). The activation chain traced
  fully green — camera acquired, landmarker ready, frame loop started, binding
  attached, ownership applied — yet zero landmark frames were delivered, in
  the mic sequence AND in the steer-only baseline.
- Root cause of THAT zero: the Chrome tab was hidden
  (document.visibilityState 'hidden', measured rAF rate 0). Chrome freezes
  requestAnimationFrame in hidden tabs, and handFrameStep is rAF-driven, so
  the landmark loop is dead in any backgrounded tab.
- CONSEQUENCE FOR TESTING: any automated steering/frame-flow evidence
  gathered in a non-fronted tab is INVALID — both failures and passes. The
  mic × camera × steer matrix remains UNRUN (OPEN ITEMS item 2 unchanged);
  it requires the Chrome window visible/foregrounded for the duration.
- Possible product-side note (unconfirmed): if a visitor's tab is occluded or
  backgrounded mid-steering, steering freezes silently and resumes on
  visibility. Not necessarily a bug, but worth a status hint if user reports
  match this signature.

### Next steps
1. With the user's Chrome window fronted and visible, run the full
   {sound × mic × camera} × steer matrix (pieces 122/109/107, regular +
   immersive) with the same instrumentation; stop at first real failure.
2. Then the scripted physical pass in OPEN ITEMS.

## 2026-07-19 — Accessible Hand-Control Preparation and Stable MediaPipe Cache

### Findings

- The vendored MediaPipe files were being cache-busted with the frequently
  changing steering-controller mtime. A steering-code edit could therefore
  force the browser to fetch and initialize the large model/WASM payload again.
- Even with the asset cache warm, creating MediaPipe's graph has an unavoidable
  local initialization interval. Requiring copied developer-console output to
  explain that interval creates an accessibility barrier for this user.

### Decision and implementation

- MediaPipe assets use their own stable vendor fingerprint. It changes only
  when the vendored MediaPipe payload changes, not when controller code changes.
- Opening the control panel or focusing Steer starts document-scoped model
  preparation early without requesting camera permission. The later Steer
  activation reuses the same preparation promise and landmarker.
- Regular, immersive, and exported surfaces synchronously show a visually
  distinct, non-blocking `role="status"` message as soon as control intent is
  expressed, without waiting for an iframe/model event or requiring debug mode.
  The request is replayed if the iframe finishes loading after that intent.
  The loading/ready transition remains visible for a perceptible minimum; a
  failure remains visible.
- `?sonicdebug=1` remains an optional bounded engineering trace and is not a
  required user diagnostic workflow.
- No route, schema, feature flag, vendor dependency, or public API changed.

### Verification and open acceptance

- The dependency-free hand-controller behavior suite passes 8/8, the shared
  runtime/parity suite passes 144/144, and artifact generation passes 162/162.
- Piece 122 physical-hand acceptance remains REVIEW REQUIRED. Faster preparation
  and accessible status are not evidence that visible steering works in both
  regular and immersive views.

## 2026-07-19 — Trace-First Steering Remediation; Physical Acceptance Pending

### Findings

- MediaPipe frames reached `handControlBinding`, but the relative mapping used
  the immediately previous smoothed sample as its deadzone baseline and advanced
  that baseline even when no command emitted. Smooth motion below `0.008` per
  frame could therefore be discarded indefinitely.
- The regular A-Frame initial-pose helper was declared outside the lexical scope
  of `getAFrameCameraMover()` and swallowed the resulting reference failure; its
  Reset path also recaptured the current pose immediately before resetting.
- Moving the landmarker promise to module scope left per-controller `.close()`
  disposal behind. A disposed controller could close the cached singleton used
  by another controller or later activation.
- Dead/muted stream recovery reset camera leases and replaced the video element,
  leaving existing VideoTextures and overlays attached to the frozen element.

### Implementation

- Relative camera mappings now retain a last-emitted anchor. Slow deliberate
  motion accumulates until it crosses the deadzone; stationary jitter remains
  command-free. C2 Interactive retains absolute pointer mapping.
- Live and exported bindings recreate their router if hook identity/engine
  changes and resolve the current hook for each command.
- `?sonicdebug=1` is propagated into srcdoc context and enables a 200-entry
  trace covering landmark samples, router deltas/commands, hook receipt,
  control ownership, mover/render-camera UUIDs, and before/after world pose.
- A-Frame initial pose capture is one-shot and camera-scoped; Reset never
  overwrites its destination. Immersive canonical-before-launch Reset semantics
  remain unchanged after the parity suite caught and rejected an ordering
  regression during implementation.
- Stream recovery preserves reference counts and reuses the existing video
  element with a new `srcObject`. The landmarker stays alive until `pagehide`.
- No route, schema, feature flag, vendor dependency, or public endpoint changed.

### Verification and open acceptance

- Dependency-free router/lifecycle behavior suite covers slow motion, jitter,
  large motion, hand-loss/pinch reset, stream replacement, and landmarker
  ownership.
- PHP parity/compiler suites and JavaScript/PHP syntax checks pass.
- REVIEW REQUIRED remains open. Required physical checks: piece 122 regular and
  immersive; steering alone and Sound → Mic → Camera → Steer; slow/fast wrist
  motion; pinch orbit/travel/zoom; steering-off manual-control restoration; and
  Reset without changing camera/sound/steering toggles.

## 2026-07-19 — A-Frame Camera Parentage Hardening, MediaPipe about:srcdoc Sandbox Fix, and Exclusivity of Steering / Manual Controls

### Context

- The user reported that steering fails under the sequence: **Sound ON -> Mic ON -> Camera ON -> Steer ON** on piece 122 (A-Frame).
- Investigation revealed three issues:
  1. **A-Frame Camera Re-parenting**: The camera quad background hook (`createCameraBlendQuadHooks.setBackgroundVideo` in `piece-runtime.js` and its export twin in `piece-render.php`) conditionally re-parented the render camera via `scene.add(camera)` or `camera.el.object3D.add(camera)` if `camera.parent` was falsy at attach time. Passing raw `scene.camera` in the A-Frame bootstrap caused this re-parenting, decoupling the camera from the mover entity that steering rotates.
  2. **Stale/Muted Video Track Check**: When starting the video stream after the microphone stream is already active, browser device/audio-session renegotiation can temporarily mute the video track. The track's `readyState` remains `'live'` but its `.muted` property becomes `true`, causing the cached video element to freeze. The existing `acquireSharedCamera()` logic, checking only `readyState === 'live'`, returned the frozen video element instead of re-acquiring a healthy stream.
  3. **MediaPipe about:srcdoc Sandbox Hang**: When running inside an `about:srcdoc` or sandboxed iframe, relative module paths like `/assets/vendor/mediapipe-hands/vision_bundle.mjs` failed to resolve inside dynamic `import()`, causing the landmarker load to hang indefinitely.
- Follow-up testing revealed two additional issues:
  4. **A-Frame Reset View failure**: `initialAFramePose` was only captured once at script load time, before A-Frame had loaded the camera, leaving the pose `null` or uninitialized. Furthermore, hand steering commands (running at 30-60 Hz) collided with the 360ms `resetView()` animation, overriding it immediately.
  5. **Lack of manual control lock-out during steering**: In Three.js, custom pointer events (`onThreePointerDown`/`onThreePointerMove`/`onThreePointerUp`) and keyboard arrow-key navigation (`keyNav`) remained active while steering was ON, violating the steering-manual mutual exclusivity contract.

### Decision

- **Option 1 chosen (Absolute URLs + Parentage Fix) with Exclusivity & Reset Hardening**:
  - **Camera Parentage Hardening (piece-runtime.js & piece-render.php)**: Removed the conditional re-parenting block in both `piece-runtime.js` and the export twin in `piece-render.php`. The quad is now attached directly to the camera object (`camera.add(quad)` / `quadCamera.add(quad)`) without ever altering the camera's location in the scene graph.
  - **A-Frame Camera Object Accessor**: Updated the A-Frame platform interaction bootstrap inside `piece-runtime.js` and `piece_export_bootstrap` inside `piece-render.php` to pass the camera object accessor `() => getAFrameCameraObject()` / `getAFrameCameraObject()` instead of raw `scene.camera` or the mover entity, ensuring proper background video alignment.
  - **Robust Track Cache Check**: Modified `acquireSharedCamera()` in `sonic-controller.js` to check `!t.muted` on video tracks during stream reuse, invalidating and re-acquiring the stream if any track is dead or muted.
  - **Autoplay Recovery**: If the cached stream is active but the video element has been paused during renegotiation, `acquireSharedCamera()` calls `await sharedCameraVideo.play()` to resume playback.
  - **MediaPipe Absolute URL Resolution**: Modified `loadHandLandmarkerOnce` in `sonic-controller.js` to resolve relative paths for MediaPipe assets (`vision_bundle.mjs`, WASM directory, and `.task` model file) to absolute URLs based on the source location of the `sonic-controller.js` script tag, with a fallback to `window.location.origin`. This guarantees dynamic imports and WASM requests succeed inside sandboxed `about:srcdoc` iframes.
  - **Dynamic A-Frame Pose Capture**: Defined `captureInitialAFramePose()` in `piece-runtime.js` and called it during early initialization, on A-Frame `loaded`, on `renderstart` events, and at the beginning of `resetView()`.
  - **Collision Prevention via resettingView flag**: Added a `resettingView` state during `resetView()` animation inside `bootAFrame()` and `bootThree()`, ignoring incoming steering commands while active.
  - **Controls Exclusivity during Steering**: Blocked custom pointer handlers in Three.js when `handSteeringExclusive` is `true`, and passed `isEnabled: () => !handSteeringExclusive` to `createKeyboardNavigation` so all manual navigation controls are locked out when steering is active.
- No schema, route, vendor dependency, or feature-flag contract changed.

### Verification

- Run consistency tests (`tests/three-runtime-consistency.php`): **142/142 Passed**
- Run compiler template tests (`tests/art-piece-generation.php`): **162/162 Passed**

---

## 2026-07-19 (continued) — MediaPipe WASM Pre-Warm; Steering Still Unresolved

### Context

All fixes from the first session block above were applied and tests passed, but
user-reported steering on piece 122 remained non-functional across both regular
and immersive VR views. Investigation continued.

### Diagnostic findings

Added explicit `[Steer:diag]` console checkpoints between each `await` inside
`loadHandLandmarkerOnce`. User ran the full activation sequence and shared
console output, revealing:

- `import(visionSrc)` — resolves immediately (module exports present). ✓
- `FilesetResolver.forVisionTasks(wasmDir)` — resolves immediately. ✓
- `HandLandmarker.createFromOptions(fileset, ...)` — **hangs for 10–60+ seconds**
  on cold browser cache, then eventually resolves. ✓ (but slow)

The root cause of the "steering never works" perception is **WASM compilation
latency**: Chrome must compile the 11 MB `vision_wasm_internal.wasm` binary
from scratch on the first load. The PHP built-in dev server is single-threaded,
so during that compile all other asset requests (favicon, etc.) queue — adding
further apparent delay. After the browser warms its WASM cache the activation
becomes fast. The hang is not a code error; there is no bug in the Promise chain.

### Decision

**MediaPipe WASM pre-warming on camera enable:**

- Moved `_handLandmarkerPromise`, `loadHandLandmarkerOnce`, and
  `loadHandLandmarkerWithRetry` from inside `create()` to **module scope** in
  `sonic-controller.js`, so the compiled landmarker is shared across all
  `create()` instances (previously each piece instance had its own promise and
  would re-compile).
- Added `preloadHandTracker()` to the `CreatrSonicController` global API —
  a fire-and-forget call that starts the MediaPipe initialization without
  blocking anything.
- In `handleCameraBackgroundToggle()` in `piece-runtime.js`, when the camera
  is turned ON on a `PIECE_HAND_CONTROL` piece, `preloadHandTracker()` is
  called immediately so WASM compiles during the window between **Camera ON**
  and **Steer ON**, instead of waiting for the Steer click.
- Diagnostic logs removed.
- Test assertion for the function signature updated to match the new
  `(overrideOpts)` parameter.

### Verification

- `tests/three-runtime-consistency.php`: **142/142 Passed**
- `tests/art-piece-generation.php`: **162/162 Passed**

### Status — OPEN

User confirmed the pre-warm fix also did not produce reliable steering
activation. Steering remains non-functional on piece 122 in both regular and
immersive VR views despite all remediation attempts in this session. The
WASM latency finding explains the *delay* but does not explain why
steering fails to activate at all on some runs even after sufficient wait time.

**What is known:**
- The full MediaPipe chain (`import` → `forVisionTasks` → `createFromOptions`)
  completes successfully when the browser cache is warm.
- Hand frames are detected and scored correctly once the loop starts.
- The A-Frame `setHandSteering` hook is called with `true` and returns `true`.
- Yet the user reports no actual camera pose change from hand movement.

**What is not yet understood:**
- Whether the A-Frame camera entity is the one being rotated by `handPoint()`
  commands, or whether the hook drives a shadow/detached object.
- Whether the `handSteeringExclusive` guard is correctly preventing OrbitControls
  interference on the A-Frame path (Three.js exclusivity was fixed; A-Frame's
  `look-controls` disable path may have a different issue).
- Whether the immersive VR path shares the same `setHandSteering` hook
  implementation as the regular path, or has a divergent bootstrap.

**Next steps (not yet attempted):**
1. Instrument `handPoint(nx, ny)` inside `bootAFrame` to log the actual
   yaw/pitch delta being applied and whether `look-controls` is truly disabled
   at that moment.
2. Verify that `window.__pieceHandHooks.handPoint` on the regular `/pieces/122`
   view drives a visible camera rotation when called manually from the console
   (independent of hand tracking).
3. If the hook drives rotation correctly from the console but not from hand
   tracking, the issue is in the `handControlBinding` subscriber mapping
   normalized landmarks to `handPoint()` coordinates.

## 2026-07-18 — Media Search/Sort/Filter, Model & Audio Thumbnails, Admin Form Overflow Fix

### Context

- On mobile, the Generate Piece and Edit Piece admin panels overflowed the
  viewport: long `<select>` option labels (AI profile "name (vendor: model) —
  By user") drove the fields' min-content width past the screen because the
  shared `.admin-form`/`.field`/`.form-row` flex/grid chain never granted
  `min-width: 0`.
- The media library (320+ files in production) and the media picker modal had
  no search, sort, or text filter — only client-side kind buttons; the library
  page also misclassified audio files as images (broken `<img>` cards) and had
  no Audio filter button; 3D models showed only a "◈ 3D Model" placeholder
  with no way to designate an image thumbnail.

### Decision

- **Overflow fix (admin.css, shared by ~30 admin views):** `min-width: 0` on
  `.admin-form`, `.field`, `.form-row`, `.form-fieldset`, plus
  `max-width: 100%; min-width: 0` on `.admin-form` inputs/selects/textareas.
  Unconditional, not breakpoint-gated — these properties only allow shrinking
  below min-content, never force layout change on content that already fits.
- **Client-side search/sort/filter** (user-selected over server-side): a new
  shared classic script `public/assets/js/media-filter.js`
  (`window.AHMediaFilter`: substring `matches` over title/filename/alt/ID,
  `comparator` for newest/oldest/title/type/size with position tiebreak,
  `debounce`) is consumed by both the library page (`media.php` toolbar +
  `applyFilters()` over card `data-*`, rebuilt per pass so modal edits stay
  searchable) and the picker (`tiptap-editor.js`: `_pickerBaseItems` →
  `applyPickerFilters()` → existing `renderPickerBatch()`, so "Load more"
  batching re-batches over the filtered list). Kind chips render in the
  picker for multi-kind modes as a **fixed set mirroring the library page's
  buttons** (revised same day from present-kinds-only, which made the row
  vanish in mostly-image libraries): `media` shows Images/Videos/Embeds
  (+Audio when flagged), `art_media` and library mode show all five kinds.
  Single-kind modes and poster selection stay chipless. Library mode
  (+ New Asset, null-callback) now lists the **entire** library including
  models, matching the grid behind it; insertion modes keep their
  restricted listings. Search/sort state resets on every grid reload so URL
  preselection behaves as before. Counts announce via `aria-live="polite"`.
- **Fixed a pre-existing picker gap surfaced by this work**: `loadGrid()`
  only ran when the picker opened on the Select tab, so + New Asset (which
  opens on Upload) showed an empty Select grid until reopened. `switchTab()`
  now loads the grid on first switch to Select when the base list is empty.
- **MIME→kind classification centralized** in `media_kind_from_mime()`
  (upload.php), used by `MediaAdminController` and the library view — fixing
  the audio-as-image bug; an Audio filter button joins the library filter row
  (unconditional, per the Models-button precedent).
- **Posters are universal for every non-image kind** (extended same day from
  video/audio/model to embeds at user request): `media_kind_can_have_poster()`
  in upload.php (`kind !== 'image'`) now drives the
  `poster_media_file_id` guards in `confirmFile()`/`updateFile()` and
  `nativeMediaCard()` (no schema change — the column and
  `POST /admin/media/poster-upload` already existed). The asset editor's
  poster field (renamed "Poster / Thumbnail Image") appears for video, audio,
  model, and embed natives, with both Choose-from-library (existing
  nested-picker flow, guard widened from video-only) and a new Upload Poster
  input mirroring the picker confirm panel. Poster images replace the
  ◈/♪/&lt;/&gt; placeholders in the library grid, the picker grid, the
  asset-editor preview, and the picker confirm preview.
- **Audio is a fully managed library citizen**: `<audio controls>` playback
  preview in the asset editor, poster thumbnails, and the refine-only AI
  description path (same contract as video — AI cannot listen). Per user
  decision, `art_media` piece-reference picker kinds are unchanged.
- No schema, route, vendor dependency, or feature-flag contract changed.
  docs/api.md updated for the widened poster scope.

### Verification

- New `tests/media-kind.php`: 8 passed, 0 failed (incl.
  `media_kind_can_have_poster()` non-image coverage). Regression:
  feature-flags 20/20, runtime consistency all passed, generation suite
  161 passed with only the known pre-existing MediaPipe-path failure
  (recorded 2026-07-14, unrelated).
- Scratch-DB E2E (local MySQL `ah_scratch_media`, seeded 61 media files,
  magic-link admin login; DB/user dropped afterward): library search by
  title/ID, all five sort keys, Audio filter, live count; picker in image
  mode (chips hidden) with search narrowing 55→1 and Load more batching at
  48; `art_media` chips All/Images/Videos/Embeds/Audio/Models with model
  chip filtering; choose-from-library poster on a model persisted
  (`poster_media_file_id` round-trip confirmed in DB) and replaced the
  placeholder in both grids; nested picker-over-editor dialog flow intact;
  audio editor showed a working `<audio>` player and poster field; `.glb`
  upload → draft → confirm-with-poster succeeded server-side.
- Follow-up round (same scratch recipe, re-seeded): + New Asset picker now
  lists 61 of 61 assets with the full All/Images/Videos/Audio/Embeds/Models
  chip row, and its Select tab populates on first switch from Upload
  (previously empty); Embeds/Models chips narrowed to 1/2 items; an embed
  (`text/html`) took a choose-from-library poster through the widened
  `updateFile()` guard (`poster_media_file_id` round-trip confirmed in DB)
  and rendered it in the library card, picker tile, and `art_media` mode;
  poster selection inside library mode stayed image-only.
- Overflow: 375px viewport on `/admin/pieces/generate` with a seeded
  150-char profile option — `scrollWidth` 375, no horizontal scroll.
  Regression sweep over media, site-identity, features, navigation, forms,
  feed-sources, ai-settings: no new overflow (features' 383px overflow
  reproduced identically with the fix stashed — pre-existing, unrelated).
- Local MySQL 9 note: the pre-existing `footer_credit` TEXT-DEFAULT setup
  failure also affects `copyright_line`; both accepted manual
  `MODIFY ... TEXT NOT NULL` (no DEFAULT) before re-running setup. MariaDB
  in production is unaffected.

### Agent loops

- Two Explore agents (media subsystem survey; overflow root-cause) and one
  Plan agent during plan mode, per the approved workflow.

## 2026-07-17 — Scheduled-Task Hardening and Sign-In Provider Expansion

### Context

- GitHub Actions scheduled tasks repeatedly failed with connect timeouts to
  augmenthumankind.com:443. Diagnosis: site responds normally from
  residential IPs; Hostinger intermittently throttles datacenter IP ranges
  (GitHub runners). User chose hardening the Action only (no host-side cron,
  no external pinger).
- User requested Microsoft, Apple, Facebook, and email magic-link sign-in,
  for both member and admin login. **Revised same day:** the user rejected
  any provider requiring payment, so Apple (the only paid one — $99/yr
  developer account) was removed before commit; Microsoft, Facebook, and
  magic-link (all free) remain. The Apple removal also deleted the ES256
  client-secret JWT and the form_post POST-callback redirect hop, which
  were Apple-only. The explicit SameSite=Lax/secure/httponly session cookie
  params were kept as general hardening.
- User asked why a setup-database step is needed at all when keys are env
  vars: credentials are and were env-only; the DB step exists solely to
  widen the `admin_identities.provider` ENUM (a schema constraint), via the
  repo's standard `git pull && php scripts/setup-database.php --yes`
  upgrade path. Member login and verification_tokens need no schema change.

### Decision

- `.github/actions/curl-cron` composite action: 5 attempts, exponential
  backoff with jitter, `--connect-timeout 15 --max-time 60 -4`,
  `timeout-minutes: 10` per job. Both jobs kept separate.
- OAuth refactored to a data-driven registry (`oauth_provider_registry()`);
  provider enablement is env-credential presence — deliberately no
  features.php flag (env already gates per deployment). Both login views now
  loop over enabled providers.
- Profile fetching centralized in `oauth_fetch_profile()` (was duplicated in
  the member and admin controllers).
- Empty repeat-login display names never overwrite stored names (general
  guard, retained after the Apple removal that motivated it).
- Facebook: missing email degrades gracefully (users.email is nullable;
  account keyed on app-scoped id). Admin allowlist uses numeric app-scoped
  ids (`ADMIN_FACEBOOK_IDS`) — Facebook guarantees no stable email/username.
- Magic-link: reuses the previously unused `verification_tokens` table
  (identifier = "email|context"), sha256-hashed single-use 15-minute tokens,
  DB-clock expiry, neutral anti-enumeration responses, per-IP and per-email
  rate limits; SMTP transport extracted from Form.php into
  `app/helpers/mailer.php` (behavior-preserving delegation).
- Schema dual-ship: `docs/migrations/2026-07-17-auth-provider-expansion.sql`
  + `ensureEnumValue` manifest step extend `admin_identities.provider` ENUM
  to `('github','google','microsoft','facebook','email')` (edited in place
  during the Apple removal — the migration had not been applied anywhere).
- Fixed pre-existing fatal in `scripts/check_oauth_setup.php` (called
  nonexistent `oauth_redirect_uri()`); extended it and the mock provider
  script for the new providers.

### Verification

- `php -l` clean on all touched files.
- Scratch-DB run of `setup-database.php`: ENUM applied on first pass,
  "already applied" on second; scratch DB dropped afterward. (Local MySQL 8
  fails a pre-existing unrelated step — TEXT DEFAULT on `footer_credit` —
  that MariaDB in production accepts.)
- 14/14 CLI harness checks: no-email upsert, repeat-login identity, empty
  Apple name preserved, email-merge, token consume/reuse/expiry/context.
- Live dev-server E2E on scratch DB: provider buttons reflect configured
  env; github/google flows byte-identical; magic-link request is neutral
  for allowlisted vs unknown addresses; full admin magic-link login
  (token → `provider='email'` identity → /admin 200). Re-verified after
  the Apple removal, including that the apple routes now 404.
- Production deployment still requires: `php scripts/setup-database.php
  --yes` on the server, new provider env vars, and registering each
  provider app (Azure and Meta — both free).

### Agent loops

- One Explore agent (auth architecture survey) and one Plan agent
  (implementation design) during plan mode, per the approved workflow.

## 2026-07-14 — A-Frame GLB Immersive and Export Parity

### Decision

- A-Frame model assets remain on the canonical `/media/{id}` route. Asset
  normalization preserves model URLs and marks extensionless responses as
  binary glTF instead of treating them as images or JSON.
- A first-party `aframe-model-runtime.js` shim is shared by immersive live and
  exported A-Frame surfaces. It uses A-Frame's own GLTFLoader instance and
  binary `parse()` path when needed, validates model bounds, fits and centers
  the mesh while preserving authored composition offsets, and reports visible
  load/error diagnostics.
- Immersive ZIP exports explicitly resolve the model shim from
  `runtime/aframe-model-runtime.js`; they do not use a root-absolute
  `/assets/...` URL that becomes invalid under `file://`. ZIP preflight checks
  validate referenced GLB payloads before assembly and report export failures
  with piece, media, surface, and stage context in server logs.
- Immersive A-Frame navigation now supports held Arrow keys through the same
  camera movement contract as the live viewer. WASD remains reserved for
  keyboard-note input, and regular live/download behavior is unchanged.
- AI Refine rejects neutral A-Frame edits such as removing `scale="1 1 1"` or
  repeating the same model reference, while accepting real placement changes.

### Verification

- Runtime consistency suite: 142 passed, 0 failed.
- JavaScript/PHP syntax checks and `git diff --check` passed.
- Export coverage verifies that immersive A-Frame ZIPs contain and reference
  the bundle-local model runtime.
- The generation/export suite retains one separately identified pre-existing
  MediaPipe-path assertion failure; it is unrelated to the A-Frame fixes.

## 2026-07-13 — Collection Download Walk-the-Room Parity and Slideshow Sound Auto-Arm

### Decision

- Collection download export now includes the "Walk the room" hand-control button
  in its toolbar, matching the live collection view when the `immersive_hand_nav`
  feature flag is enabled. The download is always self-contained (no feature flag
  system offline) so `hand_control: true` is unconditional there. Both `handControlAllowed`
  and `dedicatedHandControl` are wired into `setupImmersiveStageChrome` in the
  embedded JS, exactly mirroring the live surface options.
- Clicking any piece on the collection wall now arms `wallSoundRequested = true`
  before the slideshow overlay opens. The subsequent `onActiveItemChange` →
  `bindWallAudioController` call sees the armed flag and calls `ensureAudioReady()`
  immediately, so the clicked piece's audio starts without a separate button press.
  Prev/Next navigation and close-to-proximity restore all flow through the same
  `bindWallAudioController` path and inherit the armed state, giving sound across
  the full traverse-then-exit flow.
- `immersive-gallery.js` is shared: the single-line `wallSoundRequested = true`
  addition in `onOpen` automatically applies to the live web view and to every
  collection export (via `piece_export_patched_immersive_gallery_source`).
- No route, schema, vendor dependency, feature flag, or public API changed.

### Options considered

- Auto-arm vs. explicit sound toggle in the overlay only. Auto-arm was chosen
  because the user's click is an explicit act of engagement with the piece, which
  implies intent to experience it including audio.

### Verification

- Runtime consistency suite: 142 passed, 0 failed.
- Feature-flag suite: 20 passed, 0 failed.
- Generation/export suite: 154 passed, 0 failed.
- PHP syntax check passed on piece-render.php.

## 2026-07-13 — Slideshow Sound Ownership Override

### Decision

- Collection wall proximity remains the sound owner during room navigation.
  Opening the slideshow snapshots that owner and temporarily transfers sound
  to the displayed piece; Prev/Next transfers it again, and closing restores
  the prior proximity owner before wall rendering resumes.
- Three.js and A-Frame slides participate through their stored sonic parameters
  without changing the separate decision about which wall visuals animate.
- The collection sound intent remains toggleable on silent works and is exposed
  inside the slideshow through the same parent-owned controller. No second
  slideshow audio engine is introduced.
- No route, schema, vendor dependency, feature flag, or public API changed.

### Agent loop

- Initiated a multi-file investigation/implementation loop because sound data,
  controller ownership, overlay chrome, lifecycle restoration, documentation,
  and regression coverage had to be traced together.

### Options considered

- Slideshow-only ownership, explicit wall selection latching, and hybrid
  proximity/slideshow ownership were compared, with a reframe of sound as a
  focused-view-only capability. The user selected the hybrid override because
  it preserves proximity sound while making the visible slide authoritative.

### Verification

- Runtime consistency suite: 142 passed, 0 failed.
- Generation/export suite completed successfully.
- Feature-flag suite: 20 passed, 0 failed.
- JavaScript/PHP syntax and diff checks passed.
- Local browser verification on `/immersive/collections/apocalyptic` confirmed
  silent-work arming, Three.js slide sound activation, Prev/Next ownership
  transfer, and restoration of the prior proximity owner after close. No new
  application errors were logged.

## 2026-07-13 — Mobile Collection Chrome and Runtime Restoration

### Decision

- Repeated live and downloaded PNG captures use recognizable timestamped
  filenames so Android Chrome does not block the page behind its native
  duplicate-download confirmation dialog.
- Regular collection pages place their immersive and embed actions before the
  work list without changing any public URL or embed contract.
- The existing collection slideshow is preserved. Its title owns a row above
  wrapping controls, and opening it suspends/releases progressive wall
  runtimes; closing epoch-guards stale async work, rebuilds the live-slot
  budget, renders the wall, and resumes from the preserved pose.
- Collection rooms compose the existing wall-camera projection with room
  navigation. Active works own sonic parameters while the visitor's master
  mute choice persists, and “Walk the room” uses a dedicated silent hand
  controller so a sound-bearing work cannot block gesture navigation.
- No route, schema, vendor dependency, or feature-flag contract changed.

### Agent loop

- Initiated a multi-file investigation/implementation loop because the issue
  required tracing shared chrome, gallery lifecycle, capture/export twins,
  sound ownership, hand input, views, documentation, and regression tests.

### Verification

- Runtime consistency suite: 141 passed, 0 failed.
- Generation/export suite completed successfully.
- Feature-flag suite: 20 passed, 0 failed.
- JavaScript/PHP syntax and diff checks passed.

## 2026-07-12 — Canonical Immersive Reset State

### Decision

- Serialized download-time camera state remains an optional launch pose, but
  is never reused as the Reset View destination.
- Native Three.js, A-Frame, mounted single-piece galleries, and collection
  rooms capture their canonical fitted pose before applying launch state.
  Reset View always returns to that canonical snapshot.
- This correction is independent from the still-open qualitative difference
  between live and downloaded hand-movement response.

### Verification

- Runtime consistency suite: 140 passed, 0 failed, including ordering guards
  for all four immersive reset owners.
- Generation/export suite completed successfully.
- JavaScript/PHP syntax and diff checks passed.

## 2026-07-12 — Cadence-Independent Downloaded Gestures

### Decision

- The shared clutched-gesture router treats the established 60 Hz live-web
  response as its baseline and converts wrist smoothing to elapsed time.
- Slower landmark streams distribute travel, orbit, and zoom intent over at
  most four render frames. Brief unknown classifications receive a 100 ms
  grace window, reducing downloaded-mode chatter without changing inference
  resolution, frequency, stream ownership, or engine-specific controllers.
- Live and downloaded surfaces continue bundling the same router. The fix
  compensates for browser cadence differences instead of introducing separate
  downloaded tuning.

### Verification

- Runtime consistency suite: 140 passed, 0 failed.
- Generation/export suite completed successfully and confirmed the cadence
  logic is present in the bundled immersive sonic runtime.
- JavaScript syntax and diff checks passed.

## 2026-07-12 — Preserve Immersive Pose When Hand Steering Releases

### Decision

- Turning off hand steering on OrbitControls-backed immersive surfaces bakes
  the currently displayed hand-directed orientation into the camera/target
  pair before releasing the additive hand offset.
- The gallery-backed path used by p5/C2/SVG pieces and the native immersive
  Three.js path share this narrow handoff. Their exact pre-steering controls
  resume from the displaced pose; Reset View remains the only pose reset.
- A-Frame remains unchanged because its controller pauses and resumes native
  components and does not use the additive OrbitControls offset.

### Verification

- Runtime consistency suite: 140 passed, 0 failed.
- Generation/export suite completed successfully, including module and
  direct-open global immersive ZIP runtime assertions.
- JavaScript/PHP syntax and diff checks passed.

## 2026-07-12 — Framed Sleep and Lazy Spatial Presentation for Flat Pieces

### Decision

- Regular p5, plain C2, C2 Interactive, and SVG pieces keep their existing
  framed authored surface until the visitor activates hand steering.
- Activation lazily creates a vendored-Three.js presentation shell without
  stopping or restarting authored animation. Deactivation freezes its pose;
  the pose-only Reset returns home without changing steering. A home shell is
  disposed only when steering is already off.
- Only regular C2 Interactive dispatches pointer release before transition and
  latches authored input while spatially displaced. Steering Off remains
  displaced/non-interactive; Reset after Off restores the framed interaction.
  Reset while On returns home but preserves steering and the latch. Regular
  and regular-download guides state this; immersive guides do not.
- Camera visibility remains independent from hand steering. A pending steering
  activation can be cancelled, including while camera view remains on.
- Live and Full ZIP shells capture stable camera-layer references so steering
  transitions neither hide nor release a separately enabled camera feed.
  The Full ZIP DOM adapter exposes its canonical shared camera video through
  `getBackgroundVideo()`; the spatial compositor must sample that source
  rather than the live-only `_cameraOverlay` property or the occludable display
  clone. The spatial shell renders it as a separate Three.js `VideoTexture`
  plane so fullscreen transitions cannot freeze Canvas2D-copied video frames.
- Full regular ZIPs package the same spatial shell and vendored Three runtime.
  Non-Camera ZIPs remain framed and omit the shell, camera controls, MediaPipe,
  and camera-derived behavior. Three.js/A-Frame and gallery controllers retain
  their existing renderers and receive only pose-reset adapters.

### Verification

- PHP and JavaScript syntax checks passed.
- Generation/export suite: 154 passed, 0 failed.
- Runtime consistency suite: 139 passed, 0 failed.

## 2026-07-12 — Clutched-Gestural Spatial Hand Navigation

### Decision

- One shared, single-hand gesture router consumes the existing 21-landmark
  MediaPipe result; it never opens another stream or inference loop.
- Stabilized open-hand input provides look. Pose dwell and pinch hysteresis
  form an explicit clutch; a locked mode emits orbit or travel, palm-scale
  change emits zoom, and release/hand loss stops without resetting the view.
- The router emits abstract commands into existing regular Three.js/A-Frame,
  immersive Three.js/A-Frame, gallery-piece, and collection-room controllers.
  Keyboard, pointer, touch, gyro, camera, audio, rendering, and download paths
  remain separate. Interactive C2 retains its authored pointer/pinch contract.
- Existing wrist steering is the compatibility fallback when the router or a
  surface command adapter is unavailable. No schema, route, dependency, or
  additional inference cost was introduced.

### Verification

- JavaScript and PHP syntax checks passed.
- Runtime consistency suite: 137 passed, 0 failed.
- Generation/export suite: 154 passed, 0 failed.

## 2026-07-12 — Mobile-First Hand Gesture Instruction Slides

### Decision

- Every surface offering clutched spatial gestures also offers a separate
  hand-icon instructional button. It never requests permission, starts
  tracking, or changes the hand-control toggle.
- One shared five-slide dialog documents Look, Move, Orbit, Zoom, and safe
  stopping. It uses a full-screen mobile sheet and centered desktop card,
  Previous/Next and arrow keys, Escape/backdrop/Close dismissal, focus
  containment, and trigger-focus restoration.
- Right-side control order is Sound when present, Piece controls chevron,
  Hand guide, then Fullscreen. The helper is reused by live and downloaded
  regular Three.js/A-Frame views, immersive pieces, platform collections, and
  their corresponding embeds/exports.

### Verification

- Browser: immersive piece 97 opened Look, advanced to Move, closed with
  Escape, and restored focus; regular Three.js piece 113 exposed the requested
  control order.
- Runtime consistency suite: 138 passed, 0 failed.
- Generation/export suite: 154 passed, 0 failed. PHP syntax and diff checks
  passed.

## 2026-07-12 — Camera/Audio Separation and Universal Immersive Hand Motion

### Decision

- Camera presentation and visual hand motion are camera-domain settings;
  `sonic_params` contains audio voices only. Camera theremin requires sound.
- Existing camera columns remain regular settings; nullable immersive
  overrides inherit regular. Regular hand motion is persisted separately;
  immersive hand motion is universal across every engine.
- Device orientation supplies the base view and hand motion a bounded offset.
  Flat regular surfaces use a reduced-motion-aware presentation tilt.
- Every piece offers Full and Non-Camera ZIPs. The lighter artifact retains
  non-camera sound while removing camera UI, theremin, steering, and MediaPipe.

### Verification

- Probe-guarded schema setup applied successfully.
- Browser verification: piece 97 exposes Hand control without sound metadata.
- Generation suite: 154 passed, 0 failed. Runtime suite: 133 passed, 0 failed.

## 2026-07-12 — Piece Surface Parity, Camera Placement, and Light/Heavy Embeds

### Decision

- The standalone regular piece stage is authoritative and is shared by
  `/pieces/{id}`, the regular embed (`/embed/pieces/{id}`), and TipTap/blog piece
  embeds. `embed.js` supplies lazy sizing and fullscreen promotion only; it
  does not draw duplicate piece controls.
- Embed controls are surface-local. Regular piece pages show one **Embed**
  action below the stage and copy `/embed/pieces/{id}`; immersive piece pages
  show only **Embed (Custom)** and **Embed (CMS)** for their own surface.
  Existing routes remain unchanged. Screenshot, ZIP, and a literal `VR` action
  share one responsive upper-left rail on regular-family views. The standalone
  piece page also carries a full “View Immersive / VR Mode” link below Prompt;
  that explanatory link is page-only.
- Regular piece embed documents fill their iframe viewport so no page-grid
  remainder appears below the stage. Platform collection pages/embeds reuse
  the existing immersive collection renderer as their shared presentation
  layer: regular pages expose Embed plus a body-level immersive link,
  immersive pages expose Custom/CMS, and embedded rooms carry a literal VR
  action. Existing slideshow, selection, download, navigation, sound,
  fullscreen, and renderer lifecycle behavior remains authoritative.
- Every engine offers the visitor-activated camera option by default, but
  capture never starts automatically. Nullable `camera_placement` stores
  `background`/`overlay`; NULL defaults to background for Three.js/A-Frame
  and overlay for p5/C2/SVG. The schema change is dual-shipped through the
  dated migration and probe-guarded setup manifest; `schema.sql` remains frozen.
- C2 Interactive maps wrist movement to pointer movement and pinch to pointer
  down/up; zero-sustain theremin voices retrigger by semitone. Immersive local
  media is inlined before wall/srcdoc rendering. Collections may provide one
  opt-in room hand-navigation controller but never per-tile inference.
- `docs/piece-surface-parity.md` is the maintained matrix for capabilities and
  deliberate exclusions across regular, Light, Heavy, downloaded, and
  collection surfaces.

### Verification

- `php tests/art-piece-generation.php` — **Passed: 153, Failed: 0**
- `php tests/three-runtime-consistency.php` — **Passed: 129, Failed: 0**
- PHP and JavaScript syntax checks passed for the modified controllers, views,
  shared runtime, immersive runtime, sonic controller, and embed wrapper.
- `php scripts/setup-database.php --yes` completed twice against the configured
  database. The camera-placement schema probe reported already applied on both
  passes; the three repeat-safe data normalization steps produced the same
  aligned result on the second pass.

## 2026-07-11 — Immersive Camera: Gallery-Wall Projection + Universal Opacity + Export Parity

### Decision

- **Gallery-wall projection.** The immersive gallery-room mounts (p5, plain
  C2, SVG — and mounted interactive C2) now implement the camera view by
  projecting the visitor's mirrored feed onto the room's back wall behind
  the framed art (`createGalleryWallCameraController()` in
  immersive-gallery.js), chosen over a screen-space overlay (the room is
  all WebGL; there is no DOM surface) and over scene-background replacement
  (only visible at the room's periphery). Toggle-off restores the wall
  material exactly. This fixes the orphaned "Piece controls" chevron on
  `/immersive/pieces/{id}` for those engines — `mountGalleryPiece()` now
  returns a `getPieceInteractionController` with `supportsCameraBackground`.
- **Opacity everywhere** (supersedes the earlier 2D-only scoping):
  `camera_opacity` now equals `camera_view` in the capability contract.
  Three.js/A-Frame (regular, immersive, exports) replace the opaque
  `scene.background = VideoTexture` swap with a mirrored, camera-attached
  blended quad (`createCameraBlendQuadHooks()` /
  `piece_export_camera_blend_quad_members()` /
  `createCameraBlendQuadController()`); at the default opacity 1.0 it looks
  identical to the old behavior, and the slider now blends. The 2D DOM
  overlay keeps its 0.35 default; the `creatr-sound-camera-bg-state`
  message carries the hook's current opacity so sliders initialize to the
  surface's real default. The immersive toolbar gained the opacity row.
- **Exported immersive ZIP parity.** `piece_export_immersive_document()`
  now passes `camera_view`/`hand_control` to its toolbar and
  `cameraOverlayAllowed`/`handControlAllowed` to `setupImmersiveStageChrome`
  — previously even Three/A-Frame immersive exports had no camera control
  despite working live. Immersive ZIPs already bundle
  sonic-controller.js/Tone.js unconditionally and MediaPipe when
  `hand_tracking || hand_control`; unchanged.
- **Collections stay camera-free** (reaffirmed): the exhibit-wall multiplex
  and collection ZIPs keep their deliberate exclusion (no getUserMedia
  prompts on unfocused tiles, no per-tile inference).

### Verification

- `php tests/art-piece-generation.php` — **Passed: 153, Failed: 0**;
  `php tests/three-runtime-consistency.php` — **Passed: 128, Failed: 0**
  (contract assertions updated: camera_opacity == camera_view; export
  bootstraps assert the blended-quad members).
- Browser (mocked `getUserMedia` with a synthetic canvas stream, since the
  automated pane blocks real capture): piece 105 (p5 gallery room) — panel
  opens with working Camera view; feed projects mirrored onto the back wall
  behind the framed art; opacity slider (initialized 100) blends toward the
  room color; toggle-off restores the beige wall exactly. Piece 109
  (camera-only A-Frame, the original complaint case) — immersive panel
  shows Hand control + Camera view + opacity; the blended quad renders the
  mirrored feed behind the scene objects and the slider blends it; the
  regular view for the same piece shows the same rows with no sound toggle,
  and the slider drives the in-iframe quad (verified opacity 0.4 landed on
  the quad material) with no audio present.
- Real-device camera capture was not exercisable in the automated pane;
  live video was verified through the synthetic stream, which drives the
  identical code path after `getUserMedia`.

## 2026-07-11 — Default Camera Overlay for 2D Piece Modes

### Decision

- P5.js, plain C2.js, and SVG pieces expose the visitor-activated camera
  overlay by default; explicit author Off values remain authoritative.
- Existing NULL versions in those three modes were backfilled to
  `camera_overlay = 1` through both a dated migration and the probe-guarded
  setup manifest. New versions resolve a blank authoring value through the
  same engine-aware default.
- C2 Interactive, Three.js, and A-Frame retain their existing NULL behavior;
  the migration does not touch them.
- In regular view, Camera view approval and Camera opacity remain together in
  the existing Piece controls menu. Camera access is never automatic and still
  begins only after the visitor presses Show camera.

### Verification

- Configured database: piece 105 now has `camera_overlay = 1`; current p5
  (27), plain C2 (24), and SVG (14) pieces are On, while interactive-engine
  NULL states remain unchanged.
- `php tests/art-piece-generation.php` — **Passed: 153, Failed: 0**
- `php tests/three-runtime-consistency.php` — **Passed: 128, Failed: 0**

### Memory checkpoint

- Confirmed and recorded in MEMORY.md: P5.js, plain C2.js, and SVG camera
  overlays default On but remain visitor-activated and author-disableable;
  camera approval and opacity share the regular-view Piece controls menu.
- No DESIGN.md entry proposed: this extends an established control pattern and
  does not introduce a new aesthetic preference.

## 2026-07-11 — Mobile-Safe Piece Download Controls

### Decision

- Regular live piece pages now place PNG capture and ZIP controls in a compact,
  safe-area-aware upper-left canvas overlay. The old action-row download links
  and obstructive mobile fullscreen bottom bar were removed; View Immersive
  remains below the canvas and the existing fullscreen toggle exits fullscreen.
- Live immersive pieces retain standalone PNG capture and use a ZIP menu with
  the same downloader-narrowable Keyboard and Hand-tracking choices. The final
  ZIP action preserves the existing `dl_voices` contract and adds immersive
  view state at activation time.
- Downloaded/offline indexes remain PNG-only. ZIP selection is a live-server
  concern; an already-downloaded artifact does not regenerate itself.
- Mobile chrome uses 44×44px minimum touch targets. Menus support outside-tap
  dismissal, Escape dismissal with focus restoration, and viewport-safe sizing.
- The mic, camera theremin, hand-control, camera-background, MediaPipe, shared
  camera, and gesture-bridge implementations were not modified.
- Follow-up: PNG capture busy state changes only `aria-busy`, `aria-label`, and
  `disabled`; it never replaces button contents. This prevents the camera SVG
  from being deleted when capture completes.

### Verification

- `php tests/three-runtime-consistency.php` — **Passed: 127, Failed: 0**
- `php tests/art-piece-generation.php` — **Passed: 143, Failed: 0**
- Browser verification at 390×844 and 412×915 confirmed no horizontal overflow,
  44×44px controls, fullscreen persistence without a bottom bar, both ZIP
  checkboxes, and all four `dl_voices` URL combinations.

### Resolved memory checkpoint

- The proposed PNG-only/offline limitation was rejected and replaced in
  MEMORY.md by the confirmed cross-surface parity rule from 2026-07-12.
- No DESIGN.md Observed Taste entry proposed: this was a responsive usability
  correction using established immersive chrome, not a new aesthetic signal.

## 2026-07-11 — Corrections to the Camera Overlay / Interact Tab Implementation

### Decision

Rectified defects introduced while implementing the camera overlay feature
(tasks 6–7 of the approved plan were executed by another agent and reviewed
here). The corrections, each now covered by tests:

- **sonic_params fabrication reverted.** `resolveSonicParamsFromPost()` had
  been changed to materialize `['enabled' => false]` (plus default-checked
  voices) for pieces with no sound design, so any admin save turned a silent
  piece into a "sound" piece (piece 108 showed the full sound panel and played
  idle notes). Restored the "never fabricate; only mutate an existing block"
  contract, made the sound-playback checkbox render only when sonic_params
  exists, and added `sound_playback_present` / `sonic_extras_present` markers
  so a save submitted from a form that never rendered those fields preserves
  stored values instead of reading absence as "off".
- **Data cleanup.** `docs/migrations/2026-07-11-null-fabricated-sonic-params.sql`
  (+ probe-guarded setup-database backfill) NULLs sonic_params rows lacking
  tempo/scale/instrument — the fabricated signature; real AI sound designs
  always carry all three.
- **Hand control unified and made standalone.** Single contract rule:
  `hand_control = steerable engine (three/aframe/c2_interactive) AND
  (hand_tracking voice OR camera_view) AND admin checkbox (default true —
  now consistent across validator, UI, and contract; it previously defaulted
  false in the validator only)`. The live runtime now honors it: pieceContext
  carries `handControl`, sonic-controller's `enableHandControl()` accepts
  `opts.allowHandControl`, and sound-less pieces get a silent engine (audio
  can never enable on them — `ensureEnabled()` refuses) so camera steering
  and the device-tilt fallback work with no sound design, live, immersive,
  and in exports.
- **`sound` capability centralized.** The contract itself returns
  `sound=false` for an empty sonic block (and gates keyboard/microphone on
  it); callers no longer re-derive that rule.
- **Export/live divergence closed.** MediaPipe assets bundle when
  hand_tracking OR hand_control is offered (camera-only steerable pieces get
  a working "Steer the piece" offline); collection exports force hand_control
  off alongside hand_tracking so collection ZIP sizes stay bounded; the
  export camera toggle and pagehide path acquire/release through the shared
  static `CreatrSonicController.cameraFeed` consistently.
- **Organization.** The four near-verbatim DOM overlay/compose JS copies were
  deduplicated into `piece_export_dom_camera_overlay_script()` (piece-runtime
  keeps its single live twin, `createDomCameraOverlayHooks()`); stale
  "plain c2 has no sound" comment fixed; unused `$generationMode` parameter
  dropped from `piece_camera_overlay_enabled()`.
- **Interact tab layout.** Hand-tracking (a sound voice) lives in "Public
  sound controls"; "Public camera controls" holds only the hand-control
  checkbox; both render only for pieces with a sound design (their values
  persist in sonic extras). Sound-less pieces see an explanatory hint —
  their camera permission lives on the Metadata tab and hand control follows
  it automatically.

### Verification

- `php tests/art-piece-generation.php` — **Passed: 144, Failed: 0**
- `php tests/three-runtime-consistency.php` — **Passed: 128, Failed: 0**
  (new contract assertions: camera-only three/aframe/svg, explicit-Off with
  hand-tracking, legacy NULL equivalence)
- Note: the two 2026-07-11 entries below were written by the other agent;
  where they describe the fabrication payload or the always-on camera
  fieldset as decisions, this entry supersedes them.

## 2026-07-11 — Capability-Driven Live/Downloaded Piece Parity

### Decision

- Added `piece_sound_capability_contract()` as the engine/configuration source
  for supported sound and camera controls instead of independently gating the
  live and downloaded panels.
- Downloaded C2 Interactive pieces now expose the in-panel Sound switch, hand
  steering, Camera view, adjustable camera opacity, and the already-bundled
  keyboard/theremin/microphone controls.
- C2 Camera view is a mirrored, pointer-transparent video overlay at 35%
  default opacity. It does not alter the canvas bitmap, aspect lock, pointer
  coordinates, or generated rendering loop.
- PNG capture explicitly composes an active C2 camera overlay into the saved
  image. Camera frames otherwise remain local and ephemeral.
- The shared sonic controller, MediaPipe inference, microphone graph, theremin,
  and camera-stream ownership implementations were not modified.

### Verification

- `php tests/three-runtime-consistency.php` — **Passed: 128, Failed: 0**
- `php tests/art-piece-generation.php` — **Passed: 144, Failed: 0**
- Generated and served a hand-enabled piece 110 ZIP. At 390×844 and 412×915,
  the panel exposed Sound, instruments, Keyboard, Hand-tracking, Hand control,
  Camera view, and Microphone without horizontal overflow.
- The automated browser environment declined camera activation; live video was
  therefore verified structurally and through generated-bundle/runtime tests,
  not by accepting a real camera stream.
- Follow-up parity audit found the downloaded document's own screenshot button
  bypassing `__creatrComposeCapture`; all exported PNG paths now invoke the
  composition hook before validation and encoding. The engine matrix is locked
  by tests for C2 Interactive, Three.js, A-Frame, p5, plain C2, and SVG.

### Memory checkpoint supersession

- The earlier pending proposal that described offline exports as permanently
  PNG-only/limited is superseded by this parity decision and must not be added
  to MEMORY.md unchanged.

## 2026-07-11 — Restored Cross-Browser Theremin Tracking, Hand Controls, and Live Microphone

### Decision

Fixed cross-browser issues in `sonic-controller.js` that caused crashes and failures in hand-tracking (theremin/hand controls) and microphone features across Chrome on ChromeOS (Chromebook), Android, MacOS, and Safari on iOS:

- **Zero-Dimension Video Protection**: Added a guard `if (handVideoEl.videoWidth === 0 || handVideoEl.videoHeight === 0) return;` at the beginning of `handFrameStep()` to prevent MediaPipe's `detectForVideo` and canvas `drawImage` from throwing crashes when the video element/camera is in its initial warmup state.
- **Strictly Monotonic Timestamps**: Ensured that the timestamp passed to `detectForVideo` is strictly increasing (`timestamp > lastHandTimestamp`), resolving WebGL/WASM and MediaPipe exceptions due to timer precision limitations and frame-drops across platforms.
- **Unified Microphone Connection via Tone.connect**: Replaced the custom native `source.connect(target)` logic with `Tone.connect(chainTail, destination)` across the entire microphone effects chain and destination Volume bus. This eliminates browser console TypeErrors caused by trying to connect native `MediaStreamAudioSourceNode` directly to Tone.js node wrappers.

### Verification

- `php tests/three-runtime-consistency.php` — **Passed: 126, Failed: 0**
- `php tests/art-piece-generation.php` — **Passed: 143, Failed: 0**
- Verified that all automated runtime checks and generation templates continue to build and function correctly.

## 2026-07-09 — Completed WASD decoupling for A-Frame in immersive views and exports

### Decision

The 2026-07-10 entry below asserted that WASD keys were decoupled from camera movement across all piece types, including immersive galleries and downloaded ZIP files. Review showed that A-Frame pieces in the immersive VR view (`/immersive/pieces/{id}` and collection exports) were still relying on A-Frame's default `wasd-controls`, which moves the camera on W/A/S/D — the same keys used for piano-note input when sound is enabled.

To close the gap:

- Added a `disableAFrameWASD()` helper to `public/assets/js/immersive-gallery.js` that intercepts the `wasd-controls` component prototype and ignores `KeyW`, `KeyA`, `KeyS`, and `KeyD` events.
- Wired the shim into `loadAFrameRuntime()` so it runs both when A-Frame is already present and immediately after the `aframe.min.js` script finishes loading.
- Strengthened `public/assets/js/piece-runtime.js` by calling `disableAFrameWASD()` inside `bootAFrame()`'s `script.onload` callback, ensuring the shim is applied after A-Frame is actually available rather than only at module parse time.
- This automatically covers immersive/collection ZIP exports, because `piece_export_patched_immersive_gallery_source()` in `public/app/helpers/piece-render.php` reads directly from `immersive-gallery.js`.
- Added regression tests in `tests/three-runtime-consistency.php` verifying that both runtimes' keyboard navigation maps only Arrow keys and that the A-Frame WASD disable runs after A-Frame loads.

Camera movement remains arrow-key-only across regular views, immersive VR views, and all download bundles.

### Verification

- `php tests/three-runtime-consistency.php` — **Passed: 110, Failed: 0**
- `php tests/art-piece-generation.php` — **Passed: 136, Failed: 0**
- `php tests/art-piece-ordering.php` — **Passed: 4, Failed: 0**

## 2026-07-09 — Defensive fixes for C2 interactive file:// security warning and empty resource URLs

### Decision

Investigated the Safari/WebKit warning in downloaded C2 interactive pieces:

`Unsafe attempt to load URL file:///.../index.html from frame with URL file:///.../index.html. 'file:' URLs are treated as unique security origins.`

Static inspection of the failing download (`/Users/Fornesus/Downloads/3d-unified-minimax-m3-c2js-interactive (2)/`) found no iframe, no empty `src`/`href`/`url()`, and no empty `runtime.loadImage()` calls in the bundled runtime or the piece's own `scripts/piece.js`. The warning's "from frame" phrasing is WebKit's generic message when a `file://` document tries to load itself as a subresource, which can happen from an empty/self-referential resource URL anywhere in the asset graph.

Because the actual production database credentials in `.env` point to a remote host, I did not connect to it to inspect the saved version row for piece 110. Instead, I added defensive guards that protect every engine and every export path from this class of bug:

- **`public/app/helpers/art-piece-generation.php`** `validate_art_piece_media_references()` now rejects:
  - Empty `src`, `href`, and `xlink:href` attributes in HTML.
  - Empty `url()` references in CSS.
  - Empty literal URLs passed to `p5.loadImage()`, Three.js `TextureLoader.load()` / `.load()`, and `runtime.loadImage()`.
  These checks run at generation/validation time so an AI-generated draft with an empty resource URL fails preflight instead of reaching a download.

- **`public/app/helpers/piece-render.php`** export C2 bootstrap `loadImage()` now guards against empty/non-string `src` at runtime, returning a rejected Promise and surfacing a clear error instead of letting the browser resolve an empty URL to `index.html`.

- **`public/app/helpers/piece-render.php`** now strips `sourceMappingURL` comments from every vendored runtime file copied into an export (`piece_export_strip_source_maps()` applied via `piece_export_runtime_source_file()`). This removes a separate class of `file://` warnings caused by browsers trying to load missing `.map` files such as `Tone.js.map`.

- Updated `piece_export_runtime_files()`, `piece_export_immersive_runtime_files()`, `piece_export_mediapipe_hands_runtime_files()`, and the non-immersive sonic runtime injection in `piece_export_build_manifest()` to route vendor sources through `piece_export_runtime_source_file()` so the source-map stripping is applied consistently.

### Impact

- All future AI-generated code with empty resource URLs will fail validation with a repairable error message.
- Existing downloads that happen to pass empty URLs will now surface a clear runtime error instead of a cryptic WebKit security warning.
- Exported bundles no longer reference missing source maps, removing unrelated `file://` console noise.

### Verification

- Static inspection of the reported failing download confirmed no iframe or obvious empty URL in the runtime or `scripts/piece.js`.
- Generated a fresh C2 interactive test bundle and confirmed:
  - `runtime/tone/Tone.js` contains zero `sourceMappingURL` references.
  - `runtime/c2/c2.min.js` contains zero `sourceMappingURL` references.
  - The export `loadImage()` guard string is present in `index.html`.
- `php tests/three-runtime-consistency.php` — **Passed: 110, Failed: 0**
- `php tests/art-piece-generation.php` — **Passed: 136, Failed: 0**
- `php tests/art-piece-ordering.php` — **Passed: 4, Failed: 0**

## 2026-07-10 — Fixed SyntaxError in offline bundle styles; aligned sound controls and visual piano keys state

### Decision

Implemented fixes to resolve the syntax error on offline bundle download pages, and improved the layout, alignment, and responsiveness of the sound control buttons:

- **Syntax Error in style block**: Fixed `Uncaught SyntaxError: Invalid or unexpected token` inside generated offline `index.html` files. The issue was that PHP's heredoc string compiled `\n` to a literal newline byte (`0x0A`), which JavaScript single-quoted strings cannot legally contain. Replaced the concatenated single-quoted style string with a JavaScript template literal (using backticks) which natively supports multi-line newlines.
- **Visual Piano Key Pressed State**: Integrated a callback in `piece-runtime.js`'s standalone piano key listener so that physical keyboard key presses correctly toggle the `.is-pressed` state class on visual white/black keys, matching the host page's behavior. Injected matching `.runtime-key-white`/`.runtime-key-black` hover and pressed styles to `document.head` in `piece-runtime.js`.
- **Sound Control Buttons Alignment**: Grouped the sound toggle and settings trigger buttons into a single flex container row in `pieces/show.php` and `piece-runtime.js`, matching the layout of the downloaded offline version. Enlarged the settings trigger chevron icon to `16x16` (up from `12x12`) for improved clickability/mobile responsiveness, and allowed the dropdown panel to flow naturally rather than using complex absolute calculations.
- **WASD Decoupled from Movement**: Decoupled W, A, S, D keys from keyboard/camera movement controls across all piece types (Three.js and A-Frame) for both online previews and downloaded ZIP files. Removed WASD mapping from Three.js bootloaders and decoupled A-Frame's built-in `wasd-controls` component by intercepting its prototype event handlers synchronously at boot time. Movement is now safely restricted to arrow keys, preventing camera drift when physical keyboard keys are played.

### Verification

- `php tests/art-piece-generation.php` — **Passed: 136, Failed: 0**
- `php tests/three-runtime-consistency.php` — **Passed: 105, Failed: 0**
- Verified that generated offline bundle HTML files contain valid template literal backticks in their style blocks and load without console SyntaxErrors.

## 2026-07-09 — Immersive screenshot button, single-item download simplification, ZIP label, fullscreen click-through fix

### Decision

Follow-up UX fixes to the immersive VR views and regular piece view, prompted
by a user review of the just-shipped GLTFLoader export fix on `/pieces/113`:

- **Immersive screenshot button (web + offline export)**: the "Download PNG"
  action was previously folded into the immersive toolbar's "Open download
  menu" dropdown, requiring an extra click and not matching the regular
  view's own always-visible screenshot button. Added a `screenshot_action`
  option to the shared `immersive_stage_toolbar_markup()` helper
  (`public/app/helpers/immersive-chrome.php`) that renders a standalone
  camera-icon button in the toolbar's left group, next to (not inside) the
  download control. Wired into all 4 call sites: live single-piece
  (`public/app/views/immersive/piece.php`), live collection
  (`public/app/views/immersive/collection.php`), and both offline export
  documents (`piece_export_immersive_document()` and
  `collection_export_document()` in `public/app/helpers/piece-render.php`).
- **Single-item download menu → direct button**: once PNG moved out, the
  remaining download dropdown in the live views only ever holds one item
  ("Download ZIP"). A one-item menu is an unnecessary extra click, so
  `immersive_stage_toolbar_markup()` now renders a single `download_items`
  entry as a plain icon button/link directly, only falling back to the
  dropdown+menu pattern when there are 2+ items. (Offline exports never had
  a ZIP item in the first place — a standalone export can't re-download
  itself — so their download control is just the screenshot button now, no
  dropdown at all.)
- **"Download Piece" → "Download ZIP"**: renamed for clarity across
  `public/app/helpers/public-copy.php` (`download_piece_label` default +
  admin field label) and the JS-built gallery full-view overlay
  (`public/assets/js/immersive-gallery.js`).
- **Fullscreen click-through bug (regular `/pieces/{id}` view)**: entering
  the CSS-fallback fullscreen overlay (`piece-fullscreen.js`, used when the
  native Fullscreen API is unavailable/blocked) left the site header nav and
  footer both visibly and functionally on top of/reachable through the
  piece. Root cause, found via direct DOM hit-testing
  (`document.elementFromPoint`) rather than trusting screenshots (a
  screenshot-tool artifact initially pointed at the wrong fix): `<header>`
  (z-index:30), `<main>` (z-index:1), and `<footer>` (z-index:1) are sibling
  stacking contexts under `<body>`; `<footer>` wins the DOM-order tiebreak
  against `<main>`, and `<header>` beats it outright — no z-index raise
  *inside* `<main>` (where `.piece-stage-fullscreen` lives) could ever
  escape that. Fixed in `public/assets/styles.css` by raising `<main>`'s own
  z-index to 9600 while `body.piece-fullscreen-locked`, so its entire
  subtree (including the fullscreen overlay) paints above both siblings;
  also hides the floating `.theme-toggle` button (z-index:9000, a
  `<body>`-level sibling that isn't inside any stacking-context-forming
  ancestor) outright during fullscreen as a belt-and-suspenders measure.
  Verified live: footer/header link coordinates now hit the fullscreen
  overlay instead of the underlying page elements.
- **Reverted**: a same-session attempt to also add a standalone screenshot
  button to the regular view's *live* canvas (top-left, mirroring the
  top-right sound/fullscreen icons) was reverted after user review — the
  regular view already has a working "Download PNG" button
  (`.piece-fullscreen-bar` / `.piece-action-row` in
  `public/app/views/pieces/show.php`), making the new button redundant. The
  regular view's *downloaded/exported* bundle keeps its existing screenshot
  button (`piece_export_screenshot_overlay_*()`, unchanged) — only the live
  iframe addition (`piece_render_document()`) was removed, along with the
  now-unused `$position`/`$includeFullscreenButton` parameters those
  functions had gained to support it.

### Verification

- `php tests/art-piece-generation.php` — **Passed: 136, Failed: 0**.
- `php tests/three-runtime-consistency.php` — **Passed: 105, Failed: 0**.
- Verified live via browser automation on the local PHP dev server
  (`127.0.0.1:8080`): immersive standalone screenshot button renders and
  responds to clicks (web + offline export markup checked directly); the
  single-item download control is a plain button with no dropdown; the
  regular view's fullscreen overlay now blocks clicks to header/footer
  (confirmed via `elementFromPoint`, not just visually); the regular view's
  live canvas screenshot button was confirmed removed while the export
  bundle's own screenshot button was confirmed still present.

## 2026-07-09 — Fixed broken GLTFLoader in direct-open Three.js exports; added export syntax guard

### Decision

A user reported that downloading the Three.js piece at `/pieces/113` (both the
regular and immersive VR view downloads) and opening the exported `index.html`
via `file://` threw `Uncaught SyntaxError: Unexpected token 'export'` in
`GLTFLoader.global.js`, followed by `TypeError: THREE.GLTFLoader is not a
constructor`. This affected only the download/export path — the live CDN
rendering path (`piece_render_document()` / CDN-mode `piece_export_document()`)
was never affected.

Root cause: `piece_export_gltfloader_global_source()` in `piece-render.php`
(added in the "GLB/GLTF asset fidelity" decision above) converts the vendored
ES-module `GLTFLoader.js`/`BufferGeometryUtils.js` into a classic global
script, but only rewrote each file's *leading* `import` and *trailing*
`export { ... };` block. It missed three **mid-file** `export function`
declarations in `BufferGeometryUtils.js`, which leaked through verbatim and
crashed the whole classic script at parse time — so `window.THREE.GLTFLoader`
never got assigned.

Fixing that surfaced a second, previously-masked bug: once the SyntaxError was
gone, the same file threw `Identifier 'BufferAttribute' has already been
declared`, because `BufferGeometryUtils.js` and `GLTFLoader.js` both
destructure overlapping THREE symbols into the same shared script scope via
`const`.

Fix (in `public/app/helpers/piece-render.php`):

- Added `piece_export_strip_module_syntax()` — strips mid-file
  `export function`/`export const`/`export class` generically, reused across
  all three `*_global_source()` conversion functions (three.js, OrbitControls,
  GLTFLoader), not just the specific gap found today.
- Added `piece_export_assert_no_module_syntax()` — a fail-loud guard run after
  conversion in each of those three functions that throws `RuntimeException`
  if any bare `export`/`import` keyword survives, so a future upstream
  Three.js file-shape change fails at generation time (server-side) instead of
  shipping a silently-broken download.
- Changed the `const {...} = window.THREE;` leading-import rewrites in
  `piece_export_gltfloader_global_source()` to `var`, since
  `BufferGeometryUtils.js`'s and `GLTFLoader.js`'s converted sources share one
  function scope and both declare overlapping identifiers (e.g.
  `BufferAttribute`, `toTrianglesDrawMode`) — `var` tolerates the harmless
  redundant re-declaration where `const` does not.
- Added `<link rel="icon" href="data:,">` to all three export document
  templates (regular, immersive, collection) as a low-confidence mitigation
  attempt for a second, separately-reported console warning (`Unsafe attempt
  to load URL file:///.../index.html from frame with URL
  file:///.../index.html`) — no application code path was found to explain
  that warning after exhaustive static search; this is a cheap, safe,
  testable guess (implicit favicon-fetch under `file://`), not a confirmed
  fix. Needs live-browser confirmation.

### Verification

- `php tests/art-piece-generation.php` — **Passed: 136, Failed: 0** (added a
  new execution-level test: extracts the generated `*.global.js` files from a
  real export bundle and runs `node --check` on each — the existing tests only
  asserted on generated PHP text and never executed the JS, which is why this
  shipped undetected. Also added a direct unit test for the new guard
  function.)
- `php tests/three-runtime-consistency.php` — **Passed: 105, Failed: 0**
  (no regressions).
- Reproduced the original bug against the pre-fix code (confirmed it throws
  the exact reported `SyntaxError`), then confirmed the fix resolves it: ran
  the actual generated `three.global.js`/`GLTFLoader.global.js`/
  `OrbitControls.global.js` from a real export bundle in a Node `vm` sandbox —
  `THREE.GLTFLoader` is a function and `new THREE.GLTFLoader()` succeeds.
  Repeated for the immersive VR view bundle with the same result.

## 2026-07-09 — GLB/GLTF asset fidelity and offline GLTFLoader export support

### Decision

Model uploads are treated as authored visual assets, not just geometry. A
generated Three.js piece that loads a GLB/GLTF from `/media/{id}` must preserve
the loaded model's embedded materials, textures, UVs, transparency, vertex
colors, and material color data by default. Generated code may transform,
scale, rotate, animate, frame, light, and set shadow flags on the loaded model,
but it must not replace loaded mesh materials with new `THREE.Mesh*Material`
instances unless a future explicit restyling workflow is designed.

Implementation:

- Updated `art_piece_model_capability_prompt('three')` with the material
  preservation contract.
- Added a narrow Three.js preflight guard that rejects GLB/GLTF loader code
  which traverses a loaded `/media/{id}` model and assigns replacement
  `THREE.MeshBasicMaterial`, `MeshStandardMaterial`, `MeshPhongMaterial`,
  `MeshLambertMaterial`, `MeshPhysicalMaterial`, `ShaderMaterial`, or
  `RawShaderMaterial` instances to loaded mesh `.material`.
- Vendored Three `0.160.0` `GLTFLoader.js` plus its required
  `BufferGeometryUtils.js` helper under `public/assets/vendor/piece-runtime/three/`.
- Regular ZIP exports now load `runtime/three/three.global.js`,
  `runtime/three/GLTFLoader.global.js`, and
  `runtime/three/OrbitControls.global.js` as local classic scripts, with
  `window.THREE.GLTFLoader` attached before generated code runs.
- Immersive and collection ZIP exports include both module and classic-global
  GLTFLoader runtime files. The classic immersive runtime uses
  `window.GLTFLoader` instead of a dynamic `import()`/Blob fallback so
  direct-open `file://` exports avoid unique-origin failures.
- CDN-backed standalone Three exports import `GLTFLoader` from the existing
  `three/addons/` import map and expose it on the instrumented `THREE` object.

Existing data repair:

- Repaired art piece `113`, version `257`, only because the stored code still
  matched the known bad pattern: it loaded `/media/194`, traversed
  `gltf.scene`, and replaced each mesh material with a new gray/white
  `MeshStandardMaterial`.
- The repair removed only that destructive replacement block and kept the
  model's embedded material intact, while preserving scene setup, background
  objects, animation, camera, scale, and all unrelated generated code.

### Verification

- `php tests/art-piece-generation.php` — **Passed: 134, Failed: 0**
- `php tests/three-runtime-consistency.php` — **Passed: 105, Failed: 0**
- Temporary local PHP server on `127.0.0.1:8081` returned `HTTP/1.1 200 OK`
  for `/pieces/113`; server was stopped after verification.

## 2026-07-09 — Unmute preview button, metadata sound toggle, and refinement prompt requirement fix

### Decision

Implemented fixes and features to resolve the sound previewing, metadata sound toggles, empty refinement prompts during sound-only refinement, and cleaned up pre-existing consistency test failures:

- **Refinement Acceptance Error**: Allowed an empty visual refinement prompt if a sound-only refinement took place. Automatically falls back to generating a descriptive prompt: `Update sound design: [feel]`.
- **Sound Toggle Metadata Switch**: Added an `Enable sound playback on this piece` checkbox under the Metadata tab in `form.php`, visible only if sound is associated with the piece. Stored as an `enabled` boolean within the `sonic_params` JSON.
- **AI Refinement Preview Audio Parsing**: Correctly parsed JSON strings returned from the server into objects on the client-side so the sound controller initializes correctly. Hides the unmute button when disabled.
- **Public and Immersive Surfaces Sound Disablement**: Disabled sound action buttons, synth initialization, and export payloads if `enabled` is `false` inside the piece's `sonic_params`.
- **Runtime Consistency Test Suite Fixes**: Updated assertions in `tests/three-runtime-consistency.php` to align with the new engine-less sound architecture and matched the refactored gyroscope helper names (`createSharedGyroController`, `requestCalibration`, `calibrateGyroToCurrentView`).
- **Domain Scoping Preservation on Retry**: Integrated an explicit `purpose_domain` property inside the client's `basePayload` sent from `form.php`. This guarantees the server respects the sound-only partition across all retry attempts (such as "Request stronger changes" where visual prompts are empty but feedback text is appended to the request prompt). Sound-only instruction overrides now preserve the feedback instruction.
- **Layout Link Relocation**: Moved the "Setup Checklist" header link in `layout.php` into the main sidebar navigation panel to prevent accidental misclicks.

### Verification
- Checked syntax across all changed PHP and view files.
- Run `php tests/three-runtime-consistency.php` — **Passed: 105, Failed: 0** (all tests passed).
- Run `php tests/art-piece-generation.php` — **Passed: 126, Failed: 0** (all tests passed).

## 2026-07-09 — AI Refine purpose-domain partition: original prompt is context, not the goal; regen inherits lineage

### Decision

Sound-only AI Refine on `/admin/pieces/{id}/edit` was crashing with the
provider error `"Cannot read 'image.png' (this model does not support
image input)"` within ~10s. Investigation showed the application code
never attaches image input at all — `AiProviderClient::generate()` is
strictly text-only across every transport (the only image-attaching
method, `describeImage()`, is the alt-text path, separate from refine).
The proximate cause was the agentic provider proxy auto-resolving
`image.png` referenced in a piece's stored original creative prompt,
which was still being sent to a text-only model even in sound-only mode —
because the code only quarantined the visual *code* (HTML/CSS/JS blocks)
in sound-only refine, not the original creative *prompt* (which still
held the reference).

The real underlying principle — which the user named and which this fix
implements — is **per-domain purpose partition**, summarized as:

> When ONE refinement direction is filled, ONLY that direction is in
> scope — the other domain's content is context that must not change.
> When BOTH are filled, only then may both change.

Applied to refine:
- Replaced the binary `$soundOnly` flag with a 3-state `$purposeDomain`
  (`'visual' | 'audio' | 'audio_visual'`) on both
  `art_piece_refine_user_prompt()` and `art_piece_refine_repair_prompt()`
  in `public/app/helpers/art-piece-generation.php`.
- Every refine request now opens with an explicit
  `### PURPOSE OF THIS REFINEMENT` header declaring which domain is IN
  SCOPE and which is OUT OF SCOPE and must not change, so the model — and
  any tool-using proxy layer in front of it — understands scope
  unambiguously regardless of any other context included.
- The original creative prompt is now labeled **CONTEXT** ("for reference
  only — the directive is the PURPOSE above; do not treat this prompt as
  the goal of this refine"), not "stay true to it," in every mode. This
  applies to visual-only and audio+visual refine too, per the user's
  framing ("prior prompts need to be contextualized as context, rather
  than the goal").
- In audio-only mode, the original creative prompt is additionally run
  through a new `art_piece_elide_out_of_scope_refs()` helper that
  neutralizes bare file-name references (`image.png`, `/image/N`,
  model file extensions, etc.) with a descriptive placeholder
  `[(visual asset reference elided; out of scope for this audio-only refine)]`
  (chosen over the quoted-literal form `backticked:image.png` per the
  user's preference — the descriptive form explicitly disclaims the
  reference as out of scope, which both an agentic proxy and a reasoning
  model interpret more reliably than a quoted token). Visual-only and
  audio+visual refine keep the original prompt text verbatim (visual
  assets are in scope in those modes).
- The outbound patch force-clear backstop in `refineAi()` (lines ~1904+
  in `PiecesAdminController.php`) keeps discarding any hallucinated
  html/css/js patches in audio-only mode — the inbound quarantine (no
  visual code shown to the model) and the outbound backstop (no visual
  patches accepted) form a two-sided guarantee that an out-of-scope
  domain cannot change.

Applied to regenerate (`/admin/pieces/generate/regenerate`):
- **Regenerate inherits its purpose_domain PURELY from its lineage —
  lineage is the only determinant** (per the user's explicit caveat:
  regeneration's lineage, whether from piece generation or from a prior
  refine, is the SOLE determinant of whether regeneration does visual,
  audio, or both — never recomputed from new user inputs at regenerate
  time, because regenerate only amplifies existing scope and never
  changes it).
- Two audio-lineage constants are now captured at generation time into
  the pending-generation session (`storePendingGeneration`) and persisted
  in its `original` block: `sound_feel` (the prose the admin wrote at
  generate time, reused to re-emit sonic capability instructions on an
  audio-in-scope regenerate) and `sound_enabled_lineage` (a bool
  marking that this generation was an audio+visual generation, even if
  the model returned a null sonic block; null sonic_params would
  otherwise obscure the audio intent that the lineage must preserve).
  These render as read-only hidden inputs in `generate-preview.php` and
  pass through unchanged in `buildRegeneratePayload` to the regenerate
  endpoint, which derives `purposeDomain` purely from them.
- For generation lineage the visual domain is ALWAYS in scope (pieces
  MUST have a visual prompt; the sound prompt is the only optional
  domain). So generation lineage yields `'audio_visual'` or `'visual'`
  — never `'audio'` (sound-only lineage from generation is impossible;
  the same arch will accommodate a future refine-lineage regenerate flow
  where `'audio'` (sound-only refine) lineage would inherit untouched).
- The regenerate instruction is now lineage-aware: audio+visual lineage
  rebuilds visuals AND sound; visual-only lineage rebuilds visuals and
  forbids the model from producing sound. Sonic capability instructions
  are appended to the system prompt only when the lineage placed audio
  in scope (parity with `refineAi()`), ended a silent drop where
  regenerate previously produced visual-only output for a sound-enabled
  generation.
- The regenerated sonic_params (or `null` when visual-only lineage)
  persist into the pending preview's `current` block via
  `updatePendingGenerationCurrent()`, return in the JSON response, and
  `applyRegeneratedPreview` in `generate-preview.php` writes them back
  into the `sonic_params` hidden input BEFORE `renderPreviewDocument()`,
  so the preview iframe (which reads `currentSonicParams()` live from
  that input) actually surfaces the new instrumentation audibly.
  The save form already read this hidden input via
  `validate_art_piece_sonic_params($_POST['sonic_params'] ?? null)`, so
  the regenerated sound flows through unchanged to the persisted
  `art_piece_versions.sonic_params` column.
- Sonic-aware empty-patches check: visual-only lineage requires at least
  one visual patch (regenerate without change is not a valid outcome);
  audio+visual lineage accepts a regenerated sonic block alone as a valid
  regenerate (sound improved, visuals preserved).

### Behavior changes flagged per Rule 7 (both explicitly approved)

1. The original creative prompt relabeled as **context, not the goal**
   in EVERY refine mode (not just audio-only). Models may now treat the
   prior prompt with less deference in visual-only and audio+visual
   refine too.
2. Regenerate with audio+visual lineage now preserves or improves the
   sound design, where it previously silently dropped the audio lineage
   and produced visual-only output.

### Correction of a prior doc/code mismatch

Two prior DECISIONS.md entries (the 2026-07-08 sound continuation entry
and one above) claim sound is "Gated on `ai_pieces_sound`." That feature
flag does NOT exist anywhere in the PHP code (grep returned 0 matches).
Sound is actually gated only by `art_piece_sonic_params_supported()`, a
schema-column probe (true when `art_piece_versions.sonic_params`
exists) — there is no separate `ai_pieces_sound` feature flag
registered in `public/app/helpers/features.php` and no router feature
key for it. The two `ai_pieces_sound` mentions have been corrected
below; per AGENTS.md convention (sound stays gated by the schema probe
only, which is sufficient under the project's feature-flag rules), no
new flag is being introduced.

## 2026-07-08 — Sound continuation: regular-view + offline export parity, fixed toggle bug, exhibit-wall sonification

### Decision
Picked up a prior sound-feature plan that had run out of tokens mid-implementation.
Audited the working tree against the plan first rather than re-deriving it, then
finished the outstanding pieces:

- **A-Frame regular-view audio** (`piece-runtime.js`): wired
  `createPieceRuntimeAudioController` into `bootAFrame`'s scene `loaded` event,
  mirroring the existing Three.js wiring.
- **`/pieces/[id]` sound toggle**: added the missing parent-page button
  (`pieces/show.php`, styled to match the existing fullscreen toggle) and its
  postMessage wiring (`piece-fullscreen.js`), gated on `engine ∈ {three, aframe}`
  and `sonic_params` present. The iframe side (`piece-runtime.js`) already had a
  controller waiting for exactly this message but nothing was sending it.
- **Bug found and fixed**: `piece-runtime.js`'s audio controller unconditionally
  ran `toggleBtn.disabled = true` on first unmute even when `toggleBtn` is `null`
  (the normal case when a host page owns the button) — this threw and silently
  aborted the Tone.js load before it started. Now guarded like its `finally`
  counterpart already was.
- **Second, more consequential bug found and fixed**: `createAudioController`'s
  toggle-button lookup (`stageEl.querySelector('[data-immersive-sound-toggle]')`)
  could never succeed — `immersive_stage_toolbar_markup()` renders the toolbar as
  a *sibling* of `#immersive-stage`, not a descendant, so `querySelector` always
  returned nothing, no click listener was ever attached, and sound silently never
  worked in the immersive view *or* any export — despite the prior session's
  DECISIONS entries describing Phase 2 as "fully wired." Fixed by looking up the
  button from `document` instead (there is exactly one immersive stage per page).
  This one regression fix is what actually makes every surface below audible.
- **Offline export parity**: added a new `piece_export_sonic_script()` inlining a
  self-contained Tone.js controller + toggle button directly into
  `piece_export_document()` (bundle mode embeds Tone.js as a Blob URL — same
  technique already used for OrbitControls — so a sound-bearing standalone
  export needs no network). Immersive single-piece exports bundle
  `runtime/tone/Tone.js` and pass `sonicParams`/`sound_action` through to the
  mount calls and toolbar, reusing the live `createAudioController` path.
- **Exhibit-wall sonification (new — the inherited plan wrongly assumed this
  already existed)**: `mountExhibitWall` (the collection/exhibit thumbnail-grid
  view, live and exported) had zero audio wiring at all. Built it: only the item
  nearest the current camera focus sonifies; the controller is disposed and
  rebuilt via a new `computeFocusedSlotIndex()` helper whenever focus moves to a
  different item. Wired per-item `sonicParams` through
  `immersive/collection.php` (live) and `collection_export_piece_item_payload()`
  (export), with the sound toggle gated on any item in the collection having
  `sonic_params`.
- **Dead-code cleanup**: removed orphaned `sound_enabled`/`sound_feel` JS
  variable references in `form.php`/`version-form.php` left over from the
  already-completed removal of the manual per-version toggle, and simplified
  `PiecesAdminController::resolveSonicParamsFromPost()` to just preserve the
  current version's value, since no form can submit those fields anymore.
- **Volume boost (follow-up, after user testing reported "no audio at all")**:
  synth output was `-14dB` in all three implementations
  (`immersive-gallery.js`, `piece-runtime.js`, `piece_export_sonic_script()`).
  Verified with a real Web Audio `AnalyserNode` tapped onto `Tone.Destination`
  while driving synthetic keyboard movement (see Verification below) that this
  produced genuine but very quiet signal (~0.034 peak amplitude, ≈ -30 dBFS) —
  plausible under actual "no audio at all" over normal laptop speakers even
  though the trigger→signal pipeline was working correctly end to end. Raised
  to `-6dB` (≈2.5x amplitude) in all three call sites; re-measured under the
  same method at ~0.085 peak, matching the expected +8dB gain exactly.

### Scope corrections vs. the inherited plan
- Regular-view sound is Three.js/A-Frame only (other engines have no camera
  motion on that surface) — this was already correctly scoped in the working
  tree; the immersive view remains all-engines.
- The two DECISIONS entries below this one describing per-version manual sound
  toggles as current UI are superseded — that UI was already removed before
  this session started; generation and AI Refine are the only creation paths.

### Verification
- `php -l` on all touched PHP; `node --check` on `piece-runtime.js` and
  `immersive-gallery.js`.
- `php tests/art-piece-generation.php` — 126/126 passing (fixed the 2 stale
  assertions expecting the removed per-version toggle markup).
- `php tests/three-runtime-consistency.php` — 102/103 excluding 3 pre-existing
  gyro-function-rename failures unrelated to this work (confirmed failing on
  unmodified HEAD too); added assertions for A-Frame audio wiring, the
  `/pieces/[id]` toggle, the toggle-button scoping regression, export bundling,
  and exhibit-wall sonification.
- Browser (piece 112, a Three.js piece with real `sonic_params`): confirmed
  mute/unmute cycles correctly on `/pieces/112`, `/immersive/pieces/112`, the
  downloaded standalone bundle (`file://`-equivalent local server, zero network
  requests for Tone.js), and the downloaded immersive bundle. Exhibit-wall
  sonification verified via a standalone harness importing `mountExhibitWall`
  directly with fabricated multi-item data (no real collection with a
  sound-bearing piece was available to test against directly).
- Audibility (not just "did the code run"): monkey-patched the active
  synth's `triggerAttackRelease` to confirm real trigger calls fire while the
  camera moves (dispatched synthetic held-key events into the piece iframe),
  and tapped a Web Audio `AnalyserNode` onto `Tone.Destination.output` to
  confirm non-zero PCM samples actually reach the output graph — this is what
  caught the volume being too quiet after the toggle-wiring bugs above were
  already fixed and passing every state-flag check.

### Follow-ups (not fixed this session, out of scope)
- A brand-new (not-yet-saved) piece where AI Refine adds sound before the first
  "Save Changes" submit still loses that sound on save — the manual-toggle
  removal left no conduit for that specific edge case. Narrow enough that it
  wasn't fixed here; generation and refine-on-an-existing-piece are unaffected.

## 2026-07-08 — Tone.js Instrumentation Is Version-Level Piece Metadata

### Decision
Tone.js movement sonification for art pieces is stored on
`art_piece_versions.sonic_params`, not on the piece row. Generation,
manual editing, per-version editing, and AI Refine can all create or update
this metadata when the schema column `art_piece_versions.sonic_params`
exists (gated by `art_piece_sonic_params_supported()`, a probe of that
column — there is no `ai_pieces_sound` feature flag registered anywhere
in the PHP).
A sound-only change creates a new current version with unchanged visual code;
turning instrumentation off stores `NULL` for the new version.

The authored "Describe the feel" / "Tone Feel" text is preserved in
`sonic_params.feel` and is shown as Sound Feel in both regular and immersive
piece documentation. Piece 111 was aligned by creating version 231 from version
230 with identical visual code and `{"tempo":90,"scale":"minor","instrument":"fmsynth","feel":"Ethereal, minor scale theremin sound."}`.

### Scope
- `public/app/helpers/art-piece-generation.php`: added Tone Feel
  normalization helpers, support checks, and stable sonic comparison; fixed
  setup's C2 regex backfill pattern so schema alignment can complete.
- `public/app/controllers/Admin/PiecesAdminController.php`: saves
  `sonic_params` through generation, manual edits, version forms, draft
  attempts, AI Refine, and refine accept; sound-only edits create versions.
- `public/app/views/admin/pieces/form.php` and
  `public/app/views/admin/pieces/version-form.php`: expose gated Add
  instrumentation / Tone Feel controls.
- `docs/api.md`, `README.md`, `ALGORITHMS.md`, and `docs/dependencies.md`:
  document admin fields, refine payloads, Sound Feel display, and the
  self-hosted Tone.js dependency boundary.
- `tests/art-piece-generation.php`: covers Tone Feel normalization, form
  exposure, and source-level save/refine contracts.

### Verification
- `php scripts/setup-database.php --yes`
- `php -l` on touched PHP files
- `php tests/art-piece-generation.php` — 126 passed
- `git diff --check`
- `php tests/three-runtime-consistency.php` — Tone/runtime checks passed; the
  two existing gyro assertions still fail unchanged.

## 2026-07-06 — About/Bio System Page Navigation Respects Pages Visibility

### Decision
The About system page, currently used as Bio via slug rename support, now has a real `navigation_items` system row instead of being excluded as a special page-nav case. The system navigation item mirrors the current system page's `show_in_nav`, nav label/title fallback, slug, published status, and deletion state, so the Pages UI checkbox and public navigation agree.

### Scope
- `public/app/models/NavigationItem.php`: added the `about` system navigation registration, hydrates system navigation rows from matching `pages.system_key`, syncs system-page visibility from Pages saves, and keeps `/admin/navigation` toggles aligned back to `pages.show_in_nav`.
- `tests/system-page-navigation.php`: added focused coverage for a visible Bio page rendering as `Bio` -> `/bio` in public navigation.

### Verification
- `php -l public/app/models/NavigationItem.php`
- `php -l tests/system-page-navigation.php`
- `php tests/system-page-identity.php`
- `php tests/system-page-navigation.php`
- `git diff --check`

## 2026-07-06 — Public Copy Subtabs, Footer Consolidation, Widen Text Columns, and CSS Layout Alignment

### Decision
Refactored the `/admin/public-copy` interface into a 5-tab subtab layout ('Portfolio Gallery', 'Portfolio Archives', 'Portfolio Detail Chrome', 'Standalone Art Archives', and 'Shared Public UI') using the `admin-tabs` navigation patterns for improved readability. Visual organization of the 'Portfolio Archives' page was enhanced by grouping field clusters into rule-divided `<h2>` sections.

Moved the `footer_credit` field out of the Public Copy tab layout and consolidated all footer text configuration (Copyright Line and Footer Credit) under a shared **Footer** section in Site Identity → Settings. Upgraded both `site_settings.copyright_line` and `site_settings.footer_credit` to `TEXT` (supporting up to 64KB) in the schema to support HTML formatting and nested structures. Idempotent column modification steps were added to the `setup-database.php` manifest.

Modified both the main layout index and the partial footer views to parse these fields through the HTML sanitizer (adding `<p>` and `<span>` tags to the allowed elements whitelist). The markup container was changed from `<p>` to `<div class="site-footer-text">` to prevent layout breaking from nested paragraph elements. Updated the stylesheet (`styles.css`) to enforce `align-self: flex-start`, `align-content: flex-start`, and `row-gap: 0.5rem` on the footer navigation, preventing vertical stretching and matching the leading/margins of the text block.

### Scope
- `public/app/helpers/public-copy.php`: removed the footer tab from helper list, updated sanitizer allowed elements.
- `public/app/controllers/Admin/PublicCopyAdminController.php`: removed footer tab and special-case save logic.
- `public/app/views/admin/public-copy/index.php`: updated valid tabs list and rendered subtabs layout with sub-section headings.
- `public/app/views/admin/site-identity/index.php`: updated inputs to use textareas, added the Footer group heading and descriptions.
- `public/app/views/partials/footer.php` / `public/index.php`: switched from p to div wrappers, enabled HTML parsing on copyright.
- `public/assets/admin.css` / `styles.css`: added styles for group headings, corrected footer nav flex-stretch.
- `scripts/setup-database.php`: added manifest migration steps for both columns.
- `migrations/2026-07-06-footer-credit-text.sql` / `migrations/2026-07-06-copyright-line-text.sql`: new migrations.

### Verification
- Checked syntax across all changed PHP and view files.
- Verified live database changes (both columns widened to `text` successfully).
- Verified the correct visual layout structure of the footer and group headers.

## 2026-07-05 — Shared Top Stage Toolbar Across All Immersive Surfaces + Broken Piece View Fix

### Decision
All immersive surfaces — `/immersive/pieces/{id}`, `/immersive/collections/{slug}`,
`/immersive/images/{ref}`, and both immersive export documents — render one
shared stage toolbar anchored to the TOP of the stage, built by the new
`public/app/helpers/immersive-chrome.php` (`immersive_stage_toolbar_css()` /
`immersive_stage_toolbar_markup()`) and wired by the new
`setupImmersiveStageChrome()` export in `immersive-gallery.js`. Top placement
is mandatory: the bottom-anchored collection action bar overlapped the
bottom-center "Enable Motion Controls" iOS permission button. Once motion is
granted, the gyro ⟲ toggle mounts into a `data-immersive-gyro-slot` span
reserved inside the toolbar (absolute top-left fallback for old exports).

View-button gating (user-stated absolute requirements): collections get a
slideshow button opening the real slideshow at the active index; P5/SVG/
non-interactive-C2 pieces get a full-size button opening the slideshow-style
overlay with `showDownloadControls: false` (title + × only, no Prev/Next);
interactive C2 pieces open the same overlay with an `interactive: true`
iframe (raw `#c2-interactive-overlay` deleted from piece.php and the piece
export); Three.js/A-Frame pieces render no view button. Export download menus
contain only `Download PNG` (user-confirmed — offline exports cannot
re-download themselves); live surfaces keep `Download Piece` + `Download PNG`.

### Root Cause of the broken piece view
piece.php imported `setupImmersiveStageChrome` from immersive-gallery.js, but
the function was never written — the missing named export failed the whole ES
module link, so no mount function ran and every `/immersive/pieces/{id}`
rendered a black stage. Collections only imported `mountExhibitWall`, which
existed, so they kept working.

### Scope
- `public/assets/js/immersive-gallery.js`: new `setupImmersiveStageChrome()`
  (view trigger + download menu wiring: aria-expanded, focus-first-item,
  capture-phase outside-pointerdown close, Escape close with focus return,
  120 ms deferred close after item clicks); gyro-slot mounting in
  `createGyroToggleButton()`; `showDownloadControls` option and
  `fullView.overlayOptions` pass-through for `createReadOnlyFullViewOverlay`.
- `public/app/helpers/immersive-chrome.php` (new, required by
  piece-render.php, loaded transitively via router.php): toolbar CSS/markup.
- piece.php / collection.php / image.php: shared toolbar replaces the
  view-local CSS+markup (collection's `.iab-*` bottom bar and image.php's
  bottom-corner buttons deleted); Escape handlers now yield to open menus and
  the full-view overlay; PNG button label updates target the inner span so
  the icon survives.
- piece-render.php: both immersive export builders emit the shared toolbar
  (`position:fixed` override) and wire it via `setupImmersiveStageChrome`
  from the exported/embedded runtime; blob-fallback import rewrites verified
  intact.
- Tests updated: art-piece-generation export assertions now check
  `immersive-stage-toolbar`/`data-immersive-download-png`/
  `setupImmersiveStageChrome`; three-runtime-consistency safe-area test now
  checks the shared helper and both views' use of it.
- Docs: README.md and docs/api.md rewritten for the top toolbar, engine
  gating, PNG-only export menu, and slideshow-shell C2 overlay.

### Verification
- `php -l` all touched PHP; `node --check` on immersive-gallery.js.
- `php tests/art-piece-generation.php` — 121 passed.
- `php tests/three-runtime-consistency.php` — 86 passed, only the 2
  pre-existing gyro assertion failures (confirmed identical at git HEAD).
- Browser (Chrome, local php -S): piece 108 (SVG) mounts and its overlay
  shows title + × only; piece 50 (Three) has no view button; piece 49
  (non-interactive C2) and piece 88 (interactive C2 — iframe pointer-events
  auto, tabindex 0) open the shared overlay; collection wall toolbar at top,
  slideshow + arrows + Escape work; download menu open/outside-close/Escape/
  focus-return verified via scripted events; `Download Piece` appends
  `viewState` (and `surface=immersive` on pieces); immersive image view
  full-size + fullscreen at top; exported ZIPs (interactive C2, Three,
  collection) mount with the same toolbar, engine-gated buttons, PNG-only
  menus — including with `runtime/immersive-gallery.js` + `runtime/three`
  deleted to force the embedded Blob-module fallback.

### Known pre-existing issue (not introduced here; user-facing chip filed)
Collection export slideshow slides for Three.js pieces throw
"OrbitControls is not a constructor" inside the slide iframe
(`piece_export_document()` payload path, untouched by this session).

## 2026-07-05 — Immersive And Collection Piece Downloads Preserve Render Surface

### Decision
`/pieces/{id}/download` remains the single-piece export endpoint, but it now
accepts `surface=immersive` and an optional base64url `viewState` payload from
immersive piece surfaces. Regular `/pieces/{id}` exports continue to produce
the regular standalone piece view. Immersive-origin piece exports produce a ZIP
whose `index.html` opens directly into the local immersive renderer, restores
sanitized camera/target state where available, and includes icon controls for
fullscreen and PNG capture.

Platform collections use `/collections/{slug}/download` for downloads from the
collection wall and slideshow overlay. That export is the full collection
gallery implementation with all supported pieces and images, not a selected or
active-piece export. The collection `viewState` may include camera, target, and
active selection state.

### Root Cause
The earlier implementation reused the regular standalone export path from
immersive gallery controls, so downloads did not preserve the view the user was
actually looking at. The first collection implementation then exported only the
selected piece, which missed the point of downloading a platform collection
gallery. A follow-up failure showed that simply packaging local runtime files
was not enough: local direct-open behavior can still fail when a browser blocks
sibling ES-module imports from `file://`, producing a blank stage with only
static export controls visible.

### Scope
- `public/app/controllers/PiecesController.php` forwards `surface` and
  `viewState` into the export helper.
- `public/app/controllers/CollectionsController.php` streams full collection
  gallery ZIP exports from `/collections/{slug}/download`.
- `public/app/helpers/piece-render.php` builds immersive standalone documents,
  full collection gallery documents, patched local runtime imports, and a
  direct-open Blob-module fallback for the immersive runtime graph while
  keeping regular bundle exports unchanged.
- `public/app/views/immersive/piece.php` and
  `public/app/views/immersive/collection.php` expose download controls from
  immersive action rails and slideshow overlays without overlapping existing
  fullscreen/movement/zoom controls.
- `public/assets/js/immersive-gallery.js` serializes/restores viewer state,
  tracks active collection items for slideshow state, and captures PNGs from
  the rendered immersive gallery canvas unless an interactive overlay is open.
- Project markdown documents the route parameters, collection semantics,
  direct-open fallback, and full-gallery collection download rule.

### Verification
- `php tests/art-piece-generation.php` — 120 passed
- `php -l` on changed PHP files
- `node --check public/assets/js/immersive-gallery.js`
- `git diff --check`
- Browser verification of a regenerated piece 110 immersive ZIP rendered when
  served normally and when `runtime/immersive-gallery.js` was deliberately
  unavailable, forcing the embedded fallback path
- `php tests/three-runtime-consistency.php` still has 2 unrelated pre-existing
  gyroscope assertions failing, while the new immersive download/export checks
  pass

## 2026-07-05 — A-Frame PNG Capture Uses A Pre-Runtime WebGL Context Patch

### Decision
A-Frame PNG capture for both the public `/pieces/{id}` `Download PNG` action
and the exported standalone `index.html` screenshot control now relies on a
document-local WebGL context patch that forces `preserveDrawingBuffer` before
A-Frame boots. Capture then forces one last render and validates that the
copied canvas contains visible pixels before saving.

### Root Cause
The earlier hardening path assumed A-Frame would honor
`renderer="preserveDrawingBuffer: true"` on the scene. In practice A-Frame
1.6.0 rejected that property, so captures could read from a blank WebGL buffer
even when the scene was visibly rendering. That produced empty PNG downloads
for media-backed A-Frame pieces on both the live site and the direct-open
export path.

### Scope
- `public/app/helpers/piece-render.php` now injects the pre-runtime A-Frame
  capture shim into both public piece render documents and exported bundle
  `index.html`.
- `public/assets/js/public-piece-download.js` and the standalone export
  overlay script now force a fresh A-Frame render immediately before capture
  and retry once if the sampled pixel grid is still blank.
- `public/assets/js/piece-runtime.js` also hardens managed-media observation so
  console/runtime noise does not interfere with capture-state debugging.
- Project markdown now documents the WebGL-context-based A-Frame capture
  contract instead of the rejected renderer-attribute assumption.

### Verification
- `php tests/art-piece-generation.php`
- `git diff --check`
- Manual browser verification on `/pieces/109` produced a nonblank PNG after
  clicking `Download PNG`

## 2026-07-04 — Portable Piece ZIP Export With Single-Entry `index.html`

### Decision
Public piece downloads at `/pieces/{id}/download` now return ZIP bundles
instead of raw HTML files, and `Download HTML` is renamed to `Download Piece`.
The durable contract is that `index.html` is the only manual entry point a
recipient should need to open. Supporting files may still exist in the bundle
for editing and rehosting, but `index.html` must load the exported piece and
its screenshot affordance without requiring the recipient to manually open a
helper file first.

### Scope
- `public/app/controllers/PiecesController.php` now streams a ZIP export from
  the existing route.
- `public/app/helpers/piece-render.php` now assembles bundle exports with
  `index.html`, editable source files, vendored runtimes, packaged media, and
  direct-open-safe runtime/media embedding for the `index.html` path.
- `public/app/views/pieces/show.php` exposes `Download Piece` on public piece
  pages while keeping the public `Download PNG` action in place.
- Project markdown now documents the ZIP bundle, the single-entry-point
  contract, and the owner-maintained vendored runtime set.

### Root Cause
The earlier HTML-only export and then the first ZIP iteration both optimized
for portability before accounting for browser `file://` restrictions. That left
the direct-open path unable to guarantee screenshot/export behavior for some
interactive pieces, even though the piece itself was packaged locally. The fix
was to separate the editable/rehostable bundle shape from the runtime path used
when the recipient opens `index.html` directly: the bundle can still include
ordinary files, but the primary entry document must embed the specific runtime
and supported CMS-owned media forms needed for direct local execution.

### Verification
- `php -l public/app/helpers/piece-render.php`
- `php -l public/app/controllers/PiecesController.php`
- `php -l public/app/views/pieces/show.php`
- `git diff --check`
- Bundle smoke tests confirmed:
  - ZIP output contains `index.html`, editable source files, and vendored
    runtime files
  - generated `index.html` no longer references preview-helper files
  - supported CMS media refs are embedded as data URLs for the direct-open path
  - standalone Three.js exports bootstrap from vendored local sources without
    CDN imports

## Project Profile

<!-- Operational details for this project. Kept here, not in AGENTS.md,
     to keep the root instruction file framework-agnostic and safe to
     publish. Do not put credentials, hostnames, file paths, or API
     keys here — those belong in .env.

     An agent fills this section during Phase 1 by asking the person
     plain-language questions. If this section is empty, ask before
     writing any code. See AGENTS.md → Detect the Framework. -->

- **Stack:** No-framework PHP CMS with shared route handling in `public/index.php`; MVC layer under `public/app/`.
- **Deployment:** PHP ≥ 8.1 on shared/managed hosting (production runs on Hostinger); PHP built-in server for local preview. The codebase is copied as-is per deployment — only the MySQL database and `.env` differ.
- **Database:** MySQL 8+ (required). Schema is applied by `scripts/setup-database.php`; `schema.sql` bootstraps the core tables and dated migrations follow.
- **Version pins:** PHP ≥ 8.1, MySQL 8+. Dependency versions tracked in `composer.lock` and `docs/dependencies.md`.
- **Framework AGENTS.md:** No framework-specific AGENTS.md exists — sessions follow root AGENTS.md only.
- **Profile switch rule:** Stop before touching existing files. Record
  current state and reason here. Confirm new profile explicitly. Flag
  every file needing migration before starting.

---

## 2026-07-03 — Art Piece Generation Mode Compatibility, Legacy C2 Backfill, And Error Classification

### Decision
The `generation_mode` rollout remains the long-term contract, but shared
art-piece/version reads and writes must stay schema-compatible while older or
partially aligned databases catch up. `PlatformArtPiece` and
`PlatformArtPieceVersion` now treat `generation_mode` as optional at the SQL
layer, preferring it whenever the column exists and falling back to legacy
engine-based behavior otherwise.

Legacy interactive C2 versions are upgraded systematically rather than left on
heuristic-only runtime detection. The setup path now backfills every saved
`art_piece_versions` row where `engine = 'c2'`, `generation_mode` is null/empty
or plain `c2`, and the saved code matches the existing
`art_piece_c2_interactive_pattern()` detector. Matching rows are promoted to
explicit `generation_mode = 'c2_interactive'` across full version history, not
just current versions.

The public fatal screen in `public/index.php` was also narrowed: only genuine
connection-class PDO failures now render the “site isn’t configured yet /
database connection failed” page. Schema/query failures fall through to the
normal server-error path so piece-route regressions are no longer mislabeled as
total DB outages.

### Root Cause
The piece-only outage surfaced a deployment-alignment mismatch in the shared
art-piece hydration path. Routes such as `/admin/pieces`, `/pieces`,
`/portfolio/pieces`, and `/collections/{slug}` (when collections hydrate art
pieces) all traverse `PlatformArtPiece::attachCurrentVersion()` and/or
`PlatformArtPieceVersion`. Those readers had begun selecting `v.generation_mode`
unconditionally, so any environment where the column was missing or not yet
aligned could take down piece-facing routes specifically while the rest of the
site kept working.

### Scope
- `public/app/helpers/art-piece-generation.php` now owns the shared
  `generation_mode`-aware SELECT/INSERT/UPDATE column lists and the SQL record
  used to backfill legacy interactive C2 versions.
- `scripts/setup-database.php` gained the idempotent
  `art piece version c2 interactive backfill (2026-07-03)` step, and
  `docs/migrations/2026-07-03-art-piece-c2-interactive-backfill.sql` records
  the same data upgrade.
- `DECISIONS.md` / `MEMORY.md` carry the lasting runtime contract and the
  regression lesson: shared art-piece/version hydration must remain
  schema-compatible during staged rollouts.

### Verification
- `php -l public/index.php`
- `php -l public/app/helpers/database-errors.php`
- `php -l public/app/helpers/art-piece-generation.php`
- `php -l public/app/models/PlatformArtPiece.php`
- `php -l public/app/models/PlatformArtPieceVersion.php`
- `php tests/art-piece-generation.php` — 106 passed
- `php tests/three-runtime-consistency.php` — new generation-mode compatibility
  assertion passes; 2 pre-existing gyro-related failures remain
  (`DeviceOrientationControls` test parser failure and missing
  `requestGyroCalibration()` expectation)

## 2026-07-04 — Parallel Prompt Support For Image/Photo IDs And Media Asset IDs

### Decision
AI art-piece prompting now treats `image/photo/picture ID` and `media asset ID`
as parallel first-class prompt language across generation, regeneration, and
refine validation. The durable rule is explicit-route authorization, not hidden
identity inference: image-style wording authorizes `/image/{id}`, media-asset
wording authorizes `/api/media-assets/{id}`, and prompts that name both forms
authorize both path families.

### Scope
- `public/app/helpers/art-piece-generation.php` keeps the shared media-policy
  contract and now documents both route families directly in every engine's
  system prompt where CMS media examples are shown.
- `tests/art-piece-generation.php` locks in prompt parsing for `image ID`,
  `photo ID`, `picture ID`, and `media asset ID`, plus the rule that one path
  family does not automatically authorize the other unless both were named.
- Project markdown now mirrors the same rule in `README.md`,
  `docs/api.md`, and `docs/forms-and-templates.md`.

### Non-Decision
This is not a new aliasing layer between `media_files` and `media_assets`.
Even if one visual asset may be reachable through both record families, the
prompt must still name the exact family it wants to authorize. Any future
cross-family identity mapping would be a separate design decision.

### Verification
- `php tests/art-piece-generation.php` — 115 passed
- `git diff --check`

## 2026-07-03 — Immersive Gallery Runtime Contract Parity For C2.js

### Decision
The direct `/immersive/pieces/{id}` gallery-frame runtime and progressive
`/immersive/collections/{slug}` wall runtime now honor the same C2.js runtime
contract as `piece-runtime.js` and the fullscreen/slideshow srcdoc path. Valid
C2 code generated for the documented CMS contract may use `runtime.c2`,
`canvas`, `startFrame`, `runtime.loadImage()`, `runtime.drawImage()`, and
`runtime.drawImageCover()` on every C2 render surface.

### Root Cause
Piece 95 exposed two runtime-surface mismatches rather than a generation defect:
`immersive-gallery.js` could run C2 code before the `window.c2` CDN global was
available, then after that fix it still passed a smaller runtime object than
`piece-runtime.js` did. The fullscreen "Click to interact" view rendered
correctly because it uses the canonical `piece_render_document()` /
`piece-runtime.js` path, which already loads C2 and supplies the safe CMS media
helpers.

### Scope
The fix stays runtime-local: `immersive-gallery.js` now has cached async loaders
for p5 and C2, and C2-only media helpers for same-origin CMS paths
(`/image/{id}`, `/media/...`, `/api/media-assets/{id}`) in both direct piece
mounting and collection wall slots. Prompts, validation, URLs, schema, public
API endpoints, and vendor dependencies were not changed. Other engines were
reviewed for this class of mismatch: p5 uses native `p.loadImage`, Three.js
uses `THREE.TextureLoader`, A-Frame uses `<a-assets>`, and SVG uses
`<image>`/DOM APIs, so this helper parity issue is C2-specific even though the
larger watch item is runtime contract drift across surfaces.

### Verification
- `node --check public/assets/js/immersive-gallery.js`
- `git diff --check`
- `php tests/art-piece-generation.php` — 91 passed
- `php tests/feature-flags.php` — 20 passed
- Local route smoke: `GET /immersive/pieces/95` returned `200 OK` and emitted
  the updated cache-busted `immersive-gallery.js` import.

---

## 2026-07-03 — Legacy Platform Tooling Removed After Deletion

### Decision
After the platform deletion readiness gate passed and the untracked
`platform/` app folder was manually removed, the repository was slimmed by
removing legacy platform migration/checker scripts and plan-only markdown that
no longer participates in runtime behavior or duplicated-site setup.

### Scope
Kept the portable setup path intact: `scripts/setup-database.php`,
`scripts/check-portable-launch-readiness.php`, `schema.sql`, `migrations/`,
and `docs/migrations/` remain. Removed only the old platform-deletion gate,
one-way platform import/repair scripts, obsolete platform planning docs, and
the old AI media schema helper now superseded by the setup manifest.

## 2026-07-03 — Site-Wide Ranked Search Harvest Before Platform Deletion

### Decision
The retired `platform/` app's better search behavior was harvested into the
PHP CMS before `platform/` deletion: site-wide search now has a real
`sort=relevance` path using MySQL boolean FULLTEXT ranking, prefix clauses,
short-token LIKE recall, and HTML-safe highlighted snippets. Scope is all
searchable content types: posts plus art pieces, platform collections, exhibit
collections, exhibits, and pages.

### Schema (Rule 3 sign-off)
The owner approved adding FULLTEXT indexes on `art_pieces`,
`platform_collections`, `collections`, `exhibits`, and `pages`. Per the
schema dual-ship convention, the record is
`docs/migrations/2026-07-03-search-fulltext-indexes.sql` and the mechanism is
the probe-guarded `search fulltext indexes (2026-07-03)` manifest step in
`scripts/setup-database.php`. `posts` already had
`posts_content_text_fulltext`, so no posts index was added. Dry-run against the
configured DB reported the search indexes already applied and the schema fully
up to date.

### Related Decisions
- Stored/feed HTML sanitization was deliberately declined. External HTML must
  be able to run; admin-only authoring/approval is the accepted boundary. Risk
  recorded in `CONSTRAINTS.md`.
- The Medium syndication adapter is officially dropped because the Medium
  write API is moribund; this does not block `platform/` deletion.
- `/search` URL contract is unchanged: `q`, `type`, and
  `sort=newest|relevance`; `docs/api.md` did not need a contract update.

### Verification
- `php tests/search.php`
- `php tests/feature-flags.php`
- `php -l` on touched PHP files
- `git diff --check`
- `php scripts/setup-database.php --dry-run`

---

## 2026-07-02 — Feature Modularity: Content-Safe Toggles For Portfolio Types, Blog, And AI

### Decision
Site modules are now toggleable from a new `/admin/features` panel (subtabs:
Art Pieces, Exhibits, Blog, AI) with **content-safe** semantics chosen
explicitly by the human: toggling a feature OFF blocks creating new content
and hides empty sections from navigation, while existing published content
keeps its public URLs, stays in public nav/listings and feeds, and remains
editable/deletable in admin ("manage existing only" badge on gated admin nav
entries with content). All flags default ON and fail open when settings are
missing, so fresh installs work before database setup. Pages have no toggle.

Dependencies are enforced at read time and in the panel UI: exhibit
collections require exhibits; platform collections require art pieces. AI has
a master switch plus per-capability flags — `ai_pieces_code` (generate +
refine, also requires pieces), `ai_theme` (Site Identity AI Assist, with a new
site-wide default theme-generation profile setting), `ai_alt_text`, and
per-area editor text flags (`ai_text_pages|blog|pieces|exhibits|
platform_collections|media`). The shared `/admin/ai/process` endpoint now
requires a validated `context` field; the shared TipTap bundle reads flags and
context from body data attributes set by the admin layout.

### Storage (gallery: Embedded / Columns / Ledger, Reframe: install-time site profiles)
Embedded was selected: flags live as one `features_json` map inside the
existing `site_settings.settings_json` JSON column via a new
`SiteSettings::updateJsonSetting()`, matching the `admin_nav_order_json`
idiom. No schema change (Rule 3). Saves are audit-logged
(`admin_settings` / `feature_flags_save`). The Reframe — choosing a site's
module set at install time in `setup-database.php` — remains open.

### Implementation Notes
- `public/app/helpers/features.php`: registry, effective-value logic,
  content checks, blocked-route responses, `feature_flags_override()` test seam.
- Router dispatch honors an optional trailing feature key on route tuples;
  only creation/AI routes carry keys. **No public route is gated** (Rule 5).
- `POST /api/cron/refresh-feeds` skips ingest (200 + skipped) while blog is
  off; scheduled publishing and syndication of existing posts stay active
  (human chose to keep syndication available).
- New CLI suite `tests/feature-flags.php` (13 tests). Pre-existing
  `tests/three-runtime-consistency.php` failures (2) are unrelated.
- `docs/api.md` gained a Feature Flags section; public contract unchanged.

---

## 2026-07-02 — Art Piece Templates, CMS Media, And Portable HTML Exports

### Decision
Art piece starter templates are database-owned installation data, edited under
`/admin/pieces?tab=templates` rather than as an action button. The default
templates are meant to be usable immediately after setup and educational by
default: each engine can demonstrate optional CMS-owned media, using `/image/2`
as an explicitly resizable foreground example and `/image/3` as a full-frame
background example. Image source declarations do not control rendered size;
each engine sizes media where drawing/rendering happens.

Generated and hand-authored piece code remains CMS-runtime compatible through
the `window.sketch` contract. Existing media is allowed only through safe
same-origin CMS paths (`/image/{id}`, `/media/...`, `/api/media-assets/{id}`);
remote URLs, scripts, iframes, arbitrary fetch/storage/navigation, and raw C2
canvas context access remain blocked.

Public piece pages now expose `GET /pieces/{id}/download`, returning a
ZIP bundle for the current or selected version. `index.html` is the single
manual entry point, while supporting source/runtime/media files remain in the
bundle for editing and rehosting. Exports intentionally omit
immersive/admin/embed controls. Three.js exports mirror the CMS viewer's
interaction layer by instrumenting scene/camera/renderer creation and
attaching OrbitControls; A-Frame and C2 interactive exports pass the live
scene/canvas through so authored events remain interactive; supported CMS
media used by the direct-open path are embedded in a file-open-safe way so
interactive exports can still take screenshots locally.

### Verification
- `php -l public/app/helpers/piece-render.php`
- `php tests/art-piece-generation.php` — 91 passed
- `node --check public/assets/js/piece-runtime.js`
- `git diff --check`
- Live route check: `/pieces/83/download` returned `200 OK`, correct attachment
  filename, Three.js CDN import map, and the OrbitControls export bootstrap.

### Known Limit
Downloaded files depend on CDN libraries and live CMS media URLs. ZIP/offline
bundling is intentionally deferred.

## 2026-07-02 — pages.meta_description / og_description Widened to TEXT

### Decision
Both columns were `VARCHAR(320)`; MySQL (non-strict mode on Hostinger) silently truncated longer admin input mid-word on save. Widened both to `TEXT NULL` so the stored value is always exactly what the admin entered (search engines/social scrapers apply their own display truncation). `posts` has no equivalent columns — pages was the only affected table.

### Migration (per convention)
- `docs/migrations/2026-07-02-page-meta-descriptions-text.sql` — record
- New probe-guarded manifest step (probes `INFORMATION_SCHEMA DATA_TYPE = 'varchar'` via new `columnDataType()` helper) in `scripts/setup-database.php`; applied to live (step 21/22 ✓).

### Data repair
Bio's meta_description and og_description had been truncated to exactly 320 chars; both repaired to the full 521-char description text they were pasted from. Verified the rendered `<meta name="description">` now carries the complete text.

---

## 2026-07-02 — Per-Page Description Section Toggle

### Decision
Every page now has a `description` (TEXT) field and a `show_description_section` toggle (TINYINT, default 0/off), both edited in the page form's Metadata section. When the toggle is on and the description is non-empty, the public page renders a mission-band first section: the page title as H1 plus the description text. This generalizes what was previously an about-page-only special case.

The site-wide `site_settings.about_body` intro mechanism is retired: the view's about-system-page branch was replaced by the generic toggle block, and the "Page Intro" field was removed from Site Identity (the `about_body`/`about_heading` DB columns remain, unused; the legacy platform migration script still writes them). The `about` system-page defaults set `show_description_section = 1` so fresh installs keep the intro-capable about page behavior.

### Migration (per the frozen-schema.sql convention)
- `docs/migrations/2026-07-02-page-description-section.sql` — record
- New probe-guarded manifest step in `scripts/setup-database.php`, with a one-time backfill (runs only when the column is first added): copies `site_settings.about_body` onto the about-type system page's `description` and sets its toggle on.

### Files modified
- `public/app/models/Page.php` — guarded `description`/`show_description_section` in create/update (self-healing on pre-migration DBs via `hasDescriptionColumns()`); about system-page default toggle
- `public/app/controllers/Admin/PagesController.php` — resolveData fields
- `public/app/views/admin/pages/form.php` — Description textarea + toggle in Metadata
- `public/app/views/managed_page.php` — generic description-section block replaces the about branch
- `public/app/views/admin/site-identity/index.php` + `SiteIdentityAdminController.php` — Page Intro field retired

### Verification (all passed)
- Installer against live: applied exactly the two new columns + backfill; Bio has toggle=1 with its 547-char intro, all other pages toggle=0/NULL.
- `/bio` renders identical markup (mission-band, H1 "Bio", intro text); homepage contains no description section.
- Fresh scratch-DB install with the new 21-step manifest: clean run, columns present. `tests/system-page-identity.php` passes.

---

## 2026-07-02 — Portable-Codebase Installer + Bio Heading + Baseline Security Headers

### Decision: one-command idempotent DB installer
Added `scripts/setup-database.php` — a pure probe-based installer (no tracking table) that brings any database, empty or existing, to the full current schema in one command. Every table/column/index change is guarded by an `INFORMATION_SCHEMA` probe, matching the proven `apply-*-schema.php` house pattern. Flags: `--dry-run` (report only, zero writes) and `--with-example-content` (demo pages + Celestial theme, each seed probe-guarded so it can never overwrite a customized site). This is the portability core: copy the codebase, fill out `.env`, run one script — and re-run it after any code pull to keep every deployment aligned.

Findings that forced this design: `schema.sql` had been rolled forward and overlaps two later migrations (the README's manual sequence would fail on a fresh DB); the README sequence omitted two required migrations (2026-06-21 draft attempts — its column is queried by `PlatformArtPieceVersion` — and 2026-07-02 system page identity); nothing ever created the `site_settings` id=1 row on a fresh DB (the installer now does).

### Convention: schema.sql frozen
`schema.sql` is frozen as the twelve-core-table bootstrap. Every future schema change = new dated `docs/migrations/*.sql` (record) + one probe-guarded manifest step in the installer (mechanism). Documented in README "Adding a schema change".

### Supporting fixes
- Env loaders in `scripts/seed-celestial-theme-code.php`, `scripts/seed-theme-code-table.php`, and `public/index.php` now let process environment win over `.env` and normalize real process env into `$_ENV` (CLI `variables_order=GPCS` excludes E, so `db()`'s `$_ENV` reads previously ignored genuine environment variables). Enables scratch-DB targeting and host-panel env config.
- Baseline security headers in `public/index.php`: `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, and `X-Frame-Options: SAMEORIGIN` (skipped for `/embed/*`, which is designed to be iframed cross-origin). CSP/HSTS deferred.

### Bio heading
The about-type system page's intro H1 now renders the page's own title (e.g. "Bio") instead of `site_settings.about_heading`. The About Heading admin field was removed; About Body was relabeled "Page Intro (Bio/About page)". The `about_heading` DB column remains (unused, harmless).

### Verification (all passed)
- `--dry-run` vs live DB: read-only; truthfully surfaced that live was missing the 2026-06-17 columns (`site_settings.canonical_public_url`, `admin_nav_order_json`). **Resolved same day:** user approved; installer run against live applied exactly those two columns (step 4), all other steps "already applied"; follow-up dry-run reports schema fully up to date; site healthy.
- Fresh install on local MySQL 9.6 scratch DB: 20/20 steps ✓; second run: all "already applied"; app boots against scratch DB (serves designed first-run setup page, `/admin/login` 200).
- `--with-example-content` on recreated scratch: home/services/notes pages + Celestial theme seeded; second run skips all. Live DB confirmed untouched throughout. Scratch DB + test user dropped.
- Headers present on `/` and `/bio`; `X-Frame-Options` correctly absent on `/embed/*`. `tests/system-page-identity.php` passes.

---

## 2026-07-02 — Bio Page Claims About Identity; About Page Removed

### Decision
The Bio page (id 7, slug `bio`) now carries `system_key='about'`, giving it the About system-page capabilities — including the intro section (`site_settings.about_heading` + `about_body`) rendered as the first section of the page. `/about` 301-redirects permanently to `/bio` via `page_slug_redirects` (Rule 5 satisfied). The leftover quarantined draft "About" page (id 8, `system_key` NULL) was soft-deleted to Trash.

### Deletion method
`Page::softDelete(8)` was blocked by the system-page guard: `isSystemPage()` has a slug-based fallback (`Page.php:55`) that protects any page with slug `home`/`about` even when `system_key` is NULL (backward compatibility for pre-migration databases). Per user decision, the page was soft-deleted via direct SQL (`UPDATE pages SET deleted_at = NOW() WHERE id = 8 AND system_key IS NULL`) rather than modifying the guard. **Known quirk:** future quarantined duplicates with protected slugs will also require direct SQL to delete, unless the guard is refined later.

### Verification
- `tests/system-page-identity.php` passes
- `/about` → 301 → `/bio`; `/bio` renders the About intro band plus its own sections
- `Page::all()` no longer lists About; it appears in `Page::trashed()`

### Headless CMS Readiness Audit (for fornesusart)
**Verdict: partially ready.** JSON endpoints exist for posts, categories, single page by slug (`/api/p/[slug]`), art pieces + versions, platform collections, media (`/image/{id}`, `/media/{id}` with ETag/range/immutable caching), and Atom/JSON Feed/mf2 feeds.

Gaps before fornesusart can consume this as a headless CMS:
1. **Missing JSON endpoints**: portfolio exhibits, exhibit collections, art-media taxonomy, navigation menu, site settings/identity, page listing (only known-slug lookup exists), user profiles.
2. **No CORS headers** anywhere — browser `fetch()` from another origin will fail; server-side consumers unaffected.
3. **No machine auth** — public API is anonymous-only; admin is OAuth-session; cron is `X-Cron-Secret`. Non-public content or write access would need an API-token scheme.
4. **Single-DB per deployment** — but fully `.env`-driven with no hardcoded content, so a second deployment of this codebase pointed at the fornesusart DB works by config alone. One codebase serving two DBs simultaneously would be new work.

No fornesusart actions taken; this is the roadmap for a future session.

---

## 2026-07-01 — Celestial Theme z-index Fix (Public Site Stars/Nebulas Invisible)

### Root Cause
`styles.css:266` sets `html { background: var(--paper) }`. In WebKit/Safari and Chrome, `position: fixed` elements with negative z-index render *behind* the HTML element background and are completely invisible. The Celestial CSS used `#celestial-background { z-index: -3 }` and `#cosmos-stars { z-index: -1 }`, hiding the star field and nebula washes on the public site.

### Fix
In `scripts/seed-celestial-theme-code.php` (`$customCss` heredoc):
- `#celestial-background { z-index: -3 }` → `z-index: 0`
- `#cosmos-stars { z-index: -1 }` → `z-index: 0`
- Added new rule: `[data-layout-theme="celestial"] .site-header, main, .site-footer { position: relative; z-index: 1 }` so page content stacks above the star field

Both seed scripts re-run to push the updated CSS to `site_settings` and `site_theme_code` in the live DB.

### Note
`#cosmos-canvas` (comets, created by `cosmos.js`) was unaffected — it already uses inline `z-index: 9999` and was visible throughout.

### Files Modified
- `scripts/seed-celestial-theme-code.php` — three CSS changes in `$customCss` heredoc

---

## 2026-07-01 — Admin Preview Bugs Fixed (Light/Dark Toggle + Stars/Nebulas)

### Bug 1 — Light/Dark toggle did nothing
`syncPreview()` wrapped raw HSL channel values in `hsl()` before setting them as CSS custom properties: `setProperty('--sp-paper', 'hsl(40 49% 94%)')`. The CSS then evaluates `hsl(var(--sp-paper))` → `hsl(hsl(40 49% 94%))` — invalid, producing the same transparent result for both modes. Fixed by removing the `hsl()` wrapper so `--sp-paper` holds raw channel values (`40 49% 94%`).

### Bug 2 — Stars/nebulas invisible in admin preview
`.sp-header` and `.sp-body` had solid backgrounds covering `#celestial-background` (z-index 0). The preview frame also had no background for star dots to render against. Fixed by updating `injectPreviewCss()` to give `#design-preview-frame` a background of `hsl(var(--sp-paper, ...))` and override `.sp-header`/`.sp-body` to `background: transparent !important`.

### Files Modified
- `public/app/views/admin/site-identity/index.php` — `syncPreview()` lines 1110 & 1116 (removed `hsl()` wrapper); `injectPreviewCss()` scoping CSS (frame background + transparent overrides)

---

## 2026-07-01 — Per-Theme Code Storage + Preview Fix

### Decision
Added `site_theme_code` table as a per-theme code library. `site_settings.custom_*` remains the live injection path (unchanged); `site_theme_code` stores each theme's code independently. Dual-write keeps them in sync when the admin saves via form or AI accept.

### New features
- **Theme switch**: changing the Layout Theme dropdown fetches that theme's code into the CSS/JS/HTML editor tabs via AJAX, and applies `data-layout-theme` + injects the CSS into the preview frame.
- **Preview fix**: `#design-preview-frame` now receives `data-layout-theme` attribute; a `<style id="preview-theme-css">` tag is dynamically populated so Pinyon Script, nebula CSS, and other layout-theme selectors render in the preview.
- **Reset to defaults**: restores the seeded `default_*` columns for a theme without writing to DB until the user saves.
- **Save as new theme**: creates a new row in `site_theme_code`, adds the option to the dropdown, and activates it.
- Custom (non-builtin) themes appear in the Layout Theme dropdown automatically.

### Files added
- `docs/migrations/2026-07-01-site-theme-code.sql`
- `scripts/seed-theme-code-table.php`
- `public/app/models/SiteThemeCode.php`

### Files modified
- `public/app/controllers/Admin/SiteIdentityAdminController.php` — 3 new endpoints, dual-write, merged themeOptions
- `public/app/views/admin/site-identity/index.php` — preview fix, theme-switch JS, Reset/Save-as-new buttons
- `public/app/router.php` — 3 new routes + model require

---

## 2026-07-01 — Site Theme Code Editor + AI Generation

### Decision
Moved Celestial theme CSS (229 lines), JS (cosmos.js), and HTML (#celestial-background div) from static files into `site_settings` DB columns (`custom_css`, `custom_js`, `custom_html_body`). These are injected at runtime via `header.php` and `footer.php`.

Added a tabbed CSS/JS/HTML/AI Assist editor in the admin Design section, mirroring the art piece code editor. Added four new endpoints: `theme-generate`, `theme-refine`, `theme-save`, `theme-revert`.

Added `site_theme_snapshots` table for version history with draft/accept/reject flow identical to art piece generation.

### Star Field Bug Fix
Root cause: `body::before` radial-gradient star field was covered by `#celestial-background` (a DOM child). Fix: moved radial-gradient background-image onto `#celestial-background` directly; removed `body::before` Celestial block. Applied via seed script.

### MySQL 9.x Constraint
Both new migrations applied via `php scripts/run-migration.php` (PHP PDO), not `mysql` CLI — MySQL 9.x removed `mysql_native_password` auth plugin used by Hostinger.

### Files Changed
- `public/assets/styles.css` — Celestial block removed (CSS now in DB)
- `public/app/views/partials/header.php` — generic `custom_css`/`custom_html_body` injection
- `public/app/views/partials/footer.php` — generic `custom_js` injection
- `public/app/views/admin/site-identity/index.php` — CSS/JS/HTML/AI tabs
- `public/app/controllers/Admin/SiteIdentityAdminController.php` — 4 new AI endpoints + helpers
- `public/app/helpers/site-theme-generation.php` — new helper
- `public/app/models/SiteThemeSnapshot.php` — new model
- `docs/migrations/2026-07-01-theme-code-columns.sql` — new
- `docs/migrations/2026-07-01-site-theme-snapshots.sql` — new
- `scripts/seed-celestial-theme-code.php` — one-time seed

---

## 2026-07-01 — Platform Collection Slideshow Overlay + Wall Animation (All Engines)

### Context

The prior session's "Follow-up regression" fix (Three.js/A-Frame → `full_view = null` + navigation fallback in `openSlideshowAt`) was an intermediate step that fixed the black-canvas symptom but left Three.js/A-Frame outside the slideshow entirely. This session completes the work by making all engine types renderable in the overlay AND animating on the wall.

### What changed

**`public/app/views/immersive/collection.php`**

All art piece engines now receive a `full_view` with `srcdoc` (output of `piece_render_document()`). The `$pieceInteractive` flag is `true` for Three.js, A-Frame, and C2 pieces whose generated code registers pointer/mouse/touch events; `false` for P5, SVG, and non-interactive C2 (read-only previews). The `immersive_href` continues to exist alongside `full_view` for all pieces.

**`public/assets/js/immersive-gallery.js` — `createReadOnlyFullViewOverlay`**

- `contentWrap.style.cssText` reverted to `flex:1;min-height:0;display:flex;align-items:center;justify-content:center;padding:1rem 1rem 0.75rem;` — removed `overflow:hidden` (BFC regression that broke `height:100%` in nested iframes) and corrected flex values (`flex:1 1 auto;min-height:11rem` → `flex:1;min-height:0`).
- Overlay now shows `getProgressiveExhibitLiveBudget(window.innerWidth)` pieces per page: 1 on mobile (<640px), 2 on tablet (<1180px), 3 on desktop (≥1180px). Multi-column layout uses CSS grid `repeat(N,1fr)` with per-item title/subtitle labels; single-column mode shows the title/subtitle/description in the top bar.
- `showPrevious`/`showNext` advance by the current column count. A `resize` listener (rAF-debounced) re-renders when viewport width crosses a breakpoint.

**`public/assets/js/immersive-gallery.js` — `updateProgressiveLoading` (wall animation)**

Added an early-exit branch for `item.engine === 'three' || item.engine === 'aframe'` before `createImmersiveHost`. Instead of calling `resolveSketchFactory(item.generated_code)` (which fails on ES module `import` syntax), the new path:

1. Creates an off-screen `<iframe srcdoc="...">` (400×300 px, same as `runtimeSize`, `sandbox="allow-scripts allow-same-origin"`) using `item.full_view.srcdoc`.
2. Loads `item.thumbnail_url` as a placeholder texture while the iframe boots.
3. On iframe `load`, starts a `requestAnimationFrame` loop (`syncFrame`) that polls `iframe.contentDocument.querySelector('canvas')` and, once found, calls `ctx.drawImage(iframeCanvas, 0, 0, ...)` onto a proxy canvas each frame.
4. Creates `THREE.CanvasTexture(proxyCanvas)` on the first successful draw and sets it as the slot's artMaterial texture.
5. `stop()` cancels the rAF, removes the iframe, and disposes the live texture.

This runtime entry is compatible with the existing teardown path (`runtime.stop()`, `runtime.texture?.dispose()`, `runtime.host?.remove()`).

**`public/app/helpers/piece-render.php`**

Added `window.PIECE_PRESERVE_DRAWING_BUFFER = true;` to the inline `<script>` block in `piece_render_document()`. This activates an already-existing flag in `piece-runtime.js` line 271 (`...(window.PIECE_PRESERVE_DRAWING_BUFFER ? { preserveDrawingBuffer: true } : {})` inside the patched `THREE.WebGLRenderer` constructor), making the WebGL canvas pixel-readable via `drawImage`. Without this flag, WebGL pixels are cleared after compositing and `drawImage` returns blank.

**A-Frame caveat:** A-Frame's internal WebGLRenderer is created by A-Frame's own bundled Three.js, not through `piece-runtime.js`'s instrumented `instrumentedThree`, so `PIECE_PRESERVE_DRAWING_BUFFER` does not propagate to A-Frame's renderer. A-Frame slots display the thumbnail placeholder and remain on it after load. The same iframe boot path is used (better than the previous silent `resolveSketchFactory` crash), with full animation support left as a future improvement.

### Verification

- `node --check public/assets/js/immersive-gallery.js` — passes.
- Live browser test on `/immersive/collections/apocalyptic`:
  - Three.js pieces animate on the wall (confirmed via pixel read: non-zero RGBA from `drawImage` on the off-screen iframe canvas).
  - All 8 pieces animate in the wall simultaneously (P5, SVG, C2, Three.js all live).
  - "View slideshow" button opens the overlay with 2-column layout (tablet-width preview): Google P5 Apocalyptic + Google 3JS Apocalyptic side by side, both rendering live animated iframes.
  - "Next" paginates to DeepSeek C2 Apocalyptic + 3JS Apocalyptic — both rendering.
  - Zero console errors throughout.

---

## 2026-07-01 — Fix: Metadata Card Blank and Description in Wrong Location for Non-Three.js Immersive Pieces

### Context
Live testing on the deployed site after the previous session's changes revealed three issues with `/immersive/pieces/:id` for gallery-frame engines (P5, SVG, C2, A-Frame):

1. **Metadata card was blank for all non-Three.js pieces** — a prior change gated the entire card (icon, title, description) on `$isThree`, leaving only the hidden runtime-error row for P5/SVG/C2/A-Frame. The title was completely missing.

2. **Description and title appearing in the full-view overlay instead of the card** — the `fullView` items array passed to `mountGalleryPiece` included `title`, `subtitle` (engine label), and `description`, which `createReadOnlyFullViewOverlay` renders in its topBar and footer inside the expanded slide view. The user wants these in the metadata card below the stage, not cluttering the expanded overlay.

3. **"Untitled" fallback in overlay** — without the title field, `createReadOnlyFullViewOverlay`'s `item.title || "Untitled"` would have rendered "Untitled" in the topBar. Required a JS fix alongside the PHP change.

The artMesh click handler fix (wiring P5/SVG art-frame clicks to `readOnlyOverlay.openAt(0)`) was already correctly applied and needed no further changes.

### Implemented

**`public/app/views/immersive/piece.php`** — two sub-changes:
- **Metadata card**: Restored `card-icon` and `card-title` for all engines. Non-Three.js engines now render `card-icon` + `card-title` + `card-desc` (from `$description` or `$prompt` if present) + runtime-error-item only — no AI profile/persona grid, no embed source (those are redundant: already on the piece page the user came from). Three.js keeps its full card unchanged.
- **`fullView` items**: Stripped `title`, `subtitle`, `description` from the items array passed to `mountGalleryPiece`. The overlay now carries only `type` and `srcdoc`, so `createReadOnlyFullViewOverlay` renders just the piece iframe with no text chrome.

**`public/assets/js/immersive-gallery.js`** — `createReadOnlyFullViewOverlay`, `renderCurrentItems` (cols === 1 branch):
- Changed `item.title || "Untitled"` to `item.title || ""` with `titleEl.style.display` toggled on content presence.
- Added `metaWrap.style.display` hide when both `titleEl` and `subtitleEl` are empty, cleanly collapsing the meta area in the topBar.
- Collection/exhibit-wall callers always pass real titles and are unaffected.

### Verification
Pending live confirmation on deployed site: P5/SVG/C2/A-Frame pieces should show title + description in the metadata card; the full-view overlay should show only the piece with no title/description text; Three.js pieces unchanged.

### Follow-up correction — Full transparency grid restored for ALL piece engines (2026-07-01)

After live testing, the "title + card-desc only" card for non-Three.js pieces was found insufficient. DECISIONS.md entry 2026-06-20 ("AI Profile/Persona Attribution Per Version") establishes that every generated piece must show the full transparency grid: Engine, Version, Interaction, AI Profile, AI Persona, Creative Prompt, About, Embed Source. Only `image.php` (images not generated on this site) is exempt.

**Fix:** Removed the `$isThree` gate that was restricting non-Three.js pieces to a stripped card. The card-grid now renders for **all** engine types. Engine-specific text is confined to two fields:
- `card-desc` paragraph: Three.js → 3D canvas description; A-Frame → WebXR/scene description; all others → gallery-room description.
- Interaction row: Three.js → orbit/fly instructions; A-Frame → look-around/walk; all others → orbit/walk-floor.

`image.php` is a separate file and was not touched.

---

## 2026-07-01 — Collection Fullscreen and Slideshow Description Fix

### Context

Two issues reported with `/immersive/collections/{slug}`:

1. **Slideshow overlay did not cover the full browser viewport.** `createReadOnlyFullViewOverlay` used `position:absolute;inset:0`, positioning the overlay relative to `.stage-wrapper` (its nearest positioned ancestor, which is only 55 vh tall). This meant the overlay was visually constrained to the stage area even when the user expected a fullscreen experience.

   On iOS Safari, `shell.requestFullscreen()` is always rejected (iOS Safari has never supported the Fullscreen API for non-`<video>` elements). The existing `.catch()` handler already calls `syncFullscreenState(true)` unconditionally, adding the `.fullscreen` class and applying `.stage-wrapper { position: fixed; inset: 0; width: 100dvw; height: 100dvh }` via CSS — so the **fullscreen button for the 3D gallery room** was already functional on iOS Safari via this CSS fallback. The overlay was the missing piece.

2. **Description text appearing in collection slideshow overlays.** `collection.php` was passing `'description' => $pieceFullViewDescription` (piece description or fallback to prompt) and `'description' => $altText` (media alt text) in the `full_view` arrays for pieces and images respectively. `createReadOnlyFullViewOverlay` renders `item.description` in a footer paragraph, causing the text to appear inside the overlay. Piece.php had already stripped its fullView items of description in a prior session; collection.php had not been updated consistently.

### Implemented

**`public/assets/js/immersive-gallery.js` — `createReadOnlyFullViewOverlay` (line 854)**

Changed `position:absolute` to `position:fixed` in the root overlay element's inline style. The overlay is appended to `stageEl.parentElement` (`.stage-wrapper`), which has `position:relative` but no `transform`, `filter`, or `perspective` — so `position:fixed` escapes `overflow:hidden` and positions relative to the viewport. z-index:145 remains correct: above the fullscreen stage-wrapper (z-index:120) and below the toast container (z-index:200). This change affects both collection slideshows and individual piece full-view overlays — both now cover the full browser viewport when opened.

**`public/app/views/immersive/collection.php`**

- Piece `$fullView` (lines 57–64): removed `'description' => $pieceFullViewDescription`.
- Media asset `full_view` (lines 95–102): removed `'description' => $altText`.

Title and subtitle are retained in both cases (user specified "no description text," not "no title/subtitle"). The `descriptionEl` in `createReadOnlyFullViewOverlay` was already hidden when `item.description` is absent or empty (prior session fix), so no JS change is needed.

### Verification
Pending live confirmation: collection slideshow opens covering the full browser viewport; no description text appears in any slide; individual piece full-view overlays also cover the full viewport.

### Follow-up fix — Collection fullscreen button not working on Safari iOS (2026-07-01)

Live testing confirmed the fullscreen button on platform collections did not work on Safari iOS, while the same button on individual piece pages did. Root cause: `collection.php`'s fullscreen JS was an earlier, underdeveloped version of the code that piece.php had already evolved past.

**Two concrete gaps:**

1. **Missing `lockImmersiveScroll()` / `unlockImmersiveScroll()`** — piece.php locks page scrolling with `document.body.style.position = 'fixed'; top: -${scrollY}px`. This is the only reliable technique to prevent iOS Safari's momentum scrolling from operating behind a `position:fixed` overlay. collection.php only set `overflow: hidden` on body/html, which iOS Safari ignores for touch-scroll purposes. Without the body lock, iOS would continue scrolling the page behind the fullscreen stage, causing the fixed overlay to appear to shift or fail to cover the visual viewport.

2. **No iOS Safari pre-check in `toggleFullscreen()`** — piece.php detects iPhone WebKit before calling `shell.requestFullscreen()` and immediately calls `syncFullscreenState(true, { mode: 'focus' })` then returns. collection.php called `requestFullscreen()` unconditionally (which always rejects on iOS), then handled the rejection in `.catch()`. While the catch path should theoretically work, skipping the doomed API call is the safer and faster path on iOS.

**Fix:** Replaced collection.php's fullscreen JS block with a fully up-to-date implementation matching piece.php:
- Added `let lockedScrollY = 0; let immersiveScrollLocked = false;`
- Added `lockImmersiveScroll()` and `unlockImmersiveScroll()` functions (body position-lock technique)
- `toggleFullscreen()`: pre-checks `isIPhoneWebKitBrowser()` first; skips `requestFullscreen()` on iPhone
- `syncFullscreenState(isFull, options = {})`: accepts options, sets `shell.dataset.immersiveMode`, calls `lockImmersiveScroll()`/`unlockImmersiveScroll()` instead of inline overflow toggles
- Fullscreen init: passes `{ mode: isIPhoneWebKitBrowser() ? 'focus' : 'fullscreen' }`

The `window.addEventListener('message', ...)` handler and `creatr-iframe-ready` postMessage were already present in collection.php and needed no change.

---

## 2026-07-01 — Celestial Theme Import from fornesusart

### Context

The long-term goal is to retire `fornesusart` and reassign its database and domain to `augment-humankind`. As a prerequisite, the fornesusart visual identity needed to be importable as a selectable theme in augment-humankind's admin Design panel. Three phases of work were completed this session.

### Phase 1 — Color Palette and Layout Theme Options

Added "Celestial" as a new option in both the Layout Theme and Color Palette dropdowns in the admin Design tab (`/admin/site-identity?tab=design`).

**Files changed:**
- `public/app/controllers/Admin/SiteIdentityAdminController.php` — added `'celestial' => 'Celestial — Cosmic dark, parchment & amber glow'` to `themeOptions()`.
- `public/app/views/admin/site-identity/index.php` — added `<option value="celestial">` to the palette `<select>` and a full 24-field `celestial:{...}` entry to the JS `PALETTES` object.

**Color values** (HSL `"H S% L%"` format):
- Light mode: warm parchment bg (`44 40% 93%`), deep charcoal ink (`267 25% 15%`), darkened amber primary (`33 60% 38%`), deep navy secondary (`231 45% 30%`). All meet WCAG AA.
- Dark mode: pure black bg (`0 0% 0%`), parchment text (`44 47% 83%`), amber primary (`38 53% 51%`) — matches fornesusart exactly.

### Phase 2 — Fonts, Animations, Preview Fix, Custom CSS Field

**Preview Light/Dark button bug fixed:** `PREVIEW_MAP_DARK` in `index.php` only covered 2 of 10 dark color fields. Expanded to all 10 so clicking ☾/☀ in the admin correctly flips Primary/Secondary/Accent button colors as well as background/foreground.

**Fonts imported from fornesusart (self-hosted woff2):**
- Copied 4 files to `public/assets/fonts/`: `pinyon-script-latin.woff2`, `lora-normal-latin.woff2`, `lora-italic-latin.woff2`, `courier-prime-latin.woff2`.
- Added `@font-face` declarations at top of `public/assets/styles.css`.
- Set `data-layout-theme="celestial"` on `<html>` before first paint via inline script in `header.php` (reads `$_ahS['theme']`).
- Added `[data-layout-theme="celestial"]` CSS rules: Pinyon Script for h1/h2/h3/`.brand`, Lora for body, Courier Prime for code/pre/kbd.

**Cosmic background animations:**
- Copied `cosmos.js` from fornesusart to `public/assets/js/cosmos.js`. No modifications needed — it already skips `admin-body` pages, respects `prefers-reduced-motion`, and uses no fornesusart-specific variables.
- `header.php` injects `#celestial-background` div (3 nebula-wash divs + astrolabe SVG) immediately after `<body>` when `$_ahS['theme'] === 'celestial'`.
- `footer.php` conditionally loads `cosmos.js` when celestial theme is active (using `$_ahFooterSettings['theme']`, already read there).
- `styles.css` (end of file): added all CSS for the celestial system — `body::before` star field (45+ `radial-gradient` layers), nebula-wash + drift keyframes, astrolabe rotation, `#cosmos-stars` rotation, `.cosmos-star` twinkling, low-power overrides, `prefers-reduced-motion` and `prefers-contrast` media queries.
- `body { background: transparent }` and `html { background: hsl(var(--paper)) }` when celestial theme is active — required for the `body::before` star field to be visible through the transparent body.

**Custom CSS admin field:**
- Added `custom_css` field: stored in `settings_json` fallback (no DB migration — `SiteSettings::current()` and `updateSettings()` already support this fallback path).
- Added `custom_css` to `$allFields` and `resolveSettingsData()` in `SiteIdentityAdminController.php`.
- Added monospace textarea in admin Design tab (12 rows, before Save button).
- Injected as raw `<style><?= $_ahS['custom_css'] ?></style>` in `header.php` (admin-only input, no escaping needed).

**Files changed:**
- `public/app/views/admin/site-identity/index.php` — PREVIEW_MAP_DARK fix, Custom CSS textarea
- `public/app/controllers/Admin/SiteIdentityAdminController.php` — `custom_css` field support
- `public/assets/styles.css` — @font-face declarations + celestial layout theme CSS block
- `public/app/views/partials/header.php` — `data-layout-theme` inline script, celestial background HTML, custom CSS injection
- `public/app/views/partials/footer.php` — conditional `cosmos.js` load
- `public/assets/fonts/` (new dir) — 4 woff2 font files
- `public/assets/js/cosmos.js` (new file) — copied from fornesusart unchanged

### Verification
Live preview confirmed on PHP dev server (port 8080):
- Dark mode: black void, parchment text (`44 47% 83%`), amber accents, star field, nebula blobs, rotating astrolabe, twinkling DOM stars, canvas shooting comets.
- Light mode: warm parchment background, dark charcoal text, amber accents, subtle nebula wash visible as a soft cosmic blush on the parchment.
- Fonts: Pinyon Script on all headings and site brand, Lora on body copy.
- Admin preview Light/Dark toggle: verified via code review (OAuth blocks browser login in preview).

---

## 2026-07-01 — Headless CMS Compliance Audit and Gap Closure

### Context

User identified that storing `custom_css` in `settings_json` violates the headless CMS goal that all data lives in explicit MySQL columns. A full audit was run to assess compliance.

### Audit Findings

**Compliant (no action needed):**
- JSON API: 20+ routes in `ApiController.php` serve posts, pages, art pieces, collections, media, and feeds as `application/json`
- `site_settings`: 47+ fields are proper columns; only `custom_css` was missing
- Public navigation: `ah_public_navigation_items()` reads from `navigation_items` table (DB-driven at runtime)
- Admin nav ordering: `admin_nav_order_json` is a dedicated column (added 2026-06-17)
- Hardcoded page fallbacks: placeholder content for home/services/notes/contact is overridden by managed pages; API always serves managed content, never the fallbacks
- System nav items: defined in `NavigationItem::SYSTEM_ITEMS` in PHP but seeded to DB; runtime is DB-driven
- `users.social_links` JSON blob: intentional; flexible key-value for arbitrary social platform URLs

**Gaps closed:**

#### Gap 1 — `custom_css` in `settings_json` blob
`SiteIdentityAdminController::$allFields` included `custom_css` but the `site_settings` table had no column for it, causing values to be stored in the `settings_json` JSON blob — invisible to SQL, DB tooling, and API consumers.

**Fix:** New migration `docs/migrations/2026-07-01-custom-css-column.sql` adds `custom_css MEDIUMTEXT NULL AFTER palette` and includes a one-time data migration to move any existing value from `settings_json`. No PHP changes needed — `SiteSettings::availableColumns()` queries `INFORMATION_SCHEMA.COLUMNS` at runtime; once the column exists, `updateSettings()` writes directly to it.

**Migration must be applied manually:** `mysql … < docs/migrations/2026-07-01-custom-css-column.sql`

#### Gap 2 — Footer navigation hardcoded in PHP
`footer.php` hardcoded 4 navigation links (Home, Portfolio, Blog, Contact) as static HTML. Admin had no way to change footer links without editing PHP.

**Fix:** Replaced with a loop over `$navigationItems` (already in scope from `header.php`'s call to `ah_public_navigation_items()`). Footer now reflects the same DB-driven, admin-orderable navigation items as the header. Live verification confirmed 8 DB items now render in the footer.

### Files Changed
- `docs/migrations/2026-07-01-custom-css-column.sql` (new)
- `public/app/views/partials/footer.php` — hardcoded nav replaced with `$navigationItems` loop
- `README.md` — new migration added to setup sequence

---

## 2026-07-01 — Session Summary: Celestial Theme and Headless CMS Closure

All work from this session is live on the local dev server (`php -S 127.0.0.1:8080 -t public`) connected to the remote Hostinger MySQL database.

### Accessible features

**Public site (no login):**
- Celestial theme active: black void, parchment text (`44 47% 83%`), amber accents (`38 53% 51%`), Pinyon Script headings, Lora body text, Courier Prime code
- Cosmic animations: nebula wash (3 drifting blobs), rotating astrolabe SVG, twinkling DOM stars (14–28 spans), canvas shooting comets (3/min)
- Light mode: warm parchment background (`44 40% 93%`), dark charcoal text, amber accents, subtle nebula blush
- Footer navigation: DB-driven via `navigation_items` table (was 4 hardcoded links; now reflects all visible admin-managed items)

**Admin panel (`/admin`, login required):**
- Design tab: Celestial in both Layout Theme and Color Palette dropdowns; palette auto-fills all 24 color fields; Light/Dark preview buttons work correctly; Custom CSS textarea persists to `site_settings.custom_css` column and injects site-wide
- All other admin sections unchanged

### Migration applied
`docs/migrations/2026-07-01-custom-css-column.sql` was applied to the live database. `custom_css MEDIUMTEXT NULL` is now a proper column in `site_settings`.

---

## 2026-07-02 — Portable-CMS Setup Readiness Remediation

### Context
Audit of readiness for the coupled-CMS goal: clone the codebase, point it at
an empty MySQL database + `.env` + OAuth apps, and get a working site with
proper placeholders until configured. Audit verdict: installer, readiness
checker, feature flags, setup gate, and inline placeholder pages were already
in place (commit 870ad66); the gaps were installer failsafes, a canonical
setup document, duplicated env-loading code, and one site-specific fallback
label.

### Implemented
- **Installer existing-data failsafe** (`scripts/setup-database.php`):
  read-only `preflightExistingData()` scan runs before any step. If the
  target DB has entries (admins, users, pages, posts, art pieces, exhibits,
  media, comments), a boxed warning + counts summary prints; interactive
  (TTY) runs must confirm, non-TTY runs and `--yes` proceed after the
  summary, keeping `git pull && php scripts/setup-database.php` unattended-
  safe. Chosen via AskUserQuestion: TTY-confirm + `--yes` over warn-only.
- **Seed-secret warning**: `encryptedSeedSecret()` now emits one STDERR
  warning when `RECAPTCHA_SECRET_KEY` is set but cannot be encrypted
  (missing/invalid `AI_SETTINGS_ENCRYPTION_KEY`) instead of silently seeding
  NULL form secrets.
- **Shared env loader** (`public/app/helpers/env.php`, new):
  `ah_load_env_file()` / `ah_env()` extracted from `public/index.php`;
  `public/index.php` (`loadEnvFile`/`configValue`), `scripts/setup-database.php`
  (`loadEnvFile`/`envValue`), and `scripts/check-portable-launch-readiness.php`
  (`load_env_file`/`env_value`) are now thin wrappers. Identical semantics
  (process env wins, quote stripping, silent missing files); no behavior change.
- **SETUP.md** (new, repo root): numbered, verifiable setup procedure for a
  human or agent — prerequisites, env table, DB creation, installer flags,
  readiness check, OAuth app creation, first admin login, post-login
  configuration, and duplication steps. README links to it and documents `--yes`.
- **Nav fallback label**: `Field Notes` → `Notes` in
  `ah_fallback_navigation_items()` (renders only when `navigation_items` is
  empty/unreachable; live site unaffected).

### Decisions (via AskUserQuestion)
- Empty-DB homepage: runtime placeholder (already implemented in
  `public/index.php` — starter home/services/notes/contact views render when
  no page row exists; only unpublished/trashed rows 404). No installer
  seeding of a home page.
- Verification scope: readiness only — no scratch database, no test clone.
  The codebase must be *ready* to duplicate; the duplication itself happens
  later.

### Verified (readiness-only, existing local env)
- `php tests/feature-flags.php` — 20 passed, 0 failed.
- `php -l` clean on all changed files.
- Dry-run installer: pre-flight summary prints (incl. 88 art pieces after
  fixing the probe from `platform_art_pieces` to the real `art_pieces`
  table); no prompt in dry-run; all 23 steps already applied.
- Piped (non-TTY) real run proceeds without prompting; `--yes` run proceeds;
  both no-op idempotently.
- `DB_NAME=nonexistent…` override reaches MySQL as that DB (process-env-wins
  intact through the shared loader).
- Secret warning fires with an invalid encryption key, silent with the real one.
- Readiness checker exits 0 (1 warning). Local web smoke test after the env
  refactor: `/`, `/contact`, `/blog` all 200.
- cosmos.js confirmed reachable only via DB `custom_js` (seeded by
  `--with-example-content`); fresh sites get no star animations. Do not
  re-audit this.

### Not done / open
- The "REVIEW REQUIRED Before Platform Deletion" block (2026-06-14) remains
  open — unrelated to this pass.

## 2026-07-02 — Agentic Markdown Reconfiguration + Design System Reframe

### Context
Following the portable-CMS readiness confirmation, the user requested DESIGN.md
development and reconfiguration of AGENTS.md/CLAUDE.md/GEMINI.md and related
files for maintainability, staying true to multi-tool use (Claude Code,
Antigravity, Codex, Opencode Go, Gemini CLI, and others).

### Decisions (via AskUserQuestion, all explicitly approved)
- **DESIGN.md scope**: "Both are themes, not identity" — DESIGN.md now
  describes the multi-site CMS design *system*; the confirmed Pareto Derived
  Identity is preserved verbatim as a theme instance, Celestial documented as
  a second instance, with a system-constants paragraph (accessibility floor,
  authored-content-only, structure-carries-credibility, no attention-economy
  patterns). Two Observed Taste entries added (2026-07-01 Celestial adoption;
  2026-07-02 themes-not-identity choice).
- **AGENTS.md** (diff shown and approved per the AGENTS.md Safeguard):
  tool-agnostic Mode table; "Six Rules" → "Seven Rules" fix in Session
  Constraints; plan-mode gallery-suppression note absorbed from
  CLAUDE.md/GEMINI.md; Project Specific Rules populated with the coupled-CMS
  conventions (schema dual-ship, no hardcoded site content, feature-flag
  registration; platform/ is instance-only legacy).
- **CLAUDE.md / GEMINI.md**: reduced to thin shims pointing at AGENTS.md,
  with a Claude Code mode-mapping line. Their duplicated plan-mode note now
  lives once in AGENTS.md.
- **EVAL_PROMPT.md**: header fixed to Seven Rules; new check item 8 for
  Rule 7; Mandatory Checks renumbered 9–14.
- **DECISIONS.md**: 130 pre-2026-07 sessions (≈380KB) archived to
  docs/decisions-archive.md; Project Profile, all 2026-07 sessions, and the
  open "REVIEW REQUIRED Before Platform Deletion" block carried forward
  (now under OPEN ITEMS at the top of this file).
- **MEMORY.md**: restructured (user-approved) from 259 chronological lines
  into topical sections (Stack & Deployment; Standing Decisions ×3; UI &
  Editor Patterns; Regression Watchlist; Closed Investigations). All dates
  preserved; superseded intermediate steps of closed investigations folded
  into their final entries with do-not-relitigate guards intact.

### Duplication-readiness confirmation (same session)
Confirmed to the user: the codebase is ready to copy as-is to a new
deployment (empty DB + .env + OAuth apps), and future changes propagate
safely provided the three conventions now codified in AGENTS.md → Project
Specific Rules are honored.

## 2026-07-02 — Remaining Agent-Specific Markdown Alignment

### Context
Follow-up to the agentic markdown reconfiguration: user asked for the same
treatment on Gemini, Replit, and any other agent-specific files not
explicitly mentioned. Survey found `.github/copilot-instructions.md` (stale,
inherited from the IndieWeb/Next.js predecessor project), `.gemini/settings.json`
(already correct), synced `.agents/skills/` + `.claude/skills/` dirs, and no
Replit config (platform/ is the retired app's reference export).

### Implemented
- `.github/copilot-instructions.md` rewritten as a thin shim: Seven Rules
  priority (was "Six"), removed nonexistent skills (indieweb-specs,
  indieweb-principles, posse-syndication, security) and Next.js/microformats
  guidance (Server Components, `use client`) left over from the predecessor
  project; added Copilot mode mapping onto AGENTS.md → Mode and the
  coupled-CMS reminder. Durable behaviors kept: feed-route protection,
  AGENTS.md edit guard, no auto-syndication.
- `replit.md` (new, root): thin shim declaring Replit is NOT a runtime
  target (production is Hostinger/PHP), `platform/` is reference-only with a
  read-only legacy DB, plus the correct run command and SETUP.md pointer if
  the repo is ever opened in Replit.
- No shims created for Codex, Opencode Go, or Antigravity — they read
  AGENTS.md natively; speculative per-tool files would add maintenance
  burden without benefit.
- `platform/`'s own legacy memory markdown was reference-only and is now gone
  with the removed legacy app folder.

## 2026-07-02 — Platform Folder Redundancy Audit (findings only, no changes)

### Context
User asked whether `platform/`'s best features are implemented or improved in
the PHP app. Explore agent inventoried ~90 platform capabilities (agent loop
logged per Agent Use rule); uncertain parity items verified directly against
PHP code.

### Verdict
`platform/` is functionally redundant — every user-facing feature is
implemented in PHP, most improved. The former cron blocker is stale:
scheduled-tasks.yml now hits PHP endpoints
(`/api/cron/refresh-feeds`, `/api/cron/publish-posts`).

### Gaps where the platform version was better (reference value before deletion)
1. Search depth: platform had FULLTEXT boolean MATCH/AGAINST with relevance
   ranking, prefix matching, short-token LIKE fallback, and highlighted
   HTML-safe snippets (lib/post-search.ts). PHP /search is LIKE-only,
   newest-first (its "relevance" option doesn't rank), no snippets — though
   PHP search is broader (6 content types vs posts-only) and platform's
   filter-rich search UI (date range/sources/author/recent searches) has no
   PHP equivalent.
2. Medium adapter: platform had 9 adapters incl. medium.ts; PHP has 8 (no
   Medium). Possibly intentional (Medium's write API is moribund) — confirm.
3. Stored-HTML sanitization: platform sanitized HTML to an allowlist
   (lib/html.ts). PHP strips tags for content_text but appears to store/render
   feed-imported HTML unsanitized — potential third-party-feed XSS; verify.
4. Typed API contract chain (OpenAPI→Zod→React client via Orval): no PHP
   equivalent; docs/api.md is hand-maintained. Architecturally N/A for
   no-framework PHP; the drift-prevention idea is the loss.
5. /api/healthz: absent in PHP (trivial).

### Improved beyond platform (highlights)
Polymorphic comments (4 content types vs posts-only); AI refine plan+patch
protocol with draft attempts/forks; 10 themes + per-theme DB code + AI theme
generation; feature flags; portable installer + SETUP.md; forms/newsletter;
unified media library; piece downloads/templates; cron via GitHub Actions
(no resident worker — right for shared hosting).

### Deletion readiness after this audit
Remaining: confirm two operational items (2026-06-18 AI Personas SQL
migration + thumbnail-migration re-run on production), decide whether to
port gaps 1–3 first, then owner sign-off per OPEN ITEMS.

## 2026-07-03 — DESIGN.md Theme Customization Documentation

### Context
Following the user-approved implementation plan, updated the creative identity document (`DESIGN.md`) to reflect the CMS codebase's dynamic theme-switching and color customization architecture.

### Decision
Added details to `DESIGN.md` under the `Declared Preferences` section for `Color direction` and `Layout disposition`:
- **Color direction:** Documented that light and dark mode colors are customizable via the admin panel (Site Identity → Design) using HSL variables mapped via CSS custom properties (`--sp-*`), enabling per-deployment palette overrides.
- **Layout disposition:** Documented the availability of 10 built-in theme presets (e.g. Bauhaus/Pareto, Celestial, traditional, academic, minimalist, and comfort) which can be customized or extended with inject-ready custom CSS, JS, and HTML body wrappers stored in the database.

## 2026-07-03 — C2.js Interactive pointer-coordinate fix (piece 103 "no interactivity")

### Context
User reported Mistral Vibe C2.js Interactive pieces (piece 103) showed no
interactivity, suspecting weak-model generation. Investigation (one Explore
agent loop over the generation pipeline, plus DB inspection of version 222
and browser measurement) showed generation was CORRECT: the stored code has
full pointerdown/move/up drag handlers and passed the c2_interactive
preflight. The defect was a runtime/prompt contract mismatch: the generation
prompt mandates `(clientX - rect.left) * (canvas.width / rect.width)` for
pointer mapping, but piece-runtime.js letterboxed the fixed 1280×720 bitmap
inside the element with object-fit:contain, skewing every hit-test by up to
±36 canvas px in non-16:9 containers — larger than piece 103's drag targets.

### Decision (user-approved plan)
Aspect-lock the c2 canvas ELEMENT box to the bitmap instead of letterboxing
inside it: new fitCanvasBox() in public/assets/js/piece-runtime.js sizes the
element to the contained rectangle (host flex-centered), preserving the
distortion fix that object-fit provided while making the prompt's formula
exact on every surface. Also added touch-action:none (runtime + export
bootstrap in piece-render.php) so touch drags aren't eaten by scrolling.
Existing stored pieces become interactive with no regeneration and no prompt
changes. Regression tests updated/added in tests/three-runtime-consistency.php.
Verified: element rect 896×504 vs bitmap 1280×720 (exact 16:9 match), no
piece-error, suites pass (110/0 generation; 79 pass consistency with only the
2 pre-existing gyro failures also present on HEAD).

## 2026-07-04 — C2 loadImage Promise contract (new-generation "then is not a function" crash)

### Context
A fresh Mistral Vibe C2 interactive generation crashed at boot with
"TypeError: runtime.loadImage(...).then is not a function": the runtime's
loadImage returned a bare HTMLImageElement, but models guess all three call
styles (.then(), await, plain sync pass-through). Only the sync and await
styles happened to work; .then crashed the sketch after passing preflight.

### Decision
loadImage in all three C2 runtimes (public/assets/js/piece-runtime.js,
public/assets/js/immersive-gallery.js, piece_export_document bootstrap in
public/app/helpers/piece-render.php) now returns a Promise that resolves to
the image on load, carries the element as __creatrImage, and the draw
helpers unwrap it via resolveImageRef() — making await, .then(), and sync
pass-through all valid. DB survey of every stored C2 version confirmed only
await/sync styles exist, so no stored piece regresses. Both C2 generation
prompts now document the Promise contract. Regression tests added to
tests/three-runtime-consistency.php; all three patterns verified end-to-end
in-browser against the live runtime and /image/82 (marker + image pixels
drawn, no piece-error).

## 2026-07-05 — C2 media guard vs capture-safe data: URLs; downloads in immersive view; regular-view fullscreen overlay

### Context
C2/C2-interactive pieces showed "C2 media helpers may only load same-origin
CMS media paths…" on /pieces/{id} and produced blank PNGs, while other
engines were fine. Stored code was correct (runtime.loadImage('/image/82')):
piece_render_iframe() renders with capture_safe_media, which rewrites CMS
refs to data: URLs (keeps the canvas untainted for PNG capture), but the C2
loadImage guard in piece-runtime.js only accepted literal CMS paths — it
rejected the very data: URL the server substituted, so nothing drew and the
capture copied a blank canvas. Only C2 routes media through this guard.

### Decision (user-approved plan)
1. Guard fix: piece-runtime.js gains isInlineMediaSrc (data:image/, blob:)
   and resolveRuntimeMediaSrc (inline pass-through, else the existing
   normalizeCmsMediaPath — also fixing the latent rejection of absolute
   same-origin URLs). loadImage resolves-then-rejects; managed-media
   tracking now counts inline srcs so PNG capture waits for their decode.
   Same guard parity in immersive-gallery.js createC2MediaHelpers, marked
   KEEP IN SYNC (creatr-media-path-guard). Generation-time validation stays
   strict (CMS paths only); ZIP-export bootstrap was already guard-free.
2. Immersive downloads: all three mounts in immersive-gallery.js return
   { destroy, getCaptureSurface } (three/aframe get preserveDrawingBuffer);
   three/aframe capture the stage canvas (user's current perspective, per
   user choice), gallery-room engines capture the artwork's own canvas,
   c2-interactive snapshots the open overlay iframe. public-piece-download.js
   exposes window.CreatrPieceDownload primitives; immersive piece.php adds a
   Download Piece / Download PNG cluster in .stage-wrapper (visible in
   fullscreen, gated !$isStaticEmbed).
3. Regular-view fullscreen: expand toggle on .piece-canvas-container +
   fixed bottom toolbar (Download Piece / Download PNG / Close) via new
   piece-fullscreen.js (native requestFullscreen, iPhone-WebKit CSS
   fallback, Escape/fullscreenchange sync, focus restore).
Verified locally against the deployment DB: c2 (106) renders image-82 with
no guard error and exports a non-blank untainted PNG on regular, fullscreen,
and immersive surfaces; three (107), aframe (109), svg (108), p5 (105), and
c2-interactive overlay (104) all capture non-blank PNGs in immersive; ZIP
export embeds media as data: URLs and stays guard-free; suites pass
(118/0 generation; 82 pass consistency with only the 2 pre-existing gyro
failures also present on HEAD).

## 2026-07-05 — Immersive Collection Slideshow Traversal and Piece Interaction

### Context
User reported that the immersive collection slideshow (e.g. `/immersive/collections/apocalyptic`) only allowed viewing/animating the active piece, rather than enabling a complete slideshow traversal of all collection pieces. Touching a piece on the 3D VR gallery wall did not open the slideshow at that piece (or did not open it at all for Three.js/A-Frame pieces because their `full_view` was previously set to null to avoid WebGL context conflicts). Clicking the slideshow button always hardcoded the start index to 0.

### Decision (user-approved plan Option A)
1. **Unified Traversal & WebGL Suspension**: We restore `full_view` iframe renders for Three.js and A-Frame collection pieces in the PHP view. To prevent WebGL context limit conflicts and performance issues (especially in Safari) when multiple 3D scenes run simultaneously, we implement a resource-saving protocol. When the slideshow overlay is open (`onOpen`), the main gallery wall's Three.js rendering loop is suspended (`isWallSuspended = true`) and all active wall slot WebGL contexts are destroyed. When the overlay is closed (`onClose`), the wall rendering loop resumes and the visible slots are progressively re-hydrated.
2. **Active Slide Tracking**: Added `getActiveIndex()` on the exhibit wall viewer to determine the index of the piece closest to the camera center target. Clicking the slideshow button queries `getActiveIndex()` to open the slideshow starting with the currently focused piece on the wall.
3. **Interactive Touch Open**: Clicking/touching any piece in the immersive VR view maps to `readOnlyOverlay.openAt(slideshowIndex)`, correctly launching the slideshow overlay at that piece's index. Clicking P5.js, C2.js, and interactive C2.js pieces in gallery immersive VR modes successfully opens the slideshow/fullscreen view within the browser.

### 2026-07-05 Follow-Up — Ghost Click Mitigation & Image Support in getActiveIndex
1. **Ghost Click Prevention**: On mobile Safari and touchscreen browsers, the 300ms delayed synthetic click event after pointerup/touchend targeted the newly visible overlay background (`root`), triggering the backdrop-close listener immediately and exiting the slideshow. To resolve this:
   - Changed overlay `openAt` calls to execute inside a `setTimeout(..., 50)` delay, allowing pointer events to fully disperse before rendering the overlay.
   - Increased the overlay's backdrop click guard to 500ms (`elapsed < 500`).
   - Unified the click handler inside `onPointerUp` to go through a local `openSlideshowAt()` wrapper.
2. **Image Support in getActiveIndex**: Updated `getActiveIndex()` to match both `piece` and `image` kinds so that the wall correctly calculates the closest item when images are active.
3. **Debugging Logs**: Added stack trace printing (`new Error().stack`) inside `openAt()`, `close()`, and `suspendExhibitWall()` to trace execution call stacks in the browser console.

## 2026-07-05 — Preserving OrbitControls Export in Offline Three.js Bundles

### Context
When downloading a platform collection, clicking on a Three.js piece in the slideshow mode failed with a `TypeError: OrbitControls is not a constructor` at runtime inside the iframe. The same crash affected standalone downloaded Three.js pieces (`/pieces/{id}/download`).

### Decision (user-approved plan Option 1)
1. **Preserve OrbitControls Export**: We resolved the crash by removing the regex replace statement in `piece_export_three_orbitcontrols_inline_source()` inside `public/app/helpers/piece-render.php` that was stripping out `export { OrbitControls };`.
2. **Dynamic ES Module Resolution**: Preserving the export statement ensures that the dynamic module bootstrapper `await import(creatrOrbitUrl)` can successfully load and resolve the `OrbitControls` constructor offline without any internet connection.
3. **Verified**: Verified that existing Three.js runtime consistency test suites pass cleanly and OrbitControls is correctly exported in the bundled offline source.

### 2026-07-05 Follow-Up — OrbitControls Keyboard Controls & Collection ZIP Packaging
1. **OrbitControls Keyboard Controls**: Called `controls.listenToKeyEvents(window)` after instantiating `OrbitControls` in `piece-runtime.js` and in both the bundle-mode and CDN-mode `piece-render.php` bootstrap templates. This enables keyboard navigation (WASD/arrows) for focused regular views and downloaded index files.
2. **Collection ZIP Packaging**: Updated `collection_export_build_manifest()` to compile and write each item in the collection inside its own standalone directory under `pieces/{slug}/` (containing its own standalone `index.html`, assets, styles, scripts, and runtime files). Updated the packaging loop in `collection_export_bundle()` to support files using `source_path` as well as raw string `data`.

## 2026-07-07 — Automated ALGORITHMS.pdf Publishing via GitHub Actions

### Decision
`ALGORITHMS.pdf` is now built and published automatically by a new GitHub
Actions workflow (`.github/workflows/publish-algorithms-pdf.yml`). The
workflow triggers on pushes to `main` that touch `ALGORITHMS.md` or
`diagrams/**`, plus manual dispatch from the Actions tab.

### Publishing strategy
A **rolling GitHub Release** tagged `algorithms-latest` — the tag moves
forward on each rebuild, so there is always exactly one current PDF. The
PDF is a release asset, not committed to the tree (`.gitignore` keeps
`ALGORITHMS.pdf` ignored). `--latest=false` prevents the rolling release
from appearing as the repo's "latest release" in the sidebar.

### Dependency: md-to-pdf
`md-to-pdf` (npm) is installed ephemerally in the GitHub Actions runner.
It uses Puppeteer/headless Chromium — the same rendering engine as the
VS Code "Markdown PDF" extension the owner uses locally. No project
dependency is added. If `md-to-pdf` breaks or is abandoned, the fallback
is the VS Code extension + manual upload via the Releases UI.
Documented in `docs/dependencies.md`.

### Caveat
CI-generated PDF may differ slightly from the VS Code extension output
(Ubuntu runner fonts vs. macOS fonts, page break placement). Review the
first automated build output and add custom CSS to the workflow if
adjustments are needed.

### Files
- `.github/workflows/publish-algorithms-pdf.yml` — new workflow
- `docs/dependencies.md` — new `md-to-pdf` entry
- `docs/README.md` — updated to reference the automated workflow

## 2026-07-08 — 3D model uploads (OBJ/GLTF/GLB) + Tone.js movement sonification

### Decision
Two immersive-gallery features, built together (plan:
`~/.claude/plans/can-you-gauge-the-compressed-cocoa.md`).

**3D model uploads.** OBJ/GLTF/GLB accepted into the media library and
auto-wired into AI-generated Three.js/A-Frame pieces.
- Cap: **64 MB** (matches the video cap and the hard-coded
  `SET SESSION max_allowed_packet = 67108864` in `upload.php`; no infra change).
- Routed **by file extension**, not finfo MIME (`.glb`→octet-stream,
  `.obj`→text/plain, `.gltf`→json are unreliable), then stored under a
  **canonical `model/*` MIME** so the grid/picker/serve classify reliably.
  New `upload_model_media()` + `ALLOWED_MODEL_EXT`; gated on `media_models`.
- Consumption: no new ref syntax — an uploaded model's `/media/{id}` already
  matches the cms-media allowlist. `GLTFLoader`/`OBJLoader` are attached to each
  piece's instrumented `THREE` in **both live runtimes** (immersive-gallery.js
  via a contained dynamic `import()`, piece-runtime.js likewise) so generated
  code calls `new THREE.GLTFLoader().load('/media/{id}', …)` with no
  preflight-forbidden `import`/`fetch` token. A-Frame uses `<a-asset-item>` +
  `gltf-model`/`obj-model` via an explicit, model-only exception to the base
  prompt's `<a-asset-item>` ban. OBJ is geometry-only for v1.

**Movement sonification (Tone.js).** Optional, prompt-driven.
- Tone.js is **self-hosted** at `public/assets/vendor/tone/Tone.js` (Rule 6 /
  vendor rule; documented in `docs/dependencies.md`), lazy-loaded only on the
  "Tap to enable sound" gesture (browser autoplay policy).
- Params are **data, not code**: the AI emits a 4th ```sonic``` JSON block
  ({tempo, scale, instrument, feel}); generated code never touches audio. Stored
  in a new optional `art_piece_versions.sonic_params` column. The immersive
  runtime owns Tone.js and drives it from the same per-frame camera motion the
  navigation legs produce (a new "audio leg"). Only the focused/active piece
  sonifies. Gated on `art_piece_sonic_params_supported()` (a probe of the
  `art_piece_versions.sonic_params` column — there is no `ai_pieces_sound`
  feature flag).
- `validate_art_piece_sonic_params()` **soft-fails** (coerce to nearest
  supported instrument/scale, clamp tempo; malformed/missing → null "no sound")
  and is **decoupled** from code validation so it never blocks valid code.

### Schema (dual-shipped; schema.sql is frozen — NOT edited)
- `docs/migrations/2026-07-08-art-piece-version-sonic-params.sql` +
  `ensureColumn` step in `setup-database.php`.
- `docs/migrations/2026-07-08-exhibit-media-kind-model.sql` (adds `'model'` to
  `exhibit_media_items.media_kind`) + a new idempotent `ensureEnumValue()`
  helper + step. NOTE: the ENUM value is only needed for placing models into
  exhibits via the picker; the AI-auto-wire-into-pieces path does not use it.

### Corrections vs. the approved plan
- The plan mentioned editing `schema.sql` for both changes; that was wrong —
  `schema.sql` is frozen. Both ship as migration record + setup-database probe
  only, per the Project Rules.
- Optional-column plumbing uses the existing `hasGenerationModeColumn()` /
  `ah_column_exists` pattern (`hasSonicParamsColumn()`), which is safer than the
  plan's fixed-column-list approach on unmigrated deployments.

### Verification status / follow-ups
- All changed PHP/JS lint clean; `three-runtime-consistency.php` passes for the
  runtime changes (static-import guard green; select/storage-column assertions
  updated for the new `sonic_params` signature). **2 pre-existing failures** in
  that test (`setupGyroControls`/`requestGyroCalibration`) are unrelated —
  they reference gyro function names refactored to `createSharedGyroController`
  in a prior commit and fail on unmodified HEAD too. Worth a separate cleanup.
- End-to-end browser + DB verification (upload/render/sound, and running
  `setup-database.php --yes` twice for idempotence) still to be done in a
  configured environment.
- **Offline export** of a model-bearing piece is a tracked follow-up: the
  export bootstraps in `piece-render.php` don't yet embed the loaders, so a
  model piece won't render in a downloaded bundle. Non-model pieces and all
  existing exports are unaffected (no regression).

## 2026-07-08 — Sonification scope correction + toggle UI fix

Follow-up to the same-day 3D/sonification entry, per user correction:
- **Sonification now applies to ALL piece types, immersive-view only** (not the
  original three/aframe restriction). The immersive gallery room gives p5/c2/svg
  pieces camera movement too, so sound is a property of the immersive view, not
  the engine. Removed the engine guard in `art_piece_sonic_capability_prompt()`
  and wired the audio leg into `mountGalleryPiece` as well (it was already in the
  three/aframe mounts). It remains absent from `piece-runtime.js`, so sound is
  never heard in the regular (non-immersive) piece view.
- **3D-model inclusion stays Three.js/A-Frame ONLY** (unchanged —
  `art_piece_model_capability_prompt()` returns '' for other engines).
- **Generate-form toggle** rebuilt as a proper switch (`.sound-toggle`). The old
  bare checkbox rendered as an oversized square with detached label because the
  admin form's `input { width:100% }` rule stretched it; the switch absolutely-
  positions the (transparent) input inside a fixed 42px control so that rule
  can't distort it, with the label text adjacent.

## 2026-07-09 — Visual and Audio Refinement Scope Boundaries

### Decision
Ensured clean boundaries for visual-only and sound-only changes during refinement and generation, complying with the user's domain-scoping expectations.

- **Visual-Only Refine:** When the visual prompt is the only prompt provided, the audio domain is out of scope. The existing `sonic_params` are carried forward exactly as-is from the current version. This prevents the sound design from being deleted/nullified even when the "Add or update instrumentation" checkbox is toggled.
- **Sound-Only Refine:** When only a sound prompt is provided, the visuals must stay exactly the same. The current visual code (HTML, CSS, JS) remains completely quarantined (omitted from the prompt context). Furthermore, visual preflight validation (`art_piece_preflight_document`) and media reference validation (`validate_art_piece_prompted_media_refs`) are bypassed, ensuring that legacy visual warnings or errors do not block sound-only refinements.
- **Both Domains:** If both prompts are provided, both are sent to the AI and refined concurrently.

### Verification
- Added prompt-scoping tests to `tests/art-piece-generation.php` and verified that they pass.
- Verified that all 126 tests in the test suite pass successfully.

## 2026-07-09 — Idle-pattern sonification, exhibit-wall toggle desync, screenshot allowlist, and a metadata-save re-validation regression

Ran alongside the other 2026-07-09 sessions above (some of this overlaps with
or builds on their sound-only-refine/metadata-toggle work) — this entry
covers the parts not already logged: idle-pattern playback, the offline
export parity work, and three separately-discovered bugs found while
verifying the sound toggle end to end.

### Decision

**Idle-pattern sonification** (`immersive-gallery.js`'s `createAudioController()`,
`piece-runtime.js`'s `createPieceRuntimeAudioController()`, and the matching
inline script in `piece-render.php`'s `piece_export_sonic_script()`): toggled-on
sound previously stayed silent at rest, only firing on real camera/pointer
motion. Added an idle ticker (2s-after-last-motion threshold) that plays a
plain scale-walk pattern from the same scale/instrument at rest; motion still
modulates pitch/octave as before and resets the idle clock. Also extended
sonification on the regular (non-immersive) `/pieces/{id}` view to every
engine, not just three/aframe: p5/plain-c2/svg get idle-only playback (no
motion signal there), c2_interactive gets pointer-position-driven modulation
via a new canvas listener gated on a `c2Interactive` context flag derived
from `generation_mode`. All three surfaces (live regular view, live immersive
view, and every offline export — both single-piece and collection bundles,
which already reuse the live runtime files directly) inherit this from the
same shared functions.

**Exhibit-wall (collection) sound toggle was three separate bugs, not one:**
1. The read-only "slide view" overlay (`createReadOnlyFullViewOverlay()`)
   never hid the shared stage toolbar's sound button, so it stayed
   interactive — and confusingly overlaid — behind the modal. Fixed by
   hiding/restoring it in `openAt()`/`close()`.
2. `createAudioController()`'s `dispose()` never removed its own click
   listener, so `mountExhibitWall`'s per-focus-change rebind (recreating a
   controller every time the nearest wall item changes) leaked one stale
   listener per rebind and let a controller's `enabled` state get wiped out
   mid-unmute by the next rebind before a click could take effect. Added a
   distance-margin (0.85×) plus a 500ms cooldown to `computeFocusedSlotIndex()`
   /the rebind gate so OrbitControls damping jitter can't thrash the focused
   index every frame.
3. Root architectural bug, found after (1) and (2) still didn't fully fix it:
   the click listener lived *inside* each per-item controller object, so any
   wall item with no `sonicParams` (most of them, typically) produced a
   `null` controller with **no listener attached at all** — the button looked
   identical whether or not a click would do anything, and appeared randomly
   "broken" depending on which item the camera happened to be focused on.
   Refactored `createAudioController()` to take an `attachListener` option;
   `mountExhibitWall` now owns exactly one persistent listener for the
   wall's lifetime, driving whichever controller is currently bound via new
   `toggleEnabled()`/`syncButton()` methods, and disables the button with a
   "No sound for this piece" label when the focused item has none.

**Screenshot-overlay allowlist**: `piece_export_supports_screenshot_overlay()`
was hardcoded to `['c2_interactive', 'three', 'aframe']` — a copy-paste of an
unrelated "interactive viewer" allowlist, not a real technical constraint.
The capture code already finds any `<canvas>`/`<svg>` generically and
captures with plain `toDataURL()`/`toBlob()`; the admin's live thumbnail
capture already proves this works for p5. Changed to
`art_piece_supported_generation_modes()` (every engine).

**Metadata/sonic-only saves were re-validating unchanged code.**
`PiecesAdminController::update()`'s version-creation branch called
`art_piece_preflight_document()` unconditionally, even when `$codeChanged`
was `false` and only `$sonicChanged` was `true` — validating the piece's
already-saved, already-working JS against a preflight rule
(`art_piece_preflight_code()`'s three.js `startFrame` arity check, added
2026-06-19) it may never have been run through before. This could reject an
unrelated metadata or sound-only save outright. Now gated on `$codeChanged`
— only code that's actually changing gets (re-)validated.

**Also added:** an admin edit link on the regular `/pieces/{id}` view
(mirrors `blog/show.php`'s existing pattern, gated on `admin_identity()`),
numeric-ID matching in the admin pieces list search (`buildSearchWhere()`),
and a working sound preview toggle in both admin generation/refine preview
surfaces (`generate-preview.php`, `form.php`) — these reuse
`piece-runtime.js`'s existing controller via `window.CREATR_PIECE_CONTEXT`
(now settable by `admin-piece-capture.js`'s `renderDocument()`), no new
client audio code.

### Corrections
- A reported "duplicate Version 1 rows" bug on pieces 18/19 was investigated
  with an explicit-authorization, read-only production `SELECT` — all
  duplicates predate the 2026-06-20 version-diffing fix; today's saves
  correctly increment version numbers. No code change was needed there.
- A reported "no Tone.js in downloads" belief was disproven by unzipping
  real downloads: single immersive-piece exports bundle Tone.js
  unconditionally, and collection exports already reuse the live
  `mountExhibitWall` runtime with every engine library bundled. Only the
  *inline-vs-standalone-file* packaging differed between the immersive and
  plain export paths, not sound support itself.

### Follow-ups
- Offline exports of `c2_interactive` pieces still only get idle-pattern
  playback, not pointer-driven modulation — `piece_export_bootstrap()` has
  no c2 pointer-listener branch to mirror `piece-runtime.js`'s live one.
  Flagged as a separate background task, not yet done.
- The translucent movement D-pad HUD (`createImmersiveViewerControls()`,
  34% opacity at rest) some screenshots showed is confirmed by-design, not a
  bug — left as-is pending explicit direction to change it.

### Verification
- `php -l`/`node --check` clean on every changed file.
- Live-server served files byte-diffed against source (ruled out stale
  opcache after edits).
- Downloaded and unzipped a single p5 piece, a single svg piece, a single
  immersive piece, and the full "apocalyptic" collection; confirmed the
  screenshot button, idle-pattern code, and the exhibit-wall listener fix
  are all present and `node --check`-clean inside the bundled runtime files.
- User confirmed in the browser: the metadata sound-playback checkbox fix
  unblocked piece 18's sound; the exhibit-wall persistent-listener fix is
  pending the user's own browser re-verification.

## 2026-07-09 — PluckSynth file:// worklet failure (root-caused, not patched) + GLTF/GLB-only model uploads

### Decision

**PluckSynth's AudioWorklet dependency, precisely diagnosed via a real
browser console trace** (not speculation — two rounds of static analysis
first wrongly concluded no instrument touches AudioWorklet at all): a
downloaded c2_interactive piece opened via `file://` showed `"Unable to load
a worklet's module."` only on unmute. The actual console trace named the
minified call stack; decoding it in the vendor bundle confirmed
`Qr` = `PluckSynth`, which constructs `Gr` = `LowpassCombFilter` internally,
which builds `Br` = `FeedbackCombFilter extends zr` where `zr` =
`ToneAudioWorklet`. Karplus-Strong plucked-string synthesis needs a real
feedback delay line, which Tone.js implements as an AudioWorkletProcessor —
a deliberate upstream design choice, not a Tone.js bug. Checked all 6 other
selectable instruments' constructors (`Synth`, `AMSynth`, `FMSynth`,
`MembraneSynth`, `MetalSynth`, `DuoSynth`) for the same pattern — **zero
reference the comb-filter/worklet classes or `AudioWorklet`/`addModule` at
all.** `PluckSynth` is the sole exception among the 7.

Under `file://`'s opaque/null origin, Chrome refuses to load that worklet's
blob-URL module ("Not allowed to load local resource"), producing an
unhandled `AbortError` fired asynchronously from inside `PluckSynth`'s own
constructor — unrelated to and unreachable from this app's own unmute-click
code. Patching the vendored Tone.js bundle to reimplement
`FeedbackCombFilter` without a worklet was considered and rejected as
disproportionate (real vendor surgery, ongoing re-verification burden on
every future Tone.js update, and it would change how `PluckSynth` actually
sounds even outside this one narrow scenario). Fixed instead by recognizing
this specific, known-benign rejection shape (`AbortError` + message matching
`/worklet/i`) via `unhandledrejection` filters and suppressing it from the
red error banner in all three sonification runtimes —
`immersive-gallery.js`, `piece-runtime.js`, and both inline error-handler
scripts in `piece-render.php` (single-piece and collection exports) — since
it isn't a real piece-rendering failure. No vendor file touched. The piece
still plays; only the comb filter's pitched resonance is affected under this
one narrow condition (`plucksynth` + `file://`).

**3D model uploads (GLTF/GLB/OBJ) didn't actually work in the Media Library
UI**, despite the PHP upload layer being fully implemented since 2026-07-08.
Root cause: a second, independent client-side gate —
`pickerModeConfig()` in `public/assets/js/tiptap-editor.js` — was never
updated for the `media_models` feature. Its `'media'` mode branch hardcoded
an image/video-only `accept`/`types` allowlist that silently overwrote the
already-correct server-rendered `accept`/hint in `layout.php` every time the
picker opened, and separately blocked the Upload button via a MIME-type
check even if a model file was selected. Fixed by adding a
`data-media-models` attribute (set server-side from `feature_enabled()`) to
the file input, which `pickerModeConfig()` now reads to conditionally add
`.gltf`/`.glb` to `accept`/`types`/hint, plus an extension-based fallback in
`showFileInfo()`'s type check (browsers unreliably sniff GLTF/GLB MIME
types, often reporting an empty string).

Per explicit user confirmation, nothing has been uploaded in any of these
formats yet, so this was purely forward-looking: **narrowed to GLTF and GLB
only, OBJ dropped entirely** (self-contained single-file formats vs. OBJ's
typical dependency on companion `.mtl`/texture files this app's
single-file upload flow doesn't support). Removed `'obj'` from
`ALLOWED_MODEL_EXT` (`upload.php`), the upload error message, `layout.php`'s
accept/hint strings, both Three.js/A-Frame "3D MODEL CAPABILITY" AI
system-prompt sections (`art-piece-generation.php`), and the `OBJLoader`
dynamic imports/attachments in both `immersive-gallery.js` and
`piece-runtime.js`. Left `art_piece_out_of_scope_media_extensions()`'s
`'obj'` entry untouched — confirmed that's an unrelated defensive
prompt-sanitization list (elides stray file-name references during
sound-only refines), not a format-support declaration; removing it would
have been the wrong direction.

### Verification
- `php -l`/`node --check` clean on every changed file.
- Confirmed via a synthetic `piece_export_document()` call with
  `instrument: "plucksynth"` that the assembled offline-export document
  contains the worklet/AbortError filter.
- Live-server served `immersive-gallery.js` byte-diffed identical to source.
- Grepped all touched files post-edit for `OBJLoader`/`.obj`/`'obj'` —
  zero remaining references outside unrelated identifier usage (e.g.
  `obj-model`, `Object3D`).

## 2026-07-09 — Sound expansion: three concurrent voices, piano keyboard, per-piece Audio tab, hand-tracking, and downloader-chosen ZIP contents

### Decision

**Rebuilt the movement-sonification engine around three concurrent Tone.js
voices instead of one.** The prior single-synth design forced idle-pattern
and motion-triggered notes to share one monophonic voice (audibly cutting
each other off) and had no way to let a keyboard/hand-tracking melodic layer
play *over* the ambient soundscape rather than replacing it — the user's
stated goal was explicitly to avoid needing a second sound library (Wad.js/
XSound.js) for layering, since Tone.js's single shared `AudioContext` already
supports arbitrarily many concurrent instruments for free. `sonic-controller.js`
now builds three independent Tone instruments — `ambientSynth` (idle-timer
scale-walk), `movementSynth` (motion-triggered), `melodicSynth` (keyboard/
hand-tracking-triggered) — all `.connect()`ed through one shared `Tone.Filter`
(admin-tunable cutoff/resonance) into one shared `Tone.Volume` bus, so a
single slider controls the combined mix and `setInputMode()` is now purely a
UI-facing "which control source feeds the melodic voice" flag rather than an
audio mute switch. This module is the single shared engine for all four
sound-bearing surfaces (immersive views, the regular `/pieces/[id]` view via
`piece-runtime.js`, and both ZIP export bootstraps) — replacing what had been
three separately-duplicated synth implementations.

**Added a real piano keyboard** (C-to-B chromatic layout, octave display +
up/down, `triggerChromaticNote()`/`setOctave()` on the engine) replacing the
placeholder 7-button scale-degree grid, plus **physical-keyboard play**
using the standard "typing keyboard as piano" convention (home row `A S D F
G H J K L ;` = white keys, `W E T Y U O P` = black/sharp keys in the gaps).
The physical-key listener is attached **only while on-screen keyboard mode is
toggled on**, specifically to avoid colliding with existing WASD/arrow-key
Three.js camera-movement shortcuts — verified live that toggling keyboard
mode off fully restores normal camera movement with no lingering listener.

**Added a per-piece "Audio tab"** in the admin piece editor exposing
mechanical, non-AI-authored settings — per-voice public-visibility toggles
(ambient/movement/melodic/hand-tracking), a default volume, and admin-only
synth tuning (octave range, filter cutoff/resonance/type) — stored as a
nested `extras` key inside the *existing* `sonic_params` JSON column (no
schema migration). Kept deliberately separate from
`validate_art_piece_sonic_params()`'s own AI-authored canonicalization
specifically so `art_piece_sonic_params_equal()` (used to decide whether a
save forks a new version) naturally ignores `extras` with zero changes to
that function — confirmed via direct execution that toggling an Audio-tab
setting does **not** fork a new version (a small `PiecesAdminController`
branch updates the current version row in place instead), while an actual
code/AI-sonic change still does.

**Added camera hand-tracking** (MediaPipe Tasks-Vision `HandLandmarker`,
self-hosted at `public/assets/vendor/mediapipe-hands/`, ~19.4MB — WASM engine
+ float16 model, no UMD build available so loaded via dynamic `import()`
even from classic, non-module scripts). Wrist height drives continuous pitch
glide (not discrete triggers, for real theremin feel); wrist-to-fingertip
spread drives that voice's own volume, independent of the shared master
slider. Gated to single-piece full-view contexts only — confirmed the
exhibit-wall/gallery-room multiplex never receives `allow="camera"` or the
hand-tracking toggle at all, so no parallel inference or camera prompts fire
across unfocused wall thumbnails.

**Discovered mid-implementation that hand-tracking was initially wired into
only two of the four sound surfaces** — the immersive view and the live
regular-view (`piece-runtime.js`/`piece-fullscreen.js`), but not
`piece_export_sonic_script()` (the self-built popover used for every
non-immersive ZIP export, including every piece inside a collection). This
meant the ~19.4MB MediaPipe payload was being bundled into non-immersive
exports as pure dead weight with no UI to ever trigger it — and, worse, was
being duplicated **once per piece** inside collection ZIP exports with zero
cross-piece deduplication, a real bug that would blow a collection past
100MB for a handful of hand-tracking-enabled pieces. Fixed in two passes:
first by removing the dead-weight bundling entirely (temporarily leaving
hand-tracking export-only in the immersive path), then, once the user asked
for hand-tracking to work in *all* downloaded pieces, by properly wiring a
matching toggle into `piece_export_sonic_script()` and restoring conditional
bundling — with an explicit, user-confirmed decision to keep collection
exports excluding hand-tracking entirely (`piece_export_force_voice_off()`,
via `collection_export_build_manifest()`'s `'exclude_hand_tracking' => true`)
rather than build collection-root deduplication, since a solo download of
the same piece still gets it and the wall is a live-viewing surface first.

**Added a downloader-facing ZIP-contents picker** on the regular `/pieces/[id]`
view: before downloading, the person chooses which admin-*allowed* optional
panels (keyboard, hand-tracking) ride along in their specific export via a
`dl_voices` query param, resolved server-side by
`piece_export_apply_requested_voices()` — the admin's per-piece config is
always a ceiling, never expandable by the downloader. Collections
intentionally get no picker at all; every piece in a collection ZIP keeps
using its admin-configured defaults exactly as before this whole feature
existed, per explicit user instruction.

### Verification
- Live-verified (browser, no console errors) on both an immersive Three.js
  piece and the regular `/pieces/[id]` view: popover open/close, volume
  slider, mute/unmute, piano key clicks, physical key presses (`a`, `w`, `j`),
  and octave up/down all work identically across both surfaces.
- Confirmed WASD camera movement is fully undisturbed with keyboard mode off,
  and fully restored after toggling it off again.
- Confirmed a piece with no `sonic_params` at all renders zero sound UI
  (clean regression check) and a piece with sonic but no optional voices
  enabled shows a plain, un-popovered download link.
- Direct PHP execution (bypassing the DB, using synthetic `$piece`/`$version`
  arrays) against the real `piece_export_build_manifest()`/
  `collection_export_build_manifest()` code paths confirmed all four
  target scenarios: solo hand-tracking export bundles MediaPipe + renders
  the toggle; the same piece inside a collection context does neither;
  downloader-unchecked hand-tracking bundles neither; a piece with
  hand-tracking disabled by the admin is unaffected by any of this.
- Downloaded the real `apocalyptic` collection ZIP and confirmed via
  `unzip -l` zero MediaPipe files anywhere in it, and downloaded a real
  single piece's ZIP confirming `dl_voices=` (nothing checked) produces a
  clean, ~8.3MB export with no dead assets.
- `art_piece_sonic_params_equal()` confirmed (direct execution) to return
  `true` across two JSON blobs differing only in `extras`, verifying
  Audio-tab-only saves cannot fork a spurious new version.

## 2026-07-10 — Offline Art Piece Hand-tracking & Mic Fallbacks

### Decision

Implemented a local-first with runtime CDN fallback strategy for downloaded art pieces to resolve errors under the `file://` protocol (CORS blocks on local asset loads/fetches and browser sandbox blocks on Web Workers/WASM resolver):

- **MediaPipe (Camera Theremin) Fallback:** Modified `loadHandLandmarkerOnce` in `sonic-controller.js` to catch failures loading local files from `runtime/mediapipe-hands/...`. When a failure is caught, it falls back to loading `@mediapipe/tasks-vision@0.10.8` from jsDelivr and Google's static storage bucket.
- **Tone.js Fallback:** Modified `loadToneOnce` in `sonic-controller.js` to catch script errors when loading local `runtime/tone/Tone.js` and fall back to loading Tone.js from CDNjs.
- **Troubleshooting Notice Drawer:** Dispatched custom `creatr-hand-tracking-failed` and `creatr-mic-failed` events from `sonic-controller.js` on permission or script failures. Added event listeners inside `piece-render.php`'s offline sonic script to slide up a beautiful, glassmorphic banner under `file://` (or on blocks like Safari's secure context restriction). The banner explains the restriction and provides copy-pasteable terminal commands to run a local HTTP server (`npx http-server .` or `python -m http.server 8000`).
- **Worklet-Free Custom BitCrusher:** Replaced the native `Tone.BitCrusher` with a custom `Tone.WaveShaper` based implementation. This avoids browser sandbox blocks against Web Workers/AudioWorklets instantiated from dynamic Blob URLs under the `file://` protocol, keeping the microphone input fully active when the effect is toggled.
- **Static Script Loading to Preserve User Gestures:** Modified script injection in `piece-render.php` to output static script tags for Tone.js and `sonic-controller.js` in the exported HTML. Pre-loading the scripts ensures the audio controller initializes synchronously inside user click event handlers, preserving the browser's user gesture context so camera and mic prompts are not blocked by the browser.
- **Toggle Button Highlights:** Added `.offline-sound-btn` CSS classes and highlight rules for active `[aria-pressed="true"]` buttons in the exported page stylesheet to visually match the active toggles on the live site.
- **Screenshot Icon Disappearing Fix:** Corrected click handlers in `piece-render.php`, `collection.php`, and `piece.php` to conditionally check for a nested `span` inside screenshot buttons before attempting to set their text content. This prevents the browser from replacing the inner SVG template (the camera icon) on icon-only buttons.
- **dependencies.md Update:** Documented the CDN endpoints and fallback conditions per the pre-write check rules.

### Verification

- Added automated test `hand-tracking bundle export includes MediaPipe, fallback loading, and troubleshooting banner` to `tests/art-piece-generation.php`.
- Ran the test suites and verified all checks pass:
  - `php tests/three-runtime-consistency.php` — **Passed: 114, Failed: 0**
  - `php tests/art-piece-generation.php` — **Passed: 142, Failed: 0**

## 2026-07-10 — ALGORITHMS.md Audit, Full Gap Coverage, Restructure

### Context
User asked to verify ALGORITHMS.md accuracy, capture all algorithms in the
codebase, re-evaluate all Potential improvements, and fill new sections to
match the existing recipe format. Mid-session, the user redirected to adapt
to three post-audit commits (573d524, 0e148f1, f21887f); the revised plan
was approved via plan mode.

### Agent loops (per AGENTS.md → Agent Use)
- 2 Explore agents (parallel): PHP-side and JS-side algorithm inventory +
  accuracy spot-check of 35 documented functions/constants.
- 1 Explore agent: diff audit of the three post-baseline commits.

### Decisions (user-approved via AskUserQuestion + plan approvals)
- Scope: document everything found, restructured for readability (TOC;
  new §11 AI Provider Client, §12 Movement Sonification, §13 Frontend
  Presentation, §14 Platform Utilities; §3.6–3.8, §4.7–4.10 added).
- New recipes get full Overview/Pseudocode/Instructions/Analysis blocks with
  diagram placeholder paths (two pending PNGs: ai_provider_call_pipeline,
  sonification_pipeline — to be generated via the user's diagram thread).
- All existing Potential improvements reviewed; additions only, none stale.

### Corrections made (doc-only; no code touched)
- hasVisiblePixels attribution fixed (public-piece-download.js, not
  immersive-gallery.js).
- OBJ upload references removed (ALLOWED_MODEL_EXT is glb/gltf-only since
  7ac6064); doc now states the deliberate OBJ exclusion rationale.
- §12 rewritten for the sonic-controller.js voice architecture (ambient
  voice is continuous — the old IDLE_GAP_MS stillness gate is gone; added
  hand-tracking theremin §12.5, mic effects chain §12.6, extras schema
  §12.7); §4.3 notes arrow-keys-only navigation (disableAFrameWASD);
  §3.4 documents the export module-syntax guard; §7.3 adds the 32 MB
  media_audio branch; §9.2 lists all rate-limit scopes; §9.6 documents
  ensureEnumValue.

### Verification
- All function/file references in new text grep-verified at HEAD; zero
  stale names (IDLE_GAP_MS/pieceLoadToneOnce/motionTick absent from doc).
- All markdown links resolve except the two intentional diagram
  placeholders; TOC anchors follow GitHub slug rules.

## 2026-07-10 — iOS Regular-View Fixes + Camera Background & Hand Control

### Context
User reported iOS Safari breakage on /pieces/113 (unstyled fullscreen/sound
UI, clickable footer in fullscreen, dead camera theremin, mic silencing the
ambient voice) and requested two features: camera feed as piece background
and hand-tracking piece control. Plan approved in plan mode (scoping via
AskUserQuestion: inline critical CSS + cache-bust; defensive mic fix;
camera background three/aframe only; hand-as-orbit control).

### Agent loops
- 2 Explore agents (parallel): regular-view UI/CSS forensics; sonic-controller
  hand/mic tracing + feature feasibility.

### Root causes and fixes
- Unstyled UI: styles.css linked without cache-busting (header.php) while
  the recent .piece-* rules only lived in that external sheet; iOS served a
  stale copy. Fixed: `?v=filemtime` on the stylesheet link AND the .piece-*
  block (styles.css 1695–2198) MOVED verbatim into a new
  `piece_view_critical_css()` (immersive-chrome.php) inlined by
  views/pieces/show.php — single source, deleted from styles.css.
  `.piece-immersive-link` stayed in styles.css (used by collections/show).
- Camera theremin dead on iOS: postMessage relays carry no user activation,
  and getUserMedia sat after Tone+MediaPipe awaits. Fixed: same-origin
  gesture bridge (`window.__creatrSonicGesture`, piece-runtime.js) called
  synchronously from parent click handlers (piece-fullscreen.js
  `gestureCall()`, postMessage fallback); engine-level getUserMedia-FIRST
  ordering (ref-counted `acquireHandCamera()`, mic permission stream before
  Tone load); MediaPipe model warmed on sound-enable; hidden video appended
  to DOM; `allow="camera; microphone"` on the regular-view iframe and the
  immersive full-view lightbox iframe (previously had NO allow attribute).
- Mic silencing ambient: piece 113 is synth-ambient, so the confirmed
  sample-Player interruption theory is incomplete; shipped defensive
  `recoverFromAudioSessionChange()` (context resume + sample restart +
  statechange listener). If the synth case still reproduces on device,
  next step is the ?sonicdebug diagnostics from the plan.

### New features
- "Steer the piece" (hand-as-orbit) + "Show camera" (VideoTexture scene
  background): shared ref-counted camera pipeline in sonic-controller.js
  (`enableHandControl`/`onHandFrame`/`acquireCameraFeed`), engine hooks on
  `window.__pieceHandHooks` (three: eased-spherical orbit + VideoTexture;
  aframe: yaw/pitch + VideoTexture; c2 interactive: synthetic pointermove,
  no background). Rows capability-gated via the iframe handshake. Export
  parity: hooks added to BOTH three export bootstraps (bundle + cdn) and
  rows/wiring in piece_export_sonic_script (three exports only).

### Follow-up scope (closed 2026-07-10)
- The initially omitted immersive mounted-view toggles and A-Frame offline
  export rows were completed in the parity follow-up below.

### Verification
- All tests pass (three-runtime-consistency 120 incl. 6 new contract tests;
  art-piece-generation 142; full suite green).
- Local browser (php -S via preview): /pieces/113 renders styled popover,
  piano, download picker from the INLINE CSS (rules no longer exist in
  styles.css, so rendering proves the inline path); CSS-fallback fullscreen
  lifts main to z-index 9600 — footer unreachable; sound enables via the
  gesture bridge (Tone loads); hand-control/camera toggles fail closed with
  aria reverted when camera is blocked; zero console errors; mobile-width
  @media rules apply from the inline block; export sonic script emits the
  new rows for three and not for aframe.
- Remaining: on-device iPhone verification against production (theremin,
  ambient-vs-mic, camera background, hand-orbit) — awaiting user.

## 2026-07-10 — Completed Hand/Camera Parity for Immersive Mounts and A-Frame Exports

### Decision

“Steer the piece” and “Show camera” now have Three.js/A-Frame parity across
regular live views, mounted immersive views, and standalone ZIP exports.
Mounted hand steering receives exclusive camera ownership: Three.js pauses
OrbitControls, arrow/click/wheel/viewer navigation, and gyro; A-Frame pauses
look/WASD, pointer, and viewer controls. Disabling steering restores the exact
previous control modes at the hand-steered pose, with gyro recalibrated from
that pose rather than snapping back.

The shared ref-counted MediaPipe camera stream remains the only camera source.
Theremin, steering, and camera background may be toggled independently; denial,
disable, page teardown, and viewer destruction release their references,
restore the prior scene background, and dispose video textures. Collection
exports remain excluded from hand tracking, and no schema, route, feature flag,
public endpoint, or vendor dependency changed.

Browser permission testing caught and fixed a mounted-view initialization gap:
`createAudioController()` now provides the synchronous `ensureEngineSync()`
path used by camera-first gestures, and live/immersive-export pages preload
`sonic-controller.js` so `getUserMedia` remains inside the originating click.

### Verification

- `php tests/three-runtime-consistency.php` — **Passed: 122, Failed: 0**
- `php tests/art-piece-generation.php` — **Passed: 143, Failed: 0**
- JavaScript and modified PHP syntax checks passed.

## 2026-07-10 — iOS Hand Tracking and Live Mic Recovery

### Decision

iPhone testing proved camera capture/background worked while MediaPipe hand
features failed and mic capture silenced the existing mix. The shared sonic
engine now treats these as downstream runtime failures: MediaPipe initialization
is retryable, direct-video inference falls back to a throttled canvas source,
and failures expose capability states instead of being swallowed. Steering then
offers explicitly labeled device tilt; camera theremin has no fake substitute.

Live mic now uses one `getUserMedia({audio:true})` stream connected through
`AudioContext.createMediaStreamSource()` into the Tone effects/bus. It no
longer opens a second Tone.UserMedia stream after the gesture. Failure stops
the mic, resumes the existing synth graph, and never enables feedback-prone raw
monitoring. `?sonicdebug=1` shows local-only stage diagnostics; nothing is
persisted or transmitted. No schema, route, feature flag, or vendor changed.

## 2026-07-11 — Deployed-Host MIME Types for MediaPipe / WASM Assets

### Decision

Cross-browser testing against production (real Chrome on ChromeOS via browser
automation, plus iPhone Safari reports) captured the root cause of hand
tracking failing on ChromeOS/iOS while working on macOS Chrome: LiteSpeed
serves unknown extensions as `text/plain`, and browsers hard-reject ES-module
`import()` and WASM streaming with that type. The self-hosted
`/assets/vendor/mediapipe-hands/vision_bundle.mjs` therefore never loaded on
deployed hosts ("Failed to fetch dynamically imported module"), and every
browser silently depended on the 19 MB jsdelivr/Google CDN fallback — which
Chrome-on-macOS survived and ChromeOS/iOS did not ("Aborted(both async and
sync fetching of the wasm failed)"). The PHP dev server sends correct types,
which is why 127.0.0.1 always worked.

Fix: `AddType` declarations in `public/.htaccess` for `.mjs`, `.wasm`,
`.task`, `.glb`, `.gltf`, `.obj` so the self-hosted bundle loads first-party
on any deployment. Also confirmed the separate "Mic unavailable" defect on all
browsers was the pre-4175ba8 mic chain connect bug, resolved by deploying that
commit. No schema, route, feature flag, public endpoint, or vendor changed;
`.htaccess` is generic and duplication-safe.

### Verification

- Captured failing error strings from production inside the piece iframe on
  ChromeOS before the fix; local (correct-MIME) equivalent verified working in
  Chrome on macOS (mic enable + effects panel, hand assets loading locally).
- Post-deploy check: `curl -sI https://augmenthumankind.com/assets/vendor/mediapipe-hands/vision_bundle.mjs`
  must report `content-type: text/javascript`.

## 2026-07-11 — Version MediaPipe Asset URLs to Recover Poisoned Caches

### Decision

After the MIME-type fix deployed, ChromeOS testing against production showed
hand tracking still failing with the same "Failed to fetch dynamically
imported module" error. In-browser measurement isolated why: the browser's
HTTP cache still held `vision_bundle.mjs` with the old `text/plain` type, and
because the file's ETag never changed, the server answered 304 on every
revalidation — and a 304 preserves the stored Content-Type. Any browser that
visited while the host served the wrong type keeps failing indefinitely on
the unversioned URL.

Fix: the MediaPipe module and model URLs are now versioned like Tone.js and
sonic-controller.js already were. sonic-controller.js's built-in defaults
(used by live piece iframes and immersive views, which pass no explicit
paths) reuse the `?v=` from its own script tag; piece-render.php's
standalone/export paths append `?v=filemtime`. Bundle/ZIP paths stay
unversioned (ZIP-local copies). The wasm directory is a bare prefix that
FilesetResolver appends filenames to and cannot carry a version; its files
tolerate a stale cached type (classic script + ArrayBuffer fallback). No
schema, route, feature flag, public endpoint, or vendor changed.

### Verification

- Chrome on macOS against 127.0.0.1: clicking Camera theremin fetched
  `vision_bundle.mjs?v=<mtime>` and `hand_landmarker.task?v=<mtime>` plus both
  wasm files (observed via the iframe's resource timing); no failure events.
- ChromeOS against production confirmed the poisoned-cache mechanism:
  same-URL fetch returned cached `text/plain` while `cache:'reload'` returned
  `text/javascript`.

## 2026-07-11 — Universal Camera Overlay & Offline Export Parity

### Decision

Implemented universal camera overlay overlays and full offline export feature parity:

- **Offline Camera Overlay overlays:** Added camera video overlay layers to P5.js and SVG (default) bootstraps for ZIP export. Exported files can now overlay a mirrored webcam feed inside the browser and render composed PNG captures containing the camera pixels.
- **Microphone WebWorklet-Free Custom BitCrusher compatibility:** Swapped Tone.BitCrusher with a custom WaveShaper BitCrusher inside the p5, SVG and C2 interactive export scripts to avoid browser sandbox blocks against Blob URLs under the `file://` protocol.
- **iOS Safari Fullscreen & Escape Exit Affordance:** Ported `isIPhoneWebKitBrowser()` check, CSS fullscreen fallback, and Escape-key exit affordance into the offline/exported page scripts, ensuring mobile Safari users can toggle and exit pseudo-fullscreen views smoothly.
- **Consistency Test Suite:** Updated `tests/three-runtime-consistency.php` signature assertions for `piece_export_sonic_script` to cover the `$cameraOverlay` parameter and verified all 128 consistency checks pass.
- **Typo Fix in comment block (1,800 lines commented out):** Fixed a typo at line 2129 of `piece-render.php` where a comment close tag `*/` was accidentally corrupted to `nfunction`, causing 1,800 lines of helper code (including `collection_export_bundle`, `piece_build_media_manifest`, etc.) to be commented out and throw "Call to undefined function" errors on live views. Restored the correct close tag and function definition.
- **Separation of Camera Controls in Admin Edit Panel:** Split the Audio tab in the piece edit panel (`/admin/pieces/[id]/edit`) into two separate fieldsets: "Public sound controls" (ambient, movement, melodic) and "Public camera controls" (hand-tracking, hand control), allowing camera steering to be toggled independently of sound playback. Updated the database model saving array, capability contract, and the front-end view layout accordingly to make Hand Control independent of the Hand Tracking voice.
- **Always-Accessible Camera Toggles for Silent Pieces:** Changed `$audioTabAvailable` in `form.php` to align with `$soundControlsAvailable` (i.e. always true when the database schema supports it) rather than hiding the tab when the piece has no active sound design (`$currentSonicEnabled` is false). Refactored `resolveSonicParamsFromPost()` in `PiecesAdminController.php` to construct a default base payload `['enabled' => false]` if there is no existing sonic_params, ensuring toggled camera parameters (like `hand_control`) are successfully persisted to the database.
- **Interact Tab & Inline Audio Separation:** Renamed the Audio tab to "Interact" across all piece types in `form.php`. Wrapped all audio-specific fieldsets/controls (Public sound controls, Default volume, Ambient sample, Synth controls, and Effects) inside checks for `$currentSonicEnabled` so they are completely hidden for pieces that do not have associated audio, revealing only the camera section under the "Interact" tab.

## 2026-07-13 — Structured Media References for AI Generation, and a Chain of Real Export/Runtime Bugs Found Debugging Them

### Decision

Started from a specific complaint: pieces #114/#115/#116 referenced an
uploaded GLB (media #196) in their creative prompt, but the 3D model never
rendered — generation silently succeeded without it. Investigation found the
free-text prompt parser (`art_piece_extract_prompt_media_refs()`,
`art-piece-generation.php`) could resolve a media mention to either of two
different backing tables (`media_files` via `/media/{id}`, or `media_assets`
via `/api/media-assets/{id}`) depending on phrasing, and the Three.js
capability prompt only ever emitted `GLTFLoader.load('/media/{id}')` — a
namespace mismatch that made the AI's correct load call look "unexpected" to
validation and get silently dropped on retry.

Rather than patch the regex, replaced prompt-driven media references with a
structured **"Add media reference" picker**: users pick a specific uploaded
asset via the existing media-picker UI and state per-item usage intent,
eliminating the phrasing-based namespace ambiguity by construction. This
required, and the free-text extractor stays as an unmodified fallback for
plain-text mentions:

- New table `art_piece_version_media_refs` (`docs/migrations/2026-07-13-art-piece-version-media-refs.sql`
  + probe-guarded step in `scripts/setup-database.php`) and model
  `ArtPieceVersionMediaRef.php`, scoped to a version so refine/regenerate
  history keeps whatever refs were actually in play for that generation.
- `art_piece_assert_media_refs_engine_compatible()` (`art-piece-generation.php`)
  rejects generation up front with a specific per-asset message (e.g. "Media
  chair.glb is a 3D model — select Three.js or A-Frame") when a selected
  asset's kind doesn't match the chosen engine, instead of silently
  mishandling it — this is the actual fix for the original bug.
- `art_piece_model_capability_prompt()`'s Three.js/A-Frame branches now
  mandate an auto-fit step (bounding-box recenter + rescale) before adding a
  loaded model to the scene — an uploaded GLB's native scale/pivot varies by
  export tool, and skipping this reliably renders a correctly-loaded model
  invisibly tiny, oversized past the camera, or off-frame.
- New `art_media` media-picker mode (`tiptap-editor.js`) so 3D-model-kind
  assets are selectable at all — no existing picker mode surfaced them.
- UI added to `generate-form.php` and `form.php`'s AI Refine tab: title row
  CSS-ellipsis-truncated (not JS-truncated) and prefixed `Media ID: {id} - `,
  Remove button on its own row below the intent field.
- A refine request may now be driven entirely by a media reference's stated
  intent with the main prompt left blank; the client synthesizes a scoped
  instruction ("Apply ONLY the following media integration instruction(s)...")
  so the AI doesn't plan unrelated changes, and `purposeDomain` calculation
  now treats a filled media intent the same as a filled visual prompt (it
  previously ignored it entirely, which could route a request into sound-only
  mode and silently discard the visual instruction — a bug caught turning
  this feature on, not present before it).

### A chain of real, independent bugs found while verifying the above

Turning on the picker exposed several genuine, pre-existing defects that had
simply never been triggered before (no piece had ever gotten far enough to
actually load a real, large 3D model):

1. **Immersive-view memory crash:** `piece_build_media_manifest()`
   (`piece-render.php`) unconditionally base64-encoded every referenced local
   media file into an inline `data:` URI — a rule that exists only for
   gallery-wall/`<img>` rasterization, which a 3D model never uses
   (`GLTFLoader` fetches its URL directly). For an 18.6 MB GLB this produced
   a raw, unhandled PHP fatal error (`memory_limit` exhausted) dumped mid-script
   into `immersive/piece.php`'s output, silently blanking the entire piece for
   every visitor. Fixed by skipping inlining for 3D-model MIME types (plus a
   general byte-size ceiling) in live-request contexts.
2. **That fix broke the downloadable ZIP export in turn:** a page opened via
   `file://` cannot `fetch()`/`XHR` any local file at all, even a relative,
   co-bundled one — so leaving the model reference un-inlined (correct for
   live views) left the export unable to load it offline. Exports need the
   opposite behavior from live views: `piece_build_media_manifest()` gained
   an `$allowLargeInline` parameter (default `false`, live-safe) that export
   call sites (`piece_export_build_manifest()`,
   `collection_export_piece_item_payload()`) pass `true`, restoring inline
   embedding for exports specifically, with `memory_limit` raised only inside
   `PiecesController::download()`/`CollectionsController::download()` (one
   synchronous, admin-triggered request each) to afford it. A shared
   `piece_export_asset_replacement()` helper (data URI, else the asset's real
   in-ZIP relative path, else the original reference) replaced four
   independent, inconsistent fallback implementations across
   `piece_export_document()`, `piece_export_immersive_document()`,
   `piece_export_script_content()`, and `piece_export_stylesheet_content()`.
3. **Bundled a local-server launcher for exports** (`start-server.py` +
   `.command`/`.bat` wrappers, added once at the root of both single-piece
   and collection ZIPs) after establishing that some camera-dependent
   behavior differs between `file://` and `http://127.0.0.1` — kept as a
   convenience/fallback; it was not, on its own, the fix for the hand-control
   bugs below (both turned out to be real code defects, reproducible over
   plain HTTP too).
4. **Immersive export: hand-control silently disabled.** `piece_export_immersive_document()`'s
   bootstrap script built a `controls` options object for
   `mountThreeImmersivePiece()`/`mountAFrameImmersivePiece()`/`mountGalleryPiece()`
   that never included `handControl`, even though `piece.handControl` was
   correctly computed as `true` elsewhere in the same document — the runtime
   reads `options.handControl === true` and got `undefined === true` →
   `false`, with no error, no fallback message, nothing. Fixed by adding
   `handControl: piece.handControl` to that object
   (`piece-render.php`). Confirmed via direct instrumentation of a real
   downloaded export (captured the actual `CreatrSonicController.create()`
   call's arguments before/after: `false` → `true`) — the regular
   (non-immersive) export did not have this bug.
5. **Hand-control toggle crash breaking ordinary controls afterward:**
   `setupImmersiveStageChrome()` (`immersive-gallery.js`) defaults its `root`
   option to `document` itself when no caller passes one — true for every
   export bootstrap and some live call sites. That's harmless for the
   `querySelector` lookups it's used for, but `setGestureModeIndicator()`
   later does `root.appendChild(indicator)` — appending an element directly
   onto the `Document` node throws `HierarchyRequestError: Only one element
   on document allowed`, uncaught, in the middle of the hand-control toggle
   handler. That aborted the handler mid-way, leaving pointer/orbit state
   inconsistent — which is why ordinary drag/touch controls stopped
   responding after using "Steer the piece," on both downloads and the live
   site. Fixed by appending to `stageEl` (always a real element) instead of
   `root`. Verified: downloaded a fresh export, toggled steering on then off,
   confirmed drag/orbit still worked afterward with zero console errors.

### Known open item (unresolved at session end)

After item 5's fix, the user reported steering and ordinary button/drag
controls still could not both work in downloads in a later attempt ("YOU
REGRESSED STEERING FOR THE DOWNLOADS AGAIN") — this was **not investigated
further before the session redirected to documentation** and should be
picked up next. Real console output from the user's actual browser (not
this session's sandboxed test browser, which cannot grant camera access at
all) has been the only reliable way to make progress in this investigation;
prioritize getting that over further static code reading or assumptions
about `file://` behavior specifically — two earlier assumptions in this same
session about what `file://` does or doesn't allow were both wrong and
cost significant back-and-forth before being corrected by actual user-supplied
console logs.

### Files

- `docs/migrations/2026-07-13-art-piece-version-media-refs.sql`,
  `scripts/setup-database.php` (schema)
- `public/app/models/ArtPieceVersionMediaRef.php` (new)
- `public/app/helpers/art-piece-generation.php` (media-ref resolution, engine
  compatibility gate, capability prompt auto-fit instructions)
- `public/app/helpers/piece-render.php` (media-inlining safety, export
  fallback consolidation, immersive `handControl` passthrough)
- `public/assets/js/immersive-gallery.js` (`setGestureModeIndicator` append
  target)
- `public/assets/js/tiptap-editor.js` (`art_media` picker mode)
- `public/app/controllers/Admin/PiecesAdminController.php` (structured refs
  through generate/regenerate/refineAi/save; media-only refine prompt
  synthesis)
- `public/app/controllers/PiecesController.php`,
  `public/app/controllers/CollectionsController.php` (export `memory_limit`)
- `public/app/views/admin/pieces/generate-form.php`, `form.php` (picker UI)
- `docs/api.md`, `docs/dependencies.md` (this session's documentation pass)

### Verification

- Local MySQL: ran the new migration via `setup-database.php --yes` twice,
  confirmed idempotent skip on the second run; inspected the created table
  directly.
- Exercised `art_piece_assert_media_refs_engine_compatible()` and
  `ArtPieceVersionMediaRef` against real DB rows (not just unit-style calls
  in isolation).
- Downloaded real ZIPs (regular and `surface=immersive`) from the running
  local server for piece #115 repeatedly through this debugging chain;
  inspected archive contents directly (`unzip -l`, extracted file greps) and
  actually ran the bundled `start-server.py` to confirm it serves correctly.
- Used direct JS instrumentation (monkey-patching `CreatrSonicController.create`,
  capturing `document.dispatchEvent` calls) against real downloaded/extracted
  exports served over local HTTP to get ground-truth runtime values rather
  than relying on static code reading alone — this is what actually found
  bugs 4 and 5 above after static analysis of the same code had missed them.
- Did not verify: the item under "Known open item" above; also did not
  independently re-test the collection-ZIP hand-control path (no collection
  containing a 3D-model piece existed to test against) or the collection
  gallery-wall JSON payload's own media-inlining path beyond confirming it
  compiles and an existing 3D-model-free collection still downloads
  correctly.

## 2026-07-17 — Mobile Media Picker + A-Frame Media Reliability (Claude Code)

### Context
User wish list: (1) fullscreen media-selection overlay on mobile everywhere a
picker opens; (2) more labeling on picker thumbnails plus raw media IDs on
both picker items and the /admin/media overview grid; (3) investigate
recurring failures of Opencode Go-generated A-Frame pieces with inserted
media, and the odd background rendering on piece 119.

### Investigation findings
- **Root cause of the media-ref failures is NOT Opencode Go**: the
  `art_piece_version_media_refs` table did not exist in the production DB.
  The 2026-07-13 migration and its `setup-database.php` manifest step both
  existed (dual-ship intact); the setup script simply had never been re-run
  on the deployment. `ArtPieceVersionMediaRef` silently no-ops when the
  table is missing, so picker media refs were silently dropped.
- The `@ @…piece-runtime.js:2111:22` red-overlay text is a Safari/Firefox
  stack whose error message was hidden by `showPieceError` printing
  `error.stack || error.message`; line 2111 is merely the `window.sketch()`
  call site in `bootAFrame`. Thumbnail-capture failure is the same runtime
  error re-surfaced by admin-piece-capture.js (by design, not a second bug).
- Piece 119's backdrop distortion is AI-authored content: the background
  image is stretched onto a fixed `<a-plane width="72" height="46">` (image
  is 1920×1080) with a 360° Y-rotation drift. The `.a-canvas {100%}` CSS was
  verified NOT to distort (canvas backing ratio == CSS ratio in the 16:9
  iframe) — no CSS change made (Rule 7).
- Verified libxml bug: an unclosed `<a-asset-item>` swallows following
  sibling assets inside itself during `piece_aframe_normalize_texture_assets`
  DOM round-trip (one sibling's src was mangled in testing).

### Decisions (user-approved via AskUserQuestion)
- Run `setup-database.php` against the deployment: dry-run showed exactly
  one pending step; applied with `--yes`; re-ran twice to confirm idempotent.
- Piece 119: generic runtime fix + prompt rules only; do NOT edit the
  piece's stored code (regenerate later if the Y-spin still bothers).
- Fullscreen mobile treatment covers all four picker dialogs (media, piece,
  iframe, AI profile — shared CSS classes).

### Changes
- `public/assets/css/tiptap.css`: first-ever `@media (max-width:1024px)`
  block — all four picker dialogs go fullscreen (100vw/100dvh, UA dialog
  max-width/height overridden); picker items become flex-column cards with
  a `.media-picker-item-meta` caption (title, `ID n`, mime · date).
- `public/assets/js/tiptap-editor.js` `renderGridItem`: thumbnail wrapped in
  `.media-picker-thumb`; caption appended (fields already in the
  /admin/media/library payload — no backend change); new `model` kind branch
  renders a "◈ 3D Model" text thumb instead of a broken `<img>`.
- `public/app/views/admin/media.php` + `public/assets/admin.css`: overview
  cards now show `ID <n>` (`.media-card-rawid`) under the label.
- `public/assets/js/piece-runtime.js`: `formatPieceError()` — headline
  `Name: message` always shown, stack deduped, frames labeled `[runtime]`
  (piece-runtime.js) vs `[sketch]` (authored code) for all engines;
  `installAFrameBackdropAspectFix()` — corrects `a-plane`/`a-image` height
  to the CMS image's natural aspect (>2% deviation, CMS paths only, a-sky
  untouched); wired next to installAFrameModelDiagnostics (initial + 250ms
  rescan window for sketch-created planes). An initial skip-if-scale-
  animation guard was removed after verification showed scale animations are
  orthogonal to geometry height (piece 119's own breathe animation had
  blocked the fix).
- `public/app/helpers/piece-render.php`: pre-parse normalization closes all
  `<a-asset-item>` tags (element never has children) before DOM load —
  fixes the sibling-swallowing bug; regression-tested unclosed/closed/
  self-closed cases.
- `public/app/helpers/art-piece-generation.php` (aframe rules): backdrop
  planes must preserve image natural aspect; never Y/X-rotate flat
  backdrops; `<a-assets>` children must be explicitly closed. Generic
  wording only.
- `public/app/models/ArtPieceVersionMediaRef.php`: `error_log()` warning
  when the table is missing so the silent-drop failure mode is visible.

### Verification
- Piece 119 on local server (shared DB): backdrop height auto-corrected
  46 → 40.5 (72 / (1920/1080)), no error overlay, model loads; canvas
  backing vs CSS ratio identical (0.543 = 0.543).
- Picker verified via a temporary harness page (real tiptap.css + real
  dialog markup + real tiptap-editor.js, stubbed library fetch; deleted
  after): fullscreen at 375×812, captions with IDs for native, model,
  video-no-poster, and legacy `asset-…` items; `art_media` mode shows the
  3D-model text thumb. Admin-auth pages themselves not exercised (OAuth
  only — no credentials available to the agent).
- `formatPieceError` unit-tested against V8 and Safari/Firefox stack styles
  (the exact `@ @…2111:22` case now yields `TypeError: … + labeled frames`)
  and proved itself live by surfacing a bug during development.
- All touched PHP passes `php -l`; both JS files pass `node --check`.

### Known open items
- The 2026-06-14 "REVIEW REQUIRED Before Platform Deletion" block remains
  open (surfaced to user this session; unrelated).
- Piece 119's authored Y-spin drift on the backdrop remains (user chose not
  to edit stored piece code).

## 2026-07-18 — A-Frame look-controls normalization + mobile input width constraints

### Context
Piece 122 (`/pieces/122`) had no mouse/touch movement while hand steering
worked. Root cause: the generator authored
`<a-camera … look-controls="enabled: false">`; drag-look comes only from
look-controls, and hand steering bypasses it. Separately, several mobile
pages had inputs overflowing the viewport (`.field` rule lacked
`min-width:0` / `max-width:100%`).

### Agent loops
- 2 Explore agents (controls architecture; responsive CSS conventions) and
  plan-mode planning were used before implementation (user-approved plan).

### Decisions
- Camera-controls normalization added inside
  `piece_aframe_normalize_texture_assets()` (piece-render.php) so all five
  call sites (live render, capture, immersive view, exports) are covered:
  missing look-controls → injected; `enabled: false` → rewritten to true.
  User explicitly chose to override `enabled: false` rather than treat it
  as authorial intent.
- Generation prompt (art-piece-generation.php, aframe rules) now forbids
  `enabled: false` and requires look-controls on any authored camera.
- Global `.field input/select/textarea` rule (styles.css) extended with
  `max-width:100%; min-width:0` to match the `.admin-form` convention;
  spot fixes: JS-injected media-reference inputs (generate-form.php),
  `.media-picker-url-input` (tiptap.css), and 320/340px editor popovers
  capped at ≤640px viewports.

### Verification
- Piece 122 live: rendered camera now `look-controls="enabled: true"`;
  synthetic drag updates the component's pitch/yaw; component enabled and
  registered in scene behaviors. (Headless pane suppresses the iframe's
  rAF loop, so end-to-end camera rotation could not be observed there —
  state-level verification only.)
- Piece 119 (older, active): authored look-controls untouched, scene loads,
  hand hooks register — no regression.
- 375px viewport: no horizontal overflow on public pages; a size=80 input
  in a 200px flex `.field` parent now renders at 200px (was ~700px).
- Admin-auth pages (generate form, media modal) not exercised directly
  (OAuth only — no credentials available to the agent); their inputs are
  covered by the same global rule verified above.

## 2026-07-18 — Background image missing on /pieces (asset load-event race)

### Context
Piece 122's background rendered on /immersive/pieces/122 but not /pieces/122.
Diagnosed live: the texture loaded fine; the backdrop plane stayed at
A-Frame's default 1x1 geometry because the generated sketch sizes it inside
`img.addEventListener('load', …)`, and on /pieces the capture-safe media
inlining turns the asset into a data: URL that is already `complete` before
the listener attaches — the event never fires. A-Frame-specific (other
engines use loader callbacks).

### Agent loops
- 1 Explore agent (render-path comparison; its CORS hypothesis was
  disproved by live browser diagnosis) + plan-mode planning (user-approved).

### Decisions
- `replayAFrameAssetImageLoads(scene)` added to piece-runtime.js and called
  right after `window.sketch(...)` in bootAFrame; identical inline twin
  added after the export bundle's sketch call (piece-render.php ~4025).
  Replay only fires for images already complete, so URL-served assets keep
  their natural single 'load'.
- `resolveImage` in `installAFrameBackdropAspectFix` now also accepts
  `#id` asset images with data: URLs so the aspect correction works on
  inlined (/pieces) documents.
- A-Frame generation prompt now mandates the
  `if (img.complete && img.naturalWidth > 0) ready(); else addEventListener`
  pattern for any asset-image-dependent JS.

### Verification
- /pieces/122: #bg-plane now 47.7×26.9 (was 1×1); background visible in
  screenshot alongside GLB centerpiece and particles.
- /immersive/pieces/122: unchanged, same plane size — no regression.
- Piece 119 on /pieces: backdrop aspect fix applies (72 → 40.5 height),
  look-controls enabled, hand hooks registered — no regression.
- php -l clean on both PHP files; node --check clean on piece-runtime.js.

## 2026-07-18 — Hand-steering regression fix (steering ↔ manual controls handoff)

### Context
Force-enabling look-controls (earlier today) broke A-Frame hand steering:
handPoint/handCommand rotated the CHILD PerspectiveCamera (scene.camera)
while look-controls drives the PARENT entity object3D every tick — writes
were fought/irrelevant. The pause()-based disable was timing-fragile and
never synced pose state (snap-back on disarm), violating the documented
ownership-handoff contract (docs/api.md:274, 1204; piece-surface-parity.md:51).

### Agent loops
- 2 Explore agents (steering architecture incl. vendored A-Frame internals;
  docs contract + collections wiring) + plan-mode planning (user-approved).

### Decisions (piece-runtime.js bootAFrame hooks + piece-render.php export twin)
- Hand hooks (handPoint/handCommand/resetView/initial pose) now operate on
  the camera ENTITY object3D via getAFrameCameraMover() — one shared
  transform with look-controls, mirroring three's single-camera pattern.
- setHandSteering disables look-controls at the data level
  (setAttribute enabled:false — its tick gate) instead of component.pause();
  wasd-controls still paused. Prior enabled value recorded and restored.
- Disarm seeds look-controls pitchObject/yawObject from the steered pose
  before re-enabling — ownership handoff at pose, no snap-back.
- Runtime handPoint gained rotation.order='YXZ' + ±0.45π pitch clamp
  (parity with export twin).
- handleTiltToggle now brackets the tilt controller with
  setHandSteering(true/false) — device-tilt frames were silently dropped on
  3D engines (handSteeringExclusive guard).
- Collections (immersive-gallery.js createRoomHandNavigation) untouched:
  already the correct OrbitControls controls.enabled pattern; unaffected by
  the look-controls change.

### Verification (headless pane, simulated via __pieceHandHooks)
- Piece 122 and 119: (a) drag updates look-controls pitch/yaw; (b) armed →
  look-controls data.enabled=false, handPoint moves entity rotation;
  (c) disarmed → look-controls re-enabled, pitch/yaw exactly match steered
  pose (handoff verified), wasd restored to playing.
- Three piece 121: setHandSteering(true/false) round-trips (unchanged code).
- Collection /immersive/collections/apocalyptic: room + chrome mount, no
  console errors ("Walk the room" button gated by immersive_hand_nav flag).
- node --check + php -l clean.
- Real MediaPipe hand tracking cannot run in the headless pane — physical
  device confirmation left to the user.

## 2026-07-18 — OPEN: Hand steering broken on ALL pieces

### Status
OPEN — user-reported after real-device testing. The fix logged in the
previous entry ("Hand-steering regression fix (steering ↔ manual controls
handoff)") did NOT resolve the problem in practice, despite the simulated
hook-level verification passing. Treat this as a live regression affecting
ALL pieces (not just A-Frame piece 122), introduced by today's changes.

### 2026-07-18 correction after piece 122 retest
- The later claim below that live-browser verification resolved steering was
  also incorrect: it proved camera acquisition, ownership lockout, and a
  synthetic gesture classification, but did not prove that a person's hand
  produced continuous camera movement on piece 122.
- The specific upstream regression is in `createClutchedGestureRouter()`:
  unpinched wrist movement was emitted only when `stablePose === 'open'`.
  Real hands that remained `unknown`, `point`, or `fist` therefore produced
  no look command at all while the UI continued to show steering as active.
- User selected the Direct approach: every visible, unpinched hand emits
  `look` from wrist position. Pose classification remains responsible only
  for selecting travel versus orbit when a pinch begins.
- Status remains OPEN until actual camera-pose movement is demonstrated on
  piece 122 in both standard and immersive views; state-only checks do not
  qualify as resolution.

### 2026-07-18 scoped remediation (Shield approach)
- Platform steering initialization is isolated from artwork-authored startup
  failures in standard, immersive/VR, and export runtimes.
- Steering now owns interaction exclusively while active: cursor/touch drag,
  keyboard/manual navigation, and action buttons are disabled; switching
  steering off restores those controls immediately at the steered pose.
- Manual dragging and action buttons remain enabled by default for every
  piece. C2 interactive pieces now follow the same ownership contract.
- Automated result: `tests/three-runtime-consistency.php` passes 142/142.
- Fresh live-browser camera verification exercised the real MediaPipe path,
  not direct hook simulation. A-Frame 122, Three.js 121, and C2 Interactive
  114 each reached active steering; the gesture router emitted `Look` for
  all three immersive engines. Standard 122 also ran MediaPipe inference and
  completed the ownership toggle through the iframe bridge.
- In both standard and immersive views, controls were enabled by default,
  disabled while steering was active, and restored after steering stopped.
  A-Frame `look-controls` changed true → false → true; immersive movement,
  zoom, and Reset actions changed enabled → disabled → enabled. Three.js and
  C2 standard Reset actions followed the same cycle.
- The completion audit additionally fixed two C2 immersive conflicts found
  after the initial implementation: floor-click navigation could re-enable
  OrbitControls during steering, and hand travel reused a manual-only guard
  that discarded its command.

### What the user observed
- Hand steering does not work on pieces (user report: "completely disabled
  the ability to steer the piece"; after the attempted fix: "your fixes did
  not work", scope: ALL pieces).
- Required behavior (per docs/api.md:274 & 1204, docs/piece-surface-parity.md:51,
  MEMORY.md): hand steering and manual drag/touch/cursor controls are
  mutually exclusive, at least one always functional; disarming steering is
  an ownership handoff that preserves the pose.

### Today's changes that are in scope as possible causes (all uncommitted)
1. piece-render.php — `piece_aframe_normalize_texture_assets()`: forces
   look-controls enabled on every authored A-Frame camera (rewrites
   `enabled: false` → true, injects when missing).
2. piece-runtime.js — bootAFrame hand hooks rewritten: target entity
   object3D via getAFrameCameraMover(); look-controls disabled via
   setAttribute('look-controls','enabled',false) on arm; pitch/yaw seeded
   on disarm; YXZ + pitch clamp in handPoint.
3. piece-runtime.js — `handleTiltToggle` now calls setHandSteering(true/false)
   around the tilt controller.
4. piece-runtime.js — `replayAFrameAssetImageLoads()` after window.sketch
   (background-image race fix); resolveImage accepts data: URLs.
5. piece-render.php — export-twin mirrors of items 2 and 4;
   captureInitialAFramePose/resetView/handPoint/handCommand switched from
   getAFrameCameraObject() to getAFrameCameraMover().
6. Generation prompt changes (art-piece-generation.php) — look-controls
   mandate + img.complete pattern (should not affect existing pieces).
7. CSS/viewport fixes (styles.css, tiptap.css, generate-form.php) —
   unlikely related, listed for completeness.

### Historical leads (superseded by the live verification above)
- "ALL pieces" includes three.js pieces, whose steering hooks were NOT
  functionally changed — suggesting the break may be upstream of the
  engine hooks: e.g. the host→iframe bridge (piece-fullscreen.js
  gestureCall / handleHandControlToggle), handControlBinding attach, the
  MediaPipe pipeline, or capability handshake — rather than the A-Frame
  camera math itself. Investigate the full chain on a real device.
- The former verification gap was hook-only simulation. The remediation
  above is instead verified through live camera acquisition, MediaPipe
  inference, gesture classification, and the host/iframe ownership bridge.
- getAFrameCameraObject() vs getAFrameCameraMover(): sonic controller and
  camera-blend-quad hooks still use scene.camera in places; check for
  mixed-transform consumers.
- If needed, the safest rollback slice is item 2 (and its export twin in
  item 5) while keeping the background-image fix (item 4) and CSS fixes;
  note that rolling back item 1 alone restores piece 122's original
  "steering works, dragging dead" state.

### Next steps
1. Reproduce on a real device with the camera/hand pipeline active; trace
   where the chain stops (button → gestureCall → handleHandControlToggle →
   setHandSteering → handControlBinding → handPoint/handCommand frames).
2. Fix or roll back the offending slice; re-verify BOTH modes on A-Frame,
   three.js, and a platform collection, live + downloaded export.
3. Only then update this entry and close the REVIEW REQUIRED flag.

### Note on prior entry
The previous entry's "Verification" section overstates confidence: it
validated hook-level state transitions only, not end-to-end steering. Its
conclusions should not be trusted until re-verified on-device.

## 2026-07-18 — Hand steering root cause CONFIRMED + relative-motion gesture mapping

### Root cause (reproduced live in real Chrome with the actual webcam)
The full activation chain was proven working (button → bridge → engine →
camera → MediaPipe → frames → router → handCommand → armed). The camera
still froze because look commands carried CONSTANT saturated coordinates —
MediaPipe detects incidental "hands" (resting/typing hands, faces, frame-
edge objects) in ~66% of frames, and the ABSOLUTE wrist-position→camera-
angle mapping slewed the camera to a pinned extreme and held it there.
History: pre-Codex, look was gated on a stable 'open' pose that real-device
classification rarely produced (armed, zero commands = "disabled"); Codex
removed the gate, so junk coordinates then pinned the camera ("still
broken"). Earlier hook-level "verification" passed because synthetic
coordinates varied — the real webcam's don't.

### Fix (user-approved plan: strategy classes + relative mapping)
- sonic-controller.js: new per-engine gesture-mapping registry
  (GESTURE_MAPPINGS keyed by hooks.engine) feeding the router's un-pinched
  branch. Default strategy = RELATIVE motion: orbit deltas from wrist
  movement with a deadzone (0.008, tuned live), so a static detection emits
  nothing by construction. c2_interactive keeps absolute wrist→pointer
  mapping (it positions a cursor, not a camera). aframe/three/room alias
  default; per-engine overrides now have a seam.
- handFrameStep: MediaPipe handedness-score filter (<0.75 → no hand).
- Router creation passes engine: piece-runtime handControlBinding,
  immersive-gallery (room), piece-render.php export twin. Exports inherit
  via the embedded sonic-controller source.
- docs/api.md hand-steering paragraph updated (movement-based contract);
  tests/three-runtime-consistency.php assertions updated (142 pass).

### Verification
- Synthetic (pane): static wrist at frame edge → 0 commands, camera frozen;
  sweeping wrist → −1.42 rad yaw on aframe 122; three 121 identical
  (0 static / 41 sweep commands); pinch clutch still emits start/orbit.
- Real webcam (Chrome): relative orbit deltas flow (no absolute look);
  static-pin failure eliminated. Residual: INCIDENTAL moving hands/false
  positives near the camera still cause slow drift and occasional pinch
  clutches while steering is armed — inherent to ungated steering; revisit
  only if the user finds it disruptive in deliberate use.
- STILL OPEN pending the user's on-device confirmation with deliberate
  gestures (steer, release, drag-at-pose). Keep the REVIEW REQUIRED flag
  from the earlier entry until then.

## 2026-07-18 — Camera view × steering matrix: root cause found (runaway gestures), fixed

### Investigation (automated, real Chrome + real webcam, per user request)
Matrix driven via real UI buttons/bridges. Findings:
- Pieces 121/122 have camera_overlay NULL — camera view is not even available
  there; earlier "combo passes" on 122 were vacuous. Camera-enabled test
  pieces: 109 (aframe), 107 (three).
- The camera pipeline composes correctly: ref-counted shared stream, frames
  and hand detections flow identically with the camera view on/off
  (319/338 hand frames with the view on). The suspected blend-quad
  re-parenting and DOM-overlay input-swallowing hazards did NOT reproduce
  (parent stays the mover entity; overlays have pointer-events:none).
- ACTUAL root cause: unbounded gesture travel/zoom + accidental pinch
  clutches. With the camera view on, incidental pinches fired zoom/travel
  bursts (96 zoom commands in 8s observed) — docs/piece-surface-parity.md:
  explicit contract — camera view and steering compose in every
  combination/order; gesture motion stays within roaming range.

### Fixes
- sonic-controller.js router: pinch clutch now requires a 160ms dwell
  (pinchDwellMs) — sub-dwell pinch blips (typing, hand jitter) emit
  nothing; deliberate pinches are unaffected. Reset clears the dwell state.
- piece-runtime.js three hooks: zoom clamped relative to the authored
  framing (0.2×–4× initial camera–target distance, min floor), travel
  clamped to a max roam of 4× initial distance (≥12) around the initial
  target.
- piece-runtime.js aframe hooks: clampAFrameGestureRoam keeps the camera
  within 24 units of its initial pose for travel/zoom.
- Export twins mirrored (fixed 40-unit zoom cap + same aframe roam clamp;
  no stored three initial pose in exports).
- Hardening kept although not implicated: blend quad re-parents an
  orphaned A-Frame camera to its entity object3D (never the scene root),
  live + export.
- docs/piece-surface-parity.md: explicit contract — camera view and
  steering compose in every combination/order; gesture motion stays within
  roaming range.

## 2026-07-18 — Historical partial stream-recovery finding (superseded)

### Status
This session isolated and corrected a paused-video/stale-track failure in the
mic + camera path. It did not establish that end-to-end steering was resolved
across all engines and surfaces. The later piece 122 evidence and the open
2026-07-19 REVIEW REQUIRED entry supersede that resolution claim.

### Investigation & Root Cause
- **Browser-enforced Video Pause**: When the user turned on the microphone (audio stream) first, and then the camera (video stream), Chrome restarted the media capture/audio session pipeline. This transition paused the hidden `<video>` element `sharedCameraVideo` used by MediaPipe hand tracking.
- **Stale Cached Tracks**: When devices renegotiate or streams change, Chrome often mutes or ends the tracks of the previously cached streams (`micStream` or `sharedCameraStream`). The cached stream objects in `sonic-controller.js` remained non-null but had dead/ended tracks, which were returned as-is to subsequent callers.
- **No Play/Ready Recovery**: The landmark loop `handFrameStep` had no auto-play recovery when the video element was paused, resulting in a frozen camera view and dead steering.

### Fixes
- **Active Track Validation**: Updated `acquireSharedCamera()` and `enableMic()` in `sonic-controller.js` to inspect cached streams and verify that all tracks are `live` (`readyState === 'live'`). If a stream contains any ended tracks, it is force-released and re-acquired.
- **Autoplay Recovery**: Updated `handFrameStep()` to check `sharedCameraVideo.paused` and automatically call `play().catch(function() {})` if the video element was paused, recovering from any browser-enforced pauses during audio session changes.

### Verification
- Ran consistency and compilation test suites (`three-runtime-consistency.php` and `art-piece-generation.php`). All 142 + 162 assertions passed.
- Real-device observations from that session covered selected pieces and the
  critical **mic ON -> camera ON -> steer ON** path, but are not sufficient
  evidence for piece 122 or every surface.

### This session's shipped changes
1. Gesture mapping: per-engine strategy registry in sonic-controller.js;
   relative-motion look with deadzone 0.008 (absolute retained for
   c2_interactive); MediaPipe handedness-score filter (<0.75 → no hand).
2. Pinch clutch dwell 160ms (kills accidental zoom/travel bursts).
3. Content-aware gesture bounds: three zoom 0.2×–4× authored framing +
   travel roam clamp; aframe 24-unit roam clamp; export twins mirrored.
4. Blend-quad hardening: orphaned A-Frame camera re-parents to its entity
   object3D, never the scene root (live + export).
5. Router creation sites pass engine (piece-runtime, immersive-gallery,
   export twin).
6. docs/api.md (relative steering contract), docs/piece-surface-parity.md
   (camera×steering composition + roam bounds contract),
   tests/three-runtime-consistency.php and tests/art-piece-generation.php
   updated — 142 + 162 tests pass.

### Verification state
The tested camera/mic pipeline cells on pieces 107 and 109 were green at the
time. Piece 122 standard/immersive and downloaded A-Frame exports still require
the physical-hand acceptance recorded in the 2026-07-19 REVIEW REQUIRED item.
