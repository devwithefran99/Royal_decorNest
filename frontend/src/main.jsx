import { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
import { RouterProvider } from 'react-router'
import '@fontsource-variable/inter'
// Bangla letters (Inter has none); used automatically wherever Bangla text appears.
import '@fontsource/hind-siliguri/400.css'
import '@fontsource/hind-siliguri/500.css'
import '@fontsource/hind-siliguri/600.css'
import './index.css'
import { router } from './routes'

// public/preloader.js shows the preloader and resolves __rdReady as its curtains open,
// so the page's entrance animations play in view instead of behind it.
;(window.__rdReady || Promise.resolve()).then(() => {
  createRoot(document.getElementById('root')).render(
    <StrictMode>
      <RouterProvider router={router} />
    </StrictMode>,
  )
})
