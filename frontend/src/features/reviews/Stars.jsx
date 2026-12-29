import { LuStar as Star } from 'react-icons/lu'

/** Five stars, filled up to `value` (rounded). */
export default function Stars({ value, size = 16, className = '' }) {
  return (
    <span role="img" aria-label={`${value} out of 5 stars`} className={`inline-flex gap-0.5 text-gold-400 ${className}`}>
      {[1, 2, 3, 4, 5].map((n) => (
        <Star key={n} size={size} fill={n <= Math.round(value) ? 'currentColor' : 'none'} aria-hidden />
      ))}
    </span>
  )
}
