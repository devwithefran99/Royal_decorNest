import { useState } from 'react'
import { firstVariant } from '../../api/catalog'

const FIELDS = ['design', 'color', 'size']
const LABELS = { design: 'Design', color: 'Colour', size: 'Size' }
const unique = (list) => [...new Set(list)]

/**
 * The chosen design + colour + size. Not every mix exists, so a choice moves the ones after it
 * to something it really has, and finished choices are disabled.
 * `sure` is false while the customer has not chosen between several kinds; then nothing looks chosen.
 */
export function useVariant(product) {
  const { variants } = product
  const [variant, setVariant] = useState(() => firstVariant(variants))
  const [sure, setSure] = useState(variants.length === 1)

  /** What is left after the choices before this field. */
  const within = (field) => {
    if (!sure) return variants
    const before = FIELDS.slice(0, FIELDS.indexOf(field))
    return variants.filter((v) => before.every((f) => v[f] === variant[f]))
  }

  return {
    variant,
    sure,
    pickers: FIELDS.map((field) => ({
      field,
      label: LABELS[field],
      value: sure ? variant[field] : null,
      options: unique(variants.map((v) => v[field])).map((value) => {
        const same = within(field).filter((v) => v[field] === value)
        return {
          value,
          label: value || 'Standard',
          disabled: !same.some((v) => v.available > 0),
          image: field === 'size' ? null : (same.find((v) => v.image)?.image ?? null),
        }
      }),
    })),
    /** Returns the new variant. */
    pick: (field, value) => {
      const choices = within(field).filter((v) => v[field] === value)
      const alike = (v) => FIELDS.filter((f) => v[f] === variant[f]).length
      const inStock = choices.filter((v) => v.available > 0)
      const next = (inStock.length ? inStock : choices).sort((a, b) => alike(b) - alike(a))[0] ?? variant
      setVariant(next)
      setSure(true)
      return next
    },
  }
}
