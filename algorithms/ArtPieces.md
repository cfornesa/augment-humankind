*One section of the [ALGORITHMS.md](../ALGORITHMS.md) catalog. That file holds
the conventions used here, the [data structure vocabulary](../ALGORITHMS.md#data-structures),
and the [library inventory](../ALGORITHMS.md#libraries).*

---

<a id="s3"></a>

## 3. Art Pieces (AI art pipelines)

> **[§3](#s3) numbering note (pilot restructure):** this section's entries were
> renumbered from a flat 3.1–3.11 list into a Core/Helper hierarchy. Old →
> new: 3.1→3.1, 3.2→3.1.1, 3.3→3.2, 3.4→3.3, 3.5→3.3.1, 3.6→3.1.2,
> 3.7→3.3.2, 3.8→3.3.3, 3.9→3.3.4, 3.10→3.4, 3.11→3.5. Every `[§3](#s3).X`
> reference elsewhere in this file has been updated to match.

<a id="s3-1"></a>

### 3.1 Bounded generate-validate-repair loop — [PiecesAdminController.php](../public/app/controllers/Admin/PiecesAdminController.php), [art-piece-generation.php](../public/app/helpers/art-piece-generation.php)

- **Role:** Core — backs the "AI Art Piece Generation pipeline" recipe.
- **Sub-algorithms:** [§3.1.1](#s3-1-1) Media-reference validation; [§3.1.2](#s3-1-2)
  Purpose-domain scoping (shared with [§3.2](#s3-2)).
- **Taxonomy:** Randomized.
- **Supplementary classification:** Bounded generate-validate-repair loop (project-specific).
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
  - *(holds each attempt's code and failure message so the next request can
    quote them; it is only ever read back, never unwound in reverse, so it
    is not a **Stack**)*
- **Libraries:**
  - **`guzzlehttp/guzzle`**: makes the AI request, through
    `AiProviderClient` ([§11](AiProviderClient.md#s11)).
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
- **Taxonomy:** Searching.
- **Supplementary classification:** Allowlist validation (project-specific).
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

### 3.1.2 Purpose-domain scoping — `art_piece_purpose_domain_header()` / `art_piece_normalize_purpose_domain()` / `art_piece_elide_out_of_scope_refs()` ([art-piece-generation.php](../public/app/helpers/art-piece-generation.php))

- **Role:** Helper — supports [§3.1](#s3-1) "Bounded generate-validate-repair loop"
  on regenerate requests, and [§3.2](#s3-2) "Refinement patch application" on every
  refinement.
- **Taxonomy:** None in the cited source taxonomy.
- **Supplementary classification:** Purpose-domain policy scoping (project-specific).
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
- **Taxonomy:** Searching.
- **Supplementary classification:** Patch application (project-specific).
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
  - *(the set of proposed edits)*
  - Data Structure: **List**
  - Language: PHP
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

### 3.3 Piece rendering and export — [piece-render.php](../public/app/helpers/piece-render.php)

- **Role:** Core — backs the "AI Art Piece Rendering / export pipeline"
  recipe.
- **Sub-algorithms:** [§3.3.1](#s3-3-1) Canvas capture and blank detection; [§3.3.2](#s3-3-2)
  Export media reference resolution; [§3.3.3](#s3-3-3) Shared view-state
  encode/decode (also used by [§4](ImmersiveGallery.md#s4)); [§3.3.4](#s3-3-4) Downloader-bounded ZIP features.
- **Taxonomy:** Recursive.
- **Supplementary classification:** Document assembly (project-specific).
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
- **Logic — how big an asset may be embedded:** Embedding exists because a
  bundle opened from `file://` cannot fetch even a co-bundled neighbour, so a
  data URI is the only thing that loads. That is bounded rather than absolute:
  past a few megabytes the document itself becomes too large for the browser to
  parse, and the piece fails either way. Assets under the bound are embedded
  directly in `index.html`; larger ones take a different route (below). An
  asset is embedded **or** written, never both.
  - The bound is on size, not on media type: a small 3D model is still
    embedded, because that is what keeps a modest piece working offline.
- **Logic — how a large asset still loads offline:** The restriction is on
  `fetch`/XHR, not on loading. A `file://` page cannot fetch a neighbour, but
  it *can* load `<script src="…">` — which is how A-Frame, Tone.js and the
  piece's own scripts already load offline. So a large asset ships twice, each
  copy with a distinct job:
  - `media/{kind}-{id}.{ext}` — the real file. Used when the bundle is served,
    where the browser streams and caches it, and the file a person replaces to
    make the piece their own.
  - `media/{kind}-{id}.{ext}.js` (`piece_export_media_registry_script()`) — a
    classic script registering the same bytes as base64 on
    `window.__CREATR_MEDIA__`. Emitted **before** the model runtime, which is
    itself before `<a-assets>`.
  - `aframe-model-runtime.js` then patches `fetch` and `XMLHttpRequest.open`
    so any request for a registered path is answered from memory via a Blob
    URL. The interception is at the transport, not at the `src` attribute,
    because `<a-asset-item>` issues its request from `connectedCallback` —
    synchronously, while the parser is still inside `<a-assets>`, before any
    observer callback (a microtask) could rewrite anything.
  - Gated on `location.protocol === 'file:'`, so a served bundle is untouched
    and uses the real file. Recovery may use the registry either way, since a
    fallback that cannot fall back is not one.
  - Consequence: bundles open by double-clicking regardless of asset size. The
    `start-server` scripts remain for anyone who wants a served origin, but are
    no longer required. Lookup accepts the markup-relative path or a fully
    resolved absolute URL, percent-escapes decoded — a folder name containing
    a space is ordinary, not an edge case. Each asset is decoded once and its
    Blob URL cached, which is why the runtime must not be loaded twice.
  - Cost: the archive carries the asset twice, roughly 2.3× its raw size once
    base64 expansion is counted. `README.txt` states that anyone publishing
    rather than browsing offline can delete the `.js` copies.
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
  - *(the packaged files walked during the final check)*
  - *(the "parts tree" this entry assembles is tree-shaped when described,
    but it is built by joining strings in order, not by linking nodes — see
    [Data Structures § Tree](../ALGORITHMS.md#tree))*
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

### 3.3.1 Canvas export with paint-readiness polling and blank detection — [public-piece-download.js](../public/assets/js/public-piece-download.js), [admin-piece-capture.js](../public/assets/js/admin-piece-capture.js), embedded copies emitted by [piece-render.php](../public/app/helpers/piece-render.php)

- **Role:** Helper — supports [§3.3](#s3-3) "Piece rendering and export", providing
  the PNG capture used by both the live site and downloaded copies.
- **Taxonomy:** None in the cited source taxonomy.
- **Supplementary classification:** Paint-readiness polling and blank-frame detection (project-specific).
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

### 3.3.2 Export media reference resolution — `piece_export_collect_media_refs()` / `piece_export_resolve_media_ref()` / `piece_export_media_zip_path()` ([piece-render.php](../public/app/helpers/piece-render.php))

- **Role:** Helper — supports [§3.3](#s3-3) "Piece rendering and export", finding
  and packaging every image or model a download needs.
- **Taxonomy:** Searching, Brute-force.
- **Supplementary classification:** Media-reference resolution and path collision handling (project-specific).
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
    free — the same idea as making a URL slug unique ([§7.1](ContentManagement.md#s7-1)), applied to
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
    instead ([§5](Collections.md#s5)).
- **Data Structures:**
  - Data Structure: **Hash Table**
  - Language: PHP
  - *(the set of references already seen, which removes duplicates)*
  - Data Structure: **Tree**
  - Language: PHP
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

### 3.3.3 Shared view-state encode/decode with sanitization — `piece_export_decode_view_state()` / `piece_export_sanitize_view_state()` ([piece-render.php](../public/app/helpers/piece-render.php)); `readViewVector()` / `shellViewState()` / `encodeViewState()` ([immersive-gallery.js](../public/assets/js/immersive-gallery.js))

- **Role:** Helper — supports [§3.3](#s3-3) "Piece rendering and export" for
  downloads, and is used directly by [§4](ImmersiveGallery.md#s4)'s shareable camera links and by the
  immersive collection view.
- **Taxonomy:** None in the cited source taxonomy.
- **Supplementary classification:** Validation chain (project-specific).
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

### 3.3.4 Downloader-bounded ZIP features — `piece_export_apply_requested_voices()` ([piece-render.php](../public/app/helpers/piece-render.php)); live controls in [show.php](../public/app/views/pieces/show.php) and [immersive/piece.php](../public/app/views/immersive/piece.php)

- **Role:** Helper — supports [§3.3](#s3-3) "Piece rendering and export", narrowing
  what goes into a download to what the visitor asked for.
- **Taxonomy:** None in the cited source taxonomy.
- **Supplementary classification:** Allowlisted capability filtering (project-specific).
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

### 3.4 Piece control capability contract — `piece_sound_capability_contract()` ([piece-render.php](../public/app/helpers/piece-render.php))

- **Role:** Core — cross-cutting. It is consumed by the live regular and
  immersive views, by export assembly ([§3.3](#s3-3)), and by the sound engine
  ([§12](MovementSonification.md#s12)), so it belongs at the top level rather than under any one of them.
- **Taxonomy:** None in the cited source taxonomy.
- **Supplementary classification:** Capability contract derivation (project-specific).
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
  navigation across [§3](#s3) and [§4](ImmersiveGallery.md#s4).
- **Taxonomy:** None in the cited source taxonomy.
- **Supplementary classification:** Surface reuse and asset embedding (project-specific).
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
     NEXT: STEP 6 (passing the exact failure_message)
     // Where the checks are independent pure predicates — the banned-pattern
     // table — every violated rule is reported together, first one leading,
     // so one repair prompt carries the whole problem. Checks that build up
     // state for later checks (the A-Frame asset allow-lists) still stop at
     // the first failure: continuing would change what the later checks see.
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

![AI Art Piece Generation Pipeline Diagram](../diagrams/ai_art_piece_generation_pipeline.png)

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
  using plucksynth") instead of coercing silently ([§12](MovementSonification.md#s12)); UI-only change.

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

![AI Art Piece Refinement Diagram](../diagrams/ai_art_piece_refinement_pipeline.png)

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
- Report *all* failed patches in one repair prompt instead of the first.
  **Harder than it looks:** each applied patch mutates the code the next
  patch is matched against, so matching them all against the original would
  flip verdicts in both directions — a patch that is unambiguous only because
  an earlier one removed the duplicate, and a patch whose anchor is *created*
  by an earlier replacement. Any attempt must keep the sequential apply as
  the verdict and gather extra failures as advisory diagnostics only.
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

![AI Art Piece Rendering / Export Diagram](../diagrams/ai_art_piece_rendering_and_export_pipeline.png)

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

[← §2 Blog](Blog.md) · [↑ Algorithm catalog](../ALGORITHMS.md#table-of-contents) · [§4 Immersive Gallery / Exhibits →](ImmersiveGallery.md)
