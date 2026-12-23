import { useState } from 'react'

/** Shared saving state for the account forms: busy, per-field errors and one general error. */
export function useSave() {
  const [busy, setBusy] = useState(false)
  const [errors, setErrors] = useState({})
  const [formError, setFormError] = useState('')

  /** Runs `action`; true when it worked. `fields` are the ones the form can show an error under. */
  async function save(action, fields) {
    setBusy(true)
    setErrors({})
    setFormError('')
    try {
      await action()
      return true
    } catch (err) {
      const found = Object.fromEntries(fields.map((f) => [f, err.field?.(f)]).filter(([, message]) => message))
      setErrors(found)
      if (Object.keys(found).length === 0) setFormError(err.message)
      return false
    } finally {
      setBusy(false)
    }
  }

  function clearError(field) {
    setErrors((e) => ({ ...e, [field]: '' }))
  }

  function reset() {
    setErrors({})
    setFormError('')
  }

  return { busy, errors, formError, save, clearError, reset }
}
