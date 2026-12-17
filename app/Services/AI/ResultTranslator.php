<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Translates English result text into the user's language with the same AI
 * model, and caches every translation so each text is translated only once.
 *
 * It never throws. When AI is not configured, or a call fails, callers get
 * null / the original English text back and the app keeps working.
 */
class ResultTranslator
{
    public function __construct(private readonly VisionClient $client) {}

    /**
     * Translate a nested array of strings (keys and structure are preserved).
     *
     * @param  array<int|string, mixed>  $payload
     * @return array<int|string, mixed>|null null when no translation is available
     */
    public function translate(array $payload, string $locale): ?array
    {
        $locale = strtolower($locale);

        if ($locale === 'en' || $payload === [] || ! $this->client->isEnabled()) {
            return null;
        }

        $hash = sha1($locale.json_encode($payload, JSON_UNESCAPED_UNICODE));
        $cacheKey = 'ai-translation:'.$hash;
        $failKey = 'ai-translation-failed:'.$hash;

        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        // Do not hammer the API when it is down or rate-limited.
        if (Cache::has($failKey)) {
            return null;
        }

        try {
            $translated = $this->client->json(
                $this->systemPrompt($locale),
                json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                null,
                4000
            );
        } catch (Throwable $exception) {
            Log::warning('AI translation failed: '.$exception->getMessage());
            Cache::put($failKey, true, 60);

            return null;
        }

        if (! $this->sameShape($payload, $translated)) {
            Log::warning('AI translation changed the JSON structure and was discarded.');
            Cache::put($failKey, true, 60);

            return null;
        }

        Cache::forever($cacheKey, $translated);

        return $translated;
    }

    /**
     * Translate a flat list of strings and return an english => translated map.
     * Strings that could not be translated map to themselves.
     *
     * @param  list<string>  $strings
     * @return array<string, string>
     */
    public function map(array $strings, string $locale): array
    {
        $unique = array_values(array_unique(array_filter(
            array_map('strval', $strings),
            static fn (string $text) => trim($text) !== ''
        )));

        if ($unique === []) {
            return [];
        }

        $map = array_combine($unique, $unique);

        $translated = $this->translate(['strings' => $unique], $locale);

        if ($translated !== null && isset($translated['strings']) && is_array($translated['strings'])) {
            foreach ($unique as $index => $english) {
                if (isset($translated['strings'][$index]) && is_string($translated['strings'][$index])) {
                    $map[$english] = $translated['strings'][$index];
                }
            }
        }

        return $map;
    }

    private function systemPrompt(string $locale): string
    {
        $name = (string) config('locales.names.'.$locale, $locale);

        return <<<PROMPT
You translate short agricultural advice for farmers in India from English into {$name} (language code "{$locale}").
Input is a JSON object. Return ONLY a JSON object with exactly the same keys and exactly the same array lengths, with every string value translated.
Rules: use simple, natural, farmer-friendly wording in the native script; keep numbers, units, percentages and chemical or brand names as they are; do not add, remove, merge or reorder items; no markdown and no commentary.
PROMPT;
    }

    private function sameShape(mixed $original, mixed $candidate): bool
    {
        if (is_array($original)) {
            if (! is_array($candidate) || count($original) !== count($candidate)) {
                return false;
            }

            foreach ($original as $key => $value) {
                if (! array_key_exists($key, $candidate) || ! $this->sameShape($value, $candidate[$key])) {
                    return false;
                }
            }

            return true;
        }

        return is_string($original) ? is_string($candidate) : true;
    }
}
