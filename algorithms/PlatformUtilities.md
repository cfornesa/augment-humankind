*One section of the [ALGORITHMS.md](../ALGORITHMS.md) catalog. That file holds
the conventions used here, the [data structure vocabulary](../ALGORITHMS.md#data-structures),
and the [library inventory](../ALGORITHMS.md#libraries).*

---

## 14. Platform Utilities

The small shared predicates and transforms that the larger pipelines are
built on. The schema probes here are the primitives [§9.6](SecurityInfrastructure.md#96-schema-convergence-probing-setup-databasephp-tableexists-helpers) composes.

### 14.1 Dot-path config traversal — `public_copy_path_get()` / `public_copy_path_set()` ([public-copy.php](../public/app/helpers/public-copy.php))

- **Role:** Helper — supports the editable-copy system, which is what keeps
  site wording out of the code.
- **Taxonomy:** Recursive.
- **Supplementary classification:** Key-path traversal (project-specific).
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
  - *(the nested settings, walked key by key)*
- **Libraries:**
  - **None — vanilla PHP**.
- **Complexity:**
  - Time — Total: O(d) for d = path depth, one walk per read or write.
    Simplified: **O(d)**, and effectively **O(1)**, since these are short,
    fixed-depth config keys.
  - Space — Total: O(d) for levels created on a write, and none on a read.
    Simplified: **O(1)**.

### 14.2 Inline-HTML sanitizer — `public_copy_sanitize_inline_html()` / `public_copy_is_safe_href()`

- **Role:** Core — the PHP counterpart of [§4.9](ImmersiveGallery.md#49-art-piece-html-sanitization-and-proxy-canvas-mounting-sanitizeartpiecehtml-normalizecmsmediapath), guarding editable copy.
- **Taxonomy:** Recursive.
- **Supplementary classification:** Allowlisted HTML rewrite (project-specific).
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
  - *(the parsed document, walked from the inside out)*
- **Libraries:**
  - **`DOMDocument`** (built into PHP): the parse and the rewrite.
- **Complexity:**
  - Time — Total: O(n) for n = input HTML length — one walk, with
    constant-time tag, attribute and scheme checks per node.
    Simplified: **O(n)**.
  - Space — Total: O(n) for the rewritten document. Simplified: **O(n)**.

### 14.3 Admin navigation gating — `admin_navigation_apply_feature_gating()` / `admin_navigation_is_active()` ([admin-navigation.php](../public/app/helpers/admin-navigation.php))

- **Role:** Helper — the admin-side counterpart of [§7.4](ContentManagement.md#74-navigation-feature-gating-ahnavigationapplyfeaturegating-navigationphp).
- **Taxonomy:** None in the cited source taxonomy.
- **Supplementary classification:** Navigation filtering (project-specific).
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
  - *(the navigation items, filtered in order)*
- **Libraries:**
  - **None — vanilla PHP**.
- **Complexity:**
  - Time — Total: O(n) for n navigation items, one filtering pass.
    Matching the active section costs O(n·p) for p = path segments per item,
    where p is small and fixed. Simplified: **O(n)**.
  - Space — Total: O(n) for the filtered result. Simplified: **O(n)**.

### 14.4 Schema existence probes — `ah_table_exists()` / `ah_column_exists()` / `ah_existing_columns()` ([schema.php](../public/app/helpers/schema.php))

- **Role:** Helper — the runtime half of [§9.6](SecurityInfrastructure.md#96-schema-convergence-probing-setup-databasephp-tableexists-helpers)'s convergence design. Every
  feature that might predate its own table depends on these.
- **Taxonomy:** None in the cited source taxonomy.
- **Supplementary classification:** Memoized schema probing (project-specific).
- **Language:** PHP
- **What it does:** Lets a feature ask whether its table or column exists yet,
  so a not-yet-migrated deployment degrades instead of crashing.
- **Logic:**
  - Run one `INFORMATION_SCHEMA` query per thing asked about.
  - Remember the answer for the rest of the request, so repeat questions are
    free.
- **Characteristics:**
  - Features ask rather than assume, which is what lets comments ([§6](CommentsReactions.md#6-comments-reactions)), sonic
    params ([§12](MovementSonification.md#12-movement-sonification-tonejs)), and rate limits ([§9.2](SecurityInfrastructure.md#92-fixed-window-rate-limiting-ratelimitconsume-rate-limitphp)) all degrade quietly on a deployment
    that has not caught up yet.
  - A probe returning false is the intended signal, not an error.
- **Data Structures:**
  - Data Structure: **Hash Table**
  - Language: PHP
  - *(the memoized answers, one per thing asked about)*
- **Libraries:**
  - **PDO** (built into PHP): the catalog queries.
- **Complexity:**
  - Time — Total: O(1) amortised per probe — one catalog query, remembered
    for the rest of the request. Simplified: **O(1)**.
  - Space — Total: O(q) for q = distinct probes in a request, bounded by the
    fixed set of schema-dependent features. Simplified: **O(1)**.

### 14.5 Connection-failure classification — `ah_is_pdo_connection_failure()` ([database-errors.php](../public/app/helpers/database-errors.php))

- **Role:** Helper — the test behind several of the fail-open decisions
  elsewhere in this document.
- **Taxonomy:** None in the cited source taxonomy.
- **Supplementary classification:** Connection-failure classification (project-specific).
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
  - *(the small fixed set of connection-failure codes)*
- **Libraries:**
  - **PDO** (built into PHP): the exception being classified.
- **Complexity:**
  - Time — Total: O(1) — one comparison against a fixed small set.
    Simplified: **O(1)**.
  - Space — Total: O(1). Simplified: **O(1)**.

### 14.6 Env-file parsing — `ah_load_env_file()` ([env.php](../public/app/helpers/env.php))

- **Role:** Helper — how every deployment gets its own configuration.
- **Taxonomy:** None in the cited source taxonomy.
- **Supplementary classification:** Environment-file parsing (project-specific).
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
  - *(the parsed keys and their values)*
- **Libraries:**
  - **None — vanilla PHP**: line reading and string splitting.
- **Complexity:**
  - Time — Total: O(L) for L = file size — one parse pass, with an O(1)
    precedence check per key. Simplified: **O(L)**.
  - Space — Total: O(k) for k = distinct keys parsed. Simplified: **O(k)**.

### Analysis — Platform utilities (shared)

**Edge cases**
- The sanitiser ([§14.2](#142-inline-html-sanitizer-publiccopysanitizeinlinehtml-publiccopyissafehref)) unwraps unknown elements rather than deleting them,
  so pasted content loses its markup but never its words.
- Setting a dot-path ([§14.1](#141-dot-path-config-traversal-publiccopypathget-publiccopypathset-public-copyphp)) creates any missing levels, so writing a deep
  key never requires the structure to exist first.

**Failure points**
- *Fail-open by design* (it degrades and keeps going): a schema probe
  ([§14.4](#144-schema-existence-probes-ahtableexists-ahcolumnexists-ahexistingcolumns-schemaphp)) returning false is the signal every optional feature relies on. A
  probe error surfaces as "feature absent", never as a crash.

**Efficiency**
- Everything here is either O(n) in its own input or O(1), with per-request
  memoization wherever a database query is involved.
- None of these run on a hot loop.

**Potential improvements**
- 14.2: use a shared sanitizer profile with [§4.9](ImmersiveGallery.md#49-art-piece-html-sanitization-and-proxy-canvas-mounting-sanitizeartpiecehtml-normalizecmsmediapath) (one allowlist definition,
  two renderers) so the PHP and JS sanitizers can't drift apart.
- 14.4: batch the per-column probes into one `ah_existing_columns()` call at
  bootstrap for features that check several columns; saves a few queries per
  request on cold caches.

---

[← §13 Frontend Presentation & Theme Runtime](FrontendPresentation.md) · [↑ Algorithm catalog](../ALGORITHMS.md#table-of-contents)
