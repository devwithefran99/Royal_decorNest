import { useId, useState } from 'react'

// A product's picture: its photo when it has one, otherwise a drawn placeholder (SVG).

const PALETTES = {
  gold: { a: '#f3dc9b', b: '#c09640', c: '#7a5a20', bg1: '#2a2418', bg2: '#0f0d0a' },
  ivory: { a: '#fffaf0', b: '#e7dcc6', c: '#b8a682', bg1: '#2b2a27', bg2: '#121211' },
  noir: { a: '#4a4a50', b: '#1d1d21', c: '#0a0a0b', bg1: '#2a2620', bg2: '#0d0c0b' },
  emerald: { a: '#3fa07d', b: '#14634a', c: '#0b3a2b', bg1: '#1d2622', bg2: '#0b0f0d' },
  amber: { a: '#f5c27a', b: '#c47a2c', c: '#7a4310', bg1: '#2a2016', bg2: '#100c08' },
  rose: { a: '#f6d2cc', b: '#d99a92', c: '#8f5750', bg1: '#2a2122', bg2: '#100c0c' },
}

const SHAPES = {
  vase: (f, g) => (
    <>
      <path
        d="M170 92c0-10 8-14 30-14s30 4 30 14c0 14-14 18-14 36 0 22 50 44 50 104 0 52-30 84-66 84s-66-32-66-84c0-60 50-82 50-104 0-18-14-22-14-36z"
        fill={f}
      />
      <path d="M176 94c8 5 40 5 48 0" stroke={g} strokeWidth="3" fill="none" opacity=".9" />
      <path d="M144 236c30 10 82 10 112 0" stroke={g} strokeWidth="4" fill="none" opacity=".8" />
    </>
  ),
  jar: (f, g) => (
    <>
      <rect x="138" y="120" width="124" height="190" rx="30" fill={f} />
      <rect x="130" y="96" width="140" height="34" rx="12" fill={g} />
      <rect x="188" y="80" width="24" height="20" rx="8" fill={g} />
      <path d="M150 170h100" stroke={g} strokeWidth="3" opacity=".6" />
      <path d="M150 260h100" stroke={g} strokeWidth="3" opacity=".6" />
    </>
  ),
  bowl: (f, g) => (
    <>
      <path d="M100 200h200c0 62-44 100-100 100s-100-38-100-100z" fill={f} />
      <ellipse cx="200" cy="200" rx="100" ry="20" fill={g} />
      <ellipse cx="200" cy="200" rx="90" ry="14" fill={f} opacity=".7" />
      <rect x="170" y="296" width="60" height="12" rx="6" fill={g} />
    </>
  ),
  candle: (f, g) => (
    <>
      <rect x="150" y="170" width="100" height="140" rx="16" fill={f} />
      <ellipse cx="200" cy="170" rx="50" ry="12" fill={g} />
      <rect x="198" y="140" width="4" height="26" fill="#222" />
      <path d="M200 100c12 16 12 30 0 40-12-10-12-24 0-40z" fill="#ffd27a" />
      <path d="M200 112c6 9 6 17 0 22-6-5-6-13 0-22z" fill="#fff4d6" />
      <rect x="150" y="270" width="100" height="10" fill={g} opacity=".8" />
    </>
  ),
  plate: (f, g) => (
    <>
      <circle cx="200" cy="200" r="118" fill={g} />
      <circle cx="200" cy="200" r="110" fill={f} />
      <circle cx="200" cy="200" r="74" fill="none" stroke={g} strokeWidth="2" opacity=".7" />
      <circle cx="200" cy="200" r="70" fill={f} opacity=".6" />
    </>
  ),
  mug: (f, g) => (
    <>
      <path d="M140 140h110v130c0 22-18 40-40 40h-30c-22 0-40-18-40-40z" fill={f} />
      <path d="M250 170c40 0 40 70 0 70" stroke={g} strokeWidth="14" fill="none" />
      <ellipse cx="195" cy="140" rx="55" ry="10" fill={g} />
      <path d="M175 110c-6-10 6-16 0-26M205 110c-6-10 6-16 0-26" stroke={g} strokeWidth="3" fill="none" opacity=".5" />
    </>
  ),
  lamp: (f, g) => (
    <>
      <path d="M140 160h120l-24-80h-72z" fill="#f2e6cf" />
      <rect x="196" y="160" width="8" height="100" fill={g} />
      <rect x="150" y="260" width="100" height="44" rx="10" fill={f} />
      <path d="M160 272c20 8 40-4 60 6s30 0 30 0" stroke="#ffffff" strokeWidth="1.5" opacity=".25" fill="none" />
      <ellipse cx="200" cy="90" rx="90" ry="30" fill="#ffd27a" opacity=".12" />
    </>
  ),
  gift: (f, g) => (
    <>
      <rect x="120" y="170" width="160" height="140" rx="8" fill={f} />
      <rect x="110" y="140" width="180" height="40" rx="8" fill={f} />
      <rect x="192" y="140" width="16" height="170" fill={g} />
      <path d="M200 140c-20-40-70-40-56-10 8 16 56 10 56 10zM200 140c20-40 70-40 56-10-8 16-56 10-56 10z" fill={g} />
    </>
  ),
}

export default function ProductArt({ image, art, className = '', label }) {
  const [failedImage, setFailedImage] = useState(null)

  if (image && image !== failedImage) {
    return (
      <img
        src={image}
        alt={label ?? ''}
        loading="lazy"
        decoding="async"
        draggable={false}
        onError={() => setFailedImage(image)}
        className={`object-cover ${className}`}
      />
    )
  }
  return <Illustration art={art} className={className} label={label} />
}

function Illustration({ art, className, label }) {
  const id = useId().replace(/:/g, '')
  const pal = PALETTES[art?.palette] ?? PALETTES.gold
  const draw = SHAPES[art?.shape] ?? SHAPES.vase

  return (
    <svg
      viewBox="0 0 400 400"
      className={className}
      role="img"
      aria-label={label}
      preserveAspectRatio="xMidYMid slice"
    >
      <defs>
        <radialGradient id={`bg${id}`} cx="50%" cy="38%" r="75%">
          <stop offset="0" stopColor={pal.bg1} />
          <stop offset="1" stopColor={pal.bg2} />
        </radialGradient>
        <linearGradient id={`f${id}`} x1="0" x2="1" y1="0" y2="1">
          <stop offset="0" stopColor={pal.a} />
          <stop offset=".55" stopColor={pal.b} />
          <stop offset="1" stopColor={pal.c} />
        </linearGradient>
        <linearGradient id={`g${id}`} x1="0" x2="1">
          <stop offset="0" stopColor="#9c7731" />
          <stop offset=".5" stopColor="#f3dc9b" />
          <stop offset="1" stopColor="#9c7731" />
        </linearGradient>
      </defs>
      <rect width="400" height="400" fill={`url(#bg${id})`} />
      <ellipse cx="200" cy="330" rx="120" ry="14" fill="#000" opacity=".45" />
      {draw(`url(#f${id})`, `url(#g${id})`)}
    </svg>
  )
}
