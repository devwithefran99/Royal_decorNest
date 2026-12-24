import { useState } from 'react'
import { firstVariant } from '../../api/catalog'

const unique = (list) => [...new Set(list)]
const option = (value, disabled) => ({ value, label: value || 'Standard', disabled })

/**
 * The chosen colour + size. Not every pair exists, so choosing a colour moves to
 * a size it really has, and finished choices are disabled.
 */
export function useVariant(product) {
  const [variant, setVariant] = useState(() => firstVariant(product.variants))
  const inColor = (color) => product.variants.filter((v) => v.color === color)

  return {
    variant,
    colors: unique(product.variants.map((v) => v.color)).map((c) => option(c, inColor(c).every((v) => v.available === 0))),
    sizes: unique(product.variants.map((v) => v.size)).map((s) => option(s, !inColor(variant.color).some((v) => v.size === s && v.available > 0))),
    setColor: (color) => {
      const choices = inColor(color)
      setVariant(choices.find((v) => v.size === variant.size && v.available > 0) ?? firstVariant(choices))
    },
    setSize: (size) => setVariant(inColor(variant.color).find((v) => v.size === size) ?? variant),
  }
}
