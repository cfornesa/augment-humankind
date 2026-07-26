*One section of the [ALGORITHMS.md](../ALGORITHMS.md) catalog. That file holds
the conventions used here, the [data structure vocabulary](../ALGORITHMS.md#data-structures),
and the [library inventory](../ALGORITHMS.md#libraries).*

---

## 13. Frontend Presentation & Theme Runtime

Smaller client-side algorithms that shape presentation outside the immersive
gallery. These are self-contained enough not to need full recipes, but each
is a real algorithm with the usual characteristics.

### 13.1 Celestial star field — [cosmos.js](../public/assets/js/cosmos.js)

- **Role:** Core — the decorative star field behind the site's celestial
  theme.
- **Taxonomy:** Randomized.
- **Supplementary classification:** Weighted star-field sampling (project-specific).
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

### 13.2 Infinite-scroll batch loading — [main.js](../public/assets/js/main.js)

- **Role:** Core — how long listings load more content as the visitor
  scrolls.
- **Taxonomy:** None in the cited source taxonomy.
- **Supplementary classification:** Event-driven incremental loading (project-specific).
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

### 13.3 Rich-text iframe embed normalization — [tiptap-editor.js](../public/assets/js/tiptap-editor.js)

- **Role:** Core — what the admin editor does with a pasted embed.
- **Taxonomy:** Recursive.
- **Supplementary classification:** Embed normalization (project-specific).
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
  - Safe by construction — the same allowlist shape as [§4.9](ImmersiveGallery.md#49-art-piece-html-sanitization-and-proxy-canvas-mounting-sanitizeartpiecehtml-normalizecmsmediapath).
  - Specific failure messages mean an admin can tell what was wrong with what
    they pasted.
- **Data Structures:**
  - Data Structure: **Tree**
  - Language: JavaScript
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

[← §12 Movement Sonification](MovementSonification.md) · [↑ Algorithm catalog](../ALGORITHMS.md#table-of-contents) · [§14 Platform Utilities →](PlatformUtilities.md)
