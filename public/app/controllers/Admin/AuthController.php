<?php

declare(strict_types=1);

class AuthController
{
    private static array $tableExistsCache = [];
    private static array $columnExistsCache = [];
    private static bool $schemaCachePrimed = false;

    public static function loginForm(): void
    {
        if (!empty($_SESSION['admin_identity_id'])) {
            header('Location: /admin');
            exit;
        }
        $error = $_GET['error'] ?? null;
        $detail = oauth_is_local_request() ? trim((string) ($_GET['detail'] ?? '')) : '';
        require dirname(__DIR__, 2) . '/views/admin/login.php';
    }

    public static function oauthStart(): void
    {
        $provider = self::requestedProvider();
        $subjectHash = rate_limit_subject_for_scope('admin_oauth_start');
        $limit = rate_limit_consume('admin_oauth_start', $subjectHash);
        if (!$limit['allowed']) {
            audit_log_event('admin_oauth', 'admin_oauth_start', 'throttled', [
                'subject_hash' => $subjectHash,
                'http_status' => 429,
                'metadata' => [
                    'provider' => $provider,
                    'retry_after' => $limit['retry_after'],
                    'request_count' => $limit['request_count'],
                ],
            ]);
            self::renderRateLimited((int) $limit['retry_after']);
        }

        $config = oauth_provider_config($provider);
        if ($config['client_id'] === '' || $config['client_secret'] === '') {
            audit_log_event('admin_oauth', 'admin_oauth_start', 'provider_unconfigured', [
                'subject_hash' => $subjectHash,
                'http_status' => 302,
                'metadata' => ['provider' => $provider],
            ]);
            header('Location: /admin/login?error=provider');
            exit;
        }

        $state = bin2hex(random_bytes(16));
        $_SESSION['oauth_state'] = [
            'provider' => $provider,
            'value' => $state,
        ];

        $params = [
            'client_id' => $config['client_id'],
            'redirect_uri' => shared_oauth_redirect_uri($provider),
            'response_type' => 'code',
            'scope' => $config['scope'],
            'state' => $state,
        ];

        if (!empty($config['select_account'])) {
            $params['access_type'] = 'online';
            $params['prompt'] = 'select_account';
        }

        header('Location: ' . $config['auth_url'] . '?' . http_build_query($params));
        exit;
    }

    public static function handlesPendingCallback(string $provider): bool
    {
        $state = $_SESSION['oauth_state'] ?? null;
        return is_array($state) && ($state['provider'] ?? null) === $provider;
    }

    public static function handleCallback(string $provider): void
    {
        $subjectHash = rate_limit_subject_for_scope('admin_oauth_callback');
        $limit = rate_limit_consume('admin_oauth_callback', $subjectHash);
        if (!$limit['allowed']) {
            audit_log_event('admin_oauth', 'admin_oauth_callback', 'throttled', [
                'subject_hash' => $subjectHash,
                'http_status' => 429,
                'metadata' => [
                    'provider' => $provider,
                    'retry_after' => $limit['retry_after'],
                    'request_count' => $limit['request_count'],
                ],
            ]);
            self::renderRateLimited((int) $limit['retry_after']);
        }

        $state = $_SESSION['oauth_state'] ?? null;

        if (!is_array($state) || ($state['provider'] ?? null) !== $provider || ($state['value'] ?? '') !== ($_GET['state'] ?? '')) {
            audit_log_event('admin_oauth', 'admin_oauth_callback', 'invalid_state', [
                'subject_hash' => $subjectHash,
                'http_status' => 302,
                'metadata' => ['provider' => $provider],
            ]);
            header('Location: /admin/login?error=state');
            exit;
        }
        unset($_SESSION['oauth_state']);

        $code = trim((string) ($_GET['code'] ?? ''));
        if ($code === '') {
            audit_log_event('admin_oauth', 'admin_oauth_callback', 'missing_code', [
                'subject_hash' => $subjectHash,
                'http_status' => 302,
                'metadata' => ['provider' => $provider],
            ]);
            header('Location: /admin/login?error=oauth');
            exit;
        }

        try {
            $profile = oauth_fetch_profile($provider, $code, 'PhpCmsAdminOAuth/1.0');
            if (!oauth_allowed_identity($provider, $profile)) {
                audit_log_event('admin_oauth', 'admin_oauth_callback', 'denied', [
                    'subject_hash' => $subjectHash,
                    'http_status' => 302,
                    'metadata' => ['provider' => $provider],
                ]);
                header('Location: /admin/login?error=denied');
                exit;
            }

            $identityId = AdminIdentity::upsertFromProfile([
                'provider' => $provider,
                'provider_subject' => (string) $profile['provider_subject'],
                'email' => $profile['email'] ?? null,
                'display_name' => (string) ($profile['display_name'] !== '' ? $profile['display_name'] : ($profile['email'] ?? 'Admin')),
                'avatar_url' => $profile['avatar_url'] ?? null,
            ]);
            $identity = AdminIdentity::find($identityId);
            if (!$identity) {
                throw new RuntimeException('Identity could not be loaded after login.');
            }

            if (class_exists('PlatformUser')) {
                $ownerUserId = PlatformUser::upsertOwnerFromAdminProfile($provider, $profile);
                if ($ownerUserId !== null) {
                    // The admin allowlist check above already vetted this identity, so it's
                    // safe to also establish the member-facing session here — otherwise the
                    // same person has to OAuth a second time to comment/view their profile
                    // on the public site. This is one-directional: a member login must never
                    // grant admin access, since member signup has no allowlist gate.
                    $stmt = db()->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
                    $stmt->execute([$ownerUserId]);
                    $ownerUser = $stmt->fetch();
                    if ($ownerUser) {
                        user_login($ownerUser);
                    }
                }
            }

            admin_login_identity($identity);
            audit_log_event('admin_oauth', 'admin_oauth_callback', 'success', [
                'actor_admin_identity_id' => (int) $identity['id'],
                'subject_hash' => $subjectHash,
                'http_status' => 302,
                'metadata' => ['provider' => $provider],
            ]);
            header('Location: /admin');
            exit;
        } catch (Throwable $e) {
            error_log('[admin-oauth] ' . $provider . ': ' . $e->getMessage());
            audit_log_event('admin_oauth', 'admin_oauth_callback', 'error', [
                'subject_hash' => $subjectHash,
                'http_status' => 302,
                'metadata' => [
                    'provider' => $provider,
                    'error' => $e->getMessage(),
                ],
            ]);

            $query = 'error=oauth';
            if (oauth_is_local_request()) {
                $query .= '&detail=' . rawurlencode(oauth_debug_detail($e));
            }

            header('Location: /admin/login?' . $query);
            exit;
        }
    }

    private static function renderRateLimited(int $retryAfter): void
    {
        http_response_code(429);
        header('Retry-After: ' . $retryAfter);
        $error = 'rate_limit';
        $detail = 'Too many admin sign-in attempts. Please wait about ' . max(1, (int) ceil($retryAfter / 60)) . ' minute(s) and try again.';
        require dirname(__DIR__, 2) . '/views/admin/login.php';
        exit;
    }

    public static function logout(): void
    {
        admin_logout();
        header('Location: /admin/login');
        exit;
    }

    public static function dashboard(): void
    {
        admin_check();
        self::primeSchemaCache();

        $exhibitCount  = self::countRows('exhibits', activeOnly: true);
        $artMediaCount = self::countScopedCategories('portfolio');
        $categoryCount = self::countScopedCategories('blog');
        $collectionCount = self::countRows('collections', activeOnly: true);
        $platformCollectionCount = self::countRows('platform_collections', activeOnly: true);
        $pageCount     = self::countRows('pages', activeOnly: true);

        $publishedPosts = self::countRows('posts', ["status = 'published'"], activeOnly: true);
        $scheduledPosts = self::countRows('posts', ["status = 'scheduled'"], activeOnly: true);
        $draftPosts     = self::countRows('posts', ["status = 'draft'"], activeOnly: true);
        $commentCount   = self::countRows('comments', activeOnly: true);
        $reactionCount  = self::countRows('reactions', activeOnly: true);
        $connectionCount = self::countRows('platform_connections');
        $syndicationCount = self::countRows('post_syndications');
        $pieceCount     = self::countRows('art_pieces', activeOnly: true);
        $mediaCount     = self::countRows('media_files', activeOnly: true)
            + self::countRows('media_assets', activeOnly: true);
        $assetCount     = self::countRows('media_assets', activeOnly: true);
        $feedSourceCount = self::countRows('feed_sources', activeOnly: true);
        $pendingFeeds   = self::countRows('feed_import_items', ["status = 'pending'"]);
        $userCount      = self::countRows('users');
        $aiProfileCount = self::countRows('user_ai_vendor_settings');
        $aiKeyCount     = self::countRows('user_ai_vendor_keys');

        $trashCount = array_sum(array_map(
            static fn (string $table): int => self::countDeletedRows($table),
            [
                'exhibits',
                'categories',
                'collections',
                'pages',
                'posts',
                'media_files',
                'media_assets',
                'art_pieces',
                'comments',
                'feed_sources',
            ]
        ));

        require dirname(__DIR__, 2) . '/views/admin/dashboard.php';
    }

    public static function setup(): void
    {
        admin_check();
        $checklist = function_exists('site_bootstrap_checklist') ? site_bootstrap_checklist() : [];
        require dirname(__DIR__, 2) . '/views/admin/setup.php';
    }

    private static function countRows(string $table, array $where = [], bool $activeOnly = false): int
    {
        if (!self::tableExists($table)) {
            return 0;
        }
        if ($activeOnly && self::columnExists($table, 'deleted_at')) {
            $where[] = 'deleted_at IS NULL';
        }

        $sql = 'SELECT COUNT(*) FROM `' . str_replace('`', '``', $table) . '`';
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        try {
            return (int) db()->query($sql)->fetchColumn();
        } catch (Throwable) {
            return 0;
        }
    }

    private static function countDeletedRows(string $table): int
    {
        if (!self::tableExists($table) || !self::columnExists($table, 'deleted_at')) {
            return 0;
        }

        return self::countRows($table, ['deleted_at IS NOT NULL']);
    }

    private static function countScopedCategories(string $scope): int
    {
        if (!self::tableExists('categories')) {
            return 0;
        }

        try {
            $stmt = db()->prepare(
                "SELECT COUNT(*) FROM categories WHERE deleted_at IS NULL AND category_scope = ?"
            );
            $stmt->execute([$scope]);
            return (int) $stmt->fetchColumn();
        } catch (Throwable) {
            return 0;
        }
    }

    private static function primeSchemaCache(): void
    {
        if (self::$schemaCachePrimed) {
            return;
        }
        self::$schemaCachePrimed = true;

        try {
            $tables = db()->query(
                'SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE()'
            )->fetchAll(PDO::FETCH_COLUMN);
        } catch (Throwable) {
            return;
        }

        foreach ($tables as $table) {
            self::$tableExistsCache[$table] = true;
        }

        try {
            $deletedAtTables = db()->query(
                "SELECT TABLE_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND COLUMN_NAME = 'deleted_at'"
            )->fetchAll(PDO::FETCH_COLUMN);
        } catch (Throwable) {
            return;
        }

        $deletedAtSet = array_flip($deletedAtTables);
        foreach ($tables as $table) {
            self::$columnExistsCache[$table . '.deleted_at'] = isset($deletedAtSet[$table]);
        }
    }

    private static function tableExists(string $table): bool
    {
        if (array_key_exists($table, self::$tableExistsCache)) {
            return self::$tableExistsCache[$table];
        }

        try {
            $stmt = db()->prepare(
                'SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1'
            );
            $stmt->execute([$table]);
            return self::$tableExistsCache[$table] = (bool) $stmt->fetchColumn();
        } catch (Throwable) {
            return self::$tableExistsCache[$table] = false;
        }
    }

    private static function columnExists(string $table, string $column): bool
    {
        $key = $table . '.' . $column;
        if (array_key_exists($key, self::$columnExistsCache)) {
            return self::$columnExistsCache[$key];
        }

        try {
            $stmt = db()->prepare(
                'SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?
                 LIMIT 1'
            );
            $stmt->execute([$table, $column]);
            return self::$columnExistsCache[$key] = (bool) $stmt->fetchColumn();
        } catch (Throwable) {
            return self::$columnExistsCache[$key] = false;
        }
    }

    private static function requestedProvider(): string
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
        if (preg_match('#/admin/auth/([a-z]+)/#', $path, $matches)
            && array_key_exists($matches[1], oauth_provider_registry())) {
            return $matches[1];
        }

        throw new InvalidArgumentException('Unknown OAuth provider.');
    }

    // ── Email magic-link sign-in ────────────────────────────────────────────

    public static function magicLinkForm(): void
    {
        if (!empty($_SESSION['admin_identity_id'])) {
            header('Location: /admin');
            exit;
        }
        if (!magic_link_enabled() || oauth_env('ADMIN_EMAILS') === '') {
            header('Location: /admin/login?error=provider');
            exit;
        }
        $error = $_GET['error'] ?? null;
        $sent = isset($_GET['sent']);
        require dirname(__DIR__, 2) . '/views/admin/magic-link-request.php';
    }

    public static function magicLinkRequest(): void
    {
        if (!magic_link_enabled() || oauth_env('ADMIN_EMAILS') === '') {
            header('Location: /admin/login?error=provider');
            exit;
        }

        $subjectHash = rate_limit_subject_for_scope('admin_oauth_start');
        $limit = rate_limit_consume('admin_oauth_start', $subjectHash);
        if (!$limit['allowed']) {
            audit_log_event('admin_oauth', 'admin_magic_link_request', 'throttled', [
                'subject_hash' => $subjectHash,
                'http_status' => 429,
                'metadata' => ['retry_after' => $limit['retry_after']],
            ]);
            self::renderRateLimited((int) $limit['retry_after']);
        }

        $email = magic_link_normalize_email((string) ($_POST['email'] ?? ''));
        if ($email === '') {
            header('Location: /admin/auth/email?error=email');
            exit;
        }

        // Send only to allowlisted addresses, but confirm neutrally either
        // way so the allowlist can't be probed.
        if (oauth_allowed_identity('email', ['email' => $email]) && !magic_link_rate_limited($email)) {
            magic_link_issue($email, 'admin');
        }
        audit_log_event('admin_oauth', 'admin_magic_link_request', 'accepted', [
            'subject_hash' => $subjectHash,
            'http_status' => 302,
        ]);

        header('Location: /admin/auth/email?sent=1');
        exit;
    }

    public static function magicLinkVerify(): void
    {
        $subjectHash = rate_limit_subject_for_scope('admin_oauth_callback');
        $limit = rate_limit_consume('admin_oauth_callback', $subjectHash);
        if (!$limit['allowed']) {
            self::renderRateLimited((int) $limit['retry_after']);
        }

        $email = magic_link_consume((string) ($_GET['token'] ?? ''), 'admin');
        if ($email === '' || !oauth_allowed_identity('email', ['email' => $email])) {
            audit_log_event('admin_oauth', 'admin_magic_link_verify', 'denied', [
                'subject_hash' => $subjectHash,
                'http_status' => 302,
            ]);
            header('Location: /admin/login?error=denied');
            exit;
        }

        try {
            $profile = [
                'provider_subject' => $email,
                'email' => $email,
                'display_name' => $email,
                'avatar_url' => null,
            ];
            $identityId = AdminIdentity::upsertFromProfile([
                'provider' => 'email',
                'provider_subject' => $email,
                'email' => $email,
                'display_name' => $email,
                'avatar_url' => null,
            ]);
            $identity = AdminIdentity::find($identityId);
            if (!$identity) {
                throw new RuntimeException('Identity could not be loaded after login.');
            }

            if (class_exists('PlatformUser')) {
                $ownerUserId = PlatformUser::upsertOwnerFromAdminProfile('email', $profile);
                if ($ownerUserId !== null) {
                    $stmt = db()->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
                    $stmt->execute([$ownerUserId]);
                    $ownerUser = $stmt->fetch();
                    if ($ownerUser) {
                        user_login($ownerUser);
                    }
                }
            }

            admin_login_identity($identity);
            audit_log_event('admin_oauth', 'admin_magic_link_verify', 'success', [
                'actor_admin_identity_id' => (int) $identity['id'],
                'subject_hash' => $subjectHash,
                'http_status' => 302,
            ]);
            header('Location: /admin');
            exit;
        } catch (Throwable $e) {
            error_log('[admin-magic-link] ' . $e->getMessage());
            audit_log_event('admin_oauth', 'admin_magic_link_verify', 'error', [
                'subject_hash' => $subjectHash,
                'http_status' => 302,
                'metadata' => ['error' => $e->getMessage()],
            ]);
            header('Location: /admin/login?error=oauth');
            exit;
        }
    }
}
