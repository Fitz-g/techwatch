<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Exceptions\HackerNewsApiException;

interface ApiClientInterface
{
    /**
     * Fetch the list of top story IDs.
     *
     * @return int[]
     *
     * @throws HackerNewsApiException
     */
    public function fetchTopStoryIds(int $limit): array;

    /**
     * Fetch a single story by ID.
     * Returns null if the story has been deleted or does not exist.
     *
     * @return array<string, mixed>|null
     *
     * @throws HackerNewsApiException
     */
    public function fetchStory(int $id): ?array;
}
