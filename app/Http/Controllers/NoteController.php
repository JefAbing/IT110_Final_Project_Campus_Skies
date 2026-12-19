<?php

namespace App\Http\Controllers;

use App\Models\Note;
use App\Services\CampusForecast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class NoteController extends Controller
{
    public function index(Request $request): Response
    {
        // This query works offline. It never needs to re-fetch a saved forecast.
        $notes = Note::where('user_id', $request->user()->id)
            ->orderByDesc('id')
            ->paginate(8);

        return Inertia::render('dashboard', ['notes' => $notes]);
    }

    public function store(Request $request, CampusForecast $weather): RedirectResponse
    {
        $input = $request->validate([
            'body' => ['required', 'string', 'max:500'],
            'time' => ['required', 'date_format:Y-m-d\TH:i'],
            'version' => ['required', 'string', 'size:64'],
        ]);

        $week = $weather->week();
        $slot = collect($week['days'])->pluck('sections')->collapse()
            ->pluck('slots')->collapse()->firstWhere('time', $input['time']);

        if (! $slot || $week['version'] !== $input['version']) {
            throw ValidationException::withMessages([
                'time' => 'The forecast changed or this hour is unavailable. Refresh and select the hour again.',
            ]);
        }

        // The server supplies the owner and weather values. Only the text comes from the form.
        $note = new Note([
            'body' => $input['body'],
            'snapshot' => $slot + [
                'city' => CampusForecast::CITY,
                'timezone' => CampusForecast::ZONE,
                'source' => $week['source'],
                'fetched_at' => $week['fetched_at'],
            ],
        ]);
        $note->user()->associate($request->user());
        $note->save();

        return to_route('dashboard');
    }

    public function update(Request $request, string $note): RedirectResponse
    {
        $owned = $this->ownedNote($request, $note);
        $input = $request->validate(['body' => ['required', 'string', 'max:500']]);
        $owned->update(['body' => $input['body']]);

        return back();
    }

    public function destroy(Request $request, string $note): RedirectResponse
    {
        $this->ownedNote($request, $note)->delete();

        return to_route('dashboard');
    }

    private function ownedNote(Request $request, string $id): Note
    {
        // Another student's ID returns the same 404 as a missing note.
        abort_unless(filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false, 404);

        return Note::where('user_id', $request->user()->id)->findOrFail($id);
    }
}
