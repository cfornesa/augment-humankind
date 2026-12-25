<?php

declare(strict_types=1);

/**
 * Reference-image attach control for the two AI prompt fields (S3-03).
 *
 * The caller sets $referenceImageId to an id unique on the page. The image is
 * held in the browser: the file input deliberately has no name attribute, so a
 * form submission never carries it. The page's AI request script reads it with
 * root.heldReferenceImage() and sends it (S3-04). It never touches the media
 * library.
 */
?>
<div class="field" id="<?= e($referenceImageId) ?>">
    <label for="<?= e($referenceImageId) ?>-input">Reference image <span>(optional)</span></label>
    <input type="file" id="<?= e($referenceImageId) ?>-input" accept="image/png,image/jpeg,image/webp,image/gif" multiple aria-describedby="<?= e($referenceImageId) ?>-hint">
    <small id="<?= e($referenceImageId) ?>-hint">One image, 2 MB at most. PNG, JPEG, WebP or GIF. It is sent to your AI provider with your request and is not added to the media library.</small>
    <div role="alert">
        <p class="form-status" data-ref-message style="margin:0;border-color:var(--orange);color:var(--ink);" hidden></p>
    </div>
    <div data-ref-preview hidden>
        <img data-ref-thumb alt="" style="display:block;max-width:100%;max-height:200px;border:3px solid var(--line);">
        <p data-ref-name role="status" style="margin:0.4rem 0;overflow-wrap:anywhere;"></p>
        <button type="button" class="admin-btn admin-btn-ghost" data-ref-remove>Remove image</button>
    </div>
</div>
<script>
(function () {
    var root = document.getElementById(<?= json_encode($referenceImageId, JSON_HEX_TAG) ?>);
    var input = root.querySelector('input[type="file"]');
    var message = root.querySelector('[data-ref-message]');
    var preview = root.querySelector('[data-ref-preview]');
    var thumb = root.querySelector('[data-ref-thumb]');
    var nameEl = root.querySelector('[data-ref-name]');
    var TYPES = ['image/png', 'image/jpeg', 'image/webp', 'image/gif'];
    var MAX_BYTES = 2 * 1024 * 1024;
    var held = null; // { file, url } — at most one, including while decoding

    function say(text) {
        message.textContent = text;
        message.hidden = text === '';
    }

    function release() {
        if (held) URL.revokeObjectURL(held.url);
        held = null;
        preview.hidden = true;
        thumb.removeAttribute('src');
        nameEl.textContent = '';
    }

    root.heldReferenceImage = function () { return held ? held.file : null; };
    root.showReferenceMessage = say;

    input.addEventListener('change', function () {
        var files = Array.prototype.slice.call(input.files || []);
        // Cleared so choosing the same file again still fires "change".
        input.value = '';
        if (!files.length) return;
        say('');

        if (held || files.length > 1) {
            say('Only one image can be attached.' + (held ? ' Remove the attached image first.' : ' Choose a single file.'));
            return;
        }
        var file = files[0];
        if (file.size > MAX_BYTES) {
            say('That file is larger than 2 MB. Choose an image of 2 MB or less.');
            return;
        }
        var notImage = 'That file is not a PNG, JPEG, WebP or GIF image.';
        if (TYPES.indexOf(file.type) === -1) {
            say(notImage);
            return;
        }

        // The type above comes from the file name, so prove the content decodes.
        var candidate = held = { file: file, url: URL.createObjectURL(file) };
        var probe = new Image();
        probe.onload = function () {
            if (held !== candidate) return;
            thumb.src = candidate.url;
            thumb.alt = 'Attached reference image: ' + file.name;
            nameEl.textContent = 'Attached: ' + file.name;
            preview.hidden = false;
        };
        probe.onerror = function () {
            if (held !== candidate) return;
            release();
            say(notImage);
        };
        probe.src = candidate.url;
    });

    root.querySelector('[data-ref-remove]').addEventListener('click', function () {
        release();
        say('');
        input.focus();
    });
})();
</script>
