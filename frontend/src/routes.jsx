import { lazy, Suspense } from 'react'
import { createBrowserRouter } from 'react-router'
import Layout from './components/layout/Layout'
import Home from './pages/Home'

// Home loads immediately; other pages load on demand to keep the first visit fast.
const Shop = lazy(() => import('./pages/Shop'))
const ProductDetail = lazy(() => import('./pages/ProductDetail'))
const Cart = lazy(() => import('./pages/Cart'))
const Checkout = lazy(() => import('./pages/Checkout'))
const OrderSuccess = lazy(() => import('./pages/OrderSuccess'))
const About = lazy(() => import('./pages/About'))
const Contact = lazy(() => import('./pages/Contact'))
const Account = lazy(() => import('./pages/Account'))
const ContentPage = lazy(() => import('./pages/ContentPage'))
const NotFound = lazy(() => import('./pages/NotFound'))

const page = (Component) => (
  <Suspense fallback={<div className="min-h-screen" />}>
    <Component />
  </Suspense>
)

export const router = createBrowserRouter([
  {
    element: <Layout />,
    children: [
      { path: '/', element: <Home /> },
      { path: '/shop', element: page(Shop) },
      { path: '/category/:slug', element: page(Shop) },
      { path: '/products/:slug', element: page(ProductDetail) },
      { path: '/cart', element: page(Cart) },
      { path: '/checkout', element: page(Checkout) },
      { path: '/order/:number', element: page(OrderSuccess) },
      { path: '/about', element: page(About) },
      { path: '/contact', element: page(Contact) },
      { path: '/account', element: page(Account) },
      { path: '/page/:page', element: page(ContentPage) },
      { path: '*', element: page(NotFound) },
    ],
  },
])
