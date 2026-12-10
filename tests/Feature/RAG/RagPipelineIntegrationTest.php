<?php

declare(strict_types=1);

namespace Tests\Feature\RAG;

use App\Enums\AnalysisType;
use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Enums\UserRole;
use App\Jobs\RAG\PopulateLawEmbeddingsJob;
use App\Models\Document;
use App\Models\DocumentAnalysis;
use App\Models\LawEmbedding;
use App\Models\Organization;
use App\Models\User;
use App\Services\LLM\LlmServiceResolver;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class RagPipelineIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PlanSeeder::class);

        config([
            'llm.providers.cerebras.api_key' => 'test-cerebras-key',
            'llm.providers.cerebras.base_url' => 'https://api.cerebras.ai/v1',
            'llm.providers.cerebras.model' => 'gpt-oss-20b',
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
            'embeddings.rag.min_similarity' => 0.70,
            'embeddings.auto_populate.enabled' => true,
            'embeddings.auto_populate.min_analysis_confidence' => 0.80,
            'embeddings.auto_populate.min_item_confidence' => 0.80,
            'embeddings.auto_populate.dedup_similarity_threshold' => 0.92,
        ]);
    }

    public function test_observer_dispatches_job_and_second_analysis_retrieves_rag_without_duplicating(): void
    {
        $org = Organization::create([
            'name' => 'RAG Integration Org',
            'slug' => 'rag-integration-org',
            'is_active' => true,
        ]);

        $user = User::create([
            'name' => 'Auditor',
            'email' => 'rag@auditor-ia.test',
            'password' => bcrypt('Password123!'),
            'role' => UserRole::User,
            'organization_id' => $org->id,
        ]);

        $document = Document::create([
            'organization_id' => $org->id,
            'uploaded_by' => $user->id,
            'original_filename' => 'anexo_ciberseguridad.pdf',
            'stored_filename' => 'anexo.pdf',
            'storage_path' => 'tenants/1/anexo.pdf',
            'disk' => 'local',
            'mime_type' => 'application/pdf',
            'file_size_bytes' => 2048,
            'file_hash' => hash('sha256', 'anexo'),
            'status' => DocumentStatus::Processed,
            'document_type' => DocumentType::Contract,
        ]);

        $llmJson = json_encode([
            'resumen_general' => 'El contrato exige cumplimiento con la Ley 21.663.',
            'tipo_documento' => 'Anexo de Ciberseguridad',
            'nivel_confianza' => 'alto',
            'referencias_normativas_extraidas' => [
                [
                    'identificador_ley' => 'Ley 21.663',
                    'nombre_ley' => 'Ley Marco de Ciberseguridad',
                    'articulo' => 'Art. 9',
                    'version_ley' => 'Vigente 2024',
                    'fecha_vigencia_desde' => '2024-04-08',
                    'fecha_vigencia_hasta' => null,
                    'es_version_vigente' => true,
                    'resumen_normativo' => 'Establece el deber de reportar ciberincidentes significativos al CSIRT Nacional dentro de las primeras horas desde su detección.',
                    'confianza' => 0.92,
                ],
            ],
        ]);

        Http::fake([
            // 1st RAG lookup (empty DB) + 1st auto-population + 2nd RAG lookup + 2nd auto-population (same text -> exact hash skipped)
            'https://dashscope-intl.aliyuncs.com/compatible-mode/v1/embeddings' => Http::response([
                'data' => [
                    ['index' => 0, 'embedding' => [0.95, 0.05, 0.0, 0.0]],
                ],
            ]),
            'https://api.cerebras.ai/v1/chat/completions' => Http::response([
                'choices' => [['message' => ['content' => $llmJson]]],
                'usage' => ['prompt_tokens' => 150, 'completion_tokens' => 200],
            ]),
        ]);

        /** @var LlmServiceResolver $resolver */
        $resolver = app(LlmServiceResolver::class);
        $llmService = $resolver->resolveForOrganization($org);

        // 1st analysis: DB is empty -> LLM runs -> Observer runs sync PopulateLawEmbeddingsJob -> saves Ley 21.663
        $firstResult = $llmService->analyze(
            documentContent: 'El proveedor deberá cumplir estrictamente la Ley 21.663 de Ciberseguridad.',
            analysisType: AnalysisType::FullSummary,
            document: $document,
        );

        $this->assertSame(0, $firstResult['prompt_metadata']['rag_context']['retrieved_count']);

        DocumentAnalysis::create([
            'document_id' => $document->id,
            'organization_id' => $org->id,
            'requested_by' => $user->id,
            'analysis_type' => AnalysisType::FullSummary,
            'llm_provider' => $firstResult['llm_provider'],
            'llm_model' => $firstResult['llm_model'],
            'content' => $firstResult['content'],
            'confidence_score' => 0.85,
            'prompt_metadata' => $firstResult['prompt_metadata'],
            'status' => DocumentStatus::Processed,
            'version' => 1,
        ]);

        $this->assertSame(1, LawEmbedding::count());

        // 2nd analysis: RAG retrieves the stored Ley 21.663 BEFORE calling LLM, injects it, and skips duplicate insert
        $secondResult = $llmService->analyze(
            documentContent: 'Contrato de TI sujeto a la Ley 21.663 y reporte de incidentes.',
            analysisType: AnalysisType::FullSummary,
            document: $document,
        );

        $this->assertSame(1, $secondResult['prompt_metadata']['rag_context']['retrieved_count']);

        DocumentAnalysis::create([
            'document_id' => $document->id,
            'organization_id' => $org->id,
            'requested_by' => $user->id,
            'analysis_type' => AnalysisType::FullSummary,
            'llm_provider' => $secondResult['llm_provider'],
            'llm_model' => $secondResult['llm_model'],
            'content' => $secondResult['content'],
            'confidence_score' => 0.85,
            'prompt_metadata' => $secondResult['prompt_metadata'],
            'status' => DocumentStatus::Processed,
            'version' => 2,
        ]);

        // Still 1 record: duplicate embedding creation was omitted
        $this->assertSame(1, LawEmbedding::count());

        Http::assertSent(function ($request): bool {
            if (! str_contains($request->url(), 'chat/completions')) {
                return false;
            }
            $userMsg = $request->data()['messages'][1]['content'] ?? '';

            return str_contains($userMsg, 'MARCO NORMATIVO RECUPERADO DE BASE LEGAL');
        });
    }

    public function test_observer_queues_populate_job_asynchronously_when_queue_faked(): void
    {
        Queue::fake();

        $org = Organization::create([
            'name' => 'Queued Org',
            'slug' => 'queued-org',
            'is_active' => true,
        ]);

        $user = User::create([
            'name' => 'User',
            'email' => 'queued@auditor-ia.test',
            'password' => bcrypt('Password123!'),
            'role' => UserRole::User,
            'organization_id' => $org->id,
        ]);

        $doc = Document::create([
            'organization_id' => $org->id,
            'uploaded_by' => $user->id,
            'original_filename' => 'doc.pdf',
            'stored_filename' => 'doc.pdf',
            'storage_path' => 'tenants/1/doc.pdf',
            'disk' => 'local',
            'mime_type' => 'application/pdf',
            'file_size_bytes' => 100,
            'file_hash' => hash('sha256', 'doc'),
            'status' => DocumentStatus::Processed,
            'document_type' => DocumentType::Contract,
        ]);

        DocumentAnalysis::create([
            'document_id' => $doc->id,
            'organization_id' => $org->id,
            'requested_by' => $user->id,
            'analysis_type' => AnalysisType::FullSummary,
            'llm_provider' => 'qwen_cloud',
            'llm_model' => 'qwen3-max',
            'content' => [
                'nivel_confianza' => 'alto',
                'referencias_normativas_extraidas' => [
                    [
                        'identificador_ley' => 'Ley 21.663',
                        'nombre_ley' => 'Ley Marco de Ciberseguridad',
                        'resumen_normativo' => 'Norma que regula infraestructura crítica y ciberseguridad en Chile.',
                        'confianza' => 0.90,
                    ],
                ],
            ],
            'confidence_score' => 0.85,
            'status' => DocumentStatus::Processed,
            'version' => 1,
        ]);

        Queue::assertPushed(PopulateLawEmbeddingsJob::class);
    }
}
