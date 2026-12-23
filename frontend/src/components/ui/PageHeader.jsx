import { motion } from 'framer-motion'

/** Top of an inner page. `children` (e.g. a button) sit under the subtitle, on the same background. */
export default function PageHeader({ eyebrow, title, subtitle, children }) {
  return (
    <section className="grain relative overflow-hidden pt-24 pb-8 sm:pt-32 sm:pb-12">
      <div aria-hidden className="absolute -top-32 right-[max(0px,calc(50%-50rem))] h-96 w-96 rounded-full bg-gold-400/15 blur-[100px]" />
      <div className="container-x relative">
        <motion.p className="eyebrow" initial={{ opacity: 0 }} animate={{ opacity: 1 }}>
          {eyebrow}
        </motion.p>
        <h1 className="mt-3 overflow-hidden font-display text-4xl leading-tight sm:mt-4 sm:text-5xl lg:text-6xl">
          <motion.span
            className="block"
            initial={{ y: '100%' }}
            animate={{ y: 0 }}
            transition={{ duration: 0.9, ease: [0.22, 1, 0.36, 1] }}
          >
            {title}
          </motion.span>
        </h1>
        {subtitle && (
          <motion.p
            className="mt-3 max-w-xl text-muted sm:mt-4"
            initial={{ opacity: 0, y: 10 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ delay: 0.3 }}
          >
            {subtitle}
          </motion.p>
        )}
        {children && <div className="mt-6 sm:mt-8">{children}</div>}
      </div>
    </section>
  )
}
