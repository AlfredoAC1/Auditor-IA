<?php

declare(strict_types=1);

namespace Tests\Unit\Services\RAG;

use App\Services\RAG\LawVersionResolverService;
use PHPUnit\Framework\TestCase;

class LawVersionResolverServiceTest extends TestCase
{
    private LawVersionResolverService $resolver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resolver = new LawVersionResolverService;
    }

    public function test_normalizes_chilean_statutes_to_canonical_codes(): void
    {
        $this->assertSame('LEY-21663', $this->resolver->normalizeCanonicalCode('Ley N° 21.663'));
        $this->assertSame('LEY-21663', $this->resolver->normalizeCanonicalCode('Ley 21663 Marco de Ciberseguridad'));
        $this->assertSame('LEY-19496', $this->resolver->normalizeCanonicalCode('ley n. 19.496'));
        $this->assertSame('DL-3500', $this->resolver->normalizeCanonicalCode('D.L. 3.500'));
        $this->assertSame('CODIGO-CIVIL', $this->resolver->normalizeCanonicalCode('Código Civil Art. 1545'));
        $this->assertSame('CODIGO-DEL-TRABAJO', $this->resolver->normalizeCanonicalCode('DFL N° 1 Código del Trabajo'));
    }

    public function test_normalizes_article_keys(): void
    {
        $this->assertSame('ART-1545', $this->resolver->normalizeArticleKey('Art. 1545'));
        $this->assertSame('ART-5-BIS', $this->resolver->normalizeArticleKey('Artículo 5 bis'));
        $this->assertSame('', $this->resolver->normalizeArticleKey(null));
        $this->assertSame('', $this->resolver->normalizeArticleKey('   '));
    }

    public function test_extracts_explicit_law_codes_from_document_text(): void
    {
        $text = 'De conformidad con la Ley N° 21.663 sobre Ciberseguridad y el Art. 1545 del Código Civil, así como la Ley 19496.';

        $codes = $this->resolver->extractExplicitLawCodes($text);

        $this->assertContains('LEY-21663', $codes);
        $this->assertContains('CODIGO-CIVIL', $codes);
        $this->assertContains('LEY-19496', $codes);
    }

    public function test_detects_historical_year_hints(): void
    {
        $text = 'Contrato suscrito el 15 de marzo de 2018 bajo el texto vigente en 2018 antes de la reforma de 2021.';

        $years = $this->resolver->detectHistoricalYearHints($text);

        $this->assertContains(2018, $years);
        $this->assertContains(2021, $years);
    }
}
