import { useState } from 'react'
import { AnimatePresence, motion } from 'framer-motion'
import {
  LuEye as Eye,
  LuEyeOff as EyeOff,
  LuLogOut as LogOut,
  LuMail as Mail,
  LuPackage as Package,
  LuPhone as Phone,
  LuShoppingBag as ShoppingBag,
} from 'react-icons/lu'
import PageHeader from '../components/ui/PageHeader'
import Button from '../components/ui/Button'
import { initials, useAuth } from '../store/authStore'
import { SHOP } from '../lib/format'

// Sign in / register with one "Mobile number or email" field, then the account overview.
export default function Account() {
  const customer = useAuth((s) => s.customer)
  return customer ? <Overview customer={customer} /> : <SignIn />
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

  return (
    <>
      <PageHeader eyebrow="My account" title={mode === 'login' ? 'Welcome back' : 'Create your account'} subtitle="Track orders and save addresses for faster checkout." />
      <section className="container-x max-w-lg">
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
            <Field error={errors.login} hint={mode === 'register' ? 'e.g. 01712345678 or you@email.com' : ''}>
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
              <a
                href={`https://wa.me/${SHOP.phoneIntl}?text=${encodeURIComponent('Hi, I forgot my Royal DecorNest account password.')}`}
                target="_blank"
                rel="noreferrer"
                className="justify-self-end py-1 text-xs text-muted hover:text-gold-400"
              >
                Forgot password? Message us on WhatsApp
              </a>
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

function Overview({ customer }) {
  const logout = useAuth((s) => s.logout)
  const [busy, setBusy] = useState(false)
  const since = customer.created_at ? new Date(customer.created_at).toLocaleDateString('en-GB', { month: 'long', year: 'numeric' }) : null

  async function signOut() {
    setBusy(true)
    await logout()
  }

  return (
    <>
      <PageHeader eyebrow="My account" title={`Hi, ${customer.name.split(' ')[0]}`} subtitle="Your details and orders in one place." />
      <section className="container-x grid max-w-lg gap-4">
        <motion.div initial={{ opacity: 0, y: 12 }} animate={{ opacity: 1, y: 0 }} className="rounded-2xl border border-line p-5 sm:p-6">
          <div className="flex items-center gap-4">
            <span className="grid h-14 w-14 shrink-0 place-items-center rounded-full bg-gold-400 text-lg font-semibold text-ink">
              {initials(customer.name)}
            </span>
            <div className="min-w-0">
              <p className="truncate text-lg font-semibold">{customer.name}</p>
              {since && <p className="text-xs text-muted">Member since {since}</p>}
            </div>
          </div>
          <dl className="mt-5 grid gap-3 text-sm">
            <Detail icon={<Phone size={16} />} label="Mobile" value={customer.phone} />
            <Detail icon={<Mail size={16} />} label="Email" value={customer.email} />
          </dl>
        </motion.div>

        <motion.div initial={{ opacity: 0, y: 12 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.05 }} className="flex items-center gap-4 rounded-2xl border border-line p-5 sm:p-6">
          <span className="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-gold-400/15 text-gold-400">
            <Package size={20} />
          </span>
          <div className="min-w-0 flex-1">
            <p className="font-medium">My orders</p>
            <p className="text-xs text-muted">Your order history will show here soon.</p>
          </div>
        </motion.div>

        <div className="mt-2 grid gap-3 sm:grid-cols-2">
          <Button to="/shop">
            <ShoppingBag size={16} /> Continue shopping
          </Button>
          <Button variant="outline" onClick={signOut} disabled={busy}>
            <LogOut size={16} /> {busy ? 'Signing out…' : 'Sign out'}
          </Button>
        </div>
      </section>
    </>
  )
}

function Detail({ icon, label, value }) {
  return (
    <div className="flex items-center gap-3 rounded-xl bg-gold-400/5 px-4 py-3">
      <span className="text-gold-400">{icon}</span>
      <dt className="w-14 shrink-0 text-muted">{label}</dt>
      <dd className={`min-w-0 truncate ${value ? '' : 'text-muted'}`}>{value || 'Not added'}</dd>
    </div>
  )
}
