'use strict';

const assert = require('assert');
const fs = require('fs');
const path = require('path');
const vm = require('vm');

const source = fs.readFileSync(path.join(__dirname, '..', 'public', 'assets', 'js', 'sonic-controller.js'), 'utf8');
let now = 0;
let rafId = 0;
const rafQueue = [];
const pagehideHandlers = [];
const documentHandlers = {};
const videos = [];
const streams = [];

// Ordered log of every getUserMedia call, so tests can assert the sequence
// the controller captures in — the mic/camera ordering is load-bearing.
const captureLog = [];
let sequence = 0;

function makeStream(kind = 'video') {
  const track = {
    kind,
    readyState: 'live', muted: false, enabled: true, stopped: false,
    stop() { this.stopped = true; this.readyState = 'ended'; },
  };
  const stream = {
    track,
    kind,
    getVideoTracks() { return kind === 'video' ? [track] : []; },
    getAudioTracks() { return kind === 'audio' ? [track] : []; },
    getTracks() { return [track]; },
  };
  streams.push(stream);
  return stream;
}

const document = {
  body: { appendChild() {} },
  documentElement: { appendChild() {} },
  // Browsers freeze requestAnimationFrame in a hidden tab, which stops the
  // landmark loop — so steering results gathered there are meaningless in
  // BOTH directions. Tests assert on this via requireVisibleTab().
  visibilityState: 'visible',
  hidden: false,
  addEventListener(type, handler) {
    if (!documentHandlers[type]) documentHandlers[type] = [];
    documentHandlers[type].push(handler);
  },
  dispatchEvent(event) {
    (documentHandlers[event.type] || []).forEach(handler => handler(event));
  },
  getElementById() { return null; },
  getElementsByTagName() { return []; },
  createElement(tag) {
    if (tag !== 'video') return { style: {}, setAttribute() {}, remove() {} };
    const video = {
      style: {}, muted: false, playsInline: false, paused: false, ended: false,
      readyState: 4, videoWidth: 640, videoHeight: 480, srcObject: null, removed: false,
      setAttribute() {}, async play() { this.paused = false; }, remove() { this.removed = true; },
    };
    videos.push(video);
    return video;
  },
};

// Minimal Tone.js stand-in. The mic path bails with 'creatr-mic-failed' when
// global.Tone is missing, so without this every mic test would pass for the
// wrong reason; the mic tests assert that event is NOT dispatched.
function audioNode(label) {
  const node = {
    label,
    connections: [],
    Q: { value: 0 },
    connect(target) { this.connections.push(target); return target; },
    disconnect() { this.connections = []; },
    dispose() { this.disposed = true; },
    toDestination() { this.toDestinationCalled = true; return this; },
    start() { this.state = 'started'; },
    stop() { this.state = 'stopped'; },
  };
  return node;
}

const toneEvents = [];
const rawAudioContext = {
  state: 'running',
  createMediaStreamSource(stream) {
    toneEvents.push({ type: 'createMediaStreamSource', seq: ++sequence, stream });
    return audioNode('mic-source');
  },
  resume() { this.state = 'running'; return Promise.resolve(); },
  addEventListener() {},
};

function ToneCtor(label) {
  return function () { return audioNode(label); };
}

const Tone = {
  async start() { toneEvents.push({ type: 'start', seq: ++sequence }); },
  context: { rawContext: rawAudioContext },
  connect(from, to) { if (from && from.connect) from.connect(to); },
  Volume: ToneCtor('volume'),
  Filter: ToneCtor('filter'),
  Synth: ToneCtor('synth'),
  Gain: ToneCtor('gain'),
  Delay: ToneCtor('delay'),
  LFO: function () { const n = audioNode('lfo'); n.start = () => n; return n; },
  Player: ToneCtor('player'),
};

const window = {
  __CREATR_TEST__: true,
  location: { search: '', origin: 'http://example.test' },
  navigator: {
    mediaDevices: {
      // Honors its constraints, unlike the original stub which always
      // returned a video stream with no getAudioTracks().
      async getUserMedia(constraints) {
        const kind = constraints && constraints.audio ? 'audio' : 'video';
        captureLog.push({ kind, seq: ++sequence });
        return makeStream(kind);
      },
    },
  },
  Tone,
  document,
  performance: { now: () => now },
  // Queue the callbacks rather than dropping them, so the hand frame loop
  // can actually be driven. Nothing runs until a test calls pumpFrames(),
  // so tests that never pump behave exactly as they did before.
  requestAnimationFrame(callback) {
    rafId += 1;
    rafQueue.push({ id: rafId, callback });
    return rafId;
  },
  cancelAnimationFrame(id) {
    const index = rafQueue.findIndex(entry => entry.id === id);
    if (index >= 0) rafQueue.splice(index, 1);
  },
  setTimeout,
  clearTimeout,
  URLSearchParams,
  CustomEvent: function CustomEvent(type, options) { this.type = type; this.detail = options && options.detail; },
  addEventListener(type, handler) { if (type === 'pagehide') pagehideHandlers.push(handler); },
  console,
};
window.window = window;

vm.runInNewContext(source, window, { filename: 'sonic-controller.js' });
const controller = window.CreatrSonicController;

function hand(x, y, options = {}) {
  const points = Array.from({ length: 21 }, (_, index) => ({ x: x + ((index % 4) * 0.025), y: y - (Math.floor(index / 4) * 0.025), z: 0 }));
  points[0] = { x, y, z: 0 };
  points[9] = { x, y: y - (options.scale || 0.2), z: 0 };
  points[4] = { x: x - 0.12, y: y - 0.08, z: 0 };
  points[8] = { x: x + 0.12, y: y - 0.08, z: 0 };
  if (options.pinched) points[4] = { x: points[8].x - 0.01, y: points[8].y, z: 0 };
  return points;
}

// Run every queued animation-frame callback `count` times, advancing the
// fake clock. Returns how many frames actually ran.
function pumpFrames(count, stepMs = 16.67) {
  let ran = 0;
  for (let i = 0; i < count; i += 1) {
    const pending = rafQueue.splice(0, rafQueue.length);
    if (pending.length === 0) break;
    now += stepMs;
    pending.forEach(entry => entry.callback(now));
    ran += 1;
  }
  return ran;
}

// A landmarker that reports a hand wherever the test puts it.
function makeLandmarker(positionFor) {
  let frame = 0;
  return {
    detectForVideo() {
      frame += 1;
      const point = positionFor(frame);
      if (!point) return { landmarks: [], handednesses: [] };
      return {
        landmarks: [hand(point.x, point.y)],
        handednesses: [[{ score: point.score === undefined ? 0.95 : point.score }]],
      };
    },
    close() {},
  };
}

// DT-4: a hidden tab freezes requestAnimationFrame, so the landmark loop
// stops and BOTH a pass and a failure are meaningless. Tests that depend on
// the frame loop call this and refuse to report rather than lying.
class SkippedTest extends Error {}

function requireVisibleTab() {
  if (document.hidden || document.visibilityState !== 'visible') {
    throw new SkippedTest(
      'requires a visible tab — browsers freeze requestAnimationFrame when hidden, '
      + 'so the landmark loop stops and the result would be meaningless either way'
    );
  }
}

const testCases = [];
function test(name, fn) { testCases.push({ name, fn }); }

test('srcdoc context can enable tracing after the controller script loads', () => {
  assert.strictEqual(window.__pieceSteeringTrace, undefined);
  window.CREATR_PIECE_CONTEXT = { sonicDebug: true };
  controller.traceSteering('late-context', { active: true });
  assert.strictEqual(window.__pieceSteeringTrace.entries.length, 1);
  assert.strictEqual(window.__pieceSteeringTrace.entries[0].stage, 'late-context');
  window.__pieceSteeringTrace.clear();
});

test('slow sub-deadzone wrist motion accumulates into an orbit command', () => {
  const commands = [];
  const router = controller.createClutchedGestureRouter({ engine: 'aframe', onCommand: command => commands.push(command) });
  router.update(hand(0.5, 0.5), 10);
  for (let i = 1; i <= 14; i += 1) router.update(hand(0.5 + (i * 0.002), 0.5), 10 + (i * 16.67));
  const orbits = commands.filter(command => command.type === 'orbit');
  assert(orbits.length > 0, 'expected accumulated slow motion to emit');
  assert(orbits.some(command => Math.abs(command.yaw) > 0.008), 'expected a meaningful accumulated yaw');
});

test('stationary jitter remains inside the last-emitted anchor', () => {
  const commands = [];
  const router = controller.createClutchedGestureRouter({ engine: 'aframe', onCommand: command => commands.push(command) });
  router.update(hand(0.5, 0.5), 10);
  for (let i = 1; i <= 30; i += 1) router.update(hand(0.5 + (i % 2 ? 0.003 : -0.003), 0.5), 10 + (i * 16.67));
  assert.strictEqual(commands.filter(command => command.type === 'orbit').length, 0);
});

test('one large sample emits once and hand loss resets the anchor', () => {
  const commands = [];
  const router = controller.createClutchedGestureRouter({ engine: 'aframe', onCommand: command => commands.push(command) });
  router.update(hand(0.5, 0.5), 10);
  router.update(hand(0.6, 0.5), 27);
  assert.strictEqual(commands.filter(command => command.type === 'orbit').length, 1);
  router.update(null, 44);
  router.update(hand(0.8, 0.5), 61);
  assert.strictEqual(commands.filter(command => command.type === 'orbit').length, 1, 'first post-loss sample must establish a new anchor');
});

test('pinch dwell emits clutch start/stop and resets direct-look accumulation', () => {
  const commands = [];
  const router = controller.createClutchedGestureRouter({ engine: 'aframe', pinchDwellMs: 80, onCommand: command => commands.push(command) });
  router.update(hand(0.5, 0.5), 10);
  router.update(hand(0.51, 0.5, { pinched: true }), 30);
  router.update(hand(0.52, 0.5, { pinched: true }), 120);
  router.update(hand(0.52, 0.5), 140);
  assert(commands.some(command => command.type === 'start'));
  assert(commands.some(command => command.type === 'stop' && command.reason === 'release'));
  const before = commands.filter(command => command.type === 'orbit').length;
  router.update(hand(0.522, 0.5), 157);
  assert.strictEqual(commands.filter(command => command.type === 'orbit').length, before);
});

test('muted stream replacement preserves leases and video identity', async () => {
  const api = controller.__test;
  const firstVideo = await api.acquireSharedCamera();
  await api.acquireSharedCamera();
  const before = api.cameraState();
  before.stream.track.muted = true;
  const recoveredVideo = await api.acquireSharedCamera();
  const after = api.cameraState();
  assert.strictEqual(recoveredVideo, firstVideo);
  assert.strictEqual(after.video, firstVideo);
  assert.strictEqual(after.refs, 3);
  assert.notStrictEqual(after.stream, before.stream);
  api.releaseSharedCamera();
  assert.strictEqual(api.cameraState().refs, 2);
});

test('controller disposal never closes the document-shared landmarker', async () => {
  const api = controller.__test;
  let closes = 0;
  const landmarker = { detectForVideo() { return null; }, close() { closes += 1; } };
  api.useLandmarker(landmarker);
  const params = { scale: 'major', instrument: 'synth', extras: { voices: { hand_tracking: true } } };
  const first = controller.create(params, { allowHandControl: true });
  const second = controller.create(params, { allowHandControl: true });
  assert.strictEqual(await first.enableHandControl(), true);
  assert.strictEqual(await second.enableHandControl(), true);
  first.dispose();
  second.dispose();
  assert.strictEqual(closes, 0);
  api.disposeSharedLandmarker();
  assert.strictEqual(closes, 1);
});

test('cached hand-model preparation still announces ready', async () => {
  const states = [];
  const landmarker = { detectForVideo() { return null; }, close() {} };
  document.addEventListener('creatr-sonic-capability-state', event => states.push(event.detail));
  controller.__test.useLandmarker(landmarker);
  assert.strictEqual(await controller.preloadHandTracker(), true);
  assert(states.some(detail => detail.capability === 'hand_control_model' && detail.state === 'ready'));
});

// ---------------------------------------------------------------------------
// D-2 — the {sound × mic × camera × steer} matrix.
//
// DECISIONS.md OPEN ITEM 2 reports steering failing after
// Sound → Mic → Camera → Steer, and records that no automated matrix has ever
// covered the mic dimension. These cover it. They use faked media streams, so
// they cannot rule out a fault that only appears with real hardware — but they
// do pin every invariant the report implicates.
// ---------------------------------------------------------------------------

const MATRIX_PARAMS = {
  scale: 'major',
  instrument: 'synth',
  extras: { voices: { hand_tracking: true, ambient: true } },
};

// Drives one ordering of the four toggles and reports what happened.
async function runSequence(order) {
  const micFailures = [];
  const handFailures = [];
  document.addEventListener('creatr-mic-failed', event => micFailures.push(event.detail));
  document.addEventListener('creatr-hand-tracking-failed', event => handFailures.push(event.detail));

  const frames = [];
  controller.__test.useLandmarker(makeLandmarker(frame => ({ x: 0.4 + (frame * 0.01), y: 0.5 })));

  const instance = controller.create(MATRIX_PARAMS, { allowHandControl: true });
  instance.onHandFrame(landmarks => frames.push(landmarks));

  const results = {};
  for (const step of order) {
    if (step === 'sound') results.sound = await instance.enable();
    if (step === 'mic') results.mic = await instance.enableMic();
    if (step === 'camera') results.camera = await instance.acquireCameraFeed();
    if (step === 'steer') results.steer = await instance.enableHandControl();
  }

  const framesRan = pumpFrames(12);
  return { instance, results, frames, framesRan, micFailures, handFailures };
}

function cameraTracksLive() {
  const state = controller.__test.cameraState();
  if (!state.stream) return false;
  return state.stream.getVideoTracks().every(track => track.readyState === 'live' && !track.muted);
}

test('mic capture happens before the Tone load, inside the gesture task', async () => {
  captureLog.length = 0;
  toneEvents.length = 0;
  const instance = controller.create(MATRIX_PARAMS, { allowHandControl: true });

  assert.strictEqual(await instance.enableMic(), true, 'mic should enable with the Tone stub present');

  const micCapture = captureLog.find(entry => entry.kind === 'audio');
  const toneStart = toneEvents.find(entry => entry.type === 'start');
  assert(micCapture, 'expected a getUserMedia({audio:true}) call');
  assert(toneStart, 'expected Tone.start() to run');
  // WebKit's transient activation does not survive the Tone.js load, so the
  // mic permission must be requested first. This is the invariant the
  // comment at sonic-controller.js:1050 protects.
  assert(
    micCapture.seq < toneStart.seq,
    `mic capture (seq ${micCapture.seq}) must precede Tone.start (seq ${toneStart.seq})`
  );
  instance.dispose();
});

test('enabling the mic does not disturb the shared camera', async () => {
  requireVisibleTab();
  const { instance, results, micFailures } = await runSequence(['sound', 'camera', 'mic']);

  assert.deepStrictEqual(micFailures, [], 'mic must not report a failure');
  assert.strictEqual(results.mic, true, 'mic should enable');
  assert(cameraTracksLive(), 'camera track must stay live and unmuted across a mic toggle');
  instance.dispose();
});

test('OPEN ITEM 2 order — sound, mic, camera, steer — keeps hand frames flowing', async () => {
  requireVisibleTab();
  const { instance, results, frames, framesRan, micFailures, handFailures } =
    await runSequence(['sound', 'mic', 'camera', 'steer']);

  assert.deepStrictEqual(micFailures, [], 'mic must not report a failure');
  assert.deepStrictEqual(handFailures, [], 'hand tracking must not report a failure');
  assert.strictEqual(results.steer, true, 'steering must arm after the mic is on');
  assert(framesRan > 0, 'the frame loop must actually run');
  assert(frames.length > 0, 'hand frames must keep flowing after the mic is enabled');
  assert(frames.some(landmarks => landmarks !== null), 'at least one frame must carry a hand');
  assert(cameraTracksLive(), 'camera track must still be live after steering arms');
  instance.dispose();
});

test('inverse order — sound, camera, mic, steer — behaves identically', async () => {
  requireVisibleTab();
  const { instance, results, frames, framesRan, micFailures, handFailures } =
    await runSequence(['sound', 'camera', 'mic', 'steer']);

  assert.deepStrictEqual(micFailures, [], 'mic must not report a failure');
  assert.deepStrictEqual(handFailures, [], 'hand tracking must not report a failure');
  assert.strictEqual(results.steer, true, 'steering must arm in the inverse order too');
  assert(framesRan > 0, 'the frame loop must actually run');
  assert(frames.some(landmarks => landmarks !== null), 'hand frames must flow in the inverse order');
  assert(cameraTracksLive(), 'camera track must still be live');
  instance.dispose();
});

test('steering still produces orbit commands with the mic live', async () => {
  requireVisibleTab();
  const commands = [];
  const router = controller.createClutchedGestureRouter({
    engine: 'aframe',
    onCommand: command => commands.push(command),
  });

  const { instance, frames } = await runSequence(['sound', 'mic', 'camera', 'steer']);
  // Feed what the loop actually delivered into the router: if the mic broke
  // the frame supply, there is nothing to steer with and this fails.
  let timestamp = 10;
  frames.forEach(landmarks => {
    router.update(landmarks, timestamp);
    timestamp += 16.67;
  });

  assert(frames.length > 0, 'expected frames to steer with');
  assert(
    commands.some(command => command.type === 'orbit'),
    'a moving hand must still emit orbit commands while the mic is live'
  );
  instance.dispose();
});

test('toggling the mic off leaves steering and the camera intact', async () => {
  requireVisibleTab();
  const { instance, frames, micFailures } = await runSequence(['sound', 'camera', 'steer', 'mic']);
  const before = frames.length;

  instance.disableMic();
  const framesRan = pumpFrames(8);

  assert.deepStrictEqual(micFailures, [], 'mic must not report a failure');
  assert(framesRan > 0, 'the frame loop must survive the mic being switched off');
  assert(frames.length > before, 'hand frames must keep arriving after disableMic()');
  assert(cameraTracksLive(), 'camera must stay live after the mic is released');
  instance.dispose();
});

(async function run() {
  let passed = 0;
  let failed = 0;
  let skipped = 0;
  for (const testCase of testCases) {
    try {
      await testCase.fn();
      console.log(`  ✓ ${testCase.name}`);
      passed += 1;
    } catch (error) {
      if (error instanceof SkippedTest) {
        // Deliberately not a failure and deliberately not a pass: the run
        // produced no evidence, and saying so is the whole point.
        console.log(`  ⊘ ${testCase.name}\n      SKIPPED: ${error.message}`);
        skipped += 1;
        continue;
      }
      console.error(`  ✗ ${testCase.name}\n${error.stack || error}`);
      failed += 1;
      process.exitCode = 1;
    }
  }
  console.log(`\n${passed} passed, ${failed} failed, ${skipped} skipped`);
})();
