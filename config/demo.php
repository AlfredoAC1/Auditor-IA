<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Landing walkthrough (audit flow carousel)
    |--------------------------------------------------------------------------
    |
    | Ordered steps rendered by App\View\Components\Landing\AuditWalkthrough.
    | Each `key` maps by convention to:
    |   - public/{media_path}/{key}.mp4 | .webm | .webp (generated assets)
    |   - resources/views/recording/scenes/{key}.blade.php (recording scene)
    |   - the choreography entry with the same key in scripts/demo-recorder/record.mjs
    |
    */

    'walkthrough' => [
        'media_path' => 'media/walkthrough',

        'steps' => [
            [
                'key' => '01-carga',
                'title' => 'Carga y análisis del contrato',
                'summary' => 'Suba un PDF o DOCX. El texto se extrae y se analiza en segundo plano mientras usted sigue trabajando.',
                'citation' => 'PDF · DOCX · hasta 50 MB',
                'duration' => 9,
            ],
            [
                'key' => '02-riesgos',
                'title' => 'Cláusulas de riesgo con cita legal',
                'summary' => 'Cada hallazgo se clasifica por severidad y se vincula al artículo que lo fundamenta.',
                'citation' => 'Código Civil · Ley 19.496 · Ley 19.628',
                'duration' => 9,
            ],
            [
                'key' => '03-acciones',
                'title' => 'Acciones sugeridas',
                'summary' => 'Recomendaciones concretas y priorizadas para negociar o corregir cada cláusula observada.',
                'citation' => 'Priorizadas por severidad',
                'duration' => 8,
            ],
            [
                'key' => '04-contexto',
                'title' => 'Análisis contextual con anexos',
                'summary' => 'Adjunte anexos, bases o correos y contraste el contrato con su contexto documental.',
                'citation' => 'Contrato + documentos de respaldo',
                'duration' => 9,
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Demo recording routes
    |--------------------------------------------------------------------------
    |
    | Mock scenes rendered at /_recording/{scene} for Playwright. They are only
    | registered when the app runs in the local environment AND this flag is on.
    | In any other environment the routes do not exist (404).
    |
    */

    'recording' => [
        'enabled' => (bool) env('DEMO_RECORDING_ENABLED', false),
    ],

];
