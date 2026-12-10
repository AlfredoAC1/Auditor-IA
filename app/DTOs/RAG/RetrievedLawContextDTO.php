<?php

declare(strict_types=1);

namespace App\DTOs\RAG;

/**
 * Immutable DTO carrying law context retrieved from law_embeddings prior to LLM inference.
 */
final readonly class RetrievedLawContextDTO
{
    /**
     * @param  list<array{
     *     id: string,
     *     law_identifier: string,
     *     canonical_code: string|null,
     *     law_name: string,
     *     article_number: string|null,
     *     version: int,
     *     version_label: string|null,
     *     is_current: bool,
     *     effective_from: string|null,
     *     effective_until: string|null,
     *     similarity: float,
     *     content: string
     * }>  $items
     * @param  array<string, mixed>  $auditMetadata
     */
    public function __construct(
        public array $items,
        public string $promptBlock,
        public array $auditMetadata,
    ) {}

    public static function empty(string $reason = 'none'): self
    {
        return new self(
            items: [],
            promptBlock: '',
            auditMetadata: [
                'rag_enabled' => (bool) config('embeddings.rag.enabled', true),
                'retrieved_count' => 0,
                'reason' => $reason,
                'sources' => [],
            ],
        );
    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }
}
