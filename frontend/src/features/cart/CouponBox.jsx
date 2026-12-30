import { useState } from 'react'
import { LuTicketPercent as Ticket, LuX as X } from 'react-icons/lu'
import { api } from '../../api/client'
import { couponRefusal, couponShortBy } from '../../lib/coupon'

/** Type a code, or see the one in use. `coupon` is what the shop sent back, null without one. */
export default function CouponBox({ coupon, onChange, subtotal, disabled }) {
  const [code, setCode] = useState('')
  const [error, setError] = useState('')
  const [checking, setChecking] = useState(false)

  async function apply() {
    if (!code.trim() || checking || disabled) return
    setChecking(true)
    setError('')
    try {
      const { coupon: found } = await api('/coupons/check', { method: 'POST', body: { code } })
      onChange(found)
      setCode('')
    } catch (err) {
      if (err.data?.code === 'coupon') setError(couponRefusal(err.data.why))
      else if (err.status === 422) setError(couponRefusal('invalid'))
      else if (err.status === 429) setError('অনেকবার চেষ্টা হয়েছে। এক মিনিট পর আবার চেষ্টা করুন।')
      else setError('কুপনটি দেখা যায়নি। আবার চেষ্টা করুন।')
    } finally {
      setChecking(false)
    }
  }

  if (coupon) {
    const short = couponShortBy(coupon, subtotal)
    return (
      <div className="mt-6 border-t border-line pt-6">
        <div className="flex items-center gap-3 rounded-xl border border-gold-400 bg-gold-400/10 py-1 pr-1 pl-4 text-sm">
          <Ticket size={18} className="shrink-0 text-gold-500 dark:text-gold-400" />
          <p className="min-w-0 flex-1 break-all">কুপন <strong>{coupon.code}</strong></p>
          <button
            type="button"
            onClick={() => onChange(null)}
            disabled={disabled}
            className="grid h-10 w-10 shrink-0 place-items-center rounded-full text-muted hover:text-fg"
            aria-label="কুপন বাদ দিন"
          >
            <X size={18} />
          </button>
        </div>
        {short && <p role="status" className="mt-2 text-xs text-red-500">{short}</p>}
      </div>
    )
  }

  return (
    <div className="mt-6 border-t border-line pt-6">
      <label htmlFor="coupon" className="mb-1.5 block text-xs font-medium text-muted">কুপন কোড (থাকলে)</label>
      <div className="flex gap-2">
        <input
          id="coupon"
          className="input min-w-0 flex-1 uppercase placeholder:normal-case"
          value={code}
          onChange={(e) => {
            setCode(e.target.value)
            setError('')
          }}
          // Enter checks the code; without this it would place the order
          onKeyDown={(e) => {
            if (e.key !== 'Enter') return
            e.preventDefault()
            apply()
          }}
          maxLength={30}
          autoComplete="off"
          autoCapitalize="characters"
          spellCheck={false}
          placeholder="কোড লিখুন"
          aria-invalid={!!error}
          aria-describedby={error ? 'coupon-error' : undefined}
        />
        <button
          type="button"
          onClick={apply}
          disabled={!code.trim() || checking || disabled}
          className="shrink-0 rounded-xl border border-gold-400/70 px-4 text-sm font-semibold transition enabled:hover:bg-gold-400 enabled:hover:text-ink disabled:opacity-50"
        >
          {checking ? 'দেখা হচ্ছে…' : 'ব্যবহার করুন'}
        </button>
      </div>
      {error && <p id="coupon-error" role="alert" className="mt-1.5 text-xs text-red-500">{error}</p>}
    </div>
  )
}
