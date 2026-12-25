<?php

declare(strict_types=1);

require_once __DIR__ . '/../helpers/schema.php';
require_once __DIR__ . '/../helpers/art-piece-generation.php';

class PlatformArtPieceVersion
{
    private const SELECT_JOINS = "LEFT JOIN user_ai_vendor_settings uavs ON uavs.id = v.ai_profile_id
             LEFT JOIN ai_personas ap ON ap.id = v.ai_persona_id";

    // Excludes is_draft_attempt rows by default — these are AI Refine
    // scratch attempts (see the 2026-06-21 migration), not real version
    // history, and must never appear to a non-admin audience (public piece
    // pages, the API, the immersive viewer). The admin Versions list is the
    // one place that intentionally wants to see them — use
    // allForPieceIncludingDrafts() there instead.
    public static function allForPiece(int $pieceId): array
    {
        if (!self::tableExists()) {
            return [];
        }

        $stmt = db()->prepare(
            "SELECT " . self::selectColumns() . "
             FROM art_piece_versions v
             " . self::SELECT_JOINS . "
             WHERE v.art_piece_id = ? AND v.is_draft_attempt = 0
             ORDER BY v.version_number DESC, v.created_at DESC"
        );
        $stmt->execute([$pieceId]);
        return $stmt->fetchAll();
    }

    // $viewerUserId only adds a has_reference_image flag to the viewer's own
    // rows. No query here selects the image bytes; see referenceImage().
    public static function allForPieceIncludingDrafts(int $pieceId, ?string $viewerUserId = null): array
    {
        if (!self::tableExists()) {
            return [];
        }

        $flag = '';
        $params = [$pieceId];
        if ($viewerUserId !== null && self::hasReferenceImageColumns()) {
            $flag = ', (v.reference_image_user_id = ?) AS has_reference_image';
            array_unshift($params, $viewerUserId);
        }

        $stmt = db()->prepare(
            "SELECT " . self::selectColumns() . $flag . "
             FROM art_piece_versions v
             " . self::SELECT_JOINS . "
             WHERE v.art_piece_id = ?
             ORDER BY v.version_number DESC, v.created_at DESC"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function find(int $id): array|false
    {
        if (!self::tableExists()) {
            return false;
        }

        $stmt = db()->prepare(
            "SELECT " . self::selectColumns() . "
             FROM art_piece_versions v
             " . self::SELECT_JOINS . "
             WHERE v.id = ?
             LIMIT 1"
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: false;
    }

    public static function create(array $data): int
    {
        $columns = self::storageColumns();
        $placeholders = implode(', ', array_fill(0, count($columns), '?'));
        $stmt = db()->prepare(
            'INSERT INTO art_piece_versions
                (' . implode(', ', $columns) . ')
             VALUES (' . $placeholders . ')'
        );
        $stmt->execute(self::storageValues($data));
        return (int) db()->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $assignments = [
            'prompt = ?',
            'structured_spec = ?',
            'html_code = ?',
            'css_code = ?',
            'generated_code = ?',
            'engine = ?',
            'generation_vendor = ?',
            'generation_model = ?',
        ];
        $values = [
            $data['prompt'] ?? null,
            $data['structured_spec'] ?? null,
            $data['html_code'] ?? null,
            $data['css_code'] ?? null,
            $data['generated_code'] ?? null,
            $data['engine'] ?? 'p5',
            $data['generation_vendor'] ?? null,
            $data['generation_model'] ?? null,
        ];

        if (self::hasGenerationModeColumn()) {
            $assignments[] = 'generation_mode = ?';
            $values[] = $data['generation_mode'] ?? null;
        }

        $assignments = array_merge($assignments, [
            'validation_status = ?',
            'generation_attempt_count = ?',
            'notes = ?',
            'ai_profile_id = ?',
            'ai_persona_id = ?',
        ]);
        $tailValues = [
            $data['validation_status'] ?? 'validated',
            $data['generation_attempt_count'] ?? 1,
            $data['notes'] ?? null,
            isset($data['ai_profile_id']) ? ($data['ai_profile_id'] ?: null) : null,
            isset($data['ai_persona_id']) ? ($data['ai_persona_id'] ?: null) : null,
        ];

        // Only update sonic_params when the caller supplied it, so hand-edits
        // that don't touch sound never clobber a stored value.
        if (self::hasSonicParamsColumn() && array_key_exists('sonic_params', $data)) {
            $assignments[] = 'sonic_params = ?';
            $tailValues[] = $data['sonic_params'];
        }

        // Same contract as sonic_params: only touch camera_overlay when supplied.
        if (self::hasCameraOverlayColumn() && array_key_exists('camera_overlay', $data)) {
            $assignments[] = 'camera_overlay = ?';
            $tailValues[] = $data['camera_overlay'] === null ? null : (int)(bool) $data['camera_overlay'];
        }

        if (self::hasCameraPlacementColumn() && array_key_exists('camera_placement', $data)) {
            $assignments[] = 'camera_placement = ?';
            $tailValues[] = in_array($data['camera_placement'], ['background', 'overlay'], true)
                ? $data['camera_placement']
                : null;
        }
        foreach (['immersive_camera_overlay', 'regular_hand_motion'] as $booleanColumn) {
            if (self::hasColumn($booleanColumn) && array_key_exists($booleanColumn, $data)) {
                $assignments[] = $booleanColumn . ' = ?';
                $tailValues[] = $data[$booleanColumn] === null ? null : (int)(bool) $data[$booleanColumn];
            }
        }
        if (self::hasColumn('immersive_camera_placement') && array_key_exists('immersive_camera_placement', $data)) {
            $assignments[] = 'immersive_camera_placement = ?';
            $tailValues[] = in_array($data['immersive_camera_placement'], ['background', 'overlay'], true)
                ? $data['immersive_camera_placement'] : null;
        }

        $tailValues[] = $id;
        $values = array_merge($values, $tailValues);

        $stmt = db()->prepare(
            'UPDATE art_piece_versions SET
                ' . implode(",\n                ", $assignments) . '
             WHERE id = ?'
        );
        $stmt->execute($values);
    }

    // The run's reference image is kept on its version row (S3-05), so
    // deleting the row deletes the image. A failure here is logged and does not
    // fail the run or the save that wrote the row.
    public static function storeReferenceImage(int $id, string $bytes, string $mime, string $userId): void
    {
        if (!self::hasReferenceImageColumns()) {
            return;
        }
        try {
            $stmt = db()->prepare(
                'UPDATE art_piece_versions
                    SET reference_image_data = ?, reference_image_mime = ?, reference_image_user_id = ?
                  WHERE id = ?'
            );
            $stmt->bindValue(1, $bytes, PDO::PARAM_LOB);
            $stmt->bindValue(2, $mime);
            $stmt->bindValue(3, $userId);
            $stmt->bindValue(4, $id, PDO::PARAM_INT);
            $stmt->execute();
        } catch (Throwable $e) {
            error_log('[reference-image] not stored on version ' . $id . ': ' . $e->getMessage());
        }
    }

    // The only read of the image bytes: one row, and only for its recorded runner.
    public static function referenceImage(int $pieceId, int $versionId, string $userId): array|false
    {
        if (!self::hasReferenceImageColumns()) {
            return false;
        }
        $stmt = db()->prepare(
            'SELECT reference_image_data AS data, reference_image_mime AS mime
               FROM art_piece_versions
              WHERE id = ? AND art_piece_id = ? AND reference_image_user_id = ?
                AND reference_image_data IS NOT NULL
              LIMIT 1'
        );
        $stmt->execute([$versionId, $pieceId, $userId]);
        return $stmt->fetch() ?: false;
    }

    public static function delete(int $id): void
    {
        $stmt = db()->prepare('DELETE FROM art_piece_versions WHERE id = ?');
        $stmt->execute([$id]);
    }

    // Flips a draft-attempt row into a real, current-eligible version when
    // the user accepts a successful AI Refine attempt — deliberately
    // narrow (just is_draft_attempt + prompt) rather than reusing the
    // generic update(), so the admin's hand-edit form's behavior can never
    // be affected by this internal bookkeeping field.
    public static function promoteDraftToCurrent(int $id, ?string $prompt): void
    {
        $stmt = db()->prepare(
            'UPDATE art_piece_versions SET is_draft_attempt = 0, prompt = ? WHERE id = ?'
        );
        $stmt->execute([$prompt, $id]);
    }

    // Deletes every draft-attempt row sharing $sequenceToken except
    // $exceptId (the attempt being promoted to current) — the "delete
    // failed siblings once one succeeds" cleanup. Only ever targets rows
    // still flagged is_draft_attempt = 1, so an already-promoted version
    // can never be accidentally swept up.
    public static function deleteBySequenceToken(int $pieceId, string $sequenceToken, int $exceptId): void
    {
        $stmt = db()->prepare(
            'DELETE FROM art_piece_versions
             WHERE art_piece_id = ? AND attempt_sequence_token = ? AND is_draft_attempt = 1 AND id != ?'
        );
        $stmt->execute([$pieceId, $sequenceToken, $exceptId]);
    }

    public static function nextVersionNumber(int $pieceId): int
    {
        $stmt = db()->prepare(
            'SELECT MAX(version_number) FROM art_piece_versions WHERE art_piece_id = ?'
        );
        $stmt->execute([$pieceId]);
        $max = (int) $stmt->fetchColumn();
        return $max + 1;
    }

    private static function tableExists(): bool
    {
        static $exists = null;
        if ($exists !== null) {
            return $exists;
        }
        try {
            $stmt = db()->prepare(
                'SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1'
            );
            $stmt->execute(['art_piece_versions']);
            return $exists = (bool) $stmt->fetchColumn();
        } catch (Throwable) {
            return $exists = false;
        }
    }

    /**
     * Probe the optional art_piece_versions columns in one query.
     *
     * Every has*Column() check keeps asking about its own column and keeps
     * answering the same; this only populates the shared cache first, so the
     * checks stop issuing an INFORMATION_SCHEMA query each.
     */
    private static function warmColumnSupport(): void
    {
        static $warmed = false;
        if ($warmed) {
            return;
        }
        $warmed = true;

        ah_existing_columns('art_piece_versions', [
            'generation_mode',
            'sonic_params',
            'camera_overlay',
            'camera_placement',
        ]);
    }

    private static function selectColumns(): string
    {
        self::warmColumnSupport();

        return art_piece_version_select_columns(self::hasGenerationModeColumn(), true, true, self::hasSonicParamsColumn(), self::hasCameraOverlayColumn());
    }

    private static function storageColumns(): array
    {
        self::warmColumnSupport();

        return art_piece_version_storage_columns(self::hasGenerationModeColumn(), self::hasSonicParamsColumn(), self::hasCameraOverlayColumn());
    }

    private static function storageValues(array $data): array
    {
        $values = [
            $data['art_piece_id'],
            $data['version_number'] ?? 1,
            $data['prompt'] ?? null,
            $data['structured_spec'] ?? null,
            $data['html_code'] ?? null,
            $data['css_code'] ?? null,
            $data['generated_code'] ?? null,
            $data['engine'] ?? 'p5',
            $data['generation_vendor'] ?? null,
            $data['generation_model'] ?? null,
        ];

        if (self::hasGenerationModeColumn()) {
            $values[] = $data['generation_mode'] ?? null;
        }

        $values = array_merge($values, [
            $data['validation_status'] ?? 'validated',
            $data['generation_attempt_count'] ?? 1,
            $data['notes'] ?? null,
            isset($data['ai_profile_id']) ? ($data['ai_profile_id'] ?: null) : null,
            isset($data['ai_persona_id']) ? ($data['ai_persona_id'] ?: null) : null,
            isset($data['is_draft_attempt']) ? (int)(bool) $data['is_draft_attempt'] : 0,
            $data['attempt_sequence_token'] ?? null,
        ]);

        // Appended last to match storageColumns() ordering when the column exists.
        if (self::hasSonicParamsColumn()) {
            $values[] = $data['sonic_params'] ?? null;
        }

        if (self::hasCameraOverlayColumn()) {
            $values[] = array_key_exists('camera_overlay', $data) && $data['camera_overlay'] !== null
                ? (int)(bool) $data['camera_overlay']
                : null;
            // Ordering matches art_piece_version_storage_columns(), which
            // appends camera_placement right after camera_overlay when the
            // column exists.
            if (self::hasCameraPlacementColumn()) {
                $values[] = in_array($data['camera_placement'] ?? null, ['background', 'overlay'], true)
                    ? $data['camera_placement']
                    : null;
            }
            foreach (['immersive_camera_overlay', 'immersive_camera_placement', 'regular_hand_motion'] as $surfaceColumn) {
                if (!self::hasColumn($surfaceColumn)) continue;
                if ($surfaceColumn === 'immersive_camera_placement') {
                    $values[] = in_array($data[$surfaceColumn] ?? null, ['background', 'overlay'], true) ? $data[$surfaceColumn] : null;
                } else {
                    $values[] = array_key_exists($surfaceColumn, $data) && $data[$surfaceColumn] !== null
                        ? (int)(bool) $data[$surfaceColumn] : null;
                }
            }
        }

        return $values;
    }

    private static function hasReferenceImageColumns(): bool
    {
        return count(ah_existing_columns('art_piece_versions', [
            'reference_image_data',
            'reference_image_mime',
            'reference_image_user_id',
        ])) === 3;
    }

    private static function hasGenerationModeColumn(): bool
    {
        return ah_column_exists('art_piece_versions', 'generation_mode');
    }

    private static function hasSonicParamsColumn(): bool
    {
        return ah_column_exists('art_piece_versions', 'sonic_params');
    }

    private static function hasCameraOverlayColumn(): bool
    {
        return ah_column_exists('art_piece_versions', 'camera_overlay');
    }

    private static function hasCameraPlacementColumn(): bool
    {
        return ah_column_exists('art_piece_versions', 'camera_placement');
    }

    private static function hasColumn(string $column): bool
    {
        return ah_column_exists('art_piece_versions', $column);
    }
}
