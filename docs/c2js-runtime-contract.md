# C2.js Runtime Contract

This contract is for a template user building a new C2.js piece (issue #49,
S2-02). **It requires nothing of existing pieces.** No existing piece has to
change to meet it.

`docs/piece-surface-parity.md` stays the surface capability matrix. This
contract does not replace or override it.

## How to read the rules

Each rule ends with its basis:

- **Finding N** means it rests on a finding of the S2-01 read (the Evidence
  paragraph of the S2-01 entry in `docs/ISSUES.md`): 1 canvas sizing,
  2 pointer input, 3 keyboard input (a gap), 4 fullscreen, 5 resize.
- **New rule** means S2-01 recorded nothing that settles it. The reason is
  written beside it. Code line numbers are at `main` commit `72640b8`.

"Runtime" below means `public/assets/js/piece-runtime.js`. S2-01 read it, and
nothing was run in a browser. Other surfaces (immersive, ZIP export) can
behave differently; rules say so where the code was read.

## 1. Canvas sizing

- **C1.** Do not set the canvas width, height or CSS size. The runtime sets a
  1280×720 bitmap, scales it to fit at that aspect ratio and centres it.
  *Basis: Finding 1.*
- **C2.** Do not rely on a canvas size written in the piece's CSS. The
  runtime's sizing overrides it. *Basis: Finding 1.*
- **C3.** Lay out the drawing from `canvas.width` and `canvas.height`, not
  from the numbers 1280 and 720. *Basis: New rule. Reason: the ZIP export
  sizes the bitmap from the element box instead
  (`public/app/helpers/piece-render.php:2890-2894`), and S2-01 did not read
  the ZIP export.*

## 2. Pointer input

- **P1.** Attach your own pointer handlers to the canvas. To get a drawing
  position, subtract the canvas's `getBoundingClientRect()` left and top from
  `clientX` and `clientY`, then multiply by `canvas.width / rect.width` and
  `canvas.height / rect.height`. The canvas box matches the visible picture,
  so this maps correctly. *Basis: Finding 2.*
- **P2.** Do not change the canvas's `touch-action`. The runtime sets it to
  `none` so touch drags reach the piece. *Basis: Finding 2.*
- **P3.** Do not depend on the runtime's own pointer feeds. The sound position
  feed and the hand pointer exist only for `c2_interactive` pieces with sound,
  camera or hand control. *Basis: Finding 2.*
- **P4.** The piece must show its picture with no pointer input at all.
  *Basis: New rule. Reason: hand steering can switch manual pointer input off
  while the animation continues (`docs/piece-surface-parity.md`, Camera,
  Motion, and Download Variants; runtime lines 1985-1994).*

## 3. Keyboard input

- **K1.** A C2.js piece cannot rely on keyboard input reaching its own code,
  because the runtime hands the sketch no keys. *Basis: Finding 3 (gap).*
- **K2.** A piece must not promise keyboard control. The page's "Play notes"
  control belongs to the sound engine, not to the piece. *Basis: Finding 3
  (gap).*

## 4. Fullscreen

- **F1.** Do not add your own fullscreen button or fullscreen code. The public
  page and the embed provide the button, a CSS overlay where the Fullscreen
  API is unavailable, and Escape to leave. *Basis: Finding 4.*
- **F2.** Expect the same picture, larger. In fullscreen the stage and the
  piece's frame grow, and the 1280×720 bitmap is scaled to fit. *Basis:
  Findings 4 and 1.*

## 5. Resize

- **R1.** Do not add a resize handler to size the canvas. The runtime listens
  for window resize, sets the bitmap to 1280×720 again and refits it.
  *Basis: Finding 5.*
- **R2.** Draw the whole picture on every frame, including fill and stroke
  styles and any transform. *Basis: Finding 5. Setting a canvas's size again,
  as the runtime does on resize, clears the bitmap and resets its drawing
  settings.*

## 6. Start and stop behaviour

The runtime starts a piece when the page loads it. It gives the piece no
start, stop or pause control of its own.

- **S1.** Define `window.sketch` as a function. It receives one object, which
  includes `canvas`, `c2`, `startFrame`, `loadImage`, `drawImage` and
  `drawImageCover`. *Basis: New rule. Reason: S2-01 recorded nothing about
  starting; the runtime calls only `window.sketch` (runtime lines 1922-1925,
  2137-2140).*
- **S2.** Run all animation from one `startFrame(callback)` call. Do not rely
  on it returning a stop handle. *Basis: New rule. Reason: on the public page
  `startFrame` returns nothing (runtime lines 1649-1657, 2128-2136), and the
  immersive view tracks only one frame loop to cancel it
  (`public/assets/js/immersive-gallery.js:5037-5047`, `5064`).*
- **S3.** Do not promise the visitor a start, stop or pause, and do not depend
  on state surviving. *Basis: New rule. Reason: the runtime provides no such
  control (runtime lines 1649-1657), and an immersive collection releases a
  work's runtime and boots it again (`docs/piece-surface-parity.md`, Camera,
  Motion, and Download Variants).*
- **S4.** If the sketch starts anything outside `startFrame`, such as a timer
  or a window listener, return a function that removes it **and** stops the
  frame loop: keep what `startFrame` returned and call it if it is a function.
  Otherwise return nothing. *Basis: New rule. Reason: the immersive view calls
  a returned function **instead of** cancelling the frame loop itself
  (`immersive-gallery.js:5054-5064`); the public page ignores it (runtime line
  2138).*

## 7. When a piece cannot start

On the public page and embed the runtime has an error banner for pieces. It
shows an uncaught error, with its stack, as raw technical text (runtime lines
34-70; `piece-render.php:210`). If `c2.js` cannot load, it says "Could not
load c2.js runtime." (runtime line 2183). The piece does not draw its own.

- **E1.** Always define `window.sketch`. *Basis: New rule. Reason: if it is
  missing and nothing threw, the runtime returns silently and the visitor sees
  no message (runtime line 1924).*
- **E2.** If the sketch finds it cannot run, throw an `Error` with one plain
  sentence saying why. Do not catch it and leave a blank canvas. *Basis: New
  rule. Reason: an error thrown while starting or drawing reaches the banner
  (runtime lines 1653, 2140); a caught and hidden one reaches no one.*
- **E3.** Do not count on the message being seen on every surface. *Basis: New
  rule. Reason: a work on an immersive collection wall that fails to boot is
  only logged to the browser console
  (`immersive-gallery.js:5936-5941`).*

## 8. Site renderer extension

- **D1.** `renderer.roundRect(x, y, width, height, radii)` paints immediately
  using the same fill and stroke settings as `renderer.rect`. Radii follow
  the canvas `roundRect` convention, including lists of corner radii.
  This is a site extension in `public/assets/js/piece-runtime-extension.js`,
  not a method of C2.js 1.0.9. The extension leaves an existing method intact.
  *Basis: New rule. Reason: C-24 owner ruling, Dec 25, 2026.*
