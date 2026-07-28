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
| Report all preflight failures together | [§3.1](algorithms/ArtPieces.md#s3-1), [§3.2](algorithms/ArtPieces.md#s3-2), [§10](algorithms/SiteThemeGeneration.md#s10) | Proposed |
| Memoize parsed search queries | [§1.1](algorithms/SiteSearch.md#s1-1) | Proposed |
| Aggregate reaction counts in SQL | [§6.1](algorithms/CommentsReactions.md#s6-1) | Proposed |
| Rewrite only changed ordering rows in one transaction | [§7.2](algorithms/ContentManagement.md#s7-2) | Proposed |
| Move rate-limit cleanup to cron and return the upsert count | [§9.2](algorithms/SecurityInfrastructure.md#s9-2) | Proposed |
| Retry one truncated provider reply | [§11.4](algorithms/AiProviderClient.md#s11-4) | Proposed |
| Sample hand inference every second or third frame | [§12.5](algorithms/MovementSonification.md#s12-5) | Proposed |
| Batch bootstrap schema probes | [§14.4](algorithms/PlatformUtilities.md#s14-4) | Proposed |

### Tier 2 — timing, caching, or concurrency changes

Still behavior-preserving, but they change *when* work happens. Test harder.

| Improvement | Source | Status |
|---|---|---|
| Concurrently fetch due feeds and honor HTTP caching | [§2.2](algorithms/Blog.md#s2-2) | Proposed |
| Concurrent or queued syndication delivery | [§8](algorithms/Syndication.md#s8) | Proposed |
| Stream collection archives | [§5.1](algorithms/Collections.md#s5-1) | Proposed |
| Cache immutable export documents | [§3.3](algorithms/ArtPieces.md#s3-3) | Proposed |
| Size live-render budgets from frame time; add hysteresis before dynamic slots | [§4.5](algorithms/ImmersiveGallery.md#s4-5), [§4.7](algorithms/ImmersiveGallery.md#s4-7) | Proposed |
| Consider OffscreenCanvas and smoother hand landmarks | [§4](algorithms/ImmersiveGallery.md#s4), [§12.5](algorithms/MovementSonification.md#s12-5) | Proposed |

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
| Close the slug race with duplicate-key handling | Public URL write path | [§7.1](algorithms/ContentManagement.md#s7-1) | Blocked — needs the constraint lifted |
| Move media blobs to disk or object storage | Schema, deployment, and serving path | [§7.3](algorithms/ContentManagement.md#s7-3) | Blocked — needs the constraint lifted |
| Version encryption keys | Live-secret migration | [§9.1](algorithms/SecurityInfrastructure.md#s9-1) | Blocked — needs the constraint lifted |
| Add OAuth PKCE | Provider configuration | [§9.5](algorithms/SecurityInfrastructure.md#s9-5) | Blocked — needs the constraint lifted |
| Persist excerpts at save time | Schema | [§2.1](algorithms/Blog.md#s2-1) | Blocked — needs the constraint lifted |
| Paginate comment reads | Public API contract | [§6.1](algorithms/CommentsReactions.md#s6-1) | Blocked — needs the constraint lifted |
| Replace short-token search fallback with an n-gram or prefix index | Index storage and write amplification | [§1.2](algorithms/SiteSearch.md#s1-2) | Blocked — needs the constraint lifted |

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
| 1. Piece 122 physical-hand acceptance | Remediation shipped and automated suites pass; a physical hand has not been seen to steer piece 122 in regular and immersive views | REVIEW REQUIRED |
| 2. Mic-sequence steering failure | Sound → Mic → Camera → Steer reportedly fails; candidate fixes are in the tree but unaccepted, and no automated matrix has ever covered the mic dimension | REVIEW REQUIRED |
| 3. Incidental-hand drift while armed | Moving false positives (faces, resting hands near frame edges) still drift the camera; flagged 07-18 as "revisit if disruptive", never revisited | Open — residual |
| 4. Surfaces without physical acceptance | Downloaded exports, collection-room steering, and the device-tilt fallback have code-parity coverage only | Open — untested |
| 5. WASM cold-start latency perception | Pre-warm and an accessible status message shipped 07-19; whether it reads clearly during a 10–60s cold compile is unaccepted | Open — unaccepted |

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
| Surface un-applied migrations at runtime instead of failing silently | A deployment that had never applied the 2026-07-13 media-refs migration looked exactly like a generation bug, because the table-missing no-op dropped every picked media ref quietly | MEMORY.md 2026-07-17 CORRECTION | Proposed |
| Make hidden-tab invalidity explicit in the test tooling | Steering and hand-frame automation is only meaningful in a visible, foregrounded tab, since Chrome freezes `requestAnimationFrame` in hidden ones — currently a convention, not a check | MEMORY.md 2026-07-19 CORRECTION, [§12.9](algorithms/MovementSonification.md#s12-9) | Proposed |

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
| Fix the stale MediaPipe `wasmDir` test assertion | `php tests/art-piece-generation.php` reports 161 passed / 1 failed on a clean checkout. Commit `9884798` deliberately removed the trailing slash from the emitted `wasmDir`; the assertion in `tests/art-piece-generation.php` still expects the old form | Planned (→ [DT-1](#dt-1--restore-a-green-art-piece-generation-suite)) |
| Make `three-runtime-consistency.php` pass at PHP's default memory limit | It dies at 128 MB inside `piece_aframe_normalize_texture_assets()` and passes at 512 MB (148 passed / 0 failed), so it fails on any default setup | Planned (→ [DT-2](#dt-2--make-three-runtime-consistency-pass-at-the-default-memory-limit)) |
| Keep the doc set's explicit `<a id="sN-M">` anchors | Commit `65420dd` replaced them with heading slugs that did not match what GitHub generates, leaving 74 anchor targets unreachable in both the repository view and the built PDF. Anchors were restored 2026-07-28; the risk is that a future tidy-up removes them again. `scripts/build-algorithms-doc.sh` depends on them | Done (2026-07-28) |
| Generate the two pending pipeline diagrams | `diagrams/ai_provider_call_pipeline.png` and `diagrams/sonification_pipeline.png` are referenced but absent. Per MEMORY.md these are owner-generated from the diagram thread — an agent leaves the placeholder and does not generate them | Blocked — owner-generated |

---

## Planning

One entry per approved sub-goal that will not fit in a single session, grouped
by course of action. Add a new subsection on the same pattern when a course of
action needs one.

**Entry format:**

```
#### <id> — <sub-goal>
- Source: <link>   ·   Status: <status>
- Session scope: what one sitting covers
- Steps: 1… 2… 3…
- Must not change: <behavior>, checked by <how>
- Verification: <exact commands>
- Done when: <condition>
```

### Algorithmic Planning

*No entries yet.* Populated when the owner approves an item from
[§1 Algorithms](#1-algorithms) that is too large for one session. Every entry
inherits the standing refactor-only constraint and must state which behaviors
it preserves and how it proves that.

### Improvements Planning

*No entries yet.* An item from [§2 Improvements](#2-improvements) only reaches
this subsection after the owner has lifted the standing constraint for it. Each
entry must additionally record which boundary is being crossed and the sign-off
that permitted it.

### Decisions Planning

*No entries yet.* For [§3 Decisions](#3-decisions) items needing more than a
single verification pass — for example, building the automated
{sound × mic × camera × steer} matrix that OPEN ITEM 2 requires.

### Documentation & Tooling Planning

Both entries below are small enough for one session each. They are written out
in full because they are the only two things standing between a clean checkout
and a fully green test run.

<a id="dt-1--restore-a-green-art-piece-generation-suite"></a>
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

<a id="dt-2--make-three-runtime-consistency-pass-at-the-default-memory-limit"></a>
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
