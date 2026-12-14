<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Documents;

use App\Enums\DocumentType;
use App\Services\Documents\DocumentTypeResolver;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DocumentTypeResolverTest extends TestCase
{
    #[DataProvider('classificationProvider')]
    public function test_resolves_document_type_from_detected_label_and_filename(
        ?string $detectedLabel,
        ?string $filename,
        ?DocumentType $expected,
    ): void {
        $resolver = new DocumentTypeResolver;

        $this->assertSame($expected, $resolver->resolve($detectedLabel, $filename));
    }

    /**
     * @return array<string, array{0: ?string, 1: ?string, 2: ?DocumentType}>
     */
    public static function classificationProvider(): array
    {
        return [
            'direct enum value' => ['court_filing', null, DocumentType::CourtFiling],
            'chilean civil lawsuit' => ['Demanda Civil - Juicio Ordinario de Mayor Cuantía', 'demanda.pdf', DocumentType::CourtFiling],
            'lease contract before generic contract' => ['Contrato de Arrendamiento Urbano', 'contrato.pdf', DocumentType::LeaseAgreement],
            'employment contract before generic contract' => ['Contrato Individual de Trabajo', null, DocumentType::EmploymentContract],
            'amendment before generic contract' => ['Adenda al Contrato de Prestación de Servicios', null, DocumentType::Amendment],
            'notarial deed' => ['Escritura Pública de Compraventa', null, DocumentType::NotarialDeed],
            'power of attorney' => ['Mandato Judicial Amplio', null, DocumentType::PowerOfAttorney],
            'affidavit' => ['Declaración Jurada Simple', null, DocumentType::Affidavit],
            'tax document' => ['Formulario 29 Tributario SII', null, DocumentType::TaxDocument],
            'invoice' => ['Factura Electrónica de Servicios', null, DocumentType::Invoice],
            'generic service agreement' => ['Contrato de Prestación de Servicios Profesionales', null, DocumentType::Contract],
            'unknown non-empty label falls back to other' => ['Reglamento Interno de Convivencia', null, DocumentType::Other],
            'empty inputs return null' => [null, null, null],
        ];
    }
}
