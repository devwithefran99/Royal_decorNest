import { useEffect, useRef, useState } from 'react'
import { Link } from 'react-router'
import { AnimatePresence, motion, useInView, useReducedMotion } from 'framer-motion'
import {
  ArrowRight,
  ArrowUpRight,
  Blender,
  BriefcaseBusiness,
  Candy,
  CookingPot,
  Flame,
  Flower2,
  Frame,
  Gem,
  Gift,
  Heart,
  LampDesk,
  Soup,
  Sparkles,
  Utensils,
} from 'lucide-react'
import ProductArt from '../../components/ui/ProductArt'
import { SectionHeading } from './HomeSections'
import { getCategories, listProducts } from '../../api/catalog'

const ROTATE_MS = 6000
const ease = [0.22, 1, 0.36, 1]

// Icon for each subcategory slug; anything missing falls back to Sparkles.
const ICONS = {
  'table-lamp': LampDesk,
  'candle-stand': Flame,
  vase: Flower2,
  'wall-decor': Frame,
  showpiece: Gem,
  cooker: CookingPot,
  spoon: Utensils,
  blender: Blender,
  'masala-jar': Candy,
  serveware: Soup,
  'gift-hamper': Gift,
  'scented-candle': Flame,
  'couple-gift': Heart,
  'home-gift': Sparkles,
  'corporate-gift': BriefcaseBusiness,
}

export default function CategoryShowcase() {
  const cats = getCategories()
  const reduce = useReducedMotion()
  const ref = useRef(null)
  const inView = useInView(ref, { margin: '-20% 0px' })
  const [index, setIndex] = useState(0)
  const [auto, setAuto] = useState(true) // stops once the visitor picks a category
  const [hover, setHover] = useState(false)

  const running = auto && inView && !hover && !reduce
  useEffect(() => {
    if (!running) return
    const id = setTimeout(() => setIndex((i) => (i + 1) % cats.length), ROTATE_MS)
    return () => clearTimeout(id)
  }, [index, running, cats.length])

  function pick(i) {
    setAuto(false)
    setIndex(i)
  }

  const cat = cats[index]
  const count = listProducts({ category: cat.slug }).length

  return (
    <section ref={ref} className="container-x py-28">
      <SectionHeading eyebrow="Collections" title={<>Shop by <span className="text-gold-shine">category</span></>} />

      <div
        className="grid gap-6 lg:grid-cols-[20rem_1fr] lg:gap-8"
        onPointerEnter={() => setHover(true)}
        onPointerLeave={() => setHover(false)}
      >
        {/* Category tabs: a scrolling row on mobile, a list on desktop */}
        <div role="tablist" aria-label="Categories" className="-mx-5 flex gap-3 overflow-x-auto px-5 pb-1 sm:-mx-8 sm:px-8 lg:mx-0 lg:flex-col lg:overflow-visible lg:px-0">
          {cats.map((c, i) => {
            const on = i === index
            return (
              <button
                key={c.slug}
                role="tab"
                aria-selected={on}
                type="button"
                onClick={() => pick(i)}
                className={`relative shrink-0 overflow-hidden rounded-2xl border px-5 py-4 text-left transition-colors lg:rounded-3xl lg:px-6 lg:py-6 ${
                  on ? 'border-gold-400/60' : 'border-line hover:border-gold-400/40'
                }`}
              >
                {on && (
                  <motion.span
                    layoutId="cat-active"
                    className="absolute inset-0 bg-gradient-to-br from-gold-400/20 via-gold-400/5 to-transparent"
                    transition={{ type: 'spring', stiffness: 300, damping: 30 }}
                  />
                )}
                <span className="relative flex items-center gap-4">
                  <span className={`text-xs font-semibold tracking-[0.2em] ${on ? 'text-gold-400' : 'text-muted'}`}>0{i + 1}</span>
                  <span>
                    <span className="block font-display text-lg whitespace-nowrap lg:text-2xl">{c.name}</span>
                    <span className="mt-1 hidden text-sm text-muted lg:block">{c.tagline}</span>
                  </span>
                  <ArrowRight
                    size={18}
                    className={`ml-auto hidden transition-all duration-500 lg:block ${on ? 'translate-x-0 text-gold-400 opacity-100' : '-translate-x-2 opacity-0'}`}
                  />
                </span>
                {/* Progress line while auto-rotating */}
                {on && running && (
                  <motion.span
                    key={index}
                    className="absolute bottom-0 left-0 h-0.5 bg-gold-400"
                    initial={{ width: '0%' }}
                    animate={{ width: '100%' }}
                    transition={{ duration: ROTATE_MS / 1000, ease: 'linear' }}
                  />
                )}
              </button>
            )
          })}
        </div>

        {/* Active category panel */}
        <div role="tabpanel" className="relative overflow-hidden rounded-[2rem] border border-line bg-surface">
          <div aria-hidden className="absolute -top-24 -right-24 h-72 w-72 rounded-full bg-gold-400/10 blur-3xl" />

          <AnimatePresence mode="wait">
            <motion.div
              key={cat.slug}
              className="relative p-6 sm:p-8 lg:p-10"
              initial="hide"
              animate="show"
              exit="out"
              variants={{
                hide: {},
                show: { transition: { staggerChildren: reduce ? 0 : 0.06 } },
                out: { opacity: 0, transition: { duration: 0.25 } },
              }}
            >
              <div className="grid items-center gap-8 md:grid-cols-[1fr_1.1fr]">
                {/* Visual: product art inside a morphing gold blob */}
                <motion.div
                  className="relative mx-auto aspect-square w-full max-w-[18rem]"
                  variants={{
                    hide: reduce ? { opacity: 0 } : { opacity: 0, scale: 0.8, rotate: -8 },
                    show: { opacity: 1, scale: 1, rotate: 0, transition: { duration: 0.8, ease } },
                  }}
                >
                  <p aria-hidden className="absolute inset-x-0 -top-2 text-center font-display text-5xl text-fg/5 uppercase">
                    {cat.name.split(' ')[0]}
                  </p>
                  <div
                    className={`absolute inset-[6%] overflow-hidden bg-[radial-gradient(circle_at_35%_30%,#f3dc9b,#c09640_45%,#5c4418_80%)] shadow-[0_30px_80px_-20px_rgb(229_181_46/0.45)] ${
                      reduce ? 'rounded-[42%_58%_55%_45%/48%_42%_58%_52%]' : 'animate-blob'
                    }`}
                  >
                    {!cat.image && <ProductArt art={cat.art} label={cat.name} className="h-full w-full opacity-90 mix-blend-luminosity" />}
                  </div>
                  {cat.image && (
                    <motion.img
                      src={encodeURI(cat.image)}
                      alt={cat.name}
                      className="absolute inset-[4%] h-[92%] w-[92%] object-contain drop-shadow-[0_25px_30px_rgb(0_0_0/0.45)]"
                      animate={reduce ? undefined : { y: [0, -8, 0] }}
                      transition={{ repeat: Infinity, duration: 3.2, ease: 'easeInOut' }}
                    />
                  )}
                  <motion.span
                    aria-hidden
                    className="absolute top-[8%] right-[4%] h-8 w-8 rounded-full border-4 border-gold-400/80"
                    animate={reduce ? undefined : { y: [0, -10, 0] }}
                    transition={{ repeat: Infinity, duration: 3.6, ease: 'easeInOut' }}
                  />
                </motion.div>

                {/* Text */}
                <div>
                  <FadeUp reduce={reduce}>
                    <p className="eyebrow">
                      0{index + 1} / 0{cats.length} · {count} products
                    </p>
                  </FadeUp>
                  <FadeUp reduce={reduce}>
                    <h3 className="mt-4 font-display text-4xl leading-tight sm:text-5xl">{cat.name}</h3>
                  </FadeUp>
                  <FadeUp reduce={reduce}>
                    <p className="mt-3 max-w-sm text-muted">{cat.tagline}</p>
                  </FadeUp>
                  <FadeUp reduce={reduce}>
                    <Link
                      to={`/category/${cat.slug}`}
                      className="group mt-6 inline-flex items-center gap-3 rounded-full bg-gold-400 py-2 pr-2 pl-6 text-sm font-semibold text-ink transition hover:bg-gold-300"
                    >
                      View all {cat.name}
                      <span className="grid h-9 w-9 place-items-center rounded-full bg-ink text-gold-400 transition-transform duration-500 group-hover:rotate-45">
                        <ArrowUpRight size={16} />
                      </span>
                    </Link>
                  </FadeUp>
                </div>
              </div>

              {/* Subcategories */}
              <div className="mt-10 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                {(cat.subcategories ?? []).map((s) => {
                  const Icon = ICONS[s.slug] ?? Sparkles
                  return (
                    <FadeUp key={s.slug} reduce={reduce}>
                      <Link
                        to={`/category/${cat.slug}?sub=${s.slug}`}
                        className="group relative flex h-full flex-col gap-4 overflow-hidden rounded-2xl border border-line bg-bg/40 p-4 transition-all duration-500 hover:-translate-y-1 hover:border-gold-400/60 hover:shadow-[0_20px_40px_-20px_rgb(229_181_46/0.5)]"
                      >
                        <span className="absolute inset-0 -translate-y-full bg-gradient-to-b from-gold-400/15 to-transparent transition-transform duration-500 group-hover:translate-y-0" />
                        <span className="relative grid h-11 w-11 place-items-center rounded-xl bg-gold-400/10 text-gold-500 transition-all duration-500 group-hover:rotate-[-8deg] group-hover:bg-gold-400 group-hover:text-ink dark:text-gold-400">
                          <Icon size={20} strokeWidth={1.75} />
                        </span>
                        <span className="relative flex items-center justify-between gap-2 text-sm font-medium">
                          {s.name}
                          <ArrowUpRight size={15} className="shrink-0 text-muted transition-all duration-500 group-hover:rotate-45 group-hover:text-gold-400" />
                        </span>
                      </Link>
                    </FadeUp>
                  )
                })}
              </div>
            </motion.div>
          </AnimatePresence>
        </div>
      </div>
    </section>
  )
}

/** Child of the panel that fades up in turn when a category opens. */
function FadeUp({ reduce, children }) {
  return (
    <motion.div
      variants={{
        hide: { opacity: 0, y: reduce ? 0 : 20 },
        show: { opacity: 1, y: 0, transition: { duration: 0.55, ease } },
      }}
    >
      {children}
    </motion.div>
  )
}
