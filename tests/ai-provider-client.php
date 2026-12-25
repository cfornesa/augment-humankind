<?php
/**
 * Tests for AiProviderClient — specifically the refine-vs-generation behavior
 * switches added to fix AI Refine's silent failures on verbose pieces.
 * Run with: php tests/ai-provider-client.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../public/vendor/autoload.php';
require_once __DIR__ . '/../public/app/lib/ai/AiProviderClient.php';

use App\Lib\Ai\AiProviderClient;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;

$passed = 0;
$failed = 0;

function test(string $label, callable $fn): void {
    global $passed, $failed;
    try {
        $fn();
        echo "  ✓ {$label}\n";
        $passed++;
    } catch (Throwable $e) {
        echo "  ✗ {$label}: {$e->getMessage()}\n";
        $failed++;
    }
}

function assert_true(bool $condition, string $msg = ''): void {
    if (!$condition) {
        throw new RuntimeException($msg ?: 'Expected condition to be true');
    }
}

function assert_eq($actual, $expected, string $msg = ''): void {
    if ($actual !== $expected) {
        throw new RuntimeException($msg . ' Expected: ' . var_export($expected, true) . ' Got: ' . var_export($actual, true));
    }
}

/**
 * Builds an AiProviderClient with a mock Guzzle handler that captures the
 * outgoing request into $container (an out-parameter, populated only once
 * generate() is actually called) and returns a canned chat-completions-style
 * response, so we can inspect exactly what gets sent without a real HTTP call.
 */
function buildClientWithCapturedRequest(array $responseBody, array &$container, int $status = 200): AiProviderClient {
    // Two identical canned responses, because a truncated first reply is
    // re-issued once. Tests that expect a single call assert on
    // count($container) rather than relying on the queue running dry.
    return buildClientWithResponses([
        new Response($status, [], json_encode($responseBody)),
        new Response($status, [], json_encode($responseBody)),
    ], $container);
}

/**
 * Same, but with an explicit response queue, so a test can make the first
 * reply differ from the second — which is the only way to exercise the
 * truncation retry.
 *
 * @param array<int, Response|Throwable> $responses
 */
function buildClientWithResponses(array $responses, array &$container): AiProviderClient {
    $container = [];
    $history = Middleware::history($container);
    $mock = new MockHandler($responses);
    $stack = HandlerStack::create($mock);
    $stack->push($history);
    $httpClient = new Client(['handler' => $stack]);
    return new AiProviderClient('opencode-go', 'minimax-m3', null, 'fake-key', $httpClient);
}

function chatResponse(string $content, ?string $finishReason, int $status = 200): Response {
    $message = ['message' => ['content' => $content]];
    if ($finishReason !== null) {
        $message['finish_reason'] = $finishReason;
    }
    return new Response($status, [], json_encode(['choices' => [$message]]));
}

echo "=== AiProviderClient::generate() — suppressPlanningPreamble ===\n";

test('Default (true) preserves the existing "skip planning notes" instruction for generation', function () {
    $container = [];
    $aiClient = buildClientWithCapturedRequest([
        'choices' => [['message' => ['content' => 'ok'], 'finish_reason' => 'stop']],
    ], $container);
    $aiClient->generate('SYSTEM PROMPT', 'USER PROMPT');
    $body = json_decode((string) $container[0]['request']->getBody(), true);
    $systemContent = $body['messages'][0]['content'];
    assert_true(str_contains($systemContent, 'Do not output'), 'Expected the suppression instruction to still be present by default');
    assert_true(str_contains($systemContent, 'planning notes'));
});

test('suppressPlanningPreamble=false omits the instruction for refine', function () {
    // This is the actual fix: AI Refine requires a PLAN section, so the old
    // "do not output planning notes" instruction (written for full-file
    // generation) must not be sent alongside a refine request.
    $container = [];
    $aiClient = buildClientWithCapturedRequest([
        'choices' => [['message' => ['content' => 'ok'], 'finish_reason' => 'stop']],
    ], $container);
    $aiClient->generate('SYSTEM PROMPT', 'USER PROMPT', suppressPlanningPreamble: false);
    $body = json_decode((string) $container[0]['request']->getBody(), true);
    $systemContent = $body['messages'][0]['content'];
    assert_eq($systemContent, 'SYSTEM PROMPT', 'Expected the system prompt to be sent unmodified');
});

echo "\n=== AiProviderClient::generate() — maxTokensOverride ===\n";

test('Default max_tokens for an opencode vendor is 16384', function () {
    $container = [];
    $aiClient = buildClientWithCapturedRequest([
        'choices' => [['message' => ['content' => 'ok'], 'finish_reason' => 'stop']],
    ], $container);
    $aiClient->generate('SYSTEM', 'USER');
    $body = json_decode((string) $container[0]['request']->getBody(), true);
    assert_eq($body['max_tokens'], 16384);
});

test('maxTokensOverride raises the ceiling for refine', function () {
    $container = [];
    $aiClient = buildClientWithCapturedRequest([
        'choices' => [['message' => ['content' => 'ok'], 'finish_reason' => 'stop']],
    ], $container);
    $aiClient->generate('SYSTEM', 'USER', suppressPlanningPreamble: false, maxTokensOverride: 24576);
    $body = json_decode((string) $container[0]['request']->getBody(), true);
    assert_eq($body['max_tokens'], 24576);
});

echo "\n=== AiProviderClient::generate() — finishReason ===\n";

test('finishReason is extracted and returned on success', function () {
    $container = [];
    $aiClient = buildClientWithCapturedRequest([
        'choices' => [['message' => ['content' => 'ok'], 'finish_reason' => 'length']],
    ], $container);
    $res = $aiClient->generate('SYSTEM', 'USER');
    assert_eq($res['finishReason'], 'length');
});

test('finishReason is null when the provider omits it', function () {
    $container = [];
    $aiClient = buildClientWithCapturedRequest([
        'choices' => [['message' => ['content' => 'ok']]],
    ], $container);
    $res = $aiClient->generate('SYSTEM', 'USER');
    assert_eq($res['finishReason'], null);
});

echo "\n=== AiProviderClient::finishReasonMeansTruncated ===\n";

test('Recognizes chat-completions "length" as truncated', function () {
    assert_true(AiProviderClient::finishReasonMeansTruncated('length'));
});

test('Recognizes Anthropic "max_tokens" as truncated', function () {
    assert_true(AiProviderClient::finishReasonMeansTruncated('max_tokens'));
});

test('Recognizes Google "MAX_TOKENS" as truncated (case-insensitive)', function () {
    assert_true(AiProviderClient::finishReasonMeansTruncated('MAX_TOKENS'));
});

test('A normal completion ("stop") is not truncated', function () {
    assert_true(!AiProviderClient::finishReasonMeansTruncated('stop'));
});

test('Null finish reason is not treated as truncated', function () {
    assert_true(!AiProviderClient::finishReasonMeansTruncated(null));
});

echo "\n=== AiProviderClient::generate() — truncation retry ===\n";

test('A complete reply costs exactly one request', function () {
    $container = [];
    $aiClient = buildClientWithResponses([chatResponse('done', 'stop')], $container);
    $res = $aiClient->generate('SYSTEM', 'USER');

    assert_eq(count($container), 1, 'Non-truncated replies must not retry.');
    assert_eq($res['retriedTruncation'], false, 'retriedTruncation flag');
    assert_eq($res['ok'], true, 'ok');
});

test('A truncated reply is re-issued exactly once, and the retry can succeed', function () {
    $container = [];
    $aiClient = buildClientWithResponses([
        chatResponse('half a resp', 'length'),   // cut off
        chatResponse('the whole thing', 'stop'), // second attempt completes
    ], $container);
    $res = $aiClient->generate('SYSTEM', 'USER');

    assert_eq(count($container), 2, 'Truncation must cost exactly one extra request.');
    assert_eq($res['text'], 'the whole thing', 'The retry result is the one returned.');
    assert_eq($res['finishReason'], 'stop', 'finishReason comes from the retry.');
    assert_eq($res['retriedTruncation'], true, 'The retry must be visible to the caller.');
    assert_eq($res['ok'], true, 'ok');
});

test('A reply truncated twice is returned, not retried a third time', function () {
    $container = [];
    $aiClient = buildClientWithResponses([
        chatResponse('cut', 'length'),
        chatResponse('cut again', 'length'),
    ], $container);
    $res = $aiClient->generate('SYSTEM', 'USER');

    assert_eq(count($container), 2, 'The retry is strictly once, never a loop.');
    assert_eq($res['finishReason'], 'length', 'Still reports truncation so the caller can tell the user.');
    assert_eq($res['retriedTruncation'], true, 'retriedTruncation flag');
});

test('A transport error retries zero times', function () {
    $container = [];
    $aiClient = buildClientWithResponses([
        new \GuzzleHttp\Exception\ConnectException(
            'connection refused',
            new \GuzzleHttp\Psr7\Request('POST', 'https://example.test')
        ),
    ], $container);
    $res = $aiClient->generate('SYSTEM', 'USER');

    assert_eq(count($container), 1, 'Transport failures must never be retried by this layer.');
    assert_eq($res['ok'], false, 'ok');
    assert_eq($res['retriedTruncation'], false, 'retriedTruncation flag');
});

test('An upstream error status retries zero times and reports finishReason', function () {
    $container = [];
    $aiClient = buildClientWithResponses([
        new Response(500, [], json_encode(['error' => ['message' => 'upstream boom']])),
    ], $container);
    $res = $aiClient->generate('SYSTEM', 'USER');

    assert_eq(count($container), 1, 'A non-2xx status must never be retried here.');
    assert_eq($res['ok'], false, 'ok');
    // The docblock always promised this key; the non-2xx branch used to omit it.
    assert_true(array_key_exists('finishReason', $res), 'finishReason key must always be present.');
    assert_eq($res['finishReason'], null, 'finishReason is null on an error status.');
});

test('An empty reply retries zero times', function () {
    $container = [];
    $aiClient = buildClientWithResponses([chatResponse('   ', 'stop')], $container);
    $res = $aiClient->generate('SYSTEM', 'USER');

    assert_eq(count($container), 1, 'An empty-but-complete reply is a caller-level failure, not a retry.');
    assert_eq($res['ok'], false, 'ok');
});

echo "\n=== AiProviderClient — OpenRouter optional site headers (C-21) ===\n";

/**
 * Runs one OpenRouter request against a mock handler and returns the captured
 * request. A null value leaves that variable unset in both $_ENV and getenv().
 *
 * @param array<string, ?string> $env
 */
function captureOpenRouterRequest(string $method, array $env): \Psr\Http\Message\RequestInterface {
    $saved = [];
    foreach ($env as $name => $value) {
        $saved[$name] = [array_key_exists($name, $_ENV), $_ENV[$name] ?? null, getenv($name)];
        unset($_ENV[$name]);
        putenv($value === null ? $name : "{$name}={$value}");
    }
    try {
        $container = [];
        $stack = HandlerStack::create(new MockHandler([chatResponse('ok', 'stop')]));
        $stack->push(Middleware::history($container));
        $aiClient = new AiProviderClient('openrouter', 'test/model', null, 'fake-key', new Client(['handler' => $stack]));
        if ($method === 'generate') {
            $aiClient->generate('SYSTEM', 'USER');
        } else {
            $aiClient->describeImage('aGk=', 'image/png');
        }
        assert_eq(count($container), 1, 'Expected exactly one captured request.');
        return $container[0]['request'];
    } finally {
        foreach ($saved as $name => [$hadEnv, $envValue, $processValue]) {
            if ($hadEnv) {
                $_ENV[$name] = $envValue;
            }
            putenv($processValue === false ? $name : "{$name}={$processValue}");
        }
    }
}

$siteHeaders = [
    'PUBLIC_SITE_URL' => ['HTTP-Referer', 'https://example.test'],
    'SITE_TITLE' => ['X-OpenRouter-Title', 'Example Site'],
];

foreach (['generate', 'describeImage'] as $method) {
    foreach ($siteHeaders as $name => [$header, $value]) {
        // The other variable stays set, so each case isolates one value.
        $others = array_map(static fn (array $pair): string => $pair[1], $siteHeaders);
        $states = [
            'unset' => [null, ''],
            'set' => ["  {$value}  ", $value],
            'empty' => ['', ''],
        ];
        foreach ($states as $state => [$input, $expected]) {
            test("{$method}(): {$name} {$state}", function () use ($method, $name, $header, $input, $expected, $others, $siteHeaders) {
                $request = captureOpenRouterRequest($method, array_merge($others, [$name => $input]));
                assert_eq($request->hasHeader($header), $expected !== '', "{$header} presence.");
                assert_eq($request->getHeaderLine($header), $expected, "{$header} value.");
                foreach ($siteHeaders as $otherName => [$otherHeader, $otherValue]) {
                    if ($otherName !== $name) {
                        assert_eq($request->getHeaderLine($otherHeader), $otherValue, "{$otherHeader} is unaffected.");
                    }
                }
            });
        }
    }
}

echo "\n=== Results ===\n";
echo "Passed: {$passed}\n";
echo "Failed: {$failed}\n";

if ($failed > 0) {
    exit(1);
}
echo "All AiProviderClient tests passed!\n";
