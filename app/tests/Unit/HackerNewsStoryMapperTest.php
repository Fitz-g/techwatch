<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\DTOs\StoryData;
use App\Services\HackerNews\HackerNewsStoryMapper;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class HackerNewsStoryMapperTest extends TestCase
{
    private HackerNewsStoryMapper $mapper;

    protected function setUp(): void
    {
        parent::setUp();
        $this->mapper = new HackerNewsStoryMapper();
    }

    public function test_maps_valid_story_to_story_data(): void
    {
        $data = $this->validStory();

        $result = $this->mapper->map($data);

        $this->assertInstanceOf(StoryData::class, $result);
        $this->assertSame(42_000_000, $result->externalId);
        $this->assertSame('Test Article Title', $result->title);
        $this->assertSame('https://example.com/article', $result->url);
        $this->assertSame('hacker_news', $result->source);
        $this->assertSame(250, $result->score);
    }

    public function test_converts_unix_timestamp_to_carbon(): void
    {
        $timestamp = 1_700_000_000;
        $data      = array_merge($this->validStory(), ['time' => $timestamp]);

        $result = $this->mapper->map($data);

        $this->assertInstanceOf(StoryData::class, $result);
        $this->assertInstanceOf(Carbon::class, $result->datePublished);
        $this->assertSame($timestamp, $result->datePublished->getTimestamp());
    }

    public function test_returns_null_when_id_is_missing(): void
    {
        $data = $this->validStory();
        unset($data['id']);

        $this->assertNull($this->mapper->map($data));
    }

    public function test_returns_null_when_title_is_missing(): void
    {
        $data = $this->validStory();
        unset($data['title']);

        $this->assertNull($this->mapper->map($data));
    }

    public function test_returns_null_when_title_is_empty(): void
    {
        $data          = $this->validStory();
        $data['title'] = '';

        $this->assertNull($this->mapper->map($data));
    }

    public function test_returns_null_when_url_is_missing(): void
    {
        $data = $this->validStory();
        unset($data['url']);

        $this->assertNull($this->mapper->map($data));
    }

    public function test_returns_null_when_url_is_empty(): void
    {
        $data        = $this->validStory();
        $data['url'] = '';

        $this->assertNull($this->mapper->map($data));
    }

    public function test_returns_null_when_score_is_missing(): void
    {
        $data = $this->validStory();
        unset($data['score']);

        $this->assertNull($this->mapper->map($data));
    }

    public function test_returns_null_when_timestamp_is_zero(): void
    {
        $data         = $this->validStory();
        $data['time'] = 0;

        $this->assertNull($this->mapper->map($data));
    }

    public function test_returns_null_when_timestamp_is_negative(): void
    {
        $data         = $this->validStory();
        $data['time'] = -1;

        $this->assertNull($this->mapper->map($data));
    }

    public function test_returns_null_when_timestamp_is_not_an_integer(): void
    {
        $data         = $this->validStory();
        $data['time'] = 'not-a-timestamp';

        $this->assertNull($this->mapper->map($data));
    }

    public function test_returns_null_when_id_is_not_an_integer(): void
    {
        $data       = $this->validStory();
        $data['id'] = 'string-id';

        $this->assertNull($this->mapper->map($data));
    }

    // Note: business-rule filters (type, score threshold, deleted, dead)
    // are tested in HackerNewsScrapeServiceTest — not the mapper's responsibility.

    /**
     * @return array<string, mixed>
     */
    private function validStory(): array
    {
        return [
            'id'    => 42_000_000,
            'type'  => 'story',
            'title' => 'Test Article Title',
            'url'   => 'https://example.com/article',
            'score' => 250,
            'time'  => 1_700_000_000,
            'by'    => 'author123',
        ];
    }
}
