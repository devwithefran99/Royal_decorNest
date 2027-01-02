import { useEffect, useRef, useState } from 'react'
import { motion, useReducedMotion, useScroll, useTransform } from 'framer-motion'
import { LuArrowRight as ArrowRight, LuStar as Star } from 'react-icons/lu'
import Button from '../../components/ui/Button'
import { getHeroSlides } from '../../api/catalog'
import { useCatalogReady } from '../../lib/shopData'
import HeroSlider, { builtInSlides } from './HeroSlider'

const ease = [0.22, 1, 0.36, 1]
const TONES = 5 // background colours, .hero-tone in index.css

export default function Hero() {
  const ref = useRef(null)
  const reduce = useReducedMotion()
  const [visible, setVisible] = useState(true)
  const [picked, setIndex] = useState(0)
  useCatalogReady() // the admin's slides appear after a retry
  const fromAdmin = getHeroSlides()
  const slides = fromAdmin.length > 0 ? fromAdmin : builtInSlides
  const index = picked < slides.length ? picked : 0 // there may be fewer slides after a refresh

  // Pause the slider when the hero is scrolled out of view.
  useEffect(() => {
    const io = new IntersectionObserver(([e]) => setVisible(e.isIntersecting))
    io.observe(ref.current)
    return () => io.disconnect()
  }, [])

  const { scrollYProgress } = useScroll({ target: ref, offset: ['start start', 'end start'] })
  const textY = useTransform(scrollYProgress, [0, 1], ['0%', '20%'])

  // From md up, sizes follow the screen height (svh) so the moving text strip below is also on the first screen.
  return (
    <section ref={ref} data-tone={index % TONES} className="hero-tone grain relative flex items-center overflow-hidden pt-20 pb-6 sm:pt-24 sm:pb-16 md:min-h-[min(calc(100svh-4.5rem),60rem)] md:pb-8">
      {/* Background glow; stays near the content on very wide (zoomed-out) screens */}
      <div aria-hidden className="absolute inset-0 mx-auto max-w-[100rem]">
        <div className="absolute top-1/4 right-[-10%] h-[38rem] w-[38rem] rounded-full bg-gold-400/15 blur-[120px]" />
        <div className="absolute bottom-[-20%] left-[-10%] h-[30rem] w-[30rem] rounded-full bg-gold-600/10 blur-[120px]" />
      </div>

      <div className="container-x relative z-10 grid items-center gap-4 sm:gap-10 md:grid-cols-2 md:gap-12">
        {/* Product slider: top on mobile, right on desktop */}
        <motion.div
          className="order-first md:order-last"
          initial={{ opacity: 0, scale: 0.95 }}
          animate={{ opacity: 1, scale: 1 }}
          transition={{ duration: 0.9, ease: [0.22, 1, 0.36, 1] }}
        >
          <HeroSlider slides={slides} active={visible} index={index} onChange={setIndex} />
        </motion.div>

        <motion.div style={reduce ? undefined : { y: textY }} className="max-w-2xl">
          {/* One text block per slide, stacked in the same grid cell so the height never jumps */}
          <div className="grid">
            {slides.map((sl, i) => {
              const on = i === index
              const Heading = i === 0 ? 'h1' : 'p' // one h1 on the page
              return (
                <motion.div
                  key={sl.src}
                  aria-hidden={!on}
                  className={`[grid-area:1/1] ${on ? '' : 'pointer-events-none'}`}
                  initial={on ? 'hide' : false}
                  animate={on ? 'show' : 'hide'}
                  variants={{
                    show: { opacity: 1, transition: { staggerChildren: reduce ? 0 : 0.08, delayChildren: 0.15 } },
                    hide: { opacity: 0, transition: { duration: 0.3 } },
                  }}
                >
                  {sl.eyebrow && <FadeUp reduce={reduce} className="eyebrow block">{sl.eyebrow}</FadeUp>}
                  {/* The lines flow together, so a headline typed in 2 or 4 lines takes about the same height */}
                  <Heading className="mt-2 font-display text-[6.8vw] leading-[1.1] text-balance font-semibold tracking-tight sm:mt-6 sm:text-6xl sm:leading-[1.12] md:mt-[min(1.75rem,3svh)] md:text-[min(3.9rem,4.7vw,8.2svh)]">
                    {sl.headline.map((w, j) => (
                      <FadeUp key={j} reduce={reduce} className={`mr-[0.25em] inline-block pb-1 ${j === 0 ? 'text-gold-shine' : ''}`}>
                        {w}
                      </FadeUp>
                    ))}
                  </Heading>
                  {sl.text && (
                    <FadeUp reduce={reduce} className="mt-8 hidden max-w-md text-base leading-relaxed text-muted sm:block sm:text-lg md:mt-[min(1.75rem,3.5svh)]">
                      {sl.text}
                    </FadeUp>
                  )}
                </motion.div>
              )
            })}
          </div>
          <motion.div
            className="mt-4 flex flex-wrap items-center gap-3 sm:mt-10 sm:gap-4 md:mt-[min(2.75rem,5svh)]"
            initial={{ opacity: 0, y: 16 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ delay: 1, duration: 0.8 }}
          >
            <Button to={slides[index].link} className="max-sm:px-5 max-sm:py-3">
              <span className="sm:hidden">Shop now</span>
              <span className="hidden sm:inline">{slides[index].button}</span>
              <ArrowRight size={16} />
            </Button>
            {/* Not twice, when the slide's own button already goes there */}
            {slides[index].link !== '/category/gifts' && (
              <Button to="/category/gifts" variant="outline" className="max-sm:px-5 max-sm:py-3">
                Shop gifts
              </Button>
            )}
          </motion.div>
          <motion.div
            className="mt-12 hidden items-center gap-4 text-sm text-muted sm:flex md:mt-[min(3rem,5svh)]"
            initial={{ opacity: 0 }}
            animate={{ opacity: 1 }}
            transition={{ delay: 1.3 }}
          >
            <div className="flex text-gold-400">
              {Array.from({ length: 5 }, (_, i) => (
                <Star key={i} size={15} fill="currentColor" />
              ))}
            </div>
            <span>
              Loved by <strong className="text-fg">230K+</strong> followers
            </span>
          </motion.div>
        </motion.div>
      </div>
    </section>
  )
}

/** A line that fades up when its slide becomes active. */
function FadeUp({ reduce, className, children }) {
  return (
    <motion.span
      className={className}
      variants={{
        show: { opacity: [0, 1], y: reduce ? 0 : [24, 0], transition: { duration: 0.6, ease } },
        hide: { opacity: 0, y: reduce ? 0 : -12, transition: { duration: 0.3 } },
      }}
    >
      {children}
    </motion.span>
  )
}
