<?php

declare(strict_types=1);

namespace App\DTOs\RAG;

use App\Services\RAG\LawVersionResolverService;

/**
 * Validated, normalized statutory knowledge candidate extracted from an LLM analysis.
 */
final readonly class LawKnowledgeCandidateDTO
{
    public function __construct(
        public string $lawIdentifier,
        public string $canonicalCode,
        public string $lawName,
        public ?string $articleNumber,
        public string $articleKey,
        public ?string $versionLabel,
        public ?string $effectiveFrom,
        public ?string $effectiveUntil,
        public bool $isCurrent,
        public string $content,
        public float $confidence,
    ) {}

    /**
     * Hydrate and normalize a candidate from raw LLM JSON output.
     *
     * @param  array<string, mixed>  $raw
     */
    public static function fromArray(array $raw, LawVersionResolverService $resolver): ?self
    {
        $identifier = trim((string) ($raw['identificador_ley'] ?? $raw['law_identifier'] ?? ''));
        $lawName = trim((string) ($raw['nombre_ley'] ?? $raw['law_name'] ?? ''));
        $summary = trim((string) ($raw['resumen_normativo'] ?? $raw['content'] ?? ''));

        if ($identifier === '' && $lawName === '') {
            return null;
        }

        if ($summary === '') {
            return null;
        }

        if ($identifier === '') {
            $identifier = mb_substr($lawName, 0, 100);
        }

        if ($lawName === '') {
            $lawName = $identifier;
        }

        $articleRaw = isset($raw['articulo']) ? trim((string) $raw['articulo']) : null;
        if ($articleRaw === '' || strtolower((string) $articleRaw) === 'null') {
            $articleRaw = null;
        }

        $canonicalCode = $resolver->normalizeCanonicalCode("{$identifier} {$lawName}");
        $articleKey = $resolver->normalizeArticleKey($articleRaw);

        $versionLabel = isset($raw['version_ley']) ? trim((string) $raw['version_ley']) : null;
        if ($versionLabel === '' || strtolower((string) $versionLabel) === 'null') {
            $versionLabel = null;
        }

        $effectiveFrom = self::normalizeDateString($raw['fecha_vigencia_desde'] ?? null);
        $effectiveUntil = self::normalizeDateString($raw['fecha_vigencia_hasta'] ?? null);

        $isCurrentRaw = $raw['es_version_vigente'] ?? true;
        $isCurrent = is_bool($isCurrentRaw)
            ? $isCurrentRaw
            : filter_var($isCurrentRaw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? true;

        // If an explicit past end date is provided, it cannot be current
        if ($effectiveUntil !== null && $effectiveUntil < date('Y-m-d')) {
            $isCurrent = false;
        }

        $confidenceRaw = $raw['confianza'] ?? $raw['confianza_norma'] ?? $raw['confidence'] ?? 0.0;
        $confidence = is_numeric($confidenceRaw) ? max(0.0, min(1.0, (float) $confidenceRaw)) : 0.0;

        return new self(
            lawIdentifier: mb_substr($identifier, 0, 100),
            canonicalCode: $canonicalCode,
            lawName: mb_substr($lawName, 0, 500),
            articleNumber: $articleRaw !== null ? mb_substr($articleRaw, 0, 50) : null,
            articleKey: $articleKey,
            versionLabel: $versionLabel !== null ? mb_substr($versionLabel, 0, 120) : null,
            effectiveFrom: $effectiveFrom,
            effectiveUntil: $effectiveUntil,
            isCurrent: $isCurrent,
            content: $summary,
            confidence: $confidence,
        );
    }

    /**
     * Build the canonical text representation used for hashing and embedding.
     */
    public function canonicalEmbeddingText(): string
    {
        $header = $this->articleNumber !== null
            ? "{$this->lawIdentifier} ({$this->lawName}) - Art. {$this->articleNumber}"
            : "{$this->lawIdentifier} ({$this->lawName})";

        $versionPart = $this->versionLabel !== null ? " [{$this->versionLabel}]" : '';

        return "{$header}{$versionPart}: {$this->content}";
    }

    private static function normalizeDateString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '' || strtolower($trimmed) === 'null') {
            return null;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed) === 1) {
            return $trimmed;
        }

        if (preg_match('/^\d{4}$/', $trimmed) === 1) {
            return "{$trimmed}-01-01";
        }

        return null;
    }
}
