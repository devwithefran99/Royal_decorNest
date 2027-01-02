import { useEffect, useRef, useState } from 'react'
import { useLocation, useNavigate } from 'react-router'
import { AnimatePresence, motion, useDragControls } from 'framer-motion'
import { LuMinus as Minus, LuPlus as Plus, LuX as X } from 'react-icons/lu'
import ProductArt from '../../components/ui/ProductArt'
import Button from '../../components/ui/Button'
import OptionPicker from './OptionPicker'
import { finalPrice, firstVariant, optionText, priceLabel } from '../../api/catalog'
import { formatPrice } from '../../lib/format'
import { useMediaQuery } from '../../lib/useMediaQuery'
import { useModal } from '../../lib/useModal'
import { useBuySheet } from '../../store/buySheetStore'
import { useCart } from '../../store/cartStore'
import { flyToCart } from '../../store/flyStore'

/**
 * Choosing what to buy, by photo: every design or colour has its own − and +, so several go in one
 * order. What is chosen always shows at the top, beside the big photo. Nothing is chosen for the customer.
 * Phones: from the bottom, 70% of the screen high (more on short screens). Larger screens: a centred pop-up.
 */
export default function BuySheet() {
  const { product, start, close } = useBuySheet()
  const { pathname } = useLocation()

  useEffect(() => close(), [pathname, close])

  return <AnimatePresence>{product && <Sheet key={product.slug} product={product} start={start} onClose={close} />}</AnimatePresence>
}

const unique = (list) => [...new Set(list)]

function Sheet({ product, start, onClose }) {
  const { variants } = product
  const setLines = useCart((s) => s.setLines)
  const add = useCart((s) => s.add)
  const navigate = useNavigate()
  const wide = useMediaQuery('(min-width: 1024px)')
  const drag = useDragControls()
  const closeBtn = useRef(null)
  const photo = useRef(null)
  useModal(onClose, closeBtn)

  const begin = start ?? (variants.length === 1 && product.inStock ? { variant: variants[0], qty: 1 } : null)
  const [amounts, setAmounts] = useState(begin ? { [begin.variant.id]: begin.qty } : {}) // pieces by variant id
  const [shown, setShown] = useState(begin?.variant ?? null) // the one in the big photo
  const [size, setSize] = useState((begin?.variant ?? firstVariant(variants)).size)

  const [color, setColor] = useState((begin?.variant ?? firstVariant(variants)).color)
  const colors = unique(variants.map((v) => v.color))
  // When a design comes in several colours, the colour has its own buttons, like the size
  const designs = unique(variants.map((v) => v.design))
  const byColor = designs.length > 1 && designs.some((design) => unique(variants.filter((v) => v.design === design).map((v) => v.color)).length > 1)
  const look = (v) => (byColor ? v.design : `${v.design}|${v.color}`)
  const looks = unique(variants.map(look))
  const sizes = unique(variants.map((v) => v.size))
  // Only the size differs: then the cards are the sizes
  const bySize = looks.length === 1
  const cards = bySize
    ? variants.map((v) => ({ key: v.id, name: v.size || optionText(v) || product.name, variant: v, image: v.image }))
    : looks.map((key) => {
        const same = variants.filter((v) => look(v) === key && (!byColor || v.color === color))
        const { design, color: own } = variants.find((v) => look(v) === key)
        return { key, name: optionText({ design, color: byColor ? '' : own }) || 'Standard', variant: same.find((v) => v.size === size), image: same.find((v) => v.image)?.image }
      })
  const kind = bySize ? 'size' : variants.some((v) => v.design) ? 'design' : 'colour'

  const chosen = variants.filter((v) => amounts[v.id] > 0).map((variant) => ({ variant, qty: amounts[variant.id] }))
  const pieces = chosen.reduce((n, c) => n + c.qty, 0)
  const total = chosen.reduce((n, c) => n + finalPrice(c.variant) * c.qty, 0)

  const show = (variant) => {
    setShown(variant)
    setSize(variant.size)
    setColor(variant.color)
  }

  function change(variant, by) {
    setAmounts((old) => ({ ...old, [variant.id]: Math.max(0, Math.min((old[variant.id] ?? 0) + by, variant.available)) }))
    if (by > 0) show(variant)
  }

  /** The big photo stays on the same design, in the new size or colour. */
  function choose(field, value) {
    const next = { size, color, [field]: value }
    setSize(next.size)
    setColor(next.color)
    if (shown) setShown(variants.find((v) => look(v) === look(shown) && v.size === next.size && (!byColor || v.color === next.color)) ?? null)
  }

  function addToCart() {
    chosen.forEach((c) => add(product, { ...c, silent: true }))
    flyToCart(photo.current, product, (shown ?? chosen[0].variant).image ?? product.image)
    onClose()
  }

  function buyNow() {
    setLines(product, chosen)
    onClose()
    navigate('/checkout')
  }

  const panel = wide
    ? { initial: { opacity: 0, scale: 0.94, y: 24 }, animate: { opacity: 1, scale: 1, y: 0 }, exit: { opacity: 0, scale: 0.96, y: 16 } }
    : { initial: { y: '100%' }, animate: { y: 0 }, exit: { y: '100%' } }

  return (
    <div className="fixed inset-0 z-50 flex items-end justify-center lg:items-center lg:p-6" role="dialog" aria-modal="true" aria-labelledby="buy-title">
      <motion.div
        className="absolute inset-0 bg-black/55 backdrop-blur-sm"
        initial={{ opacity: 0 }}
        animate={{ opacity: 1 }}
        exit={{ opacity: 0 }}
        onClick={onClose}
      />

      <motion.div
        {...panel}
        transition={{ type: 'spring', stiffness: 380, damping: 36 }}
        drag={wide ? false : 'y'}
        dragControls={drag}
        dragListener={false}
        dragConstraints={{ top: 0, bottom: 0 }}
        dragElastic={{ top: 0, bottom: 0.7 }}
        onDragEnd={(_, info) => (info.offset.y > 110 || info.velocity.y > 600) && onClose()}
        className="relative flex h-[70dvh] min-h-[min(94dvh,36rem)] w-full max-w-lg flex-col overflow-hidden rounded-t-[2rem] border border-line bg-bg shadow-[0_-20px_60px_-15px_rgb(0_0_0/0.5)] lg:h-[min(85vh,42rem)] lg:min-h-0 lg:max-w-4xl lg:flex-row lg:rounded-[2rem]"
      >
        <div onPointerDown={(e) => drag.start(e)} className="flex shrink-0 cursor-grab touch-none justify-center pt-3 pb-2 lg:hidden" aria-hidden>
          <span className="h-1.5 w-12 rounded-full bg-fg/20" />
        </div>
        <button
          ref={closeBtn}
          type="button"
          onClick={onClose}
          aria-label="Close"
          className="absolute top-3 right-3 z-10 grid h-10 w-10 place-items-center rounded-full border border-line bg-bg transition hover:border-gold-400"
        >
          <X size={18} />
        </button>

        {/* The big photo and what is chosen so far */}
        <div className="shrink-0 border-b border-line px-5 pb-3 short:pb-2 lg:flex lg:w-88 lg:flex-col lg:border-r lg:border-b-0 lg:p-6 lg:short:p-4">
          <div className="flex gap-4 lg:block">
            <div ref={photo} className="aspect-square h-[min(9rem,18dvh)] shrink-0 overflow-hidden rounded-2xl border border-line bg-ink short:h-16 lg:mx-auto lg:h-auto lg:w-full lg:max-w-[38vh] lg:short:w-32">
              <ProductArt key={shown?.image ?? 'product'} image={shown?.image ?? product.image} art={product.art} label={[product.name, shown && optionText(shown)].filter(Boolean).join(', ')} className="h-full w-full" />
            </div>
            <div className="min-w-0 flex-1 pr-10 lg:mt-4 lg:pr-0">
              <h2 id="buy-title" className="line-clamp-2 text-sm leading-snug font-semibold lg:text-base">{product.name}</h2>
              <p className="mt-1 flex flex-wrap items-baseline gap-x-2">
                <span className="font-display text-xl text-gold-500 lg:text-2xl dark:text-gold-300">{shown ? formatPrice(finalPrice(shown)) : priceLabel(product)}</span>
                {(shown ?? product).salePrice !== null && <span className="text-sm text-muted line-through">{formatPrice((shown ?? product).price)}</span>}
              </p>
              {shown && <p className="mt-1 line-clamp-2 text-xs text-muted">{optionText(shown)}</p>}
            </div>
          </div>
          <ul aria-label="Your choice" aria-live="polite" className="mt-3 flex gap-2 overflow-x-auto [scrollbar-width:none] short:mt-2 lg:min-h-0 lg:flex-1 lg:flex-col lg:overflow-x-hidden lg:overflow-y-auto">
            {chosen.length === 0 && (
              <li className="flex h-12 w-full shrink-0 items-center rounded-xl border border-dashed border-line px-3 text-xs text-muted short:h-9">Nothing chosen yet</li>
            )}
            {chosen.map(({ variant, qty }) => (
              <li key={variant.id} className="shrink-0">
                <button type="button" onClick={() => show(variant)} className="flex h-12 max-w-56 items-center gap-2 rounded-xl bg-gold-400/15 py-1 pr-3 pl-1 text-left text-xs font-semibold text-gold-600 short:h-9 lg:w-full lg:max-w-none dark:text-gold-300">
                  <ProductArt image={variant.image ?? product.image} art={product.art} className="aspect-square h-full shrink-0 rounded-lg" />
                  <span className="min-w-0 flex-1 truncate">{optionText(variant) || 'Quantity'}</span>
                  <span className="shrink-0">× {qty}</span>
                </button>
              </li>
            ))}
          </ul>
        </div>

        <div className="flex min-h-0 min-w-0 flex-1 flex-col">
          <div className="min-h-0 flex-1 overflow-y-auto overscroll-contain px-5 pb-5 lg:px-7 lg:pt-3">
            {byColor && (
              <OptionPicker
                compact
                label="Colour"
                value={color}
                options={colors.map((value) => {
                  const same = variants.filter((v) => v.color === value)
                  return { value, label: value || 'Standard', disabled: same.every((v) => v.available === 0) }
                })}
                onChange={(value) => choose('color', value)}
              />
            )}
            {!bySize && (
              <OptionPicker
                compact
                label="Size"
                value={size}
                options={sizes.map((value) => {
                  const same = variants.filter((v) => v.size === value)
                  const prices = product.manyPrices ? ` · ${formatPrice(Math.min(...same.map(finalPrice)))}` : ''
                  return { value, label: `${value || 'Standard'}${prices}`, disabled: same.every((v) => v.available === 0) }
                })}
                onChange={(value) => choose('size', value)}
              />
            )}
            <p className="mt-4 text-sm">{cards.length > 1 ? `Choose one ${kind} or more` : 'How many?'}</p>
            <ul className="mt-2 grid grid-cols-[repeat(auto-fill,minmax(6rem,1fr))] gap-2.5 lg:grid-cols-3 lg:gap-3">
              {cards.map(({ key, name, variant, image }) => (
                <Card
                  key={key}
                  name={name}
                  image={image ?? product.image}
                  art={product.art}
                  price={bySize && product.manyPrices ? formatPrice(finalPrice(variant)) : null}
                  available={variant ? variant.available : null}
                  qty={variant ? (amounts[variant.id] ?? 0) : 0}
                  isShown={!!variant && shown?.id === variant.id}
                  onShow={() => variant && show(variant)}
                  onChange={(by) => change(variant, by)}
                />
              ))}
            </ul>
          </div>

          <div className="shrink-0 border-t border-line px-5 pt-3 pb-[max(1rem,env(safe-area-inset-bottom))] lg:px-7 lg:pb-6">
            <p className="mb-2.5 flex items-baseline justify-between gap-4 text-sm short:mb-1.5" aria-live="polite">
              {pieces > 0 ? (
                <>
                  <span className="text-muted">{pieces} {pieces === 1 ? 'piece' : 'pieces'}, without delivery</span>
                  <span className="text-lg font-semibold">{formatPrice(total)}</span>
                </>
              ) : (
                <span className="font-semibold">{product.inStock ? (cards.length > 1 ? `Choose a ${kind}` : 'Choose how many') : 'Out of stock'}</span>
              )}
            </p>
            <div className="grid grid-cols-2 gap-3">
              <Button variant="outline" onClick={addToCart} disabled={pieces === 0} className="px-3! whitespace-nowrap">Add to cart</Button>
              <Button onClick={buyNow} disabled={pieces === 0} className="px-3! whitespace-nowrap">Buy now</Button>
            </div>
          </div>
        </div>
      </motion.div>
    </div>
  )
}

/** One design, colour or size. `available` is null when it does not come in the chosen size or colour. */
function Card({ name, image, art, price, available, qty, isShown, onShow, onChange }) {
  const step = 'grid h-9 flex-1 place-items-center transition hover:text-gold-500 disabled:opacity-30'
  return (
    <li className={`flex flex-col overflow-hidden rounded-2xl border-2 bg-surface transition ${qty > 0 || isShown ? 'border-gold-400' : 'border-line'} ${available ? '' : 'opacity-50'}`}>
      <button type="button" onClick={onShow} aria-label={`Show ${name}`} className="block flex-1 text-left">
        <ProductArt image={image} art={art} className="aspect-square w-full" />
        <span className="block px-2 pt-1.5 text-center text-xs leading-tight font-medium break-words">{name}</span>
        {price && <span className="block text-center text-xs text-muted">{price}</span>}
      </button>
      {!available ? (
        <p className="grid h-9 place-items-center px-1 text-center text-[11px] leading-tight text-muted">{available === null ? 'Not available' : 'Out of stock'}</p>
      ) : qty === 0 ? (
        <button type="button" onClick={() => onChange(1)} aria-label={`Choose ${name}`} className="mx-1.5 mt-1 mb-1.5 flex h-9 items-center justify-center gap-1 rounded-full border border-gold-400/70 text-xs font-semibold transition hover:bg-gold-400 hover:text-ink">
          <Plus size={14} /> Choose
        </button>
      ) : (
        <div className="mx-1.5 mt-1 mb-1.5 flex items-center rounded-full bg-gold-400/15 text-sm font-semibold">
          <button type="button" onClick={() => onChange(-1)} aria-label={`One ${name} less`} className={step}><Minus size={15} /></button>
          <span aria-live="polite">{qty}</span>
          <button type="button" onClick={() => onChange(1)} disabled={qty >= available} aria-label={`One ${name} more`} className={step}><Plus size={15} /></button>
        </div>
      )}
    </li>
  )
}
