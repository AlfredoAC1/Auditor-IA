<?php

declare(strict_types=1);

namespace Tests\Unit\Jobs\Documents;

use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Enums\SubscriptionStatus;
use App\Jobs\Documents\ProcessDocumentJob;
use App\Models\Document;
use App\Models\DocumentAnalysis;
use App\Models\Organization;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Billing\AiCreditService;
use App\Services\Documents\DocumentParsingService;
use Database\Seeders\AiModelSeeder;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProcessDocumentJobTest extends TestCase
{
    use RefreshDatabase;

    private Organization $organization;

    private User $user;

    private Document $document;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->seed(PlanSeeder::class);
        $this->seed(AiModelSeeder::class);

        $proPlan = Plan::query()->where('slug', 'pro')->firstOrFail();

        $this->organization = Organization::query()->create([
            'name' => 'Pro Legal Org',
            'slug' => 'pro-legal-org',
            'is_active' => true,
        ]);

        Subscription::query()->create([
            'organization_id' => $this->organization->id,
            'plan_id' => $proPlan->id,
            'status' => SubscriptionStatus::Active,
            'current_period_start' => now()->startOfMonth(),
            'current_period_end' => now()->endOfMonth(),
        ]);

        $this->organization->getOrCreateCreditLedger();

        $this->user = User::factory()->create([
            'organization_id' => $this->organization->id,
        ]);

        $this->document = Document::query()->create([
            'organization_id' => $this->organization->id,
            'uploaded_by' => $this->user->id,
            'original_filename' => 'Demanda_Civil.pdf',
            'stored_filename' => 'test-demanda.pdf',
            'mime_type' => 'application/pdf',
            'file_size_bytes' => 1024,
            'file_hash' => hash('sha256', 'test-demanda'),
            'disk' => 'local',
            'storage_path' => 'documents/1/2026/12',
            'status' => DocumentStatus::Pending,
            'document_type' => null,
            'metadata' => [
                'model_slug' => 'qwen3-max',
                'parsed_compact_content' => 'DEMANDA EN JUICIO ORDINARIO DE MAYOR CUANTÍA...',
            ],
        ]);

        config([
            'llm.providers.qwen_cloud.api_key' => 'test-qwen-key',
            'llm.providers.qwen_cloud.base_url' => 'https://dashscope-intl.aliyuncs.com/compatible-mode/v1',
            'llm.providers.qwen_cloud.timeout_seconds' => 45,
            'llm.providers.qwen_cloud.extra_body' => ['enable_thinking' => false],
        ]);
    }

    public function test_job_populates_document_type_and_creates_processed_analysis(): void
    {
        Http::fake([
            'https://dashscope-intl.aliyuncs.com/compatible-mode/v1/chat/completions' => Http::response([
                'choices' => [
                    [
                        'message' => [
                            'content' => json_encode([
                                'resumen_general' => 'Demanda civil ordinaria por incumplimiento contractual.',
                                'tipo_documento' => 'Demanda Civil - Juicio Ordinario de Mayor Cuantía',
                                'nivel_confianza' => 'alto',
                            ]),
                        ],
                    ],
                ],
                'usage' => [
                    'prompt_tokens' => 1200,
                    'completion_tokens' => 600,
                ],
            ]),
        ]);

        $job = new ProcessDocumentJob($this->document);
        $job->handle(app(DocumentParsingService::class), app(AiCreditService::class));

        $fresh = $this->document->fresh();
        $this->assertSame(DocumentStatus::Processed, $fresh->status);
        $this->assertSame(DocumentType::CourtFiling, $fresh->document_type);
        $this->assertNotNull($fresh->processed_at);

        $analysis = DocumentAnalysis::query()->where('document_id', $this->document->id)->first();
        $this->assertNotNull($analysis);
        $this->assertSame(DocumentStatus::Processed, $analysis->status);
        $this->assertSame('qwen3-max', $analysis->llm_model);
    }

    public function test_job_marks_document_failed_when_llm_analysis_fails(): void
    {
        Http::fake([
            'https://dashscope-intl.aliyuncs.com/compatible-mode/v1/chat/completions' => Http::response(
                ['error' => ['message' => 'Simulated timeout']],
                504,
            ),
        ]);

        $job = new ProcessDocumentJob($this->document);
        $job->handle(app(DocumentParsingService::class), app(AiCreditService::class));

        $fresh = $this->document->fresh();
        $this->assertSame(DocumentStatus::Failed, $fresh->status);
        $this->assertNull($fresh->processed_at);
        $this->assertArrayHasKey('last_error', $fresh->metadata);

        $analysis = DocumentAnalysis::query()->where('document_id', $this->document->id)->first();
        $this->assertNotNull($analysis);
        $this->assertSame(DocumentStatus::Failed, $analysis->status);
    }
}
