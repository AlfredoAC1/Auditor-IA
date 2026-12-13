<?php

declare(strict_types=1);

namespace Tests\Feature\Demo;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RecordingRoutesTest extends TestCase
{
    public function test_recording_routes_are_disabled_by_default_and_return_404(): void
    {
        $this->assertFalse((bool) config('demo.recording.enabled'));

        $this->get('/_recording/01-carga')->assertNotFound();
    }

    public function test_recording_scenes_render_without_database_queries_when_invoked(): void
    {
        DB::enableQueryLog();
        DB::flushQueryLog();

        foreach (['01-carga', '02-riesgos', '03-acciones', '04-contexto'] as $scene) {
            $response = app(\App\Http\Controllers\RecordingSceneController::class)($scene);
            $html = $response->render();

            $this->assertNotEmpty($html);
            $this->assertStringContainsString('Contrato_Prestacion_Servicios_TI_2026.pdf', $html);
        }

        $this->assertCount(0, DB::getQueryLog());
        DB::disableQueryLog();
    }
}
