<?php

declare(strict_types=1);

namespace App\Services\HackerNews;

use App\Contracts\ApiClientInterface;
use App\Exceptions\HackerNewsApiException;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\RequestException;

class HackerNewsApiClient implements ApiClientInterface
{
    private const BASE_URL         = 'https://hacker-news.firebaseio.com/v0';
    private const CONNECT_TIMEOUT  = 10;
    private const READ_TIMEOUT     = 30;
    private const USER_AGENT       = 'TechWatch/1.0';

    public function __construct(
        private readonly HttpFactory $http,
    ) {}

    /**
     * @return int[]
     *
     * @throws HackerNewsApiException
     */
    public function fetchTopStoryIds(int $limit): array
    {
        try {
            $response = $this->buildRequest()
                ->get(self::BASE_URL . '/topstories.json');

            $response->throw();

            $ids = $response->json();

            if (!is_array($ids)) {
                throw new HackerNewsApiException('Top stories response is not a valid array.');
            }

            return array_slice($ids, 0, $limit);
        } catch (HackerNewsApiException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw HackerNewsApiException::failedToFetchTopStories($e);
        }
    }

    /**
     * @return array<string, mixed>|null
     *
     * @throws HackerNewsApiException
     */
    public function fetchStory(int $id): ?array
    {
        try {
            $response = $this->buildRequest()
                ->get(self::BASE_URL . "/item/{$id}.json");

            if ($response->status() === 429) {
                throw new HackerNewsApiException('Rate limited by Hacker News API (429).');
            }

            if ($response->serverError()) {
                throw HackerNewsApiException::unexpectedStatusCode($id, $response->status());
            }

            $data = $response->json();

            // Firebase returns null for deleted or non-existent items
            return is_array($data) ? $data : null;
        } catch (HackerNewsApiException $e) {
            throw $e;
        } catch (RequestException $e) {
            throw HackerNewsApiException::unexpectedStatusCode($id, $e->response->status());
        } catch (\Throwable $e) {
            throw new HackerNewsApiException(
                "Failed to fetch story #{$id}: {$e->getMessage()}",
                previous: $e,
            );
        }
    }

    private function buildRequest(): \Illuminate\Http\Client\PendingRequest
    {
        return $this->http
            ->withHeaders(['User-Agent' => self::USER_AGENT])
            ->connectTimeout(self::CONNECT_TIMEOUT)
            ->timeout(self::READ_TIMEOUT);
    }
}
