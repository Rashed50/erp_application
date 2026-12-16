<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * The most rows a list endpoint returns in one page. Screens that need
     * every row (print, "All", reports) request the pages one after another.
     */
    public const MAX_PER_PAGE = 200;

    /**
     * The requested page size, kept between 1 and MAX_PER_PAGE.
     */
    protected function perPage(Request $request, int $default = 15): int
    {
        return min(max($request->integer('per_page', $default), 1), self::MAX_PER_PAGE);
    }
}
