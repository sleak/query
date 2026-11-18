<?php

namespace Sleak\Query\Collections;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * @extends Collection<int, mixed>
 */
class PostCollection extends Collection
{
    /**
     * @param  int  $perPage
     * @param  int|null  $page
     * @param  string  $pageName
     * @return LengthAwarePaginator<int, mixed>
     */
    public function paginate($perPage = 15, $page = null, $pageName = 'page'): LengthAwarePaginator
    {
        if ($page === null) {
            if (function_exists('request') && request()) {
                $page = request()->input($pageName, 1);
            } else {
                $page = isset($_GET[$pageName]) ? (int) $_GET[$pageName] : 1;
            }
        }

        $page = (int) $page;
        $items = $this->forPage($page, $perPage)->values();
        $total = $this->count();

        $path = '/';

        if (function_exists('request') && request()) {
            $path = request()->url();
        } elseif (isset($_SERVER['REQUEST_URI'])) {
            $path = strtok($_SERVER['REQUEST_URI'], '?');
        }

        return new LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $page,
            [
                'path' => $path,
                'pageName' => $pageName,
            ]
        );
    }
}
