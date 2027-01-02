import { useCallback, useState } from 'react'
import { Link, useNavigate } from 'react-router'
import { AnimatePresence } from 'framer-motion'
import { LuBanknote as Banknote, LuLock as Lock } from 'react-icons/lu'
import PageHeader from '../components/ui/PageHeader'
import ProductArt from '../components/ui/ProductArt'
import ThanaSelect from '../components/ui/ThanaSelect'
import Button from '../components/ui/Button'
import CouponBox from '../features/cart/CouponBox'
import QtyStepper from '../features/cart/QtyStepper'
import OrderPreview from '../features/checkout/OrderPreview'
import { useAuth } from '../store/authStore'
import { cartSubtotal, isShort, lineImage, linePrice, useCart } from '../store/cartStore'
import { optionText } from '../api/catalog'
import { api } from '../api/client'
import { couponDiscount, couponRefusal } from '../lib/coupon'
import { DEFAULT_FEES, ZONES } from '../lib/delivery'
import { newKey } from '../lib/newKey'
import { refreshShop } from '../lib/shopData'
import { DISTRICTS, startDistrict } from '../lib/districts'
import { findThana, SUBURBS } from '../lib/thanas'
import { formatPriceBn, isValidBdPhone, SHOP, toBnDigits, toEnDigits } from '../lib/format'

// Bangla text for the delivery zones in src/lib/delivery.js
const ZONE_BN = {
  inside: { name: 'ঢাকা সিটির ভেতরে' },
  suburb: { name: 'ঢাকার উপশহর', places: 'সাভার, কেরানীগঞ্জ, ধামরাই, দোহার, নবাবগঞ্জ' },
  outside: { name: 'ঢাকা জেলার বাইরে', places: 'গাজীপুর, নারায়ণগঞ্জসহ সারা দেশ' },
}

export default function Checkout() {
  const navigate = useNavigate()
  const { items, setQty, clear } = useCart()
  // Signed-in customers start with their saved details; they can still change them for this order.
  const customer = useAuth((s) => s.customer)
  const [form, setForm] = useState({
    name: customer?.name ?? '',
    phone: customer?.phone ?? '',
    district: startDistrict(customer?.district),
    area: findThana(customer?.district, customer?.area),
    address: customer?.address ?? '',
    note: '',
  })
  // The district and thana decide the delivery charge; there is nothing to choose
  const dhakaZone = SUBURBS.includes(form.area) ? 'suburb' : 'inside'
  const zone = form.district === 'Dhaka' ? dhakaZone : 'outside'
  const [errors, setErrors] = useState({})
  const [placing, setPlacing] = useState(false)
  const [problem, setProblem] = useState('') // why the order was not placed
  const [coupon, setCoupon] = useState(null)
  const [previewing, setPreviewing] = useState(false)
  const closePreview = useCallback(() => setPreviewing(false), [])
  // Same key for every try from this page, so a double tap or a lost reply never makes two orders
  const [checkoutKey] = useState(newKey)

  const subtotal = cartSubtotal(items)
  const delivery = DEFAULT_FEES[zone]
  const discount = couponDiscount(coupon, subtotal)
  const total = subtotal + delivery - discount
  const hasShort = items.some(isShort)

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

  /** Changes some fields and takes away their error messages. */
  function change(changes) {
    setForm({ ...form, ...changes })
    setErrors((old) => Object.fromEntries(Object.entries(old).filter(([k]) => !(k in changes))))
  }

  const set = (k) => (e) => change({ [k]: e.target.value })

  // The courier takes 250 letters for the whole address (OrderService::ADDRESS_MAX): "address, area, district"
  const addressMax = 250 - form.area.trim().length - form.district.length - 4

  function validate() {
    const e = {}
    if (form.name.trim().length < 2) e.name = 'আপনার সম্পূর্ণ নাম লিখুন'
    if (!isValidBdPhone(form.phone)) e.phone = 'সঠিক মোবাইল নম্বর দিন, যেমন ০১৭১২৩৪৫৬৭৮'
    if (!form.district) e.district = 'আপনার জেলা বেছে নিন'
    if (form.area.trim().length < 2) e.area = 'আপনার থানা বেছে নিন'
    if (form.address.trim().length < 6) e.address = 'বাসা, রোড ও কাছের কোনো চিহ্ন লিখুন'
    else if (form.address.trim().length > addressMax) e.address = `ঠিকানাটি একটু ছোট করে লিখুন, সর্বোচ্চ ${toBnDigits(addressMax)} অক্ষর`
    setErrors(e)
    return Object.keys(e).length === 0
  }

  /** The order is only sent after the customer has seen all of it once more. */
  function showPreview(e) {
    e.preventDefault()
    if (!validate() || placing) return
    setProblem('')
    setPreviewing(true)
  }

  async function placeOrder() {
    if (placing) return
    setPlacing(true)
    setProblem('')
    // Phone is sent with English digits, even if typed with a Bangla keyboard.
    const phone = toEnDigits(form.phone).replace(/[\s-]/g, '')
    try {
      const { order } = await api('/orders', {
        method: 'POST',
        body: {
          ...form,
          name: form.name.trim(),
          phone,
          zone,
          checkout_key: checkoutKey,
          expected_total: total,
          coupon_code: discount > 0 ? coupon.code : null,
          items: items.map((i) => ({ variant_id: i.id, quantity: i.qty })),
        },
      })
      navigate(`/order/${order.number}`, { state: { total: order.total, name: form.name, phone } })
      clear()
    } catch (err) {
      setProblem(await explain(err))
      setPlacing(false)
      setPreviewing(false)
    }
  }

  /** Bangla text for a failed order. When the shop changed, the cart is brought up to date first. */
  async function explain(err) {
    if (err.data?.code === 'coupon') {
      setCoupon(null)
      return `${couponRefusal(err.data.why)} কুপন ছাড়া মোট ${formatPriceBn(subtotal + delivery)}। ঠিক থাকলে আবার অর্ডার করুন।`
    }
    if (err.data?.code) {
      try {
        await refreshShop()
        // The coupon may be what changed
        if (coupon) setCoupon((await api('/coupons/check', { method: 'POST', body: { code: coupon.code } })).coupon)
      } catch {
        return 'দাম বা স্টক বদলেছে। পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।'
      }
      return err.data.code === 'total'
        ? `দাম বদলেছে। এখন মোট ${formatPriceBn(err.data.total)}। ঠিক থাকলে আবার অর্ডার করুন।`
        : 'কিছু পণ্যের স্টক বদলেছে। অর্ডারটি দেখে আবার চেষ্টা করুন।'
    }
    if (err.status === 422) {
      if (err.field('phone')) setErrors({ phone: 'সঠিক মোবাইল নম্বর দিন, যেমন ০১৭১২৩৪৫৬৭৮' })
      return 'কিছু তথ্য ঠিক নেই। উপরের ঘরগুলো দেখে আবার চেষ্টা করুন।'
    }
    if (err.status === 429) return 'অনেকবার চেষ্টা হয়েছে। এক মিনিট পর আবার চেষ্টা করুন।'
    if (err.status === 0) return 'সার্ভারে সংযোগ হয়নি। ইন্টারনেট দেখে আবার চেষ্টা করুন।'
    return `অর্ডারটি নেওয়া যায়নি। আবার চেষ্টা করুন অথবা কল করুন: ${toBnDigits(SHOP.phone)}`
  }

  return (
    <div lang="bn">
      <PageHeader eyebrow="চেকআউট" title="আপনার অর্ডার সম্পন্ন করুন" subtitle=" পণ্য হাতে পেয়ে নগদ টাকা দিন।" />
      <form onSubmit={showPreview} noValidate className="container-x grid gap-12 lg:grid-cols-[1fr_26rem]">
        <div className="space-y-10">
          <fieldset>
            <legend className="font-display text-2xl">যোগাযোগ</legend>
            <div className="mt-5 grid gap-4 sm:grid-cols-2">
              <Field label="সম্পূর্ণ নাম" error={errors.name}>
                <input className="input" value={form.name} onChange={set('name')} autoComplete="name" maxLength={100} placeholder="যেমন: রহিম আহমেদ" />
              </Field>
              <Field label="মোবাইল নম্বর" error={errors.phone}>
                <input className="input" value={form.phone} onChange={set('phone')} inputMode="tel" autoComplete="tel" placeholder="০১XXXXXXXXX" />
              </Field>
            </div>
          </fieldset>

          <fieldset>
            <legend className="font-display text-2xl">ডেলিভারি ঠিকানা</legend>
            <div className="mt-5 grid gap-4 sm:grid-cols-2">
              <Field label="জেলা" error={errors.district}>
                <select className="input" value={form.district} onChange={(e) => change({ district: e.target.value, area: '' })}>
                  {!form.district && <option value="">জেলা বেছে নিন</option>}
                  {DISTRICTS.map(([value, bn]) => <option key={value} value={value}>{bn}</option>)}
                </select>
              </Field>
              <Field label="থানা / উপজেলা" error={errors.area}>
                <ThanaSelect lang="bn" district={form.district} value={form.area} onChange={(area) => change({ area })} invalid={!!errors.area} />
              </Field>
              <Field label="সম্পূর্ণ ঠিকানা" error={errors.address} className="sm:col-span-2">
                <textarea className="input min-h-24" value={form.address} onChange={set('address')} maxLength={500} placeholder="বাসা নং, রোড, কাছের পরিচিত জায়গা" />
              </Field>
              <Field label="অর্ডার নোট (ঐচ্ছিক)" className="sm:col-span-2">
                <input className="input" value={form.note} onChange={set('note')} maxLength={500} placeholder="গিফট মেসেজ, ডেলিভারির সুবিধাজনক সময়…" />
              </Field>
            </div>
          </fieldset>

          <fieldset>
            <legend className="font-display text-2xl">ডেলিভারি এলাকা</legend>
            <div className="mt-5 grid gap-3">
              {ZONES.map((z) => {
                const fee = DEFAULT_FEES[z.id]
                return (
                  <div
                    key={z.id}
                    aria-current={zone === z.id || undefined}
                    className={`flex items-center justify-between gap-4 rounded-2xl border p-5 transition ${
                      zone === z.id ? 'border-gold-400 bg-gold-400/10' : 'border-line opacity-40'
                    }`}
                  >
                    <span>
                      <span className="block font-medium">{ZONE_BN[z.id].name}</span>
                      {ZONE_BN[z.id].places && <span className="block text-sm text-muted">{ZONE_BN[z.id].places}</span>}
                      <span className="text-xs text-muted">{toBnDigits(z.eta.replace('days', 'দিন'))}</span>
                    </span>
                    <span className="font-semibold">{formatPriceBn(fee)}</span>
                  </div>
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
                <div className="h-16 w-14 shrink-0 overflow-hidden rounded-xl">
                  <ProductArt image={lineImage(i)} art={i.product.art} className="h-full w-full" />
                </div>
                <div className="flex-1 text-sm">
                  <p className="font-medium">{i.product.name}</p>
                  <p className="text-xs text-muted">{optionText(i)}</p>
                  {isShort(i) && (
                    <p className="text-xs font-medium text-red-500">{i.available === 0 ? 'স্টক শেষ' : `আর মাত্র ${toBnDigits(i.available)}টি আছে`}</p>
                  )}
                  {i.available > 0 && (
                    <div className="mt-2">
                      <QtyStepper
                        small
                        bn
                        value={i.qty}
                        max={i.available}
                        disabled={placing}
                        onChange={(q) => {
                          setQty(i.id, q)
                          setProblem('')
                        }}
                      />
                    </div>
                  )}
                </div>
                <p className="text-sm font-semibold">{formatPriceBn(linePrice(i) * i.qty)}</p>
              </li>
            ))}
          </ul>
          <CouponBox
            coupon={coupon}
            onChange={(c) => {
              setCoupon(c)
              setProblem('')
            }}
            subtotal={subtotal}
            disabled={placing}
          />
          <dl className="mt-6 space-y-3 border-t border-line pt-6 text-sm">
            <div className="flex justify-between"><dt className="text-muted">সাবটোটাল</dt><dd>{formatPriceBn(subtotal)}</dd></div>
            <div className="flex justify-between"><dt className="text-muted">ডেলিভারি চার্জ</dt><dd>{formatPriceBn(delivery)}</dd></div>
            {discount > 0 && <div className="flex justify-between"><dt className="text-muted">কুপন ছাড়</dt><dd>−{formatPriceBn(discount)}</dd></div>}
            <div className="flex justify-between border-t border-line pt-4 text-base">
              <dt className="font-semibold">মোট (ডেলিভারির সময় পরিশোধ)</dt>
              <dd className="font-display text-2xl text-gold-400">{formatPriceBn(total)}</dd>
            </div>
          </dl>
          {(problem || hasShort) && (
            <div role="alert" className="mt-6 rounded-2xl border border-red-500/40 bg-red-500/10 p-4 text-sm">
              {hasShort ? 'কিছু পণ্য যথেষ্ট স্টকে নেই। সংখ্যা কমান, অথবা কার্টে গিয়ে পণ্যটি বাদ দিন।' : problem}
              {hasShort && <Link to="/cart" className="mt-2 block font-semibold underline">কার্ট ঠিক করুন</Link>}
            </div>
          )}
          <Button type="submit" disabled={placing || hasShort} className="mt-6 w-full">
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

      <AnimatePresence>
        {previewing && (
          <OrderPreview
            items={items}
            form={form}
            district={DISTRICTS.find(([value]) => value === form.district)?.[1] ?? form.district}
            amounts={{ subtotal, delivery, discount, total }}
            placing={placing}
            onConfirm={placeOrder}
            onClose={closePreview}
          />
        )}
      </AnimatePresence>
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
