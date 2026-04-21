<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Article extends Model
{
    /** @use HasFactory<\Database\Factories\ArticleFactory> */
    use HasFactory;

    protected $fillable = [
        'title',
        'url',
        'source',
        'date_published',
        'summary',
        'category',
        'status',
        'external_id',
        'external_source',
        'hn_score',
    ];

    protected $casts = [
        'date_published' => 'datetime',
        'hn_score'       => 'integer',
    ];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    public function scopeBySource(Builder $query, string $source): Builder
    {
        return $query->where('source', $source);
    }

    public function scopeRecent(Builder $query): Builder
    {
        return $query->orderByDesc('date_published');
    }
}
