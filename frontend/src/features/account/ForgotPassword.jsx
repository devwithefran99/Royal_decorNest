import { useEffect, useState } from 'react'
import { LuArrowLeft as ArrowLeft } from 'react-icons/lu'
import Button from '../../components/ui/Button'
import { api } from '../../api/client'
import { useAuth } from '../../store/authStore'
import { SHOP, toEnDigits } from '../../lib/format'
import { Field, FormError, PasswordField } from './parts'

/** Forgot password: ask for a code, then enter it with a new password. Signs in when done. */
export default function ForgotPassword({ initialLogin, onBack }) {
  const resetPassword = useAuth((s) => s.resetPassword)
  const [login, setLogin] = useState(initialLogin)
  const [sent, setSent] = useState(false)
  const [code, setCode] = useState('')
  const [password, setPassword] = useState('')
  const [wait, setWait] = useState(0) // seconds until another code can be asked for
  const [errors, setErrors] = useState({})
  const [formError, setFormError] = useState('')
  const [busy, setBusy] = useState(false)

  useEffect(() => {
    if (wait <= 0) return
    const id = setTimeout(() => setWait(wait - 1), 1000)
    return () => clearTimeout(id)
  }, [wait])

  async function run(action) {
    setBusy(true)
    setErrors({})
    setFormError('')
    try {
      await action()
    } catch (err) {
      const found = { login: err.field?.('login'), code: err.field?.('code'), password: err.field?.('password') }
      setErrors(found)
      if (!Object.values(found).some(Boolean)) setFormError(err.message)
    } finally {
      setBusy(false)
    }
  }

  const sendCode = () =>
    run(async () => {
      const { resend_after } = await api('/customer/password/code', { method: 'POST', body: { login } })
      setSent(true)
      setCode('')
      setWait(resend_after)
    })

  function submit(e) {
    e.preventDefault()
    if (!sent) return sendCode()
    run(async () => {
      await resetPassword({ login, code, password })
      window.scrollTo({ top: 0 })
    })
  }

  return (
    <form onSubmit={submit} noValidate className="grid gap-5">
      {sent ? (
        <>
          <p role="status" className="text-sm leading-relaxed text-muted">
            {login.includes('@') ? (
              <>If <strong className="break-all text-fg">{login}</strong> has an account, we have emailed it a 6-digit code.</>
            ) : (
              <>If the account for <strong className="text-fg">{login}</strong> has an email, we have sent a 6-digit code to that email.</>
            )}{' '}
            Check your spam folder too.
          </p>
          <Field label="6-digit code" error={errors.code}>
            <input
              autoFocus
              value={code}
              onChange={(e) => setCode(toEnDigits(e.target.value).replace(/\D/g, '').slice(0, 6))}
              className="input text-center text-xl tracking-[0.4em]"
              inputMode="numeric"
              autoComplete="one-time-code"
              aria-invalid={!!errors.code}
            />
          </Field>
          <PasswordField
            label="New password"
            hint="At least 8 characters"
            error={errors.password}
            value={password}
            onChange={(e) => setPassword(e.target.value)}
            autoComplete="new-password"
          />
          {errors.login && <FormError>{errors.login}</FormError>}
        </>
      ) : (
        <Field label="Mobile number or email" hint="We will email you a code to set a new password." error={errors.login}>
          <input
            autoFocus
            value={login}
            onChange={(e) => setLogin(e.target.value)}
            className="input"
            autoComplete="username"
            inputMode="email"
            aria-invalid={!!errors.login}
          />
        </Field>
      )}

      <FormError>{formError}</FormError>
      <Button type="submit" disabled={busy}>
        {busy ? 'Please wait…' : sent ? 'Save new password' : 'Send code'}
      </Button>

      {sent && (
        <div className="flex flex-wrap justify-between gap-x-6 text-sm">
          <button type="button" onClick={sendCode} disabled={busy || wait > 0} className="py-2 font-medium enabled:hover:text-gold-500 disabled:text-muted">
            {wait > 0 ? `Send again in ${wait}s` : 'Send the code again'}
          </button>
          <button
            type="button"
            onClick={() => {
              setSent(false)
              setErrors({})
              setFormError('')
            }}
            className="py-2 text-muted hover:text-gold-500"
          >
            Change number or email
          </button>
        </div>
      )}

      <div className="border-t border-line pt-4 text-sm text-muted">
        <p>
          No email on your account?{' '}
          <a
            href={`https://wa.me/${SHOP.phoneIntl}?text=${encodeURIComponent('Hi, I forgot my Royal DecorNest account password.')}`}
            target="_blank"
            rel="noreferrer"
            className="font-medium text-fg underline underline-offset-4 hover:text-gold-500"
          >
            Message us on WhatsApp
          </a>
        </p>
        <button type="button" onClick={onBack} className="mt-2 inline-flex items-center gap-2 py-2 hover:text-gold-500">
          <ArrowLeft size={16} /> Back to sign in
        </button>
      </div>
    </form>
  )
}
