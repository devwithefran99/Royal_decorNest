import { useState } from 'react'
import { Link } from 'react-router'
import { AnimatePresence, motion } from 'framer-motion'
import { LuEye as Eye, LuEyeOff as EyeOff } from 'react-icons/lu'
import PageHeader from '../components/ui/PageHeader'
import Button from '../components/ui/Button'

// Sign in / register screens. They start working in Phase 1C (Laravel Sanctum).
export default function Account() {
  const [mode, setMode] = useState('login')
  const [note, setNote] = useState('')
  const [showPassword, setShowPassword] = useState(false)

  function submit(e) {
    e.preventDefault()
    setNote('Accounts go live when the backend is connected. Guests can already check out without one.')
  }

  return (
    <>
      <PageHeader eyebrow="My account" title={mode === 'login' ? 'Welcome back' : 'Create your account'} subtitle="Track orders and save addresses for faster checkout." />
      <section className="container-x max-w-lg">
        <div className="mb-8 flex rounded-full border border-line p-1 text-sm">
          {[['login', 'Sign in'], ['register', 'Register']].map(([id, label]) => (
            <button key={id} onClick={() => { setMode(id); setNote(''); setShowPassword(false) }} className={`relative flex-1 rounded-full py-2.5 ${mode === id ? 'text-ink' : 'text-muted'}`}>
              {mode === id && <motion.span layoutId="acct" className="absolute inset-0 rounded-full bg-gold-400" />}
              <span className="relative">{label}</span>
            </button>
          ))}
        </div>
        <AnimatePresence mode="wait">
          <motion.form
            key={mode}
            onSubmit={submit}
            initial={{ opacity: 0, x: 20 }}
            animate={{ opacity: 1, x: 0 }}
            exit={{ opacity: 0, x: -20 }}
            className="grid gap-4"
          >
            {mode === 'register' && <input required placeholder="Full name" className="input" autoComplete="name" />}
            <input required placeholder="Mobile number or email" className="input" autoComplete="username" />
            <div className="relative">
              <input
                required
                type={showPassword ? 'text' : 'password'}
                placeholder="Password"
                className="input pr-12"
                autoComplete={mode === 'login' ? 'current-password' : 'new-password'}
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
            {mode === 'login' && (
              <Link to="/account" className="justify-self-end text-xs text-muted hover:text-gold-400">Forgot password?</Link>
            )}
            <Button type="submit">{mode === 'login' ? 'Sign in' : 'Create account'}</Button>
            {note && <p className="rounded-xl bg-gold-400/10 p-4 text-sm text-fg/80">{note}</p>}
          </motion.form>
        </AnimatePresence>
      </section>
    </>
  )
}
