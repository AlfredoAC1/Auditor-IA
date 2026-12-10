<?php

declare(strict_types=1);

namespace App\Services\Embeddings;

use App\Contracts\Embeddings\EmbeddingServiceInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Embedding service targeting OpenAI-compatible /embeddings endpoints
 * (Qwen Cloud DashScope, OpenAI, Azure OpenAI).
 */
final class OpenAiCompatibleEmbeddingService implements EmbeddingServiceInterface
{
    public function embed(string $text): array
    {
        $vectors = $this->embedBatch([$text]);

        return $vectors[0];
    }

    public function embedBatch(array $texts): array
    {
        if ($texts === []) {
            return [];
        }

        $cfg = $this->resolveProviderConfig();
        $apiKey = trim((string) ($cfg['api_key'] ?? ''));
        $baseUrl = rtrim((string) ($cfg['base_url'] ?? ''), '/');
        $model = $this->modelName();
        $dimensions = $this->dimensions();
        $timeout = (int) ($cfg['timeout_seconds'] ?? 30);

        if ($apiKey === '' || $baseUrl === '') {
            throw new \RuntimeException(
                "Embedding provider [{$this->providerKey()}] is not configured. Check QWEN_API_KEY / EMBEDDING_* env vars."
            );
        }

        $payload = [
            'model' => $model,
            'input' => array_values($texts),
            'encoding_format' => 'float',
        ];

        if ((bool) ($cfg['send_dimensions'] ?? true)) {
            $payload['dimensions'] = $dimensions;
        }

        $headers = array_merge([
            'Authorization' => "Bearer {$apiKey}",
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ], (array) ($cfg['extra_headers'] ?? []));

        $endpoint = "{$baseUrl}/embeddings";
        $startTime = microtime(true);

        $response = Http::timeout($timeout)
            ->withHeaders($headers)
            ->post($endpoint, $payload);

        $elapsedMs = (int) ((microtime(true) - $startTime) * 1000);

        if ($response->failed()) {
            Log::warning('Embedding API request failed.', [
                'provider' => $this->providerKey(),
                'model' => $model,
                'status' => $response->status(),
                'elapsed_ms' => $elapsedMs,
                'error' => mb_substr($response->body(), 0, 300),
            ]);

            throw new \RuntimeException(
                "Embedding provider [{$this->providerKey()}] returned HTTP {$response->status()}."
            );
        }

        $data = $response->json('data');

        if (! is_array($data) || count($data) !== count($texts)) {
            throw new \RuntimeException(
                "Embedding provider [{$this->providerKey()}] returned unexpected embedding count."
            );
        }

        // Preserve input order using the OpenAI response `index` field when present
        usort($data, fn (array $a, array $b): int => ((int) ($a['index'] ?? 0)) <=> ((int) ($b['index'] ?? 0)));

        $vectors = [];
        foreach ($data as $item) {
            $rawVector = $item['embedding'] ?? null;

            if (! is_array($rawVector) || count($rawVector) !== $dimensions) {
                $actualCount = is_array($rawVector) ? count($rawVector) : 0;
                throw new \RuntimeException(
                    "Embedding dimension mismatch: expected {$dimensions}, got {$actualCount}."
                );
            }

            $vectors[] = array_values(array_map('floatval', $rawVector));
        }

        Log::debug('Embedding batch generated.', [
            'provider' => $this->providerKey(),
            'model' => $model,
            'count' => count($vectors),
            'elapsed_ms' => $elapsedMs,
        ]);

        return $vectors;
    }

    public function modelName(): string
    {
        $cfg = $this->resolveProviderConfig();

        return (string) ($cfg['model'] ?? config('embeddings.model', 'text-embedding-v3'));
    }

    public function dimensions(): int
    {
        $cfg = $this->resolveProviderConfig();

        return (int) ($cfg['dimensions'] ?? config('embeddings.dimensions', 1536));
    }

    public function isConfigured(): bool
    {
        $cfg = $this->resolveProviderConfig();

        return trim((string) ($cfg['api_key'] ?? '')) !== ''
            && trim((string) ($cfg['base_url'] ?? '')) !== '';
    }

    private function providerKey(): string
    {
        return (string) config('embeddings.provider', 'qwen_cloud');
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveProviderConfig(): array
    {
        $provider = $this->providerKey();
        $providers = (array) config('embeddings.providers', []);

        if (isset($providers[$provider]) && is_array($providers[$provider])) {
            return $providers[$provider];
        }

        if ($provider === 'openai' && is_array(config('embeddings.openai'))) {
            return (array) config('embeddings.openai');
        }

        return [];
    }
}
