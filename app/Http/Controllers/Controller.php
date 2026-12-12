<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

abstract class Controller
{
    /**
     * Resolve requested batch size ('10'|'25'|'50'|'100'|'all').
     *
     * @return int|string
     */
    protected function resolveBatchPerPage(Request $request, int $default = 10): int|string
    {
        $raw = (string) $request->query('per_page', (string) $default);
        if ($raw === 'all') {
            return 'all';
        }

        $numeric = (int) $raw;

        return in_array($numeric, [10, 25, 50, 100], true) ? $numeric : $default;
    }

    /**
     * Execute query either as simplePaginate or full collection when perPage === 'all'.
     */
    protected function paginateOrFetchAll(Builder $query, int|string $perPage): Paginator|Collection
    {
        if ($perPage === 'all') {
            @set_time_limit(120);

            return $query->get();
        }

        return $query->simplePaginate((int) $perPage)->withQueryString();
    }

    /**
     * Return next page URL when paginated, or null when all records were loaded.
     */
    protected function nextBatchPageUrl(mixed $items): ?string
    {
        return $items instanceof Paginator ? $items->nextPageUrl() : null;
    }
}
