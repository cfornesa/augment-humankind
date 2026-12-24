// C2.js piece template. Contract: docs/c2js-runtime-contract.md

// Creator: keep window.sketch defined, with this name. The runtime calls it
// once, when the page loads the piece. Rules: S1, E1.
window.sketch = (runtime) => {
  const { c2, canvas, startFrame } = runtime;

  // Creator: if your piece needs something in order to run, check for it here
  // and throw an Error with one plain sentence. Do not catch it and leave the
  // canvas blank. The message shows on the public page and embed, but not on
  // every surface. Rules: E2, E3.
  if (!c2 || !c2.Renderer) {
    throw new Error('This piece cannot start because the C2.js library is not available.');
  }
  const renderer = new c2.Renderer(canvas);

  // Creator: pointer input goes here. These are the piece's own handlers, so
  // it does not rely on any pointer feed from the runtime. The two multiply
  // steps turn page positions into canvas positions. Rules: P1, P2, P3.
  let pointer = null; // Stays null until the visitor points at the canvas.
  const followPointer = (event) => {
    const rect = canvas.getBoundingClientRect();
    pointer = {
      x: (event.clientX - rect.left) * (canvas.width / rect.width),
      y: (event.clientY - rect.top) * (canvas.height / rect.height),
    };
  };
  canvas.addEventListener('pointerdown', followPointer);
  canvas.addEventListener('pointermove', followPointer);

  // Creator: there is no keyboard control here, on purpose. The runtime hands
  // a piece no keys, so do not add key handling or tell visitors to use keys.
  // Rules: K1, K2.

  // Creator: there is no fullscreen or resize code here, on purpose. The page
  // makes the same picture larger in fullscreen, and the runtime refits the
  // canvas when the window changes. Rules: F1, F2, R1.

  // Creator: run all animation from this one startFrame call. It returns
  // nothing you can rely on, so do not offer visitors start, stop or pause, and
  // do not expect values to survive a reload. Rules: S2, S3.
  startFrame(() => {
    // Creator: change the drawing here. Draw the whole picture every frame,
    // setting fill, stroke and any transform each time, because a resize
    // clears them. Measure from canvas.width and canvas.height, never from
    // fixed numbers. Keep a picture visible with no pointer input.
    // Rules: C3, R2, P4.
    const width = canvas.width;
    const height = canvas.height;
    const spot = pointer || { x: width / 2, y: height / 2 };

    renderer.clear('#101820');
    renderer.stroke(false);
    renderer.fill('#f2b134');
    renderer.circle(spot.x, spot.y, Math.min(width, height) * 0.1);
  });

  // Creator: this template returns nothing. If you add a timer or a window
  // listener, return a function here that removes it and also stops the frame
  // loop: keep what startFrame returned and call it if it is a function.
  // Rule: S4.
};
