<?php

declare(strict_types=1);

namespace App\View\Components\Landing;

use App\Support\Landing\WalkthroughStep;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\File;
use Illuminate\View\Component;

class AuditWalkthrough extends Component
{
    /** @var array<int, WalkthroughStep> */
    public array $steps = [];

    public function __construct()
    {
        $mediaPath = trim((string) config('demo.walkthrough.media_path', 'media/walkthrough'), '/');
        $rawSteps = config('demo.walkthrough.steps', []);

        foreach (array_values($rawSteps) as $idx => $raw) {
            $key = (string) ($raw['key'] ?? '');
            $mp4Relative = "{$mediaPath}/{$key}.mp4";
            $webmRelative = "{$mediaPath}/{$key}.webm";
            $posterRelative = "{$mediaPath}/{$key}.webp";

            $hasMp4 = $key !== '' && File::exists(public_path($mp4Relative));
            $hasWebm = $key !== '' && File::exists(public_path($webmRelative));
            $hasPoster = $key !== '' && File::exists(public_path($posterRelative));

            $this->steps[] = new WalkthroughStep(
                key: $key,
                index: str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT),
                title: (string) ($raw['title'] ?? ''),
                summary: (string) ($raw['summary'] ?? ''),
                citation: (string) ($raw['citation'] ?? ''),
                videoMp4: $hasMp4 ? asset($mp4Relative) : null,
                videoWebm: $hasWebm ? asset($webmRelative) : null,
                poster: $hasPoster ? asset($posterRelative) : null,
                durationSeconds: max(4, (int) ($raw['duration'] ?? 8)),
                hasVideo: $hasMp4 || $hasWebm,
            );
        }
    }

    public function render(): View
    {
        return view('components.landing.audit-walkthrough');
    }
}
