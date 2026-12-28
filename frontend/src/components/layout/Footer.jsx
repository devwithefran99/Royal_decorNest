import { Link } from 'react-router'
import { LuMail as Mail, LuMapPin as MapPin, LuPhone as Phone } from 'react-icons/lu'
import Logo from '../ui/Logo'
import { getCategories } from '../../api/catalog'
import { SHOP } from '../../lib/format'
import { useCatalogReady } from '../../lib/shopData'

const MAX_CATEGORIES = 6

const columns = (categories) => [
  {
    title: 'Shop',
    links: [
      ['/shop', 'All Products'],
      ...categories.slice(0, MAX_CATEGORIES).map((c) => [`/category/${c.slug}`, c.name]),
    ],
  },
  {
    title: 'Help',
    links: [
      ['/track', 'Track Order'],
      ['/page/faq', 'FAQ'],
      ['/page/shipping-returns', 'Shipping & Returns'],
      ['/privacy-policy', 'Privacy Policy'],
      ['/terms-and-conditions', 'Terms & Conditions'],
    ],
  },
  {
    title: 'Company',
    links: [
      ['/about', 'Our Story'],
      ['/contact', 'Contact'],
      ['/account', 'My Account'],
    ],
  },
]

export default function Footer() {
  useCatalogReady() // the categories appear after a retry
  const cols = columns(getCategories())

  return (
    <footer className="relative mt-12 overflow-hidden border-t border-line bg-surface sm:mt-16 lg:mt-24">
      <div
        aria-hidden
        className="pointer-events-none absolute -top-40 left-1/2 h-80 w-[60rem] -translate-x-1/2 rounded-full bg-gold-400/10 blur-3xl"
      />
      <div className="container-x relative grid grid-cols-2 gap-x-6 gap-y-8 py-10 sm:gap-12 sm:py-16 md:grid-cols-[1.4fr_1fr_1fr_1fr]">
        <div className="col-span-2 md:col-span-1">
          <Logo />
          <p className="mt-5 max-w-xs text-sm leading-relaxed text-muted">
            Bringing elegance to every corner of your home. Decor, gifts and kitchen delights under one roof.
          </p>
          <ul className="mt-6 space-y-3 text-sm text-muted">
            <li className="flex gap-3">
              <MapPin size={16} className="mt-0.5 shrink-0 text-gold-400" /> {SHOP.address}
            </li>
            <li className="flex gap-3">
              <Phone size={16} className="mt-0.5 shrink-0 text-gold-400" />
              <a href={`tel:+${SHOP.phoneIntl}`} className="hover:text-gold-400">
                {SHOP.phone}
              </a>
            </li>
            <li className="flex gap-3">
              <Mail size={16} className="mt-0.5 shrink-0 text-gold-400" /> Open every day
            </li>
          </ul>
        </div>
        {cols.map((c) => (
          <div key={c.title}>
            <h3 className="eyebrow">{c.title}</h3>
            <ul className="mt-4 space-y-2.5 sm:mt-5 sm:space-y-3">
              {c.links.map(([to, label]) => (
                <li key={to}>
                  <Link to={to} className="text-sm text-fg/80 transition hover:text-gold-400">
                    {label}
                  </Link>
                </li>
              ))}
            </ul>
          </div>
        ))}
      </div>
      <div className="container-x relative flex flex-col items-center justify-between gap-4 border-t border-line py-6 text-xs text-muted sm:flex-row">
        <p>© {new Date().getFullYear()} Royal DecorNest. All rights reserved.</p>
        <div className="flex items-center gap-5">
          <a href={SHOP.facebook} target="_blank" rel="noreferrer" className="hover:text-gold-400">
            Facebook
          </a>
          <a href={SHOP.tiktok} target="_blank" rel="noreferrer" className="hover:text-gold-400">
            TikTok
          </a>
          <span>Cash on Delivery across Bangladesh</span>
        </div>
      </div>
      <p className="relative pb-5 text-center text-[11px] text-muted/70">
        Developed by{' '}
        <a
          href="https://erfan-hossen.vercel.app/"
          target="_blank"
          rel="noreferrer"
          className="font-semibold text-gold-600 transition hover:text-gold-400 dark:text-gold-300"
        >
          Dev.Erfan
        </a>
      </p>
    </footer>
  )
}
