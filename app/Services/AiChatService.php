<?php

namespace App\Services;

use App\Models\AdminModel\SystemFlag;
use App\Models\AiAstrologerModel\AiAstrologer;
use App\Models\User;
use App\Models\UserModel\Kundali;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Canonical Astro AI Chat provider orchestrator (Phase A).
 * Handles provider fallback, structured usage/token tracking,
 * question-type token limits, finishReason inspection, and safe continuation.
 */
class AiChatService
{
    protected Client $client;
    protected string $astrologyApiToken = '';
    protected string $openAiKey = '';
    protected string $geminiKey = '';
    protected ?array $lastResult = null;

    public function __construct(?Client $client = null)
    {
        $timeout = (int) config('ai.gemini.timeout', 35);
        $this->client = $client ?? new Client(['timeout' => $timeout]);

        $this->astrologyApiToken = self::resolveAstrologyApiToken();

        $flagKey = (string) (SystemFlag::where('name', 'OpenAiKey')->value('value') ?? '');
        $geminiEnv = (string) env('GEMINI_API_KEY', '');
        $openAiEnv = (string) env('OPENAI_API_KEY', '');

        if (str_starts_with($flagKey, 'sk-')) {
            $this->openAiKey = $flagKey;
        } elseif (!empty($flagKey)) {
            $this->geminiKey = $flagKey;
        }

        if (empty($this->geminiKey) && !empty($geminiEnv)) {
            $this->geminiKey = $geminiEnv;
        }
        if (empty($this->openAiKey) && !empty($openAiEnv)) {
            $this->openAiKey = $openAiEnv;
        }
    }

    public function setClient(Client $client): self
    {
        $this->client = $client;
        return $this;
    }

    public function setKeys(?string $geminiKey = null, ?string $openAiKey = null, ?string $astrologyApiToken = null): self
    {
        if ($geminiKey !== null) {
            $this->geminiKey = $geminiKey;
        }
        if ($openAiKey !== null) {
            $this->openAiKey = $openAiKey;
        }
        if ($astrologyApiToken !== null) {
            $this->astrologyApiToken = $astrologyApiToken;
        }
        return $this;
    }

    public function getLastResult(): ?array
    {
        return $this->lastResult;
    }

    /**
     * Generate an AI response with full metadata, token usage, finish reason, and error status.
     */
    public function ask(string $message, $astrologerId, $user = null, $customContext = null): array
    {
        $this->lastResult = null;
        $startTime = microtime(true);
        $birthData = $this->resolveUserBirthData($user, $customContext);
        $questionMeta = $this->classifyQuestion($message);
        $systemInstruction = $this->buildSystemInstruction($astrologerId, $questionMeta);
        $promptMessage = $this->buildPromptMessage($message, $birthData, $questionMeta);

        $lastErrorCode = 'NO_PROVIDER_CONFIGURED';
        $lastErrorMessage = 'No AI chat provider is currently available.';

        // AstrologyAPI is always tried first. Gemini/OpenAI may only answer as a fallback, never for chart or
        // calculation questions, and with an explicit instruction not to state chart details.
        $needsChartCalculation = $this->requiresChartCalculation($message);
        $astrologyApiErrorCode = null;
        $fallbackInstruction = $systemInstruction . "\n\nImportant: exact birth-chart calculations are not available for this reply. "
            . 'Do NOT state or guess planetary positions, degrees, houses, ascendant/lagna, rashi, nakshatra, dasha periods or any chart details. '
            . 'Give general guidance only, and say that a detailed chart-based reading is temporarily unavailable.';

        foreach ($this->resolveProviderOrder() as $provider) {
            if ($provider === 'astrologyapi') {
                if (empty($this->astrologyApiToken)) {
                    $astrologyApiErrorCode = 'ASTROLOGYAPI_NOT_CONFIGURED';
                    $lastErrorCode = $astrologyApiErrorCode;
                    $lastErrorMessage = 'AstrologyAPI access token is not configured.';
                    continue;
                }
                $res = $this->callAstrologyApiChat($message, $user, $birthData, $questionMeta);
                if ($res['ok']) {
                    $res['latency_ms'] = (int) round((microtime(true) - $startTime) * 1000);
                    $res['question_type'] = $questionMeta['type'];
                    $this->logUsage($res);
                    return $res;
                }
                $astrologyApiErrorCode = $res['error_code'] ?? 'PROVIDER_ERROR';
                $lastErrorCode = $res['error_code'] ?? $lastErrorCode;
                $lastErrorMessage = $res['error_message'] ?? $lastErrorMessage;
                if ($needsChartCalculation) {
                    break; // no other provider may answer a chart/calculation question
                }
            } elseif ($provider === 'gemini') {
                if (empty($this->geminiKey) || $needsChartCalculation) {
                    continue;
                }
                $res = $this->callGeminiWithFallback($promptMessage, $fallbackInstruction, $questionMeta);
                if ($res['ok']) {
                    $res['latency_ms'] = (int) round((microtime(true) - $startTime) * 1000);
                    $res['question_type'] = $questionMeta['type'];
                    $res['fallback'] = true;
                    $res['primary_provider_error'] = $astrologyApiErrorCode;
                    $this->logUsage($res);
                    return $res;
                }
                $lastErrorCode = $res['error_code'] ?? $lastErrorCode;
                $lastErrorMessage = $res['error_message'] ?? $lastErrorMessage;
            } elseif ($provider === 'openai') {
                if (empty($this->openAiKey) || $needsChartCalculation) {
                    continue;
                }
                $res = $this->callOpenAI($promptMessage, $fallbackInstruction, $questionMeta);
                if ($res['ok']) {
                    $res['latency_ms'] = (int) round((microtime(true) - $startTime) * 1000);
                    $res['question_type'] = $questionMeta['type'];
                    $res['fallback'] = true;
                    $res['primary_provider_error'] = $astrologyApiErrorCode;
                    $this->logUsage($res);
                    return $res;
                }
                $lastErrorCode = $res['error_code'] ?? $lastErrorCode;
                $lastErrorMessage = $res['error_message'] ?? $lastErrorMessage;
            }
        }

        $failure = [
            'ok' => false,
            'text' => null,
            'provider' => null,
            'model' => null,
            'finish_reason' => null,
            'is_complete' => false,
            'prompt_tokens' => null,
            'output_tokens' => null,
            'total_tokens' => null,
            'latency_ms' => (int) round((microtime(true) - $startTime) * 1000),
            'question_type' => $questionMeta['type'],
            'error_code' => $lastErrorCode,
            'error_message' => $lastErrorMessage,
        ];
        $this->logUsage($failure);

        return $failure;
    }

    /**
     * AstrologyAPI Wallet Access Token: astroAiApiKey, AstrologyApiToken, AstrologyApiKey, aiVisionApiKey
     * (systemflag), then the ASTROLOGY_API_KEY environment variable. The first non-empty trimmed value wins.
     * Never logged.
     */
    protected static function resolveAstrologyApiToken(): string
    {
        foreach (['astroAiApiKey', 'AstrologyApiToken', 'AstrologyApiKey', 'aiVisionApiKey'] as $name) {
            try {
                $value = trim((string) (SystemFlag::where('name', $name)->value('value') ?? ''));
            } catch (\Throwable $e) {
                $value = '';
            }
            if ($value !== '') {
                return $value;
            }
        }
        return trim((string) env('ASTROLOGY_API_KEY', ''));
    }

    /**
     * Provider order: AstrologyAPI is always first, for every question (greetings, follow-ups, all languages).
     * Gemini and OpenAI are only fallbacks, never primary, whatever the configuration says.
     */
    protected function resolveProviderOrder(): array
    {
        return ['astrologyapi', 'gemini', 'openai'];
    }

    /**
     * Questions whose answer depends on actual chart calculations. If AstrologyAPI cannot answer these, no other
     * provider is used, so no positions, houses, degrees, nakshatra, dasha or charts are ever invented.
     */
    public function requiresChartCalculation(string $message): bool
    {
        return (bool) (
            preg_match('/\b(charts?|kundli|kundali|kundly|horoscope|birth\s*chart|d-?1|d-?9|rashi|rasi|navamsh?a|lagna|ascendant|planets?|planetary|graha|houses?|bhava|nakshatra|nakshtra|dasha|mahadasha|antardasha|degrees?|transits?|moon\s*sign|sun\s*sign|zodiac)\b/i', $message)
            || preg_match('/(কুণ্ডলী|কুন্ডলী|কোষ্ঠী|ছক|চার্ট|লগ্ন|গ্রহ|নক্ষত্র|দশা|রাশি|নবাংশ|ভাব|ঘর|গোচর)/u', $message)
            || preg_match('/(कुंडली|कुण्डली|जन्मपत्री|जन्म\s*पत्रिका|चार्ट|लग्न|ग्रह|नक्षत्र|दशा|राशि|नवांश|भाव|गोचर)/u', $message)
        );
    }

    /**
     * Classify the incoming customer message to choose sensible output token limits
     * and avoid forcing a full horoscope report on greetings or short questions.
     */
    public function classifyQuestion(string $message): array
    {
        $trimmed = trim($message);
        $lower = mb_strtolower($trimmed);

        $isIntakeCard = (
            (stripos($message, 'Name:') !== false && stripos($message, 'Birth Date:') !== false)
            || stripos($message, 'Below are my details:') !== false
            || (stripos($message, 'Topic of Concern:') !== false && stripos($message, 'Birth') !== false)
        );
        $isGreetingWord = in_array($lower, ['hi', 'hello', 'hey', 'hii', 'namaste', 'pranam', 'nomoshkar', 'নমস্কার', 'হ্যালো'], true);

        $isBengali = (bool) preg_match('/[\x{0980}-\x{09FF}]/u', $message);
        $isHindi = (bool) preg_match('/[\x{0900}-\x{097F}]/u', $message);
        $language = $isBengali ? 'bn' : ($isHindi ? 'hi' : 'en');

        if ($isGreetingWord || ($isIntakeCard && mb_strlen($trimmed) < 350 && !preg_match('/\?|explain|detail|report|remedy|dasha|transit|কেন|কবে|বিস্তারিত/ui', $message))) {
            return [
                'type' => 'greeting',
                'max_tokens' => (int) config('ai.token_limits.greeting', 250),
                'language' => $language,
                'is_intake' => $isIntakeCard,
            ];
        }

        if (
            preg_match('/\b(detail|detailed|full|complete|report|horoscope|kundli|remedies|remedy|dasha|transit|analysis)\b/i', $message)
            || preg_match('/(বিস্তারিত|বিশ্লেষণ|প্রতিকার|উপায়|विस्तार|उपाय)/u', $message)
            || mb_strlen($trimmed) > 220
        ) {
            return [
                'type' => 'detailed',
                'max_tokens' => (int) config('ai.token_limits.detailed', 1600),
                'language' => $language,
                'is_intake' => $isIntakeCard,
            ];
        }

        return [
            'type' => 'short_qa',
            'max_tokens' => (int) config('ai.token_limits.short_qa', 650),
            'language' => $language,
            'is_intake' => $isIntakeCard,
        ];
    }

    protected function callAstrologyApiChat(string $message, $user, array $birthData, array $questionMeta): array
    {
        $userId = $user->id ?? (function_exists('authcheck') ? (authcheck()['id'] ?? 'guest') : 'guest');
        $sessionHash = substr(md5(($birthData['name'] ?? '') . ($birthData['year'] ?? '') . ($birthData['day'] ?? '')), 0, 8);
        $sessionId = 'astro_chat_' . $userId . '_' . $sessionHash;

        $lang = $questionMeta['language'] === 'en' ? 'en' : 'hi';
        $payload = [
            'language' => $lang,
            'name' => $birthData['name'],
            'day' => (int) $birthData['day'],
            'month' => (int) $birthData['month'],
            'year' => (int) $birthData['year'],
            'hour' => (int) $birthData['hour'],
            'min' => (int) $birthData['min'],
            'place' => $birthData['place'],
            'lat' => (string) $birthData['lat'],
            'lon' => (string) $birthData['lon'],
            'tzone' => (string) $birthData['tzone'],
            'gender' => strtolower((string) $birthData['gender']) === 'female' ? 'female' : 'male',
            'country' => $birthData['country'] ?: 'India',
            'ap' => 'KUNDLI',
            'sid' => $sessionId,
            'ep' => 'EXPERT',
            'ac' => 'VEDIC',
            'q' => $this->buildAstrologyApiQuery($message, $birthData, $questionMeta),
        ];

        try {
            $response = $this->client->post((string) config('ai.astrologyapi.endpoint', 'https://json-chat.astrologyapi.com/api/chat'), [
                'timeout' => (int) config('ai.astrologyapi.timeout', 30),
                'headers' => [
                    'x-astrologyapi-key' => $this->astrologyApiToken,
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ],
                'json' => $payload,
            ]);

            $data = json_decode((string) $response->getBody(), true);
            $text = trim((string) ($data['response'] ?? ''));
            if ($text === '') {
                return [
                    'ok' => false,
                    'provider' => 'astrologyapi',
                    'model' => 'astrologyapi-chat',
                    'error_code' => 'EMPTY_RESPONSE',
                    'error_message' => 'AstrologyAPI returned an empty response.',
                ];
            }

            return [
                'ok' => true,
                'text' => $text,
                'provider' => 'astrologyapi',
                'model' => 'astrologyapi-chat',
                'finish_reason' => 'STOP',
                'is_complete' => true,
                'prompt_tokens' => null,
                'output_tokens' => null,
                'total_tokens' => null,
            ];
        } catch (ConnectException $e) {
            Log::warning('AiChatService: AstrologyAPI timeout/connection error', ['error' => $e->getMessage()]);
            return [
                'ok' => false,
                'provider' => 'astrologyapi',
                'error_code' => 'PROVIDER_TIMEOUT',
                'error_message' => 'AstrologyAPI request timed out.',
            ];
        } catch (RequestException $e) {
            $status = $e->hasResponse() ? $e->getResponse()->getStatusCode() : 0;
            Log::warning('AiChatService: AstrologyAPI HTTP error', ['status' => $status]);
            return [
                'ok' => false,
                'provider' => 'astrologyapi',
                'error_code' => in_array($status, [401, 403], true) ? 'PROVIDER_UNAUTHORIZED' : 'PROVIDER_HTTP_ERROR',
                'error_message' => "AstrologyAPI returned status {$status}.",
            ];
        } catch (\Throwable $e) {
            Log::warning('AiChatService: AstrologyAPI unexpected error', ['error' => $e->getMessage()]);
            return [
                'ok' => false,
                'provider' => 'astrologyapi',
                'error_code' => 'PROVIDER_ERROR',
                'error_message' => 'AstrologyAPI failed.',
            ];
        }
    }

    protected function callGeminiWithFallback(string $message, string $systemInstruction, array $questionMeta): array
    {
        $models = config('ai.gemini.models', ['gemini-2.5-flash', 'gemini-2.0-flash', 'gemini-flash-latest']);
        $lastError = [
            'ok' => false,
            'provider' => 'gemini',
            'error_code' => 'PROVIDER_ERROR',
            'error_message' => 'Gemini request failed.',
        ];

        foreach ($models as $model) {
            $res = $this->callSingleGeminiModel((string) $model, $message, $systemInstruction, (int) $questionMeta['max_tokens']);
            if ($res['ok']) {
                // Safe continuation (max 1) only when truncated by MAX_TOKENS
                $maxContinuations = (int) config('ai.max_continuations', 1);
                if ($res['finish_reason'] === 'MAX_TOKENS' && $maxContinuations > 0 && !empty($res['text'])) {
                    $tail = mb_substr($res['text'], -240);
                    $contPrompt = "Original request: {$message}\n\n"
                        . "Continue seamlessly from the exact point where your previous answer stopped without repeating earlier sentences. "
                        . "Previous ending: \"{$tail}\"";
                    $contRes = $this->callSingleGeminiModel(
                        (string) $model,
                        $contPrompt,
                        $systemInstruction,
                        (int) config('ai.token_limits.continuation', 800)
                    );
                    if ($contRes['ok'] && !empty($contRes['text'])) {
                        $res['text'] = rtrim($res['text']) . "\n" . ltrim($contRes['text']);
                        $res['finish_reason'] = $contRes['finish_reason'];
                        $res['is_complete'] = ($contRes['finish_reason'] === 'STOP');
                        $res['prompt_tokens'] = $this->sumNullableTokens($res['prompt_tokens'], $contRes['prompt_tokens']);
                        $res['output_tokens'] = $this->sumNullableTokens($res['output_tokens'], $contRes['output_tokens']);
                        $res['total_tokens'] = $this->sumNullableTokens($res['total_tokens'], $contRes['total_tokens']);
                    }
                }
                return $res;
            }
            $lastError = $res;
        }

        return $lastError;
    }

    protected function callSingleGeminiModel(string $model, string $message, string $systemInstruction, int $maxOutputTokens): array
    {
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$this->geminiKey}";
        $payload = [
            'system_instruction' => [
                'parts' => [['text' => $systemInstruction]],
            ],
            'contents' => [
                ['parts' => [['text' => $message]]],
            ],
            'generationConfig' => [
                'temperature' => (float) config('ai.gemini.temperature', 0.65),
                'maxOutputTokens' => $maxOutputTokens,
                'thinkingConfig' => [
                    'thinkingBudget' => (int) config('ai.gemini.thinking_budget', 0),
                ],
            ],
        ];

        try {
            $response = $this->client->post($url, [
                'timeout' => (int) config('ai.gemini.timeout', 35),
                'headers' => ['Content-Type' => 'application/json'],
                'json' => $payload,
            ]);

            $data = json_decode((string) $response->getBody(), true);
            $candidate = $data['candidates'][0] ?? null;
            $finishReason = $candidate['finishReason'] ?? null;
            $parts = $candidate['content']['parts'] ?? [];

            $text = '';
            foreach ($parts as $p) {
                if (!empty($p['text']) && empty($p['thought'])) {
                    $text .= $p['text'];
                }
            }
            $text = trim($text);

            $usage = $data['usageMetadata'] ?? null;
            $promptTokens = isset($usage['promptTokenCount']) ? (int) $usage['promptTokenCount'] : null;
            $outputTokens = isset($usage['candidatesTokenCount']) ? (int) $usage['candidatesTokenCount'] : null;
            $totalTokens = isset($usage['totalTokenCount']) ? (int) $usage['totalTokenCount'] : null;

            if ($finishReason === 'SAFETY' && $text === '') {
                return [
                    'ok' => false,
                    'provider' => 'gemini',
                    'model' => $model,
                    'finish_reason' => 'SAFETY',
                    'prompt_tokens' => $promptTokens,
                    'output_tokens' => $outputTokens,
                    'total_tokens' => $totalTokens,
                    'error_code' => 'SAFETY_BLOCKED',
                    'error_message' => 'Response blocked by safety policy.',
                ];
            }

            if ($text === '') {
                return [
                    'ok' => false,
                    'provider' => 'gemini',
                    'model' => $model,
                    'finish_reason' => $finishReason,
                    'prompt_tokens' => $promptTokens,
                    'output_tokens' => $outputTokens,
                    'total_tokens' => $totalTokens,
                    'error_code' => 'EMPTY_RESPONSE',
                    'error_message' => 'Gemini returned an empty response.',
                ];
            }

            return [
                'ok' => true,
                'text' => $text,
                'provider' => 'gemini',
                'model' => $model,
                'finish_reason' => $finishReason ?: 'STOP',
                'is_complete' => ($finishReason === null || $finishReason === 'STOP'),
                'prompt_tokens' => $promptTokens,
                'output_tokens' => $outputTokens,
                'total_tokens' => $totalTokens,
            ];
        } catch (ConnectException $e) {
            Log::warning('AiChatService: Gemini timeout/connection error', ['model' => $model, 'error' => $e->getMessage()]);
            return [
                'ok' => false,
                'provider' => 'gemini',
                'model' => $model,
                'error_code' => 'PROVIDER_TIMEOUT',
                'error_message' => 'Gemini request timed out.',
            ];
        } catch (RequestException $e) {
            $status = $e->hasResponse() ? $e->getResponse()->getStatusCode() : 0;
            $code = ($status === 404 || $status === 400) ? 'INVALID_MODEL' : ($status === 401 || $status === 403 ? 'PROVIDER_UNAUTHORIZED' : 'PROVIDER_HTTP_ERROR');
            Log::warning('AiChatService: Gemini HTTP error', ['model' => $model, 'status' => $status, 'error_code' => $code]);
            return [
                'ok' => false,
                'provider' => 'gemini',
                'model' => $model,
                'error_code' => $code,
                'error_message' => "Gemini model {$model} returned status {$status}.",
            ];
        } catch (\Throwable $e) {
            Log::warning('AiChatService: Gemini unexpected error', ['model' => $model, 'error' => $e->getMessage()]);
            return [
                'ok' => false,
                'provider' => 'gemini',
                'model' => $model,
                'error_code' => 'PROVIDER_ERROR',
                'error_message' => 'Gemini request failed.',
            ];
        }
    }

    protected function callOpenAI(string $message, string $systemInstruction, array $questionMeta): array
    {
        $model = (string) config('ai.openai.model', 'gpt-4o-mini');
        try {
            $response = $this->client->post('https://api.openai.com/v1/chat/completions', [
                'timeout' => (int) config('ai.openai.timeout', 35),
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->openAiKey,
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'model' => $model,
                    'messages' => [
                        ['role' => 'system', 'content' => $systemInstruction],
                        ['role' => 'user', 'content' => $message],
                    ],
                    'max_tokens' => (int) $questionMeta['max_tokens'],
                    'temperature' => (float) config('ai.openai.temperature', 0.6),
                ],
            ]);

            $data = json_decode((string) $response->getBody(), true);
            $choice = $data['choices'][0] ?? null;
            $text = trim((string) ($choice['message']['content'] ?? ''));
            $finishReason = $choice['finish_reason'] ?? null;

            $usage = $data['usage'] ?? null;
            $promptTokens = isset($usage['prompt_tokens']) ? (int) $usage['prompt_tokens'] : null;
            $outputTokens = isset($usage['completion_tokens']) ? (int) $usage['completion_tokens'] : null;
            $totalTokens = isset($usage['total_tokens']) ? (int) $usage['total_tokens'] : null;

            if ($text === '') {
                return [
                    'ok' => false,
                    'provider' => 'openai',
                    'model' => $model,
                    'finish_reason' => $finishReason,
                    'prompt_tokens' => $promptTokens,
                    'output_tokens' => $outputTokens,
                    'total_tokens' => $totalTokens,
                    'error_code' => 'EMPTY_RESPONSE',
                    'error_message' => 'OpenAI returned an empty response.',
                ];
            }

            return [
                'ok' => true,
                'text' => $text,
                'provider' => 'openai',
                'model' => $model,
                'finish_reason' => $finishReason ?: 'stop',
                'is_complete' => ($finishReason === null || $finishReason === 'stop'),
                'prompt_tokens' => $promptTokens,
                'output_tokens' => $outputTokens,
                'total_tokens' => $totalTokens,
            ];
        } catch (ConnectException $e) {
            Log::warning('AiChatService: OpenAI timeout/connection error', ['model' => $model, 'error' => $e->getMessage()]);
            return [
                'ok' => false,
                'provider' => 'openai',
                'model' => $model,
                'error_code' => 'PROVIDER_TIMEOUT',
                'error_message' => 'OpenAI request timed out.',
            ];
        } catch (RequestException $e) {
            $status = $e->hasResponse() ? $e->getResponse()->getStatusCode() : 0;
            Log::warning('AiChatService: OpenAI HTTP error', ['model' => $model, 'status' => $status]);
            return [
                'ok' => false,
                'provider' => 'openai',
                'model' => $model,
                'error_code' => in_array($status, [401, 403], true) ? 'PROVIDER_UNAUTHORIZED' : 'PROVIDER_HTTP_ERROR',
                'error_message' => "OpenAI returned status {$status}.",
            ];
        } catch (\Throwable $e) {
            Log::warning('AiChatService: OpenAI unexpected error', ['model' => $model, 'error' => $e->getMessage()]);
            return [
                'ok' => false,
                'provider' => 'openai',
                'model' => $model,
                'error_code' => 'PROVIDER_ERROR',
                'error_message' => 'OpenAI request failed.',
            ];
        }
    }

    protected function sumNullableTokens(?int $a, ?int $b): ?int
    {
        if ($a === null && $b === null) {
            return null;
        }
        return ($a ?? 0) + ($b ?? 0);
    }

    protected function logUsage(array $res): void
    {
        $this->lastResult = $res;
        Log::info('AiChatService usage', [
            'ok' => $res['ok'],
            'provider' => $res['provider'] ?? null,
            'model' => $res['model'] ?? null,
            'question_type' => $res['question_type'] ?? null,
            'finish_reason' => $res['finish_reason'] ?? null,
            'is_complete' => $res['is_complete'] ?? false,
            'prompt_tokens' => $res['prompt_tokens'] ?? null,
            'output_tokens' => $res['output_tokens'] ?? null,
            'total_tokens' => $res['total_tokens'] ?? null,
            'latency_ms' => $res['latency_ms'] ?? null,
            'error_code' => $res['error_code'] ?? null,
        ]);
    }

    /**
     * AstrologyAPI question text, as before Phase A: the customer's context (marital status, occupation, topic,
     * partner) is prefixed to the question, and Bengali questions ask for a Bengali reply. Greetings and intake
     * cards are sent as typed (Phase A: short welcome instead of a full report).
     */
    protected function buildAstrologyApiQuery(string $message, array $birthData, array $questionMeta): string
    {
        if ($questionMeta['type'] === 'greeting') {
            return $message;
        }

        $contextParts = [];
        if (!empty($birthData['maritalStatus'])) {
            $contextParts[] = 'Marital Status: ' . $birthData['maritalStatus'];
        }
        if (!empty($birthData['occupation'])) {
            $contextParts[] = 'Occupation: ' . $birthData['occupation'];
        }
        if (!empty($birthData['topicOfConcern'])) {
            $contextParts[] = 'Topic of Concern: ' . $birthData['topicOfConcern'];
        }
        if (!empty($birthData['partnerName'])) {
            $partner = 'Partner: ' . $birthData['partnerName'];
            if (!empty($birthData['partnerBirthDate'])) $partner .= ' (DOB: ' . $birthData['partnerBirthDate'] . ')';
            if (!empty($birthData['partnerBirthPlace'])) $partner .= ' (POB: ' . $birthData['partnerBirthPlace'] . ')';
            $contextParts[] = $partner;
        }

        $query = $message;
        if (!empty($contextParts)) {
            $header = '[' . implode(' | ', $contextParts) . ']';
            if (strpos($query, $header) === false) {
                $query = $header . ' ' . $query;
            }
        }
        if (($questionMeta['language'] ?? null) === 'bn') {
            $query .= ' (Please answer in Bengali / বাংলায় উত্তর দিন)';
        }

        return $query;
    }

    protected function buildSystemInstruction($astrologerId, array $questionMeta): string
    {
        $astrologer = $astrologerId ? AiAstrologer::find($astrologerId) : null;
        $base = ($astrologer && !empty($astrologer->system_intruction))
            ? trim((string) $astrologer->system_intruction)
            : 'You are an experienced, empathetic Vedic astrologer. Provide personalized astrological guidance based on the user\'s birth details.';

        $lengthGuide = match ($questionMeta['type']) {
            'greeting' => 'Respond briefly and warmly in 2-3 sentences in the user\'s language, acknowledge their birth details/topic if provided, and ask how you can help with their specific question. Do NOT generate a full horoscope report.',
            'detailed' => 'Provide a structured, thorough astrological analysis addressing the user\'s request directly.',
            default => 'Answer the user\'s specific question concisely and directly in the user\'s language. Do NOT generate a full horoscope report or unsolicited remedies unless asked.',
        };

        return $base . "\n\nGuidelines: " . $lengthGuide;
    }

    protected function buildPromptMessage(string $message, array $birthData, array $questionMeta): string
    {
        $context = [];
        if (!empty($birthData['name'])) $context[] = "Name: {$birthData['name']}";
        if (!empty($birthData['day'])) $context[] = "DOB: {$birthData['day']}/{$birthData['month']}/{$birthData['year']}";
        if (isset($birthData['hour']) && $birthData['hour'] !== '') $context[] = sprintf('TOB: %02d:%02d', (int) $birthData['hour'], (int) ($birthData['min'] ?? 0)); // keeps 00:xx
        if (!empty($birthData['place'])) $context[] = "POB: {$birthData['place']}";
        if (!empty($birthData['maritalStatus'])) $context[] = "Marital Status: {$birthData['maritalStatus']}";
        if (!empty($birthData['occupation'])) $context[] = "Occupation: {$birthData['occupation']}";
        if (!empty($birthData['topicOfConcern'])) $context[] = "Topic: {$birthData['topicOfConcern']}";

        $prefix = !empty($context) ? ('[' . implode(', ', $context) . '] ') : '';

        if ($questionMeta['type'] === 'greeting') {
            return $prefix . 'User greeted or submitted intake details: "' . trim($message) . '". Welcome them briefly and ask what specific question they would like to explore.';
        }

        return $prefix . 'Question: ' . $message;
    }

    public function resolveUserBirthData($user, $customContext = null): array
    {
        if (!$user) {
            $user = Auth::guard('api')->user() ?? Auth::user();
        }

        $userId = $user->id ?? null;
        $intake = null;
        $kundali = null;

        if ($userId) {
            try {
                $intake = DB::table('intakeform')->where('userId', $userId)->latest()->first();
            } catch (\Throwable $e) {
                $intake = null;
            }
            try {
                $kundali = Kundali::where('user_id', $userId)->latest()->first();
            } catch (\Throwable $e) {
                $kundali = null;
            }
        }

        $ctx = is_array($customContext) ? (object) $customContext : $customContext;

        $name = $ctx->name ?? $intake->name ?? $user->name ?? $kundali->name ?? 'Guest User';
        $birthDate = $ctx->birthDate ?? $intake->birthDate ?? $user->birthDate ?? $kundali->birthDate ?? '2000-01-01';
        $birthTime = $ctx->birthTime ?? $intake->birthTime ?? $user->birthTime ?? $kundali->birthTime ?? '12:00';
        $place = $ctx->birthPlace ?? $intake->birthPlace ?? $user->birthPlace ?? $kundali->birthPlace ?? 'Kolkata, West Bengal, India';
        $lat = $ctx->latitude ?? $intake->latitude ?? $user->latitude ?? $kundali->latitude ?? '22.5726';
        $lon = $ctx->longitude ?? $intake->longitude ?? $user->longitude ?? $kundali->longitude ?? '88.3639';
        $timezone = $ctx->timezone ?? $intake->timezone ?? $user->timezone ?? $kundali->timezone ?? '5.5';
        $gender = $ctx->gender ?? $intake->gender ?? $user->gender ?? $kundali->gender ?? 'male';

        $day = 1; $month = 1; $year = 2000;
        $rawDate = trim((string) $birthDate);
        if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $rawDate, $m)) {
            $day = (int) $m[1]; $month = (int) $m[2]; $year = (int) $m[3];
        } elseif (preg_match('/^(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})$/', $rawDate, $m)) {
            $year = (int) $m[1]; $month = (int) $m[2]; $day = (int) $m[3];
        }

        $hour = 12; $min = 0;
        $rawTime = trim((string) $birthTime);
        if (stripos($rawTime, 'am') !== false || stripos($rawTime, 'pm') !== false) {
            $ts = strtotime($rawTime);
            if ($ts !== false) {
                $hour = (int) date('H', $ts); $min = (int) date('i', $ts);
            }
        } elseif (preg_match('/^(\d{1,2}):(\d{1,2})/', $rawTime, $m)) {
            $hour = (int) $m[1]; $min = (int) $m[2];
        }

        return [
            'name' => $name,
            'day' => $day,
            'month' => $month,
            'year' => $year,
            'hour' => $hour,
            'min' => $min,
            'place' => $place,
            'lat' => (string) ($lat ?: '22.5726'),
            'lon' => (string) ($lon ?: '88.3639'),
            'tzone' => (string) $timezone,
            'gender' => $gender,
            'country' => 'India',
            'maritalStatus' => $ctx->maritalStatus ?? $intake->maritalStatus ?? null,
            'occupation' => $ctx->occupation ?? $intake->occupation ?? null,
            'topicOfConcern' => $ctx->topicOfConcern ?? $intake->topicOfConcern ?? null,
            'partnerName' => $ctx->partnerName ?? $intake->partnerName ?? null,
            'partnerBirthDate' => $ctx->partnerBirthDate ?? $intake->partnerBirthDate ?? null,
            'partnerBirthTime' => $ctx->partnerBirthTime ?? $intake->partnerBirthTime ?? null,
            'partnerBirthPlace' => $ctx->partnerBirthPlace ?? $intake->partnerBirthPlace ?? null,
        ];
    }
}
