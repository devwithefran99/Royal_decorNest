import { useEffect, useState } from 'react'
import { useSearchParams } from 'react-router'
import { FaFacebook } from 'react-icons/fa6'
import { FcGoogle } from 'react-icons/fc'
import { api } from '../../api/client'
import { useAuth } from '../../store/authStore'
import { FormError } from './parts'

const PROVIDERS = [
  { id: 'google', label: 'Continue with Google', Icon: FcGoogle },
  { id: 'facebook', label: 'Continue with Facebook', Icon: FaFacebook, iconClass: 'text-[#1877f2]' },
]

// Codes the backend sends back in ?social_error=
const ERRORS = {
  cancelled: 'Sign-in was cancelled. You can try again.',
  email_taken: 'You already have an account with this email. Sign in with your password or with Google.',
  blocked: 'This account has been blocked. Please contact us for help.',
  unavailable: 'This sign-in option is not set up yet. Please use your mobile number or email.',
  failed: 'Something went wrong. Please try again.',
}

// Google refuses to sign people in inside the Facebook, Messenger and Instagram apps' own browser.
const IN_APP_BROWSER = /FBAN|FBAV|FB_IAB|Instagram/i.test(navigator.userAgent)

// Shared, because the token can be collected only once (React runs effects twice while developing).
let finishing = null

/** "Continue with Google / Facebook". One button both signs in and signs up. */
export default function SocialSignIn() {
  const finishSocial = useAuth((s) => s.finishSocial)
  const [params, setParams] = useSearchParams()
  // While developing, show both buttons even before the keys are in backend/.env.
  const [available, setAvailable] = useState(import.meta.env.DEV ? PROVIDERS.map((p) => p.id) : [])
  const returned = params.get('social') === 'done'
  const [error, setError] = useState(() => {
    const code = params.get('social_error')
    return code ? (ERRORS[code] ?? ERRORS.failed) : ''
  })

  useEffect(() => {
    if (import.meta.env.DEV) return
    api('/customer/social/providers')
      .then((data) => setAvailable(data.providers))
      .catch(() => {}) // the mobile/email form still works
  }, [])

  // Back from Google/Facebook: collect the sign-in, and clean the address bar.
  useEffect(() => {
    if (!returned) return
    finishing ??= finishSocial().finally(() => (finishing = null))
    finishing.catch((err) => setError(err.message)).finally(() => setParams({}, { replace: true }))
  }, [returned, finishSocial, setParams])

  const shown = PROVIDERS.filter((p) => available.includes(p.id) && !(p.id === 'google' && IN_APP_BROWSER))

  if (returned && !error) return <p role="status" className="mb-6 text-center text-sm text-muted">Signing you in…</p>

  return (
    <>
      {error && <div className="mb-6"><FormError>{error}</FormError></div>}
      {shown.length > 0 && (
        <>
          <div className="grid gap-3">
            {shown.map(({ id, label, Icon, iconClass = '' }) => (
              // A normal link: the whole page goes to Google/Facebook and comes back
              <a
                key={id}
                href={`/api/customer/social/${id}`}
                className="flex items-center justify-center gap-3 rounded-full border border-line bg-surface px-5 py-3.5 text-sm font-semibold transition hover:border-gold-400 hover:bg-gold-400/10 active:scale-[0.98]"
              >
                <Icon size={20} className={iconClass} aria-hidden /> {label}
              </a>
            ))}
          </div>
          <div className="my-7 flex items-center gap-4 text-xs text-muted">
            <span className="h-px flex-1 bg-line" /> or use your mobile number / email <span className="h-px flex-1 bg-line" />
          </div>
        </>
      )}
    </>
  )
}
