import { useState } from 'react'
import { useLocation } from 'react-router'
import {
  LuCheck as Check,
  LuCircleX as CircleX,
  LuClipboardList as ClipboardList,
  LuHouse as House,
  LuMessageCircle as MessageCircle,
  LuPackageCheck as PackageCheck,
  LuPhone as Phone,
  LuTruck as Truck,
  LuUndo2 as Undo,
} from 'react-icons/lu'
import PageHeader from '../components/ui/PageHeader'
import Button from '../components/ui/Button'
import { api } from '../api/client'
import { formatPriceBn, isValidBdPhone, SHOP, toBnDigits, toEnDigits } from '../lib/format'

// In order. `date` is the field with its time; the shop does not record when a parcel left.
const STEPS = [
  { status: 'pending', label: 'অর্ডার পেয়েছি', text: 'আমরা কল করে অর্ডারটি কনফার্ম করব।', Icon: ClipboardList, date: 'placed_at' },
  { status: 'confirmed', label: 'কনফার্ম হয়েছে', text: 'আপনার পণ্য প্যাক করা হচ্ছে।', Icon: PackageCheck, date: 'confirmed_at' },
  { status: 'shipped', label: 'ডেলিভারির পথে', text: 'পণ্য আপনার ঠিকানায় যাচ্ছে।', Icon: Truck },
  { status: 'delivered', label: 'ডেলিভারি হয়েছে', text: 'আমাদের সাথে কেনাকাটার জন্য ধন্যবাদ।', Icon: House, date: 'delivered_at' },
]

// These end the order, so the steps are not shown
const ENDED = {
  cancelled: { label: 'অর্ডারটি বাতিল হয়েছে', text: 'কোনো প্রশ্ন থাকলে আমাদের কল করুন।', Icon: CircleX },
  returned: { label: 'অর্ডারটি ফেরত এসেছে', text: 'কোনো প্রশ্ন থাকলে আমাদের কল করুন।', Icon: Undo },
}

const dayBn = new Intl.DateTimeFormat('bn-BD', { day: 'numeric', month: 'long', timeZone: 'Asia/Dhaka' })
const timeBn = new Intl.DateTimeFormat('bn-BD', { hour: 'numeric', minute: '2-digit', timeZone: 'Asia/Dhaka' })

/** "২৮ ডিসেম্বর, ১০:৩৭ AM", always the time in Dhaka */
function formatTime(value) {
  const date = new Date(value)
  return `${dayBn.format(date)}, ${timeBn.format(date)}`
}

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

function OrderView({ order }) {
  const ended = ENDED[order.status]

  return (
    <section className="rounded-3xl border border-line bg-surface p-5 sm:p-7">
      <h2 className="font-display text-2xl">অর্ডার #{order.number}</h2>
      {ended && order.placed_at && <p className="mt-1 text-sm text-muted">অর্ডারের সময়: {formatTime(order.placed_at)}</p>}
      {ended ? <Ended {...ended} /> : <Steps order={order} />}

      <ul className="mt-6 space-y-3 border-t border-line pt-6 text-sm">
        {order.items.map((item, i) => (
          <li key={i} className="flex justify-between gap-4">
            <span className="min-w-0">
              <span className="block font-medium break-words">{item.name}</span>
              <span className="text-xs text-muted">
                {item.option !== 'Standard' && `${item.option} · `}
                {toBnDigits(item.quantity)}টি
              </span>
            </span>
            <span className="shrink-0 font-semibold">{formatPriceBn(item.total)}</span>
          </li>
        ))}
      </ul>
      <dl className="mt-5 space-y-2 border-t border-line pt-5 text-sm">
        <Row label="সাবটোটাল" value={formatPriceBn(order.subtotal)} />
        <Row label="ডেলিভারি চার্জ" value={formatPriceBn(order.delivery_charge)} />
        {order.discount > 0 && <Row label="ছাড়" value={`−${formatPriceBn(order.discount)}`} />}
        <div className="flex items-baseline justify-between border-t border-line pt-3 text-base">
          <dt className="font-semibold">মোট</dt>
          <dd className="font-display text-2xl text-gold-500 dark:text-gold-400">{formatPriceBn(order.total)}</dd>
        </div>
        {order.advance > 0 && (
          <>
            <Row label="অগ্রিম পেয়েছি" value={`−${formatPriceBn(order.advance)}`} />
            {!ended && order.status !== 'delivered' && (
              <div className="flex justify-between gap-4 text-base font-semibold">
                <dt>ডেলিভারির সময় দিতে হবে</dt>
                <dd>{formatPriceBn(order.to_collect)}</dd>
              </div>
            )}
          </>
        )}
      </dl>
    </section>
  )
}

function Steps({ order }) {
  const now = STEPS.findIndex((s) => s.status === order.status)

  return (
    <ol className="mt-6">
      {STEPS.map(({ status, label, text, Icon, date }, i) => {
        const done = i <= now
        const time = date && order[date]
        return (
          <li key={status} aria-current={i === now ? 'step' : undefined} className="relative flex gap-4 pb-7 last:pb-0">
            {i < STEPS.length - 1 && <span aria-hidden className={`absolute top-10 bottom-0 left-5 w-0.5 -translate-x-1/2 ${i < now ? 'bg-gold-400' : 'bg-line'}`} />}
            <span className={`grid h-10 w-10 shrink-0 place-items-center rounded-full ${done ? 'bg-gold-400 text-ink' : 'border border-line text-muted'} ${i === now ? 'ring-4 ring-gold-400/25' : ''}`}>
              {i < now ? <Check size={18} /> : <Icon size={18} />}
            </span>
            <div className="pt-1.5">
              <p className={done ? 'font-semibold' : 'text-muted'}>{label}</p>
              {done && time && <p className="mt-0.5 text-xs text-muted">{formatTime(time)}</p>}
              {i === now && <p className="mt-1 text-sm text-muted">{text}</p>}
            </div>
          </li>
        )
      })}
    </ol>
  )
}

function Ended({ label, text, Icon }) {
  return (
    <div className="mt-6 flex items-center gap-4 rounded-2xl border border-red-500/40 bg-red-500/10 p-4">
      <Icon size={26} className="shrink-0 text-red-500" />
      <div>
        <p className="font-semibold">{label}</p>
        <p className="text-sm text-muted">{text}</p>
      </div>
    </div>
  )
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

function Row({ label, value }) {
  return (
    <div className="flex justify-between">
      <dt className="text-muted">{label}</dt>
      <dd>{value}</dd>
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
