<?php

declare(strict_types=1);

namespace App\DTOs;

use Carbon\Carbon;

readonly class StoryData
{
    public function __construct(
        public int    $externalId,
        public string $title,
        public string $url,
        public string $source,
        public int    $score,
        public Carbon $datePublished,
    ) {}
}
