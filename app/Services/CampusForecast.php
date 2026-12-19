<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * @phpstan-type Slot array{time: string, temperature_c: float, rain_pct: int}
 * @phpstan-type Section array{title: string, slots: list<Slot>}
 * @phpstan-type Day array{date: string, sections: list<Section>}
 * @phpstan-type Forecast array{source: string, days: list<Day>, fetched_at: ?string, version: string}
 */
class CampusForecast
{
    public const CITY = 'Butuan City';

    public const ZONE = 'Asia/Manila';

    private const URL = 'https://api.open-meteo.com/v1/forecast';

    // These are local clock hours, in chronological order.
    private const PERIODS = [
        'Morning commute' => [6, 7, 8],
        'Lunch on campus' => [11, 12, 13],
        'Trip home' => [16, 17, 18],
    ];

    /**
     * Both the story page and the create action use this same forecast.
     *
     * @return Forecast
     */
    public function week(): array
    {
        $today = now(self::ZONE)->toDateString();
        $key = 'campus.forecast.'.$today;

        if (config('campus.demo')) {
            return $this->sample($today);
        }

        if ($fresh = $this->cached($key, 'cache')) {
            return $fresh;
        }

        // After a failure, spare visitors another timeout for one minute.
        if (! Cache::has($key.'.retry')) {
            $days = $this->fetch($today);
            if ($days !== null) {
                $data = [
                    'days' => $days,
                    'fetched_at' => now(self::ZONE)->toIso8601String(),
                    'version' => $this->version($days, 'api'),
                ];
                Cache::put($key, $data, now()->addMinutes(15));
                Cache::put($key.'.backup', $data, now(self::ZONE)->endOfDay());

                return ['source' => 'live'] + $data;
            }

            Cache::put($key.'.retry', true, 60);
        }

        if ($backup = $this->cached($key.'.backup', 'stale')) {
            return $backup;
        }

        return $this->sample($today);
    }

    /** @return Forecast|null */
    private function cached(string $key, string $source): ?array
    {
        $data = Cache::get($key);
        if (! isset($data['days'], $data['fetched_at'], $data['version'])) {
            return null;
        }

        return [
            'source' => $source,
            'days' => $data['days'],
            'fetched_at' => $data['fetched_at'],
            'version' => $data['version'],
        ];
    }

    /** @return list<Day>|null */
    private function fetch(string $today): ?array
    {
        try {
            $response = Http::acceptJson()->connectTimeout(5)->timeout(9)
                ->get(self::URL, [
                    'latitude' => 8.95,
                    'longitude' => 125.54,
                    'hourly' => 'temperature_2m,precipitation_probability',
                    'timezone' => self::ZONE,
                    'forecast_days' => 7,
                ])->throw();
        } catch (ConnectionException|RequestException $error) {
            logger()->warning('Campus forecast unavailable', ['reason' => $error->getMessage()]);

            return null;
        }

        $hourly = $response->json('hourly');
        if (! is_array($hourly) || $response->json('timezone') !== self::ZONE) {
            return null;
        }

        $days = $this->groupDays($today, $hourly);
        if ($days === null) {
            logger()->warning('Campus forecast had missing or invalid hours.');
        }

        return $days;
    }

    /**
     * A partial or malformed response must never overwrite a complete backup.
     *
     * @param  array<string, mixed>  $hourly
     * @return list<Day>|null
     */
    private function groupDays(string $today, array $hourly): ?array
    {
        foreach (['time', 'temperature_2m', 'precipitation_probability'] as $field) {
            if (! is_array($hourly[$field] ?? null) || ! array_is_list($hourly[$field])) {
                return null;
            }
        }

        $days = [];
        $start = new \DateTimeImmutable($today, new \DateTimeZone(self::ZONE));
        for ($day = 0; $day < 7; $day++) {
            $date = $start->modify("+$day days")->format('Y-m-d');
            $sections = [];

            foreach (self::PERIODS as $title => $hours) {
                $slots = [];
                foreach ($hours as $hour) {
                    // Open-Meteo starts at midnight local time, one entry per hour.
                    $i = $day * 24 + $hour;
                    $time = sprintf('%sT%02d:00', $date, $hour);
                    $temp = $hourly['temperature_2m'][$i] ?? null;
                    $rain = $hourly['precipitation_probability'][$i] ?? null;

                    if (($hourly['time'][$i] ?? null) !== $time
                        || ! is_numeric($temp) || ! is_finite((float) $temp)
                        || ! is_numeric($rain) || $rain < 0 || $rain > 100) {
                        return null;
                    }

                    $slots[] = [
                        'time' => $time,
                        'temperature_c' => round((float) $temp, 1),
                        'rain_pct' => (int) round((float) $rain),
                    ];
                }
                $sections[] = ['title' => $title, 'slots' => $slots];
            }

            $days[] = ['date' => $date, 'sections' => $sections];
        }

        return $days;
    }

    /**
     * Fictional values for the offline demo. Never label them as live weather.
     *
     * @return Forecast
     */
    private function sample(string $today): array
    {
        $hourly = [];
        $start = new \DateTimeImmutable($today, new \DateTimeZone(self::ZONE));
        for ($i = 0; $i < 168; $i++) {
            $hour = $i % 24;
            $hourly['time'][] = $start->modify("+$i hours")->format('Y-m-d\TH:00');
            $hourly['temperature_2m'][] = 32 - abs(13 - $hour) * 0.7;
            $hourly['precipitation_probability'][] = ($hour * 3 + intdiv($i, 24) * 5) % 100;
        }
        $days = $this->groupDays($today, $hourly)
            ?? throw new \LogicException('Invalid demo hours.');

        return [
            'source' => 'demo',
            'days' => $days,
            'fetched_at' => null,
            'version' => $this->version($days, 'demo'),
        ];
    }

    /**
     * A change in the data invalidates an old form, even if the hour still exists.
     *
     * @param  list<Day>  $days
     */
    private function version(array $days, string $kind): string
    {
        return hash('sha256', $kind.json_encode($days, JSON_THROW_ON_ERROR));
    }
}
