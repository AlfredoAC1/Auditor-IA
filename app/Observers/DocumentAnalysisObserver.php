<?php

declare(strict_types=1);

namespace App\Observers;

use App\Enums\DocumentStatus;
use App\Jobs\RAG\PopulateLawEmbeddingsJob;
use App\Models\DocumentAnalysis;

/**
 * Dispatches RAG auto-population asynchronously when a high-confidence
 * DocumentAnalysis is persisted with extracted statutory references.
 */
final class DocumentAnalysisObserver
{
    public function created(DocumentAnalysis $analysis): void
    {
        if (! (bool) config('embeddings.auto_populate.enabled', true)) {
            return;
        }

        if ($analysis->status !== DocumentStatus::Processed) {
            return;
        }

        $references = $analysis->content['referencias_normativas_extraidas'] ?? null;
        if (! is_array($references) || $references === []) {
            return;
        }

        $minConfidence = (float) config('embeddings.auto_populate.min_analysis_confidence', 0.80);
        $score = $analysis->confidence_score !== null
            ? (float) $analysis->confidence_score
            : match ($analysis->content['nivel_confianza'] ?? null) {
                'alto' => 0.85,
                'medio' => 0.60,
                'bajo' => 0.35,
                default => 0.0,
            };

        if ($score < $minConfidence) {
            return;
        }

        PopulateLawEmbeddingsJob::dispatch($analysis->id)->afterCommit();
    }
}
