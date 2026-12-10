<?php

declare(strict_types=1);

namespace Tests\Unit\Services\RAG;

use App\Enums\LawEmbeddingSource;
use App\Models\Document;
use App\Models\LawEmbedding;
use App\Services\RAG\RagRetrievalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RagRetrievalServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'embeddings.provider' => 'qwen_cloud',
            'embeddings.dimensions' => 4,
            'embeddings.providers.qwen_cloud' => [
                'api_key' => 'test-qwen-key',
                'base_url' => 'https://dashscope-intl.aliyuncs.com/compatible-mode/v1',
                'model' => 'text-embedding-v3',
                'dimensions' => 4,
                'timeout_seconds' => 15,
                'send_dimensions' => true,
                'extra_headers' => [],
            ],
            'embeddings.rag.enabled' => true,
            'embeddings.rag.top_k' => 5,
            'embeddings.rag.min_similarity' => 0.70,
            'embeddings.rag.include_historical_versions' => true,
        ]);
    }

    public function test_retrieves_matching_current_and_historical_law_versions(): void
    {
        LawEmbedding::create([
            'law_identifier' => 'Ley 21.663',
            'canonical_code' => 'LEY-21663',
            'law_name' => 'Ley Marco de Ciberseguridad',
            'article_number' => 'Art. 5',
            'article_key' => 'ART-5',
            'content' => 'Establece obligaciones de reporte de incidentes de ciberseguridad ante la ANCI (versión vigente).',
            'content_hash' => hash('sha256', 'v2-2024'),
            'token_count' => 25,
            'version' => 2,
            'version_label' => 'Vigente 2024',
            'is_current' => true,
            'effective_from' => '2024-04-08',
            'source' => LawEmbeddingSource::LlmAutopopulated,
            'confidence_score' => 0.90,
            'embedding' => [0.95, 0.1, 0.0, 0.0],
        ]);

        LawEmbedding::create([
            'law_identifier' => 'Ley 19.628',
            'canonical_code' => 'LEY-19628',
            'law_name' => 'Protección de la Vida Privada',
            'article_number' => 'Art. 4',
            'article_key' => 'ART-4',
            'content' => 'Régimen de tratamiento de datos personales vigente en 2018 previo a reformas posteriores.',
            'content_hash' => hash('sha256', 'v1-2018'),
            'token_count' => 22,
            'version' => 1,
            'version_label' => 'Texto vigente en 2018',
            'is_current' => false,
            'effective_from' => '1999-08-28',
            'effective_until' => '2020-12-31',
            'source' => LawEmbeddingSource::LlmAutopopulated,
            'confidence_score' => 0.88,
            'embedding' => [0.92, 0.15, 0.0, 0.0],
        ]);

        Http::fake([
            'https://dashscope-intl.aliyuncs.com/compatible-mode/v1/embeddings' => Http::response([
                'data' => [
                    ['index' => 0, 'embedding' => [0.94, 0.12, 0.0, 0.0]],
                ],
            ]),
        ]);

        /** @var RagRetrievalService $service */
        $service = app(RagRetrievalService::class);

        $document = new Document(['original_filename' => 'politica_ciberseguridad_2018.pdf']);

        $context = $service->retrieveForDocument(
            'Este acuerdo fue suscrito bajo el texto vigente en 2018 de la Ley 19.628 y actualizado conforme a la Ley 21.663.',
            $document,
        );

        $this->assertFalse($context->isEmpty());
        $this->assertSame(2, $context->auditMetadata['retrieved_count']);
        $this->assertStringContainsString('MARCO NORMATIVO RECUPERADO DE BASE LEGAL (RAG', $context->promptBlock);
        $this->assertStringContainsString('Ley 21.663', $context->promptBlock);
        $this->assertStringContainsString('VERSIÓN HISTÓRICA / NO VIGENTE', $context->promptBlock);
    }

    public function test_degrades_gracefully_when_embedding_endpoint_fails(): void
    {
        Http::fake([
            'https://dashscope-intl.aliyuncs.com/compatible-mode/v1/embeddings' => Http::response(['error' => 'server error'], 500),
        ]);

        /** @var RagRetrievalService $service */
        $service = app(RagRetrievalService::class);
        $context = $service->retrieveForDocument('Contrato sujeto a la Ley 21.663.');

        $this->assertTrue($context->isEmpty());
        $this->assertSame('retrieval_error', $context->auditMetadata['reason']);
    }
}
