<?php

namespace App\Controllers;

use App\Models\EventModel;

/**
 * Katalog publik. Hanya acara berstatus published yang tampil.
 */
class EventController extends BaseController
{
    public function index()
    {
        $model   = new EventModel();
        $filters = [
            'q'        => trim((string) $this->request->getGet('q')),
            'category' => (string) $this->request->getGet('category'),
            'when'     => (string) $this->request->getGet('when'),
        ];

        return view('pages/public/events', [
            'categories' => $model->categories(),
            'events'     => $model->catalog($filters),
            'filters'    => $filters,
        ]);
    }

    public function show(string $slug)
    {
        $model = new EventModel();
        $event = $model->publishedBySlug($slug);
        if (! $event) {
            $this->notFound();
        }

        return view('pages/public/event_detail', [
            'event'   => $event,
            'tickets' => $model->ticketsWithAvailability((int) $event['id']),
            'related' => $model->catalog(['category' => $event['category_slug'], 'exclude' => $event['id'], 'limit' => 3]),
        ]);
    }
}
