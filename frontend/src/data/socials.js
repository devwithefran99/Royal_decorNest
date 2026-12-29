import { FaFacebookF, FaInstagram, FaTiktok, FaWhatsapp } from 'react-icons/fa6'
import { SHOP } from '../lib/format'

/** Where customers can message or follow us, each in the app's own colour. */
export const SOCIALS = [
  { label: 'WhatsApp', action: 'Chat with us', href: `https://wa.me/${SHOP.phoneIntl}`, Icon: FaWhatsapp, color: 'bg-[#25d366]' },
  { label: 'Facebook', action: 'Visit our page', href: SHOP.facebook, Icon: FaFacebookF, color: 'bg-[#1877f2]' },
  { label: 'Instagram', action: 'Send us a message', href: SHOP.instagram, Icon: FaInstagram, color: 'bg-linear-to-tr from-[#feda75] via-[#d62976] to-[#4f5bd5]' },
  { label: 'TikTok', action: 'Watch our videos', href: SHOP.tiktok, Icon: FaTiktok, color: 'bg-black ring-1 ring-white/20' },
]
