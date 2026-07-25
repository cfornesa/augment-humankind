<a id="portal"></a>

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

Each functional area has its own file under [`algorithms/`](algorithms). The
conventions above, the appendices below, and the improvement plan stay here.

| § | Section | What it covers |
|---|---|---|
| 1 | **[Site Search](algorithms/SiteSearch.md)** | Parsing what a visitor typed, searching for it safely, and building the highlighted previews. |
| 2 | **[Blog](algorithms/Blog.md)** | Post excerpts, importing external RSS/Atom feeds, and the authored-post fan-out. |
| 3 | **[Art Pieces (AI art pipelines)](algorithms/ArtPieces.md)** | Generating artwork with AI, refining it by find-and-replace, and packaging it to run offline. |
| 4 | **[Immersive Gallery / Exhibits](algorithms/ImmersiveGallery.md)** | Laying out the 3D gallery, framing its camera, navigating it, and budgeting what runs live. |
| 5 | **[Collections (downloads / bundling)](algorithms/Collections.md)** | Bundling a whole collection into one archive that works with no internet connection. |
| 6 | **[Comments & Reactions](algorithms/CommentsReactions.md)** | Reading and shaping comments, checking ownership, and making deletion reversible. |
| 7 | **[Content Management](algorithms/ContentManagement.md)** | The shared pieces: web addresses, manual ordering, uploads, and navigation gating. |
| 8 | **[Syndication](algorithms/Syndication.md)** | Composing a post to fit each platform's limits, and dispatching it to the right adapter. |
| 9 | **[Security & Infrastructure](algorithms/SecurityInfrastructure.md)** | Encryption, rate limiting, privacy-preserving hashing, audit redaction, OAuth, and schema convergence. |
| 10 | **[Site Theme AI Generation](algorithms/SiteThemeGeneration.md)** | The same generate-check-repair loop as the artwork pipelines, applied to the site's own appearance. |
| 11 | **[AI Provider Client](algorithms/AiProviderClient.md)** | The transport layer under every AI pipeline: routing, response shapes, and truncation. |
| 12 | **[Movement Sonification](algorithms/MovementSonification.md)** | The artwork sound engine: ambient, movement, melodic and microphone voices, hand tracking, and gesture steering. |
| 13 | **[Frontend Presentation & Theme Runtime](algorithms/FrontendPresentation.md)** | The star field, infinite scroll, and rich-text embed normalisation. |
| 14 | **[Platform Utilities](algorithms/PlatformUtilities.md)** | The small shared predicates and transforms the larger pipelines are built on. |

**Appendices** — in this file:

- [Data Structures](#data-structures) — the eleven classic types, and which are genuinely used here.
- [Libraries](#libraries) — every library, PHP and JavaScript, and what it implements.
- [Summary by algorithm type](#summary-by-algorithm-type-per-the-source-articles-taxonomy)
- [Algorithm Performance Improvement Plan](#algorithm-performance-improvement-plan) — read this before optimising anything.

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
  blank-canvas check ([§3.3.1](algorithms/ArtPieces.md#s3-3-1)) are all arrays. Where an array is doing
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
  results assembled in [§1.3](algorithms/SiteSearch.md#s1-3), the parsed feed items iterated in [§2.2](algorithms/Blog.md#s2-2), and
  the patch set applied in [§3.2](algorithms/ArtPieces.md#s3-2).

### Hash Table

- **Type:** Composite
- **What it is:** A collection that finds a value from a key immediately,
  without searching through the other entries.
- **Used here:** Yes. This heading covers PHP associative arrays,
  JavaScript object literals, `Map`s, and `Set`s — including fixed-field
  records and descriptors, which are hash tables with a known set of keys.
  Confirmed uses:
  - The `$seen` set that removes duplicate search terms in
    `search_parse_query()` ([search.php](public/app/helpers/search.php)) — [§1.1](algorithms/SiteSearch.md#s1-1).
  - The `Set` of currently-held keyboard keys in
    `computeOrbitKeyboardMotion()`
    ([piece-runtime.js](public/assets/js/piece-runtime.js),
    [immersive-gallery.js](public/assets/js/immersive-gallery.js)) — [§4.3](algorithms/ImmersiveGallery.md#s4-3).
  - The `Map` used as an image cache in `loadImage()`, and the
    `activeRuntimes` map from gallery position to running artwork
    ([immersive-gallery.js](public/assets/js/immersive-gallery.js)) — [§4](algorithms/ImmersiveGallery.md#s4), [§5](algorithms/Collections.md#s5).
  - The `Set` of live-canvas positions returned by
    `selectProgressiveExhibitSlots()`, used only to ask "is this one live?" — [§4.7](algorithms/ImmersiveGallery.md#s4-7).
  - The list of images the prompt allowed, checked in
    `validate_art_piece_prompted_media_refs()`
    ([art-piece-generation.php](public/app/helpers/art-piece-generation.php)) — [§3.1.1](algorithms/ArtPieces.md#s3-1-1).
  - The capability descriptor returned by
    `piece_sound_capability_contract()` — a fixed set of named fields — [§3.4](algorithms/ArtPieces.md#s3-4).
- **Two things that look like this but are not:**
  `oauth_allowed_identity()` ([oauth.php](public/app/helpers/oauth.php))
  checks its allowlist by scanning it with `in_array()`, which reads every
  entry rather than jumping straight to one ([§9.5](algorithms/SecurityInfrastructure.md#s9-5)). `feed_item_seen()`
  ([feed-ingest.php](public/app/helpers/feed-ingest.php)) leaves the
  "have we seen this before?" question to an indexed database lookup rather
  than holding a set in memory ([§2.2](algorithms/Blog.md#s2-2)).

### Tree

- **Type:** Composite
- **What it is:** Values arranged so each one has a single parent and any
  number of children, branching down from a single root.
- **Used here:** Yes. Confirmed uses:
  - HTML parsed into a document tree with PHP's `DOMDocument` and queried
    with `DOMXPath` in the A-Frame asset builder
    ([piece-render.php](public/app/helpers/piece-render.php)) — it walks
    from a parent element down to its descendants — [§3.3.2](algorithms/ArtPieces.md#s3-3-2).
  - The browser's own page tree, walked recursively by
    `sanitizeArtPieceHtml()`
    ([immersive-gallery.js](public/assets/js/immersive-gallery.js)) to
    rebuild a cleaned copy — [§4.9](algorithms/ImmersiveGallery.md#s4-9).
  - The Three.js scene graph, walked by `scene.traverse()` to gather the
    bounding box the camera fits around — [§4.8](algorithms/ImmersiveGallery.md#s4-8).
- **Two things that look like this but are not:** the "parts tree" that
  assembles an exported document ([§3.3](algorithms/ArtPieces.md#s3-3)) is tree-*shaped* when described —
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
  free: recursion. `sanitizeArtPieceHtml()`'s `walk()` ([§4.9](algorithms/ImmersiveGallery.md#s4-9)) and the
  nested document assembly in
  [piece-render.php](public/app/helpers/piece-render.php) ([§3.3](algorithms/ArtPieces.md#s3-3)) both rely
  on the runtime's own call stack, but neither builds a stack of its own.

### Queue

- **Type:** Composite
- **What it is:** A line where the first thing added is the first thing
  taken back off.
- **Used here:** **No.** There is no `SplQueue`, and nothing is drained
  item by item from the front over time. The `array_shift()` and
  `array_unshift()` calls that exist ([router.php](public/app/router.php)
  and several model files) each remove or add exactly one value once, which
  is not a queue. Feed items in `ingest_feed()` ([§2.2](algorithms/Blog.md#s2-2)) are handled in
  arrival order, which *looks* like a queue, but they are simply read
  through an array from start to end. The rate limiter ([§9.2](algorithms/SecurityInfrastructure.md#s9-2)) counts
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
  heap would fit naturally is `selectProgressiveExhibitSlots()` ([§4.7](algorithms/ImmersiveGallery.md#s4-7)),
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
  `AdapterFactory::create()` ([§8.2](algorithms/Syndication.md#s8-2)) and `oauth_provider_registry()` ([§9.5](algorithms/SecurityInfrastructure.md#s9-5))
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
| `guzzlehttp/guzzle` (Composer) | ^7.0 | Makes the outbound web requests: every social-media adapter that publishes a post ([§8](algorithms/Syndication.md#s8)) and every call to an AI vendor ([§11](algorithms/AiProviderClient.md#s11)). [Details](docs/dependencies.md#guzzlehttp-7). |
| `PDO` (built into PHP) | with PHP ^8.1 | Talks to the database. Everything in this document that reads or writes data goes through it — search ([§1.2](algorithms/SiteSearch.md#s1-2)), feed de-duplication ([§2.2](algorithms/Blog.md#s2-2)), schema checks ([§9.6](algorithms/SecurityInfrastructure.md#s9-6), [§14.4](algorithms/PlatformUtilities.md#s14-4)), rate limiting ([§9.2](algorithms/SecurityInfrastructure.md#s9-2)). |
| `DOMDocument` / `DOMXPath` (built into PHP) | with PHP ^8.1 | Reads HTML as a **Tree** so it can be searched and rewritten: the A-Frame asset builder ([§3.3.2](algorithms/ArtPieces.md#s3-3-2)) and the HTML sanitiser ([§14.2](algorithms/PlatformUtilities.md#s14-2)). |
| `openssl_encrypt` / `openssl_decrypt` (built into PHP) | with PHP ^8.1 | Encrypts and decrypts stored secrets, such as saved AI vendor keys ([§9.1](algorithms/SecurityInfrastructure.md#s9-1)). |
| `hash()` (built into PHP) | with PHP ^8.1 | Turns a value into a fixed-length fingerprint — used for an older key format ([§9.1](algorithms/SecurityInfrastructure.md#s9-1)) and for identifying someone in the audit log without storing who they are ([§9.3](algorithms/SecurityInfrastructure.md#s9-3)). |

### JavaScript (frontend)

Each of these is either served from this site or loaded from a public CDN;
[docs/dependencies.md](docs/dependencies.md) records which, and the risk
that carries.

| Library | Version | What it does here |
|---|---|---|
| Three.js — with `OrbitControls`, `GLTFLoader`, `DeviceOrientationControls` | r160 | Draws and moves through 3D. It powers the immersive gallery's room, its camera framing and orbiting, and its 3D model loading ([§4.1–4.10](algorithms/ImmersiveGallery.md#s4-1)), and renders artworks built on the `three` and `aframe` engines ([§3.3](algorithms/ArtPieces.md#s3-3)). Its scene graph is the **Tree** that [§4.8](algorithms/ImmersiveGallery.md#s4-8) walks to frame the camera. [Details](docs/dependencies.md#threejs-deviceorientationcontrols-self-hosted). |
| A-Frame | self-hosted | Builds VR-capable 3D scenes from HTML tags. Runs the `aframe` artwork engine and the gallery wall ([§3.3.2](algorithms/ArtPieces.md#s3-3-2), [§3.5](algorithms/ArtPieces.md#s3-5)). [Details](docs/dependencies.md#a-frame-runtime-self-hosted). |
| C2.js | 1.0.9 | Draws the 2D interactive artworks made with the `c2_interactive` engine ([§3.4](algorithms/ArtPieces.md#s3-4), [§12.8](algorithms/MovementSonification.md#s12-8)). |
| p5.js | 1.9.0 | Draws the sketch-style artworks made with the `p5` engine ([§3.3](algorithms/ArtPieces.md#s3-3)). |
| Tone.js | self-hosted | Makes the sound. It provides the instruments and effects behind movement sonification ([§12.3](algorithms/MovementSonification.md#s12-3)) and the live microphone chain ([§12.6](algorithms/MovementSonification.md#s12-6)). [Details](docs/dependencies.md#tonejs-self-hosted). |
| MediaPipe Tasks-Vision `HandLandmarker` | 0.10.8 | Finds the position of a visitor's hand in the camera feed, which drives the hand-played theremin ([§12.5](algorithms/MovementSonification.md#s12-5)) and gesture steering of the camera ([§12.8](algorithms/MovementSonification.md#s12-8), [§12.9](algorithms/MovementSonification.md#s12-9)). [Details](docs/dependencies.md#mediapipe-handlandmarker-self-hosted). |
| Tiptap | via esm.sh | Runs the admin rich-text editor, including how it handles pasted embeds ([§13.3](algorithms/FrontendPresentation.md#s13-3)). [Details](docs/dependencies.md#tiptap-rich-text-editor-via-esmsh-cdn). |

---

## Summary by algorithm type (per the source article's taxonomy)

| Type | Where used |
|---|---|
| Brute-force | Slug collision probing ([§7.1](algorithms/ContentManagement.md#s7-1)), excerpt truncation ([§2.1](algorithms/Blog.md#s2-1)), zip-path collision suffixing ([§3.3.2](algorithms/ArtPieces.md#s3-3-2)) |
| Searching | FULLTEXT/LIKE retrieval ([§1.2](algorithms/SiteSearch.md#s1-2)), snippet term scan ([§1.3](algorithms/SiteSearch.md#s1-3)), patch matching ([§3.2](algorithms/ArtPieces.md#s3-2), [§10](algorithms/SiteThemeGeneration.md#s10)), GUID dedup ([§2.2](algorithms/Blog.md#s2-2)), raycasting ([§4.4](algorithms/ImmersiveGallery.md#s4-4)), media-ref harvest ([§3.3.2](algorithms/ArtPieces.md#s3-3-2)) |
| Sorting | Delegated to DB indexes ([§6.1](algorithms/CommentsReactions.md#s6-1)); single insertion step in reorder ([§7.2](algorithms/ContentManagement.md#s7-2)); weighted-distance sort for live slots ([§4.7](algorithms/ImmersiveGallery.md#s4-7)) |
| Recursive | Redaction traversal ([§9.4](algorithms/SecurityInfrastructure.md#s9-4)), document assembly ([§3.3](algorithms/ArtPieces.md#s3-3)), DOM sanitizers ([§4.9](algorithms/ImmersiveGallery.md#s4-9), [§13.3](algorithms/FrontendPresentation.md#s13-3), [§14.2](algorithms/PlatformUtilities.md#s14-2)), dot-path traversal ([§14.1](algorithms/PlatformUtilities.md#s14-1)) |
| Greedy | Live-render budgeting + slot selection ([§4.5](algorithms/ImmersiveGallery.md#s4-5), [§4.7](algorithms/ImmersiveGallery.md#s4-7)), post-text truncation under budget ([§8.1](algorithms/Syndication.md#s8-1)), LIKE-branch trade-off ([§1.2](algorithms/SiteSearch.md#s1-2)) |
| Randomized | LLM generation ([§3.1](algorithms/ArtPieces.md#s3-1), [§10](algorithms/SiteThemeGeneration.md#s10), [§11](algorithms/AiProviderClient.md#s11)), crypto IVs ([§9.1](algorithms/SecurityInfrastructure.md#s9-1)), star-field categorical sampling ([§13.1](algorithms/FrontendPresentation.md#s13-1)) |
| Divide and combine | Collection bundle assembly ([§5.1](algorithms/Collections.md#s5-1)) |
| Counting / windowing | Rate limiting ([§9.2](algorithms/SecurityInfrastructure.md#s9-2)) |
| Geometric (closed-form) | Gallery layout, camera fit, letterboxing ([§4.1–4.6](algorithms/ImmersiveGallery.md#s4-1)); auto-fit box union ([§4.8](algorithms/ImmersiveGallery.md#s4-8)) |
| Protocol / state machine | OAuth flow ([§9.5](algorithms/SecurityInfrastructure.md#s9-5)), soft-delete lifecycle ([§6.3](algorithms/CommentsReactions.md#s6-3)), schema convergence ([§9.6](algorithms/SecurityInfrastructure.md#s9-6)), purpose-domain scoping ([§3.1.2](algorithms/ArtPieces.md#s3-1-2)), sound-toggle handshake ([§12.4](algorithms/MovementSonification.md#s12-4)), clutched gesture pose/pinch-dwell classification ([§12.8](algorithms/MovementSonification.md#s12-8)) |
| Strategy / dispatch | Syndication adapters ([§8.2](algorithms/Syndication.md#s8-2)), provider transport routing ([§11.1](algorithms/AiProviderClient.md#s11-1)), export media-ref dispatch ([§3.3.2](algorithms/ArtPieces.md#s3-3-2)), engine bootstrap selection ([§3.3](algorithms/ArtPieces.md#s3-3)), per-engine gesture-mapping registry ([§12.8](algorithms/MovementSonification.md#s12-8)) |
| Normalization / classification | Sonic-parameter coercion ([§12.1–12.2](algorithms/MovementSonification.md#s12-1)), response-shape extraction + truncation classification ([§11.3–11.4](algorithms/AiProviderClient.md#s11-3)), model-id normalization ([§11.2](algorithms/AiProviderClient.md#s11-2)), blank-frame classifier ([§3.3.1](algorithms/ArtPieces.md#s3-3-1)), connection-failure classification ([§14.5](algorithms/PlatformUtilities.md#s14-5)), A-Frame look-controls/camera normalization ([§3.3.2](algorithms/ArtPieces.md#s3-3-2)), MediaPipe handedness-score gating ([§12.8](algorithms/MovementSonification.md#s12-8)) |
| Validation chain | Upload pipeline ([§7.3](algorithms/ContentManagement.md#s7-3)), view-state decode/clamp ([§3.3.3](algorithms/ArtPieces.md#s3-3-3)), iframe embed normalization ([§13.3](algorithms/FrontendPresentation.md#s13-3)), content-aware gesture roam/zoom clamping ([§12.8](algorithms/MovementSonification.md#s12-8)) |
| Heuristic / sampled mapping | Motion→note mapping ([§12.3](algorithms/MovementSonification.md#s12-3)), hand-tracking theremin ([§12.5](algorithms/MovementSonification.md#s12-5)), feel-text keywords ([§12.2](algorithms/MovementSonification.md#s12-2)), auto-fit subject isolation ([§4.8](algorithms/ImmersiveGallery.md#s4-8)), relative-motion deadzone steering mapping ([§12.8](algorithms/MovementSonification.md#s12-8)) |
| Pipeline / graph assembly | Mic effects chain rebuild ([§12.6](algorithms/MovementSonification.md#s12-6)), export module-syntax guard ([§3.3](algorithms/ArtPieces.md#s3-3)) |
| Resource lifecycle | Shared camera stream health-check-then-repair + memoized MediaPipe singleton ([§12.9](algorithms/MovementSonification.md#s12-9)) |

---

## Algorithm Performance Improvement Plan

This section is written for whoever is optimising this codebase next —
person or model. Read it before changing any algorithm in this document.

<a id="rule-0"></a>
### Rule 0 — nothing may break

This is a live content management system, duplicated to run several
different sites from the same code. **A performance win that changes
behaviour is not a win. It is a regression.**

- If you cannot demonstrate that a change leaves behaviour identical, it
  does not ship.
- Change one thing at a time, and keep each change reversible.
- Measure before and after, and state both numbers. "Should be faster" is
  not a measurement.
- Faster and wrong is worse than slow and correct. Every time.

### Read these first

| Source | Why it matters |
|---|---|
| [CONSTRAINTS.md](CONSTRAINTS.md) | Six standing constraints. They are permanent until the owner explicitly lifts them, and several forbid things that look like obvious improvements. |
| [AGENTS.md](AGENTS.md) | The Seven Rules. Rule 7 in particular: never knowingly harm working functionality, including mid-way through an already-approved plan. |
| [DECISIONS.md](DECISIONS.md) | Why the code is the way it is. Several oddities here are deliberate and already argued out. |
| The section file for what you are touching | Its Analysis subsection lists the edge cases and failure modes that the current shape protects. |

### Off-limits without explicit sign-off

Ask the owner, and wait for a clear yes, before touching any of these:

- **URL structure.** Public addresses must never break. Moved content needs
  a permanent redirect.
- **Database schema.** Any change must ship *both* ways: a dated file in
  `docs/migrations/` as the record, *and* a probe-guarded step in
  `scripts/setup-database.php` as the mechanism. `git pull && php
  scripts/setup-database.php --yes` has to remain sufficient to bring any
  deployment into line.
- **OAuth provider configuration**, including callback addresses.
- **Public API endpoints.** Update `docs/api.md` first.
- **Any new vendor dependency.** Update `docs/dependencies.md` first, and
  state what breaks if that vendor changes, disappears, or raises its price.

### Traps — changes that look like improvements but are not

Each of these is something a well-meaning optimiser would plausibly
"fix". Each is deliberate.

- **Do not add a sanitiser to feed-imported HTML.** It is intentionally
  left unsanitised so external HTML can execute, and the owner accepted that
  risk explicitly (constraint set 2026-07-03). Do not add one unless that
  constraint is revisited first.
- **Do not split the OAuth callback per login surface.** Only two OAuth apps
  exist, and splitting the path would need four registered addresses instead
  of two. The owner rejected creating more (2026-06-19).
- **Do not add a delete path for the Home or About pages.** Those two, and
  only those two, are protected (2026-06-19).
- **Do not edit `auth.php`, `AuthController` or `UserAuthController` in
  isolation from one another.** CONSTRAINTS.md records a real regression
  from exactly that: site-wide sign-in broke silently and stayed broken for
  three days. Change them together, and test both directions of login *and*
  logout.
- **Do not drop the `LIKE` recall branch** in [§1.2](algorithms/SiteSearch.md#s1-2)
  while tidying the search query. It looks redundant next to the index. It
  is what keeps short words findable.
- **Do not swap [§4.7](algorithms/ImmersiveGallery.md#s4-7)'s sort for a
  heap without measuring first.** The asymptotic argument is real; the list
  is small enough that it may buy nothing.
- **Do not relax the exact-occurrence assertions** in
  [§3.3](algorithms/ArtPieces.md#s3-3)'s export guards. They exist so that a
  vendor changing its code fails loudly at build time, instead of shipping a
  bundle that dies in a visitor's browser.
- **Do not "fix" the placeholder fallback** in collection bundles
  ([§5.1](algorithms/Collections.md#s5-1)) to match the stricter
  single-artwork path. The difference is deliberate: one missing asset
  should not cost a visitor the whole collection.
- **Do not remove the fail-open catch** in
  [§9.2](algorithms/SecurityInfrastructure.md#s9-2)'s rate limiter. It
  guards cost, not correctness, and a half-migrated deployment must keep
  serving.
- **Do not reorder the awaits** in
  [§12.4](algorithms/MovementSonification.md#s12-4). `getUserMedia` is
  called first on purpose: a browser's permission to act on a click does not
  survive a slower load, and reordering silently breaks camera and
  microphone access on iOS.

### The verification gate

No change is done until all of this passes:

```bash
php tests/search.php
php tests/art-piece-generation.php
php tests/three-runtime-consistency.php
php tests/ai-provider-client.php
php tests/feature-flags.php
php tests/art-piece-ordering.php
php tests/media-kind.php
php tests/system-page-identity.php
php tests/system-page-navigation.php
```

- Every suite above passes, and you quote the pass/fail counts.
- `php scripts/setup-database.php --yes` still brings a deployment into line
  on its own.
- The affected surface has been exercised by hand, in a **visible** browser
  tab. Note that anything driven by `requestAnimationFrame` — all of §12's
  hand tracking and steering — is frozen by the browser in a hidden tab, so
  evidence gathered there is meaningless
  ([§12.9](algorithms/MovementSonification.md#s12-9)).
- The outcome is recorded in `DECISIONS.md`.

### The backlog

Every improvement below is already described, with its trade-off, in the
Analysis subsection of the entry it belongs to. Go and read that entry
before starting. The tiers are about *risk*, not about value.

**Tier 1 — safe and local. No contract changes, no schema, no new
dependencies.**

| Improvement | Where |
|---|---|
| Report every preflight failure at once instead of only the first, so repairs converge faster | [§3.1](algorithms/ArtPieces.md#s3-1), [§3.2](algorithms/ArtPieces.md#s3-2), [§10](algorithms/SiteThemeGeneration.md#s10) |
| Memoize parsed search queries on the raw string | [§1.1](algorithms/SiteSearch.md#s1-1) |
| Aggregate reaction counts in SQL rather than shaping them in PHP | [§6.1](algorithms/CommentsReactions.md#s6-1) |
| Rewrite only the rows whose position actually changed, and wrap the rewrite in a transaction | [§7.2](algorithms/ContentManagement.md#s7-2) |
| Move the rate limiter's cleanup to cron, and return the count from the upsert itself | [§9.2](algorithms/SecurityInfrastructure.md#s9-2) |
| Retry once when a reply was cut off by the output limit | [§11.4](algorithms/AiProviderClient.md#s11-4) |
| Run hand-tracking inference on every second or third frame | [§12.5](algorithms/MovementSonification.md#s12-5) |
| Batch the per-column schema probes into one call at bootstrap | [§14.4](algorithms/PlatformUtilities.md#s14-4) |

**Tier 2 — real wins, but they change timing, caching or concurrency.
Test hard.**

| Improvement | Where |
|---|---|
| Fetch due feeds concurrently — the per-source isolation already makes this safe, and it is the single biggest wall-time win available | [§2.2](algorithms/Blog.md#s2-2) |
| Honour HTTP caching so an unchanged feed skips parsing entirely | [§2.2](algorithms/Blog.md#s2-2) |
| Deliver syndication legs concurrently, or queue them as background jobs | [§8](algorithms/Syndication.md#s8) |
| Stream the collection archive instead of building it in memory, removing the size ceiling | [§5.1](algorithms/Collections.md#s5-1) |
| Cache assembled export documents per (artwork, version) — they are immutable, so invalidation is trivial | [§3.3](algorithms/ArtPieces.md#s3-3) |
| Size the live-render budget from measured frame time, not viewport width | [§4.5](algorithms/ImmersiveGallery.md#s4-5) |
| Promote and demote live items as the camera moves — but give it hysteresis, or items near the boundary will thrash | [§4.7](algorithms/ImmersiveGallery.md#s4-7) |
| Move live artwork rendering off the main thread with OffscreenCanvas | [§4](algorithms/ImmersiveGallery.md#s4) |
| Smooth the hand landmarks before pitch mapping | [§12.5](algorithms/MovementSonification.md#s12-5) |

**Tier 3 — do not start without explicit sign-off.** Each of these crosses
one of the boundaries listed above.

| Improvement | Why it needs sign-off | Where |
|---|---|---|
| Close the slug race by inserting and handling the duplicate-key error | Changes the write path for public URLs | [§7.1](algorithms/ContentManagement.md#s7-1) |
| Move media out of database blobs onto disk or object storage | Schema *and* deployment *and* serving-path change | [§7.3](algorithms/ContentManagement.md#s7-3) |
| Version the encryption keys so rotation becomes possible | Needs a re-encryption migration over live secrets | [§9.1](algorithms/SecurityInfrastructure.md#s9-1) |
| Add PKCE to the OAuth flow | OAuth provider configuration | [§9.5](algorithms/SecurityInfrastructure.md#s9-5) |
| Store excerpts in a column at save time instead of recomputing per render | Schema change | [§2.1](algorithms/Blog.md#s2-1) |
| Paginate comment reads | Changes a public API contract | [§6.1](algorithms/CommentsReactions.md#s6-1) |
| Replace the search fallback with an n-gram or prefix index | Index storage and write amplification, for a currently rare case | [§1.2](algorithms/SiteSearch.md#s1-2) |

### Proposing a change

1. Name the entry you are changing, by section number.
2. State the measurement before, and the measurement after.
3. State what behaviour you checked is unchanged, and how.
4. Say which tier it is, and — for Tier 3 — get the sign-off first.
5. Record it in `DECISIONS.md`.
