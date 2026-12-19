# KrishiAI (কৃষিএআই)

**A free, open-source AI crop doctor and digital haat (marketplace) for the farmers, growers and artisans of Bangladesh.**

- **Live project:** [https://krishiai.site](https://krishiai.site)
- **API:** [https://api.krishiai.site](https://api.krishiai.site)
- **Get demo admin access (WhatsApp):** [8801317071128](https://wa.me/8801317071128)

---

## Why KrishiAI exists

Bangladesh feeds a nation of smallholders. Most farms are tiny, most growers have no agronomist on call, and by the time a disease is visible the loss is already happening. A farmer may wait days to reach a Sub-Assistant Agriculture Officer (SAAO), or never reach one at all. Advice that does arrive is often in English, in technical jargon, or tied to a product label the farmer cannot read.

At the same time, the person who grows the food rarely meets the person who eats it. Middlemen capture the margin, perishables spoil in transit, and a farmer in a remote union has no easy way to show a buyer in Dhaka what is available today.

KrishiAI puts two tools in one bilingual, installable app:

1. **An AI crop doctor** that understands Bangla or English text, voice and photos, diagnoses the likely problem, and recommends only products that exist in a verified database - with company, brand, dosage and application method - or organic and cultural remedies when no registered product matches.
2. **A digital haat** where farmers, fishers, poultry keepers and artisans post what they have, with photos, price and a complete location (Division → District → Upazila → Union → Village), and buyers contact them directly by phone or chat.

There are no fees, no commission, no checkout and no delivery service. The platform connects people; the transaction stays between them.

---

## What it solves in Bangladesh

| Reality on the ground | What KrishiAI does |
| --- | --- |
| Crop problems are identified late and treated by guesswork | Photo/text diagnosis with a short, actionable answer in Bangla or English |
| Farmers cannot always reach an agriculture officer | Always-available AI guidance, with a safety note to consult the local SAAO before applying chemicals |
| Wrong medicine, wrong dose, counterfeit or unknown products | Recommendations are grounded in a registered product database with brand, company, dosage and application method |
| Product labels and advice are hard to read | Bilingual (বাংলা / English) content written for farmers, not specialists |
| Farmers sell through layers of middlemen | Direct farmer-to-buyer contact through listings, phone and listing chat, with zero commission |
| Perishable produce has no fast market | Post a listing in minutes with photos, quantity, unit and exact location |
| Rural women and artisans are locked out of digital commerce | Simple listings, Bangla UI, PWA install, no payment gateway required |
| Location names are inconsistent across services | A complete, canonical Bangladesh hierarchy: 8 divisions, 64 districts, 504 upazilas and 4,964 unions |

---

## Why this matters for rural development

- **Less crop loss.** Early diagnosis is the cheapest form of pest control. A correct answer in hour one is worth more than a rescue spray in week two.
- **Safer, smarter input use.** Correct dosage and application reduce waste, resistance, human exposure and residue - and save money.
- **Language and literacy inclusion.** The whole experience works in Bangla first, with voice and photo input for people who prefer not to type.
- **Fairer market access.** Direct contact removes the information asymmetry that lets intermediaries set both ends of the price.
- **A place for women and artisans.** A listing needs only a phone, a photo and a location. No shop, no stock, no capital.
- **Trustworthy product data.** When a company's official catalog is in the database, the AI names the exact product, variety and dosage instead of inventing one. This gives input companies a real reason to publish accurate data - their products are surfaced correctly to the farmer who needs them.
- **Open and ownable by the community.** The code, the location dataset and the product data model are open. Any organisation, union digital centre or agri-startup can run their own instance.

---

## Features

### AI crop doctor
- Bangla and English conversations, text, voice and leaf/stem/fruit photos.
- Tool-grounded answers: product search, marketplace search, live weather and web search.
- Organic fallback (neem oil, pheromone traps, wood ash, Trichoderma, Bordeaux mixture, crop rotation) when no registered product matches.
- A safety note reminding farmers to consult their SAAO and read the label.

### Medicine & Seeds guide
- Categories: insecticide, fungicide, herbicide, fertilizer, organic, growth regulator and seed.
- Bilingual dosage, application method, target crops and pest/disease notes.
- Seed-specific fields: variety, origin country, and special features such as sowing window, fruit size and weight, harvest days, yield per acre, disease tolerance and seed rate.
- Search and filters, featured products, public detail pages with SEO metadata.

### Digital Haat
- Marketplace listings across poultry & livestock, fish & shrimp, molasses & sap, jute rope & craft, crops & vegetables, seeds & saplings and more.
- Photo upload to object storage, price/unit/quantity, negotiable flag, view counts.
- Complete location hierarchy down to union and village.
- Listing chat between buyer and seller, plus direct phone contact.
- Admin moderation: approve, reject, feature or remove listings, with free Web Push notifications.

### Accounts & administration
- Phone/OTP registration, Google and Facebook sign-in, verified sellers, bilingual profiles.
- Admin panel for users, listings, categories, medicines and seeds, site settings, SEO/AEO content and AI cache entries.
- No SMS notifications: only free Web Push, and only for listing moderation and new listing-chat messages.

### Platform
- Installable PWA with service-worker caching.
- Bilingual EN/BN interface with full translation-key parity.
- Responsive layout with no horizontal overflow on phones.
- Bangla digits `০-৯` accepted and converted where numbers are stored or sent.
- Complete, canonical Bangladesh location dataset generated from `bangladesh-location-data`.

---

## Tech stack

| Layer | Technology |
| --- | --- |
| API | PHP 8.5, Laravel 13, Laravel Sanctum, Laravel AI |
| Database | MySQL / MariaDB in production, SQLite for local development and tests |
| Frontend | React 19, Vite 8, React Router 7, Tailwind CSS 4, i18next |
| AI | Google Gemini through the Laravel AI SDK |
| Storage | Cloudflare R2 (S3-compatible) |
| Notifications | Web Push (VAPID), no SMS |
| Docs | Scramble OpenAPI |
| Quality | PHPUnit, Pint, ESLint |

---

## Project structure

```text
krishiai/
├── krishiai-api/          # Laravel API, admin, AI agent and tools
│   ├── app/
│   │   ├── Ai/            # CropDoctorAgent, medicine/marketplace/weather/web tools
│   │   ├── Http/          # Public + admin controllers, requests, resources
│   │   └── Models/        # Medicine, MarketplaceListing, User, Location models
│   ├── database/
│   │   ├── migrations/
│   │   └── seeders/       # BangladeshLocationSeeder, SquareProductSeeder, ...
│   └── tests/
├── krishiai-web/          # React PWA
│   ├── src/
│   │   ├── pages/         # Public, auth, profile and admin pages
│   │   ├── components/    # UI, layout, cards
│   │   ├── i18n/          # en.json and bn.json (kept in parity)
│   │   └── lib/           # API client, constants, formatters
│   └── scripts/           # Bangladesh location data generator
└── square.pdf             # Source Square product catalog used to build seed data
```

---

## Getting started

### Prerequisites
- PHP 8.5 with the usual Laravel extensions
- Composer
- Node.js 20+ and npm
- SQLite (default) or MySQL/MariaDB

### API

```bash
cd krishiai-api
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

### Web

```bash
cd krishiai-web
npm install
npm run dev
```

Set `VITE_API_URL` to the API address (for example `http://localhost:8000`) when it differs from the default.

### Tests and checks

```bash
# API
cd krishiai-api
php artisan test
vendor/bin/pint

# Web
cd krishiai-web
npm run lint
npm run build
```

---

## Demo admin access

The admin demo is not published with credentials. To request access, message **8801317071128** on WhatsApp: [https://wa.me/8801317071128](https://wa.me/8801317071128).

---

## Contributing

Contributions are welcome: bug reports, Bangla copy improvements, new crop knowledge, accessibility fixes and translations.

- Open an issue describing the problem or the proposal.
- Keep the bilingual key parity between `krishiai-web/src/i18n/en.json` and `bn.json`.
- Add tests for behaviour changes in the API.
- Do not add dependencies without discussing it first.

---

## Links

- Website: [https://krishiai.site](https://krishiai.site)
- API: [https://api.krishiai.site](https://api.krishiai.site)
- Demo admin (WhatsApp): [8801317071128](https://wa.me/8801317071128)

---

Made for the farmers, fishers, poultry keepers and artisans of Bangladesh. কৃষকের জন্য, কৃষির জন্য।
