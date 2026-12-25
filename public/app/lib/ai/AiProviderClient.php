<?php

declare(strict_types=1);

namespace App\Lib\Ai;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\RequestException;
use RuntimeException;
use Throwable;

class AiProviderClient
{
    /**
     * Timeout for a request that writes a whole piece or theme, rather than a
     * sentence or an alt-text line.
     *
     * The 120s default suits the short calls (text improvement, image
     * description). Code generation and repair are a different weight class:
     * a slow reasoning model producing up to 16384 tokens against a gateway
     * that buffers rather than streams can exceed 120s with zero bytes
     * received, which surfaces as `cURL error 28` and looks like an outage.
     *
     * Refine and regenerate already carried 180s from real timing data; the
     * two *generation* paths were left at 120s despite building a complete
     * piece from nothing, so they timed out first on the slowest models. One
     * named value now covers all four rather than four loose literals.
     */
    public const CODE_GENERATION_TIMEOUT_SECONDS = 180.0;

    private string $vendor;
    private string $model;
    private ?string $endpointKind;
    private string $apiKey;
    private Client $client;
    private string $conversationId;

    // $timeoutOverride defaults to null, preserving the exact 120.0s
    // default for every existing caller (piece generation, ai_process_text,
    // ai_describe_image, etc.) — only callers that explicitly need more
    // time for a genuinely harder request (AI Refine's repair-style
    // attempts, which real timing data showed can need more than 120s to
    // restructure code) pass a longer value.
    public function __construct(string $vendor, string $model, ?string $endpointKind, string $apiKey, ?Client $client = null, ?float $timeoutOverride = null)
    {
        $this->vendor = $vendor;
        $this->model = $model;
        $this->endpointKind = $endpointKind ? trim($endpointKind) : null;
        if ($this->endpointKind === '') {
            $this->endpointKind = null;
        }
        $this->apiKey = $apiKey;
        // Random, so it carries no personal data. One per instance: a
        // truncation retry is the same conversation and reuses it.
        $this->conversationId = 'ses_' . bin2hex(random_bytes(16));
        $this->client = $client ?? new Client([
            'timeout' => $timeoutOverride ?? 120.0,
            'connect_timeout' => 10.0,
        ]);
    }

    /**
     * Executes the generation request against the resolved endpoint.
     * Returns an array with structure:
     * [
     *     'ok' => bool,
     *     'text' => ?string, // The extracted text on success
     *     'error' => ?string, // Mapped error message
     *     'url' => string, // Resolved URL
     *     'kind' => string, // Resolved transport kind
     *     'status' => ?int, // Upstream HTTP status code (if available)
     *     'rawResponse' => ?string, // Preview of the raw response
     *     'finishReason' => ?string, // Provider's stop/finish reason, when available (e.g. "length" means truncated by the token limit)
     *     'retriedTruncation' => bool, // Whether the one truncation retry below was spent
     * ]
     *
     * This layer retries exactly one thing: a reply the provider cut off at
     * the output limit. That is not a wrong answer, just an unfinished one, so
     * it is re-issued once rather than costing the caller one of its attempts.
     * Nothing else is retried here — transport errors, wrong-shape replies and
     * empty replies all return straight to the caller, which owns retry
     * policy (ART_PIECE_MAX_ATTEMPTS / SITE_THEME_MAX_ATTEMPTS). The retry is
     * reported back as 'retriedTruncation' so callers can surface it in their
     * audit metadata rather than paying for an invisible extra call.
     *
     * $suppressPlanningPreamble (default true, preserving prior behavior for
     * the fresh-generation caller) appends a "skip reasoning/planning notes,
     * output only fenced code blocks" instruction for vendors known to need
     * it — written for the old full-file generation format. AI Refine's
     * plan-then-patch protocol *requires* a PLAN section, so it passes
     * false; leaving the old instruction on for refine directly contradicts
     * the format it's asked to follow.
     *
     * $maxTokensOverride lets a caller raise the output ceiling above the
     * transport's default — refine's output is structurally larger than an
     * equivalently complex fresh generation, since every patch also
     * reproduces a verbatim SEARCH anchor on top of its REPLACE content.
     *
     * $image is one optional reference image, ['data' => base64, 'mimeType' => ...].
     * Without it the request body is exactly the text-only shape.
     */
    public function generate(string $systemPrompt, string $userPrompt, bool $suppressPlanningPreamble = true, ?int $maxTokensOverride = null, ?array $image = null): array
    {
        try {
            $attempt = $this->getTransportAttempt();
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'text' => null,
                'error' => 'Endpoint resolution failed: ' . $e->getMessage(),
                'url' => '',
                'kind' => 'unknown',
                'status' => null,
                'rawResponse' => null,
                'finishReason' => null,
                'retriedTruncation' => false,
            ];
        }

        $url = $attempt['url'];
        $kind = $attempt['kind'];
        $normalizedModel = $this->normalizeModelForProvider();

        $headers = [
            'Content-Type' => 'application/json',
        ];
        // OpenCode Go requires this on inference requests.
        if ($this->vendor === 'opencode-go') {
            $headers['x-opencode-session'] = $this->conversationId;
        }
        $body = [];

        // Build request per transport kind
        if ($kind === 'chat-completions') {
            $isDeepSeek = ($this->vendor === 'deepseek' || str_contains($this->model, 'deepseek'));
            $isOpencode = ($this->vendor === 'opencode-zen' || $this->vendor === 'opencode-go');
            $shouldDisableThinking = ($isDeepSeek || $isOpencode);

            $finalSystemPrompt = $systemPrompt;
            if ($isOpencode && $suppressPlanningPreamble) {
                $finalSystemPrompt .= ' CRITICAL: Do not output <think>, reasoning, analysis, planning notes, explanations, or prose. Output only the required fenced HTML, CSS, and JavaScript code blocks.';
            }

            $headers['Authorization'] = 'Bearer ' . $this->apiKey;
            if ($this->vendor === 'openrouter') {
                $siteUrl = $_ENV['PUBLIC_SITE_URL'] ?? getenv('PUBLIC_SITE_URL');
                $siteUrl = is_string($siteUrl) ? $siteUrl : '';
                if ($siteUrl !== '') {
                    $headers['HTTP-Referer'] = trim($siteUrl);
                }
                $siteTitle = $_ENV['SITE_TITLE'] ?? getenv('SITE_TITLE');
                $siteTitle = is_string($siteTitle) ? $siteTitle : '';
                if ($siteTitle !== '') {
                    $headers['X-OpenRouter-Title'] = trim($siteTitle);
                }
            }

            $body = [
                'model' => $normalizedModel,
                'max_tokens' => $maxTokensOverride ?? (($isDeepSeek || $isOpencode) ? 16384 : 8192),
                'messages' => [
                    ['role' => 'system', 'content' => $finalSystemPrompt],
                    ['role' => 'user', 'content' => $image === null ? $userPrompt : [
                        ['type' => 'image_url', 'image_url' => ['url' => 'data:' . $image['mimeType'] . ';base64,' . $image['data']]],
                        ['type' => 'text', 'text' => $userPrompt]
                    ]]
                ]
            ];

            if ($shouldDisableThinking) {
                $body['thinking'] = ['type' => 'disabled'];
            }
        } elseif ($kind === 'google-generate-content') {
            $modelPath = str_starts_with($normalizedModel, 'models/') ? substr($normalizedModel, 7) : $normalizedModel;
            $url = rtrim($url, '/') . '/' . $modelPath . ':generateContent?key=' . urlencode($this->apiKey);

            $body = [
                'systemInstruction' => [
                    'parts' => [['text' => $systemPrompt]]
                ],
                'contents' => [
                    [
                        'role' => 'user',
                        'parts' => $image === null ? [['text' => $userPrompt]] : [
                            ['inlineData' => ['mimeType' => $image['mimeType'], 'data' => $image['data']]],
                            ['text' => $userPrompt]
                        ]
                    ]
                ],
                'generationConfig' => [
                    'maxOutputTokens' => $maxTokensOverride ?? 8192
                ]
            ];
        } elseif ($kind === 'openai-responses') {
            $headers['Authorization'] = 'Bearer ' . $this->apiKey;
            $body = [
                'model' => $normalizedModel,
                'instructions' => $systemPrompt,
                'input' => $image === null ? $userPrompt : [
                    ['role' => 'user', 'content' => [
                        ['type' => 'input_image', 'image_url' => 'data:' . $image['mimeType'] . ';base64,' . $image['data']],
                        ['type' => 'input_text', 'text' => $userPrompt]
                    ]]
                ]
            ];
        } elseif ($kind === 'anthropic-messages') {
            $headers['x-api-key'] = $this->apiKey;
            $headers['anthropic-version'] = '2023-06-01';

            $finalSystemPromptAnthropic = $systemPrompt;
            if ($suppressPlanningPreamble) {
                $finalSystemPromptAnthropic .= ' CRITICAL: Skip all internal chain-of-thought, reasoning steps, or step-by-step planning. Output the three requested code blocks directly and immediately to prevent gateway timeouts.';
            }

            $body = [
                'model' => $normalizedModel,
                'max_tokens' => $maxTokensOverride ?? 8192,
                'system' => $finalSystemPromptAnthropic,
                'messages' => [
                    ['role' => 'user', 'content' => $image === null ? $userPrompt : [
                        ['type' => 'image', 'source' => ['type' => 'base64', 'media_type' => $image['mimeType'], 'data' => $image['data']]],
                        ['type' => 'text', 'text' => $userPrompt]
                    ]]
                ]
            ];
        }

        $retriedTruncation = false;

        try {
            // At most two passes, and the second only ever happens when the
            // first reply was cut off by the output limit. A transport error
            // returns from the non-2xx branch below, before the truncation
            // check is reached, so it can never retry — that is structural,
            // not a condition to maintain.
            for ($pass = 1; ; $pass++) {
                $response = $this->client->post($url, [
                    'headers' => $headers,
                    'json' => $body,
                    'http_errors' => false,
                ]);

                $status = $response->getStatusCode();
                $rawText = (string) $response->getBody();
                $json = json_decode($rawText, true);

                if ($status < 200 || $status >= 300) {
                    $errorMsg = $this->readErrorMessage($json) ?? "Provider request failed with status {$status}";
                    return [
                        'ok' => false,
                        'text' => null,
                        'error' => $errorMsg,
                        'url' => $url,
                        'kind' => $kind,
                        'status' => $status,
                        'rawResponse' => substr($rawText, 0, 1200),
                        'finishReason' => null,
                        'retriedTruncation' => $retriedTruncation,
                    ];
                }

                // Extract text per transport kind
                $extractedText = null;
                if ($kind === 'chat-completions') {
                    $extractedText = $this->extractChatCompletionText($json);
                } elseif ($kind === 'google-generate-content') {
                    $extractedText = $this->extractGoogleText($json);
                } elseif ($kind === 'openai-responses') {
                    $extractedText = $this->extractOpenAiResponsesText($json);
                } elseif ($kind === 'anthropic-messages') {
                    $extractedText = $this->extractAnthropicText($json);
                }

                $finishReason = $this->extractFinishReason($kind, $json);

                // A truncated reply is not a wrong reply — the model ran out of
                // room. Ask once more rather than spending one of the caller's
                // attempts on it. Strictly once, and strictly for truncation.
                if ($pass === 1 && $this->finishReasonMeansTruncated($finishReason)) {
                    $retriedTruncation = true;
                    continue;
                }

                if ($extractedText === null || trim($extractedText) === '') {
                    return [
                        'ok' => false,
                        'text' => null,
                        'error' => 'The AI provider returned an empty or unusable response.',
                        'url' => $url,
                        'kind' => $kind,
                        'status' => $status,
                        'rawResponse' => substr($rawText, 0, 1200),
                        'finishReason' => $finishReason,
                        'retriedTruncation' => $retriedTruncation,
                    ];
                }

                return [
                    'ok' => true,
                    'text' => $extractedText,
                    'error' => null,
                    'url' => $url,
                    'kind' => $kind,
                    'status' => $status,
                    'rawResponse' => substr($rawText, 0, 1200),
                    'finishReason' => $finishReason,
                    'retriedTruncation' => $retriedTruncation,
                ];
            }
        } catch (GuzzleException $e) {
            $status = null;
            if ($e instanceof RequestException && $e->getResponse() !== null) {
                $status = $e->getResponse()->getStatusCode();
            }
            return [
                'ok' => false,
                'text' => null,
                'error' => 'HTTP request failed: ' . $e->getMessage(),
                'url' => $url,
                'kind' => $kind,
                'status' => $status,
                'rawResponse' => null,
                'finishReason' => null,
                'retriedTruncation' => $retriedTruncation,
            ];
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'text' => null,
                'error' => 'Unexpected error: ' . $e->getMessage(),
                'url' => $url,
                'kind' => $kind,
                'status' => null,
                'rawResponse' => null,
                'finishReason' => null,
                'retriedTruncation' => $retriedTruncation,
            ];
        }
    }

    private function getTransportAttempt(): array
    {
        switch ($this->vendor) {
            case 'openrouter':
                return [
                    'kind' => 'chat-completions',
                    'url' => 'https://openrouter.ai/api/v1/chat/completions',
                    'endpointFamily' => 'chat_completions'
                ];
            case 'deepseek':
                return [
                    'kind' => 'chat-completions',
                    'url' => 'https://api.deepseek.com/chat/completions',
                    'endpointFamily' => 'chat_completions'
                ];
            case 'google':
                return [
                    'kind' => 'google-generate-content',
                    'url' => 'https://generativelanguage.googleapis.com/v1beta/models',
                    'endpointFamily' => 'generate_content'
                ];
            case 'opencode-zen':
                return $this->getOpencodeZenTransportAttempt();
            case 'opencode-go':
                return $this->getOpencodeGoTransportAttempt();
            case 'mistral':
            case 'mistral-vibe':
                return [
                    'kind' => 'chat-completions',
                    'url' => 'https://api.mistral.ai/v1/chat/completions',
                    'endpointFamily' => 'chat_completions'
                ];
            default:
                throw new RuntimeException("Unknown AI vendor: {$this->vendor}");
        }
    }

    private function getOpencodeZenTransportAttempt(): array
    {
        $kind = $this->endpointKind;
        $model = $this->model;

        if ($kind === 'openai-responses') {
            return ['kind' => 'openai-responses', 'url' => 'https://opencode.ai/zen/v1/responses', 'endpointFamily' => 'responses'];
        }
        if ($kind === 'anthropic-messages') {
            return ['kind' => 'anthropic-messages', 'url' => 'https://opencode.ai/zen/v1/messages', 'endpointFamily' => 'messages'];
        }
        if ($kind === 'google-generate' || $kind === 'google-generate-content') {
            return ['kind' => 'google-generate-content', 'url' => 'https://opencode.ai/zen/v1/models', 'endpointFamily' => 'generate_content'];
        }
        if ($kind === 'chat-completions') {
            return ['kind' => 'chat-completions', 'url' => 'https://opencode.ai/zen/v1/chat/completions', 'endpointFamily' => 'chat_completions'];
        }

        if (str_starts_with($model, 'gpt-')) {
            return ['kind' => 'openai-responses', 'url' => 'https://opencode.ai/zen/v1/responses', 'endpointFamily' => 'responses'];
        }
        if (str_starts_with($model, 'claude-')) {
            return ['kind' => 'anthropic-messages', 'url' => 'https://opencode.ai/zen/v1/messages', 'endpointFamily' => 'messages'];
        }
        if (str_starts_with($model, 'gemini-')) {
            return ['kind' => 'google-generate-content', 'url' => 'https://opencode.ai/zen/v1/models', 'endpointFamily' => 'generate_content'];
        }
        if ($this->isPrefixOf($model, ['minimax-', 'glm-', 'kimi-', 'big-pickle', 'qwen', 'nemotron-'])) {
            return ['kind' => 'chat-completions', 'url' => 'https://opencode.ai/zen/v1/chat/completions', 'endpointFamily' => 'chat_completions'];
        }

        throw new RuntimeException("Unknown OpenCode Zen model slug: {$model}");
    }

    private function getOpencodeGoTransportAttempt(): array
    {
        $kind = $this->endpointKind;
        $model = $this->model;

        if ($kind === 'anthropic-messages') {
            return ['kind' => 'anthropic-messages', 'url' => 'https://opencode.ai/zen/go/v1/messages', 'endpointFamily' => 'messages'];
        }
        if ($kind === 'chat-completions') {
            return ['kind' => 'chat-completions', 'url' => 'https://opencode.ai/zen/go/v1/chat/completions', 'endpointFamily' => 'chat_completions'];
        }

        if ($this->isOpencodeGoChatCompletionsModel($model)) {
            return ['kind' => 'chat-completions', 'url' => 'https://opencode.ai/zen/go/v1/chat/completions', 'endpointFamily' => 'chat_completions'];
        }
        if ($this->isOpencodeGoAnthropicModel($model)) {
            return ['kind' => 'anthropic-messages', 'url' => 'https://opencode.ai/zen/go/v1/messages', 'endpointFamily' => 'messages'];
        }

        throw new RuntimeException("Unknown OpenCode Go model slug: {$model}");
    }

    private function isPrefixOf(string $model, array $prefixes): bool
    {
        foreach ($prefixes as $prefix) {
            if (str_starts_with($model, $prefix)) {
                return true;
            }
        }
        return false;
    }

    private function isOpencodeGoChatCompletionsModel(string $model): bool
    {
        if (str_starts_with($model, 'minimax-m3')) {
            return true;
        }
        $set = [
            'glm-5.1', 'glm-5', 'kimi-k2.6', 'kimi-k2.5',
            'deepseek-v4-pro', 'deepseek-v4-flash',
            'mimo-v2-pro', 'mimo-v2-omni', 'mimo-v2.5-pro', 'mimo-v2.5',
            'qwen3.6-plus', 'qwen3.5-plus'
        ];
        return in_array($model, $set, true);
    }

    private function isOpencodeGoAnthropicModel(string $model): bool
    {
        $set = ['minimax-m2.7', 'minimax-m2.5'];
        return in_array($model, $set, true);
    }

    private function normalizeModelForProvider(): string
    {
        if ($this->vendor === 'opencode-go') {
            return str_starts_with($this->model, 'opencode-go/') 
                ? substr($this->model, strlen('opencode-go/')) 
                : $this->model;
        }
        return $this->model;
    }

    private function readErrorMessage(?array $json): ?string
    {
        if (!$json) {
            return null;
        }
        // Common formats
        if (isset($json['error'])) {
            if (is_array($json['error'])) {
                return $json['error']['message'] ?? json_encode($json['error']);
            }
            return (string) $json['error'];
        }
        return null;
    }

    private function extractChatCompletionText(array $payload): ?string
    {
        if (!isset($payload['choices']) || !is_array($payload['choices'])) {
            return null;
        }
        $first = $payload['choices'][0] ?? null;
        if (!is_array($first) || !isset($first['message'])) {
            return null;
        }
        $content = $first['message']['content'] ?? null;
        if (is_string($content)) {
            return trim($content);
        }
        if (is_array($content)) {
            $parts = [];
            foreach ($content as $item) {
                if (is_array($item) && isset($item['text']) && is_string($item['text'])) {
                    $parts[] = $item['text'];
                }
            }
            return trim(implode("\n", $parts));
        }
        return null;
    }

    private function extractGoogleText(array $payload): ?string
    {
        if (!isset($payload['candidates']) || !is_array($payload['candidates'])) {
            return null;
        }
        $first = $payload['candidates'][0] ?? null;
        if (!is_array($first) || !isset($first['content'])) {
            return null;
        }
        $parts = $first['content']['parts'] ?? [];
        if (!is_array($parts)) {
            return null;
        }
        $texts = [];
        foreach ($parts as $item) {
            if (is_array($item) && isset($item['text']) && is_string($item['text'])) {
                $texts[] = $item['text'];
            }
        }
        return trim(implode("\n", $texts));
    }

    private function extractOpenAiResponsesText(array $payload): ?string
    {
        if (!isset($payload['output']) || !is_array($payload['output'])) {
            return null;
        }
        $parts = [];
        foreach ($payload['output'] as $item) {
            if (!is_array($item) || !isset($item['content']) || !is_array($item['content'])) {
                continue;
            }
            foreach ($item['content'] as $contentItem) {
                if (is_array($contentItem) && ($contentItem['type'] ?? '') === 'output_text' && isset($contentItem['text'])) {
                    $parts[] = $contentItem['text'];
                }
            }
        }
        return trim(implode("\n", $parts));
    }

    private function extractAnthropicText(array $payload): ?string
    {
        if (!isset($payload['content']) || !is_array($payload['content'])) {
            return null;
        }
        $parts = [];
        foreach ($payload['content'] as $item) {
            if (is_array($item) && ($item['type'] ?? '') === 'text' && isset($item['text'])) {
                $parts[] = $item['text'];
            }
        }
        return trim(implode("\n", $parts));
    }

    /**
     * Pulls the provider's stop/finish reason out of the raw response, when
     * present — most relevant value is one that means "cut off by the
     * output token limit" (chat-completions: "length"; Anthropic:
     * "max_tokens"; Google: "MAX_TOKENS"), so a caller can tell a truncated
     * response apart from one that simply didn't produce what was expected.
     */
    private function extractFinishReason(string $kind, ?array $payload): ?string
    {
        if ($payload === null) {
            return null;
        }
        if ($kind === 'chat-completions') {
            $reason = $payload['choices'][0]['finish_reason'] ?? null;
            return is_string($reason) ? $reason : null;
        }
        if ($kind === 'anthropic-messages') {
            $reason = $payload['stop_reason'] ?? null;
            return is_string($reason) ? $reason : null;
        }
        if ($kind === 'google-generate-content') {
            $reason = $payload['candidates'][0]['finishReason'] ?? null;
            return is_string($reason) ? $reason : null;
        }
        if ($kind === 'openai-responses') {
            $reason = $payload['incomplete_details']['reason'] ?? $payload['status'] ?? null;
            return is_string($reason) ? $reason : null;
        }
        return null;
    }

    /**
     * True when a provider's finish/stop reason means the response was cut
     * off by the output token limit (vendor naming varies).
     */
    public static function finishReasonMeansTruncated(?string $finishReason): bool
    {
        if ($finishReason === null) {
            return false;
        }
        return in_array(strtolower($finishReason), ['length', 'max_tokens', 'max_output_tokens', 'incomplete'], true);
    }

    /**
     * Simple text-only chat completion.
     * Returns the same structure as generate().
     */
    public function chat(string $systemPrompt, string $userPrompt): array
    {
        return $this->generate($systemPrompt, $userPrompt);
    }

    /**
     * Describe an image using base64 data and MIME type.
     * Returns the same structure as generate().
     */
    public function describeImage(string $base64Image, string $mimeType, string $systemPrompt = 'Describe this image in a single concise sentence suitable for an HTML alt attribute.'): array
    {
        try {
            $attempt = $this->getTransportAttempt();
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'text' => null,
                'error' => 'Endpoint resolution failed: ' . $e->getMessage(),
                'url' => '',
                'kind' => 'unknown',
                'status' => null,
                'rawResponse' => null
            ];
        }

        $url = $attempt['url'];
        $kind = $attempt['kind'];
        $normalizedModel = $this->normalizeModelForProvider();

        $headers = [
            'Content-Type' => 'application/json',
        ];
        // OpenCode Go requires this on inference requests.
        if ($this->vendor === 'opencode-go') {
            $headers['x-opencode-session'] = $this->conversationId;
        }
        $body = [];

        if ($kind === 'chat-completions') {
            $headers['Authorization'] = 'Bearer ' . $this->apiKey;
            if ($this->vendor === 'openrouter') {
                $siteUrl = $_ENV['PUBLIC_SITE_URL'] ?? getenv('PUBLIC_SITE_URL');
                $siteUrl = is_string($siteUrl) ? $siteUrl : '';
                if ($siteUrl !== '') {
                    $headers['HTTP-Referer'] = trim($siteUrl);
                }
                $siteTitle = $_ENV['SITE_TITLE'] ?? getenv('SITE_TITLE');
                $siteTitle = is_string($siteTitle) ? $siteTitle : '';
                if ($siteTitle !== '') {
                    $headers['X-OpenRouter-Title'] = trim($siteTitle);
                }
            }

            $dataUrl = 'data:' . $mimeType . ';base64,' . $base64Image;
            $body = [
                'model' => $normalizedModel,
                'max_tokens' => 512,
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => [
                        ['type' => 'image_url', 'image_url' => ['url' => $dataUrl]],
                        ['type' => 'text', 'text' => 'What is in this image?']
                    ]]
                ]
            ];
        } elseif ($kind === 'google-generate-content') {
            $modelPath = str_starts_with($normalizedModel, 'models/') ? substr($normalizedModel, 7) : $normalizedModel;
            $url = rtrim($url, '/') . '/' . $modelPath . ':generateContent?key=' . urlencode($this->apiKey);

            $body = [
                'systemInstruction' => [
                    'parts' => [['text' => $systemPrompt]]
                ],
                'contents' => [
                    [
                        'role' => 'user',
                        'parts' => [
                            ['inlineData' => ['mimeType' => $mimeType, 'data' => $base64Image]],
                            ['text' => 'What is in this image?']
                        ]
                    ]
                ],
                'generationConfig' => [
                    'maxOutputTokens' => 512
                ]
            ];
        } elseif ($kind === 'anthropic-messages') {
            $headers['x-api-key'] = $this->apiKey;
            $headers['anthropic-version'] = '2023-06-01';

            $body = [
                'model' => $normalizedModel,
                'max_tokens' => 512,
                'system' => $systemPrompt,
                'messages' => [
                    ['role' => 'user', 'content' => [
                        ['type' => 'image', 'source' => ['type' => 'base64', 'media_type' => $mimeType, 'data' => $base64Image]],
                        ['type' => 'text', 'text' => 'What is in this image?']
                    ]]
                ]
            ];
        } elseif ($kind === 'openai-responses') {
            $headers['Authorization'] = 'Bearer ' . $this->apiKey;
            $dataUrl = 'data:' . $mimeType . ';base64,' . $base64Image;
            $body = [
                'model' => $normalizedModel,
                'instructions' => $systemPrompt,
                'input' => [
                    ['role' => 'user', 'content' => [
                        ['type' => 'input_image', 'image_url' => $dataUrl],
                        ['type' => 'input_text', 'text' => 'What is in this image?']
                    ]]
                ]
            ];
        } else {
            return [
                'ok' => false,
                'text' => null,
                'error' => 'Vision not supported for this transport kind: ' . $kind,
                'url' => $url,
                'kind' => $kind,
                'status' => null,
                'rawResponse' => null
            ];
        }

        try {
            $response = $this->client->post($url, [
                'headers' => $headers,
                'json' => $body,
                'http_errors' => false,
            ]);

            $status = $response->getStatusCode();
            $rawText = (string) $response->getBody();
            $json = json_decode($rawText, true);

            if ($status < 200 || $status >= 300) {
                $errorMsg = $this->readErrorMessage($json) ?? "Provider request failed with status {$status}";
                return [
                    'ok' => false,
                    'text' => null,
                    'error' => $errorMsg,
                    'url' => $url,
                    'kind' => $kind,
                    'status' => $status,
                    'rawResponse' => substr($rawText, 0, 1200)
                ];
            }

            $extractedText = null;
            if ($kind === 'chat-completions') {
                $extractedText = $this->extractChatCompletionText($json);
            } elseif ($kind === 'google-generate-content') {
                $extractedText = $this->extractGoogleText($json);
            } elseif ($kind === 'openai-responses') {
                $extractedText = $this->extractOpenAiResponsesText($json);
            } elseif ($kind === 'anthropic-messages') {
                $extractedText = $this->extractAnthropicText($json);
            }

            if ($extractedText === null || trim($extractedText) === '') {
                return [
                    'ok' => false,
                    'text' => null,
                    'error' => 'The AI provider returned an empty or unusable response.',
                    'url' => $url,
                    'kind' => $kind,
                    'status' => $status,
                    'rawResponse' => substr($rawText, 0, 1200)
                ];
            }

            return [
                'ok' => true,
                'text' => $extractedText,
                'error' => null,
                'url' => $url,
                'kind' => $kind,
                'status' => $status,
                'rawResponse' => substr($rawText, 0, 1200)
            ];

        } catch (GuzzleException $e) {
            $status = null;
            if ($e instanceof RequestException && $e->getResponse() !== null) {
                $status = $e->getResponse()->getStatusCode();
            }
            return [
                'ok' => false,
                'text' => null,
                'error' => 'HTTP request failed: ' . $e->getMessage(),
                'url' => $url,
                'kind' => $kind,
                'status' => $status,
                'rawResponse' => null
            ];
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'text' => null,
                'error' => 'Unexpected error: ' . $e->getMessage(),
                'url' => $url,
                'kind' => $kind,
                'status' => null,
                'rawResponse' => null
            ];
        }
    }
}
