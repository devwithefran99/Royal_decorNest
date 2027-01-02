import { useEffect, useState } from 'react'
import { AnimatePresence, motion, useReducedMotion } from 'framer-motion'
import { Link } from 'react-router'
import { LuArrowRight as ArrowRight } from 'react-icons/lu'

const SLIDE_MS = 2500

/** Shown when the admin has no slides or the shop cannot be reached. The About page uses these photos too. */
export const builtInSlides = [
  {
    file: 'Crystal Gold Candleholder Trio.webp',
    name: 'Crystal Gold Candleholder Trio',
    tag: 'Candleholders',
    eyebrow: 'New arrival · Candleholders',
    headline: ['Crystal &', 'gold glow', 'for your', 'table'],
    text: 'A trio of crystal and gold candleholders that turns any table into a warm, glowing centrepiece.',
  },
  {
    file: 'Luxury Gold Crystal Candleholder Set.webp',
    name: 'Luxury Gold Crystal Candleholder Set',
    tag: 'Candleholders',
    eyebrow: 'Best seller · Gift ready',
    headline: ['Luxury', 'for every', 'special', 'evening'],
    text: 'Hand-finished gold and crystal pieces, made for dinners, festivals and gifting to the people you love.',
  },
  {
    file: 'Ornate Golden Lantern Trio.webp',
    name: 'Ornate Golden Lantern Trio',
    tag: 'Lanterns',
    eyebrow: 'Royal collection · Lanterns',
    headline: ['Golden', 'lantern light', 'for every', 'corner'],
    text: 'Ornate golden lanterns that bring a soft, royal glow to your living room, bedroom or balcony.',
  },
].map(({ file, ...s }) => ({ ...s, src: `/Image/${encodeURIComponent(file)}`, link: '/shop', button: 'Explore the collection' }))

const ease = [0.22, 1, 0.36, 1]

// Where a product stands; side is -1 (left) or 1 (right)
const MIDDLE = { x: '0%', y: '0%', scale: 1, opacity: 1, filter: 'blur(0px)' }
const beside = (side) => ({ x: `${side * 52}%`, y: '8%', scale: 0.42, opacity: 0.75, filter: 'blur(3px)' })
const outside = (side) => ({ x: `${side * 85}%`, y: '8%', scale: 0.25, opacity: 0, filter: 'blur(6px)' })

/** Controlled by Hero, so the text on the left changes with the image. */
export default function HeroSlider({ slides, active = true, index, onChange }) {
  const reduce = useReducedMotion()
  const setIndex = onChange
  const [tabVisible, setTabVisible] = useState(true)

  // Preload every image so slides never pop in half-loaded.
  useEffect(() => {
    slides.forEach((s) => {
      const img = new Image()
      img.src = s.src
    })
  }, [slides])

  useEffect(() => {
    const onVis = () => setTabVisible(!document.hidden)
    document.addEventListener('visibilitychange', onVis)
    return () => document.removeEventListener('visibilitychange', onVis)
  }, [])

  // Advance every 2.5 s; `index` in deps resets the timer after a manual jump.
  const running = active && tabVisible && slides.length > 1
  useEffect(() => {
    if (!running) return
    const id = setTimeout(() => setIndex((index + 1) % slides.length), SLIDE_MS)
    return () => clearTimeout(id)
  }, [index, running, setIndex, slides.length])

  const slide = slides[index]

  // Counts on past the last slide, so the products always move the same way round.
  const count = slides.length
  const [step, setStep] = useState(index)
  const ahead = (((index - step) % count) + count) % count
  if (ahead !== 0) setStep(step + (ahead > 1 && ahead === count - 1 ? -1 : ahead))
  const places = count > 1 ? [-1, 0, 1] : [0]

  return (
    <div className="relative mx-auto w-full max-w-[16.5rem] sm:max-w-[32rem] md:max-w-[min(32rem,calc(100svh-16.5rem))]">
      <div className="relative aspect-square w-full">
        {/* Morphing blob; its colour follows the slide (--shape in index.css) */}
        <div
          aria-hidden
          className={`hero-shape absolute inset-[10%] ${
            reduce ? 'rounded-[42%_58%_55%_45%/48%_42%_58%_52%]' : 'animate-blob'
          }`}
        />

        {/* Big product name behind the image */}
        <div aria-hidden className="pointer-events-none absolute inset-x-0 top-[4%] overflow-hidden text-center">
          <AnimatePresence mode="wait">
            <motion.p
              key={slide.tag}
              className="font-display text-3xl leading-none text-fg/10 uppercase sm:text-7xl"
              initial={reduce ? { opacity: 0 } : { y: '100%', opacity: 0 }}
              animate={{ y: 0, opacity: 1 }}
              exit={reduce ? { opacity: 0 } : { y: '-100%', opacity: 0 }}
              transition={{ duration: 0.6, ease }}
            >
              {slide.tag}
            </motion.p>
          </AnimatePresence>
        </div>

        {/* Floating gold accents */}
        {!reduce && (
          <>
            <motion.span
              aria-hidden
              className="absolute top-[14%] right-[8%] h-10 w-10 rounded-full border-4 border-gold-400/80 sm:h-14 sm:w-14"
              animate={{ y: [0, -12, 0], rotate: index * 60 }}
              transition={{ y: { repeat: Infinity, duration: 4, ease: 'easeInOut' }, rotate: { duration: 0.8, ease } }}
            />
            <motion.span
              aria-hidden
              className="absolute bottom-[16%] left-[6%] h-6 w-6 rounded-full bg-gold-300 shadow-lg sm:h-8 sm:w-8"
              animate={{ y: [0, 10, 0], x: index * 6 }}
              transition={{ y: { repeat: Infinity, duration: 3.2, ease: 'easeInOut' }, x: { duration: 0.8, ease } }}
            />
            <motion.span
              aria-hidden
              className="absolute top-[40%] left-[2%] h-3 w-3 rounded-full bg-gold-500"
              animate={{ y: [0, -8, 0] }}
              transition={{ repeat: Infinity, duration: 2.6, ease: 'easeInOut' }}
            />
          </>
        )}

        {/* The product in the middle, the one before it on the left and the next one on the right */}
        <div className="absolute inset-[9%] sm:inset-[11%]">
          <AnimatePresence initial={false}>
            {places.map((place) => {
              const at = step + place
              const s = slides[((at % count) + count) % count]
              return (
                <motion.div
                  key={at}
                  aria-hidden={place !== 0}
                  onClick={place === 0 ? undefined : () => setIndex(slides.indexOf(s))}
                  className={`absolute inset-0 ${place === 0 ? 'z-10' : 'cursor-pointer'}`}
                  initial={outside(place || 1)}
                  animate={place === 0 ? MIDDLE : beside(place)}
                  exit={outside(place || -1)}
                  transition={{ duration: reduce ? 0 : 0.9, ease }}
                >
                  <motion.img
                    src={s.src}
                    alt={place === 0 ? s.name : ''}
                    loading="eager"
                    draggable={false}
                    className="block h-full w-full object-contain drop-shadow-[0_30px_40px_rgb(0_0_0/0.45)]"
                    animate={reduce ? undefined : { y: [0, -10, 0] }}
                    transition={{ repeat: Infinity, duration: 3, ease: 'easeInOut' }}
                  />
                </motion.div>
              )
            })}
          </AnimatePresence>
        </div>
      </div>

      {/* Name, link and indicators */}
      <div className="mt-2 flex items-center justify-center gap-4 sm:mt-4 sm:justify-between">
        <div className="hidden min-w-0 sm:block">
          <AnimatePresence mode="wait">
            <motion.p
              key={slide.name}
              className="truncate text-sm font-medium"
              initial={{ opacity: 0, y: 6 }}
              animate={{ opacity: 1, y: 0 }}
              exit={{ opacity: 0, y: -6 }}
              transition={{ duration: 0.3 }}
            >
              {slide.name}
            </motion.p>
          </AnimatePresence>
          <Link to={slide.link} className="mt-1 inline-flex items-center gap-1 text-xs text-[#7a540a] hover:underline dark:text-gold-400">
            Shop now <ArrowRight size={12} />
          </Link>
        </div>
        <div className="flex shrink-0 gap-2">
          {slides.length > 1 && slides.map((s, i) => (
            <button
              key={s.src}
              type="button"
              onClick={() => setIndex(i)}
              aria-label={`Show ${s.name}`}
              aria-current={i === index}
              className={`relative h-1.5 overflow-hidden rounded-full bg-fg/15 transition-all ${i === index ? 'w-10' : 'w-4 hover:bg-fg/30'}`}
            >
              {i === index && (
                <motion.span
                  key={`${index}-${running}`}
                  className="absolute inset-y-0 left-0 bg-gold-400"
                  initial={{ width: running ? '0%' : '100%' }}
                  animate={{ width: '100%' }}
                  transition={{ duration: running ? SLIDE_MS / 1000 : 0, ease: 'linear' }}
                />
              )}
            </button>
          ))}
        </div>
      </div>
    </div>
  )
}
