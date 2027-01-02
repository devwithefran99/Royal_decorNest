import { useEffect } from 'react'
import { Outlet, ScrollRestoration, useLocation } from 'react-router'
import Lenis from 'lenis'
import Header from './Header'
import Footer from './Footer'
import BottomNav from './BottomNav'
import CartDrawer from '../../features/cart/CartDrawer'
import FlyToCart from '../../features/cart/FlyToCart'
import BuySheet from '../../features/catalog/BuySheet'
import QuickView from '../../features/catalog/QuickView'
import { useSeo } from '../../lib/useSeo'
import { useOnProductPage } from '../../lib/useOnProductPage'
import { useAuth } from '../../store/authStore'

export default function Layout() {
  useSmoothScroll()
  useSeo()
  const onProductPage = useOnProductPage()
  // Confirm a saved sign-in is still valid (signs out if the account was blocked)
  useEffect(() => {
    useAuth.getState().check()
  }, [])
  return (
    <>
      <a href="#main" className="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded focus:bg-gold-400 focus:px-3 focus:py-2 focus:text-ink">
        Skip to content
      </a>
      <Header />
      {/* Short pages stretch, so the footer always sits at the bottom of the screen */}
      <div className="flex min-h-svh flex-col">
        <main id="main" className="flex-1">
          <Outlet />
        </main>
        <Footer />
      </div>
      {/* Room under the footer so the mobile bottom nav (or the product page's buttons) never covers it */}
      <div aria-hidden className="h-24 bg-surface lg:hidden" />
      {!onProductPage && <BottomNav />}
      <CartDrawer />
      <QuickView />
      <BuySheet />
      <FlyToCart />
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
