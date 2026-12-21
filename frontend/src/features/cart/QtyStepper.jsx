import { LuMinus as Minus, LuPlus as Plus } from 'react-icons/lu'

export default function QtyStepper({ value, onChange, small = false }) {
  const size = small ? 'h-8 w-8' : 'h-12 w-12'
  return (
    <div className="inline-flex items-center rounded-full border border-line">
      <button className={`grid ${size} place-items-center hover:text-gold-400`} onClick={() => onChange(value - 1)} aria-label="Decrease quantity">
        <Minus size={small ? 13 : 16} />
      </button>
      <span className={`${small ? 'w-6 text-xs' : 'w-8 text-sm'} text-center font-semibold`} aria-live="polite">
        {value}
      </span>
      <button className={`grid ${size} place-items-center hover:text-gold-400`} onClick={() => onChange(value + 1)} aria-label="Increase quantity">
        <Plus size={small ? 13 : 16} />
      </button>
    </div>
  )
}
