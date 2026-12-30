import { useState } from 'react'
import { Link } from 'react-router'
import {
  LuGift as Gift,
  LuRotateCcw as RotateCcw,
  LuShieldCheck as ShieldCheck,
  LuTruck as Truck,
} from 'react-icons/lu'
import Reveal from '../../components/ui/Reveal'
import Button from '../../components/ui/Button'
import CatalogError from '../catalog/CatalogError'
import ProductCard from '../catalog/ProductCard'
import ProductSlider from '../catalog/ProductSlider'
import { getFeatured, getNewArrivals, getSectionPhotos, getShopNumbers } from '../../api/catalog'
import { api } from '../../api/client'
import { useCatalogReady } from '../../lib/shopData'

export function SectionHeading({ eyebrow, title, action }) {
  return (
    <div className="mb-8 flex flex-wrap items-end justify-between gap-6 sm:mb-12">
      <Reveal>
        <p className="eyebrow">{eyebrow}</p>
        <h2 className="mt-3 font-display text-4xl leading-tight sm:text-5xl">{title}</h2>
      </Reveal>
      {action}
    </div>
  )
}

export function Marquee() {
  const items = ['Cash on Delivery', 'Delivery all over Bangladesh', 'Premium quality', 'Gift-ready packaging', 'Easy returns']
  const row = [...items, ...items]
  return (
    <div className="border-y border-line bg-surface py-5">
      <div className="mx-auto max-w-7xl overflow-hidden sm:[mask-image:linear-gradient(to_right,transparent,black_6%,black_94%,transparent)]">
        <div className="flex w-max animate-marquee gap-12 whitespace-nowrap">
          {[...row, ...row].map((t, i) => (
            <span key={i} className="flex items-center gap-12 font-display text-xl text-fg/80">
              {t} <span className="text-gold-400">✦</span>
            </span>
          ))}
        </div>
      </div>
    </div>
  )
}

/** Hidden when it has no products. Too few to slide are shown side by side. */
function ProductRow({ eyebrow, title, products, to, reverse }) {
  if (products.length === 0) return null
  return (
    <section className="container-x py-8 sm:py-12">
      <SectionHeading
        eyebrow={eyebrow}
        title={title}
        action={
          <Link to={to} className="text-sm font-semibold text-gold-600 transition hover:text-gold-400 dark:text-gold-300">
            View all →
          </Link>
        }
      />
      {products.length > 4 ? (
        <ProductSlider products={products} label={title} reverse={reverse} />
      ) : (
        <div className="grid grid-cols-2 gap-x-3 gap-y-8 sm:gap-x-5 lg:grid-cols-4">
          {products.map((p, i) => <ProductCard key={p.slug} product={p} index={i} />)}
        </div>
      )}
    </section>
  )
}

export function BestSellers() {
  const ready = useCatalogReady()
  if (!ready) return <CatalogError />
  return <ProductRow eyebrow="Curated for you" title="Best sellers" products={getFeatured(8)} to="/shop" />
}

export function NewArrivals() {
  useCatalogReady() // shows up after a retry
  return <ProductRow eyebrow="Just in" title="New arrivals" products={getNewArrivals(8)} to="/shop?sort=newest" reverse />
}

// Stock photos (Unsplash), shown until staff upload the shop's own in the admin (Homepage & About).
const kitchenPhotos = [
  { key: 'kitchen_1', src: '/Image/kitchen/cooking-pot.webp', alt: 'Orange cooking pot on a white kitchen counter' },
  { key: 'kitchen_2', src: '/Image/kitchen/ceramic-cups.webp', alt: 'Cream ceramic cups and a jar on a shelf' },
]

export function StorySplit() {
  useCatalogReady() // the numbers and photos appear after a retry
  const numbers = getShopNumbers()
  const uploaded = getSectionPhotos()
  return (
    <section className="container-x grid items-center gap-8 py-12 sm:gap-10 sm:py-16 lg:grid-cols-2 lg:gap-16 lg:py-20">
      {/* The second photo sits a little lower than the first */}
      <div className="grid grid-cols-2 gap-3 sm:gap-5">
        {kitchenPhotos.map((photo, i) => (
          <Reveal key={photo.key} delay={i * 0.1} className={i === 0 ? 'pb-8 sm:pb-12' : 'pt-8 sm:pt-12'}>
            <div className="group overflow-hidden rounded-2xl bg-surface-2 sm:rounded-3xl">
              <img
                src={uploaded[photo.key] ?? photo.src}
                alt={uploaded[photo.key] ? 'Kitchen products from Royal DecorNest' : photo.alt}
                width="900"
                height="1125"
                loading="lazy"
                decoding="async"
                className="aspect-[4/5] w-full object-cover transition duration-700 group-hover:scale-105"
              />
            </div>
          </Reveal>
        ))}
      </div>
      <Reveal>
        <p className="eyebrow">Kitchen delights</p>
        <h2 className="mt-3 font-display text-3xl leading-tight text-balance sm:mt-4 sm:text-5xl">
          Where everyday cooking meets <em className="text-gold-shine">quiet luxury</em>
        </h2>
        <p className="mt-4 max-w-lg leading-relaxed text-muted sm:mt-6">
          From unique bucket-style jar sets to gold-rimmed serveware, every piece is chosen to make your kitchen feel as
          beautiful as your living room, and sturdy enough for daily use.
        </p>
        <ul className="mt-6 grid max-w-lg auto-cols-fr grid-flow-col gap-3 border-y border-line py-5 sm:mt-8 sm:gap-6">
          {[
            [numbers.products, 'Products'],
            ['64', 'Districts'],
            [numbers.followers, 'Followers'],
            [numbers.rating, 'Rating'],
          ].filter(([n]) => n).map(([n, l]) => (
            <li key={l}>
              <p className="font-display text-xl text-gold-500 sm:text-2xl dark:text-gold-400">{n}</p>
              <p className="mt-1 text-xs text-muted sm:text-sm">{l}</p>
            </li>
          ))}
        </ul>
        <Button to="/category/kitchen" className="mt-7 sm:mt-8">
          Shop kitchen
        </Button>
      </Reveal>
    </section>
  )
}

export function Promises() {
  const items = [
    [Truck, 'Fast delivery', '৳80 Dhaka city, ৳100 Dhaka suburbs, ৳150 other districts.'],
    [ShieldCheck, 'Cash on Delivery', 'Pay when your order reaches your door.'],
    [RotateCcw, 'Easy returns', 'Damaged on arrival? Show the rider and we replace it.'],
    [Gift, 'Gift-ready', 'Elegant packaging for every occasion.'],
  ]
  return (
    <section className="container-x py-8 sm:py-16">
      {/* Phones: one simple row of icon + title. From sm up: bordered cards with the details. */}
      <div className="grid grid-cols-4 gap-2 sm:gap-px sm:grid-cols-2 sm:overflow-hidden sm:rounded-3xl sm:border sm:border-line sm:bg-line lg:grid-cols-4">
        {items.map(([Icon, title, text], i) => (
          <Reveal key={title} delay={i * 0.08} className="flex flex-col items-center text-center sm:block sm:bg-bg sm:p-8 sm:text-left">
            <Icon className="h-6 w-6 text-gold-400 sm:h-7 sm:w-7" strokeWidth={1.4} />
            <h3 className="mt-2 text-xs leading-tight text-balance sm:mt-5 sm:font-display sm:text-xl">{title}</h3>
            <p className="mt-2 hidden text-sm leading-relaxed text-muted sm:block">{text}</p>
          </Reveal>
        ))}
      </div>
    </section>
  )
}

export function Newsletter() {
  const [done, setDone] = useState(false)
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')

  async function subscribe(e) {
    e.preventDefault()
    if (busy) return
    const { email, website } = Object.fromEntries(new FormData(e.currentTarget))
    setBusy(true)
    setError('')
    try {
      await api('/newsletter', { method: 'POST', body: { email, website }, timeout: 15000 })
      setDone(true)
    } catch (err) {
      setError(err.field('email') || err.message)
    } finally {
      setBusy(false)
    }
  }

  return (
    <section className="container-x">
      <Reveal>
        <div className="grain relative overflow-hidden rounded-[2rem] bg-ink px-5 py-12 text-center text-[#f5efe4] sm:px-16 sm:py-20">
          <div aria-hidden className="absolute -top-24 left-1/2 h-64 w-[40rem] -translate-x-1/2 rounded-full bg-gold-400/25 blur-3xl" />
          <p className="eyebrow relative">Join the Royal circle</p>
          <h2 className="relative mx-auto mt-4 max-w-2xl font-display text-4xl leading-tight sm:text-5xl">
            New arrivals & offers, first.
          </h2>
          {done ? (
            <p role="status" className="relative mt-10 text-gold-200">Thank you! You’re on the list.</p>
          ) : (
            <form
              onSubmit={subscribe}
              className="relative mx-auto mt-10 flex max-w-md flex-col gap-3 sm:flex-row"
            >
              <label htmlFor="nl-email" className="sr-only">
                Email
              </label>
              <input
                id="nl-email"
                name="email"
                maxLength={255}
                autoComplete="email"
                type="email"
                required
                placeholder="Your email address"
                className="flex-1 rounded-full border border-white/15 bg-white/5 px-5 py-3.5 text-sm text-white outline-none placeholder:text-white/40 focus:border-gold-400"
              />
              {/* Hidden from people; bots fill it in */}
              <input name="website" tabIndex={-1} autoComplete="off" aria-hidden className="hidden" />
              <Button type="submit" disabled={busy}>{busy ? 'Saving…' : 'Subscribe'}</Button>
            </form>
          )}
          {error && !done && <p role="alert" className="relative mt-4 text-sm text-red-300">{error}</p>}
        </div>
      </Reveal>
    </section>
  )
}
