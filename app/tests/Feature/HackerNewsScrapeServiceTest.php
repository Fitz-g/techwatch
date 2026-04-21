<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\ApiClientInterface;
use App\DTOs\ScrapingResult;
use App\Exceptions\HackerNewsApiException;
use App\Models\ScrapeLog;
use App\Repositories\ArticleRepository;
use App\Services\HackerNews\HackerNewsStoryMapper;
use App\Services\HackerNewsScrapeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\MockObject\MockObject;
use Tests\TestCase;

class HackerNewsScrapeServiceTest extends TestCase
{
    use RefreshDatabase;

    private MockObject&ApiClientInterface $apiClient;
    private HackerNewsScrapeService       $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->apiClient = $this->createMock(ApiClientInterface::class);

        $this->service = new HackerNewsScrapeService(
            apiClient:            $this->apiClient,
            mapper:               new HackerNewsStoryMapper(),
            repository:           new ArticleRepository(),
            interRequestDelayMs:  0,
        );
    }

    public function test_creates_articles_for_new_stories(): void
    {
        $this->apiClient
            ->expects($this->once())
            ->method('fetchTopStoryIds')
            ->willReturn([1, 2, 3]);

        $this->apiClient
            ->expects($this->exactly(3))
            ->method('fetchStory')
            ->willReturnCallback(fn (int $id) => $this->storyFixture($id));

        $result = $this->service->scrape(3);

        $this->assertInstanceOf(ScrapingResult::class, $result);
        $this->assertSame(3, $result->created);
        $this->assertSame(0, $result->skipped);
        $this->assertSame(3, $result->fetched);
    }

    public function test_skips_stories_already_in_database_without_api_call(): void
    {
        // Pre-create articles 1 and 2 in the DB
        \App\Models\Article::factory()->create(['external_id' => '1', 'external_source' => 'hacker_news']);
        \App\Models\Article::factory()->create(['external_id' => '2', 'external_source' => 'hacker_news']);

        $this->apiClient
            ->method('fetchTopStoryIds')
            ->willReturn([1, 2, 3]);

        // fetchStory must only be called for ID 3 — not 1 or 2
        $this->apiClient
            ->expects($this->once())
            ->method('fetchStory')
            ->with(3)
            ->willReturn($this->storyFixture(3));

        $result = $this->service->scrape(3);

        $this->assertSame(1, $result->created);
        $this->assertSame(2, $result->skipped);
    }

    public function test_filters_stories_with_type_job(): void
    {
        $this->apiClient->method('fetchTopStoryIds')->willReturn([10]);
        $this->apiClient->method('fetchStory')->willReturn(
            array_merge($this->storyFixture(10), ['type' => 'job'])
        );

        $result = $this->service->scrape(1);

        $this->assertSame(0, $result->created);
        $this->assertSame(1, $result->filtered);
    }

    public function test_filters_stories_with_score_below_minimum(): void
    {
        $this->apiClient->method('fetchTopStoryIds')->willReturn([10]);
        $this->apiClient->method('fetchStory')->willReturn(
            array_merge($this->storyFixture(10), ['score' => 5])
        );

        $result = $this->service->scrape(1);

        $this->assertSame(0, $result->created);
        $this->assertSame(1, $result->filtered);
    }

    public function test_filters_dead_stories(): void
    {
        $this->apiClient->method('fetchTopStoryIds')->willReturn([10]);
        $this->apiClient->method('fetchStory')->willReturn(
            array_merge($this->storyFixture(10), ['dead' => true])
        );

        $result = $this->service->scrape(1);

        $this->assertSame(0, $result->created);
        $this->assertSame(1, $result->filtered);
    }

    public function test_filters_deleted_stories(): void
    {
        $this->apiClient->method('fetchTopStoryIds')->willReturn([10]);
        $this->apiClient->method('fetchStory')->willReturn(
            array_merge($this->storyFixture(10), ['deleted' => true])
        );

        $result = $this->service->scrape(1);

        $this->assertSame(0, $result->created);
        $this->assertSame(1, $result->filtered);
    }

    public function test_filters_stories_without_url(): void
    {
        $this->apiClient->method('fetchTopStoryIds')->willReturn([10]);
        $story = $this->storyFixture(10);
        unset($story['url']);
        $this->apiClient->method('fetchStory')->willReturn($story);

        $result = $this->service->scrape(1);

        $this->assertSame(0, $result->created);
        $this->assertSame(1, $result->filtered);
    }

    public function test_counts_null_api_responses_as_filtered(): void
    {
        $this->apiClient->method('fetchTopStoryIds')->willReturn([1, 2]);
        $this->apiClient->method('fetchStory')->willReturn(null);

        $result = $this->service->scrape(2);

        $this->assertSame(0, $result->created);
        $this->assertSame(0, $result->fetched);
        $this->assertSame(2, $result->filtered);
    }

    public function test_counts_individual_story_exceptions_as_failed(): void
    {
        $this->apiClient->method('fetchTopStoryIds')->willReturn([1, 2]);
        $this->apiClient
            ->method('fetchStory')
            ->willThrowException(new HackerNewsApiException('Timeout'));

        $result = $this->service->scrape(2);

        $this->assertSame(0, $result->created);
        $this->assertSame(2, $result->failed);
    }

    public function test_continues_processing_after_individual_story_failure(): void
    {
        $this->apiClient->method('fetchTopStoryIds')->willReturn([1, 2]);
        $this->apiClient
            ->method('fetchStory')
            ->willReturnCallback(function (int $id) {
                if ($id === 1) {
                    throw new HackerNewsApiException('Story 1 failed');
                }

                return $this->storyFixture(2);
            });

        $result = $this->service->scrape(2);

        $this->assertSame(1, $result->created);
        $this->assertSame(1, $result->failed);
    }

    public function test_throws_when_top_stories_fetch_fails(): void
    {
        $this->apiClient
            ->method('fetchTopStoryIds')
            ->willThrowException(new HackerNewsApiException('API down'));

        $this->expectException(HackerNewsApiException::class);

        $this->service->scrape();
    }

    public function test_scrape_log_status_is_failed_when_top_stories_fetch_fails(): void
    {
        $this->apiClient
            ->method('fetchTopStoryIds')
            ->willThrowException(new HackerNewsApiException('API down'));

        try {
            $this->service->scrape();
            $this->fail('Expected HackerNewsApiException was not thrown.');
        } catch (HackerNewsApiException) {
            // Exception interceptée manuellement pour que les assertions suivantes s'exécutent
        }

        $log = ScrapeLog::latest()->first();
        $this->assertNotNull($log);
        $this->assertSame('failed', $log->status);
        $this->assertSame('API down', $log->error_message);
        $this->assertNotNull($log->finished_at);
    }

    public function test_creates_scrape_log_on_success(): void
    {
        $this->apiClient->method('fetchTopStoryIds')->willReturn([1]);
        $this->apiClient->method('fetchStory')->willReturn($this->storyFixture(1));

        $this->service->scrape(1);

        $log = ScrapeLog::latest()->first();
        $this->assertNotNull($log);
        $this->assertSame('hacker_news', $log->source);
        $this->assertSame('success', $log->status);
        $this->assertSame(1, $log->articles_created);
        $this->assertNotNull($log->finished_at);
    }

    public function test_scrape_log_status_is_partial_when_some_stories_fail(): void
    {
        $this->apiClient->method('fetchTopStoryIds')->willReturn([1, 2]);
        $this->apiClient
            ->method('fetchStory')
            ->willReturnCallback(function (int $id) {
                if ($id === 1) {
                    throw new HackerNewsApiException('Failed');
                }

                return $this->storyFixture(2);
            });

        $this->service->scrape(2);

        $log = ScrapeLog::latest()->first();
        $this->assertSame('partial', $log->status);
    }

    public function test_does_not_create_duplicate_articles_on_repeated_scrape(): void
    {
        $this->apiClient->method('fetchTopStoryIds')->willReturn([1]);
        $this->apiClient->method('fetchStory')->willReturn($this->storyFixture(1));

        $this->service->scrape(1);
        $this->service->scrape(1);

        $this->assertSame(1, \App\Models\Article::count());
    }

    /**
     * @return array<string, mixed>
     */
    private function storyFixture(int $id): array
    {
        return [
            'id'    => $id,
            'type'  => 'story',
            'title' => "Story Title {$id}",
            'url'   => "https://example.com/story-{$id}",
            'score' => 100,
            'time'  => 1_700_000_000,
            'by'    => 'author',
        ];
    }
}
