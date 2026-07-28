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

**Status vocabulary.** Every item carries one:

- `Proposed` — recorded, not yet approved. The default.
- `Approved (date)` — the owner said yes. Record it the moment they do.
- `Planned (→ id)` — approved, and split into a [Planning](#planning) entry.
- `Done (→ date)` — shipped; the DECISIONS.md entry that closed it.
- `Blocked (reason)` — cannot proceed. Says what would unblock it.

**When this file is updated.**

- The moment the owner approves a recommendation.
- The moment one ships.
- At session close, per [AGENTS.md](AGENTS.md) → Session Close: mark what
  landed, strike what is no longer valid, and add everything discovered this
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
| Report all preflight failures together | [§3.1](algorithms/ArtPieces.md#s3-1), [§3.2](algorithms/ArtPieces.md#s3-2), [§10](algorithms/SiteThemeGeneration.md#s10) | Planned (→ [A-3](#a-3)) |
| Memoize parsed search queries | [§1.1](algorithms/SiteSearch.md#s1-1) | Planned (→ [A-1](#a-1)) |
| Aggregate reaction counts in SQL | [§6.1](algorithms/CommentsReactions.md#s6-1) | Planned (→ [A-2](#a-2)) |
| Rewrite only changed ordering rows in one transaction | [§7.2](algorithms/ContentManagement.md#s7-2) | Planned (→ [A-2](#a-2)) |
| Move rate-limit cleanup to cron and return the upsert count | [§9.2](algorithms/SecurityInfrastructure.md#s9-2) | Planned (→ [A-1](#a-1)) |
| Retry one truncated provider reply | [§11.4](algorithms/AiProviderClient.md#s11-4) | Planned (→ [A-4](#a-4)) |
| Sample hand inference every second or third frame | [§12.5](algorithms/MovementSonification.md#s12-5) | Planned (→ [A-5](#a-5)) |
| Batch bootstrap schema probes | [§14.4](algorithms/PlatformUtilities.md#s14-4) | Planned (→ [A-1](#a-1)) |

### Tier 2 — timing, caching, or concurrency changes

Still behavior-preserving, but they change *when* work happens. Test harder.

| Improvement | Source | Status |
|---|---|---|
| Concurrently fetch due feeds and honor HTTP caching | [§2.2](algorithms/Blog.md#s2-2) | Planned (→ [A-6](#a-6)) |
| Concurrent or queued syndication delivery | [§8](algorithms/Syndication.md#s8) | Planned (→ [A-7](#a-7)) |
| Stream collection archives | [§5.1](algorithms/Collections.md#s5-1) | Planned (→ [A-8](#a-8)) |
| Cache immutable export documents | [§3.3](algorithms/ArtPieces.md#s3-3) | Planned (→ [A-9](#a-9)) |
| Size live-render budgets from frame time; add hysteresis before dynamic slots | [§4.5](algorithms/ImmersiveGallery.md#s4-5), [§4.7](algorithms/ImmersiveGallery.md#s4-7) | Planned (→ [A-10](#a-10)) |
| Consider OffscreenCanvas and smoother hand landmarks | [§4](algorithms/ImmersiveGallery.md#s4), [§12.5](algorithms/MovementSonification.md#s12-5) | Planned (→ [A-11](#a-11)) |

### Not yet triaged

The 14 section files carry **52** "Potential improvements" bullets in their
Analysis subsections. The 14 items above are the triaged subset. The rest stay
in their entries until someone promotes them here — read the Analysis
subsection of the relevant entry before proposing one.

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

Each is kept — not deleted — so the analysis behind it is not lost. To act on
one, the owner must lift the standing constraint **for that specific item**.

| Improvement | Boundary it crosses | Source | Status |
|---|---|---|---|
| Close the slug race with duplicate-key handling | Public URL write path | [§7.1](algorithms/ContentManagement.md#s7-1) | Blocked (→ [I-1](#i-1)) |
| Move media blobs to disk or object storage | Schema, deployment, and serving path | [§7.3](algorithms/ContentManagement.md#s7-3) | Blocked (→ [I-2](#i-2)) |
| Version encryption keys | Live-secret migration | [§9.1](algorithms/SecurityInfrastructure.md#s9-1) | Blocked (→ [I-3](#i-3)) |
| Add OAuth PKCE | Provider configuration | [§9.5](algorithms/SecurityInfrastructure.md#s9-5) | Blocked (→ [I-4](#i-4)) |
| Persist excerpts at save time | Schema | [§2.1](algorithms/Blog.md#s2-1) | Blocked (→ [I-5](#i-5)) |
| Paginate comment reads | Public API contract | [§6.1](algorithms/CommentsReactions.md#s6-1) | Blocked (→ [I-6](#i-6)) |
| Replace short-token search fallback with an n-gram or prefix index | Index storage and write amplification | [§1.2](algorithms/SiteSearch.md#s1-2) | Blocked (→ [I-7](#i-7)) |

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
| 2. Mic-sequence steering failure | Sound → Mic → Camera → Steer reportedly fails; candidate fixes are in the tree but unaccepted, and no automated matrix has ever covered the mic dimension | REVIEW REQUIRED (→ [D-1](#d-1), [D-2](#d-2)) |
| 3. Incidental-hand drift while armed | Moving false positives (faces, resting hands near frame edges) still drift the camera; flagged 07-18 as "revisit if disruptive", never revisited | Open — residual (→ [D-1](#d-1), then [D-4](#d-4)) |
| 4. Surfaces without physical acceptance | Downloaded exports, collection-room steering, and the device-tilt fallback have code-parity coverage only | Open — untested (→ [D-3](#d-3)) |
| 5. WASM cold-start latency perception | Pre-warm and an accessible status message shipped 07-19; whether it reads clearly during a 10–60s cold compile is unaccepted | Open — unaccepted (→ [D-1](#d-1)) |

**Closing these is one scripted physical pass**, written out at the end of
DECISIONS.md → OPEN ITEMS. It closes items 1, 2 and 5 and spot-checks 3;
item 4 needs one downloaded export plus one collection room walk.

---

## 4. Memory

Follow-up work implied by lessons in [MEMORY.md](MEMORY.md).

There are currently **no `PENDING CONFIRMATION` entries** in MEMORY.md. The
items below are derived from recorded lessons rather than flagged in the file
itself.

| Improvement | Why | Source | Status |
|---|---|---|---|
| Surface un-applied migrations at runtime instead of failing silently | A deployment that had never applied the 2026-07-13 media-refs migration looked exactly like a generation bug, because the table-missing no-op dropped every picked media ref quietly | MEMORY.md 2026-07-17 CORRECTION | Planned (→ [DT-3](#dt-3)) |
| Make hidden-tab invalidity explicit in the test tooling | Steering and hand-frame automation is only meaningful in a visible, foregrounded tab, since Chrome freezes `requestAnimationFrame` in hidden ones — currently a convention, not a check | MEMORY.md 2026-07-19 CORRECTION, [§12.9](algorithms/MovementSonification.md#s12-9) | Planned (→ [DT-4](#dt-4)) |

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
| Fix the stale MediaPipe `wasmDir` test assertion | `php tests/art-piece-generation.php` reports 161 passed / 1 failed on a clean checkout. Commit `9884798` deliberately removed the trailing slash from the emitted `wasmDir`; the assertion in `tests/art-piece-generation.php` still expects the old form | Planned (→ [DT-1](#dt-1)) |
| Make `three-runtime-consistency.php` pass at PHP's default memory limit | It dies at 128 MB inside `piece_aframe_normalize_texture_assets()` and passes at 512 MB (148 passed / 0 failed), so it fails on any default setup | Planned (→ [DT-2](#dt-2)) |
| Keep the doc set's explicit `<a id="sN-M">` anchors | Commit `65420dd` replaced them with heading slugs that did not match what GitHub generates, leaving 74 anchor targets unreachable in both the repository view and the built PDF. Anchors were restored 2026-07-28; the risk is that a future tidy-up removes them again. `scripts/build-algorithms-doc.sh` depends on them | Done (2026-07-28) |
| Generate the two pending pipeline diagrams | `diagrams/ai_provider_call_pipeline.png` and `diagrams/sonification_pipeline.png` are referenced but absent. Per MEMORY.md these are owner-generated from the diagram thread — an agent leaves the placeholder and does not generate them | Blocked — owner-generated |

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

<a id="a-1"></a>
#### A-1 — Stop repeating work within a request

- **Covers:** [§1.1](algorithms/SiteSearch.md#s1-1) memoize parsed queries ·
  [§9.2](algorithms/SecurityInfrastructure.md#s9-2) return the count from the
  upsert and move cleanup to cron ·
  [§14.4](algorithms/PlatformUtilities.md#s14-4) batch bootstrap schema probes
  · **Status:** Proposed
- **Goal:** Stop asking the same question twice inside a single request.
- **Steps:**
  1. Memoize `search_parse_query()` on the raw string, per request.
  2. Have `rate_limit_consume()` read its count back from the upsert itself
     rather than issuing a second `SELECT`.
  3. Move the rate limiter's opportunistic bucket cleanup to a cron entry, so
     it stops riding on a visitor request.
  4. Batch the per-column schema probes into one `ah_existing_columns()` call
     at bootstrap for features that check several columns.
- **Preserves:** identical search results for identical queries; the rate
  limiter's fail-open behaviour and its allow/deny verdicts; every schema probe
  answering exactly as before, including `false` for an absent table.
- **Verify:** `php tests/search.php` · `php tests/feature-flags.php` ·
  `php tests/art-piece-generation.php` — all green. Confirm the cleanup cron is
  registered and that removing it does not change verdicts, only bucket growth.
- **Done when:** the same request issues strictly fewer queries with no verdict
  or result changed.

<a id="a-2"></a>
#### A-2 — Push row shaping into SQL

- **Covers:** [§6.1](algorithms/CommentsReactions.md#s6-1) aggregate reaction
  counts in SQL · [§7.2](algorithms/ContentManagement.md#s7-2) rewrite only
  changed ordering rows, in one transaction · **Status:** Proposed
- **Goal:** Let the database do the counting and the ordering rewrite, instead
  of shaping rows in PHP and issuing a write per row.
- **Steps:**
  1. Replace the PHP-side reaction shaping with a `GROUP BY` aggregate.
  2. In `reorder_shift_position()`, compute the affected slice and update only
     the rows whose `sort_order` actually changes.
  3. Wrap that rewrite in a transaction, closing the partial-rewrite window
     described in the entry's Analysis.
- **Preserves:** identical reaction counts and identical comment payload shape;
  the ordering invariant that positions end as a contiguous `0..n−1` run, and
  the self-repair of drifted ordering — a same-position move must still
  renumber.
- **Verify:** `php tests/art-piece-ordering.php` green. Move an item to the
  first, middle, and last position, and to the position it already holds, and
  confirm the run stays contiguous each time.
- **Done when:** fewer writes per move, identical resulting order, and the
  transaction removes the partial-rewrite window.

<a id="a-3"></a>
#### A-3 — Report every AI preflight failure at once

- **Covers:** [§3.1](algorithms/ArtPieces.md#s3-1) ·
  [§3.2](algorithms/ArtPieces.md#s3-2) ·
  [§10](algorithms/SiteThemeGeneration.md#s10) · **Status:** Proposed
- **Goal:** Give the model every problem in one repair prompt instead of the
  first one only, so retries converge in fewer attempts.
- **Steps:**
  1. Collect all preflight failures rather than returning on the first.
  2. Do the same for the refinement matcher: report every unmatched or
     ambiguous edit together.
  3. Apply the same change to the site-theme preflight.
  4. Compose the repair prompt from the collected set.
- **Preserves:** the accept/reject verdict itself — code that passes today must
  still pass, and code that fails must still fail; the attempt cap; the
  all-or-nothing edit rule; and the rule that a failed run stores nothing.
- **Verify:** `php tests/art-piece-generation.php` green, including the
  repair-prompt assertions. Confirm a deliberately multi-fault input reports
  every fault, and that a single-fault input reads no worse than before.
- **Done when:** one repair prompt carries every failure, with no verdict
  changed.

<a id="a-4"></a>
#### A-4 — Retry a truncated provider reply once

- **Covers:** [§11.4](algorithms/AiProviderClient.md#s11-4) ·
  **Status:** Proposed
- **Goal:** When a reply was cut off by the output limit rather than being
  wrong, ask once more instead of treating it as a failed attempt.
- **Steps:**
  1. At the point `truncated` is already computed, re-issue the request once.
  2. Bound it strictly: one retry, and only for truncation — never for a
     transport error or a wrong-shape reply.
  3. Make sure the retry is visible to the caller's own attempt accounting, so
     it cannot multiply against the callers' repair loops.
- **Preserves:** this layer's rule that it never retries anything else — the
  callers own retry policy; the structured `{ok, text, error, finishReason}`
  return shape; and the vendor-vocabulary mapping.
- **Verify:** `php tests/ai-provider-client.php` green. Confirm a simulated
  truncated reply retries exactly once, and a transport error retries zero
  times.
- **Done when:** truncation costs one extra call at most, and nothing else
  retries.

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
  `php -d memory_limit=512M tests/three-runtime-consistency.php` green. Then a
  physical pass in a **visible** tab: rAF is frozen in a hidden tab, so any
  evidence gathered there is meaningless.
- **Done when:** measurably fewer inferences per second with no perceptible
  change to the theremin or to steering.

<a id="a-6"></a>
#### A-6 — Fetch due feeds concurrently, and honour HTTP caching

- **Covers:** [§2.2](algorithms/Blog.md#s2-2) · **Status:** Proposed
- **Goal:** Stop paying the sum of every feed's response time, and skip parsing
  feeds that have not changed. The single biggest wall-time win available.
- **Steps:**
  1. Fetch the due sources concurrently. The per-source isolation already in
     the scheduler is what makes this safe.
  2. Store an ETag and Last-Modified per source.
  3. Send the validators, and on a "not modified" response skip parsing and
     recording entirely.
- **Preserves:** per-source failure isolation — one broken feed must still
  never stop the others; the GUID de-duplication, so re-runs still add nothing;
  an empty feed still recording success, not an error; and unreadable dates
  still becoming null rather than being invented.
- **Verify:** `php tests/feature-flags.php` green. Import a set of feeds twice
  and confirm the second run records no new items; confirm one deliberately
  broken source still lets the rest through.
- **Done when:** total time approaches the slowest feed rather than the sum,
  and unchanged feeds cost one request each.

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

<a id="a-9"></a>
#### A-9 — Cache immutable export documents

- **Covers:** [§3.3](algorithms/ArtPieces.md#s3-3) · **Status:** Proposed
- **Goal:** Assemble each (artwork, version) export once. They are immutable
  once the version exists, so invalidation is trivial.
- **Steps:**
  1. Key the cache on artwork id plus version id.
  2. Include the downloader's narrowed voice selection in the key — the same
     version yields different bundles for different selections
     ([§3.3.4](algorithms/ArtPieces.md#s3-3-4)).
  3. Leave every transformation and guard in place on a cache miss.
- **Preserves:** the module-syntax guard, the exact-occurrence assertions, and
  the manifest validation — all must still run when the document is built; and
  cached output must be byte-identical to freshly built output.
- **Verify:** `php tests/art-piece-generation.php` and
  `php -d memory_limit=512M tests/three-runtime-consistency.php` green. Build a
  bundle twice and diff; change the voice selection and confirm a different
  bundle.
- **Done when:** repeat exports skip assembly and produce identical bytes.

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
  over cleanly. `php -d memory_limit=512M tests/three-runtime-consistency.php`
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
- **Verify:** `php -d memory_limit=512M tests/three-runtime-consistency.php`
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

<a id="d-2"></a>
#### D-2 — Build the mic-dimension automated matrix

- **Covers:** the automated half of OPEN ITEM 2 · **Status:** Proposed
- **Goal:** Cover the dimension no matrix has ever covered. The 07-18 matrix
  tested camera × steering only, and the reported failure involves the
  microphone.
- **Steps:** build a {sound × mic × camera × steer} matrix over pieces 122,
  109 and 107, regular and immersive; assert the video track stays live and
  unmuted, and that hand frames keep flowing across the mic toggle.
- **Preserves:** nothing — this is new test coverage.
- **Verify:** the matrix runs green with a real microphone and webcam, in a
  **visible** tab.
- **Done when:** the matrix exists, runs green, and its result is recorded
  against OPEN ITEM 2.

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
  and visibility gating above the current 0.75 score threshold, then re-run
  [D-2](#d-2)'s matrix.
- **Preserves:** responsiveness to a genuine hand. Gating too hard trades one
  complaint for a worse one, so the matrix must stay green.
- **Verify:** D-2's matrix green, plus a physical pass confirming both that
  drift is gone and that real steering still feels immediate.
- **Done when:** drift is acceptable to the owner, or the item is closed as
  non-disruptive with no change made.

### Documentation & Tooling Planning

No refactor-only boundary applies here; these are docs, tests, and tooling.
DT-1 and DT-2 are the only two things between a clean checkout and a fully
green test run.

<a id="dt-1"></a>
#### DT-1 — Restore a green art-piece-generation suite

- **Source:** [§5 Documentation & Tooling](#5-documentation--tooling) · **Status:** Planned
- **Problem:** `php tests/art-piece-generation.php` reports **161 passed, 1
  failed** on a clean checkout. The failing assertion is *"hand-tracking bundle
  export includes MediaPipe, fallback loading, and troubleshooting banner"*,
  which expects the export to contain
  `https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.8/wasm/` — with a
  trailing slash.
- **Cause:** commit `9884798` ("ensure MediaPipe wasmDir values do not end with
  a trailing slash to prevent CDN errors") deliberately changed the emitted
  value. The test was not updated with it. This is a stale expectation, **not**
  a code defect — confirmed by running the suite at `9884798`'s parent, where
  it fails identically.
- **Session scope:** one sitting; a single test file.
- **Steps:**
  1. Read commit `9884798` and confirm the intended emitted form.
  2. Confirm the current value in
     [piece-render.php](public/app/helpers/piece-render.php) and
     [sonic-controller.js](public/assets/js/sonic-controller.js) — the trailing
     slash must be absent in both, since the CDN rejects the doubled slash.
  3. Update the assertion in `tests/art-piece-generation.php` to expect the
     no-trailing-slash form.
  4. Check no sibling assertion in that file still encodes the old form.
- **Must not change:** the emitted `wasmDir` value itself. The code is correct;
  only the expectation is wrong. If the fix seems to require changing
  `piece-render.php`, stop — that means the diagnosis is wrong.
- **Verification:** `php tests/art-piece-generation.php` → **162 passed, 0
  failed**. Then `php -d memory_limit=512M tests/three-runtime-consistency.php`
  to confirm the export path is still intact.
- **Done when:** the suite is green on a clean checkout with no other
  behavior changed.

<a id="dt-2"></a>
#### DT-2 — Make three-runtime-consistency pass at the default memory limit

- **Source:** [§5 Documentation & Tooling](#5-documentation--tooling) · **Status:** Planned
- **Problem:** `php tests/three-runtime-consistency.php` dies with *Allowed
  memory size of 134217728 bytes exhausted (tried to allocate 26000328 bytes)*
  in [piece-render.php](public/app/helpers/piece-render.php) around line 2105,
  reached from the "A-Frame asset-texture normalization" test. It passes at a
  raised limit: `php -d memory_limit=512M …` gives **148 passed, 0 failed**. So
  the suite fails on any machine using PHP's default 128 MB.
- **Session scope:** one sitting. Step 1 alone makes the suite pass; step 2 is
  the optional investigation and may end in "no change needed".
- **Steps:**
  1. Make the suite self-sufficient — set the limit it needs at the top of
     `tests/three-runtime-consistency.php` (an `ini_set('memory_limit', …)`),
     and state the requirement wherever the test commands are listed.
  2. Then look at whether the ~26 MB single allocation inside
     `piece_aframe_normalize_texture_assets()` is proportionate to the fixture
     being passed, or whether the `DOMDocument` handling is heavier than it
     needs to be for large A-Frame documents.
- **Must not change:** the behavior of
  `piece_aframe_normalize_texture_assets()`. It is covered by the export
  guards described in [§3.3.2](algorithms/ArtPieces.md#s3-3-2), and its
  exact-occurrence assertions are listed under
  [Deliberate behavior to preserve](#deliberate-behavior-to-preserve). Step 2
  is a memory-profile question only; if reducing the allocation would alter
  what the function emits, do not do it — record the finding instead.
- **Verification:** `php tests/three-runtime-consistency.php` (no `-d` flag)
  → **148 passed, 0 failed**. If step 2 touched anything, also
  `php tests/art-piece-generation.php` → 162 passed, and
  `./scripts/build-algorithms-doc.sh /tmp/check.md` still builds.
- **Done when:** the suite passes on a default PHP configuration, and step 2
  has either landed with behavior unchanged or been recorded as not worth
  doing.

<a id="dt-3"></a>
#### DT-3 — Make an un-applied migration visible

- **Covers:** [§4 Memory](#4-memory) — surfacing un-applied migrations ·
  **Status:** Proposed
- **Goal:** Stop a deployment that has not run its migrations from looking like
  a bug in something else. A deployment that had never applied the 2026-07-13
  media-refs migration silently dropped every picked media reference, and it
  read as a generation failure.
- **Steps:**
  1. Make `php scripts/setup-database.php --dry-run` state plainly which steps
     are outstanding, and make that the documented first check when a
     database-backed feature misbehaves.
  2. Surface the same summary somewhere an admin will see it, as a diagnostic
     only.
  3. Note the check in SETUP.md next to the alignment command.
- **Preserves:** the runtime fail-open behaviour itself. A feature whose table
  is missing must still degrade quietly rather than crash — that is the
  documented design in [§9.6](algorithms/SecurityInfrastructure.md#s9-6) and
  [§14.4](algorithms/PlatformUtilities.md#s14-4). This plan adds visibility,
  not enforcement. Making the runtime *fail* on an un-applied migration would
  be a behaviour change and belongs in
  [§2 Improvements](#2-improvements) instead.
- **Verify:** on a deployment with a step deliberately skipped, the dry run
  names it and the feature still degrades quietly rather than erroring.
- **Done when:** the outstanding-step list is one documented command away, with
  no runtime behaviour changed.

<a id="dt-4"></a>
#### DT-4 — Make hidden-tab test results impossible to trust by accident

- **Covers:** [§4 Memory](#4-memory) — hidden-tab invalidity ·
  **Status:** Proposed
- **Goal:** Turn a convention into a check. Browsers freeze
  `requestAnimationFrame` in a hidden tab, so the landmark loop stops — meaning
  hidden-tab passes *and* failures are both meaningless
  ([§12.9](algorithms/MovementSonification.md#s12-9)). Today only a written
  note prevents someone trusting such a run.
- **Steps:**
  1. Have any steering or hand-frame automation assert document visibility
     before it starts, and refuse to report a result otherwise.
  2. Make the refusal message say why, so it does not read as a failure.
  3. State the requirement wherever those test commands are listed.
- **Preserves:** the tests' own assertions — this adds a precondition, it does
  not change what is being tested.
- **Verify:** run the automation in a hidden tab and confirm it refuses rather
  than reporting; run it visible and confirm it behaves exactly as before.
- **Done when:** a hidden-tab run cannot produce a result that looks valid.
