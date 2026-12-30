import { motion, useReducedMotion } from 'framer-motion'
import {
  LuArrowRight as ArrowRight,
  LuBanknote as Banknote,
  LuGem as Gem,
  LuMapPin as MapPin,
  LuPackageCheck as PackageCheck,
  LuPhone as Phone,
  LuPhoneCall as PhoneCall,
  LuShoppingBag as ShoppingBag,
  LuTag as Tag,
  LuTruck as Truck,
} from 'react-icons/lu'
import Reveal from '../components/ui/Reveal'
import Button from '../components/ui/Button'
import { builtInSlides } from '../features/home/HeroSlider'
import { getSectionPhotos, getShopNumbers } from '../api/catalog'
import { SHOP } from '../lib/format'
import { useCatalogReady } from '../lib/shopData'

const ease = [0.22, 1, 0.36, 1]
const [trio, crystalSet, lanterns] = builtInSlides

const VALUES = [
  [Gem, 'Hand-picked', 'Every piece is chosen by our team for quality, finish and how it feels in a real home.'],
  [Tag, 'Fair prices', 'Premium style should not need a premium budget. We keep margins honest.'],
  [PackageCheck, 'Careful delivery', 'Fragile items are packed layer by layer and checked before they leave Mugda.'],
]

const STEPS = [
  [ShoppingBag, 'You choose', 'Pick what you love and order. No account needed.'],
  [PhoneCall, 'We call you', 'We confirm your order and address by phone.'],
  [Truck, 'We pack and send', '1–2 days inside Dhaka city, 2–4 days outside.'],
  [Banknote, 'You check, then pay', 'Open the parcel in front of the rider, then pay cash.'],
]

export default function About() {
  useCatalogReady() // the shop's numbers and photos appear after a retry
  return (
    <>
      <Intro />
      <Stats />
      <Story />
      <Values />
      <Steps />
      <Visit />
    </>
  )
}

function Intro() {
  const reduce = useReducedMotion()
  const { about_hero: uploaded } = getSectionPhotos()
  return (
    <section className="grain relative overflow-hidden pt-24 pb-10 sm:pt-32 sm:pb-16">
      <div aria-hidden className="absolute -top-20 right-[max(-10%,calc(50%-60rem))] h-[34rem] w-[34rem] rounded-full bg-gold-400/15 blur-[120px]" />
      <div className="container-x relative z-10 grid items-center gap-8 lg:grid-cols-[1.1fr_1fr] lg:gap-16">
        <motion.div initial={reduce ? false : { opacity: 0, y: 24 }} animate={{ opacity: 1, y: 0 }} transition={{ duration: 0.8, ease }}>
          <p className="eyebrow">Our story</p>
          <h1 className="mt-3 font-display text-4xl leading-[1.08] text-balance sm:mt-5 sm:text-6xl lg:text-7xl">
            Bringing <span className="text-gold-shine">elegance</span> to every corner
          </h1>
          <p className="mt-4 max-w-lg leading-relaxed text-muted sm:mt-6 sm:text-lg">
            Decor, gifts and kitchen delights under one roof, from Dhaka to all of Bangladesh.
          </p>
          <div className="mt-6 flex flex-wrap gap-3 sm:mt-8">
            <Button to="/shop" className="max-sm:px-5 max-sm:py-3">Explore the collection <ArrowRight size={16} /></Button>
            <Button to="/contact" variant="outline" className="max-sm:px-5 max-sm:py-3">Contact us</Button>
          </div>
        </motion.div>

        <motion.div
          className="relative mx-auto aspect-square w-full max-w-[19rem] sm:max-w-md"
          initial={reduce ? false : { opacity: 0, scale: 0.92 }}
          animate={{ opacity: 1, scale: 1 }}
          transition={{ duration: 0.9, ease }}
        >
          <div aria-hidden className="absolute inset-0 rounded-full border border-gold-400/30" />
          <div aria-hidden className="absolute inset-[9%] rounded-full bg-[radial-gradient(circle_at_35%_30%,#f3dc9b,#c09640_45%,#5c4418_85%)] shadow-[0_40px_120px_-20px_rgb(229_181_46/0.5)]" />
          <img src={uploaded ?? lanterns.src} alt={uploaded ? 'Home decor from Royal DecorNest' : lanterns.name} className="absolute inset-[4%] h-[92%] w-[92%] object-contain drop-shadow-[0_30px_40px_rgb(0_0_0/0.45)]" />
        </motion.div>
      </div>
    </section>
  )
}

function Stats() {
  const { followers, products } = getShopNumbers()
  const stats = [
    [followers, 'Facebook family'],
    [products, 'Products'],
    ['64', 'Districts we deliver to'],
    ['COD', 'Pay at your door'],
  ].filter(([value]) => value)

  return (
    <section className="container-x">
      <Reveal>
        <dl className="grid grid-cols-2 gap-px overflow-hidden rounded-3xl border border-line bg-line lg:auto-cols-fr lg:grid-flow-col lg:grid-cols-none">
          {stats.map(([value, label]) => (
            <div key={label} className="flex flex-col-reverse bg-surface max-lg:last:odd:col-span-2 px-4 py-6 text-center sm:py-9">
              <dt className="mt-1 text-xs text-muted sm:text-sm">{label}</dt>
              <dd className="font-display text-3xl text-gold-600 sm:text-5xl dark:text-gold-400">{value}</dd>
            </div>
          ))}
        </dl>
      </Reveal>
    </section>
  )
}

function Story() {
  const { followers, products } = getShopNumbers()
  const photos = getSectionPhotos()
  return (
    <section className="container-x grid items-center gap-10 py-16 sm:py-24 lg:grid-cols-2 lg:gap-16">
      <Reveal className="grid grid-cols-5 gap-3 sm:gap-4">
        <Photo uploaded={photos.about_story_1} slide={trio} className="col-span-3 aspect-[3/4]" />
        <div className="col-span-2 flex flex-col gap-3 sm:gap-4">
          <Photo uploaded={photos.about_story_2} slide={crystalSet} className="flex-1" />
          <div className="rounded-3xl bg-gold-400 p-4 text-ink sm:p-6">
            <MapPin size={22} />
            <p className="mt-3 font-display text-lg leading-tight sm:text-2xl">Based in Mugda, Dhaka</p>
          </div>
        </div>
      </Reveal>
      <Reveal delay={0.1}>
        <p className="eyebrow">Who we are</p>
        <h2 className="mt-3 font-display text-3xl leading-tight text-balance sm:text-5xl">A small Dhaka shop with a big family</h2>
        <p className="mt-5 leading-relaxed text-muted sm:mt-6">
          Royal DecorNest started with a simple idea: beautiful homes should not be hard to build. What began as a
          Facebook page grew into a community of {followers} people who share our love for warm, elegant spaces.
        </p>
        <p className="mt-4 leading-relaxed text-muted">
          Today we offer {products} products across home decor, kitchen and gifts, delivered with Cash on Delivery to every
          district in Bangladesh.
        </p>
      </Reveal>
    </section>
  )
}

/** An uploaded photo fills the box; the built-in ones have no background and keep space around them. */
function Photo({ uploaded, slide, className }) {
  return (
    <div className={`group relative min-h-0 overflow-hidden rounded-3xl border border-line bg-[radial-gradient(circle_at_50%_40%,rgb(229_181_46/0.35),transparent_70%)] bg-surface ${className}`}>
      <img
        src={uploaded ?? slide.src}
        alt={uploaded ? 'Royal DecorNest home decor' : slide.name}
        loading="lazy"
        className={`absolute inset-0 h-full w-full transition-transform duration-700 group-hover:scale-105 ${uploaded ? 'object-cover' : 'object-contain p-3 sm:p-5'}`}
      />
    </div>
  )
}

function Values() {
  return (
    <section className="container-x">
      <Heading eyebrow="What we care about" title="Three promises behind every piece" />
      <div className="grid gap-3 sm:gap-5 md:grid-cols-3">
        {VALUES.map(([Icon, title, text], i) => (
          <Reveal key={title} delay={i * 0.1} className="flex">
            <div className="group flex w-full gap-4 rounded-3xl border border-line bg-surface p-5 transition-all duration-500 hover:-translate-y-1 hover:border-gold-400/60 sm:p-8 md:flex-col md:gap-0">
              <span className="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-gold-400/15 text-gold-600 transition-colors duration-500 group-hover:bg-gold-400 group-hover:text-ink sm:h-14 sm:w-14 dark:text-gold-400 dark:group-hover:text-ink">
                <Icon size={24} />
              </span>
              <div>
                <h3 className="font-display text-xl md:mt-6 md:text-2xl">{title}</h3>
                <p className="mt-1.5 text-sm leading-relaxed text-muted md:mt-3">{text}</p>
              </div>
            </div>
          </Reveal>
        ))}
      </div>
    </section>
  )
}

function Steps() {
  return (
    <section className="container-x py-16 sm:py-24">
      <Heading eyebrow="How it works" title="From our shop to your door" />
      <ol className="grid lg:grid-cols-4 lg:gap-6">
        {STEPS.map(([Icon, title, text], i) => (
          <Reveal key={title} as="li" delay={i * 0.08} className="relative flex gap-5 pb-8 last:pb-0 lg:block lg:pb-0">
            {/* Line to the next step: down on phones, across on desktop */}
            {i < STEPS.length - 1 && (
              <span aria-hidden className="absolute top-14 bottom-0 left-7 w-px bg-gold-400/40 lg:top-7 lg:right-[-1.5rem] lg:bottom-auto lg:left-14 lg:h-px lg:w-auto" />
            )}
            <span className="relative grid h-14 w-14 shrink-0 place-items-center rounded-full bg-gold-400 text-ink">
              <Icon size={22} />
            </span>
            <div className="lg:mt-5 lg:pr-4">
              <h3 className="font-display text-lg sm:text-xl">{title}</h3>
              <p className="mt-1 text-sm leading-relaxed text-muted">{text}</p>
            </div>
          </Reveal>
        ))}
      </ol>
    </section>
  )
}

function Visit() {
  return (
    <section className="container-x">
      <Reveal>
        <div className="grain relative overflow-hidden rounded-[2rem] bg-ink px-6 py-10 text-[#f5efe4] ring-1 ring-gold-400/25 sm:px-14 sm:py-16">
          <div aria-hidden className="absolute -right-20 -bottom-32 h-80 w-80 rounded-full bg-gold-400/30 blur-[90px]" />
          <div className="relative z-10 grid gap-8 lg:grid-cols-[1.3fr_1fr] lg:items-end">
            <div>
              <h2 className="max-w-xl font-display text-3xl leading-tight text-balance sm:text-5xl">Let’s make your home feel royal</h2>
              <Button to="/shop" className="mt-6 sm:mt-8">Start shopping <ArrowRight size={16} /></Button>
            </div>
            <address className="grid gap-4 text-sm not-italic">
              <p className="flex items-start gap-3"><MapPin size={18} className="mt-0.5 shrink-0 text-gold-400" /> {SHOP.address}</p>
              <a href={`tel:+${SHOP.phoneIntl}`} className="flex items-center gap-3 hover:text-gold-300">
                <Phone size={18} className="shrink-0 text-gold-400" /> {SHOP.phone}
              </a>
            </address>
          </div>
        </div>
      </Reveal>
    </section>
  )
}

function Heading({ eyebrow, title }) {
  return (
    <Reveal className="mb-8 sm:mb-12">
      <p className="eyebrow">{eyebrow}</p>
      <h2 className="mt-3 max-w-2xl font-display text-3xl leading-tight text-balance sm:text-5xl">{title}</h2>
    </Reveal>
  )
}
