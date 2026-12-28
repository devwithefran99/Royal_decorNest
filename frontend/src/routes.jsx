import { lazy, Suspense } from 'react'
import { createBrowserRouter, Navigate } from 'react-router'
import Layout from './components/layout/Layout'
import Home from './pages/Home'
import { catalogLoaded } from './api/catalog'
import { shopLoader } from './lib/shopData'

// Home loads immediately; other pages load on demand to keep the first visit fast.
const Shop = lazy(() => import('./pages/Shop'))
const ProductDetail = lazy(() => import('./pages/ProductDetail'))
const Cart = lazy(() => import('./pages/Cart'))
const Checkout = lazy(() => import('./pages/Checkout'))
const OrderSuccess = lazy(() => import('./pages/OrderSuccess'))
const TrackOrder = lazy(() => import('./pages/TrackOrder'))
const About = lazy(() => import('./pages/About'))
const Contact = lazy(() => import('./pages/Contact'))
const Account = lazy(() => import('./pages/Account'))
const ContentPage = lazy(() => import('./pages/ContentPage'))
const LegalPage = lazy(() => import('./pages/LegalPage'))
const NotFound = lazy(() => import('./pages/NotFound'))

const page = (Component) => (
  <Suspense fallback={<div className="min-h-screen" />}>
    <Component />
  </Suspense>
)

export const router = createBrowserRouter([
  {
    id: 'root',
    element: <Layout />,
    loader: shopLoader,
    // Loaded once; after a failure, moving to another page tries again
    shouldRevalidate: () => !catalogLoaded(),
    HydrateFallback: () => <div className="min-h-screen" />,
    children: [
      { path: '/', element: <Home /> },
      { path: '/shop', element: page(Shop) },
      { path: '/category/:slug', element: page(Shop) },
      { path: '/products/:slug', element: page(ProductDetail) },
      { path: '/cart', element: page(Cart) },
      { path: '/checkout', element: page(Checkout) },
      { path: '/order/:number', element: page(OrderSuccess) },
      { path: '/track', element: page(TrackOrder) },
      { path: '/about', element: page(About) },
      { path: '/contact', element: page(Contact) },
      { path: '/account', element: page(Account) },
      { path: '/privacy-policy', element: page(() => <LegalPage key="privacy" doc="privacy" />) },
      { path: '/terms-and-conditions', element: page(() => <LegalPage key="terms" doc="terms" />) },
      // Old addresses of the two pages
      { path: '/page/privacy', element: <Navigate to="/privacy-policy" replace /> },
      { path: '/page/terms', element: <Navigate to="/terms-and-conditions" replace /> },
      { path: '/page/:page', element: page(ContentPage) },
      { path: '*', element: page(NotFound) },
    ],
  },
])
