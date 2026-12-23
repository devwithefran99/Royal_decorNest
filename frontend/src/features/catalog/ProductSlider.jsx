import { useEffect, useMemo } from 'react'
import useEmblaCarousel from 'embla-carousel-react'
import ProductCard from './ProductCard'

const DELAY = 2500 // time between slides
const MIN_SLIDES = 8 // an endless loop needs more cards than fit on screen, so short lists repeat

/**
 * Endless row of product cards: 2 on phones, 3 on tablets, 4 on large screens.
 * Moves one card every 2.5 seconds (to the left, or to the right with `reverse`) and can be swiped or dragged. It waits while the
 * mouse is over it, a finger is on it, or it is off screen.
 */
export default function ProductSlider({ products, label, reverse = false }) {
  const [ref, embla] = useEmblaCarousel({ loop: true, align: 'start' })

  const slides = useMemo(() => {
    if (!products.length) return []
    const copies = Math.ceil(MIN_SLIDES / products.length)
    return Array.from({ length: copies }, () => products).flat()
  }, [products])

  useEffect(() => {
    if (!embla || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return
    const root = embla.rootNode()
    let timer
    let visible = false
    let hovered = false
    let pressed = false

    const stop = () => clearInterval(timer)
    // Always restarts the full delay, so it never moves right after a swipe.
    const update = () => {
      stop()
      if (!visible || hovered || pressed || document.hidden || root.querySelector(':focus-visible')) return
      timer = setInterval(() => (reverse ? embla.scrollPrev() : embla.scrollNext()), DELAY)
    }
    const onEnter = (e) => {
      if (e.pointerType !== 'mouse') return
      hovered = true
      update()
    }
    const onLeave = () => {
      hovered = false
      update()
    }
    const onPress = () => {
      pressed = true
      update()
    }
    const onRelease = () => {
      pressed = false
      update()
    }

    const observer = new IntersectionObserver(([entry]) => {
      visible = entry.isIntersecting
      update()
    })
    observer.observe(root)
    root.addEventListener('pointerenter', onEnter)
    root.addEventListener('pointerleave', onLeave)
    root.addEventListener('focusin', update)
    root.addEventListener('focusout', update)
    document.addEventListener('visibilitychange', update)
    embla.on('pointerDown', onPress).on('pointerUp', onRelease)

    return () => {
      stop()
      observer.disconnect()
      root.removeEventListener('pointerenter', onEnter)
      root.removeEventListener('pointerleave', onLeave)
      root.removeEventListener('focusin', update)
      root.removeEventListener('focusout', update)
      document.removeEventListener('visibilitychange', update)
      embla.off('pointerDown', onPress).off('pointerUp', onRelease)
    }
  }, [embla, reverse])

  return (
    <div ref={ref} role="region" aria-roledescription="carousel" aria-label={label} className="cursor-grab overflow-hidden active:cursor-grabbing">
      {/* The gap is padding on each card, so it stays even where the loop joins */}
      <div className="-ml-3 flex touch-pan-y sm:-ml-5">
        {slides.map((p, i) => (
          <div key={i} className="min-w-0 shrink-0 basis-1/2 pl-3 sm:pl-5 md:basis-1/3 lg:basis-1/4">
            <ProductCard product={p} animateIn={false} />
          </div>
        ))}
      </div>
    </div>
  )
}
