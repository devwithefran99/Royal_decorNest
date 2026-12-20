import { useEffect } from 'react'
import { Outlet, ScrollRestoration, useLocation } from 'react-router'
import { MessageCircle } from 'lucide-react'
import Lenis from 'lenis'
import Header from './Header'
import Footer from './Footer'
import CartDrawer from '../../features/cart/CartDrawer'
import { SHOP } from '../../lib/format'

export default function Layout() {
  useSmoothScroll()
  return (
    <>
      <a href="#main" className="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded focus:bg-gold-400 focus:px-3 focus:py-2 focus:text-ink">
        Skip to content
      </a>
      <Header />
      <main id="main">
        <Outlet />
      </main>
      <Footer />
      <CartDrawer />
      <a
        href={`https://wa.me/${SHOP.phoneIntl}`}
        target="_blank"
        rel="noreferrer"
        aria-label="Chat with us on WhatsApp"
        className="fixed right-5 bottom-5 z-30 grid h-14 w-14 place-items-center rounded-full bg-[#25d366] text-white shadow-lg shadow-black/30 transition hover:scale-110"
      >
        <MessageCircle size={26} />
      </a>
      <ScrollRestoration />
    </>
  )
}

/** Buttery smooth scrolling on desktop; native scrolling on touch and for reduced motion. */
function useSmoothScroll() {
  const { pathname } = useLocation()
  useEffect(() => {
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches
    if (reduce) return
    const lenis = new Lenis({ duration: 1.1, smoothWheel: true })
    let id = requestAnimationFrame(function raf(t) {
      lenis.raf(t)
      id = requestAnimationFrame(raf)
    })
    window.__lenis = lenis
    return () => {
      cancelAnimationFrame(id)
      lenis.destroy()
    }
  }, [])
  useEffect(() => {
    window.__lenis?.scrollTo(0, { immediate: true })
  }, [pathname])
}
