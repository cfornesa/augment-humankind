# ALGORITHMS.md

## Surface-Specific Camera and Composed Motion

Regular camera presentation resolves from the legacy regular columns;
immersive presentation resolves from its nullable override and falls back to
regular. Visual hand motion resolves independently from audio voices. In an
immersive Three.js room, one stabilized landmark stream enters a clutched
gesture router: a dwell-confirmed pose previews a mode, pinch locks it, and
the router emits look/orbit/travel/zoom commands to the existing surface
controller. Device orientation remains the calibrated base for look offsets.
Flat regular surfaces remain in their authored framed DOM while asleep. On a
visitor gesture, a lazy Three.js presentation shell textures the still-running
canvas/SVG onto a spatial plane; gesture commands move only that shell's
camera. Steering deactivation stops commands while retaining the shell pose;
Reset alone eases home for 360ms. If steering is already off, Reset then
disposes the renderer and restores the exact framed DOM. C2 Interactive alone
releases any held pointer and latches authored input while spatially displaced;
input returns after steering is off and Reset settles the framed view.

A Non-Camera ZIP clones the version in memory, forces both camera surfaces,
visual hand motion, and camera theremin off, then derives the manifest.
MediaPipe inclusion follows those derived capabilities, so the lighter archive
contains neither its model/WASM nor camera controls while other sound remains.
Full ZIP flat spatial composition reads the frame through the DOM adapter's
`getBackgroundVideo()` accessor. The accessor returns the canonical shared
camera video passed into `setBackgroundVideo()`, not the display clone. A
fully-covered clone may be throttled in a downloaded `file://` document; the
canonical video remains active for the shared MediaPipe loop and therefore
feeds a dedicated Three.js `VideoTexture` plane. The artwork continues through
its existing CanvasTexture plane; camera background/overlay placement selects
the video plane's depth/render order. This prevents fullscreen from freezing a
Canvas2D-copied camera frame without changing the authored animation texture.

> **Analytical framework source:** This document's analysis is guided by
> "Characteristics of an Algorithm," Naukri Code360 Library,
> <https://www.naukri.com/code360/library/characteristics-of-an-algorithm>.
> Each algorithm below is assessed against the characteristics that article
> defines: **well-defined inputs**, **well-defined outputs**, **unambiguity**,
> **finiteness**, **language independence**, and **effectiveness/feasibility**,
> and classified using its taxonomy (brute-force, searching, sorting,
> recursive, greedy, etc.).

This file catalogs the algorithms that support each functional area of the CMS. An algorithm here means the underlying logic — expressible as
pseudo-code or a flowchart — not the PHP/JS code that happens to implement it.
Complexity is given in big-O where meaningful (n = size of the relevant input).

> **Complexity convention:** entries carry a **Complexity** block stating time
> and space as both **Total** — the honest term-by-term cost of the pipeline
> as written (e.g. O(21h + f·s + k log k)) with each variable named — and
> **Simplified** — the dominant term after dropping constants and
> lower-order terms (e.g. O(f·s)). Older entries are being migrated to this
> convention as their sections are touched.

### Entry format

Every numbered algorithm entry uses the same short fields, in this order,
so entries can be compared at a glance. A field is left out when it does
not apply.

| Field | What it tells you |
|---|---|
| **Role** | `Core`, or `Helper — supports §X "name"`. Core entries also list their **Sub-algorithms**. |
| **Type** | The kind of algorithm it is, in the taxonomy this document uses (searching, sorting, greedy, recursive, …). |
| **Language** | `PHP`, `JavaScript`, or `PHP + JavaScript` when the algorithm spans both sides. |
| **What it does** | One or two sentences of plain English. Read only this and you still understand the entry. |
| **Logic** | Short bullets, one behaviour each — how it actually works. |
| **Data Structures** | Which classic structures it uses (see below). |
| **Libraries** | Which library implements it, or `none — vanilla PHP/JS`. |
| **Complexity** | Time and space, each as Total then Simplified. |

### Data structure vocabulary

Data structures are named from one fixed list, so the same thing is never
called two different names in two entries. Each is labelled:

- **Primitive** — holds a single value: string, integer, float, boolean, null.
- **Composite** — groups several values together. Every structure below is
  composite.

There is deliberately no "object" classification. A PHP associative array,
a JavaScript object literal, a `Map`, and a `Set` are all collections that
look values up by key, so all four are called a **Hash Table**.

| Structure | What in this codebase is one |
|---|---|
| **Array** | PHP indexed array; JavaScript `Array`; typed arrays such as `Uint8ClampedArray` |
| **List** | The ordered-sequence idea — always backed by an **Array** here; used where code only appends and iterates |
| **Hash Table** | PHP associative array; JavaScript object literal, `Map`, or `Set`; also fixed-field records and descriptors |
| **Tree** | PHP `DOMDocument`/`DOMXPath` documents; the browser DOM walked recursively; the Three.js scene graph |
| **Singly Linked List** | Forward-only `nextSibling` walking of the DOM in the drag-and-drop reorder UI |
| **Stack** | *Not used.* Only the language's own call stack, via recursion. |
| **Queue** | *Not used.* |
| **Binary Search Tree** | *Not used.* |
| **Heap** | *Not used.* |
| **Graph** | *Not used.* |
| **Doubly Linked List** | *Not used as such.* The DOM is one, but no code here walks `previousSibling`. |

The "not used" rows are recorded as genuinely absent rather than stretched
to fit something that resembles them. Full detail, with the file and
function behind each example, is in the [Data Structures](#data-structures)
appendix.

Each functional section ends with one or more **Recipe** subsections — a
step-by-step trace of the pipeline — each followed by a plain-sentence
version of the same recipe, an AI-generated diagram
([Diagram-Creation Thread](https://chatgpt.com/share/6a4c93be-fa98-83ea-876e-42b57eb256a1)),
and an **Analysis** subsection covering edge cases, failure points,
efficiency, and potential improvements.

Recipes are written in a deliberately plain notation: precise enough to
match the code step for step, worded so it can be read without a key.

```
RECIPE <name>
INPUT   what enters the pipeline, and from where
OUTPUT  what leaves it

STEP <n> — <LABEL>              // one plain line on what this step is for
  Uses:   the data it consumes (from STEP <m>)
  the body, written as plain steps:
    ←                            "becomes" — the value on the left is set
                                 to the value on the right
    IF … THEN / ELSE / END IF    a choice (ELSE IF, or CASE … OF when
                                 there are many branches)
    FOR EACH … IN … / END FOR    do this once per item (SKIP jumps to the
                                 next item)
    REPEAT … UNTIL …             keep going until a condition is met
    AT THE SAME TIME … / END     independent branches that do not wait on
                                 one another
  every path ends in exactly one of:
    NEXT: STEP <m> (passing <data>)   carry on at another step; pointing
                                      back at an earlier step means the
                                      pipeline loops
    RETURN <value>                    finished, successfully
    STOP: "<reason>"                  stop here and save nothing
```

Analysis subsections use four fixed headings:

- **Edge cases** — where unusual-but-valid input ends up.
- **Failure points** — where the pipeline can break. *Fail-open* means it
  degrades and keeps going; *fail-closed* means it stops rather than
  guessing.
- **Efficiency** — what it costs to run as configured.
- **Potential improvements** — possible upgrades, each honest about its
  trade-off.

> **Publication note:** the PDF edition of this document is produced by a
> CI-only workflow ([publish-algorithms-pdf.yml](.github/workflows/publish-algorithms-pdf.yml));
> that pipeline is build tooling, not a codebase algorithm, and is therefore
> not cataloged below.

## Table of Contents

1. [Site Search](#1-site-search)
2. [Blog](#2-blog)
3. [Art Pieces (AI art pipelines)](#3-art-pieces-ai-art-pipelines)
4. [Immersive Gallery / Exhibits](#4-immersive-gallery--exhibits-immersive-galleryjs)
5. [Collections (downloads / bundling)](#5-collections-downloads--bundling)
6. [Comments & Reactions](#6-comments--reactions)
7. [Content Management](#7-content-management-shared-by-blog-pieces-pages-exhibits-collections)
8. [Syndication](#8-syndication-outbound-to-socialblog-platforms--libsyndication)
9. [Security & Infrastructure](#9-security--infrastructure-supports-every-function-above)
10. [Site Theme AI Generation](#10-site-theme-ai-generation-site-theme-generationphp)
11. [AI Provider Client](#11-ai-provider-client-aiproviderclientphp)
12. [Movement Sonification (Tone.js)](#12-movement-sonification-tonejs)
13. [Frontend Presentation & Theme Runtime](#13-frontend-presentation--theme-runtime)
14. [Platform Utilities](#14-platform-utilities)

**Appendices** (unnumbered — reference material, not pipeline sections):
- [Data Structures](#data-structures)
- [Libraries](#libraries)
- [Summary by algorithm type](#summary-by-algorithm-type-per-the-source-articles-taxonomy)

---

<a id="s1"></a>

## 1. Site Search

<a id="s1-1"></a>

### 1.1 Query parsing — `search_parse_query()` ([search.php](public/app/helpers/search.php))

- **Role:** Core — backs STEP 1–4 of the Site Search pipeline recipe.
- **Type:** Text parsing / tokenisation, in two passes.
- **Language:** PHP
- **What it does:** Turns whatever a visitor typed into a safe database query.
  It takes the raw query string, capped at 200 characters, and returns a
  boolean search expression, the cleaned-up terms, and a list of short terms
  needing the slower fallback — or `null` when nothing usable is left.
- **Logic:**
  - Pass 1: pull out balanced `"..."` segments as exact phrases, removing
    MySQL boolean operators from inside each.
  - Pass 2: strip those operators from the remaining loose words.
  - Lowercase every token and drop duplicates.
  - Turn tokens of 3 characters or more into required prefix terms
    (`+word*`) in a MySQL FULLTEXT boolean expression.
  - Also add tokens of 3 characters or fewer to a `LIKE` fallback list, so
    short queries still work on servers with a raised
    `innodb_ft_min_token_size`.
- **Characteristics:**
  - The same query always produces the same expression.
  - Always finishes — the 200-character cap bounds the work.
  - The logic would port to any language.
- **Data Structures:**
  - Data Structure: **Hash Table**
  - Language: PHP
  - Type: Composite
  - *(the seen-set that removes duplicate tokens)*
  - Data Structure: **List**
  - Language: PHP
  - Type: Composite
  - *(the phrases, terms, and fallback terms, each kept in order)*
- **Libraries:**
  - **None — vanilla PHP**: `preg_match_all` and `preg_replace` for both
    passes.
- **Complexity:**
  - Time — Total: O(n) for n = the capped query length (n ≤ 200) — two linear
    passes, plus a hash-set dedup over t tokens where t ≤ n.
    Simplified: **O(n)**.
  - Space — Total: O(t) for the deduplicated terms and phrases, t ≤ n.
    Simplified: **O(n)**, since t shares the same 200-character bound.

<a id="s1-2"></a>

### 1.2 Hybrid FULLTEXT + LIKE retrieval — `search_like_recall_clause()`

- **Role:** Core — backs STEP 5 of the Site Search pipeline recipe.
- **Type:** Searching — an index lookup with a linear-scan fallback.
- **Language:** PHP
- **What it does:** Builds one SQL query that asks the database two questions
  at once, so that short search words are never silently dropped.
- **Logic:**
  - Compose an indexed FULLTEXT branch with per-term `LIKE '%term%'` tests,
    joined by OR.
  - Escape `\`, `%`, and `_` in every term.
  - Accept the trade: each `LIKE` branch is an unindexed table scan, which is
    only worth it for the rare short-token case.
- **Characteristics:**
  - Recall never drops a short token just because the index ignores it.
  - The cost is bounded in practice, because fallback terms only exist for
    tokens of 3 characters or fewer.
- **Data Structures:**
  - Data Structure: **List**
  - Language: PHP
  - Type: Composite
  - *(the fallback terms, each contributing one predicate)*
- **Libraries:**
  - **PDO** (built into PHP): runs the composed query, with every piece of
    user text bound as a parameter rather than pasted into SQL.
- **Complexity:**
  - Time — Total: O(log R) for the indexed FULLTEXT branch, where R = number
    of rows, plus O(s·R) for s fallback branches, each an unindexed scan.
    Simplified: **O(s·R)** — the scans dominate whenever s > 0; with no short
    tokens the query is **O(log R)**.
  - Space — Total: O(1) beyond the database's own result buffer; the clause
    is one fixed-size string built from s terms. Simplified: **O(1)**.

<a id="s1-3"></a>

### 1.3 Snippet extraction and highlighting — `search_snippet()`

- **Role:** Core — backs STEP 6 of the Site Search pipeline recipe.
- **Type:** String searching (first-occurrence scan) plus windowing.
- **Language:** PHP
- **What it does:** Produces the short highlighted preview under each search
  result, cut from around the first place a search word appears.
- **Logic:**
  - Scan the text for the earliest case-insensitive occurrence of any term.
  - Take a window of ±80 characters around it, capped at 220, clamped to the
    text's bounds and ellipsised where it was cut.
  - Escape the window as HTML **first**.
  - Then wrap each escaped term in `<mark>`.
- **Characteristics:**
  - Escaping before wrapping is what makes the output safe to display: the
    order rules out injected markup by construction.
  - The output is always valid HTML.
  - Always finishes — the window has a fixed maximum size.
- **Data Structures:**
  - Data Structure: **List**
  - Language: PHP
  - Type: Composite
  - *(the terms scanned for, in order)*
- **Libraries:**
  - **None — vanilla PHP**: `stripos` for the scan, `htmlspecialchars` for
    escaping, `preg_replace` for the highlight.
- **Complexity:**
  - Time — Total: O(t·n) for the first-occurrence scan over t terms and text
    of length n, plus O(w) for the escape-and-highlight pass over the window,
    where w ≤ 220 is constant. Simplified: **O(t·n)** per row, or **O(R·t·n)**
    across R rows — and since rows are independent, this parallelises easily.
  - Space — Total: O(w) for the snippet, w ≤ 220. Simplified: **O(1)**.

### Recipe Overview — Site Search pipeline

This recipe empowers any site visitor to find posts by keyword or phrase
instead of browsing the whole site by hand. It exists so that content stays
discoverable as the site grows: it turns whatever someone types into a safe
database query, returns the matching posts, and hands back a short, highlighted
preview of each so the reader can judge relevance at a glance.

### Recipe Pseudocode — Site Search pipeline

```
RECIPE Search.Query
INPUT   raw_query : untrusted text from the request
OUTPUT  results   : rows, each with a safe highlighted preview

STEP 1 — CLAMP                  // cap the work before doing any of it
  Uses:   raw_query (from the request)
  bounded_query ← truncate(raw_query, 200 chars)
  NEXT: STEP 2 (passing bounded_query)

STEP 2 — EXTRACT-PHRASES        // quoted text is an exact phrase
  Uses:   bounded_query (from STEP 1)
  phrases[] ← the balanced "..." segments, with the operators
              + - > < ( ) ~ @ * removed from inside each
  remainder ← whatever text was not quoted
  NEXT: STEP 3 (passing phrases[], remainder)

STEP 3 — CLEAN-WORDS            // tidy the loose words, and bail if none
  Uses:   remainder (from STEP 2), phrases[] (from STEP 2, for the seen-set)
  strip operators and stray quotes; lowercase; drop duplicates
    → terms[] (every token), unquoted[] (the non-phrase words)
  IF terms[] is empty THEN
     RETURN null                // the caller runs no search at all
  ELSE
     NEXT: STEP 4 (passing terms[], unquoted[])
  END IF

STEP 4 — SPLIT-BRANCHES         // long words go to the index, short ones
                                // also get the slower fallback
  Uses:   phrases[] (from STEP 2), unquoted[] (from STEP 3)
  FOR EACH p IN phrases[] DO
     boolean_expr += +"p"                       // required, exact
  END FOR
  FOR EACH w IN unquoted[] DO
     IF length(w) ≥ 3 THEN boolean_expr += +w*  // required, prefix
     IF length(w) ≤ 3 THEN like_terms[] += w    // length 3 goes in BOTH
  END FOR
  IF boolean_expr = '' AND like_terms[] is empty THEN
     RETURN null
  ELSE
     NEXT: STEP 5 (passing boolean_expr, like_terms[])
  END IF

STEP 5 — QUERY                  // one statement, two ways of matching
  Uses:   boolean_expr, like_terms[] (from STEP 4)
  rows[] ← a single SQL statement joining two groups of tests with OR,
           which the database evaluates together rather than in turn:
             group 1: MATCH(...) AGAINST(boolean_expr IN BOOLEAN MODE)
             group 2: LOWER(col) LIKE LOWER('%term%'), one per like_term
                      (% _ \ escaped; user text only ever bound as a
                      parameter, never pasted into the statement)
  NEXT: STEP 6 (passing rows[])

STEP 6 — SNIPPET                // build each result's highlighted preview
  Uses:   rows[] (from STEP 5), terms[] (from STEP 3)
  FOR EACH row IN rows[] DO     // rows are independent — any order is fine
     i ← the earliest case-insensitive match of any term in row.text
     IF i found THEN
        window ← ±80 chars around i, capped at 220, ellipsised where cut
        row.snippet ← wrap each term in <mark>( escape(window) )
                      // escape FIRST, then wrap — this ordering is what
                      // makes the output safe to display
     ELSE
        row.snippet ← escape( the first 220 characters )
     END IF
  END FOR
  RETURN rows[]
```

### Recipe Instructions — Site Search pipeline

1. A visitor types something into the search box and submits it.
2. If what they typed is very long, the system keeps only the first 200
   characters.
3. It separates anything inside quotation marks (treated as an exact phrase)
   from the ordinary words, and removes punctuation that has special meaning
   to the database.
4. If nothing usable is left (the box was empty, or held only symbols), the
   search stops here and no results are looked up.
5. Longer words are used for fast, index-based matching; very short words
   (three letters or fewer) also get a slower, thorough backup match so they
   aren't missed.
6. The database is asked, in a single request, for all posts matching either
   kind of term.
7. For each result, the system finds the first place a search word appears,
   cuts out a short passage around it, makes that passage safe to display,
   and highlights the matching words inside it.
8. The list of results — each with its highlighted preview — is shown to the
   visitor.

### Recipe Diagram — Site Search pipeline

![Site Search Diagram](diagrams/site_search_pipeline.png)

### Analysis — Site Search pipeline

**Edge cases**
- An empty, whitespace-only, or operator-only query returns `null` at STEP 3
  or 4, so the pipeline ends before any SQL runs.
- If every token is short, `boolean_expr` is empty and the fallback group
  matches on its own.
- A term sitting across the edge of the snippet window still gives a correct
  excerpt, but that one highlight is lost.

**Failure points**
- *Fail-closed* (it stops rather than guessing): if a deployment has drifted
  and the FULLTEXT index is missing, STEP 5 raises a database error. The fix
  is the schema-convergence script ([§9.6](#s9-6)).

**Efficiency**
- Parsing costs O(n) in query length n — two passes, no database access.
- The FULLTEXT branch is index-backed. Each fallback term forces a scan, which
  stays bounded because fallback terms only exist for tokens of 3 characters
  or fewer.
- Snippets cost O(t·n) per row for t terms over text of length n, and rows are
  independent of one another.

**Potential improvements**
- Cache parsed queries for repeated searches (memoize on the raw string);
  cheap win, though parsing is already fast enough that the DB query dominates.
- Replace the LIKE recall branch with an n-gram or prefix index if short-token
  searches become common; costs index storage and write amplification for a
  currently-rare case.
- Multi-fragment snippets (highlight *all* windows containing terms, à la
  search engines) instead of only the first; more useful excerpts at ~2–3×
  snippet cost per row.

---

<a id="s2"></a>

## 2. Blog

<a id="s2-1"></a>

### 2.1 Excerpt generation — `seo_excerpt()` ([seo.php](public/app/helpers/seo.php)), `buildPostExcerpt()` ([ContentHelpers.php](public/app/lib/syndication/ContentHelpers.php))

- **Role:** Core — used by the Authored post pipeline recipe, and by
  syndication ([§8](#s8)) when composing a post's summary.
- **Type:** Brute-force text truncation.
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
  - Type: Composite
  - *(the string being transformed — a sequence of characters)*
- **Libraries:**
  - **None — vanilla PHP**: `strip_tags`, `preg_replace`, `mb_substr`.
- **Complexity:**
  - Time — Total: O(n) for n = input HTML length — one strip pass, one
    whitespace pass, and a constant-size cut and append.
    Simplified: **O(n)**.
  - Space — Total: O(n) for the stripped intermediate string; the excerpt
    itself is bounded, so O(1). Simplified: **O(n)**.

<a id="s2-2"></a>

### 2.2 Feed ingestion (RSS/Atom import) — [feed-ingest.php](public/app/helpers/feed-ingest.php)

- **Role:** Core — backs the Feed import pipeline recipe.
- **Type:** A scheduling loop plus de-duplication by key lookup.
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
  - Type: Composite
  - *(the parsed items, read through from start to end — see [Data Structures
    § Queue](#queue) for why this is not a queue)*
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

<a id="s2-3"></a>

### 2.3 Category slug uniqueness — `unique_category_slug()` ([slugify.php](public/app/helpers/slugify.php))

- **Role:** Helper — supports [§7.1](#s7-1) "Slug generation with collision probing",
  which is the same function shared by every content type that has a slug.
- **Type:** See [§7.1](#s7-1).
- **Language:** PHP
- **What it does:** Gives a blog category a unique web address. This is the
  same algorithm as [§7.1](#s7-1), applied to categories.
- **Logic:** See [§7.1](#s7-1) — nothing here differs.
- **Data Structures:** See [§7.1](#s7-1).
- **Libraries:** See [§7.1](#s7-1).
- **Complexity:** Identical to [§7.1](#s7-1), being the same function. See that entry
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

![Feed Import Pipeline Diagram](diagrams/feed_import_pipeline.png)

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

![Authored Post Diagram](diagrams/authored_post_pipeline.png)

### Analysis — Authored post pipeline

**Edge cases**
- Feed-imported posts flow through the same downstream legs but carry
  `source_feed_id`, which changes syndication's footer decision ([§8](#s8)).

**Failure points**
- Inherits the slug race from ContentMgmt.Slug ([§7](#s7) Analysis); no failure
  modes of its own beyond ordinary save errors.

**Efficiency**
- Single-row writes; the downstream legs each read the same stored content
  without transforming it twice.

**Potential improvements**
- Pre-compute and store the excerpt at save time instead of per render —
  trades a column for repeated strip/truncate work; only worth it if render
  volume is high.

---

<a id="s3"></a>

## 3. Art Pieces (AI art pipelines)

> **[§3](#s3) numbering note (pilot restructure):** this section's entries were
> renumbered from a flat 3.1–3.11 list into a Core/Helper hierarchy. Old →
> new: 3.1→3.1, 3.2→3.1.1, 3.3→3.2, 3.4→3.3, 3.5→3.3.1, 3.6→3.1.2,
> 3.7→3.3.2, 3.8→3.3.3, 3.9→3.3.4, 3.10→3.4, 3.11→3.5. Every `[§3](#s3).X`
> reference elsewhere in this file has been updated to match.

<a id="s3-1"></a>

### 3.1 Bounded generate-validate-repair loop — [PiecesAdminController.php](public/app/controllers/Admin/PiecesAdminController.php), [art-piece-generation.php](public/app/helpers/art-piece-generation.php)

- **Role:** Core — backs the "AI Art Piece Generation pipeline" recipe.
- **Sub-algorithms:** [§3.1.1](#s3-1-1) Media-reference validation; [§3.1.2](#s3-1-2)
  Purpose-domain scoping (shared with [§3.2](#s3-2)).
- **Type:** Randomized (the AI's output varies) inside a bounded retry loop.
- **Language:** PHP
- **What it does:** Asks an AI to write the code for an artwork, checks
  what comes back against the safety rules, and — if it fails — tells the
  AI exactly what was wrong and asks again, up to five times. Nothing is
  saved unless it passes.
- **Logic:**
  - Ask the AI for code written for the chosen engine (p5.js, Three.js,
    A-Frame, and so on).
  - Pull the code out of the reply, which arrives inside fenced code
    blocks.
  - Check it: `art_piece_preflight_code` / `art_piece_preflight_document`
    look for banned constructs, confirm the media rules were followed, and
    apply per-engine limits such as counting how many Three.js objects were
    created.
  - If anything fails, build a repair request containing the failure
    message and the AI's previous reply, and ask again.
  - Stop after `ART_PIECE_MAX_ATTEMPTS = 5` attempts, or after 120 seconds
    on any single attempt.
  - Save only code that passed every check — a failed run stores nothing.
- **Characteristics:**
  - The AI step is the one part that can answer differently each time.
  - The attempt cap and timeout make the loop always finish.
  - The checker makes the stored result always valid.
  - Together, those two restore what the AI step alone cannot promise.
- **Data Structures:**
  - Data Structure: **Array**
  - Language: PHP
  - Type: Composite
  - *(holds each attempt's code and failure message so the next request can
    quote them; it is only ever read back, never unwound in reverse, so it
    is not a **Stack**)*
- **Libraries:**
  - **`guzzlehttp/guzzle`**: makes the AI request, through
    `AiProviderClient` ([§11](#s11)).
  - **None — vanilla PHP**: `preg_match` and `preg_match_all` pull the code
    blocks out of the reply.
- **Complexity:**
  - Time — Total: O(A·(L + c)), where A ≤ 5 is the attempt cap, L is how
    long the AI takes to answer (set by the network and the model, treated
    as a fixed cost per attempt), and c is the cost of checking the code,
    which grows with its length. c includes [§3.1.1](#s3-1-1)'s check and, on
    regenerate requests, [§3.1.2](#s3-1-2)'s; both are derived in their own entries.
    Simplified: **O(A)** — at most five calls to a slow black box. The
    logic around it costs almost nothing by comparison.
  - Space — Total: O(A·c) to keep each attempt's code and failure message
    for the next request; in practice only the current and previous attempt
    are held at once. Simplified: **O(c)**.

<a id="s3-1-1"></a>

### 3.1.1 Media-reference validation — `validate_art_piece_prompted_media_refs()` and friends

- **Role:** Helper — supports [§3.1](#s3-1) "Bounded generate-validate-repair loop",
  as the media half of its checking step.
- **Type:** Searching (pattern matching) plus an allowlist membership check.
- **Language:** PHP
- **What it does:** Confirms that every image the AI referenced in its code
  was one the admin actually offered it, and rejects the code if it made
  one up.
- **Logic:**
  - Scan the generated HTML, CSS, and JavaScript for every media reference,
    including `cms-media:` ones.
  - Put each reference into a single standard form so that spellings of the
    same thing match.
  - Look each one up in the set of references the prompt allowed.
  - Reject the submission if any reference is not in that set.
- **Characteristics:**
  - A clear yes-or-no test.
  - One pass over the generated code.
- **Data Structures:**
  - Data Structure: **Hash Table**
  - Language: PHP
  - Type: Composite
  - *(the set of allowed references; each lookup is immediate rather than a
    scan)*
- **Libraries:**
  - **None — vanilla PHP**: `preg_match_all` for extraction, array-key
    lookup for the allowlist check.
- **Complexity:**
  - Time — Total: O(n + r), where n is the length of the generated code
    scanned once, and r is the number of references found, each an
    immediate lookup. Simplified: **O(n)** — the scan dominates unless the
    code is almost entirely references.
  - Space — Total: O(a + r), for the allowlist (a entries) and the
    references pulled out (r). Simplified: **O(a + r)**.

<a id="s3-1-2"></a>

### 3.1.2 Purpose-domain scoping — `art_piece_purpose_domain_header()` / `art_piece_normalize_purpose_domain()` / `art_piece_elide_out_of_scope_refs()` ([art-piece-generation.php](public/app/helpers/art-piece-generation.php))

- **Role:** Helper — supports [§3.1](#s3-1) "Bounded generate-validate-repair loop"
  on regenerate requests, and [§3.2](#s3-2) "Refinement patch application" on every
  refinement.
- **Type:** Three-way selector plus a cautious find-and-replace rewrite.
- **Language:** PHP
- **What it does:** Tells the AI which half of the artwork it is allowed to
  change — the visuals, the sound, or both — and, when only the sound is in
  scope, hides the image filenames from the request so the AI is not
  tempted to go looking for them.
- **Logic:**
  - Treat every refine or regenerate request as targeting one of three
    scopes: `visual` (leave the sound settings untouched), `audio` (show no
    visual code and accept no visual edits), or `audio_visual` (both).
  - Write an explicit in-scope / out-of-scope instruction for whichever
    scope applies.
  - Force any unrecognised value to `visual`, the long-standing default, so
    an unexpected input can never produce a blank or ambiguous instruction.
  - In sound-only mode, replace visual asset references in the background
    text — same-site `/image/N` and `/media/N` paths, and bare filenames
    ending in a visual or 3D extension such as png, jpg, or glb — with the
    label "visual asset reference elided; out of scope".
  - Leave the surrounding wording intact, so the request still reads
    sensibly, while an AI service that can fetch files never sees a
    filename it might try to fetch.
- **Characteristics:**
  - An unambiguous three-way choice.
  - The hiding step is deliberately cautious.
  - It never matches a bare word like `image`, or a name with no extension.
- **Data Structures:**
  - Data Structure: **Array**
  - Language: PHP
  - Type: Composite
  - *(a fixed three-item list of the permitted scope names)*
- **Libraries:**
  - **None — vanilla PHP**: `preg_replace` for the elision rewrite.
- **Complexity:**
  - Time — Total: O(1) to choose between the three instructions, plus O(n)
    for the rewrite across a request of length n — and the rewrite only
    runs in sound-only mode. Simplified: **O(n)**.
  - Space — Total: O(n) for the rewritten request text. Simplified: **O(n)**.

<a id="s3-2"></a>

### 3.2 Refinement patch application — `art_piece_apply_refine_patches()` / `art_piece_find_patch_match()`

- **Role:** Core — backs the "AI Art Piece Refinement pipeline" recipe.
- **Sub-algorithms:** none of its own; it uses [§3.1.2](#s3-1-2) Purpose-domain
  scoping, shared with [§3.1](#s3-1).
- **Type:** String searching, with a fallback matcher that ignores spacing.
- **Language:** PHP
- **What it does:** Applies the AI's proposed find-and-replace edits to an
  existing artwork — but only if every single one matches the real code in
  exactly one place. If any edit is uncertain, none are applied.
- **Logic:**
  - Take each edit as a pair: the text to find, and the text to put in its
    place.
  - First try an exact match (`substr_count`), and accept it only if the
    text appears exactly once.
  - If it appears nowhere, try again ignoring spacing: break the search
    text into words and symbols, discard the whitespace, and rejoin the
    pieces with a pattern that allows any spacing between them.
  - Reject the edit if either attempt finds more than one match
    (ambiguous), or if the second attempt still finds none.
  - Apply accepted edits by position, splicing the replacement into the
    document.
- **Characteristics:**
  - It refuses on purpose rather than guessing between candidate locations.
  - A refusal goes back to the repair loop ([§3.1](#s3-1)) with a corrective message.
  - Only spacing is interchangeable; every real word and symbol must match.
  - So it can only ever replace the intended text, or nothing at all.
- **Data Structures:**
  - Data Structure: **Array**
  - Language: PHP
  - Type: Composite
  - *(the set of proposed edits)*
  - Data Structure: **List**
  - Language: PHP
  - Type: Composite
  - *(the search text broken into words and symbols, in order, before being
    rejoined into a pattern)*
- **Libraries:**
  - **None — vanilla PHP**: `substr_count` for the exact match,
    `preg_match` for the spacing-tolerant fallback.
- **Complexity:**
  - Time — Total: O(p·(n + m)) for p edits. Each scans the document of n
    characters once for an exact match, and on fallback breaks up its
    search text of m characters (m ≤ n) into a pattern, then matches that
    against the document. Simplified: **O(p·n)** — edits are handled
    independently, and scanning the document dominates each one.
  - Space — Total: O(m) per edit for its pattern, released afterwards, plus
    O(n) for the document being spliced. Simplified: **O(n)**.

<a id="s3-3"></a>

### 3.3 Piece rendering and export — [piece-render.php](public/app/helpers/piece-render.php)

- **Role:** Core — backs the "AI Art Piece Rendering / export pipeline"
  recipe.
- **Sub-algorithms:** [§3.3.1](#s3-3-1) Canvas capture and blank detection; [§3.3.2](#s3-3-2)
  Export media reference resolution; [§3.3.3](#s3-3-3) Shared view-state
  encode/decode (also used by [§4](#s4)); [§3.3.4](#s3-3-4) Downloader-bounded ZIP features.
- **Type:** Document assembly, built up in parts: document, then imports,
  then runtime, then bootstrap, then the artwork's own code.
- **Language:** PHP
- **What it does:** Builds each artwork into a single self-contained web
  page — either the sandboxed version shown on the site, or a downloadable
  copy with the drawing libraries and images bundled inside it so it works
  with no internet connection.
- **Logic:**
  - Assemble the page in order, choosing the startup code that matches the
    artwork's engine.
  - For a download, embed the runtime libraries directly into the page.
  - Rewire the links between those embedded libraries using `Blob`
    object-URLs — the OrbitControls source is patched to load Three.js from
    a generated blob address, the same job a linker does when it fixes up
    references between compiled files.
  - Rewrite `cms-media:` references through a resolver
    (`piece_export_rewrite_media_refs()`) so the download carries its own
    images ([§3.3.2](#s3-3-2)).
- **Logic — the module-syntax guard:** The bundled libraries ship as ES
  modules but have to run as plain scripts, so the conversion is checked
  rather than assumed:
  - `piece_export_strip_module_syntax()` turns mid-file
    `export function` / `export const` / `export class` into ordinary
    declarations.
  - `piece_export_assert_no_module_syntax()` then confirms no `import` or
    `export` keyword survived, using an anchored pattern so that words like
    `.export` or `exportFoo` cannot trigger a false alarm.
  - A failure throws while the download is being *built*, where the error
    can be acted on — rather than shipping a bundle that dies with a syntax
    error in the visitor's browser.
  - All three converters are wired through it: three, OrbitControls, and
    GLTFLoader.
- **Logic — preparing the opaque runtimes:**
  - `piece_export_strip_source_maps()` removes only standalone source-map
    directive lines, never comment-shaped text sitting inside a string that
    the code actually runs.
  - `piece_export_prepare_aframe_runtime()` replaces A-Frame's single empty
    audio-source cleanup with a version that is safe when the page is
    opened directly from disk. It first asserts that it found exactly the
    expected number of occurrences, so if a future A-Frame release changes
    that code, the export fails loudly instead of rewriting the wrong
    thing.
- **Logic — the final check before packaging:**
  `piece_export_validate_manifest()` walks the finished document, the
  editable bundle files, and the runtime files after every transformation,
  and refuses to build the ZIP if it finds an empty document or script, an
  empty HTML or CSS resource reference, or module syntax in a file meant to
  be a plain script. Artworks nested inside a collection are checked the
  same way, independently.
- **Characteristics:**
  - Entirely predictable for a given artwork, version, and set of options.
  - The structure is an assembly recipe, so it would port to any language.
  - The guards make transformation and packaging stop on the server, rather
    than fail later in a visitor's browser.
- **Data Structures:**
  - Data Structure: **List**
  - Language: PHP
  - Type: Composite
  - *(the packaged files walked during the final check)*
  - *(the "parts tree" this entry assembles is tree-shaped when described,
    but it is built by joining strings in order, not by linking nodes — see
    [Data Structures § Tree](#tree))*
- **Libraries:**
  - **None — vanilla PHP**: string and pattern operations do both the
    assembly and the guards.
  - *(Three.js, A-Frame, p5.js, C2.js, and Tone.js are embedded into the
    output as payload; this PHP code never calls them)*
- **Complexity:**
  - Time — Total: O(r·v + f + n), where r is the number of runtime files
    rewritten (a fixed ~3 converters, each costing O(v) for its own source
    length v), f is the number of packaged files, and n is the total amount
    of text checked in the final walk. n also absorbs the sub-algorithms'
    costs: [§3.3.1](#s3-3-1)'s capture check, [§3.3.2](#s3-3-2)'s O(L + r) harvest and lookup,
    [§3.3.3](#s3-3-3)'s O(1) view state, and [§3.3.4](#s3-3-4)'s O(1) voice narrowing, each
    bounded in its own entry. Simplified: **O(n)** — the final text check
    dominates for typical bundles, since v is small and fixed per
    converter.
  - Space — Total: O(n) to hold the assembled document and bundle text in
    memory while it is transformed and checked. Simplified: **O(n)**.

<a id="s3-3-1"></a>

### 3.3.1 Canvas export with paint-readiness polling and blank detection — [public-piece-download.js](public/assets/js/public-piece-download.js), [admin-piece-capture.js](public/assets/js/admin-piece-capture.js), embedded copies emitted by [piece-render.php](public/app/helpers/piece-render.php)

- **Role:** Helper — supports [§3.3](#s3-3) "Piece rendering and export", providing
  the PNG capture used by both the live site and downloaded copies.
- **Type:** A bounded retry loop plus a statistical blank-frame test.
- **Language:** JavaScript
- **What it does:** Waits until an artwork has actually drawn something on
  screen before saving a picture of it, so a download is never a blank
  image. If nothing ever appears, it reports a failure instead.
- **Logic:**
  - Before capturing, `hasVisiblePixels()` samples the canvas and the loop
    waits and retries until it finds something, or until a retry cap is
    reached — which puts a finite bound on a drawing process that has no
    natural end.
  - *(`hasVisiblePixels()` lives in public-piece-download.js and is copied
    into the export documents that piece-render.php generates. It is not
    part of immersive-gallery.js.)*
- **Logic — the blank-frame test used by admin capture:**
  admin-piece-capture.js goes further than asking "is any pixel lit":
  - Work out each pixel's brightness, weighted by how opaque it is.
  - From a sample, calculate the share of dark pixels, the share of
    non-dark pixels, the average brightness, the spread between brightest
    and darkest, and the variance.
  - Call the frame blank using fixed thresholds — for example, at least
    98.5% dark pixels, with no more than 0.2% non-dark and a brightness
    spread of 10 or less.
  - Use the size of the encoded PNG as a second, cheap check: a nearly
    empty canvas compresses to a very small data URL.
  - Confirm readiness by chaining `requestAnimationFrame`, so the capture
    reads a frame that has genuinely been displayed, rather than polling on
    a fixed timer as an earlier version did.
- **Characteristics:**
  - Every threshold is a constant.
  - The same image therefore always gets the same verdict.
  - The statistics only summarise the sample; they decide nothing alone.
- **Data Structures:**
  - Data Structure: **Array**
  - Language: JavaScript
  - Type: Composite
  - *(the `Uint8ClampedArray` of sampled pixels returned by `getImageData`)*
- **Libraries:**
  - **None — vanilla JavaScript**: Canvas 2D `getImageData`, and
    `requestAnimationFrame` to confirm a frame has been displayed.
- **Complexity:**
  - Time — Total: O(k·p) for k retries, capped, each sampling p pixels,
    plus O(1) for the PNG-size check. Simplified: **O(k·p)** — and since
    both the retry cap and the sample size are fixed, the real cost per
    capture is **O(1)**.
  - Space — Total: O(p) for the pixel sample, released after each retry.
    Simplified: **O(1)**, as p is a fixed sample size.

<a id="s3-3-2"></a>

### 3.3.2 Export media reference resolution — `piece_export_collect_media_refs()` / `piece_export_resolve_media_ref()` / `piece_export_media_zip_path()` ([piece-render.php](public/app/helpers/piece-render.php))

- **Role:** Helper — supports [§3.3](#s3-3) "Piece rendering and export", finding
  and packaging every image or model a download needs.
- **Type:** Pattern harvest, then a multi-way lookup, then filename
  collision probing.
- **Language:** PHP
- **What it does:** Finds every image, media file, and 3D model an artwork
  refers to, fetches each one from storage, and gives it a unique filename
  inside the download.
- **Logic:**
  - Harvest every same-site media reference from the artwork's HTML, CSS,
    and JavaScript with one shared pattern — `/image/N`, `/media/N`,
    `/media/{filename}`, and `/api/media-assets/N`, with an optional query
    string — standardising each and dropping duplicates.
  - Look each one up according to its shape: an image by id (requiring an
    `image/*` type), a media file by id, a media asset by filename, or a
    media asset by id. Anything that cannot be found throws.
  - Give each asset a path inside the bundle of `media/{kind}-{id}.{ext}`.
    If that name is taken, try `-2`, then `-3`, and so on until one is
    free — the same idea as making a URL slug unique ([§7.1](#s7-1)), applied to
    filenames.
  - Work out the file extension with `piece_export_filename_extension()`:
    from the original filename where possible, otherwise from a fixed
    type-to-extension table, defaulting to `bin`.
- **Logic — extra handling for A-Frame documents:**
  - `piece_aframe_normalize_texture_assets()` and
    `piece_aframe_add_crossorigin_to_asset_images()` rewrite the
    `<a-assets>` image entries and add `crossorigin`, so textures load
    inside the sandbox.
  - The same normaliser walks every authored `<a-camera>` and
    `<a-entity camera>` and turns `look-controls` `enabled: false` into
    `true`, adding the attribute if it is missing. Without this, a camera
    authored with steering switched off would have no mouse or touch look
    at all: drag-to-look comes only from `look-controls`, and A-Frame
    supplies its own camera and controls only when a scene declares no
    camera of its own. A camera with no `look-controls` attribute at all is
    left alone.
- **Logic — the asset-image load-order guard:** Capture-safe rendering
  embeds media as `data:` URLs, which means an `<a-assets><img>` can
  already have finished loading before the artwork's `window.sketch`
  attaches its `load` listener — so that listener never fires, and any
  backdrop sized from it stays at A-Frame's default 1x1 geometry.
  `replayAFrameAssetImageLoads()`, with a matching copy in piece-runtime.js,
  re-fires `load` for every asset image that had already finished once
  `window.sketch` has run. Images still downloading are left alone; they
  will fire their own event shortly.
- **Characteristics:**
  - Entirely predictable.
  - A reference that cannot be found stops the export (*fail-closed*).
  - The collection bundle deliberately differs: it substitutes a placeholder
    instead ([§5](#s5)).
- **Data Structures:**
  - Data Structure: **Hash Table**
  - Language: PHP
  - Type: Composite
  - *(the set of references already seen, which removes duplicates)*
  - Data Structure: **Tree**
  - Language: PHP
  - Type: Composite
  - *(the parsed `DOMDocument`, queried with `DOMXPath` during the A-Frame
    pass)*
- **Libraries:**
  - **None — vanilla PHP**: `preg_match_all` for the harvest.
  - **`DOMDocument` / `DOMXPath`** (built into PHP): the A-Frame
    normalisation pass.
- **Complexity (harvest, lookup, and filename assignment):**
  - Time — Total: O(L + r·(1 + p)), where L is the length of code harvested
    in one pass, r is the number of distinct references, and p is how many
    names had to be tried before finding a free one — usually none, and
    bounded by earlier collisions at that path. Simplified: **O(L + r)**,
    since collisions are rare enough that p averages out to a constant.
  - Space — Total: O(r) for the seen set, the reference map, and the
    resolved assets. Simplified: **O(r)**.
- **Complexity (A-Frame pass, per document):**
  - Time — Total: O(d + c), where d is the cost of parsing and re-writing
    the document and c is the number of cameras (always 0–2), each needing
    one fixed-size attribute rewrite. Simplified: **O(d)** — the one-time
    parse dominates, not the camera rewrite.
  - Space — Total: O(d) for the parsed document held during the rewrite.
    Simplified: **O(d)**.

<a id="s3-3-3"></a>

### 3.3.3 Shared view-state encode/decode with sanitization — `piece_export_decode_view_state()` / `piece_export_sanitize_view_state()` ([piece-render.php](public/app/helpers/piece-render.php)); `readViewVector()` / `shellViewState()` / `encodeViewState()` ([immersive-gallery.js](public/assets/js/immersive-gallery.js))

- **Role:** Helper — supports [§3.3](#s3-3) "Piece rendering and export" for
  downloads, and is used directly by [§4](#s4)'s shareable camera links and by the
  immersive collection view.
- **Type:** A validation chain: decode first, then clamp everything into
  range.
- **Language:** PHP + JavaScript
- **What it does:** Packs the current camera position into a shareable link
  and unpacks it again safely, so that a hand-edited link cannot put the
  camera somewhere nonsensical.
- **Logic — encoding, in JavaScript:**
  - Round the camera and target positions to 5 decimal places
    (`shellViewState`).
  - Encode as JSON, then UTF-8, then base64, then swap into a URL-safe
    alphabet (`+` becomes `-`, `/` becomes `_`) and drop the padding.
- **Logic — decoding, in PHP (this is the security boundary):**
  - Reject anything empty, longer than 8192 characters, or containing
    anything outside the URL-safe alphabet.
  - Restore the padding and decode strictly, then decode the JSON.
  - Keep only complete, finite three-value positions, clamped to ±100000
    on each axis, and an `activeIndex` clamped to 0–10000.
  - The result: a crafted link cannot place the camera at nonsense
    coordinates or select an artwork that does not exist.
- **Characteristics:**
  - Deliberately lopsided: encoding lives in JavaScript, decoding in PHP.
  - The immersive collection view declares its own copy of the encoder.
  - Each side therefore owns only the direction it actually needs.
  - Bad values are dropped field by field rather than failing the whole
    request (*fail-open*).
  - The output is always a well-formed state, even when an empty one.
- **Data Structures:**
  - Data Structure: **Hash Table**
  - Language: PHP + JavaScript
  - Type: Composite
  - *(the state record: camera position, target, and active index — a fixed
    set of named fields)*
- **Libraries:**
  - **None — vanilla JavaScript**: `JSON` and base64 for encoding.
  - **None — vanilla PHP**: `base64_decode` and `json_decode` for the
    checked decode.
- **Complexity:**
  - Time — Total: O(1) — a fixed number of positions, each decoded and
    clamped at constant cost. Even the 8192-character limit is a length
    check, not a scan. Simplified: **O(1)**.
  - Space — Total: O(1) — the state has the same shape whatever the input.
    Simplified: **O(1)**.

<a id="s3-3-4"></a>

### 3.3.4 Downloader-bounded ZIP features — `piece_export_apply_requested_voices()` ([piece-render.php](public/app/helpers/piece-render.php)); live controls in [show.php](public/app/views/pieces/show.php) and [immersive/piece.php](public/app/views/immersive/piece.php)

- **Role:** Helper — supports [§3.3](#s3-3) "Piece rendering and export", narrowing
  what goes into a download to what the visitor asked for.
- **Type:** An allowlisted set intersection, applied to a throwaway copy.
- **Language:** PHP
- **What it does:** Lets someone downloading an artwork leave out features
  they do not want — and makes sure they can never switch on a feature the
  artwork's owner turned off.
- **Logic:**
  - Offer the same controls on both the regular and immersive views: a
    standalone PNG camera button, plus a ZIP menu.
  - Reduce the visitor's ticked choices to the fixed public list of
    `melodic` and `hand_tracking`, and carry them as the existing
    `dl_voices` comma-separated value.
  - Apply them only when the Download ZIP action is finally used.
  - On the server, intersect that request with what the administrator
    enabled: a downloader can remove Keyboard or Hand-tracking, but can
    never add something the owner disabled.
  - Treat a missing parameter as "keep what was configured", so older and
    external links still work; treat a present but empty value as "turn
    both optional features off".
  - Leave the ambient and movement sound untouched either way.
  - Use the Hand-tracking choice to decide whether to include the roughly
    19 MB MediaPipe payload.
- **Logic — differences between surfaces:** Immersive downloads also carry
  the checked camera position from [§3.3.3](#s3-3-3). An already-downloaded offline
  copy offers PNG capture only — the bundle it came from is the finished
  article, and it does not try to build another ZIP in the browser.
- **Characteristics:**
  - Nothing in the database changes.
  - The stored version is untouched.
  - Only the throwaway copy made for this one request is narrowed.
- **Data Structures:**
  - Data Structure: **Array**
  - Language: PHP
  - Type: Composite
  - *(two small fixed lists — the public allowlist and the
    administrator-enabled set — intersected against each other)*
- **Libraries:**
  - **None — vanilla PHP**: array intersection.
- **Complexity:**
  - Time — Total: O(v) for v optional features — currently a fixed 2 — one
    intersection against the allowlist and the administrator's settings.
    Simplified: **O(1)**, since v is a small constant rather than something
    the input controls.
  - Space — Total: O(v) for the narrowed copy. Simplified: **O(1)**.

<a id="s3-4"></a>

### 3.4 Piece control capability contract — `piece_sound_capability_contract()` ([piece-render.php](public/app/helpers/piece-render.php))

- **Role:** Core — cross-cutting. It is consumed by the live regular and
  immersive views, by export assembly ([§3.3](#s3-3)), and by the sound engine
  ([§12](#s12)), so it belongs at the top level rather than under any one of them.
- **Type:** A capability table, derived from engine and configuration.
- **Language:** PHP
- **What it does:** Decides, in one place, which controls an artwork should
  offer — sound, keyboard, microphone, hand tracking, hand steering, camera
  view, and camera opacity — so that no part of the site has to guess.
- **Logic — where each capability comes from:**
  - **Sound** is off entirely if the version has no `sonic_params` at all.
    This is the single source of truth for "does this artwork have anything
    to mute?"
  - **Keyboard** and **microphone** are each gated behind Sound, so an
    artwork with no sound never shows a piano or a mic button.
  - **Camera view** (`piece_camera_overlay_enabled()`) reads the
    `camera_overlay` column when it is explicitly set to 1 or 0. When it is `NULL`, the artwork offers the visitor the
    option to switch the camera on, for every engine, without starting the
    camera by itself.
  - **Camera placement** (`piece_camera_placement()`) accepts `background`
    or `overlay`. When it is
    `NULL`, `art_piece_camera_placement_default()` resolves it: background
    for Three.js and A-Frame, overlay for p5, C2, and SVG.
  - Camera permission does not depend on sound, so an artwork with no
    `sonic_params` can still offer the camera.
  - **Hand control** — steering the artwork by wrist position or device
    tilt — is offered when the engine is steerable (`three`, `aframe`, or
    `c2_interactive`), *and* either hand tracking or camera permission is
    on, *and* the administrator has not explicitly disabled it
    (`extras.voices.hand_control`, which defaults to `true`). It no longer
    requires a sound design: a camera-only artwork with no audio can still
    be steered, with `sonic-controller.js` running a silent, audio-free
    instance (`opts.allowHandControl`) rather than refusing.
  - **Camera opacity** matches Camera view exactly. Every camera surface
    now blends — 2D overlay opacity, the 3D blended quad attached to the
    camera, and the immersive gallery wall material — so the slider is
    offered wherever the camera is.
- **Logic — who consumes it:** the live regular view, the immersive view
  (including the exported immersive document, whose toolbar and stage
  chrome receive the same `camera_view` and `hand_control` flags), and
  standalone export assembly. The browser still has the final say for
  things it cannot actually do, such as `getUserMedia`.
- **Logic — authoring and composition:**
  `art_piece_camera_overlay_default()` returns On for every engine, which
  means the control is *offered*, not that the camera starts by itself. The
  placement-aware hook draws the camera below or above 2D artwork and
  composes the saved PNG layers in that same order; Three.js and A-Frame
  choose between the blended in-scene quad and the overlay. An explicit Off
  always wins.
- **Logic — keeping downloads and the live site in step:**
  `piece_export_sonic_script()` and `piece_export_bootstrap()` read this
  same contract, so a camera-only steerable artwork's ZIP includes
  `runtime/mediapipe-hands/*` whenever hand tracking *or* hand control is
  on — not hand tracking alone — which keeps the offline "Steer the piece"
  button working instead of shipping a dead control. Collection exports
  switch hand control off alongside hand tracking
  (`piece_export_force_voice_off()`) to keep the wall ZIP a sensible size.
  The overlay and compositing script (a mirrored `<video>` plus capture
  compositing) is written once by
  `piece_export_dom_camera_overlay_script()` for the p5, C2, and SVG
  export startups, mirroring the single live
  `createDomCameraOverlayHooks()` in `piece-runtime.js` rather than being
  duplicated per engine.
- **Characteristics:**
  - Always reaches the same verdict for the same input.
  - One contract stops each surface inventing its own answer.
  - A browser can still hide a control it cannot actually run.
- **Data Structures:**
  - Data Structure: **Hash Table**
  - Language: PHP
  - Type: Composite
  - *(one descriptor with a fixed set of named yes/no and enum fields)*
- **Libraries:**
  - **None — vanilla PHP**.
- **Complexity:**
  - Time — Total: O(1) — a fixed number of independent decisions (sound,
    keyboard, mic, hand tracking, hand control, camera view, camera
    opacity), each a constant-time lookup or boolean combination.
    Simplified: **O(1)**.
  - Space — Total: O(1) — one descriptor of fixed shape. Simplified: **O(1)**.

<a id="s3-5"></a>

### 3.5 Piece stage reuse, local-media inlining, and hand navigation

- **Role:** Core (shared infrastructure) — no numbered recipe of its own.
  It supports live regular and immersive viewing, embeds, and hand and room
  navigation across [§3](#s3) and [§4](#s4).
- **Type:** Shared surface reuse, plus an asset-embedding rewrite and an
  input mapping.
- **Language:** PHP + JavaScript
- **What it does:** Keeps one canonical viewer that every surface reuses
  instead of each building its own, embeds local images directly into pages
  that would otherwise refuse to load them, and lets a visitor move through
  the gallery with their hand.
- **Logic — one canonical stage:**
  - `views/partials/piece-stage.php` owns the regular stage, and both
    `/pieces/{id}` and `/embed/pieces/{id}` include it.
  - `embed.js` wraps the embedded frame for lazy sizing and fullscreen
    without drawing a second set of controls.
  - Screenshot, ZIP, and a literal `VR` action form a single upper-left
    rail.
  - The standalone page adds a separate explanatory immersive link below
    the Prompt heading; embeds deliberately leave it out.
  - Embed-code buttons belong to their own surface: the regular page copies
    its own frame through one `Embed` button below the stage, while the
    immersive page offers only `Embed (Custom)` and `Embed (CMS)` for its
    own renderer.
- **Logic — filling the viewport, and collections:**
  - The regular embed document sizes both the shared stage and the runtime
    inside it to the full frame.
  - Platform collection pages and embeds reuse
    `/immersive/collections/{slug}?embed=1` rather than implementing a
    second gallery; only the surrounding page furniture differs.
  - The collection renderer's slideshow, selection, downloads, navigation,
    sound, fullscreen, and suspend/resume paths are untouched by this.
- **Logic — embedding local media:** `piece_inline_local_media()` builds a
  single manifest and rewrites local `/image`, `/media`, and
  `/api/media-assets` references into data URLs before the immersive wall
  rasterises the artwork or renders it via `srcdoc`. Without this, the
  browser's image and SVG security rules silently drop the artwork's own
  assets.
- **Logic — hand input for C2 artworks:**
  - Wrist position dispatches synthetic pointer movement.
  - A thumb-and-index pinch dispatches pointer down and up, with hysteresis
    so a wavering pinch does not chatter.
  - Losing the hand releases any held pointer.
  - Percussive sounds that have no sustain retrigger when the hand crosses
    a semitone, rather than holding a note that makes no sound.
- **Logic — moving around the room:** `createRoomHandNavigation()` maps a
  visitor's wrist onto a joystick with a dead zone, driving the gallery's
  OrbitControls. It is a single room-wide controller that the visitor
  switches on and that stays behind a feature flag — not something inferred
  per artwork — and it releases both hand and camera state when switched
  off or destroyed.
- **Data Structures:**
  - Data Structure: **Hash Table**
  - Language: PHP
  - Type: Composite
  - *(the media manifest, mapping each asset id to its data URL)*
- **Libraries:**
  - **None — vanilla PHP**: the media embedding rewrite.
  - **Three.js `OrbitControls`**: the camera control the room joystick
    drives.
  - **C2.js**: the engine receiving the synthetic pointer events.
- **Complexity:**
  - Time — Total: O(m) for `piece_inline_local_media()`, which builds its
    manifest and rewrites in one pass over m matched local references; the
    pattern scan itself costs O(d) for d = document length, which dominates
    for typical artworks. The room joystick costs O(1) per hand frame for its
    dead-zone mapping. Simplified: **O(d)** for embedding; **O(1)** per frame
    for room navigation.
  - Space — Total: O(m) for the media manifest; O(1) of resident state for
    the room joystick, which holds one velocity value. Simplified:
    **O(m)** and **O(1)**.

### Recipe Overview — AI Art Piece Generation pipeline

This recipe empowers an admin to create interactive artwork simply by
describing it in words, letting the AI write the underlying code. It exists so
that someone who isn't a programmer can still produce generative art safely:
the system spends AI budget only within limits, checks everything the AI
returns against safety rules, and retries with feedback until the result is
valid — saving nothing that fails.

### Recipe Pseudocode — AI Art Piece Generation pipeline

```
RECIPE ArtPiece.Generate
INPUT   admin prompt, engine/generation mode, optional cms-media: refs
OUTPUT  a checked, versioned art piece — or, once the attempt cap is
        reached, the collected failures and NOTHING stored

STEP 1 — RATE-GATE              // stop over-use before any AI is paid for
  Uses:   scope + hashed admin subject
  verdict ← RECIPE Security.RateGate       (allowance: 4 requests / 15 min)
  IF verdict = denied THEN
     STOP: "rate limited"       // returns retry_after; no AI spend at all
  ELSE
     NEXT: STEP 2
  END IF

STEP 2 — PROMPT-BUILD           // write the instructions for the AI
  Uses:   engine, prompt, media refs (from INPUT)
  system_prompt ← engine_specific_prompt(engine)
  IF media refs present THEN
     system_prompt += media rules (use exactly those references, no others)
  END IF
  attempt ← 1
  NEXT: STEP 3 (passing system_prompt, user_prompt)

STEP 3 — AI-CALL                // the one step that can vary run to run
  Uses:   the prompts (from STEP 2, or the repair prompt from STEP 6);
          vendor key (from RECIPE Security.Secrets)
  raw_response ← call_provider(prompts, timeout = 120 s)
  IF timeout OR provider error THEN
     NEXT: STEP 6 (passing failure_message)
  ELSE
     NEXT: STEP 4 (passing raw_response)
  END IF

STEP 4 — EXTRACT                // find the code inside the AI's reply
  Uses:   raw_response (from STEP 3)
  code ← the fenced html / css / js blocks
  IF no code block found THEN
     NEXT: STEP 6 (passing failure_message)
  ELSE
     NEXT: STEP 5 (passing code)
  END IF

STEP 5 — VALIDATE               // both checks must pass, or nothing is kept
  Uses:   code (from STEP 4), allowed media refs (from INPUT)
  check_a ← static_preflight(code)   // banned constructs, per-engine limits
  check_b ← every media reference in the code is on the allowed list
                                     // a /media/{id} 3D model is allowed
                                     // just like an image: the runtime
                                     // supplies THREE.GLTFLoader, so the
                                     // code needs no banned import or fetch
  IF check_a fails OR check_b fails THEN
     NEXT: STEP 6 (passing the exact failure_message)   // first failure wins
  ELSE
     NEXT: STEP 7 (passing code)
  END IF

  // ASIDE (optional, for artwork sound): the reply may carry a fourth
  // ```sonic``` JSON block. It is checked separately and leniently (§12)
  // and takes NO part in the accept-or-reject decision above — a bad sonic
  // block cannot fail the code, it just means the artwork has no sound.

STEP 6 — REPAIR-OR-STOP         // tell the AI what was wrong, or give up
  Uses:   failure_message (from STEP 3, 4, or 5), raw_response, attempt
  IF attempt < 5 THEN
     repair_prompt ← build(failure_message + the AI's previous reply)
     attempt ← attempt + 1
     NEXT: STEP 3 (passing repair_prompt)   // loops back; each try is its
                                            // own request, tracking
                                            // attemptNumber and can_retry
  ELSE
     STOP: "5 attempts exhausted; NOTHING stored"
  END IF

STEP 7 — STORE                  // only checked code ever reaches here
  Uses:   the accepted code (from STEP 5)
  version ← save_new_piece_version(code)
  RETURN version.id
```

### Recipe Instructions — AI Art Piece Generation pipeline

1. An admin describes the artwork they want and picks an engine (the drawing
   technology to use).
2. The system first checks a usage limit. If the admin has made too many
   requests recently, it stops immediately — before spending any money on the
   AI.
3. It assembles the instructions for the AI, adding rules about which images
   may be used if the admin referenced any.
4. It asks the AI to produce the code, allowing up to two minutes.
5. It pulls the code out of the AI's reply. If there is no code, that counts
   as a failure.
6. It checks the code against safety rules and confirms every referenced image
   is on the allowed list. If any check fails, that counts as a failure.
7. On a failure, if fewer than five attempts have been made, it tells the AI
   exactly what went wrong and tries again; after five attempts it gives up
   and saves nothing.
8. On success, the code is saved as a new version of the artwork.

### Recipe Diagram — AI Art Piece Generation pipeline

![AI Art Piece Generation Pipeline Diagram](diagrams/ai_art_piece_generation_pipeline.png)

### Analysis — AI Art Piece Generation pipeline

**Edge cases**
- A response with no code block and a response failing validation both land
  in the same place — STEP 6 — never silently accepted.
- Media refs in the prompt but absent from the output are caught by the
  allowlist validator's required-refs mode.

**Failure points**
- *Fail-closed* (it stops rather than guessing): the checker decides what is
  acceptable, and after 5 attempts the admin gets the collected failure
  messages while nothing is saved.
- *Contained:* the checks read the code without running it, so code can pass
  and still fail once a browser runs it. The sandboxed frame and the
  `showPieceError` placeholder keep that contained at display time.

**Efficiency**
- Cost is dominated by STEP 3 (paid AI call, up to 5 × 120 s worst case).
- Everything around it costs O(c) for c = code length, reading the code
  without running it — deliberately cheap
  so a bad attempt fails fast and locally.
- The rate gate caps worst-case spend per admin per window.

**Potential improvements**
- Run STEP 5's two checks and report *all* failures at once (today the first
  failure wins) → richer repair prompts → likely fewer retries, at zero extra
  runtime cost.
- Stream the AI response and abort early when the output visibly violates
  preflight (e.g. a forbidden import appears) — saves tokens on doomed
  attempts; adds streaming-parse complexity.
- Persist failed attempts' messages per piece for offline prompt tuning;
  storage cost only.
- Surface sonic-coercion decisions to the admin (e.g. "requested 'harp' →
  using plucksynth") instead of coercing silently ([§12](#s12)); UI-only change.

### Recipe Overview — AI Art Piece Refinement pipeline

This recipe empowers an admin to adjust an existing artwork with a plain-
language request rather than by editing code themselves. It exists to make
iteration safe: the AI proposes precise find-and-replace edits, and the system
applies them only if every one matches the real code exactly — so a change is
either made cleanly and in full, or not at all, never leaving the artwork in a
broken half-edited state.

### Recipe Pseudocode — AI Art Piece Refinement pipeline

```
RECIPE ArtPiece.Refine
INPUT   refinement request + the artwork's CURRENT html/css/js
OUTPUT  edited code saved as a new version — never a half-edited mixture

STEP 1 — RATE-GATE              // same usage limit as generation
  Uses:   scope + hashed admin subject          (allowance: 6 / 15 min)
  verdict ← RECIPE Security.RateGate
  IF verdict = denied THEN
     STOP: "rate limited"
  ELSE
     attempt ← 1
     NEXT: STEP 2
  END IF

STEP 2 — AI-CALL                // ask for edits, not a whole rewrite
  Uses:   refinement request + current code (from INPUT, re-sent every try)
  prompt ← scope instruction (§3.1.2: visual | audio | audio_visual)
           + the original prompt as background (in sound-only mode,
             out-of-scope media references are hidden — see §3.1.2)
           + the refinement request + the in-scope code as it stands
  response ← call_provider(prompt)    → a plan, plus find/replace edits[]
  NEXT: STEP 3 (passing edits[])

STEP 3 — MATCH                  // locate every edit, or reject them all
  Uses:   current code (from INPUT), edits[] (from STEP 2)
  FOR EACH edit IN edits[] DO
     n ← how many times edit.search appears exactly in the code
     IF n = 1 THEN
        edit.offset ← where it was found            // good: exactly one
     ELSE IF n > 1 THEN
        NEXT: STEP 5 (passing "ambiguous")          // reject the whole set
     ELSE
        // n = 0 — try again, ignoring differences in spacing
        pattern ← edit.search split into words and symbols, rejoined so
                  that any spacing is allowed between them
        m ← how many times that pattern matches the code
        IF m = 1 THEN
           edit.offset ← where it was found
        ELSE
           NEXT: STEP 5 (passing "unmatched / ambiguous")
        END IF
     END IF
  END FOR
  NEXT: STEP 4 (passing edits[], all now located)

STEP 4 — APPLY + STORE          // all of them, or none of them
  Uses:   edits[] with their positions (from STEP 3)
  FOR EACH edit IN edits[] DO
     code ← splice(code, edit.offset, edit.replace)
  END FOR
  version ← save_new_piece_version(code)
  RETURN version.id

STEP 5 — REPAIR-OR-STOP         // show the AI the real code and try again
  Uses:   the rejection reason (from STEP 3), attempt
  IF attempt < cap THEN
     repair_prompt ← build(reason + the current source, included again)
        // re-sending the real code is what lets the AI correct itself,
        // rather than building on its own wrong answer
     attempt ← attempt + 1
     NEXT: STEP 2 (passing repair_prompt)          // loops back
  ELSE
     STOP: "cap reached; the stored code is unchanged"
  END IF
```

### Recipe Instructions — AI Art Piece Refinement pipeline

1. An admin asks for a change to an existing artwork.
2. The usage limit is checked first, as with generation.
3. The AI is sent the request together with the artwork's current code, and it
   replies with a set of find-and-replace edits.
4. For each edit, the system locates exactly where it applies. If an edit's
   target cannot be found, or could match more than one place, the whole set
   is rejected — nothing is applied halfway.
5. If every edit matches cleanly, they are all applied together and saved as a
   new version.
6. If the set is rejected and attempts remain, the AI is asked to try again —
   and is re-shown the real current code so it can correct itself; otherwise
   the artwork is left unchanged.

### Recipe Diagram — AI Art Piece Refinement pipeline

![AI Art Piece Refinement Diagram](diagrams/ai_art_piece_refinement_pipeline.png)

### Analysis — AI Art Piece Refinement pipeline

**Edge cases**
- Whitespace-only differences between the model's SEARCH text and the real
  code are tolerated; any real-token difference is not — the matcher cannot
  match the wrong content, only incidental reformatting of the right content.

**Failure points**
- *Fail-closed* (it stops rather than guessing): an ambiguous or unmatched
  edit stops the whole set at
  STEP 5; stored code is never partially patched.

**Efficiency**
- Exact match is the fast path (`substr_count`, O(n)); the regex fallback is
  O(n·m) worst case but only runs on exact-match misses.
- Re-sending the full source each attempt costs tokens but is what makes
  retries converge.

**Potential improvements**
- Report *all* failed patches in one repair prompt instead of the first —
  same rationale as the generation pipeline.
- Anchor patches with line hints from the model to cheaply disambiguate
  multi-match cases before rejecting; adds prompt-format complexity.

### Recipe Overview — AI Art Piece Rendering / export pipeline

This recipe empowers visitors to view an artwork on the site and to download a
self-contained copy they can open offline. It exists so that generative work is
both live on the web and portable: it assembles each piece into a standalone
page, bundles in the libraries and images a download needs to run without an
internet connection, and captures a still image only once the artwork has
actually painted on screen.

### Recipe Pseudocode — AI Art Piece Rendering / export pipeline

```
RECIPE ArtPiece.RenderExport
INPUT   stored piece + version; target = page on this site | offline
        download; optionally, which of {melodic, hand_tracking} the
        downloader ticked
OUTPUT  a sandboxed page for the site, or a self-contained offline copy

STEP 1 — ASSEMBLE               // build the page, same way for both targets
  Uses:   piece, version (from INPUT)
  document ← imports + runtime + engine_bootstrap(engine) + the artwork code
  IF target = page on this site THEN
     RETURN document            // served as-is; the capture path is separate
  ELSE
     NEXT: STEP 2 (passing document)
  END IF

STEP 2 — EMBED-RUNTIME          // make the copy work with no internet
  Uses:   document (from STEP 1)
  voices ← the administrator's enabled features, narrowed to what the
           downloader ticked
            // no request at all means keep the administrator's settings
  AT THE SAME TIME              // these two rewrites do not depend on
                                // each other
     BRANCH A (runtime): embed the library sources into the page, and
                         reconnect the links between them using Blob
                         object-URLs — OrbitControls is patched to load
                         Three.js from the generated address
     BRANCH B (media):   rewrite cms-media: references to point at files
                         inside the bundle
  END
  RETURN the self-contained document + the chosen runtimes

STEP 3 — PNG-CAPTURE            // separate, on demand, in the browser
  Uses:   the rendered canvas
  REPEAT
     visible ← hasVisiblePixels(canvas)
  UNTIL visible OR the retry cap is reached
  IF visible THEN
     blob ← fit the canvas into the presentation surface, letterboxed
     download(blob)
     RETURN png
  ELSE
     STOP: "blank canvas — no image downloaded"
  END IF
```

### Recipe Instructions — AI Art Piece Rendering / export pipeline

1. The system takes a saved artwork and builds a self-contained web page for
   it.
2. If the page is for viewing on the site, it is returned as-is.
3. If the page is for download, the drawing libraries are bundled into it and
   image links are rewritten to point inside the download, so it works with no
   internet connection.
4. Before building a visitor-requested ZIP, the system narrows Keyboard and
   Hand-tracking to the checked, administrator-allowed subset; Hand-tracking's
   larger vision runtime is included only when selected.
5. Separately, when someone saves a picture of the artwork, the system waits
   until the drawing has actually appeared on screen, then captures and
   downloads it. If nothing ever appears, it reports a failure instead of
   saving a blank image.

### Recipe Diagram — AI Art Piece Rendering / export pipeline

![AI Art Piece Rendering / Export Diagram](diagrams/ai_art_piece_rendering_and_export_pipeline.png)

### Analysis — AI Art Piece Rendering / export pipeline

**Edge cases**
- The iframe and export paths share STEP 1's assembly, so embed and download
  render identically apart from where the runtime comes from.

**Failure points**
- *Contained:* validation upstream is static — exported code can still throw
  at runtime; the sandbox and `showPieceError` placeholder handle it.
- *Fail-closed* (it stops rather than guessing): a canvas that never paints
  exhausts the STEP 3 poll and
  reports failure rather than downloading a blank image.

**Efficiency**
- Assembly is string joining, O(d) for d = document size; predictable, and the
  export mode uses no network by design.

**Potential improvements**
- Cache assembled export documents per (piece, version) — they're immutable
  once a version exists, so invalidation is trivial (never), at the cost of
  storage.

---

<a id="s4"></a>

## 4. Immersive Gallery / Exhibits ([immersive-gallery.js](public/assets/js/immersive-gallery.js))

<a id="s4-1"></a>

### 4.1 Mounted-artwork layout — `computeMountedArtworkLayout()`, `computeExhibitGridCenterY()`

- **Role:** Core — backs the layout step of the Immersive viewing pipeline.
- **Type:** Geometric computation, solved directly with no looping.
- **Language:** JavaScript
- **What it does:** Works out how big each artwork's frame is and where on the
  wall it hangs.
- **Logic:**
  - Take the artwork's aspect ratio and a layout profile.
  - Compute the frame's dimensions, its place on the wall, and the centre
    points the camera needs, all with plain arithmetic.
  - For grid layouts, derive each row and column's world coordinates from the
    counts.
- **Characteristics:**
  - Exact numbers in, exact numbers out.
  - Constant cost, and would port to any language unchanged.
- **Data Structures:**
  - Data Structure: **Hash Table**
  - Language: JavaScript
  - Type: Composite
  - *(the returned layout record — a fixed set of named measurements)*
- **Libraries:**
  - **None — vanilla JavaScript**: arithmetic only.
- **Complexity:**
  - Time — Total: O(1) — fixed arithmetic per call. It does not depend on the
    collection or grid size; an item's row and column indices are used as
    plain numbers. Simplified: **O(1)**.
  - Space — Total: O(1) — one fixed-size result. Simplified: **O(1)**.

<a id="s4-2"></a>

### 4.2 Camera auto-fit — `fitMountedGalleryCamera()`, `computeThreeAutoFitView()`

- **Role:** Core — used directly for gallery framing, and again by [§4.8](#s4-8) once
  it has isolated the subject.
- **Type:** Geometric optimisation, solved directly.
- **Language:** JavaScript
- **What it does:** Works out how far back the camera has to sit for the
  subject to fill the frame.
- **Logic:**
  - Take the subject's bounding size and the camera's vertical field of view.
  - Solve for the distance directly: `d = size / (2·tan(fov/2))`, scaled by a
    framing multiplier.
  - Take a separate branch for narrow screens, so a phone frames sensibly.
- **Characteristics:**
  - One closed-form solve — no searching or iteration.
- **Data Structures:**
  - Data Structure: **Hash Table**
  - Language: JavaScript
  - Type: Composite
  - *(the returned view record: position, target, and distance)*
- **Libraries:**
  - **Three.js**: supplies the camera and its field-of-view values.
- **Complexity:**
  - Time — Total: O(1) — one trigonometric solve plus a constant viewport
    check. Simplified: **O(1)**.
  - Space — Total: O(1). Simplified: **O(1)**.

<a id="s4-3"></a>

### 4.3 Keyboard/orbit navigation — `computeOrbitKeyboardMotion()`, `createKeyboardNavigation()`

- **Role:** Core — backs the navigation step of the Immersive viewing pipeline.
- **Type:** Vector arithmetic inside a fixed-timestep loop.
- **Language:** JavaScript
- **What it does:** Moves the camera through the room while arrow keys are
  held down.
- **Logic:**
  - Project the camera's forward direction onto the ground plane.
  - Derive a sideways direction from that, using a cross product.
  - Add up the contributions of whichever keys are currently held.
  - Scale by the movement speed, and move the camera and its orbit target
    together, once per frame.
  - Track held keys in a set updated on key down and key up, cleared when the
    window loses focus so a key cannot get stuck down.
- **Logic — why arrow keys only:** `disableAFrameWASD()` — here and in
  piece-runtime.js — switches off A-Frame's built-in `wasd-controls`. That
  keeps the letter keys free for the sonification piano ([§12](#s12)). The two
  keyboard consumers are separated by which keys they claim, rather than by
  which one has focus.
- **Characteristics:**
  - The held-key set can only contain the four arrow keys.
  - Clearing on blur is what prevents a key sticking down after tabbing away.
- **Data Structures:**
  - Data Structure: **Hash Table**
  - Language: JavaScript
  - Type: Composite
  - *(a `Set` of the keys currently held, tested with `.has()`)*
- **Libraries:**
  - **Three.js**: the vector arithmetic and the camera being moved.
- **Complexity:**
  - Time — Total: O(k) per frame for k = number of keys held, each a constant
    vector operation. Since k ≤ 4, this is **O(1)** per frame.
  - Space — Total: O(k) for the held-key set. Simplified: **O(1)**.

<a id="s4-4"></a>

### 4.4 Floor click-to-walk — `createFloorClickNavigation()`

- **Role:** Core — backs the click-to-move step of the Immersive viewing
  pipeline.
- **Type:** Ray casting — searching in 3D — plus an easing loop.
- **Language:** JavaScript
- **What it does:** Walks the camera over to wherever the visitor clicked on
  the floor.
- **Logic:**
  - Tell a click apart from a drag by how far the pointer travelled.
  - Cast a ray from the click, through the camera, at the floor mesh.
  - Treat the point it hits as a destination.
  - Move towards it a little each frame until close enough to stop.
- **Characteristics:**
  - The approach loop always terminates, because each frame closes a fixed
    fraction of the remaining distance until it is within the stopping
    threshold.
- **Data Structures:**
  - Data Structure: **Hash Table**
  - Language: JavaScript
  - Type: Composite
  - *(the destination vector held while the loop runs)*
- **Libraries:**
  - **Three.js**: `Raycaster` for the floor hit test, and the camera it moves.
- **Complexity:**
  - Time — Total: O(1) per click for the ray test, which checks one floor
    plane rather than walking the whole scene, plus O(f) frames of approach
    where f is set by distance divided by speed — not by scene size.
    Simplified: **O(f)** for the whole movement, **O(1)** per frame.
  - Space — Total: O(1) — one destination vector. Simplified: **O(1)**.

<a id="s4-5"></a>

### 4.5 Progressive live-render budgeting — `getProgressiveExhibitLiveBudget()`

- **Role:** Core — decides the budget k that [§4.7](#s4-7) then spends.
- **Type:** Greedy resource allocation.
- **Language:** JavaScript
- **What it does:** Decides how many artworks in a room can run live at once
  before the hardware struggles.
- **Logic:**
  - Pick k from the viewport width and whether static mode is on.
  - Everything beyond those k items stays a still texture.
- **Characteristics:**
  - Locally sensible rather than globally optimal — it spends the GPU on
    what is visible.
  - Chosen for feasibility: rendering everything live is not possible on real
    hardware, so a good-enough rule beats an exact one.
- **Data Structures:**
  - Data Structure: **None** — the result is a single number (**primitive**).
- **Libraries:**
  - **None — vanilla JavaScript**.
- **Complexity:**
  - Time — Total: O(1) — k comes from the viewport width and a flag by fixed
    arithmetic, never from the item count. Simplified: **O(1)**.
  - Space — Total: O(1). Simplified: **O(1)**.

<a id="s4-6"></a>

### 4.6 Presentation-surface letterboxing — `drawContainedIntoPresentationSurface()`

- **Role:** Core — used when drawing an artwork into a fixed frame, and when
  composing a saved PNG.
- **Type:** Geometric scaling — a "contain" fit.
- **Language:** JavaScript
- **What it does:** Fits an artwork inside a frame of a different shape
  without distorting it, filling the leftover edges with a flat colour.
- **Logic:**
  - Scale by `min(destW/srcW, destH/srcH)`, so the content fits both ways.
  - Centre the scaled content in the destination.
  - Fill the leftover margins with a background colour.
- **Characteristics:**
  - The artwork's proportions are never altered.
- **Data Structures:**
  - Data Structure: **Array**
  - Language: JavaScript
  - Type: Composite
  - *(the destination canvas's pixel buffer being drawn into)*
- **Libraries:**
  - **None — vanilla JavaScript**: Canvas 2D `drawImage` and `fillRect`.
- **Complexity:**
  - Time — Total: O(1) for the scale and centre arithmetic, plus O(P) for the
    draw itself where P = destination pixel count. That P is the canvas API's
    cost, not iteration in this algorithm. Simplified: **O(P)** in wall time,
    **O(1)** for the logic itself.
  - Space — Total: O(1) beyond the destination surface — no extra buffer is
    allocated. Simplified: **O(1)**.

<a id="s4-7"></a>

### 4.7 Greedy live-slot selection — `selectProgressiveExhibitSlots()`

- **Role:** Core — spends the budget [§4.5](#s4-5) decided, choosing which artworks
  run live.
- **Type:** Greedy selection, by sorting on weighted distance.
- **Language:** JavaScript
- **What it does:** Picks which artworks in the room are close enough to the
  viewer to be worth running live.
- **Logic:**
  - For each artwork-type item, compute the squared distance from its slot
    centre to the camera's target.
  - Weight the depth component down by ×0.35, because on a wall, being far
    to the side matters more than being far back.
  - Sort those distances ascending.
  - Take the first k, where k is [§4.5](#s4-5)'s budget, as the live set.
  - Ignore items that are not artworks, and items with no centre — they never
    compete for a slot.
- **Characteristics:**
  - The same camera target always produces the same selection.
  - It runs only when the selection is refreshed, not on every frame.
- **Data Structures:**
  - Data Structure: **Array**
  - Language: JavaScript
  - Type: Composite
  - *(the distance-tagged items being sorted — note this is a full sort, not a
    **Heap**; see [Data Structures § Heap](#heap))*
  - Data Structure: **Hash Table**
  - Language: JavaScript
  - Type: Composite
  - *(the returned `Set` of live positions, tested afterwards with `.has()`)*
- **Libraries:**
  - **None — vanilla JavaScript**: `Array.prototype.sort` and `Set`.
- **Complexity:**
  - Time — Total: O(n) to measure n items, plus O(n log n) to sort them all,
    even though only the first k are used. A partial sort or a heap could
    bring that to O(n log k); neither is implemented today.
    Simplified: **O(n log n)**.
  - Space — Total: O(n) for the distance-tagged array being sorted.
    Simplified: **O(n)**.

<a id="s4-8"></a>

### 4.8 Auto-fit subject isolation — `autoFitCamera()`

- **Role:** Core — decides what the camera should frame, then hands the
  answer to [§4.2](#s4-2) to position it.
- **Type:** Filtered spatial aggregation — a bounding-box union, with
  exclusion rules.
- **Language:** JavaScript
- **What it does:** Works out which parts of a generated 3D scene are the
  actual subject, so the camera frames the artwork rather than its sky or
  floor.
- **Logic:**
  - Walk the scene and union the world-space bounding boxes of the objects
    that plausibly *are* the subject.
  - Skip helpers, lights, cameras, and point objects.
  - Skip backface-only materials (`side === 1`), which usually means the
    inside of a sky-box.
  - Skip meshes whose lowercased name contains an environment word: sky,
    background, env, floor, ground, grid, dome, space, star.
  - Skip oversized geometry — anything 30 world units or more on any
    dimension, or 15 for planes.
  - Feed the surviving union's centre and size to `computeThreeAutoFitView`
    ([§4.2](#s4-2)), and derive the near and far planes from the resulting distance.
  - If the artwork already placed its own camera, only recentre the orbit
    target and leave the camera where it is.
- **Logic — the duplicated sibling:** a deliberately duplicated `autoFit()`
  lives in [piece-runtime.js](public/assets/js/piece-runtime.js) for the
  standalone artwork view. The two are held in step by
  [three-runtime-consistency.php](tests/three-runtime-consistency.php).
- **Characteristics:**
  - A heuristic, not an exact answer — name matching and size limits can
    misjudge an unusual scene.
  - It fails softly: a wrong exclusion changes the framing only, never what
    gets rendered.
- **Data Structures:**
  - Data Structure: **Tree**
  - Language: JavaScript
  - Type: Composite
  - *(the Three.js scene graph, walked with `scene.traverse()`)*
- **Libraries:**
  - **Three.js**: the scene graph, `Box3` bounding boxes, and the traversal.
- **Complexity:**
  - Time — Total: O(o) for o = number of objects in the scene — one walk,
    keeping a running bounding-box union, with constant-time exclusion tests
    per object (type check, name match against a fixed short word list, size
    threshold). Simplified: **O(o)**.
  - Space — Total: O(1) beyond the walk — it keeps a running minimum and
    maximum, not a list of every object. Simplified: **O(1)**.

<a id="s4-9"></a>

### 4.9 Art-piece HTML sanitization and proxy-canvas mounting — `sanitizeArtPieceHtml()`, `normalizeCmsMediaPath()`

- **Role:** Core — backs the artwork-mounting step of the Immersive viewing
  pipeline.
- **Type:** Recursive tree rewrite, with element and attribute allowlists.
- **Language:** JavaScript
- **What it does:** Strips an artwork's HTML down to only what is safe to put
  on a gallery wall, then paints the running artwork onto a texture the 3D
  scene can display.
- **Logic — sanitising:**
  - Walk the parsed document recursively.
  - Keep only `DIV` and `CANVAS` elements. Anything else is unwrapped in
    place, so its children survive but the element itself does not.
  - On the elements that survive, keep only `id`, `class`, `style`, `width`,
    `height`, and `data-*` attributes.
  - Scripts, event handlers, and every other route in are removed by the
    structure of the rule, not by looking for them.
- **Logic — mounting:**
  - Run the artwork inside a sandboxed `<iframe srcdoc>` or an offscreen host.
  - Repaint its output onto a 2D display canvas.
  - Let a `THREE.CanvasTexture` sample that canvas.
  - Rasterise SVG artworks by drawing them through a `data:image/svg+xml`
    image.
  - Require every media URL to match a same-origin CMS path
    (`normalizeCmsMediaPath()`) before it can be used as a texture.
- **Characteristics:**
  - Safe by construction: the output can only contain approved elements and
    attributes, because nothing else is ever copied across.
- **Data Structures:**
  - Data Structure: **Tree**
  - Language: JavaScript
  - Type: Composite
  - *(the parsed document, walked recursively — the recursion uses the
    language's own call stack, not a **Stack** of its own)*
- **Libraries:**
  - **None — vanilla JavaScript**: `DOMParser` and DOM traversal for the
    sanitising.
  - **Three.js**: `CanvasTexture`, which samples the display canvas.
- **Complexity:**
  - Time — Total: O(n) for n = number of nodes in the document — one
    recursive descent with constant-time allowlist checks per node. The
    per-frame repaint is separately O(P) in surface pixel count P, which is
    draw cost rather than sanitiser cost. Simplified: **O(n)** to sanitise
    once, **O(P)** per repainted frame.
  - Space — Total: O(n) for the rewritten document. Simplified: **O(n)**.

<a id="s4-10"></a>

### 4.10 3D model loading via instrumented runtime — GLTFLoader wiring

- **Role:** Core — the capability contract that lets generated code load 3D
  models without being allowed to fetch anything itself.
- **Type:** Capability injection — handing controlled tools to untrusted code.
- **Language:** JavaScript
- **What it does:** Gives generated artwork code a working 3D model loader,
  without giving it the ability to fetch whatever it likes.
- **Logic:**
  - Import Three.js and `GLTFLoader` as ES modules.
  - Attach the loader to the *instrumented* `THREE` object handed to
    generated code.
  - Generated code that passed its checks can then call
    `new THREE.GLTFLoader().load('/media/{id}', …)` without any `import` or
    `fetch` of its own, both of which remain banned.
  - Which model URLs are allowed at all is still decided by the allowlist
    check in [§3.1.1](#s3-1-1).
  - For offline downloads, substitute blob-URL module sources ([§3.3](#s3-3)), so the
    same code runs with no network at all.
- **Characteristics:**
  - Capabilities flow *to* code that has already been checked, never the
    other way round.
- **Data Structures:**
  - Data Structure: **Hash Table**
  - Language: JavaScript
  - Type: Composite
  - *(the instrumented `THREE` object — a named set of permitted capabilities)*
- **Libraries:**
  - **Three.js `GLTFLoader`**: performs the actual model fetch and parse.
- **Complexity:**
  - Time — Total: O(1) for the wiring, which happens once. Fetching and
    parsing a model is GLTFLoader's own cost — network time plus binary
    parsing — and not this algorithm's. Simplified: **O(1)**.
  - Space — Total: O(1) for the wiring. The loaded model's memory is the
    model's own size, which is unrelated to this algorithm.
    Simplified: **O(1)**.

<a id="s4-11"></a>

### 4.11 Collection slideshow suspension — `suspendPresentation()`, `resumePresentation()`

- **Role:** Core — backs the slideshow open and close steps of the Immersive
  viewing pipeline.
- **Type:** Resource-lifecycle state machine, using an epoch counter to
  invalidate stale work.
- **Language:** JavaScript
- **What it does:** Shuts the gallery wall down while a slideshow is open, so
  the browser is not running a room full of artworks and a slide at once —
  then brings it back exactly as it was.
- **Logic — opening:**
  - Move the wall from running to suspended.
  - Cancel its animation frame.
  - Increment a runtime epoch counter.
  - Release every live slot's runtime, before the slide's frame is created.
  - A slot that was still starting up finishes holding an older epoch, sees
    that, and throws its own result away.
- **Logic — closing:**
  - Restore the current still-image and live-slot budget.
  - Render one visible frame.
  - Restart the wall's loop, keeping the camera position and selection.
- **Characteristics:**
  - Opening or closing twice does no harm — the calls are safe to repeat.
  - A runtime or texture that finishes late cannot overwrite a newer wall.
  - This bounds how many WebGL contexts exist at once, rather than trusting a
    mobile browser to evict them.
- **Data Structures:**
  - Data Structure: **Hash Table**
  - Language: JavaScript
  - Type: Composite
  - *(the `activeRuntimes` map from slot position to its running artwork)*
- **Libraries:**
  - **Three.js**: the renderer and contexts being released and restored.
- **Complexity:**
  - Time — Total: O(k) for k = live slots being released or restored, which
    is bounded by [§4.5](#s4-5)'s budget rather than by the size of the exhibit.
    Simplified: **O(k)**, and since k is a small budgeted constant,
    effectively **O(1)**.
  - Space — Total: O(1) beyond the existing slot state — one epoch counter
    and one saved camera and selection snapshot. Simplified: **O(1)**.

<a id="s4-12"></a>

### 4.12 Active collection sound ownership — `bindWallAudioController()`

- **Role:** Core — decides which artwork in a collection is allowed to make
  sound at any moment.
- **Type:** Selection-driven controller dispatch, preserving the visitor's
  own setting across handovers.
- **Language:** JavaScript
- **What it does:** Makes sure exactly one artwork in a collection is
  producing sound at a time, and that the visitor's mute choice survives every
  handover between them.
- **Logic:**
  - While browsing the wall, proximity picks which artwork owns the sound.
  - When a slideshow opens, save who owned it, and give the displayed slide
    ownership instead.
  - Prev and Next hand ownership to the newly displayed work — including
    still-wall Three.js and A-Frame works.
  - Closing the slideshow restores the proximity owner from before.
  - Every handover disposes of the previous controller, creates at most one
    replacement, and reapplies the visitor's collection-level mute choice.
  - A silent artwork owns no controller, but must never clear that mute
    choice, so sound stays armed for the next work that has any.
  - Room hand-tracking has its own separate silent owner, so whether an
    artwork has sound cannot decide whether hand navigation can start.
- **Characteristics:**
  - At most one sound controller is alive at any moment.
  - The visitor's mute choice belongs to the collection, not to any one
    artwork in it.
- **Data Structures:**
  - Data Structure: **Hash Table**
  - Language: JavaScript
  - Type: Composite
  - *(the saved owner record kept while a slideshow is open)*
- **Libraries:**
  - **Tone.js**: the sound engine each controller drives ([§12.3](#s12-3)).
- **Complexity:**
  - Time — Total: O(1) per handover — dispose the old controller, build at
    most one replacement, reapply the stored mute flag. None of this depends
    on collection size. Simplified: **O(1)**.
  - Space — Total: O(1) — exactly one live controller, plus one saved record
    of the previous owner. Simplified: **O(1)**.

### Recipe Overview — Immersive viewing pipeline

This recipe empowers visitors to walk through the artwork as a 3D gallery
rather than scroll past flat thumbnails. It exists to present the work as an
exhibition experience while staying responsive on ordinary devices: it arranges
pieces on virtual walls, frames them with the camera, keeps only the nearest
few running live to protect performance, and lets people move around with
keyboard, pointer, or device tilt.

### Recipe Pseudocode — Immersive viewing pipeline

```
RECIPE Immersive.View
INPUT   artwork/exhibit data (code, media, rows × cols), viewport size,
        input devices, and optionally an encoded camera position from a
        shared link
OUTPUT  an interactive 3D gallery; on request, a PNG snapshot or a
        shareable encoded camera position

STEP 1 — STAGE-SETUP            // build the room, online or offline
  Uses:   the environment (live site | offline download)
  runtime ← load(live ? from the CDN : from embedded blob-URL modules)
  stage   ← create the Three.js stage and its toolbar
  NEXT: STEP 2 (passing stage)

STEP 2 — LAYOUT                 // where every artwork hangs; O(1) per item
  Uses:   aspect ratios, rows × cols, layout profile, viewport (from INPUT)
  IF the viewport is narrow THEN profile ← compact ELSE profile ← standard
  positions ← { frame sizes     ← from each aspect ratio;
                wall coordinates ← row by row;
                camera centres   ← from the row counts }
  NEXT: STEP 3 (passing positions)

STEP 3 — CAMERA-FIT             // frame it, or restore a shared view
  Uses:   subject bounds (from STEP 2), field of view, encoded camera
          position (from INPUT)
  pose ← auto-fit:  d = size / (2·tan(fov/2)) × framing multiplier
  IF an encoded camera position was supplied THEN
     pose ← sanitize(that position)   // every value clamped, so a crafted
                                      // link cannot put the camera at
                                      // nonsense coordinates
  END IF
  NEXT: STEP 4 (passing pose)

STEP 4 — RENDER-BUDGET          // only the nearest few run live
  Uses:   viewport width, static-mode flag (from INPUT), items (from STEP 2)
  k ← live_budget(viewport width, static mode)          // §4.5
  the nearest k items → live interactive canvases       // §4.7: sort by
                                                        // weighted distance,
                                                        // take the first k
  everything else     → still textures
  NEXT: STEP 5 (passing each item's render mode)

STEP 5 — INTERACTION-LOOP       // one pass per frame, while the page is open
  Uses:   input devices, render modes (from STEP 4)
  WHILE the page is open DO
     AT THE SAME TIME           // independent sources of input
        BRANCH A (keyboard):
           IF the event target is a form field THEN IGNORE  // typing is not
                                                            // moving
           IF the window lost focus THEN clear the held-key set
                                                            // no stuck keys
           motion ← sum of the held-key vectors (forward along the ground
                    plane, sideways by cross product)
        BRANCH B (pointer):
           IF the pointer travelled past the threshold THEN orbit only
           ELSE walk_target ← raycast(click → floor mesh)
        BRANCH C (gyroscope):
           IF permission was granted THEN camera ← device orientation
           // otherwise this branch never activates
        BRANCH D (sound — optional, full algorithm in §12):
           IF this version has sonic params AND the visitor enabled sound THEN
              motion_delta ← camera.position − last frame's position
              Tone.js ← map(motion_delta) per {tempo, scale, instrument}
           // Reads the SAME per-frame motion as branches A, B and C — it
           // listens, it does not track separately. Blocked until the
           // visitor gesture that browsers require; otherwise silent. The
           // regular /pieces/{id} view runs this same mapping in its own
           // frame, with the enabling gesture relayed by postMessage (§12).
     END
     apply motion
     ease the camera towards walk_target UNTIL it is close enough
     render
     IF the visitor asks for a snapshot THEN NEXT: STEP 6
  END WHILE

STEP 6 — CAPTURE                // on demand; returns to the loop either way
  Uses:   the live canvas
  REPEAT
     visible ← hasVisiblePixels(canvas)
  UNTIL visible OR the retry cap is reached
     // hasVisiblePixels lives in public-piece-download.js (§3.3.1) and is
     // shared here
  IF visible THEN
     download( letterbox(canvas) )
     NEXT: STEP 5
  ELSE
     report the failure — never save a blank image
     NEXT: STEP 5
  END IF
```

### Recipe Instructions — Immersive viewing pipeline

1. The 3D gallery loads its viewing software and sets up the stage.
2. It calculates where each artwork hangs on the wall based on the artwork's
   shape and the grid size, adjusting the arrangement for small screens.
3. It positions the camera to frame the art. If the visitor arrived through a
   shared link that carries a saved viewpoint, that viewpoint is used — after
   being checked for sensible values.
4. To keep things running smoothly, only the nearest few artworks are shown
   "live"; the rest are shown as still images.
5. While the visitor is in the gallery, the system continuously responds to
   their keyboard, mouse or touch, and (if permission is granted) device tilt
   to move the camera around — ignoring keystrokes typed into text boxes and
   preventing keys from getting stuck.
6. If the visitor asks to save a picture, the system waits for the scene to be
   visible, then downloads it (or reports a failure if the scene is blank),
   and returns them to the gallery.

### Recipe Diagram — Immersive viewing pipeline

![Immersive Viewing Pipeline Diagram](diagrams/immersive_viewing_pipeline.png)

### Analysis — Immersive viewing pipeline

**Edge cases**
- Sketches written as ES modules cannot be parsed by `resolveSketchFactory`,
  so those run through the sandboxed-frame and proxy-canvas path instead —
  the wall-animation pattern.
- On a device with no gyroscope permission, that input branch simply never
  activates.
- Browsers block sound until the visitor interacts, so branch D stays silent
  until they tap "enable sound". Tone.js loads only at that point, and if
  that load fails, rendering is unaffected — the same fail-open shape as the
  gyroscope gate. Focus handling, offline parity, and the full mapping are
  covered in [§12](#s12).
- Typing in a form field is ignored, and losing window focus clears the held
  keys, so the camera never moves by accident and keys never stick.
- Toolbar controls: PNG capture is a standalone, always-visible screenshot
  button (`screenshot_action` in immersive-chrome.php). Live artwork surfaces
  pair it with a ZIP menu holding the downloader's Keyboard and Hand-tracking
  choices from [§3.3.4](#s3-3-4), plus an explicit final download action. Already-
  downloaded surfaces offer PNG only. Both controls sit upper-left, respect
  the device's safe area, and stay put when the regular view goes fullscreen.

**Failure points**
- *Contained, per item:* if WebGL loses its context, or one artwork's code
  throws, that item shows its error placeholder and the rest of the wall
  keeps rendering.
- *Fail-closed* (it stops rather than guessing): a canvas still blank at
  capture time exhausts the readiness poll
  and reports failure rather than downloading an empty image.

**Efficiency**
- Layout and camera arithmetic are O(1) and solved directly — no iteration,
  and no layout thrash.
- Frame cost is dominated by the k live canvases, which is exactly what the
  greedy budget bounds. Event handlers are O(1).

**Potential improvements**
- Make the live budget dynamic: promote/demote items as the camera moves
  (distance-sorted priority queue) rather than fixing k at load; smoother
  close-up experience, adds texture-swap churn. If added, give [§4.7](#s4-7)'s
  selection hysteresis (a promote threshold tighter than the demote
  threshold) so items near the budget boundary don't thrash between live
  and static as the camera drifts.
- Use measured frame time (not just viewport width) to size k — adapts to
  weak GPUs on large screens; needs a warm-up sampling window.
- OffscreenCanvas for live items where supported, moving piece rendering off
  the main thread; browser-support-gated.

---

<a id="s5"></a>

## 5. Collections (downloads / bundling)

<a id="s5-1"></a>

### 5.1 Bundle assembly — `collection_export_bundle()`, `collection_export_build_manifest()` ([piece-render.php](public/app/helpers/piece-render.php))

- **Role:** Core — backs the Collection download pipeline recipe.
- **Type:** Divide-and-combine document generation.
- **Language:** PHP
- **What it does:** Packages a whole collection of artworks into one download
  that runs on its own, with no internet connection.
- **Logic:**
  - Break the download into independent parts: the manifest, the README, each
    item's payload (`collection_export_items_payload()`), the runtime files,
    and the media assets.
  - Build each part separately.
  - Combine them all into a single archive.
  - Rewrite media URLs to point inside the bundle, using the same resolver
    pattern as [§3.3](#s3-3).
- **Characteristics:**
  - The same collection always produces the same bundle.
  - The output must run standalone with no network — that requirement is the
    whole point of the algorithm.
  - Unlike the single-artwork path ([§3.3.2](#s3-3-2)), a media reference that cannot be
    resolved becomes a placeholder here rather than stopping the download.
    That difference is deliberate: one missing asset should not cost a
    visitor the entire collection.
- **Data Structures:**
  - Data Structure: **List**
  - Language: PHP
  - Type: Composite
  - *(the items, and the files gathered for the archive)*
  - Data Structure: **Hash Table**
  - Language: PHP
  - Type: Composite
  - *(the manifest, mapping each bundle path to what belongs there)*
- **Libraries:**
  - **None — vanilla PHP**: `ZipArchive` (built in) writes the archive.
- **Complexity:**
  - Time — Total: O(i·(p + m)) for i items, each costing O(p) to generate its
    payload and O(m) to resolve its media references ([§3.3.2](#s3-3-2)'s per-item cost),
    plus O(f) for the fixed runtime and README files, which do not depend on
    item count. Simplified: **O(i·(p + m))** — linear in collection size.
  - Space — Total: O(i·(p + m)) — every item's payload and media are held in
    memory during assembly, before the archive is written.
    Simplified: **O(i·(p + m))**.

<a id="s5-2"></a>

### 5.2 Exhibit-wall grid in exports — `collection_export_document()`

- **Role:** Helper — supports [§5.1](#s5-1) "Bundle assembly", laying the downloaded
  collection out as a gallery wall.
- **Type:** Grid layout, filled row by row.
- **Language:** PHP
- **What it does:** Decides where each artwork sits on the wall of a
  downloaded collection.
- **Logic:**
  - Give each item a `(row, col)` position, filling row by row across a
    `rows × cols` wall.
  - Mount them through the shared immersive runtime ([§4](#s4)), rather than a
    separate one built for downloads.
- **Characteristics:**
  - Reusing the immersive runtime is what keeps a downloaded collection
    behaving like the live one.
- **Data Structures:**
  - Data Structure: **Array**
  - Language: PHP
  - Type: Composite
  - *(the assigned positions, one per item)*
- **Libraries:**
  - **None — vanilla PHP**: index arithmetic only.
- **Complexity:**
  - Time — Total: O(i) for i items, one constant-time position calculation
    each. Simplified: **O(i)**.
  - Space — Total: O(i) for the assigned positions. Simplified: **O(i)**.

### Recipe Overview — Collection download pipeline

This recipe empowers an admin or visitor to download a whole curated collection
as a single offline archive. It exists so that a grouping of works can be
shared or preserved as one unit: it packages every item and its media, rewrites
links to point inside the archive, bundles in the viewing software plus a
plain-language README, and produces one file that reproduces the gallery wall
with no internet connection.

### Recipe Pseudocode — Collection download pipeline

```
RECIPE Collection.Export
INPUT   the collection record, its ordered items (artworks with their
        current versions, and/or media assets), and options
        (rows × cols, starting camera position)
OUTPUT  a standalone archive that recreates the gallery wall offline

STEP 1 — ITEM-PAYLOADS          // gather what each item needs to run
  Uses:   items[] (from INPUT)
  FOR EACH item IN items[] DO   // items do not depend on one another
     IF item is an artwork THEN
        payload ← {engine, code, generation mode}
     ELSE                       // item is a media asset
        payload ← {resolved asset URL}
     END IF
     payloads[] += payload
  END FOR
  NEXT: STEP 2 (passing payloads[])

STEP 2 — MEDIA-REWRITE          // point every reference inside the bundle
  Uses:   payloads[] (from STEP 1)
  FOR EACH payload IN payloads[] DO
     rewrite every cms-media: reference and /media/ URL to a path inside
       the bundle
     IF a reference cannot be resolved THEN
        keep a placeholder path   // one bad reference must never cost the
                                  // visitor the whole collection
     END IF
     add the referenced files to the queue of things to include
  END FOR
  NEXT: STEP 3 (passing payloads[], media_queue)

STEP 3 — BUILD-PARTS            // four independent pieces of the bundle
  Uses:   payloads[], media_queue (from STEP 2)
  AT THE SAME TIME              // each reads STEP 2's output; none waits
     BRANCH A (runtime):  copy the immersive runtime source files in
     BRANCH B (document): doc ← the wall document, filled row by row as
                          (row, col), plus its scripts
                          IF there are fewer items than cells THEN leave the
                          remaining cells empty
     BRANCH C (manifest): list every file the bundle will contain
     BRANCH D (readme):   write the README, noting that this is a snapshot
  END
  NEXT: STEP 4 (passing {runtime, doc, manifest, readme})

STEP 4 — ARCHIVE                // combine everything into one file
  Uses:   all the parts (from STEP 3), and the queued media (from STEP 2)
  archive ← combine(parts + media), named after the collection's slug
  RETURN archive
```

### Recipe Instructions — Collection download pipeline

1. The system gathers the collection's items in order (artworks and/or media).
2. Each item is turned into a self-describing package: artworks keep their
   code, and media keep their file links.
3. Every image link is rewritten to point inside the download, and the
   referenced files are gathered. If a file cannot be found, a placeholder
   link is kept, so one missing file does not break the whole download.
4. In parallel, the system copies the viewing software, builds a single
   gallery-wall page (leaving blanks if there are fewer items than wall slots),
   lists all included files, and writes a plain-language README.
5. Everything is combined into one downloadable archive named after the
   collection.

### Recipe Diagram — Collection download pipeline

![Collection Download Pipeline Diagram](diagrams/collection_download_pipeline.png)

### Analysis — Collection download pipeline

**Edge cases**
- A collection mixing artworks and plain media is handled by the two
  branches in STEP 1.
- If there are fewer items than grid cells, the remaining wall positions
  stay empty.
- A media reference that cannot be resolved keeps a placeholder path, so one
  bad reference never costs the visitor the whole bundle.

**Failure points**
- *Inherent to snapshots:* the bundle captures artwork versions as they were
  at download time. Later edits do not reach it, which the README says
  plainly.
- *Unbounded input:* the archive grows in step with the media it contains,
  and the assembly step imposes no cap, so the real limit is whatever the
  server allows in one response.

**Efficiency**
- Cost is O(i + b) for i items and b total media bytes. STEP 3's
  simultaneous branches are logical rather than actual today — execution is
  sequential — but the structure shows nothing would prevent running them
  concurrently.
- Peak memory is the size of the finished archive.

**Potential improvements**
- Stream the archive to the client (chunked zip) instead of building it fully
  in memory — removes the size ceiling; needs a streaming zip writer.
- Deduplicate media: a file referenced by several pieces stored once and
  referenced by path — a pure size win.
- Include a "re-export latest" link in the README pointing back to the
  collection URL, softening the snapshot-staleness caveat.

---

<a id="s6"></a>

## 6. Comments & Reactions

<a id="s6-1"></a>

### 6.1 Comment retrieval and shaping — [Comment.php](public/app/models/Comment.php)

- **Role:** Core — backs the read steps of the Comment lifecycle pipeline.
- **Type:** Indexed lookup, then a linear mapping.
- **Language:** PHP
- **What it does:** Fetches the comments for one post or artwork and reshapes
  them into the fixed form the public API returns.
- **Logic:**
  - `commentsFor(itemType, itemId)` selects the matching comments through an
    index, already ordered by time — the ordering is the database's job, not
    this code's.
  - `toApiPayloadList()` walks the returned rows once and maps each into a
    fixed public shape.
- **Characteristics:**
  - Sorting is delegated to the database's index rather than done in PHP.
  - The fixed output shape is what makes the API's response predictable.
- **Data Structures:**
  - Data Structure: **List**
  - Language: PHP
  - Type: Composite
  - *(the returned comments, in time order)*
- **Libraries:**
  - **PDO** (built into PHP): the indexed, ordered query.
- **Complexity:**
  - Time — Total: O(log R + c) — an indexed seek over R total comment rows,
    then an ordered scan and mapping of the c comments returned.
    Simplified: **O(c)** — once the index has narrowed the seek, the returned
    set dominates.
  - Space — Total: O(c) for the shaped result. Simplified: **O(c)**.

<a id="s6-2"></a>

### 6.2 Ownership check — `comment_belongs_to_current_actor()` ([auth.php](public/app/helpers/auth.php))

- **Role:** Helper — supports [§6.3](#s6-3) "Soft-delete / restore lifecycle" and the
  edit path, deciding whether the current visitor may act on a comment.
- **Type:** Predicate — a yes-or-no decision.
- **Language:** PHP
- **What it does:** Decides whether the person currently signed in is the
  author of a given comment.
- **Logic:**
  - Work out who the current actor is from whichever session exists — admin
    or member, since sign-in is site-wide here.
  - Compare that identity against the comment's stored author fields.
  - Return a plain yes or no.
- **Characteristics:**
  - One unambiguous boolean answer, with no middle case.
  - Because sign-in is site-wide, an admin session satisfies this check
    without a second login.
- **Data Structures:**
  - Data Structure: **Hash Table**
  - Language: PHP
  - Type: Composite
  - *(the session, read by key)*
- **Libraries:**
  - **None — vanilla PHP**: session access and field comparison.
- **Complexity:**
  - Time — Total: O(1) — one session lookup and a fixed number of field
    comparisons. Simplified: **O(1)**.
  - Space — Total: O(1). Simplified: **O(1)**.

<a id="s6-3"></a>

### 6.3 Soft-delete / restore lifecycle — `softDelete()` / `restore()` / trash queries

- **Role:** Core — backs the delete and restore steps of the Comment
  lifecycle pipeline.
- **Type:** State-machine transition between two states, active and trashed.
- **Language:** PHP
- **What it does:** Makes deleting a comment reversible, by marking it as
  deleted rather than actually removing it.
- **Logic:**
  - Represent the two states with a single `deleted_at` timestamp: empty
    means active, set means trashed.
  - `softDelete()` sets it; `restore()` clears it.
  - Every read path filters on that column, so a trashed comment simply stops
    appearing.
- **Characteristics:**
  - Nothing is destroyed, so any deletion can be undone.
  - This is what satisfies the project's rule against irreversible removal.
- **Data Structures:**
  - Data Structure: **None** — the state is one timestamp column
    (**primitive**).
- **Libraries:**
  - **PDO** (built into PHP): the single-row update, and the filtered reads.
- **Complexity:**
  - Time — Total: O(1) for the single-row timestamp change. Listing the trash
    costs O(log R + c), the same indexed-filter pattern as [§6.1](#s6-1).
    Simplified: **O(1)** per transition.
  - Space — Total: O(1) — no storage beyond the existing timestamp column.
    Simplified: **O(1)**.

### Recipe Overview — Comment lifecycle pipeline

This recipe empowers logged-in users to discuss the site's items and empowers
admins to moderate that discussion. It exists to enable conversation while
keeping control and safety: anyone may read, only signed-in people may post,
authors and admins may edit or remove, and "deleting" only hides a comment so
it can be restored — with permanent removal reserved for the admin trash.

### Recipe Pseudocode — Comment lifecycle pipeline

```
RECIPE Comments.Lifecycle
INPUT   the actor's session (admin OR site member — sign-in is site-wide),
        the comment text, and the target (itemType, itemId)
OUTPUT  an ordered, shaped comment list per item, and a reversible trash
        state

STEP 1 — RESOLVE-ACTOR          // who is doing this, if anyone
  Uses:   whichever session exists
  actor ← resolve(session)
  IF actor is null THEN
     STOP: "write path refused"   // reading (STEP 3) stays open to everyone
  ELSE
     // what the caller asked for decides which path runs next:
     NEXT: STEP 2 (create)  OR  STEP 4 (edit / delete), passing actor
  END IF

STEP 2 — INSERT                 // save a new comment
  Uses:   actor (from STEP 1), text and target (from INPUT)
  row ← store(content, credited to actor, target, timestamp)
  NEXT: STEP 3                   // the row is now visible to readers

STEP 3 — READ                   // public; needs no actor at all
  Uses:   itemType, itemId
  rows[] ← SELECT WHERE deleted_at IS NULL, ordered by time by the database
  RETURN map(rows[] → the FIXED public shape)
         // only the intended fields ever leave

STEP 4 — AUTHORIZE-MUTATION     // may this actor change this comment?
  Uses:   actor (from STEP 1), the comment's author fields
  IF actor is the author OR actor is an admin THEN
     NEXT: STEP 5 (passing the requested change)
  ELSE
     STOP: "refused"
  END IF

STEP 5 — MUTATE                 // the state machine: active ⇄ trashed
  Uses:   the requested change (from STEP 4)
  CASE change OF
     edit:       updateContent()
                 RETURN
     softDelete: set deleted_at
                 RETURN          // now hidden from every STEP 3 read
     restore:    clear deleted_at
                 RETURN          // comes back EXACTLY as it was
     hardDelete: permanently delete (admin trash only)
                 RETURN          // IRREVERSIBLE — the only such transition
                                 // anywhere in this pipeline
  END CASE
```

### Recipe Instructions — Comment lifecycle pipeline

1. Someone tries to comment. The system identifies who they are from their
   login (admin or regular user). If they are not logged in, they cannot post
   — but anyone can still read.
2. To post, their comment is saved with their name, the item it belongs to,
   and the time.
3. To read, the system fetches all non-deleted comments for that item in time
   order and returns only the intended public fields.
4. To edit or delete, the system checks that the person is either the
   comment's author or an admin; otherwise it refuses.
5. Editing updates the text; "delete" simply hides the comment (and can be
   undone by restoring it); only a permanent delete from the admin trash is
   irreversible.

### Recipe Diagram — Comment lifecycle pipeline

![Comment Lifecycle Pipeline Diagram](diagrams/comment_lifecycle_pipeline.png)

### Analysis — Comment lifecycle pipeline

**Edge cases**
- If an author's account is deleted later, the comment still displays, from
  the attribution stored on it at the time.
- Restoring a trashed comment brings it back exactly as it was, because the
  change only ever touched `deleted_at`.

**Failure points**
- *Fail-open* (it degrades and keeps going): on a fresh deployment with no
  comments table, the memoized
  `tableExists()` probe makes the feature degrade to "no comments"
  (empty-database convention), no crash.
- Hard delete is the one irreversible transition and is reachable only
  through the admin trash.

**Efficiency**
- A read is one indexed query plus an O(c) mapping over the c comments
  returned. A write touches one row.
- The memoized existence probe costs at most one query per request.

**Potential improvements**
- Paginate STEP 3 for heavily-commented items (currently bounded only by
  item popularity); straightforward LIMIT/OFFSET or keyset pagination.
- Cache the shaped payload list per item with invalidation on STEP 2/5 —
  worth it only if comment reads dominate.
- Aggregate reactions in SQL (GROUP BY) rather than shaping in PHP if counts
  become hot.

---

<a id="s7"></a>

## 7. Content Management (shared by Blog, Pieces, Pages, Exhibits, Collections)

<a id="s7-1"></a>

### 7.1 Slug generation with collision probing — `slugify()`, `unique_*_slug()` ([slugify.php](public/app/helpers/slugify.php))

- **Role:** Core — backs the Path Slug pipeline recipe, and is the shared
  slug algorithm behind [§2.3](#s2-3) and every other content type with a web address.
- **Type:** Normalisation, then brute-force probing for a free name.
- **Language:** PHP
- **What it does:** Turns a title into a clean web address, and makes sure no
  two records ever claim the same one.
- **Logic:**
  - Lowercase the title.
  - Remove anything that is not a letter, number, space, or hyphen, using
    Unicode character classes so accented letters survive correctly.
  - Collapse runs of separators into a single `-`.
  - Try `base` against the table. If taken, try `base-2`, then `base-3`, and
    so on until one is free.
  - When editing an existing record, ignore its own row, so a record does not
    collide with itself.
- **Characteristics:**
  - It stops at the first gap, so k prior collisions cost k+1 checks.
  - The same title and database state always give the same answer.
  - Brute force is a deliberate choice: collision counts are tiny in
    practice, and anything cleverer would cost more than it saved.
- **Data Structures:**
  - Data Structure: **Array**
  - Language: PHP
  - Type: Composite
  - *(the string being normalised — a sequence of characters)*
- **Libraries:**
  - **None — vanilla PHP**: `preg_replace` with Unicode classes for
    normalising.
  - **PDO** (built into PHP): the indexed existence check per probe.
- **Complexity:**
  - Time — Total: O(s) to normalise a title of length s, plus O(k) probe
    queries for k prior collisions on that base, each an indexed existence
    check costing O(log R) over R rows. Simplified: **O(s + k)** — and k is
    almost always 0.
  - Space — Total: O(s) for the normalised string. Simplified: **O(s)**.

<a id="s7-2"></a>

### 7.2 Manual reordering — `reorder_shift_position()` ([reorder.php](public/app/helpers/reorder.php))

- **Role:** Core — backs the Content Reordering pipeline recipe.
- **Type:** Remove and reinsert — one insertion step, applied once.
- **Language:** PHP
- **What it does:** Moves one item to a new position in a hand-ordered list,
  and renumbers the rest so the ordering stays clean.
- **Logic:**
  - Load every active id in its current order.
  - Clamp the requested position into the valid range `[0, n−1]`.
  - Remove the moved id, and reinsert it at the new index.
  - Rewrite every `sort_order` as sequential integers from 0 to n−1.
- **Characteristics:**
  - Rewriting all positions also repairs any ordering that had drifted, so
    the list is left tidy even if it was not before.
  - After every call, the positions are a clean run with no gaps and no
    duplicates.
- **Data Structures:**
  - Data Structure: **Array**
  - Language: PHP
  - Type: Composite
  - *(the ids in order, spliced in memory before being written back)*
- **Libraries:**
  - **PDO** (built into PHP): the read, and the row updates.
- **Complexity:**
  - Time — Total: O(n) across n active rows — load, splice, and rewrite
    `sort_order`, which is one write per row. Simplified: **O(n)**.
  - Space — Total: O(n) for the in-memory list of ids. Simplified: **O(n)**.

<a id="s7-3"></a>

### 7.3 Upload validation — `upload_media()` ([upload.php](public/app/helpers/upload.php))

- **Role:** Core — backs the Content Upload pipeline recipe.
- **Type:** A validation chain — checks in sequence, stopping at the first
  failure.
- **Language:** PHP
- **What it does:** Decides whether an uploaded file is one this site accepts,
  and stores it if so.
- **Logic:**
  - Work out the file's *actual* type by reading its contents, never trusting
    the type the browser claimed.
  - Check that type against an allowlist.
  - Enforce a maximum size in bytes.
  - Move it into storage under a generated name.
  - Stop at the first check that fails, and report exactly which one.
- **Logic — the 3D model branch (`upload_model_media()`):**
  - GLTF and GLB are the one case where reading the contents does not
    identify the format: `.glb` reads as `application/octet-stream` and
    `.gltf` as JSON or plain text.
  - So these are routed by **file extension** against `ALLOWED_MODEL_EXT`,
    then stored under a canonical `model/*` type.
  - This is the same allowlist decision, keyed differently, and only because
    the sniffed type genuinely cannot tell these formats apart.
  - GLTF and GLB only. OBJ is deliberately unsupported, because it normally
    needs companion `.mtl` and texture files that this single-file flow
    cannot carry.
  - Cap: 64 MB. Gated on the `media_models` feature flag.
- **Logic — the audio branch:**
  - mp3, ogg, and wav go through the normal content-sniffed allowlist, since
    audio formats identify themselves reliably where models do not.
  - Cap: 32 MB. Gated on the `media_audio` feature flag.
  - These feed the sonification ambient sample ([§12.7](#s12-7)).
- **Characteristics:**
  - Trusting content over the browser's claim is what stops a renamed file
    slipping through.
  - Stopping at the first failure gives a specific error rather than a vague
    one.
- **Data Structures:**
  - Data Structure: **Hash Table**
  - Language: PHP
  - Type: Composite
  - *(the allowlist mapping each accepted type to how it is stored)*
- **Libraries:**
  - **None — vanilla PHP**: `finfo` for content sniffing, and the filesystem
    move.
- **Complexity:**
  - Time — Total: O(b) for b = header bytes sniffed, which is a small fixed
    read rather than the whole file, plus O(1) for the allowlist and size
    checks, plus O(F) for the final move of a file of size F — filesystem
    cost, not algorithmic. Simplified: **O(F)** in wall time, dominated by
    the move; **O(1)** for the decision logic itself.
  - Space — Total: O(b) for the sniff buffer. The file is streamed, never
    held in memory twice. Simplified: **O(1)**.

<a id="s7-4"></a>

### 7.4 Navigation feature-gating — `ah_navigation_apply_feature_gating()` ([navigation.php](public/app/helpers/navigation.php))

- **Role:** Core — decides which navigation links a given deployment shows.
- **Type:** Filtering — one pass with a test per item.
- **Language:** PHP
- **What it does:** Hides navigation links that point at features this
  particular deployment has switched off.
- **Logic:**
  - Walk the navigation items.
  - Drop any whose route maps to a disabled feature flag
    ([features.php](public/app/helpers/features.php)).
  - On an empty database, fall back to a built-in generic set, so a brand-new
    deployment still renders sensible navigation.
- **Characteristics:**
  - The empty-database fallback is what lets this codebase be duplicated to a
    new deployment and still work before any content exists.
- **Data Structures:**
  - Data Structure: **List**
  - Language: PHP
  - Type: Composite
  - *(the navigation items, filtered in order)*
  - Data Structure: **Hash Table**
  - Language: PHP
  - Type: Composite
  - *(the feature-flag lookup, checked once per item)*
- **Libraries:**
  - **None — vanilla PHP**.
- **Complexity:**
  - Time — Total: O(n) for n navigation items — one pass, with a
    constant-time flag lookup each. Simplified: **O(n)**.
  - Space — Total: O(n) for the filtered result. Simplified: **O(n)**.

### Recipe Overview — Path Slug pipeline

This recipe gives every page, post, or item a clean, readable, and permanent
web address derived from its name. It exists so that URLs are human-friendly and
never collide: it strips a name down to a safe form and, if that address is
already taken, appends a number until it finds a free one — while leaving an
item's existing address untouched when it is re-saved.

### Recipe Pseudocode — Path Slug pipeline

```
RECIPE ContentMgmt.Slug
INPUT   a human-entered name (any Unicode); plus the record's own id when
        editing
OUTPUT  a unique, URL-safe slug — this becomes a PUBLIC URL, so under Rule 5
        it is permanent and never regenerated afterwards

STEP 1 — NORMALIZE              // turn a title into address-safe text
  Uses:   name (from INPUT)
  base ← name
         lowercased
         then stripped of everything but letters, numbers, spaces and
           hyphens (using Unicode classes, so accented letters survive)
         then with runs of spaces, underscores and hyphens collapsed to a
           single '-'
         then trimmed of leading and trailing hyphens
  NEXT: STEP 2 (passing base)

STEP 2 — PROBE                  // find the first name nobody else has
  Uses:   base (from STEP 1), the record's own id (from INPUT)
  candidate ← base
  i ← 2
  WHILE candidate already exists for a DIFFERENT record DO
     candidate ← base + '-' + i
     i ← i + 1
  END WHILE                     // k collisions cost k+1 checks
  RETURN candidate              // its own id is excluded, so re-saving a
                                // record keeps the slug it already had
```

### Recipe Instructions — Path Slug pipeline

1. Someone enters a name for a page, post, or other item.
2. The system converts it to a clean web address: made lowercase, reduced to
   letters, numbers, and hyphens, with spaces turned into hyphens and stray
   hyphens trimmed off the ends.
3. It checks whether that address is already taken by a different item. If it
   is, it tries the same address with "-2", then "-3", and so on until it
   finds a free one.
4. The free address is used. (When editing an existing item, that item's own
   address does not count as "taken," so saving again keeps it.)

### Recipe Diagram — Path Slug pipeline

![Path Slug Pipeline Diagram](diagrams/path_slug_pipeline.png)

### Analysis — Path Slug pipeline

**Edge cases**
- A name made entirely of characters that get stripped — punctuation only —
  normalises to an empty base. The probe still runs, but the result is a
  degenerate slug. In practice the admin form's required-name check is what
  prevents this.

**Failure points**
- *Race:* probing and then inserting is not one atomic action, so two
  simultaneous saves of the same name can collide. The database's unique
  index is the backstop, which turns that race into a visible save error
  rather than two records sharing a URL.

**Efficiency**
- One query per probe. Collisions are rare, so the expected cost is a single
  query.

**Potential improvements**
- Close the race properly: attempt the INSERT and on duplicate-key error
  increment and retry (probe-by-insert) — atomicity without locks; slightly
  more complex error handling.
- Single-query probe: SELECT all slugs `LIKE 'base%'` once and pick the
  first gap in memory — k collisions in 1 query instead of k+1.

### Recipe Overview — Content Upload pipeline

This recipe empowers users to add images and videos to the site safely. It
exists to accept media while keeping the site secure: it reports precisely what
went wrong when an upload fails, identifies a file's true type by inspecting its
contents rather than trusting its name, rejects anything not on the allowed
list or over the size limit, and returns a stable web address for what it
stores.

### Recipe Pseudocode — Content Upload pipeline

```
RECIPE ContentMgmt.Upload
INPUT   a file uploaded by the browser (a $_FILES entry), plus optional
        attributes
OUTPUT  a stored media record at a stable /media/{id} address

STEP 1 — ERROR-TRIAGE           // did the upload even arrive intact?
  Uses:   PHP's upload error code (from INPUT)
  IF code ≠ UPLOAD_ERR_OK THEN
     STOP: the specific mapped message (too large / partial / no file /
           no temp directory …), together with the server's actual
           upload_max_filesize and post_max_size
           // so the admin can see WHICH limit stopped them
  ELSE
     NEXT: STEP 2
  END IF

STEP 2 — DETECT-MIME            // trust the bytes, not the browser
  Uses:   the temporary file (from STEP 1)
  mime ← finfo(the file's bytes)   // the type the browser claimed is
                                   // NEVER trusted
  IF the type cannot be determined THEN
     STOP: "type could not be detected"
  ELSE
     NEXT: STEP 3 (passing mime)
  END IF

STEP 3 — ROUTE                  // which rules and size cap apply
  Uses:   mime (from STEP 2), the file extension, the media_models flag
  IF media_models is enabled AND the extension is glb or gltf THEN
     // 3D models: the sniffed type cannot tell these apart, so route by
     // EXTENSION and store a canonical model/* type instead
     rules ← the model extension allowlist
     cap   ← 64 MB
  ELSE IF mime is mp4, webm or mov THEN
     rules ← the video allowlist
     cap   ← 64 MB
  ELSE IF media_audio is enabled AND mime is mp3, ogg or wav THEN
     rules ← the audio allowlist
     cap   ← 32 MB
  ELSE
     rules ← the image allowlist (jpg, png, gif, webp, avif)
     cap   ← 8 MB
  END IF
  NEXT: STEP 4 (passing rules, cap)

STEP 4 — ALLOWLIST + SIZE       // the two questions that can refuse it
  Uses:   mime (from STEP 2), rules and cap (from STEP 3), the file's size
  IF mime is not in rules THEN
     STOP: "type not permitted"
  ELSE IF size > cap THEN
     STOP: "exceeds the upload limit"
  ELSE
     NEXT: STEP 5
  END IF

STEP 5 — STORE                  // only accepted files reach here
  Uses:   the file contents, mime, original filename, attributes
  TRY to raise the session's max_allowed_packet
       // best effort; if it fails, carry on regardless
  id ← MediaFile::create(contents, mime, filename, attributes)
  RETURN {id, mime_type: mime, url: '/media/' + id}
```

### Recipe Instructions — Content Upload pipeline

1. Someone uploads a file.
2. The system first checks for upload errors and, if there is a problem,
   explains exactly which limit or issue caused it.
3. It determines the file's real type by inspecting its contents — not by
   trusting its name or extension. (3D models are the exception: because their
   real type cannot be told apart by inspection, they are recognized by their
   `.glb`/`.gltf` extension and then stored under a standard 3D-model type.)
4. Videos and 3D models are allowed up to 64 MB; audio files up to 32 MB;
   images up to 8 MB.
5. If the type is not on the allowed list, or the file is too big, it is
   rejected with a clear message.
6. Otherwise the file is stored, and the uploader gets back a permanent web
   address for it.

### Recipe Diagram — Content Upload pipeline

![Content Upload Diagram](diagrams/content_upload_pipeline.png)

### Analysis — Content Upload pipeline

**Edge cases**
- A file with a spoofed extension — an `.exe` renamed to look like an image —
  is identified by its real bytes at STEP 2 and refused at STEP 4. The
  filename never decides.
- A failed upload still goes through the image path, purely so it can produce
  its specific STEP 1 error message.

**Failure points**
- *Fail-closed* (it stops rather than guessing): every check refuses the
  request with a message. The one exception is raising the packet size in
  STEP 5, whose failure is ignored on purpose, because the insert may still
  succeed for a smaller file.

**Efficiency**
- One `finfo` read plus one full read of the file. The contents are held in
  memory once — STEP 4's size check reuses what STEP 5 then stores.

**Potential improvements**
- Store media on disk/object storage with a DB pointer instead of a DB blob —
  removes the `max_allowed_packet` coupling and shrinks backups; a schema +
  serving-path migration (Rule 3 territory).
- Stream-hash the upload to detect duplicate media at STEP 5 and reuse the
  existing id; saves storage on repeat uploads.
- Add a magic-byte check for `.glb` uploads (binary glTF always starts with
  the 4-byte `glTF` header) — a cheap integrity check layered on the
  extension routing that content-sniffing can't provide for models; `.gltf`
  (JSON) has no equivalent signature.

### Recipe Overview — Content Reordering pipeline

This recipe empowers editors to arrange items — artworks, collections, menu
entries, and the like — into whatever order they choose. It exists so that
presentation order is under human control and stays consistent: it moves an
item to its new place and then renumbers the whole list cleanly, which also
quietly repairs any gaps or inconsistencies that had crept into the ordering.

### Recipe Pseudocode — Content Reordering pipeline

```
RECIPE ContentMgmt.Reorder
INPUT   the item's id, the requested position counting from 0, and which
        table it lives in (one of a fixed set of orderable tables)
OUTPUT  positions renumbered 0..n−1 with no gaps — which also repairs any
        ordering that had already drifted

STEP 1 — LOAD                   // read the current order
  ids[] ← every non-deleted id, in its current sort_order
  NEXT: STEP 2 (passing ids[])

STEP 2 — LOCATE                 // find the item being moved
  Uses:   the item's id (from INPUT), ids[] (from STEP 1)
  oldIdx ← the position of that id in ids[]
  IF it is not there THEN
     RETURN                     // do nothing quietly — e.g. it was trashed
                                // while the admin was still editing
  ELSE
     NEXT: STEP 3 (passing oldIdx)
  END IF

STEP 3 — CLAMP                  // an impossible position cannot scatter the
                                // order
  Uses:   the requested position (from INPUT), n = how many ids there are
  newPos ← max(0, min(n−1, requested))
  IF newPos = oldIdx THEN
     NEXT: STEP 5               // nothing to move; just renumber
  ELSE
     NEXT: STEP 4 (passing newPos)
  END IF

STEP 4 — SPLICE                 // take it out, put it back in
  Uses:   ids[], oldIdx, newPos (from STEP 2 and STEP 3)
  remove ids[oldIdx]
  insert the id at newPos
  NEXT: STEP 5 (passing the reordered ids[])

STEP 5 — REWRITE                // renumber everything, tidily
  Uses:   ids[] (from STEP 4, or straight from STEP 1 when only renumbering)
  FOR EACH (index, id) IN ids[] DO
     UPDATE sort_order ← index WHERE row = id
  END FOR
  RETURN                        // positions are now a clean 0..n−1 run
```

### Recipe Instructions — Content Reordering pipeline

1. An editor moves an item to a new position in a list.
2. The system loads the current order of all items.
3. If the moved item is not found (for example, it was just deleted), it
   quietly does nothing.
4. It keeps the requested position within valid bounds.
5. It removes the item from its old spot and inserts it at the new spot.
6. It renumbers every item's position from the top, so the ordering stays
   clean and gap-free — which also tidies up any earlier inconsistencies.

### Recipe Diagram — Content Reordering pipeline

![Content Reordering Diagram](diagrams/content_reordering_pipeline.png)

### Analysis — Content Reordering pipeline

**Edge cases**
- If the item was trashed while the admin was mid-edit, STEP 2 quietly does
  nothing.
- Moving an item to the position it already occupies still runs STEP 5, which
  tidies up any ordering that had drifted.

**Failure points**
- *Transient:* STEP 5 issues n separate updates rather than one transaction,
  so a crash partway through leaves the order partly rewritten. The next
  successful reorder renumbers everything again. The harm is a temporarily
  odd display order, never lost data.

**Efficiency**
- O(n) reads and O(n) writes per move. The n update round trips dominate.

**Potential improvements**
- Wrap STEP 5 in a transaction: removes the partial-rewrite window at
  near-zero cost. The cheapest correctness upgrade in this file.
- Only rewrite rows whose sort_order actually changed (the slice between
  oldIdx and newPos) — cuts writes from n to |newPos − oldIdx|.
- Fractional ranks (midpoint keys) would make a move O(1), at the cost of
  periodic renormalization — overkill at current n.

---

<a id="s8"></a>

## 8. Syndication (outbound to social/blog platforms) — [lib/syndication](public/app/lib/syndication)

<a id="s8-1"></a>

### 8.1 Platform-specific post composition — `buildSocialPostText()` ([ContentHelpers.php](public/app/lib/syndication/ContentHelpers.php))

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
    connections (see [Data Structures § Graph](#graph)).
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

![Content Syndication Pipeline Diagram](diagrams/content_syndication_pipeline.png)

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

<a id="s9"></a>

## 9. Security & Infrastructure (supports every function above)

<a id="s9-1"></a>

### 9.1 Authenticated encryption — `encrypt_string()` / `decrypt_string()` ([encryption.php](public/app/helpers/encryption.php))

- **Role:** Core — backs the Secret storage pipeline recipe.
- **Type:** Cryptographic — AES-256-GCM, through OpenSSL.
- **Language:** PHP
- **What it does:** Encrypts the secrets this site stores, such as AI vendor
  keys and OAuth tokens, so that reading the database is not enough to use
  them.
- **Logic — encrypting:**
  - Generate a fresh random 12-byte starting value (the IV) for every
    encryption.
  - Encrypt with an authenticated cipher, which also produces a 16-byte tag.
  - Store the result as `base64(iv).base64(tag).base64(ciphertext)`.
- **Logic — decrypting:**
  - Look at the format: two dots means the current format.
  - Anything else is the older colon-separated format.
  - For those older secrets, try a second key derivation — SHA-256 of the raw
    environment value — since that is how they were written.
- **Characteristics:**
  - The random IV means the same secret encrypts differently every time,
    while still decrypting back to exactly the original.
  - The tag is checked on decryption, so tampering is detected and refused
    rather than silently producing corrupted output.
  - Handling the legacy format is what lets already-deployed sites keep
    working.
- **Data Structures:**
  - Data Structure: **Array**
  - Language: PHP
  - Type: Composite
  - *(the byte sequences being encrypted and encoded)*
- **Libraries:**
  - **`openssl_encrypt` / `openssl_decrypt`** (built into PHP): the cipher
    itself.
  - **`hash`** (built into PHP): the SHA-256 derivation for legacy secrets.
- **Complexity:**
  - Time — Total: O(n) for n = length of the text being encrypted or
    decrypted — AES-GCM is one linear pass with a fixed cost per block.
    Simplified: **O(n)**.
  - Space — Total: O(n) for the output; the IV and tag are fixed sizes added
    to it. Simplified: **O(n)**.

<a id="s9-2"></a>

### 9.2 Fixed-window rate limiting — `rate_limit_consume()` ([rate-limit.php](public/app/helpers/rate-limit.php))

- **Role:** Core — backs the Rate-limit gate pipeline recipe, and guards
  every paid AI call ([§3.1](#s3-1), [§3.2](#s3-2), [§10](#s10)) before any money is spent.
- **Type:** Counting, over fixed time windows.
- **Language:** PHP
- **What it does:** Stops one person from making too many expensive requests
  in a short time.
- **Logic:**
  - Work out which window this request falls in:
    `floor(now / windowSeconds) × windowSeconds`. Every request in the same
    window gets the same bucket key.
  - Increment that bucket with a single atomic
    `INSERT … ON DUPLICATE KEY UPDATE`.
  - Allow the request if the count is still within that scope's limit.
  - When refusing, report `retry_after` as the time until the window ends.
  - Clean up expired buckets opportunistically, as requests come through.
- **Logic — the configured limits:**
  - `ai_generate_piece`: 4 per 15 minutes.
  - `ai_refine_piece`: 6 per 15 minutes.
  - `ai_process_text`: 12 per 15 minutes.
  - `ai_describe_image`: 12 per 15 minutes.
  - The OAuth scopes listed in [§9.5](#s9-5).
  - Anything unrecognised: 10 per 5 minutes.
- **Characteristics:**
  - The atomic upsert removes the read-then-write race, which is what makes
    the count correct when requests arrive at the same moment.
  - It fails **open**: if the table is missing or errors, requests are
    allowed. Availability is chosen over strictness, because this guards cost
    rather than correctness.
- **Data Structures:**
  - Data Structure: **Hash Table**
  - Language: PHP
  - Type: Composite
  - *(the bucket table, keyed by scope and hashed subject and window — note
    that this is a stored counter, not an in-memory **Queue** of timestamps;
    see [Data Structures § Queue](#queue))*
- **Libraries:**
  - **PDO** (built into PHP): the atomic upsert.
- **Complexity:**
  - Time — Total: O(1) — computing one bucket key, then one atomic upsert and
    read. It does not depend on how many requests the window already holds.
    Simplified: **O(1)**.
  - Space — Total: O(1) per active bucket — one counter row per scope,
    subject and window, cleaned up after it expires. Simplified: **O(1)**.

<a id="s9-3"></a>

### 9.3 Privacy-preserving subject hashing — `operational_subject_hash()` ([audit-log.php](public/app/helpers/audit-log.php))

- **Role:** Helper — supports [§9.2](#s9-2) "Fixed-window rate limiting" and the audit
  log, letting both identify a repeat subject without storing who they are.
- **Type:** Keyed cryptographic hashing, in the style of an HMAC.
- **Language:** PHP
- **What it does:** Turns someone's identity into a fingerprint, so rate
  limits and audit trails can recognise the same person twice without ever
  recording their IP address or account.
- **Logic:**
  - Combine the scope and the subject.
  - Hash them together with a secret seed held on the server.
  - Use the result wherever the subject would otherwise be stored.
- **Characteristics:**
  - One-way: the fingerprint cannot be turned back into the identity.
  - The same subject always produces the same fingerprint, for a given seed —
    which is what makes correlation across requests possible at all.
- **Data Structures:**
  - Data Structure: **None** — one fixed-length digest string
    (**primitive**).
- **Libraries:**
  - **`hash`** (built into PHP): the keyed digest.
- **Complexity:**
  - Time — Total: O(n) for n = length of the combined scope and subject, a
    single pass. Simplified: **O(n)**, and effectively **O(1)**, since n is a
    short fixed-format string.
  - Space — Total: O(1) — a fixed-size digest. Simplified: **O(1)**.

<a id="s9-4"></a>

### 9.4 Audit-log redaction — `audit_log_redact_value()` / `audit_log_redact_array()`

- **Role:** Core — the last gate before anything is written to the audit log.
- **Type:** Recursive traversal, with a denylist of key patterns.
- **Language:** PHP
- **What it does:** Strips secrets out of audit-log metadata before it is
  stored, so a token cannot end up sitting in the log.
- **Logic:**
  - Walk the metadata structure recursively.
  - Where a key matches a sensitive pattern — tokens, secrets, passwords —
    replace its value with a placeholder.
  - Store the redacted copy, never the original.
- **Characteristics:**
  - Always finishes, because the metadata is finite and has no loops back
    into itself.
  - Redacting by key pattern means a new secret-bearing field is covered as
    long as it is named consistently.
- **Data Structures:**
  - Data Structure: **Tree**
  - Language: PHP
  - Type: Composite
  - *(the nested metadata, walked recursively — the recursion uses the
    language's own call stack, not a **Stack** of its own)*
- **Libraries:**
  - **None — vanilla PHP**.
- **Complexity:**
  - Time — Total: O(m) for m = total metadata nodes — one traversal with a
    constant-time key check per node. Simplified: **O(m)**.
  - Space — Total: O(d) for the recursion depth d, plus O(m) for the redacted
    copy. Simplified: **O(m)**.

<a id="s9-5"></a>

### 9.5 OAuth authorization-code flow — [oauth.php](public/app/helpers/oauth.php), [SharedAuthController.php](public/app/controllers/SharedAuthController.php)

- **Role:** Core — backs the OAuth login pipeline recipe.
- **Type:** A multi-step protocol — a state machine spread across two
  parties.
- **Language:** PHP
- **What it does:** Signs someone in through GitHub, Google, Microsoft, or
  Facebook, without this site ever handling their password.
- **Logic:**
  - Generate an anti-forgery `state` value and remember it.
  - Redirect the visitor to the provider.
  - When they come back, check the returned `state` matches exactly.
  - Exchange the returned code for an access token.
  - Fetch the profile that token represents.
  - Check the identity against `oauth_allowed_identity()`.
  - Establish the session.
  - Every step validates its input before the next one runs.
- **Characteristics:**
  - Both login surfaces share one callback address per provider. This site
    holds only two OAuth apps, and splitting the callback per surface would
    require four registered addresses instead of two.
  - Sign-in is site-wide: an admin session satisfies the member check and
    vice versa, so moving between `/admin` and public pages never asks for a
    second login.
  - The allowlist is checked with a linear scan (`in_array`), not a keyed
    lookup — see [Data Structures § Hash Table](#hash-table).
- **Data Structures:**
  - Data Structure: **List**
  - Language: PHP
  - Type: Composite
  - *(the allowed-identity allowlist, scanned in order)*
  - Data Structure: **Hash Table**
  - Language: PHP
  - Type: Composite
  - *(the provider registry, and the session)*
- **Libraries:**
  - **`guzzlehttp/guzzle`**: the token exchange and profile fetch.
- **Complexity:**
  - Time — Total: O(1) for this algorithm's own work per step — generating
    and comparing the state, checking the allowlist. The network round trips
    to the provider dominate the wall time, but that is external I/O rather
    than this algorithm's cost. Simplified: **O(1)**.
  - Space — Total: O(1) — one state value and one profile record per
    in-flight login. Simplified: **O(1)**.

<a id="s9-6"></a>

### 9.6 Schema convergence probing — [setup-database.php](scripts/setup-database.php), `*_table_exists()` helpers

- **Role:** Core — the mechanism that lets this codebase be duplicated to a
  new deployment and brought to the same schema.
- **Type:** Idempotent migration — probe, then apply only what is missing.
- **Language:** PHP
- **What it does:** Brings any deployment's database up to the current schema,
  whatever state it started in, without ever redoing work already done.
- **Logic:**
  - For each step in the manifest, probe the current schema through
    `INFORMATION_SCHEMA`.
  - Apply the step only if it is not already there.
  - The result: `git pull && php scripts/setup-database.php --yes` converges
    any deployment to the same schema, from any starting point.
  - Runtime helpers use the same probing pattern, memoized per request, so a
    feature whose table does not exist yet degrades quietly instead of
    crashing.
- **Logic — the probe family:**
  - `ensureColumn` and `ensureIndex` probe whether something exists.
  - `ensureEnumValue()` probes *content* instead: it reads the column's
    current `COLUMN_TYPE`, scans it for each required value, and runs a
    single `MODIFY` to the full target definition only when one is missing.
  - Like its siblings, it never touches a column that already agrees.
  - A caveat comes with that design: the `MODIFY` rewrites the whole ENUM
    list, so the manifest's `$fullDefinition` is the single source of truth
    for the order of values.
- **Characteristics:**
  - What is guaranteed is the *final state*, not which actions were taken —
    which is what makes it safe to run repeatedly.
  - Always finishes, because the manifest is a fixed list.
  - Every schema change must ship both ways: a dated file in
    `docs/migrations/` as the record, and a probe-guarded manifest step here
    as the mechanism.
- **Data Structures:**
  - Data Structure: **List**
  - Language: PHP
  - Type: Composite
  - *(the manifest steps, applied in order)*
  - Data Structure: **Hash Table**
  - Language: PHP
  - Type: Composite
  - *(the memoized probe results, one per thing asked about)*
- **Libraries:**
  - **PDO** (built into PHP): the `INFORMATION_SCHEMA` probes and the applied
    statements.
- **Complexity:**
  - Time — Total: O(S) for S = number of manifest steps — one catalog probe
    each, each O(1) against the database's own metadata, plus O(1) to apply
    each of the few that are missing. Simplified: **O(S)**, where S is a
    small fixed number that does not vary by deployment.
  - Space — Total: O(1) beyond the manifest itself; nothing accumulates
    across steps. Simplified: **O(1)**.

### Recipe Overview — Secret storage pipeline (encryption)

This recipe protects the sensitive credentials the site depends on — AI keys
and platform login tokens — so they are never exposed even if the database is
read. It exists to keep those secrets usable but unreadable at rest: it
scrambles each one with strong encryption and a fresh random value, verifies a
secret hasn't been tampered with before ever handing it back, and refuses
rather than returning anything corrupted.

### Recipe Pseudocode — Secret storage pipeline (encryption)

```
RECIPE Security.Secrets
INPUT   the plaintext secret (an AI vendor key, an OAuth token) and the
        AI_SETTINGS_ENCRYPTION_KEY environment value
OUTPUT  ciphertext at rest that always decrypts back to the original; the
        plaintext exists only in memory, at the point it is used

STEP 1 — DERIVE-KEY             // accept the key in any of three encodings
  Uses:   the environment value (falling back to the older PLATFORM_ name)
  // try each encoding in turn; the first that yields 32 bytes wins
  IF the value is 64 hex characters THEN     key ← hex2bin(value)
  ELSE IF base64(value) is 32 bytes THEN     key ← base64_decode(value)
  ELSE IF the value is 32 characters THEN    key ← value
  ELSE
     STOP: "must decode to exactly 32 bytes"
           // refuses before anything is written, not after
  END IF
  NEXT: STEP 2 (writing) OR STEP 3 (reading), passing key

STEP 2 — ENCRYPT                // the write path
  Uses:   the plaintext (from the caller), key (from STEP 1)
  iv ← random_bytes(12)         // fresh every time, so the same secret
                                // never produces the same ciphertext twice
  (ciphertext, tag) ← AES-256-GCM(plaintext, key, iv)     // tag is 16 bytes
  RETURN base64(iv) + '.' + base64(tag) + '.' + base64(ciphertext)

STEP 3 — DECRYPT                // the read path, including older secrets
  Uses:   the stored ciphertext, key (from STEP 1)
  IF it contains exactly 2 dots THEN                      // current format
     (iv, tag, ct) ← base64_decode(the three parts)
     plaintext ← AES-256-GCM-decrypt(ct, key, iv, tag)    // tag checked first
     IF the tag was valid THEN
        RETURN plaintext
     ELSE
        STOP: "tampered ciphertext"
     END IF
  ELSE                                                    // legacy format
     plaintext ← try_decrypt(with the current key)
     IF the tag was valid THEN
        RETURN plaintext
     ELSE
        plaintext ← try_decrypt( sha256(the raw environment value) )
                                                          // the legacy key
        IF the tag was valid THEN
           RETURN plaintext
        ELSE
           STOP: "decryption failed"
        END IF
     END IF
  END IF
```

### Recipe Instructions — Secret storage pipeline (encryption)

1. When a secret (such as an AI key or a platform login token) needs to be
   stored, the system first prepares the encryption key from a setting,
   accepting a few common formats. If the setting is missing or malformed, it
   stops before storing anything.
2. To store a secret, it scrambles it with strong encryption, using a fresh
   random value each time, so the stored form is unreadable and looks
   different every time.
3. To read a secret back, it unscrambles the stored value, verifying it has
   not been tampered with before handing it over; older-format secrets are
   handled by a fallback. If verification fails, it refuses rather than
   returning corrupted data.
4. Note: if the encryption key is ever changed without re-scrambling the
   existing secrets, those secrets can no longer be recovered.

### Recipe Diagram — Secret storage pipeline (encryption)

![Secret Storage Pipeline Diagram](diagrams/secret_storage_pipeline.png)

### Analysis — Secret storage pipeline (encryption)

**Edge cases**
- Secrets in the older format decrypt through the fallback chain, so no
  migration step was ever needed.
- The key is accepted in three encodings — hex, base64, or raw 32 bytes —
  tried in a fixed order, so a deployment can configure it whichever way its
  tooling prefers.

**Failure points**
- *Fail-closed* (it stops rather than guessing): a missing or malformed
  environment key throws before any secret is written, and a tampered or
  truncated ciphertext fails its tag check and throws. Garbage is never
  returned.
- *Undetectable:* changing the environment key without re-encrypting the
  stored secrets makes them permanently unreadable. That is the one
  operational hazard this design cannot detect for you.

**Efficiency**
- O(n) for n = secret length. The cipher is hardware-accelerated on modern
  processors, and the key derivation can be memoized per request.

**Potential improvements**
- Key versioning: prefix ciphertexts with a key id so rotation becomes
  decrypt-with-old / re-encrypt-with-new instead of unrecoverable loss — the
  highest-value upgrade here.
- A one-time migration re-encrypting legacy-format secrets would let the
  legacy branch (and its extra failed-decrypt attempt on every legacy read)
  be deleted.

### Recipe Overview — Rate-limit gate pipeline

This recipe protects costly or abusable actions — AI requests, login attempts,
contact-form submissions — from being overused. It exists to cap spending and
deter abuse while respecting privacy: it counts how often each subject performs
an action within a time window (using a one-way identifier rather than raw
identities) and turns them away with a "try again later" once they exceed the
limit for that action.

### Recipe Pseudocode — Rate-limit gate pipeline

```
RECIPE Security.RateGate
INPUT   the scope name (for example 'ai_generate_piece') and the subject —
        the admin identity id when signed in, otherwise a request
        fingerprint. Both are reduced to a KEYED HASH, so no raw IP address
        or identity is ever stored (§9.3)
OUTPUT  allow or deny, plus retry_after. Used by the AI endpoints, OAuth
        starts, and the contact form

STEP 1 — RULE                   // what is the limit for this scope?
  IF the scope is known THEN rule ← its configuration (e.g. 4 per 900 s)
  ELSE                       rule ← the default, 10 per 300 s
  END IF
  NEXT: STEP 2 (passing rule)

STEP 2 — BUCKET                 // which time window are we in?
  Uses:   rule.window (from STEP 1), the current time
  window_start ← floor(now / window) × window
                 // every request in one window shares a bucket key
  NEXT: STEP 3 (passing window_start)

STEP 3 — GC + COUNT             // count this request, atomically
  Uses:   scope, subject_hash, window_start (from STEP 2)
  TRY
     DELETE buckets older than 2 days     // opportunistic cleanup
     atomic INSERT … ON DUPLICATE KEY UPDATE count + 1
                                          // one statement, so simultaneous
                                          // requests cannot lose a count
     count ← read the count back
  CATCH the table is missing, OR any database error
     RETURN allowed = true                // deliberately fail-OPEN: this
                                          // guards cost, not correctness
  END TRY
  NEXT: STEP 4 (passing count)

STEP 4 — DECIDE                 // allow, or say when to come back
  Uses:   count (from STEP 3), rule.max (from STEP 1)
  IF count ≤ max THEN
     RETURN allowed
  ELSE
     RETURN denied, retry_after = window_end − now
  END IF
```

### Recipe Instructions — Rate-limit gate pipeline

1. Before allowing a sensitive action, the system looks up how many times it
   is allowed within a set time window (with a default for anything unlisted).
2. It groups the current moment into a fixed time window.
3. It counts how many times this person has done this action within that
   window, clearing out old records as it goes.
4. If the count is within the limit, the action is allowed; otherwise it is
   denied with a "try again later" time.
5. Note: if the counting system is unavailable, the gate deliberately allows
   the action rather than blocking people — availability is chosen over strict
   enforcement.

### Recipe Diagram — Rate-limit gate pipeline

![Rate-Limit Gate Pipeline Diagram](diagrams/rate-limit_gate_pipeline.png)

### Analysis — Rate-limit gate pipeline

**Edge cases**
- At the seam between two windows, someone can send up to twice the nominal
  rate — a burst at the end of one window plus another at the start of the
  next. This is the standard trade-off accepted in exchange for O(1)
  bookkeeping.

**Failure points**
- *Fail-open, deliberately* (it degrades and keeps going): STEP 3's catch
  returns *allowed* if the table is missing or the database errors. A
  half-migrated deployment loses its throttling, not its functionality, and
  the schema-convergence script ([§9.6](#s9-6)) closes that gap.

**Efficiency**
- O(1) per request: one upsert, one read, plus the opportunistic delete.
  Nothing scans a table.

**Potential improvements**
- Sliding window (store the previous window's count and interpolate) to kill
  the 2× boundary burst — one extra column, same O(1).
- Move the GC delete to a cron instead of every request — removes a write
  from the hot path.
- Return the count from the upsert itself (`LAST_INSERT_ID` trick) to drop
  the follow-up SELECT — one round trip instead of two.

### Recipe Overview — OAuth login pipeline

This recipe empowers admins and users to sign in through an outside provider
(such as Google) instead of managing another password. It exists to make
sign-in both convenient and safe: it guards each step against forged logins,
confirms the returned identity is on the allowed list before creating a
session, and — because admin and public access are unified — grants access to
both sides of the site with one login.

### Recipe Pseudocode — OAuth login pipeline

```
RECIPE Security.OAuth
INPUT   the visitor's click on a provider login; that provider's configured
        client id, secret and redirect address; and later, the parameters
        the provider sends back (code, state)
OUTPUT  an authenticated session — or a specific refusal at whichever step
        failed. Every transition here is fail-CLOSED

STEP 1 — START                  // send them to the provider, with a token
                                // that proves they came back from us
  Uses:   the chosen provider (from INPUT)
  IF RECIPE Security.RateGate('admin_oauth_start', 8 per 5 min) = denied THEN
     STOP: "rate limited"
  END IF
  state ← an anti-forgery token
  session.state ← state
  redirect the visitor to the provider's authorize address
  NEXT: STEP 2                  // when the provider calls back. Control
                                // leaves this system in between; the session
                                // is what carries the state across

STEP 2 — CALLBACK               // check they really came back from us
  Uses:   the code and state returned by the provider, and session.state
  IF RECIPE Security.RateGate('admin_oauth_callback', 12 per 5 min) = denied
  THEN
     STOP: "rate limited"
  END IF
  IF the returned state ≠ session.state THEN
     STOP: "no session"         // either a forgery attempt, or a stale tab
  END IF
  token ← exchange(code)
  IF the exchange failed THEN
     STOP: "no session"
  END IF
  profile ← fetch_identity(token)
  NEXT: STEP 3 (passing profile)

STEP 3 — ALLOWLIST              // a valid login is not the same as
                                // permission to be here
  Uses:   profile (from STEP 2)
  IF the profile is not among the configured identities THEN
     STOP: "no session"         // signing in successfully is NOT sufficient
  ELSE
     NEXT: STEP 4 (passing profile)
  END IF

STEP 4 — SESSION                // sign in, on both surfaces at once
  Uses:   the verified identity (from STEP 3)
  admin_login_identity() / user_login()
     // sign-in is site-wide: an admin session also satisfies the public
     // member check, and vice versa, so no second login is ever required
  RETURN the authenticated session
```

### Recipe Instructions — OAuth login pipeline

1. A visitor clicks to log in with an outside provider (for example, Google).
2. After a quick abuse check, the system creates a one-time security token and
   sends the visitor to the provider.
3. When the provider sends them back, the system verifies that the security
   token matches (guarding against forged logins), then exchanges the
   provider's code for an access token and fetches the person's profile.
4. It checks that the profile is on the list of allowed identities — a valid
   outside login on its own is not enough.
5. If allowed, it logs them in; a single login covers both the admin and
   public sides of the site.
6. Any failed step simply stops with no login created.

### Recipe Diagram — OAuth login pipeline

![OAuth Login Pipeline Diagram](diagrams/oauth_login_pipeline.png)

### Analysis — OAuth login pipeline

**Edge cases**
- For local development, `oauth_is_local_request()` permits localhost
  redirect addresses, and `oauth_debug_detail()` shows the provider's error
  detail *only* in that local context.

**Failure points**
- *Fail-closed at every transition* (it stops rather than guessing): a
  mismatched state — whether a forgery attempt or just a stale tab — a failed
  token exchange, or an identity that is not on the allowlist each end the
  flow with no session created.
- *External:* a configuration change on the provider's side shows up as a
  token-exchange failure at STEP 2.

**Efficiency**
- The two round trips to the provider — exchanging the token and fetching the
  profile — dominate. Everything done locally is O(1).

**Potential improvements**
- PKCE (code_verifier/challenge) alongside `state` — hardens the code
  exchange at negligible cost; providers widely support it.
- Combine token + profile into one round trip where the provider returns an
  id_token (OIDC) — halves external latency.

---

<a id="s10"></a>

## 10. Site Theme AI Generation ([site-theme-generation.php](public/app/helpers/site-theme-generation.php))

<a id="s10-1"></a>

### 10.1 Theme generation and refinement — `site_theme_preflight()`, `site_theme_find_patch_match()`

- **Role:** Core — backs the AI Site theme generation pipeline recipe. It is
  the same algorithm family as [§3.1](#s3-1) and [§3.2](#s3-2), applied to the site's own
  appearance instead of to an artwork.
- **Type:** Randomized AI generation inside a bounded validate-and-repair
  loop, plus the same find-and-replace patch matcher for refinements.
- **Language:** PHP
- **What it does:** Lets an admin describe how the site should look and have
  the AI write the CSS, JavaScript, and HTML for it — checked before anything
  is applied.
- **Logic:**
  - Generate, check, and repair exactly as [§3.1](#s3-1) does, with the same attempt
    cap and the same rule that nothing is stored unless it passes.
  - Refine through the same SEARCH/REPLACE matcher as [§3.2](#s3-2) —
    `site_theme_find_patch_match()` mirrors it — so an edit is applied in
    full or not at all.
  - Check the result with `site_theme_preflight()`.
- **Logic — how the check differs from [§3.1](#s3-1):**
  - An artwork runs inside a sandboxed frame. A theme does not: its CSS,
    JavaScript, and HTML apply to the whole site.
  - So this check is stricter about anything with a site-wide effect, since
    there is no sandbox to contain a mistake.
- **Characteristics:**
  - Sharing the algorithm with [§3](#s3) means a fix to the loop benefits both.
  - The stricter check is the one deliberate difference, and it exists
    because the blast radius is larger.
- **Data Structures:**
  - Data Structure: **Array**
  - Language: PHP
  - Type: Composite
  - *(the attempts kept for the repair prompt, and the proposed edits)*
- **Libraries:**
  - **`guzzlehttp/guzzle`**: the AI request, through `AiProviderClient`
    ([§11](#s11)).
  - **None — vanilla PHP**: the checking and the patch matching.
- **Complexity:** The same profile as [§3.1](#s3-1) and [§3.2](#s3-2), being the same family.
  - Time — Total: O(A·(L + c)) for A attempts up to the cap, each an AI call
    costing L — external, and treated as a black box — plus O(c) to check the
    CSS, JavaScript, and HTML of combined length c.
    Simplified: **O(A)** calls to a slow black box.
  - Space — Total: O(c) for the current attempt's code, plus O(c) for the
    previous attempt kept as context for the repair prompt.
    Simplified: **O(c)**.

### Recipe Overview — AI Site theme generation pipeline

This recipe empowers an admin to restyle the entire site simply by describing
the look they want, letting the AI produce the styling and code. It exists to
let a non-coder redesign safely and reversibly: because a theme affects the
whole site rather than an isolated preview, every result is checked for safety
before it is applied, and each accepted theme is saved as a new version so the
previous one can always be restored.

### Recipe Pseudocode — AI Site theme generation pipeline

```
RECIPE SiteTheme.Generate
INPUT   the admin's description of the theme they want; for a refinement,
        also the currently active theme's CSS, JavaScript and HTML
OUTPUT  a checked, versioned site theme. Activating one never destroys the
        theme it replaced

STEP 1 — AI-CALL                // the one step that can answer differently
  Uses:   the theme prompt (or the repair prompt from STEP 4)
  attempt ← attempt, or 1 on the first try
  raw_response ← call_provider()
  NEXT: STEP 2 (passing raw_response)

STEP 2 — EXTRACT                // pull the three parts out of the reply
  Uses:   raw_response (from STEP 1)
  triple ← the CSS, JavaScript and HTML blocks
  IF any of the three is missing THEN
     NEXT: STEP 4 (passing the failure)
  ELSE
     NEXT: STEP 3 (passing triple)
  END IF

STEP 3 — PREFLIGHT              // stricter than an artwork's check
  Uses:   triple (from STEP 2, or the patched triple from STEP 5)
  // this runs in the site's OWN pages, not inside a sandboxed frame, so
  // there is nothing to contain a mistake
  IF the check fails THEN
     NEXT: STEP 4 (passing the error)
  ELSE
     NEXT: STEP 6 (passing triple)
  END IF

STEP 4 — REPAIR-OR-STOP         // tell the AI what was wrong, or give up
  Uses:   the error (from STEP 2 or 3), the previous reply, attempt
  IF attempt < cap THEN
     repair_prompt ← build(error + the previous reply)
     attempt ← attempt + 1
     NEXT: STEP 1 (passing repair_prompt)   // loops back
  ELSE
     STOP: "cap reached; the active theme is untouched"
  END IF

STEP 5 — REFINE                 // the other way in: editing a live theme
  Uses:   the current triple (from INPUT), and the edits in the AI's reply
  apply the matcher exactly as RECIPE ArtPiece.Refine does at its STEP 3 —
    all of the edits, or none of them
  IF every edit matched THEN
     NEXT: STEP 3 (passing the patched triple)   // check it again
  ELSE
     NEXT: STEP 4 (passing the rejection)
  END IF

STEP 6 — SNAPSHOT               // store it without discarding the old one
  Uses:   the accepted triple (from STEP 3)
  version ← store(SiteThemeSnapshot)   // the previous theme stays restorable
  RETURN version
```

### Recipe Instructions — AI Site theme generation pipeline

1. An admin describes a look for the whole site.
2. The AI is asked to produce the theme's styling and code.
3. The result is pulled out and checked for safety — and because a theme
   affects the entire site (not an isolated preview), this check is especially
   important.
4. If it fails and attempts remain, the AI is told what went wrong and tries
   again; otherwise the current theme is left untouched.
5. When refining an existing theme, the edits are matched against the real
   current theme (all-or-nothing) and the result is re-checked before saving.
6. An accepted theme is saved as a new version, and the previous theme is kept
   so it can be restored.

### Recipe Diagram — AI Site theme generation pipeline

![Site Theme Generation Pipeline Diagram](diagrams/ai_site_theme_generation_pipeline.png)

### Analysis — AI Site theme generation pipeline

**Edge cases**
- Refinement re-enters the main flow at STEP 3: a patched triple is
  re-preflighted before it can ever be stored.

**Failure points**
- The same shape as [§3](#s3): the checker and the attempt cap contain the AI's
  variability, an ambiguous edit stops rather than guessing, and a failed run
  leaves the active theme exactly as it was.
- *Residual:* the check reads the theme without running it, so a theme can
  pass and still look wrong once live. Snapshot history is the way back,
  which keeps even that failure reversible.

**Efficiency**
- The same profile as ArtPiece.Generate: the AI call dominates, and
  everything done locally is O(c) for c = code length.

**Potential improvements**
- Same as ArtPiece.Generate (report all preflight failures at once; persist
  attempt history), plus:
- A staged "preview" activation rendering the candidate theme in an isolated
  preview session before it touches live chrome — converts the residual
  static-validation risk from restore-after to catch-before.

---

<a id="s11"></a>

## 11. AI Provider Client ([AiProviderClient.php](public/app/lib/ai/AiProviderClient.php))

The transport layer underneath every AI pipeline in this document — [§3](#s3), [§10](#s10),
and the text and image helpers. It turns "call the configured model" into one
predictable operation across six vendors and four incompatible API shapes.

<a id="s11-1"></a>

### 11.1 Transport/endpoint selection — `getTransportAttempt()` and the OpenCode variants

- **Role:** Core — backs STEP 1 of the AI provider call pipeline recipe.
- **Type:** Strategy selection, dispatched in stages: vendor, then endpoint
  kind, then model-slug prefix.
- **Language:** PHP
- **What it does:** Works out which API address to call, and in which format,
  for whichever model the admin configured.
- **Logic:**
  - For vendors with a single API, map straight to it: OpenRouter, DeepSeek
    and Mistral to chat-completions; Google to generateContent.
  - The OpenCode gateways are different — several API families sit behind one
    host — so their branch dispatches in order:
    - First on an explicit `endpointKind` override, if one was given.
    - Otherwise on the model slug's prefix: `gpt-` to OpenAI responses,
      `claude-` to Anthropic messages, `gemini-` to Google, and a set of
      known prefixes to chat-completions.
  - A slug matching none of those throws, rather than guessing an endpoint.
- **Characteristics:**
  - Every input either routes somewhere definite or fails loudly. There is no
    silent guess.
- **Data Structures:**
  - Data Structure: **Hash Table**
  - Language: PHP
  - Type: Composite
  - *(the vendor-to-endpoint table, and the known prefix sets)*
- **Libraries:**
  - **None — vanilla PHP**: table lookup and prefix comparison.
- **Complexity:**
  - Time — Total: O(1) — one vendor lookup, then at most one membership check
    against a fixed small set of slug conventions. Simplified: **O(1)**.
  - Space — Total: O(1). Simplified: **O(1)**.

<a id="s11-2"></a>

### 11.2 Model-id normalization — `normalizeModelForProvider()`, `isPrefixOf()`

- **Role:** Helper — supports [§11.1](#s11-1) "Transport/endpoint selection", which
  builds its prefix routing on `isPrefixOf()`.
- **Type:** String normalisation — stripping and classifying prefixes.
- **Language:** PHP
- **What it does:** Removes this system's own namespace from a model id
  before it is sent on, so the provider sees the name it expects.
- **Logic:**
  - Strip the `opencode-go/` prefix from the id before sending it.
  - Expose `isPrefixOf()` as the shared prefix test that [§11.1](#s11-1)'s routing
    uses.
- **Characteristics:**
  - Keeping one prefix test shared is what stops the routing rules drifting
    apart from the normalisation rules.
- **Data Structures:**
  - Data Structure: **Array**
  - Language: PHP
  - Type: Composite
  - *(the id string being trimmed)*
- **Libraries:**
  - **None — vanilla PHP**: `str_starts_with` and `substr`.
- **Complexity:**
  - Time — Total: O(k) for k = the fixed prefix length — one comparison and
    one strip. Simplified: **O(1)**.
  - Space — Total: O(1) beyond the resulting substring. Simplified: **O(1)**.

<a id="s11-3"></a>

### 11.3 Per-vendor response-shape extraction — `extractChatCompletionText()` / `extractGoogleText()` / `extractOpenAiResponsesText()` / `extractAnthropicText()`

- **Role:** Core — backs STEP 3 of the AI provider call pipeline recipe.
- **Type:** Structural parsing — shape-tolerant walks over a reply.
- **Language:** PHP
- **What it does:** Digs the actual generated text out of whatever shape of
  reply each vendor happens to send back.
- **Logic:**
  - Use one extractor per API family, each walking that family's own shape:
    - chat-completions: choices → message → content.
    - Google: candidates → content → parts.
    - OpenAI responses: output → content → output_text items.
    - Anthropic: content → text items.
  - Accept content given either as a plain string or as a list of parts.
  - Join the text parts together.
  - Return `null` when the shape does not match — never an invented string.
- **Characteristics:**
  - The caller gets either real model text or an explicit "nothing here".
    There is no third, ambiguous case.
- **Data Structures:**
  - Data Structure: **Tree**
  - Language: PHP
  - Type: Composite
  - *(the decoded reply, walked down a fixed, shallow path)*
- **Libraries:**
  - **None — vanilla PHP**: `json_decode` and array traversal.
- **Complexity:**
  - Time — Total: O(r) for r = reply size — one walk of a shallow,
    fixed-depth structure, joining the text parts. Simplified: **O(r)**.
  - Space — Total: O(r) for the joined text, which is bounded by the reply
    it came from. Simplified: **O(r)**.

<a id="s11-4"></a>

### 11.4 Truncation detection — `extractFinishReason()` + `finishReasonMeansTruncated()`

- **Role:** Helper — supports [§11.3](#s11-3), telling callers whether a reply was cut
  short rather than simply wrong.
- **Type:** Classification across vocabularies — normalising several vendor
  words into one yes-or-no answer.
- **Language:** PHP
- **What it does:** Works out whether the model stopped because it ran out of
  room, rather than because it had finished.
- **Logic:**
  - Read whichever field that vendor uses: `finish_reason`, `stop_reason`,
    `finishReason`, or `incomplete_details.reason` / `status`.
  - Map the vendor's vocabulary — `length`, `max_tokens`,
    `max_output_tokens`, `incomplete` — onto the single meaning "cut off by
    the output limit".
  - Let callers use that to tell a truncated reply apart from a wrong one.
- **Logic — avoiding it in the first place:** output budgets are set per
  vendor — 16384 tokens for DeepSeek and OpenCode, 8192 otherwise — so that
  truncation is rare to begin with.
- **Characteristics:**
  - Four different vendor vocabularies collapse to one boolean, so callers
    never have to know which vendor answered.
- **Data Structures:**
  - Data Structure: **Hash Table**
  - Language: PHP
  - Type: Composite
  - *(the set of vendor words that mean "cut off")*
- **Libraries:**
  - **None — vanilla PHP**.
- **Complexity:**
  - Time — Total: O(1) — one field read for that vendor's shape, then one
    membership check against a fixed vocabulary. Simplified: **O(1)**.
  - Space — Total: O(1). Simplified: **O(1)**.

### Recipe Overview — AI provider call pipeline

This recipe underpins every AI feature on the site — art generation, theme
generation, text processing, image description. It exists so those features
can treat "ask the model" as one dependable operation even though each vendor
speaks a different protocol: it routes the request to the right endpoint for
the configured vendor and model, translates the reply's vendor-specific shape
into plain text, and reports precisely how the call ended — including whether
the reply was cut short — so the calling pipeline can retry intelligently.

### Recipe Pseudocode — AI provider call pipeline

```
RECIPE AiProvider.Call
INPUT   the system and user prompts; the configured vendor, model and
        endpoint kind; and the decrypted vendor key (from RECIPE
        Security.Secrets)
OUTPUT  {ok, text, error, finishReason} — where text is either real model
        output or absent, and is never invented

STEP 1 — ROUTE                  // which address, in which format
  Uses:   vendor, model, endpointKind (from INPUT)
  CASE vendor OF
     a single-API vendor:  transport ← its one fixed endpoint
     an opencode gateway:  IF endpointKind was given THEN
                              transport ← that family
                           ELSE
                              transport ← chosen by the model slug's prefix
                                (gpt- → responses, claude- → messages,
                                 gemini- → generate-content,
                                 a known set → chat-completions)
                           END IF
                           IF the slug matches none of them THEN
                              STOP: "unknown model"
                           END IF
  END CASE
  NEXT: STEP 2 (passing transport)

STEP 2 — REQUEST                // the call itself; may answer differently
                                // each time
  Uses:   transport (from STEP 1), the prompts and key (from INPUT)
  model ← normalizeModelForProvider()   // strip this system's own namespace
  body  ← the prompts formatted for transport.kind, with max_tokens set per
          vendor (16384 for deepseek and opencode, 8192 otherwise)
  response ← http_post(transport.url, body, key)
  IF the request failed THEN
     RETURN {ok: false, error, finishReason: null}
            // this layer never retries; the caller owns that decision
  ELSE
     NEXT: STEP 3 (passing response)
  END IF

STEP 3 — EXTRACT                // find the text in this vendor's shape
  Uses:   response, transport.kind (from STEP 2)
  text ← walk the response along that kind's shape, joining the text parts
  IF the shape does not match THEN
     text ← null                // an explicit absence, never an invention
  END IF
  finishReason ← that kind's own stop-reason field
  NEXT: STEP 4 (passing text, finishReason)

STEP 4 — CLASSIFY-END           // was it cut off, or did it finish?
  Uses:   text, finishReason (from STEP 3)
  truncated ← finishReason is one of {length, max_tokens,
                                      max_output_tokens, incomplete}
  RETURN {ok: text is present, text, finishReason, truncated}
         // the callers (§3, §10) fold this into their own repair loops
```

### Recipe Instructions — AI provider call pipeline

1. A feature (art generation, theme generation, and so on) asks for an AI
   response, naming the configured provider and model.
2. The system works out which of the provider's service addresses to call —
   directly for simple providers, or by recognizing the model's name family
   for gateway providers that host many kinds of models. An unrecognizable
   model name stops the call rather than guessing.
3. It formats the request the way that service expects, unlocks the stored
   provider key, and sends it.
4. It reads the reply using the matching format rules and pulls out the text.
   If the reply doesn't look as expected, it reports "no text" rather than
   inventing something.
5. It also reads how the reply ended — in particular whether the provider cut
   it off for being too long — and passes that along, so the calling feature
   knows whether to retry, repair, or give up.

### Recipe Diagram — AI provider call pipeline

<!-- diagram pending — generate via the diagram thread -->
![AI Provider Call Pipeline Diagram](diagrams/ai_provider_call_pipeline.png)

### Analysis — AI provider call pipeline

**Edge cases**
- Array-form message content (some chat-completions providers) is joined
  part-by-part, same as string content.
- A gateway model slug with an explicit `endpointKind` override skips prefix
  guessing entirely — the escape hatch for new model families.
- An empty-but-well-formed reply returns `ok: false` with no text, which the
  [§3](#s3)/[§10](#s10) repair loops treat like any other failed attempt.

**Failure points**
- *Fail-closed* (it stops rather than guessing): an unknown vendor, or a
  gateway slug matching no known prefix, throws before any network call is
  made.
- *Fail-open to the caller* (it degrades and keeps going): HTTP and
  unexpected errors come back as a structured `{ok: false, error}` rather
  than throwing. The calling pipeline's bounded retry loop ([§3.1](#s3-1)) is what
  recovers.
- *Vendor dependency:* a provider changing its reply shape breaks only its
  own extractor. The others are untouched — the same containment argument as
  [§8](#s8)'s adapters.

**Efficiency**
- The network round trip dominates. Routing is O(1) and extraction is O(r)
  for r = reply size.
- Nothing retries at this layer, so retry cost is owned and bounded by the
  callers.

**Potential improvements**
- Retry-on-truncation at this layer: when `truncated` is true, re-issue once
  with a raised budget before returning — saves the caller a full repair
  round trip; costs one extra paid call in the truncated case.
- Provider fallback chains (try a configured secondary vendor when the
  primary errors) — availability win; adds configuration surface and
  divergent-model-behavior risk.
- Cache identical (system, user, model) calls briefly for idempotent helper
  uses like image description; inapplicable to creative generation where
  fresh sampling is the point.

---

<a id="s12"></a>

## 12. Movement Sonification (Tone.js)

The artwork-sound feature, end to end: an optional fourth ```sonic``` block
arrives from generation ([§3](#s3)), is leniently checked and stored per version,
then played at view time by a shared voice engine
([sonic-controller.js](public/assets/js/sonic-controller.js)) that layers
ambient, movement, melodic (keys plus hand tracking), and live-microphone
voices. This section gathers the side-channel notes from [§3](#s3) and [§4](#s4)'s sound
branch into one place.

<a id="s12-1"></a>

### 12.1 Sonic-parameter validation — `validate_art_piece_sonic_params()` ([art-piece-generation.php](public/app/helpers/art-piece-generation.php))

- **Role:** Helper — supports [§12.3](#s12-3) "Shared voice engine" by guaranteeing the
  parameters it receives are always usable, and supports [§3.1](#s3-1) by never
  vetoing an artwork's code.
- **Type:** Lenient normalisation — nudge to the nearest supported value,
  then clamp.
- **Language:** PHP
- **What it does:** Takes whatever sound settings the AI proposed and turns
  them into settings this system can actually play — or into "no sound",
  which is never treated as an error.
- **Logic:**
  - Decode the model's JSON. If it is unusable, return `null`, meaning "no
    sound". This is never an error, and never blocks the artwork's code from
    being accepted ([§3.1](#s3-1) STEP 5).
  - Coerce the instrument and scale to the nearest supported one: strip
    non-alphanumeric characters, lowercase, try an exact match, then a
    substring match in either direction, and otherwise fall back to the
    default (`synth` / `major`).
  - Round the tempo and clamp it to 40–220 BPM, defaulting to 90.
  - Truncate the free-text `feel` to 400 characters.
  - Emit a canonical JSON string, so two parameter sets can be compared by
    string equality (`art_piece_sonic_params_equal()`).
- **Characteristics:**
  - Every possible input maps to either valid settings or `null`.
  - "Approximate rather than fail" is the design rule throughout.
- **Data Structures:**
  - Data Structure: **Hash Table**
  - Language: PHP
  - Type: Composite
  - *(the decoded settings, and the tables of supported instruments and
    scales)*
- **Libraries:**
  - **None — vanilla PHP**: `json_decode` and string comparison.
- **Complexity:**
  - Time — Total: O(n) for n = JSON payload size — one decode, plus
    constant-time coercion per field, since the candidate instrument and
    scale lists are fixed and do not grow with the input.
    Simplified: **O(n)**.
  - Space — Total: O(n) for the decoded structure and the canonical output.
    Simplified: **O(n)**.

<a id="s12-2"></a>

### 12.2 Feel-text heuristic — `art_piece_sonic_params_from_feel()`

- **Role:** Helper — supports [§12.1](#s12-1), producing candidate settings that are
  then passed through it.
- **Type:** Keyword matching — a rule list where the first match wins.
- **Language:** PHP
- **What it does:** Lets an admin type a mood in plain words and get sound
  settings out of it, without spending an AI call.
- **Logic:**
  - Scan the text for scale names, checking the longest and most specific
    first — so "mixolydian" is matched before "lydian". The list is ordered
    deliberately, which is what makes it impossible for a shorter name to
    shadow a longer one.
  - Scan for instrument synonyms: theremin → fmsynth, bell → metalsynth,
    drum → membranesynth, and so on.
  - Take the tempo from an explicit BPM number in 40–220 if one is present.
  - Otherwise infer it from mood words: slow, ambient or drone → 72; fast,
    urgent or energetic → 128; anything else → 90.
  - Pass the result through [§12.1](#s12-1), so this heuristic can never produce an
    unsupported value.
- **Characteristics:**
  - Ordering the scale list longest-first is load-bearing, not cosmetic.
  - Passing the output through [§12.1](#s12-1) is what bounds what this can emit.
- **Data Structures:**
  - Data Structure: **List**
  - Language: PHP
  - Type: Composite
  - *(the keyword lists, scanned in a deliberate order)*
- **Libraries:**
  - **None — vanilla PHP**: substring scanning.
- **Complexity:**
  - Time — Total: O(n·k) for n = feel-text length and k = size of the fixed
    keyword lists — scale names, instrument synonyms and mood words, all
    small constants — each a substring scan. Simplified: **O(n)**, since k
    does not grow.
  - Space — Total: O(1) beyond the fixed output settings.
    Simplified: **O(1)**.

<a id="s12-3"></a>

### 12.3 Shared voice engine — `CreatrSonicController.create()` ([sonic-controller.js](public/assets/js/sonic-controller.js))

- **Role:** Core — backs the Sonification pipeline recipe. Its four voices
  are [§12.5](#s12-5) and [§12.6](#s12-6); its settings come from [§12.1](#s12-1) and [§12.7](#s12-7); [§12.4](#s12-4) is what
  switches it on.
- **Type:** Several independent voice loops running at once, over one master
  output.
- **Language:** JavaScript
- **What it does:** Actually makes the sound — up to four layers that play
  together, none of which ever silences another.
- **Logic — the ambient voice (`ambientStep()`):**
  - Walk up and down the scale continuously, paced only by the tempo:
    `minInterval = (60/tempo)·1000/2`, which is eighth-note spacing.
  - It is *never* gated on the visitor holding still. Sound that has been
    switched on never sits silent, and a test locks that behaviour in.
  - It can optionally be replaced by an admin-uploaded audio loop
    (`ambient_sample`, [§12.7](#s12-7)).
- **Logic — the movement voice (`movementStep()`):**
  - Take the mover's displacement each frame and compute
    `speed = hypot(dx,dy,dz)`.
  - Below 0.002, play nothing.
  - Above it, rate-limit notes to `minInterval`.
  - Pitch by walking the scale from base MIDI 48, plus `12·octave`, where
    `octave = min(2, floor(|dy|·25))` — so vertical movement lifts the
    register.
  - The mover is the camera for three and aframe artworks, the pointer for
    interactive canvas artworks, and absent otherwise — those artworks get
    the ambient voice only.
- **Logic — the melodic voice:** discrete notes from the on-screen piano
  keys and letter keys (`attachPianoKeyListener()`), and from the
  hand-tracking theremin ([§12.5](#s12-5)).
- **Logic — the microphone voice:** the visitor's live microphone, through an
  effects chain ([§12.6](#s12-6)).
- **Logic — shared details:**
  - Frequencies come from the standard `440·2^((m−69)/12)`.
  - Per-voice instrument overrides, and octave and filter tuning, come from
    the extras schema ([§12.7](#s12-7)).
- **Characteristics:**
  - Each voice costs O(1) per tick.
  - Each voice fails independently — one failing never silences the others.
  - A voice is predictable given its own input; it is the layering that makes
    the overall mix depend on what the visitor does.
- **Data Structures:**
  - Data Structure: **Hash Table**
  - Language: JavaScript
  - Type: Composite
  - *(each voice's current state: note, phase, last-fired time)*
- **Libraries:**
  - **Tone.js**: the instruments, the scheduling, and the master output.
- **Complexity:**
  - Time — Total: O(v) per audio tick for v ≤ 4 voices, each O(1) — a scale
    step, a displacement calculation, or a fixed-formula frequency lookup.
    Simplified: **O(1)** per tick, since v is a small fixed number.
  - Space — Total: O(1) per voice for its current state; nothing accumulates
    across ticks. Simplified: **O(1)**.

<a id="s12-4"></a>

### 12.4 Gesture bridge, iframe relay, and autoplay-gated lazy loading — `createPieceRuntimeAudioController()` / `window.__creatrSonicGesture` ([piece-runtime.js](public/assets/js/piece-runtime.js), [piece-fullscreen.js](public/assets/js/piece-fullscreen.js))

- **Role:** Helper — supports [§12.3](#s12-3) "Shared voice engine", getting it
  switched on legally inside a sandboxed frame.
- **Type:** Once-only lazy startup, over a two-channel conversation between
  the page and the frame.
- **Language:** JavaScript
- **What it does:** Turns the sound on when the visitor asks, working around
  the browser rule that audio and camera may only start as a direct result of
  a real click.
- **Logic — loading:**
  - Preload the controller script when the artwork loads, with no audio.
  - Load Tone.js only on the first unmute. It is served from this site, and
    downloads bundle it as a blob URL exactly like OrbitControls ([§3.3](#s3-3)) —
    with `PluckSynth` swapped for `FMSynth` in bundles, where the audio
    worklet is unavailable.
- **Logic — the two channels, and why there are two:**
  - Ordinary messages — volume, octave, instrument, effects — travel by
    `postMessage`, with the sender verified.
  - **Gesture-critical toggles** — sound, camera theremin, hand control,
    camera background, microphone — do not. The parent page's click handler
    calls *synchronously* into the same-origin frame through
    `window.__creatrSonicGesture`.
  - The reason: WebKit's permission to act on a click does not survive a
    `postMessage` hop, so a relay alone can never reach `getUserMedia` on
    iOS.
  - `postMessage` remains the fallback for when that bridge is not up yet.
- **Logic — preserving the click's permission:**
  - Inside the engine, every camera and microphone path calls `getUserMedia`
    as its **first** await — before loading Tone.js or MediaPipe, either of
    which would outlast the window in which the click still counts.
  - The MediaPipe model is warmed in the background as soon as sound is
    enabled on a hand-tracking artwork.
- **Logic — in an exhibit wall:** only the focused artwork makes sound. The
  controller is torn down and rebuilt when focus moves.
- **Characteristics:**
  - The two channels exist for a browser constraint, not a design
    preference.
  - Ordering the awaits correctly is what makes camera and microphone access
    work on iOS at all.
- **Data Structures:**
  - Data Structure: **Hash Table**
  - Language: JavaScript
  - Type: Composite
  - *(the message payloads, and the bridge's exposed function table)*
- **Libraries:**
  - **Tone.js**: loaded lazily, on first unmute.
- **Complexity:**
  - Time — Total: O(1) for the synchronous bridge call, and O(1) for
    relaying a parameter update, both fixed-size. Simplified: **O(1)**.
  - Space — Total: O(1) — one controller per focused artwork, torn down
    before the next is built, so nothing accumulates as focus moves.
    Simplified: **O(1)**.

<a id="s12-5"></a>

### 12.5 Hand-tracking theremin — `handFrameStep()` / `loadHandLandmarkerOnce()` ([sonic-controller.js](public/assets/js/sonic-controller.js))

- **Role:** Helper — supports [§12.3](#s12-3) "Shared voice engine", supplying its
  melodic voice from hand position. Shares the camera pipeline with [§12.8](#s12-8),
  managed by [§12.9](#s12-9).
- **Type:** Continuous mapping from vision-model landmarks — no gesture
  recognition at all.
- **Language:** JavaScript
- **What it does:** Lets a visitor play notes by moving their hand in front
  of the camera, like a theremin.
- **Logic:**
  - Run MediaPipe `HandLandmarker` in video mode, on one hand, once per
    animation frame.
  - Take the pitch from the wrist's vertical position, inverted, spread over
    the configured octave range:
    `midi = 12·(octaveMin+1) + clamp((1−wrist.y)·semitoneRange, 0,
    semitoneRange)`.
  - Take the melodic voice's volume from the spread between wrist and middle
    fingertip, mapped from −30 dB to 0 dB across a spread of 0.05 to 0.35.
  - Do not smooth the landmarks at all. Continuity comes instead from an
    80 ms frequency glide (`rampTo`), which is what makes it sound like a
    theremin.
  - Start the note when a hand enters the frame, and release it when the hand
    leaves.
  - Only run at all when the `voices.hand_tracking` flag is on and the camera
    permission has been granted.
- **Logic — where the model comes from:** the vendor bundle, WASM, and model
  are served from this site under
  `public/assets/vendor/mediapipe-hands/`, with a CDN fallback if the local
  load fails, and a `creatr-hand-tracking-failed` event if both do.
- **Logic — the shared camera:** the stream and its hidden `<video>` are a
  reference-counted shared resource
  (`acquireHandCamera()` / `releaseHandCamera()`). The theremin, the
  steering subscriber ([§12.8](#s12-8)), and the camera-background consumer ([§12.8](#s12-8))
  each hold one reference, so a single permission prompt serves all three,
  and the stream is torn down only when the last holder lets go. One
  landmark loop feeds every consumer ([§12.9](#s12-9)).
- **Logic — recovering on Safari:**
  - If the model fails to start, clear the cached promise so one fresh
    attempt is allowed.
  - Begin inference against the live video.
  - On its first exception, switch to a 256×256 canvas copy, every third
    frame.
  - On a second failure, stop inference, release only the hand consumers'
    camera references, and report an explicit unavailable state.
- **Characteristics:**
  - The vision model is a black box, but the mapping around it is closed-form
    and clamped, so a landmark out of range can still only produce a note
    that is in range.
- **Data Structures:**
  - Data Structure: **Array**
  - Language: JavaScript
  - Type: Composite
  - *(the 21 landmarks MediaPipe returns for a hand)*
- **Libraries:**
  - **MediaPipe Tasks-Vision `HandLandmarker`**: finds the hand's landmarks.
  - **Tone.js**: plays the resulting note.
- **Complexity:**
  - Time — Total: O(1) per landmark frame for the pitch and volume mapping,
    which is fixed arithmetic on two coordinates, plus MediaPipe's own
    inference — a constant cost per frame that does not vary with input size.
    Simplified: **O(1)** per frame.
  - Space — Total: O(1) — one retained landmark frame and the glide state.
    Simplified: **O(1)**.

<a id="s12-6"></a>

### 12.6 Live mic voice with effects chain — `enableMic()` / `createEffectNode()` / `rebuildMicChain()` ([sonic-controller.js](public/assets/js/sonic-controller.js))

- **Role:** Helper — supports [§12.3](#s12-3) "Shared voice engine", adding the
  visitor's own microphone as a voice.
- **Type:** Audio-graph assembly — an ordered chain, rebuilt whole.
- **Language:** JavaScript
- **What it does:** Feeds the visitor's microphone through effects into the
  artwork's sound, mixing over everything else already playing.
- **Logic:**
  - Take one microphone `MediaStream` into a native
    `MediaStreamAudioSourceNode`.
  - Pass it through the enabled effects in a fixed order: distortion, chorus,
    tremolo, pitch shift, bitcrusher, flanger, ring modulator.
  - Connect that straight to the master output, deliberately bypassing the
    filter that is tuned for the synth voices.
  - Mix over the other voices rather than replacing them.
  - When any effect is toggled, tear the whole chain down and rebuild it
    (`rebuildMicChain()`), so the order is always right.
  - Build every effect through `createEffectNode()`, the single factory also
    used by the admin synth-effects chain, so the two cannot drift apart.
- **Logic — the iOS capture path:** the granted stream is used directly as
  the source. There is no second `Tone.UserMedia.open()` after the gesture. A
  failure stops its tracks, resumes the existing audio context, and never
  monitors the microphone dry.
- **Characteristics:**
  - There is no level analysis or metering — this is purely a processing
    chain.
  - Off by default, and never saved: it touches neither the sound settings
    nor the database.
  - An unsupported browser or a refused permission dispatches
    `creatr-mic-failed`, and everything else keeps playing.
- **Data Structures:**
  - Data Structure: **List**
  - Language: JavaScript
  - Type: Composite
  - *(the effect nodes, connected in a fixed order)*
- **Libraries:**
  - **Tone.js**: every effect node, and the master bus.
- **Complexity:**
  - Time — Total: O(e) for e = number of enabled effects, at most 7 — one
    teardown and rebuild per toggle. Simplified: **O(1)**, since e is a small
    fixed maximum.
  - Space — Total: O(e) for the live chain. Simplified: **O(1)**.

<a id="s12-7"></a>

### 12.7 Sonic extras schema — `validate_art_piece_sonic_extras()` ([art-piece-generation.php](public/app/helpers/art-piece-generation.php))

- **Role:** Helper — supports [§12.3](#s12-3) "Shared voice engine" with the
  admin-tuned half of the sound design, alongside [§12.1](#s12-1)'s AI-authored half.
- **Type:** Lenient normalisation, the same family as [§12.1](#s12-1).
- **Language:** PHP
- **What it does:** Checks the sound settings an admin edits by hand —
  separate from, and never overwriting, the ones the AI wrote.
- **Logic:**
  - Coerce or default every field. Nothing here is ever an error.
  - `voices.hand_tracking`: defaults to false.
  - A `synth.effects` block: the seven effects from [§12.6](#s12-6), each disabled by
    default, with clamped parameters.
  - `synth.ambient_sample`: `{enabled, media_id}`, where the media id must
    pass `MediaFile::isActiveOfKind(id, 'audio')`. If it does not, the sample
    quietly switches itself off.
- **Logic — where the sample comes from:** audio uploads arrive through the
  [§7.3](#s7-3) pipeline — a content-sniffed mp3, ogg and wav allowlist, a 32 MB cap,
  and the `media_audio` feature flag.
- **Characteristics:**
  - Being separate from [§12.1](#s12-1) is what lets an admin tune the sound without
    their edits being overwritten the next time the AI touches the artwork.
- **Data Structures:**
  - Data Structure: **Hash Table**
  - Language: PHP
  - Type: Composite
  - *(the extras record, with its fixed set of named fields)*
- **Libraries:**
  - **PDO** (built into PHP): the media-id check.
- **Complexity:**
  - Time — Total: O(1) — a fixed number of fields coerced independently: the
    hand-tracking flag, 7 effects, and the sample descriptor, each O(1)
    beyond one `MediaFile::isActiveOfKind()` lookup.
    Simplified: **O(1)**.
  - Space — Total: O(1) — one fixed-shape record. Simplified: **O(1)**.

<a id="s12-8"></a>

### 12.8 Clutched-gestural camera control and camera background — `enableHandControl()` / `createClutchedGestureRouter()` / `acquireCameraFeed()` ([sonic-controller.js](public/assets/js/sonic-controller.js)); `handCommand` consumers ([piece-runtime.js](public/assets/js/piece-runtime.js), [immersive-gallery.js](public/assets/js/immersive-gallery.js), export twins in [piece-render.php](public/app/helpers/piece-render.php))

- **Role:** Core — the steering and camera-background capability. It shares
  [§12.5](#s12-5)'s camera pipeline and [§12.9](#s12-9)'s lifecycle management, but is its own
  feature with its own visitor toggles, and does not require sound at all.
- **Type:** A stabilised landmark classification state machine, a bounded
  camera command adapter, and a texture substitution.
- **Language:** JavaScript
- **What it does:** Lets a visitor steer an artwork's camera with their hand,
  and optionally show the camera feed behind the artwork so it appears to sit
  in their own room.
- **Logic — the clutch, and why there is one:**
  - The existing one-hand landmark loop publishes each frame once, after a
    handedness-score gate: below 0.75, the frame is treated as "no hand", to
    filter out low-confidence false positives.
  - Stabilise the wrist exponentially, with a smoothing factor derived from
    the established 0.22-per-60 Hz coefficient but computed from real elapsed
    time, so the behaviour does not change with frame rate.
  - Classify the hand as open, pointing, or a fist from fingertip-to-joint
    distances, requiring the pose to hold for 180 ms.
  - Use the normalised thumb-to-index distance as a clutch, with separate
    thresholds for engaging and releasing.
  - Engage that clutch only after the pinch has been held for a 160 ms
    **pinch dwell** — so brief accidental pinches, from typing or a resting
    hand, emit nothing at all.
- **Logic — how movement becomes camera commands:**
  - Un-pinched steering is not gated on pose, and is mapped through a
    per-engine **strategy registry**.
  - The default strategy emits *relative* orbit changes from wrist movement
    against the last emitted anchor, with a 0.008 dead zone — so slow
    deliberate movement accumulates until it crosses that threshold, and a
    completely static hand emits nothing by construction.
  - `c2_interactive` is the one exception, keeping an absolute
    wrist-to-pointer mapping, because it positions a cursor rather than a
    camera.
  - Pose classification decides only one thing: travel versus orbit, at the
    moment the pinch locks.
  - Wrist displacement emits bounded travel or orbit; a change in palm scale
    emits bounded zoom.
- **Logic — the bounds that keep the artwork on screen:** each surface clamps
  commands to content-aware limits, so no burst of commands can carry the
  artwork out of view.
  - Three.js: zoom between 0.2× and 4× the authored camera-to-target
    distance, and travel within a radius of 4× that framing distance.
  - A-Frame: a 24-unit radius around the authored position.
  - Downloads: a fixed 40-unit zoom cap.
  - Releasing, or losing the hand, emits `stop` without resetting the
    position.
- **Logic — handing control back on A-Frame:**
  - Arming records and then sets `look-controls` `enabled:false`, which is
    that component's own gate, and pauses wasd-controls.
  - Both the hand hooks and look-controls drive the same camera entity's
    `object3D`.
  - Disarming seeds look-controls' internal pitch and yaw from the
    hand-driven position before re-enabling it, so a manual drag resumes
    exactly where steering left off.
- **Logic — what the visitor sees:**
  - Steering status — "Preparing hand steering…", ready, or unavailable —
    and the router's mode labels (Look, Orbit, Move) render in one
    bottom-centre pill on every surface.
  - The control-panel status element remains only as a hidden mirror for
    assistive technology.
  - Reset view is never locked out. It works during steering, tilt, camera
    and microphone in any combination, because the runtime ignores steering
    commands for the 360 ms of the reset animation (`resettingView`).
- **Logic — how each surface responds:**
  - Surface adapters translate only those abstract commands, through their
    existing camera operations.
  - Interactive C2 keeps its synthetic pointer contract in immersive
    pointer-steering contexts.
  - In a regular spatial shell, authored C2 interaction is deliberately
    suspended while the artwork is spatially displaced, so one gesture cannot
    manipulate the artwork and its presentation at the same time.
  - Steering Off freezes the position. Reset restores the framing without
    changing the steering state, and gives authored input back only once
    steering is Off.
  - If classification support is missing, the older wrist-position hook
    remains as a fallback.
- **Logic — staying smooth regardless of frame rate:**
  - The 0.22 smoothing coefficient is converted from its nominal 60 Hz basis
    into an elapsed-time factor.
  - A single brief `unknown` classification is tolerated for up to 100 ms.
  - Output from a slow sample is spread across at most four animation
    frames.
  - Travel repeats its velocity command, while orbit and zoom divide their
    total change — which preserves both the speed and the distance moved
    without asking MediaPipe for more inference.
- **Logic — the instructional guide:**
  - Compatible surfaces render the hand button and five slides from
    `immersive_stage_hand_guide_markup()`.
  - That dialog is entirely independent of the landmark pipeline: it advances
    a bounded slide index, traps focus while open, closes by button, backdrop
    or Escape, returns focus to whatever opened it, and never touches the
    camera or hand toggles.
  - On mobile it becomes a full-viewport sheet; on larger screens, a centred
    card.
  - The same generated helper serves the live regular, immersive, collection,
    embed, and downloaded documents.
- **Logic — camera background ("Show camera"):**
  - `acquireCameraFeed()` hands the shared hidden `<video>` to the
    bootstrap's `setBackgroundVideo` hook.
  - Every surface supports adjustable opacity.
  - Three.js and A-Frame render a mirrored `THREE.VideoTexture` on a
    **camera-attached blended quad**: a full-frustum plane parented to the
    artwork's camera, drawn first (`renderOrder −1`, no depth test or write)
    so the artwork draws over it. `MeshBasicMaterial` with
    `transparent: true` gives the opacity slider real blending, and at full
    opacity it looks identical to the older opaque background swap, which
    could not blend and was replaced.
  - If the render camera has no parent when the quad attaches — an artwork
    that never framed its own camera — the quad is parented to the A-Frame
    camera **entity's** `object3D`, never to the scene root. That entity is
    the transform hand steering rotates; parenting to the scene root would
    silently disconnect the render camera from steering the moment the camera
    view was switched on.
  - The relevant twins: `createCameraBlendQuadHooks()` in piece-runtime.js,
    `piece_export_camera_blend_quad_members()` for downloads, and
    `createCameraBlendQuadController()` in immersive-gallery.js.
  - The quad refits to the frustum in `onBeforeRender` every frame, because
    artworks own their own render loops and may animate field of view or
    aspect ratio.
  - p5, plain and interactive C2, and SVG instead register a mirrored,
    pointer-transparent DOM video overlay.
  - The parent interface shows each control row only after the frame's
    handshake (`handControlSupported` / `cameraBgSupported`) confirms the
    hook exists, and the `creatr-sound-camera-bg-state` reply carries the
    hook's current opacity, so sliders start at the real default — 0.35 for
    the DOM overlay, 1.0 for the quad and the gallery wall.
  - Mounted immersive Three.js and A-Frame viewers expose the same
    capabilities through `getPieceInteractionController()`.
  - The mounted **gallery room** — the p5, C2 and SVG immersive views —
    projects the mirrored feed onto the room's back wall instead
    (`createGalleryWallCameraController()`): the wall material's map is
    swapped for the `VideoTexture`, blended by opacity over the room's
    ambient colour, and restored exactly when switched off. The framed
    artwork then reads as hanging in the visitor's own space, and because the
    feed is in the scene, a room screenshot captures it with no extra
    compositing.
  - Standalone and immersive downloads register the same hook contract for
    every engine.
- **Logic — composing a 2D screenshot with the camera:**
  - Live and standalone p5, C2 and SVG runtimes register the same hook
    contract.
  - The overlay defaults to 35% opacity, without changing the artwork's
    bitmap, its pointer rectangle, or the generated draw loop.
  - `window.__creatrComposeCapture` builds an explicit temporary canvas
    holding the artwork plus the current mirrored camera frame.
  - If an active video has no ready frame, capture fails clearly rather than
    quietly omitting the layer the visitor can see.
  - Every PNG entry point calls this composition hook before validation and
    encoding — including the downloaded document's own camera button.
- **Logic — who owns the camera in a mounted view:**
  - While a clutch is active, the router owns the relevant degree of freedom,
    while still calling the existing navigation operations.
  - Direct Three.js and A-Frame keep their established ownership. Gallery
    rooms suppress competing pointer rotation but keep translation, zoom, and
    composed device orientation.
  - Disabling steering restores exactly the modes that were active before,
    and keeps the camera where steering left it.
  - For the two OrbitControls-backed paths — native Three.js and mounted
    gallery rooms — `bakeOrbitHandPose()` reads the displayed orientation,
    preserves the existing camera-to-target distance, moves the target onto
    that visible forward direction, and calls `releaseHandOffset()` to
    discard leftover offset state without easing back towards home. Ordinary
    pointer, touch, wheel, keyboard and button navigation therefore resumes
    from the hand-directed position.
- **Logic — launch position versus reset position, in downloads:**
  - Each native Three.js, A-Frame, mounted-gallery or collection-room
    controller first snapshots its canonical fitted position, then applies
    the optional camera position serialised at download time.
  - Reset always animates to the canonical snapshot — never back to the
    transient position that happened to be current when the ZIP was
    requested.
- **Logic — teardown:** a failure, or the viewer closing, clears the landmark
  subscriber, releases the shared camera reference, restores the controls,
  removes the blended quad or restores the gallery wall material, and
  disposes the `VideoTexture`.
- **Logic — the final fallback, device tilt:**
  - When both direct-video and canvas inference fail, the steering control
    becomes "Use device tilt".
  - Regular runtimes and downloads map beta and gamma into the existing
    hand-point hook; immersive Three.js reuses gyroscope control; immersive
    A-Frame pauses its competing look controls.
  - It is labelled device motion, never hand tracking. The theremin has no
    substitute.
  - The tilt path claims and releases the same steering-ownership hook as
    hand control, so tilt frames are never silently dropped by the
    exclusivity guard.
- **Characteristics:**
  - Frames are processed live for landmarks and texture only. Nothing is
    recorded, stored, or transmitted.
  - Both toggles are per-visitor opt-ins, on top of the sound toggle.
  - Every emitted command is bounded, so no sequence of gestures can lose the
    artwork.
- **Data Structures:**
  - Data Structure: **Array**
  - Language: JavaScript
  - Type: Composite
  - *(the 21 landmarks per frame, and the bounded trace ring of at most 200
    entries)*
  - Data Structure: **Hash Table**
  - Language: JavaScript
  - Type: Composite
  - *(the per-engine strategy registry, and the router's state: smoothed
    wrist, anchors, dwell timestamps)*
- **Libraries:**
  - **MediaPipe Tasks-Vision `HandLandmarker`**: the landmarks being
    classified.
  - **Three.js**: the `VideoTexture`, the blended quad, and the camera
    operations each command drives.
  - **A-Frame**: the camera entity whose `object3D` steering rotates.
- **Complexity (per landmark frame, after inference):**
  - Time — Total: O(21 + p + c), where 21 is the fixed landmark count walked
    for classification and pinch geometry, p ≤ 4 is the number of frames a
    slow sample's output is spread across, and c is the constant per-command
    adapter work — spherical conversion and clamping.
    Simplified: **O(1)**, since every per-frame cost is a fixed constant.
    Across a session of f delivered frames, the loop is O(f).
  - Space — Total: O(21 + r) — one retained landmark frame, the router's
    state, at most 4 queued frames, and r trace-ring entries, bounded at 200.
    Simplified: **O(1)**, since every buffer has a constant bound and nothing
    accumulates per frame.
  - MediaPipe's own inference dominates the wall time, but it is constant per
    frame with respect to scene or input size.

<a id="s12-9"></a>

### 12.9 Camera-stream health, landmarker lifecycle, and visibility constraints — `acquireSharedCamera()` / `preloadHandTracker()` / `loadHandLandmarkerOnce()` ([sonic-controller.js](public/assets/js/sonic-controller.js))

- **Role:** Helper — supports [§12.5](#s12-5) "Hand-tracking theremin" and [§12.8](#s12-8)
  "Clutched-gestural camera control", owning the camera stream and the
  landmark model they both share.
- **Type:** Resource lifecycle management — reference-counted sharing, a
  memoized singleton, and health-check-then-repair.
- **Language:** JavaScript
- **What it does:** Keeps one camera and one hand-tracking model shared
  between every feature that needs them, and repairs the stream when the
  browser quietly breaks it.
- **Logic — sharing the camera:**
  - One hidden `<video>` and one `getUserMedia` stream serve the theremin,
    hand steering, and the camera view, tracked by reference counting.
  - Acquiring a microphone can make the browser renegotiate the capture
    session — muting or ending the cached video track while the stream object
    still looks fine.
  - So every reuse of the cached stream first checks track health: any track
    whose `readyState` is not `'live'`, or whose `muted` is true, invalidates
    the cache and forces a fresh acquisition.
  - A paused but otherwise healthy video element is recovered with `play()`,
    repeated defensively at the top of the landmark loop.
  - Replacing a stream keeps the same video element and reference counts, so
    existing `VideoTexture`s and overlays stay attached to something live.
- **Logic — the model, loaded once:**
  - The MediaPipe landmarker is a module-scope memoized singleton: one
    promise shared by every engine instance for the document's lifetime, so
    disposing one controller never closes another's model.
  - Asset URLs resolve absolutely from the controller script's own location,
    so dynamic `import()` and WASM fetches work inside sandboxed
    `about:srcdoc` frames.
  - A stable vendor fingerprint means editing the steering code never
    re-downloads the roughly 11 MB model and WASM payload.
  - `preloadHandTracker()` starts that work in the background as soon as
    steering intent appears — the panel opening, the button gaining focus, or
    the camera coming on — hiding the one-time WASM compile behind the time
    the visitor spends deciding.
  - An accessible `role="status"` pill narrates loading, ready, and failed.
- **Logic — the environmental constraint:** the landmark loop runs on
  `requestAnimationFrame`, which a browser freezes in a hidden or
  backgrounded tab. Steering therefore pauses silently and resumes with
  visibility — and any automated evidence about steering collected in a
  non-visible tab is invalid by construction.
- **Characteristics:**
  - One permission prompt serves every consumer.
  - The health check exists because a non-null stream object is not proof of
    a working stream.
- **Data Structures:**
  - Data Structure: **Hash Table**
  - Language: JavaScript
  - Type: Composite
  - *(the reference counts per consumer, and the memoized model promise)*
- **Libraries:**
  - **MediaPipe Tasks-Vision `HandLandmarker`**: the model being loaded once
    and shared.
- **Complexity:**
  - Time — Total: O(g + t + W) per acquisition, where g is the browser's own
    `getUserMedia` negotiation, t is the number of tracks health-checked, and
    W is the one-time WASM compile and model load — amortised to nothing
    across a document by the singleton, and hidden entirely when the
    pre-warm wins the race. Simplified: **O(1)** amortised, after first use.
  - Space — Total: O(V + M) — one shared video element and stream regardless
    of how many consumers there are, plus the resident model and WASM
    instance M of roughly 11 MB, held once per document.
    Simplified: **O(1)**, independent of artworks, consumers, and frames.

### Recipe Overview — Sonification pipeline

This recipe gives an artwork a voice: as a visitor moves through a piece,
plays its on-screen keys, raises a hand in front of their camera, or speaks
into their microphone, sound is produced in a mood the piece's creator
described in plain words. It exists so sound can be added safely and
optionally: the description is reduced to a small set of musical parameters
that are always valid, nothing plays until the visitor asks for it, camera
and microphone are separate opt-ins, and a piece whose sound data is broken
simply stays silent rather than failing.

### Recipe Pseudocode — Sonification pipeline

```
RECIPE Sonic.FeelToSound
INPUT   a ```sonic``` JSON block from generation (§3), OR the admin's feel
        text; the admin extras (voices, effects, ambient sample); and at
        view time, the artwork's mover (camera | pointer | none) and the
        visitor's toggles (sound, camera, microphone)
OUTPUT  the checked settings and extras stored per version, and live
        layered voices while sound is on — or silence, but never an error

STEP 1 — NORMALIZE              // make the settings playable, or say "none"
  Uses:   the sonic JSON (from INPUT — feel text is first turned into
          candidate JSON by the §12.2 keyword heuristic), and the admin
          extras JSON
  IF the JSON is unusable THEN
     RETURN null                // means "no sound"; never an error
  END IF
  instrument ← the nearest supported one (exact, then substring, then the
               default)
  scale      ← the nearest supported one, by the same rule
  tempo      ← clamp(round(tempo), 40, 220)
  feel       ← truncate(feel, 400)
  extras ← coerce {voices.hand_tracking, synth.effects, ambient_sample}
           // every field defaulted or clamped; a bad media id simply turns
           // the sample off
  NEXT: STEP 2 (passing the canonical settings and extras)

STEP 2 — STORE
  Uses:   the canonical settings and extras (from STEP 1)
  version.sonic_params ← settings
     // the column is probed first: if it does not exist, the feature is
     // simply off, and nothing crashes
  NEXT: STEP 3 (later, when someone views the artwork)

STEP 3 — ARM                    // a visitor opens it; sound is still OFF
  Uses:   version.sonic_params and extras, and the engine
  mover ← the camera (three/aframe) | the pointer (interactive c2) | none
  wait for the sound toggle to arrive from the verified parent window
  ON unmute:
     lazy-load sonic-controller.js, then Tone.js
     // the visitor's click is what satisfies the browser's autoplay rule
  engine ← CreatrSonicController.create(settings, extras, mover)
  NEXT: STEP 4

STEP 4 — VOICES                 // independent layers, one tick per frame
  Uses:   engine (from STEP 3). Every note is rate-limited to a half-beat
          (minInterval = (60/tempo)·1000/2)
  WHILE sound is enabled DO
     AT THE SAME TIME
        BRANCH A (ambient):  midi ← 48 + scale[walk++ mod |scale|]
                             play(midi)
                             // continuous — NEVER gated on holding still
                             // (or loop the admin's ambient_sample instead)
        BRANCH B (movement): speed ← |position − previous position|
                             IF speed ≥ 0.002 THEN
                                midi ← 48 + scale[walk++ mod |scale|]
                                       + 12·min(2, floor(|dy|·25))
                                play(midi)
                             END IF
        BRANCH C (melodic):  the piano keys give discrete notes
                             IF hand tracking is enabled (opt-in camera) THEN
                                pitch  ← (1 − wrist.y) across the octave
                                          range
                                volume ← the finger spread
                                with an 80 ms glide (§12.5)
                             END IF
        BRANCH D (microphone):
                             IF the microphone is enabled (opt-in) THEN
                                UserMedia → the ordered effects chain →
                                the master bus (§12.6)
                             END IF
     END
  END WHILE
  RETURN                        // muting or teardown disposes of the voices
```

### Recipe Instructions — Sonification pipeline

1. When an artwork is generated, the AI may also describe how movement
   around it should sound — a tempo, a musical scale, and an instrument —
   optionally guided by the creator's plain-language description of the feel.
2. The system tidies that description into values it definitely supports:
   unknown instruments or scales become the closest available ones, and the
   tempo is kept within a sensible range. If the description is unusable, the
   piece simply has no sound — that is never treated as an error.
3. The tidied values are stored with that version of the artwork.
4. The piece's creator can additionally tune the sound in the admin: turn on
   hand tracking, enable audio effects, or upload a looping background
   sample — each setting checked and corrected the same forgiving way.
5. When a visitor views the piece, sound stays off until they press the sound
   button; only then is the audio engine loaded and started.
6. While sound is on, several independent layers play together: a gentle
   continuous background pattern (or the uploaded sample), notes triggered
   by the visitor's movement — rising to a higher register with vertical
   motion — and notes the visitor plays on the on-screen keys.
7. Two further layers are separate opt-ins with their own permission
   prompts: raising a hand in front of the camera plays a continuous
   theremin-like tone (hand height sets the pitch, finger spread the
   volume), and the visitor's microphone can be mixed in through selectable
   audio effects. Neither ever turns on by itself, and neither is recorded
   or stored.
8. Muting stops everything; in a gallery wall, only the artwork currently in
   focus makes sound.

### Recipe Diagram — Sonification pipeline

<!-- diagram pending — generate via the diagram thread -->
![Sonification Pipeline Diagram](diagrams/sonification_pipeline.png)

### Analysis — Sonification pipeline

**Edge cases**
- Engines with no motion signal (p5, svg, plain canvas) skip the movement
  voice entirely — the ambient voice is their base soundtrack, and the
  melodic/mic voices still work.
- A `sonic_params` column missing on a drifted deployment → the feature
  reports unsupported and every piece is silent; no crash (probe pattern,
  [§9.6](#s9-6)).
- Scale-name shadowing ("lydian" inside "mixolydian") is prevented by
  checking longer names first in the [§12.2](#s12-2) heuristic.
- Offline exports play with zero network: sonic-controller.js and Tone.js
  ship in the bundle as blob URLs, with the one worklet-dependent instrument
  substituted. Collection bundles can pass `exclude_hand_tracking` to keep
  the ~19 MB MediaPipe payload out unless a piece actually enables it
  (`piece_export_version_has_hand_tracking()`).
- Single-piece downloaders may independently narrow the melodic keyboard and
  hand-tracking voices through [§3.3.4](#s3-3-4). This is an export-copy transformation,
  not a sonic-engine mutation: mic, hand-control, camera-background, gesture
  bridge, and shared camera algorithms in [§§12.4–12.8](#s12-4) are unchanged.
- A-Frame's built-in WASD controls are disabled (`disableAFrameWASD()` in
  both runtimes) so navigation is arrow-keys-only and letter keys are free
  for the melodic voice's piano mapping — the input namespaces can't
  collide.

**Failure points**
- *Fail-open everywhere* (it degrades and keeps going):
  - Malformed sonic JSON or extras are coerced, or become null.
  - If Tone.js or sonic-controller.js fails to load, the toggle reports
    unavailable and rendering is unaffected.
  - If MediaPipe fails locally, it falls back to the CDN, and then to a
    `creatr-hand-tracking-failed` notice.
  - A refused microphone permission dispatches `creatr-mic-failed`.
  - A note trigger that throws is swallowed.
  - Sound can only ever degrade towards silence. It has no route to break
    the visual artwork.
- *Audio-session recovery:* opening the microphone switches iOS to a
  play-and-record session, which can interrupt the audio context and stop a
  looping ambient sample. `recoverFromAudioSessionChange()` resumes the
  context, restarts the sample, and installs a `statechange` listener so the
  same recovery runs after any later interruption — a phone call, or Siri.
- *Privacy boundary:* camera frames and microphone audio are processed live
  and never stored or transmitted. Hand tracking and the microphone are
  separate per-visitor opt-ins, on top of the sound toggle.

**Efficiency**
- Each voice costs O(1) per tick, and notes are rate-limited to two per beat
  regardless of frame rate.
- Hand tracking adds model inference on every frame, which is by far the
  most expensive part — which is why it is opt-in and limited to one hand.
- Tone.js and the MediaPipe payload load once per frame document, and only
  after an explicit gesture.

**Potential improvements**
- Map movement speed to velocity/volume (dynamics), not just note emission —
  more expressive motion at the same O(1) cost.
- Let the sonic block optionally specify a base octave/register; today the
  C3 base is fixed and only vertical motion raises it.
- Down-sample the hand-tracking inference (e.g. every 2nd–3rd frame with the
  existing `rampTo` glide bridging the gap) — most of the theremin's
  continuity already comes from the glide, so this trades little fidelity
  for a large CPU saving on weak devices.
- Add light landmark smoothing (one-euro filter) before the pitch mapping if
  jitter proves audible; costs a small lag the glide currently hides.

---

<a id="s13"></a>

## 13. Frontend Presentation & Theme Runtime

Smaller client-side algorithms that shape presentation outside the immersive
gallery. These are self-contained enough not to need full recipes, but each
is a real algorithm with the usual characteristics.

<a id="s13-1"></a>

### 13.1 Celestial star field — [cosmos.js](public/assets/js/cosmos.js)

- **Role:** Core — the decorative star field behind the site's celestial
  theme.
- **Type:** Weighted random generation, plus staggered scheduling.
- **Language:** JavaScript
- **What it does:** Draws a night sky whose star colours follow the real
  distribution of stellar classes, and makes the artwork cards glow slightly
  out of step with one another.
- **Logic — colouring the stars:**
  - For each star, draw one random number and place it in a bucket weighted
    by stellar class: 8% blue-white (O and B), 14% white (A), 20% golden
    (F and G), 30% orange (K), 28% red-orange (M).
  - Give each bucket its own colour and glow.
  - The result approximates a real spectral-class distribution rather than
    picking colours arbitrarily.
- **Logic — staggering the card glows:** `staggerGlows()` gives each artwork
  card a CSS `animation-delay` of `(i·1.3) mod 11` seconds, through injected
  one-off rules. That decorrelates the pulses without a JavaScript timer per
  card.
- **Logic — shooting stars:** at most one is ever alive, and its animation
  loop runs *only while one is alive* — so the loop costs nothing when the
  sky is still.
- **Logic — low-power mode:** all of the above is skipped entirely.
- **Characteristics:**
  - Idle cost is genuinely zero, not merely small.
  - cosmos.js is example theme content delivered through the database
    (`custom_js`), not shipped site chrome. A fresh deployment does not load
    it.
- **Data Structures:**
  - Data Structure: **Array**
  - Language: JavaScript
  - Type: Composite
  - *(the weighted class buckets, and the generated star elements)*
- **Libraries:**
  - **None — vanilla JavaScript**: `Math.random`, DOM creation, and CSS
    animation.
- **Complexity:**
  - Time — Total: O(s) for s = number of stars, one weighted draw each over a
    fixed number of buckets, plus O(c) for the one-time delay assignment
    across c artwork cards. The shooting-star loop costs O(1) per frame while
    one is alive, and does not run at all otherwise.
    Simplified: **O(s + c)**.
  - Space — Total: O(s + c) for the generated elements.
    Simplified: **O(s + c)**.

<a id="s13-2"></a>

### 13.2 Infinite-scroll batch loading — [main.js](public/assets/js/main.js)

- **Role:** Core — how long listings load more content as the visitor
  scrolls.
- **Type:** Sentinel-triggered incremental fetching — driven by events, not
  by polling.
- **Language:** JavaScript
- **What it does:** Loads the next batch of items when the visitor scrolls
  near the end, sized to suit their screen.
- **Logic:**
  - `responsiveBatchSize()` sizes each batch from the viewport, so wider
    screens fetch more and rows stay full.
  - An `IntersectionObserver` watches a sentinel element at the end of the
    list, and fires the next fetch only when that sentinel scrolls into view.
  - Nothing polls the scroll position.
  - Append each batch until the source runs out.
- **Logic — the carousel in the same file:** it manages slide lifecycle as a
  small state machine, activating and deactivating slides as the index
  changes.
- **Characteristics:**
  - Because it is observer-driven, it costs nothing at all between triggers.
- **Data Structures:**
  - Data Structure: **List**
  - Language: JavaScript
  - Type: Composite
  - *(the appended items, in order)*
- **Libraries:**
  - **None — vanilla JavaScript**: `IntersectionObserver` and `fetch`.
- **Complexity:**
  - Time — Total: O(1) per trigger, since the observer callback fires only on
    intersection, plus O(b) to append a batch of size b, which is sized by
    the viewport rather than by the total number of items.
    Simplified: **O(b)** per batch, and **O(1)** while idle between triggers.
  - Space — Total: O(b) per batch as it is appended. Across a whole session
    of L loaded items, **O(L)**. Simplified: **O(b)** per batch.

<a id="s13-3"></a>

### 13.3 Rich-text iframe embed normalization — [tiptap-editor.js](public/assets/js/tiptap-editor.js)

- **Role:** Core — what the admin editor does with a pasted embed.
- **Type:** Two-form input normalisation, plus attribute allowlisting.
- **Language:** JavaScript
- **What it does:** `normalizeIframeInput()` accepts an embed as either a
  bare URL or a full `<iframe>` tag, and reduces it to a safe, minimal
  embed.
- **Logic:**
  - If the input is markup, parse it with `DOMParser`. It must contain a
    readable iframe with a non-empty `src`, and each way it can fail gets its
    own message.
  - If the input is a URL, it must be site-relative or http(s)
    (`isIframeSourceUrl()`). Anything else — `javascript:` in particular — is
    refused by the shape of the rule, not by looking for it.
  - Keep only a fixed set of attributes on what survives, plus a marker class
    (`buildIframeAttrs()`).
- **Characteristics:**
  - Safe by construction — the same allowlist shape as [§4.9](#s4-9).
  - Specific failure messages mean an admin can tell what was wrong with what
    they pasted.
- **Data Structures:**
  - Data Structure: **Tree**
  - Language: JavaScript
  - Type: Composite
  - *(the parsed markup, when the input was a tag rather than a URL)*
- **Libraries:**
  - **Tiptap**: the editor this normalisation feeds.
  - **None — vanilla JavaScript**: `DOMParser` for the markup form.
- **Complexity:**
  - Time — Total: O(n) for n = input length — one parse pass, which the URL
    form skips entirely in favour of an O(1) scheme check, plus a fixed-size
    attribute filter. Simplified: **O(n)**.
  - Space — Total: O(n) for the parsed node before attributes are stripped.
    Simplified: **O(n)**.

---

<a id="s14"></a>

## 14. Platform Utilities

The small shared predicates and transforms that the larger pipelines are
built on. The schema probes here are the primitives [§9.6](#s9-6) composes.

<a id="s14-1"></a>

### 14.1 Dot-path config traversal — `public_copy_path_get()` / `public_copy_path_set()` ([public-copy.php](public/app/helpers/public-copy.php))

- **Role:** Helper — supports the editable-copy system, which is what keeps
  site wording out of the code.
- **Type:** Recursive descent along a key path.
- **Language:** PHP
- **What it does:** Reads and writes a nested setting by a dotted name like
  `a.b.c`, so editable site copy can be addressed by stable keys.
- **Logic:**
  - Split the path on dots.
  - Walk down the nested array one key at a time.
  - Getting returns the value found, or a default if the path does not exist.
  - Setting creates any missing intermediate levels along the way.
- **Characteristics:**
  - Creating missing levels on set means a deep key can be written without
    the structure being prepared first.
  - This is what makes the "no site-specific content in code" convention
    practical.
- **Data Structures:**
  - Data Structure: **Hash Table**
  - Language: PHP
  - Type: Composite
  - *(the nested settings, walked key by key)*
- **Libraries:**
  - **None — vanilla PHP**.
- **Complexity:**
  - Time — Total: O(d) for d = path depth, one walk per read or write.
    Simplified: **O(d)**, and effectively **O(1)**, since these are short,
    fixed-depth config keys.
  - Space — Total: O(d) for levels created on a write, and none on a read.
    Simplified: **O(1)**.

<a id="s14-2"></a>

### 14.2 Inline-HTML sanitizer — `public_copy_sanitize_inline_html()` / `public_copy_is_safe_href()`

- **Role:** Core — the PHP counterpart of [§4.9](#s4-9), guarding editable copy.
- **Type:** Recursive rewrite of a document, with allowlists for tags,
  attributes and link schemes.
- **Language:** PHP
- **What it does:** Reduces admin-entered copy to a small set of safe
  formatting tags, keeping the words even when the markup goes.
- **Logic:**
  - Parse the input into a wrapper node, then walk it from the inside out.
  - Unwrap any element outside {a, strong, em, b, i, br, p, span}, keeping
    its children.
  - On the elements that stay, strip every attribute except a vetted few.
  - Keep an `href` only if it is site-relative, an anchor, or http(s),
    mailto, or tel (`public_copy_is_safe_href()`).
- **Characteristics:**
  - Allowing schemes rather than blocking them makes a `javascript:` URL
    structurally impossible, instead of something to be spotted.
  - Unwrapping rather than deleting means pasted content loses its markup,
    never its words.
- **Data Structures:**
  - Data Structure: **Tree**
  - Language: PHP
  - Type: Composite
  - *(the parsed document, walked from the inside out)*
- **Libraries:**
  - **`DOMDocument`** (built into PHP): the parse and the rewrite.
- **Complexity:**
  - Time — Total: O(n) for n = input HTML length — one walk, with
    constant-time tag, attribute and scheme checks per node.
    Simplified: **O(n)**.
  - Space — Total: O(n) for the rewritten document. Simplified: **O(n)**.

<a id="s14-3"></a>

### 14.3 Admin navigation gating — `admin_navigation_apply_feature_gating()` / `admin_navigation_is_active()` ([admin-navigation.php](public/app/helpers/admin-navigation.php))

- **Role:** Helper — the admin-side counterpart of [§7.4](#s7-4).
- **Type:** Filtering by a test, plus longest-prefix path matching.
- **Language:** PHP
- **What it does:** Hides admin navigation for switched-off features, and
  highlights whichever section the admin is currently in.
- **Logic:**
  - Drop navigation items whose feature flag is disabled.
  - Mark the current section by comparing paths, so that nested sections
    resolve to the most specific match rather than the first one.
- **Characteristics:**
  - Matching the most specific path is what stops a parent section
    highlighting when the admin is actually inside a child.
- **Data Structures:**
  - Data Structure: **List**
  - Language: PHP
  - Type: Composite
  - *(the navigation items, filtered in order)*
- **Libraries:**
  - **None — vanilla PHP**.
- **Complexity:**
  - Time — Total: O(n) for n navigation items, one filtering pass.
    Matching the active section costs O(n·p) for p = path segments per item,
    where p is small and fixed. Simplified: **O(n)**.
  - Space — Total: O(n) for the filtered result. Simplified: **O(n)**.

<a id="s14-4"></a>

### 14.4 Schema existence probes — `ah_table_exists()` / `ah_column_exists()` / `ah_existing_columns()` ([schema.php](public/app/helpers/schema.php))

- **Role:** Helper — the runtime half of [§9.6](#s9-6)'s convergence design. Every
  feature that might predate its own table depends on these.
- **Type:** Memoized existence tests, against the database's catalog.
- **Language:** PHP
- **What it does:** Lets a feature ask whether its table or column exists yet,
  so a not-yet-migrated deployment degrades instead of crashing.
- **Logic:**
  - Run one `INFORMATION_SCHEMA` query per thing asked about.
  - Remember the answer for the rest of the request, so repeat questions are
    free.
- **Characteristics:**
  - Features ask rather than assume, which is what lets comments ([§6](#s6)), sonic
    params ([§12](#s12)), and rate limits ([§9.2](#s9-2)) all degrade quietly on a deployment
    that has not caught up yet.
  - A probe returning false is the intended signal, not an error.
- **Data Structures:**
  - Data Structure: **Hash Table**
  - Language: PHP
  - Type: Composite
  - *(the memoized answers, one per thing asked about)*
- **Libraries:**
  - **PDO** (built into PHP): the catalog queries.
- **Complexity:**
  - Time — Total: O(1) amortised per probe — one catalog query, remembered
    for the rest of the request. Simplified: **O(1)**.
  - Space — Total: O(q) for q = distinct probes in a request, bounded by the
    fixed set of schema-dependent features. Simplified: **O(1)**.

<a id="s14-5"></a>

### 14.5 Connection-failure classification — `ah_is_pdo_connection_failure()` ([database-errors.php](public/app/helpers/database-errors.php))

- **Role:** Helper — the test behind several of the fail-open decisions
  elsewhere in this document.
- **Type:** Classifying an exception by its SQLSTATE code.
- **Language:** PHP
- **What it does:** Tells apart "the database is unreachable" from "this
  query is wrong", so the caller can show a maintenance page for one and a
  real error for the other.
- **Logic:**
  - Compare the exception's SQLSTATE against a small fixed set of
    connection-failure codes.
  - Return whether it is one of them.
- **Characteristics:**
  - Without this distinction, a temporary outage and a genuine bug would look
    identical to every caller.
- **Data Structures:**
  - Data Structure: **List**
  - Language: PHP
  - Type: Composite
  - *(the small fixed set of connection-failure codes)*
- **Libraries:**
  - **PDO** (built into PHP): the exception being classified.
- **Complexity:**
  - Time — Total: O(1) — one comparison against a fixed small set.
    Simplified: **O(1)**.
  - Space — Total: O(1). Simplified: **O(1)**.

<a id="s14-6"></a>

### 14.6 Env-file parsing — `ah_load_env_file()` ([env.php](public/app/helpers/env.php))

- **Role:** Helper — how every deployment gets its own configuration.
- **Type:** Line-oriented parsing, with a precedence rule.
- **Language:** PHP
- **What it does:** Reads the `.env` file, while letting real environment
  variables override anything it contains.
- **Logic:**
  - Parse each `KEY=value` line, skipping comments and blank lines.
  - Let the process environment always win over a file value.
- **Characteristics:**
  - That precedence is what keeps a host-level `DB_NAME` override working
    through the shared loader.
- **Data Structures:**
  - Data Structure: **Hash Table**
  - Language: PHP
  - Type: Composite
  - *(the parsed keys and their values)*
- **Libraries:**
  - **None — vanilla PHP**: line reading and string splitting.
- **Complexity:**
  - Time — Total: O(L) for L = file size — one parse pass, with an O(1)
    precedence check per key. Simplified: **O(L)**.
  - Space — Total: O(k) for k = distinct keys parsed. Simplified: **O(k)**.

### Analysis — Platform utilities (shared)

**Edge cases**
- The sanitiser ([§14.2](#s14-2)) unwraps unknown elements rather than deleting them,
  so pasted content loses its markup but never its words.
- Setting a dot-path ([§14.1](#s14-1)) creates any missing levels, so writing a deep
  key never requires the structure to exist first.

**Failure points**
- *Fail-open by design* (it degrades and keeps going): a schema probe
  ([§14.4](#s14-4)) returning false is the signal every optional feature relies on. A
  probe error surfaces as "feature absent", never as a crash.

**Efficiency**
- Everything here is either O(n) in its own input or O(1), with per-request
  memoization wherever a database query is involved.
- None of these run on a hot loop.

**Potential improvements**
- 14.2: use a shared sanitizer profile with [§4.9](#s4-9) (one allowlist definition,
  two renderers) so the PHP and JS sanitizers can't drift apart.
- 14.4: batch the per-column probes into one `ah_existing_columns()` call at
  bootstrap for features that check several columns; saves a few queries per
  request on cold caches.

---

## Data Structures

Which classic data structures this codebase actually uses, and which it
does not. Every algorithm entry's **Data Structures** field names one of
the eleven headings below, so the same structure is never described two
different ways in two places.

Each heading states whether the structure is **primitive** (holds a single
value) or **composite** (groups several values together). All eleven are
composite; primitives — strings, integers, floats, booleans, null — are the
values these structures hold.

Five of the eleven are genuinely not used here. They are recorded as absent
rather than matched to something that merely resembles them.

### Array

- **Type:** Composite
- **What it is:** A numbered sequence of values, read or written by
  position.
- **Used here:** Yes — it is the default container in both languages, so
  individual uses are not listed; that would mean citing nearly every
  function in this document. PHP indexed arrays, JavaScript `Array`s, and
  typed arrays such as the `Uint8ClampedArray` of pixels read by the
  blank-canvas check ([§3.3.1](#s3-3-1)) are all arrays. Where an array is doing
  something more specific than holding a general-purpose collection, it is
  described under that more specific heading instead.

### List

- **Type:** Composite
- **What it is:** An ordered run of values that code only adds to and reads
  through in order — the idea of a sequence, rather than a distinct
  structure.
- **Used here:** Yes, but always backed by an **Array**. PHP and JavaScript
  have no separate list type, so "list" in this document describes how an
  array is being used, not a different structure. Examples: the search
  results assembled in [§1.3](#s1-3), the parsed feed items iterated in [§2.2](#s2-2), and
  the patch set applied in [§3.2](#s3-2).

### Hash Table

- **Type:** Composite
- **What it is:** A collection that finds a value from a key immediately,
  without searching through the other entries.
- **Used here:** Yes. This heading covers PHP associative arrays,
  JavaScript object literals, `Map`s, and `Set`s — including fixed-field
  records and descriptors, which are hash tables with a known set of keys.
  Confirmed uses:
  - The `$seen` set that removes duplicate search terms in
    `search_parse_query()` ([search.php](public/app/helpers/search.php)) — [§1.1](#s1-1).
  - The `Set` of currently-held keyboard keys in
    `computeOrbitKeyboardMotion()`
    ([piece-runtime.js](public/assets/js/piece-runtime.js),
    [immersive-gallery.js](public/assets/js/immersive-gallery.js)) — [§4.3](#s4-3).
  - The `Map` used as an image cache in `loadImage()`, and the
    `activeRuntimes` map from gallery position to running artwork
    ([immersive-gallery.js](public/assets/js/immersive-gallery.js)) — [§4](#s4), [§5](#s5).
  - The `Set` of live-canvas positions returned by
    `selectProgressiveExhibitSlots()`, used only to ask "is this one live?" — [§4.7](#s4-7).
  - The list of images the prompt allowed, checked in
    `validate_art_piece_prompted_media_refs()`
    ([art-piece-generation.php](public/app/helpers/art-piece-generation.php)) — [§3.1.1](#s3-1-1).
  - The capability descriptor returned by
    `piece_sound_capability_contract()` — a fixed set of named fields — [§3.4](#s3-4).
- **Two things that look like this but are not:**
  `oauth_allowed_identity()` ([oauth.php](public/app/helpers/oauth.php))
  checks its allowlist by scanning it with `in_array()`, which reads every
  entry rather than jumping straight to one ([§9.5](#s9-5)). `feed_item_seen()`
  ([feed-ingest.php](public/app/helpers/feed-ingest.php)) leaves the
  "have we seen this before?" question to an indexed database lookup rather
  than holding a set in memory ([§2.2](#s2-2)).

### Tree

- **Type:** Composite
- **What it is:** Values arranged so each one has a single parent and any
  number of children, branching down from a single root.
- **Used here:** Yes. Confirmed uses:
  - HTML parsed into a document tree with PHP's `DOMDocument` and queried
    with `DOMXPath` in the A-Frame asset builder
    ([piece-render.php](public/app/helpers/piece-render.php)) — it walks
    from a parent element down to its descendants — [§3.3.2](#s3-3-2).
  - The browser's own page tree, walked recursively by
    `sanitizeArtPieceHtml()`
    ([immersive-gallery.js](public/assets/js/immersive-gallery.js)) to
    rebuild a cleaned copy — [§4.9](#s4-9).
  - The Three.js scene graph, walked by `scene.traverse()` to gather the
    bounding box the camera fits around — [§4.8](#s4-8).
- **Two things that look like this but are not:** the "parts tree" that
  assembles an exported document ([§3.3](#s3-3)) is tree-*shaped* when described —
  document, then imports, then runtime, then bootstrap, then the artwork's
  own code — but it is built by joining strings together in order, not by
  linking node objects that can be walked. Categories
  ([Category.php](public/app/models/Category.php),
  [BlogCategory.php](public/app/models/BlogCategory.php)) and navigation
  items ([NavigationItem.php](public/app/models/NavigationItem.php)) are
  flat: neither has a `parent_id`, so despite being the sort of thing a CMS
  usually nests, there is no category tree and no navigation tree here.

### Singly Linked List

- **Type:** Composite
- **What it is:** A chain where each item knows only the item after it, so
  it can be walked forwards but not backwards.
- **Used here:** Yes, in one place, and by borrowing the browser's
  structure rather than building one. The drag-and-drop reordering in
  [main.js](public/assets/js/main.js) walks `row.nextSibling` /
  `label.nextSibling` and calls `list.insertBefore()` to move an item —
  following the forward chain the page already maintains between
  neighbouring elements. See **Doubly Linked List** below for why this
  counts as the singly-linked case.

### Stack

- **Type:** Composite
- **What it is:** A pile where the last thing added is the first thing
  taken back off.
- **Used here:** **No.** There is no `SplStack` anywhere, and no place
  where values are pushed on and later popped off in reverse order. The
  only last-in-first-out behaviour is the one the language provides for
  free: recursion. `sanitizeArtPieceHtml()`'s `walk()` ([§4.9](#s4-9)) and the
  nested document assembly in
  [piece-render.php](public/app/helpers/piece-render.php) ([§3.3](#s3-3)) both rely
  on the runtime's own call stack, but neither builds a stack of its own.

### Queue

- **Type:** Composite
- **What it is:** A line where the first thing added is the first thing
  taken back off.
- **Used here:** **No.** There is no `SplQueue`, and nothing is drained
  item by item from the front over time. The `array_shift()` and
  `array_unshift()` calls that exist ([router.php](public/app/router.php)
  and several model files) each remove or add exactly one value once, which
  is not a queue. Feed items in `ingest_feed()` ([§2.2](#s2-2)) are handled in
  arrival order, which *looks* like a queue, but they are simply read
  through an array from start to end. The rate limiter ([§9.2](#s9-2)) counts
  requests in a database column rather than holding a queue of timestamps.

### Binary Search Tree

- **Type:** Composite
- **What it is:** A tree kept in sorted order, where each item has at most
  two children, so a value can be found by repeatedly halving the search.
- **Used here:** **No.** There is no node type with `left` and `right`
  children, PHP provides no built-in version, and nothing stands in for
  one. Sorted-order work is left to the database's own indexes instead.

### Heap

- **Type:** Composite
- **What it is:** A tree arranged so the largest (or smallest) value is
  always at the top, which makes "give me the best few" cheap.
- **Used here:** **No.** There is no `SplHeap`, `SplMinHeap`, `SplMaxHeap`,
  or `SplPriorityQueue`, and no hand-written equivalent. The one place a
  heap would fit naturally is `selectProgressiveExhibitSlots()` ([§4.7](#s4-7)),
  which picks the few nearest artworks to keep running live — it sorts the
  entire list and then takes the first few, rather than using a heap. That
  entry's own Potential improvements already notes a heap as a possible
  upgrade, which confirms it is not one today.

### Graph

- **Type:** Composite
- **What it is:** Values connected to each other freely, in any pattern,
  including loops back to where you started.
- **Used here:** **No.** Nothing holds connections as an adjacency list or
  matrix, and nothing performs a breadth-first or depth-first search. Every
  appearance of the word "graph" in this codebase means something else: the
  Facebook/Meta **Graph API**, which is an external service name
  ([FacebookAdapter.php](public/app/lib/syndication/FacebookAdapter.php),
  [InstagramAdapter.php](public/app/lib/syndication/InstagramAdapter.php),
  [oauth.php](public/app/helpers/oauth.php)), or **Open Graph** preview
  tags ([admin/pages/form.php](public/app/views/admin/pages/form.php)).
  `AdapterFactory::create()` ([§8.2](#s8-2)) and `oauth_provider_registry()` ([§9.5](#s9-5))
  each pick one item from a flat list by name — a single lookup, not a
  network of connections.

### Doubly Linked List

- **Type:** Composite
- **What it is:** A chain where each item knows both its neighbours, so it
  can be walked in either direction.
- **Used here:** **Not as such.** The browser's page structure genuinely is
  one — every element knows both `nextSibling` and `previousSibling` — but
  no code in this repository ever walks backwards. The reordering UI in
  [main.js](public/assets/js/main.js) only ever follows `nextSibling`, so
  in practice this codebase uses that structure in the singly-linked
  direction only.

---

## Libraries

Every library this codebase relies on, and what it does here. Built-in
parts of PHP and JavaScript are listed alongside the third-party packages,
so an entry's **Libraries** field always has something to point at — even
when the answer is "nothing external, just the language itself."

What happens if a vendor changes its terms, disappears, or breaks its API —
and what the self-hosting alternative would be — is recorded in
[docs/dependencies.md](docs/dependencies.md) and is not repeated here.

### PHP (backend)

| Library | Version | What it does here |
|---|---|---|
| `phpmailer/phpmailer` (Composer) | ^7.0 | Sends the contact form's email through an authenticated mail server. [Details](docs/dependencies.md#phpmailer). |
| `guzzlehttp/guzzle` (Composer) | ^7.0 | Makes the outbound web requests: every social-media adapter that publishes a post ([§8](#s8)) and every call to an AI vendor ([§11](#s11)). [Details](docs/dependencies.md#guzzlehttp-7). |
| `PDO` (built into PHP) | with PHP ^8.1 | Talks to the database. Everything in this document that reads or writes data goes through it — search ([§1.2](#s1-2)), feed de-duplication ([§2.2](#s2-2)), schema checks ([§9.6](#s9-6), [§14.4](#s14-4)), rate limiting ([§9.2](#s9-2)). |
| `DOMDocument` / `DOMXPath` (built into PHP) | with PHP ^8.1 | Reads HTML as a **Tree** so it can be searched and rewritten: the A-Frame asset builder ([§3.3.2](#s3-3-2)) and the HTML sanitiser ([§14.2](#s14-2)). |
| `openssl_encrypt` / `openssl_decrypt` (built into PHP) | with PHP ^8.1 | Encrypts and decrypts stored secrets, such as saved AI vendor keys ([§9.1](#s9-1)). |
| `hash()` (built into PHP) | with PHP ^8.1 | Turns a value into a fixed-length fingerprint — used for an older key format ([§9.1](#s9-1)) and for identifying someone in the audit log without storing who they are ([§9.3](#s9-3)). |

### JavaScript (frontend)

Each of these is either served from this site or loaded from a public CDN;
[docs/dependencies.md](docs/dependencies.md) records which, and the risk
that carries.

| Library | Version | What it does here |
|---|---|---|
| Three.js — with `OrbitControls`, `GLTFLoader`, `DeviceOrientationControls` | r160 | Draws and moves through 3D. It powers the immersive gallery's room, its camera framing and orbiting, and its 3D model loading ([§4.1–4.10](#s4-1)), and renders artworks built on the `three` and `aframe` engines ([§3.3](#s3-3)). Its scene graph is the **Tree** that [§4.8](#s4-8) walks to frame the camera. [Details](docs/dependencies.md#threejs-deviceorientationcontrols-self-hosted). |
| A-Frame | self-hosted | Builds VR-capable 3D scenes from HTML tags. Runs the `aframe` artwork engine and the gallery wall ([§3.3.2](#s3-3-2), [§3.5](#s3-5)). [Details](docs/dependencies.md#a-frame-runtime-self-hosted). |
| C2.js | 1.0.9 | Draws the 2D interactive artworks made with the `c2_interactive` engine ([§3.4](#s3-4), [§12.8](#s12-8)). |
| p5.js | 1.9.0 | Draws the sketch-style artworks made with the `p5` engine ([§3.3](#s3-3)). |
| Tone.js | self-hosted | Makes the sound. It provides the instruments and effects behind movement sonification ([§12.3](#s12-3)) and the live microphone chain ([§12.6](#s12-6)). [Details](docs/dependencies.md#tonejs-self-hosted). |
| MediaPipe Tasks-Vision `HandLandmarker` | 0.10.8 | Finds the position of a visitor's hand in the camera feed, which drives the hand-played theremin ([§12.5](#s12-5)) and gesture steering of the camera ([§12.8](#s12-8), [§12.9](#s12-9)). [Details](docs/dependencies.md#mediapipe-handlandmarker-self-hosted). |
| Tiptap | via esm.sh | Runs the admin rich-text editor, including how it handles pasted embeds ([§13.3](#s13-3)). [Details](docs/dependencies.md#tiptap-rich-text-editor-via-esmsh-cdn). |

---

## Summary by algorithm type (per the source article's taxonomy)

| Type | Where used |
|---|---|
| Brute-force | Slug collision probing ([§7.1](#s7-1)), excerpt truncation ([§2.1](#s2-1)), zip-path collision suffixing ([§3.3.2](#s3-3-2)) |
| Searching | FULLTEXT/LIKE retrieval ([§1.2](#s1-2)), snippet term scan ([§1.3](#s1-3)), patch matching ([§3.2](#s3-2), [§10](#s10)), GUID dedup ([§2.2](#s2-2)), raycasting ([§4.4](#s4-4)), media-ref harvest ([§3.3.2](#s3-3-2)) |
| Sorting | Delegated to DB indexes ([§6.1](#s6-1)); single insertion step in reorder ([§7.2](#s7-2)); weighted-distance sort for live slots ([§4.7](#s4-7)) |
| Recursive | Redaction traversal ([§9.4](#s9-4)), document assembly ([§3.3](#s3-3)), DOM sanitizers ([§4.9](#s4-9), [§13.3](#s13-3), [§14.2](#s14-2)), dot-path traversal ([§14.1](#s14-1)) |
| Greedy | Live-render budgeting + slot selection ([§4.5](#s4-5), [§4.7](#s4-7)), post-text truncation under budget ([§8.1](#s8-1)), LIKE-branch trade-off ([§1.2](#s1-2)) |
| Randomized | LLM generation ([§3.1](#s3-1), [§10](#s10), [§11](#s11)), crypto IVs ([§9.1](#s9-1)), star-field categorical sampling ([§13.1](#s13-1)) |
| Divide and combine | Collection bundle assembly ([§5.1](#s5-1)) |
| Counting / windowing | Rate limiting ([§9.2](#s9-2)) |
| Geometric (closed-form) | Gallery layout, camera fit, letterboxing ([§4.1–4.6](#s4-1)); auto-fit box union ([§4.8](#s4-8)) |
| Protocol / state machine | OAuth flow ([§9.5](#s9-5)), soft-delete lifecycle ([§6.3](#s6-3)), schema convergence ([§9.6](#s9-6)), purpose-domain scoping ([§3.1.2](#s3-1-2)), sound-toggle handshake ([§12.4](#s12-4)), clutched gesture pose/pinch-dwell classification ([§12.8](#s12-8)) |
| Strategy / dispatch | Syndication adapters ([§8.2](#s8-2)), provider transport routing ([§11.1](#s11-1)), export media-ref dispatch ([§3.3.2](#s3-3-2)), engine bootstrap selection ([§3.3](#s3-3)), per-engine gesture-mapping registry ([§12.8](#s12-8)) |
| Normalization / classification | Sonic-parameter coercion ([§12.1–12.2](#s12-1)), response-shape extraction + truncation classification ([§11.3–11.4](#s11-3)), model-id normalization ([§11.2](#s11-2)), blank-frame classifier ([§3.3.1](#s3-3-1)), connection-failure classification ([§14.5](#s14-5)), A-Frame look-controls/camera normalization ([§3.3.2](#s3-3-2)), MediaPipe handedness-score gating ([§12.8](#s12-8)) |
| Validation chain | Upload pipeline ([§7.3](#s7-3)), view-state decode/clamp ([§3.3.3](#s3-3-3)), iframe embed normalization ([§13.3](#s13-3)), content-aware gesture roam/zoom clamping ([§12.8](#s12-8)) |
| Heuristic / sampled mapping | Motion→note mapping ([§12.3](#s12-3)), hand-tracking theremin ([§12.5](#s12-5)), feel-text keywords ([§12.2](#s12-2)), auto-fit subject isolation ([§4.8](#s4-8)), relative-motion deadzone steering mapping ([§12.8](#s12-8)) |
| Pipeline / graph assembly | Mic effects chain rebuild ([§12.6](#s12-6)), export module-syntax guard ([§3.3](#s3-3)) |
| Resource lifecycle | Shared camera stream health-check-then-repair + memoized MediaPipe singleton ([§12.9](#s12-9)) |
