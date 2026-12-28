import { useEffect, useRef } from 'react'
import { useLocation } from 'react-router'
import { api } from '../api/client'

const TITLE = 'Royal DecorNest'

/**
 * Keeps the tab title and Google's tags right while moving between pages.
 * The words come from the backend (app/Services/Seo.php), which also puts them
 * in the first page it sends, so they are written in one place only.
 */
export function useSeo() {
  const { pathname, search } = useLocation()
  // The live server already filled in the first page; the development server did not
  const ready = useRef(document.querySelector('meta[property="og:title"]') ? pathname + search : null)

  useEffect(() => {
    if (ready.current === pathname + search) return
    ready.current = null
    let current = true
    const from = new URLSearchParams(search)
    const ask = new URLSearchParams({ path: pathname })
    for (const key of ['sub', 'q']) if (from.get(key)) ask.set(key, from.get(key))

    api(`/seo?${ask}`, { timeout: 10000 })
      .then((page) => current && show(page))
      .catch(() => current && (document.title = TITLE)) // better than the last page's title
    return () => {
      current = false
    }
  }, [pathname, search])
}

function show({ title, description, canonical, index }) {
  document.title = title
  tag('meta[name="description"]', 'meta', { name: 'description', content: description })
  tag('meta[name="robots"]', 'meta', { name: 'robots', content: index ? 'index, follow, max-image-preview:large' : 'noindex' })
  if (canonical) tag('link[rel="canonical"]', 'link', { rel: 'canonical', href: canonical })
  else document.querySelector('link[rel="canonical"]')?.remove()
}

function tag(selector, name, attributes) {
  const el = document.querySelector(selector) ?? document.head.appendChild(document.createElement(name))
  Object.entries(attributes).forEach(([key, value]) => el.setAttribute(key, value))
}
