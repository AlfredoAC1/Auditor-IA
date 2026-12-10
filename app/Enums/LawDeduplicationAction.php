<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Outcome of evaluating a candidate law entry during RAG auto-population.
 */
enum LawDeduplicationAction: string
{
    case CreatedNewLaw = 'created_new_law';
    case CreatedNewCurrentVersion = 'created_new_current_version';
    case CreatedHistoricalVersion = 'created_historical_version';
    case SkippedExactHash = 'skipped_exact_hash';
    case SkippedSemanticDuplicate = 'skipped_semantic_duplicate';
    case RejectedLowConfidence = 'rejected_low_confidence';
    case RejectedSensitiveContent = 'rejected_sensitive_content';
}
