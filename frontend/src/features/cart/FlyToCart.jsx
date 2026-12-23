import { useEffect, useRef, useState } from 'react'
import { useLocation } from 'react-router'
import { AnimatePresence, motion, useAnimationControls } from 'framer-motion'
import { LuMessageCircle as MessageCircle, LuShoppingBasket as ShoppingBasket } from 'react-icons/lu'
import ProductArt from '../../components/ui/ProductArt'
import { cartCount, cartSubtotal, useCart } from '../../store/cartStore'
import { MOBILE_CART_ID, useFly } from '../../store/flyStore'
import { formatPrice, SHOP } from '../../lib/format'

const CART_ID = 'floating-cart'
const ease = [0.22, 1, 0.36, 1]

/**
 * Desktop: tabs fixed to the middle of the right edge: the cart (basket, item
 * count and total) and WhatsApp under it. Phones: only a small round WhatsApp
 * button above the bottom nav (the nav has its own cart), so nothing covers the
 * page text. Also the layer the "fly to cart" pictures travel on. The cart tab is
 * hidden on the cart and checkout pages, where the cart is already on screen.
 */
export default function FlyToCart() {
  const { pathname } = useLocation()
  const showCart = pathname !== '/cart' && pathname !== '/checkout'
  return (
    <>
      <motion.div
        className="fixed top-1/2 right-0 z-30 hidden -translate-y-1/2 flex-col items-end gap-2 lg:flex"
        initial={{ x: 90 }}
        animate={{ x: 0 }}
        transition={{ duration: 0.6, ease, delay: 0.3 }}
      >
        {showCart && <CartTab />}
        <a
          href={`https://wa.me/${SHOP.phoneIntl}`}
          target="_blank"
          rel="noreferrer"
          aria-label="Chat with us on WhatsApp"
          className="grid h-[4.5rem] w-[4.5rem] place-items-center rounded-l-2xl bg-[#25d366] text-white shadow-[0_10px_30px_-8px_rgb(0_0_0/0.5)] transition-all duration-300 hover:w-20"
        >
          <MessageCircle size={30} />
        </a>
      </motion.div>

      {/* Phones: small WhatsApp bubble above the bottom nav */}
      <motion.a
        href={`https://wa.me/${SHOP.phoneIntl}`}
        target="_blank"
        rel="noreferrer"
        aria-label="Chat with us on WhatsApp"
        initial={{ scale: 0 }}
        animate={{ scale: 1 }}
        transition={{ type: 'spring', stiffness: 400, damping: 22, delay: 0.5 }}
        className="fixed right-3 bottom-[calc(6.25rem+env(safe-area-inset-bottom))] z-30 grid h-12 w-12 place-items-center rounded-full bg-[#25d366] text-white shadow-[0_10px_25px_-6px_rgb(0_0_0/0.45)] ring-4 ring-bg/70 active:scale-95 lg:hidden"
      >
        <MessageCircle size={24} />
      </motion.a>
      <Flights />
    </>
  )
}

function CartTab() {
  const items = useCart((s) => s.items)
  const count = cartCount(items)
  const total = cartSubtotal(items)
  const open = useCart((s) => s.open)
  const landed = useFly((s) => s.landed)
  const bounce = useAnimationControls()
  const seen = useRef(landed)

  // Bounce each time a picture lands in the cart (not when the tab first appears).
  useEffect(() => {
    if (landed === seen.current) return
    seen.current = landed
    bounce.start({ scale: [1, 1.3, 0.9, 1.08, 1], rotate: [0, -14, 10, -4, 0], transition: { duration: 0.65, ease } })
  }, [landed, bounce])

  return (
    <button
      id={CART_ID}
      type="button"
      onClick={open}
      aria-label={`Open cart, ${count} items, ${formatPrice(total)}`}
      className="group flex w-16 flex-col items-center overflow-hidden rounded-l-2xl bg-ink text-gold-300 shadow-[0_10px_30px_-8px_rgb(0_0_0/0.55)] ring-1 ring-gold-400/40 transition-all duration-300 hover:w-[4.5rem] sm:w-[4.5rem] sm:hover:w-20"
    >
      {/* Basket and item count */}
      <span className="flex w-full flex-col items-center gap-1 bg-gradient-to-br from-gold-300 via-gold-400 to-gold-600 px-1 pt-2.5 pb-2 text-ink">
        <motion.span animate={bounce} className="relative block">
          <ShoppingBasket size={30} />
        </motion.span>
        <AnimatePresence mode="popLayout" initial={false}>
          <motion.span
            key={count}
            initial={{ y: 10, opacity: 0 }}
            animate={{ y: 0, opacity: 1 }}
            exit={{ y: -10, opacity: 0 }}
            transition={{ type: 'spring', stiffness: 500, damping: 26 }}
            className="text-[11px] leading-none font-bold"
          >
            {count} {count === 1 ? 'Item' : 'Items'}
          </motion.span>
        </AnimatePresence>
      </span>
      {/* Total */}
      <span className="w-full px-1 py-1.5 text-center text-[11px] leading-tight font-semibold tabular-nums">
        {formatPrice(total)}
      </span>
    </button>
  )
}

function Flights() {
  const flights = useFly((s) => s.flights)
  return (
    <div aria-hidden className="pointer-events-none fixed inset-0 z-50">
      {flights.map((f) => (
        <Flight key={f.id} flight={f} />
      ))}
    </div>
  )
}

/** One picture travelling from where it was added into the floating cart. */
function Flight({ flight }) {
  const land = useFly((s) => s.land)
  const { from, image, art } = flight
  // Read where the cart is once, when the flight starts.
  const [to] = useState(() => {
    // Whichever cart button is on screen: the desktop tab or the mobile bottom nav.
    const el = [CART_ID, MOBILE_CART_ID]
      .map((id) => document.getElementById(id))
      .find((e) => e && e.getBoundingClientRect().width > 0)
    if (!el) return { x: window.innerWidth - 48, y: window.innerHeight - 110 }
    const r = el.getBoundingClientRect()
    return { x: r.left + r.width / 2, y: r.top + r.height / 2 }
  })

  // Fly a square copy, sized to the shorter side of the picture.
  const size = Math.min(from.w, from.h, 260)
  const startX = from.x + from.w / 2 - size / 2
  const startY = from.y + from.h / 2 - size / 2
  const dx = to.x - (startX + size / 2)
  const dy = to.y - (startY + size / 2)
  // Arc: rise a little first, then curve down into the cart.
  const lift = Math.min(160, Math.abs(dx) * 0.25 + 60)
  const end = 26 / size

  return (
    <motion.div
      className="absolute overflow-hidden rounded-3xl shadow-[0_20px_50px_-10px_rgb(0_0_0/0.6)] ring-2 ring-gold-400/70"
      style={{ left: startX, top: startY, width: size, height: size }}
      initial={{ x: 0, y: 0, scale: 1, opacity: 1, borderRadius: 24 }}
      animate={{
        x: [0, dx * 0.45, dx],
        y: [0, Math.min(0, dy) * 0.35 - lift, dy],
        scale: [1, 0.55, end],
        rotate: [0, -8, 0],
        opacity: [1, 1, 0.4],
        borderRadius: [24, size / 2, size / 2],
      }}
      transition={{ duration: 0.9, times: [0, 0.45, 1], ease: [0.45, 0, 0.2, 1] }}
      onAnimationComplete={() => land(flight.id)}
    >
      <ProductArt image={image} art={art} className="h-full w-full" />
    </motion.div>
  )
}
