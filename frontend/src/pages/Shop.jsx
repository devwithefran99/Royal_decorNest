import { useMemo } from 'react'
import { Link, Navigate, useParams, useSearchParams } from 'react-router'
import { motion } from 'framer-motion'
import {
  LuBadgePercent as BadgePercent,
  LuGem as Gem,
  LuMessageCircle as MessageCircle,
  LuPhone as Phone,
  LuShieldCheck as ShieldCheck,
  LuSlidersHorizontal as SlidersHorizontal,
  LuTruck as Truck,
  LuX as X,
} from 'react-icons/lu'
import CatalogError from '../features/catalog/CatalogError'
import ProductCard from '../features/catalog/ProductCard'
import PageHeader from '../components/ui/PageHeader'
import Reveal from '../components/ui/Reveal'
import { countProducts, finalPrice, getCategories, getCategory, listProducts } from '../api/catalog'
import { DEFAULT_FEES, ZONES } from '../lib/delivery'
import { formatPrice, SHOP } from '../lib/format'
import { useCatalogReady } from '../lib/shopData'

const SORTS = [
  ['featured', 'Featured'],
  ['newest', 'Newest'],
  ['price-asc', 'Price: low to high'],
  ['price-desc', 'Price: high to low'],
]
const PRICE_CAPS = [1000, 2000, 5000]

const PERKS = [
  { icon: ShieldCheck, title: 'Cash on Delivery', text: 'Pay when your order arrives' },
  { icon: Truck, title: `${ZONES[0].label} · ${ZONES[0].eta}`, text: `Delivery ${formatPrice(DEFAULT_FEES.inside)}` },
  { icon: Truck, title: `Outside the city · ${ZONES[2].eta}`, text: `Dhaka suburbs ${formatPrice(DEFAULT_FEES.suburb)}, other districts ${formatPrice(DEFAULT_FEES.outside)}` },
  { icon: Gem, title: 'Hand-picked pieces', text: 'Chosen for Bangladeshi homes' },
]

// Used for /shop, /shop?q=... and /category/:slug
export default function Shop() {
  const { slug } = useParams()
  const ready = useCatalogReady()
  const [params, setParams] = useSearchParams()
  const q = params.get('q') ?? ''
  const sort = params.get('sort') ?? 'featured'
  const maxPrice = Number(params.get('max')) || undefined
  const onSale = params.get('sale') === '1'
  const category = slug ? getCategory(slug) : null
  const sub = category?.subcategories?.find((s) => s.slug === params.get('sub')) ?? null

  const products = useMemo(
    () => listProducts({ category: slug, sub: sub?.slug, q, sort, maxPrice, onSale }),
    // eslint-disable-next-line react-hooks/exhaustive-deps -- `ready`: the products arrived after a retry
    [slug, sub, q, sort, maxPrice, onSale, ready],
  )
  // Everything in the current category/search, before the price and offer filters.
  const scope = useMemo(() => listProducts({ category: slug, sub: sub?.slug, q }), [slug, sub, q, ready]) // eslint-disable-line react-hooks/exhaustive-deps
  const lowest = scope.length ? Math.min(...scope.map(finalPrice)) : 0
  const saleCount = scope.filter((p) => p.salePrice && p.salePrice < p.price).length

  function withParam(key, value) {
    const next = new URLSearchParams(params)
    if (value) next.set(key, value)
    else next.delete(key)
    return next
  }
  const setParam = (key, value) => setParams(withParam(key, value), { replace: true })
  // Types are real links, so Google finds their pages
  const typeLink = (sub) => ({ search: withParam('sub', sub).toString() })
  function clearFilters() {
    const next = new URLSearchParams()
    if (q) next.set('q', q)
    if (sub) next.set('sub', sub.slug)
    setParams(next, { replace: true })
  }

  // Hidden or deleted in the admin, but still in someone's link
  if (slug && ready && !category) return <Navigate to="/shop" replace />

  const active = [
    maxPrice && { key: 'max', label: `Under ${formatPrice(maxPrice)}` },
    onSale && { key: 'sale', label: 'On sale' },
  ].filter(Boolean)

  const title = q ? `Results for “${q}”` : (sub?.name ?? category?.name ?? 'The Collection')
  const pill = (on) =>
    `inline-flex shrink-0 items-center gap-2 whitespace-nowrap rounded-full border px-4 py-2 text-sm transition ${
      on ? 'border-gold-400 bg-gold-400 text-ink' : 'border-line text-fg/80 hover:border-gold-400'
    }`
  const count = (on, n) => <span className={`text-[11px] tabular-nums ${on ? 'text-ink/60' : 'text-muted'}`}>{n}</span>

  return (
    <>
      <PageHeader
        eyebrow={category ? 'Category' : 'Shop'}
        title={title}
        subtitle={category?.tagline ?? 'Decor, kitchen and gifts, hand-picked for Bangladeshi homes.'}
      />

      <div className="container-x">
        {/* At-a-glance numbers */}
        <Reveal className="-mt-6 mb-8 flex flex-wrap gap-x-8 gap-y-3 border-y border-line py-4 sm:mb-10 sm:gap-x-10 sm:py-5">
          <Stat value={scope.length} label={scope.length === 1 ? 'piece' : 'pieces'} />
          {!slug && !q && <Stat value={getCategories().length} label="collections" />}
          {category?.subcategories.length > 0 && <Stat value={category.subcategories.length} label="styles" />}
          {scope.length > 0 && <Stat value={formatPrice(lowest)} label="starting price" />}
          {saleCount > 0 && <Stat value={saleCount} label={saleCount === 1 ? 'on sale' : 'on sale now'} accent />}
        </Reveal>

        {/* Category + filters bar */}
        <div className="sticky top-16 z-20 -mx-5 mb-6 border-b border-line bg-bg/80 py-3 backdrop-blur-xl sm:-mx-8 lg:px-8 lg:py-4">
          <div className="flex flex-col gap-3 lg:flex-row lg:flex-wrap lg:items-center">
            <div className="no-scrollbar flex gap-2 overflow-x-auto px-5 sm:px-8 lg:flex-wrap lg:gap-3 lg:overflow-visible lg:px-0">
            <Link to="/shop" className={pill(!slug)}>
              All {count(!slug, countProducts())}
            </Link>
            {getCategories().map((c) => (
              <Link key={c.slug} to={`/category/${c.slug}`} className={pill(slug === c.slug)}>
                {c.name} {count(slug === c.slug, countProducts({ category: c.slug }))}
              </Link>
            ))}
            </div>
            <div className="no-scrollbar flex items-center gap-2 overflow-x-auto px-5 sm:px-8 lg:ml-auto lg:gap-3 lg:overflow-visible lg:px-0">
              <SlidersHorizontal size={16} className="shrink-0 text-muted" />
              <button type="button" aria-pressed={onSale} onClick={() => setParam('sale', onSale ? '' : '1')} className={pill(onSale)}>
                <BadgePercent size={15} /> On sale
              </button>
              <label className="sr-only" htmlFor="max">
                Max price
              </label>
              <select id="max" value={maxPrice ?? ''} onChange={(e) => setParam('max', e.target.value)} className="input !w-auto shrink-0 !rounded-full !py-2">
                <option value="">Any price</option>
                {PRICE_CAPS.map((c) => (
                  <option key={c} value={c}>
                    Under {formatPrice(c)}
                  </option>
                ))}
              </select>
              <label className="sr-only" htmlFor="sort">
                Sort
              </label>
              <select id="sort" value={sort} onChange={(e) => setParam('sort', e.target.value)} className="input !w-auto shrink-0 !rounded-full !py-2">
                {SORTS.map(([v, l]) => (
                  <option key={v} value={v}>
                    {l}
                  </option>
                ))}
              </select>
            </div>
          </div>
        </div>

        {category?.subcategories.length > 0 && (
          <div className="no-scrollbar -mx-5 mb-6 flex gap-2 overflow-x-auto px-5 sm:-mx-8 sm:px-8 lg:mx-0 lg:flex-wrap lg:px-0">
            <Link to={typeLink('')} replace className={pill(!sub)}>
              All {category.name} {count(!sub, countProducts({ category: slug }))}
            </Link>
            {category.subcategories.map((s) => {
              const n = countProducts({ category: slug, sub: s.slug })
              return (
                <Link
                  key={s.slug}
                  to={typeLink(s.slug)}
                  replace
                  className={`${pill(sub?.slug === s.slug)} ${n === 0 ? 'opacity-50' : ''}`}
                >
                  {s.name} {count(sub?.slug === s.slug, n)}
                </Link>
              )
            })}
          </div>
        )}

        {/* Results line + active filters */}
        <div className="mb-8 flex flex-wrap items-center gap-3 text-sm">
          <p className="text-muted">
            Showing <span className="font-semibold text-fg">{products.length}</span> of {scope.length}{' '}
            {scope.length === 1 ? 'product' : 'products'}
          </p>
          {active.map((f) => (
            <button
              key={f.key}
              type="button"
              onClick={() => setParam(f.key, '')}
              className="inline-flex items-center gap-1.5 rounded-full bg-gold-400/15 px-3 py-1 text-xs text-gold-600 transition hover:bg-gold-400/25 dark:text-gold-300"
              aria-label={`Remove filter: ${f.label}`}
            >
              {f.label} <X size={12} />
            </button>
          ))}
          {active.length > 1 && (
            <button type="button" onClick={clearFilters} className="text-xs text-muted underline hover:text-gold-400">
              Clear all
            </button>
          )}
        </div>

        {!ready ? (
          <CatalogError />
        ) : products.length === 0 ? (
          <div className="rounded-3xl border border-dashed border-line py-14 text-center sm:py-24">
            <p className="font-display text-2xl">Nothing matches these filters</p>
            <p className="mt-2 text-muted">Try a different price range or remove a filter.</p>
            {active.length > 0 ? (
              <button type="button" onClick={clearFilters} className="mt-6 inline-block text-gold-400 underline">
                Clear filters
              </button>
            ) : (
              <Link to="/shop" className="mt-6 inline-block text-gold-400 underline">
                Browse the full collection
              </Link>
            )}
          </div>
        ) : (
          <div className="grid grid-cols-2 gap-x-3 gap-y-8 sm:gap-x-5 sm:gap-y-10 lg:grid-cols-4">
            {products.map((p, i) => (
              <ProductCard key={p.slug} product={p} index={i} />
            ))}
          </div>
        )}

        {/* Shopping promises */}
        <Reveal className="mt-12 grid sm:mt-20 gap-px overflow-hidden rounded-3xl border border-line bg-line sm:grid-cols-2 lg:grid-cols-4">
          {PERKS.map(({ icon: Icon, title: t, text }) => (
            <div key={t} className="flex items-start gap-4 bg-surface p-5 sm:p-6">
              <span className="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-gold-400/15 text-gold-500 dark:text-gold-300">
                <Icon size={20} />
              </span>
              <div>
                <p className="font-medium">{t}</p>
                <p className="mt-1 text-sm text-muted">{text}</p>
              </div>
            </div>
          ))}
        </Reveal>

        {/* Help banner */}
        <Reveal className="grain relative mt-8 mb-4 overflow-hidden rounded-3xl bg-ink px-6 py-10 text-[#f5efe4] sm:px-12 sm:py-12">
          <div aria-hidden className="absolute -right-20 -bottom-24 h-72 w-72 rounded-full bg-gold-400/25 blur-[90px]" />
          <div className="relative flex flex-col gap-6 md:flex-row md:items-center md:justify-between">
            <div>
              <p className="eyebrow">Need a hand?</p>
              <h2 className="mt-3 font-display text-2xl sm:text-3xl">Not sure what fits your space?</h2>
              <p className="mt-2 max-w-md text-sm text-[#a39b8c]">
                Message us with a photo of your room or the occasion, and we'll suggest pieces that suit it.
              </p>
            </div>
            <div className="flex flex-wrap gap-3">
              <motion.a
                whileHover={{ y: -2 }}
                href={`https://wa.me/${SHOP.phoneIntl}`}
                target="_blank"
                rel="noreferrer"
                className="inline-flex items-center gap-2 rounded-full bg-gold-400 px-6 py-3 text-sm font-semibold text-ink"
              >
                <MessageCircle size={16} /> WhatsApp us
              </motion.a>
              <motion.a
                whileHover={{ y: -2 }}
                href={`tel:${SHOP.phone.replace(/-/g, '')}`}
                className="inline-flex items-center gap-2 rounded-full border border-white/20 px-6 py-3 text-sm"
              >
                <Phone size={16} /> {SHOP.phone}
              </motion.a>
            </div>
          </div>
        </Reveal>
      </div>
    </>
  )
}

function Stat({ value, label, accent = false }) {
  return (
    <div className="flex items-baseline gap-2">
      <span className={`font-display text-2xl tabular-nums ${accent ? 'text-gold-500 dark:text-gold-300' : ''}`}>{value}</span>
      <span className="text-xs tracking-wide text-muted uppercase">{label}</span>
    </div>
  )
}
