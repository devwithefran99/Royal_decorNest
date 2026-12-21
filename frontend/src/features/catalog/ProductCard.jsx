import { useRef } from 'react'
import { Link } from 'react-router'
import { motion } from 'framer-motion'
import { LuPlus as Plus, LuStar as Star, LuTruck as Truck } from 'react-icons/lu'
import ProductArt from '../../components/ui/ProductArt'
import TiltCard from '../../components/ui/TiltCard'
import { useCart } from '../../store/cartStore'
import { flyToCart } from '../../store/flyStore'
import { finalPrice, getCategory } from '../../api/catalog'
import { formatPrice } from '../../lib/format'

export default function ProductCard({ product, index = 0 }) {
  const add = useCart((s) => s.add)
  const media = useRef(null)

  function addToCart() {
    add(product, { color: product.colors[0], size: product.sizes[0], silent: true })
    flyToCart(media.current, product)
  }
  const onSale = product.salePrice && product.salePrice < product.price
  const off = onSale ? Math.round((1 - product.salePrice / product.price) * 100) : 0
  const cat = getCategory(product.category)
  const kind = cat?.subcategories?.find((s) => s.slug === product.subcategory)?.name ?? cat?.name

  return (
    <motion.article
      initial={{ opacity: 0, y: 30 }}
      whileInView={{ opacity: 1, y: 0 }}
      viewport={{ once: true, margin: '-40px' }}
      transition={{ duration: 0.7, delay: (index % 4) * 0.08, ease: [0.22, 1, 0.36, 1] }}
      className="group"
    >
      <TiltCard className="overflow-hidden rounded-2xl border border-line bg-surface" max={6}>
        <Link ref={media} to={`/products/${product.slug}`} className="block aspect-[4/5] overflow-hidden">
          <ProductArt
            art={product.art}
            label={product.name}
            className="h-full w-full transition-transform duration-[1.2s] ease-out group-hover:scale-110"
          />
        </Link>
        <div className="absolute top-3 left-3 flex flex-col gap-1.5">
          {onSale && <span className="rounded-full bg-gold-400 px-2.5 py-1 text-[10px] font-bold text-ink">-{off}%</span>}
          {product.isNew && (
            <span className="rounded-full bg-ink/70 px-2.5 py-1 text-[10px] font-semibold text-gold-200 backdrop-blur">NEW</span>
          )}
        </div>
        <button
          onClick={addToCart}
          className="absolute right-3 bottom-3 grid h-11 w-11 translate-y-3 place-items-center rounded-full bg-gold-400 text-ink opacity-0 shadow-lg transition-all duration-500 group-hover:translate-y-0 group-hover:opacity-100 focus:translate-y-0 focus:opacity-100 max-md:translate-y-0 max-md:opacity-100"
          aria-label={`Add ${product.name} to cart`}
        >
          <Plus size={18} />
        </button>
      </TiltCard>
      <Link to={`/products/${product.slug}`} className="mt-4 block">
        <div className="flex items-center justify-between gap-2 text-[11px]">
          {kind && <span className="min-w-0 truncate font-semibold tracking-[0.14em] text-gold-500 uppercase dark:text-gold-300">{kind}</span>}
          {product.rating && (
            <span className="ml-auto flex shrink-0 items-center gap-1 text-muted" aria-label={`Rated ${product.rating} out of 5 from ${product.reviews} reviews`}>
              <Star size={12} className="fill-gold-400 text-gold-400" />
              <span className="font-medium text-fg">{product.rating.toFixed(1)}</span>
              <span>({product.reviews})</span>
            </span>
          )}
        </div>
        <h3 className="mt-1.5 font-display text-base leading-snug sm:text-lg transition group-hover:text-gold-400">{product.name}</h3>
        {product.material && <p className="mt-1 line-clamp-1 text-xs text-muted">{product.material}</p>}
        <div className="mt-2 flex flex-wrap items-center gap-x-2.5 gap-y-1">
          <span className="font-semibold">{formatPrice(finalPrice(product))}</span>
          {onSale && <span className="text-sm text-muted line-through">{formatPrice(product.price)}</span>}
          {onSale && (
            <span className="text-[11px] font-medium text-gold-600 dark:text-gold-300">Save {formatPrice(product.price - product.salePrice)}</span>
          )}
        </div>
        {product.isFreeDelivery && (
          <span className="mt-1.5 flex items-center gap-1 text-[11px] text-gold-500 dark:text-gold-300">
            <Truck size={13} /> Free delivery
          </span>
        )}
      </Link>
    </motion.article>
  )
}
