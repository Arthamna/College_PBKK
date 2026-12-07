<?php

namespace App\Controllers;

use App\Models\EventModel;

class HomeController extends BaseController
{
    public function index()
    {
        $events = new EventModel();

        return view('pages/public/home', [
            'categories' => $events->categories(),
            'upcoming'   => $events->catalog(['limit' => 8]),
            'popular'    => $events->popular(4),
        ]);
    }
}
