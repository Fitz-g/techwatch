<?php

declare(strict_types=1);

return [

    'hacker_news' => [
        /*
         * Delay between individual story HTTP requests, in milliseconds.
         * Default: 2000ms = 30 requests/minute, respecting the project conventions.
         * Reduce only after confirming no rate limiting from Firebase HN API.
         */
        'inter_request_delay_ms' => (int) env('HN_INTER_REQUEST_DELAY_MS', 2000),
    ],

];
