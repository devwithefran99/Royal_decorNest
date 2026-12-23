import { useState } from 'react'
import { NavLink, useLocation } from 'react-router'
import { AnimatePresence, motion } from 'framer-motion'
import {
  LuHouse as Home,
  LuSearch as Search,
  LuShoppingBag as ShoppingBag,
  LuStore as Store,
  LuUser as User,
} from 'react-icons/lu'
import SearchOverlay from './SearchOverlay'
import { cartCount, useCart } from '../../store/cartStore'
import { MOBILE_CART_ID, useFly } from '../../store/flyStore'

const spring = { type: 'spring', stiffness: 420, damping: 32 }

/**
 * Mobile-only tab bar fixed to the bottom of the screen (hidden from `lg` up,
 * where the desktop navbar takes over). The raised gold button in the middle
 * opens the search. Always stays on screen, except on a product's page, where
 * "Buy now" and "Add to cart" take its place (see pages/ProductDetail.jsx).
 */
export default function BottomNav() {
  const { pathname } = useLocation()
  const [search, setSearch] = useState(false)
  const count = cartCount(useCart((s) => s.items))
  const openCart = useCart((s) => s.open)
  const landed = useFly((s) => s.landed) // bounce the cart icon when a product lands in it

  const onShop = pathname.startsWith('/shop') || pathname.startsWith('/category') || pathname.startsWith('/products')

  return (
    <>
      <nav
        aria-label="Mobile"
        className="fixed inset-x-0 bottom-0 z-30 px-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] lg:hidden"
      >
        <div className="relative mx-auto max-w-md">
          <ul className="grid grid-cols-5 items-end rounded-[1.75rem] border border-fg/10 bg-bg/75 px-1.5 py-1.5 shadow-[0_18px_50px_-12px_rgb(0_0_0/0.45)] backdrop-blur-2xl backdrop-saturate-150">
            <Tab to="/" label="Home" icon={Home} active={pathname === '/'} />
            <Tab to="/shop" label="Shop" icon={Store} active={onShop} />

            {/* Raised search button */}
            <li className="flex justify-center">
              <button
                type="button"
                onClick={() => setSearch(true)}
                aria-label="Search products"
                className="group relative -mt-11 flex flex-col items-center pb-2"
              >
                <span className="absolute top-0 h-[4.25rem] w-[4.25rem] rounded-full bg-gold-400/30 blur-xl transition group-active:bg-gold-400/50" />
                <motion.span
                  whileTap={{ scale: 0.9 }}
                  className="relative grid h-[4.25rem] w-[4.25rem] place-items-center rounded-full bg-gradient-to-br from-gold-300 via-gold-400 to-gold-600 text-ink shadow-[0_10px_25px_-6px_rgb(229_181_46/0.7)] ring-[5px] ring-bg"
                >
                  <Search size={26} strokeWidth={2.4} />
                </motion.span>
                <span className="mt-1 text-[10.5px] font-semibold tracking-wide text-gold-600 dark:text-gold-300">Search</span>
              </button>
            </li>

            <li>
              <button id={MOBILE_CART_ID} type="button" onClick={openCart} aria-label={`Cart, ${count} items`} className={tabClass(false)}>
                <motion.span key={landed} initial={landed ? { scale: 1.35, rotate: -12 } : false} animate={{ scale: 1, rotate: 0 }} transition={{ type: 'spring', stiffness: 500, damping: 14 }} className="relative">
                  <ShoppingBag size={22} />
                  <AnimatePresence>
                    {count > 0 && (
                      <motion.span
                        key={count}
                        initial={{ scale: 0.3 }}
                        animate={{ scale: 1 }}
                        exit={{ scale: 0 }}
                        className="absolute -top-1.5 -right-2.5 grid h-[18px] min-w-[18px] place-items-center rounded-full bg-gold-400 px-1 text-[10px] font-bold text-ink shadow ring-2 ring-bg"
                      >
                        {count > 99 ? '99+' : count}
                      </motion.span>
                    )}
                  </AnimatePresence>
                </motion.span>
                <span>Cart</span>
              </button>
            </li>
            <Tab to="/account" label="Account" icon={User} active={pathname.startsWith('/account')} />
          </ul>
        </div>
      </nav>

      <SearchOverlay open={search} onClose={() => setSearch(false)} />
    </>
  )
}

const tabClass = (active) =>
  `relative flex w-full flex-col items-center gap-1 rounded-2xl py-2 text-[10.5px] font-medium tracking-wide transition-colors ${
    active ? 'text-gold-600 dark:text-gold-300' : 'text-fg/65 active:text-fg'
  }`

function Tab({ to, label, icon: Icon, active }) {
  return (
    <li>
      <NavLink to={to} aria-current={active ? 'page' : undefined} className={tabClass(active)}>
        {active && <motion.span layoutId="bottom-nav-active" className="absolute inset-0 rounded-2xl bg-gold-400/12" transition={spring} />}
        <motion.span animate={{ y: active ? -1 : 0, scale: active ? 1.08 : 1 }} transition={spring} className="relative">
          <Icon size={22} strokeWidth={active ? 2.4 : 2} />
        </motion.span>
        <span className="relative">{label}</span>
        {active && <motion.span layoutId="bottom-nav-dot" className="absolute bottom-0.5 h-1 w-1 rounded-full bg-gold-400" transition={spring} />}
      </NavLink>
    </li>
  )
}
