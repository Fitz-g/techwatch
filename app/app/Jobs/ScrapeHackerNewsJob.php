<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\HackerNewsScrapeService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Log;

class ScrapeHackerNewsJob implements ShouldQueue
{
    use Queueable;

    public int   $tries   = 3;
    public array $backoff  = [60, 300, 900];
    public int   $timeout = 300;

    public function __construct(
        private readonly int $limit = 50,
    ) {}

    public function handle(HackerNewsScrapeService $service): void
    {
        $result = $service->scrape($this->limit);

        Log::info('ScrapeHackerNewsJob completed', [
            'fetched'    => $result->fetched,
            'created'    => $result->created,
            'skipped'    => $result->skipped,
            'filtered'   => $result->filtered,
            'failed'     => $result->failed,
            'duration_ms' => $result->durationMs,
        ]);
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('ScrapeHackerNewsJob failed after all retries', [
            'message' => $exception->getMessage(),
            'limit'   => $this->limit,
        ]);
    }

    /**
     * Prevent overlapping jobs — only one scrape can run at a time.
     *
     * @return array<int, WithoutOverlapping>
     */
    public function middleware(): array
    {
        // expireAfter ensures the lock is released even if the worker dies (OOM, SIGKILL)
        // 600s = 2× the job timeout (300s), giving enough buffer for retries
        return [(new WithoutOverlapping('scrape-hacker-news'))->expireAfter(600)];
    }
}
