import { useMemo } from 'react'
import { Link, useParams, useSearchParams } from 'react-router'
import { SlidersHorizontal } from 'lucide-react'
import ProductCard from '../features/catalog/ProductCard'
import PageHeader from '../components/ui/PageHeader'
import { getCategories, getCategory, listProducts } from '../api/catalog'
import { formatPrice } from '../lib/format'

const SORTS = [
  ['featured', 'Featured'],
  ['newest', 'Newest'],
  ['price-asc', 'Price: low to high'],
  ['price-desc', 'Price: high to low'],
]
const PRICE_CAPS = [1000, 2000, 5000]

// Used for /shop, /shop?q=... and /category/:slug
export default function Shop() {
  const { slug } = useParams()
  const [params, setParams] = useSearchParams()
  const q = params.get('q') ?? ''
  const sort = params.get('sort') ?? 'featured'
  const maxPrice = Number(params.get('max')) || undefined
  const category = slug ? getCategory(slug) : null
  const sub = category?.subcategories?.find((s) => s.slug === params.get('sub')) ?? null

  const products = useMemo(
    () => listProducts({ category: slug, sub: sub?.slug, q, sort, maxPrice }),
    [slug, sub, q, sort, maxPrice],
  )

  function setParam(key, value) {
    const next = new URLSearchParams(params)
    if (value) next.set(key, value)
    else next.delete(key)
    setParams(next, { replace: true })
  }

  const title = q ? `Results for “${q}”` : (sub?.name ?? category?.name ?? 'The Collection')
  const pill = (active) =>
    `rounded-full border px-4 py-2 text-sm transition ${
      active ? 'border-gold-400 bg-gold-400 text-ink' : 'border-line text-fg/80 hover:border-gold-400'
    }`

  return (
    <>
      <PageHeader eyebrow={category ? 'Category' : 'Shop'} title={title} subtitle={category?.tagline ?? 'Decor, kitchen and gifts, hand-picked for Bangladeshi homes.'} />
      <div className="container-x">
        <div className="sticky top-16 z-20 -mx-5 mb-10 flex flex-wrap items-center gap-3 border-b border-line bg-bg/80 px-5 py-4 backdrop-blur-xl sm:-mx-8 sm:px-8">
          <Link to="/shop" className={pill(!slug)}>
            All
          </Link>
          {getCategories().map((c) => (
            <Link key={c.slug} to={`/category/${c.slug}`} className={pill(slug === c.slug)}>
              {c.name}
            </Link>
          ))}
          <div className="ml-auto flex items-center gap-3">
            <SlidersHorizontal size={16} className="text-muted" />
            <label className="sr-only" htmlFor="max">
              Max price
            </label>
            <select id="max" value={maxPrice ?? ''} onChange={(e) => setParam('max', e.target.value)} className="input !w-auto !rounded-full !py-2">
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
            <select id="sort" value={sort} onChange={(e) => setParam('sort', e.target.value)} className="input !w-auto !rounded-full !py-2">
              {SORTS.map(([v, l]) => (
                <option key={v} value={v}>
                  {l}
                </option>
              ))}
            </select>
          </div>
        </div>

        {category?.subcategories && (
          <div className="-mt-4 mb-8 flex flex-wrap gap-2">
            <button type="button" onClick={() => setParam('sub', '')} className={pill(!sub)}>
              All {category.name}
            </button>
            {category.subcategories.map((s) => (
              <button key={s.slug} type="button" onClick={() => setParam('sub', s.slug)} className={pill(sub?.slug === s.slug)}>
                {s.name}
              </button>
            ))}
          </div>
        )}

        <p className="mb-8 text-sm text-muted">{products.length} products</p>
        {products.length === 0 ? (
          <div className="py-24 text-center">
            <p className="font-display text-2xl">Nothing found</p>
            <p className="mt-2 text-muted">Try another search or clear the filters.</p>
            <Link to="/shop" className="mt-6 inline-block text-gold-400 underline">
              Clear filters
            </Link>
          </div>
        ) : (
          <div className="grid grid-cols-2 gap-x-5 gap-y-10 lg:grid-cols-4">
            {products.map((p, i) => (
              <ProductCard key={p.slug} product={p} index={i} />
            ))}
          </div>
        )}
      </div>
    </>
  )
}
