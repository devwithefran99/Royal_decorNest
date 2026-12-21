import { useEffect, useState } from 'react'
import { useNavigate } from 'react-router'
import { AnimatePresence, motion } from 'framer-motion'
import { LuSearch as Search, LuX as X } from 'react-icons/lu'

export default function SearchOverlay({ open, onClose }) {
  const navigate = useNavigate()
  const [q, setQ] = useState('')

  useEffect(() => {
    if (!open) return
    const onKey = (e) => e.key === 'Escape' && onClose()
    window.addEventListener('keydown', onKey)
    return () => window.removeEventListener('keydown', onKey)
  }, [open, onClose])

  function submit(e) {
    e.preventDefault()
    if (!q.trim()) return
    navigate(`/shop?q=${encodeURIComponent(q.trim())}`)
    onClose()
  }

  return (
    <AnimatePresence>
      {open && (
        <motion.div
          className="fixed inset-0 z-50 bg-bg/85 backdrop-blur-xl"
          initial={{ opacity: 0 }}
          animate={{ opacity: 1 }}
          exit={{ opacity: 0 }}
          onClick={onClose}
        >
          <motion.form onSubmit={submit} onClick={(e) => e.stopPropagation()} className="container-x mt-32" initial={{ y: -20 }} animate={{ y: 0 }}>
            <p className="eyebrow mb-4">Search the collection</p>
            <div className="flex items-center gap-4 border-b-2 border-gold-400 pb-3">
              <Search size={24} className="text-gold-400" />
              <input
                autoFocus
                value={q}
                onChange={(e) => setQ(e.target.value)}
                placeholder="Vase, jar set, gift hamper…"
                className="w-full bg-transparent font-display text-2xl text-fg outline-none placeholder:text-muted sm:text-4xl"
              />
              <button type="button" onClick={onClose} aria-label="Close search">
                <X size={24} />
              </button>
            </div>
          </motion.form>
        </motion.div>
      )}
    </AnimatePresence>
  )
}
