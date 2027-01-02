/**
 * Pill buttons for picking one option (design, colour, size), with its photo when it has one; `large` for
 * photos that must be seen well. Hidden when there is only one choice.
 * @param {{options: Array<{value: string, label: string, disabled: boolean, image?: string | null}>}} props
 */
export default function OptionPicker({ label, value, options, onChange, compact = false, large = false, className = '' }) {
  if (options.length < 2) return null
  return (
    <fieldset className={`${compact ? 'mt-5' : 'mt-8'} ${className}`}>
      <legend className="text-sm">
        {label}: <span className="text-muted">{options.find((o) => o.value === value)?.label ?? 'choose one'}</span>
      </legend>
      <div className={`flex flex-wrap gap-2 ${compact ? 'mt-2' : 'mt-3'}`}>
        {options.map((o) => (
          <button
            key={o.value}
            type="button"
            onClick={() => onChange(o.value)}
            disabled={o.disabled}
            aria-pressed={o.value === value}
            className={`flex items-center border text-sm transition ${
              large && o.image ? 'w-20 flex-col gap-1 rounded-2xl p-1 text-center text-xs' : `gap-2 rounded-full ${compact ? 'px-4 py-2' : 'px-5 py-2.5'} ${o.image ? 'py-1! pl-1!' : ''}`
            } ${
              o.value === value ? 'border-gold-400 bg-gold-400/10 text-gold-500 dark:text-gold-300' : 'border-line enabled:hover:border-gold-400'
            } disabled:cursor-not-allowed disabled:line-through disabled:opacity-40`}
          >
            {o.image && <img src={o.image} alt="" loading="lazy" className={large ? 'aspect-square w-full rounded-xl object-cover' : 'h-9 w-9 rounded-full object-cover'} />}
            <span className="max-w-full break-words">{o.label}</span>
          </button>
        ))}
      </div>
    </fieldset>
  )
}
