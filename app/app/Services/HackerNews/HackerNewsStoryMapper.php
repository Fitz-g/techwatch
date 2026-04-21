<?php

declare(strict_types=1);

namespace App\Services\HackerNews;

use App\DTOs\StoryData;
use Carbon\Carbon;

class HackerNewsStoryMapper
{
    private const SOURCE = 'hacker_news';

    /**
     * Map a raw HN API response to a StoryData DTO.
     * Returns null only for structural issues (missing required fields, invalid timestamp).
     * Business-rule filtering (score, type, deleted, dead) is handled by the service.
     *
     * @param array<string, mixed> $data
     */
    public function map(array $data): ?StoryData
    {
        if (!$this->hasRequiredFields($data)) {
            return null;
        }

        $datePublished = $this->parseTimestamp($data['time']);

        if ($datePublished === null) {
            return null;
        }

        return new StoryData(
            externalId:    (int) $data['id'],
            title:         (string) $data['title'],
            url:           (string) $data['url'],
            source:        self::SOURCE,
            score:         (int) $data['score'],
            datePublished: $datePublished,
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    private function hasRequiredFields(array $data): bool
    {
        return isset($data['id'], $data['title'], $data['url'], $data['score'], $data['time'])
            && is_int($data['id'])
            && !empty($data['title'])
            && !empty($data['url']);
    }

    private function parseTimestamp(mixed $timestamp): ?Carbon
    {
        if (!is_int($timestamp) || $timestamp <= 0) {
            return null;
        }

        return Carbon::createFromTimestamp($timestamp);
    }
}
