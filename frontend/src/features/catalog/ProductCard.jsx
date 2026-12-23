import { useEffect, useRef, useState } from 'react'
import { Link, useNavigate } from 'react-router'
import { motion } from 'framer-motion'
import { LuEye as Eye, LuShoppingCart as CartIcon, LuShoppingBag as Bag, LuStar as Star, LuTruck as Truck } from 'react-icons/lu'
import ProductArt from '../../components/ui/ProductArt'
import TiltCard from '../../components/ui/TiltCard'
import { useCart } from '../../store/cartStore'
import { flyToCart } from '../../store/flyStore'
import { useQuickView } from '../../store/quickViewStore'
import { finalPrice } from '../../api/catalog'
import { formatPrice } from '../../lib/format'

// Shared show/hide styles for the two picture buttons.
// Both are the same gold circle and slide in from the right edge.
const reveal =
  'grid h-11 w-11 place-items-center rounded-full bg-gold-400 text-ink shadow-lg hover:bg-gold-300 ' +
  'pointer-events-none translate-x-[calc(100%+1rem)] opacity-0 transition-[translate,opacity,background-color] duration-500 ease-[cubic-bezier(0.22,1,0.36,1)] ' +
  'group-hover:pointer-events-auto group-hover:translate-x-0 group-hover:opacity-100 ' +
  'group-data-[revealed=true]:pointer-events-auto group-data-[revealed=true]:translate-x-0 group-data-[revealed=true]:opacity-100 ' +
  'focus-visible:pointer-events-auto focus-visible:translate-x-0 focus-visible:opacity-100'

export default function ProductCard({ product, index = 0, animateIn = true }) {
  const add = useCart((s) => s.add)
  const ensure = useCart((s) => s.ensure)
  const openQuickView = useQuickView((s) => s.open)
  const navigate = useNavigate()
  const media = useRef(null)
  const card = useRef(null)
  // Touch screens have no hover: the first tap on the picture shows the buttons,
  // a second tap opens the product. Tapping anywhere else hides them again.
  const [revealed, setRevealed] = useState(false)

  useEffect(() => {
    if (!revealed) return
    const hide = (e) => !card.current?.contains(e.target) && setRevealed(false)
    document.addEventListener('pointerdown', hide)
    return () => document.removeEventListener('pointerdown', hide)
  }, [revealed])

  function onPictureClick(e) {
    if (revealed || !window.matchMedia('(hover: none)').matches) return
    e.preventDefault()
    setRevealed(true)
  }

  function addToCart() {
    add(product, { color: product.colors[0], size: product.sizes[0], silent: true })
    flyToCart(media.current, product)
  }

  function buyNow() {
    ensure(product, { color: product.colors[0], size: product.sizes[0] })
    navigate('/checkout')
  }
  const onSale = product.salePrice && product.salePrice < product.price
  const off = onSale ? Math.round((1 - product.salePrice / product.price) * 100) : 0

  return (
    <motion.article
      initial={animateIn ? { opacity: 0, y: 30 } : false}
      whileInView={animateIn ? { opacity: 1, y: 0 } : undefined}
      viewport={{ once: true, margin: '-40px' }}
      transition={{ duration: 0.7, delay: (index % 4) * 0.08, ease: [0.22, 1, 0.36, 1] }}
      ref={card}
      data-revealed={revealed}
      className="group flex h-full flex-col"
    >
      <TiltCard className="overflow-hidden rounded-2xl border border-line bg-surface" max={6}>
        <Link ref={media} to={`/products/${product.slug}`} onClick={onPictureClick} className="block aspect-[4/5] overflow-hidden">
          <ProductArt
            image={product.image}
            art={product.art}
            label={product.name}
            className="h-full w-full transition-transform duration-[1.2s] ease-out group-hover:scale-110 group-data-[revealed=true]:scale-110"
          />
        </Link>
        <div className="absolute top-3 left-3 flex flex-col gap-1.5">
          {onSale && <span className="rounded-full bg-gold-400 px-2.5 py-1 text-[10px] font-bold text-ink">-{off}%</span>}
          {product.isNew && (
            <span className="rounded-full bg-ink/70 px-2.5 py-1 text-[10px] font-semibold text-gold-200 backdrop-blur">NEW</span>
          )}
        </div>
        {/* Quick view above add to cart, bottom-right. Cart slides in first, the eye right after. Hidden until hover (mouse),
            the first tap on the picture (touch) or keyboard focus. */}
        <div className="absolute right-3 bottom-3 flex flex-col items-center gap-2">
          <button
            type="button"
            onClick={() => openQuickView(product)}
            className={`${reveal} delay-0 group-hover:delay-150 group-data-[revealed=true]:delay-150`}
            aria-label={`Quick view: ${product.name}`}
          >
            <Eye size={19} />
          </button>
          <button
            type="button"
            onClick={addToCart}
            className={`${reveal} delay-100 group-hover:delay-0 group-data-[revealed=true]:delay-0`}
            aria-label={`Add ${product.name} to cart`}
          >
            <CartIcon size={18} />
          </button>
        </div>
      </TiltCard>
      <Link to={`/products/${product.slug}`} className="mt-3 mb-3 block sm:mt-4">
        <h3 className="line-clamp-2 font-display text-[15px] leading-snug transition group-hover:text-gold-400 sm:text-lg">{product.name}</h3>
        <div className="mt-1.5 flex items-center justify-between gap-2">
          <div className="flex min-w-0 flex-wrap items-baseline gap-x-2">
            <span className="font-semibold">{formatPrice(finalPrice(product))}</span>
            {onSale && <span className="text-xs text-muted line-through sm:text-sm">{formatPrice(product.price)}</span>}
          </div>
          {product.rating && (
            <span className="flex shrink-0 items-center gap-1 text-[11px] text-muted" aria-label={`Rated ${product.rating} out of 5 from ${product.reviews} reviews`}>
              <Star size={12} className="fill-gold-400 text-gold-400" />
              <span className="font-medium text-fg">{product.rating.toFixed(1)}</span>
            </span>
          )}
        </div>
        {product.isFreeDelivery && (
          <span className="mt-1 flex items-center gap-1 text-[11px] text-gold-600 dark:text-gold-300">
            <Truck size={13} /> Free delivery
          </span>
        )}
      </Link>
      <button
        type="button"
        onClick={buyNow}
        className="mt-auto flex w-full items-center justify-center gap-2 rounded-full border border-gold-400/70 py-2.5 text-sm font-semibold transition-all duration-300 hover:bg-gold-400 hover:text-ink active:scale-[0.97]"
        aria-label={`Buy ${product.name} now`}
      >
        <Bag size={16} /> Buy now
      </button>
    </motion.article>
  )
}
