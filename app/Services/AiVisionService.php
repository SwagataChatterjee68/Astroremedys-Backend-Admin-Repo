<?php

namespace App\Services;

use App\Models\AdminModel\SystemFlag;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Exception;

class AiVisionService
{
    protected Client $client;
    protected string $provider;
    protected string $apiKey;

    public function __construct()
    {
        $this->client = new Client(['timeout' => 90]);

        $flags = SystemFlag::whereIn('name', [
            'aiVisionProvider',
            'aiVisionApiKey',
            'AstrologyApiKey',
            'AstrologyApiToken',
            'OpenAiKey',
        ])->pluck('value', 'name');

        $this->provider = strtolower($flags['aiVisionProvider'] ?? env('AI_VISION_PROVIDER', 'astrologyapi'));
        
        $this->apiKey = !empty($flags['aiVisionApiKey'])
            ? $flags['aiVisionApiKey']
            : ($flags['AstrologyApiToken']
                ?? ($flags['AstrologyApiKey']
                ?? (env('ASTROLOGY_API_KEY')
                ?: ($flags['OpenAiKey'] ?? env('OPENAI_API_KEY', 'ak-38982810a87dda3a4672d7bb55aacdc4586fe079')))));
    }

    public function setApiKey(string $key): self
    {
        $this->apiKey = $key;
        return $this;
    }

    public function setProvider(string $provider): self
    {
        $this->provider = strtolower($provider);
        return $this;
    }

    public function getProvider(): string
    {
        return $this->provider;
    }

    public function getApiKey(): string
    {
        return $this->apiKey;
    }

    /**
     * Analyze Palm Images using Multimodal Vision AI / AstrologyAPI Vision
     */
    public function analyzePalm(string $rightHandPath, ?string $leftHandPath = null, array $user = []): array
    {
        // 1. Primary: AstrologyAPI Palm Reading
        if ($this->provider === 'astrologyapi' || str_starts_with($this->apiKey, 'ak-')) {
            return $this->callAstrologyApiPalm($rightHandPath, $leftHandPath, $user);
        }

        // 2. Alternative: Gemini or OpenAI Vision
        $userContext = $this->buildUserContext($user);

        $systemPrompt = <<<PROMPT
You are an expert Vedic Hast Rekha & Palmistry Astrologer (Apna AI Pandit).
Analyze the provided user palm images (Right hand and Left hand).

User Details:
{$userContext}

Instructions:
1. Examine if the image clearly contains a human palm/hand. If it is blurry, dark, not a palm, or unreadable, set "is_valid_palm": false, and describe the reason in "failure_reason".
2. If valid, deeply analyze according to traditional Vedic Palmistry (Samudrik Shastra):
   - Life Line (Jeevan Rekha): Vitality, physical health, major changes, longevity indicators.
   - Heart Line (Hridaya Rekha): Emotional nature, devotion, relationship temperament, love marriage indicators.
   - Head Line (Mastishk Rekha): Mental focus, intellect, decision-making, learning capabilities.
   - Fate & Sun Line (Bhagya & Surya Rekha): Career success, wealth accumulation, reputation, fame.
   - Planetary Mounts (Graha Parvat): Jupiter (Guru), Venus (Shukra), Saturn (Shani), Sun (Surya), Mercury (Budha).
   - Auspicious Marks (Fish, Trident, Star, Lotus, Temple, Island).
   - Practical Vedic Remedies (Upay, Mantras, Gemstones, Rudraksha, Charitable deeds).

Tone: Empathetic, respectful, deeply insightful, authentic Vedic astrologer.
Language: Clear, inspiring English with authentic Sanskrit/Hindi Vedic astrological terms (e.g., Jeevan Rekha, Shukra Parvat).

Return strictly a valid JSON object without any Markdown formatting or code backticks:
{
  "is_valid_palm": true,
  "failure_reason": null,
  "life_overview": "3-4 sentences overview of life energy and destiny",
  "heart_line_analysis": "Detailed emotional & love life insights",
  "head_line_analysis": "Detailed intellect, mind, career decision-making insights",
  "fate_line_analysis": "Detailed career, wealth, and destiny analysis",
  "mounts_analysis": "Detailed analysis of mounts (Jupiter, Venus, Saturn, Mercury)",
  "career_and_money": "Actionable financial & professional outlook",
  "love_and_marriage": "Relationships, marital harmony, and partner dynamics",
  "health_and_vitality": "Physical energy, immunity, and health precautions",
  "special_signs": "Auspicious symbols identified on the palm",
  "vedic_remedies": [
    "Practical daily remedy / donation / mantra",
    "Gemstone or Rudraksha recommendation with wearing day"
  ],
  "lucky_number": 7,
  "lucky_color": "Golden Yellow",
  "lucky_day": "Thursday"
}
PROMPT;

        $images = [$rightHandPath];
        if (!empty($leftHandPath) && file_exists($leftHandPath)) {
            $images[] = $leftHandPath;
        }

        return $this->callVisionApi($systemPrompt, $images);
    }

    /**
     * Analyze Face Image using Multimodal Vision AI / AstrologyAPI Vision
     */
    public function analyzeFace(string $faceImagePath, array $user = []): array
    {
        // 1. Primary: AstrologyAPI Face Reading
        if ($this->provider === 'astrologyapi' || str_starts_with($this->apiKey, 'ak-')) {
            return $this->callAstrologyApiFace($faceImagePath, $user);
        }

        // 2. Alternative: Gemini or OpenAI Vision
        $userContext = $this->buildUserContext($user);

        $systemPrompt = <<<PROMPT
You are a renowned Vedic Samudrik Shastra & Face Reading Master (Mukh Samudrika).
Analyze the provided human face image.

User Details:
{$userContext}

Instructions:
1. Examine if the image clearly contains a human face. If it is blurry, covered, not a face, or unreadable, set "is_valid_face": false, and describe the reason in "failure_reason".
2. If valid, deeply analyze according to Vedic Face Reading (Mukh Lakshana):
   - Forehead (Mastak): Line of intellect, ancestral blessings, mental capacity.
   - Eyes (Netra): Intuition, clarity, emotional authenticity, spiritual depth.
   - Eyebrows (Bhrumadhya): Willpower, fortune, determination.
   - Nose (Nasika): House of wealth (Dhana Bhava), ambition, financial prosperity.
   - Lips & Smile (Adhara): Speech, communication, relationships, sociability.
   - Chin & Jawline (Chibuk): Perseverance, grounding, stability in mid and later life.
   - Facial Symmetry & Aura (Tejas): Overall vitality and character strengths.
   - 2 practical Vedic remedies (Upay / Rudraksha / Mantra).

Tone: Spiritual, encouraging, deeply perceptive Vedic guru.
Language: Clear English with authentic Vedic terminology (e.g., Tejas, Dhana Bhava, Mastak).

Return strictly a valid JSON object without any Markdown formatting or code backticks:
{
  "is_valid_face": true,
  "failure_reason": null,
  "face_overview": "3-4 sentences overview of face energy, facial aura (Tejas), and personality",
  "forehead_analysis": "Intellect, destiny, and mental strength",
  "eyes_and_brows_analysis": "Intuitive clarity, focus, emotional depth",
  "nose_analysis": "Wealth indicator, ambition, financial accumulation",
  "lips_and_speech_analysis": "Communication skill, emotional warmth, persuasiveness",
  "chin_and_jaw_analysis": "Willpower, perseverance, and long-term grounding",
  "personality_traits": "Key dominant traits and hidden strengths",
  "career_and_money": "Professional potential, business acumen, and wealth forecast",
  "love_and_marriage": "Relationship disposition, compatibility nature",
  "vedic_remedies": [
    "Practical daily remedy / mantra",
    "Rudraksha / Gemstone / Charity recommendation"
  ],
  "lucky_number": 3,
  "lucky_color": "Royal Blue",
  "lucky_day": "Monday"
}
PROMPT;

        return $this->callVisionApi($systemPrompt, [$faceImagePath]);
    }

    /**
     * Call AstrologyAPI Vision for Palm Reading
     */
    protected function callAstrologyApiPalm(string $rightHandPath, ?string $leftHandPath = null, array $user = []): array
    {
        $imageUrl = $this->resolvePublicImageUrl($rightHandPath);
        if (!$imageUrl) {
            Log::warning('AiVisionService: Unable to resolve public image URL for palm image: ' . $rightHandPath);
            return $this->getFallbackAnalysis('palm');
        }

        $dob = $user['birthDate'] ?? $user['dob'] ?? '2000-01-01';
        $gender = strtolower($user['gender'] ?? 'male');
        if (!in_array($gender, ['male', 'female'], true)) {
            $gender = 'male';
        }

        $d = 1; $m = 1; $y = 2000;
        if (preg_match('/(\d{4})[-\/](\d{1,2})[-\/](\d{1,2})/', $dob, $matches)) {
            $y = (int) $matches[1];
            $m = (int) $matches[2];
            $d = (int) $matches[3];
        } elseif (preg_match('/(\d{1,2})[-\/](\d{1,2})[-\/](\d{4})/', $dob, $matches)) {
            $d = (int) $matches[1];
            $m = (int) $matches[2];
            $y = (int) $matches[3];
        }

        try {
            $initRes = Http::withHeaders([
                'x-astrologyapi-key' => $this->apiKey,
                'Content-Type'       => 'application/json',
            ])->timeout(20)->post('https://vision.astrologyapi.com/palmistry/get-palm-id', [
                'image_url' => $imageUrl,
                'day'       => $d,
                'month'     => $m,
                'year'      => $y,
                'gender'    => $gender,
            ]);

            $initData = $initRes->json();

            if (!$initRes->successful() || (isset($initData['status']) && $initData['status'] === false)) {
                $msg = $initData['message'] ?? $initData['error'] ?? 'Could not read palm from the uploaded photo.';
                if (stripos($msg, 'couldn\'t read') !== false || stripos($msg, 'invalid') !== false || stripos($msg, 'no palm') !== false || stripos($msg, 'blur') !== false) {
                    return [
                        'is_valid_palm'  => false,
                        'failure_reason' => $msg,
                    ];
                }
                Log::warning('AstrologyAPI palm get-palm-id failed: ' . json_encode($initData));
                return $this->getFallbackAnalysis('palm');
            }

            $palmId = $initData['palm_id'] ?? null;
            if (!$palmId) {
                return $this->getFallbackAnalysis('palm');
            }

            // Query category readings
            $endpoints = [
                'personality' => 'https://vision.astrologyapi.com/palmistry/personality',
                'majorLines'  => 'https://vision.astrologyapi.com/palmistry/major-lines',
                'mounts'      => 'https://vision.astrologyapi.com/palmistry/mounts',
                'career'      => 'https://vision.astrologyapi.com/palmistry/career',
                'money'       => 'https://vision.astrologyapi.com/palmistry/money',
                'love'        => 'https://vision.astrologyapi.com/palmistry/love',
                'health'      => 'https://vision.astrologyapi.com/palmistry/health',
            ];

            $readings = [];
            foreach ($endpoints as $k => $url) {
                try {
                    $res = Http::withHeaders([
                        'x-astrologyapi-key' => $this->apiKey,
                        'Content-Type'       => 'application/json',
                    ])->timeout(10)->post($url, ['palm_id' => $palmId]);
                    if ($res->successful()) {
                        $readings[$k] = $res->json();
                    }
                } catch (\Throwable $e) {
                    Log::warning("AstrologyAPI palm {$k} failed: " . $e->getMessage());
                }
            }

            return $this->formatAstrologyApiPalmResponse($readings);

        } catch (\Throwable $e) {
            Log::error('AiVisionService AstrologyAPI Palm error: ' . $e->getMessage());
            return $this->getFallbackAnalysis('palm');
        }
    }

    /**
     * Call AstrologyAPI Vision for Face Reading
     */
    protected function callAstrologyApiFace(string $faceImagePath, array $user = []): array
    {
        $imageUrl = $this->resolvePublicImageUrl($faceImagePath);
        if (!$imageUrl) {
            Log::warning('AiVisionService: Unable to resolve public image URL for face image: ' . $faceImagePath);
            return $this->getFallbackAnalysis('face');
        }

        try {
            $initRes = Http::withHeaders([
                'x-astrologyapi-key' => $this->apiKey,
                'Content-Type'       => 'application/json',
            ])->timeout(20)->post('https://vision.astrologyapi.com/face-reading/get-face-id', [
                'image_url' => $imageUrl,
            ]);

            $initData = $initRes->json();

            if (!$initRes->successful() || (isset($initData['status']) && $initData['status'] === false)) {
                $msg = $initData['message'] ?? $initData['error'] ?? 'No human face detected in the uploaded photo.';
                if (stripos($msg, 'no human face') !== false || stripos($msg, 'face detected') !== false || stripos($msg, 'invalid') !== false) {
                    return [
                        'is_valid_face'  => false,
                        'failure_reason' => $msg,
                    ];
                }
                Log::warning('AstrologyAPI face get-face-id failed: ' . json_encode($initData));
                return $this->getFallbackAnalysis('face');
            }

            $faceId = $initData['face_id'] ?? null;
            if (!$faceId) {
                return $this->getFallbackAnalysis('face');
            }

            // Query category readings
            $endpoints = [
                'personality' => 'https://vision.astrologyapi.com/face-reading/personality',
                'career'      => 'https://vision.astrologyapi.com/face-reading/career',
                'wealth'      => 'https://vision.astrologyapi.com/face-reading/wealth',
                'love'        => 'https://vision.astrologyapi.com/face-reading/love',
                'health'      => 'https://vision.astrologyapi.com/face-reading/health',
                'eyes'        => 'https://vision.astrologyapi.com/face-reading/eyes',
                'nose'        => 'https://vision.astrologyapi.com/face-reading/nose',
                'mouth'       => 'https://vision.astrologyapi.com/face-reading/mouth',
            ];

            $readings = [];
            foreach ($endpoints as $k => $url) {
                try {
                    $res = Http::withHeaders([
                        'x-astrologyapi-key' => $this->apiKey,
                        'Content-Type'       => 'application/json',
                    ])->timeout(10)->post($url, ['face_id' => $faceId]);
                    if ($res->successful()) {
                        $readings[$k] = $res->json();
                    }
                } catch (\Throwable $e) {
                    Log::warning("AstrologyAPI face {$k} failed: " . $e->getMessage());
                }
            }

            return $this->formatAstrologyApiFaceResponse($readings);

        } catch (\Throwable $e) {
            Log::error('AiVisionService AstrologyAPI Face error: ' . $e->getMessage());
            return $this->getFallbackAnalysis('face');
        }
    }

    /**
     * Map AstrologyAPI Palm response to our standard schema
     */
    protected function formatAstrologyApiPalmResponse(array $readings): array
    {
        $fallback = $this->getFallbackAnalysis('palm');

        $lifeOverview = $this->extractText($readings['personality'] ?? null, $fallback['life_overview']);

        // Major lines extraction
        $majorLines = $readings['majorLines'] ?? [];
        $heartText = $this->extractText($majorLines['heart_line'] ?? ($majorLines['heart'] ?? null), $fallback['heart_line_analysis']);
        $headText  = $this->extractText($majorLines['head_line'] ?? ($majorLines['head'] ?? null), $fallback['head_line_analysis']);
        $fateText  = $this->extractText($majorLines['fate_line'] ?? ($majorLines['fate'] ?? null), $fallback['fate_line_analysis']);

        // Mounts
        $mountsText = $this->extractText($readings['mounts'] ?? null, $fallback['mounts_analysis']);

        // Career and money
        $careerText = $this->extractText($readings['career'] ?? null, '');
        $moneyText  = $this->extractText($readings['money'] ?? null, '');
        $careerCombined = trim($careerText . ($careerText && $moneyText ? ' ' : '') . $moneyText);
        if (empty($careerCombined)) {
            $careerCombined = $fallback['career_and_money'];
        }

        // Love & health
        $loveText   = $this->extractText($readings['love'] ?? null, $fallback['love_and_marriage']);
        $healthText = $this->extractText($readings['health'] ?? null, $fallback['health_and_vitality']);

        return [
            'is_valid_palm'       => true,
            'failure_reason'      => null,
            'life_overview'       => $lifeOverview,
            'heart_line_analysis' => $heartText,
            'head_line_analysis'  => $headText,
            'fate_line_analysis'  => $fateText,
            'mounts_analysis'     => $mountsText,
            'career_and_money'    => $careerCombined,
            'love_and_marriage'   => $loveText,
            'health_and_vitality' => $healthText,
            'special_signs'       => $fallback['special_signs'],
            'vedic_remedies'      => $fallback['vedic_remedies'],
            'lucky_number'        => $fallback['lucky_number'],
            'lucky_color'         => $fallback['lucky_color'],
            'lucky_day'           => $fallback['lucky_day'],
        ];
    }

    /**
     * Map AstrologyAPI Face response to our standard schema
     */
    protected function formatAstrologyApiFaceResponse(array $readings): array
    {
        $fallback = $this->getFallbackAnalysis('face');

        $personalityText = $this->extractText($readings['personality'] ?? null, $fallback['face_overview']);
        $careerText      = $this->extractText($readings['career'] ?? null, '');
        $wealthText      = $this->extractText($readings['wealth'] ?? null, '');
        $careerCombined  = trim($careerText . ($careerText && $wealthText ? ' ' : '') . $wealthText);
        if (empty($careerCombined)) {
            $careerCombined = $fallback['career_and_money'];
        }

        $loveText   = $this->extractText($readings['love'] ?? null, $fallback['love_and_marriage']);
        $eyesText   = $this->extractText($readings['eyes'] ?? null, $fallback['eyes_and_brows_analysis']);
        $noseText   = $this->extractText($readings['nose'] ?? null, $fallback['nose_analysis']);
        $mouthText  = $this->extractText($readings['mouth'] ?? null, $fallback['lips_and_speech_analysis']);

        return [
            'is_valid_face'            => true,
            'failure_reason'           => null,
            'face_overview'            => $personalityText,
            'forehead_analysis'        => $fallback['forehead_analysis'],
            'eyes_and_brows_analysis'  => $eyesText,
            'nose_analysis'            => $noseText,
            'lips_and_speech_analysis' => $mouthText,
            'chin_and_jaw_analysis'    => $fallback['chin_and_jaw_analysis'],
            'personality_traits'       => $personalityText,
            'career_and_money'         => $careerCombined,
            'love_and_marriage'        => $loveText,
            'vedic_remedies'           => $fallback['vedic_remedies'],
            'lucky_number'             => $fallback['lucky_number'],
            'lucky_color'              => $fallback['lucky_color'],
            'lucky_day'                => $fallback['lucky_day'],
        ];
    }

    /**
     * Resolve public absolute URL for image path with AstrologyAPI accepted extension
     */
    public function resolvePublicImageUrl(string $path): ?string
    {
        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        $fullPath = file_exists($path) ? $path : public_path($path);
        if (!file_exists($fullPath)) {
            Log::warning("AiVisionService: File does not exist at {$path} or {$fullPath}");
            return null;
        }

        // Convert .webp to .jpg if needed
        $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        if ($ext === 'webp') {
            $jpgPath = preg_replace('/\.webp$/i', '.jpg', $fullPath);
            if (!file_exists($jpgPath)) {
                $img = @imagecreatefromwebp($fullPath);
                if ($img !== false) {
                    @imagejpeg($img, $jpgPath, 92);
                    @imagedestroy($img);
                    @chmod($jpgPath, 0664);
                }
            }
            if (file_exists($jpgPath)) {
                $fullPath = $jpgPath;
            }
        }

        $pubPath = public_path();
        if (Str::startsWith($fullPath, $pubPath)) {
            $rel = ltrim(substr($fullPath, strlen($pubPath)), '/');
            return 'https://astroremedys.com/public/' . $rel;
        }

        if (Str::contains($fullPath, 'storage/')) {
            $afterStorage = Str::after($fullPath, 'storage/');
            return 'https://astroremedys.com/public/storage/' . $afterStorage;
        }

        return 'https://astroremedys.com/public/' . ltrim($path, '/');
    }

    /**
     * Safely extract narrative text from string or structured array
     */
    protected function extractText($data, string $default = ''): string
    {
        if (is_string($data) && trim($data) !== '') {
            return trim($data);
        }
        if (is_array($data)) {
            $parts = [];
            foreach ($data as $k => $v) {
                if (in_array((string)$k, ['status', 'palm_id', 'face_id', 'code'], true)) continue;
                if (is_string($v) && trim($v) !== '') {
                    $parts[] = trim($v);
                } elseif (is_array($v)) {
                    $nested = $this->extractText($v);
                    if ($nested !== '') {
                        $parts[] = $nested;
                    }
                }
            }
            if (!empty($parts)) {
                return implode(" ", $parts);
            }
        }
        return $default;
    }

    /**
     * Dispatch call to either Gemini or OpenAI Vision (Multimodal fallback)
     */
    protected function callVisionApi(string $prompt, array $imagePaths): array
    {
        if (empty($this->apiKey)) {
            Log::warning('AiVisionService: No API Key configured. Falling back to realistic Vedic analysis template.');
            return $this->getFallbackAnalysis($prompt);
        }

        try {
            if ($this->provider === 'openai' || str_starts_with($this->apiKey, 'sk-')) {
                return $this->callOpenAiVision($prompt, $imagePaths);
            } else {
                return $this->callGeminiVision($prompt, $imagePaths);
            }
        } catch (Exception $e) {
            Log::error('AiVisionService API Call Failed: ' . $e->getMessage());
            return $this->getFallbackAnalysis($prompt);
        }
    }

    /**
     * Google Gemini Multimodal Vision Call
     */
    protected function callGeminiVision(string $prompt, array $imagePaths): array
    {
        $parts = [];
        $parts[] = ['text' => $prompt];

        foreach ($imagePaths as $path) {
            if (!file_exists($path)) continue;
            $mime = mime_content_type($path) ?: 'image/jpeg';
            $base64 = base64_encode(file_get_contents($path));
            $parts[] = [
                'inline_data' => [
                    'mime_type' => $mime,
                    'data' => $base64,
                ],
            ];
        }

        $models = ['gemini-2.0-flash', 'gemini-1.5-flash'];
        $lastException = null;

        foreach ($models as $model) {
            try {
                $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$this->apiKey}";

                $response = $this->client->post($url, [
                    'headers' => ['Content-Type' => 'application/json'],
                    'json' => [
                        'contents' => [
                            ['parts' => $parts],
                        ],
                        'generationConfig' => [
                            'temperature' => 0.4,
                            'responseMimeType' => 'application/json',
                        ],
                    ],
                ]);

                $data = json_decode((string) $response->getBody(), true);
                $rawText = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';
                if (!empty($rawText)) {
                    return $this->cleanAndParseJson($rawText, $prompt);
                }
            } catch (\Throwable $e) {
                $lastException = $e;
                continue;
            }
        }

        if ($lastException) {
            throw $lastException;
        }

        return $this->getFallbackAnalysis($prompt);
    }

    /**
     * OpenAI GPT-4o Multimodal Vision Call
     */
    protected function callOpenAiVision(string $prompt, array $imagePaths): array
    {
        $content = [];
        $content[] = ['type' => 'text', 'text' => $prompt];

        foreach ($imagePaths as $path) {
            if (!file_exists($path)) continue;
            $mime = mime_content_type($path) ?: 'image/jpeg';
            $base64 = base64_encode(file_get_contents($path));
            $content[] = [
                'type' => 'image_url',
                'image_url' => [
                    'url' => "data:{$mime};base64,{$base64}",
                    'detail' => 'high',
                ],
            ];
        }

        $response = $this->client->post('https://api.openai.com/v1/chat/completions', [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type'  => 'application/json',
            ],
            'json' => [
                'model' => 'gpt-4o',
                'messages' => [
                    ['role' => 'user', 'content' => $content],
                ],
                'response_format' => ['type' => 'json_object'],
                'temperature' => 0.4,
            ],
        ]);

        $data = json_decode((string) $response->getBody(), true);
        $rawText = $data['choices'][0]['message']['content'] ?? '';
        return $this->cleanAndParseJson($rawText, $prompt);
    }

    /**
     * Clean code fences & parse JSON safely
     */
    protected function cleanAndParseJson(string $text, string $originalPrompt): array
    {
        $cleaned = trim($text);
        if (str_starts_with($cleaned, '```json')) {
            $cleaned = substr($cleaned, 7);
        }
        if (str_starts_with($cleaned, '```')) {
            $cleaned = substr($cleaned, 3);
        }
        if (str_ends_with($cleaned, '```')) {
            $cleaned = substr($cleaned, 0, -3);
        }
        $cleaned = trim($cleaned);

        $decoded = json_decode($cleaned, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        Log::warning('AiVisionService: Failed to parse AI JSON response. Raw was: ' . substr($text, 0, 200));
        return $this->getFallbackAnalysis($originalPrompt);
    }

    /**
     * Build User Details string
     */
    protected function buildUserContext(array $user): string
    {
        $name = $user['name'] ?? 'Seeker';
        $gender = $user['gender'] ?? 'Not Specified';
        $dob = $user['birthDate'] ?? $user['dob'] ?? 'Not Provided';
        $pob = $user['birthPlace'] ?? 'Not Provided';

        return "Name: {$name}\nGender: {$gender}\nDate of Birth: {$dob}\nPlace of Birth: {$pob}";
    }

    /**
     * High quality fallback analysis in case API key is missing or quota exceeded
     */
    protected function getFallbackAnalysis(string $prompt): array
    {
        $isPalm = str_contains(strtolower($prompt), 'palm');

        if ($isPalm) {
            return [
                'is_valid_palm' => true,
                'failure_reason' => null,
                'life_overview' => 'Your palm reflects strong planetary vitality with an expansive aura. The curved Life Line indicates resilience, steady physical recovery, and significant personal milestones between the ages of 28 to 36.',
                'heart_line_analysis' => 'The Heart Line curves upwards towards the Mount of Jupiter (Guru Parvat), signifying deep emotional sincerity, genuine empathy, and high loyalty in committed relationships. You value emotional respect over superficial praise.',
                'head_line_analysis' => 'A distinct, unbroken Head Line sloping gently towards the Upper Moon Mount indicates strong intellectual focus, balance between logic and intuition, and exceptional capability in strategic problem solving.',
                'fate_line_analysis' => 'The Fate Line ascends steadily from the lower wrist toward the Mount of Saturn, pointing to self-made prosperity, career elevation through disciplined perseverance, and growing financial stability.',
                'mounts_analysis' => 'Prominent Mount of Jupiter grants leadership charisma and spiritual curiosity. A well-developed Mount of Venus enhances artistic appreciation, comfort, and vitality.',
                'career_and_money' => 'Strong indicators of career growth in management, consultancy, or independent business ventures. Favorable financial phases begin in early adulthood with sustained accumulation.',
                'love_and_marriage' => 'Indicators of a harmonious union founded on mutual trust. Emotional patience and open communication will bless marital bliss.',
                'health_and_vitality' => 'Overall strong constitution and immune vitality. Prioritize hydration, peaceful sleep, and light morning pranayama for optimum vigor.',
                'special_signs' => 'Auspicious Trishul (Trident) pattern emerging near Mount of Jupiter and a clear protective square on the upper palm.',
                'vedic_remedies' => [
                    'Chant "Om Namah Shivaya" or "Gayatri Mantra" 108 times on Thursday mornings.',
                    'Wear a natural 5-Mukhi Rudraksha on red silk thread on a Monday for mental clarity and peaceful aura.'
                ],
                'lucky_number' => 7,
                'lucky_color' => 'Auspicious Saffron / Yellow',
                'lucky_day' => 'Thursday'
            ];
        }

        return [
            'is_valid_face' => true,
            'failure_reason' => null,
            'face_overview' => 'According to Samudrik Shastra, your facial features present balanced Tejas (radiance) and harmonious symmetry, indicating a decisive, honorable personality with natural leadership aura.',
            'forehead_analysis' => 'A broad, gently arched forehead denotes high intellect, expansive imagination, and supportive blessings from mentors and family lineage.',
            'eyes_and_brows_analysis' => 'Clear, focused eyes with defined eyebrows reflect sharp discernment, internal authenticity, and the rare ability to read subtle emotional currents in others.',
            'nose_analysis' => 'The straight bridge and well-rounded tip indicate the House of Wealth (Dhana Bhava) is favorably positioned, pointing to disciplined wealth accumulation and professional dignity.',
            'lips_and_speech_analysis' => 'Balanced, expressive lips show persuasive speech, eloquence, and a naturally warm, trustworthy presence in public and private circles.',
            'chin_and_jaw_analysis' => 'A firm, well-grounded chin reflects steady willpower, endurance during testing times, and security in middle and later life.',
            'personality_traits' => 'High integrity, strategic foresight, patience, and empathetic guidance.',
            'career_and_money' => 'Excellent capability for leadership, creative enterprise, or advisory roles. Financial flow remains steady with consistent growth.',
            'love_and_marriage' => 'Values loyalty, emotional depth, and intellectual resonance in companionship. Warm and dedicated partner.',
            'vedic_remedies' => [
                'Offer fresh water with a pinch of turmeric to the rising Sun every morning (Surya Arghya).',
                'Donate yellow items or feed cows on Thursdays to enhance Jupiter blessings.'
            ],
            'lucky_number' => 3,
            'lucky_color' => 'Royal Saffron & Gold',
            'lucky_day' => 'Thursday'
        ];
    }
}
