<?php

namespace App\Http\Controllers;

use App\Services\CampusForecast;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StoryController extends Controller
{
    public function __invoke(Request $request, CampusForecast $weather): Response
    {
        $page = filter_var($request->query('page', 1), FILTER_VALIDATE_INT);
        abort_unless($page !== false && $page >= 1 && $page <= 7, 404);

        $week = $weather->week();

        // Only one day reaches the browser. The other six stay on the server.
        return Inertia::render('welcome', [
            'forecast' => [
                'city' => CampusForecast::CITY,
                'timezone' => CampusForecast::ZONE,
                'source' => $week['source'],
                'fetched_at' => $week['fetched_at'],
                'version' => $week['version'],
                'date' => $week['days'][$page - 1]['date'],
                'sections' => $week['days'][$page - 1]['sections'],
                'current_page' => $page,
                'last_page' => 7,
                'prev_page_url' => $page > 1 ? route('home', ['page' => $page - 1]) : null,
                'next_page_url' => $page < 7 ? route('home', ['page' => $page + 1]) : null,
            ],
        ]);
    }
}
