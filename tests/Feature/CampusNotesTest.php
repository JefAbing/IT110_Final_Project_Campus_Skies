<?php

namespace Tests\Feature;

use App\Models\Note;
use App\Models\User;
use App\Services\CampusForecast;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

class CampusNotesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['campus.demo' => true]);
        Http::preventStrayRequests();
    }

    private function form(): array
    {
        $week = app(CampusForecast::class)->week();

        return [
            'time' => $week['days'][0]['sections'][0]['slots'][0]['time'],
            'version' => $week['version'],
            'body' => 'Bring an umbrella for the ride to class.',
        ];
    }

    public function test_guests_cannot_access_any_crud_route(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->post('/notes', $this->form())->assertRedirect(route('login'));
        $this->patch('/notes/1', ['body' => 'x'])->assertRedirect(route('login'));
        $this->delete('/notes/1')->assertRedirect(route('login'));
        $this->assertDatabaseCount('notes', 0);
    }

    public function test_owner_can_create_read_edit_and_delete_a_note(): void
    {
        $owner = User::factory()->create();
        $form = $this->form();
        $this->actingAs($owner)->post('/notes', $form)->assertRedirect(route('dashboard'));
        $note = Note::sole();
        $this->assertSame($owner->id, $note->user_id);
        $this->assertSame($form['time'], $note->snapshot['time']);
        $this->assertSame('demo', $note->snapshot['source']);

        $this->get('/dashboard')->assertInertia(fn (Page $p) => $p
            ->component('dashboard', false)
            ->where('auth.user.name', $owner->name)
            ->has('notes.data', 1)
            ->where('notes.data.0.body', $form['body'])
            ->where('notes.data.0.snapshot.time', $form['time'])
            ->missing('notes.data.0.user_id'));

        $this->from('/dashboard')->patch('/notes/'.$note->id, ['body' => 'Take the early ride.'])
            ->assertRedirect('/dashboard');
        $this->assertSame('Take the early ride.', $note->fresh()->body);
        $this->delete('/notes/'.$note->id)->assertRedirect(route('dashboard'));
        $this->assertDatabaseCount('notes', 0);
    }

    public function test_other_students_cannot_see_update_or_delete_my_note(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($owner)->post('/notes', $this->form());
        $note = Note::sole();

        $this->actingAs($other)->get('/dashboard')->assertInertia(fn (Page $p) => $p
            ->has('notes.data', 0));
        $this->patch('/notes/'.$note->id, ['body' => 'Not mine'])->assertNotFound();
        $this->delete('/notes/'.$note->id)->assertNotFound();
        $this->assertSame($note->body, $note->fresh()->body);
    }

    public function test_owner_and_weather_are_taken_from_the_server(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $fake = ['user_id' => $other->id, 'snapshot' => ['rain_pct' => 999]];
        $this->actingAs($owner)->post('/notes', $this->form() + $fake);
        $note = Note::sole();
        $this->assertSame($owner->id, $note->user_id);
        $this->assertLessThanOrEqual(100, $note->snapshot['rain_pct']);

        $this->patch('/notes/'.$note->id, ['body' => 'Edited'] + $fake);
        $this->assertSame($note->snapshot, $note->fresh()->snapshot);
        $this->assertSame($owner->id, $note->fresh()->user_id);
    }

    public function test_invalid_text_hours_and_changed_versions_are_rejected(): void
    {
        $this->actingAs(User::factory()->create());
        $form = $this->form();
        $this->post('/notes', ['body' => '   '] + $form)->assertSessionHasErrors('body');
        $this->post('/notes', ['body' => str_repeat('a', 501)] + $form)->assertSessionHasErrors('body');
        $this->post('/notes', ['time' => '2000-01-01T06:00'] + $form)->assertSessionHasErrors('time');
        $this->post('/notes', ['version' => str_repeat('x', 64)] + $form)->assertSessionHasErrors('time');
        $this->assertDatabaseCount('notes', 0);

        $this->post('/notes', $form);
        $note = Note::sole();
        $this->patch('/notes/'.$note->id, ['body' => ''])->assertSessionHasErrors('body');
        $this->assertSame($note->body, $note->fresh()->body);
    }

    public function test_saved_snapshot_survives_when_the_forecast_is_no_longer_available(): void
    {
        $this->actingAs(User::factory()->create());
        $form = $this->form();
        $this->post('/notes', $form);
        $this->travel(10)->days();
        config(['campus.demo' => false]);
        Http::fake();
        $this->get('/dashboard')->assertInertia(fn (Page $p) => $p
            ->where('notes.data.0.snapshot.time', $form['time']));
        $this->patch('/notes/'.Note::sole()->id, ['body' => 'I took the bus.']);
        $this->assertSame('I took the bus.', Note::sole()->body);
        Http::assertNothingSent();
    }

    public function test_notes_are_paginated_eight_per_page(): void
    {
        $this->actingAs(User::factory()->create());
        $form = $this->form();
        for ($i = 1; $i <= 9; $i++) {
            $this->post('/notes', ['body' => "Plan $i"] + $form);
        }

        $this->get('/dashboard')->assertInertia(fn (Page $p) => $p
            ->has('notes.data', 8)
            ->where('notes.data.0.body', 'Plan 9'));
        $this->get('/dashboard?page=2')->assertInertia(fn (Page $p) => $p
            ->has('notes.data', 1)
            ->where('notes.data.0.body', 'Plan 1'));
    }
}
