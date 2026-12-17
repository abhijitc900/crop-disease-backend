<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Thin HTTP wrapper around a vision-language model (Anthropic or Gemini).
 * It only knows how to send a prompt (optionally with one JPEG) and return
 * decoded JSON. All crop-disease logic lives in LeafVisionService.
 */
class VisionClient
{
    public function isEnabled(): bool
    {
        return (bool) config('ai.vision.enabled', true) && $this->apiKey() !== '';
    }

    public function provider(): string
    {
        $provider = strtolower((string) config('ai.vision.provider', 'anthropic'));

        return in_array($provider, ['anthropic', 'gemini'], true) ? $provider : 'anthropic';
    }

    /**
     * Send one prompt (and optionally one JPEG) and decode the JSON reply.
     *
     * @return array<string, mixed>
     */
    public function json(string $system, string $prompt, ?string $jpeg = null, int $maxTokens = 1500): array
    {
        if (! $this->isEnabled()) {
            throw new RuntimeException('AI vision is not configured. Set ANTHROPIC_API_KEY or GEMINI_API_KEY.');
        }

        $text = $this->provider() === 'gemini'
            ? $this->callGemini($system, $prompt, $jpeg, $maxTokens)
            : $this->callAnthropic($system, $prompt, $jpeg, $maxTokens);

        return $this->decodeJson($text);
    }

    private function apiKey(): string
    {
        return trim((string) config('ai.vision.'.$this->provider().'.key', ''));
    }

    private function callAnthropic(string $system, string $prompt, ?string $jpeg, int $maxTokens): string
    {
        $content = [];

        if ($jpeg !== null) {
            $content[] = [
                'type' => 'image',
                'source' => [
                    'type' => 'base64',
                    'media_type' => 'image/jpeg',
                    'data' => base64_encode($jpeg),
                ],
            ];
        }

        $content[] = ['type' => 'text', 'text' => $prompt];

        $response = Http::timeout((int) config('ai.vision.timeout', 45))
            ->withHeaders([
                'x-api-key' => $this->apiKey(),
                'anthropic-version' => (string) config('ai.vision.anthropic.version', '2023-06-01'),
            ])
            ->acceptJson()
            ->asJson()
            ->post('https://api.anthropic.com/v1/messages', [
                'model' => (string) config('ai.vision.anthropic.model'),
                'max_tokens' => $maxTokens,
                'system' => $system,
                'messages' => [['role' => 'user', 'content' => $content]],
            ]);

        if ($response->failed()) {
            throw new RuntimeException('Anthropic request failed ('.$response->status().'): '.Str::limit($response->body(), 300));
        }

        $text = collect((array) $response->json('content', []))
            ->where('type', 'text')
            ->pluck('text')
            ->implode('');

        if (trim($text) === '') {
            throw new RuntimeException('Anthropic returned an empty reply.');
        }

        return $text;
    }

    private function callGemini(string $system, string $prompt, ?string $jpeg, int $maxTokens): string
    {
        $parts = [];

        if ($jpeg !== null) {
            $parts[] = ['inlineData' => ['mimeType' => 'image/jpeg', 'data' => base64_encode($jpeg)]];
        }

        $parts[] = ['text' => $prompt];

        $model = (string) config('ai.vision.gemini.model');

        $response = Http::timeout((int) config('ai.vision.timeout', 45))
            ->withHeaders(['x-goog-api-key' => $this->apiKey()])
            ->acceptJson()
            ->asJson()
            ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
                'systemInstruction' => ['parts' => [['text' => $system]]],
                'contents' => [['role' => 'user', 'parts' => $parts]],
                'generationConfig' => [
                    'temperature' => 0,
                    'maxOutputTokens' => max($maxTokens, 4096),
                    'responseMimeType' => 'application/json',
                ],
            ]);

        if ($response->failed()) {
            throw new RuntimeException('Gemini request failed ('.$response->status().'): '.Str::limit($response->body(), 300));
        }

        $text = collect((array) $response->json('candidates.0.content.parts', []))
            ->reject(fn ($part) => is_array($part) && ($part['thought'] ?? false) === true)
            ->pluck('text')
            ->filter()
            ->implode('');

        if (trim($text) === '') {
            throw new RuntimeException('Gemini returned an empty reply.');
        }

        return $text;
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeJson(string $text): array
    {
        $start = strpos($text, '{');
        $end = strrpos($text, '}');

        if ($start === false || $end === false || $end <= $start) {
            throw new RuntimeException('The vision model did not return JSON.');
        }

        $decoded = json_decode(substr($text, $start, $end - $start + 1), true);

        if (! is_array($decoded)) {
            throw new RuntimeException('The vision model returned invalid JSON.');
        }

        return $decoded;
    }
}
