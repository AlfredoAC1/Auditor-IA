<?php

declare(strict_types=1);

namespace App\Jobs\RAG;

use App\Models\DocumentAnalysis;
use App\Services\RAG\LawAutoPopulationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Asynchronous job that evaluates a high-confidence DocumentAnalysis
 * and auto-populates `law_embeddings` with deduplication and versioning.
 */
class PopulateLawEmbeddingsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries;

    /**
     * @var array<int>
     */
    public array $backoff;

    public function __construct(
        public readonly string $analysisId,
    ) {
        $this->onQueue((string) config('embeddings.processing.queue', 'embeddings'));
        $this->tries = (int) config('embeddings.processing.max_retries', 3);
        $this->backoff = (array) config('embeddings.processing.retry_backoff_seconds', [30, 120, 300]);
    }

    public function handle(LawAutoPopulationService $autoPopulationService): void
    {
        $analysis = DocumentAnalysis::query()->find($this->analysisId);

        if ($analysis === null) {
            Log::warning('PopulateLawEmbeddingsJob skipped: DocumentAnalysis not found.', [
                'analysis_id' => $this->analysisId,
            ]);

            return;
        }

        $autoPopulationService->populateFromAnalysis($analysis);
    }

    public function failed(?\Throwable $exception): void
    {
        Log::error('PopulateLawEmbeddingsJob permanently failed.', [
            'analysis_id' => $this->analysisId,
            'error' => $exception?->getMessage(),
        ]);
    }
}
