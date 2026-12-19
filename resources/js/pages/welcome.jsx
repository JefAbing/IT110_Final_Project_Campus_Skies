import { useState } from 'react';
import { Head, Link } from '@inertiajs/react';

const SOURCE_META = {
  live: {
    label: 'Live Feed',
    badgeClass: 'bg-emerald-100 text-emerald-900 border-emerald-300',
  },
  cache: {
    label: 'Cached',
    badgeClass: 'bg-amber-100 text-amber-900 border-amber-300',
  },
  stale: {
    label: 'Last available forecast',
    badgeClass: 'bg-amber-100 text-amber-900 border-amber-300',
  },
  demo: {
    label: 'Demo weather',
    badgeClass: 'bg-rose-100 text-rose-900 border-rose-300',
  },
};

export default function Welcome({ forecast, auth }) {
  const sections = forecast?.sections ?? [];
  const firstSlot =
    sections.flatMap((section) => section?.slots ?? [])[0] ?? null;

  const [selectedTime, setSelectedTime] = useState(firstSlot?.time ?? '');

  const meta = SOURCE_META[forecast?.source] ?? {
    label: forecast?.source ?? 'Status',
    badgeClass: 'bg-slate-100 text-slate-800 border-slate-300',
  };

  const dashboardHref = selectedTime && forecast?.version
    ? `/dashboard?time=${encodeURIComponent(selectedTime)}&version=${encodeURIComponent(forecast?.version ?? '')}`
    : '/dashboard';

  return (
    <>
      <Head title="CCIS Hiraya — CSU Butuan Forecast" />

      <div className="min-h-screen bg-[#f4f7f5] text-slate-900">
        {/* CSU Butuan Green Header */}
        <header className="border-b border-emerald-900/15 bg-[#0f4c3a] text-white">
          <div className="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-4 px-5 py-4">
            <div>
              <p className="text-xs font-semibold tracking-widest text-emerald-200 uppercase">
                CCIS Hiraya • {forecast?.city ?? 'CSU Butuan'}
              </p>
              <h1 className="text-xl font-bold">Campus Forecast Story</h1>
            </div>

            <div className="flex flex-wrap items-center gap-3">
              <span
                className={`rounded-full border px-3 py-1 text-xs font-semibold ${meta.badgeClass}`}
              >
                {meta.label}
              </span>
              <Link
                href={dashboardHref}
                className="rounded-lg bg-amber-400 px-3.5 py-2 text-sm font-semibold text-slate-950 hover:bg-amber-300"
              >
                {auth.user ? 'Notes Dashboard' : 'Sign in for notes'}
              </Link>
            </div>
          </div>
        </header>

        <main className="mx-auto max-w-5xl space-y-6 px-5 py-6">
          {/* Metadata + Day Pagination */}
          <section className="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-emerald-900/10 bg-white p-4 shadow-sm">
            <div className="space-y-1 text-sm">
              <p className="font-semibold text-[#0f4c3a]">
                Date: {forecast?.date ?? '—'}
              </p>
              <p className="text-xs text-slate-500">
                {forecast.timezone}
                {forecast.fetched_at && ` • Updated ${forecast.fetched_at.slice(11, 16)}`}
              </p>
            </div>

            <div className="flex items-center gap-2">
              {forecast?.prev_page_url ? (
                <Link
                  href={forecast.prev_page_url}
                  preserveScroll
                  className="rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-medium hover:bg-slate-50"
                >
                  Prev Day
                </Link>
              ) : (
                <span className="rounded-lg border border-slate-200 px-3 py-1.5 text-sm text-slate-400">
                  Prev Day
                </span>
              )}

              <span className="px-2 text-xs font-semibold text-slate-600">
                Day {forecast?.current_page ?? 1} / {forecast?.last_page ?? 7}
              </span>

              {forecast?.next_page_url ? (
                <Link
                  href={forecast.next_page_url}
                  preserveScroll
                  className="rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-medium hover:bg-slate-50"
                >
                  Next Day
                </Link>
              ) : (
                <span className="rounded-lg border border-slate-200 px-3 py-1.5 text-sm text-slate-400">
                  Next Day
                </span>
              )}
            </div>
          </section>

          <p className="text-sm text-slate-700">
            Select an hour, then open your notes to save a plan for that forecast.
          </p>
          {sections.length === 0 ? (
            <div className="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">
              No forecast sections available for this day.
            </div>
          ) : (
            sections.map((section, sIdx) => (
              <section
                key={section?.title ?? sIdx}
                className="space-y-3 rounded-xl border border-emerald-900/10 bg-white p-5 shadow-sm"
              >
                <h2 className="text-base font-bold text-[#0f4c3a]">
                  {section?.title ?? `Section ${sIdx + 1}`}
                </h2>

                <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                  {(section?.slots ?? []).map((slot, idx) => {
                    const isSelected = slot?.time === selectedTime;
                    return (
                      <button
                        key={slot?.time ?? idx}
                        type="button"
                        aria-pressed={isSelected}
                        onClick={() => setSelectedTime(slot?.time ?? '')}
                        className={`rounded-lg border p-3.5 text-left transition ${
                          isSelected
                            ? 'border-[#0f4c3a] bg-emerald-50 ring-2 ring-[#0f4c3a]/25'
                            : 'border-slate-200 bg-slate-50/60 hover:border-emerald-700/40'
                        }`}
                      >
                        <div className="flex items-center justify-between gap-2">
                          <span className="text-sm font-bold text-slate-900">
                            <time dateTime={slot.time}>{slot.time.slice(11, 16)}</time>
                          </span>
                          <span className="text-sm font-semibold text-[#0f4c3a]">
                            {slot.temperature_c}°C
                          </span>
                        </div>
                        <p className="mt-1 text-xs text-slate-600">
                          {slot.rain_pct}% chance of rain
                        </p>
                      </button>
                    );
                  })}
                </div>
              </section>
            ))
          )}
          <footer className="flex flex-wrap items-center justify-between gap-3 text-sm text-slate-600">
            {forecast.source === 'demo' ? (
              <span>Sample values for demonstration only.</span>
            ) : (
              <a href="https://open-meteo.com/" className="underline">Weather data by Open-Meteo</a>
            )}
            {selectedTime && (
              <Link href={dashboardHref} className="rounded-lg bg-[#0f4c3a] px-4 py-2 font-semibold text-white hover:bg-emerald-900">
                Add a note for {selectedTime.slice(11, 16)}
              </Link>
            )}
          </footer>
        </main>
      </div>
    </>
  );
}
