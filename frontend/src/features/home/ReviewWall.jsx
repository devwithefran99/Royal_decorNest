import { useState } from 'react'
import { FaFacebook, FaFacebookMessenger, FaTiktok, FaWhatsapp } from 'react-icons/fa'
import { LuZoomIn as ZoomIn } from 'react-icons/lu'
import { getReviewShots } from '../../api/catalog'
import Lightbox from '../../components/ui/Lightbox'
import Reveal from '../../components/ui/Reveal'
import { SHOP } from '../../lib/format'
import { useCatalogReady } from '../../lib/shopData'

const SOURCES = {
  facebook: { label: 'Facebook', Icon: FaFacebook, className: 'bg-[#1877f2] text-white' },
  messenger: { label: 'Messenger', Icon: FaFacebookMessenger, className: 'bg-gradient-to-br from-[#0a7cff] to-[#a033ff] text-white' },
  whatsapp: { label: 'WhatsApp', Icon: FaWhatsapp, className: 'bg-[#25d366] text-white' },
  tiktok: { label: 'TikTok', Icon: FaTiktok, className: 'bg-black text-white' },
}

/** Screenshots of customers' messages, from the admin (Reviews → Homepage Screenshots). None: no section. */
export default function ReviewWall() {
  const [open, setOpen] = useState(null) // index into shots, or null

  useCatalogReady() // shows the section when the shop's data arrives

  const shots = getReviewShots().map((shot, i) => ({
    ...shot,
    index: i,
    alt: `Customer review ${i + 1}${SOURCES[shot.source] ? ` on ${SOURCES[shot.source].label}` : ''}`,
  }))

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
            Messages our customers sent us after their orders arrived, on Facebook, Messenger, WhatsApp and TikTok. Tap any one to read it.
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
        <MarqueeRow items={shots} onOpen={setOpen} />
      </div>

      <Lightbox shots={shots} index={open} onChange={setOpen} label="Review screenshot" />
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
  const source = SOURCES[shot.source]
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
        <img src={shot.src} alt={shot.alt} loading="lazy" decoding="async" className="block max-h-[420px] w-full object-cover object-top" />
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
