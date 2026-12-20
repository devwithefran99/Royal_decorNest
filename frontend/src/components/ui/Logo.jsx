import { Link } from 'react-router'

// Official Royal DecorNest logo (transparent, works on day and night mode).
export default function Logo({ className = '' }) {
  return (
    <Link to="/" className={`group block shrink-0 ${className}`} aria-label="Royal DecorNest home">
      <img
        src="/logo.webp"
        alt="Royal DecorNest"
        width="720"
        height="272"
        className="h-11 w-auto drop-shadow-[0_2px_8px_rgb(0_0_0/0.25)] transition-transform duration-500 group-hover:scale-[1.03] sm:h-14"
      />
    </Link>
  )
}
