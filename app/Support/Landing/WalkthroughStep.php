<?php

declare(strict_types=1);

namespace App\Support\Landing;

final readonly class WalkthroughStep
{
    public function __construct(
        public string $key,
        public string $index,
        public string $title,
        public string $summary,
        public string $citation,
        public ?string $videoMp4,
        public ?string $videoWebm,
        public ?string $poster,
        public int $durationSeconds,
        public bool $hasVideo,
    ) {}
}
