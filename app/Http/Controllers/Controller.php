<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    /**
     * A search term from the query string: always a string (arrays like ?q[]=x would 500),
     * at most 100 chars, LIKE wildcards removed so "%" can't turn into "match everything".
     */
    protected function searchTerm(\Illuminate\Http\Request $request, string $key = 'q'): string
    {
        $value = $request->query($key, '');

        return is_string($value) ? trim(str_replace(['%', '_', '\\'], '', mb_substr($value, 0, 100))) : '';
    }
}
