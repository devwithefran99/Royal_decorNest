import { useEffect, useState } from 'react'
import { Link, useLocation } from 'react-router'
import { AnimatePresence, motion } from 'framer-motion'
import {
  LuChevronDown as ChevronDown,
  LuMessageCircle as MessageCircle,
  LuMoon as Moon,
  LuPhone as Phone,
  LuShoppingBag as ShoppingBag,
  LuSun as Sun,
  LuUser as User,
  LuX as X,
} from 'react-icons/lu'
import Logo from '../ui/Logo'
import { isActive, useNav } from './navConfig'
import { SHOP } from '../../lib/format'
import { useTheme } from '../../store/themeStore'
import { cartCount, useCart } from '../../store/cartStore'

const ease = [0.22, 1, 0.36, 1]

/** Glassmorphism sidebar (80% of the screen) for phones and tablets. */
export default function MobileSidebar({ open, onClose }) {
  const { pathname } = useLocation()
  const nav = useNav()
  const { dark, toggle } = useTheme()
  const count = cartCount(useCart((s) => s.items))
  const openCart = useCart((s) => s.open)
  const [expanded, setExpanded] = useState(null)

  // Lock page scroll and close on Escape while open.
  useEffect(() => {
    if (!open) return
    window.__lenis?.stop()
    document.body.style.overflow = 'hidden'
    const onKey = (e) => e.key === 'Escape' && onClose()
    window.addEventListener('keydown', onKey)
    return () => {
      window.__lenis?.start()
      document.body.style.overflow = ''
      window.removeEventListener('keydown', onKey)
    }
  }, [open, onClose])

  return (
    <AnimatePresence>
      {open && (
        <div className="fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true" aria-label="Menu">
          {/* Dimmed, blurred page behind */}
          <motion.div
            className="absolute inset-0 bg-black/40 backdrop-blur-[3px]"
            initial={{ opacity: 0 }}
            animate={{ opacity: 1 }}
            exit={{ opacity: 0 }}
            onClick={onClose}
          />

          <motion.aside
            className="absolute top-0 right-0 bottom-0 flex w-[80%] max-w-sm flex-col overflow-hidden rounded-l-[2rem] border-l border-white/15 bg-white/70 shadow-[-20px_0_60px_-10px_rgb(0_0_0/0.45)] backdrop-blur-2xl backdrop-saturate-150 dark:bg-[#141210]/55"
            initial={{ x: '100%' }}
            animate={{ x: 0 }}
            exit={{ x: '100%' }}
            transition={{ duration: 0.55, ease }}
          >
            {/* Gold light inside the glass */}
            <div aria-hidden className="pointer-events-none absolute -top-24 -right-20 h-64 w-64 rounded-full bg-gold-400/30 blur-3xl" />
            <div aria-hidden className="pointer-events-none absolute bottom-10 -left-24 h-56 w-56 rounded-full bg-gold-600/20 blur-3xl" />
            <div aria-hidden className="pointer-events-none absolute inset-y-0 left-0 w-px bg-gradient-to-b from-transparent via-gold-300/70 to-transparent" />

            <div className="relative flex items-center justify-between px-6 pt-5 pb-4">
              <Logo className="[&_img]:h-10" />
              <button
                onClick={onClose}
                aria-label="Close menu"
                className="grid h-10 w-10 place-items-center rounded-full border border-fg/10 bg-fg/5 text-fg transition hover:rotate-90 hover:border-gold-400 hover:text-gold-400"
              >
                <X size={20} />
              </button>
            </div>

            <nav className="relative flex-1 overflow-y-auto px-4 pt-2" aria-label="Mobile">
              <ul className="space-y-1">
                {nav.map((item, i) => {
                  const active = isActive(item, pathname)
                  const isOpen = expanded === item.label
                  return (
                    <motion.li
                      key={item.label}
                      initial={{ opacity: 0, x: 40 }}
                      animate={{ opacity: 1, x: 0 }}
                      transition={{ delay: 0.12 + i * 0.06, duration: 0.5, ease }}
                    >
                      {item.children ? (
                        <>
                          <button
                            onClick={() => setExpanded(isOpen ? null : item.label)}
                            aria-expanded={isOpen}
                            className={`flex w-full items-center justify-between rounded-2xl px-4 py-3.5 font-display text-2xl transition ${
                              active ? 'text-gold-600 dark:text-gold-300' : 'text-fg hover:bg-fg/5'
                            }`}
                          >
                            {item.label}
                            <ChevronDown size={18} className={`transition-transform duration-300 ${isOpen ? 'rotate-180 text-gold-400' : ''}`} />
                          </button>
                          <AnimatePresence initial={false}>
                            {isOpen && (
                              <motion.ul
                                initial={{ height: 0, opacity: 0 }}
                                animate={{ height: 'auto', opacity: 1 }}
                                exit={{ height: 0, opacity: 0 }}
                                transition={{ duration: 0.35, ease }}
                                className="ml-4 overflow-hidden border-l border-gold-400/40"
                              >
                                {item.children.map((c) => (
                                  <li key={c.to + c.label}>
                                    <Link
                                      to={c.to}
                                      onClick={onClose}
                                      className={`block py-2.5 pl-5 text-[15px] transition ${
                                        pathname === c.to ? 'text-gold-600 dark:text-gold-300' : 'text-fg/75 hover:text-gold-400'
                                      }`}
                                    >
                                      {c.label}
                                    </Link>
                                  </li>
                                ))}
                              </motion.ul>
                            )}
                          </AnimatePresence>
                        </>
                      ) : (
                        <Link
                          to={item.to}
                          onClick={onClose}
                          className={`relative flex items-center rounded-2xl px-4 py-3.5 font-display text-2xl transition ${
                            active ? 'bg-gold-400/15 text-gold-600 dark:text-gold-300' : 'text-fg hover:bg-fg/5'
                          }`}
                        >
                          {active && <span className="absolute top-1/2 left-0 h-6 w-1 -translate-y-1/2 rounded-full bg-gold-400" />}
                          {item.label}
                        </Link>
                      )}
                    </motion.li>
                  )
                })}
              </ul>

              {/* Quick actions */}
              <motion.div
                className="mt-6 grid grid-cols-3 gap-2 px-1"
                initial={{ opacity: 0, y: 16 }}
                animate={{ opacity: 1, y: 0 }}
                transition={{ delay: 0.5, ease }}
              >
                <QuickAction
                  icon={<ShoppingBag size={18} />}
                  label={count ? `Cart (${count})` : 'Cart'}
                  onClick={() => {
                    onClose()
                    openCart()
                  }}
                />
                <QuickAction icon={<User size={18} />} label="Account" to="/account" onClick={onClose} />
                <QuickAction icon={dark ? <Sun size={18} /> : <Moon size={18} />} label={dark ? 'Day' : 'Night'} onClick={toggle} />
              </motion.div>
            </nav>

            <motion.div
              className="relative space-y-3 border-t border-fg/10 px-6 py-5"
              initial={{ opacity: 0 }}
              animate={{ opacity: 1 }}
              transition={{ delay: 0.6 }}
            >
              <a href={`tel:+${SHOP.phoneIntl}`} className="flex items-center gap-3 text-sm text-fg/80 hover:text-gold-400">
                <Phone size={16} className="text-gold-400" /> {SHOP.phone}
              </a>
              <a
                href={`https://wa.me/${SHOP.phoneIntl}`}
                target="_blank"
                rel="noreferrer"
                className="flex items-center justify-center gap-2 rounded-full bg-gradient-to-r from-gold-500 via-gold-300 to-gold-500 py-3 text-sm font-semibold text-ink"
              >
                <MessageCircle size={16} /> Order on WhatsApp
              </a>
            </motion.div>
          </motion.aside>
        </div>
      )}
    </AnimatePresence>
  )
}

function QuickAction({ icon, label, to, onClick }) {
  const cls =
    'flex flex-col items-center gap-1.5 rounded-2xl border border-fg/10 bg-fg/5 py-3 text-xs text-fg/80 transition hover:border-gold-400/60 hover:text-gold-600 dark:hover:text-gold-400'
  return to ? (
    <Link to={to} onClick={onClick} className={cls}>
      {icon}
      {label}
    </Link>
  ) : (
    <button onClick={onClick} className={cls}>
      {icon}
      {label}
    </button>
  )
}
