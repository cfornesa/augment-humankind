*One section of the [ALGORITHMS.md](../ALGORITHMS.md) catalog. That file holds
the conventions used here, the [data structure vocabulary](../ALGORITHMS.md#data-structures),
and the [library inventory](../ALGORITHMS.md#libraries).*

---

## 4. Immersive Gallery / Exhibits ([immersive-gallery.js](../public/assets/js/immersive-gallery.js))

### 4.1 Mounted-artwork layout — `computeMountedArtworkLayout()`, `computeExhibitGridCenterY()`

- **Role:** Core — backs the layout step of the Immersive viewing pipeline.
- **Taxonomy:** None in the cited source taxonomy.
- **Supplementary classification:** Geometric layout (project-specific).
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
  - *(the returned layout record — a fixed set of named measurements)*
- **Libraries:**
  - **None — vanilla JavaScript**: arithmetic only.
- **Complexity:**
  - Time — Total: O(1) — fixed arithmetic per call. It does not depend on the
    collection or grid size; an item's row and column indices are used as
    plain numbers. Simplified: **O(1)**.
  - Space — Total: O(1) — one fixed-size result. Simplified: **O(1)**.

### 4.2 Camera auto-fit — `fitMountedGalleryCamera()`, `computeThreeAutoFitView()`

- **Role:** Core — used directly for gallery framing, and again by [§4.8](#48-auto-fit-subject-isolation-autofitcamera) once
  it has isolated the subject.
- **Taxonomy:** None in the cited source taxonomy.
- **Supplementary classification:** Geometric camera fitting (project-specific).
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
  - *(the returned view record: position, target, and distance)*
- **Libraries:**
  - **Three.js**: supplies the camera and its field-of-view values.
- **Complexity:**
  - Time — Total: O(1) — one trigonometric solve plus a constant viewport
    check. Simplified: **O(1)**.
  - Space — Total: O(1). Simplified: **O(1)**.

### 4.3 Keyboard/orbit navigation — `computeOrbitKeyboardMotion()`, `createKeyboardNavigation()`

- **Role:** Core — backs the navigation step of the Immersive viewing pipeline.
- **Taxonomy:** None in the cited source taxonomy.
- **Supplementary classification:** Fixed-timestep vector motion (project-specific).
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
  keeps the letter keys free for the sonification piano ([§12](MovementSonification.md#12-movement-sonification-tonejs)). The two
  keyboard consumers are separated by which keys they claim, rather than by
  which one has focus.
- **Characteristics:**
  - The held-key set can only contain the four arrow keys.
  - Clearing on blur is what prevents a key sticking down after tabbing away.
- **Data Structures:**
  - Data Structure: **Hash Table**
  - Language: JavaScript
  - *(a `Set` of the keys currently held, tested with `.has()`)*
- **Libraries:**
  - **Three.js**: the vector arithmetic and the camera being moved.
- **Complexity:**
  - Time — Total: O(k) per frame for k = number of keys held, each a constant
    vector operation. Since k ≤ 4, this is **O(1)** per frame.
  - Space — Total: O(k) for the held-key set. Simplified: **O(1)**.

### 4.4 Floor click-to-walk — `createFloorClickNavigation()`

- **Role:** Core — backs the click-to-move step of the Immersive viewing
  pipeline.
- **Taxonomy:** Searching.
- **Supplementary classification:** Ray casting and eased motion (project-specific).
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
  - *(the destination vector held while the loop runs)*
- **Libraries:**
  - **Three.js**: `Raycaster` for the floor hit test, and the camera it moves.
- **Complexity:**
  - Time — Total: O(1) per click for the ray test, which checks one floor
    plane rather than walking the whole scene, plus O(f) frames of approach
    where f is set by distance divided by speed — not by scene size.
    Simplified: **O(f)** for the whole movement, **O(1)** per frame.
  - Space — Total: O(1) — one destination vector. Simplified: **O(1)**.

### 4.5 Progressive live-render budgeting — `getProgressiveExhibitLiveBudget()`

- **Role:** Core — decides the budget k that [§4.7](#47-greedy-live-slot-selection-selectprogressiveexhibitslots) then spends.
- **Taxonomy:** Greedy.
- **Supplementary classification:** Render-budget allocation (project-specific).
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

### 4.6 Presentation-surface letterboxing — `drawContainedIntoPresentationSurface()`

- **Role:** Core — used when drawing an artwork into a fixed frame, and when
  composing a saved PNG.
- **Taxonomy:** None in the cited source taxonomy.
- **Supplementary classification:** Geometric contain fitting (project-specific).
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

### 4.7 Greedy live-slot selection — `selectProgressiveExhibitSlots()`

- **Role:** Core — spends the budget [§4.5](#45-progressive-live-render-budgeting-getprogressiveexhibitlivebudget) decided, choosing which artworks
  run live.
- **Taxonomy:** Greedy, Sorting.
- **Supplementary classification:** Weighted-distance slot selection (project-specific).
- **Language:** JavaScript
- **What it does:** Picks which artworks in the room are close enough to the
  viewer to be worth running live.
- **Logic:**
  - For each artwork-type item, compute the squared distance from its slot
    centre to the camera's target.
  - Weight the depth component down by ×0.35, because on a wall, being far
    to the side matters more than being far back.
  - Sort those distances ascending.
  - Take the first k, where k is [§4.5](#45-progressive-live-render-budgeting-getprogressiveexhibitlivebudget)'s budget, as the live set.
  - Ignore items that are not artworks, and items with no centre — they never
    compete for a slot.
- **Characteristics:**
  - The same camera target always produces the same selection.
  - It runs only when the selection is refreshed, not on every frame.
- **Data Structures:**
  - Data Structure: **Array**
  - Language: JavaScript
  - *(the distance-tagged items being sorted — note this is a full sort, not a
    **Heap**; see [Data Structures § Heap](../ALGORITHMS.md#heap))*
  - Data Structure: **Hash Table**
  - Language: JavaScript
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

### 4.8 Auto-fit subject isolation — `autoFitCamera()`

- **Role:** Core — decides what the camera should frame, then hands the
  answer to [§4.2](#42-camera-auto-fit-fitmountedgallerycamera-computethreeautofitview) to position it.
- **Taxonomy:** None in the cited source taxonomy.
- **Supplementary classification:** Spatial aggregation (project-specific).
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
    ([§4.2](#42-camera-auto-fit-fitmountedgallerycamera-computethreeautofitview)), and derive the near and far planes from the resulting distance.
  - If the artwork already placed its own camera, only recentre the orbit
    target and leave the camera where it is.
- **Logic — the duplicated sibling:** a deliberately duplicated `autoFit()`
  lives in [piece-runtime.js](../public/assets/js/piece-runtime.js) for the
  standalone artwork view. The two are held in step by
  [three-runtime-consistency.php](../tests/three-runtime-consistency.php).
- **Characteristics:**
  - A heuristic, not an exact answer — name matching and size limits can
    misjudge an unusual scene.
  - It fails softly: a wrong exclusion changes the framing only, never what
    gets rendered.
- **Data Structures:**
  - Data Structure: **Tree**
  - Language: JavaScript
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

### 4.9 Art-piece HTML sanitization and proxy-canvas mounting — `sanitizeArtPieceHtml()`, `normalizeCmsMediaPath()`

- **Role:** Core — backs the artwork-mounting step of the Immersive viewing
  pipeline.
- **Taxonomy:** Recursive.
- **Supplementary classification:** DOM sanitization (project-specific).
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

### 4.10 3D model loading via instrumented runtime — GLTFLoader wiring

- **Role:** Core — the capability contract that lets generated code load 3D
  models without being allowed to fetch anything itself.
- **Taxonomy:** None in the cited source taxonomy.
- **Supplementary classification:** Capability injection (project-specific).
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
    check in [§3.1.1](ArtPieces.md#311-media-reference-validation-validateartpiecepromptedmediarefs-and-friends).
  - For offline downloads, substitute blob-URL module sources ([§3.3](ArtPieces.md#33-piece-rendering-and-export-piece-renderphp)), so the
    same code runs with no network at all.
- **Characteristics:**
  - Capabilities flow *to* code that has already been checked, never the
    other way round.
- **Data Structures:**
  - Data Structure: **Hash Table**
  - Language: JavaScript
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

### 4.11 Collection slideshow suspension — `suspendPresentation()`, `resumePresentation()`

- **Role:** Core — backs the slideshow open and close steps of the Immersive
  viewing pipeline.
- **Taxonomy:** None in the cited source taxonomy.
- **Supplementary classification:** Resource lifecycle (project-specific).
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
  - *(the `activeRuntimes` map from slot position to its running artwork)*
- **Libraries:**
  - **Three.js**: the renderer and contexts being released and restored.
- **Complexity:**
  - Time — Total: O(k) for k = live slots being released or restored, which
    is bounded by [§4.5](#45-progressive-live-render-budgeting-getprogressiveexhibitlivebudget)'s budget rather than by the size of the exhibit.
    Simplified: **O(k)**, and since k is a small budgeted constant,
    effectively **O(1)**.
  - Space — Total: O(1) beyond the existing slot state — one epoch counter
    and one saved camera and selection snapshot. Simplified: **O(1)**.

### 4.12 Active collection sound ownership — `bindWallAudioController()`

- **Role:** Core — decides which artwork in a collection is allowed to make
  sound at any moment.
- **Taxonomy:** None in the cited source taxonomy.
- **Supplementary classification:** Controller dispatch (project-specific).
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
  - *(the saved owner record kept while a slideshow is open)*
- **Libraries:**
  - **Tone.js**: the sound engine each controller drives ([§12.3](MovementSonification.md#123-shared-voice-engine-creatrsoniccontrollercreate-sonic-controllerjs)).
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

![Immersive Viewing Pipeline Diagram](../diagrams/immersive_viewing_pipeline.png)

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
  covered in [§12](MovementSonification.md#12-movement-sonification-tonejs).
- Typing in a form field is ignored, and losing window focus clears the held
  keys, so the camera never moves by accident and keys never stick.
- Toolbar controls: PNG capture is a standalone, always-visible screenshot
  button (`screenshot_action` in immersive-chrome.php). Live artwork surfaces
  pair it with a ZIP menu holding the downloader's Keyboard and Hand-tracking
  choices from [§3.3.4](ArtPieces.md#334-downloader-bounded-zip-features-pieceexportapplyrequestedvoices-piece-renderphp-live-controls-in-showphp-and-immersivepiecephp), plus an explicit final download action. Already-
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
  close-up experience, adds texture-swap churn. If added, give [§4.7](#47-greedy-live-slot-selection-selectprogressiveexhibitslots)'s
  selection hysteresis (a promote threshold tighter than the demote
  threshold) so items near the budget boundary don't thrash between live
  and static as the camera drifts.
- Use measured frame time (not just viewport width) to size k — adapts to
  weak GPUs on large screens; needs a warm-up sampling window.
- OffscreenCanvas for live items where supported, moving piece rendering off
  the main thread; browser-support-gated.

---

[← §3 Art Pieces (AI art pipelines)](ArtPieces.md) · [↑ Algorithm catalog](../ALGORITHMS.md#table-of-contents) · [§5 Collections (downloads / bundling) →](Collections.md)
