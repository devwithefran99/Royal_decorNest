import { useRef, useState } from 'react'
import { Link, useParams } from 'react-router'
import { motion } from 'framer-motion'
import {
  LuCheck as Check,
  LuChevronRight as ChevronRight,
  LuRotateCcw as RotateCcw,
  LuShieldCheck as ShieldCheck,
  LuTruck as Truck,
} from 'react-icons/lu'
import ProductArt from '../components/ui/ProductArt'
import TiltCard from '../components/ui/TiltCard'
import Button from '../components/ui/Button'
import QtyStepper from '../features/cart/QtyStepper'
import ProductCard from '../features/catalog/ProductCard'
import OptionPicker from '../features/catalog/OptionPicker'
import CatalogError from '../features/catalog/CatalogError'
import { useVariant } from '../features/catalog/useVariant'
import ProductTabs from '../features/catalog/ProductTabs'
import Stars from '../features/reviews/Stars'
import { SectionHeading } from '../features/home/HomeSections'
import { finalPrice, getCategory, getProduct, getRelated } from '../api/catalog'
import { DEFAULT_FEES } from '../lib/delivery'
import { formatPrice } from '../lib/format'
import { useCatalogReady } from '../lib/shopData'
import { useCart } from '../store/cartStore'
import { flyToCart } from '../store/flyStore'
import NotFound from './NotFound'

export default function ProductDetail() {
  const { slug } = useParams()
  const ready = useCatalogReady()
  const product = getProduct(slug)
  if (!ready) return <div className="pt-24"><CatalogError /></div>
  // key resets the selections when moving between products
  return product ? <ProductView key={slug} product={product} /> : <NotFound />
}

function ProductView({ product }) {
  const add = useCart((s) => s.add)
  const ensure = useCart((s) => s.ensure)
  const { variant, colors, sizes, setColor, setSize } = useVariant(product)
  const [wanted, setQty] = useState(1)
  const qty = Math.max(1, Math.min(wanted, variant.available))
  const soldOut = variant.available === 0
  const [added, setAdded] = useState(false)
  const gallery = useRef(null)
  const tabs = useRef(null)
  const [tab, setTab] = useState(product.description ? 'description' : 'reviews')
  const category = getCategory(product.category)
  const related = getRelated(product)
  const onSale = product.salePrice && product.salePrice < product.price

  const images = product.images.length ? product.images : [null] // no photo: the drawing
  const [view, setView] = useState(0)

  function addToCart() {
    add(product, { variant, qty, silent: true })
    flyToCart(gallery.current, product)
    setAdded(true)
    setTimeout(() => setAdded(false), 1800)
  }

  function openReviews() {
    setTab('reviews')
    tabs.current?.scrollIntoView({ behavior: 'smooth' })
  }

  const buyNow = () => ensure(product, { variant, qty }) // the button's link opens the checkout
  const addLabel = added ? (<><Check size={16} /> Added to cart</>) : soldOut ? 'Out of stock' : 'Add to cart'
  const buyBlink = soldOut ? '' : 'animate-buy-blink'
  const buyLink = soldOut ? { disabled: true } : { to: '/checkout', onClick: buyNow } // a link cannot be disabled

  return (
    <>
      <div className="container-x pt-24 sm:pt-28">
        <nav aria-label="Breadcrumb" className="flex items-center gap-1.5 text-xs text-muted">
          <Link to="/" className="hover:text-gold-400">Home</Link>
          <ChevronRight size={12} />
          {category ? (
            <Link to={`/category/${category.slug}`} className="hover:text-gold-400">{category.name}</Link>
          ) : (
            <Link to="/shop" className="hover:text-gold-400">Shop</Link>
          )}
          <ChevronRight size={12} />
          <span className="text-fg">{product.name}</span>
        </nav>

        <div className="mt-6 grid gap-8 sm:mt-8 lg:grid-cols-2 lg:gap-16">
          {/* Gallery */}
          <div className="lg:sticky lg:top-24 lg:self-start">
            <div ref={gallery}>
              <TiltCard className="overflow-hidden rounded-3xl border border-line bg-ink" max={5}>
                <motion.div key={view} initial={{ opacity: 0.4, scale: 1.04 }} animate={{ opacity: 1, scale: 1 }} transition={{ duration: 0.6 }}>
                  <ProductArt image={images[view]} art={product.art} label={category ? `${product.name}, ${category.name}` : product.name} className="aspect-square w-full" />
                </motion.div>
              </TiltCard>
            </div>
            <div className={`mt-4 grid grid-cols-6 gap-2 sm:gap-3 ${images.length < 2 ? 'hidden' : ''}`}>
              {images.map((src, i) => (
                <button
                  key={i}
                  onClick={() => setView(i)}
                  className={`overflow-hidden rounded-xl border-2 bg-ink transition ${view === i ? 'border-gold-400' : 'border-transparent opacity-60 hover:opacity-100'}`}
                  aria-label={`View ${i + 1}`}
                >
                  <ProductArt image={src} art={product.art} className="aspect-square w-full" />
                </button>
              ))}
            </div>
          </div>

          {/* Info */}
          <motion.div initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} transition={{ duration: 0.7 }}>
            {category && <p className="eyebrow">{category.name}</p>}
            <h1 className="mt-3 font-display text-4xl leading-tight sm:text-5xl">{product.name}</h1>
            {product.reviewsCount > 0 && (
              <button
                type="button"
                onClick={openReviews}
                className="mt-4 flex items-center gap-2 text-sm text-muted hover:text-gold-400"
              >
                <Stars value={product.rating} />
                <span>{product.rating} ({product.reviewsCount} {product.reviewsCount === 1 ? 'review' : 'reviews'})</span>
              </button>
            )}
            <div className="mt-6 flex items-baseline gap-3">
              <span className="font-display text-4xl text-gold-400">{formatPrice(finalPrice(product))}</span>
              {onSale && <span className="text-lg text-muted line-through">{formatPrice(product.price)}</span>}
            </div>
            {product.short && <p className="mt-6 leading-relaxed break-words whitespace-pre-line text-muted">{product.short}</p>}

            <OptionPicker label="Colour" value={variant.color} options={colors} onChange={setColor} />
            <OptionPicker label="Size" value={variant.size} options={sizes} onChange={setSize} />

            <div className="mt-8 flex flex-wrap items-center gap-4">
              <QtyStepper value={qty} onChange={(q) => setQty(Math.max(1, q))} />
              {/* On phones these two buttons are in the bar at the bottom of the screen */}
              <Button onClick={addToCart} disabled={soldOut} variant="outline" className="min-w-52 flex-1 max-lg:hidden">{addLabel}</Button>
            </div>
            <Button {...buyLink} className={`mt-3 w-full max-lg:hidden ${buyBlink}`}>
              Buy now · Cash on Delivery
            </Button>

            <ul className="mt-10 divide-y divide-line rounded-2xl border border-line text-sm">
              <li className="flex items-center gap-4 p-4">
                <Truck size={18} className="shrink-0 text-gold-400" />
                <span>Delivery: {formatPrice(DEFAULT_FEES.inside)} Dhaka city · {formatPrice(DEFAULT_FEES.suburb)} Dhaka suburbs · {formatPrice(DEFAULT_FEES.outside)} other districts</span>
              </li>
              <li className="flex items-center gap-4 p-4">
                <ShieldCheck size={18} className="shrink-0 text-gold-400" /> Cash on Delivery: pay when it arrives
              </li>
              <li className="flex items-center gap-4 p-4">
                <RotateCcw size={18} className="shrink-0 text-gold-400" /> Damaged? Check in front of the rider for a free replacement
              </li>
            </ul>
          </motion.div>
        </div>
      </div>

      <ProductTabs ref={tabs} product={product} tab={tab} onChange={setTab} />

      {related.length > 0 && (
        <section className="container-x mt-12 sm:mt-16 lg:mt-24">
          <SectionHeading eyebrow="You may also like" title="Complete the look" />
          <div className="grid grid-cols-2 gap-x-3 gap-y-8 sm:gap-x-5 sm:gap-y-10 lg:grid-cols-4">
            {related.map((p, i) => <ProductCard key={p.slug} product={p} index={i} />)}
          </div>
        </section>
      )}

      {/* Phones: always on screen, in place of the bottom nav */}
      <div className="fixed inset-x-0 bottom-0 z-30 border-t border-line bg-bg/90 px-3 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] backdrop-blur-xl lg:hidden">
        <div className="mx-auto grid max-w-md grid-cols-2 gap-3">
          <Button onClick={addToCart} disabled={soldOut} variant="outline" className="px-3! whitespace-nowrap">{addLabel}</Button>
          <Button {...buyLink} className={`px-3! whitespace-nowrap ${buyBlink}`}>Buy now</Button>
        </div>
      </div>
    </>
  )
}
