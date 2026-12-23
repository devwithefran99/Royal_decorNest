import { useState } from 'react'
import { LuCircleCheck as Check, LuEye as Eye, LuEyeOff as EyeOff } from 'react-icons/lu'

/** Card around one account section, with an optional button at the top right. */
export function Panel({ title, subtitle, action, children }) {
  return (
    <div className="rounded-3xl border border-line bg-surface p-5 sm:p-8">
      <div className="flex items-start justify-between gap-4">
        <div className="min-w-0">
          <h2 className="font-display text-xl sm:text-2xl">{title}</h2>
          {subtitle && <p className="mt-1 text-sm text-muted">{subtitle}</p>}
        </div>
        {action}
      </div>
      <div className="mt-6">{children}</div>
    </div>
  )
}

export function EditButton({ children, ...props }) {
  return (
    <button
      type="button"
      className="inline-flex shrink-0 items-center gap-2 rounded-full border border-line px-4 py-2.5 text-sm font-medium transition-colors hover:border-gold-400 hover:bg-gold-400/10"
      {...props}
    >
      {children}
    </button>
  )
}

export function Field({ label, error, hint, className = '', children }) {
  return (
    <label className={`block ${className}`}>
      <span className="mb-1.5 block text-xs font-medium text-muted">{label}</span>
      {children}
      {error ? (
        <span role="alert" className="mt-1.5 block text-xs text-red-500">{error}</span>
      ) : hint ? (
        <span className="mt-1.5 block text-xs text-muted">{hint}</span>
      ) : null}
    </label>
  )
}

export function PasswordField({ label, error, hint, className, ...props }) {
  const [shown, setShown] = useState(false)
  return (
    <Field label={label} error={error} hint={hint} className={className}>
      <span className="relative block">
        <input className="input pr-12" type={shown ? 'text' : 'password'} aria-invalid={!!error} {...props} />
        <button
          type="button"
          onClick={() => setShown((v) => !v)}
          aria-label={shown ? 'Hide password' : 'Show password'}
          aria-pressed={shown}
          className="absolute inset-y-0 right-0 flex w-12 items-center justify-center text-muted transition-colors hover:text-gold-400"
        >
          {shown ? <EyeOff size={18} /> : <Eye size={18} />}
        </button>
      </span>
    </Field>
  )
}

export function FormError({ children }) {
  if (!children) return null
  return <p role="alert" className="rounded-xl bg-red-500/10 p-4 text-sm text-red-500">{children}</p>
}

/** Green "saved" note. The live region stays mounted so screen readers announce it. */
export function SavedNote({ children }) {
  return (
    <div role="status">
      {children && (
        <p className="mb-5 flex items-center gap-2 rounded-xl bg-emerald-500/10 px-4 py-3 text-sm font-medium text-emerald-700 dark:text-emerald-400">
          <Check size={18} className="shrink-0" /> {children}
        </p>
      )}
    </div>
  )
}

/** One read-only line: icon, label and value. */
export function Detail({ icon, label, value }) {
  return (
    <div className="flex items-center gap-4 py-4 first:pt-0 last:pb-0">
      <span className="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-gold-400/15 text-gold-600 dark:text-gold-400">{icon}</span>
      <div className="min-w-0">
        <dt className="text-xs text-muted">{label}</dt>
        <dd className={`mt-0.5 break-words ${value ? 'font-medium' : 'text-muted'}`}>{value || 'Not added yet'}</dd>
      </div>
    </div>
  )
}
