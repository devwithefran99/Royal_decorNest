import { useEffect, useRef, useState } from 'react'
import { Link, NavLink, useLocation } from 'react-router'
import { AnimatePresence, motion } from 'framer-motion'
import {
  LuArrowUpRight as ArrowUpRight,
  LuChevronDown as ChevronDown,
  LuMoon as Moon,
  LuSearch as Search,
  LuShoppingBag as ShoppingBag,
  LuSun as Sun,
  LuTruck as Truck,
  LuUser as User,
} from 'react-icons/lu'
import Logo from '../ui/Logo'
import ProductArt from '../ui/ProductArt'
import MobileSidebar from './MobileSidebar'
import SearchOverlay from './SearchOverlay'
import { isActive, useNav } from './navConfig'
import { getCategory } from '../../api/catalog'
import { useTheme } from '../../store/themeStore'
import { cartCount, useCart } from '../../store/cartStore'
import { initials, useAuth } from '../../store/authStore'
import { MOBILE_CART_ID } from '../../store/flyStore'
import { useOnProductPage } from '../../lib/useOnProductPage'

const ease = [0.22, 1, 0.36, 1]

export default function Header() {
  const { pathname } = useLocation()
  const nav = useNav()
  const [scrolled, setScrolled] = useState(false)
  const [menu, setMenu] = useState(false)
  const [search, setSearch] = useState(false)
  const [hovered, setHovered] = useState(null)
  const { dark, toggle } = useTheme()
  const count = cartCount(useCart((s) => s.items))
  const openCart = useCart((s) => s.open)
  const customer = useAuth((s) => s.customer)
  const onProductPage = useOnProductPage()

  useEffect(() => {
    const onScroll = () => setScrolled(window.scrollY > 24)
    onScroll()
    window.addEventListener('scroll', onScroll, { passive: true })
    return () => window.removeEventListener('scroll', onScroll)
  }, [])

  // Close menus when the page changes.
  useEffect(() => {
    setMenu(false)
    setHovered(null)
  }, [pathname])

  const iconBtn =
    'relative grid h-10 w-10 place-items-center rounded-full text-fg transition hover:bg-fg/8 hover:text-gold-400'

  return (
    <header className="fixed inset-x-0 top-0 z-40">
      <div className={`transition-all duration-500 ${scrolled ? 'px-3 pt-3 sm:px-5' : 'px-0 pt-0'}`}>
        <div
          className={`mx-auto flex items-center justify-between gap-2 transition-all duration-500 sm:gap-4 ${
            scrolled
              ? 'max-w-7xl rounded-full border border-fg/10 bg-bg/60 py-2 pr-2 pl-5 shadow-[0_10px_40px_-12px_rgb(0_0_0/0.45)] backdrop-blur-2xl backdrop-saturate-150 sm:pl-6'
              : 'container-x border-b border-transparent py-4'
          }`}
        >
          <Logo className={`transition-transform duration-500 ${scrolled ? 'scale-90' : ''} origin-left`} />

          {/* Desktop menu */}
          <nav className="hidden lg:block" aria-label="Main" onMouseLeave={() => setHovered(null)}>
            <ul className="flex items-center gap-1 rounded-full border border-fg/10 bg-fg/[0.03] p-1 backdrop-blur-md">
              {nav.map((item) => (
                <DesktopItem
                  key={item.label}
                  item={item}
                  active={isActive(item, pathname)}
                  hovered={hovered === item.label}
                  onHover={() => setHovered(item.label)}
                  onClose={() => setHovered(null)}
                />
              ))}
            </ul>
          </nav>

          {/* Below lg, search is in the bottom bar (BottomNav) and order tracking in the menu (MobileSidebar).
              The cart has its own tab at the side of the screen (FlyToCart) or is in the bottom bar. */}
          <div className="flex shrink-0 items-center gap-0.5">
            <button className={`${iconBtn} max-lg:hidden`} onClick={() => setSearch(true)} aria-label="Search">
              <Search size={19} />
            </button>
            <button className={iconBtn} onClick={toggle} aria-label={dark ? 'Switch to day mode' : 'Switch to night mode'}>
              <AnimatePresence mode="wait" initial={false}>
                <motion.span
                  key={dark ? 'sun' : 'moon'}
                  initial={{ rotate: -90, opacity: 0, scale: 0.6 }}
                  animate={{ rotate: 0, opacity: 1, scale: 1 }}
                  exit={{ rotate: 90, opacity: 0, scale: 0.6 }}
                  transition={{ duration: 0.3 }}
                >
                  {dark ? <Sun size={19} /> : <Moon size={19} />}
                </motion.span>
              </AnimatePresence>
            </button>

            <NavLink to="/track" className={({ isActive }) => `${iconBtn} max-lg:hidden ${isActive ? 'text-gold-600! dark:text-gold-400!' : ''}`} aria-label="Track order" title="Track order">
              <Truck size={20} />
            </NavLink>

            <NavLink to="/account" className={`${iconBtn} hidden sm:grid`} aria-label={customer ? `My account, ${customer.name}` : 'My account'}>
              {customer ? (
                <span className="grid h-7 w-7 place-items-center rounded-full bg-gold-400 text-[11px] font-semibold text-ink">{initials(customer.name)}</span>
              ) : (
                <User size={19} />
              )}
            </NavLink>
            {/* Phones have no bottom bar on product pages: the cart shows here and added products fly to it */}
            {onProductPage && (
              <button
                id={MOBILE_CART_ID}
                className={`${iconBtn} lg:hidden`}
                onClick={openCart}
                aria-label={`Cart, ${count} items`}
              >
                <ShoppingBag size={19} />
                {count > 0 && (
                  <motion.span
                    key={count}
                    initial={{ scale: 0.3 }}
                    animate={{ scale: 1 }}
                    className="absolute top-0.5 right-0.5 grid h-[18px] min-w-[18px] place-items-center rounded-full bg-gold-400 px-1 text-[10px] font-bold text-ink shadow"
                  >
                    {count}
                  </motion.span>
                )}
              </button>
            )}
            <Hamburger open={menu} onClick={() => setMenu(true)} />
          </div>
        </div>
      </div>

      <MobileSidebar open={menu} onClose={() => setMenu(false)} />
      <SearchOverlay open={search} onClose={() => setSearch(false)} />
    </header>
  )
}

function DesktopItem({ item, active, hovered, onHover, onClose }) {
  const ref = useRef(null)
  const base = `relative z-10 flex items-center gap-1 rounded-full px-4 py-2 text-[13px] font-medium tracking-wide transition-colors duration-300 ${
    active ? 'text-ink' : 'text-fg/80 hover:text-fg'
  }`

  return (
    <li ref={ref} className="relative" onMouseEnter={onHover}>
      {/* Gold pill under the current page */}
      {active && <motion.span layoutId="nav-active" className="absolute inset-0 rounded-full bg-gradient-to-r from-gold-400 to-gold-300 shadow-[0_4px_20px_-4px_rgb(229_181_46/0.6)]" transition={{ type: 'spring', stiffness: 380, damping: 32 }} />}
      {/* Soft pill that follows the mouse */}
      {hovered && !active && <motion.span layoutId="nav-hover" className="absolute inset-0 rounded-full bg-fg/8" transition={{ type: 'spring', stiffness: 380, damping: 32 }} />}

      {item.children ? (
        <button className={base} aria-expanded={hovered} aria-haspopup="true" onFocus={onHover} onClick={onHover}>
          {item.label}
          <ChevronDown size={14} className={`transition-transform duration-300 ${hovered ? 'rotate-180' : ''}`} />
        </button>
      ) : (
        <Link to={item.to} className={base} onFocus={onHover}>
          {item.label}
        </Link>
      )}

      <AnimatePresence>
        {item.children && hovered && (
          <motion.div
            initial={{ opacity: 0, y: 12, scale: 0.97 }}
            animate={{ opacity: 1, y: 0, scale: 1 }}
            exit={{ opacity: 0, y: 8, scale: 0.98 }}
            transition={{ duration: 0.25, ease }}
            className="absolute top-full left-1/2 z-20 -translate-x-1/2 pt-4"
          >
            {item.label === 'Shop' ? <ShopMenu items={item.children} onClose={onClose} /> : <ListMenu items={item.children} onClose={onClose} />}
          </motion.div>
        )}
      </AnimatePresence>
    </li>
  )
}

const panel =
  'overflow-hidden rounded-3xl border border-fg/10 bg-surface/95 shadow-[0_30px_80px_-20px_rgb(0_0_0/0.5)] backdrop-blur-2xl backdrop-saturate-150'

function ShopMenu({ items, onClose }) {
  const gifts = getCategory('gifts') // can be hidden in the admin
  return (
    <div className={`${panel} grid gap-2 p-3 ${gifts ? 'w-[40rem] grid-cols-[1fr_14rem]' : 'w-[26rem]'}`}>
      <ul data-lenis-prevent className="grid max-h-[70vh] content-start gap-1 overflow-y-auto">
        {items.map((c) => (
          <li key={c.to}>
            <Link to={c.to} onClick={onClose} className="group flex items-center justify-between rounded-2xl px-4 py-3 transition hover:bg-gold-400/10">
              <span>
                <span className="block text-sm font-semibold text-fg group-hover:text-gold-600 dark:group-hover:text-gold-300">{c.label}</span>
                <span className="mt-0.5 block text-xs text-muted">{c.desc}</span>
              </span>
              <ArrowUpRight size={16} className="text-muted transition group-hover:rotate-45 group-hover:text-gold-400" />
            </Link>
          </li>
        ))}
      </ul>
      {gifts && (
        <Link to="/category/gifts" onClick={onClose} className="group relative overflow-hidden rounded-2xl">
          <ProductArt art={{ shape: 'gift', palette: 'rose' }} className="h-full w-full transition-transform duration-700 group-hover:scale-110" label="Gift collection" />
          <div className="absolute inset-0 bg-gradient-to-t from-black/80 to-transparent" />
          <div className="absolute inset-x-0 bottom-0 p-4 text-white">
            <p className="text-[10px] tracking-[0.25em] text-gold-200 uppercase">Featured</p>
            <p className="mt-1 font-display text-lg leading-tight">The Gift Edit</p>
          </div>
        </Link>
      )}
    </div>
  )
}

function ListMenu({ items, onClose }) {
  return (
    <ul className={`${panel} w-56 p-2`}>
      {items.map((c) => (
        <li key={c.to}>
          <Link to={c.to} onClick={onClose} className="block rounded-xl px-4 py-2.5 text-sm text-fg/85 transition hover:bg-gold-400/10 hover:pl-5 hover:text-gold-600 dark:hover:text-gold-300">
            {c.label}
          </Link>
        </li>
      ))}
    </ul>
  )
}

function Hamburger({ open, onClick }) {
  return (
    <button
      onClick={onClick}
      aria-label="Open menu"
      aria-expanded={open}
      className="group ml-1 grid h-11 w-11 place-items-center rounded-full border border-fg/15 bg-fg/5 backdrop-blur-md transition hover:border-gold-400 lg:hidden"
    >
      <span className="flex w-5 flex-col items-end gap-[5px]">
        <span className="h-[2px] w-5 rounded-full bg-fg transition-all duration-300 group-hover:bg-gold-400" />
        <span className="h-[2px] w-3.5 rounded-full bg-gold-400 transition-all duration-300 group-hover:w-5" />
        <span className="h-[2px] w-4 rounded-full bg-fg transition-all duration-300 group-hover:w-5 group-hover:bg-gold-400" />
      </span>
    </button>
  )
}
