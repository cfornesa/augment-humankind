<?php
/**
 * S1F-09: the sign-in link's base comes from the site's configured address,
 * never from the request.
 * Run with: php tests/magic-link-domain.php
 *
 * Calls magic_link_issue() with an in-memory database, a stand-in for Site
 * Identity and a capturing stand-in for the mail send. No mail leaves the
 * process.
 */

declare(strict_types=1);

final class SiteSettings
{
    public static ?string $canonical = null;

    public static function canonicalPublicUrl(): ?string
    {
        return self::$canonical;
    }
}

$writes = [];
function db(): object
{
    return new class {
        public function prepare(string $sql): object
        {
            return new class ($sql) {
                public function __construct(private string $sql)
                {
                }

                public function execute(array $params = []): bool
                {
                    global $writes;
                    $writes[] = [$this->sql, $params];
                    return true;
                }
            };
        }
    };
}

$mails = [];
function app_send_mail(string $to, string $subject, string $body): bool
{
    global $mails;
    $mails[] = $body;
    return true;
}

require __DIR__ . '/../public/app/helpers/magic-link.php';

$log = tempnam(sys_get_temp_dir(), 'mld');
ini_set('error_log', $log);

/** Issue one link and return it, or null when no mail was sent. */
function issued_link(?string $canonical, string $env, string $host, bool $https = true, string $context = 'member'): ?string
{
    global $mails, $writes;
    SiteSettings::$canonical = $canonical;
    $_ENV['PUBLIC_SITE_URL'] = $env;
    putenv('PUBLIC_SITE_URL=' . $env);
    $_SERVER['HTTP_HOST'] = $host;
    $_SERVER['HTTPS'] = $https ? 'on' : 'off';
    $mails = [];
    $writes = [];
    magic_link_issue('owner@example.com', $context);
    return $mails !== [] && preg_match('#^https?://\S+$#m', $mails[0], $m) ? $m[0] : null;
}

/** The link with the random token masked. */
function shape(?string $link): string
{
    return (string) preg_replace('/token=[a-f0-9]{64}(?=&)/', 'token=T', (string) $link);
}

$passed = 0;
$failed = 0;
function check(string $label, bool $ok): void
{
    global $passed, $failed;
    echo ($ok ? '  ✓ ' : '  ✗ ') . $label . "\n";
    $ok ? $passed++ : $failed++;
}

$site = 'https://site.example';
$member = $site . '/auth/email/verify?token=T&context=member';

check('foreign request domain: link names the configured domain', shape(issued_link($site, '', 'evil.test')) === $member);
check('foreign request domain, PUBLIC_SITE_URL only: same', shape(issued_link(null, $site, 'evil.test', false)) === $member);
check('real domain: link is the same as before the change', shape(issued_link($site, '', 'site.example')) === $member);
check('admin context: link keeps its shape', shape(issued_link($site, '', 'evil.test', true, 'admin')) === $site . '/auth/email/verify?token=T&context=admin');

$link = issued_link($site, '', 'site.example');
parse_str((string) parse_url((string) $link, PHP_URL_QUERY), $query);
$token = (string) ($query['token'] ?? '');
check(
    'token is 64 hex characters and only its sha256 is stored',
    preg_match('/^[a-f0-9]{64}$/', $token) === 1 && ($writes[1][1][1] ?? '') === hash('sha256', $token)
);
check('expiry is still 900 seconds', str_contains($writes[1][0] ?? '', 'INTERVAL 900 SECOND'));

check('Site Identity wins over PUBLIC_SITE_URL', shape(issued_link($site, 'https://other.example', 'evil.test')) === $member);
check('trailing slash and path are dropped', shape(issued_link(null, 'https://site.example/blog/', 'evil.test')) === $member);
check('unusable Site Identity value falls through to PUBLIC_SITE_URL', shape(issued_link('ftp://bad.example', $site, 'evil.test')) === $member);
check(
    'loopback install with its local address keeps working',
    shape(issued_link(null, 'http://localhost:8080', 'localhost:8080', false)) === 'http://localhost:8080/auth/email/verify?token=T&context=member'
);

check('neither set: no mail is sent', issued_link(null, '', 'evil.test') === null);
check('neither set: no token is written or deleted', $writes === []);
check('neither set: the reason is logged', str_contains((string) file_get_contents($log), '[magic-link]'));
check('PUBLIC_SITE_URL without a scheme counts as unset', issued_link(null, 'site.example', 'evil.test') === null);

unlink($log);
echo "\n{$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
