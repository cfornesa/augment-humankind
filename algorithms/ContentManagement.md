*One section of the [ALGORITHMS.md](../ALGORITHMS.md) catalog. That file holds
the conventions used here, the [data structure vocabulary](../ALGORITHMS.md#data-structures),
and the [library inventory](../ALGORITHMS.md#libraries).*

---

<a id="s7"></a>

## 7. Content Management (shared by Blog, Pieces, Pages, Exhibits, Collections)

<a id="s7-1"></a>

### 7.1 Slug generation with collision probing — `slugify()`, `unique_*_slug()` ([slugify.php](../public/app/helpers/slugify.php))

- **Role:** Core — backs the Path Slug pipeline recipe, and is the shared
  slug algorithm behind [§2.3](Blog.md#s2-3) and every other content type with a web address.
- **Taxonomy:** Brute-force.
- **Supplementary classification:** Slug normalization and collision probing (project-specific).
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

### 7.2 Manual reordering — `reorder_shift_position()` ([reorder.php](../public/app/helpers/reorder.php))

- **Role:** Core — backs the Content Reordering pipeline recipe.
- **Taxonomy:** Sorting.
- **Supplementary classification:** Position shifting (project-specific).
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
  - **Reordering is only meaningful over a complete, stored-order list.** Both
    this helper and the drag/button routes renumber from what they are given,
    so a partial list renumbers its rows over the ones it never saw. The admin
    screens therefore withdraw the affordance whenever a search, an engine
    filter, or a non-default sort is active — enforced in JavaScript, which is
    the authority on whether a row may move at all. A stylesheet class used to
    be the only gate, and it hid the handles while leaving every row draggable.
- **Data Structures:**
  - Data Structure: **Array**
  - Language: PHP
  - *(the ids in order, spliced in memory before being written back)*
- **Libraries:**
  - **PDO** (built into PHP): the read, and the row updates.
- **Complexity:**
  - Time — Total: O(n) across n active rows — load, splice, and rewrite
    `sort_order`, which is one write per row. Simplified: **O(n)**.
  - Space — Total: O(n) for the in-memory list of ids. Simplified: **O(n)**.

<a id="s7-3"></a>

### 7.3 Upload validation — `upload_media()` ([upload.php](../public/app/helpers/upload.php))

- **Role:** Core — backs the Content Upload pipeline recipe.
- **Taxonomy:** None in the cited source taxonomy.
- **Supplementary classification:** Validation chain (project-specific).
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
  - These feed the sonification ambient sample ([§12.7](MovementSonification.md#s12-7)).
- **Characteristics:**
  - Trusting content over the browser's claim is what stops a renamed file
    slipping through.
  - Stopping at the first failure gives a specific error rather than a vague
    one.
- **Data Structures:**
  - Data Structure: **Hash Table**
  - Language: PHP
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

### 7.4 Navigation feature-gating — `ah_navigation_apply_feature_gating()` ([navigation.php](../public/app/helpers/navigation.php))

- **Role:** Core — decides which navigation links a given deployment shows.
- **Taxonomy:** None in the cited source taxonomy.
- **Supplementary classification:** Feature filtering (project-specific).
- **Language:** PHP
- **What it does:** Hides navigation links that point at features this
  particular deployment has switched off.
- **Logic:**
  - Walk the navigation items.
  - Drop any whose route maps to a disabled feature flag
    ([features.php](../public/app/helpers/features.php)).
  - On an empty database, fall back to a built-in generic set, so a brand-new
    deployment still renders sensible navigation.
- **Characteristics:**
  - The empty-database fallback is what lets this codebase be duplicated to a
    new deployment and still work before any content exists.
- **Data Structures:**
  - Data Structure: **List**
  - Language: PHP
  - *(the navigation items, filtered in order)*
  - Data Structure: **Hash Table**
  - Language: PHP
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

![Path Slug Pipeline Diagram](../diagrams/path_slug_pipeline.png)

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

![Content Upload Diagram](../diagrams/content_upload_pipeline.png)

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

![Content Reordering Diagram](../diagrams/content_reordering_pipeline.png)

### Analysis — Content Reordering pipeline

**Edge cases**
- If the item was trashed while the admin was mid-edit, STEP 2 quietly does
  nothing.
- Moving an item to the position it already occupies still runs STEP 5, which
  tidies up any ordering that had drifted.

**Failure points**
- *Transient, and now contained:* STEP 5 still issues n separate updates, but
  they run inside one transaction, so a crash partway through rolls back
  rather than leaving the order partly rewritten. The self-repair in STEP 5
  remains the backstop for any order that drifted by other means.
- *Closed 2026-07-29 — reordering a filtered list corrupted the whole order.*
  Because the rewrite renumbers from the rows it is handed, saving while a
  search or non-default sort was active renumbered that subset `0..n−1` over
  every row it excluded. The admin list screens now withdraw the affordance
  whenever the shown list is not the complete stored-order list, and the
  refusal lives in JavaScript rather than in a CSS class that hid the handles
  while leaving rows draggable.

**Efficiency**
- O(n) reads and O(n) writes per move. The n update round trips dominate.

**Potential improvements**
- ~~Wrap STEP 5 in a transaction~~ — done 2026-07-28. The rewrite is
  all-or-nothing, joining a caller's transaction when one is already open
  rather than nesting.
- Only rewrite rows whose sort_order actually changed (the slice between
  oldIdx and newPos) — cuts writes from n to |newPos − oldIdx|. **Not a
  refactor:** `updated_at` is `ON UPDATE CURRENT_TIMESTAMP(3)`, so every
  active row is bumped today and narrowing the writes changes which rows are
  bumped. Moved to the Improvements register.
- Fractional ranks (midpoint keys) would make a move O(1), at the cost of
  periodic renormalization — overkill at current n.

---

[← §6 Comments & Reactions](CommentsReactions.md) · [↑ Algorithm catalog](../ALGORITHMS.md#table-of-contents) · [§8 Syndication →](Syndication.md)
