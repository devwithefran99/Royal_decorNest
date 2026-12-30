import { useState } from 'react'
import { useLocation } from 'react-router'
import { LuMessageCircle as MessageCircle, LuPhone as Phone } from 'react-icons/lu'
import PageHeader from '../components/ui/PageHeader'
import Button from '../components/ui/Button'
import { api } from '../api/client'
import OrderView from '../features/orders/OrderView'
import { isValidBdPhone, SHOP, toEnDigits } from '../lib/format'

/** Order number + mobile number → where the order is. No account needed. */
export default function TrackOrder() {
  const { state } = useLocation() // filled in when coming from the thank-you page
  const [form, setForm] = useState({ number: state?.number ?? '', phone: state?.phone ?? '' })
  const [errors, setErrors] = useState({})
  const [problem, setProblem] = useState('')
  const [busy, setBusy] = useState(false)
  const [order, setOrder] = useState(null)

  const set = (key) => (e) => {
    setForm({ ...form, [key]: e.target.value })
    setErrors({ ...errors, [key]: '' })
  }

  async function submit(e) {
    e.preventDefault()
    if (busy) return
    const found = {}
    if (!/\d/.test(toEnDigits(form.number))) found.number = 'অর্ডার নম্বর দিন, যেমন RD10001'
    if (!isValidBdPhone(form.phone)) found.phone = 'সঠিক মোবাইল নম্বর দিন, যেমন ০১৭১২৩৪৫৬৭৮'
    setErrors(found)
    if (Object.keys(found).length) return

    setBusy(true)
    setProblem('')
    setOrder(null)
    try {
      const data = await api('/orders/track', { method: 'POST', body: form, timeout: 15000 })
      setOrder(data.order)
    } catch (err) {
      setProblem(explain(err))
    } finally {
      setBusy(false)
    }
  }

  return (
    <div lang="bn">
      <PageHeader eyebrow="অর্ডার ট্র্যাক" title="আপনার অর্ডার কোথায়?" subtitle="অর্ডার নম্বর আর যে মোবাইল নম্বর দিয়ে অর্ডার করেছেন, তা লিখুন।" />
      <div className="container-x">
        <div className="max-w-2xl space-y-6">
          <form onSubmit={submit} noValidate className="grid gap-4 rounded-3xl border border-line bg-surface p-5 sm:grid-cols-2 sm:p-7">
            <Field label="অর্ডার নম্বর" error={errors.number}>
              <input className="input" value={form.number} onChange={set('number')} maxLength={30} autoComplete="off" autoCapitalize="characters" placeholder="RD10001" aria-invalid={!!errors.number} />
            </Field>
            <Field label="মোবাইল নম্বর" error={errors.phone}>
              <input className="input" value={form.phone} onChange={set('phone')} maxLength={30} inputMode="tel" autoComplete="tel" placeholder="০১XXXXXXXXX" aria-invalid={!!errors.phone} />
            </Field>
            <Button type="submit" disabled={busy} className="sm:col-span-2">
              {busy ? 'খোঁজা হচ্ছে…' : 'অর্ডার দেখুন'}
            </Button>
          </form>

          <div aria-live="polite" className="space-y-6">
            {problem && <p className="rounded-2xl border border-red-500/40 bg-red-500/10 p-4 text-sm">{problem}</p>}
            {order && <OrderView order={order} />}
          </div>

          {(order || problem) && <Help number={order?.number ?? form.number} />}
        </div>
      </div>
    </div>
  )
}

function explain(err) {
  if (err.status === 404 || err.status === 422) return 'এই নম্বর দুটি দিয়ে কোনো অর্ডার পাওয়া যায়নি। নম্বরগুলো দেখে আবার চেষ্টা করুন।'
  if (err.status === 429) return 'অনেকবার চেষ্টা হয়েছে। এক মিনিট পর আবার চেষ্টা করুন।'
  if (err.status === 0) return 'সার্ভারে সংযোগ হয়নি। ইন্টারনেট দেখে আবার চেষ্টা করুন।'
  return 'এখন দেখানো যাচ্ছে না। একটু পর আবার চেষ্টা করুন।'
}

function Help({ number }) {
  const link = 'inline-flex items-center justify-center gap-2 rounded-full border border-gold-400/60 px-5 py-3 text-sm font-semibold transition hover:bg-gold-400 hover:text-ink'
  return (
    <div className="grid gap-3 sm:grid-cols-2">
      <a href={`tel:+${SHOP.phoneIntl}`} className={link}>
        <Phone size={16} /> কল করুন
      </a>
      <a href={`https://wa.me/${SHOP.phoneIntl}?text=${encodeURIComponent(`Order ${number}`)}`} target="_blank" rel="noreferrer" className={link}>
        <MessageCircle size={16} /> WhatsApp এ জিজ্ঞেস করুন
      </a>
    </div>
  )
}

function Field({ label, error, children }) {
  return (
    <label className="block">
      <span className="mb-1.5 block text-xs font-medium text-muted">{label}</span>
      {children}
      {error && <span className="mt-1 block text-xs text-red-500">{error}</span>}
    </label>
  )
}
