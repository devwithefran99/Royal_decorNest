import { useEffect, useRef, useState } from 'react'
import { Link, useLocation, useNavigate } from 'react-router'
import { AnimatePresence, motion, useDragControls } from 'framer-motion'
import {
  LuArrowRight as ArrowRight,
  LuCheck as Check,
  LuChevronLeft as ChevronLeft,
  LuChevronRight as ChevronRight,
  LuX as X,
} from 'react-icons/lu'
import ProductArt from '../../components/ui/ProductArt'
import Button from '../../components/ui/Button'
import QtyStepper from '../cart/QtyStepper'
import OptionPicker from './OptionPicker'
import { useVariant } from './useVariant'
import { finalPrice, getCategory } from '../../api/catalog'
import { formatPrice } from '../../lib/format'
import { useCart } from '../../store/cartStore'
import { flyToCart } from '../../store/flyStore'
import { useQuickView } from '../../store/quickViewStore'

const spring = { type: 'spring', stiffness: 380, damping: 36 }

/**
 * Product quick view, opened from the eye button on a product card.
 * Phones: a bottom sheet (drag the handle down to close). Larger screens: a centred pop-up.
 * The pictures swipe sideways (drag, arrows, dots or ← → keys).
 */
export default function QuickView() {
  const product = useQuickView((s) => s.product)
  const close = useQuickView((s) => s.close)
  const { pathname } = useLocation()

  // Close when the page changes (e.g. "View full details").
  useEffect(() => close(), [pathname, close])

  return <AnimatePresence>{product && <Sheet key={product.slug} product={product} onClose={close} />}</AnimatePresence>
}

function Sheet({ product, onClose }) {
  const wide = useMediaQuery('(min-width: 768px)')
  const drag = useDragControls()
  const closeBtn = useRef(null)

  useEffect(() => {
    const onKey = (e) => e.key === 'Escape' && onClose()
    window.addEventListener('keydown', onKey)
    document.documentElement.style.overflow = 'hidden'
    window.__lenis?.stop()
    closeBtn.current?.focus({ preventScroll: true })
    return () => {
      window.removeEventListener('keydown', onKey)
      document.documentElement.style.overflow = ''
      window.__lenis?.start()
    }
  }, [onClose])

  const panel = wide
    ? { initial: { opacity: 0, scale: 0.94, y: 24 }, animate: { opacity: 1, scale: 1, y: 0 }, exit: { opacity: 0, scale: 0.96, y: 16 } }
    : { initial: { y: '100%' }, animate: { y: 0 }, exit: { y: '100%' } }

  return (
    <motion.div
      className="fixed inset-0 z-50 flex items-end justify-center md:items-center md:p-6"
      role="dialog"
      aria-modal="true"
      aria-labelledby="qv-title"
    >
      <motion.div
        className="absolute inset-0 bg-black/55 backdrop-blur-sm"
        initial={{ opacity: 0 }}
        animate={{ opacity: 1 }}
        exit={{ opacity: 0 }}
        onClick={onClose}
      />

      <motion.div
        {...panel}
        transition={spring}
        drag={wide ? false : 'y'}
        dragControls={drag}
        dragListener={false}
        dragConstraints={{ top: 0, bottom: 0 }}
        dragElastic={{ top: 0, bottom: 0.7 }}
        onDragEnd={(_, info) => (info.offset.y > 110 || info.velocity.y > 600) && onClose()}
        className="relative flex max-h-[92dvh] w-full flex-col overflow-hidden rounded-t-[2rem] border border-line bg-bg shadow-[0_-20px_60px_-15px_rgb(0_0_0/0.5)] md:max-h-[88vh] md:max-w-4xl md:rounded-[2rem]"
      >
        {/* Drag handle (phones) */}
        <div
          onPointerDown={(e) => drag.start(e)}
          className="flex shrink-0 cursor-grab touch-none justify-center pt-3 pb-1 active:cursor-grabbing md:hidden"
          aria-hidden
        >
          <span className="h-1.5 w-12 rounded-full bg-fg/20" />
        </div>

        <button
          ref={closeBtn}
          type="button"
          onClick={onClose}
          aria-label="Close quick view"
          className="absolute top-3 right-3 z-20 grid h-10 w-10 place-items-center rounded-full bg-bg/80 text-fg shadow backdrop-blur transition hover:bg-gold-400 hover:text-ink md:top-4 md:right-4"
        >
          <X size={20} />
        </button>

        <div className="overflow-y-auto overscroll-contain md:grid md:grid-cols-2">
          <Gallery product={product} />
          <Details product={product} onClose={onClose} />
        </div>
      </motion.div>
    </motion.div>
  )
}

/** Swipeable pictures: drag sideways, or use the arrows / dots / arrow keys. */
function Gallery({ product }) {
  const [index, setIndex] = useState(0)
  const images = product.images.length ? product.images : [null] // no photo: the drawing
  const count = images.length
  const go = (i) => setIndex(Math.max(0, Math.min(count - 1, i)))

  useEffect(() => {
    const onKey = (e) => {
      if (e.key === 'ArrowRight') setIndex((i) => Math.min(count - 1, i + 1))
      if (e.key === 'ArrowLeft') setIndex((i) => Math.max(0, i - 1))
    }
    window.addEventListener('keydown', onKey)
    return () => window.removeEventListener('keydown', onKey)
  }, [count])

  const arrow =
    'absolute top-1/2 z-10 hidden h-10 w-10 -translate-y-1/2 place-items-center rounded-full bg-black/45 text-white backdrop-blur transition hover:bg-gold-400 hover:text-ink disabled:pointer-events-none disabled:opacity-0 md:grid'

  return (
    <div className="px-4 pt-1 md:p-5 md:pr-0">
      <div data-qv-gallery className="relative aspect-square overflow-hidden rounded-3xl bg-ink">
        <motion.div
          className="flex h-full touch-pan-y"
          drag="x"
          dragConstraints={{ left: 0, right: 0 }}
          dragElastic={0.25}
          onDragEnd={(_, info) => {
            if (info.offset.x < -50 || info.velocity.x < -400) go(index + 1)
            else if (info.offset.x > 50 || info.velocity.x > 400) go(index - 1)
          }}
        >
          <motion.div className="flex h-full w-full shrink-0" animate={{ x: `-${index * 100}%` }} transition={spring}>
            {images.map((src, i) => (
              <div key={i} className="h-full w-full shrink-0 overflow-hidden" aria-hidden={i !== index}>
                <ProductArt image={src} art={product.art} label={i === 0 ? product.name : undefined} className="pointer-events-none h-full w-full select-none" />
              </div>
            ))}
          </motion.div>
        </motion.div>

        <button type="button" onClick={() => go(index - 1)} disabled={index === 0} aria-label="Previous picture" className={`${arrow} left-3`}>
          <ChevronLeft size={20} />
        </button>
        <button type="button" onClick={() => go(index + 1)} disabled={index === count - 1} aria-label="Next picture" className={`${arrow} right-3`}>
          <ChevronRight size={20} />
        </button>

        <div className={`absolute inset-x-0 bottom-3 flex justify-center gap-1.5 ${count < 2 ? 'hidden' : ''}`}>
          {images.map((_, i) => (
            <button
              key={i}
              type="button"
              onClick={() => go(i)}
              aria-label={`Picture ${i + 1}`}
              aria-current={i === index}
              className={`h-1.5 rounded-full transition-all duration-300 ${i === index ? 'w-6 bg-gold-400' : 'w-1.5 bg-white/50'}`}
            />
          ))}
        </div>
      </div>

      {/* Thumbnails */}
      <div className={`mt-3 grid grid-cols-6 gap-2 ${count < 2 ? 'hidden' : ''}`}>
        {images.map((src, i) => (
          <button
            key={i}
            type="button"
            onClick={() => go(i)}
            aria-label={`Show picture ${i + 1}`}
            className={`overflow-hidden rounded-xl border-2 bg-ink transition ${i === index ? 'border-gold-400' : 'border-transparent opacity-60 hover:opacity-100'}`}
          >
            <ProductArt image={src} art={product.art} className="aspect-square w-full" />
          </button>
        ))}
      </div>
    </div>
  )
}

function Details({ product, onClose }) {
  const add = useCart((s) => s.add)
  const ensure = useCart((s) => s.ensure)
  const navigate = useNavigate()
  const { variant, colors, sizes, setColor, setSize } = useVariant(product)
  const [wanted, setQty] = useState(1)
  const qty = Math.max(1, Math.min(wanted, variant.available))
  const soldOut = variant.available === 0
  const [added, setAdded] = useState(false)

  const category = getCategory(product.category)
  const kind = category?.subcategories?.find((s) => s.slug === product.subcategory)?.name ?? category?.name
  const onSale = product.salePrice && product.salePrice < product.price
  const off = onSale ? Math.round((1 - product.salePrice / product.price) * 100) : 0

  function addToCart() {
    add(product, { variant, qty, silent: true })
    setAdded(true)
    // Let the button show "Added", then close and fly the picture into the cart.
    setTimeout(() => {
      flyToCart(document.querySelector('[data-qv-gallery]'), product)
      onClose()
    }, 450)
  }

  function buyNow() {
    ensure(product, { variant, qty })
    navigate('/checkout')
  }

  return (
    <div className="px-5 pt-5 pb-[max(1.5rem,env(safe-area-inset-bottom))] md:p-7 md:pl-6">
      {kind && <p className="eyebrow">{kind}</p>}
      <h2 id="qv-title" className="mt-2 pr-10 font-display text-2xl leading-tight sm:text-3xl">
        {product.name}
      </h2>

      <div className="mt-4 flex flex-wrap items-baseline gap-x-3 gap-y-1">
        <span className="font-display text-3xl text-gold-500 dark:text-gold-300">{formatPrice(finalPrice(product))}</span>
        {onSale && (
          <>
            <span className="text-muted line-through">{formatPrice(product.price)}</span>
            <span className="rounded-full bg-gold-400 px-2 py-0.5 text-xs font-bold text-ink">-{off}%</span>
          </>
        )}
      </div>

      {product.short && <p className="mt-3 text-sm leading-relaxed text-muted">{product.short}</p>}

      <OptionPicker compact label="Colour" value={variant.color} options={colors} onChange={setColor} />
      <OptionPicker compact label="Size" value={variant.size} options={sizes} onChange={setSize} />

      <div className="mt-6 flex items-center gap-3">
        <QtyStepper value={qty} onChange={(q) => setQty(Math.max(1, q))} />
        <Button onClick={addToCart} disabled={soldOut} className="flex-1">
          {added ? (
            <>
              <Check size={16} /> Added
            </>
          ) : soldOut ? (
            'Out of stock'
          ) : (
            'Add to cart'
          )}
        </Button>
      </div>
      <Button variant="outline" onClick={buyNow} disabled={soldOut} className="mt-3 w-full">
        Buy now · Cash on Delivery
      </Button>

      <Link
        to={`/products/${product.slug}`}
        className="mt-5 flex items-center justify-center gap-1.5 text-sm font-semibold text-gold-600 transition hover:gap-2.5 dark:text-gold-300"
      >
        View full details <ArrowRight size={16} />
      </Link>
    </div>
  )
}

function useMediaQuery(query) {
  const [match, setMatch] = useState(() => window.matchMedia(query).matches)
  useEffect(() => {
    const mq = window.matchMedia(query)
    const onChange = () => setMatch(mq.matches)
    mq.addEventListener('change', onChange)
    return () => mq.removeEventListener('change', onChange)
  }, [query])
  return match
}
