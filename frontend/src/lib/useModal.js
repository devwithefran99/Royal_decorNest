import { useEffect } from 'react'

let open = 0 // one pop-up can open while another is still closing

/** While a pop-up is open: the page behind it does not scroll, Escape closes it, and `focusRef` gets the focus. */
export function useModal(onClose, focusRef) {
  useEffect(() => {
    const onKey = (e) => e.key === 'Escape' && onClose()
    window.addEventListener('keydown', onKey)
    open++
    document.documentElement.style.overflow = 'hidden'
    window.__lenis?.stop()
    focusRef.current?.focus({ preventScroll: true })
    return () => {
      window.removeEventListener('keydown', onKey)
      if (--open > 0) return
      document.documentElement.style.overflow = ''
      window.__lenis?.start()
    }
  }, [onClose, focusRef])
}
