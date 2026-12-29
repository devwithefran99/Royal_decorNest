import { LuArrowUpRight as ArrowUpRight } from 'react-icons/lu'
import Reveal from './Reveal'
import { SOCIALS } from '../../data/socials'

/** A row of round buttons in each app's own colour, for the footer and the phone menu. */
export function SocialIcons({ className = '' }) {
  return (
    <ul className={`flex gap-3 ${className}`}>
      {SOCIALS.map(({ label, href, Icon, color }) => (
        <li key={label}>
          <a
            href={href}
            target="_blank"
            rel="noreferrer"
            aria-label={`Royal DecorNest on ${label}`}
            title={label}
            className={`grid h-11 w-11 place-items-center rounded-full text-white transition hover:-translate-y-0.5 hover:shadow-lg ${color}`}
          >
            <Icon size={20} />
          </a>
        </li>
      ))}
    </ul>
  )
}

/** Big cards with the name of each app, for the contact page. */
export function SocialCards({ className = '' }) {
  return (
    <ul className={`grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-4 ${className}`}>
      {SOCIALS.map(({ label, action, href, Icon, color }, i) => (
        <Reveal as="li" key={label} delay={i * 0.06}>
          <a
            href={href}
            target="_blank"
            rel="noreferrer"
            className="group relative flex h-full flex-col gap-4 rounded-3xl border border-line bg-surface p-4 transition hover:-translate-y-1 hover:border-gold-400/60 hover:shadow-xl sm:p-6"
          >
            <span className={`grid h-12 w-12 place-items-center rounded-2xl text-white sm:h-14 sm:w-14 ${color}`}>
              <Icon size={26} />
            </span>
            <span>
              <span className="block font-display text-lg sm:text-xl">{label}</span>
              <span className="mt-0.5 block text-xs text-muted sm:text-sm">{action}</span>
            </span>
            <ArrowUpRight size={18} className="absolute top-4 right-4 text-muted transition group-hover:text-gold-400 sm:top-6 sm:right-6" />
          </a>
        </Reveal>
      ))}
    </ul>
  )
}
