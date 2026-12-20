import { useEffect, useRef, useState } from 'react'
import { motion, useReducedMotion, useScroll, useTransform } from 'framer-motion'
import { ArrowRight, Star } from 'lucide-react'
import Button from '../../components/ui/Button'
import HeroSlider, { slides } from './HeroSlider'

const ease = [0.22, 1, 0.36, 1]

export default function Hero() {
  const ref = useRef(null)
  const reduce = useReducedMotion()
  const [visible, setVisible] = useState(true)
  const [index, setIndex] = useState(0)

  // Pause the slider when the hero is scrolled out of view.
  useEffect(() => {
    const io = new IntersectionObserver(([e]) => setVisible(e.isIntersecting))
    io.observe(ref.current)
    return () => io.disconnect()
  }, [])

  const { scrollYProgress } = useScroll({ target: ref, offset: ['start start', 'end start'] })
  const textY = useTransform(scrollYProgress, [0, 1], ['0%', '20%'])

  return (
    <section ref={ref} className="grain relative flex items-center overflow-hidden pt-24 pb-16 md:min-h-[100svh] md:pb-24">
      {/* Background glow */}
      <div aria-hidden className="absolute inset-0">
        <div className="absolute top-1/4 right-[-10%] h-[38rem] w-[38rem] rounded-full bg-gold-400/15 blur-[120px]" />
        <div className="absolute bottom-[-20%] left-[-10%] h-[30rem] w-[30rem] rounded-full bg-gold-600/10 blur-[120px]" />
      </div>

      <div className="container-x relative z-10 grid items-center gap-10 md:grid-cols-2 md:gap-12">
        {/* Product slider: top on mobile, right on desktop */}
        <motion.div
          className="order-first md:order-last"
          initial={{ opacity: 0, scale: 0.95 }}
          animate={{ opacity: 1, scale: 1 }}
          transition={{ duration: 0.9, ease: [0.22, 1, 0.36, 1] }}
        >
          <HeroSlider active={visible} index={index} onChange={setIndex} />
        </motion.div>

        <motion.div style={reduce ? undefined : { y: textY }} className="max-w-2xl">
          {/* One text block per slide, stacked in the same grid cell so the height never jumps */}
          <div className="grid">
            {slides.map((sl, i) => {
              const on = i === index
              const Heading = i === 0 ? 'h1' : 'p' // one h1 on the page
              return (
                <motion.div
                  key={sl.file}
                  aria-hidden={!on}
                  className={`[grid-area:1/1] ${on ? '' : 'pointer-events-none'}`}
                  initial={on ? 'hide' : false}
                  animate={on ? 'show' : 'hide'}
                  variants={{
                    show: { opacity: 1, transition: { staggerChildren: reduce ? 0 : 0.08, delayChildren: 0.15 } },
                    hide: { opacity: 0, transition: { duration: 0.3 } },
                  }}
                >
                  <FadeUp reduce={reduce} className="eyebrow">{sl.eyebrow}</FadeUp>
                  <Heading className="mt-6 font-display text-[11vw] leading-[0.95] font-semibold tracking-tight sm:text-6xl lg:text-7xl">
                    {sl.headline.map((w, j) => (
                      <FadeUp key={w} reduce={reduce} className={`block pb-1 ${j === 0 ? 'text-gold-shine' : ''}`}>
                        {w}
                      </FadeUp>
                    ))}
                  </Heading>
                  <FadeUp reduce={reduce} className="mt-8 max-w-md text-base leading-relaxed text-muted sm:text-lg">
                    {sl.text}
                  </FadeUp>
                </motion.div>
              )
            })}
          </div>
          <motion.div
            className="mt-10 flex flex-wrap items-center gap-4"
            initial={{ opacity: 0, y: 16 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ delay: 1, duration: 0.8 }}
          >
            <Button to="/shop">
              Explore the collection <ArrowRight size={16} />
            </Button>
            <Button to="/category/gifts" variant="outline">
              Shop gifts
            </Button>
          </motion.div>
          <motion.div
            className="mt-12 flex items-center gap-4 text-sm text-muted"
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
              Loved by <strong className="text-fg">226K+</strong> followers
            </span>
          </motion.div>
        </motion.div>
      </div>

      <motion.div
        aria-hidden
        className="absolute bottom-8 left-1/2 hidden -translate-x-1/2 flex-col items-center gap-2 text-[10px] tracking-[0.3em] text-muted uppercase md:flex"
        initial={{ opacity: 0 }}
        animate={{ opacity: 1 }}
        transition={{ delay: 1.6 }}
      >
        Scroll
        <span className="h-10 w-px overflow-hidden bg-line">
          <motion.span
            className="block h-1/2 w-full bg-gold-400"
            animate={{ y: ['-100%', '200%'] }}
            transition={{ repeat: Infinity, duration: 1.8, ease: 'easeInOut' }}
          />
        </span>
      </motion.div>
    </section>
  )
}

/** A line that fades up when its slide becomes active. */
function FadeUp({ reduce, className, children }) {
  return (
    <motion.span
      className={`block ${className}`}
      variants={{
        show: { opacity: [0, 1], y: reduce ? 0 : [24, 0], transition: { duration: 0.6, ease } },
        hide: { opacity: 0, y: reduce ? 0 : -12, transition: { duration: 0.3 } },
      }}
    >
      {children}
    </motion.span>
  )
}
