<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class HelloController extends Controller
{
    public function show(): View
    {
        return view('site.halo-juga', [
            'message' => 'Hello World',
        ]);
    }
}
