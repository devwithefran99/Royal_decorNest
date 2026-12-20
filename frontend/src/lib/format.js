const taka = new Intl.NumberFormat('en-IN', { maximumFractionDigits: 0 })

/** 1990 -> "৳1,990" */
export function formatPrice(amount) {
  return `৳${taka.format(amount)}`
}

/** Bangladeshi mobile number: 01XXXXXXXXX (11 digits), optional +88 prefix. */
export function isValidBdPhone(value) {
  return /^(?:\+?88)?01[3-9]\d{8}$/.test(value.replace(/[\s-]/g, ''))
}

export const SHOP = {
  phone: '01335-688855',
  phoneIntl: '8801335688855',
  address: 'South Mugda, Ananda Dhara, Mugda, Dhaka 1214',
  facebook: 'https://www.facebook.com/RoyalDecorNest69',
  tiktok: 'https://www.tiktok.com/@royal_decornest',
}
