<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\VectorCast;
use App\Enums\LawEmbeddingSource;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LawEmbedding extends Model
{
    use HasFactory, HasUuids;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'law_identifier',
        'canonical_code',
        'law_name',
        'article_number',
        'article_key',
        'book_or_title',
        'content',
        'content_hash',
        'token_count',
        'version',
        'version_label',
        'is_current',
        'effective_from',
        'effective_until',
        'source',
        'confidence_score',
        'source_analysis_id',
        'source_llm_provider',
        'source_llm_model',
        'embedding_model',
        'embedding',
        'metadata',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'token_count' => 'integer',
            'version' => 'integer',
            'is_current' => 'boolean',
            'effective_from' => 'date',
            'effective_until' => 'date',
            'source' => LawEmbeddingSource::class,
            'confidence_score' => 'decimal:2',
            'embedding' => VectorCast::class,
            'metadata' => 'array',
        ];
    }

    // ---------------------------------------------------------------
    // Relationships
    // ---------------------------------------------------------------

    /**
     * @return BelongsTo<DocumentAnalysis, $this>
     */
    public function sourceAnalysis(): BelongsTo
    {
        return $this->belongsTo(DocumentAnalysis::class, 'source_analysis_id');
    }

    // ---------------------------------------------------------------
    // Scopes
    // ---------------------------------------------------------------

    /**
     * Scope to only current (latest vigente version) embeddings.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeCurrent(Builder $query): Builder
    {
        return $query->where('is_current', true);
    }

    /**
     * Scope to a specific law by exact name.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeForLaw(
        Builder $query,
        string $lawName,
    ): Builder {
        return $query->where('law_name', $lawName);
    }

    /**
     * Scope to a normalized canonical law code (e.g. LEY-21663).
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeForCanonicalCode(
        Builder $query,
        string $canonicalCode,
    ): Builder {
        return $query->where('canonical_code', $canonicalCode);
    }

    /**
     * Scope to versions effective at a given reference date.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeEffectiveAt(
        Builder $query,
        CarbonInterface $date,
    ): Builder {
        $dateString = $date->toDateString();

        return $query
            ->where(function (Builder $sub) use ($dateString): void {
                $sub->whereNull('effective_from')
                    ->orWhereDate('effective_from', '<=', $dateString);
            })
            ->where(function (Builder $sub) use ($dateString): void {
                $sub->whereNull('effective_until')
                    ->orWhereDate('effective_until', '>=', $dateString);
            });
    }

    /**
     * Scope to records meeting at least the given confidence score.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeWithMinConfidence(
        Builder $query,
        float $minConfidence,
    ): Builder {
        return $query->where(function (Builder $sub) use ($minConfidence): void {
            $sub->where('confidence_score', '>=', $minConfidence)
                ->orWhereIn('source', [
                    LawEmbeddingSource::OfficialBcn->value,
                    LawEmbeddingSource::ManualVerified->value,
                ]);
        });
    }

    // ---------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------

    /**
     * Determine if the content has changed compared to a new hash.
     */
    public function hasContentChanged(string $newHash): bool
    {
        return $this->content_hash !== $newHash;
    }

    /**
     * Get a formatted citation for this law article and version.
     * E.g., "Art. 5, Ley Marco de Ciberseguridad (v1 - Vigente 2024)"
     */
    public function citation(): string
    {
        $parts = [];

        if ($this->article_number) {
            $parts[] = "Art. {$this->article_number}";
        }

        $parts[] = $this->law_name;

        $base = implode(', ', $parts);

        $versionInfo = $this->version_label ?: "v{$this->version}";
        $statusLabel = $this->is_current ? 'Vigente' : 'Histórica';

        return "{$base} [{$versionInfo} | {$statusLabel}]";
    }
}
