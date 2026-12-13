<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class DesignSystemComplianceTest extends TestCase
{
    /**
     * Views temporarily exempted while migrating. Must remain empty.
     *
     * @var array<int, string>
     */
    private const ALLOWLIST = [];

    /**
     * @var array<string, string>
     */
    private const FORBIDDEN_PATTERNS = [
        'legacy color/shadow token' => '/\b(gunmetal|navy-|shadow-brutal|text-icy|bg-icy|border-icy)\b/',
        'excessive border radius' => '/\brounded-(xl|2xl|3xl)\b/',
        'gradient utility' => '/\bbg-(gradient|linear)-/',
        'backdrop/glow/blur effect' => '/\b(backdrop-blur|blur-|drop-shadow-)/',
        'decorative pulse/bounce' => '/\b(animate-pulse|animate-bounce)\b/',
        'pure black or dark variant' => '/(\btext-black\b|\bbg-black\b|\bdark:|#000000\b)/',
        'arbitrary hex color in utility' => '/(?:bg|text|border|from|to|via)-\[#[0-9A-Fa-f]{3,8}\]/',
        'external Google Fonts link' => '/fonts\.googleapis\.com|fonts\.gstatic\.com/',
    ];

    public function test_all_blade_views_comply_with_editorial_design_system(): void
    {
        $viewsPath = resource_path('views');
        $violations = [];

        foreach (File::allFiles($viewsPath) as $file) {
            $relativePath = str_replace('\\', '/', $file->getRelativePathname());
            if (in_array($relativePath, self::ALLOWLIST, true)) {
                continue;
            }

            $lines = file($file->getPathname(), FILE_IGNORE_NEW_LINES) ?: [];
            foreach ($lines as $index => $line) {
                foreach (self::FORBIDDEN_PATTERNS as $rule => $pattern) {
                    if (preg_match($pattern, $line) === 1) {
                        $violations[] = sprintf(
                            '%s:%d [%s] %s',
                            $relativePath,
                            $index + 1,
                            $rule,
                            trim($line)
                        );
                    }
                }
            }
        }

        $this->assertSame(
            [],
            $violations,
            "Design system violations detected:\n" . implode("\n", $violations)
        );
    }
}
