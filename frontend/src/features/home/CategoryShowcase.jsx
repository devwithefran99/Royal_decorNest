import { useEffect, useLayoutEffect, useRef, useState } from 'react'
import { Link } from 'react-router'
import { motion, useAnimationFrame, useMotionValue, useReducedMotion } from 'framer-motion'
import { LuCookingPot as CookingPot, LuGift as Gift, LuLamp as Lamp, LuSparkles as Sparkles } from 'react-icons/lu'
import { SectionHeading } from './HomeSections'
import { countProducts, getCategories } from '../../api/catalog'
import { useCatalogReady } from '../../lib/shopData'

// Pixels per second the cards move to the right.
const SPEED = 45

// Icon for each category; a new category without one gets Sparkles.
const ICONS = {
  'home-decor': Lamp,
  kitchen: CookingPot,
  gifts: Gift,
}

/**
 * Home page categories: small cards (icon, then name) that slide slowly from left
 * to right in an endless loop. The row stops under the mouse or a finger and can
 * be dragged either way. Subcategories live on the Shop page, not here.
 */
export default function CategoryShowcase() {
  useCatalogReady() // counts appear after a retry
  const cats = getCategories()
  const reduce = useReducedMotion()

  return (
    <section className="pt-8 pb-4 sm:py-16 lg:py-24">
      <div className="container-x hidden justify-center text-center [&>div]:justify-center [&>div]:mb-6 sm:flex sm:[&>div]:mb-12">
        <SectionHeading eyebrow="Collections" title={<>Shop by <span className="text-gold-shine">category</span></>} />
      </div>

      {reduce ? (
        // Reduced motion: cards stay still, centred, and wrap onto new lines.
        <div className="container-x flex flex-wrap justify-center gap-5 sm:gap-6">
          {cats.map((c, i) => (
            <CategoryCard key={c.slug} cat={c} index={i} />
          ))}
        </div>
      ) : (
        <SlidingRow cats={cats} />
      )}
    </section>
  )
}

function SlidingRow({ cats }) {
  const viewRef = useRef(null)
  const setRef = useRef(null)
  const x = useMotionValue(0)
  const [setWidth, setSetWidth] = useState(0)
  const [copies, setCopies] = useState(2)
  const paused = useRef(false)
  const dragged = useRef(false)

  // Measure one set of cards, and repeat the set enough times to always fill the screen.
  useLayoutEffect(() => {
    const measure = () => {
      const w = setRef.current?.offsetWidth ?? 0
      const view = viewRef.current?.offsetWidth ?? 0
      if (!w) return
      setSetWidth(w)
      setCopies(Math.max(2, Math.ceil(view / w) + 1))
    }
    measure()
    const ro = new ResizeObserver(measure)
    ro.observe(viewRef.current)
    ro.observe(setRef.current)
    return () => ro.disconnect()
  }, [cats.length])

  // Keep x between -setWidth and 0, so the loop has no visible jump.
  const wrap = (v) => (setWidth ? ((v % setWidth) - setWidth) % setWidth : v)

  useAnimationFrame((_, delta) => {
    if (paused.current || !setWidth) return
    x.set(wrap(x.get() + (SPEED * delta) / 1000))
  })

  useEffect(() => {
    const onVis = () => (paused.current = document.hidden)
    document.addEventListener('visibilitychange', onVis)
    return () => document.removeEventListener('visibilitychange', onVis)
  }, [])

  return (
    <div
      ref={viewRef}
      className="mx-auto max-w-7xl overflow-hidden py-4 [mask-image:linear-gradient(to_right,transparent,black_8%,black_92%,transparent)]"
    >
      <motion.div
        className="flex w-max cursor-grab active:cursor-grabbing"
        style={{ x, touchAction: 'pan-y' }}
        onHoverStart={() => (paused.current = true)}
        onHoverEnd={() => (paused.current = false)}
        onFocus={() => (paused.current = true)}
        onBlur={() => (paused.current = false)}
        onPanStart={() => {
          paused.current = true
          dragged.current = true
        }}
        onPan={(_, info) => x.set(wrap(x.get() + info.delta.x))}
        onPanEnd={(e) => {
          // Touch has no hover, so start moving again after a drag with a finger.
          if (e.pointerType !== 'mouse') paused.current = false
          setTimeout(() => (dragged.current = false), 0)
        }}
        onClickCapture={(e) => {
          // A drag should not open the card it ended on.
          if (dragged.current) {
            e.preventDefault()
            e.stopPropagation()
          }
        }}
      >
        {Array.from({ length: copies }, (_, copy) => (
          <div
            key={copy}
            ref={copy === 0 ? setRef : undefined}
            aria-hidden={copy > 0 || undefined}
            className="flex shrink-0 gap-5 pr-5 sm:gap-6 sm:pr-6"
          >
            {cats.map((c, i) => (
              <CategoryCard key={c.slug} cat={c} index={i} hidden={copy > 0} />
            ))}
          </div>
        ))}
      </motion.div>
    </div>
  )
}

function CategoryCard({ cat, index, hidden = false }) {
  const reduce = useReducedMotion()
  const count = countProducts({ category: cat.slug })
  const Icon = ICONS[cat.slug] ?? Sparkles

  return (
    <motion.div
      className="w-32 shrink-0 sm:w-40"
      initial={reduce ? false : { opacity: 0, y: 30 }}
      whileInView={{ opacity: 1, y: 0 }}
      viewport={{ once: true }}
      transition={{ duration: 0.6, delay: index * 0.1, ease: [0.22, 1, 0.36, 1] }}
    >
      <Link
        to={`/category/${cat.slug}`}
        tabIndex={hidden ? -1 : undefined}
        draggable={false}
        className="group flex h-full flex-col items-center rounded-2xl border border-line bg-surface px-3 py-5 text-center transition-all duration-500 hover:-translate-y-1 hover:border-gold-400/60 hover:shadow-[0_18px_40px_-20px_rgb(229_181_46/0.55)]"
      >
        <motion.span
          className="grid h-14 w-14 place-items-center rounded-full bg-gold-400/10 text-gold-400 ring-1 ring-gold-400/25 transition-colors duration-500 group-hover:bg-gold-400 group-hover:text-ink sm:h-16 sm:w-16"
          animate={reduce ? undefined : { y: [0, -4, 0] }}
          transition={{ repeat: Infinity, duration: 3 + index * 0.4, ease: 'easeInOut' }}
        >
          <Icon size={28} className="transition-transform duration-500 group-hover:scale-110 group-hover:-rotate-6" />
        </motion.span>
        <p className="mt-3 font-display text-sm leading-tight transition-colors group-hover:text-gold-400 sm:text-base">{cat.name}</p>
        <p className="mt-1 text-[11px] text-muted">{count} products</p>
      </Link>
    </motion.div>
  )
}
