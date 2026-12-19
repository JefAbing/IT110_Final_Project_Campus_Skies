import { useEffect, useState } from 'react';
import { Head, Link, router, useForm } from '@inertiajs/react';

function getQueryParam(key) {
  if (typeof window === 'undefined') return '';
  return new URLSearchParams(window.location.search).get(key) ?? '';
}

export default function Dashboard({ notes, forecastVersion = '' }) {
  const rows = notes?.data ?? [];
  const links = notes?.links ?? [];

  const initialTime = getQueryParam('time');
  const initialVersion = getQueryParam('version') || forecastVersion || '';

  const createForm = useForm({
    body: '',
    time: initialTime,
    version: initialVersion,
  });

  useEffect(() => {
    const paramTime = getQueryParam('time');
    const paramVersion = getQueryParam('version');
    if (paramTime && !createForm.data.time) {
      createForm.setData('time', paramTime);
    }
    if (paramVersion && !createForm.data.version) {
      createForm.setData('version', paramVersion);
    }
  }, []);

  const [editingId, setEditingId] = useState(null);
  const editForm = useForm({
    body: '',
  });

  function submitCreate(e) {
    e.preventDefault();
    createForm.post('/notes', {
      preserveScroll: true,
      onSuccess: () => {
        createForm.reset('body');
      },
    });
  }

  function startEdit(note) {
    setEditingId(note.id);
    editForm.setData('body', note.body ?? '');
    editForm.clearErrors();
  }

  function submitUpdate(e, noteId) {
    e.preventDefault();
    editForm.patch(`/notes/${noteId}`, {
      preserveScroll: true,
      onSuccess: () => {
        setEditingId(null);
        editForm.reset();
      },
    });
  }

  function handleDelete(noteId) {
    router.delete(`/notes/${noteId}`, {
      preserveScroll: true,
    });
  }

  return (
    <>
      <Head title="CCIS Hiraya — Notes Dashboard" />

      <div className="min-h-screen bg-[#f4f7f5] text-slate-900">
        {/* CSU Butuan Green Header */}
        <header className="border-b border-emerald-900/15 bg-[#0f4c3a] text-white">
          <div className="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-4 px-5 py-4">
            <div>
              <p className="text-xs font-semibold tracking-widest text-emerald-200 uppercase">
                CCIS Hiraya • CSU Butuan
              </p>
              <h1 className="text-xl font-bold">Forecast Notes Dashboard</h1>
            </div>

            <div className="flex flex-wrap items-center gap-2.5">
              <Link
                href="/"
                className="rounded-lg bg-amber-400 px-3.5 py-2 text-sm font-semibold text-slate-950 hover:bg-amber-300"
              >
                Back to Forecast
              </Link>
              <Link
                href="/logout"
                method="post"
                as="button"
                className="rounded-lg border border-emerald-200/40 bg-emerald-900/40 px-3.5 py-2 text-sm font-semibold text-white hover:bg-emerald-900/70"
              >
                Log out
              </Link>
            </div>
          </div>
        </header>

        <main className="mx-auto max-w-5xl space-y-6 px-5 py-6">
          {/* Create Note Form */}
          <section className="rounded-xl border border-emerald-900/10 bg-white p-5 shadow-sm">
            <h2 className="mb-3 text-base font-bold text-[#0f4c3a]">
              Log a Forecast Note
            </h2>

            <form onSubmit={submitCreate} className="space-y-4">
              <div className="grid gap-4 sm:grid-cols-2">
                <div>
                  <label
                    htmlFor="note-time"
                    className="block text-xs font-semibold text-slate-700"
                  >
                    Slot Time
                  </label>
                  <input
                    id="note-time"
                    type="text"
                    value={createForm.data.time}
                    onChange={(e) => createForm.setData('time', e.target.value)}
                    placeholder="e.g. 09:00 or 2026-12-20 09:00"
                    className="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#0f4c3a] focus:outline-none"
                  />
                  {createForm.errors.time && (
                    <p className="mt-1 text-xs text-rose-600">
                      {createForm.errors.time}
                    </p>
                  )}
                </div>

                <div>
                  <label
                    htmlFor="note-version"
                    className="block text-xs font-semibold text-slate-700"
                  >
                    Forecast Version (64-bit hash)
                  </label>
                  <input
                    id="note-version"
                    type="text"
                    value={createForm.data.version}
                    onChange={(e) =>
                      createForm.setData('version', e.target.value)
                    }
                    placeholder="Paste current forecast version"
                    className="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#0f4c3a] focus:outline-none"
                  />
                  {createForm.errors.version && (
                    <p className="mt-1 text-xs text-rose-600">
                      {createForm.errors.version}
                    </p>
                  )}
                </div>
              </div>

              <div>
                <label
                  htmlFor="note-body"
                  className="block text-xs font-semibold text-slate-700"
                >
                  Note Body
                </label>
                <textarea
                  id="note-body"
                  rows={3}
                  value={createForm.data.body}
                  onChange={(e) => createForm.setData('body', e.target.value)}
                  placeholder="Write your campus/weather note..."
                  className="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#0f4c3a] focus:outline-none"
                />
                {createForm.errors.body && (
                  <p className="mt-1 text-xs text-rose-600">
                    {createForm.errors.body}
                  </p>
                )}
              </div>

              <div className="flex items-center justify-end">
                <button
                  type="submit"
                  disabled={createForm.processing}
                  className="rounded-lg bg-[#0f4c3a] px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-900 disabled:opacity-50"
                >
                  {createForm.processing ? 'Saving...' : 'Save Note'}
                </button>
              </div>
            </form>
          </section>

          {/* Notes List */}
          <section className="space-y-3 rounded-xl border border-emerald-900/10 bg-white p-5 shadow-sm">
            <div className="flex items-center justify-between">
              <h2 className="text-base font-bold text-[#0f4c3a]">Your Notes</h2>
              <span className="text-xs text-slate-500">
                Page {notes?.current_page ?? 1} of {notes?.last_page ?? 1}
              </span>
            </div>

            {rows.length === 0 ? (
              <p className="rounded-lg border border-dashed border-slate-300 p-6 text-center text-sm text-slate-500">
                No notes yet. Pick a slot from the forecast or log one above.
              </p>
            ) : (
              <ul className="space-y-3">
                {rows.map((note) => {
                  const isEditing = editingId === note.id;
                  return (
                    <li
                      key={note.id}
                      className="rounded-lg border border-slate-200 bg-slate-50/70 p-4"
                    >
                      {isEditing ? (
                        <form
                          onSubmit={(e) => submitUpdate(e, note.id)}
                          className="space-y-3"
                        >
                          <textarea
                            rows={2}
                            value={editForm.data.body}
                            onChange={(e) =>
                              editForm.setData('body', e.target.value)
                            }
                            className="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-[#0f4c3a] focus:outline-none"
                          />
                          {editForm.errors.body && (
                            <p className="text-xs text-rose-600">
                              {editForm.errors.body}
                            </p>
                          )}
                          <div className="flex gap-2">
                            <button
                              type="submit"
                              disabled={editForm.processing}
                              className="rounded-md bg-[#0f4c3a] px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-900 disabled:opacity-50"
                            >
                              Update
                            </button>
                            <button
                              type="button"
                              onClick={() => setEditingId(null)}
                              className="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100"
                            >
                              Cancel
                            </button>
                          </div>
                        </form>
                      ) : (
                        <div className="flex flex-wrap items-start justify-between gap-3">
                          <div className="space-y-1">
                            <p className="text-xs font-semibold text-[#0f4c3a]">
                              Slot: {note.time || '—'}
                              {note.version ? ` • v${note.version}` : ''}
                            </p>
                            <p className="text-sm text-slate-900">{note.body}</p>
                          </div>

                          <div className="flex gap-2">
                            <button
                              type="button"
                              onClick={() => startEdit(note)}
                              className="rounded-md border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-100"
                            >
                              Edit
                            </button>
                            <button
                              type="button"
                              onClick={() => handleDelete(note.id)}
                              className="rounded-md border border-rose-200 bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-100"
                            >
                              Delete
                            </button>
                          </div>
                        </div>
                      )}
                    </li>
                  );
                })}
              </ul>
            )}

            {/* Pagination Links */}
            {links.length > 3 && (
              <nav className="flex flex-wrap items-center gap-1.5 pt-2">
                {links.map((link, idx) => {
                  const cleanLabel = (link.label ?? '')
                    .replace(/&laquo;/g, '«')
                    .replace(/&raquo;/g, '»')
                    .replace(/<[^>]*>/g, '');

                  if (!link.url) {
                    return (
                      <span
                        key={idx}
                        className="rounded-md border border-slate-200 px-2.5 py-1 text-xs text-slate-400"
                      >
                        {cleanLabel}
                      </span>
                    );
                  }

                  return (
                    <Link
                      key={idx}
                      href={link.url}
                      preserveScroll
                      className={`rounded-md border px-2.5 py-1 text-xs font-semibold ${
                        link.active
                          ? 'border-[#0f4c3a] bg-[#0f4c3a] text-white'
                          : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50'
                      }`}
                    >
                      {cleanLabel}
                    </Link>
                  );
                })}
              </nav>
            )}
          </section>
        </main>
      </div>
    </>
  );
}