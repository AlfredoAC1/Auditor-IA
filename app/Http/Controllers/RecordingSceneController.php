<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\Demo\StaticDemoDataset;
use Illuminate\View\View;

/**
 * Renders deterministic mock scenes for Playwright walkthrough recording.
 * Routes pointing here are registered only in local environments when
 * config('demo.recording.enabled') is true.
 */
class RecordingSceneController extends Controller
{
    public function __invoke(string $scene): View
    {
        $view = "recording.scenes.{$scene}";

        if (! view()->exists($view)) {
            abort(404);
        }

        return view($view, [
            'contract' => StaticDemoDataset::walkthroughContract(),
            'user' => StaticDemoDataset::user(),
        ]);
    }
}
