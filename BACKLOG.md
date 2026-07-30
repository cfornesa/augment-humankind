# BACKLOG.md

The single register for every recommended improvement to this codebase, and
the record of which ones have been approved.

Everything proposed — by the owner, by an agent, or by a review — is written
down here **before** any work on it begins, under the section matching where it
came from. Nothing is worked on that is not recorded here first.

> **Standing constraint (CONSTRAINTS.md, set 2026-07-28).** Improvements to
> existing algorithms must be **refactors that preserve behavior exactly**.
> Every behavior described in [ALGORITHMS.md](ALGORITHMS.md) and its
> [algorithms/](algorithms) section files must keep working unchanged. Anything
> that would alter behavior, database schema, public URLs, the public API,
> OAuth configuration, or vendor dependencies is out of scope until the owner
> lifts this constraint for that specific item.
>
> This is what separates [§1 Algorithms](#1-algorithms) — permitted now — from
> [§2 Improvements](#2-improvements) — blocked until the constraint is lifted.

---

## How this file works

**Where an item goes.** By the source it came from:

| Section | Holds |
|---|---|
| [1. Algorithms](#1-algorithms) | Behavior-preserving refactors of catalogued algorithms. Permitted now. |
| [2. Improvements](#2-improvements) | Changes that go beyond refactoring. Blocked by the standing constraint. |
| [3. Decisions](#3-decisions) | Unresolved items carried in [DECISIONS.md](DECISIONS.md) → OPEN ITEMS. |
| [4. Memory](#4-memory) | Follow-up work implied by [MEMORY.md](MEMORY.md) lessons. |
| [5. Documentation & Tooling](#5-documentation--tooling) | Docs, tests, CI, and build tooling. |
| [Planning](#planning) | One implementation plan per approved sub-goal, grouped by course of action. |

**This file holds pending work only.** An item that is no longer pending is
**removed** — not annotated, not struck through, not left as a "done" row. A
register that accumulates completed rows stops being a register. The permanent
record of what shipped, and why, lives in [DECISIONS.md](DECISIONS.md); the
behaviour it produced lives in [algorithms/](algorithms).

**Status vocabulary.** Every item carries one:

- `Proposed` — recorded, not yet approved. The default.
- `Approved (date)` — the owner said yes. Record it the moment they do.
- `Planned (→ id)` — approved, and split into a [Planning](#planning) entry.
- `Blocked (reason)` — cannot proceed. Says what would unblock it.

There is deliberately no "done" status. When work lands, delete the row and its
[Planning](#planning) entry, and write the outcome to `DECISIONS.md`. When only
part of an item lands, delete it and re-record whatever genuinely remains as a
new, accurately-scoped item.

**When this file is updated.**

- The moment the owner approves a recommendation.
- The moment one ships — by deleting it.
- At session close, per [AGENTS.md](AGENTS.md) → Session Close: remove what
  landed, remove what is no longer valid, and add everything discovered this
  session — including what was not acted on.
- Whenever an item is added or changes status, refresh the matching
  [Planning](#planning) entry.

**When work is too large for one session.** Split it into per-sub-goal entries
under the matching Planning subsection. Each entry is scoped so that one
sitting can finish it.

---

## 1. Algorithms

Behavior-preserving refactors of the algorithms catalogued in
[ALGORITHMS.md](ALGORITHMS.md). The catalog explains how the system works;
this section tracks what may be changed about how it does it.

**A performance win that changes behavior is a regression, not a win.**

### Before starting

- Read [CONSTRAINTS.md](CONSTRAINTS.md), [AGENTS.md](AGENTS.md),
  [DECISIONS.md](DECISIONS.md), and the linked entry's Analysis subsection.
- Measure before and after. Change one thing at a time. Keep it reversible.
- Obtain explicit sign-off before changing URLs, schemas, OAuth configuration,
  public APIs, or vendor dependencies — those belong in
  [§2 Improvements](#2-improvements), not here.

### Deliberate behavior to preserve

- Feed-imported HTML is intentionally unsanitised; revisit only if the standing
  constraint changes.
- OAuth uses two shared callback addresses; do not split callbacks by surface.
- Home and About remain protected pages, and auth changes must cover the shared
  helpers and both login/logout directions.
- Search retains its short-token `LIKE` recall branch; collection exports keep
  their per-asset placeholder fallback; rate limiting remains fail-open.
- Export guards retain exact-occurrence assertions, and the hand/media
  permission sequence retains its current `getUserMedia` ordering.

### Tier 1 — safe and local

| Improvement | Source | Status |
|---|---|---|
| Sample hand inference every second or third frame | [§12.5](algorithms/MovementSonification.md#s12-5) | Planned (→ [A-5](#a-5)) — held until after the owner's steering acceptance pass |

### Tier 2 — timing, caching, or concurrency changes

Still behavior-preserving, but they change *when* work happens. Test harder.

| Improvement | Source | Status |
|---|---|---|
| Fetch due feeds concurrently | [§2.2](algorithms/Blog.md#s2-2) | Planned (→ [A-6](#a-6)) — concurrency only; the HTTP-caching half needs schema and is [I-8](#i-8) |
| Concurrent syndication delivery | [§8](algorithms/Syndication.md#s8) | Planned (→ [A-7](#a-7)) |
| Stream collection archives | [§5.1](algorithms/Collections.md#s5-1) | Planned (→ [A-8](#a-8)) |
| Size live-render budgets from frame time; add hysteresis before dynamic slots | [§4.5](algorithms/ImmersiveGallery.md#s4-5), [§4.7](algorithms/ImmersiveGallery.md#s4-7) | Planned (→ [A-10](#a-10)) |
| Consider OffscreenCanvas and smoother hand landmarks | [§4](algorithms/ImmersiveGallery.md#s4), [§12.5](algorithms/MovementSonification.md#s12-5) | Planned (→ [A-11](#a-11)) — held with A-5 |

### Not yet triaged

The 14 section files carry "Potential improvements" bullets in their Analysis
subsections. The items above are the pending triaged subset; the rest stay in
their entries until someone promotes them here — read the Analysis subsection
of the relevant entry before proposing one. Bullets retired by shipped work are
struck out in place there, so the catalog stays the record of what was
considered.

### Completion evidence

For an algorithms item, record in `DECISIONS.md`: the entry number, the
before/after measurement, what behavior you confirmed unchanged and how, the
tier, and any sign-off. Run the relevant automated checks, verify the affected
surface visibly when it is a browser behavior, and update the catalog if
behavior, complexity, invariants, or failure modes changed.

---

## 2. Improvements

Changes that go **beyond refactoring**. Every item here is currently
**blocked** by the standing constraint at the top of this file, because each
crosses a boundary that [AGENTS.md](AGENTS.md) Rule 3 reserves for the owner.

These are **pending, not finished** — blocked is a live status, so they stay
here with the analysis behind them intact. To act on one, the owner must lift
the standing constraint **for that specific item**; once it ships it is
deleted like anything else.

| Improvement | Boundary it crosses | Source | Status |
|---|---|---|---|
| Close the slug race with duplicate-key handling | Public URL write path | [§7.1](algorithms/ContentManagement.md#s7-1) | Blocked (→ [I-1](#i-1)) |
| Move media blobs to disk or object storage | Schema, deployment, and serving path | [§7.3](algorithms/ContentManagement.md#s7-3) | Blocked (→ [I-2](#i-2)) |
| Version encryption keys | Live-secret migration | [§9.1](algorithms/SecurityInfrastructure.md#s9-1) | Blocked (→ [I-3](#i-3)) |
| Add OAuth PKCE | Provider configuration | [§9.5](algorithms/SecurityInfrastructure.md#s9-5) | Blocked (→ [I-4](#i-4)) |
| Persist excerpts at save time | Schema | [§2.1](algorithms/Blog.md#s2-1) | Blocked (→ [I-5](#i-5)) |
| Paginate comment reads | Public API contract | [§6.1](algorithms/CommentsReactions.md#s6-1) | Blocked (→ [I-6](#i-6)) |
| Replace short-token search fallback with an n-gram or prefix index | Index storage and write amplification | [§1.2](algorithms/SiteSearch.md#s1-2) | Blocked (→ [I-7](#i-7)) |
| Store feed ETag / Last-Modified validators | Schema — `feed_sources` has no validator or metadata column | [§2.2](algorithms/Blog.md#s2-2) | Blocked (→ [I-8](#i-8)) |
| Narrow the ordering rewrite to changed rows | Observable `updated_at` change on every skipped row | [§7.2](algorithms/ContentManagement.md#s7-2) | Blocked (→ [I-9](#i-9)) |
| Cache export documents | New cache infrastructure; correctness needs media + vendor identity in the key | [§3.3](algorithms/ArtPieces.md#s3-3) | Blocked (→ [I-10](#i-10)) |
| Reactions write path (posts only) | New user-facing feature | Owner report 2026-07-29 | Blocked (→ [I-12](#i-12)) |
| Extend reactions to pieces, exhibits and collections | Schema — the `reactions.post_id` FK is hard-bound to `posts` | Owner report 2026-07-29 | Blocked — depends on [I-12](#i-12) |
| Constrain A-Frame `easing` in prompt and preflight | Changes the generation accept/reject verdict | [§3.1](algorithms/ArtPieces.md#s3-1) | Blocked (→ [I-13](#i-13)) |

Any schema item that is later unblocked must ship **both** ways: a dated file
in `docs/migrations/` as the record, and a probe-guarded step in
`scripts/setup-database.php` as the mechanism.

---

## 3. Decisions

Unresolved items carried in [DECISIONS.md](DECISIONS.md) → OPEN ITEMS. Each is
open because a shipped fix lacks the owner's physical acceptance, or because
the scenario was never tested. Only the acceptance criterion stated in
DECISIONS.md closes one.

| Item | What is unresolved | Status |
|---|---|---|
| 1. Piece 122 physical-hand acceptance | Remediation shipped and automated suites pass; a physical hand has not been seen to steer piece 122 in regular and immersive views | REVIEW REQUIRED (→ [D-1](#d-1)) |
| 2. Mic-sequence steering failure | Sound → Mic → Camera → Steer reportedly fails; candidate fixes are in the tree but unaccepted. The mic dimension is now covered by automation and **did not reproduce** the failure, which narrows the cause to something the faked-stream harness cannot see — real hardware, a real audio-session switch, or a real permission interaction | REVIEW REQUIRED (→ [D-1](#d-1)) |
| 3. Incidental-hand drift while armed | Moving false positives (faces, resting hands near frame edges) still drift the camera; flagged 07-18 as "revisit if disruptive", never revisited | Open — residual (→ [D-1](#d-1), then [D-4](#d-4)) |
| 4. Surfaces without physical acceptance | Downloaded exports, collection-room steering, and the device-tilt fallback have code-parity coverage only | Open — untested (→ [D-3](#d-3)) |
| 5. WASM cold-start latency perception | Pre-warm and an accessible status message shipped 07-19; whether it reads clearly during a 10–60s cold compile is unaccepted | Open — unaccepted (→ [D-1](#d-1)) |

**Closing these is one scripted physical pass**, written out at the end of
DECISIONS.md → OPEN ITEMS. It closes items 1, 2 and 5 and spot-checks 3;
item 4 needs one downloaded export plus one collection room walk.

---

## 4. Memory

Follow-up work implied by lessons in [MEMORY.md](MEMORY.md).

There are currently **no `PENDING CONFIRMATION` entries** in MEMORY.md, and no
outstanding follow-ups derived from recorded lessons.

**Do not re-litigate** anything under MEMORY.md → "Closed Investigations".
Those are settled: the Three.js object-count threshold, the AI-refine
"retried too soon" theory, the stale keep-alive diagnosis, and the
thumbnail-capture pipeline's final form.

---

## 5. Documentation & Tooling

Docs, tests, CI, and build tooling. Not covered by the algorithmic
refactor-only constraint, but everything here must still leave behavior
unchanged.

| Improvement | Why | Status |
|---|---|---|
| Profile the 26 MB allocation in `piece_aframe_normalize_texture_assets()` | `tests/three-runtime-consistency.php` now sets its own 512 MB limit so it passes on a default PHP install, but the underlying single ~26 MB `DOMDocument` allocation was never investigated. May end in "proportionate, no change needed" — that is an acceptable outcome | Proposed (→ [DT-2](#dt-2)) |
| Cover comments and reactions with tests | `grep` finds no PHP test touching `Comment` or `Reaction`. `Comment::toApiPayload()` is a documented public API contract (docs/api.md:741-752) with nothing guarding its shape, and reaction counts have no coverage either | Proposed |
| Decide whether to gate CI on `scripts/run-tests.sh` | `.github/workflows/` runs deploys and cron only, so nothing stops a red suite from shipping. Adding a test gate changes what can deploy and needs its own sign-off | Proposed |
| Decide how to handle AI provider timeouts | A piece generation failed with `cURL error 28: timed out after 120002ms with 0 bytes received` from `opencode.ai`. The 120 s ceiling is `AiProviderClient.php:37`. Likely vendor-side, so the decision is whether the ceiling, the user-facing copy, or the default vendor changes — not to assume a code fix | Proposed |
| Cover A-Frame generation with an automated check | The `easing` failure was only visible by generating a piece by hand; no suite exercises A-Frame generation end to end, so the acceptance pass cannot catch this class of fault | Proposed |
| Generate the two pending pipeline diagrams | `diagrams/ai_provider_call_pipeline.png` and `diagrams/sonification_pipeline.png` are referenced but absent. Per MEMORY.md these are owner-generated from the diagram thread — an agent leaves the placeholder and does not generate them | Blocked — owner-generated |

> The doc set's explicit `<a id="sN-M">` anchors are load-bearing:
> `scripts/build-algorithms-doc.sh` depends on them, and commit `65420dd`
> replacing them with heading slugs once left 74 anchor targets unreachable.
> All 83 were restored on the owner's instruction — see DECISIONS.md
> 2026-07-28. That is a hazard for future edits to respect, not an open task.

---

## Planning

**Every item in sections 1–5 has a plan of action here.** Each plan is scoped
to one session and named so it can be asked for directly — *"implement the plan
to stop repeating work within a request"*.

Sections 1–5 categorise items by **where they came from**. Planning categorises
them by **what acting on them involves**. Those are not always the same: the
two [§4 Memory](#4-memory) items appear under Documentation & Tooling Planning,
because tooling is what acting on them means. Every plan belongs to exactly one
Planning subsection.

**Entry format:**

```
#### <id> — <name>
- Covers: <items> · Status: <status>
- Goal: one sentence
- Steps: 1… 2… 3…
- Preserves: <behaviour>, checked by <how>
- Verify: <exact commands and expected result>
- Done when: <condition>
```

### Algorithmic Planning

> **Built-in boundary — applies to every plan in this subsection and to no
> other.** These are refactors. A plan here may **not** change behavior,
> database schema, public URLs, the public API, OAuth configuration, or vendor
> dependencies. If executing one appears to require any of those, **stop**: the
> diagnosis is wrong, or the item belongs in
> [§2 Improvements](#2-improvements). Say so and stop rather than proceeding.
>
> Every plan here also inherits
> [Deliberate behavior to preserve](#deliberate-behavior-to-preserve).

<a id="a-5"></a>
#### A-5 — Down-sample hand-tracking inference

- **Covers:** [§12.5](algorithms/MovementSonification.md#s12-5) — the Tier 1
  half · **Status:** Proposed
- **Goal:** Run the vision model every second or third frame instead of every
  frame, which is by far the most expensive part of the sound pipeline.
- **Steps:**
  1. Run inference on a fixed frame interval, reusing the last landmarks in
     between.
  2. Keep the pitch and volume mapping running every frame, so the 80 ms glide
     still sounds continuous.
  3. Check the interval against the gesture router's dwell timings — the pose
     dwell is 180 ms and the pinch dwell 160 ms, so the interval must stay
     comfortably below both.
- **Preserves:** theremin responsiveness as heard, the glide behaviour, and
  every timing in [§12.8](algorithms/MovementSonification.md#s12-8) — dwells,
  the dead zone, and the cadence spreading.
- **Verify:** `php tests/art-piece-generation.php` and
  `php tests/three-runtime-consistency.php` green. Then a
  physical pass in a **visible** tab: rAF is frozen in a hidden tab, so any
  evidence gathered there is meaningless.
- **Done when:** measurably fewer inferences per second with no perceptible
  change to the theremin or to steering.

<a id="a-6"></a>
#### A-6 — Fetch due feeds concurrently

- **Covers:** the concurrency half of [§2.2](algorithms/Blog.md#s2-2) ·
  **Status:** Proposed
- **Goal:** Stop paying the sum of every feed's response time. Still the
  biggest wall-time win available.
- **Scope note:** the HTTP-caching half of the original item (ETag /
  Last-Modified) is **not** here — `feed_sources` has no column to persist
  validators in, making it a schema change. It is [I-8](#i-8).
- **Steps:**
  1. Replace the sequential `file_get_contents()` in `fetch_feed()`
     ([feed-ingest.php:123](public/app/helpers/feed-ingest.php:123)) with
     concurrent fetches. **Guzzle is already a dependency** — use its `Pool`
     rather than adding one or hand-rolling `curl_multi`.
  2. Keep the per-source try/catch isolation that already exists in the
     scheduler; it is what makes concurrency safe here.
- **Preserves:** per-source failure isolation — one broken feed must still
  never stop the others; the GUID de-duplication, so re-runs still add nothing;
  an empty feed still recording success, not an error; and unreadable dates
  still becoming null rather than being invented.
- **Verify:** `scripts/run-tests.sh` green. Import a set of feeds twice and
  confirm the second run records no new items; confirm one deliberately broken
  source still lets the rest through.
- **Done when:** total time approaches the slowest feed rather than the sum.

<a id="a-7"></a>
#### A-7 — Deliver syndication concurrently

- **Covers:** [§8](algorithms/Syndication.md#s8) · **Status:** Proposed
- **Goal:** Publish to platforms at the same time rather than one after
  another. The pipeline is already structured for it.
- **Steps:**
  1. Execute the per-connection deliveries concurrently, or queue them as
     background jobs.
  2. Keep each connection's result recorded against that connection alone.
- **Preserves:** the fail-open-per-connection rule — one platform's failure
  must still never block another; the composed text, byte-for-byte; and the
  guarantee that the canonical link survives.
- **Verify:** `php tests/feature-flags.php` green. Confirm that a deliberately
  failing adapter still leaves the others delivered and recorded.
- **Done when:** wall time approaches the slowest platform, with per-connection
  records unchanged.

<a id="a-8"></a>
#### A-8 — Stream collection archives

- **Covers:** [§5.1](algorithms/Collections.md#s5-1) · **Status:** Proposed
- **Goal:** Write the archive to the client as it is built, removing the memory
  ceiling that currently caps collection size.
- **Steps:**
  1. Replace the build-then-send approach with a streaming zip writer.
  2. Keep the four build branches producing exactly the same parts.
- **Preserves:** the bundle's contents and layout exactly; the placeholder
  fallback for an unresolvable media reference — one missing asset must still
  never cost the visitor the whole collection; and the snapshot semantics the
  README describes.
- **Verify:** Download a collection before and after and compare the archives
  entry by entry. Confirm a collection with a deliberately broken media
  reference still downloads with its placeholder.
- **Done when:** peak memory no longer scales with collection size and the
  archives are equivalent.

<a id="a-10"></a>
#### A-10 — Make the live-render budget adaptive, with hysteresis

- **Covers:** [§4.5](algorithms/ImmersiveGallery.md#s4-5) ·
  [§4.7](algorithms/ImmersiveGallery.md#s4-7) · **Status:** Proposed
- **Goal:** Size the budget from measured frame time rather than viewport
  width, and promote or demote artworks as the camera moves.
- **Steps:**
  1. Sample frame time over a warm-up window and derive k from it.
  2. Re-run slot selection as the camera target moves.
  3. Give the selection hysteresis — a promote threshold tighter than the
     demote threshold — so artworks near the boundary do not thrash between
     live and still as the camera drifts.
- **Preserves:** the suspend and resume epoch invalidation — a late runtime
  must still not overwrite a newer wall; the bound on concurrent WebGL
  contexts; and one artwork owning the sound at a time.
- **Verify:** Walk a large room in a **visible** tab and confirm no thrashing
  at the boundary, no context-loss placeholders, and sound ownership handing
  over cleanly. `php tests/three-runtime-consistency.php`
  green.
- **Done when:** a weak GPU on a wide screen gets a smaller budget, and
  boundary artworks stay stable.

<a id="a-11"></a>
#### A-11 — Move live rendering off the main thread, and smooth landmarks

- **Covers:** [§4](algorithms/ImmersiveGallery.md#s4) OffscreenCanvas ·
  [§12.5](algorithms/MovementSonification.md#s12-5) landmark smoothing — the
  Tier 2 half · **Status:** Proposed
- **Depends on:** [A-5](#a-5), which changes how often landmarks arrive. Do
  A-5 first, or the smoothing will be tuned against the wrong cadence.
- **Goal:** Render live artworks off the main thread where the browser supports
  it, and steady the landmark signal before it reaches the pitch mapping.
- **Steps:**
  1. Add an OffscreenCanvas path behind a support check, falling back
     unchanged where it is unavailable.
  2. Add light landmark smoothing — a one-euro filter — ahead of the mapping.
  3. Re-check the smoothing against the gesture router, which deliberately
     stabilises the wrist itself; do not smooth the same signal twice.
- **Preserves:** the proxy-canvas mounting contract and the sanitiser's
  allowlist; the theremin's characteristic glide; and every dwell and dead-zone
  timing in the router.
- **Verify:** `php tests/three-runtime-consistency.php`
  green, plus a physical pass in a **visible** tab on both a supporting and a
  non-supporting browser.
- **Done when:** supported browsers render off-thread, unsupported ones behave
  exactly as now, and steering feels no less precise.

### Improvements Planning

> **Gate — applies to every plan in this subsection.** Each one crosses a
> boundary that the standing constraint currently closes. **Do not start any of
> these** until the owner has lifted the constraint for that specific item and
> the plan's Status says so. The refactor-only boundary that governs
> [Algorithmic Planning](#algorithmic-planning) does *not* apply here — these
> are expected to change things — which is exactly why each needs its own
> sign-off.
>
> Any schema item must ship **both** ways: a dated file in `docs/migrations/`
> as the record, and a probe-guarded step in `scripts/setup-database.php` as
> the mechanism.

<a id="i-1"></a>
#### I-1 — Close the slug race by inserting and retrying

- **Covers:** [§7.1](algorithms/ContentManagement.md#s7-1) · **Boundary:**
  public URL write path · **Status:** Blocked — needs the constraint lifted
- **Goal:** Make slug allocation atomic, so two simultaneous saves of the same
  name cannot race.
- **Steps:** attempt the insert; on a duplicate-key error, increment the suffix
  and retry; remove the probe-then-insert window.
- **Preserves:** existing slugs — this must never regenerate one, because they
  are public URLs; and re-saving a record must still keep the slug it has.
- **Verify:** `php tests/system-page-identity.php` green; concurrent saves of
  one name produce two distinct slugs and no error.
- **Done when:** the race is closed with no existing URL changed.

<a id="i-2"></a>
#### I-2 — Move media out of database blobs

- **Covers:** [§7.3](algorithms/ContentManagement.md#s7-3) · **Boundary:**
  schema, deployment, and serving path · **Status:** Blocked — needs the
  constraint lifted
- **Goal:** Store uploads on disk or object storage with a database pointer,
  instead of as blobs.
- **Steps:** add the pointer column via the dual-ship rule; write new uploads
  to storage; serve `/media/{id}` and `/image/{id}` from either location during
  a migration window; migrate existing blobs; retire the blob path last.
- **Preserves:** `/media/{id}` and `/image/{id}` as working public URLs
  throughout — these must never break; and the duplication story, since a new
  deployment must still come up from `setup-database.php` alone.
- **Verify:** `php tests/media-kind.php` green; every existing media URL still
  resolves; a fresh deployment still works.
- **Done when:** both storage paths serve identically and the cutover is
  reversible.

<a id="i-3"></a>
#### I-3 — Version the encryption keys

- **Covers:** [§9.1](algorithms/SecurityInfrastructure.md#s9-1) ·
  **Boundary:** live-secret migration · **Status:** Blocked — needs the
  constraint lifted
- **Goal:** Prefix ciphertexts with a key id so keys can be rotated at all.
  Today, changing the key makes stored secrets permanently unreadable, and
  nothing detects it.
- **Steps:** add a key id prefix to new ciphertexts; accept both the prefixed
  and current formats on read, alongside the existing legacy fallback; add a
  re-encryption pass; only then allow rotation.
- **Preserves:** every currently stored secret must stay readable at each step
  — this is the highest-risk item in this file, because a mistake is
  unrecoverable rather than merely wrong.
- **Verify:** decrypt a secret written in each of the three formats. Take a
  database backup before the re-encryption pass.
- **Done when:** rotation is possible and no existing secret was lost.

<a id="i-4"></a>
#### I-4 — Add PKCE to the OAuth flow

- **Covers:** [§9.5](algorithms/SecurityInfrastructure.md#s9-5) ·
  **Boundary:** provider configuration · **Status:** Blocked — needs the
  constraint lifted
- **Goal:** Harden the authorization-code exchange with a code verifier and
  challenge, alongside the existing `state`.
- **Steps:** generate and store the verifier; send the challenge; send the
  verifier at exchange; confirm each provider supports it before enabling.
- **Preserves:** the single shared callback address per provider — this must
  not become one per surface, since only two OAuth apps exist and more were
  explicitly rejected; and site-wide sign-in in both directions, including
  logout.
- **Verify:** sign in and out through every configured provider, from both the
  admin and member surfaces.
- **Done when:** PKCE is active with the callback count unchanged.

<a id="i-5"></a>
#### I-5 — Persist post excerpts at save time

- **Covers:** [§2.1](algorithms/Blog.md#s2-1) · **Boundary:** schema ·
  **Status:** Blocked — needs the constraint lifted
- **Goal:** Compute the excerpt once on save rather than on every render.
- **Steps:** add the column via the dual-ship rule; populate on save;
  backfill; read the stored value with a fallback to computing it.
- **Preserves:** identical excerpt text; and correct behaviour on a deployment
  that has not applied the migration yet — the fallback is what makes that
  true.
- **Verify:** compare stored and computed excerpts across existing posts; they
  must match.
- **Done when:** renders read the column and the text is unchanged.

<a id="i-6"></a>
#### I-6 — Paginate comment reads

- **Covers:** [§6.1](algorithms/CommentsReactions.md#s6-1) · **Boundary:**
  public API contract · **Status:** Blocked — needs the constraint lifted
- **Goal:** Bound the comment payload, which is currently limited only by an
  item's popularity.
- **Steps:** decide keyset or limit/offset; add the parameters to the read
  path; update `docs/api.md` **first**, per the pre-write check; keep an
  unpaginated default so existing callers are unaffected.
- **Preserves:** the existing response shape for callers that pass no
  pagination parameters; and the rule that only intended fields ever leave.
- **Verify:** an existing caller sees an unchanged response; a paginated caller
  gets stable ordering across pages.
- **Done when:** pagination is available and the default response is unchanged.

<a id="i-7"></a>
#### I-7 — Replace the short-token search fallback with an index

- **Covers:** [§1.2](algorithms/SiteSearch.md#s1-2) · **Boundary:** index
  storage and write amplification · **Status:** Blocked — needs the constraint
  lifted
- **Goal:** Replace the per-term table scans with an n-gram or prefix index.
- **Steps:** measure how often short-token searches actually happen first — if
  they are rare, the current trade-off is correct and this should be closed
  rather than built; if common, add the index via the dual-ship rule and
  switch the branch.
- **Preserves:** recall for short tokens. The fallback branch exists precisely
  so short words stay findable; it may only be removed once the index
  demonstrably covers the same queries.
- **Verify:** `php tests/search.php` green; a corpus of short-token queries
  returns the same results before and after.
- **Done when:** either the index matches recall at lower cost, or the item is
  closed as not worth it — both are acceptable outcomes.

<a id="i-8"></a>
#### I-8 — Store feed HTTP validators

- **Covers:** the caching half of [§2.2](algorithms/Blog.md#s2-2) ·
  **Boundary:** schema · **Status:** Blocked — needs the constraint lifted
- **Why it left §1:** `feed_sources` has no ETag, Last-Modified, or generic
  metadata column ([migration:111-132](migrations/2026-06-14-platform-assimilation.sql:111)),
  so there is nowhere to persist validators. That is a Rule 3 schema change.
- **Note:** the **concurrency** half of A-6 needs no schema — Guzzle is already
  a dependency and its `Pool` gives parallel fetches. It can be lifted out and
  done as a pure refactor whenever wanted.
- **Steps:** add the columns via the dual-ship rule; send validators; skip
  parsing on a 304.
- **Preserves:** per-source failure isolation, GUID de-duplication, an empty
  feed still recording success, and unreadable dates still becoming null.

<a id="i-9"></a>
#### I-9 — Narrow the ordering rewrite to changed rows

- **Covers:** the write-narrowing half of
  [§7.2](algorithms/ContentManagement.md#s7-2) · **Boundary:** observable
  `updated_at` change · **Status:** Blocked — needs the constraint lifted
- **Why it left §1:** every reorder currently rewrites every active row, and
  `updated_at` is `ON UPDATE CURRENT_TIMESTAMP(3)`, so today *all* rows get
  bumped. Writing only the changed slice changes which rows are bumped — a
  behavior change, not a refactor. `PlatformArtPiece.php:360` already carries
  a `updated_at = updated_at` self-assignment guard because this exact class
  of side effect has bitten before.
- **Prerequisite:** decide whether the current bumping is a latent bug or
  something downstream relies on. That decision is the actual work.
- **Preserves:** contiguity, same-position self-repair, and the clamping
  semantics — all now pinned by `tests/reorder.php`.

<a id="i-10"></a>
#### I-10 — Cache export documents

- **Covers:** [§3.3](algorithms/ArtPieces.md#s3-3) · **Boundary:** new cache
  infrastructure · **Status:** Blocked — needs the constraint lifted
- **Why it left §1:** the catalogued premise, "immutable once the version
  exists", is **false**. Exports resolve media blobs at build time
  ([piece-render.php:5537-5540](public/app/helpers/piece-render.php:5537)), so
  replacing an asset changes the bytes with no version-id change; vendored
  runtime files are inputs too, and the export path does not version them by
  `filemtime` the way the live-render path does. Separately, **no cache layer
  exists anywhere in this codebase** — a transient table is a schema change,
  and a file cache is new infrastructure carrying eviction, concurrency, and
  permission concerns nothing else here has.
- **If revived, scope it as:** cache the *validated manifest*, not the ZIP
  (ZIP entries embed mtimes, so byte-comparison is unreliable), keyed on piece
  id, version id, surface, **sanitized** view state, voice selection, camera
  exclusions, media identity, and vendor mtimes.
- **Preserves:** the module-syntax guard, exact-occurrence assertions, and
  manifest validation must all still run when a document is built.

<a id="i-12"></a>
#### I-12 — Reactions write path (posts only)

- **Covers:** owner report 2026-07-29 · **Boundary:** new user-facing feature ·
  **Status:** Blocked — needs the constraint lifted
- **What is actually wrong:** there is **no write path anywhere**. No route, no
  controller action, no model method, no form, no JS.
  [`Reaction.php`](public/app/models/Reaction.php) has only `recent()`,
  `countExisting()`, `delete()`, `tableExists()`, and the single reaction route
  is `POST /admin/reactions/{id}/delete`
  ([router.php:271](public/app/router.php:271)). So the table can only ever be
  empty, every rendered "N reactions" is permanently `0`, and an admin can only
  delete rows nothing can create.
- **Not feature-flagged** — there is no reactions key in `features.php`, so it
  is not silently gated off. It is simply absent.
- **Scope, owner-chosen: posts only, no schema change.** The existing
  `UNIQUE (post_id, user_id, type)` key does the de-duplication.
- **Steps:**
  1. Add `Reaction::toggle(int $postId, string $userId, string $type)` using
     that unique key — insert, or delete on repeat.
  2. Add `Reaction::countsFor()` / `userHasReacted()` for button state.
  3. Add `POST /api/posts/{id}/reactions` beside
     [router.php:99](public/app/router.php:99).
  4. Turn the static text at
     [blog/show.php:97](public/app/views/blog/show.php:97) and
     [_post-card.php:62](public/app/views/blog/_post-card.php:62) into a real
     control.
  5. Require a signed-in user, matching the comment surface — CONSTRAINTS.md
     already requires signed-in-only comment submission to prevent spam, and
     the `user_id` FK makes anonymous reactions impossible anyway.
- **Preserves:** the existing count-rendering shape, and the `try/catch`
  degradation in [BlogPost.php:505-518](public/app/models/BlogPost.php:505)
  that lets a page render when the table is missing.
- **Out of scope, record separately:** pieces, exhibits and exhibit collections
  cannot be reacted to because the table's `post_id` FK is hard-bound, even
  though all four *can* be commented on. Extending to them is a schema change.
- **Verify:** react, un-react, re-react as one user; confirm one row and a
  correct count; confirm a second user's reaction is independent; confirm the
  admin list shows them and delete works.

<a id="i-13"></a>
#### I-13 — Constrain A-Frame `easing` in the prompt and preflight

- **Covers:** [§3.1](algorithms/ArtPieces.md#s3-1), owner report 2026-07-29 ·
  **Boundary:** changes the generation accept/reject verdict ·
  **Status:** Blocked — needs the constraint lifted
- **Observed failure:** a generated A-Frame piece died at runtime with
  `TypeError: c.easing is not a function`, thrown inside anime.js's tween step
  — the easing name was not present in its map, so the lookup returned a
  non-function.
- **Cause:** [line 575](public/app/helpers/art-piece-generation.php:575) tells
  the model to use `animation` / `animation__name` attributes, but **nothing
  constrains the `easing` value** and no preflight validates it. A CSS-style
  value such as `ease-in-out` is accepted by the pipeline and only fails in the
  browser.
- **Steps:**
  1. Enumerate the easing names the vendored A-Frame build actually accepts and
     name them explicitly in the A-Frame rules near `:575`.
  2. Add a preflight check rejecting any `easing:` value outside that set.
  3. Include the offending value in the failure message so the repair prompt
     can fix it in one attempt.
- **Must not:** be folded into the verdict-neutral failure collection already
  shipped. That work was safe *because* it changed no verdict; this one changes
  verdicts deliberately and needs its own sign-off and its own tests.
- **Verify:** a piece using a valid easing still passes; one using
  `ease-in-out` is now rejected with a message naming it; all existing
  `tests/art-piece-generation.php` assertions still pass.

### Decisions Planning

These close the open items in [§3 Decisions](#3-decisions). Most need the owner
physically present; an agent cannot accept them.

<a id="d-1"></a>
#### D-1 — Run the scripted physical acceptance pass

- **Covers:** OPEN ITEMS 1, 2 and 5; spot-checks 3 · **Status:** Proposed —
  needs the owner
- **Goal:** Close the three items that are waiting only on being seen to work.
- **Steps:** run the scripted pass written at the end of DECISIONS.md → OPEN
  ITEMS: piece 122 regular, then immersive, then piece 109 with Camera on
  before Steer. Note any drift while armed, for item 3.
- **Preserves:** nothing is changed — this is observation only.
- **Verify:** the pass is performed in a **visible** tab with a real webcam and
  microphone. Record the outcome per item in DECISIONS.md.
- **Done when:** items 1, 2 and 5 are accepted or a specific failure is
  recorded, and item 3 has a judgement.

<a id="d-3"></a>
#### D-3 — Physically accept exports, collections, and device tilt

- **Covers:** OPEN ITEM 4 · **Status:** Proposed — needs the owner
- **Goal:** Cover the three surfaces that have only ever had code-parity
  checks.
- **Steps:** steer one downloaded piece-122 or 109 export with a physical hand;
  walk one collection room with the hand-control button; steer with tilt on a
  real phone, including the iOS permission flow.
- **Preserves:** nothing — observation only.
- **Verify:** each of the three is performed on real hardware and recorded.
- **Done when:** all three are accepted, or explicitly descoped.

<a id="d-4"></a>
#### D-4 — Tighten hand gating if drift is judged disruptive

- **Covers:** OPEN ITEM 3 · **Status:** Blocked — conditional on
  [D-1](#d-1)'s judgement
- **Goal:** Stop moving false positives — faces, resting hands near the frame
  edge — drifting the camera while steering is armed.
- **Steps:** only if D-1 judges the drift disruptive: tighten the handedness
  and visibility gating above the current 0.75 score threshold, then re-run the
  steering matrix in `tests/sonic-controller-behavior.js`.
- **Preserves:** responsiveness to a genuine hand. Gating too hard trades one
  complaint for a worse one, so the matrix must stay green.
- **Verify:** `scripts/run-tests.sh` green, plus a physical pass confirming
  both that drift is gone and that real steering still feels immediate.
- **Done when:** drift is acceptable to the owner, or the item is closed as
  non-disruptive with no change made.

### Documentation & Tooling Planning

No refactor-only boundary applies here; these are docs, tests, and tooling.
DT-1 and DT-2 are the only two things between a clean checkout and a fully
green test run.

<a id="dt-2"></a>
#### DT-2 — Profile the A-Frame texture-normalization allocation

- **Source:** [§5 Documentation & Tooling](#5-documentation--tooling) ·
  **Status:** Proposed
- **Context:** `tests/three-runtime-consistency.php` used to die at PHP's
  default 128 MB. It now sets its own 512 MB limit and passes anywhere, so
  nothing is broken — but the underlying single ~26 MB `DOMDocument`
  allocation inside `piece_aframe_normalize_texture_assets()`
  ([piece-render.php](public/app/helpers/piece-render.php), around line 2105)
  was never investigated.
- **Goal:** Establish whether that allocation is proportionate to the fixture,
  or whether the `DOMDocument` handling is heavier than it needs to be for
  large A-Frame documents.
- **Must not change:** what the function emits. It is covered by the export
  guards in [§3.3.2](algorithms/ArtPieces.md#s3-3-2), and its exact-occurrence
  assertions are listed under
  [Deliberate behavior to preserve](#deliberate-behavior-to-preserve). If
  reducing the allocation would alter the output, **do not** — record the
  finding instead.
- **Verify:** `scripts/run-tests.sh` green, and
  `./scripts/build-algorithms-doc.sh` still builds.
- **Done when:** the allocation is either reduced with output unchanged, or
  recorded as proportionate. **"No change needed" is a valid outcome** — this
  item is a question, not a defect.
