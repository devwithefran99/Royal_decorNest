import { useState } from 'react'
import { Link, useNavigate } from 'react-router'
import { LuBanknote as Banknote, LuLock as Lock } from 'react-icons/lu'
import PageHeader from '../components/ui/PageHeader'
import ProductArt from '../components/ui/ProductArt'
import Button from '../components/ui/Button'
import { useAuth } from '../store/authStore'
import { cartSubtotal, useCart } from '../store/cartStore'
import { finalPrice } from '../api/catalog'
import { deliveryCharge, ZONES } from '../lib/delivery'
import { DISTRICTS } from '../lib/districts'
import { formatPriceBn, isValidBdPhone, toBnDigits, toEnDigits } from '../lib/format'

// Bangla text for the delivery zones in src/lib/delivery.js
const ZONE_BN = { inside: 'ঢাকার ভেতরে', outside: 'ঢাকার বাইরে' }

export default function Checkout() {
  const navigate = useNavigate()
  const { items, clear } = useCart()
  // Signed-in customers start with their saved details; they can still change them for this order.
  const customer = useAuth((s) => s.customer)
  const [form, setForm] = useState({
    name: customer?.name ?? '',
    phone: customer?.phone ?? '',
    email: customer?.email ?? '',
    district: customer?.district || 'Dhaka',
    area: customer?.area ?? '',
    address: customer?.address ?? '',
    note: '',
  })
  // The district decides the zone. Only within Dhaka can the customer choose,
  // because places like Savar are in the district but outside the city.
  const [dhakaZone, setDhakaZone] = useState('inside')
  const inDhaka = form.district === 'Dhaka'
  const zone = inDhaka ? dhakaZone : 'outside'
  const [errors, setErrors] = useState({})
  const [placing, setPlacing] = useState(false)

  const subtotal = cartSubtotal(items)
  const delivery = deliveryCharge(items, zone)
  const total = subtotal + delivery

  if (items.length === 0) {
    return (
      <>
        <div lang="bn">
          <PageHeader eyebrow="চেকআউট" title="আপনার কার্ট খালি">
            <Button to="/shop">পণ্য দেখুন</Button>
          </PageHeader>
        </div>
      </>
    )
  }

  const set = (k) => (e) => setForm({ ...form, [k]: e.target.value })

  function validate() {
    const e = {}
    if (form.name.trim().length < 2) e.name = 'আপনার পুরো নাম লিখুন'
    if (!isValidBdPhone(form.phone)) e.phone = 'সঠিক মোবাইল নম্বর দিন, যেমন ০১৭১২৩৪৫৬৭৮'
    if (form.email && !/^\S+@\S+\.\S+$/.test(form.email)) e.email = 'ইমেইলটি সঠিক মনে হচ্ছে না'
    if (form.area.trim().length < 2) e.area = 'আপনার এলাকা বা থানার নাম লিখুন'
    if (form.address.trim().length < 6) e.address = 'বাসা, রোড ও কাছের কোনো চিহ্ন লিখুন'
    setErrors(e)
    return Object.keys(e).length === 0
  }

  function placeOrder(e) {
    e.preventDefault()
    if (!validate()) return
    setPlacing(true)
    // Phase 1C: POST /api/v1/checkout. For now we simulate the order.
    setTimeout(() => {
      const number = `RD${Date.now().toString().slice(-6)}`
      // Phone is saved with English digits, even if typed with a Bangla keyboard.
      const phone = toEnDigits(form.phone).replace(/[\s-]/g, '')
      navigate(`/order/${number}`, { state: { total, name: form.name, phone } })
      clear()
    }, 900)
  }

  return (
    <div lang="bn">
      <PageHeader eyebrow="চেকআউট" title="আর এক ধাপ বাকি" subtitle="অ্যাকাউন্ট লাগবে না। পণ্য হাতে পেয়ে নগদ টাকা দিন।" />
      <form onSubmit={placeOrder} noValidate className="container-x grid gap-12 lg:grid-cols-[1fr_26rem]">
        <div className="space-y-10">
          <fieldset>
            <legend className="font-display text-2xl">যোগাযোগ</legend>
            <div className="mt-5 grid gap-4 sm:grid-cols-2">
              <Field label="পুরো নাম" error={errors.name}>
                <input className="input" value={form.name} onChange={set('name')} autoComplete="name" placeholder="যেমন: রহিম আহমেদ" />
              </Field>
              <Field label="মোবাইল নম্বর" error={errors.phone}>
                <input className="input" value={form.phone} onChange={set('phone')} inputMode="tel" autoComplete="tel" placeholder="০১XXXXXXXXX" />
              </Field>
              <Field label="ইমেইল (ঐচ্ছিক, অর্ডারের আপডেট পেতে)" error={errors.email} className="sm:col-span-2">
                <input className="input" type="email" value={form.email} onChange={set('email')} autoComplete="email" />
              </Field>
            </div>
          </fieldset>

          <fieldset>
            <legend className="font-display text-2xl">ডেলিভারি ঠিকানা</legend>
            <div className="mt-5 grid gap-4 sm:grid-cols-2">
              <Field label="জেলা">
                <select className="input" value={form.district} onChange={set('district')}>
                  {DISTRICTS.map(([value, bn]) => <option key={value} value={value}>{bn}</option>)}
                </select>
              </Field>
              <Field label="এলাকা / থানা" error={errors.area}>
                <input className="input" value={form.area} onChange={set('area')} placeholder="যেমন: মুগদা" />
              </Field>
              <Field label="পুরো ঠিকানা" error={errors.address} className="sm:col-span-2">
                <textarea className="input min-h-24" value={form.address} onChange={set('address')} placeholder="বাসা নং, রোড, কাছের পরিচিত জায়গা" />
              </Field>
              <Field label="অর্ডার নোট (ঐচ্ছিক)" className="sm:col-span-2">
                <input className="input" value={form.note} onChange={set('note')} placeholder="গিফট মেসেজ, ডেলিভারির সুবিধাজনক সময়…" />
              </Field>
            </div>
          </fieldset>

          <fieldset>
            <legend className="font-display text-2xl">ডেলিভারি এলাকা</legend>
            <div className="mt-5 grid gap-3 sm:grid-cols-2">
              {ZONES.map((z) => {
                const fee = deliveryCharge(items, z.id)
                const disabled = z.id === 'inside' && !inDhaka
                return (
                  <label
                    key={z.id}
                    className={`flex items-center justify-between rounded-2xl border p-5 transition ${disabled ? 'cursor-not-allowed opacity-40' : 'cursor-pointer'} ${
                      zone === z.id ? 'border-gold-400 bg-gold-400/10' : `border-line ${disabled ? '' : 'hover:border-gold-400/60'}`
                    }`}
                  >
                    <span>
                      <input type="radio" name="zone" value={z.id} checked={zone === z.id} disabled={disabled} onChange={() => setDhakaZone(z.id)} className="sr-only" />
                      <span className="block font-medium">{ZONE_BN[z.id] ?? z.label}</span>
                      <span className="text-xs text-muted">{toBnDigits(z.eta.replace('days', 'দিন'))}</span>
                    </span>
                    <span className="font-semibold">{fee === 0 ? 'ফ্রি' : formatPriceBn(fee)}</span>
                  </label>
                )
              })}
            </div>
          </fieldset>

          <fieldset>
            <legend className="font-display text-2xl">পেমেন্ট</legend>
            <div className="mt-5 flex items-center gap-4 rounded-2xl border border-gold-400 bg-gold-400/10 p-5">
              <Banknote size={24} className="text-gold-400" />
              <div>
                <p className="font-medium">ক্যাশ অন ডেলিভারি</p>
                <p className="text-xs text-muted">পণ্য হাতে পাওয়ার পর ডেলিভারি ম্যানকে নগদ টাকা দিন।</p>
              </div>
            </div>
          </fieldset>
        </div>

        <aside className="h-fit rounded-3xl border border-line bg-surface p-7 lg:sticky lg:top-24">
          <h2 className="font-display text-2xl">আপনার অর্ডার</h2>
          <ul className="mt-6 space-y-4">
            {items.map((i) => (
              <li key={i.id} className="flex items-center gap-4">
                <div className="relative h-16 w-14 shrink-0 overflow-hidden rounded-xl">
                  <ProductArt image={i.product.image} art={i.product.art} className="h-full w-full" />
                  <span className="absolute top-0.5 right-0.5 grid h-5 w-5 place-items-center rounded-full bg-gold-400 text-[10px] font-bold text-ink">{toBnDigits(i.qty)}</span>
                </div>
                <div className="flex-1 text-sm">
                  <p className="font-medium">{i.product.name}</p>
                  <p className="text-xs text-muted">{i.color} · {i.size}</p>
                </div>
                <p className="text-sm font-semibold">{formatPriceBn(finalPrice(i.product) * i.qty)}</p>
              </li>
            ))}
          </ul>
          <dl className="mt-6 space-y-3 border-t border-line pt-6 text-sm">
            <div className="flex justify-between"><dt className="text-muted">সাবটোটাল</dt><dd>{formatPriceBn(subtotal)}</dd></div>
            <div className="flex justify-between"><dt className="text-muted">ডেলিভারি চার্জ</dt><dd>{delivery === 0 ? 'ফ্রি' : formatPriceBn(delivery)}</dd></div>
            <div className="flex justify-between border-t border-line pt-4 text-base">
              <dt className="font-semibold">মোট (ডেলিভারির সময় পরিশোধ)</dt>
              <dd className="font-display text-2xl text-gold-400">{formatPriceBn(total)}</dd>
            </div>
          </dl>
          <Button type="submit" disabled={placing} className="mt-6 w-full">
            {placing ? 'অর্ডার হচ্ছে…' : `অর্ডার করুন · ${formatPriceBn(total)}`}
          </Button>
          <p className="mt-4 flex items-center justify-center gap-2 text-xs text-muted">
            <Lock size={12} /> আপনার তথ্য শুধু অর্ডার ডেলিভারির জন্য ব্যবহার করা হবে।
          </p>
          <p className="mt-2 text-center text-xs text-muted">
            অর্ডার করার মাধ্যমে আপনি আমাদের{' '}
            <Link to="/terms-and-conditions" className="underline hover:text-gold-400">শর্তাবলী</Link> ও{' '}
            <Link to="/privacy-policy" className="underline hover:text-gold-400">প্রাইভেসি পলিসি</Link> মেনে নিচ্ছেন।
          </p>
          <Link to="/cart" className="mt-3 block text-center text-xs text-muted hover:text-gold-400">কার্টে ফিরে যান</Link>
        </aside>
      </form>
    </div>
  )
}

function Field({ label, error, className = '', children }) {
  return (
    <label className={`block ${className}`}>
      <span className="mb-1.5 block text-xs font-medium text-muted">{label}</span>
      {children}
      {error && <span className="mt-1 block text-xs text-red-500">{error}</span>}
    </label>
  )
}
