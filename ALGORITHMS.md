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
| **Algorithm** | The entry heading: a concise, human-readable name for the operation. |
| **Taxonomy** | The cited source taxonomy that applies (brute-force, searching, sorting, recursive, greedy, divide-and-conquer, or randomized). |
| **Supplementary classification** | A project-specific label when the source taxonomy does not describe the operation completely. |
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
conventions above and the appendices below stay here. Planned improvements are
tracked separately in [`BACKLOG.md`](BACKLOG.md).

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
- [Algorithms backlog](BACKLOG.md#algorithms) — planned performance and reliability work, with its safety checks.

---
## Data Structures

Which classic data structures this codebase actually uses, and which it
does not. Every algorithm entry's **Data Structures** field names one of
the eleven headings below, so the same structure is never described two
different ways in two places.

The named structures below are all **composite**: they group several values
together. Primitives — strings, integers, floats, booleans, and null — are the
values those structures hold.

Five of the eleven are genuinely not used here. They are recorded as absent
rather than matched to something that merely resembles them.

### Array

- **What it is:** A numbered sequence of values, read or written by
  position.
- **Used here:** Yes — it is the default container in both languages, so
  individual uses are not listed; that would mean citing nearly every
  function in this document. PHP indexed arrays, JavaScript `Array`s, and
  typed arrays such as the `Uint8ClampedArray` of pixels read by the
  blank-canvas check ([§3.3.1](algorithms/ArtPieces.md#331-canvas-export-with-paint-readiness-polling-and-blank-detection-public-piece-downloadjs-admin-piece-capturejs-embedded-copies-emitted-by-piece-renderphp)) are all arrays. Where an array is doing
  something more specific than holding a general-purpose collection, it is
  described under that more specific heading instead.

### List

- **What it is:** An ordered run of values that code only adds to and reads
  through in order — the idea of a sequence, rather than a distinct
  structure.
- **Used here:** Yes, but always backed by an **Array**. PHP and JavaScript
  have no separate list type, so "list" in this document describes how an
  array is being used, not a different structure. Examples: the search
  results assembled in [§1.3](algorithms/SiteSearch.md#13-snippet-extraction-and-highlighting-searchsnippet), the parsed feed items iterated in [§2.2](algorithms/Blog.md#22-feed-ingestion-rssatom-import-feed-ingestphp), and
  the patch set applied in [§3.2](algorithms/ArtPieces.md#32-refinement-patch-application-artpieceapplyrefinepatches-artpiecefindpatchmatch).

### Hash Table

- **What it is:** A collection that finds a value from a key immediately,
  without searching through the other entries.
- **Used here:** Yes. This heading covers PHP associative arrays,
  JavaScript object literals, `Map`s, and `Set`s — including fixed-field
  records and descriptors, which are hash tables with a known set of keys.
  Confirmed uses:
  - The `$seen` set that removes duplicate search terms in
    `search_parse_query()` ([search.php](public/app/helpers/search.php)) — [§1.1](algorithms/SiteSearch.md#11-query-parsing-searchparsequery-searchphp).
  - The `Set` of currently-held keyboard keys in
    `computeOrbitKeyboardMotion()`
    ([piece-runtime.js](public/assets/js/piece-runtime.js),
    [immersive-gallery.js](public/assets/js/immersive-gallery.js)) — [§4.3](algorithms/ImmersiveGallery.md#43-keyboardorbit-navigation-computeorbitkeyboardmotion-createkeyboardnavigation).
  - The `Map` used as an image cache in `loadImage()`, and the
    `activeRuntimes` map from gallery position to running artwork
    ([immersive-gallery.js](public/assets/js/immersive-gallery.js)) — [§4](algorithms/ImmersiveGallery.md#4-immersive-gallery-exhibits-immersive-galleryjs), [§5](algorithms/Collections.md#5-collections-downloads-bundling).
  - The `Set` of live-canvas positions returned by
    `selectProgressiveExhibitSlots()`, used only to ask "is this one live?" — [§4.7](algorithms/ImmersiveGallery.md#47-greedy-live-slot-selection-selectprogressiveexhibitslots).
  - The list of images the prompt allowed, checked in
    `validate_art_piece_prompted_media_refs()`
    ([art-piece-generation.php](public/app/helpers/art-piece-generation.php)) — [§3.1.1](algorithms/ArtPieces.md#311-media-reference-validation-validateartpiecepromptedmediarefs-and-friends).
  - The capability descriptor returned by
    `piece_sound_capability_contract()` — a fixed set of named fields — [§3.4](algorithms/ArtPieces.md#34-piece-control-capability-contract-piecesoundcapabilitycontract-piece-renderphp).
- **Two things that look like this but are not:**
  `oauth_allowed_identity()` ([oauth.php](public/app/helpers/oauth.php))
  checks its allowlist by scanning it with `in_array()`, which reads every
  entry rather than jumping straight to one ([§9.5](algorithms/SecurityInfrastructure.md#95-oauth-authorization-code-flow-oauthphp-sharedauthcontrollerphp)). `feed_item_seen()`
  ([feed-ingest.php](public/app/helpers/feed-ingest.php)) leaves the
  "have we seen this before?" question to an indexed database lookup rather
  than holding a set in memory ([§2.2](algorithms/Blog.md#22-feed-ingestion-rssatom-import-feed-ingestphp)).

### Tree

- **What it is:** Values arranged so each one has a single parent and any
  number of children, branching down from a single root.
- **Used here:** Yes. Confirmed uses:
  - HTML parsed into a document tree with PHP's `DOMDocument` and queried
    with `DOMXPath` in the A-Frame asset builder
    ([piece-render.php](public/app/helpers/piece-render.php)) — it walks
    from a parent element down to its descendants — [§3.3.2](algorithms/ArtPieces.md#332-export-media-reference-resolution-pieceexportcollectmediarefs-pieceexportresolvemediaref-pieceexportmediazippath-piece-renderphp).
  - The browser's own page tree, walked recursively by
    `sanitizeArtPieceHtml()`
    ([immersive-gallery.js](public/assets/js/immersive-gallery.js)) to
    rebuild a cleaned copy — [§4.9](algorithms/ImmersiveGallery.md#49-art-piece-html-sanitization-and-proxy-canvas-mounting-sanitizeartpiecehtml-normalizecmsmediapath).
  - The Three.js scene graph, walked by `scene.traverse()` to gather the
    bounding box the camera fits around — [§4.8](algorithms/ImmersiveGallery.md#48-auto-fit-subject-isolation-autofitcamera).
- **Two things that look like this but are not:** the "parts tree" that
  assembles an exported document ([§3.3](algorithms/ArtPieces.md#33-piece-rendering-and-export-piece-renderphp)) is tree-*shaped* when described —
  document, then imports, then runtime, then bootstrap, then the artwork's
  own code — but it is built by joining strings together in order, not by
  linking node objects that can be walked. Categories
  ([Category.php](public/app/models/Category.php),
  [BlogCategory.php](public/app/models/BlogCategory.php)) and navigation
  items ([NavigationItem.php](public/app/models/NavigationItem.php)) are
  flat: neither has a `parent_id`, so despite being the sort of thing a CMS
  usually nests, there is no category tree and no navigation tree here.

### Singly Linked List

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

- **What it is:** A pile where the last thing added is the first thing
  taken back off.
- **Used here:** **No.** There is no `SplStack` anywhere, and no place
  where values are pushed on and later popped off in reverse order. The
  only last-in-first-out behaviour is the one the language provides for
  free: recursion. `sanitizeArtPieceHtml()`'s `walk()` ([§4.9](algorithms/ImmersiveGallery.md#49-art-piece-html-sanitization-and-proxy-canvas-mounting-sanitizeartpiecehtml-normalizecmsmediapath)) and the
  nested document assembly in
  [piece-render.php](public/app/helpers/piece-render.php) ([§3.3](algorithms/ArtPieces.md#33-piece-rendering-and-export-piece-renderphp)) both rely
  on the runtime's own call stack, but neither builds a stack of its own.

### Queue

- **What it is:** A line where the first thing added is the first thing
  taken back off.
- **Used here:** **No.** There is no `SplQueue`, and nothing is drained
  item by item from the front over time. The `array_shift()` and
  `array_unshift()` calls that exist ([router.php](public/app/router.php)
  and several model files) each remove or add exactly one value once, which
  is not a queue. Feed items in `ingest_feed()` ([§2.2](algorithms/Blog.md#22-feed-ingestion-rssatom-import-feed-ingestphp)) are handled in
  arrival order, which *looks* like a queue, but they are simply read
  through an array from start to end. The rate limiter ([§9.2](algorithms/SecurityInfrastructure.md#92-fixed-window-rate-limiting-ratelimitconsume-rate-limitphp)) counts
  requests in a database column rather than holding a queue of timestamps.

### Binary Search Tree

- **What it is:** A tree kept in sorted order, where each item has at most
  two children, so a value can be found by repeatedly halving the search.
- **Used here:** **No.** There is no node type with `left` and `right`
  children, PHP provides no built-in version, and nothing stands in for
  one. Sorted-order work is left to the database's own indexes instead.

### Heap

- **What it is:** A tree arranged so the largest (or smallest) value is
  always at the top, which makes "give me the best few" cheap.
- **Used here:** **No.** There is no `SplHeap`, `SplMinHeap`, `SplMaxHeap`,
  or `SplPriorityQueue`, and no hand-written equivalent. The one place a
  heap would fit naturally is `selectProgressiveExhibitSlots()` ([§4.7](algorithms/ImmersiveGallery.md#47-greedy-live-slot-selection-selectprogressiveexhibitslots)),
  which picks the few nearest artworks to keep running live — it sorts the
  entire list and then takes the first few, rather than using a heap. That
  entry's own Potential improvements already notes a heap as a possible
  upgrade, which confirms it is not one today.

### Graph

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
  `AdapterFactory::create()` ([§8.2](algorithms/Syndication.md#82-adapter-dispatch-adapterfactory-per-platform-adapters)) and `oauth_provider_registry()` ([§9.5](algorithms/SecurityInfrastructure.md#95-oauth-authorization-code-flow-oauthphp-sharedauthcontrollerphp))
  each pick one item from a flat list by name — a single lookup, not a
  network of connections.

### Doubly Linked List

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
| `guzzlehttp/guzzle` (Composer) | ^7.0 | Makes the outbound web requests: every social-media adapter that publishes a post ([§8](algorithms/Syndication.md#8-syndication-outbound-to-socialblog-platforms-libsyndication)) and every call to an AI vendor ([§11](algorithms/AiProviderClient.md#11-ai-provider-client-aiproviderclientphp)). [Details](docs/dependencies.md#guzzlehttp-7). |
| `PDO` (built into PHP) | with PHP ^8.1 | Talks to the database. Everything in this document that reads or writes data goes through it — search ([§1.2](algorithms/SiteSearch.md#12-hybrid-fulltext-like-retrieval-searchlikerecallclause)), feed de-duplication ([§2.2](algorithms/Blog.md#22-feed-ingestion-rssatom-import-feed-ingestphp)), schema checks ([§9.6](algorithms/SecurityInfrastructure.md#96-schema-convergence-probing-setup-databasephp-tableexists-helpers), [§14.4](algorithms/PlatformUtilities.md#144-schema-existence-probes-ahtableexists-ahcolumnexists-ahexistingcolumns-schemaphp)), rate limiting ([§9.2](algorithms/SecurityInfrastructure.md#92-fixed-window-rate-limiting-ratelimitconsume-rate-limitphp)). |
| `DOMDocument` / `DOMXPath` (built into PHP) | with PHP ^8.1 | Reads HTML as a **Tree** so it can be searched and rewritten: the A-Frame asset builder ([§3.3.2](algorithms/ArtPieces.md#332-export-media-reference-resolution-pieceexportcollectmediarefs-pieceexportresolvemediaref-pieceexportmediazippath-piece-renderphp)) and the HTML sanitiser ([§14.2](algorithms/PlatformUtilities.md#142-inline-html-sanitizer-publiccopysanitizeinlinehtml-publiccopyissafehref)). |
| `openssl_encrypt` / `openssl_decrypt` (built into PHP) | with PHP ^8.1 | Encrypts and decrypts stored secrets, such as saved AI vendor keys ([§9.1](algorithms/SecurityInfrastructure.md#91-authenticated-encryption-encryptstring-decryptstring-encryptionphp)). |
| `hash()` (built into PHP) | with PHP ^8.1 | Turns a value into a fixed-length fingerprint — used for an older key format ([§9.1](algorithms/SecurityInfrastructure.md#91-authenticated-encryption-encryptstring-decryptstring-encryptionphp)) and for identifying someone in the audit log without storing who they are ([§9.3](algorithms/SecurityInfrastructure.md#93-privacy-preserving-subject-hashing-operationalsubjecthash-audit-logphp)). |

### JavaScript (frontend)

Each of these is either served from this site or loaded from a public CDN;
[docs/dependencies.md](docs/dependencies.md) records which, and the risk
that carries.

| Library | Version | What it does here |
|---|---|---|
| Three.js — with `OrbitControls`, `GLTFLoader`, `DeviceOrientationControls` | r160 | Draws and moves through 3D. It powers the immersive gallery's room, its camera framing and orbiting, and its 3D model loading ([§4.1–4.10](algorithms/ImmersiveGallery.md#41-mounted-artwork-layout-computemountedartworklayout-computeexhibitgridcentery)), and renders artworks built on the `three` and `aframe` engines ([§3.3](algorithms/ArtPieces.md#33-piece-rendering-and-export-piece-renderphp)). Its scene graph is the **Tree** that [§4.8](algorithms/ImmersiveGallery.md#48-auto-fit-subject-isolation-autofitcamera) walks to frame the camera. [Details](docs/dependencies.md#threejs-deviceorientationcontrols-self-hosted). |
| A-Frame | self-hosted | Builds VR-capable 3D scenes from HTML tags. Runs the `aframe` artwork engine and the gallery wall ([§3.3.2](algorithms/ArtPieces.md#332-export-media-reference-resolution-pieceexportcollectmediarefs-pieceexportresolvemediaref-pieceexportmediazippath-piece-renderphp), [§3.5](algorithms/ArtPieces.md#35-piece-stage-reuse-local-media-inlining-and-hand-navigation)). [Details](docs/dependencies.md#a-frame-runtime-self-hosted). |
| C2.js | 1.0.9 | Draws the 2D interactive artworks made with the `c2_interactive` engine ([§3.4](algorithms/ArtPieces.md#34-piece-control-capability-contract-piecesoundcapabilitycontract-piece-renderphp), [§12.8](algorithms/MovementSonification.md#128-clutched-gestural-camera-control-and-camera-background-enablehandcontrol-createclutchedgesturerouter-acquirecamerafeed-sonic-controllerjs-handcommand-consumers-piece-runtimejs-immersive-galleryjs-export-twins-in-piece-renderphp)). |
| p5.js | 1.9.0 | Draws the sketch-style artworks made with the `p5` engine ([§3.3](algorithms/ArtPieces.md#33-piece-rendering-and-export-piece-renderphp)). |
| Tone.js | self-hosted | Makes the sound. It provides the instruments and effects behind movement sonification ([§12.3](algorithms/MovementSonification.md#123-shared-voice-engine-creatrsoniccontrollercreate-sonic-controllerjs)) and the live microphone chain ([§12.6](algorithms/MovementSonification.md#126-live-mic-voice-with-effects-chain-enablemic-createeffectnode-rebuildmicchain-sonic-controllerjs)). [Details](docs/dependencies.md#tonejs-self-hosted). |
| MediaPipe Tasks-Vision `HandLandmarker` | 0.10.8 | Finds the position of a visitor's hand in the camera feed, which drives the hand-played theremin ([§12.5](algorithms/MovementSonification.md#125-hand-tracking-theremin-handframestep-loadhandlandmarkeronce-sonic-controllerjs)) and gesture steering of the camera ([§12.8](algorithms/MovementSonification.md#128-clutched-gestural-camera-control-and-camera-background-enablehandcontrol-createclutchedgesturerouter-acquirecamerafeed-sonic-controllerjs-handcommand-consumers-piece-runtimejs-immersive-galleryjs-export-twins-in-piece-renderphp), [§12.9](algorithms/MovementSonification.md#129-camera-stream-health-landmarker-lifecycle-and-visibility-constraints-acquiresharedcamera-preloadhandtracker-loadhandlandmarkeronce-sonic-controllerjs)). [Details](docs/dependencies.md#mediapipe-handlandmarker-self-hosted). |
| Tiptap | via esm.sh | Runs the admin rich-text editor, including how it handles pasted embeds ([§13.3](algorithms/FrontendPresentation.md#133-rich-text-iframe-embed-normalization-tiptap-editorjs)). [Details](docs/dependencies.md#tiptap-rich-text-editor-via-esmsh-cdn). |

---

## Summary by algorithm type (per the source article's taxonomy)

**Algorithm** is the named operation. **Lineage** states whether it is a
parent, standalone, or helper and names its parent. **Section** is the one
linked catalog entry. **Type** combines an applicable cited source-taxonomy
label with the entry's project-specific classification. **Use Case** condenses
the entry's own description of what the operation does. Rows are ordered by
Algorithm: each parent comes first, followed by its alphabetized helpers. The
repeated headers divide the index into smaller tables for reliable Markdown
rendering.

| Algorithm | Lineage | Section | Type | Use Case |
| --- | --- | --- | --- | --- |
| 3D model loading via instrumented runtime | Standalone | [§4.10 — Immersive Gallery / Exhibits](algorithms/ImmersiveGallery.md#410-3d-model-loading-via-instrumented-runtime-gltfloader-wiring) | Capability injection | Gives generated artwork code a working 3D model loader, without giving it the ability to fetch whatever it likes. |
| Active collection sound ownership | Standalone | [§4.12 — Immersive Gallery / Exhibits](algorithms/ImmersiveGallery.md#412-active-collection-sound-ownership-bindwallaudiocontroller) | Controller dispatch | Makes sure exactly one artwork in a collection is producing sound at a time, and that the visitor's mute choice survives every handover between them. |
| Adapter dispatch | Standalone | [§8.2 — Syndication](algorithms/Syndication.md#82-adapter-dispatch-adapterfactory-per-platform-adapters) | Strategy dispatch | Picks the right piece of code to talk to each social platform, and hands every one of them the same post to publish. |
| Art-piece HTML sanitization and proxy-canvas mounting | Standalone | [§4.9 — Immersive Gallery / Exhibits](algorithms/ImmersiveGallery.md#49-art-piece-html-sanitization-and-proxy-canvas-mounting-sanitizeartpiecehtml-normalizecmsmediapath) | Recursive; DOM sanitization | Strips an artwork's HTML down to only what is safe to put on a gallery wall, then paints the running artwork onto a texture the 3D scene can display. |
| Audit-log redaction | Standalone | [§9.4 — Security & Infrastructure](algorithms/SecurityInfrastructure.md#94-audit-log-redaction-auditlogredactvalue-auditlogredactarray) | Recursive; Audit redaction | Strips secrets out of audit-log metadata before it is stored, so a token cannot end up sitting in the log. |
| Authenticated encryption | Standalone | [§9.1 — Security & Infrastructure](algorithms/SecurityInfrastructure.md#91-authenticated-encryption-encryptstring-decryptstring-encryptionphp) | Authenticated encryption | Encrypts the secrets this site stores, such as AI vendor keys and OAuth tokens, so that reading the database is not enough to use them. |
| Auto-fit subject isolation | Standalone | [§4.8 — Immersive Gallery / Exhibits](algorithms/ImmersiveGallery.md#48-auto-fit-subject-isolation-autofitcamera) | Spatial aggregation | Works out which parts of a generated 3D scene are the actual subject, so the camera frames the artwork rather than its sky or floor. |
| Bounded generate-validate-repair loop | Parent | [§3.1 — Art Pieces](algorithms/ArtPieces.md#31-bounded-generate-validate-repair-loop-piecesadmincontrollerphp-art-piece-generationphp) | Randomized; Bounded generate-validate-repair loop | Asks an AI to write the code for an artwork, checks what comes back against the safety rules, and — if it fails — tells the AI exactly what was wrong and asks again, up to five… |

| Algorithm | Lineage | Section | Type | Use Case |
| --- | --- | --- | --- | --- |
| Media-reference validation | Helper of Bounded generate-validate-repair loop | [§3.1.1 — Art Pieces](algorithms/ArtPieces.md#311-media-reference-validation-validateartpiecepromptedmediarefs-and-friends) | Searching; Allowlist validation | Confirms that every image the AI referenced in its code was one the admin actually offered it, and rejects the code if it made one up. |
| Purpose-domain scoping | Helper of Bounded generate-validate-repair loop | [§3.1.2 — Art Pieces](algorithms/ArtPieces.md#312-purpose-domain-scoping-artpiecepurposedomainheader-artpiecenormalizepurposedomain-artpieceelideoutofscoperefs-art-piece-generationphp) | Purpose-domain policy scoping | Tells the AI which half of the artwork it is allowed to change — the visuals, the sound, or both — and, when only the sound is in scope, hides the image filenames from the reque… |
| Sonic-parameter validation | Helper of Bounded generate-validate-repair loop | [§12.1 — Movement Sonification](algorithms/MovementSonification.md#121-sonic-parameter-validation-validateartpiecesonicparams-art-piece-generationphp) | Parameter normalization | Takes whatever sound settings the AI proposed and turns them into settings this system can actually play — or into "no sound", which is never treated as an error. |
| Bundle assembly | Parent | [§5.1 — Collections](algorithms/Collections.md#51-bundle-assembly-collectionexportbundle-collectionexportbuildmanifest-piece-renderphp) | Divide-and-conquer; Bundle assembly | Packages a whole collection of artworks into one download that runs on its own, with no internet connection. |
| Exhibit-wall grid in exports | Helper of Bundle assembly | [§5.2 — Collections](algorithms/Collections.md#52-exhibit-wall-grid-in-exports-collectionexportdocument) | Grid layout | Decides where each artwork sits on the wall of a downloaded collection. |
| Camera auto-fit | Standalone | [§4.2 — Immersive Gallery / Exhibits](algorithms/ImmersiveGallery.md#42-camera-auto-fit-fitmountedgallerycamera-computethreeautofitview) | Geometric camera fitting | Works out how far back the camera has to sit for the subject to fill the frame. |
| Celestial star field | Standalone | [§13.1 — Frontend Presentation & Theme Runtime](algorithms/FrontendPresentation.md#131-celestial-star-field-cosmosjs) | Randomized; Weighted star-field sampling | Draws a night sky whose star colours follow the real distribution of stellar classes, and makes the artwork cards glow slightly out of step with one another. |
| Clutched-gestural camera control and camera background | Parent | [§12.8 — Movement Sonification](algorithms/MovementSonification.md#128-clutched-gestural-camera-control-and-camera-background-enablehandcontrol-createclutchedgesturerouter-acquirecamerafeed-sonic-controllerjs-handcommand-consumers-piece-runtimejs-immersive-galleryjs-export-twins-in-piece-renderphp) | Gesture state machine and command adaptation | Lets a visitor steer an artwork's camera with their hand, and optionally show the camera feed behind the artwork so it appears to sit in their own room. |

| Algorithm | Lineage | Section | Type | Use Case |
| --- | --- | --- | --- | --- |
| Camera-stream health, landmarker lifecycle, and visibility constraints | Helper of Clutched-gestural camera control and camera background | [§12.9 — Movement Sonification](algorithms/MovementSonification.md#129-camera-stream-health-landmarker-lifecycle-and-visibility-constraints-acquiresharedcamera-preloadhandtracker-loadhandlandmarkeronce-sonic-controllerjs) | Camera and model resource lifecycle | Keeps one camera and one hand-tracking model shared between every feature that needs them, and repairs the stream when the browser quietly breaks it. |
| Collection slideshow suspension | Standalone | [§4.11 — Immersive Gallery / Exhibits](algorithms/ImmersiveGallery.md#411-collection-slideshow-suspension-suspendpresentation-resumepresentation) | Resource lifecycle | Shuts the gallery wall down while a slideshow is open, so the browser is not running a room full of artworks and a slide at once — then brings it back exactly as it was. |
| Comment retrieval and shaping | Standalone | [§6.1 — Comments & Reactions](algorithms/CommentsReactions.md#61-comment-retrieval-and-shaping-commentphp) | Sorting; Comment shaping | Fetches the comments for one post or artwork and reshapes them into the fixed form the public API returns. |
| Connection-failure classification | Helper of Fail-open guards | [§14.5 — Platform Utilities](algorithms/PlatformUtilities.md#145-connection-failure-classification-ahispdoconnectionfailure-database-errorsphp) | Connection-failure classification | Tells apart "the database is unreachable" from "this query is wrong", so the caller can show a maintenance page for one and a real error for the other. |
| Dot-path config traversal | Helper of Editable-copy system | [§14.1 — Platform Utilities](algorithms/PlatformUtilities.md#141-dot-path-config-traversal-publiccopypathget-publiccopypathset-public-copyphp) | Recursive; Key-path traversal | Reads and writes a nested setting by a dotted name like `a.b.c`, so editable site copy can be addressed by stable keys. |
| Env-file parsing | Helper of Deployment configuration | [§14.6 — Platform Utilities](algorithms/PlatformUtilities.md#146-env-file-parsing-ahloadenvfile-envphp) | Environment-file parsing | Reads the `.env` file, while letting real environment variables override anything it contains. |
| Excerpt generation | Standalone | [§2.1 — Blog](algorithms/Blog.md#21-excerpt-generation-seoexcerpt-seophp-buildpostexcerpt-contenthelpersphp) | Brute-force; Text truncation | Turns a post's HTML body into the short plain-text summary used for search-engine previews and social posts. |
| Feed ingestion (RSS/Atom import) | Standalone | [§2.2 — Blog](algorithms/Blog.md#22-feed-ingestion-rssatom-import-feed-ingestphp) | Searching; Scheduled ingestion and key de-duplication | Checks each connected external feed on a schedule and imports any entries it has not seen before, so an admin does not copy posts across by hand. |

| Algorithm | Lineage | Section | Type | Use Case |
| --- | --- | --- | --- | --- |
| Fixed-window rate limiting | Parent | [§9.2 — Security & Infrastructure](algorithms/SecurityInfrastructure.md#92-fixed-window-rate-limiting-ratelimitconsume-rate-limitphp) | Fixed-window counting | Stops one person from making too many expensive requests in a short time. |
| Privacy-preserving subject hashing | Helper of Fixed-window rate limiting | [§9.3 — Security & Infrastructure](algorithms/SecurityInfrastructure.md#93-privacy-preserving-subject-hashing-operationalsubjecthash-audit-logphp) | Keyed hashing | Turns someone's identity into a fingerprint, so rate limits and audit trails can recognise the same person twice without ever recording their IP address or account. |
| Floor click-to-walk | Standalone | [§4.4 — Immersive Gallery / Exhibits](algorithms/ImmersiveGallery.md#44-floor-click-to-walk-createfloorclicknavigation) | Searching; Ray casting and eased motion | Walks the camera over to wherever the visitor clicked on the floor. |
| Greedy live-slot selection | Standalone | [§4.7 — Immersive Gallery / Exhibits](algorithms/ImmersiveGallery.md#47-greedy-live-slot-selection-selectprogressiveexhibitslots) | Greedy, Sorting; Weighted-distance slot selection | Picks which artworks in the room are close enough to the viewer to be worth running live. |
| Hand-tracking theremin | Parent | [§12.5 — Movement Sonification](algorithms/MovementSonification.md#125-hand-tracking-theremin-handframestep-loadhandlandmarkeronce-sonic-controllerjs) | Landmark-to-sound mapping | Lets a visitor play notes by moving their hand in front of the camera, like a theremin. |
| Camera-stream health, landmarker lifecycle, and visibility constraints | Helper of Hand-tracking theremin | [§12.9 — Movement Sonification](algorithms/MovementSonification.md#129-camera-stream-health-landmarker-lifecycle-and-visibility-constraints-acquiresharedcamera-preloadhandtracker-loadhandlandmarkeronce-sonic-controllerjs) | Camera and model resource lifecycle | Keeps one camera and one hand-tracking model shared between every feature that needs them, and repairs the stream when the browser quietly breaks it. |
| Hybrid FULLTEXT + LIKE retrieval | Standalone | [§1.2 — Site Search](algorithms/SiteSearch.md#12-hybrid-fulltext-like-retrieval-searchlikerecallclause) | Searching, Greedy; Indexed retrieval with short-token fallback | Builds one SQL query that asks the database two questions at once, so that short search words are never silently dropped. |
| Infinite-scroll batch loading | Standalone | [§13.2 — Frontend Presentation & Theme Runtime](algorithms/FrontendPresentation.md#132-infinite-scroll-batch-loading-mainjs) | Event-driven incremental loading | Loads the next batch of items when the visitor scrolls near the end, sized to suit their screen. |

| Algorithm | Lineage | Section | Type | Use Case |
| --- | --- | --- | --- | --- |
| Inline-HTML sanitizer | Standalone | [§14.2 — Platform Utilities](algorithms/PlatformUtilities.md#142-inline-html-sanitizer-publiccopysanitizeinlinehtml-publiccopyissafehref) | Recursive; Allowlisted HTML rewrite | Reduces admin-entered copy to a small set of safe formatting tags, keeping the words even when the markup goes. |
| Keyboard/orbit navigation | Standalone | [§4.3 — Immersive Gallery / Exhibits](algorithms/ImmersiveGallery.md#43-keyboardorbit-navigation-computeorbitkeyboardmotion-createkeyboardnavigation) | Fixed-timestep vector motion | Moves the camera through the room while arrow keys are held down. |
| Manual reordering | Standalone | [§7.2 — Content Management](algorithms/ContentManagement.md#72-manual-reordering-reordershiftposition-reorderphp) | Sorting; Position shifting | Moves one item to a new position in a hand-ordered list, and renumbers the rest so the ordering stays clean. |
| Mounted-artwork layout | Standalone | [§4.1 — Immersive Gallery / Exhibits](algorithms/ImmersiveGallery.md#41-mounted-artwork-layout-computemountedartworklayout-computeexhibitgridcentery) | Geometric layout | Works out how big each artwork's frame is and where on the wall it hangs. |
| Navigation feature-gating | Parent | [§7.4 — Content Management](algorithms/ContentManagement.md#74-navigation-feature-gating-ahnavigationapplyfeaturegating-navigationphp) | Feature filtering | Hides navigation links that point at features this particular deployment has switched off. |
| Admin navigation gating | Helper of Navigation feature-gating | [§14.3 — Platform Utilities](algorithms/PlatformUtilities.md#143-admin-navigation-gating-adminnavigationapplyfeaturegating-adminnavigationisactive-admin-navigationphp) | Navigation filtering | Hides admin navigation for switched-off features, and highlights whichever section the admin is currently in. |
| OAuth authorization-code flow | Standalone | [§9.5 — Security & Infrastructure](algorithms/SecurityInfrastructure.md#95-oauth-authorization-code-flow-oauthphp-sharedauthcontrollerphp) | OAuth protocol / state machine | Signs someone in through GitHub, Google, Microsoft, or Facebook, without this site ever handling their password. |
| Per-vendor response-shape extraction | Parent | [§11.3 — AI Provider Client](algorithms/AiProviderClient.md#113-per-vendor-response-shape-extraction-extractchatcompletiontext-extractgoogletext-extractopenairesponsestext-extractanthropictext) | Response-shape extraction | Digs the actual generated text out of whatever shape of reply each vendor happens to send back. |

| Algorithm | Lineage | Section | Type | Use Case |
| --- | --- | --- | --- | --- |
| Truncation detection | Helper of Per-vendor response-shape extraction | [§11.4 — AI Provider Client](algorithms/AiProviderClient.md#114-truncation-detection-extractfinishreason-finishreasonmeanstruncated) | Finish-reason classification | Works out whether the model stopped because it ran out of room, rather than because it had finished. |
| Piece control capability contract | Standalone | [§3.4 — Art Pieces](algorithms/ArtPieces.md#34-piece-control-capability-contract-piecesoundcapabilitycontract-piece-renderphp) | Capability contract derivation | Decides, in one place, which controls an artwork should offer — sound, keyboard, microphone, hand tracking, hand steering, camera view, and camera opacity — so that no part of t… |
| Piece rendering and export | Parent | [§3.3 — Art Pieces](algorithms/ArtPieces.md#33-piece-rendering-and-export-piece-renderphp) | Recursive; Document assembly | Builds each artwork into a single self-contained web page — either the sandboxed version shown on the site, or a downloadable copy with the drawing libraries and images bundled… |
| Canvas export with paint-readiness polling and blank detection | Helper of Piece rendering and export | [§3.3.1 — Art Pieces](algorithms/ArtPieces.md#331-canvas-export-with-paint-readiness-polling-and-blank-detection-public-piece-downloadjs-admin-piece-capturejs-embedded-copies-emitted-by-piece-renderphp) | Paint-readiness polling and blank-frame detection | Waits until an artwork has actually drawn something on screen before saving a picture of it, so a download is never a blank image. |
| Downloader-bounded ZIP features | Helper of Piece rendering and export | [§3.3.4 — Art Pieces](algorithms/ArtPieces.md#334-downloader-bounded-zip-features-pieceexportapplyrequestedvoices-piece-renderphp-live-controls-in-showphp-and-immersivepiecephp) | Allowlisted capability filtering | Lets someone downloading an artwork leave out features they do not want — and makes sure they can never switch on a feature the artwork's owner turned off. |
| Export media reference resolution | Helper of Piece rendering and export | [§3.3.2 — Art Pieces](algorithms/ArtPieces.md#332-export-media-reference-resolution-pieceexportcollectmediarefs-pieceexportresolvemediaref-pieceexportmediazippath-piece-renderphp) | Searching, Brute-force; Media-reference resolution and path collision handling | Finds every image, media file, and 3D model an artwork refers to, fetches each one from storage, and gives it a unique filename inside the download. |
| Shared view-state encode/decode with sanitization | Helper of Piece rendering and export | [§3.3.3 — Art Pieces](algorithms/ArtPieces.md#333-shared-view-state-encodedecode-with-sanitization-pieceexportdecodeviewstate-pieceexportsanitizeviewstate-piece-renderphp-readviewvector-shellviewstate-encodeviewstate-immersive-galleryjs) | Validation chain | Packs the current camera position into a shareable link and unpacks it again safely, so that a hand-edited link cannot put the camera somewhere nonsensical. |
| Piece stage reuse, local-media inlining, and hand navigation | Standalone | [§3.5 — Art Pieces](algorithms/ArtPieces.md#35-piece-stage-reuse-local-media-inlining-and-hand-navigation) | Surface reuse and asset embedding | Keeps one canonical viewer that every surface reuses instead of each building its own, embeds local images directly into pages that would otherwise refuse to load them, and lets… |

| Algorithm | Lineage | Section | Type | Use Case |
| --- | --- | --- | --- | --- |
| Platform-specific post composition | Standalone | [§8.1 — Syndication](algorithms/Syndication.md#81-platform-specific-post-composition-buildsocialposttext-contenthelpersphp) | Greedy; Constrained post composition | Writes the actual text of a social post, fitting the title, summary, hashtags, and link into whatever character limit that platform allows. |
| Presentation-surface letterboxing | Standalone | [§4.6 — Immersive Gallery / Exhibits](algorithms/ImmersiveGallery.md#46-presentation-surface-letterboxing-drawcontainedintopresentationsurface) | Geometric contain fitting | Fits an artwork inside a frame of a different shape without distorting it, filling the leftover edges with a flat colour. |
| Progressive live-render budgeting | Standalone | [§4.5 — Immersive Gallery / Exhibits](algorithms/ImmersiveGallery.md#45-progressive-live-render-budgeting-getprogressiveexhibitlivebudget) | Greedy; Render-budget allocation | Decides how many artworks in a room can run live at once before the hardware struggles. |
| Query parsing | Standalone | [§1.1 — Site Search](algorithms/SiteSearch.md#11-query-parsing-searchparsequery-searchphp) | Searching; Text parsing / tokenisation | Turns whatever a visitor typed into a safe database query. |
| Refinement patch application | Parent | [§3.2 — Art Pieces](algorithms/ArtPieces.md#32-refinement-patch-application-artpieceapplyrefinepatches-artpiecefindpatchmatch) | Searching; Patch application | Applies the AI's proposed find-and-replace edits to an existing artwork — but only if every single one matches the real code in exactly one place. |
| Purpose-domain scoping | Helper of Refinement patch application | [§3.1.2 — Art Pieces](algorithms/ArtPieces.md#312-purpose-domain-scoping-artpiecepurposedomainheader-artpiecenormalizepurposedomain-artpieceelideoutofscoperefs-art-piece-generationphp) | Purpose-domain policy scoping | Tells the AI which half of the artwork it is allowed to change — the visuals, the sound, or both — and, when only the sound is in scope, hides the image filenames from the reque… |
| Rich-text iframe embed normalization | Standalone | [§13.3 — Frontend Presentation & Theme Runtime](algorithms/FrontendPresentation.md#133-rich-text-iframe-embed-normalization-tiptap-editorjs) | Recursive; Embed normalization | `normalizeIframeInput()` accepts an embed as either a bare URL or a full `<iframe>` tag, and reduces it to a safe, minimal embed. |
| Schema convergence probing | Parent | [§9.6 — Security & Infrastructure](algorithms/SecurityInfrastructure.md#96-schema-convergence-probing-setup-databasephp-tableexists-helpers) | Idempotent schema convergence | Brings any deployment's database up to the current schema, whatever state it started in, without ever redoing work already done. |

| Algorithm | Lineage | Section | Type | Use Case |
| --- | --- | --- | --- | --- |
| Schema existence probes | Helper of Schema convergence probing | [§14.4 — Platform Utilities](algorithms/PlatformUtilities.md#144-schema-existence-probes-ahtableexists-ahcolumnexists-ahexistingcolumns-schemaphp) | Memoized schema probing | Lets a feature ask whether its table or column exists yet, so a not-yet-migrated deployment degrades instead of crashing. |
| Shared voice engine | Parent | [§12.3 — Movement Sonification](algorithms/MovementSonification.md#123-shared-voice-engine-creatrsoniccontrollercreate-sonic-controllerjs) | Concurrent voice orchestration | Actually makes the sound — up to four layers that play together, none of which ever silences another. |
| Gesture bridge, iframe relay, and autoplay-gated lazy loading | Helper of Shared voice engine | [§12.4 — Movement Sonification](algorithms/MovementSonification.md#124-gesture-bridge-iframe-relay-and-autoplay-gated-lazy-loading-createpieceruntimeaudiocontroller-windowcreatrsonicgesture-piece-runtimejs-piece-fullscreenjs) | Gesture relay protocol | Turns the sound on when the visitor asks, working around the browser rule that audio and camera may only start as a direct result of a real click. |
| Hand-tracking theremin | Helper of Shared voice engine | [§12.5 — Movement Sonification](algorithms/MovementSonification.md#125-hand-tracking-theremin-handframestep-loadhandlandmarkeronce-sonic-controllerjs) | Landmark-to-sound mapping | Lets a visitor play notes by moving their hand in front of the camera, like a theremin. |
| Live mic voice with effects chain | Helper of Shared voice engine | [§12.6 — Movement Sonification](algorithms/MovementSonification.md#126-live-mic-voice-with-effects-chain-enablemic-createeffectnode-rebuildmicchain-sonic-controllerjs) | Audio-graph assembly | Feeds the visitor's microphone through effects into the artwork's sound, mixing over everything else already playing. |
| Sonic extras schema | Helper of Shared voice engine | [§12.7 — Movement Sonification](algorithms/MovementSonification.md#127-sonic-extras-schema-validateartpiecesonicextras-art-piece-generationphp) | Schema normalization | Checks the sound settings an admin edits by hand — separate from, and never overwriting, the ones the AI wrote. |
| Sonic-parameter validation | Helper of Shared voice engine | [§12.1 — Movement Sonification](algorithms/MovementSonification.md#121-sonic-parameter-validation-validateartpiecesonicparams-art-piece-generationphp) | Parameter normalization | Takes whatever sound settings the AI proposed and turns them into settings this system can actually play — or into "no sound", which is never treated as an error. |
| Slug generation with collision probing | Parent | [§7.1 — Content Management](algorithms/ContentManagement.md#71-slug-generation-with-collision-probing-slugify-uniqueslug-slugifyphp) | Brute-force; Slug normalization and collision probing | Turns a title into a clean web address, and makes sure no two records ever claim the same one. |

| Algorithm | Lineage | Section | Type | Use Case |
| --- | --- | --- | --- | --- |
| Category slug uniqueness | Helper of Slug generation with collision probing | [§2.3 — Blog](algorithms/Blog.md#23-category-slug-uniqueness-uniquecategoryslug-slugifyphp) | Brute-force; Shared slug-uniqueness helper | Gives a blog category a unique web address. |
| Snippet extraction and highlighting | Standalone | [§1.3 — Site Search](algorithms/SiteSearch.md#13-snippet-extraction-and-highlighting-searchsnippet) | Searching; Windowed highlighting | Produces the short highlighted preview under each search result, cut from around the first place a search word appears. |
| Soft-delete / restore lifecycle | Parent | [§6.3 — Comments & Reactions](algorithms/CommentsReactions.md#63-soft-delete-restore-lifecycle-softdelete-restore-trash-queries) | Soft-delete state machine | Makes deleting a comment reversible, by marking it as deleted rather than actually removing it. |
| Ownership check | Helper of Soft-delete / restore lifecycle | [§6.2 — Comments & Reactions](algorithms/CommentsReactions.md#62-ownership-check-commentbelongstocurrentactor-authphp) | Ownership predicate | Decides whether the person currently signed in is the author of a given comment. |
| Sonic-parameter validation | Parent | [§12.1 — Movement Sonification](algorithms/MovementSonification.md#121-sonic-parameter-validation-validateartpiecesonicparams-art-piece-generationphp) | Parameter normalization | Takes whatever sound settings the AI proposed and turns them into settings this system can actually play — or into "no sound", which is never treated as an error. |
| Feel-text heuristic | Helper of Sonic-parameter validation | [§12.2 — Movement Sonification](algorithms/MovementSonification.md#122-feel-text-heuristic-artpiecesonicparamsfromfeel) | Searching; Keyword heuristic | Lets an admin type a mood in plain words and get sound settings out of it, without spending an AI call. |
| Theme generation and refinement | Standalone | [§10.1 — Site Theme AI Generation](algorithms/SiteThemeGeneration.md#101-theme-generation-and-refinement-sitethemepreflight-sitethemefindpatchmatch) | Randomized; Bounded generation and refinement | Lets an admin describe how the site should look and have the AI write the CSS, JavaScript, and HTML for it — checked before anything is applied. |
| Transport/endpoint selection | Parent | [§11.1 — AI Provider Client](algorithms/AiProviderClient.md#111-transportendpoint-selection-gettransportattempt-and-the-opencode-variants) | Strategy dispatch | Works out which API address to call, and in which format, for whichever model the admin configured. |

| Algorithm | Lineage | Section | Type | Use Case |
| --- | --- | --- | --- | --- |
| Model-id normalization | Helper of Transport/endpoint selection | [§11.2 — AI Provider Client](algorithms/AiProviderClient.md#112-model-id-normalization-normalizemodelforprovider-isprefixof) | Model-id normalization | Removes this system's own namespace from a model id before it is sent on, so the provider sees the name it expects. |
| Upload validation | Standalone | [§7.3 — Content Management](algorithms/ContentManagement.md#73-upload-validation-uploadmedia-uploadphp) | Validation chain | Decides whether an uploaded file is one this site accepts, and stores it if so. |

The detailed catalog sections follow.
---
