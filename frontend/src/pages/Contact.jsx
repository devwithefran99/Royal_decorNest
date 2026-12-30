import { useState } from 'react'
import {
  LuClock as Clock,
  LuMapPin as MapPin,
  LuPhone as Phone,
} from 'react-icons/lu'
import PageHeader from '../components/ui/PageHeader'
import Button from '../components/ui/Button'
import { SocialCards } from '../components/ui/SocialLinks'
import { api } from '../api/client'
import { useAuth } from '../store/authStore'
import { isValidBdPhone, SHOP } from '../lib/format'

export default function Contact() {
  const customer = useAuth((s) => s.customer)
  const [sent, setSent] = useState(false)
  const [busy, setBusy] = useState(false)
  const [errors, setErrors] = useState({})
  const [formError, setFormError] = useState('')
  // Signed-in customers don't need to type their details again
  const [form, setForm] = useState({
    name: customer?.name ?? '',
    phone: customer?.phone ?? '',
    email: customer?.email ?? '',
    message: '',
    website: '', // hidden from people; bots fill it in
  })

  const set = (key) => (e) => {
    setForm((f) => ({ ...f, [key]: e.target.value }))
    setErrors((er) => ({ ...er, [key]: '' }))
  }

  async function submit(e) {
    e.preventDefault()
    if (!isValidBdPhone(form.phone)) {
      setErrors({ phone: 'Please enter a valid mobile number, e.g. 01712345678' })
      return
    }
    setBusy(true)
    setErrors({})
    setFormError('')
    try {
      await api('/contact', { method: 'POST', body: form })
      setSent(true)
    } catch (err) {
      const fieldErrors = Object.fromEntries(['name', 'phone', 'email', 'message'].map((k) => [k, err.field?.(k) ?? '']))
      setErrors(fieldErrors)
      if (!Object.values(fieldErrors).some(Boolean)) setFormError(err.message)
    } finally {
      setBusy(false)
    }
  }

  const cards = [
    [Phone, 'Call us', SHOP.phone, `tel:+${SHOP.phoneIntl}`],
    [MapPin, 'Visit', SHOP.address, null],
    [Clock, 'Hours', 'Open every day', null],
  ]

  return (
    <>
      <PageHeader eyebrow="Contact" title="We’d love to hear from you" subtitle="Questions about a product, an order or a bulk gift? Send a message and we’ll reply quickly." />
      <section className="container-x grid gap-12 lg:grid-cols-[1fr_1.2fr]">
        <ul className="grid gap-4 sm:grid-cols-2 lg:grid-cols-1">
          {cards.map(([Icon, title, text, href]) => (
            <li key={title} className="flex gap-4 rounded-2xl border border-line bg-surface p-4 sm:gap-5 sm:p-6">
              <Icon size={24} className="shrink-0 text-gold-400" />
              <div>
                <p className="font-medium">{title}</p>
                {href ? (
                  <a href={href} target={href.startsWith('http') ? '_blank' : undefined} rel="noreferrer" className="text-sm text-muted hover:text-gold-400">
                    {text}
                  </a>
                ) : (
                  <p className="text-sm text-muted">{text}</p>
                )}
              </div>
            </li>
          ))}
        </ul>

        <div className="rounded-3xl border border-line bg-surface p-5 sm:p-8">
          {sent ? (
            <div className="py-16 text-center">
              <p className="font-display text-3xl">Message sent</p>
              <p className="mt-3 text-muted">Thank you. We’ll get back to you soon, usually by phone or WhatsApp.</p>
            </div>
          ) : (
            <form onSubmit={submit} noValidate className="grid gap-4 sm:grid-cols-2">
              <Field error={errors.name}>
                <input name="name" required value={form.name} onChange={set('name')} placeholder="Your name" autoComplete="name" className="input" aria-invalid={!!errors.name} />
              </Field>
              <Field error={errors.phone}>
                <input name="phone" required value={form.phone} onChange={set('phone')} placeholder="Mobile number" inputMode="tel" autoComplete="tel" className="input" aria-invalid={!!errors.phone} />
              </Field>
              <Field error={errors.email} className="sm:col-span-2">
                <input name="email" type="email" value={form.email} onChange={set('email')} placeholder="Email (optional)" autoComplete="email" className="input" aria-invalid={!!errors.email} />
              </Field>
              <Field error={errors.message} className="sm:col-span-2">
                <textarea name="message" required value={form.message} onChange={set('message')} placeholder="How can we help?" maxLength={2000} className="input min-h-40" aria-invalid={!!errors.message} />
              </Field>
              {/* Spam trap: hidden from people and screen readers */}
              <input name="website" value={form.website} onChange={set('website')} tabIndex={-1} autoComplete="off" aria-hidden="true" className="hidden" />
              {formError && <p role="alert" className="rounded-xl bg-red-500/10 p-4 text-sm text-red-500 sm:col-span-2">{formError}</p>}
              <Button type="submit" disabled={busy} className="sm:col-span-2">{busy ? 'Sending…' : 'Send message'}</Button>
            </form>
          )}
        </div>
      </section>
      <div className="container-x mt-8 sm:mt-12">
        <SocialCards />
      </div>
    </>
  )
}

/** Input with its error message underneath. */
function Field({ error, className = '', children }) {
  return (
    <div className={className}>
      {children}
      {error && <p role="alert" className="mt-1.5 px-1 text-xs text-red-500">{error}</p>}
    </div>
  )
}
