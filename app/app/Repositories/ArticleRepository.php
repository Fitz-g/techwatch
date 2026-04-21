<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\ArticleRepositoryInterface;
use App\DTOs\StoryData;
use App\Models\Article;

class ArticleRepository implements ArticleRepositoryInterface
{
    /**
     * @param  int[]  $externalIds
     * @return int[]
     */
    public function findExistingExternalIds(array $externalIds, string $source): array
    {
        if (empty($externalIds)) {
            return [];
        }

        return Article::query()
            ->where('external_source', $source)
            ->whereIn('external_id', array_map('strval', $externalIds))
            ->pluck('external_id')
            ->map(fn (string $id) => (int) $id)
            ->all();
    }

    public function upsertFromStory(StoryData $story): bool
    {
        $article = Article::updateOrCreate(
            [
                'external_id'     => (string) $story->externalId,
                'external_source' => $story->source,
            ],
            [
                'title'          => $story->title,
                'url'            => $story->url,
                'source'         => $story->source,
                'date_published' => $story->datePublished,
                'status'         => 'pending',
            ]
        );

        return $article->wasRecentlyCreated;
    }
}
