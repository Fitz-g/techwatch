<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ScrapeLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'source',
        'started_at',
        'finished_at',
        'status',
        'articles_created',
        'articles_skipped',
        'articles_filtered',
        'articles_failed',
        'error_message',
    ];

    protected $casts = [
        'started_at'  => 'datetime',
        'finished_at' => 'datetime',
        'created_at'  => 'datetime',
    ];
}
