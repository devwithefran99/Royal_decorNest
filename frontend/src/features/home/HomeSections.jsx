import { useRef, useState } from 'react'
import { Link } from 'react-router'
import { motion, useScroll, useTransform } from 'framer-motion'
import {
  LuGift as Gift,
  LuRotateCcw as RotateCcw,
  LuShieldCheck as ShieldCheck,
  LuTruck as Truck,
} from 'react-icons/lu'
import Reveal from '../../components/ui/Reveal'
import Button from '../../components/ui/Button'
import ProductArt from '../../components/ui/ProductArt'
import ProductCard from '../catalog/ProductCard'
import { getFeatured, getNewArrivals, getTestimonials } from '../../api/catalog'

export function SectionHeading({ eyebrow, title, action }) {
  return (
    <div className="mb-12 flex flex-wrap items-end justify-between gap-6">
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
    <div className="overflow-hidden border-y border-line bg-surface py-5">
      <div className="flex w-max animate-marquee gap-12 whitespace-nowrap">
        {[...row, ...row].map((t, i) => (
          <span key={i} className="flex items-center gap-12 font-display text-xl text-fg/80">
            {t} <span className="text-gold-400">✦</span>
          </span>
        ))}
      </div>
    </div>
  )
}

export function FeaturedProducts() {
  const [tab, setTab] = useState('featured')
  const list = tab === 'featured' ? getFeatured(8) : getNewArrivals(8)
  return (
    <section className="container-x py-16">
      <SectionHeading
        eyebrow="Curated for you"
        title="Best sellers & new arrivals"
        action={
          <div className="flex rounded-full border border-line p-1 text-sm">
            {[
              ['featured', 'Best sellers'],
              ['new', 'New arrivals'],
            ].map(([id, label]) => (
              <button
                key={id}
                onClick={() => setTab(id)}
                className={`relative rounded-full px-5 py-2 transition ${tab === id ? 'text-ink' : 'text-muted hover:text-fg'}`}
              >
                {tab === id && <motion.span layoutId="tab" className="absolute inset-0 rounded-full bg-gold-400" />}
                <span className="relative">{label}</span>
              </button>
            ))}
          </div>
        }
      />
      <div className="grid grid-cols-2 gap-x-5 gap-y-10 lg:grid-cols-4">
        {list.map((p, i) => (
          <ProductCard key={p.slug} product={p} />
        ))}
      </div>
      <div className="mt-14 text-center">
        <Button to="/shop" variant="outline">
          View all products
        </Button>
      </div>
    </section>
  )
}

export function StorySplit() {
  const ref = useRef(null)
  const { scrollYProgress } = useScroll({ target: ref, offset: ['start end', 'end start'] })
  const y1 = useTransform(scrollYProgress, [0, 1], [80, -80])
  const y2 = useTransform(scrollYProgress, [0, 1], [-40, 60])
  const rotate = useTransform(scrollYProgress, [0, 1], [-6, 6])

  return (
    <section ref={ref} className="container-x grid items-center gap-16 py-32 lg:grid-cols-2">
      <div className="relative h-[34rem]">
        <motion.div style={{ y: y1, rotate }} className="absolute top-0 left-0 w-[62%] overflow-hidden rounded-3xl shadow-2xl shadow-black/40">
          <ProductArt art={{ shape: 'plate', palette: 'ivory' }} className="aspect-[4/5] w-full" label="Gilded plates" />
        </motion.div>
        <motion.div style={{ y: y2 }} className="absolute right-0 bottom-0 w-[55%] overflow-hidden rounded-3xl border-4 border-bg shadow-2xl shadow-black/40">
          <ProductArt art={{ shape: 'jar', palette: 'gold' }} className="aspect-square w-full" label="Bucket jar set" />
        </motion.div>
        <div className="absolute top-1/2 left-1/2 grid h-28 w-28 -translate-x-1/2 -translate-y-1/2 place-items-center rounded-full bg-gold-400 text-center font-display text-sm leading-tight text-ink shadow-xl">
          Since
          <br />
          day one
        </div>
      </div>
      <Reveal>
        <p className="eyebrow">Kitchen delights</p>
        <h2 className="mt-4 font-display text-4xl leading-tight sm:text-5xl">
          Where everyday cooking meets <em className="text-gold-shine">quiet luxury</em>
        </h2>
        <p className="mt-6 max-w-lg leading-relaxed text-muted">
          From unique bucket-style jar sets to gold-rimmed serveware, every piece is chosen to make your kitchen feel as
          beautiful as your living room, and sturdy enough for daily use.
        </p>
        <ul className="mt-8 grid max-w-md grid-cols-2 gap-6">
          {[
            ['500+', 'Products in stock'],
            ['64', 'Districts we deliver to'],
            ['226K', 'Facebook family'],
            ['4.8★', 'Average rating'],
          ].map(([n, l]) => (
            <li key={l}>
              <p className="font-display text-3xl text-gold-400">{n}</p>
              <p className="mt-1 text-sm text-muted">{l}</p>
            </li>
          ))}
        </ul>
        <Button to="/category/kitchen" className="mt-10">
          Shop kitchen
        </Button>
      </Reveal>
    </section>
  )
}

export function Promises() {
  const items = [
    [Truck, 'Fast delivery', '৳80 inside Dhaka, ৳150 outside. Free on selected items.'],
    [ShieldCheck, 'Cash on Delivery', 'Pay when your order reaches your door.'],
    [RotateCcw, 'Easy returns', 'Damaged on arrival? Show the rider and we replace it.'],
    [Gift, 'Gift-ready', 'Elegant packaging for every occasion.'],
  ]
  return (
    <section className="container-x py-16">
      <div className="grid gap-px overflow-hidden rounded-3xl border border-line bg-line sm:grid-cols-2 lg:grid-cols-4">
        {items.map(([Icon, title, text], i) => (
          <Reveal key={title} delay={i * 0.08} className="bg-bg p-8">
            <Icon className="text-gold-400" size={28} strokeWidth={1.4} />
            <h3 className="mt-5 font-display text-xl">{title}</h3>
            <p className="mt-2 text-sm leading-relaxed text-muted">{text}</p>
          </Reveal>
        ))}
      </div>
    </section>
  )
}

export function Testimonials() {
  const list = getTestimonials()
  return (
    <section className="container-x py-28">
      <SectionHeading eyebrow="Kind words" title="Homes we’ve helped style" />
      <div className="grid gap-6 md:grid-cols-3">
        {list.map((t, i) => (
          <Reveal key={t.name} delay={i * 0.1}>
            <figure className="h-full rounded-3xl border border-line bg-surface p-8">
              <p className="font-display text-5xl leading-none text-gold-400">“</p>
              <blockquote className="mt-2 leading-relaxed text-fg/90">{t.text}</blockquote>
              <figcaption className="mt-6 text-sm">
                <span className="font-semibold">{t.name}</span>
                <span className="text-muted"> · {t.city}</span>
              </figcaption>
            </figure>
          </Reveal>
        ))}
      </div>
    </section>
  )
}

export function Newsletter() {
  const [done, setDone] = useState(false)
  return (
    <section className="container-x">
      <Reveal>
        <div className="grain relative overflow-hidden rounded-[2rem] bg-ink px-8 py-20 text-center text-[#f5efe4] sm:px-16">
          <div aria-hidden className="absolute -top-24 left-1/2 h-64 w-[40rem] -translate-x-1/2 rounded-full bg-gold-400/25 blur-3xl" />
          <p className="eyebrow relative">Join the Royal circle</p>
          <h2 className="relative mx-auto mt-4 max-w-2xl font-display text-4xl leading-tight sm:text-5xl">
            New arrivals & members-only offers, first.
          </h2>
          {done ? (
            <p className="relative mt-10 text-gold-200">Thank you! You’re on the list.</p>
          ) : (
            <form
              onSubmit={(e) => {
                e.preventDefault()
                setDone(true) // Phase 1C: POST /api/v1/newsletter
              }}
              className="relative mx-auto mt-10 flex max-w-md flex-col gap-3 sm:flex-row"
            >
              <label htmlFor="nl-email" className="sr-only">
                Email
              </label>
              <input
                id="nl-email"
                type="email"
                required
                placeholder="Your email address"
                className="flex-1 rounded-full border border-white/15 bg-white/5 px-5 py-3.5 text-sm text-white outline-none placeholder:text-white/40 focus:border-gold-400"
              />
              <Button type="submit">Subscribe</Button>
            </form>
          )}
        </div>
      </Reveal>
    </section>
  )
}
