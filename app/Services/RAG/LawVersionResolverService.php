<?php

declare(strict_types=1);

namespace App\Services\RAG;

use Illuminate\Support\Str;

/**
 * Normalizes Chilean statutory identifiers, articles, and temporal cues
 * so multiple versions of the same law map to a consistent canonical code.
 */
final class LawVersionResolverService
{
    /**
     * Well-known Chilean legal codes mapped by normalized substring.
     *
     * @var array<string, string>
     */
    private const CHILEAN_CODES = [
        'codigo civil' => 'CODIGO-CIVIL',
        'codigo del trabajo' => 'CODIGO-DEL-TRABAJO',
        'codigo de comercio' => 'CODIGO-DE-COMERCIO',
        'codigo penal' => 'CODIGO-PENAL',
        'codigo tributario' => 'CODIGO-TRIBUTARIO',
        'codigo de procedimiento civil' => 'CODIGO-DE-PROCEDIMIENTO-CIVIL',
        'codigo procesal penal' => 'CODIGO-PROCESAL-PENAL',
        'codigo sanitario' => 'CODIGO-SANITARIO',
        'codigo de aguas' => 'CODIGO-DE-AGUAS',
        'codigo de mineria' => 'CODIGO-DE-MINERIA',
        'constitucion politica' => 'CONSTITUCION-CHILE',
    ];

    /**
     * Normalize a law identifier or name into a deterministic canonical code.
     *
     * Examples:
     *   "Ley N° 21.663"              -> "LEY-21663"
     *   "Ley 21663 Marco Ciber..."   -> "LEY-21663"
     *   "DFL N° 1 Código del Trabajo"-> "CODIGO-DEL-TRABAJO"
     *   "D.L. 3.500"                 -> "DL-3500"
     *   "Código Civil Art. 1545"     -> "CODIGO-CIVIL"
     */
    public function normalizeCanonicalCode(string $identifierOrName): string
    {
        $ascii = Str::lower(Str::ascii($identifierOrName));

        // 1. Named codes take priority if explicitly matched
        foreach (self::CHILEAN_CODES as $needle => $canonical) {
            if (str_contains($ascii, $needle)) {
                return $canonical;
            }
        }

        // 2. Numbered statutes: Ley / DFL / DL / DS / D.S. / D.F.L.
        if (preg_match('/\b(ley|d\.?\s*f\.?\s*l\.?|d\.?\s*l\.?|d\.?\s*s\.?|decreto\s+supremo|decreto\s+ley|decreto\s+con\s+fuerza\s+de\s+ley)\s*(?:n[°ºo.]*|numero)?\s*([\d.]+)/i', $ascii, $matches)) {
            $prefixRaw = preg_replace('/[^a-z]/', '', strtolower($matches[1]));
            $number = str_replace('.', '', $matches[2]);

            $prefix = match (true) {
                str_contains((string) $prefixRaw, 'dfl') || str_contains((string) $prefixRaw, 'fuerzadeley') => 'DFL',
                str_contains((string) $prefixRaw, 'dl') || str_contains((string) $prefixRaw, 'decretoley') => 'DL',
                str_contains((string) $prefixRaw, 'ds') || str_contains((string) $prefixRaw, 'decretosupremo') => 'DS',
                default => 'LEY',
            };

            if ($number !== '') {
                return "{$prefix}-{$number}";
            }
        }

        // 3. Generic slug fallback
        $slug = Str::upper(Str::slug(Str::ascii($identifierOrName)));

        return mb_substr($slug !== '' ? $slug : 'NORMA-GENERAL', 0, 100);
    }

    /**
     * Normalize an article number into a non-null key for composite uniqueness.
     *
     * Examples: "Art. 1545 bis" -> "ART-1545-BIS", null -> ""
     */
    public function normalizeArticleKey(?string $articleNumber): string
    {
        if ($articleNumber === null || trim($articleNumber) === '') {
            return '';
        }

        $ascii = Str::lower(Str::ascii(trim($articleNumber)));
        $cleaned = preg_replace('/^(articulos|articulo|art\.?)\b\s*/i', '', $ascii);
        $cleaned = trim((string) $cleaned);

        if ($cleaned === '') {
            return '';
        }

        $slug = Str::upper(Str::slug($cleaned));

        return mb_substr($slug !== '' ? "ART-{$slug}" : '', 0, 50);
    }

    /**
     * Extract canonical law codes explicitly cited in a document's text.
     *
     * @return list<string>
     */
    public function extractExplicitLawCodes(string $text): array
    {
        $codes = [];
        $ascii = Str::lower(Str::ascii($text));

        foreach (self::CHILEAN_CODES as $needle => $canonical) {
            if (str_contains($ascii, $needle)) {
                $codes[] = $canonical;
            }
        }

        if (preg_match_all('/\b(ley|d\.?\s*f\.?\s*l\.?|d\.?\s*l\.?|d\.?\s*s\.?|decreto\s+supremo|decreto\s+ley)\s*(?:n[°ºo.]*|numero)?\s*([\d]{1,3}(?:\.[\d]{3})+|[\d]{4,6})/i', $ascii, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $codes[] = $this->normalizeCanonicalCode($match[0]);
            }
        }

        return array_values(array_unique($codes));
    }

    /**
     * Detect historical year hints in a document (e.g., contracts signed in prior years
     * or explicit mentions like "texto vigente en 2018", "anterior a la reforma de 2021").
     *
     * @return list<int>
     */
    public function detectHistoricalYearHints(string $text): array
    {
        $years = [];
        $currentYear = (int) date('Y');
        $ascii = Str::lower(Str::ascii($text));

        $patterns = [
            '/\b(?:vigente\s+(?:al|en|el\s+ano)|texto\s+(?:vigente|original|anterior)\s+(?:de|del|en)|reforma\s+de|modificada\s+en|suscrito\s+el\s+\d{1,2}\s+de\s+[a-z]+\s+de|fecha\s+\d{1,2}[\/-]\d{1,2}[\/-])\s*(\d{4})\b/i',
            '/\b(?:ano|anos)\s+(\d{4})\b/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match_all($pattern, $ascii, $matches)) {
                foreach ($matches[1] as $yearStr) {
                    $year = (int) $yearStr;
                    if ($year >= 1980 && $year < $currentYear) {
                        $years[] = $year;
                    }
                }
            }
        }

        return array_values(array_unique($years));
    }
}
