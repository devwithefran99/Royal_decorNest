const taka = new Intl.NumberFormat('en-IN', { maximumFractionDigits: 0 })

/** 1990 -> "৳1,990" */
export function formatPrice(amount) {
  return `৳${taka.format(amount)}`
}

const BN = '০১২৩৪৫৬৭৮৯'

/** 1990 -> "১৯৯০" (works on any string or number) */
export function toBnDigits(value) {
  return String(value).replace(/[0-9]/g, (d) => BN[d])
}

/** "০১৭১২" -> "01712", so numbers typed with a Bangla keyboard still work */
export function toEnDigits(value) {
  return String(value).replace(/[০-৯]/g, (d) => BN.indexOf(d))
}

/** 1990 -> "৳১,৯৯০" */
export function formatPriceBn(amount) {
  return toBnDigits(formatPrice(amount))
}

const dayBn = new Intl.DateTimeFormat('bn-BD', { day: 'numeric', month: 'long', timeZone: 'Asia/Dhaka' })
const timeBn = new Intl.DateTimeFormat('bn-BD', { hour: 'numeric', minute: '2-digit', timeZone: 'Asia/Dhaka' })

/** "২৮ ডিসেম্বর, ১০:৩৭ AM", always the time in Dhaka */
export function formatTimeBn(value) {
  const date = new Date(value)
  return `${dayBn.format(date)}, ${timeBn.format(date)}`
}

/** Bangladeshi mobile number: 01XXXXXXXXX (11 digits), optional +88 prefix. */
export function isValidBdPhone(value) {
  return /^(?:\+?88)?01[3-9]\d{8}$/.test(toEnDigits(value).replace(/[\s-]/g, ''))
}

// Also in backend/config/seo.php, for Google
export const SHOP = {
  phone: '01335-688855',
  phoneIntl: '8801335688855',
  address: 'South Mugda, Ananda Dhara, Mugda, Dhaka 1214',
  facebook: 'https://www.facebook.com/RoyalDecorNest69',
  instagram: 'https://www.instagram.com/royaldecornest',
  tiktok: 'https://www.tiktok.com/@royaldecornest.com',
}
