# KrishiAI (`krishiai.site`) — Technical Specification

## 1. Overview & Architecture
- **Project:** Open-source AI Crop Doctor & Direct-Connect Rural Marketplace (Classified Digital Haat) for Bangladeshi farmers and rural artisans.
- **Repository Structure:** Monorepo with two separate apps:
  - `krishiai-api/`: Laravel 13 REST API (`https://api.krishiai.site`)
  - `krishiai-web/`: ReactJS + Vite + Tailwind CSS + PWA (`https://krishiai.site`)
- **Language Strategy:** English-first codebase and default UI (`en`), with seamless toggle to Bengali (`bn`). Live production defaults to `bn` via config, while supporting full `en` localization (`i18next`).
- **Monetization / Fee Policy:** 100% free for farmers. Zero commission, zero payment gateway, zero courier integration. Buyers view listings and contact sellers directly via Phone (`tel:`) or in-app listing chat.

## 2. Tech Stack & Packages
- **Backend (`krishiai-api`):**
  - PHP 8.5, Laravel 13, MySQL (local) / SQLite (testing)
  - `laravel/sanctum` (Stateless Bearer token auth for SPA)
  - `laravel/socialite` (Google & Facebook OAuth login)
  - `laravel/ai` (Laravel AI SDK with Gemini 2.5 Flash for multimodal text + vision diagnosis & Tool Calling)
  - `dedoc/scramble` (Auto-generated OpenAPI docs at `/docs/api`)
  - Storage: S3-compatible driver (`league/flysystem-aws-s3-v3`) backed by Cloudflare R2 (`FILESYSTEM_DISK=s3`), with public media served from the bucket URL
- **Frontend (`krishiai-web`):**
  - React 19, Vite, Tailwind CSS, `react-router-dom`, `axios`, `lucide-react`, `react-helmet-async`
  - `i18next` + `react-i18next` (`en.json`, `bn.json`)
  - `browser-image-compression` (Compress uploads to max 200KB WebP, 1024px)
  - Native Web Speech API (`SpeechRecognition` for `bn-BD`/`en-US` voice input, `speechSynthesis` for TTS audio playback)
  - `vite-plugin-pwa` (Installable mobile web app)

## 3. Database Schema (`krishiai-api/database/migrations`)
1. **`divisions`:**
   - `id`, `name_en`, `name_bn` (8 divisions), `timestamps`.
2. **`districts` (Zilas):**
   - `id`, `division_id` (FK cascade), `name_en`, `name_bn` (64 districts), `timestamps`.
3. **`upazilas`:**
   - `id`, `district_id` (FK cascade), `name_en`, `name_bn` (495 upazilas), `timestamps`.
4. **`unions`:**
   - `id`, `upazila_id` (FK cascade), `name_en`, `name_bn` (4,578 unions), `timestamps`.
5. **`users`:**
   - `id`, `name`, `email` (unique, nullable), `phone` (unique, nullable), `phone_verified_at` (nullable, indexed), `pending_phone` (nullable), `password` (nullable), `avatar` (nullable), `provider` (nullable: google/facebook), `provider_id` (nullable), `role` (enum: 'user', 'admin', default 'user'), `preferred_language` (enum: 'bn', 'en', default 'bn'), `division_id` (FK nullOnDelete, nullable), `district_id` (FK nullOnDelete, nullable), `upazila_id` (FK nullOnDelete, nullable), `union_id` (FK nullOnDelete, nullable), `village` (string, nullable, indexed), `is_verified_seller` (boolean, default false), `timestamps`.
6. **`medicines`:**
   - `id`, `brand_name`, `generic_name`, `company_name`, `category` (enum: 'insecticide', 'fungicide', 'herbicide', 'fertilizer', 'organic'), `target_crops` (text), `target_diseases` (text), `dosage_bn` (text), `dosage_en` (text), `application_method_bn` (text, nullable), `application_method_en` (text, nullable), `is_organic` (boolean, default false), `is_featured` (boolean, default false), `timestamps`.
7. **`farmer_crops`:**
   - `id`, `user_id` (FK cascade), `crop_name`, `variety` (nullable), `land_area` (nullable), `planting_date` (date, nullable), `status` (enum: 'active', 'harvested', default 'active'), `timestamps`.
8. **`chat_sessions`:**
   - `id`, `user_id` (FK nullOnDelete, nullable), `guest_token` (string, nullable, indexed), `title`, `detected_crop` (nullable), `detected_disease` (nullable), `language` (enum: 'bn', 'en', default 'bn'), `timestamps`.
9. **`chat_messages`:**
   - `id`, `chat_session_id` (FK cascade), `sender` (enum: 'user', 'ai'), `message_text` (longText, nullable), `image_path` (nullable), `input_type` (enum: 'text', 'voice', 'image', default 'text'), `recommended_medicines` (json, nullable), `is_organic_fallback` (boolean, default false), `timestamps`.
10. **`ai_response_caches`:**
    - `id`, `question_hash` (unique), `normalized_question` (text), `language` (enum: 'bn', 'en'), `cached_reply` (longText), `medicine_ids` (json, nullable), `hit_count` (unsignedInteger, default 1), `timestamps`.
11. **`marketplace_listings`:**
    - `id`, `user_id` (FK cascade), `title_bn`, `title_en` (nullable), `category` (enum: 'poultry_livestock', 'fish_shrimp', 'molasses_sap', 'jute_rope_craft', 'crops_vegetables', 'seeds_saplings', 'other'), `description_bn` (text, nullable), `description_en` (text, nullable), `expected_price` (decimal 10,2), `unit` (string: kg, piece, pair, liter, bundle), `is_negotiable` (boolean, default true), `available_quantity` (nullable), `images` (json, nullable), `division_id` (FK nullOnDelete), `district_id` (FK nullOnDelete), `upazila_id` (FK nullOnDelete), `union_id` (FK nullOnDelete), `village` (string, indexed), `contact_phone`, `status` (enum: 'available', 'sold', default 'available'), `is_featured` (boolean, default false), `views_count` (unsignedInteger, default 0), composite index on `[status, category, division_id, district_id, upazila_id, union_id]`, `timestamps`.
12. **`site_settings`:**
    - `id`, `group` (enum: 'branding', 'seo', 'aeo', 'social', 'general'), `key` (unique: e.g., `site_name_en`, `site_name_bn`, `logo_url`, `favicon_url`, `og_image_url`, `meta_title_en`, `meta_title_bn`, `meta_description_en`, `meta_description_bn`, `meta_keywords_en`, `meta_keywords_bn`, `twitter_handle`, `facebook_app_id`, `google_site_verification`, `robots_txt_content`, `llms_txt_intro_en`, `llms_txt_intro_bn`, `aeo_faq_items`, `organization_schema_json`, `custom_head_scripts`), `value` (longText, nullable), `type` (enum: 'text', 'textarea', 'image', 'json', 'boolean', default 'text'), `timestamps`.

## 4. Core Business Logic Rules
- **AI Crop Doctor & RAG Flow:**
  1. Accept `message_text`, optional `image` (multipart), `language` (`bn`/`en`), and optional `session_id` or `guest_token`.
  2. If text-only (no image), check `ai_response_caches` by SHA256 hash of normalized text + language. If hit, increment `hit_count` and return cached response immediately.
  3. Otherwise, invoke `CropDoctorAgent` (via Laravel AI SDK) equipped with `SearchMedicineTool` and `SearchMarketplaceTool`.
  4. `SearchMedicineTool` queries `medicines` table (`target_diseases` / `target_crops`). If matches exist, recommend those specific company brands and dosages. If no match exists, instruct the AI to suggest organic/natural remedies widely available in Bangladesh (e.g., Neem oil, pheromone traps, ash, Trichoderma) and set `is_organic_fallback = true`.
  5. Always append a brief safety disclaimer advising consultation with a local Sub-Assistant Agriculture Officer (SAAO) before chemical application.
- **Marketplace (Digital Haat):**
  - Public `GET /api/listings` defaults to "All Bangladesh" when no location filter is passed, and supports hierarchical filtering by `division_id`, `district_id`, `upazila_id`, `union_id`, and `village` (LIKE search), alongside `category`, `search`, and `status=available`.
  - Authenticated `POST /api/listings` requires selecting the full 5-tier location hierarchy (`Division -> Zila -> Upazila -> Union -> Village`) before publishing (auto-pre-filled from the seller's saved profile location), handles multi-image upload to configured `Storage` disk, and auto-deletes images via Model Observer when a listing is deleted.
  - No payment/checkout logic; frontend renders direct `tel:` and `https://wa.me/` action buttons.
- **Admin Panel, Branding, SEO & AEO Management:**
  - Admin Dashboard (`/admin` in `krishiai-web` protected by `role === 'admin'` and Laravel `EnsureUserIsAdmin` middleware) manages:
    1. Overview & Analytics (users, active listings, AI consultations, `ai_response_caches` hit savings).
    2. Medicines & Organic Database (CRUD, CSV bulk import, `is_featured` sponsorship toggle).
    3. Digital Haat Moderation (approve/hide/delete listings, `is_featured` pin toggle).
    4. Users & Verified Sellers (`is_verified_seller` badge toggle).
    5. AI Cache & Logs (monitor `is_organic_fallback` queries, clear/edit cached Q&A).
    6. Site Branding, SEO & AEO Settings (`/admin/seo-settings`): Admin can upload/update Site Logo (light/dark), Favicon, Default Social Share OG Image, Site Title (`en`/`bn`), Meta Descriptions (`en`/`bn`), Meta Keywords (`en`/`bn`), Canonical Base URL, Search Console Verification, custom `robots.txt`, AEO (Answer Engine Optimization) FAQs, Organization/WebSite JSON-LD Schema, and dynamic `llms.txt` summary content.
  - Dynamic SEO & AEO Delivery: Public `GET /api/site-settings` (cached via Laravel Cache, invalidated on admin save) supplies branding (Logo, Favicon) and global SEO/AEO metadata to `krishiai-web`, while individual product listings (`/listings/:id`) and medicine pages dynamically generate `Product` / `Offer` / `FAQPage` JSON-LD structured data, OpenGraph tags, and Twitter Cards via `react-helmet-async`. Backend dynamically serves `/llms.txt` and `/sitemap.xml` (auto-including all active marketplace listings, verified medicines, and admin-configured AEO FAQ & platform summary) for AI answer engines (ChatGPT, Perplexity, Gemini, Claude) and search crawlers.

## 5. API Endpoints (`routes/api.php`)
- `GET /api/auth/{provider}/redirect` & `GET /api/auth/{provider}/callback` (Google/Facebook -> returns Sanctum token to frontend URL)
- `POST /api/auth/demo-login` (One-click demo login for open-source reviewers/recruiters)
- `GET /api/user` & `POST /api/logout` (`auth:sanctum`)
- `POST /api/chat/send` (Public/Optional Auth)
- `GET /api/chat/sessions` & `GET /api/chat/sessions/{id}` (`auth:sanctum`)
- `GET /api/medicines` (Public search) & `POST /api/medicines` (Admin only)
- `GET /api/listings` & `GET /api/listings/{id}` (Public)
- `POST /api/listings`, `PUT /api/listings/{id}`, `DELETE /api/listings/{id}` (`auth:sanctum`, owner policy)
- `GET /api/my-listings` & `GET /api/my-crops` (`auth:sanctum`)
- `GET /api/locations/divisions`, `GET /api/locations/districts?division_id=`, `GET /api/locations/upazilas?district_id=`, `GET /api/locations/unions?upazila_id=`, `GET /api/locations/villages?union_id=&q=` (Public cascading location hierarchy)
- `GET /api/site-settings` (Public cached branding, logo, favicon, meta, OG & AEO data)
- `GET /llms.txt` & `GET /sitemap.xml` (Dynamic AI Answer Engine & Search Engine endpoints)
- Admin routes (Prefix `/api/admin`, Middleware `auth:sanctum` + `admin`):
  - `GET /api/admin/stats`
  - `GET /api/admin/medicines`, `POST /api/admin/medicines`, `PUT /api/admin/medicines/{id}`, `DELETE /api/admin/medicines/{id}`, `POST /api/admin/medicines/import-csv`
  - `GET /api/admin/listings`, `PATCH /api/admin/listings/{id}/toggle-featured`, `DELETE /api/admin/listings/{id}`
  - `GET /api/admin/users`, `PATCH /api/admin/users/{id}/verify-seller`
  - `GET /api/admin/ai-caches`, `DELETE /api/admin/ai-caches/{id}`
  - `GET /api/admin/settings` & `POST /api/admin/settings` (Supports multipart logo, favicon, and OG image uploads + SEO/AEO fields update & cache flush)
  - `POST /api/admin/cleanup-storage`