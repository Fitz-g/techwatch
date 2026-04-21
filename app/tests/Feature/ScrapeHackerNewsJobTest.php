<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\DTOs\ScrapingResult;
use App\Exceptions\HackerNewsApiException;
use App\Jobs\ScrapeHackerNewsJob;
use App\Services\HackerNewsScrapeService;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class ScrapeHackerNewsJobTest extends TestCase
{
    public function test_handle_calls_service_with_correct_limit(): void
    {
        $service = $this->createMock(HackerNewsScrapeService::class);
        $service->expects($this->once())
            ->method('scrape')
            ->with(30)
            ->willReturn($this->makeResult());

        (new ScrapeHackerNewsJob(30))->handle($service);
    }

    public function test_handle_uses_default_limit_of_50(): void
    {
        $service = $this->createMock(HackerNewsScrapeService::class);
        $service->expects($this->once())
            ->method('scrape')
            ->with(50)
            ->willReturn($this->makeResult());

        (new ScrapeHackerNewsJob())->handle($service);
    }

    public function test_has_without_overlapping_middleware(): void
    {
        $middleware = (new ScrapeHackerNewsJob())->middleware();

        $this->assertCount(1, $middleware);
        $this->assertInstanceOf(WithoutOverlapping::class, $middleware[0]);
    }

    public function test_without_overlapping_has_expiry(): void
    {
        $middleware = (new ScrapeHackerNewsJob())->middleware()[0];

        // Verify expiresAt is set by checking the releaseAfter property is not null.
        // WithoutOverlapping stores the expiry in the `expiresAt` property (public via Reflector).
        $reflection = new \ReflectionClass($middleware);
        $property   = $reflection->getProperty('expiresAfter');
        $property->setAccessible(true);

        $this->assertNotNull($property->getValue($middleware), 'WithoutOverlapping must have an expiry to avoid zombie locks.');
    }

    public function test_failed_logs_error_with_exception_details(): void
    {
        Log::spy();

        (new ScrapeHackerNewsJob(50))->failed(new HackerNewsApiException('Connection refused'));

        Log::shouldHaveReceived('error')
            ->once()
            ->with(
                'ScrapeHackerNewsJob failed after all retries',
                \Mockery::on(fn (array $context) =>
                    $context['message'] === 'Connection refused'
                    && $context['limit'] === 50
                )
            );
    }

    public function test_job_retry_policy_is_correct(): void
    {
        $job = new ScrapeHackerNewsJob();

        $this->assertSame(3, $job->tries);
        $this->assertSame([60, 300, 900], $job->backoff);
        $this->assertSame(300, $job->timeout);
    }

    public function test_handle_logs_result_on_success(): void
    {
        Log::spy();

        $result = $this->makeResult(fetched: 10, created: 8, skipped: 2);

        $service = $this->createMock(HackerNewsScrapeService::class);
        $service->method('scrape')->willReturn($result);

        (new ScrapeHackerNewsJob())->handle($service);

        Log::shouldHaveReceived('info')
            ->once()
            ->with(
                'ScrapeHackerNewsJob completed',
                \Mockery::on(fn (array $context) =>
                    $context['fetched'] === 10
                    && $context['created'] === 8
                    && $context['skipped'] === 2
                )
            );
    }

    private function makeResult(
        int $fetched = 0,
        int $created = 0,
        int $skipped = 0,
        int $filtered = 0,
        int $failed = 0,
    ): ScrapingResult {
        return new ScrapingResult(
            fetched:    $fetched,
            created:    $created,
            skipped:    $skipped,
            filtered:   $filtered,
            failed:     $failed,
            durationMs: 100,
        );
    }
}
