<?php

declare(strict_types=1);

namespace App\Contracts;

use App\DTOs\StoryData;

interface ArticleRepositoryInterface
{
    /**
     * Return which of the given external IDs already exist in the database for a given source.
     * Uses a single WHERE IN query — never N+1.
     *
     * @param  int[]  $externalIds
     * @return int[]
     */
    public function findExistingExternalIds(array $externalIds, string $source): array;

    /**
     * Insert or update an article from a StoryData DTO.
     * Uses (external_id, external_source) as the unique key to handle race conditions.
     *
     * @return bool true if the article was created, false if it already existed.
     */
    public function upsertFromStory(StoryData $story): bool;
}
