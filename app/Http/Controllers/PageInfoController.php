<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class PageInfoController extends Controller
{
    public function aPropos(): View
    {
        return view('pages.a-propos');
    }

    public function securiteConseils(): View
    {
        return view('pages.securite-conseils');
    }
}
