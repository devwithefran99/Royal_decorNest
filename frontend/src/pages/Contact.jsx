import { useState } from 'react'
import {
  LuClock as Clock,
  LuMapPin as MapPin,
  LuMessageCircle as MessageCircle,
  LuPhone as Phone,
} from 'react-icons/lu'
import PageHeader from '../components/ui/PageHeader'
import Button from '../components/ui/Button'
import { isValidBdPhone, SHOP } from '../lib/format'

export default function Contact() {
  const [sent, setSent] = useState(false)
  const [error, setError] = useState('')

  function submit(e) {
    e.preventDefault()
    const data = new FormData(e.currentTarget)
    if (!isValidBdPhone(String(data.get('phone')))) {
      setError('Please enter a valid mobile number, e.g. 01712345678')
      return
    }
    setError('')
    setSent(true) // Phase 1C: POST /api/v1/contact
  }

  const cards = [
    [Phone, 'Call us', SHOP.phone, `tel:+${SHOP.phoneIntl}`],
    [MessageCircle, 'WhatsApp', 'Chat with our team', `https://wa.me/${SHOP.phoneIntl}`],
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
              <p className="mt-3 text-muted">Thank you. We’ll get back to you soon.</p>
            </div>
          ) : (
            <form onSubmit={submit} className="grid gap-4 sm:grid-cols-2">
              <input name="name" required placeholder="Your name" className="input" />
              <input name="phone" required placeholder="Mobile number" inputMode="tel" className="input" />
              <input name="email" type="email" placeholder="Email (optional)" className="input sm:col-span-2" />
              <textarea name="message" required placeholder="How can we help?" className="input min-h-40 sm:col-span-2" />
              {error && <p className="text-sm text-red-500 sm:col-span-2">{error}</p>}
              <Button type="submit" className="sm:col-span-2">Send message</Button>
            </form>
          )}
        </div>
      </section>
    </>
  )
}
