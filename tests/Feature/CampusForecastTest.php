<?php

namespace Tests\Feature;

use App\Services\CampusForecast;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

class CampusForecastTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['campus.demo' => false]);
        Http::preventStrayRequests();
        $this->travelTo(now(CampusForecast::ZONE)->setTime(9, 0));
    }

    // Produce a known week independently of the real weather and internet.
    private function payload(): array
    {
        $start = now(CampusForecast::ZONE)->startOfDay();
        $times = [];
        for ($i = 0; $i < 168; $i++) {
            $times[] = $start->copy()->addHours($i)->format('Y-m-d\TH:i');
        }

        return [
            'timezone' => CampusForecast::ZONE,
            'hourly' => [
                'time' => $times,
                'temperature_2m' => array_fill(0, 168, 28.5),
                'precipitation_probability' => array_fill(0, 168, 40),
            ],
        ];
    }

    public function test_public_home_paginates_the_week_and_reuses_the_cache(): void
    {
        $payload = $this->payload();
        Http::fake(['api.open-meteo.com/*' => Http::response($payload)]);
        $this->get('/')->assertOk()->assertInertia(fn (Page $p) => $p
            ->component('welcome', false)
            ->where('auth.user', null)
            ->where('forecast.source', 'live')
            ->has('forecast.sections', 3)
            ->where('forecast.sections.0.slots.0.time', $payload['hourly']['time'][6])
            ->where('forecast.sections.1.slots.0.temperature_c', 28.5)
            ->where('forecast.sections.2.slots.2.rain_pct', 40)
            ->where('forecast.prev_page_url', null)
            ->missing('forecast.days'));

        $this->get('/?page=7')->assertOk()->assertInertia(fn (Page $p) => $p
            ->where('forecast.source', 'cache')
            ->where('forecast.sections.0.slots.0.time', $payload['hourly']['time'][150])
            ->where('forecast.next_page_url', null));

        $this->get('/?page=8')->assertNotFound();
        $this->get('/?page=xyz')->assertNotFound();
        Http::assertSentCount(1);
    }

    public function test_expired_cache_uses_backup_after_a_503_and_then_recovers(): void
    {
        $original = $this->payload();
        $changed = $original;
        $changed['hourly']['temperature_2m'][6] = 35;
        Http::fakeSequence()->push($original)->pushStatus(503)->push($changed);

        $service = app(CampusForecast::class);
        $before = $service->week();
        $this->travel(14)->minutes();
        $this->assertSame('cache', $service->week()['source']);
        $this->travel(2)->minutes();
        $this->assertSame('stale', $service->week()['source']);
        $this->assertSame($before['version'], $service->week()['version']);
        Http::assertSentCount(2);

        $this->travel(61)->seconds();
        $after = $service->week();
        $this->assertSame('live', $after['source']);
        $this->assertNotSame($before['version'], $after['version']);
    }

    public function test_bad_or_missing_api_fields_do_not_replace_good_data(): void
    {
        $payload = $this->payload();
        $broken = $payload;
        $broken['hourly']['precipitation_probability'][7] = null;
        Http::fakeSequence()->push($payload)->push($broken)->push('bad JSON');
        $service = app(CampusForecast::class);
        $good = $service->week();

        $this->travel(16)->minutes();
        $this->assertSame('stale', $service->week()['source']);
        $this->travel(2)->minutes();
        $this->assertSame($good['days'], $service->week()['days']);
        Http::assertSentCount(3);
    }

    public function test_network_failure_with_no_backup_returns_labeled_sample_data(): void
    {
        Http::fake(['*' => Http::failedConnection()]);
        $this->get('/')->assertOk()->assertInertia(fn (Page $p) => $p
            ->where('forecast.source', 'demo')
            ->where('forecast.fetched_at', null)
            ->has('forecast.sections', 3));
    }

    public function test_demo_switch_works_without_the_internet(): void
    {
        Http::fake();
        config(['campus.demo' => true]);
        $service = app(CampusForecast::class);
        $this->assertSame('demo', $service->week()['source']);
        $this->assertCount(7, $service->week()['days']);
        Http::assertNothingSent();
    }

    public function test_yesterdays_cache_is_not_served_as_today_in_manila(): void
    {
        Http::fakeSequence()->push($this->payload())->pushStatus(503);
        $service = app(CampusForecast::class);
        $this->assertSame('live', $service->week()['source']);
        $this->travel(1)->day();
        $week = $service->week();
        $this->assertSame('demo', $week['source']);
        $this->assertSame(now(CampusForecast::ZONE)->toDateString(), $week['days'][0]['date']);
    }
}
