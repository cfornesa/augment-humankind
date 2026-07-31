<?php
/**
 * One table cell holding the up/down reorder buttons.
 *
 * These are the PRIMARY reorder control, not a fallback: HTML5 drag-and-drop
 * never fires on touch, and these tables collapse to a card layout on narrow
 * screens where drag is disabled outright. Every reorderable list should offer
 * them, which is why this is a partial — the markup was previously duplicated
 * per screen, and exactly one screen ended up with buttons while eight did not.
 *
 * Behaviour lives in assets/js/main.js, which binds [data-reorder-move] within
 * any tbody[data-reorder-url] and disables these buttons when that tbody says
 * data-reorder-enabled="false".
 *
 * Contract:
 *   $reorderMoveLabel  string  Human name of THIS row, for the aria-label.
 *                              A bare arrow glyph is not an accessible name.
 *
 * Usage:
 *   <?php $reorderMoveLabel = $item['title'] ?? 'item';
 *         require __DIR__ . '/../_reorder-move-cell.php'; ?>
 */

$reorderMoveLabel = trim((string) ($reorderMoveLabel ?? ''));
if ($reorderMoveLabel === '') {
    $reorderMoveLabel = 'this item';
}
?>
<td class="reorder-move-actions" data-label="Move">
    <button type="button" class="admin-btn admin-btn-sm admin-btn-ghost"
            data-reorder-move="up"
            aria-label="Move <?= e($reorderMoveLabel) ?> up" title="Move up">&#8593;</button>
    <button type="button" class="admin-btn admin-btn-sm admin-btn-ghost"
            data-reorder-move="down"
            aria-label="Move <?= e($reorderMoveLabel) ?> down" title="Move down">&#8595;</button>
</td>
