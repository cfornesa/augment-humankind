'use strict';

/**
 * Tests the admin row-reordering behaviour in assets/js/main.js.
 *
 * That file had no coverage at all, which is how five compounding defects
 * accumulated in it: drag silently disabled below 1025px, no touch path, a CSS
 * class that hid handles while rows stayed draggable, a filtered list that
 * could still be reordered into a global renumber, and a save path that
 * reported nothing when it failed.
 *
 * Run with: node tests/main-js-reorder.js
 *
 * The real file is executed in a vm against a minimal fake DOM. Only the
 * reordering block is exercised; the other blocks in main.js find no matching
 * elements and no-op.
 */

const assert = require('assert');
const fs = require('fs');
const path = require('path');
const vm = require('vm');

const source = fs.readFileSync(path.join(__dirname, '..', 'public', 'assets', 'js', 'main.js'), 'utf8');

// ---------------------------------------------------------------------------
// Minimal DOM
// ---------------------------------------------------------------------------

let elementIdSeq = 0;

function makeElement(tag, attributes = {}) {
  const element = {
    tagName: String(tag).toUpperCase(),
    __id: ++elementIdSeq,
    attributes: { ...attributes },
    dataset: {},
    children: [],
    parentNode: null,
    listeners: {},
    classNames: new Set(),
    disabled: false,
    focused: false,
    textContent: '',

    classList: {
      add(...names) { names.forEach(n => element.classNames.add(n)); },
      remove(...names) { names.forEach(n => element.classNames.delete(n)); },
      contains(name) { return element.classNames.has(name); },
      toggle(name, force) {
        const on = force === undefined ? !element.classNames.has(name) : !!force;
        if (on) element.classNames.add(name); else element.classNames.delete(name);
        return on;
      },
    },

    setAttribute(name, value) { element.attributes[name] = String(value); },
    getAttribute(name) { return Object.prototype.hasOwnProperty.call(element.attributes, name) ? element.attributes[name] : null; },
    removeAttribute(name) { delete element.attributes[name]; },
    hasAttribute(name) { return Object.prototype.hasOwnProperty.call(element.attributes, name); },

    addEventListener(type, handler) {
      (element.listeners[type] ||= []).push(handler);
    },
    dispatch(type, event = {}) {
      (element.listeners[type] || []).forEach(h => h(event));
    },
    focus() { element.focused = true; },

    appendChild(child) {
      child.parentNode = element;
      element.children.push(child);
      return child;
    },

    // Enough of insertBefore for the reorder logic: move an existing child to
    // sit immediately before `reference` (or to the end when reference is null).
    insertBefore(node, reference) {
      const from = element.children.indexOf(node);
      if (from !== -1) element.children.splice(from, 1);
      if (reference === null || reference === undefined) {
        element.children.push(node);
      } else {
        const at = element.children.indexOf(reference);
        element.children.splice(at === -1 ? element.children.length : at, 0, node);
      }
      node.parentNode = element;
      return node;
    },

    getBoundingClientRect() { return { top: 0, height: 20 }; },

    get previousElementSibling() {
      if (!element.parentNode) return null;
      const i = element.parentNode.children.indexOf(element);
      return i > 0 ? element.parentNode.children[i - 1] : null;
    },
    get nextElementSibling() {
      if (!element.parentNode) return null;
      const i = element.parentNode.children.indexOf(element);
      return i >= 0 && i < element.parentNode.children.length - 1 ? element.parentNode.children[i + 1] : null;
    },
    get nextSibling() { return element.nextElementSibling; },

    closest(selector) {
      let node = element;
      while (node) {
        if (matches(node, selector)) return node;
        node = node.parentNode;
      }
      return null;
    },

    querySelectorAll(selector) { return descendants(element).filter(n => matches(n, selector)); },
    querySelector(selector) { return element.querySelectorAll(selector)[0] || null; },
  };
  return element;
}

function descendants(root) {
  const out = [];
  (function walk(node) {
    node.children.forEach(child => { out.push(child); walk(child); });
  })(root);
  return out;
}

/** Supports only the selector forms main.js actually uses. */
function matches(node, selector) {
  if (selector === 'tr') return node.tagName === 'TR';
  if (selector === 'tr[data-id]') return node.tagName === 'TR' && node.dataset.id !== undefined;
  if (selector === '[data-reorder-move]') return node.dataset.reorderMove !== undefined;
  if (selector === '[data-reorder-move="up"]') return node.dataset.reorderMove === 'up';
  if (selector === '[data-reorder-move="down"]') return node.dataset.reorderMove === 'down';
  if (selector === 'tbody[data-reorder-url]') return node.tagName === 'TBODY' && node.dataset.reorderUrl !== undefined;
  return false;
}

// ---------------------------------------------------------------------------
// Harness
// ---------------------------------------------------------------------------

/**
 * Builds a table and runs main.js against it.
 *
 * @param {object} options
 *   ids            row ids, in order
 *   reorderEnabled value for data-reorder-enabled, or undefined to omit it
 *   visibility     value for data-reorder-visibility
 *   narrow         set data-reorder-narrow="true"
 *   innerWidth     fake viewport width (default 1400 — drag allowed)
 *   response       'ok' | 'error-status' | 'reject'
 */
function setup(options = {}) {
  const {
    ids = ['1', '2', '3'],
    reorderEnabled,
    visibility,
    narrow = false,
    innerWidth = 1400,
    response = 'ok',
  } = options;

  const tbody = makeElement('tbody');
  tbody.dataset.reorderUrl = '/admin/things/reorder';
  if (reorderEnabled !== undefined) tbody.dataset.reorderEnabled = reorderEnabled;
  if (visibility !== undefined) tbody.dataset.reorderVisibility = visibility;
  if (narrow) tbody.dataset.reorderNarrow = 'true';

  ids.forEach(id => {
    const row = makeElement('tr');
    row.dataset.id = id;
    const handle = makeElement('td');
    handle.classList.add('drag-handle');
    row.appendChild(handle);
    ['up', 'down'].forEach(direction => {
      const button = makeElement('button');
      button.dataset.reorderMove = direction;
      row.appendChild(button);
    });
    tbody.appendChild(row);
  });

  const status = makeElement('span');
  const requests = [];
  const timers = [];

  // main.js contains several unrelated blocks. They must find nothing and
  // no-op rather than throwing, so the surface below covers everything the file
  // touches on `document` — not just what the reorder block needs.
  const documentStub = {
    readyState: 'complete',
    body: makeElement('body'),
    querySelectorAll(selector) {
      if (selector === 'tbody[data-reorder-url]') return [tbody];
      return [];
    },
    querySelector() { return null; },
    getElementById(id) { return id === 'reorder-status' ? status : null; },
    createElement(tag) { return makeElement(tag); },
    addEventListener() {},
  };

  const windowStub = {
    innerWidth,
    document: documentStub,
    listeners: {},
    addEventListener(type, handler) { (windowStub.listeners[type] ||= []).push(handler); },
    setTimeout(fn) { timers.push(fn); return timers.length; },
    clearTimeout() {},
    URLSearchParams,
    FormData: class FormData {},
    navigator: { userAgent: 'node' },
    location: { href: 'http://127.0.0.1/admin', search: '' },
    confirm: () => true,
    console,
    fetch(url, init) {
      requests.push({ url, init });
      if (response === 'reject') return Promise.reject(new Error('network down'));
      if (response === 'error-status') {
        // Deliberately RESOLVABLE json. A 500 that still returns a valid body
        // is the case only the response.ok check can catch — if json() rejected
        // here instead, the .catch() would mask a missing ok check and this
        // test would pass either way.
        return Promise.resolve({ ok: false, status: 500, json: () => Promise.resolve({ error: 'boom' }) });
      }
      if (response === 'html-redirect') {
        // What an expired admin session actually looks like: not-ok AND unparseable.
        return Promise.resolve({ ok: false, status: 302, json: () => Promise.reject(new Error('not json')) });
      }
      return Promise.resolve({ ok: true, status: 200, json: () => Promise.resolve({ ok: true }) });
    },
  };
  windowStub.window = windowStub;

  vm.runInNewContext(source, windowStub, { filename: 'main.js' });

  return {
    tbody,
    status,
    requests,
    windowStub,
    runTimers: () => timers.splice(0).forEach(fn => fn()),
    order: () => tbody.children.map(r => r.dataset.id),
    rowById: id => tbody.children.find(r => r.dataset.id === id),
    button: (id, direction) => tbody.children.find(r => r.dataset.id === id)
      .children.find(c => c.dataset.reorderMove === direction),
    lastBody: () => (requests.length ? requests[requests.length - 1].init.body : null),
    resize: width => {
      windowStub.innerWidth = width;
      (windowStub.listeners.resize || []).forEach(h => h());
    },
  };
}

const tests = [];
function test(name, fn) { tests.push({ name, fn }); }

// ---------------------------------------------------------------------------

test('a down click moves the row and posts the new order', async () => {
  const t = setup();
  t.button('1', 'down').dispatch('click');
  assert.deepStrictEqual(t.order(), ['2', '1', '3'], 'row 1 should move after row 2');
  assert.strictEqual(t.requests.length, 1, 'exactly one save');
  assert.strictEqual(t.lastBody(), 'ids=2%2C1%2C3', 'posts the new id order');
});

test('an up click moves the row and posts the new order', async () => {
  const t = setup();
  t.button('3', 'up').dispatch('click');
  assert.deepStrictEqual(t.order(), ['1', '3', '2'], 'row 3 should move before row 2');
  assert.strictEqual(t.lastBody(), 'ids=1%2C3%2C2');
});

test('up on the first row and down on the last are no-ops that post nothing', async () => {
  const t = setup();
  t.button('1', 'up').dispatch('click');
  t.button('3', 'down').dispatch('click');
  assert.deepStrictEqual(t.order(), ['1', '2', '3'], 'order must be untouched');
  assert.strictEqual(t.requests.length, 0, 'nothing to save means no request');
});

test('a successful save reports it, then clears', async () => {
  const t = setup();
  t.button('1', 'down').dispatch('click');
  await new Promise(r => setImmediate(r));
  assert.strictEqual(t.status.textContent, 'Order saved.');
  t.runTimers();
  assert.strictEqual(t.status.textContent, '', 'the message is transient');
});

test('an error status with a valid JSON body still reports failure', async () => {
  // The response.ok guard is the only thing standing between this and a false
  // "Order saved." — the body parses fine, so nothing else would notice.
  const t = setup({ response: 'error-status' });
  t.button('1', 'down').dispatch('click');
  await new Promise(r => setImmediate(r));
  assert.notStrictEqual(t.status.textContent, 'Order saved.', 'a 500 must never report success');
  assert.match(t.status.textContent, /could not save/i, 'must say it failed');
});

test('an expired session (redirect to HTML) reports failure', async () => {
  const t = setup({ response: 'html-redirect' });
  t.button('1', 'down').dispatch('click');
  await new Promise(r => setImmediate(r));
  assert.match(t.status.textContent, /could not save/i, 'the original silent-failure case');
});

test('a rejected request surfaces a failure and never claims success', async () => {
  const t = setup({ response: 'reject' });
  t.button('1', 'down').dispatch('click');
  await new Promise(r => setImmediate(r));
  assert.match(t.status.textContent, /could not save/i, 'must say it failed');
});

test('the failure message is not transient — it must survive the timers', async () => {
  const t = setup({ response: 'reject' });
  t.button('1', 'down').dispatch('click');
  await new Promise(r => setImmediate(r));
  t.runTimers();
  assert.match(t.status.textContent, /could not save/i, 'a failure must not silently clear itself');
});

test('data-reorder-enabled="false" disables the buttons and blocks every save', async () => {
  const t = setup({ reorderEnabled: 'false' });

  assert.strictEqual(t.button('1', 'down').disabled, true, 'buttons must be disabled');
  assert.strictEqual(t.button('1', 'up').disabled, true);

  t.button('1', 'down').dispatch('click');
  assert.deepStrictEqual(t.order(), ['1', '2', '3'], 'a disabled control must not move rows');
  assert.strictEqual(t.requests.length, 0, 'and must not post — this is the data-corruption guard');
});

test('data-reorder-enabled="false" also makes rows undraggable', async () => {
  const t = setup({ reorderEnabled: 'false' });
  // The old bug: CSS hid the handle while every row stayed draggable, so a
  // filtered list could be dragged into a global renumber.
  t.tbody.children.forEach(row => {
    assert.strictEqual(row.getAttribute('draggable'), null, 'no row may advertise draggability');
  });
  assert.strictEqual(t.tbody.classList.contains('reorder-drag-unavailable'), true);

  const row = t.rowById('1');
  let prevented = false;
  row.dispatch('dragstart', { preventDefault: () => { prevented = true; }, dataTransfer: {} });
  assert.strictEqual(prevented, true, 'dragstart must be refused');
  row.dispatch('dragend', {});
  assert.strictEqual(t.requests.length, 0, 'a refused drag must never save');
});

test('omitting data-reorder-enabled means enabled — the compatibility guarantee', async () => {
  // Ten reorder tables predate the attribute. Absence must not disable them.
  const t = setup({ reorderEnabled: undefined });
  assert.strictEqual(t.button('1', 'down').disabled, false);
  t.button('1', 'down').dispatch('click');
  assert.strictEqual(t.requests.length, 1, 'a table without the attribute still reorders');
  assert.strictEqual(t.rowById('1').getAttribute('draggable'), 'true', 'and is still draggable on a wide viewport');
});

test('an unrecognised attribute value is treated as enabled, not disabled', async () => {
  const t = setup({ reorderEnabled: 'yes' });
  assert.strictEqual(t.button('1', 'down').disabled, false, 'only the exact string "false" disables');
  t.button('1', 'down').dispatch('click');
  assert.strictEqual(t.requests.length, 1);
});

test('a narrow viewport keeps the buttons working while drag is withdrawn', async () => {
  const t = setup({ innerWidth: 800 });

  assert.strictEqual(t.rowById('1').getAttribute('draggable'), null, 'drag is not offered when it would not work');
  assert.strictEqual(t.tbody.classList.contains('reorder-drag-unavailable'), true, 'so the handle can be hidden');

  // The whole point of the buttons: reordering still works here.
  assert.strictEqual(t.button('1', 'down').disabled, false);
  t.button('1', 'down').dispatch('click');
  assert.deepStrictEqual(t.order(), ['2', '1', '3'], 'narrow viewports must still be able to reorder');
  assert.strictEqual(t.requests.length, 1);
});

test('data-reorder-narrow="true" opts a table back into drag when narrow', async () => {
  const t = setup({ innerWidth: 800, narrow: true });
  assert.strictEqual(t.rowById('1').getAttribute('draggable'), 'true');
  assert.strictEqual(t.tbody.classList.contains('reorder-drag-unavailable'), false);
});

test('resizing across the threshold updates draggability rather than going stale', async () => {
  const t = setup({ innerWidth: 1400 });
  assert.strictEqual(t.rowById('1').getAttribute('draggable'), 'true');

  t.resize(700);
  t.tbody.children.forEach(row => assert.strictEqual(row.getAttribute('draggable'), null, 'shrinking must withdraw drag'));

  t.resize(1400);
  t.tbody.children.forEach(row => assert.strictEqual(row.getAttribute('draggable'), 'true', 'growing must restore it'));
});

test('data-reorder-visibility is still sent when present', async () => {
  const t = setup({ visibility: 'hidden' });
  t.button('1', 'down').dispatch('click');
  assert.match(t.lastBody(), /visibility=hidden/, 'the navigation screens depend on this parameter');
});

test('a completed drag saves the resulting order', async () => {
  const t = setup();
  const first = t.rowById('1');
  const second = t.rowById('2');

  first.dispatch('dragstart', { preventDefault: () => {}, dataTransfer: {} });
  second.dispatch('dragover', { preventDefault: () => {}, clientY: 100 });
  first.dispatch('dragend', {});

  assert.deepStrictEqual(t.order(), ['2', '1', '3'], 'the drop position should stick');
  assert.strictEqual(t.requests.length, 1);
});

// ---------------------------------------------------------------------------

(async function run() {
  let passed = 0;
  let failed = 0;
  for (const t of tests) {
    try {
      await t.fn();
      console.log(`  ✓ ${t.name}`);
      passed += 1;
    } catch (error) {
      console.error(`  ✗ ${t.name}\n      ${error.message}`);
      failed += 1;
      process.exitCode = 1;
    }
  }
  console.log(`\n${passed} passed, ${failed} failed`);
})();
