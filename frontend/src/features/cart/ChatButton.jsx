import { useEffect, useId, useRef, useState } from 'react'
import { useLocation } from 'react-router'
import { AnimatePresence, motion } from 'framer-motion'
import { LuMessageCircleMore as MessageCircleMore, LuX as X } from 'react-icons/lu'
import { SOCIALS } from '../../data/socials'

const pop = { type: 'spring', stiffness: 420, damping: 28 }

/**
 * A softly blinking chat button that shows our four social apps: beside the tab
 * on desktop (`tab`) when the mouse is over it, stacked above the round button on
 * phones with one tap. Closes on Escape, a tap elsewhere or a new page.
 */
export default function ChatButton({ tab = false }) {
  const { pathname } = useLocation()
  const [open, setOpen] = useState(false)
  const box = useRef(null)
  const button = useRef(null)
  const listId = useId()
  const leaving = useRef(0)

  useEffect(() => setOpen(false), [pathname])
  useEffect(() => () => clearTimeout(leaving.current), [])

  // Only a real mouse hovers; a finger also sends "enter", just before its tap
  const hover = (over) => (e) => {
    if (!tab || e.pointerType !== 'mouse') return
    clearTimeout(leaving.current)
    if (over) setOpen(true)
    else leaving.current = setTimeout(() => setOpen(false), 250) // time to cross the gap to the icons
  }

  // The mouse already opened it by hovering, so its click must not close it again
  const onPress = (e) => setOpen(tab && e.nativeEvent.pointerType === 'mouse' ? true : !open)

  useEffect(() => {
    if (!open) return
    // The path, not `contains`: what was clicked may be gone by now, like the blinking layer
    const onClick = (e) => !e.composedPath().includes(box.current) && setOpen(false)
    const onKey = (e) => {
      if (e.key !== 'Escape') return
      setOpen(false)
      button.current?.focus()
    }
    document.addEventListener('click', onClick)
    document.addEventListener('keydown', onKey)
    return () => {
      document.removeEventListener('click', onClick)
      document.removeEventListener('keydown', onKey)
    }
  }, [open])

  return (
    <>
      {/* Phones: the page dims, so the labels are easy to read */}
      <AnimatePresence>
        {open && !tab && (
          <motion.div
            aria-hidden
            className="fixed inset-0 z-30 bg-black/50 backdrop-blur-[2px] lg:hidden"
            initial={{ opacity: 0 }}
            animate={{ opacity: 1 }}
            exit={{ opacity: 0 }}
            transition={{ duration: 0.2 }}
          />
        )}
      </AnimatePresence>

      <div ref={box} onPointerEnter={hover(true)} onPointerLeave={hover(false)} className={tab ? 'relative' : 'fixed right-3 bottom-[calc(6.25rem+env(safe-area-inset-bottom))] z-30 lg:hidden'}>
        <AnimatePresence>
          {open && (
            <motion.ul
              id={listId}
              className={
                tab
                  ? 'absolute top-0 right-full mr-3 flex h-full items-center gap-1 rounded-2xl border border-line bg-surface px-2 shadow-[0_15px_40px_-10px_rgb(0_0_0/0.45)]'
                  : 'absolute right-1 bottom-full mb-4 flex flex-col-reverse gap-3'
              }
              initial={tab ? { opacity: 0, x: 16 } : { opacity: 0 }}
              animate={tab ? { opacity: 1, x: 0 } : { opacity: 1 }}
              exit={tab ? { opacity: 0, x: 16 } : { opacity: 0 }}
              transition={{ duration: 0.2 }}
            >
              {SOCIALS.map(({ label, href, Icon, color }, i) => (
                <motion.li
                  key={label}
                  initial={tab ? { opacity: 0, x: 20 } : { opacity: 0, y: 20, scale: 0.7 }}
                  animate={{ opacity: 1, x: 0, y: 0, scale: 1 }}
                  transition={{ ...pop, delay: (tab ? SOCIALS.length - 1 - i : i) * 0.05 }}
                >
                  <a
                    href={href}
                    target="_blank"
                    rel="noreferrer"
                    onClick={() => setOpen(false)}
                    className={
                      tab
                        ? 'group flex w-[4.25rem] flex-col items-center gap-1 text-[11px] font-medium text-fg'
                        : 'flex items-center justify-end gap-3 active:scale-95'
                    }
                  >
                    {!tab && <span className="rounded-full bg-surface px-3.5 py-1.5 text-sm font-semibold text-fg shadow-lg">{label}</span>}
                    <span
                      className={`grid place-items-center rounded-full text-white ${color} ${
                        tab ? 'h-10 w-10 transition group-hover:scale-110' : 'h-12 w-12 shadow-lg'
                      }`}
                    >
                      <Icon size={tab ? 20 : 24} />
                    </span>
                    {tab && label}
                  </a>
                </motion.li>
              ))}
            </motion.ul>
          )}
        </AnimatePresence>

        <button
          ref={button}
          type="button"
          onClick={onPress}
          aria-expanded={open}
          aria-controls={open ? listId : undefined}
          aria-label={open ? 'Close chat options' : 'Chat with us'}
          className={`relative grid place-items-center bg-gradient-to-br from-gold-300 via-gold-400 to-gold-600 text-ink ring-1 ring-gold-400/40 transition-all duration-300 ${
            tab
              ? 'h-[4.5rem] w-[4.5rem] rounded-l-2xl shadow-[0_10px_30px_-8px_rgb(0_0_0/0.5)] hover:w-20'
              : 'h-14 w-14 rounded-full shadow-[0_10px_25px_-6px_rgb(0_0_0/0.45)] active:scale-95'
          }`}
        >
          {!open && <span aria-hidden className="pointer-events-none absolute inset-0 animate-chat-blink rounded-[inherit]" />}
          <AnimatePresence mode="wait" initial={false}>
            <motion.span
              key={open && !tab ? 'close' : 'chat'}
              initial={{ rotate: -60, opacity: 0, scale: 0.6 }}
              animate={{ rotate: 0, opacity: 1, scale: 1 }}
              exit={{ rotate: 60, opacity: 0, scale: 0.6 }}
              transition={{ duration: 0.15 }}
            >
              {open && !tab ? <X size={28} /> : <MessageCircleMore size={tab ? 34 : 28} />}
            </motion.span>
          </AnimatePresence>
        </button>
      </div>
    </>
  )
}
