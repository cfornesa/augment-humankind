<?php

/**
 * Handles the shifting and reordering of items when their sort_order is edited directly.
 * 
 * @param int $itemId The ID of the item being moved
 * @param int $newPos The new 0-indexed position
 * @param string $table The table name (art_pieces, platform_collections, exhibits, collections)
 */
function reorder_shift_position(int $itemId, int $newPos, string $table): void
{
    $db = db();
    
    // Fetch all active items in their current order
    $stmt = $db->prepare("SELECT id FROM {$table} WHERE deleted_at IS NULL ORDER BY sort_order ASC, id ASC");
    $stmt->execute();
    $ids = $stmt->fetchAll(PDO::FETCH_COLUMN);

    // Find current index of the item
    $oldIdx = array_search($itemId, $ids);
    if ($oldIdx === false) {
        return; // Item not found or deleted
    }

    // Clamp newPos to valid bounds
    $newPos = max(0, min(count($ids) - 1, $newPos));

    if ($oldIdx === $newPos) {
        // Same position still renumbers: this is the self-repair path for an
        // order that has drifted (gaps or duplicates). Do not "optimise" it
        // into a no-op.
        reorder_write_sequential_order($db, $table, $ids);
        return;
    }

    // Shift elements
    unset($ids[$oldIdx]);
    $ids = array_values($ids); // Reindex array keys
    array_splice($ids, $newPos, 0, $itemId);

    // Save back the sequential orders
    reorder_write_sequential_order($db, $table, $ids);
}

/**
 * Writes $ids back as sort_order 0..n-1, all-or-nothing.
 *
 * Without the transaction a crash partway through leaves the order partly
 * rewritten — some rows renumbered against the new sequence, the rest still
 * on the old one, with no way to tell which. Every row is still written, as
 * before: narrowing the write set would change which rows get their
 * `updated_at` bumped by the ON UPDATE trigger, which is observable.
 *
 * @param array<int, mixed> $ids in their intended final order
 */
function reorder_write_sequential_order(PDO $db, string $table, array $ids): void
{
    // A caller may already have opened a transaction; PDO fatals on a nested
    // beginTransaction(), so only manage one we actually own.
    $ownsTransaction = !$db->inTransaction();
    if ($ownsTransaction) {
        $db->beginTransaction();
    }

    try {
        $stmtUpdate = $db->prepare("UPDATE {$table} SET sort_order = ? WHERE id = ?");
        foreach ($ids as $index => $id) {
            $stmtUpdate->execute([$index, $id]);
        }
        if ($ownsTransaction) {
            $db->commit();
        }
    } catch (Throwable $e) {
        if ($ownsTransaction && $db->inTransaction()) {
            $db->rollBack();
        }
        throw $e;
    }
}
