<?php

declare(strict_types=1);

namespace App\Services\RAG;

use App\Contracts\Embeddings\EmbeddingServiceInterface;
use App\DTOs\RAG\LawDeduplicationResultDTO;
use App\DTOs\RAG\LawKnowledgeCandidateDTO;
use App\Enums\DocumentStatus;
use App\Enums\LawDeduplicationAction;
use App\Enums\LawEmbeddingSource;
use App\Models\DocumentAnalysis;
use App\Models\LawEmbedding;
use Illuminate\Support\Facades\Log;

/**
 * Auto-populates `law_embeddings` from high-confidence LLM analyses.
 *
 * Enforces:
 * - Analysis & per-item confidence thresholds
 * - Tenant PII sanitization before persisting to the shared legal knowledge base
 * - Exact SHA-256 hash and cosine similarity deduplication (omits redundant embeddings)
 * - Multi-version storage for historical vs. current versions of the same law
 */
final class LawAutoPopulationService
{
    public function __construct(
        private readonly EmbeddingServiceInterface $embeddingService,
        private readonly LawEmbeddingRepository $repository,
        private readonly LawVersionResolverService $versionResolver,
    ) {}

    /**
     * Evaluate a completed DocumentAnalysis and persist eligible statutory knowledge.
     *
     * @return list<LawDeduplicationResultDTO>
     */
    public function populateFromAnalysis(DocumentAnalysis $analysis): array
    {
        if (! (bool) config('embeddings.auto_populate.enabled', true)) {
            return [];
        }

        if (! $this->embeddingService->isConfigured()) {
            Log::debug('Skipping law_embeddings auto-population: embedding provider not configured.', [
                'analysis_id' => $analysis->id,
            ]);

            return [];
        }

        if (! $this->isAnalysisEligible($analysis)) {
            return [];
        }

        $rawEntries = $analysis->content['referencias_normativas_extraidas'] ?? null;
        if (! is_array($rawEntries) || $rawEntries === []) {
            return [];
        }

        $maxItems = max(1, (int) config('embeddings.auto_populate.max_items_per_analysis', 8));
        $minItemConfidence = (float) config('embeddings.auto_populate.min_item_confidence', 0.80);
        $dedupThreshold = (float) config('embeddings.auto_populate.dedup_similarity_threshold', 0.92);

        $results = [];
        $candidatesToEmbed = [];

        foreach (array_slice($rawEntries, 0, $maxItems) as $rawEntry) {
            if (! is_array($rawEntry)) {
                continue;
            }

            $candidate = LawKnowledgeCandidateDTO::fromArray($rawEntry, $this->versionResolver);
            if ($candidate === null) {
                continue;
            }

            if ($candidate->confidence < $minItemConfidence) {
                $results[] = new LawDeduplicationResultDTO(
                    action: LawDeduplicationAction::RejectedLowConfidence,
                    canonicalCode: $candidate->canonicalCode,
                    reason: "Item confidence {$candidate->confidence} below threshold {$minItemConfidence}.",
                );

                continue;
            }

            if (mb_strlen($candidate->content) < 40 || $this->containsSensitiveTenantData($candidate->content)) {
                $results[] = new LawDeduplicationResultDTO(
                    action: LawDeduplicationAction::RejectedSensitiveContent,
                    canonicalCode: $candidate->canonicalCode,
                    reason: 'Candidate rejected due to insufficient length or potential PII/tenant-specific markers.',
                );

                continue;
            }

            $canonicalText = $candidate->canonicalEmbeddingText();
            $contentHash = hash('sha256', mb_strtolower(preg_replace('/\s+/', ' ', trim($canonicalText)) ?? $canonicalText));

            // 1. Exact content hash deduplication (no embedding API call needed)
            $exactMatch = $this->repository->findByExactHash(
                canonicalCode: $candidate->canonicalCode,
                articleKey: $candidate->articleKey,
                contentHash: $contentHash,
            );

            if ($exactMatch !== null) {
                $results[] = new LawDeduplicationResultDTO(
                    action: LawDeduplicationAction::SkippedExactHash,
                    canonicalCode: $candidate->canonicalCode,
                    matchedEmbeddingId: $exactMatch->id,
                    similarity: 1.0,
                    reason: 'Exact content hash already exists in law_embeddings.',
                );

                continue;
            }

            $candidatesToEmbed[] = [
                'candidate' => $candidate,
                'canonical_text' => $canonicalText,
                'content_hash' => $contentHash,
            ];
        }

        if ($candidatesToEmbed === []) {
            $this->logSummary($analysis, $results);

            return $results;
        }

        // Batch-generate embeddings once for all remaining unique candidates
        $texts = array_map(fn (array $item): string => $item['canonical_text'], $candidatesToEmbed);
        $vectors = $this->embeddingService->embedBatch($texts);
        $embeddingModel = $this->embeddingService->modelName();

        foreach ($candidatesToEmbed as $index => $item) {
            /** @var LawKnowledgeCandidateDTO $candidate */
            $candidate = $item['candidate'];
            $vector = $vectors[$index];
            $contentHash = $item['content_hash'];

            // 2. Semantic similarity deduplication before inserting
            $duplicateMatch = $this->repository->findDuplicateBySimilarity(
                candidateVector: $vector,
                canonicalCode: $candidate->canonicalCode,
                articleKey: $candidate->articleKey,
                dedupThreshold: $dedupThreshold,
                candidateIsCurrent: $candidate->isCurrent,
                versionLabel: $candidate->versionLabel,
                effectiveFrom: $candidate->effectiveFrom,
                effectiveUntil: $candidate->effectiveUntil,
            );

            if ($duplicateMatch !== null) {
                $results[] = new LawDeduplicationResultDTO(
                    action: LawDeduplicationAction::SkippedSemanticDuplicate,
                    canonicalCode: $candidate->canonicalCode,
                    matchedEmbeddingId: $duplicateMatch['law']->id,
                    similarity: $duplicateMatch['similarity'],
                    reason: "Semantic similarity {$duplicateMatch['similarity']} >= {$dedupThreshold} for matching version.",
                );

                continue;
            }

            $hasPriorVersions = LawEmbedding::query()
                ->where('canonical_code', $candidate->canonicalCode)
                ->where('article_key', $candidate->articleKey)
                ->exists();

            $stored = $this->repository->storeVersionedLaw(
                attributes: [
                    'law_identifier' => $candidate->lawIdentifier,
                    'canonical_code' => $candidate->canonicalCode,
                    'law_name' => $candidate->lawName,
                    'article_number' => $candidate->articleNumber,
                    'article_key' => $candidate->articleKey,
                    'content' => $candidate->content,
                    'content_hash' => $contentHash,
                    'token_count' => (int) ceil(mb_strlen($item['canonical_text']) / 4),
                    'version_label' => $candidate->versionLabel ?? ($candidate->isCurrent ? 'Vigente' : 'Histórica'),
                    'effective_from' => $candidate->effectiveFrom,
                    'effective_until' => $candidate->effectiveUntil,
                    'source' => LawEmbeddingSource::LlmAutopopulated,
                    'confidence_score' => round($candidate->confidence, 2),
                    'source_analysis_id' => $analysis->id,
                    'source_llm_provider' => $analysis->llm_provider,
                    'source_llm_model' => $analysis->llm_model,
                    'embedding_model' => $embeddingModel,
                    'metadata' => [
                        'auto_populated' => true,
                        'analysis_confidence' => $this->resolveAnalysisConfidence($analysis),
                    ],
                ],
                embeddingVector: $vector,
                isCurrent: $candidate->isCurrent,
            );

            $action = match (true) {
                ! $hasPriorVersions => LawDeduplicationAction::CreatedNewLaw,
                $candidate->isCurrent => LawDeduplicationAction::CreatedNewCurrentVersion,
                default => LawDeduplicationAction::CreatedHistoricalVersion,
            };

            $results[] = new LawDeduplicationResultDTO(
                action: $action,
                canonicalCode: $candidate->canonicalCode,
                lawEmbeddingId: $stored->id,
                reason: "Stored version {$stored->version} (is_current=".($stored->is_current ? 'true' : 'false').').',
            );
        }

        $this->logSummary($analysis, $results);

        return $results;
    }

    public function isAnalysisEligible(DocumentAnalysis $analysis): bool
    {
        if ($analysis->status !== DocumentStatus::Processed) {
            return false;
        }

        $content = $analysis->content;
        if (! is_array($content) || isset($content['parse_error'])) {
            return false;
        }

        $allowedProviders = (array) config('embeddings.auto_populate.allowed_providers', []);
        if ($allowedProviders !== [] && ! in_array($analysis->llm_provider, $allowedProviders, true)) {
            return false;
        }

        $minConfidence = (float) config('embeddings.auto_populate.min_analysis_confidence', 0.80);

        return $this->resolveAnalysisConfidence($analysis) >= $minConfidence;
    }

    private function resolveAnalysisConfidence(DocumentAnalysis $analysis): float
    {
        if ($analysis->confidence_score !== null) {
            return (float) $analysis->confidence_score;
        }

        $nivel = $analysis->content['nivel_confianza'] ?? null;

        return match ($nivel) {
            'alto' => 0.85,
            'medio' => 0.60,
            'bajo' => 0.35,
            default => 0.0,
        };
    }

    /**
     * Reject candidates containing personal data or tenant-specific contract identifiers
     * so the shared global law knowledge base remains strictly PII-free.
     */
    private function containsSensitiveTenantData(string $text): bool
    {
        // Chilean RUT pattern (e.g. 12.345.678-9 or 76543210-K)
        if (preg_match('/\b\d{1,2}\.?\d{3}\.?\d{3}-[\dkK]\b/', $text) === 1) {
            return true;
        }

        // Email address
        if (preg_match('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', $text) === 1) {
            return true;
        }

        // Explicit contract-specific leakage cues
        $lower = mb_strtolower($text);
        $leakPhrases = [
            'en este contrato específico',
            'el presente contrato suscrito',
            'las partes de este documento',
        ];

        foreach ($leakPhrases as $phrase) {
            if (str_contains($lower, $phrase)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<LawDeduplicationResultDTO>  $results
     */
    private function logSummary(DocumentAnalysis $analysis, array $results): void
    {
        $counts = [];
        foreach ($results as $result) {
            $key = $result->action->value;
            $counts[$key] = ($counts[$key] ?? 0) + 1;
        }

        Log::info('LawEmbeddings auto-population completed.', [
            'analysis_id' => $analysis->id,
            'llm_provider' => $analysis->llm_provider,
            'llm_model' => $analysis->llm_model,
            'summary' => $counts,
        ]);
    }
}
