import { useState } from 'react'
import { AnimatePresence, motion } from 'framer-motion'
import {
  LuEye as Eye,
  LuEyeOff as EyeOff,
} from 'react-icons/lu'
import PageHeader from '../components/ui/PageHeader'
import Button from '../components/ui/Button'
import AccountDashboard from '../features/account/AccountDashboard'
import ForgotPassword from '../features/account/ForgotPassword'
import SocialSignIn from '../features/account/SocialSignIn'
import { useAuth } from '../store/authStore'

// Sign in / register with one "Mobile number or email" field, then the account dashboard.
export default function Account() {
  const customer = useAuth((s) => s.customer)
  return customer ? <AccountDashboard customer={customer} /> : <SignIn />
}

function SignIn() {
  const register = useAuth((s) => s.register)
  const login = useAuth((s) => s.login)
  const [mode, setMode] = useState('login')
  const [form, setForm] = useState({ name: '', login: '', password: '' })
  const [errors, setErrors] = useState({})
  const [formError, setFormError] = useState('')
  const [busy, setBusy] = useState(false)
  const [showPassword, setShowPassword] = useState(false)

  const set = (key) => (e) => {
    setForm((f) => ({ ...f, [key]: e.target.value }))
    setErrors((er) => ({ ...er, [key]: '' }))
  }

  function switchMode(id) {
    setMode(id)
    setErrors({})
    setFormError('')
    setShowPassword(false)
  }

  async function submit(e) {
    e.preventDefault()
    setBusy(true)
    setErrors({})
    setFormError('')
    try {
      if (mode === 'register') await register(form)
      else await login(form)
      window.scrollTo({ top: 0 })
    } catch (err) {
      const fieldErrors = { name: err.field?.('name'), login: err.field?.('login'), password: err.field?.('password') }
      setErrors(fieldErrors)
      if (!Object.values(fieldErrors).some(Boolean)) setFormError(err.message)
    } finally {
      setBusy(false)
    }
  }

  if (mode === 'forgot') {
    return (
      <>
        <PageHeader eyebrow="My account" title="Forgot password" subtitle="Get a code by email and set a new password." />
        <section className="container-x max-w-lg pt-8">
          <ForgotPassword initialLogin={form.login} onBack={() => switchMode('login')} />
        </section>
      </>
    )
  }

  return (
    <>
      <PageHeader eyebrow="My account" title={mode === 'login' ? 'Welcome back' : 'Create your account'} subtitle="Track orders and save addresses for faster checkout." />
      <section className="container-x max-w-lg">
        <SocialSignIn />
        <div className="mb-8 flex rounded-full border border-line p-1 text-sm">
          {[['login', 'Sign in'], ['register', 'Register']].map(([id, label]) => (
            <button key={id} type="button" onClick={() => switchMode(id)} className={`relative flex-1 rounded-full py-3 ${mode === id ? 'text-ink' : 'text-muted'}`}>
              {mode === id && <motion.span layoutId="acct" className="absolute inset-0 rounded-full bg-gold-400" />}
              <span className="relative">{label}</span>
            </button>
          ))}
        </div>
        <AnimatePresence mode="wait">
          <motion.form
            key={mode}
            onSubmit={submit}
            noValidate
            initial={{ opacity: 0, x: 20 }}
            animate={{ opacity: 1, x: 0 }}
            exit={{ opacity: 0, x: -20 }}
            className="grid gap-4"
          >
            {mode === 'register' && (
              <Field error={errors.name}>
                <input required value={form.name} onChange={set('name')} placeholder="Full name" className="input" autoComplete="name" aria-invalid={!!errors.name} />
              </Field>
            )}
            <Field error={errors.login}>
              <input
                required
                value={form.login}
                onChange={set('login')}
                placeholder="Mobile number or email"
                className="input"
                autoComplete="username"
                inputMode="email"
                aria-invalid={!!errors.login}
              />
            </Field>
            <Field error={errors.password} hint={mode === 'register' ? 'At least 8 characters' : ''}>
              <div className="relative">
                <input
                  required
                  value={form.password}
                  onChange={set('password')}
                  type={showPassword ? 'text' : 'password'}
                  placeholder="Password"
                  className="input pr-12"
                  autoComplete={mode === 'login' ? 'current-password' : 'new-password'}
                  aria-invalid={!!errors.password}
                />
                <button
                  type="button"
                  onClick={() => setShowPassword((v) => !v)}
                  aria-label={showPassword ? 'Hide password' : 'Show password'}
                  aria-pressed={showPassword}
                  className="absolute inset-y-0 right-0 flex w-12 items-center justify-center text-muted transition-colors hover:text-gold-400"
                >
                  {showPassword ? <EyeOff size={18} /> : <Eye size={18} />}
                </button>
              </div>
            </Field>
            {mode === 'login' && (
              <button type="button" onClick={() => switchMode('forgot')} className="justify-self-end py-1 text-sm text-muted hover:text-gold-400">
                Forgot password?
              </button>
            )}
            <Button type="submit" disabled={busy}>
              {busy ? 'Please wait…' : mode === 'login' ? 'Sign in' : 'Create account'}
            </Button>
            {formError && <p role="alert" className="rounded-xl bg-red-500/10 p-4 text-sm text-red-500">{formError}</p>}
          </motion.form>
        </AnimatePresence>
      </section>
    </>
  )
}

/** Input with its error (or a hint) underneath. */
function Field({ error, hint, children }) {
  return (
    <div>
      {children}
      {error ? (
        <p role="alert" className="mt-1.5 px-1 text-xs text-red-500">{error}</p>
      ) : hint ? (
        <p className="mt-1.5 px-1 text-xs text-muted">{hint}</p>
      ) : null}
    </div>
  )
}
