<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\DTOs\StoryData;
use App\Models\Article;
use App\Repositories\ArticleRepository;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArticleRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private ArticleRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new ArticleRepository();
    }

    public function test_returns_empty_array_when_no_articles_exist(): void
    {
        $result = $this->repository->findExistingExternalIds([1, 2, 3], 'hacker_news');

        $this->assertSame([], $result);
    }

    public function test_returns_existing_external_ids_for_given_source(): void
    {
        Article::factory()->create(['external_id' => '100', 'external_source' => 'hacker_news']);
        Article::factory()->create(['external_id' => '200', 'external_source' => 'hacker_news']);
        Article::factory()->create(['external_id' => '300', 'external_source' => 'dev_to']);

        $result = $this->repository->findExistingExternalIds([100, 200, 300], 'hacker_news');

        $this->assertCount(2, $result);
        $this->assertContains(100, $result);
        $this->assertContains(200, $result);
        $this->assertNotContains(300, $result);
    }

    public function test_does_not_return_ids_from_other_sources(): void
    {
        Article::factory()->create(['external_id' => '42', 'external_source' => 'dev_to']);

        $result = $this->repository->findExistingExternalIds([42], 'hacker_news');

        $this->assertSame([], $result);
    }

    public function test_returns_empty_array_when_given_empty_ids(): void
    {
        $result = $this->repository->findExistingExternalIds([], 'hacker_news');

        $this->assertSame([], $result);
    }

    public function test_upsert_creates_new_article_and_returns_true(): void
    {
        $story = $this->makeStory(42);

        $created = $this->repository->upsertFromStory($story);

        $this->assertTrue($created);
        $this->assertDatabaseHas('articles', [
            'external_id'     => '42',
            'external_source' => 'hacker_news',
            'title'           => 'Story 42',
            'url'             => 'https://example.com/42',
            'status'          => 'pending',
        ]);
    }

    public function test_upsert_does_not_create_duplicate_and_returns_false(): void
    {
        $story = $this->makeStory(42);

        $this->repository->upsertFromStory($story);
        $created = $this->repository->upsertFromStory($story);

        $this->assertFalse($created);
        $this->assertSame(1, Article::count());
    }

    public function test_upsert_uses_external_id_and_source_as_unique_key(): void
    {
        // ID "1" in hacker_news and ID "1" in dev_to are two different articles —
        // each source has its own URL, which is realistic.
        $storyA = $this->makeStory(1, url: 'https://news.ycombinator.com/item?id=1', source: 'hacker_news');
        $storyB = $this->makeStory(1, url: 'https://dev.to/article-with-id-1', source: 'dev_to');

        $this->repository->upsertFromStory($storyA);
        $this->repository->upsertFromStory($storyB);

        // Same external_id but different sources → two distinct articles
        $this->assertSame(2, Article::count());
    }

    private function makeStory(int $id, string $url = '', string $source = 'hacker_news'): StoryData
    {
        return new StoryData(
            externalId:    $id,
            title:         "Story {$id}",
            url:           $url ?: "https://example.com/{$id}",
            source:        $source,
            score:         100,
            datePublished: Carbon::createFromTimestamp(1_700_000_000),
        );
    }
}
