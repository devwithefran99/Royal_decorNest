import { useEffect, useState } from 'react'
import { Link, NavLink } from 'react-router'
import { motion } from 'framer-motion'
import {
  LuCalendarDays as CalendarDays,
  LuCircleCheck as CheckCircle2,
  LuClock as Clock,
  LuMail as Mail,
  LuMapPin as MapPin,
  LuMessageCircle as MessageCircle,
  LuPhone as Phone,
  LuPrinter as Printer,
} from 'react-icons/lu'
import PageHeader from '../components/ui/PageHeader'
import Reveal from '../components/ui/Reveal'
import { LEGAL, LEGAL_LINKS } from '../data/legal'
import { SHOP } from '../lib/format'

// Privacy policy and terms pages: table of contents, numbered sections, contact box.
export default function LegalPage({ doc }) {
  const data = LEGAL[doc]
  const [current, setCurrent] = useState(data.sections[0].id)

  const words = data.sections.flatMap((s) => s.body).map(textOf).join(' ').split(/\s+/).length
  const minutes = Math.max(1, Math.round(words / 220))

  useEffect(() => {
    document.title = `${data.title} | Royal DecorNest`
  }, [data.title])

  // Highlight the section being read in the table of contents.
  useEffect(() => {
    const els = data.sections.map((s) => document.getElementById(s.id)).filter(Boolean)
    const io = new IntersectionObserver(
      (entries) => {
        const visible = entries.filter((e) => e.isIntersecting).sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top)
        if (visible[0]) setCurrent(visible[0].target.id)
      },
      { rootMargin: '-120px 0px -60% 0px' },
    )
    els.forEach((el) => io.observe(el))
    return () => io.disconnect()
  }, [data.sections])

  function jump(e, id) {
    e.preventDefault()
    const el = document.getElementById(id)
    if (!el) return
    if (window.__lenis) window.__lenis.scrollTo(el, { offset: -110 })
    else el.scrollIntoView({ behavior: 'smooth', block: 'start' })
    history.replaceState(null, '', `#${id}`)
    setCurrent(id)
  }

  return (
    <>
      <PageHeader eyebrow="Legal" title={data.title} subtitle={data.intro} />

      <div className="container-x">
        {/* Switch between legal pages + meta */}
        <div className="-mt-4 mb-10 flex flex-wrap items-center gap-x-6 gap-y-3 border-y border-line py-4 text-sm print:hidden">
          <nav aria-label="Legal pages" className="flex flex-wrap gap-2">
            {LEGAL_LINKS.map(([to, label]) => (
              <NavLink
                key={to}
                to={to}
                className={({ isActive }) =>
                  `rounded-full border px-4 py-1.5 transition ${
                    isActive ? 'border-gold-400 bg-gold-400 text-ink' : 'border-line text-fg/80 hover:border-gold-400'
                  }`
                }
              >
                {label}
              </NavLink>
            ))}
          </nav>
          <div className="flex flex-wrap items-center gap-x-5 gap-y-2 text-xs text-muted sm:ml-auto sm:text-sm">
            <span className="flex items-center gap-1.5">
              <CalendarDays size={15} /> Last updated {data.updated}
            </span>
            <span className="flex items-center gap-1.5">
              <Clock size={15} /> {minutes} min read
            </span>
            <button type="button" onClick={() => window.print()} className="flex items-center gap-1.5 transition hover:text-gold-400">
              <Printer size={15} /> Print
            </button>
          </div>
        </div>

        <div className="grid grid-cols-1 gap-10 lg:grid-cols-[240px_minmax(0,1fr)] lg:gap-16">
          {/* Table of contents */}
          <aside className="min-w-0 print:hidden">
            <nav aria-label="On this page" className="lg:sticky lg:top-28">
              <p className="eyebrow mb-4">On this page</p>
              <ol className="no-scrollbar -mx-5 px-5 max-lg:flex max-lg:gap-2 max-lg:overflow-x-auto max-lg:pb-2 sm:-mx-8 sm:px-8 lg:mx-0 lg:space-y-1 lg:border-l lg:border-line lg:px-0">
                {data.sections.map((s, i) => {
                  const on = current === s.id
                  return (
                    <li key={s.id} className="shrink-0">
                      <a
                        href={`#${s.id}`}
                        onClick={(e) => jump(e, s.id)}
                        aria-current={on ? 'true' : undefined}
                        className={`flex gap-3 text-sm transition max-lg:rounded-full max-lg:border max-lg:px-3 max-lg:py-1.5 lg:-ml-px lg:border-l-2 lg:py-1.5 lg:pl-4 ${
                          on
                            ? 'border-gold-400 text-fg max-lg:bg-gold-400/10'
                            : 'border-transparent text-muted hover:text-fg max-lg:border-line'
                        }`}
                      >
                        <span className={`tabular-nums ${on ? 'text-gold-500 dark:text-gold-300' : ''}`}>{String(i + 1).padStart(2, '0')}</span>
                        <span className="whitespace-nowrap lg:whitespace-normal">{s.title}</span>
                      </a>
                    </li>
                  )
                })}
              </ol>
            </nav>
          </aside>

          <div className="min-w-0 max-w-3xl">
            {/* Key points */}
            <Reveal className="mb-12 rounded-3xl border border-gold-400/30 bg-gold-400/[0.06] p-5 sm:mb-14 sm:p-8">
              <p className="eyebrow">At a glance</p>
              <ul className="mt-5 grid gap-4 sm:grid-cols-2">
                {data.glance.map((g) => (
                  <li key={g} className="flex gap-3 text-sm leading-relaxed">
                    <CheckCircle2 size={18} className="mt-0.5 shrink-0 text-gold-500 dark:text-gold-300" />
                    <span>{g}</span>
                  </li>
                ))}
              </ul>
              <p className="mt-6 text-xs text-muted">This summary is for convenience. The full text below is what applies.</p>
            </Reveal>

            {/* Sections */}
            <div className="space-y-12">
              {data.sections.map((s, i) => (
                <section key={s.id} id={s.id} className="scroll-mt-28 border-b border-line pb-12 last:border-0">
                  <h2 className="flex items-baseline gap-3 font-display text-xl sm:gap-4 sm:text-[1.7rem]">
                    <span className="text-base tabular-nums text-gold-500 dark:text-gold-300">{String(i + 1).padStart(2, '0')}</span>
                    {s.title}
                  </h2>
                  <div className="mt-4 space-y-4 text-[15px] leading-relaxed text-fg/75 sm:mt-5 sm:pl-10 sm:text-base">
                    {s.body.map((b, j) => (
                      <Block key={j} block={b} />
                    ))}
                  </div>
                </section>
              ))}
            </div>

            {/* Contact */}
            <Reveal className="grain relative mt-14 overflow-hidden rounded-3xl bg-ink p-6 text-[#f5efe4] sm:p-10">
              <div aria-hidden className="absolute -top-20 -right-16 h-64 w-64 rounded-full bg-gold-400/25 blur-[90px]" />
              <div className="relative">
                <p className="eyebrow">Questions?</p>
                <h2 className="mt-3 font-display text-3xl">Talk to us</h2>
                <p className="mt-2 max-w-md text-sm text-[#a39b8c]">
                  If anything on this page is unclear, or you want to make a request about your information, get in touch.
                </p>
                <div className="mt-6 grid gap-3 text-sm sm:grid-cols-2">
                  <a href={`tel:+${SHOP.phoneIntl}`} className="flex items-center gap-3 rounded-2xl border border-white/10 p-4 transition hover:border-gold-400">
                    <Phone size={18} className="text-gold-400" /> {SHOP.phone}
                  </a>
                  <motion.a
                    whileHover={{ y: -2 }}
                    href={`https://wa.me/${SHOP.phoneIntl}`}
                    target="_blank"
                    rel="noreferrer"
                    className="flex items-center gap-3 rounded-2xl border border-white/10 p-4 transition hover:border-gold-400"
                  >
                    <MessageCircle size={18} className="text-gold-400" /> WhatsApp us
                  </motion.a>
                  <Link to="/contact" className="flex items-center gap-3 rounded-2xl border border-white/10 p-4 transition hover:border-gold-400">
                    <Mail size={18} className="text-gold-400" /> Contact form
                  </Link>
                  <p className="flex items-start gap-3 rounded-2xl border border-white/10 p-4">
                    <MapPin size={18} className="mt-0.5 shrink-0 text-gold-400" /> {SHOP.address}
                  </p>
                </div>
              </div>
            </Reveal>
          </div>
        </div>
      </div>
    </>
  )
}

function Block({ block }) {
  if (typeof block === 'string') return <p>{block}</p>
  if (block.list)
    return (
      <ul className="space-y-2.5">
        {block.list.map((item) => (
          <li key={item} className="flex gap-3">
            <span aria-hidden className="mt-2.5 h-1.5 w-1.5 shrink-0 rounded-full bg-gold-400" />
            <span>{item}</span>
          </li>
        ))}
      </ul>
    )
  if (block.note)
    return <p className="rounded-2xl border-l-4 border-gold-400 bg-surface-2 px-5 py-4 font-medium text-fg">{block.note}</p>
  return null
}

function textOf(block) {
  if (typeof block === 'string') return block
  return block.list?.join(' ') ?? block.note ?? ''
}
