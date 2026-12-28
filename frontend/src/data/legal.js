// Privacy policy and terms & conditions.
// DRAFT wording written for a Bangladeshi Cash-on-Delivery store. The owner should
// review it (ideally with a lawyer) before launch, and update `updated` on every change.
//
// Each section: { id, title, body } where body is a list of
//   'plain paragraph'  |  { list: ['item', ...] }  |  { note: 'highlighted callout' }
import { DEFAULT_FEES, ZONES } from '../lib/delivery'
import { formatPrice, SHOP } from '../lib/format'

const BRAND = 'Royal DecorNest'
const UPDATED = '28 December 2026'

export const LEGAL = {
  privacy: {
    path: '/privacy-policy',
    title: 'Privacy Policy',
    short: 'Privacy',
    updated: '28 December 2026',
    intro: `This policy explains what information ${BRAND} collects when you visit our website or place an order, why we need it, and the choices you have.`,
    glance: [
      'We collect only what we need to confirm and deliver your order.',
      'We never sell or rent your personal information.',
      'Your address is shared only with the courier delivering your parcel.',
      'You can ask us to see, correct or delete your information at any time.',
    ],
    sections: [
      {
        id: 'who-we-are',
        title: 'Who we are',
        body: [
          `${BRAND} is an online home decor, kitchen and gift shop based in Dhaka, Bangladesh. In this policy, “we”, “us” and “our” mean ${BRAND}, and “you” means anyone who visits our website or buys from us.`,
          `Our address is ${SHOP.address}. You can reach us on ${SHOP.phone}.`,
        ],
      },
      {
        id: 'information-we-collect',
        title: 'Information we collect',
        body: [
          'Information you give us when you order or contact us:',
          {
            list: [
              'Your full name and mobile number.',
              'Your email address, if you choose to give it.',
              'Your email address, if you join our newsletter. We use it only to send you news and offers. Contact us any time and we will remove it.',
              'Your delivery address: district, area and full address.',
              'Any note you add to your order, such as a preferred delivery time.',
              'Messages, calls and photos you send us by phone, WhatsApp, Facebook or email, for example when you report a damaged item.',
              'Your login details, if you create an account. Passwords are stored in encrypted (hashed) form and our team cannot read them.',
              'If you sign in with Google or Facebook: your name, email address and account ID from them. We never see your Google or Facebook password, and we never post anything for you.',
            ],
          },
          'Information about your orders: the products, colours, sizes and quantities you buy, the amounts you pay, and your delivery status.',
          'Technical information: when you browse the site, our hosting provider may record basic details such as your IP address, browser type and the pages you visit. We use this to keep the site secure and working well.',
        ],
      },
      {
        id: 'how-we-use',
        title: 'How we use your information',
        body: [
          {
            list: [
              'To confirm your order by phone before it ships.',
              'To pack, ship and deliver your order, and to collect Cash on Delivery payment.',
              'To handle returns, replacements and complaints.',
              'To answer your questions and give you customer support.',
              'To prevent fake orders, fraud and misuse of our website.',
              'To improve our products, website and service.',
              'To send you offers and news, only if you have agreed to receive them. You can stop these at any time.',
              'To meet our legal and accounting obligations.',
            ],
          },
        ],
      },
      {
        id: 'payments',
        title: 'Payments',
        body: [
          'We accept Cash on Delivery, and our website does not collect or store any card, bank or mobile banking details.',
          'Some orders need a part payment in advance (see our Terms & Conditions). We arrange it with you by phone, and keep a record of the payment, such as the amount and transaction number, with your order.',
          'If we add online payment in the future, payments will be processed by a licensed payment gateway. Your card or mobile banking details will go directly to that provider, and we will update this policy before the change.',
        ],
      },
      {
        id: 'sharing',
        title: 'Who we share it with',
        body: [
          { note: 'We never sell, rent or trade your personal information.' },
          'We share information only when it is needed to serve you:',
          {
            list: [
              'Courier and delivery partners receive your name, mobile number, delivery address and the amount to collect, so they can deliver your parcel.',
              'Service providers who help us run the shop, such as website hosting and SMS services, receive only what they need to do that job.',
              'Government or law enforcement authorities, when Bangladeshi law requires it.',
              'A new owner, if our business is ever sold or merged. They would have to protect your information in the same way.',
            ],
          },
        ],
      },
      {
        id: 'cookies',
        title: 'Cookies and browser storage',
        body: [
          'Our website saves a small amount of information in your own browser so it works properly:',
          {
            list: [
              'Your shopping cart, so items stay in it if you close the page.',
              'Your light or dark theme choice.',
            ],
          },
          'This information stays on your device and is not sent to us. You can clear it at any time from your browser settings, but your cart will be emptied.',
          'We do not currently use advertising or tracking cookies. If we start using analytics or advertising tools (for example, a Facebook pixel), we will update this policy first.',
        ],
      },
      {
        id: 'retention',
        title: 'How long we keep it',
        body: [
          'We keep order records for as long as we need them to deliver your order, handle returns, and meet our tax and accounting obligations.',
          'If you have an account, we keep your account details until you ask us to delete them. Messages and photos sent for support are deleted once the issue is resolved and no longer needed.',
        ],
      },
      {
        id: 'security',
        title: 'How we protect it',
        body: [
          'Our website uses a secure (HTTPS) connection, only authorised team members can see customer details, and passwords are stored in encrypted form.',
          'No website or internet transfer is completely secure, so we cannot promise absolute security. If we learn of a breach that affects you, we will tell you as soon as we can.',
        ],
      },
      {
        id: 'your-rights',
        title: 'Your choices and rights',
        body: [
          'You can contact us at any time to:',
          {
            list: [
              'Ask for a copy of the personal information we hold about you.',
              'Correct information that is wrong or out of date.',
              'Ask us to delete your information. We may keep order records that we must hold by law.',
              'Stop receiving offers and promotional messages.',
            ],
          },
          'We will reply within 7 working days. To protect you, we may ask you to confirm your identity, for example by contacting us from the mobile number used for your order.',
        ],
      },
      {
        id: 'children',
        title: 'Children',
        body: [
          'Our shop is meant for adults. Orders should be placed by people aged 18 or over, or with the permission of a parent or guardian. We do not knowingly collect information from children.',
        ],
      },
      {
        id: 'other-sites',
        title: 'Links to other websites',
        body: [
          'Our site links to services such as Facebook, TikTok and WhatsApp. Their own privacy policies apply when you use them, and we are not responsible for how they handle your information.',
        ],
      },
      {
        id: 'changes',
        title: 'Changes to this policy',
        body: [
          'We may update this policy from time to time. The “Last updated” date at the top shows when it last changed. For important changes, we will also post a notice on our website.',
        ],
      },
    ],
  },

  terms: {
    path: '/terms-and-conditions',
    title: 'Terms & Conditions',
    short: 'Terms',
    updated: UPDATED,
    intro: `These terms apply when you use the ${BRAND} website or buy from us. Please read them before placing an order. By placing an order, you agree to them.`,
    glance: [
      'Your order is confirmed only after our team calls you.',
      'You pay Cash on Delivery, including the delivery charge.',
      'Orders over ৳5,000 and fragile items, such as table lamps and glass pieces, need a part payment in advance.',
      'Check your parcel in front of the rider. Once the rider has left, we cannot replace or exchange a damaged or wrong item.',
      'Unused items in original packaging can be returned within 3 days.',
    ],
    sections: [
      {
        id: 'about',
        title: 'About these terms',
        body: [
          `This website is run by ${BRAND}, ${SHOP.address}. “We”, “us” and “our” mean ${BRAND}, and “you” means the person using the site or placing an order.`,
          'These terms work together with our Privacy Policy and our Shipping & Returns page.',
        ],
      },
      {
        id: 'eligibility',
        title: 'Who can order',
        body: [
          'You must be 18 or older to place an order, or have the permission of a parent or guardian. You must give a real name, a working Bangladeshi mobile number and a complete delivery address.',
        ],
      },
      {
        id: 'accounts',
        title: 'Your account',
        body: [
          'You can order as a guest without an account. If you create one, keep your password private. You are responsible for orders placed from your account, and should tell us straight away if you think someone else has used it.',
        ],
      },
      {
        id: 'products',
        title: 'Products and descriptions',
        body: [
          'We try to describe and show every product accurately. Please keep in mind:',
          {
            list: [
              'Colours can look slightly different on your screen than in real life.',
              'Hand-finished, ceramic and glass items can have small variations in shape, glaze or finish. These are part of their character, not defects.',
              'Sizes and dimensions are approximate.',
              'All products are subject to availability. If an item runs out after you order, we will call you to offer an alternative or cancel that item.',
            ],
          },
        ],
      },
      {
        id: 'pricing',
        title: 'Prices',
        body: [
          'All prices are in Bangladeshi Taka (BDT, ৳). Delivery charges are shown separately at checkout.',
          'Prices and offers can change at any time, but the price shown when you place your order is the price you pay. If a product is listed at a clearly wrong price because of a mistake, we will contact you before shipping, and you can choose to continue at the correct price or cancel.',
        ],
      },
      {
        id: 'orders',
        title: 'Placing and confirming an order',
        body: [
          'When you place an order, you will see an order number. This means we have received your order, not that it has been accepted.',
          { note: 'Your order is confirmed only after our team calls you on the number you gave.' },
          'We may decline or cancel an order if:',
          {
            list: [
              'We cannot reach you on your mobile number after several tries.',
              'The address is incomplete or we cannot deliver to it.',
              'The product is out of stock.',
              'The order looks fake, fraudulent or placed only to resell.',
            ],
          },
          'You can cancel your order free of charge at any time before it is shipped. Call or message us with your order number.',
        ],
      },
      {
        id: 'payment',
        title: 'Payment',
        body: [
          'We accept Cash on Delivery. Please pay the order amount, including the delivery charge, to the rider when your parcel arrives. Please keep the exact amount ready if you can.',
          'We ask for part of the payment in advance when:',
          {
            list: [
              'Your order is over ৳5,000.',
              'Your order has fragile or delicate items, such as table lamps, glass sceneries and other glass pieces, whatever the order amount.',
            ],
          },
          { note: 'When we call to confirm your order, we will tell you how much to pay in advance and how to pay it. We ship the order after we receive the advance. You pay the rest to the rider on delivery.' },
          'Online payment will be added later. These terms will be updated when it is.',
        ],
      },
      {
        id: 'delivery',
        title: 'Delivery',
        body: [
          'We deliver to all 64 districts of Bangladesh.',
          {
            list: [
              ...ZONES.map((z) => `${z.label}: ${formatPrice(DEFAULT_FEES[z.id])}, usually ${z.eta}.`),
              'If your order has several products, you pay one delivery charge for the whole order.',
            ],
          },
          'Delivery times are estimates. Strikes, bad weather, holidays and courier delays can make them longer. We will keep you informed if your order is delayed.',
        ],
      },
      {
        id: 'receiving',
        title: 'Receiving your parcel and damaged items',
        body: [
          'You must open and check your parcel in front of the delivery rider before you pay.',
          'If an item is broken, damaged or wrong, show it to the rider and contact us by phone or WhatsApp right then, while the rider is still with you. We will replace it at no extra cost, or refund it if a replacement is not available.',
          { note: 'Once the rider has left, we cannot accept a claim for a damaged or wrong item, and we cannot replace or exchange it.' },
        ],
      },
      {
        id: 'returns',
        title: 'Returns and refunds',
        body: [
          'You can return an item within 3 days of delivery if it is unused and in its original packaging. Contact us first so we can arrange the return.',
          'Items that cannot be returned:',
          {
            list: [
              'Items that have been used, washed, lit (for candles) or damaged after delivery.',
              'Items without their original packaging.',
              'Personalised or custom-made products.',
            ],
          },
          'Delivery charges are not refundable, except when we sent a damaged or wrong item. Once we receive and check a returned item, we will refund you through a method we agree with you, such as mobile banking.',
        ],
      },
      {
        id: 'refused-parcels',
        title: 'Refused or unclaimed parcels',
        body: [
          'Every Cash on Delivery parcel costs us courier fees, even when it is not accepted. If you refuse a parcel without a valid reason, or cannot be reached at delivery, we may ask you to pay the delivery charge in advance on future orders, or we may decline future orders.',
        ],
      },
      {
        id: 'use-of-site',
        title: 'Using our website',
        body: [
          'Please do not:',
          {
            list: [
              'Place fake orders or orders using someone else’s details.',
              'Try to hack, overload or disrupt the website.',
              'Copy our product photos, descriptions or designs for commercial use without our written permission.',
              'Post reviews or messages that are false, offensive or unlawful.',
            ],
          },
          `All content on this site, including the ${BRAND} name, logo, photos and text, belongs to us or is used with permission.`,
        ],
      },
      {
        id: 'liability',
        title: 'Our responsibility to you',
        body: [
          'If something goes wrong with your order, our responsibility is limited to replacing the product or refunding the amount you paid for it.',
          'We are not responsible for delays or problems caused by events outside our control, such as natural disasters, strikes, internet outages or courier service disruptions.',
          'Nothing in these terms takes away your rights as a consumer under the laws of Bangladesh, including the Consumer Rights Protection Act, 2009.',
        ],
      },
      {
        id: 'law',
        title: 'Governing law',
        body: [
          'These terms are governed by the laws of Bangladesh. If there is a dispute, we will first try to solve it with you directly and fairly. If that does not work, the courts of Dhaka will have jurisdiction.',
        ],
      },
      {
        id: 'changes',
        title: 'Changes to these terms',
        body: [
          'We may update these terms from time to time. The version shown when you place your order applies to that order. The “Last updated” date at the top shows when they last changed.',
        ],
      },
    ],
  },
}

export const LEGAL_LINKS = [
  ['/privacy-policy', 'Privacy Policy'],
  ['/terms-and-conditions', 'Terms & Conditions'],
  ['/page/shipping-returns', 'Shipping & Returns'],
]
