import { useState } from 'react'
import Button from '../../components/ui/Button'
import { useAuth } from '../../store/authStore'
import { FormError, Panel, PasswordField, SavedNote } from './parts'
import { useSave } from './useSave'

const EMPTY = { current_password: '', password: '' }

export default function PasswordSection({ customer }) {
  // Signed up with Google/Facebook: there is no current password yet
  const isFirst = customer.has_password === false
  const updatePassword = useAuth((s) => s.updatePassword)
  const { busy, errors, formError, save, clearError } = useSave()
  const [form, setForm] = useState(EMPTY)
  const [saved, setSaved] = useState(false)

  const input = (key) => ({
    value: form[key],
    onChange: (e) => {
      setForm((f) => ({ ...f, [key]: e.target.value }))
      clearError(key)
      setSaved(false)
    },
  })

  async function submit(e) {
    e.preventDefault()
    setSaved(false)
    if (await save(() => updatePassword(form), ['current_password', 'password'])) {
      setForm(EMPTY)
      setSaved(true)
    }
  }

  return (
    <Panel title="Password" subtitle={isFirst ? 'Set one to also sign in with your mobile number or email.' : 'Changing it signs you out on your other devices.'}>
      <SavedNote>{saved && 'Your password is saved.'}</SavedNote>
      <form onSubmit={submit} noValidate className="grid max-w-md gap-5">
        {!isFirst && <PasswordField label="Current password" error={errors.current_password} autoComplete="current-password" {...input('current_password')} />}
        <PasswordField label="New password" error={errors.password} hint="At least 8 characters" autoComplete="new-password" {...input('password')} />
        <FormError>{formError}</FormError>
        <Button type="submit" disabled={busy} className="justify-self-start">{busy ? 'Saving…' : isFirst ? 'Set password' : 'Change password'}</Button>
      </form>
    </Panel>
  )
}
