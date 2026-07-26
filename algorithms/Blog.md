*One section of the [ALGORITHMS.md](../ALGORITHMS.md) catalog. That file holds
the conventions used here, the [data structure vocabulary](../ALGORITHMS.md#data-structures),
and the [library inventory](../ALGORITHMS.md#libraries).*

---

## 2. Blog

### 2.1 Excerpt generation — `seo_excerpt()` ([seo.php](../public/app/helpers/seo.php)), `buildPostExcerpt()` ([ContentHelpers.php](../public/app/lib/syndication/ContentHelpers.php))

- **Role:** Core — used by the Authored post pipeline recipe, and by
  syndication ([§8](Syndication.md#8-syndication-outbound-to-socialblog-platforms-libsyndication)) when composing a post's summary.
- **Taxonomy:** Brute-force.
- **Supplementary classification:** Text truncation (project-specific).
- **Language:** PHP
- **What it does:** Turns a post's HTML body into the short plain-text summary
  used for search-engine previews and social posts.
- **Logic:**
  - Strip the HTML tags out.
  - Collapse runs of whitespace into single spaces.
  - Cut the result at a character limit.
  - Add an ellipsis if anything was cut.
- **Characteristics:**
  - The same input always gives the same excerpt.
  - Always finishes, in one pass.
- **Data Structures:**
  - Data Structure: **Array**
  - Language: PHP
  - *(the string being transformed — a sequence of characters)*
- **Libraries:**
  - **None — vanilla PHP**: `strip_tags`, `preg_replace`, `mb_substr`.
- **Complexity:**
  - Time — Total: O(n) for n = input HTML length — one strip pass, one
    whitespace pass, and a constant-size cut and append.
    Simplified: **O(n)**.
  - Space — Total: O(n) for the stripped intermediate string; the excerpt
    itself is bounded, so O(1). Simplified: **O(n)**.

### 2.2 Feed ingestion (RSS/Atom import) — [feed-ingest.php](../public/app/helpers/feed-ingest.php)

- **Role:** Core — backs the Feed import pipeline recipe.
- **Taxonomy:** Searching.
- **Supplementary classification:** Scheduled ingestion and key de-duplication (project-specific).
- **Language:** PHP
- **What it does:** Checks each connected external feed on a schedule and
  imports any entries it has not seen before, so an admin does not copy posts
  across by hand.
- **Logic:**
  - `refresh_due_feeds()` walks the enabled sources, skips any not yet due
    according to its own interval, and ingests the rest. A failure is caught
    per source, so one broken feed cannot halt the others.
  - `parse_feed_xml()` works out whether the feed is RSS or Atom, then maps
    its fields into one common item shape.
  - `ingest_feed()` asks `feed_item_seen()` about each item's GUID — an
    indexed exact-match lookup, so effectively immediate — and records only
    the ones not seen before.
- **Characteristics:**
  - Always finishes: the work is bounded by source count times items per feed.
  - Running it again with the same feeds changes nothing, so a repeated or
    overlapping run is harmless.
- **Data Structures:**
  - Data Structure: **List**
  - Language: PHP
  - *(the parsed items, read through from start to end — see [Data Structures
    § Queue](../ALGORITHMS.md#queue) for why this is not a queue)*
- **Libraries:**
  - **None — vanilla PHP**: `simplexml_load_string` for parsing the feed.
  - **PDO** (built into PHP): the indexed GUID lookup and the insert.
- **Complexity:**
  - Time — Total: O(s + s·(x + i·(1 + w))) where s = number of sources,
    x = size of the feed XML parsed per due source, i = items per feed, the
    `1` is the indexed GUID lookup, and w = cost of writing an item that turns
    out to be new. Simplified: **O(s·i)** — the per-item lookups across due
    sources dominate; parsing is linear and usually smaller.
  - Space — Total: O(x) held while one feed is parsed, released before the
    next source, plus O(1) per item since nothing accumulates.
    Simplified: **O(x)**.

### 2.3 Category slug uniqueness — `unique_category_slug()` ([slugify.php](../public/app/helpers/slugify.php))

- **Role:** Helper — supports [§7.1](ContentManagement.md#71-slug-generation-with-collision-probing-slugify-uniqueslug-slugifyphp) "Slug generation with collision probing",
  which is the same function shared by every content type that has a slug.
- **Taxonomy:** Brute-force.
- **Supplementary classification:** Shared slug-uniqueness helper (project-specific).
- **Language:** PHP
- **What it does:** Gives a blog category a unique web address. This is the
  same algorithm as [§7.1](ContentManagement.md#71-slug-generation-with-collision-probing-slugify-uniqueslug-slugifyphp), applied to categories.
- **Logic:** See [§7.1](ContentManagement.md#71-slug-generation-with-collision-probing-slugify-uniqueslug-slugifyphp) — nothing here differs.
- **Data Structures:** See [§7.1](ContentManagement.md#71-slug-generation-with-collision-probing-slugify-uniqueslug-slugifyphp).
- **Libraries:** See [§7.1](ContentManagement.md#71-slug-generation-with-collision-probing-slugify-uniqueslug-slugifyphp).
- **Complexity:** Identical to [§7.1](ContentManagement.md#71-slug-generation-with-collision-probing-slugify-uniqueslug-slugifyphp), being the same function. See that entry
  for the Time and Space breakdown.

### Recipe Overview — Feed import pipeline

This recipe empowers an admin to connect outside sources — another blog's RSS
or Atom feed, for instance — and have their entries appear on this site
automatically. It exists to spare the admin from copying content over by hand:
it checks each connected feed on a schedule, pulls in only entries it hasn't
seen before, and keeps running smoothly even when one source is broken.

### Recipe Pseudocode — Feed import pipeline

```
RECIPE Blog.FeedImport            (run on a schedule, by cron)
INPUT   the enabled feed sources (feed_url, how often to check, last status)
OUTPUT  new rows in feed_import_items, and an updated status per source

STEP 1 — SCHEDULE               // decide which feeds are due right now
  Uses:   the enabled sources
  FOR EACH source IN enabled_sources DO   // each isolated: one failing
                                          // source cannot stop the others
     IF NOT is_due(source) THEN SKIP      // not yet time to check this one
     run STEP 2–4 for source
  END FOR
  RETURN how many feeds were ingested

STEP 2 — FETCH                  // download it; record the problem and move on
  Uses:   source.feed_url (from STEP 1)
  IF source.feed_url = '' THEN
     source.status ← 'error: No feed URL configured'
     SKIP                                 // on to the next source
  END IF
  xml ← http_get(source.feed_url)
  IF xml is null THEN
     source.status ← 'error: Failed to fetch feed'
     SKIP
  END IF
  NEXT: STEP 3 (passing xml)

STEP 3 — PARSE                  // read RSS or Atom into one common shape
  Uses:   xml (from STEP 2)
  items[] ← map( detect(RSS | Atom), xml ) → {guid, title, content, dates}
            // feed_datetime(): a date it cannot read becomes null,
            // and is never invented
  IF items[] is empty THEN
     source.status ← 'success'
     SKIP                                 // an empty feed is NOT an error
  ELSE
     NEXT: STEP 4 (passing items[])
  END IF

STEP 4 — DEDUP + RECORD         // skip anything already imported before
  Uses:   source.id, items[] (from STEP 3)
  FOR EACH item IN items[] DO
     IF feed_item_seen(source.id, item.guid) THEN
        SKIP                              // seen before — re-runs add nothing
     ELSE
        record_feed_item(item)            // saved, tagged with source_feed_id
     END IF
  END FOR
  source.status ← 'success'
  NEXT: STEP 1 (the next source)          // loops back
```

### Recipe Instructions — Feed import pipeline

1. On a schedule, the system reviews every external feed (for example, another
   blog's RSS) that has been connected.
2. For each feed, it checks whether enough time has passed since the last
   check. If not, it skips that feed for now.
3. It downloads the feed. If the address is blank or the download fails, it
   records an error for that one feed and moves on to the next.
4. It reads the downloaded content, works out its format, and pulls out each
   entry (title, content, date, and a unique identifier). Missing or
   unreadable dates are left blank rather than guessed.
5. An empty feed is treated as a successful check, not an error.
6. For each entry, it checks whether that entry's unique identifier has been
   seen before. Already-seen entries are ignored, so re-running never creates
   duplicates.
7. New entries are saved, each tagged with which feed it came from.
8. Throughout, one broken feed never stops the others from importing.

### Recipe Diagram — Feed import pipeline

![Feed Import Pipeline Diagram](../diagrams/feed_import_pipeline.png)

### Analysis — Feed import pipeline

**Edge cases**
- A feed that changes its GUIDs → items re-import as duplicates; GUID
  stability is an external dependency this pipeline cannot enforce.
- Zero-item feeds record `success`, not an error.
- Unparseable dates become `null`, never a fabricated timestamp.

**Failure points**
- *Fail-open* (it degrades and keeps going): any error thrown inside one
  source's STEP 2–4 is caught, and the loop moves on to the next source.
- *Fail-open* (it degrades and keeps going): if the `feed_import_items`
  table is missing, the existence probe reports false, and ingestion simply
  goes inactive rather than crashing.

**Efficiency**
- Scheduling costs O(s) for s sources, plus O(i) per feed for i items, each
  with an immediate indexed GUID lookup.
- The real cost is the network fetch, which currently runs one feed at a
  time — so total wall time is the sum of every feed's response time.

**Potential improvements**
- Fetch due feeds concurrently (multi-curl); the per-source isolation already
  in place makes this safe. The biggest wall-time win available.
- Honor HTTP caching (ETag / If-Modified-Since) to skip STEP 3–4 entirely on
  unchanged feeds; requires storing validators per source.
- Batch STEP 4 inserts into one multi-row INSERT per feed; marginal unless
  feeds are large.

### Recipe Overview — Authored post pipeline

This recipe empowers an author to publish a post once and have it reach every
channel automatically. It exists so that a single act of writing does the work
of many: after the post is saved, the same content is given a clean web
address, made searchable, summarized for search-engine previews, and offered to
the social-media syndication process — without the author repeating themselves.

### Recipe Pseudocode — Authored post pipeline

```
RECIPE Blog.AuthoredPost
INPUT   the post's content and category, from the admin editor
OUTPUT  a published post, read afterwards by search (§1), syndication (§8),
        and the search-engine preview

STEP 1 — SLUG                   // give it a clean web address
  Uses:   the post and category names (from INPUT)
  slug ← RECIPE ContentMgmt.Slug (§7)
  NEXT: STEP 2 (passing slug)

STEP 2 — STORE                  // one write; everything after reads it
  Uses:   post content, category, slug (from STEP 1)
  row ← save(post)
  NEXT: STEP 3 (passing row)

STEP 3 — FAN-OUT                // three readers of the same saved row
  Uses:   row (from STEP 2)
  AT THE SAME TIME              // none of these waits on the others
     BRANCH A (preview):   meta ← seo_excerpt(row.content)
     BRANCH B (search):    index row.content for RECIPE Search.Query
     BRANCH C (syndicate): row → RECIPE Syndication.Publish (§8)
  END
  RETURN                        // nothing to combine — each branch serves a
                                // different reader

NOTE   posts that came from a feed (Blog.FeedImport) carry source_feed_id,
       which Syndication.Publish reads at its STEP 2 so it does not credit
       this site as the original source.
```

### Recipe Instructions — Authored post pipeline

1. An author writes a post and assigns it a category in the admin editor.
2. The post's name is turned into a clean web address (see the Slug recipe).
3. The post is saved.
4. From there, the same saved post feeds three independent readers at once: a
   short summary is generated for search-engine previews, the content is added
   to the site's search index, and the content is handed to the syndication
   process for posting to social platforms.
5. Note: posts imported from an external feed are marked as such, which later
   tells the syndication process not to add an "original source on this site"
   footer.

### Recipe Diagram — Authored post pipeline

![Authored Post Diagram](../diagrams/authored_post_pipeline.png)

### Analysis — Authored post pipeline

**Edge cases**
- Feed-imported posts flow through the same downstream legs but carry
  `source_feed_id`, which changes syndication's footer decision ([§8](Syndication.md#8-syndication-outbound-to-socialblog-platforms-libsyndication)).

**Failure points**
- Inherits the slug race from ContentMgmt.Slug ([§7](ContentManagement.md#7-content-management-shared-by-blog-pieces-pages-exhibits-collections) Analysis); no failure
  modes of its own beyond ordinary save errors.

**Efficiency**
- Single-row writes; the downstream legs each read the same stored content
  without transforming it twice.

**Potential improvements**
- Pre-compute and store the excerpt at save time instead of per render —
  trades a column for repeated strip/truncate work; only worth it if render
  volume is high.

---

[← §1 Site Search](SiteSearch.md) · [↑ Algorithm catalog](../ALGORITHMS.md#table-of-contents) · [§3 Art Pieces (AI art pipelines) →](ArtPieces.md)
