<?php

declare(strict_types=1);

namespace App\DTOs;

readonly class ScrapingResult
{
    public function __construct(
        public int $fetched,
        public int $created,
        public int $skipped,
        public int $filtered,
        public int $failed,
        public int $durationMs,
    ) {}
}
