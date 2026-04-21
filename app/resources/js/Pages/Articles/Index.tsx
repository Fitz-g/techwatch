import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';
import { Article, Paginated } from './types';

interface Props {
    articles: Paginated<Article>;
    sources: string[];
    filters: { source: string | null };
}

const STATUS_STYLES: Record<Article['status'], string> = {
    pending:   'bg-yellow-100 text-yellow-800',
    published: 'bg-green-100 text-green-800',
    ignored:   'bg-gray-100 text-gray-500',
};

function ArticleRow({ article }: { article: Article }) {
    const date = article.date_published
        ? new Date(article.date_published).toLocaleDateString('fr-FR', {
              day: '2-digit',
              month: 'short',
              year: 'numeric',
          })
        : '—';

    return (
        <div className="flex flex-col gap-1 border-b border-gray-100 px-6 py-4 hover:bg-gray-50">
            <div className="flex items-start justify-between gap-4">
                <a
                    href={article.url}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="text-sm font-medium text-indigo-700 hover:underline"
                >
                    {article.title}
                </a>
                <span
                    className={`shrink-0 rounded-full px-2 py-0.5 text-xs font-medium ${STATUS_STYLES[article.status]}`}
                >
                    {article.status}
                </span>
            </div>
            <div className="flex items-center gap-3 text-xs text-gray-400">
                <span>{article.source}</span>
                {article.category && <span>· {article.category}</span>}
                {article.hn_score !== null && <span>· ↑ {article.hn_score}</span>}
                <span>· {date}</span>
            </div>
        </div>
    );
}

function Pagination({ links }: { links: Paginated<unknown>['links'] }) {
    return (
        <div className="flex flex-wrap items-center gap-1 px-6 py-4">
            {links.map((link) => (
                <Link
                    key={link.label}
                    href={link.url ?? '#'}
                    preserveScroll
                    className={`rounded px-3 py-1 text-sm ${
                        link.active
                            ? 'bg-indigo-600 text-white'
                            : link.url
                              ? 'text-gray-600 hover:bg-gray-100'
                              : 'cursor-default text-gray-300'
                    }`}
                    dangerouslySetInnerHTML={{ __html: link.label }}
                />
            ))}
        </div>
    );
}

export default function ArticlesIndex({ articles, sources, filters }: Props) {
    function filterBySource(source: string | null): void {
        router.get(route('articles.index'), source ? { source } : {}, {
            preserveState: true,
            replace: true,
        });
    }

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Articles
                </h2>
            }
        >
            <Head title="Articles" />

            <div className="py-12">
                <div className="mx-auto max-w-5xl sm:px-6 lg:px-8">
                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">

                        {/* Source filter */}
                        <div className="flex flex-wrap gap-2 border-b border-gray-100 px-6 py-4">
                            <button
                                onClick={() => filterBySource(null)}
                                className={`rounded-full px-3 py-1 text-sm font-medium transition ${
                                    !filters.source
                                        ? 'bg-indigo-600 text-white'
                                        : 'bg-gray-100 text-gray-600 hover:bg-gray-200'
                                }`}
                            >
                                Toutes les sources
                            </button>
                            {sources.map((src) => (
                                <button
                                    key={src}
                                    onClick={() => filterBySource(src)}
                                    className={`rounded-full px-3 py-1 text-sm font-medium transition ${
                                        filters.source === src
                                            ? 'bg-indigo-600 text-white'
                                            : 'bg-gray-100 text-gray-600 hover:bg-gray-200'
                                    }`}
                                >
                                    {src}
                                </button>
                            ))}
                        </div>

                        {/* Stats */}
                        <div className="border-b border-gray-100 px-6 py-3 text-sm text-gray-400">
                            {articles.total} article{articles.total > 1 ? 's' : ''}
                        </div>

                        {/* List */}
                        {articles.data.length === 0 ? (
                            <div className="px-6 py-12 text-center text-sm text-gray-400">
                                Aucun article pour le moment.{' '}
                                <span className="block mt-1 text-xs">
                                    Lance le scraper via{' '}
                                    <code className="bg-gray-100 px-1 rounded">/test/scrape-hn</code>{' '}
                                    puis le queue worker.
                                </span>
                            </div>
                        ) : (
                            articles.data.map((article) => (
                                <ArticleRow key={article.id} article={article} />
                            ))
                        )}

                        {/* Pagination */}
                        {articles.last_page > 1 && (
                            <Pagination links={articles.links} />
                        )}
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
