<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Origin of a record stored in the global law_embeddings knowledge base.
 */
enum LawEmbeddingSource: string
{
    case OfficialBcn = 'official_bcn';
    case LlmAutopopulated = 'llm_autopopulated';
    case ManualVerified = 'manual_verified';

    public function label(): string
    {
        return match ($this) {
            self::OfficialBcn => 'Biblioteca del Congreso Nacional (Oficial)',
            self::LlmAutopopulated => 'Auto-poblado por LLM (Alta Confianza)',
            self::ManualVerified => 'Verificado Manualmente',
        };
    }
}
