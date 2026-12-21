<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Stichoza\GoogleTranslate\GoogleTranslate;
use Illuminate\Support\Facades\Cache;

class TranslateResponse
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        // Only process successful JSON responses
        if ($response->isSuccessful() && $response->headers->get('Content-Type') == 'application/json') {
            $user = auth('api')->user();
            $targetLang = $user ? $user->appLanguage : $request->header('appLanguage', 'en');

            if ($targetLang && $targetLang !== 'en') {
                $content = json_decode($response->getContent(), true);
                if (is_array($content)) {
                    $translatedContent = $this->translateArray($content, $targetLang);
                    $response->setContent(json_encode($translatedContent));
                }
            }
        }

        return $response;
    }

    private function translateArray($array, $targetLang)
    {
        // Define which keys should be translated
        $translatableKeys = [
            'message', 'name', 'categoryName', 'title', 'description', 
            'about', 'expertise', 'language', 'skill', 'displayName',
            'subCategoryName'
        ];

        foreach ($array as $key => $value) {
            if (is_array($value)) {
                $array[$key] = $this->translateArray($value, $targetLang);
            } elseif (is_string($value) && in_array($key, $translatableKeys, true)) {
                $array[$key] = $this->translateText($value, $targetLang);
            }
        }
        return $array;
    }

    private function translateText($text, $targetLang)
    {
        if (empty(trim($text))) {
            return $text;
        }

        // Generate a cache key
        $cacheKey = 'trans_' . md5($text . '_' . $targetLang);

        return Cache::rememberForever($cacheKey, function () use ($text, $targetLang) {
            try {
                $tr = new GoogleTranslate();
                $tr->setSource('en'); 
                $tr->setTarget($targetLang);
                return $tr->translate($text);
            } catch (\Exception $e) {
                // If translation fails (e.g., rate limit), return original text
                return $text;
            }
        });
    }
}
