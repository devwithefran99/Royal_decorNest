import { useRef } from 'react'
import { Link, useNavigate } from 'react-router'
import { motion } from 'framer-motion'
import { LuEye as Eye, LuShoppingCart as CartIcon, LuShoppingBag as Bag } from 'react-icons/lu'
import ProductArt from '../../components/ui/ProductArt'
import TiltCard from '../../components/ui/TiltCard'
import { useCart } from '../../store/cartStore'
import { flyToCart } from '../../store/flyStore'
import { useBuySheet } from '../../store/buySheetStore'
import { useQuickView } from '../../store/quickViewStore'
import { firstVariant, priceLabel } from '../../api/catalog'
import { formatPrice } from '../../lib/format'

// The two gold picture buttons. Always there on phones and touch screens; with a mouse
// they slide in from the right on hover (`card-action` in index.css).
const action =
  'card-action grid h-10 w-10 place-items-center rounded-full bg-gold-400 text-ink shadow-lg hover:bg-gold-300 active:scale-95 md:h-11 md:w-11'

export default function ProductCard({ product, index = 0, animateIn = true }) {
  const add = useCart((s) => s.add)
  const ensure = useCart((s) => s.ensure)
  const openBuySheet = useBuySheet((s) => s.open)
  const openQuickView = useQuickView((s) => s.open)
  const navigate = useNavigate()
  const media = useRef(null)

  // With more than one kind the customer chooses first
  const mustChoose = product.variants.length > 1

  function addToCart() {
    if (mustChoose) return openBuySheet(product)
    add(product, { variant: firstVariant(product.variants), silent: true })
    flyToCart(media.current, product)
  }

  function buyNow() {
    if (mustChoose) return openBuySheet(product)
    ensure(product, { variant: firstVariant(product.variants) })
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
      className="group h-full"
    >
      {/* Picture, name, price and button on one surface, so they read as one card */}
      <TiltCard
        className="flex h-full flex-col overflow-hidden rounded-2xl border border-line bg-surface shadow-[0_6px_20px_-12px_rgb(0_0_0/0.25)] transition-shadow duration-300 group-hover:shadow-[0_14px_30px_-14px_rgb(0_0_0/0.35)]"
        max={4}
      >
        <div className="relative overflow-hidden">
          <Link ref={media} to={`/products/${product.slug}`} className="block aspect-[4/5] overflow-hidden">
            <ProductArt
              image={product.image}
              art={product.art}
              label={product.name}
              className="h-full w-full transition-transform duration-[1.2s] ease-out group-hover:scale-110"
            />
          </Link>
          <div className="absolute top-3 left-3 flex flex-col gap-1.5">
            {!product.inStock && <span className="rounded-full bg-ink/80 px-2.5 py-1 text-[10px] font-semibold text-white backdrop-blur">Out of stock</span>}
            {onSale && <span className="rounded-full bg-gold-400 px-2.5 py-1 text-[10px] font-bold text-ink">-{off}%</span>}
            {product.isNew && (
              <span className="rounded-full bg-ink/70 px-2.5 py-1 text-[10px] font-semibold text-gold-200 backdrop-blur">NEW</span>
            )}
          </div>
          {/* Quick view above add to cart, bottom-right. On hover the cart slides in first, the eye right after. */}
          <div className="absolute right-2.5 bottom-2.5 flex md:right-3 md:bottom-3 flex-col items-center gap-2">
            <button
              type="button"
              onClick={() => openQuickView(product)}
              className={`${action} group-hover:delay-150`}
              aria-label={`Quick view: ${product.name}`}
            >
              <Eye size={19} />
            </button>
            {product.inStock && (
              <button
                type="button"
                onClick={addToCart}
                className={action}
                aria-label={`Add ${product.name} to cart`}
              >
                <CartIcon size={18} />
              </button>
            )}
          </div>
        </div>
        <Link to={`/products/${product.slug}`} className="block px-3 pt-3 pb-3 sm:px-4 sm:pt-4">
          <h3 className="line-clamp-2 font-display text-[15px] leading-snug transition group-hover:text-gold-400 sm:text-lg">{product.name}</h3>
          <div className="mt-1.5 flex items-center justify-between gap-2">
            <div className="flex min-w-0 flex-wrap items-baseline gap-x-2">
              <span className="font-semibold">{priceLabel(product)}</span>
              {onSale && <span className="text-xs text-muted line-through sm:text-sm">{formatPrice(product.price)}</span>}
            </div>
          </div>
        </Link>
        <button
          type="button"
          onClick={buyNow}
          disabled={!product.inStock}
          className="mx-3 mt-auto mb-3 flex items-center justify-center gap-2 rounded-full border border-gold-400/70 py-2.5 sm:mx-4 sm:mb-4 text-sm font-semibold transition-all duration-300 enabled:hover:bg-gold-400 enabled:hover:text-ink enabled:active:scale-[0.97] disabled:cursor-not-allowed disabled:opacity-50"
          aria-label={product.inStock ? `Buy ${product.name} now` : `${product.name} is out of stock`}
        >
          {product.inStock ? <><Bag size={16} /> Buy now</> : 'Out of stock'}
        </button>
      </TiltCard>
    </motion.article>
  )
}
