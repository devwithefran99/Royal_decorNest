import { useState } from 'react'
import { Link, useNavigate } from 'react-router'
import { Banknote, Lock } from 'lucide-react'
import PageHeader from '../components/ui/PageHeader'
import ProductArt from '../components/ui/ProductArt'
import Button from '../components/ui/Button'
import { cartSubtotal, useCart } from '../store/cartStore'
import { finalPrice } from '../api/catalog'
import { deliveryCharge, ZONES } from '../lib/delivery'
import { formatPrice, isValidBdPhone } from '../lib/format'

// [guess] A short list; the full 64-district list comes with the backend.
const DISTRICTS = ['Dhaka', 'Gazipur', 'Narayanganj', 'Chattogram', 'Sylhet', 'Rajshahi', 'Khulna', 'Barishal', 'Rangpur', 'Mymensingh', 'Cumilla', 'Other']

export default function Checkout() {
  const navigate = useNavigate()
  const { items, clear } = useCart()
  const [zone, setZone] = useState('inside')
  const [form, setForm] = useState({ name: '', phone: '', email: '', district: 'Dhaka', area: '', address: '', note: '' })
  const [errors, setErrors] = useState({})
  const [placing, setPlacing] = useState(false)

  const subtotal = cartSubtotal(items)
  const delivery = deliveryCharge(items, zone)
  const total = subtotal + delivery

  if (items.length === 0) {
    return (
      <>
        <PageHeader eyebrow="Checkout" title="Your cart is empty" />
        <div className="container-x">
          <Button to="/shop">Browse the collection</Button>
        </div>
      </>
    )
  }

  const set = (k) => (e) => setForm({ ...form, [k]: e.target.value })

  function validate() {
    const e = {}
    if (form.name.trim().length < 2) e.name = 'Please enter your full name'
    if (!isValidBdPhone(form.phone)) e.phone = 'Enter a valid mobile number, e.g. 01712345678'
    if (form.email && !/^\S+@\S+\.\S+$/.test(form.email)) e.email = 'Email looks wrong'
    if (form.area.trim().length < 2) e.area = 'Please enter your area or thana'
    if (form.address.trim().length < 6) e.address = 'Please enter house, road and landmark'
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
      navigate(`/order/${number}`, { state: { total, name: form.name, phone: form.phone } })
      clear()
    }, 900)
  }

  return (
    <>
      <PageHeader eyebrow="Checkout" title="Almost yours" subtitle="No account needed. Pay with cash when your order arrives." />
      <form onSubmit={placeOrder} noValidate className="container-x grid gap-12 lg:grid-cols-[1fr_26rem]">
        <div className="space-y-10">
          <fieldset>
            <legend className="font-display text-2xl">Contact</legend>
            <div className="mt-5 grid gap-4 sm:grid-cols-2">
              <Field label="Full name" error={errors.name}>
                <input className="input" value={form.name} onChange={set('name')} autoComplete="name" />
              </Field>
              <Field label="Mobile number" error={errors.phone}>
                <input className="input" value={form.phone} onChange={set('phone')} inputMode="tel" autoComplete="tel" placeholder="01XXXXXXXXX" />
              </Field>
              <Field label="Email (optional, for order updates)" error={errors.email} className="sm:col-span-2">
                <input className="input" type="email" value={form.email} onChange={set('email')} autoComplete="email" />
              </Field>
            </div>
          </fieldset>

          <fieldset>
            <legend className="font-display text-2xl">Delivery area</legend>
            <div className="mt-5 grid gap-3 sm:grid-cols-2">
              {ZONES.map((z) => {
                const fee = deliveryCharge(items, z.id)
                return (
                  <label
                    key={z.id}
                    className={`flex cursor-pointer items-center justify-between rounded-2xl border p-5 transition ${
                      zone === z.id ? 'border-gold-400 bg-gold-400/10' : 'border-line hover:border-gold-400/60'
                    }`}
                  >
                    <span>
                      <input type="radio" name="zone" value={z.id} checked={zone === z.id} onChange={() => setZone(z.id)} className="sr-only" />
                      <span className="block font-medium">{z.label}</span>
                      <span className="text-xs text-muted">{z.eta}</span>
                    </span>
                    <span className="font-semibold">{fee === 0 ? 'Free' : formatPrice(fee)}</span>
                  </label>
                )
              })}
            </div>
            <div className="mt-5 grid gap-4 sm:grid-cols-2">
              <Field label="District">
                <select className="input" value={form.district} onChange={set('district')}>
                  {DISTRICTS.map((d) => <option key={d}>{d}</option>)}
                </select>
              </Field>
              <Field label="Area / Thana" error={errors.area}>
                <input className="input" value={form.area} onChange={set('area')} placeholder="e.g. Mugda" />
              </Field>
              <Field label="Full address" error={errors.address} className="sm:col-span-2">
                <textarea className="input min-h-24" value={form.address} onChange={set('address')} placeholder="House, road, landmark" />
              </Field>
              <Field label="Order note (optional)" className="sm:col-span-2">
                <input className="input" value={form.note} onChange={set('note')} placeholder="Gift message, delivery time…" />
              </Field>
            </div>
          </fieldset>

          <fieldset>
            <legend className="font-display text-2xl">Payment</legend>
            <div className="mt-5 flex items-center gap-4 rounded-2xl border border-gold-400 bg-gold-400/10 p-5">
              <Banknote className="text-gold-400" />
              <div>
                <p className="font-medium">Cash on Delivery</p>
                <p className="text-xs text-muted">Pay the rider in cash when you receive your order.</p>
              </div>
            </div>
          </fieldset>
        </div>

        <aside className="h-fit rounded-3xl border border-line bg-surface p-7 lg:sticky lg:top-24">
          <h2 className="font-display text-2xl">Your order</h2>
          <ul className="mt-6 space-y-4">
            {items.map((i) => (
              <li key={i.id} className="flex items-center gap-4">
                <div className="relative h-16 w-14 shrink-0 overflow-hidden rounded-xl">
                  <ProductArt art={i.product.art} className="h-full w-full" />
                  <span className="absolute top-0.5 right-0.5 grid h-5 w-5 place-items-center rounded-full bg-gold-400 text-[10px] font-bold text-ink">{i.qty}</span>
                </div>
                <div className="flex-1 text-sm">
                  <p className="font-medium">{i.product.name}</p>
                  <p className="text-xs text-muted">{i.color} · {i.size}</p>
                </div>
                <p className="text-sm font-semibold">{formatPrice(finalPrice(i.product) * i.qty)}</p>
              </li>
            ))}
          </ul>
          <dl className="mt-6 space-y-3 border-t border-line pt-6 text-sm">
            <div className="flex justify-between"><dt className="text-muted">Subtotal</dt><dd>{formatPrice(subtotal)}</dd></div>
            <div className="flex justify-between"><dt className="text-muted">Delivery</dt><dd>{delivery === 0 ? 'Free' : formatPrice(delivery)}</dd></div>
            <div className="flex justify-between border-t border-line pt-4 text-base">
              <dt className="font-semibold">Total (pay on delivery)</dt>
              <dd className="font-display text-2xl text-gold-400">{formatPrice(total)}</dd>
            </div>
          </dl>
          <Button type="submit" disabled={placing} className="mt-6 w-full">
            {placing ? 'Placing order…' : `Place order · ${formatPrice(total)}`}
          </Button>
          <p className="mt-4 flex items-center justify-center gap-2 text-xs text-muted">
            <Lock size={12} /> Your details are only used to deliver your order.
          </p>
          <Link to="/cart" className="mt-3 block text-center text-xs text-muted hover:text-gold-400">Back to cart</Link>
        </aside>
      </form>
    </>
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
