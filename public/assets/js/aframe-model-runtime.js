(function (root) {
  'use strict';

  // Bundles opened from file:// cannot fetch() a neighbouring file, so large
  // assets ship as classic scripts that register their own bytes (see
  // piece_export_media_registry_script()). Classic scripts DO load from
  // file://, which is the whole trick. Decode each entry once and hand back a
  // Blob URL, so every consumer — A-Frame's own loader included — sees an
  // ordinary URL it can already handle.
  var blobUrls = {};

  // Only worth using when the page cannot fetch its own neighbours. Served
  // over http(s) the real file is better: the browser streams and caches it,
  // and it is the file a person edits to make the piece their own. The
  // registry is the offline path, not the default one.
  function needsRegistry() {
    try {
      return root.location && root.location.protocol === 'file:';
    } catch (error) {
      return false;
    }
  }

  // A request may name the asset as it was written in the markup
  // ("media/x.glb"), or fully resolved by the browser
  // ("file:///Users/.../a%20folder/media/x.glb"). The registry is keyed on the
  // bundle-relative path, so accept either and decode percent-escapes — a
  // bundle sitting in a folder with a space in its name is ordinary, not an
  // edge case.
  function registryKeyFor(source, registry) {
    var cut = source.search(/[?#]/);
    var path = cut >= 0 ? source.slice(0, cut) : source;
    path = path.replace(/^\.\//, '');
    if (registry[path]) return path;

    var decoded = path;
    try {
      decoded = decodeURIComponent(path);
    } catch (error) {
      // Leave it as-is: a malformed escape is not worth failing the lookup for.
    }
    if (registry[decoded]) return decoded;

    for (var key in registry) {
      if (!Object.prototype.hasOwnProperty.call(registry, key)) continue;
      var suffix = '/' + key;
      if (decoded.length > suffix.length && decoded.slice(-suffix.length) === suffix) return key;
    }
    return '';
  }

  function registeredBlobUrl(source, force) {
    if (!source) return '';
    if (!force && !needsRegistry()) return '';
    var registry = root.__CREATR_MEDIA__;
    if (!registry) return '';

    var key = registryKeyFor(source, registry);
    var entry = key ? registry[key] : null;
    if (!entry || !entry.base64) return '';
    if (blobUrls[key]) return blobUrls[key];

    try {
      var binary = root.atob(entry.base64);
      var bytes = new Uint8Array(binary.length);
      for (var i = 0; i < binary.length; i += 1) bytes[i] = binary.charCodeAt(i);
      blobUrls[key] = root.URL.createObjectURL(new Blob([bytes], { type: entry.mime || 'application/octet-stream' }));
      return blobUrls[key];
    } catch (error) {
      return '';
    }
  }

  root.creatrResolveBundledMedia = registeredBlobUrl;

  // Rewriting src attributes is not enough on its own. A-Frame's <a-asset-item>
  // starts its request from connectedCallback, synchronously, while the parser
  // is still building <a-assets> — before any observer callback (a microtask)
  // could run, and before the scene exists to be watched. So intercept one
  // level lower, where every consumer meets the network: whoever asks for a
  // registered path gets the in-memory copy, whether that is A-Frame's asset
  // system, THREE's GLTFLoader, or the piece's own code.
  //
  // Only on file:, and only for paths actually in the registry — every other
  // request goes to the real implementation untouched.
  function installRegistryTransport() {
    if (root.__creatrMediaTransportPatched) return;
    if (!needsRegistry() || !root.__CREATR_MEDIA__) return;
    root.__creatrMediaTransportPatched = true;

    if (typeof root.fetch === 'function') {
      var nativeFetch = root.fetch;
      root.fetch = function (input, init) {
        var url = typeof input === 'string' ? input : (input && input.url) || '';
        var blob = url ? registeredBlobUrl(url) : '';
        if (blob) return nativeFetch.call(root, blob, init);
        return nativeFetch.apply(root, arguments);
      };
    }

    var XHR = root.XMLHttpRequest;
    if (XHR && XHR.prototype && typeof XHR.prototype.open === 'function') {
      var nativeOpen = XHR.prototype.open;
      XHR.prototype.open = function (method, url) {
        var blob = typeof url === 'string' ? registeredBlobUrl(url) : '';
        if (blob) {
          var args = Array.prototype.slice.call(arguments);
          args[1] = blob;
          return nativeOpen.apply(this, args);
        }
        return nativeOpen.apply(this, arguments);
      };
    }
  }

  installRegistryTransport();

  function install(scene, options) {
    if (!scene || scene.__creatrAFrameModelRuntimeInstalled) return;
    scene.__creatrAFrameModelRuntimeInstalled = true;
    options = options || {};
    var three = root.AFRAME && root.AFRAME.THREE ? root.AFRAME.THREE : root.THREE;
    var report = typeof options.report === 'function' ? options.report : function () {};
    var fail = typeof options.fail === 'function' ? options.fail : function (message) {
      if (typeof root.showPieceError === 'function') root.showPieceError(message);
    };

    function sourceFor(entity) {
      var ref = String(entity.getAttribute('gltf-model') || '');
      if (ref.charAt(0) !== '#') return ref || '(missing gltf-model source)';
      var asset = scene.ownerDocument && scene.ownerDocument.getElementById(ref.slice(1));
      return String(asset && asset.getAttribute('src') || ref);
    }

    function swapRegisteredSource(entity) {
      var ref = String(entity.getAttribute('gltf-model') || '');
      if (ref.charAt(0) === '#') {
        var asset = scene.ownerDocument && scene.ownerDocument.getElementById(ref.slice(1));
        if (!asset) return;
        var assetUrl = registeredBlobUrl(String(asset.getAttribute('src') || ''));
        if (assetUrl) asset.setAttribute('src', assetUrl);
        return;
      }
      var direct = registeredBlobUrl(ref);
      if (direct) entity.setAttribute('gltf-model', direct);
    }

    function emit(entity, status, data) {
      var detail = Object.assign({ status: status, entityId: entity.id || '' }, data || {});
      try { entity.dispatchEvent(new CustomEvent('creatr-model-status', { detail: detail })); } catch (_) {}
      try { root.parent && root.parent.postMessage(Object.assign({ type: 'creatr-aframe-model' }, detail), '*'); } catch (_) {}
      try { report(detail); } catch (_) {}
    }

    function fit(entity) {
      if (entity.__creatrModelFitted) return true;
      var source = sourceFor(entity);
      var mesh = entity.getObject3D && entity.getObject3D('mesh');
      if (!mesh || !three || !three.Box3 || !three.Vector3 || !three.Matrix4) return false;
      mesh.updateWorldMatrix && mesh.updateWorldMatrix(true, true);
      var box = new three.Box3().setFromObject(mesh);
      var size = box.getSize(new three.Vector3());
      var center = box.getCenter(new three.Vector3());
      var maxDim = Math.max(size.x, size.y, size.z);
      if (!isFinite(maxDim) || maxDim <= 0) {
        emit(entity, 'invalid', { source: source, message: 'The GLB loaded with empty bounds.', dimensions: [size.x, size.y, size.z] });
        return false;
      }
      center.applyMatrix4(new three.Matrix4().copy(mesh.matrixWorld).invert());
      mesh.position.sub(center);
      var fitScale = 3 / maxDim;
      if (isFinite(fitScale) && fitScale > 0) mesh.scale.multiplyScalar(fitScale);
      entity.__creatrModelFitted = true;
      emit(entity, 'loaded', {
        source: source,
        dimensions: [size.x, size.y, size.z],
        targetSize: 3,
        fitScale: fitScale,
        message: 'Loaded and fitted ' + source + '.',
      });
      return true;
    }

    function parseBinary(entity, source, done, failed, attempt) {
      attempt = attempt || 0;
      var component = entity.components && entity.components['gltf-model'];
      var loader = component && component.loader;
      if (!loader || typeof loader.parse !== 'function') {
        if (attempt < 20) {
          setTimeout(function () {
            parseBinary(entity, source, done, failed, attempt + 1);
          }, 250);
          return;
        }
        failed(new Error('A-Frame GLTFLoader.parse is unavailable.'));
        return;
      }
      var registered = registeredBlobUrl(source, true);
      root.fetch(registered || source, { credentials: 'same-origin' }).then(function (response) {
        if (!response.ok) throw new Error('HTTP ' + response.status);
        return response.arrayBuffer();
      }).then(function (bytes) {
        return new Promise(function (resolve, reject) {
          var cut = source.search(/[?#]/);
          var clean = cut >= 0 ? source.slice(0, cut) : source;
          var basePath = clean.replace(/[^/]*$/, '');
          loader.parse(bytes, basePath, resolve, reject);
        });
      }).then(function (gltf) {
        var model = gltf && (gltf.scene || (gltf.scenes && gltf.scenes[0]));
        if (!model) throw new Error('The parsed GLB did not contain a scene.');
        entity.setObject3D('mesh', model);
        if (entity.components && entity.components['gltf-model']) entity.components['gltf-model'].model = model;
        done();
      }).catch(failed);
    }

    function watch(entity) {
      if (entity.__creatrAFrameModelWatched) return;
      entity.__creatrAFrameModelWatched = true;
      // Swap a bundled path for its Blob URL up front, so A-Frame's normal
      // load path succeeds instead of failing and falling into recovery.
      swapRegisteredSource(entity);
      var source = sourceFor(entity);
      entity.addEventListener('model-loaded', function () { fit(entity); }, { once: true });
      entity.addEventListener('model-error', function (event) {
        recover(entity, source, event && event.detail && event.detail.message || 'The GLB could not be parsed or fetched.');
      }, { once: true });
      setTimeout(function () {
        if (fit(entity)) return;
        if (!/\.gltf(?:[?#]|$)/i.test(source)) recover(entity, source, 'A-Frame did not produce a model after the initial load attempt.');
      }, 500);
    }

    function recover(entity, source, initialMessage) {
      if (entity.__creatrBinaryModelRecoveryStarted) return;
      entity.__creatrBinaryModelRecoveryStarted = true;
      parseBinary(entity, source, function () {
        fit(entity);
        entity.emit('model-loaded', { format: 'gltf', model: entity.getObject3D('mesh') });
      }, function (error) {
        var message = 'A-Frame model ' + source + ' failed to load: ' + initialMessage + ' Binary fallback failed: ' + (error && error.message || error);
        emit(entity, 'error', { source: source, message: message });
        fail(message);
      });
    }

    function scan() {
      var nodes = scene.querySelectorAll ? scene.querySelectorAll('[gltf-model]') : [];
      for (var i = 0; i < nodes.length; i += 1) watch(nodes[i]);
    }

    scan();
    var attempts = 0;
    var timer = setInterval(function () {
      scan();
      attempts += 1;
      if (attempts >= 20) clearInterval(timer);
    }, 250);
  }

  root.CreatrAFrameModelRuntime = { install: install };
}(window));
