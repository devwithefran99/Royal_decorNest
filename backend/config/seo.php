<?php

// What Google and Facebook read about the website.
// Phone, address and links: the same as SHOP in frontend/src/lib/format.js.
// Help pages: the same words as frontend/src/pages/ContentPage.jsx (WebsiteSeoTest compares them).
return [

    // The built website (npm run build). Laravel adds each page's own title and text to it.
    'index_file' => env('WEBSITE_INDEX', base_path('../frontend/dist/index.html')),

    'brand' => 'Royal DecorNest',
    'share_image' => '/share.jpg',

    'shop' => [
        'phone' => '+8801335688855',
        'street' => 'South Mugda, Ananda Dhara, Mugda',
        'city' => 'Dhaka',
        'postcode' => '1214',
        'links' => [
            'https://www.facebook.com/RoyalDecorNest69',
            'https://www.instagram.com/royaldecornest',
            'https://www.tiktok.com/@royaldecornest.com',
        ],
    ],

    // address => title, the heading on the page, and the line under the title on Google
    'pages' => [
        '/' => [
            'title' => 'Royal DecorNest | Home Decor, Kitchen & Gifts in Bangladesh',
            'heading' => 'Home decor, kitchen pieces and gifts in Bangladesh',
            'description' => 'Shop elegant home decor, kitchen delights and gifts online at Royal DecorNest. Cash on Delivery in all 64 districts of Bangladesh.',
        ],
        '/shop' => [
            'title' => 'Shop Home Decor, Kitchen & Gifts Online in Bangladesh | Royal DecorNest',
            'heading' => 'The Collection',
            'description' => 'Browse all home decor, kitchen pieces and gifts at Royal DecorNest, hand-picked for Bangladeshi homes. Cash on Delivery across Bangladesh.',
        ],
        '/about' => [
            'title' => 'About Us | Royal DecorNest, Mugda, Dhaka',
            'heading' => 'About Royal DecorNest',
            'description' => 'Royal DecorNest is a home decor, kitchen and gift shop in Mugda, Dhaka, delivering across Bangladesh with Cash on Delivery.',
        ],
        '/contact' => [
            'title' => 'Contact Us | Royal DecorNest',
            'heading' => 'Contact Royal DecorNest',
            'description' => 'Questions about a product, an order or a bulk gift? Call or WhatsApp 01335-688855, or visit Royal DecorNest in South Mugda, Dhaka 1214.',
        ],
        '/track' => [
            'title' => 'Track Your Order | Royal DecorNest',
            'heading' => 'Track your order',
            'description' => 'See where your Royal DecorNest order is. Enter your order number and mobile number; no account needed.',
        ],
        '/privacy-policy' => [
            'title' => 'Privacy Policy | Royal DecorNest',
            'heading' => 'Privacy Policy',
            'description' => 'What information Royal DecorNest collects when you visit our website or place an order, why we need it, and the choices you have.',
        ],
        '/terms-and-conditions' => [
            'title' => 'Terms & Conditions | Royal DecorNest',
            'heading' => 'Terms & Conditions',
            'description' => 'The terms for ordering from Royal DecorNest: prices, Cash on Delivery, delivery, returns and replacements in Bangladesh.',
        ],
        '/page/faq' => [
            'title' => 'FAQ: Payment, Delivery & Orders | Royal DecorNest',
            'heading' => 'Frequently asked questions',
            'description' => 'How to pay, delivery charges inside and outside Dhaka, delivery time and ordering without an account at Royal DecorNest.',
            'is_faq' => true,
            'sections' => [
                'How do I pay?' => 'We accept Cash on Delivery everywhere in Bangladesh. Pay the delivery rider when your order arrives. Orders over ৳5,000 and fragile items, such as table lamps and glass pieces, need a part payment in advance. We tell you the amount when we call to confirm. Online payment is coming soon.',
                'How much is delivery?' => '৳80 inside Dhaka city, ৳100 in the Dhaka suburbs (Savar, Keraniganj, Dhamrai, Dohar and Nawabganj), and ৳150 in all other districts, including Gazipur and Narayanganj.',
                'How long does delivery take?' => 'Usually 1–2 days inside Dhaka city and 2–4 days outside.',
                'Do I need an account?' => 'No. You can order as a guest with just your name, mobile number and address.',
            ],
        ],
        '/page/shipping-returns' => [
            'title' => 'Shipping & Returns | Royal DecorNest',
            'heading' => 'Shipping & returns',
            'description' => 'Delivery to all 64 districts of Bangladesh, what to do if a parcel arrives damaged, and how to return or exchange an item while the rider is with you.',
            'sections' => [
                'Delivery' => 'We deliver to all 64 districts. You will receive a call to confirm your order before it ships.',
                'Damaged items' => 'Check your parcel in front of the rider before you pay. If anything is broken or wrong, show the rider and call or WhatsApp us right then, and we will replace it. Once the rider has left, we cannot replace or exchange a damaged or wrong item.',
                'Returns' => 'You can return or exchange an item only while the rider is with you. Give it back to the rider and call us right then. We send the exchange after the item comes back to us. We do not give refunds.',
            ],
        ],
    ],

    // Not for Google: address => title
    'private_pages' => [
        '/cart' => 'Your Cart',
        '/checkout' => 'Checkout',
        '/account' => 'My Account',
    ],

];
