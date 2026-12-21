/** Pill buttons for picking one option (colour, size). Hidden when there is only one choice. */
export default function OptionPicker({ label, value, options, onChange, compact = false }) {
  if (options.length < 2) return null
  return (
    <fieldset className={compact ? 'mt-5' : 'mt-8'}>
      <legend className="text-sm">
        {label}: <span className="text-muted">{value}</span>
      </legend>
      <div className={`flex flex-wrap gap-2 ${compact ? 'mt-2' : 'mt-3'}`}>
        {options.map((o) => (
          <button
            key={o}
            type="button"
            onClick={() => onChange(o)}
            aria-pressed={o === value}
            className={`rounded-full border text-sm transition ${compact ? 'px-4 py-2' : 'px-5 py-2.5'} ${
              o === value ? 'border-gold-400 bg-gold-400/10 text-gold-500 dark:text-gold-300' : 'border-line hover:border-gold-400'
            }`}
          >
            {o}
          </button>
        ))}
      </div>
    </fieldset>
  )
}
