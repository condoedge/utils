<?php

namespace Condoedge\Utils\Http\Controllers;

use Condoedge\Utils\Services\Navigation\PagePlaceholders;
use Illuminate\Http\Request;

class PagePlaceholdersController
{
    public function __invoke(Request $request, PagePlaceholders $placeholders)
    {
        $request->session()->reflash(); // a message waiting for the next page is not for this request

        return response()->json($placeholders->forLayout((string) $request->query('layout')))
            ->setPrivate()
            ->setMaxAge(600);
    }
}
