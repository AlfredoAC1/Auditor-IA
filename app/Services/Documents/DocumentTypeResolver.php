<?php

declare(strict_types=1);

namespace App\Services\Documents;

use App\Enums\DocumentType;
use Illuminate\Support\Str;

/**
 * Maps free-form document classifications returned by LLMs (e.g. "tipo_documento")
 * and document filenames onto the canonical DocumentType enum.
 */
final class DocumentTypeResolver
{
    /**
     * Ordered keyword rules from most specific to most general.
     *
     * @var array<string, list<string>>
     */
    private const RULES = [
        'lease_agreement' => [
            'arriendo',
            'arrendamiento',
            'subarriendo',
            'subarrendamiento',
            'comodato',
            'lease',
        ],
        'employment_contract' => [
            'contrato de trabajo',
            'contrato individual de trabajo',
            'contrato laboral',
            'relacion laboral',
            'finiquito',
            'anexo laboral',
            'anexo de contrato de trabajo',
            'employment',
        ],
        'amendment' => [
            'adenda',
            'addendum',
            'modificacion de contrato',
            'modificatorio',
            'anexo modificatorio',
            'amendment',
        ],
        'notarial_deed' => [
            'escritura publica',
            'escritura notarial',
            'acta notarial',
            'protocolo notarial',
            'notarial',
            'notaria',
            'deed',
        ],
        'power_of_attorney' => [
            'poder especial',
            'poder general',
            'poder amplio',
            'poder judicial',
            'mandato',
            'carta poder',
            'delegacion de facultades',
            'power of attorney',
        ],
        'affidavit' => [
            'declaracion jurada',
            'declaracion simple',
            'affidavit',
        ],
        'court_filing' => [
            'demanda',
            'contestacion',
            'reconvencion',
            'querella',
            'recurso de proteccion',
            'recurso de apelacion',
            'casacion',
            'escrito judicial',
            'solicitud judicial',
            'juicio ordinario',
            'juicio ejecutivo',
            'procedimiento ordinario',
            'medida prejudicial',
            'tribunal',
            'juzgado',
            'court filing',
        ],
        'legal_opinion' => [
            'informe en derecho',
            'opinion legal',
            'dictamen juridico',
            'memorandum juridico',
            'informe juridico',
            'legal opinion',
        ],
        'tax_document' => [
            'tributario',
            'tributaria',
            'impuesto',
            'formulario 29',
            'declaracion de renta',
            'sii',
            'tax document',
        ],
        'invoice' => [
            'factura',
            'boleta de honorarios',
            'nota de credito',
            'nota de debito',
            'invoice',
        ],
        'financial' => [
            'estado financiero',
            'balance general',
            'estado de resultados',
            'pagare',
            'mutuo hipotecario',
            'linea de credito',
            'financial',
        ],
        'administrative' => [
            'resolucion exenta',
            'resolucion administrativa',
            'decreto',
            'bases administrativas',
            'bases de licitacion',
            'licitacion',
            'ordenanza',
            'sumario administrativo',
            'administrative',
        ],
        'contract' => [
            'contrato',
            'acuerdo',
            'convenio',
            'confidencialidad',
            'nda',
            'prestacion de servicios',
            'compraventa',
            'suministro',
            'licencia',
            'franquicia',
            'pacto de socios',
            'contract',
        ],
    ];

    /**
     * Resolve a DocumentType from an LLM-detected label and/or filename.
     */
    public function resolve(?string $detectedLabel, ?string $filename = null): ?DocumentType
    {
        $candidates = array_filter([
            $detectedLabel !== null ? trim($detectedLabel) : null,
            $filename !== null ? trim(pathinfo($filename, PATHINFO_FILENAME)) : null,
        ], static fn (?string $value): bool => $value !== null && $value !== '');

        if ($candidates === []) {
            return null;
        }

        foreach ($candidates as $candidate) {
            $direct = DocumentType::tryFrom(strtolower($candidate));
            if ($direct !== null) {
                return $direct;
            }

            $normalized = $this->normalize($candidate);

            foreach (self::RULES as $enumValue => $keywords) {
                foreach ($keywords as $keyword) {
                    if (str_contains($normalized, $keyword)) {
                        return DocumentType::tryFrom($enumValue);
                    }
                }
            }
        }

        // If the LLM provided a non-empty classification we don't explicitly recognize,
        // classify it under DocumentType::Other so the document is no longer unclassified.
        return $detectedLabel !== null && trim($detectedLabel) !== ''
            ? DocumentType::Other
            : null;
    }

    private function normalize(string $value): string
    {
        $ascii = Str::ascii(mb_strtolower($value, 'UTF-8'));

        return (string) preg_replace('/\s+/', ' ', str_replace(['_', '-', '/'], ' ', $ascii));
    }
}
