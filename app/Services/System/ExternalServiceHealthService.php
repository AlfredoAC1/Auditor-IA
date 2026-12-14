<?php

declare(strict_types=1);

namespace App\Services\System;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Verifies connectivity and configuration for external API services and PostgreSQL/pgvector.
 */
final class ExternalServiceHealthService
{
    /**
     * @return array<string, array{configured: bool, connected: bool, message: string, details?: array<string, mixed>}>
     */
    public function checkAll(): array
    {
        return [
            'database' => $this->checkDatabase(),
            'cerebras' => $this->checkCerebras(),
            'qwen_cloud' => $this->checkQwenCloud(),
            'groq' => $this->checkGroq(),
            'nvidia_nim' => $this->checkNvidiaNim(),
            'unstructured' => $this->checkUnstructured(),
        ];
    }

    /**
     * @return array{configured: bool, connected: bool, message: string, details?: array<string, mixed>}
     */
    public function checkDatabase(): array
    {
        $driver = DB::connection()->getDriverName();

        try {
            DB::select('SELECT 1');

            $pgvectorAvailable = false;
            if ($driver === 'pgsql') {
                $pgvectorAvailable = DB::selectOne("SELECT 1 FROM pg_extension WHERE extname = 'vector'") !== null;
            }

            return [
                'configured' => true,
                'connected' => $driver !== 'pgsql' || $pgvectorAvailable,
                'message' => match (true) {
                    $driver !== 'pgsql' => "Base de datos [{$driver}] conectada.",
                    $pgvectorAvailable => 'PostgreSQL conectado con extensión pgvector activa.',
                    default => 'PostgreSQL conectado, pero la extensión pgvector no está habilitada.',
                },
                'details' => [
                    'driver' => $driver,
                    'pgvector' => $pgvectorAvailable,
                ],
            ];
        } catch (\Throwable $exception) {
            Log::warning('Database connectivity check failed.', [
                'driver' => $driver,
                'error' => $exception->getMessage(),
            ]);

            return [
                'configured' => true,
                'connected' => false,
                'message' => 'No se pudo conectar a la base de datos: '.$exception->getMessage(),
                'details' => ['driver' => $driver],
            ];
        }
    }

    /**
     * @return array{configured: bool, connected: bool, message: string, details?: array<string, mixed>}
     */
    public function checkCerebras(): array
    {
        $config = (array) config('llm.providers.cerebras', []);

        return $this->checkOpenAiCompatibleProvider(
            label: 'Cerebras',
            envKeyName: 'CEREBRAS_API_KEY',
            apiKey: trim((string) ($config['api_key'] ?? '')),
            baseUrl: rtrim((string) ($config['base_url'] ?? 'https://api.cerebras.ai/v1'), '/'),
            model: (string) ($config['model'] ?? 'gpt-oss-20b'),
        );
    }

    /**
     * @return array{configured: bool, connected: bool, message: string, details?: array<string, mixed>}
     */
    public function checkQwenCloud(): array
    {
        $config = (array) config('llm.providers.qwen_cloud', []);

        return $this->checkOpenAiCompatibleProvider(
            label: 'Qwen Cloud',
            envKeyName: 'QWEN_API_KEY',
            apiKey: trim((string) ($config['api_key'] ?? '')),
            baseUrl: rtrim((string) ($config['base_url'] ?? 'https://dashscope-intl.aliyuncs.com/compatible-mode/v1'), '/'),
            model: (string) ($config['model'] ?? 'qwen3-max'),
        );
    }

    /**
     * @return array{configured: bool, connected: bool, message: string, details?: array<string, mixed>}
     */
    public function checkGroq(): array
    {
        $config = (array) config('llm.providers.groq', []);

        return $this->checkOpenAiCompatibleProvider(
            label: 'Groq',
            envKeyName: 'GROQ_API_KEY',
            apiKey: trim((string) ($config['api_key'] ?? '')),
            baseUrl: rtrim((string) ($config['base_url'] ?? 'https://api.groq.com/openai/v1'), '/'),
            model: (string) ($config['model'] ?? 'llama-3.3-70b-versatile'),
        );
    }

    /**
     * @return array{configured: bool, connected: bool, message: string, details?: array<string, mixed>}
     */
    public function checkNvidiaNim(): array
    {
        $config = (array) config('llm.providers.nvidia_nim', []);
        $rpm = (int) ($config['rate_limit_rpm'] ?? 40);

        return $this->checkOpenAiCompatibleProvider(
            label: 'NVIDIA NIM',
            envKeyName: 'NVIDIA_NIM_API_KEY',
            apiKey: trim((string) ($config['api_key'] ?? '')),
            baseUrl: rtrim((string) ($config['base_url'] ?? 'https://integrate.api.nvidia.com/v1'), '/'),
            model: (string) ($config['model'] ?? 'meta/llama-3.3-70b-instruct'),
            extraHeaders: ['Accept' => 'application/json'],
            extraDetails: ['rate_limit_rpm' => $rpm],
            connectedSuffix: " (Límite: {$rpm} RPM)",
        );
    }

    /**
     * @return array{configured: bool, connected: bool, message: string, details?: array<string, mixed>}
     */
    public function checkUnstructured(): array
    {
        $apiUrl = trim((string) config('documents.unstructured.api_url', ''));
        $apiKey = trim((string) config('documents.unstructured.api_key', ''));

        if ($apiUrl === '') {
            return [
                'configured' => false,
                'connected' => false,
                'message' => 'UNSTRUCTURED_API_URL no está configurada.',
            ];
        }

        if ($apiKey === '') {
            return [
                'configured' => false,
                'connected' => false,
                'message' => 'UNSTRUCTURED_API_KEY no está configurada.',
                'details' => ['api_url' => $apiUrl],
            ];
        }

        try {
            $response = Http::timeout(15)
                ->withoutRedirecting()
                ->withHeaders([
                    'unstructured-api-key' => $apiKey,
                    'Accept' => 'application/json',
                ])
                ->get($this->resolveUnstructuredHealthUrl($apiUrl));

            if ($response->status() === 401 || $response->status() === 403) {
                return [
                    'configured' => true,
                    'connected' => false,
                    'message' => 'Unstructured rechazó la API key (HTTP '.$response->status().').',
                    'details' => ['api_url' => $apiUrl],
                ];
            }

            // Any HTTP response means the host is reachable (404/405 are acceptable for probes).
            if ($response->status() >= 500) {
                return [
                    'configured' => true,
                    'connected' => false,
                    'message' => 'Unstructured respondió con error del servidor (HTTP '.$response->status().').',
                    'details' => ['api_url' => $apiUrl],
                ];
            }

            return [
                'configured' => true,
                'connected' => true,
                'message' => 'Unstructured configurado y accesible.',
                'details' => [
                    'api_url' => $apiUrl,
                    'probe_status' => $response->status(),
                ],
            ];
        } catch (\Throwable $exception) {
            Log::warning('Unstructured connectivity check failed.', [
                'error' => $exception->getMessage(),
            ]);

            return [
                'configured' => true,
                'connected' => false,
                'message' => 'No se pudo conectar con Unstructured: '.$exception->getMessage(),
                'details' => ['api_url' => $apiUrl],
            ];
        }
    }

    /**
     * Probe an OpenAI-compatible `/models` endpoint uniformly.
     *
     * @param  array<string, string>  $extraHeaders
     * @param  array<string, mixed>  $extraDetails
     * @return array{configured: bool, connected: bool, message: string, details?: array<string, mixed>}
     */
    private function checkOpenAiCompatibleProvider(
        string $label,
        string $envKeyName,
        string $apiKey,
        string $baseUrl,
        string $model,
        array $extraHeaders = [],
        array $extraDetails = [],
        string $connectedSuffix = '',
    ): array {
        if ($apiKey === '') {
            return [
                'configured' => false,
                'connected' => false,
                'message' => "{$envKeyName} no está configurada.",
            ];
        }

        try {
            $response = Http::timeout(15)
                ->withHeaders(array_merge([
                    'Authorization' => "Bearer {$apiKey}",
                ], $extraHeaders))
                ->get("{$baseUrl}/models");

            if ($response->failed()) {
                return [
                    'configured' => true,
                    'connected' => false,
                    'message' => "{$label} respondió con estado HTTP {$response->status()}.",
                    'details' => array_merge([
                        'model' => $model,
                        'status' => $response->status(),
                    ], $extraDetails),
                ];
            }

            $models = collect($response->json('data', []))
                ->pluck('id')
                ->filter()
                ->values()
                ->all();

            $modelAvailable = in_array($model, $models, true);

            return [
                'configured' => true,
                'connected' => true,
                'message' => $modelAvailable
                    ? "{$label} conectado. Modelo [{$model}] disponible{$connectedSuffix}."
                    : "{$label} conectado, pero el modelo [{$model}] no aparece en la lista.",
                'details' => array_merge([
                    'model' => $model,
                    'model_available' => $modelAvailable,
                    'models_count' => count($models),
                ], $extraDetails),
            ];
        } catch (\Throwable $exception) {
            Log::warning("{$label} connectivity check failed.", [
                'error' => $exception->getMessage(),
            ]);

            return [
                'configured' => true,
                'connected' => false,
                'message' => "No se pudo conectar con {$label}: ".$exception->getMessage(),
                'details' => array_merge(['model' => $model], $extraDetails),
            ];
        }
    }

    private function resolveUnstructuredHealthUrl(string $apiUrl): string
    {
        $parsed = parse_url($apiUrl);

        if (! is_array($parsed) || ! isset($parsed['scheme'], $parsed['host'])) {
            return $apiUrl;
        }

        $base = $parsed['scheme'].'://'.$parsed['host'];

        if (isset($parsed['port'])) {
            $base .= ':'.$parsed['port'];
        }

        // Legacy partition API has no dedicated health endpoint; probe the service root.
        if (str_contains($apiUrl, '/general/v0/general')) {
            $path = $parsed['path'] ?? '';
            $basePath = str_replace('/general/v0/general', '', $path);

            return $base.($basePath !== '' ? $basePath : '');
        }

        return $base.'/healthcheck';
    }
}
