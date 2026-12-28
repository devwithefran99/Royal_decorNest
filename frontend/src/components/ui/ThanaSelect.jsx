import { THANAS } from '../../lib/thanas'

const TEXT = {
  bn: { first: 'আগে জেলা বেছে নিন', choose: 'থানা বেছে নিন' },
  en: { first: 'Choose your district first', choose: 'Choose your thana' },
}

/** The thanas of one district. Clear the value when the district changes. */
export default function ThanaSelect({ district, value, onChange, lang = 'en', invalid = false }) {
  const text = TEXT[lang]
  const thanas = THANAS[district] ?? []
  const options = lang === 'bn' ? thanas : thanas.map(([name]) => [name, name]).sort((a, b) => a[1].localeCompare(b[1]))

  return (
    <select className="input" value={value} onChange={(e) => onChange(e.target.value)} disabled={!district} aria-invalid={invalid}>
      {!value && <option value="">{district ? text.choose : text.first}</option>}
      {options.map(([name, label]) => <option key={name} value={name}>{label}</option>)}
    </select>
  )
}
