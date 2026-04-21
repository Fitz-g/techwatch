<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

class HackerNewsApiException extends RuntimeException
{
    public static function failedToFetchTopStories(\Throwable $previous): self
    {
        return new self(
            'Failed to fetch Hacker News top stories list.',
            previous: $previous,
        );
    }

    public static function unexpectedStatusCode(int $storyId, int $statusCode): self
    {
        return new self(
            "Unexpected HTTP status {$statusCode} while fetching story #{$storyId}.",
        );
    }
}
