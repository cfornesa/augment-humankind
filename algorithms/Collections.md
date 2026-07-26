*One section of the [ALGORITHMS.md](../ALGORITHMS.md) catalog. That file holds
the conventions used here, the [data structure vocabulary](../ALGORITHMS.md#data-structures),
and the [library inventory](../ALGORITHMS.md#libraries).*

---

## 5. Collections (downloads / bundling)

### 5.1 Bundle assembly — `collection_export_bundle()`, `collection_export_build_manifest()` ([piece-render.php](../public/app/helpers/piece-render.php))

- **Role:** Core — backs the Collection download pipeline recipe.
- **Taxonomy:** Divide-and-conquer.
- **Supplementary classification:** Bundle assembly (project-specific).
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
    pattern as [§3.3](ArtPieces.md#33-piece-rendering-and-export-piece-renderphp).
- **Characteristics:**
  - The same collection always produces the same bundle.
  - The output must run standalone with no network — that requirement is the
    whole point of the algorithm.
  - Unlike the single-artwork path ([§3.3.2](ArtPieces.md#332-export-media-reference-resolution-pieceexportcollectmediarefs-pieceexportresolvemediaref-pieceexportmediazippath-piece-renderphp)), a media reference that cannot be
    resolved becomes a placeholder here rather than stopping the download.
    That difference is deliberate: one missing asset should not cost a
    visitor the entire collection.
- **Data Structures:**
  - Data Structure: **List**
  - Language: PHP
  - *(the items, and the files gathered for the archive)*
  - Data Structure: **Hash Table**
  - Language: PHP
  - *(the manifest, mapping each bundle path to what belongs there)*
- **Libraries:**
  - **None — vanilla PHP**: `ZipArchive` (built in) writes the archive.
- **Complexity:**
  - Time — Total: O(i·(p + m)) for i items, each costing O(p) to generate its
    payload and O(m) to resolve its media references ([§3.3.2](ArtPieces.md#332-export-media-reference-resolution-pieceexportcollectmediarefs-pieceexportresolvemediaref-pieceexportmediazippath-piece-renderphp)'s per-item cost),
    plus O(f) for the fixed runtime and README files, which do not depend on
    item count. Simplified: **O(i·(p + m))** — linear in collection size.
  - Space — Total: O(i·(p + m)) — every item's payload and media are held in
    memory during assembly, before the archive is written.
    Simplified: **O(i·(p + m))**.

### 5.2 Exhibit-wall grid in exports — `collection_export_document()`

- **Role:** Helper — supports [§5.1](#51-bundle-assembly-collectionexportbundle-collectionexportbuildmanifest-piece-renderphp) "Bundle assembly", laying the downloaded
  collection out as a gallery wall.
- **Taxonomy:** None in the cited source taxonomy.
- **Supplementary classification:** Grid layout (project-specific).
- **Language:** PHP
- **What it does:** Decides where each artwork sits on the wall of a
  downloaded collection.
- **Logic:**
  - Give each item a `(row, col)` position, filling row by row across a
    `rows × cols` wall.
  - Mount them through the shared immersive runtime ([§4](ImmersiveGallery.md#4-immersive-gallery-exhibits-immersive-galleryjs)), rather than a
    separate one built for downloads.
- **Characteristics:**
  - Reusing the immersive runtime is what keeps a downloaded collection
    behaving like the live one.
- **Data Structures:**
  - Data Structure: **Array**
  - Language: PHP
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

![Collection Download Pipeline Diagram](../diagrams/collection_download_pipeline.png)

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

[← §4 Immersive Gallery / Exhibits](ImmersiveGallery.md) · [↑ Algorithm catalog](../ALGORITHMS.md#table-of-contents) · [§6 Comments & Reactions →](CommentsReactions.md)
