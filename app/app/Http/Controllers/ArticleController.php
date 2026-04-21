<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ArticleController extends Controller
{
    public function index(Request $request): Response
    {
        $source = $request->query('source');

        $articles = Article::query()
            ->when($source, fn ($q) => $q->bySource($source))
            ->recent()
            ->paginate(20)
            ->withQueryString();

        $sources = Article::query()
            ->distinct()
            ->orderBy('source')
            ->pluck('source');

        return Inertia::render('Articles/Index', [
            'articles' => $articles,
            'sources'  => $sources,
            'filters'  => ['source' => $source],
        ]);
    }
}
