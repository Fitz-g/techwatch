<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\ApiClientInterface;
use App\Contracts\ArticleRepositoryInterface;
use App\DTOs\ScrapingResult;
use App\Exceptions\HackerNewsApiException;
use App\Models\ScrapeLog;
use App\Services\HackerNews\HackerNewsStoryMapper;
use Illuminate\Support\Facades\Log;

class HackerNewsScrapeService
{
    private const SOURCE           = 'hacker_news';
    private const MIN_SCORE        = 10;

    public function __construct(
        private readonly ApiClientInterface        $apiClient,
        private readonly HackerNewsStoryMapper     $mapper,
        private readonly ArticleRepositoryInterface $repository,
        // Default: 2000ms = 30 req/min, matching project conventions.
        // Override via config('scraping.hacker_news.inter_request_delay_ms') or pass 0 in tests.
        private readonly int                       $interRequestDelayMs = 2000,
    ) {}

    /**
     * @throws HackerNewsApiException if the top stories list cannot be fetched
     */
    public function scrape(int $limit = 50): ScrapingResult
    {
        $startTime = hrtime(true);
        $log       = $this->startScrapeLog();

        try {
            [$created, $skipped, $filtered, $failed, $fetched] = $this->processBatch($limit);

            $durationMs = $this->elapsedMs($startTime);

            $this->completeScrapeLog($log, $created, $skipped, $filtered, $failed);

            return new ScrapingResult(
                fetched:    $fetched,
                created:    $created,
                skipped:    $skipped,
                filtered:   $filtered,
                failed:     $failed,
                durationMs: $durationMs,
            );
        } catch (HackerNewsApiException $e) {
            $this->failScrapeLog($log, $e->getMessage());
            throw $e;
        }
    }

    /**
     * @return array{int, int, int, int, int} [created, skipped, filtered, failed, fetched]
     *
     * @throws HackerNewsApiException
     */
    private function processBatch(int $limit): array
    {
        $allIds      = $this->apiClient->fetchTopStoryIds($limit);
        $existingIds = $this->repository->findExistingExternalIds($allIds, self::SOURCE);
        $newIds      = array_values(array_diff($allIds, $existingIds));

        $skipped  = count($existingIds);
        $created  = 0;
        $filtered = 0;
        $failed   = 0;
        $fetched  = 0;

        foreach ($newIds as $id) {
            $this->waitBetweenRequests();

            try {
                $data = $this->apiClient->fetchStory($id);

                if ($data === null) {
                    $filtered++;
                    continue;
                }

                $fetched++;

                if ($this->isFilteredByBusinessRules($data)) {
                    $filtered++;
                    continue;
                }

                $story = $this->mapper->map($data);

                if ($story === null) {
                    $filtered++;
                    continue;
                }

                $wasCreated = $this->repository->upsertFromStory($story);
                $wasCreated ? $created++ : $skipped++;
            } catch (\Throwable $e) {
                $failed++;
                Log::warning('Failed to process HN story', [
                    'story_id' => $id,
                    'error'    => $e->getMessage(),
                ]);
            }
        }

        return [$created, $skipped, $filtered, $failed, $fetched];
    }

    /**
     * @param array<string, mixed> $data
     */
    private function isFilteredByBusinessRules(array $data): bool
    {
        if (($data['type'] ?? '') !== 'story') {
            return true;
        }

        if (empty($data['url'])) {
            return true;
        }

        if (($data['score'] ?? 0) < self::MIN_SCORE) {
            return true;
        }

        if (!empty($data['deleted'])) {
            return true;
        }

        if (!empty($data['dead'])) {
            return true;
        }

        return false;
    }

    private function startScrapeLog(): ScrapeLog
    {
        return ScrapeLog::create([
            'source'     => self::SOURCE,
            'started_at' => now(),
            'status'     => 'running',
        ]);
    }

    private function completeScrapeLog(
        ScrapeLog $log,
        int $created,
        int $skipped,
        int $filtered,
        int $failed,
    ): void {
        $log->update([
            'finished_at'       => now(),
            'status'            => $failed > 0 ? 'partial' : 'success',
            'articles_created'  => $created,
            'articles_skipped'  => $skipped,
            'articles_filtered' => $filtered,
            'articles_failed'   => $failed,
        ]);
    }

    private function failScrapeLog(ScrapeLog $log, string $errorMessage): void
    {
        $log->update([
            'finished_at'   => now(),
            'status'        => 'failed',
            'error_message' => $errorMessage,
        ]);
    }

    private function waitBetweenRequests(): void
    {
        if ($this->interRequestDelayMs > 0) {
            usleep($this->interRequestDelayMs * 1000);
        }
    }

    private function elapsedMs(int $startTime): int
    {
        return (int) ((hrtime(true) - $startTime) / 1_000_000);
    }
}
