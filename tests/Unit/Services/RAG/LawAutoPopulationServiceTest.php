<?php

declare(strict_types=1);

namespace Tests\Unit\Services\RAG;

use App\Enums\AnalysisType;
use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Enums\LawDeduplicationAction;
use App\Enums\UserRole;
use App\Models\Document;
use App\Models\DocumentAnalysis;
use App\Models\LawEmbedding;
use App\Models\Organization;
use App\Models\User;
use App\Services\RAG\LawAutoPopulationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class LawAutoPopulationServiceTest extends TestCase
{
    use RefreshDatabase;

    private Organization $org;

    private User $user;

    private Document $document;

    protected function setUp(): void
    {
        parent::setUp();

        // Prevent observer auto-dispatch during isolated service unit tests
        Queue::fake();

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
            'embeddings.auto_populate.enabled' => true,
            'embeddings.auto_populate.min_analysis_confidence' => 0.80,
            'embeddings.auto_populate.min_item_confidence' => 0.80,
            'embeddings.auto_populate.dedup_similarity_threshold' => 0.92,
            'embeddings.auto_populate.allowed_providers' => ['cerebras', 'qwen_cloud'],
        ]);

        $this->org = Organization::create([
            'name' => 'Test Legal Org',
            'slug' => 'test-legal-org',
            'is_active' => true,
        ]);

        $this->user = User::create([
            'name' => 'Legal Reviewer',
            'email' => 'reviewer@auditor-ia.test',
            'password' => bcrypt('Password123!'),
            'role' => UserRole::User,
            'organization_id' => $this->org->id,
        ]);

        $this->document = Document::create([
            'organization_id' => $this->org->id,
            'uploaded_by' => $this->user->id,
            'original_filename' => 'contrato_test.pdf',
            'stored_filename' => 'uuid.pdf',
            'storage_path' => 'tenants/1/uuid.pdf',
            'disk' => 'local',
            'mime_type' => 'application/pdf',
            'file_size_bytes' => 1024,
            'file_hash' => hash('sha256', 'dummy'),
            'status' => DocumentStatus::Processed,
            'document_type' => DocumentType::Contract,
        ]);
    }

    public function test_skips_analysis_below_confidence_threshold(): void
    {
        $analysis = $this->createAnalysis(
            confidenceScore: 0.60,
            provider: 'cerebras',
            refs: [$this->sampleLawRef()],
        );

        /** @var LawAutoPopulationService $service */
        $service = app(LawAutoPopulationService::class);
        $results = $service->populateFromAnalysis($analysis);

        $this->assertSame([], $results);
        $this->assertSame(0, LawEmbedding::count());
    }

    public function test_populates_high_confidence_free_and_pro_analyses_and_deduplicates(): void
    {
        // First call from Free tier (cerebras) with high confidence -> inserts v1
        Http::fake([
            'https://dashscope-intl.aliyuncs.com/compatible-mode/v1/embeddings' => Http::sequence()
                ->push(['data' => [['index' => 0, 'embedding' => [0.9, 0.1, 0.0, 0.0]]]])
                ->push(['data' => [['index' => 0, 'embedding' => [0.905, 0.095, 0.0, 0.0]]]]),
        ]);

        $analysisFree = $this->createAnalysis(
            confidenceScore: 0.85,
            provider: 'cerebras',
            refs: [$this->sampleLawRef()],
        );

        /** @var LawAutoPopulationService $service */
        $service = app(LawAutoPopulationService::class);
        $firstResults = $service->populateFromAnalysis($analysisFree);

        $this->assertCount(1, $firstResults);
        $this->assertSame(LawDeduplicationAction::CreatedNewLaw, $firstResults[0]->action);
        $this->assertSame(1, LawEmbedding::count());

        $stored = LawEmbedding::firstOrFail();
        $this->assertSame('LEY-21663', $stored->canonical_code);
        $this->assertSame(1, $stored->version);
        $this->assertTrue($stored->is_current);

        // Second call from Pro tier (qwen_cloud) with slightly paraphrased text (different hash, >0.99 cosine similarity)
        $paraphrasedRef = $this->sampleLawRef([
            'resumen_normativo' => 'La Ley 21.663 Marco sobre Ciberseguridad obliga a las instituciones calificadas a reportar incidentes significativos ante la ANCI dentro de los plazos legales.',
        ]);

        $analysisPro = $this->createAnalysis(
            confidenceScore: 0.90,
            provider: 'qwen_cloud',
            refs: [$paraphrasedRef],
        );

        $secondResults = $service->populateFromAnalysis($analysisPro);

        $this->assertCount(1, $secondResults);
        $this->assertSame(LawDeduplicationAction::SkippedSemanticDuplicate, $secondResults[0]->action);
        $this->assertSame($stored->id, $secondResults[0]->matchedEmbeddingId);
        // Must NOT create a duplicate embedding
        $this->assertSame(1, LawEmbedding::count());
    }

    public function test_stores_historical_and_reformed_versions_as_separate_records(): void
    {
        Http::fake([
            'https://dashscope-intl.aliyuncs.com/compatible-mode/v1/embeddings' => Http::sequence()
                ->push(['data' => [['index' => 0, 'embedding' => [1.0, 0.0, 0.0, 0.0]]]])
                ->push(['data' => [['index' => 0, 'embedding' => [0.2, 0.8, 0.0, 0.0]]]])
                ->push(['data' => [['index' => 0, 'embedding' => [0.0, 0.1, 0.9, 0.0]]]]),
        ]);

        /** @var LawAutoPopulationService $service */
        $service = app(LawAutoPopulationService::class);

        // 1. Current version (v1)
        $analysisCurrent = $this->createAnalysis(0.90, 'qwen_cloud', [
            $this->sampleLawRef([
                'identificador_ley' => 'Ley 19.628',
                'nombre_ley' => 'Protección de Datos Personales',
                'articulo' => 'Art. 4',
                'version_ley' => 'Vigente 2024',
                'fecha_vigencia_desde' => '2024-01-01',
                'fecha_vigencia_hasta' => null,
                'es_version_vigente' => true,
                'resumen_normativo' => 'Regula el tratamiento lícito de datos personales con consentimiento informado y bases de licitud vigentes.',
            ]),
        ]);
        $service->populateFromAnalysis($analysisCurrent);

        // 2. Historical version referenced by an older 2018 contract (must NOT overwrite is_current=true of v1)
        $analysisHistorical = $this->createAnalysis(0.88, 'cerebras', [
            $this->sampleLawRef([
                'identificador_ley' => 'Ley 19.628',
                'nombre_ley' => 'Protección de Datos Personales',
                'articulo' => 'Art. 4',
                'version_ley' => 'Texto Pre-Reforma 2018',
                'fecha_vigencia_desde' => '1999-08-28',
                'fecha_vigencia_hasta' => '2020-12-31',
                'es_version_vigente' => false,
                'resumen_normativo' => 'Versión histórica de 2018 que exigía autorización escrita o legal expresa sin las nuevas excepciones contractuales.',
            ]),
        ]);
        $histResults = $service->populateFromAnalysis($analysisHistorical);

        $this->assertSame(LawDeduplicationAction::CreatedHistoricalVersion, $histResults[0]->action);
        $this->assertSame(2, LawEmbedding::forCanonicalCode('LEY-19628')->count());

        $v1 = LawEmbedding::forCanonicalCode('LEY-19628')->where('version', 1)->firstOrFail();
        $v2 = LawEmbedding::forCanonicalCode('LEY-19628')->where('version', 2)->firstOrFail();
        $this->assertTrue($v1->is_current);
        $this->assertFalse($v2->is_current);

        // 3. New vigente reform (v3) -> marks v1 as is_current=false, v3 becomes is_current=true
        $analysisReform = $this->createAnalysis(0.92, 'qwen_cloud', [
            $this->sampleLawRef([
                'identificador_ley' => 'Ley 19.628',
                'nombre_ley' => 'Protección de Datos Personales',
                'articulo' => 'Art. 4',
                'version_ley' => 'Reforma 2026',
                'fecha_vigencia_desde' => '2026-01-01',
                'fecha_vigencia_hasta' => null,
                'es_version_vigente' => true,
                'resumen_normativo' => 'Nueva reforma 2026 que incorpora la Agencia de Protección de Datos Personales y sanciones escalonadas.',
            ]),
        ]);
        $reformResults = $service->populateFromAnalysis($analysisReform);

        $this->assertSame(LawDeduplicationAction::CreatedNewCurrentVersion, $reformResults[0]->action);
        $this->assertSame(3, LawEmbedding::forCanonicalCode('LEY-19628')->count());
        $this->assertFalse($v1->fresh()->is_current);
        $this->assertFalse($v2->fresh()->is_current);
        $this->assertTrue(LawEmbedding::forCanonicalCode('LEY-19628')->where('version', 3)->firstOrFail()->is_current);
    }

    public function test_rejects_candidates_containing_pii_or_low_item_confidence(): void
    {
        $analysis = $this->createAnalysis(0.90, 'qwen_cloud', [
            $this->sampleLawRef(['confianza' => 0.55]),
            $this->sampleLawRef([
                'resumen_normativo' => 'La empresa contratante con RUT 76.543.210-K debe cumplir la Ley 21.663 según este contrato.',
                'confianza' => 0.92,
            ]),
        ]);

        /** @var LawAutoPopulationService $service */
        $service = app(LawAutoPopulationService::class);
        $results = $service->populateFromAnalysis($analysis);

        $this->assertCount(2, $results);
        $this->assertSame(LawDeduplicationAction::RejectedLowConfidence, $results[0]->action);
        $this->assertSame(LawDeduplicationAction::RejectedSensitiveContent, $results[1]->action);
        $this->assertSame(0, LawEmbedding::count());
    }

    /**
     * @param  list<array<string, mixed>>  $refs
     */
    private function createAnalysis(float $confidenceScore, string $provider, array $refs): DocumentAnalysis
    {
        return DocumentAnalysis::create([
            'document_id' => $this->document->id,
            'organization_id' => $this->org->id,
            'requested_by' => $this->user->id,
            'analysis_type' => AnalysisType::FullSummary,
            'llm_provider' => $provider,
            'llm_model' => $provider === 'cerebras' ? 'gpt-oss-20b' : 'qwen3-max',
            'content' => [
                'resumen_general' => 'Análisis legal del documento.',
                'nivel_confianza' => $confidenceScore >= 0.80 ? 'alto' : 'medio',
                'referencias_normativas_extraidas' => $refs,
            ],
            'confidence_score' => $confidenceScore,
            'status' => DocumentStatus::Processed,
            'version' => 1,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function sampleLawRef(array $overrides = []): array
    {
        return array_merge([
            'identificador_ley' => 'Ley 21.663',
            'nombre_ley' => 'Ley Marco de Ciberseguridad',
            'articulo' => 'Art. 5',
            'version_ley' => 'Vigente 2024',
            'fecha_vigencia_desde' => '2024-04-08',
            'fecha_vigencia_hasta' => null,
            'es_version_vigente' => true,
            'resumen_normativo' => 'La Ley 21.663 Marco sobre Ciberseguridad establece obligaciones de reporte de incidentes ante la ANCI para servicios esenciales e infraestructura crítica.',
            'confianza' => 0.90,
        ], $overrides);
    }
}
