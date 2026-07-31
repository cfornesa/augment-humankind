<?php

declare(strict_types=1);

require_once __DIR__ . '/../helpers/schema.php';
require_once __DIR__ . '/../helpers/art-piece-generation.php';

class PlatformArtPiece
{
    public static function all(): array
    {
        if (!self::tableExists()) {
            return [];
        }

        $rows = db()->query(
            "SELECT ap.*, u.name AS owner_name
             FROM art_pieces ap
             LEFT JOIN users u ON u.id = ap.owner_user_id
             WHERE ap.deleted_at IS NULL
               AND ap.status = 'active'
             ORDER BY ap.sort_order ASC, ap.id ASC"
        )->fetchAll();

        return self::attachCategories(self::attachCurrentVersion($rows));
    }

    public static function paginate(int $offset, int $limit): array
    {
        if (!self::tableExists()) {
            return [];
        }

        $stmt = db()->prepare(
            "SELECT ap.*, u.name AS owner_name
             FROM art_pieces ap
             LEFT JOIN users u ON u.id = ap.owner_user_id
             WHERE ap.deleted_at IS NULL
               AND ap.status = 'active'
             ORDER BY ap.sort_order ASC, ap.id ASC
             LIMIT ?, ?"
        );
        $stmt->bindValue(1, max(0, $offset), PDO::PARAM_INT);
        $stmt->bindValue(2, max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();
        return self::attachCategories(self::attachCurrentVersion($stmt->fetchAll()));
    }

    public static function countActive(): int
    {
        if (!self::tableExists()) {
            return 0;
        }

        return (int) db()->query(
            "SELECT COUNT(*) FROM art_pieces WHERE deleted_at IS NULL AND status = 'active'"
        )->fetchColumn();
    }

    public static function countExisting(): int
    {
        if (!self::tableExists()) {
            return 0;
        }

        return (int) db()->query(
            'SELECT COUNT(*) FROM art_pieces WHERE deleted_at IS NULL'
        )->fetchColumn();
    }

    public static function findBySlug(string $id): array|false
    {
        if (!self::tableExists()) {
            return false;
        }

        // art_pieces has no slug column — use numeric id
        $stmt = db()->prepare(
            "SELECT ap.*, u.name AS owner_name
             FROM art_pieces ap
             LEFT JOIN users u ON u.id = ap.owner_user_id
             WHERE ap.id = ? AND ap.deleted_at IS NULL AND ap.status = 'active'
             LIMIT 1"
        );
        $stmt->execute([(int) $id]);
        $row = $stmt->fetch();
        if (!$row) {
            return false;
        }

        $rows = self::attachCategories(self::attachCurrentVersion([$row]));
        return $rows[0] ?? false;
    }

    public static function latestActive(int $limit = 3): array
    {
        if (!self::tableExists()) {
            return [];
        }

        $stmt = db()->prepare(
            "SELECT ap.*, u.name AS owner_name
             FROM art_pieces ap
             LEFT JOIN users u ON u.id = ap.owner_user_id
             WHERE ap.deleted_at IS NULL
               AND ap.status = 'active'
             ORDER BY ap.created_at DESC, ap.id DESC
             LIMIT ?"
        );
        $stmt->bindValue(1, max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();
        return self::attachCategories(self::attachCurrentVersion($stmt->fetchAll()));
    }

    public static function paginateLatest(int $offset, int $limit): array
    {
        if (!self::tableExists()) {
            return [];
        }

        $stmt = db()->prepare(
            "SELECT ap.*, u.name AS owner_name
             FROM art_pieces ap
             LEFT JOIN users u ON u.id = ap.owner_user_id
             WHERE ap.deleted_at IS NULL
               AND ap.status = 'active'
             ORDER BY ap.created_at DESC, ap.id DESC
             LIMIT ?, ?"
        );
        $stmt->bindValue(1, max(0, $offset), PDO::PARAM_INT);
        $stmt->bindValue(2, max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();
        return self::attachCategories(self::attachCurrentVersion($stmt->fetchAll()));
    }

    public static function searchFiltered(
        ?string $q,
        ?string $engine,
        string $sort = 'newest',
        string $dir = 'desc',
        int $offset = 0,
        int $limit = 500
    ): array {
        if (!self::tableExists()) {
            return [];
        }

        $parsedSearch = self::relevanceSearch($sort, $q);
        $booleanExpr = ($parsedSearch !== null && $parsedSearch['boolean'] !== '') ? $parsedSearch['boolean'] : null;
        [$whereClause, $params] = self::buildSearchWhere($q, $engine, adminMode: false, parsedSearch: $parsedSearch);
        $orderBy = $booleanExpr !== null ? 'relevance DESC, ap.id DESC' : self::buildSortClause($sort, $dir);
        $relevanceSelect = '';
        if ($booleanExpr !== null) {
            $relevanceSelect = ', MATCH(ap.title, ap.description, ap.prompt) AGAINST(? IN BOOLEAN MODE) AS relevance';
            array_unshift($params, $booleanExpr);
        }

        $sql = "SELECT ap.*, u.name AS owner_name{$relevanceSelect}
                FROM art_pieces ap
                LEFT JOIN users u ON u.id = ap.owner_user_id
                {$whereClause}
                ORDER BY {$orderBy}
                LIMIT ? OFFSET ?";

        $params[] = $limit;
        $params[] = $offset;

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return self::attachCategories(self::attachCurrentVersion($stmt->fetchAll()));
    }

    public static function searchFilteredByGenerationMode(
        ?string $q,
        ?string $generationMode,
        string $sort = 'newest',
        string $dir = 'desc',
        int $offset = 0,
        int $limit = 500
    ): array {
        if ($generationMode !== 'c2_interactive') {
            return self::searchFiltered($q, $generationMode, $sort, $dir, $offset, $limit);
        }

        $matches = [];
        $rawOffset = 0;
        $targetCount = $offset + $limit;
        $chunkSize = max($limit * 3, 50);

        while (count($matches) < $targetCount) {
            $batch = self::searchFiltered($q, 'c2', $sort, $dir, $rawOffset, $chunkSize);
            if ($batch === []) {
                break;
            }

            foreach ($batch as $piece) {
                if (art_piece_version_generation_mode((array) ($piece['current_version'] ?? []), $piece) === 'c2_interactive') {
                    $matches[] = $piece;
                }
            }

            $fetchedCount = count($batch);
            $rawOffset += $fetchedCount;
            if ($fetchedCount < $chunkSize) {
                break;
            }
        }

        return array_slice($matches, $offset, $limit);
    }

    public static function allForAdmin(?string $q = null, ?string $engine = null, string $sort = 'sort_order', string $dir = 'asc'): array
    {
        if (!self::tableExists()) {
            return [];
        }

        $parsedSearch = self::relevanceSearch($sort, $q);
        $booleanExpr = ($parsedSearch !== null && $parsedSearch['boolean'] !== '') ? $parsedSearch['boolean'] : null;
        [$whereClause, $params] = self::buildSearchWhere($q, $engine, adminMode: true, parsedSearch: $parsedSearch);
        $orderBy = $booleanExpr !== null ? 'relevance DESC, ap.id DESC' : self::buildSortClause($sort, $dir);
        $relevanceSelect = '';
        if ($booleanExpr !== null) {
            $relevanceSelect = ', MATCH(ap.title, ap.description, ap.prompt) AGAINST(? IN BOOLEAN MODE) AS relevance';
            array_unshift($params, $booleanExpr);
        }

        $sql = "SELECT ap.*, u.name AS owner_name{$relevanceSelect}
                FROM art_pieces ap
                LEFT JOIN users u ON u.id = ap.owner_user_id
                {$whereClause}
                ORDER BY {$orderBy}";

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return self::attachCategories(self::attachCurrentVersion($stmt->fetchAll()));
    }

    /** Parsed search query when relevance ranking applies, else null. */
    private static function relevanceSearch(string $sort, ?string $q): ?array
    {
        if ($sort !== 'relevance' || $q === null || $q === '') {
            return null;
        }
        require_once __DIR__ . '/../helpers/search.php';
        return search_parse_query($q);
    }

    private static function buildSearchWhere(?string $q, ?string $engine, bool $adminMode, ?array $parsedSearch = null): array
    {
        $where = ['ap.deleted_at IS NULL'];
        $params = [];
        $booleanExpr = ($parsedSearch !== null && $parsedSearch['boolean'] !== '') ? $parsedSearch['boolean'] : null;

        if (!$adminMode) {
            $where[] = "ap.status = 'active'";
        }

        if ($engine !== null && $engine !== '' && in_array($engine, art_piece_supported_engines(), true)) {
            $where[] = 'ap.engine = ?';
            $params[] = $engine;
        }

        if ($q !== null && $q !== '' && ctype_digit($q)) {
            // Admins searching by piece ID shouldn't have to scroll to find
            // it — a purely-numeric query jumps straight to that row.
            $where[] = 'ap.id = ?';
            $params[] = (int) $q;
            return ['WHERE ' . implode(' AND ', $where), $params];
        }

        if ($q !== null && $q !== '') {
            $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
            if ($booleanExpr !== null) {
                $orParts = [
                    'MATCH(ap.title, ap.description, ap.prompt) AGAINST(? IN BOOLEAN MODE)',
                    'ap.title LIKE ?',
                    'ap.description LIKE ?',
                    'ap.prompt LIKE ?',
                ];
                $params[] = $booleanExpr;
                $params[] = $like;
                $params[] = $like;
                $params[] = $like;

                $shortRecall = search_like_recall_clause(
                    ['ap.title', 'ap.description', 'ap.prompt'],
                    $parsedSearch['like_terms'] ?? [],
                    $params
                );
                if ($shortRecall !== '') {
                    $orParts[] = $shortRecall;
                }
                $where[] = '(' . implode(' OR ', $orParts) . ')';
            } else {
                $where[] = '(ap.title LIKE ? OR ap.description LIKE ? OR ap.prompt LIKE ?)';
                $params[] = $like;
                $params[] = $like;
                $params[] = $like;
            }
        }

        return ['WHERE ' . implode(' AND ', $where), $params];
    }

    private static function buildSortClause(string $sort, string $dir): string
    {
        $dir = strtoupper($dir) === 'ASC' ? 'ASC' : 'DESC';
        $col = match ($sort) {
            'newest'     => 'ap.created_at',
            'title'      => 'ap.title',
            'engine'     => 'ap.engine',
            'status'     => 'ap.status',
            'created'    => 'ap.created_at',
            'updated'    => 'ap.updated_at',
            'sort_order' => 'ap.sort_order',
            'id'         => 'ap.id',
            default      => 'ap.created_at',
        };
        $idDir = in_array($sort, ['sort_order', 'id'], true) ? 'ASC' : $dir;
        return "{$col} {$dir}, ap.id {$idDir}";
    }

    public static function find(int $id): array|false
    {
        if (!self::tableExists()) {
            return false;
        }

        $stmt = db()->prepare(
            "SELECT ap.*, u.name AS owner_name
             FROM art_pieces ap
             LEFT JOIN users u ON u.id = ap.owner_user_id
             WHERE ap.id = ? AND ap.deleted_at IS NULL
             LIMIT 1"
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            return false;
        }

        $rows = self::attachCategories(self::attachCurrentVersion([$row]));
        return $rows[0] ?? false;
    }

    public static function create(array $data): int
    {
        $sortOrder = $data['sort_order'] ?? null;
        if ($sortOrder === null) {
            // Shift everyone else down a slot so the new piece can take
            // position 0 — keeps sort_order always in [0, N-1], never negative.
            // updated_at = updated_at (a no-op self-assignment) suppresses
            // updated_at's ON UPDATE CURRENT_TIMESTAMP for this statement —
            // without it, every other active piece's updated_at silently
            // jumps to "now" on every single new piece created, which
            // corrupted GREATEST(created_at, updated_at)-based "newest"
            // ordering elsewhere (confirmed live: the actual newest piece
            // dropped out of latestActive()'s top 8 entirely).
            db()->exec('UPDATE art_pieces SET sort_order = sort_order + 1, updated_at = updated_at WHERE deleted_at IS NULL');
            $sortOrder = 0;
        }

        $stmt = db()->prepare(
            'INSERT INTO art_pieces
                (owner_user_id, title, prompt, engine, status,
                 thumbnail_url, description, sort_order, comments_enabled, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())'
        );
        $stmt->execute([
            $data['owner_user_id'] ?? null,
            $data['title'],
            $data['prompt'] ?? null,
            $data['engine'] ?? 'p5',
            $data['status'] ?? 'active',
            $data['thumbnail_url'] ?? null,
            $data['description'] ?? null,
            $sortOrder,
            isset($data['comments_enabled']) ? (int)(bool) $data['comments_enabled'] : 0,
        ]);
        return (int) db()->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $stmt = db()->prepare(
            'UPDATE art_pieces SET
                title = ?, prompt = ?, engine = ?, status = ?,
                thumbnail_url = ?, description = ?, sort_order = ?, comments_enabled = ?, updated_at = NOW()
             WHERE id = ?'
        );
        $stmt->execute([
            $data['title'],
            $data['prompt'] ?? null,
            $data['engine'] ?? 'p5',
            $data['status'] ?? 'active',
            $data['thumbnail_url'] ?? null,
            $data['description'] ?? null,
            $data['sort_order'] ?? 0,
            isset($data['comments_enabled']) ? (int)(bool) $data['comments_enabled'] : 0,
            $id,
        ]);
    }

    public static function reorder(array $ids): void
    {
        $stmt = db()->prepare('UPDATE art_pieces SET sort_order = ? WHERE id = ? AND deleted_at IS NULL');
        foreach (array_values($ids) as $index => $id) {
            $stmt->execute([$index, $id]);
        }
    }

    public static function softDelete(int $id): void
    {
        $stmt = db()->prepare('UPDATE art_pieces SET deleted_at = NOW() WHERE id = ?');
        $stmt->execute([$id]);
    }

    public static function restore(int $id): void
    {
        $stmt = db()->prepare('UPDATE art_pieces SET deleted_at = NULL WHERE id = ?');
        $stmt->execute([$id]);
    }

    public static function hardDelete(int $id): void
    {
        $stmt = db()->prepare('DELETE FROM art_pieces WHERE id = ?');
        $stmt->execute([$id]);
    }

    public static function trashed(): array
    {
        if (!self::tableExists()) {
            return [];
        }

        $rows = db()->query(
            "SELECT ap.*, u.name AS owner_name
             FROM art_pieces ap
             LEFT JOIN users u ON u.id = ap.owner_user_id
             WHERE ap.deleted_at IS NOT NULL
             ORDER BY ap.deleted_at DESC"
        )->fetchAll();

        return self::attachCategories(self::attachCurrentVersion($rows));
    }

    public static function trashedCount(): int
    {
        if (!self::tableExists()) {
            return 0;
        }

        return (int) db()->query(
            'SELECT COUNT(*) FROM art_pieces WHERE deleted_at IS NOT NULL'
        )->fetchColumn();
    }

    public static function setStatus(int $id, string $status): void
    {
        $stmt = db()->prepare('UPDATE art_pieces SET status = ?, updated_at = NOW() WHERE id = ? AND deleted_at IS NULL');
        $stmt->execute([$status, $id]);
    }

    public static function updateCurrentVersion(int $pieceId, int $versionId): void
    {
        $stmt = db()->prepare(
            'UPDATE art_pieces SET current_version_id = ?, updated_at = NOW() WHERE id = ?'
        );
        $stmt->execute([$versionId, $pieceId]);
    }

    public static function touchUpdatedAt(int $pieceId): void
    {
        $stmt = db()->prepare('UPDATE art_pieces SET updated_at = NOW() WHERE id = ?');
        $stmt->execute([$pieceId]);
    }

    public static function categoryIds(int $pieceId): array
    {
        if (!self::relationTableExists('art_piece_categories')) {
            return [];
        }

        $stmt = db()->prepare('SELECT category_id FROM art_piece_categories WHERE art_piece_id = ?');
        $stmt->execute([$pieceId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public static function syncCategories(int $pieceId, array $categoryIds): void
    {
        if (!self::relationTableExists('art_piece_categories')) {
            return;
        }

        $categoryIds = array_values(array_unique(array_filter(array_map('intval', $categoryIds))));
        $pdo = db();
        $del = $pdo->prepare('DELETE FROM art_piece_categories WHERE art_piece_id = ?');
        $del->execute([$pieceId]);

        if ($categoryIds === []) {
            return;
        }

        $ins = $pdo->prepare('INSERT INTO art_piece_categories (art_piece_id, category_id) VALUES (?, ?)');
        foreach ($categoryIds as $categoryId) {
            $ins->execute([$pieceId, $categoryId]);
        }
    }

    public static function attachCurrentVersionPublic(array $rows): array
    {
        return self::attachCategories(self::attachCurrentVersion($rows));
    }

    private static function attachCurrentVersion(array $rows): array
    {
        if ($rows === [] || !self::versionTableExists()) {
            return $rows;
        }

        $ids = array_map(static fn (array $r): int => (int) $r['id'], $rows);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        $stmt = db()->prepare(
            "SELECT " . self::versionSelectColumns() . "
             FROM art_piece_versions v
             LEFT JOIN user_ai_vendor_settings uavs ON uavs.id = v.ai_profile_id
             LEFT JOIN ai_personas ap ON ap.id = v.ai_persona_id
             WHERE v.art_piece_id IN ($placeholders) AND v.is_draft_attempt = 0"
        );
        $stmt->execute($ids);

        $byPiece = [];
        foreach ($stmt->fetchAll() as $version) {
            $pieceId = (int) $version['art_piece_id'];
            if (!isset($byPiece[$pieceId])) {
                $byPiece[$pieceId] = [];
            }
            $byPiece[$pieceId][] = $version;
        }

        foreach ($rows as &$row) {
            $pieceId = (int) $row['id'];
            $versions = $byPiece[$pieceId] ?? [];
            $row['versions'] = $versions;
            $row['version_count'] = count($versions);

            $currentVersionId = (int) ($row['current_version_id'] ?? 0);
            $currentVersion = null;
            foreach ($versions as $v) {
                if ((int) $v['id'] === $currentVersionId) {
                    $currentVersion = $v;
                    break;
                }
            }
            if (!$currentVersion && $versions !== []) {
                $currentVersion = $versions[0];
            }
            $row['current_version'] = $currentVersion;
        }
        unset($row);

        return $rows;
    }

    private static function attachCategories(array $rows): array
    {
        if ($rows === [] || !self::relationTableExists('art_piece_categories')) {
            return $rows;
        }

        $ids = array_map(static fn (array $row): int => (int) $row['id'], $rows);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        try {
            $stmt = db()->prepare(
                "SELECT apc.art_piece_id, c.id, c.name, c.slug
                 FROM art_piece_categories apc
                 JOIN categories c
                   ON c.id = apc.category_id
                  AND c.deleted_at IS NULL
                  AND c.category_scope = 'portfolio'
                 WHERE apc.art_piece_id IN ($placeholders)
                 ORDER BY c.sort_order ASC, c.id ASC"
            );
            $stmt->execute($ids);
        } catch (Throwable) {
            return $rows;
        }

        $byPiece = [];
        foreach ($stmt->fetchAll() as $category) {
            $byPiece[(int) $category['art_piece_id']][] = [
                'id' => (int) $category['id'],
                'name' => $category['name'],
                'slug' => $category['slug'],
            ];
        }

        foreach ($rows as &$row) {
            $row['categories'] = $byPiece[(int) $row['id']] ?? [];
        }
        unset($row);

        return $rows;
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
            $stmt->execute(['art_pieces']);
            return $exists = (bool) $stmt->fetchColumn();
        } catch (Throwable) {
            return $exists = false;
        }
    }

    private static function versionTableExists(): bool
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

    private static function versionSelectColumns(): string
    {
        // Warm the shared probe cache in one query. The three checks below
        // still ask about their own columns and answer identically; this only
        // stops each one issuing its own INFORMATION_SCHEMA query.
        ah_existing_columns('art_piece_versions', ['generation_mode', 'sonic_params', 'camera_overlay']);

        return art_piece_version_select_columns(self::versionHasGenerationMode(), false, false, self::versionHasSonicParamsColumn(), self::versionHasCameraOverlayColumn());
    }

    private static function versionHasSonicParamsColumn(): bool
    {
        return ah_column_exists('art_piece_versions', 'sonic_params');
    }

    private static function versionHasCameraOverlayColumn(): bool
    {
        return ah_column_exists('art_piece_versions', 'camera_overlay');
    }

    private static function versionHasGenerationMode(): bool
    {
        return ah_column_exists('art_piece_versions', 'generation_mode');
    }

    private static function relationTableExists(string $tableName): bool
    {
        static $cache = [];
        if (array_key_exists($tableName, $cache)) {
            return $cache[$tableName];
        }

        try {
            $stmt = db()->prepare(
                'SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1'
            );
            $stmt->execute([$tableName]);
            $cache[$tableName] = (bool) $stmt->fetchColumn();
        } catch (Throwable) {
            $cache[$tableName] = false;
        }

        return $cache[$tableName];
    }
}
