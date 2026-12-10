<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Embeddings;

use App\Services\Embeddings\OpenAiCompatibleEmbeddingService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OpenAiCompatibleEmbeddingServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'embeddings.provider' => 'qwen_cloud',
            'embeddings.model' => 'text-embedding-v3',
            'embeddings.dimensions' => 4,
            'embeddings.providers.qwen_cloud' => [
                'api_key' => 'test-qwen-embedding-key',
                'base_url' => 'https://dashscope-intl.aliyuncs.com/compatible-mode/v1',
                'model' => 'text-embedding-v3',
                'dimensions' => 4,
                'timeout_seconds' => 15,
                'send_dimensions' => true,
                'extra_headers' => [],
            ],
        ]);
    }

    public function test_generates_batch_embeddings_via_qwen_cloud(): void
    {
        Http::fake([
            'https://dashscope-intl.aliyuncs.com/compatible-mode/v1/embeddings' => Http::response([
                'data' => [
                    ['index' => 1, 'embedding' => [0.2, 0.3, 0.4, 0.5]],
                    ['index' => 0, 'embedding' => [0.1, 0.2, 0.3, 0.4]],
                ],
            ]),
        ]);

        $service = new OpenAiCompatibleEmbeddingService;
        $vectors = $service->embedBatch(['Ley 21.663', 'Código Civil']);

        $this->assertCount(2, $vectors);
        $this->assertSame([0.1, 0.2, 0.3, 0.4], $vectors[0]);
        $this->assertSame([0.2, 0.3, 0.4, 0.5], $vectors[1]);

        Http::assertSent(function ($request) {
            $body = $request->data();

            return $request->url() === 'https://dashscope-intl.aliyuncs.com/compatible-mode/v1/embeddings'
                && $request->hasHeader('Authorization', 'Bearer test-qwen-embedding-key')
                && $body['model'] === 'text-embedding-v3'
                && $body['dimensions'] === 4;
        });
    }

    public function test_throws_on_dimension_mismatch(): void
    {
        Http::fake([
            'https://dashscope-intl.aliyuncs.com/compatible-mode/v1/embeddings' => Http::response([
                'data' => [
                    ['index' => 0, 'embedding' => [0.1, 0.2]],
                ],
            ]),
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('dimension mismatch');

        (new OpenAiCompatibleEmbeddingService)->embed('Texto');
    }

    public function test_reports_unconfigured_when_api_key_is_empty(): void
    {
        config(['embeddings.providers.qwen_cloud.api_key' => '']);

        $service = new OpenAiCompatibleEmbeddingService;

        $this->assertFalse($service->isConfigured());

        $this->expectException(\RuntimeException::class);
        $service->embed('Texto');
    }
}
