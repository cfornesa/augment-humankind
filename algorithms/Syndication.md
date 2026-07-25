[← ALGORITHMS.md](../ALGORITHMS.md) › **§8 Syndication**

*One section of the [ALGORITHMS.md](../ALGORITHMS.md) doc set. That file holds the
conventions used here, the [data structure vocabulary](../ALGORITHMS.md#data-structures),
the [library inventory](../ALGORITHMS.md#libraries), and the
[improvement plan](../ALGORITHMS.md#algorithm-performance-improvement-plan).*

---

<a id="s8"></a>

## 8. Syndication (outbound to social/blog platforms) — [lib/syndication](../public/app/lib/syndication)

<a id="s8-1"></a>

### 8.1 Platform-specific post composition — `buildSocialPostText()` ([ContentHelpers.php](../public/app/lib/syndication/ContentHelpers.php))

- **Role:** Core — backs the composition step of the Content Syndication
  pipeline.
- **Type:** Constrained assembly — greedy truncation within a budget.
- **Language:** PHP
- **What it does:** Writes the actual text of a social post, fitting the
  title, summary, hashtags, and link into whatever character limit that
  platform allows.
- **Logic:**
  - Assemble the title, excerpt, hashtags, and canonical URL.
  - Measure against that platform's character limit.
  - Cut the flexible part — the excerpt — first, so the parts that must
    survive do: the link and the attribution.
  - Afterwards, `ensureCanonicalUrl()` checks the link is still there, and
    appends it if truncation removed it.
- **Characteristics:**
  - Priority order is what guarantees the link survives: the piece most
    likely to be cut is the piece that matters least.
  - The final check makes that guarantee hold even if truncation went wrong.
- **Data Structures:**
  - Data Structure: **List**
  - Language: PHP
  - Type: Composite
  - *(the post's parts, in priority order)*
- **Libraries:**
  - **None — vanilla PHP**: string measurement and truncation.
- **Complexity:**
  - Time — Total: O(n) for n = combined input text length — one pass that
    assembles, measures, and truncates each part in priority order.
    Simplified: **O(n)**.
  - Space — Total: O(L) for the output, where L is that platform's character
    limit — a small constant. Simplified: **O(1)**.

<a id="s8-2"></a>

### 8.2 Adapter dispatch — `AdapterFactory` + per-platform adapters

- **Role:** Core — backs the delivery step of the Content Syndication
  pipeline.
- **Type:** Strategy selection, by table lookup.
- **Language:** PHP
- **What it does:** Picks the right piece of code to talk to each social
  platform, and hands every one of them the same post to publish.
- **Logic:**
  - Map the connection's provider name to its adapter class.
  - Give each adapter the same shared `SyndicationPayload`.
  - Let the adapter turn that into whichever API calls its platform wants.
- **Characteristics:**
  - The shared payload is the contract: because every adapter receives the
    same input, their behaviour can be compared and reasoned about.
  - This is a single lookup from a name to a class — not a network of
    connections (see [Data Structures § Graph](../ALGORITHMS.md#graph)).
- **Data Structures:**
  - Data Structure: **Hash Table**
  - Language: PHP
  - Type: Composite
  - *(the provider-name to adapter-class table)*
- **Libraries:**
  - **`guzzlehttp/guzzle`**: every adapter's HTTP calls to its platform.
- **Complexity:**
  - Time — Total: O(1) for the lookup, plus O(p) for the adapter's own
    transformation of the payload, where p = payload size, which is roughly
    constant per post. Simplified: **O(1)** to dispatch, **O(p)** per
    adapter call.
  - Space — Total: O(p) for the platform-specific request body.
    Simplified: **O(p)**.

### Recipe Overview — Content Syndication pipeline

This recipe empowers an admin to reach audiences on outside platforms
automatically whenever a post is published. It exists to broaden a single
post's reach without extra manual effort: it tailors the wording to each
platform's length rules, always keeps the link back to the original, posts to
every connected account independently, and records each result so one failed
platform never blocks the rest.

### Recipe Pseudocode — Content Syndication pipeline

```
RECIPE Syndication.Publish
INPUT   the published post (title, HTML content, category slugs, featured
        image), its canonical URL, and the connected accounts (each with an
        encrypted OAuth token)
OUTPUT  posts on each platform, always carrying the link back here, plus a
        delivery record per connection in the admin

STEP 1 — PAYLOAD-BUILD          // one shared payload for every platform
  Uses:   the post and its canonical URL (from INPUT)
  payload ← normalize(post) into the shared SyndicationPayload
  payload.hashtags ← the category slugs, with hyphens removed
  payload.footer   ← buildSourceFooter()     // both HTML and plain text
  NEXT: STEP 2 (passing payload)

STEP 2 — FOOTER-DECISION        // do not claim someone else's post
  Uses:   post.source_feed_id (from INPUT)
  IF post.source_feed_id is empty THEN
     keep payload.footer        // written here, so credit this site
  ELSE
     drop payload.footer        // imported from a feed — do not claim to be
                                // the original source
  END IF
  NEXT: STEP 3 (passing payload)

STEP 3 — PER-CONNECTION DELIVERY
  Uses:   payload (from STEP 2), the connected accounts (from INPUT)
  FOR EACH connection IN accounts DO
     // independent of each other. Logically these could run at the same
     // time; today they run one after another. Either way, one failure
     // never affects another connection.

     // ---- 3a COMPOSE (§8.1) ----
     limit ← that platform's character limit
             (bluesky 300 | instagram 2200 | linkedin 3000 |
              facebook ~63k | anything unknown → 300)
     text  ← spend that budget IN PRIORITY ORDER:
             reserve the URL and hashtags first, then fit the excerpt into
             whatever is left

     // ---- 3b URL-GUARANTEE (ensureCanonicalUrl) ----
     IF the canonical URL is already in text THEN
        keep text
     ELSE IF text + URL still fits the limit THEN
        text ← text + URL       // shortening the body again if needed
     ELSE
        text ← truncate(URL)    // the only imperfect case, and it needs
                                // pathological input to reach
     END IF

     // ---- 3c DISPATCH (§8.2) ----
     adapter ← the adapter class for this provider
     token   ← decrypt(connection.token)      // RECIPE Security.Secrets
     IF the platform is bluesky THEN
        text.card ← a link card {source: URL, title (falling back to the
                    host), description}
     END IF
     result ← adapter.call_platform_api(text, token)
     // an expired token, a changed API, or a rate limit is contained here

     // ---- 3d RECORD ----
     write the result (success or failure) to the post's syndication state
  END FOR
  RETURN the delivery summary
```

### Recipe Instructions — Content Syndication pipeline

1. When a post is published, the system prepares a shared package of it,
   turning its categories into hashtags and preparing a source-credit footer.
2. If the post was imported from another site's feed, the footer is removed so
   this site does not claim to be the original source.
3. For each connected platform account, the system: writes a version of the
   post that fits that platform's length limit (always keeping the link and
   hashtags), makes sure the original link is present, and then posts it using
   that platform's connection — unlocking the stored access token first.
4. Each platform is handled independently, so a failure on one (for example,
   an expired login) is recorded but never blocks the others.

### Recipe Diagram — Content Syndication pipeline

![Content Syndication Pipeline Diagram](../diagrams/content_syndication_pipeline.png)

### Analysis — Content Syndication pipeline

**Edge cases**
- If the composed text comes out empty, the post degrades to just the
  canonical URL.
- Budgets are measured in bytes with `strlen`, so multi-byte content is cut
  *more* cautiously than it needs to be — never over the limit, sometimes
  shorter than necessary.
- A canonical URL longer than the entire platform limit is itself truncated.
  That is the one case where the back-link can be imperfect, and it takes
  pathological input to reach.

**Failure points**
- *Fail-open, per connection* (it degrades and keeps going): any platform
  failure (an expired token, a changed API, a rate limit) is recorded against
  that one connection and never blocks the others. An expired token sends the
  admin back through `Security.OAuth`.
- *Vendor dependency:* a platform changing its API breaks only its own
  adapter. That containment is exactly what the adapter pattern buys.

**Efficiency**
- Composition costs O(n) per platform for n = combined text length.
  Deliveries could run at the same time but run one after another today, so
  wall time is the sum of every platform's API latency.

**Potential improvements**
- Execute STEP 3 legs concurrently (or queue them as background jobs with
  per-leg retry) — publish latency drops to the slowest platform instead of
  the sum; needs a job runner.
- Count budgets in `mb_strlen` (or platform-specific grapheme rules) to stop
  over-truncating multi-byte content; a small correctness win.
- Automatic token refresh in STEP 3c where the provider supports it, before
  surfacing a delivery failure.

---

[← §7 Content Management](ContentManagement.md) · [↑ ALGORITHMS.md](../ALGORITHMS.md) · [§9 Security & Infrastructure →](SecurityInfrastructure.md)
