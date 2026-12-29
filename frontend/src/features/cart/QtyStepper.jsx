import { LuMinus as Minus, LuPlus as Plus } from 'react-icons/lu'
import { toBnDigits } from '../../lib/format'

/** `max` stops the plus button at the stock; `bn` shows it in Bangla. */
export default function QtyStepper({ value, onChange, small = false, max = Infinity, disabled = false, bn = false }) {
  const button = `grid ${small ? 'h-8 w-8' : 'h-12 w-12'} place-items-center hover:text-gold-400 disabled:pointer-events-none disabled:opacity-30`
  return (
    <div className="inline-flex items-center rounded-full border border-line">
      <button type="button" className={button} disabled={disabled || value <= 1} onClick={() => onChange(value - 1)} aria-label={bn ? 'সংখ্যা কমান' : 'Decrease quantity'}>
        <Minus size={small ? 13 : 16} />
      </button>
      <span className={`${small ? 'w-6 text-xs' : 'w-8 text-sm'} text-center font-semibold`} aria-live="polite">
        {bn ? toBnDigits(value) : value}
      </span>
      <button type="button" className={button} disabled={disabled || value >= max} onClick={() => onChange(value + 1)} aria-label={bn ? 'সংখ্যা বাড়ান' : 'Increase quantity'}>
        <Plus size={small ? 13 : 16} />
      </button>
    </div>
  )
}
