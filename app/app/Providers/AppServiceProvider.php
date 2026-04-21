<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\ApiClientInterface;
use App\Contracts\ArticleRepositoryInterface;
use App\Repositories\ArticleRepository;
use App\Services\HackerNews\HackerNewsApiClient;
use App\Services\HackerNews\HackerNewsStoryMapper;
use App\Services\HackerNewsScrapeService;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ApiClientInterface::class, function () {
            return new HackerNewsApiClient(
                $this->app->make(HttpFactory::class),
            );
        });

        $this->app->bind(ArticleRepositoryInterface::class, ArticleRepository::class);

        // Explicit binding so the delay is read from config rather than the constructor default.
        // Tests bypass this by instantiating HackerNewsScrapeService directly with interRequestDelayMs: 0.
        $this->app->bind(HackerNewsScrapeService::class, function ($app) {
            return new HackerNewsScrapeService(
                apiClient:           $app->make(ApiClientInterface::class),
                mapper:              $app->make(HackerNewsStoryMapper::class),
                repository:          $app->make(ArticleRepositoryInterface::class),
                interRequestDelayMs: (int) config('scraping.hacker_news.inter_request_delay_ms', 2000),
            );
        });
    }

    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);
    }
}
