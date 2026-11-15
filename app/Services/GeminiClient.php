<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Thin wrapper around the Google Gemini API (generateContent).
 *
 * Every AI feature (admin assistant, alumni support chat, yearbook writer) goes
 * through here. When the primary model is overloaded or out of free quota the
 * request is retried once on the fallback model. Returns null on any failure
 * so callers can use their own canned replies.
 */
class GeminiClient
{
    private const ENDPOINT = 'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent';

    private static function cooldownKey(string $model): string
    {
        return "gemini:cooldown:{$model}";
    }

    public function configured(): bool
    {
        return (string) config('services.gemini.key') !== '';
    }

    /**
     * @param string $system   System instruction.
     * @param array  $messages [['role' => 'user'|'assistant', 'content' => '...'], ...]
     * @param array  $options  max_tokens, temperature, json (bool), timeout (seconds)
     */
    public function chat(string $system, array $messages, array $options = []): ?string
    {
        if (!$this->configured()) {
            return null;
        }

        $models = array_values(array_unique(array_filter([
            config('services.gemini.model'),
            config('services.gemini.fallback_model'),
        ])));

        // A model that was just busy is skipped for a few minutes, so people are
        // not kept waiting on it request after request.
        if (count($models) > 1) {
            $models = array_values(array_filter($models, fn($m) => !Cache::has(self::cooldownKey($m))))
                ?: [end($models)];
        }

        $timeout = $options['timeout'] ?? 30;

        foreach ($models as $i => $model) {
            $isLast = $i === count($models) - 1;
            // Don't let a busy primary model eat the whole wait: give it a share
            // of the time and leave the rest to the fallback.
            $wait   = $isLast ? $timeout : max(8, (int) round($timeout * 0.5));
            $result = $this->request($model, $system, $messages, $options, $wait);
            if ($result['text'] !== null) {
                return $result['text'];
            }
            // Only a busy, rate-limited or timed-out model is worth retrying elsewhere.
            if ($isLast || !in_array($result['status'], [0, 429, 500, 502, 503, 504], true)) {
                break;
            }
            Cache::put(self::cooldownKey($model), true, now()->addMinutes(5));
            Log::info("Gemini ({$model}) is busy; using the fallback model for the next 5 minutes.");
        }

        return null;
    }

    /** @return array{text: ?string, status: int} */
    private function request(string $model, string $system, array $messages, array $options, int $timeout): array
    {
        $contents = [];
        foreach ($messages as $m) {
            $text = trim((string) ($m['content'] ?? ''));
            if ($text === '') {
                continue;
            }
            $role = ($m['role'] ?? 'user') === 'assistant' ? 'model' : 'user';

            // Gemini wants alternating turns; merge consecutive messages of one role.
            $last = array_key_last($contents);
            if ($last !== null && $contents[$last]['role'] === $role) {
                $contents[$last]['parts'][0]['text'] .= "\n\n" . $text;
            } else {
                $contents[] = ['role' => $role, 'parts' => [['text' => $text]]];
            }
        }
        if (!$contents || $contents[0]['role'] !== 'user') {
            array_unshift($contents, ['role' => 'user', 'parts' => [['text' => '(conversation start)']]]);
        }

        $generation = [
            'maxOutputTokens' => $options['max_tokens'] ?? 800,
            'temperature'     => $options['temperature'] ?? 0.7,
        ];
        // Keep the model's hidden reasoning from eating the reply's token budget.
        $generation['thinkingConfig'] = str_starts_with($model, 'gemini-2.')
            ? ['thinkingBudget' => str_contains($model, 'pro') ? 128 : 0]
            : ['thinkingLevel' => 'low'];
        if (!empty($options['json'])) {
            $generation['responseMimeType'] = 'application/json';
        }

        try {
            $response = Http::withHeaders(['x-goog-api-key' => config('services.gemini.key')])
                ->timeout($timeout)
                ->post(sprintf(self::ENDPOINT, $model), [
                    'systemInstruction' => ['parts' => [['text' => $system]]],
                    'contents'          => $contents,
                    'generationConfig'  => $generation,
                ]);
        } catch (\Throwable $e) {
            Log::error("Gemini ({$model}) request failed: " . $e->getMessage());
            return ['text' => null, 'status' => 0];
        }

        if (!$response->successful()) {
            Log::error("Gemini ({$model}) HTTP {$response->status()}: " . mb_substr($response->body(), 0, 500));
            return ['text' => null, 'status' => $response->status()];
        }

        $text = collect($response->json('candidates.0.content.parts', []))
            ->reject(fn($p) => !empty($p['thought']))
            ->pluck('text')->implode('');
        $text = trim($text);

        if ($text === '') {
            Log::warning("Gemini ({$model}) returned no text; finish reason: " . $response->json('candidates.0.finishReason'));
            return ['text' => null, 'status' => 200];
        }

        return ['text' => $text, 'status' => 200];
    }
}
