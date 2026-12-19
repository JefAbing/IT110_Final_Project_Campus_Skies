import { Head, Link, useForm } from '@inertiajs/react';

export default function Account({ register }) {
  const title = register ? 'Create account' : 'Sign in';
  const form = useForm({
    email: '',
    password: '',
    ...(register && { name: '', password_confirmation: '' }),
  });

  function submit(event) {
    event.preventDefault();
    form.post(register ? '/register' : '/login', {
      onFinish: () => form.reset('password', 'password_confirmation'),
    });
  }

  function field(name, label, type, autoComplete) {
    return (
      <div>
        <label htmlFor={name} className="block text-sm font-semibold">{label}</label>
        <input
          id={name}
          name={name}
          type={type}
          autoComplete={autoComplete}
          required
          minLength={register && type === 'password' ? 8 : undefined}
          maxLength={register && type === 'password' ? 72 : 255}
          value={form.data[name]}
          onChange={(event) => form.setData(name, event.target.value)}
          aria-invalid={Boolean(form.errors[name])}
          aria-describedby={form.errors[name] ? `${name}-error` : undefined}
          className="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 focus:outline-2 focus:outline-[#0f4c3a]"
        />
        {form.errors[name] && (
          <p id={`${name}-error`} role="alert" className="mt-1 text-sm text-rose-700">
            {form.errors[name]}
          </p>
        )}
      </div>
    );
  }

  return (
    <div className="min-h-screen bg-[#f4f7f5] text-slate-900">
      <Head title={`${title} — CCIS Hiraya`} />
      <header className="bg-[#0f4c3a] text-white">
        <div className="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-4 px-5 py-5">
          <span className="text-xs font-semibold tracking-widest text-emerald-200 uppercase">
            CCIS Hiraya • CSU Butuan
          </span>
          <Link href="/" className="text-sm font-semibold hover:underline">Back to Forecast</Link>
        </div>
      </header>
      <main className="mx-auto max-w-md px-5 py-10">
        <section className="space-y-5 rounded-xl border border-emerald-900/10 bg-white p-6 shadow-sm">
          <div>
            <h1 className="text-2xl font-bold text-[#0f4c3a]">{title}</h1>
            <p className="mt-1 text-sm text-slate-600">Save and manage your personal forecast notes.</p>
          </div>
          <form onSubmit={submit} className="space-y-4">
            {register && field('name', 'Name', 'text', 'name')}
            {field('email', 'Email address', 'email', 'email')}
            {field('password', register ? 'Password (at least 8 characters)' : 'Password',
              'password', register ? 'new-password' : 'current-password')}
            {register && field('password_confirmation', 'Confirm password', 'password', 'new-password')}
            <button
              type="submit"
              disabled={form.processing}
              className="w-full rounded-lg bg-amber-400 px-4 py-2.5 font-semibold text-slate-950 hover:bg-amber-300 disabled:opacity-50"
            >
              {form.processing ? 'Please wait…' : title}
            </button>
          </form>
          <p className="text-center text-sm">
            {register ? 'Already have an account?' : 'New to CCIS Hiraya?'}{' '}
            <Link href={register ? '/login' : '/register'} className="font-semibold text-[#0f4c3a] underline">
              {register ? 'Sign in' : 'Create account'}
            </Link>
          </p>
        </section>
      </main>
    </div>
  );
}
