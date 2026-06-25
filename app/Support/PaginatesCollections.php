<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class PaginatesCollections
{
    public static function paginate(
        Collection $items,
        Request $request,
        int $perPage = 15,
        string $pageName = 'page',
    ): LengthAwarePaginator {
        $page = max(1, (int) $request->input($pageName, 1));
        $total = $items->count();
        $slice = $items->forPage($page, $perPage)->values();

        return (new LengthAwarePaginator(
            $slice,
            $total,
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'pageName' => $pageName,
            ]
        ))->withQueryString();
    }
}
