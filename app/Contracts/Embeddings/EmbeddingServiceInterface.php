<?php

declare(strict_types=1);

namespace App\Contracts\Embeddings;

/**
 * Contract for generating dense vector embeddings from text.
 */
interface EmbeddingServiceInterface
{
    /**
     * Generate a single embedding vector for the given text.
     *
     * @return list<float>
     *
     * @throws \RuntimeException If embedding generation fails or provider is misconfigured
     */
    public function embed(string $text): array;

    /**
     * Generate embedding vectors for multiple texts in a single batch call.
     *
     * @param  list<string>  $texts
     * @return list<list<float>>
     *
     * @throws \RuntimeException If embedding generation fails or provider is misconfigured
     */
    public function embedBatch(array $texts): array;

    /**
     * Return the active embedding model identifier.
     */
    public function modelName(): string;

    /**
     * Return the expected output vector dimensionality.
     */
    public function dimensions(): int;

    /**
     * Determine whether an API key / endpoint is configured for the active provider.
     */
    public function isConfigured(): bool;
}
