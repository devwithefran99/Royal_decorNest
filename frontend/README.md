# Royal DecorNest — Frontend

Premium React storefront: black-and-gold design, 3D animated hero, day/night mode,
shop, product pages, cart, Cash on Delivery checkout, order tracking and customer accounts.
Products, prices, stock and orders come from the Laravel backend in `../backend`.

## Run it on your computer

1. Install **Node.js 22 LTS** from https://nodejs.org (one time).
2. Open this `frontend` folder in a terminal (in VS Code: Terminal → New Terminal).
3. Install packages (one time):
   ```
   npm install
   ```
4. Start the backend (`php artisan serve` in `backend/`, with MySQL running), then the site:
   ```
   npm run dev
   ```
5. Open the address it shows, usually http://localhost:5173

To make a production build: `npm run build` (output goes to `dist/`).

## Put it live

Laravel sends the website, so every page reaches Google and Facebook with its own title, price and photo
(`backend/app/Services/Seo.php`, words in `backend/config/seo.php`).

1. In the live `backend/.env`: `APP_ENV=production` and `FRONTEND_URL=https://your-domain` (the exact address
   customers use, with or without `www`). With any other `APP_ENV`, Google is told to stay away.
2. Point the domain at `backend/public`, and send `http` and the other `www` form to that one address.
3. `npm run build`, then copy everything in `dist/` **except `index.html`** into `backend/public/`.
   Keep `index.html` in `frontend/dist/`, or set `WEBSITE_INDEX` in `.env` to its full path.
4. Check `/robots.txt`, `/sitemap.xml` and one product page (View source shows its name in `<title>`).
5. Add the site in Google Search Console and submit `/sitemap.xml`. Test a product link in
   Facebook's Sharing Debugger and Google's Rich Results Test.

Repeat step 3 after every change to the website. New products need nothing: they appear by themselves.

## Where things are

| Folder | What's inside |
| --- | --- |
| `src/pages/` | One file per page (Home, Shop, ProductDetail, Cart, Checkout, …) |
| `src/features/` | Page sections grouped by feature (home, catalog, cart) |
| `src/components/` | Shared layout (Header, Footer) and UI pieces (Button, ProductArt, TiltCard) |
| `src/data/legal.js` | Words of the Privacy Policy and the Terms |
| `src/api/catalog.js` | Products, categories and shop numbers from the backend (`GET /api/catalog`) |
| `src/lib/delivery.js` | Delivery charge: ৳80 Dhaka city, ৳100 Dhaka suburbs, ৳150 other districts (same as `OrderService::DELIVERY`) |
| `src/lib/districts.js` | The 64 districts |
| `src/lib/thanas.js` | Thanas and upazilas of every district, and which ones are Dhaka suburbs |
| `src/store/` | Cart and day/night theme state |
| `src/index.css` | Brand colours, fonts and theme |

## Notes

- Product photos are uploaded in the admin. A product without one shows a drawing.
- Followers, products and rating, and the Kitchen Delights and About Us photos: admin → Content → Homepage & About.
- Newsletter emails are saved in admin → Marketing → Newsletter. Nothing sends emails to them yet.
- The 3D scene loads after the page appears, pauses when scrolled away, and is skipped on
  slow phones, data-saver mode or "reduce motion", so the site stays fast.
- To use your real logo, put it in `public/logo.svg` and update `src/components/ui/Logo.jsx`.
