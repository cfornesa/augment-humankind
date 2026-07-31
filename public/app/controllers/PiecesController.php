<?php

declare(strict_types=1);

class PiecesController
{
    private const PAGE_SIZE = 12;

    public static function index(): void
    {
        $q      = trim((string) ($_GET['q'] ?? ''));
        $engine = (string) ($_GET['engine'] ?? '');
        // Defaults to the same curated sort_order the admin pieces list uses
        // (new pieces first), so this page's order matches /admin/pieces by
        // default. Only diverges when the visitor explicitly picks a sort.
        $sort   = (string) ($_GET['sort'] ?? 'curated');
        $offset = max(0, (int) ($_GET['offset'] ?? 0));

        if (!in_array($engine, array_merge(art_piece_supported_engines(), ['c2_interactive']), true)) {
            $engine = '';
        }
        if (!in_array($sort, ['curated', 'newest', 'oldest', 'az', 'za', 'unsorted', 'relevance'], true)) {
            $sort = 'curated';
        }
        if ($sort === 'relevance' && $q === '') {
            $sort = 'curated';
        }

        [$modelSort, $dir] = match ($sort) {
            'newest'    => ['newest', 'desc'],
            'oldest'    => ['newest', 'asc'],
            'az'        => ['title',  'asc'],
            'za'        => ['title',  'desc'],
            'unsorted'  => ['id',     'asc'],
            'relevance' => ['relevance', 'desc'],
            default     => ['sort_order', 'asc'],
        };

        $batch = PlatformArtPiece::searchFilteredByGenerationMode(
            $q !== '' ? $q : null,
            $engine !== '' ? $engine : null,
            $modelSort,
            $dir,
            $offset,
            self::PAGE_SIZE + 1
        );

        $hasMore    = count($batch) > self::PAGE_SIZE;
        $pieces     = $hasMore ? array_slice($batch, 0, self::PAGE_SIZE) : $batch;
        $nextOffset = $offset + self::PAGE_SIZE;

        $filterParams = array_filter(['q' => $q, 'engine' => $engine, 'sort' => $sort !== 'curated' ? $sort : '']);
        $filterQs     = http_build_query(array_filter($filterParams));
        $fetchUrl     = '/pieces' . ($filterQs !== '' ? '?' . $filterQs : '');

        if (($_GET['partial'] ?? '') === '1') {
            header('Content-Type: text/html; charset=utf-8');
            require dirname(__DIR__) . '/views/pieces/_batch.php';
            exit;
        }

        $pageTitle = 'Art Pieces | ' . app_site_name();
        $pageDescription = public_copy_value('public_art_copy.pieces_archive.meta_description');
        $bodyClass = 'page-pieces';
        $canonicalUrl = seo_absolute_url('/pieces');
        require dirname(__DIR__) . '/views/pieces/index.php';
    }

    public static function show(string $id): void
    {
        $piece = PlatformArtPiece::find((int)$id);
        if (!$piece) {
            self::notFound();
        }

        $pageTitle = (($piece['title'] ?? '') ?: 'Art Piece') . ' | ' . app_site_name();
        $pageDescription = seo_excerpt($piece['description'] ?? '', 160)
            ?? 'A generative art piece from ' . app_site_name() . '.';
        $bodyClass = 'page-piece';
        $canonicalUrl = seo_absolute_url('/pieces/' . $id);
        $ogImage = $piece['thumbnail_url'] ?? null;

        $version = $piece['current_version'] ?? null;
        if (!$version && !empty($piece['versions'])) {
            $version = $piece['versions'][0];
        }

        $comments = (int)($piece['comments_enabled'] ?? 0)
            ? Comment::commentsFor('art_piece', (int) $piece['id'])
            : [];

        require dirname(__DIR__) . '/views/pieces/show.php';
    }

    public static function download(string $id): void
    {
        $versionId = isset($_GET['version']) ? (int) $_GET['version'] : null;
        $data = EmbedController::loadPieceVersion((int) $id, $versionId && $versionId > 0 ? $versionId : null);
        if ($data === null) {
            self::notFound();
        }

        $surface = isset($_GET['surface']) ? strtolower(trim((string) $_GET['surface'])) : '';
        $viewState = isset($_GET['viewState']) ? trim((string) $_GET['viewState']) : '';
        // Downloader-chosen optional sound panels (keyboard/hand-tracking),
        // bounded by whatever the admin already enabled for this piece — see
        // piece_export_apply_requested_voices(). Absent entirely (no param at
        // all) means "use the admin's config as-is," matching every link
        // that predates this feature.
        $requestedVoices = isset($_GET['dl_voices']) ? trim((string) $_GET['dl_voices']) : null;
        $excludeCamera = isset($_GET['dl_camera']) && strtolower(trim((string) $_GET['dl_camera'])) === 'none';
        // A downloadable ZIP carries its media with it so the bundle still
        // works when opened via file://: small assets inline as data: URIs,
        // and large ones ship as registry scripts — see
        // piece_media_should_skip_inlining() and
        // piece_export_media_registry_script(). Either way the whole asset is
        // base64-encoded in memory here. Raised only for this one synchronous,
        // single-admin-triggered request; the live piece/immersive views never
        // take this path and keep the default, lower-memory-footprint limit.
        ini_set('memory_limit', '512M');
        try {
            $bundle = piece_export_bundle($data['piece'], $data['version'], [
                'surface' => $surface,
                'view_state' => $viewState,
                'requested_voices' => $requestedVoices,
                'exclude_camera' => $excludeCamera,
            ]);
        } catch (Throwable $error) {
            error_log(sprintf(
                '[piece-download] piece=%d surface=%s stage=bundle message=%s',
                (int) ($data['piece']['id'] ?? 0),
                $surface !== '' ? $surface : 'regular',
                $error->getMessage()
            ));
            http_response_code(500);
            header('Content-Type: text/plain; charset=UTF-8');
            echo 'The piece download could not be created. The server rejected the export before the ZIP was ready.';
            exit;
        }
        $filename = $bundle['filename'];
        $path = $bundle['path'];

        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . addcslashes($filename, "\"\\") . '"');
        header('Content-Length: ' . (string) filesize($path));
        readfile($path);
        @unlink($path);
        exit;
    }

    public static function commentsJson(string $id): void
    {
        header('Content-Type: application/json');
        if (!ctype_digit($id)) {
            http_response_code(404);
            echo json_encode(['error' => 'Not found']);
            exit;
        }
        $comments = Comment::commentsFor('art_piece', (int) $id);
        echo json_encode(Comment::toApiPayloadList($comments));
        exit;
    }

    public static function commentSubmit(string $id): void
    {
        header('Content-Type: application/json');
        if (!ctype_digit($id)) {
            http_response_code(404);
            echo json_encode(['error' => 'Not found']);
            exit;
        }
        $piece = PlatformArtPiece::find((int) $id);
        if (!$piece || !(int)($piece['comments_enabled'] ?? 0)) {
            http_response_code(404);
            echo json_encode(['error' => 'Not found']);
            exit;
        }

        if (!user_logged_in()) {
            http_response_code(401);
            echo json_encode(['error' => 'Sign in to comment.']);
            exit;
        }

        $hp = trim((string) ($_POST['hp_field'] ?? ''));
        if ($hp !== '') {
            echo json_encode(['ok' => true]);
            exit;
        }

        $content = trim((string) ($_POST['content'] ?? ''));
        if ($content === '' || mb_strlen($content) > 500) {
            http_response_code(422);
            echo json_encode(['error' => 'Comment must be 1–500 characters.']);
            exit;
        }

        $actor = current_comment_actor();
        if (!$actor) {
            http_response_code(401);
            echo json_encode(['error' => 'Sign in to comment.']);
            exit;
        }

        try {
            Comment::insertComment(
                'art_piece',
                (int) $id,
                (string) $actor['name'],
                $content,
                null,
                (string) $actor['id'],
                $actor['user_id'] !== null ? (string) $actor['user_id'] : null,
                (string) ($actor['image'] ?? '')
            );
            $commentId = (int) db()->lastInsertId();
            $created = Comment::find($commentId);
        } catch (Throwable) {
            http_response_code(500);
            echo json_encode(['error' => 'Could not save comment.']);
            exit;
        }

        echo json_encode([
            'ok' => true,
            'comment' => $created ? Comment::toApiPayload($created) : null,
        ]);
        exit;
    }

    private static function notFound(): never
    {
        http_response_code(404);
        require dirname(__DIR__) . '/views/404.php';
        exit;
    }
}
