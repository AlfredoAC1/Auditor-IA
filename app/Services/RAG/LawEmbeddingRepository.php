<?php

declare(strict_types=1);

namespace App\Services\RAG;

use App\Enums\LawEmbeddingSource;
use App\Models\LawEmbedding;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Vector & versioned storage repository for LawEmbedding records.
 *
 * Abstracts PostgreSQL pgvector (HNSW cosine operator `<=>`) and provides
 * an exact PHP cosine similarity fallback for SQLite/in-memory test suites.
 */
final class LawEmbeddingRepository
{
    public function __construct(
        private readonly LawVersionResolverService $versionResolver,
    ) {}

    /**
     * Check if an exact content hash already exists for a canonical law & article.
     */
    public function findByExactHash(
        string $canonicalCode,
        string $articleKey,
        string $contentHash,
    ): ?LawEmbedding {
        return LawEmbedding::query()
            ->where('canonical_code', $canonicalCode)
            ->where('article_key', $articleKey)
            ->where('content_hash', $contentHash)
            ->first();
    }

    /**
     * Search law_embeddings by vector similarity and optional canonical/temporal filters.
     *
     * @param  list<float>  $queryVector
     * @param  list<string>  $canonicalCodes
     * @param  list<int>  $referenceYears
     * @return list<array{law: LawEmbedding, similarity: float}>
     */
    public function searchSimilar(
        array $queryVector,
        int $limit = 5,
        float $minSimilarity = 0.68,
        array $canonicalCodes = [],
        bool $includeHistoricalVersions = true,
        ?CarbonInterface $effectiveAt = null,
        array $referenceYears = [],
    ): array {
        if ($queryVector === [] || $limit <= 0) {
            return [];
        }

        if ($this->supportsPgVector()) {
            return $this->searchWithPgVector(
                queryVector: $queryVector,
                limit: $limit,
                minSimilarity: $minSimilarity,
                canonicalCodes: $canonicalCodes,
                includeHistoricalVersions: $includeHistoricalVersions,
                effectiveAt: $effectiveAt,
                referenceYears: $referenceYears,
            );
        }

        return $this->searchInPhpFallback(
            queryVector: $queryVector,
            limit: $limit,
            minSimilarity: $minSimilarity,
            canonicalCodes: $canonicalCodes,
            includeHistoricalVersions: $includeHistoricalVersions,
            effectiveAt: $effectiveAt,
            referenceYears: $referenceYears,
        );
    }

    /**
     * Find an existing record that semantically duplicates a candidate law entry
     * for the same version context (preventing redundant embedding creation).
     *
     * @param  list<float>  $candidateVector
     * @return array{law: LawEmbedding, similarity: float}|null
     */
    public function findDuplicateBySimilarity(
        array $candidateVector,
        string $canonicalCode,
        string $articleKey,
        float $dedupThreshold,
        bool $candidateIsCurrent,
        ?string $versionLabel = null,
        ?string $effectiveFrom = null,
        ?string $effectiveUntil = null,
    ): ?array {
        $matches = $this->searchSimilar(
            queryVector: $candidateVector,
            limit: 10,
            minSimilarity: $dedupThreshold,
            canonicalCodes: [$canonicalCode],
            includeHistoricalVersions: true,
        );

        foreach ($matches as $match) {
            $existing = $match['law'];

            if ($existing->article_key !== $articleKey) {
                continue;
            }

            if ($this->isSameVersionContext(
                existing: $existing,
                candidateIsCurrent: $candidateIsCurrent,
                versionLabel: $versionLabel,
                effectiveFrom: $effectiveFrom,
                effectiveUntil: $effectiveUntil,
            )) {
                return $match;
            }
        }

        return null;
    }

    /**
     * Atomically store a new versioned LawEmbedding record.
     *
     * - Historical versions (`isCurrent = false`) are saved as distinct records without
     *   demoting the current vigente version.
     * - New current versions (`isCurrent = true`) demote prior `is_current = true` records
     *   for the same `(canonical_code, article_key)` inside a locked transaction.
     *
     * @param  array<string, mixed>  $attributes
     * @param  list<float>  $embeddingVector
     */
    public function storeVersionedLaw(
        array $attributes,
        array $embeddingVector,
        bool $isCurrent,
    ): LawEmbedding {
        $canonicalCode = (string) ($attributes['canonical_code'] ?? $this->versionResolver->normalizeCanonicalCode((string) ($attributes['law_identifier'] ?? '')));
        $articleKey = (string) ($attributes['article_key'] ?? $this->versionResolver->normalizeArticleKey($attributes['article_number'] ?? null));

        return DB::transaction(function () use ($attributes, $embeddingVector, $isCurrent, $canonicalCode, $articleKey): LawEmbedding {
            $existing = LawEmbedding::query()
                ->where('canonical_code', $canonicalCode)
                ->where('article_key', $articleKey)
                ->lockForUpdate()
                ->get();

            $maxVersion = (int) ($existing->max('version') ?? 0);
            $nextVersion = $maxVersion + 1;

            if ($isCurrent && $existing->isNotEmpty()) {
                LawEmbedding::query()
                    ->where('canonical_code', $canonicalCode)
                    ->where('article_key', $articleKey)
                    ->where('is_current', true)
                    ->update(['is_current' => false]);
            }

            $payload = array_merge($attributes, [
                'canonical_code' => $canonicalCode,
                'article_key' => $articleKey,
                'version' => $nextVersion,
                'is_current' => $isCurrent,
                'source' => $attributes['source'] ?? LawEmbeddingSource::LlmAutopopulated,
                'embedding' => $embeddingVector,
            ]);

            return LawEmbedding::create($payload);
        });
    }

    /**
     * Compute cosine similarity between two equal-length float vectors.
     *
     * @param  list<float>  $a
     * @param  list<float>  $b
     */
    public static function cosineSimilarity(array $a, array $b): float
    {
        $len = count($a);
        if ($len === 0 || $len !== count($b)) {
            return 0.0;
        }

        $dot = 0.0;
        $normA = 0.0;
        $normB = 0.0;

        for ($i = 0; $i < $len; $i++) {
            $va = (float) $a[$i];
            $vb = (float) $b[$i];
            $dot += $va * $vb;
            $normA += $va * $va;
            $normB += $vb * $vb;
        }

        $denom = sqrt($normA) * sqrt($normB);

        if ($denom <= 0.0) {
            return 0.0;
        }

        return max(-1.0, min(1.0, $dot / $denom));
    }

    // ---------------------------------------------------------------
    // Private: Driver-specific search implementations
    // ---------------------------------------------------------------

    /**
     * @param  list<float>  $queryVector
     * @param  list<string>  $canonicalCodes
     * @param  list<int>  $referenceYears
     * @return list<array{law: LawEmbedding, similarity: float}>
     */
    private function searchWithPgVector(
        array $queryVector,
        int $limit,
        float $minSimilarity,
        array $canonicalCodes,
        bool $includeHistoricalVersions,
        ?CarbonInterface $effectiveAt,
        array $referenceYears,
    ): array {
        $vectorLiteral = json_encode(array_values(array_map('floatval', $queryVector)), JSON_THROW_ON_ERROR);

        $query = LawEmbedding::query()
            ->whereNotNull('embedding')
            ->select(['law_embeddings.*'])
            ->selectRaw('(1 - (embedding <=> ?::vector)) AS similarity', [$vectorLiteral]);

        $this->applyVersionAndLawFilters(
            $query,
            $canonicalCodes,
            $includeHistoricalVersions,
            $effectiveAt,
            $referenceYears,
        );

        $rows = $query
            ->whereRaw('(1 - (embedding <=> ?::vector)) >= ?', [$vectorLiteral, $minSimilarity])
            ->orderByRaw('embedding <=> ?::vector ASC', [$vectorLiteral])
            ->limit($limit)
            ->get();

        $results = [];
        foreach ($rows as $row) {
            $similarity = (float) $row->getAttribute('similarity');
            $results[] = [
                'law' => $row,
                'similarity' => round($similarity, 4),
            ];
        }

        return $results;
    }

    /**
     * @param  list<float>  $queryVector
     * @param  list<string>  $canonicalCodes
     * @param  list<int>  $referenceYears
     * @return list<array{law: LawEmbedding, similarity: float}>
     */
    private function searchInPhpFallback(
        array $queryVector,
        int $limit,
        float $minSimilarity,
        array $canonicalCodes,
        bool $includeHistoricalVersions,
        ?CarbonInterface $effectiveAt,
        array $referenceYears,
    ): array {
        $query = LawEmbedding::query()->whereNotNull('embedding');

        $this->applyVersionAndLawFilters(
            $query,
            $canonicalCodes,
            $includeHistoricalVersions,
            $effectiveAt,
            $referenceYears,
        );

        $candidates = $query->get();
        $scored = [];

        foreach ($candidates as $law) {
            $vec = $law->embedding;
            if (! is_array($vec) || $vec === []) {
                continue;
            }

            $similarity = self::cosineSimilarity($queryVector, $vec);

            if ($similarity >= $minSimilarity) {
                $scored[] = [
                    'law' => $law,
                    'similarity' => round($similarity, 4),
                ];
            }
        }

        usort($scored, fn (array $a, array $b): int => $b['similarity'] <=> $a['similarity']);

        return array_slice($scored, 0, $limit);
    }

    /**
     * @param  Builder<LawEmbedding>  $query
     * @param  list<string>  $canonicalCodes
     * @param  list<int>  $referenceYears
     */
    private function applyVersionAndLawFilters(
        Builder $query,
        array $canonicalCodes,
        bool $includeHistoricalVersions,
        ?CarbonInterface $effectiveAt,
        array $referenceYears,
    ): void {
        if ($canonicalCodes !== []) {
            $query->whereIn('canonical_code', $canonicalCodes);
        }

        if (! $includeHistoricalVersions) {
            $query->where('is_current', true);
        } elseif ($effectiveAt !== null) {
            $query->effectiveAt($effectiveAt);
        } elseif ($referenceYears !== []) {
            $query->where(function (Builder $sub) use ($referenceYears): void {
                $sub->where('is_current', true);
                foreach ($referenceYears as $year) {
                    $yearEnd = "{$year}-12-31";
                    $yearStart = "{$year}-01-01";
                    $sub->orWhere(function (Builder $dateSub) use ($yearStart, $yearEnd): void {
                        $dateSub->where(function (Builder $fromSub) use ($yearEnd): void {
                            $fromSub->whereNull('effective_from')
                                ->orWhereDate('effective_from', '<=', $yearEnd);
                        })->where(function (Builder $untilSub) use ($yearStart): void {
                            $untilSub->whereNull('effective_until')
                                ->orWhereDate('effective_until', '>=', $yearStart);
                        });
                    });
                }
            });
        }
    }

    private function isSameVersionContext(
        LawEmbedding $existing,
        bool $candidateIsCurrent,
        ?string $versionLabel,
        ?string $effectiveFrom,
        ?string $effectiveUntil,
    ): bool {
        // Vigente vs historical are always stored as distinct records
        if ($existing->is_current !== $candidateIsCurrent) {
            return false;
        }

        // If both specify a non-empty version label and they differ noticeably, treat as distinct version
        if ($versionLabel !== null && $versionLabel !== ''
            && $existing->version_label !== null && $existing->version_label !== ''
            && mb_strtolower(trim($existing->version_label)) !== mb_strtolower(trim($versionLabel))) {
            return false;
        }

        // If effective dates differ across years, treat as distinct historical/reformed version
        $existingFromYear = $existing->effective_from?->format('Y');
        $candidateFromYear = $effectiveFrom !== null ? substr($effectiveFrom, 0, 4) : null;
        if ($existingFromYear !== null && $candidateFromYear !== null && $existingFromYear !== $candidateFromYear) {
            return false;
        }

        $existingUntilYear = $existing->effective_until?->format('Y');
        $candidateUntilYear = $effectiveUntil !== null ? substr($effectiveUntil, 0, 4) : null;
        if ($existingUntilYear !== null && $candidateUntilYear !== null && $existingUntilYear !== $candidateUntilYear) {
            return false;
        }

        return true;
    }

    private function supportsPgVector(): bool
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return false;
        }

        try {
            return DB::selectOne("SELECT 1 FROM pg_extension WHERE extname = 'vector'") !== null;
        } catch (\Throwable) {
            return false;
        }
    }
}
