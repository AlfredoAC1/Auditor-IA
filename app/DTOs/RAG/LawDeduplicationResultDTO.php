<?php

declare(strict_types=1);

namespace App\DTOs\RAG;

use App\Enums\LawDeduplicationAction;

/**
 * Audit result of deduplicating and persisting (or skipping) a candidate law embedding.
 */
final readonly class LawDeduplicationResultDTO
{
    public function __construct(
        public LawDeduplicationAction $action,
        public string $canonicalCode,
        public ?string $lawEmbeddingId = null,
        public ?string $matchedEmbeddingId = null,
        public ?float $similarity = null,
        public string $reason = '',
    ) {}
}
