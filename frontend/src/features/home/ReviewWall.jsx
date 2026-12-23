import { useCallback, useEffect, useState } from 'react'
import { AnimatePresence, motion } from 'framer-motion'
import { FaFacebook, FaFacebookMessenger, FaWhatsapp } from 'react-icons/fa'
import { LuChevronLeft as ChevronLeft, LuChevronRight as ChevronRight, LuX as X, LuZoomIn as ZoomIn } from 'react-icons/lu'
import Reveal from '../../components/ui/Reveal'
import { SHOP } from '../../lib/format'

/*
 * Customer review screenshots (Facebook, Messenger, WhatsApp).
 *
 * To add reviews, drop image files into  src/assets/reviews/  and rebuild.
 * Start the file name with where the review came from, so the right badge shows:
 *   whatsapp-01.jpg, messenger-02.png, facebook-03.webp
 * Any other name works too, just without a badge.
 */
const files = import.meta.glob('../../assets/reviews/*.{jpg,jpeg,png,webp,avif}', {
  eager: true,
  import: 'default',
})

const SOURCES = {
  facebook: { label: 'Facebook', Icon: FaFacebook, className: 'bg-[#1877f2] text-white' },
  messenger: { label: 'Messenger', Icon: FaFacebookMessenger, className: 'bg-gradient-to-br from-[#0a7cff] to-[#a033ff] text-white' },
  whatsapp: { label: 'WhatsApp', Icon: FaWhatsapp, className: 'bg-[#25d366] text-white' },
}

const SHOTS = Object.entries(files)
  .sort(([a], [b]) => a.localeCompare(b, undefined, { numeric: true }))
  .map(([path, src], i) => {
    const name = path.split('/').pop().toLowerCase()
    const source = Object.keys(SOURCES).find((s) => name.startsWith(s)) ?? null
    return { src, source, alt: `Customer review ${i + 1}${source ? ` on ${SOURCES[source].label}` : ''}` }
  })

const PLACEHOLDERS = Array.from({ length: 8 }, (_, i) => ({
  placeholder: true,
  source: ['whatsapp', 'messenger', 'facebook'][i % 3],
  alt: `Review screenshot placeholder ${i + 1}`,
}))

// Until real screenshots are added: placeholders while developing, nothing on the live site.
const shots = SHOTS.length ? SHOTS : import.meta.env.DEV ? PLACEHOLDERS : []

// All screenshots in one endlessly scrolling row.
const row = shots.map((s, i) => ({ ...s, index: i }))

export default function ReviewWall() {
  const [open, setOpen] = useState(null) // index into shots, or null

  if (!shots.length) return null

  return (
    <section className="overflow-hidden py-12 sm:py-16 lg:py-20" aria-labelledby="reviews-title">
      <div className="container-x mb-8 flex flex-wrap items-end justify-between gap-6 sm:mb-12">
        <Reveal>
          <p className="eyebrow">Real customers, real messages</p>
          <h2 id="reviews-title" className="mt-3 font-display text-4xl leading-tight sm:text-5xl">
            Straight from our inbox
          </h2>
          <p className="mt-4 max-w-xl text-muted">
            Messages our customers sent us after their orders arrived, on Facebook, Messenger and WhatsApp. Tap any one to read it.
          </p>
        </Reveal>
        <Reveal delay={0.1} className="flex items-center gap-3">
          <span className="flex -space-x-2" aria-hidden>
            {Object.values(SOURCES).map(({ label, Icon, className }) => (
              <span key={label} className={`grid h-10 w-10 place-items-center rounded-full ring-4 ring-bg ${className}`}>
                <Icon size={18} />
              </span>
            ))}
          </span>
          <a
            href={SHOP.facebook}
            target="_blank"
            rel="noreferrer"
            className="rounded-full border border-gold-400/50 px-5 py-2.5 text-sm font-semibold text-gold-600 transition hover:bg-gold-400/10 dark:text-gold-300"
          >
            More on Facebook
          </a>
        </Reveal>
      </div>

      <div className="mx-auto max-w-7xl [mask-image:linear-gradient(to_right,transparent,black_6%,black_94%,transparent)]">
        <MarqueeRow items={row} onOpen={setOpen} />
      </div>

      <Lightbox shots={shots} index={open} onChange={setOpen} />
    </section>
  )
}

/** One endlessly scrolling row. Pauses on hover or touch; still for reduced motion. */
function MarqueeRow({ items, onOpen }) {
  // Repeat short rows so they always fill the screen, then double for a seamless loop.
  const base = items.length ? Array.from({ length: Math.ceil(8 / items.length) }, () => items).flat() : []
  const loop = [...base, ...base]
  const duration = `${base.length * 7}s`

  return (
    <div className="group flex overflow-x-auto no-scrollbar motion-safe:overflow-x-hidden">
      <ul
        className="flex w-max shrink-0 items-center gap-5 px-2.5 py-4 motion-safe:animate-[review-marquee_var(--d)_linear_infinite] group-hover:[animation-play-state:paused] group-active:[animation-play-state:paused] sm:gap-6"
        style={{ '--d': duration }}
      >
        {loop.map((shot, i) => (
          <li key={i} aria-hidden={i >= base.length || undefined}>
            <ShotCard shot={shot} onOpen={() => onOpen(shot.index)} tabIndex={i >= base.length ? -1 : 0} tilt={i % 2 ? 1.2 : -1.2} />
          </li>
        ))}
      </ul>
    </div>
  )
}

function ShotCard({ shot, onOpen, tabIndex, tilt }) {
  const source = shot.source && SOURCES[shot.source]
  return (
    <button
      type="button"
      onClick={onOpen}
      tabIndex={tabIndex}
      aria-label={`Open ${shot.alt}`}
      style={{ '--tilt': `${tilt}deg` }}
      className="group/card relative block w-[210px] cursor-zoom-in rounded-[1.6rem] border border-line bg-surface p-1.5 text-left shadow-[0_18px_40px_-22px_rgb(0_0_0/0.55)] transition duration-500 hover:-translate-y-2 hover:rotate-(--tilt) hover:border-gold-400/60 hover:shadow-[0_28px_50px_-20px_rgb(229_181_46/0.45)] focus-visible:outline-2 focus-visible:outline-gold-400 sm:w-[250px]"
    >
      <span className="block overflow-hidden rounded-[1.25rem] bg-surface-2">
        {shot.placeholder ? (
          <PlaceholderShot source={shot.source} />
        ) : (
          <img src={shot.src} alt={shot.alt} loading="lazy" decoding="async" className="block max-h-[420px] w-full object-cover object-top" />
        )}
      </span>
      <span className="absolute top-4 right-4 grid h-8 w-8 place-items-center rounded-full bg-black/55 text-white opacity-0 backdrop-blur transition duration-300 group-hover/card:opacity-100" aria-hidden>
        <ZoomIn size={16} />
      </span>
      {source && (
        <span className={`absolute bottom-4 left-4 flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold shadow-lg ${source.className}`}>
          <source.Icon size={13} /> {source.label}
        </span>
      )}
    </button>
  )
}

/** Chat-shaped skeleton shown only while developing, until real screenshots are added. */
function PlaceholderShot({ source }) {
  const accent = { whatsapp: 'bg-[#25d366]/70', messenger: 'bg-[#0a7cff]/70', facebook: 'bg-[#1877f2]/70' }[source]
  return (
    <span className="flex h-[360px] flex-col gap-3 p-4">
      <span className="flex items-center gap-2 border-b border-line pb-3">
        <span className="h-8 w-8 rounded-full bg-fg/15" />
        <span className="h-2.5 w-24 rounded-full bg-fg/15" />
      </span>
      <span className="h-9 w-3/4 rounded-2xl rounded-tl-sm bg-fg/10" />
      <span className={`ml-auto h-7 w-1/2 rounded-2xl rounded-tr-sm ${accent}`} />
      <span className="h-14 w-4/5 rounded-2xl rounded-tl-sm bg-fg/10" />
      <span className="h-9 w-2/3 rounded-2xl rounded-tl-sm bg-fg/10" />
      <span className={`ml-auto h-7 w-2/5 rounded-2xl rounded-tr-sm ${accent}`} />
      <span className="mt-auto pb-9 text-center text-[11px] font-medium text-muted">Review screenshot goes here</span>
    </span>
  )
}

/** Full-screen viewer: arrows, keyboard (← → Esc) and swipe. */
function Lightbox({ shots, index, onChange }) {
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
          aria-label="Review screenshot"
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
            <button type="button" onClick={(e) => (e.stopPropagation(), go(-1))} aria-label="Previous review" className={`${arrow} absolute left-3 hidden sm:grid`}>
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
            {shot.placeholder ? (
              <span className="block w-[min(88vw,360px)]">
                <PlaceholderShot source={shot.source} />
              </span>
            ) : (
              <img src={shot.src} alt={shot.alt} className="block max-h-[88dvh] w-auto max-w-[min(94vw,600px)] rounded-2xl object-contain" />
            )}
          </motion.div>

          {shots.length > 1 && (
            <button type="button" onClick={(e) => (e.stopPropagation(), go(1))} aria-label="Next review" className={`${arrow} absolute right-3 hidden sm:grid`}>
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
