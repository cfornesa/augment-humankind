# BACKLOG.md

This is the project's actionable roadmap. Items are grouped by area and by
risk, not by importance. Before starting an item, read its linked analysis,
the standing constraints, and the relevant decisions.

## Algorithms

The algorithm catalog explains how the system works; this section tracks
possible changes to that behavior. A performance improvement that changes
behavior without explicit acceptance is a regression.

### Before starting

- Read [CONSTRAINTS.md](CONSTRAINTS.md), [AGENTS.md](AGENTS.md),
  [DECISIONS.md](DECISIONS.md), and the linked algorithm entry's Analysis.
- Measure before and after. Change one thing at a time and keep it reversible.
- Obtain explicit sign-off before changing URLs, schemas, OAuth configuration,
  public APIs, or vendor dependencies.

### Deliberate behavior to preserve

- Feed-imported HTML is intentionally unsanitised; revisit only if the
  standing constraint changes.
- OAuth uses two shared callback addresses; do not split callbacks by surface.
- Home and About remain protected pages, and auth changes must cover the
  shared helpers and both login/logout directions.
- Search retains its short-token `LIKE` recall branch; collection exports keep
  their per-asset placeholder fallback; rate limiting remains fail-open.
- Export guards retain exact-occurrence assertions, and the hand/media
  permission sequence retains its current `getUserMedia` ordering.

### Tier 1 — safe and local

| Improvement | Rationale |
|---|---|
| Report all preflight failures together | [§3.1](algorithms/ArtPieces.md#s3-1), [§3.2](algorithms/ArtPieces.md#s3-2), [§10](algorithms/SiteThemeGeneration.md#s10) |
| Memoize parsed search queries | [§1.1](algorithms/SiteSearch.md#s1-1) |
| Aggregate reaction counts in SQL | [§6.1](algorithms/CommentsReactions.md#s6-1) |
| Rewrite only changed ordering rows in one transaction | [§7.2](algorithms/ContentManagement.md#s7-2) |
| Move rate-limit cleanup to cron and return the upsert count | [§9.2](algorithms/SecurityInfrastructure.md#s9-2) |
| Retry one truncated provider reply | [§11.4](algorithms/AiProviderClient.md#s11-4) |
| Sample hand inference every second or third frame | [§12.5](algorithms/MovementSonification.md#s12-5) |
| Batch bootstrap schema probes | [§14.4](algorithms/PlatformUtilities.md#s14-4) |

### Tier 2 — timing, caching, or concurrency changes

| Improvement | Rationale |
|---|---|
| Concurrently fetch due feeds and honor HTTP caching | [§2.2](algorithms/Blog.md#s2-2) |
| Concurrent or queued syndication delivery | [§8](algorithms/Syndication.md#s8) |
| Stream collection archives | [§5.1](algorithms/Collections.md#s5-1) |
| Cache immutable export documents | [§3.3](algorithms/ArtPieces.md#s3-3) |
| Size live-render budgets from frame time; add hysteresis before dynamic slots | [§4.5](algorithms/ImmersiveGallery.md#s4-5), [§4.7](algorithms/ImmersiveGallery.md#s4-7) |
| Consider OffscreenCanvas and smoother hand landmarks | [§4](algorithms/ImmersiveGallery.md#s4), [§12.5](algorithms/MovementSonification.md#s12-5) |

### Tier 3 — explicit sign-off required

| Improvement | Boundary | Rationale |
|---|---|---|
| Close the slug race with duplicate-key handling | Public URL write path | [§7.1](algorithms/ContentManagement.md#s7-1) |
| Move media blobs to disk or object storage | Schema, deployment, and serving path | [§7.3](algorithms/ContentManagement.md#s7-3) |
| Version encryption keys | Live-secret migration | [§9.1](algorithms/SecurityInfrastructure.md#s9-1) |
| Add OAuth PKCE | Provider configuration | [§9.5](algorithms/SecurityInfrastructure.md#s9-5) |
| Persist excerpts or paginate comments | Schema or public API | [§2.1](algorithms/Blog.md#s2-1), [§6.1](algorithms/CommentsReactions.md#s6-1) |
| Replace short-token search fallback | Index storage and write amplification | [§1.2](algorithms/SiteSearch.md#s1-2) |

### Completion evidence

For an algorithms item, record the entry number, before/after measurement,
unchanged behavior checked, risk tier, and any sign-off in `DECISIONS.md`.
Run the relevant automated checks, verify the affected surface visibly when
needed, and update the catalog if behavior, complexity, invariants, or failure
modes changed.
