*One section of the [ALGORITHMS.md](../ALGORITHMS.md) catalog. That file holds
the conventions used here, the [data structure vocabulary](../ALGORITHMS.md#data-structures),
and the [library inventory](../ALGORITHMS.md#libraries).*

---

## 12. Movement Sonification (Tone.js)

The artwork-sound feature, end to end: an optional fourth ```sonic``` block
arrives from generation ([§3](ArtPieces.md#3-art-pieces-ai-art-pipelines)), is leniently checked and stored per version,
then played at view time by a shared voice engine
([sonic-controller.js](../public/assets/js/sonic-controller.js)) that layers
ambient, movement, melodic (keys plus hand tracking), and live-microphone
voices. This section gathers the side-channel notes from [§3](ArtPieces.md#3-art-pieces-ai-art-pipelines) and [§4](ImmersiveGallery.md#4-immersive-gallery-exhibits-immersive-galleryjs)'s sound
branch into one place.

### 12.1 Sonic-parameter validation — `validate_art_piece_sonic_params()` ([art-piece-generation.php](../public/app/helpers/art-piece-generation.php))

- **Role:** Helper — supports [§12.3](#123-shared-voice-engine-creatrsoniccontrollercreate-sonic-controllerjs) "Shared voice engine" by guaranteeing the
  parameters it receives are always usable, and supports [§3.1](ArtPieces.md#31-bounded-generate-validate-repair-loop-piecesadmincontrollerphp-art-piece-generationphp) by never
  vetoing an artwork's code.
- **Taxonomy:** None in the cited source taxonomy.
- **Supplementary classification:** Parameter normalization (project-specific).
- **Language:** PHP
- **What it does:** Takes whatever sound settings the AI proposed and turns
  them into settings this system can actually play — or into "no sound",
  which is never treated as an error.
- **Logic:**
  - Decode the model's JSON. If it is unusable, return `null`, meaning "no
    sound". This is never an error, and never blocks the artwork's code from
    being accepted ([§3.1](ArtPieces.md#31-bounded-generate-validate-repair-loop-piecesadmincontrollerphp-art-piece-generationphp) STEP 5).
  - Coerce the instrument and scale to the nearest supported one: strip
    non-alphanumeric characters, lowercase, try an exact match, then a
    substring match in either direction, and otherwise fall back to the
    default (`synth` / `major`).
  - Round the tempo and clamp it to 40–220 BPM, defaulting to 90.
  - Truncate the free-text `feel` to 400 characters.
  - Emit a canonical JSON string, so two parameter sets can be compared by
    string equality (`art_piece_sonic_params_equal()`).
- **Characteristics:**
  - Every possible input maps to either valid settings or `null`.
  - "Approximate rather than fail" is the design rule throughout.
- **Data Structures:**
  - Data Structure: **Hash Table**
  - Language: PHP
  - *(the decoded settings, and the tables of supported instruments and
    scales)*
- **Libraries:**
  - **None — vanilla PHP**: `json_decode` and string comparison.
- **Complexity:**
  - Time — Total: O(n) for n = JSON payload size — one decode, plus
    constant-time coercion per field, since the candidate instrument and
    scale lists are fixed and do not grow with the input.
    Simplified: **O(n)**.
  - Space — Total: O(n) for the decoded structure and the canonical output.
    Simplified: **O(n)**.

### 12.2 Feel-text heuristic — `art_piece_sonic_params_from_feel()`

- **Role:** Helper — supports [§12.1](#121-sonic-parameter-validation-validateartpiecesonicparams-art-piece-generationphp), producing candidate settings that are
  then passed through it.
- **Taxonomy:** Searching.
- **Supplementary classification:** Keyword heuristic (project-specific).
- **Language:** PHP
- **What it does:** Lets an admin type a mood in plain words and get sound
  settings out of it, without spending an AI call.
- **Logic:**
  - Scan the text for scale names, checking the longest and most specific
    first — so "mixolydian" is matched before "lydian". The list is ordered
    deliberately, which is what makes it impossible for a shorter name to
    shadow a longer one.
  - Scan for instrument synonyms: theremin → fmsynth, bell → metalsynth,
    drum → membranesynth, and so on.
  - Take the tempo from an explicit BPM number in 40–220 if one is present.
  - Otherwise infer it from mood words: slow, ambient or drone → 72; fast,
    urgent or energetic → 128; anything else → 90.
  - Pass the result through [§12.1](#121-sonic-parameter-validation-validateartpiecesonicparams-art-piece-generationphp), so this heuristic can never produce an
    unsupported value.
- **Characteristics:**
  - Ordering the scale list longest-first is load-bearing, not cosmetic.
  - Passing the output through [§12.1](#121-sonic-parameter-validation-validateartpiecesonicparams-art-piece-generationphp) is what bounds what this can emit.
- **Data Structures:**
  - Data Structure: **List**
  - Language: PHP
  - *(the keyword lists, scanned in a deliberate order)*
- **Libraries:**
  - **None — vanilla PHP**: substring scanning.
- **Complexity:**
  - Time — Total: O(n·k) for n = feel-text length and k = size of the fixed
    keyword lists — scale names, instrument synonyms and mood words, all
    small constants — each a substring scan. Simplified: **O(n)**, since k
    does not grow.
  - Space — Total: O(1) beyond the fixed output settings.
    Simplified: **O(1)**.

### 12.3 Shared voice engine — `CreatrSonicController.create()` ([sonic-controller.js](../public/assets/js/sonic-controller.js))

- **Role:** Core — backs the Sonification pipeline recipe. Its four voices
  are [§12.5](#125-hand-tracking-theremin-handframestep-loadhandlandmarkeronce-sonic-controllerjs) and [§12.6](#126-live-mic-voice-with-effects-chain-enablemic-createeffectnode-rebuildmicchain-sonic-controllerjs); its settings come from [§12.1](#121-sonic-parameter-validation-validateartpiecesonicparams-art-piece-generationphp) and [§12.7](#127-sonic-extras-schema-validateartpiecesonicextras-art-piece-generationphp); [§12.4](#124-gesture-bridge-iframe-relay-and-autoplay-gated-lazy-loading-createpieceruntimeaudiocontroller-windowcreatrsonicgesture-piece-runtimejs-piece-fullscreenjs) is what
  switches it on.
- **Taxonomy:** None in the cited source taxonomy.
- **Supplementary classification:** Concurrent voice orchestration (project-specific).
- **Language:** JavaScript
- **What it does:** Actually makes the sound — up to four layers that play
  together, none of which ever silences another.
- **Logic — the ambient voice (`ambientStep()`):**
  - Walk up and down the scale continuously, paced only by the tempo:
    `minInterval = (60/tempo)·1000/2`, which is eighth-note spacing.
  - It is *never* gated on the visitor holding still. Sound that has been
    switched on never sits silent, and a test locks that behaviour in.
  - It can optionally be replaced by an admin-uploaded audio loop
    (`ambient_sample`, [§12.7](#127-sonic-extras-schema-validateartpiecesonicextras-art-piece-generationphp)).
- **Logic — the movement voice (`movementStep()`):**
  - Take the mover's displacement each frame and compute
    `speed = hypot(dx,dy,dz)`.
  - Below 0.002, play nothing.
  - Above it, rate-limit notes to `minInterval`.
  - Pitch by walking the scale from base MIDI 48, plus `12·octave`, where
    `octave = min(2, floor(|dy|·25))` — so vertical movement lifts the
    register.
  - The mover is the camera for three and aframe artworks, the pointer for
    interactive canvas artworks, and absent otherwise — those artworks get
    the ambient voice only.
- **Logic — the melodic voice:** discrete notes from the on-screen piano
  keys and letter keys (`attachPianoKeyListener()`), and from the
  hand-tracking theremin ([§12.5](#125-hand-tracking-theremin-handframestep-loadhandlandmarkeronce-sonic-controllerjs)).
- **Logic — the microphone voice:** the visitor's live microphone, through an
  effects chain ([§12.6](#126-live-mic-voice-with-effects-chain-enablemic-createeffectnode-rebuildmicchain-sonic-controllerjs)).
- **Logic — shared details:**
  - Frequencies come from the standard `440·2^((m−69)/12)`.
  - Per-voice instrument overrides, and octave and filter tuning, come from
    the extras schema ([§12.7](#127-sonic-extras-schema-validateartpiecesonicextras-art-piece-generationphp)).
- **Characteristics:**
  - Each voice costs O(1) per tick.
  - Each voice fails independently — one failing never silences the others.
  - A voice is predictable given its own input; it is the layering that makes
    the overall mix depend on what the visitor does.
- **Data Structures:**
  - Data Structure: **Hash Table**
  - Language: JavaScript
  - *(each voice's current state: note, phase, last-fired time)*
- **Libraries:**
  - **Tone.js**: the instruments, the scheduling, and the master output.
- **Complexity:**
  - Time — Total: O(v) per audio tick for v ≤ 4 voices, each O(1) — a scale
    step, a displacement calculation, or a fixed-formula frequency lookup.
    Simplified: **O(1)** per tick, since v is a small fixed number.
  - Space — Total: O(1) per voice for its current state; nothing accumulates
    across ticks. Simplified: **O(1)**.

### 12.4 Gesture bridge, iframe relay, and autoplay-gated lazy loading — `createPieceRuntimeAudioController()` / `window.__creatrSonicGesture` ([piece-runtime.js](../public/assets/js/piece-runtime.js), [piece-fullscreen.js](../public/assets/js/piece-fullscreen.js))

- **Role:** Helper — supports [§12.3](#123-shared-voice-engine-creatrsoniccontrollercreate-sonic-controllerjs) "Shared voice engine", getting it
  switched on legally inside a sandboxed frame.
- **Taxonomy:** None in the cited source taxonomy.
- **Supplementary classification:** Gesture relay protocol (project-specific).
- **Language:** JavaScript
- **What it does:** Turns the sound on when the visitor asks, working around
  the browser rule that audio and camera may only start as a direct result of
  a real click.
- **Logic — loading:**
  - Preload the controller script when the artwork loads, with no audio.
  - Load Tone.js only on the first unmute. It is served from this site, and
    downloads bundle it as a blob URL exactly like OrbitControls ([§3.3](ArtPieces.md#33-piece-rendering-and-export-piece-renderphp)) —
    with `PluckSynth` swapped for `FMSynth` in bundles, where the audio
    worklet is unavailable.
- **Logic — the two channels, and why there are two:**
  - Ordinary messages — volume, octave, instrument, effects — travel by
    `postMessage`, with the sender verified.
  - **Gesture-critical toggles** — sound, camera theremin, hand control,
    camera background, microphone — do not. The parent page's click handler
    calls *synchronously* into the same-origin frame through
    `window.__creatrSonicGesture`.
  - The reason: WebKit's permission to act on a click does not survive a
    `postMessage` hop, so a relay alone can never reach `getUserMedia` on
    iOS.
  - `postMessage` remains the fallback for when that bridge is not up yet.
- **Logic — preserving the click's permission:**
  - Inside the engine, every camera and microphone path calls `getUserMedia`
    as its **first** await — before loading Tone.js or MediaPipe, either of
    which would outlast the window in which the click still counts.
  - The MediaPipe model is warmed in the background as soon as sound is
    enabled on a hand-tracking artwork.
- **Logic — in an exhibit wall:** only the focused artwork makes sound. The
  controller is torn down and rebuilt when focus moves.
- **Characteristics:**
  - The two channels exist for a browser constraint, not a design
    preference.
  - Ordering the awaits correctly is what makes camera and microphone access
    work on iOS at all.
- **Data Structures:**
  - Data Structure: **Hash Table**
  - Language: JavaScript
  - *(the message payloads, and the bridge's exposed function table)*
- **Libraries:**
  - **Tone.js**: loaded lazily, on first unmute.
- **Complexity:**
  - Time — Total: O(1) for the synchronous bridge call, and O(1) for
    relaying a parameter update, both fixed-size. Simplified: **O(1)**.
  - Space — Total: O(1) — one controller per focused artwork, torn down
    before the next is built, so nothing accumulates as focus moves.
    Simplified: **O(1)**.

### 12.5 Hand-tracking theremin — `handFrameStep()` / `loadHandLandmarkerOnce()` ([sonic-controller.js](../public/assets/js/sonic-controller.js))

- **Role:** Helper — supports [§12.3](#123-shared-voice-engine-creatrsoniccontrollercreate-sonic-controllerjs) "Shared voice engine", supplying its
  melodic voice from hand position. Shares the camera pipeline with [§12.8](#128-clutched-gestural-camera-control-and-camera-background-enablehandcontrol-createclutchedgesturerouter-acquirecamerafeed-sonic-controllerjs-handcommand-consumers-piece-runtimejs-immersive-galleryjs-export-twins-in-piece-renderphp),
  managed by [§12.9](#129-camera-stream-health-landmarker-lifecycle-and-visibility-constraints-acquiresharedcamera-preloadhandtracker-loadhandlandmarkeronce-sonic-controllerjs).
- **Taxonomy:** None in the cited source taxonomy.
- **Supplementary classification:** Landmark-to-sound mapping (project-specific).
- **Language:** JavaScript
- **What it does:** Lets a visitor play notes by moving their hand in front
  of the camera, like a theremin.
- **Logic:**
  - Run MediaPipe `HandLandmarker` in video mode, on one hand, once per
    animation frame.
  - Take the pitch from the wrist's vertical position, inverted, spread over
    the configured octave range:
    `midi = 12·(octaveMin+1) + clamp((1−wrist.y)·semitoneRange, 0,
    semitoneRange)`.
  - Take the melodic voice's volume from the spread between wrist and middle
    fingertip, mapped from −30 dB to 0 dB across a spread of 0.05 to 0.35.
  - Do not smooth the landmarks at all. Continuity comes instead from an
    80 ms frequency glide (`rampTo`), which is what makes it sound like a
    theremin.
  - Start the note when a hand enters the frame, and release it when the hand
    leaves.
  - Only run at all when the `voices.hand_tracking` flag is on and the camera
    permission has been granted.
- **Logic — where the model comes from:** the vendor bundle, WASM, and model
  are served from this site under
  `public/assets/vendor/mediapipe-hands/`, with a CDN fallback if the local
  load fails, and a `creatr-hand-tracking-failed` event if both do.
- **Logic — the shared camera:** the stream and its hidden `<video>` are a
  reference-counted shared resource
  (`acquireHandCamera()` / `releaseHandCamera()`). The theremin, the
  steering subscriber ([§12.8](#128-clutched-gestural-camera-control-and-camera-background-enablehandcontrol-createclutchedgesturerouter-acquirecamerafeed-sonic-controllerjs-handcommand-consumers-piece-runtimejs-immersive-galleryjs-export-twins-in-piece-renderphp)), and the camera-background consumer ([§12.8](#128-clutched-gestural-camera-control-and-camera-background-enablehandcontrol-createclutchedgesturerouter-acquirecamerafeed-sonic-controllerjs-handcommand-consumers-piece-runtimejs-immersive-galleryjs-export-twins-in-piece-renderphp))
  each hold one reference, so a single permission prompt serves all three,
  and the stream is torn down only when the last holder lets go. One
  landmark loop feeds every consumer ([§12.9](#129-camera-stream-health-landmarker-lifecycle-and-visibility-constraints-acquiresharedcamera-preloadhandtracker-loadhandlandmarkeronce-sonic-controllerjs)).
- **Logic — recovering on Safari:**
  - If the model fails to start, clear the cached promise so one fresh
    attempt is allowed.
  - Begin inference against the live video.
  - On its first exception, switch to a 256×256 canvas copy, every third
    frame.
  - On a second failure, stop inference, release only the hand consumers'
    camera references, and report an explicit unavailable state.
- **Characteristics:**
  - The vision model is a black box, but the mapping around it is closed-form
    and clamped, so a landmark out of range can still only produce a note
    that is in range.
- **Data Structures:**
  - Data Structure: **Array**
  - Language: JavaScript
  - *(the 21 landmarks MediaPipe returns for a hand)*
- **Libraries:**
  - **MediaPipe Tasks-Vision `HandLandmarker`**: finds the hand's landmarks.
  - **Tone.js**: plays the resulting note.
- **Complexity:**
  - Time — Total: O(1) per landmark frame for the pitch and volume mapping,
    which is fixed arithmetic on two coordinates, plus MediaPipe's own
    inference — a constant cost per frame that does not vary with input size.
    Simplified: **O(1)** per frame.
  - Space — Total: O(1) — one retained landmark frame and the glide state.
    Simplified: **O(1)**.

### 12.6 Live mic voice with effects chain — `enableMic()` / `createEffectNode()` / `rebuildMicChain()` ([sonic-controller.js](../public/assets/js/sonic-controller.js))

- **Role:** Helper — supports [§12.3](#123-shared-voice-engine-creatrsoniccontrollercreate-sonic-controllerjs) "Shared voice engine", adding the
  visitor's own microphone as a voice.
- **Taxonomy:** None in the cited source taxonomy.
- **Supplementary classification:** Audio-graph assembly (project-specific).
- **Language:** JavaScript
- **What it does:** Feeds the visitor's microphone through effects into the
  artwork's sound, mixing over everything else already playing.
- **Logic:**
  - Take one microphone `MediaStream` into a native
    `MediaStreamAudioSourceNode`.
  - Pass it through the enabled effects in a fixed order: distortion, chorus,
    tremolo, pitch shift, bitcrusher, flanger, ring modulator.
  - Connect that straight to the master output, deliberately bypassing the
    filter that is tuned for the synth voices.
  - Mix over the other voices rather than replacing them.
  - When any effect is toggled, tear the whole chain down and rebuild it
    (`rebuildMicChain()`), so the order is always right.
  - Build every effect through `createEffectNode()`, the single factory also
    used by the admin synth-effects chain, so the two cannot drift apart.
- **Logic — the iOS capture path:** the granted stream is used directly as
  the source. There is no second `Tone.UserMedia.open()` after the gesture. A
  failure stops its tracks, resumes the existing audio context, and never
  monitors the microphone dry.
- **Characteristics:**
  - There is no level analysis or metering — this is purely a processing
    chain.
  - Off by default, and never saved: it touches neither the sound settings
    nor the database.
  - An unsupported browser or a refused permission dispatches
    `creatr-mic-failed`, and everything else keeps playing.
- **Data Structures:**
  - Data Structure: **List**
  - Language: JavaScript
  - *(the effect nodes, connected in a fixed order)*
- **Libraries:**
  - **Tone.js**: every effect node, and the master bus.
- **Complexity:**
  - Time — Total: O(e) for e = number of enabled effects, at most 7 — one
    teardown and rebuild per toggle. Simplified: **O(1)**, since e is a small
    fixed maximum.
  - Space — Total: O(e) for the live chain. Simplified: **O(1)**.

### 12.7 Sonic extras schema — `validate_art_piece_sonic_extras()` ([art-piece-generation.php](../public/app/helpers/art-piece-generation.php))

- **Role:** Helper — supports [§12.3](#123-shared-voice-engine-creatrsoniccontrollercreate-sonic-controllerjs) "Shared voice engine" with the
  admin-tuned half of the sound design, alongside [§12.1](#121-sonic-parameter-validation-validateartpiecesonicparams-art-piece-generationphp)'s AI-authored half.
- **Taxonomy:** None in the cited source taxonomy.
- **Supplementary classification:** Schema normalization (project-specific).
- **Language:** PHP
- **What it does:** Checks the sound settings an admin edits by hand —
  separate from, and never overwriting, the ones the AI wrote.
- **Logic:**
  - Coerce or default every field. Nothing here is ever an error.
  - `voices.hand_tracking`: defaults to false.
  - A `synth.effects` block: the seven effects from [§12.6](#126-live-mic-voice-with-effects-chain-enablemic-createeffectnode-rebuildmicchain-sonic-controllerjs), each disabled by
    default, with clamped parameters.
  - `synth.ambient_sample`: `{enabled, media_id}`, where the media id must
    pass `MediaFile::isActiveOfKind(id, 'audio')`. If it does not, the sample
    quietly switches itself off.
- **Logic — where the sample comes from:** audio uploads arrive through the
  [§7.3](ContentManagement.md#73-upload-validation-uploadmedia-uploadphp) pipeline — a content-sniffed mp3, ogg and wav allowlist, a 32 MB cap,
  and the `media_audio` feature flag.
- **Characteristics:**
  - Being separate from [§12.1](#121-sonic-parameter-validation-validateartpiecesonicparams-art-piece-generationphp) is what lets an admin tune the sound without
    their edits being overwritten the next time the AI touches the artwork.
- **Data Structures:**
  - Data Structure: **Hash Table**
  - Language: PHP
  - *(the extras record, with its fixed set of named fields)*
- **Libraries:**
  - **PDO** (built into PHP): the media-id check.
- **Complexity:**
  - Time — Total: O(1) — a fixed number of fields coerced independently: the
    hand-tracking flag, 7 effects, and the sample descriptor, each O(1)
    beyond one `MediaFile::isActiveOfKind()` lookup.
    Simplified: **O(1)**.
  - Space — Total: O(1) — one fixed-shape record. Simplified: **O(1)**.

### 12.8 Clutched-gestural camera control and camera background — `enableHandControl()` / `createClutchedGestureRouter()` / `acquireCameraFeed()` ([sonic-controller.js](../public/assets/js/sonic-controller.js)); `handCommand` consumers ([piece-runtime.js](../public/assets/js/piece-runtime.js), [immersive-gallery.js](../public/assets/js/immersive-gallery.js), export twins in [piece-render.php](../public/app/helpers/piece-render.php))

- **Role:** Core — the steering and camera-background capability. It shares
  [§12.5](#125-hand-tracking-theremin-handframestep-loadhandlandmarkeronce-sonic-controllerjs)'s camera pipeline and [§12.9](#129-camera-stream-health-landmarker-lifecycle-and-visibility-constraints-acquiresharedcamera-preloadhandtracker-loadhandlandmarkeronce-sonic-controllerjs)'s lifecycle management, but is its own
  feature with its own visitor toggles, and does not require sound at all.
- **Taxonomy:** None in the cited source taxonomy.
- **Supplementary classification:** Gesture state machine and command adaptation (project-specific).
- **Language:** JavaScript
- **What it does:** Lets a visitor steer an artwork's camera with their hand,
  and optionally show the camera feed behind the artwork so it appears to sit
  in their own room.
- **Logic — the clutch, and why there is one:**
  - The existing one-hand landmark loop publishes each frame once, after a
    handedness-score gate: below 0.75, the frame is treated as "no hand", to
    filter out low-confidence false positives.
  - Stabilise the wrist exponentially, with a smoothing factor derived from
    the established 0.22-per-60 Hz coefficient but computed from real elapsed
    time, so the behaviour does not change with frame rate.
  - Classify the hand as open, pointing, or a fist from fingertip-to-joint
    distances, requiring the pose to hold for 180 ms.
  - Use the normalised thumb-to-index distance as a clutch, with separate
    thresholds for engaging and releasing.
  - Engage that clutch only after the pinch has been held for a 160 ms
    **pinch dwell** — so brief accidental pinches, from typing or a resting
    hand, emit nothing at all.
- **Logic — how movement becomes camera commands:**
  - Un-pinched steering is not gated on pose, and is mapped through a
    per-engine **strategy registry**.
  - The default strategy emits *relative* orbit changes from wrist movement
    against the last emitted anchor, with a 0.008 dead zone — so slow
    deliberate movement accumulates until it crosses that threshold, and a
    completely static hand emits nothing by construction.
  - `c2_interactive` is the one exception, keeping an absolute
    wrist-to-pointer mapping, because it positions a cursor rather than a
    camera.
  - Pose classification decides only one thing: travel versus orbit, at the
    moment the pinch locks.
  - Wrist displacement emits bounded travel or orbit; a change in palm scale
    emits bounded zoom.
- **Logic — the bounds that keep the artwork on screen:** each surface clamps
  commands to content-aware limits, so no burst of commands can carry the
  artwork out of view.
  - Three.js: zoom between 0.2× and 4× the authored camera-to-target
    distance, and travel within a radius of 4× that framing distance.
  - A-Frame: a 24-unit radius around the authored position.
  - Downloads: a fixed 40-unit zoom cap.
  - Releasing, or losing the hand, emits `stop` without resetting the
    position.
- **Logic — handing control back on A-Frame:**
  - Arming records and then sets `look-controls` `enabled:false`, which is
    that component's own gate, and pauses wasd-controls.
  - Both the hand hooks and look-controls drive the same camera entity's
    `object3D`.
  - Disarming seeds look-controls' internal pitch and yaw from the
    hand-driven position before re-enabling it, so a manual drag resumes
    exactly where steering left off.
- **Logic — what the visitor sees:**
  - Steering status — "Preparing hand steering…", ready, or unavailable —
    and the router's mode labels (Look, Orbit, Move) render in one
    bottom-centre pill on every surface.
  - The control-panel status element remains only as a hidden mirror for
    assistive technology.
  - Reset view is never locked out. It works during steering, tilt, camera
    and microphone in any combination, because the runtime ignores steering
    commands for the 360 ms of the reset animation (`resettingView`).
- **Logic — how each surface responds:**
  - Surface adapters translate only those abstract commands, through their
    existing camera operations.
  - Interactive C2 keeps its synthetic pointer contract in immersive
    pointer-steering contexts.
  - In a regular spatial shell, authored C2 interaction is deliberately
    suspended while the artwork is spatially displaced, so one gesture cannot
    manipulate the artwork and its presentation at the same time.
  - Steering Off freezes the position. Reset restores the framing without
    changing the steering state, and gives authored input back only once
    steering is Off.
  - If classification support is missing, the older wrist-position hook
    remains as a fallback.
- **Logic — staying smooth regardless of frame rate:**
  - The 0.22 smoothing coefficient is converted from its nominal 60 Hz basis
    into an elapsed-time factor.
  - A single brief `unknown` classification is tolerated for up to 100 ms.
  - Output from a slow sample is spread across at most four animation
    frames.
  - Travel repeats its velocity command, while orbit and zoom divide their
    total change — which preserves both the speed and the distance moved
    without asking MediaPipe for more inference.
- **Logic — the instructional guide:**
  - Compatible surfaces render the hand button and five slides from
    `immersive_stage_hand_guide_markup()`.
  - That dialog is entirely independent of the landmark pipeline: it advances
    a bounded slide index, traps focus while open, closes by button, backdrop
    or Escape, returns focus to whatever opened it, and never touches the
    camera or hand toggles.
  - On mobile it becomes a full-viewport sheet; on larger screens, a centred
    card.
  - The same generated helper serves the live regular, immersive, collection,
    embed, and downloaded documents.
- **Logic — camera background ("Show camera"):**
  - `acquireCameraFeed()` hands the shared hidden `<video>` to the
    bootstrap's `setBackgroundVideo` hook.
  - Every surface supports adjustable opacity.
  - Three.js and A-Frame render a mirrored `THREE.VideoTexture` on a
    **camera-attached blended quad**: a full-frustum plane parented to the
    artwork's camera, drawn first (`renderOrder −1`, no depth test or write)
    so the artwork draws over it. `MeshBasicMaterial` with
    `transparent: true` gives the opacity slider real blending, and at full
    opacity it looks identical to the older opaque background swap, which
    could not blend and was replaced.
  - If the render camera has no parent when the quad attaches — an artwork
    that never framed its own camera — the quad is parented to the A-Frame
    camera **entity's** `object3D`, never to the scene root. That entity is
    the transform hand steering rotates; parenting to the scene root would
    silently disconnect the render camera from steering the moment the camera
    view was switched on.
  - The relevant twins: `createCameraBlendQuadHooks()` in piece-runtime.js,
    `piece_export_camera_blend_quad_members()` for downloads, and
    `createCameraBlendQuadController()` in immersive-gallery.js.
  - The quad refits to the frustum in `onBeforeRender` every frame, because
    artworks own their own render loops and may animate field of view or
    aspect ratio.
  - p5, plain and interactive C2, and SVG instead register a mirrored,
    pointer-transparent DOM video overlay.
  - The parent interface shows each control row only after the frame's
    handshake (`handControlSupported` / `cameraBgSupported`) confirms the
    hook exists, and the `creatr-sound-camera-bg-state` reply carries the
    hook's current opacity, so sliders start at the real default — 0.35 for
    the DOM overlay, 1.0 for the quad and the gallery wall.
  - Mounted immersive Three.js and A-Frame viewers expose the same
    capabilities through `getPieceInteractionController()`.
  - The mounted **gallery room** — the p5, C2 and SVG immersive views —
    projects the mirrored feed onto the room's back wall instead
    (`createGalleryWallCameraController()`): the wall material's map is
    swapped for the `VideoTexture`, blended by opacity over the room's
    ambient colour, and restored exactly when switched off. The framed
    artwork then reads as hanging in the visitor's own space, and because the
    feed is in the scene, a room screenshot captures it with no extra
    compositing.
  - Standalone and immersive downloads register the same hook contract for
    every engine.
- **Logic — composing a 2D screenshot with the camera:**
  - Live and standalone p5, C2 and SVG runtimes register the same hook
    contract.
  - The overlay defaults to 35% opacity, without changing the artwork's
    bitmap, its pointer rectangle, or the generated draw loop.
  - `window.__creatrComposeCapture` builds an explicit temporary canvas
    holding the artwork plus the current mirrored camera frame.
  - If an active video has no ready frame, capture fails clearly rather than
    quietly omitting the layer the visitor can see.
  - Every PNG entry point calls this composition hook before validation and
    encoding — including the downloaded document's own camera button.
- **Logic — who owns the camera in a mounted view:**
  - While a clutch is active, the router owns the relevant degree of freedom,
    while still calling the existing navigation operations.
  - Direct Three.js and A-Frame keep their established ownership. Gallery
    rooms suppress competing pointer rotation but keep translation, zoom, and
    composed device orientation.
  - Disabling steering restores exactly the modes that were active before,
    and keeps the camera where steering left it.
  - For the two OrbitControls-backed paths — native Three.js and mounted
    gallery rooms — `bakeOrbitHandPose()` reads the displayed orientation,
    preserves the existing camera-to-target distance, moves the target onto
    that visible forward direction, and calls `releaseHandOffset()` to
    discard leftover offset state without easing back towards home. Ordinary
    pointer, touch, wheel, keyboard and button navigation therefore resumes
    from the hand-directed position.
- **Logic — launch position versus reset position, in downloads:**
  - Each native Three.js, A-Frame, mounted-gallery or collection-room
    controller first snapshots its canonical fitted position, then applies
    the optional camera position serialised at download time.
  - Reset always animates to the canonical snapshot — never back to the
    transient position that happened to be current when the ZIP was
    requested.
- **Logic — teardown:** a failure, or the viewer closing, clears the landmark
  subscriber, releases the shared camera reference, restores the controls,
  removes the blended quad or restores the gallery wall material, and
  disposes the `VideoTexture`.
- **Logic — the final fallback, device tilt:**
  - When both direct-video and canvas inference fail, the steering control
    becomes "Use device tilt".
  - Regular runtimes and downloads map beta and gamma into the existing
    hand-point hook; immersive Three.js reuses gyroscope control; immersive
    A-Frame pauses its competing look controls.
  - It is labelled device motion, never hand tracking. The theremin has no
    substitute.
  - The tilt path claims and releases the same steering-ownership hook as
    hand control, so tilt frames are never silently dropped by the
    exclusivity guard.
- **Characteristics:**
  - Frames are processed live for landmarks and texture only. Nothing is
    recorded, stored, or transmitted.
  - Both toggles are per-visitor opt-ins, on top of the sound toggle.
  - Every emitted command is bounded, so no sequence of gestures can lose the
    artwork.
- **Data Structures:**
  - Data Structure: **Array**
  - Language: JavaScript
  - *(the 21 landmarks per frame, and the bounded trace ring of at most 200
    entries)*
  - Data Structure: **Hash Table**
  - Language: JavaScript
  - *(the per-engine strategy registry, and the router's state: smoothed
    wrist, anchors, dwell timestamps)*
- **Libraries:**
  - **MediaPipe Tasks-Vision `HandLandmarker`**: the landmarks being
    classified.
  - **Three.js**: the `VideoTexture`, the blended quad, and the camera
    operations each command drives.
  - **A-Frame**: the camera entity whose `object3D` steering rotates.
- **Complexity (per landmark frame, after inference):**
  - Time — Total: O(21 + p + c), where 21 is the fixed landmark count walked
    for classification and pinch geometry, p ≤ 4 is the number of frames a
    slow sample's output is spread across, and c is the constant per-command
    adapter work — spherical conversion and clamping.
    Simplified: **O(1)**, since every per-frame cost is a fixed constant.
    Across a session of f delivered frames, the loop is O(f).
  - Space — Total: O(21 + r) — one retained landmark frame, the router's
    state, at most 4 queued frames, and r trace-ring entries, bounded at 200.
    Simplified: **O(1)**, since every buffer has a constant bound and nothing
    accumulates per frame.
  - MediaPipe's own inference dominates the wall time, but it is constant per
    frame with respect to scene or input size.

### 12.9 Camera-stream health, landmarker lifecycle, and visibility constraints — `acquireSharedCamera()` / `preloadHandTracker()` / `loadHandLandmarkerOnce()` ([sonic-controller.js](../public/assets/js/sonic-controller.js))

- **Role:** Helper — supports [§12.5](#125-hand-tracking-theremin-handframestep-loadhandlandmarkeronce-sonic-controllerjs) "Hand-tracking theremin" and [§12.8](#128-clutched-gestural-camera-control-and-camera-background-enablehandcontrol-createclutchedgesturerouter-acquirecamerafeed-sonic-controllerjs-handcommand-consumers-piece-runtimejs-immersive-galleryjs-export-twins-in-piece-renderphp)
  "Clutched-gestural camera control", owning the camera stream and the
  landmark model they both share.
- **Taxonomy:** None in the cited source taxonomy.
- **Supplementary classification:** Camera and model resource lifecycle (project-specific).
- **Language:** JavaScript
- **What it does:** Keeps one camera and one hand-tracking model shared
  between every feature that needs them, and repairs the stream when the
  browser quietly breaks it.
- **Logic — sharing the camera:**
  - One hidden `<video>` and one `getUserMedia` stream serve the theremin,
    hand steering, and the camera view, tracked by reference counting.
  - Acquiring a microphone can make the browser renegotiate the capture
    session — muting or ending the cached video track while the stream object
    still looks fine.
  - So every reuse of the cached stream first checks track health: any track
    whose `readyState` is not `'live'`, or whose `muted` is true, invalidates
    the cache and forces a fresh acquisition.
  - A paused but otherwise healthy video element is recovered with `play()`,
    repeated defensively at the top of the landmark loop.
  - Replacing a stream keeps the same video element and reference counts, so
    existing `VideoTexture`s and overlays stay attached to something live.
- **Logic — the model, loaded once:**
  - The MediaPipe landmarker is a module-scope memoized singleton: one
    promise shared by every engine instance for the document's lifetime, so
    disposing one controller never closes another's model.
  - Asset URLs resolve absolutely from the controller script's own location,
    so dynamic `import()` and WASM fetches work inside sandboxed
    `about:srcdoc` frames.
  - A stable vendor fingerprint means editing the steering code never
    re-downloads the roughly 11 MB model and WASM payload.
  - `preloadHandTracker()` starts that work in the background as soon as
    steering intent appears — the panel opening, the button gaining focus, or
    the camera coming on — hiding the one-time WASM compile behind the time
    the visitor spends deciding.
  - An accessible `role="status"` pill narrates loading, ready, and failed.
- **Logic — the environmental constraint:** the landmark loop runs on
  `requestAnimationFrame`, which a browser freezes in a hidden or
  backgrounded tab. Steering therefore pauses silently and resumes with
  visibility — and any automated evidence about steering collected in a
  non-visible tab is invalid by construction.
- **Characteristics:**
  - One permission prompt serves every consumer.
  - The health check exists because a non-null stream object is not proof of
    a working stream.
- **Data Structures:**
  - Data Structure: **Hash Table**
  - Language: JavaScript
  - *(the reference counts per consumer, and the memoized model promise)*
- **Libraries:**
  - **MediaPipe Tasks-Vision `HandLandmarker`**: the model being loaded once
    and shared.
- **Complexity:**
  - Time — Total: O(g + t + W) per acquisition, where g is the browser's own
    `getUserMedia` negotiation, t is the number of tracks health-checked, and
    W is the one-time WASM compile and model load — amortised to nothing
    across a document by the singleton, and hidden entirely when the
    pre-warm wins the race. Simplified: **O(1)** amortised, after first use.
  - Space — Total: O(V + M) — one shared video element and stream regardless
    of how many consumers there are, plus the resident model and WASM
    instance M of roughly 11 MB, held once per document.
    Simplified: **O(1)**, independent of artworks, consumers, and frames.

### Recipe Overview — Sonification pipeline

This recipe gives an artwork a voice: as a visitor moves through a piece,
plays its on-screen keys, raises a hand in front of their camera, or speaks
into their microphone, sound is produced in a mood the piece's creator
described in plain words. It exists so sound can be added safely and
optionally: the description is reduced to a small set of musical parameters
that are always valid, nothing plays until the visitor asks for it, camera
and microphone are separate opt-ins, and a piece whose sound data is broken
simply stays silent rather than failing.

### Recipe Pseudocode — Sonification pipeline

```
RECIPE Sonic.FeelToSound
INPUT   a ```sonic``` JSON block from generation (§3), OR the admin's feel
        text; the admin extras (voices, effects, ambient sample); and at
        view time, the artwork's mover (camera | pointer | none) and the
        visitor's toggles (sound, camera, microphone)
OUTPUT  the checked settings and extras stored per version, and live
        layered voices while sound is on — or silence, but never an error

STEP 1 — NORMALIZE              // make the settings playable, or say "none"
  Uses:   the sonic JSON (from INPUT — feel text is first turned into
          candidate JSON by the §12.2 keyword heuristic), and the admin
          extras JSON
  IF the JSON is unusable THEN
     RETURN null                // means "no sound"; never an error
  END IF
  instrument ← the nearest supported one (exact, then substring, then the
               default)
  scale      ← the nearest supported one, by the same rule
  tempo      ← clamp(round(tempo), 40, 220)
  feel       ← truncate(feel, 400)
  extras ← coerce {voices.hand_tracking, synth.effects, ambient_sample}
           // every field defaulted or clamped; a bad media id simply turns
           // the sample off
  NEXT: STEP 2 (passing the canonical settings and extras)

STEP 2 — STORE
  Uses:   the canonical settings and extras (from STEP 1)
  version.sonic_params ← settings
     // the column is probed first: if it does not exist, the feature is
     // simply off, and nothing crashes
  NEXT: STEP 3 (later, when someone views the artwork)

STEP 3 — ARM                    // a visitor opens it; sound is still OFF
  Uses:   version.sonic_params and extras, and the engine
  mover ← the camera (three/aframe) | the pointer (interactive c2) | none
  wait for the sound toggle to arrive from the verified parent window
  ON unmute:
     lazy-load sonic-controller.js, then Tone.js
     // the visitor's click is what satisfies the browser's autoplay rule
  engine ← CreatrSonicController.create(settings, extras, mover)
  NEXT: STEP 4

STEP 4 — VOICES                 // independent layers, one tick per frame
  Uses:   engine (from STEP 3). Every note is rate-limited to a half-beat
          (minInterval = (60/tempo)·1000/2)
  WHILE sound is enabled DO
     AT THE SAME TIME
        BRANCH A (ambient):  midi ← 48 + scale[walk++ mod |scale|]
                             play(midi)
                             // continuous — NEVER gated on holding still
                             // (or loop the admin's ambient_sample instead)
        BRANCH B (movement): speed ← |position − previous position|
                             IF speed ≥ 0.002 THEN
                                midi ← 48 + scale[walk++ mod |scale|]
                                       + 12·min(2, floor(|dy|·25))
                                play(midi)
                             END IF
        BRANCH C (melodic):  the piano keys give discrete notes
                             IF hand tracking is enabled (opt-in camera) THEN
                                pitch  ← (1 − wrist.y) across the octave
                                          range
                                volume ← the finger spread
                                with an 80 ms glide (§12.5)
                             END IF
        BRANCH D (microphone):
                             IF the microphone is enabled (opt-in) THEN
                                UserMedia → the ordered effects chain →
                                the master bus (§12.6)
                             END IF
     END
  END WHILE
  RETURN                        // muting or teardown disposes of the voices
```

### Recipe Instructions — Sonification pipeline

1. When an artwork is generated, the AI may also describe how movement
   around it should sound — a tempo, a musical scale, and an instrument —
   optionally guided by the creator's plain-language description of the feel.
2. The system tidies that description into values it definitely supports:
   unknown instruments or scales become the closest available ones, and the
   tempo is kept within a sensible range. If the description is unusable, the
   piece simply has no sound — that is never treated as an error.
3. The tidied values are stored with that version of the artwork.
4. The piece's creator can additionally tune the sound in the admin: turn on
   hand tracking, enable audio effects, or upload a looping background
   sample — each setting checked and corrected the same forgiving way.
5. When a visitor views the piece, sound stays off until they press the sound
   button; only then is the audio engine loaded and started.
6. While sound is on, several independent layers play together: a gentle
   continuous background pattern (or the uploaded sample), notes triggered
   by the visitor's movement — rising to a higher register with vertical
   motion — and notes the visitor plays on the on-screen keys.
7. Two further layers are separate opt-ins with their own permission
   prompts: raising a hand in front of the camera plays a continuous
   theremin-like tone (hand height sets the pitch, finger spread the
   volume), and the visitor's microphone can be mixed in through selectable
   audio effects. Neither ever turns on by itself, and neither is recorded
   or stored.
8. Muting stops everything; in a gallery wall, only the artwork currently in
   focus makes sound.

### Recipe Diagram — Sonification pipeline

*A diagram for this pipeline has not been published yet. The recipe pseudocode
and instructions above are the current visual-free reference.*

### Analysis — Sonification pipeline

**Edge cases**
- Engines with no motion signal (p5, svg, plain canvas) skip the movement
  voice entirely — the ambient voice is their base soundtrack, and the
  melodic/mic voices still work.
- A `sonic_params` column missing on a drifted deployment → the feature
  reports unsupported and every piece is silent; no crash (probe pattern,
  [§9.6](SecurityInfrastructure.md#96-schema-convergence-probing-setup-databasephp-tableexists-helpers)).
- Scale-name shadowing ("lydian" inside "mixolydian") is prevented by
  checking longer names first in the [§12.2](#122-feel-text-heuristic-artpiecesonicparamsfromfeel) heuristic.
- Offline exports play with zero network: sonic-controller.js and Tone.js
  ship in the bundle as blob URLs, with the one worklet-dependent instrument
  substituted. Collection bundles can pass `exclude_hand_tracking` to keep
  the ~19 MB MediaPipe payload out unless a piece actually enables it
  (`piece_export_version_has_hand_tracking()`).
- Single-piece downloaders may independently narrow the melodic keyboard and
  hand-tracking voices through [§3.3.4](ArtPieces.md#334-downloader-bounded-zip-features-pieceexportapplyrequestedvoices-piece-renderphp-live-controls-in-showphp-and-immersivepiecephp). This is an export-copy transformation,
  not a sonic-engine mutation: mic, hand-control, camera-background, gesture
  bridge, and shared camera algorithms in [§§12.4–12.8](#124-gesture-bridge-iframe-relay-and-autoplay-gated-lazy-loading-createpieceruntimeaudiocontroller-windowcreatrsonicgesture-piece-runtimejs-piece-fullscreenjs) are unchanged.
- A-Frame's built-in WASD controls are disabled (`disableAFrameWASD()` in
  both runtimes) so navigation is arrow-keys-only and letter keys are free
  for the melodic voice's piano mapping — the input namespaces can't
  collide.

**Failure points**
- *Fail-open everywhere* (it degrades and keeps going):
  - Malformed sonic JSON or extras are coerced, or become null.
  - If Tone.js or sonic-controller.js fails to load, the toggle reports
    unavailable and rendering is unaffected.
  - If MediaPipe fails locally, it falls back to the CDN, and then to a
    `creatr-hand-tracking-failed` notice.
  - A refused microphone permission dispatches `creatr-mic-failed`.
  - A note trigger that throws is swallowed.
  - Sound can only ever degrade towards silence. It has no route to break
    the visual artwork.
- *Audio-session recovery:* opening the microphone switches iOS to a
  play-and-record session, which can interrupt the audio context and stop a
  looping ambient sample. `recoverFromAudioSessionChange()` resumes the
  context, restarts the sample, and installs a `statechange` listener so the
  same recovery runs after any later interruption — a phone call, or Siri.
- *Privacy boundary:* camera frames and microphone audio are processed live
  and never stored or transmitted. Hand tracking and the microphone are
  separate per-visitor opt-ins, on top of the sound toggle.

**Efficiency**
- Each voice costs O(1) per tick, and notes are rate-limited to two per beat
  regardless of frame rate.
- Hand tracking adds model inference on every frame, which is by far the
  most expensive part — which is why it is opt-in and limited to one hand.
- Tone.js and the MediaPipe payload load once per frame document, and only
  after an explicit gesture.

**Potential improvements**
- Map movement speed to velocity/volume (dynamics), not just note emission —
  more expressive motion at the same O(1) cost.
- Let the sonic block optionally specify a base octave/register; today the
  C3 base is fixed and only vertical motion raises it.
- Down-sample the hand-tracking inference (e.g. every 2nd–3rd frame with the
  existing `rampTo` glide bridging the gap) — most of the theremin's
  continuity already comes from the glide, so this trades little fidelity
  for a large CPU saving on weak devices.
- Add light landmark smoothing (one-euro filter) before the pitch mapping if
  jitter proves audible; costs a small lag the glide currently hides.

---

[← §11 AI Provider Client](AiProviderClient.md) · [↑ Algorithm catalog](../ALGORITHMS.md#table-of-contents) · [§13 Frontend Presentation & Theme Runtime →](FrontendPresentation.md)
