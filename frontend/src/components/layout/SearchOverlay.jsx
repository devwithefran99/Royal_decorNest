import { useEffect, useMemo, useState } from 'react'
import { Link, useNavigate } from 'react-router'
import { AnimatePresence, motion } from 'framer-motion'
import { LuArrowRight as ArrowRight, LuSearch as Search, LuX as X } from 'react-icons/lu'
import ProductArt from '../ui/ProductArt'
import { finalPrice, getCategories, listProducts } from '../../api/catalog'
import { formatPrice } from '../../lib/format'
import { useCatalogReady } from '../../lib/shopData'
import CatalogError from '../../features/catalog/CatalogError'

const SUGGESTIONS = ['Vase', 'Jar set', 'Candle', 'Lamp', 'Gift hamper']
const MAX_RESULTS = 5

/**
 * Full-screen search, opened from the header and the mobile bottom nav.
 * Shows matching products while typing; Enter (or "See all") opens /shop?q=.
 */
export default function SearchOverlay({ open, onClose }) {
  const navigate = useNavigate()
  const [q, setQ] = useState('')
  const term = q.trim()
  const ready = useCatalogReady()

  const results = useMemo(() => (term ? listProducts({ q: term }) : []), [term, ready]) // eslint-disable-line react-hooks/exhaustive-deps

  useEffect(() => {
    if (!open) return
    const onKey = (e) => e.key === 'Escape' && onClose()
    window.addEventListener('keydown', onKey)
    // Keep the page behind still while searching.
    document.documentElement.style.overflow = 'hidden'
    window.__lenis?.stop()
    return () => {
      window.removeEventListener('keydown', onKey)
      document.documentElement.style.overflow = ''
      window.__lenis?.start()
    }
  }, [open, onClose])

  function close() {
    setQ('')
    onClose()
  }

  function showAll(value = term) {
    if (!value) return
    navigate(`/shop?q=${encodeURIComponent(value)}`)
    close()
  }

  return (
    <AnimatePresence>
      {open && (
        <motion.div
          role="dialog"
          aria-modal="true"
          aria-label="Search"
          className="fixed inset-0 z-50 overflow-y-auto bg-bg/90 backdrop-blur-xl"
          initial={{ opacity: 0 }}
          animate={{ opacity: 1 }}
          exit={{ opacity: 0 }}
          onClick={close}
        >
          <motion.div
            onClick={(e) => e.stopPropagation()}
            className="container-x pt-8 pb-16 sm:pt-32"
            initial={{ y: -20 }}
            animate={{ y: 0 }}
          >
            <form
              role="search"
              onSubmit={(e) => {
                e.preventDefault()
                showAll()
              }}
            >
              <p className="eyebrow mb-4">Search the collection</p>
              <div className="flex items-center gap-3 border-b-2 border-gold-400 pb-3 sm:gap-4">
                <Search size={24} className="shrink-0 text-gold-400" />
                <input
                  autoFocus
                  type="search"
                  enterKeyHint="search"
                  value={q}
                  onChange={(e) => setQ(e.target.value)}
                  placeholder="Vase, jar set, gift hamper…"
                  aria-label="Search products"
                  className="w-full min-w-0 bg-transparent font-display text-2xl text-fg outline-none placeholder:text-muted sm:text-4xl [&::-webkit-search-cancel-button]:hidden"
                />
                <button type="button" onClick={close} aria-label="Close search" className="grid h-10 w-10 shrink-0 place-items-center rounded-full transition hover:bg-fg/8">
                  <X size={24} />
                </button>
              </div>
            </form>

            {!term && (
              <div className="mt-8 space-y-7">
                <Chips title="Popular searches" items={SUGGESTIONS.map((s) => ({ label: s, onClick: () => setQ(s) }))} />
                <Chips
                  title="Browse collections"
                  items={getCategories().map((c) => ({ label: c.name, to: `/category/${c.slug}`, onClick: close }))}
                />
              </div>
            )}

            {term && (
              <div className="mt-6">
                {!ready ? (
                  <CatalogError />
                ) : results.length === 0 ? (
                  <p className="py-10 text-center text-muted">
                    No products found for “<span className="text-fg">{term}</span>”. Try another word.
                  </p>
                ) : (
                  <>
                    <ul className="divide-y divide-line">
                      {results.slice(0, MAX_RESULTS).map((p) => (
                        <li key={p.slug}>
                          <Link to={`/products/${p.slug}`} onClick={close} className="group flex items-center gap-4 py-3">
                            <span className="h-16 w-14 shrink-0 overflow-hidden rounded-xl border border-line">
                              <ProductArt image={p.image} art={p.art} label={p.name} className="h-full w-full" />
                            </span>
                            <span className="min-w-0 flex-1">
                              <span className="block truncate font-medium text-fg group-hover:text-gold-600 dark:group-hover:text-gold-300">{p.name}</span>
                              <span className="mt-0.5 block truncate text-xs text-muted">{p.short}</span>
                            </span>
                            <span className="shrink-0 text-sm font-semibold tabular-nums">{formatPrice(finalPrice(p))}</span>
                          </Link>
                        </li>
                      ))}
                    </ul>
                    <button
                      type="button"
                      onClick={() => showAll()}
                      className="mt-5 flex w-full items-center justify-center gap-2 rounded-full border border-gold-400/50 py-3 text-sm font-semibold text-gold-600 transition hover:bg-gold-400/10 dark:text-gold-300"
                    >
                      See all {results.length} results <ArrowRight size={16} />
                    </button>
                  </>
                )}
              </div>
            )}
          </motion.div>
        </motion.div>
      )}
    </AnimatePresence>
  )
}

function Chips({ title, items }) {
  const chip = 'rounded-full border border-line bg-surface px-4 py-2 text-sm text-fg/85 transition hover:border-gold-400 hover:text-gold-600 dark:hover:text-gold-300'
  return (
    <div>
      <p className="mb-3 text-xs font-semibold tracking-[0.2em] text-muted uppercase">{title}</p>
      <div className="flex flex-wrap gap-2">
        {items.map((it) =>
          it.to ? (
            <Link key={it.label} to={it.to} onClick={it.onClick} className={chip}>
              {it.label}
            </Link>
          ) : (
            <button key={it.label} type="button" onClick={it.onClick} className={chip}>
              {it.label}
            </button>
          ),
        )}
      </div>
    </div>
  )
}
