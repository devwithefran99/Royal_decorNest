import { Link } from 'react-router'

const styles = {
  gold: 'bg-gradient-to-r from-gold-500 via-gold-300 to-gold-500 bg-[length:200%_auto] text-ink hover:bg-right shadow-[0_8px_30px_-8px_rgb(229_181_46/0.6)]',
  outline: 'border border-gold-400/60 text-fg hover:bg-gold-400 hover:text-ink',
  ghost: 'text-fg hover:text-gold-400',
}

/** Button or link with brand styles. Pass `to` to render a router link. */
export default function Button({ to, variant = 'gold', className = '', children, ...props }) {
  const cls = `inline-flex items-center justify-center gap-2 rounded-full px-7 py-3.5 text-sm font-semibold tracking-wide transition-all duration-500 disabled:opacity-50 ${styles[variant]} ${className}`
  if (to) {
    return (
      <Link to={to} className={cls} {...props}>
        {children}
      </Link>
    )
  }
  return (
    <button className={cls} {...props}>
      {children}
    </button>
  )
}
