import { useCallback, useEffect, useState } from 'react'
import { AnimatePresence, motion } from 'framer-motion'
import { LuChevronLeft as ChevronLeft, LuChevronRight as ChevronRight, LuX as X } from 'react-icons/lu'

/** Full-screen viewer for `shots` ({ src, alt }), open when `index` is not null: arrows, keyboard (← → Esc) and swipe. */
export default function Lightbox({ shots, index, onChange, label }) {
  const isOpen = index !== null
  const go = useCallback((step) => onChange((i) => (i + step + shots.length) % shots.length), [onChange, shots.length])
  const [touchX, setTouchX] = useState(null)

  useEffect(() => {
    if (!isOpen) return
    const onKey = (e) => {
      if (e.key === 'Escape') onChange(null)
      if (e.key === 'ArrowRight') go(1)
      if (e.key === 'ArrowLeft') go(-1)
    }
    window.addEventListener('keydown', onKey)
    document.documentElement.style.overflow = 'hidden'
    window.__lenis?.stop()
    return () => {
      window.removeEventListener('keydown', onKey)
      document.documentElement.style.overflow = ''
      window.__lenis?.start()
    }
  }, [isOpen, go, onChange])

  const shot = isOpen ? shots[index] : null
  const arrow = 'grid h-11 w-11 place-items-center rounded-full bg-white/10 text-white backdrop-blur transition hover:bg-gold-400 hover:text-ink'

  return (
    <AnimatePresence>
      {shot && (
        <motion.div
          role="dialog"
          aria-modal="true"
          aria-label={label}
          className="fixed inset-0 z-50 flex items-center justify-center bg-black/85 p-4 backdrop-blur-md"
          initial={{ opacity: 0 }}
          animate={{ opacity: 1 }}
          exit={{ opacity: 0 }}
          onClick={() => onChange(null)}
          onTouchStart={(e) => setTouchX(e.touches[0].clientX)}
          onTouchEnd={(e) => {
            if (touchX === null) return
            const dx = e.changedTouches[0].clientX - touchX
            if (Math.abs(dx) > 50) go(dx < 0 ? 1 : -1)
            setTouchX(null)
          }}
        >
          <button type="button" onClick={() => onChange(null)} aria-label="Close" className={`${arrow} absolute top-4 right-4`}>
            <X size={22} />
          </button>

          {shots.length > 1 && (
            <button type="button" onClick={(e) => (e.stopPropagation(), go(-1))} aria-label="Previous photo" className={`${arrow} absolute left-3 hidden sm:grid`}>
              <ChevronLeft size={22} />
            </button>
          )}

          <motion.div
            key={index}
            initial={{ opacity: 0, scale: 0.94 }}
            animate={{ opacity: 1, scale: 1 }}
            transition={{ duration: 0.3, ease: [0.22, 1, 0.36, 1] }}
            onClick={(e) => e.stopPropagation()}
            className="max-h-full overflow-hidden rounded-3xl bg-surface p-2 shadow-2xl"
          >
            <img src={shot.src} alt={shot.alt} className="block max-h-[88dvh] w-auto max-w-[min(94vw,600px)] rounded-2xl object-contain" />
          </motion.div>

          {shots.length > 1 && (
            <button type="button" onClick={(e) => (e.stopPropagation(), go(1))} aria-label="Next photo" className={`${arrow} absolute right-3 hidden sm:grid`}>
              <ChevronRight size={22} />
            </button>
          )}

          <p className="absolute bottom-5 left-1/2 -translate-x-1/2 text-sm text-white/70 tabular-nums">
            {index + 1} / {shots.length}
          </p>
        </motion.div>
      )}
    </AnimatePresence>
  )
}
