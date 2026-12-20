import { motion } from 'framer-motion'

export default function PageHeader({ eyebrow, title, subtitle }) {
  return (
    <section className="grain relative overflow-hidden pt-36 pb-14">
      <div aria-hidden className="absolute -top-32 right-0 h-96 w-96 rounded-full bg-gold-400/15 blur-[100px]" />
      <div className="container-x relative">
        <motion.p className="eyebrow" initial={{ opacity: 0 }} animate={{ opacity: 1 }}>
          {eyebrow}
        </motion.p>
        <h1 className="mt-4 overflow-hidden font-display text-5xl leading-tight sm:text-6xl">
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
            className="mt-4 max-w-xl text-muted"
            initial={{ opacity: 0, y: 10 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ delay: 0.3 }}
          >
            {subtitle}
          </motion.p>
        )}
      </div>
    </section>
  )
}
