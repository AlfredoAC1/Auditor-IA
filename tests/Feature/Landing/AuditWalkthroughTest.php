<?php

declare(strict_types=1);

namespace Tests\Feature\Landing;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AuditWalkthroughTest extends TestCase
{
    public function test_landing_renders_all_four_walkthrough_steps(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Carga y análisis del contrato');
        $response->assertSee('Cláusulas de riesgo con cita legal');
        $response->assertSee('Acciones sugeridas');
        $response->assertSee('Análisis contextual con anexos');
    }

    public function test_walkthrough_renders_accessible_video_attributes_when_media_exists(): void
    {
        $mediaDir = public_path(config('demo.walkthrough.media_path', 'media/walkthrough'));
        $dummyMp4 = $mediaDir . DIRECTORY_SEPARATOR . '01-carga.mp4';
        $created = false;

        if (! File::exists($dummyMp4)) {
            File::ensureDirectoryExists($mediaDir);
            File::put($dummyMp4, 'placeholder');
            $created = true;
        }

        try {
            $html = $this->blade('<x-landing.audit-walkthrough />');

            $html->assertSee('role="tablist"', false);
            $html->assertSee('role="tabpanel"', false);
            $html->assertSee('muted', false);
            $html->assertSee('playsinline', false);
            $html->assertSee('preload="metadata"', false);
            $html->assertSee('01-carga.mp4', false);
        } finally {
            if ($created && File::exists($dummyMp4)) {
                File::delete($dummyMp4);
            }
        }
    }
}
