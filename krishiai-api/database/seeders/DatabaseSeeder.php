<?php

namespace Database\Seeders;

use App\ListingModeration;
use App\ListingStatus;
use App\MedicineCategory;
use App\Models\District;
use App\Models\Division;
use App\Models\MarketplaceListing;
use App\Models\Medicine;
use App\Models\SiteSetting;
use App\Models\Union;
use App\Models\Upazila;
use App\Models\User;
use App\PreferredLanguage;
use App\SettingGroup;
use App\SettingType;
use App\Support\SeoSlug;
use App\UserRole;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Password shared by the demo farmer and the sample seller accounts.
     */
    private const DEMO_PASSWORD = 'password';

    /**
     * Password for the phone-first administrator account.
     */
    private const ADMIN_PASSWORD = 'Pranta140248';

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(BangladeshLocationSeeder::class);
        $this->call(ListingCategorySeeder::class);

        $this->seedSiteSettings();
        $this->seedAdminUser();

        $farmer = $this->seedDemoFarmer();

        $this->seedMedicines();
        $this->call(SquareProductSeeder::class);
        $this->seedMarketplaceListings($farmer);
    }

    /**
     * Default branding, SEO, OpenGraph and AEO settings (bilingual).
     */
    private function seedSiteSettings(): void
    {
        $faqs = [
            [
                'question_en' => 'What is KrishiAI?',
                'answer_en' => 'KrishiAI is a free AI crop doctor and digital marketplace for Bangladeshi farmers. Describe a crop problem or upload a photo in Bangla or English to get a diagnosis, recommended medicines or organic remedies, and a safety note to consult your local SAAO.',
                'question_bn' => 'কৃষিএআই কী?',
                'answer_bn' => 'কৃষিএআই বাংলাদেশের কৃষকদের জন্য একটি বিনামূল্যের এআই ফসল ডাক্তার ও ডিজিটাল মার্কেটপ্লেস। বাংলা বা ইংরেজিতে ফসলের সমস্যা লিখুন বা ছবি দিন — রোগ নির্ণয়, প্রয়োজনীয় ওষুধ বা জৈব প্রতিকার এবং স্থানীয় সাএও-এর পরামর্শ নেওয়ার সতর্কতা পাবেন।',
            ],
            [
                'question_en' => 'Is KrishiAI free for farmers?',
                'answer_en' => 'Yes. KrishiAI charges no fee and takes no commission. There are no payments, checkout or delivery services on the platform; buyers contact sellers directly by phone or through the listing chat.',
                'question_bn' => 'কৃষিএআই কি কৃষকদের জন্য বিনামূল্যে?',
                'answer_bn' => 'হ্যাঁ। কৃষিএআই-তে কোনো ফি বা কমিশন নেই। এখানে কোনো পেমেন্ট, চেকআউট বা ডেলিভারি সেবা নেই; ক্রেতারা সরাসরি ফোন বা বিজ্ঞাপনের চ্যাটে বিক্রেতার সঙ্গে যোগাযোগ করেন।',
            ],
            [
                'question_en' => 'How does the AI crop doctor work?',
                'answer_en' => 'The AI reads your question or photo, checks the medicine database for a matching disease and crop, and answers with company brands, dosages and application methods in your language. When no registered medicine matches, it suggests organic remedies such as neem oil, pheromone traps, ash or Trichoderma.',
                'question_bn' => 'এআই ফসল ডাক্তার কীভাবে কাজ করে?',
                'answer_bn' => 'এআই আপনার প্রশ্ন বা ছবি পড়ে, ওষুধের ডাটাবেসে রোগ ও ফসলের সাথে মিল খুঁজে এবং আপনার ভাষায় কোম্পানির ব্র্যান্ড, মাত্রা ও প্রয়োগ পদ্ধতি জানিয়ে উত্তর দেয়। কোনো নিবন্ধিত ওষুধ মিললে না হলে নিম তেল, ফেরোমন ফাঁদ, ছাই বা ট্রাইকোডারমার মতো জৈব প্রতিকার পরামর্শ দেয়।',
            ],
            [
                'question_en' => 'How do I sell on the Digital Haat?',
                'answer_en' => 'Sign in, open "Post a listing", add photos, price, unit and your Division, Zila, Upazila, Union and Village, then publish. Buyers anywhere in Bangladesh can see your listing and call or message you through the listing chat.',
                'question_bn' => 'ডিজিটাল হাটে কীভাবে বিক্রি করব?',
                'answer_bn' => 'সাইন ইন করে "নতুন বিজ্ঞাপন" খুলুন, ছবি, দাম, একক এবং আপনার বিভাগ, জেলা, উপজেলা, ইউনিয়ন ও গ্রাম দিয়ে প্রকাশ করুন। বাংলাদেশের যেকোনো ক্রেতা আপনার বিজ্ঞাপন দেখে ফোন করতে বা বিজ্ঞাপনের চ্যাটে মেসেজ দিতে পারবেন।',
            ],
            [
                'question_en' => 'Is the medicine advice safe to follow?',
                'answer_en' => 'Always read the product label and consult a Sub-Assistant Agriculture Officer (SAAO) before applying any chemical pesticide. Follow the recommended dose, wear protective clothing and respect the waiting period before harvest.',
                'question_bn' => 'ওষুধের পরামর্শ কি নিরাপদে অনুসরণ করা যায়?',
                'answer_bn' => 'কোনো রাসায়নিক কীটনাশক প্রয়োগের আগে অবশ্যই পণ্যের লেবেল পড়ুন এবং উপ-সহকারী কৃষি কর্মকর্তার (সাএও) পরামর্শ নিন। নির্ধারিত মাত্রা মানুন, প্রতিরক্ষামূলক পোশাক পরুন এবং ফসল তোলার আগের অপেক্ষার সময় মেনে চলুন।',
            ],
        ];

        $organizationSchema = [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'Organization',
                    '@id' => 'https://krishiai.site/#organization',
                    'name' => 'KrishiAI',
                    'alternateName' => 'কৃষিএআই',
                    'url' => 'https://krishiai.site',
                    'description' => 'Free AI crop doctor and direct-connect rural marketplace for Bangladeshi farmers.',
                    'areaServed' => 'BD',
                    'knowsLanguage' => ['bn', 'en'],
                ],
                [
                    '@type' => 'WebSite',
                    '@id' => 'https://krishiai.site/#website',
                    'url' => 'https://krishiai.site',
                    'name' => 'KrishiAI',
                    'inLanguage' => 'bn-BD',
                    'publisher' => ['@id' => 'https://krishiai.site/#organization'],
                ],
            ],
        ];

        $settings = [
            // group, key, value, type
            [SettingGroup::Branding, 'site_name_en', 'KrishiAI', SettingType::Text],
            [SettingGroup::Branding, 'site_name_bn', 'কৃষিএআই', SettingType::Text],
            [SettingGroup::Branding, 'tagline_en', 'AI Crop Doctor & Digital Haat for Bangladesh', SettingType::Text],
            [SettingGroup::Branding, 'tagline_bn', 'বাংলাদেশের কৃষকের জন্য এআই ফসল ডাক্তার ও ডিজিটাল হাট', SettingType::Text],
            // Image settings are left empty until the admin uploads them from /admin/seo-settings.
            [SettingGroup::Branding, 'logo_url', null, SettingType::Image],
            [SettingGroup::Branding, 'logo_dark_url', null, SettingType::Image],
            [SettingGroup::Branding, 'favicon_url', null, SettingType::Image],
            [SettingGroup::Branding, 'og_image_url', null, SettingType::Image],
            [SettingGroup::Seo, 'canonical_base_url', 'https://krishiai.site', SettingType::Text],
            [SettingGroup::Seo, 'meta_title_en', 'Solve Crop Problems with AI. Buy & Sell Rural Products Directly.', SettingType::Textarea],
            [SettingGroup::Seo, 'meta_title_bn', 'এআই-এর মাধ্যমে ফসলের সমাধান নিন। গ্রামীণ পণ্য কিনুন ও বিক্রি করুন সরাসরি।', SettingType::Textarea],
            [SettingGroup::Seo, 'meta_description_en', 'Free AI crop doctor and digital haat for Bangladeshi farmers. Diagnose crop diseases from a photo in Bangla, get medicine and organic remedy advice, and sell produce, poultry, fish and crafts directly to buyers with zero commission.', SettingType::Textarea],
            [SettingGroup::Seo, 'meta_description_bn', 'বাংলাদেশের কৃষকদের জন্য বিনামূল্যে এআই ফসল ডাক্তার ও ডিজিটাল হাট। ছবি থেকে ফসলের রোগ নির্ণয়, ওষুধ ও জৈব প্রতিকারের পরামর্শ, এবং শূন্য কমিশনে সরাসরি ক্রেতার কাছে পণ্য বিক্রি।', SettingType::Textarea],
            [SettingGroup::Seo, 'meta_keywords_en', 'crop doctor, AI agriculture Bangladesh, crop disease diagnosis, digital haat, farmers marketplace, pesticide dosage, organic farming, sell vegetables online', SettingType::Textarea],
            [SettingGroup::Seo, 'meta_keywords_bn', 'ফসল ডাক্তার, কৃষি এআই, ফসলের রোগ নির্ণয়, ডিজিটাল হাট, কৃষক বাজার, কীটনাশকের মাত্রা, জৈব চাষ, সবজি বিক্রি', SettingType::Textarea],
            [SettingGroup::Seo, 'google_site_verification', null, SettingType::Text],
            [SettingGroup::Seo, 'robots_txt_content', "User-agent: *\nAllow: /\nDisallow: /admin\n\nSitemap: https://krishiai.site/sitemap.xml", SettingType::Textarea],
            [SettingGroup::Aeo, 'llms_txt_intro_en', 'KrishiAI (krishiai.site) is a free, open-source AI crop doctor and direct-connect rural marketplace for Bangladesh. Farmers describe a problem or upload a photo in Bangla or English and receive a diagnosis with recommended medicines (company, dosage, application method) or organic alternatives, plus a safety note to consult a local Sub-Assistant Agriculture Officer (SAAO). The Digital Haat lets farmers and artisans list poultry, fish, shrimp, molasses, jute crafts and vegetables with full location details; buyers contact sellers directly by phone or chat. There are no fees, commissions, payments or delivery services.', SettingType::Textarea],
            [SettingGroup::Aeo, 'llms_txt_intro_bn', 'কৃষিএআই (krishiai.site) বাংলাদেশের কৃষকদের জন্য একটি বিনামূল্যের ওপেন-সোর্স এআই ফসল ডাক্তার ও সরাসরি-সংযোগ গ্রামীণ মার্কেটপ্লেস। কৃষকরা বাংলা বা ইংরেজিতে সমস্যা লিখে বা ছবি দিয়ে রোগ নির্ণয় পান — প্রয়োজনীয় ওষুধ (কোম্পানি, মাত্রা, প্রয়োগ পদ্ধতি) বা জৈব বিকল্পসহ, এবং স্থানীয় উপ-সহকারী কৃষি কর্মকর্তার (সাএও) পরামর্শ নেওয়ার নিরাপত্তা সতর্কতাসহ। ডিজিটাল হাটে কৃষক ও কারিগররা পোল্ট্রি, মাছ, চিংড়ি, গুড়, পাটজাত পণ্য ও সবজি পূর্ণ ঠিকানাসহ বিক্রির জন্য দিতে পারেন; ক্রেতারা সরাসরি ফোন বা চ্যাটে বিক্রেতার সঙ্গে যোগাযোগ করেন। এখানে কোনো ফি, কমিশন, পেমেন্ট বা ডেলিভারি সেবা নেই।', SettingType::Textarea],
            [SettingGroup::Aeo, 'aeo_faq_items', json_encode($faqs, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), SettingType::Json],
            [SettingGroup::Aeo, 'organization_schema_json', json_encode($organizationSchema, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), SettingType::Json],
            [SettingGroup::Social, 'facebook_url', null, SettingType::Text],
            [SettingGroup::Social, 'youtube_url', null, SettingType::Text],
            [SettingGroup::General, 'custom_head_scripts', null, SettingType::Textarea],
        ];

        foreach ($settings as [$group, $key, $value, $type]) {
            SiteSetting::updateOrCreate(
                ['key' => $key],
                ['group' => $group, 'value' => $value, 'type' => $type],
            );
        }
    }

    private function seedAdminUser(): void
    {
        User::create([
            'name' => 'KrishiAI Admin',
            'email' => 'admin@krishiai.site',
            'phone' => '01317071128',
            'phone_verified_at' => now(),
            'password' => self::ADMIN_PASSWORD,
            'role' => UserRole::Admin,
            'preferred_language' => PreferredLanguage::Bn,
            'email_verified_at' => now(),
        ]);
    }

    /**
     * Demo farmer with the complete 5-tier location: Khulna > Khulna > Dumuria > Rongpur > Sreerampur.
     */
    private function seedDemoFarmer(): User
    {
        return User::create([
            'name' => 'আব্দুল করিম',
            'email' => 'farmer@krishiai.site',
            'phone' => '+8801712345678',
            'phone_verified_at' => now(),
            'password' => self::DEMO_PASSWORD,
            'role' => UserRole::User,
            'preferred_language' => PreferredLanguage::Bn,
            ...$this->locationIds('Khulna', 'Khulna', 'Dumuria', 'Rongpur'),
            'village' => 'শ্রীরামপুর',
            'is_verified_seller' => true,
            'email_verified_at' => now(),
        ]);
    }

    /**
     * Realistic crop medicines and organic remedies used in Bangladesh.
     *
     * Dosages are illustrative demo data; confirm against the product label and
     * the DAE-approved list before production use.
     */
    private function seedMedicines(): void
    {
        $medicines = [
            [MedicineCategory::Fungicide, 'Syngenta', 'Score 250 EC', 'Difenoconazole 25% EC', 'Rice (ধান), Mango (আম), Chilli (মরিচ), Cucumber (শসা)', 'Rice blast (ধানের ব্লাস্ট), Anthracnose (কালচে দাগ / অ্যানথ্রাকনোজ)', '0.5 ml per litre of water (5 ml per 10-litre sprayer)', 'প্রতি লিটার পানিতে ০.৫ মিলি (১০ লিটার বেলুনে ৫ মিলি)', 'Spray at the first sign of disease and repeat after 14 days if needed (maximum 2 sprays per season). Apply in the late afternoon on a calm day.', 'রোগের প্রথম লক্ষণ দেখা দিলে স্প্রে করুন এবং প্রয়োজনে ১৪ দিন পর পুনরায় স্প্রে করুন (মোট সর্বোচ্চ ২ বার)। বিকেলে হাওয়া-শান্ত সময়ে প্রয়োগ করুন।', false, true],
            [MedicineCategory::Fungicide, 'Syngenta', 'Amister Top 325 SC', 'Azoxystrobin 18.2% + Difenoconazole 14.4% SC', 'Rice (ধান), Chilli (মরিচ), Cucumber (শসা), Watermelon (তরমুজ)', 'Rice blast (ধানের ব্লাস্ট), Downy mildew (ডাউনি মিলডিউ), Anthracnose (কালচে দাগ)', '1 ml per litre of water', 'প্রতি লিটার পানিতে ১ মিলি', 'Spray at 10–12 day intervals, maximum 3 sprays per season. Do not tank-mix with alkaline products.', '১০–১২ দিন অন্তর স্প্রে করুন, মোট সর্বোচ্চ ৩ বার। ক্ষারীয় পদার্থের সাথে মিশিয়ে ব্যবহার করবেন না।', false, false],
            [MedicineCategory::Fungicide, 'Syngenta', 'Tilt 250 EC', 'Propiconazole 25% EC', 'Rice (ধান), Wheat (গম), Maize (ভুট্টা)', 'Sheath blight (ধানের খোল পচা), Rust (মরিচা রোগ), Leaf spot (পাতায় দাগ পড়া)', '1 ml per litre of water', 'প্রতি লিটার পানিতে ১ মিলি', 'Spray at the booting stage for sheath blight and repeat after 14 days if symptoms persist.', 'খোল পচার জন্য শীষ আসার সময় স্প্রে করুন এবং লক্ষণ থাকলে ১৪ দিন পর পুনরায় স্প্রে করুন।', false, false],
            [MedicineCategory::Insecticide, 'Syngenta', 'Actara 25 WG', 'Thiamethoxam 25% WG', 'Rice (ধান), Vegetables (সবজি), Mango (আম), Cotton (তুলা)', 'Brown planthopper (বাদামি গাছফড়িং), Aphids (এফিড), Thrips (থ্রিপস), Mango hopper (আমের হপার)', '0.3 g per litre of water', 'প্রতি লিটার পানিতে ০.৩ গ্রাম', 'Direct the spray at the base of rice plants for planthopper. Do not spray while crops are in flower to protect pollinators.', 'গাছফড়িং-এর জন্য ধানগাছের গোড়ায় স্প্রে করুন। পরাগরেণু বাহক কীটপতঙ্গ রক্ষার জন্য ফুল আসার সময় স্প্রে করবেন না।', false, true],
            [MedicineCategory::Fungicide, 'Syngenta', 'Ridomil Gold MZ 72 WP', 'Metalaxyl 8% + Mancozeb 64% WP', 'Potato (আলু), Tomato (টমেটো), Cucumber (শসা)', 'Late blight (নাবি ধ্বসা), Downy mildew (ডাউনি মিলডিউ)', '2 g per litre of water', 'প্রতি লিটার পানিতে ২ গ্রাম', 'Use as a protective spray every 7–10 days in cool, cloudy weather, maximum 3 sprays. Wait 7 days before harvest.', 'ঠান্ডা ও মেঘলা আবহাওয়ায় প্রতি ৭–১০ দিন অন্তর প্রতিরোধমূলক স্প্রে করুন, সর্বোচ্চ ৩ বার। ফসল তোলার আগে ৭ দিন অপেক্ষা করুন।', false, false],
            [MedicineCategory::Insecticide, 'Syngenta', 'Karate Zeon 5 CS', 'Lambda-cyhalothrin 5% CS', 'Rice (ধান), Brinjal (বেগুন), Okra (ঢ্যাঁড়স), Cotton (তুলা)', 'Stem borer (মাজরা পোকা), Leaf folder (পাতা মোড়ানো পোকা), Fruit & shoot borer (ডগা ও ফল ছিদ্রকারী পোকা), Jassid (জ্যাসিড)', '1 ml per litre of water', 'প্রতি লিটার পানিতে ১ মিলি', 'Spray in the early morning or late afternoon. Do not spray during flowering and wait 7 days before harvest.', 'ভোরে বা বিকেলে স্প্রে করুন। ফুল আসার সময় স্প্রে করবেন না এবং ফসল তোলার আগে ৭ দিন অপেক্ষা করুন।', false, true],
            [MedicineCategory::Insecticide, 'Bayer', 'Confidor 70 WG', 'Imidacloprid 70% WG', 'Mango (আম), Vegetables (সবজি), Rice (ধান), Brinjal (বেগুন)', 'Mango hopper (আমের হপার), Whitefly (সাদা মাছি), Aphids (এফিড), Brown planthopper (বাদামি গাছফড়িং)', '0.3 g per litre of water', 'প্রতি লিটার পানিতে ০.৩ গ্রাম', 'Spray when pests first appear. Avoid spraying during peak pollinator activity and wait 7 days before harvest.', 'পোকা প্রথম দেখা দিলে স্প্রে করুন। পরাগরেণু বাহক কীটপতঙ্গের সক্রিয় সময়ে স্প্রে এড়িয়ে চলুন এবং ফসল তোলার আগে ৭ দিন অপেক্ষা করুন।', false, true],
            [MedicineCategory::Fungicide, 'Bayer', 'Nativo 75 WG', 'Tebuconazole 50% + Trifloxystrobin 25% WG', 'Chilli (মরিচ), Tomato (টমেটো), Potato (আলু), Mango (আম)', 'Anthracnose (কালচে দাগ), Die-back (মরা ডগা / ডাই-ব্যাক), Early blight (আগাম ধ্বসা), Leaf spot (পাতায় দাগ পড়া)', '0.5 g per litre of water', 'প্রতি লিটার পানিতে ০.৫ গ্রাম', 'Spray at 10–14 day intervals, maximum 3 sprays per season.', '১০–১৪ দিন অন্তর স্প্রে করুন, মোট সর্বোচ্চ ৩ বার।', false, false],
            [MedicineCategory::Fungicide, 'Bayer', 'Folicur 250 EC', 'Tebuconazole 25% EC', 'Wheat (গম), Mango (আম), Rice (ধান), Chilli (মরিচ)', 'Rust (মরিচা রোগ), Mango anthracnose (আমের কালচে দাগ), Sheath blight (ধানের খোল পচা)', '0.5 ml per litre of water', 'প্রতি লিটার পানিতে ০.৫ মিলি', 'Spray when disease appears and repeat after 14 days if needed.', 'রোগ দেখা দিলে স্প্রে করুন এবং প্রয়োজনে ১৪ দিন পর পুনরায় স্প্রে করুন।', false, false],
            [MedicineCategory::Fungicide, 'Bayer', 'Antracol 70 WP', 'Propineb 70% WP', 'Tomato (টমেটো), Potato (আলু), Cucumber (শসা)', 'Late blight (নাবি ধ্বসা), Downy mildew (ডাউনি মিলডিউ)', '2 g per litre of water', 'প্রতি লিটার পানিতে ২ গ্রাম', 'Use as a protective spray every 7–10 days during cloudy, humid weather.', 'মেঘলা ও আর্দ্র আবহাওয়ায় প্রতি ৭–১০ দিন অন্তর প্রতিরোধমূলক স্প্রে করুন।', false, false],
            [MedicineCategory::Insecticide, 'Bayer', 'Decis 2.5 EC', 'Deltamethrin 2.5% EC', 'Chickpea (ছোলা), Vegetables (সবজি), Rice (ধান), Jute (পাট)', 'Pod borer (ফল ছিদ্রকারী পোকা), Cutworm (কাটুই পোকা), Jute semilooper (পাটের সেমিলুপার পোকা), Stem borer (মাজরা পোকা)', '1 ml per litre of water', 'প্রতি লিটার পানিতে ১ মিলি', 'Spray in the late afternoon when larvae are active. Avoid spraying during flowering.', 'বিকেলে লার্ভা সক্রিয় থাকার সময় স্প্রে করুন। ফুল আসার সময় স্প্রে এড়িয়ে চলুন।', false, false],
            [MedicineCategory::Insecticide, 'ACI', 'Achook 50 SP', 'Cartap 50% SP', 'Rice (ধান), Brinjal (বেগুন), Cabbage (বাঁধাকপি)', 'Stem borer (মাজরা পোকা), Leaf folder (পাতা মোড়ানো পোকা), Fruit & shoot borer (ডগা ও ফল ছিদ্রকারী পোকা)', '2 g per litre of water', 'প্রতি লিটার পানিতে ২ গ্রাম', 'Spray when pest damage is first noticed and wait at least 14 days before harvest.', 'পোকার আক্রমণ প্রথম দেখা দিলে স্প্রে করুন এবং ফসল তোলার আগে কমপক্ষে ১৪ দিন অপেক্ষা করুন।', false, false],
            [MedicineCategory::Fungicide, 'ACI', 'Cupravit 50 WP', 'Copper Oxychloride 50% WP', 'Rice (ধান), Tomato (টমেটো), Brinjal (বেগুন), Citrus (লেবু)', 'Bacterial leaf blight (ব্যাকটেরিয়াজনিত পাতা পোড়া), Bacterial wilt (ব্যাকটেরিয়াজনিত ঢলে পড়া), Citrus canker (লেবুর ক্যানকার)', '2 g per litre of water', 'প্রতি লিটার পানিতে ২ গ্রাম', 'Spray every 7–10 days. Do not mix with alkaline soap and avoid spraying under strong sun.', 'প্রতি ৭–১০ দিন অন্তর স্প্রে করুন। ক্ষারীয় সাবানের সাথে মেশাবেন না এবং তীব্র রোদে স্প্রে এড়িয়ে চলুন।', false, false],
            [MedicineCategory::Insecticide, 'ACI', 'Master 2.5 EC', 'Deltamethrin 2.5% EC', 'Rice (ধান), Jute (পাট), Vegetables (সবজি)', 'Rice hispa (কারেন্ট পোকা), Leaf folder (পাতা মোড়ানো পোকা), Jute semilooper (পাটের সেমিলুপার পোকা)', '1 ml per litre of water', 'প্রতি লিটার পানিতে ১ মিলি', 'Spray in the late afternoon. Avoid spraying during flowering and wait 7 days before harvest.', 'বিকেলে স্প্রে করুন। ফুল আসার সময় স্প্রে করবেন না এবং ফসল তোলার আগে ৭ দিন অপেক্ষা করুন।', false, false],
            [MedicineCategory::Herbicide, 'ACI', 'ACI 2,4-D Amine 72 SL', '2,4-D Amine 72% SL', 'Rice (ধান), Maize (ভুট্টা), Wheat (গম)', 'Broadleaf weeds (চওড়া পাতার আগাছা)', '2 ml per litre of water', 'প্রতি লিটার পানিতে ২ মিলি', 'Apply 20–25 days after transplanting, when weeds are at the 2–4 leaf stage. Use a flat-fan nozzle and avoid drift onto nearby broadleaf crops.', 'রোপার ২০–২৫ দিন পর, আগাছার ২–৪ পাতা অবস্থায় প্রয়োগ করুন। ফ্ল্যাট-ফ্যান নজল ব্যবহার করুন এবং পাশের চওড়া পাতার ফসলে ওষুধ উড়ে যাওয়া এড়িয়ে চলুন।', false, false],
            [MedicineCategory::Organic, 'Organic Solution', 'Neem Oil Spray', 'Neem oil (azadirachtin)', 'Vegetables (সবজি), Brinjal (বেগুন), Okra (ঢ্যাঁড়স), Rice (ধান)', 'Aphids (এফিড), Whitefly (সাদা মাছি), Jassid (জ্যাসিড), Hoppers (হপার পোকা)', '5 ml neem oil + 1 ml liquid soap per litre of water', 'প্রতি লিটার পানিতে ৫ মিলি নিম তেল + ১ মিলি তরল সাবান', 'Mix the oil with soap first, then add water. Spray the underside of leaves every 7 days, preferably in the evening.', 'আগে তেলের সাথে সাবান মিশিয়ে নিন, তারপর পানি যোগ করুন। প্রতি ৭ দিন অন্তর পাতার নিচে সন্ধ্যার দিকে স্প্রে করুন।', true, true],
            [MedicineCategory::Organic, 'Organic Solution', 'Trichoderma harzianum', 'Trichoderma harzianum (beneficial fungus)', 'Rice (ধান), Tomato (টমেটো), Brinjal (বেগুন), Chilli (মরিচ)', 'Seedling rot / damping-off (চারার ঢলে পড়া), Soil-borne root rot (মৃত্তিকাবাহিত মূল পচা), Fusarium wilt (ফিউজারিয়াম ঢলে পড়া)', '5 g per litre of water for a seedling dip; 1–2 kg mixed with compost per bigha', 'চারা ডুবানোর জন্য প্রতি লিটার পানিতে ৫ গ্রাম; প্রতি বিঘায় ১–২ কেজি কম্পোস্টের সাথে মিশিয়ে', 'Dip seedlings for 30 minutes before transplanting, or mix with well-rotted compost and apply to the soil. Do not mix with chemical fungicides.', 'রোপার আগে চারা ৩০ মিনিট ডুবিয়ে নিন, অথবা পচা কম্পোস্টের সাথে মিশিয়ে মাটিতে প্রয়োগ করুন। রাসায়নিক ছত্রাকনাশকের সাথে মেশাবেন না।', true, false],
            [MedicineCategory::Organic, 'Organic Solution', 'Pheromone Trap', 'Insect pheromone lure', 'Brinjal (বেগুন), Cucumber (শসা), Bitter gourd (করলা), Guava (পেয়ারা)', 'Brinjal fruit & shoot borer (বেগুনের ডগা ও ফল ছিদ্রকারী পোকা), Fruit fly (ফলের মাছি)', '4–5 traps per bigha; replace the lure every 3–4 weeks', 'প্রতি বিঘায় ৪–৫টি ফাঁদ; প্রতি ৩–৪ সপ্তাহে লুর বদলান', 'Install traps from the seedling stage, about one foot above the canopy, and empty them weekly.', 'চারা অবস্থা থেকে গাছের চূড়া থেকে প্রায় এক ফুট উপরে ফাঁদ টানান এবং প্রতি সপ্তাহে পরিষ্কার করুন।', true, true],
            [MedicineCategory::Organic, 'Organic Solution', 'Bordeaux Mixture', 'Copper sulphate + lime (1:1:100)', 'Jute (পাট), Tomato (টমেটো), Citrus (লেবু), Potato (আলু)', 'Jute stem rot (পাটের কাণ্ড পচা), Early blight (আগাম ধ্বসা), Citrus canker (লেবুর ক্যানকার)', '1 kg copper sulphate + 1 kg lime in 100 litres of water', '১০০ লিটার পানিতে ১ কেজি কপার সালফেট + ১ কেজি চুন', 'Prepare fresh in wooden or plastic vessels only and spray on a clear day.', 'শুধু কাঠের বা প্লাস্টিকের পাত্রে টাটকা তৈরি করে রোদ-পরিষ্কার দিনে স্প্রে করুন।', true, false],
            [MedicineCategory::Organic, 'Organic Solution', 'Wood Ash', 'Wood ash (potash-rich)', 'Rice (ধান), Brinjal (বেগুন), Cabbage (বাঁধাকপি), Okra (ঢ্যাঁড়স)', 'Stem borer (মাজরা পোকা), Aphids (এফিড), Cutworm (কাটুই পোকা)', 'Sprinkle ash on leaves early in the morning while dew is present; apply 1–2 handfuls around the base of each plant', 'শিশির থাকার সকালে পাতায় ছাই ছিটান; প্রতিটি গাছের গোড়ায় ১–২ মুঠো দিন', 'Use dry ash from a wood stove and reapply weekly or after rain.', 'উনুনের শুকনো ছাই ব্যবহার করুন এবং প্রতি সপ্তাহে বা বৃষ্টির পর পুনরায় দিন।', true, false],
        ];

        foreach ($medicines as [$category, $company, $brand, $generic, $crops, $diseases, $dosageEn, $dosageBn, $methodEn, $methodBn, $isOrganic, $isFeatured]) {
            Medicine::create([
                'slug' => SeoSlug::unique($brand, 'medicines', 'medicine'),
                'category' => $category,
                'company_name' => $company,
                'brand_name' => $brand,
                'generic_name' => $generic,
                'target_crops' => $crops,
                'target_diseases' => $diseases,
                'dosage_en' => $dosageEn,
                'dosage_bn' => $dosageBn,
                'application_method_en' => $methodEn,
                'application_method_bn' => $methodBn,
                'is_organic' => $isOrganic,
                'is_featured' => $isFeatured,
            ]);
        }
    }

    /**
     * Sample Digital Haat listings spread across Bangladesh, each with the full
     * Division -> Zila -> Upazila -> Union -> Village hierarchy.
     */
    private function seedMarketplaceListings(User $farmer): void
    {
        $listings = [
            [
                'seller' => ['name' => 'মো. আরিফুল ইসলাম', 'phone' => '+8801811111101', 'is_verified_seller' => true],
                'location' => ['Dhaka', 'Kishoreganj', 'Nikli', 'Nikli Sadar'],
                'village' => 'পূর্ব নিকলি',
                'listing' => ['poultry_livestock', 'দেশি পাতিহাঁস (জীবিত)', 'Deshi Ducks (Live)', 'হাওর অঞ্চলে প্রাকৃতিক উপায়ে পালিত দেশি পাতিহাঁস। প্রতিটি হাঁসের ওজন আড়াই থেকে তিন কেজি। রোগমুক্ত ঝাঁক, টিকা দেওয়া। বাড়িতে তুলে নিতে আসুন অথবা এলাকার মধ্যে ডেলিভারির ব্যবস্থা করা যাবে।', 'Free-range deshi ducks raised in the haor wetlands. Each duck weighs 2.5–3 kg. The flock is disease-free and vaccinated. Pick up at the farm or arrange local delivery.', 650, 'piece', 40, true, true, 312],
            ],
            [
                'seller' => ['name' => 'সুমাইয়া বেগম', 'phone' => '+8801811111102', 'is_verified_seller' => false],
                'location' => ['Barishal', 'Patuakhali', 'Bauphal', 'Bauphal'],
                'village' => 'উত্তর বাউফল',
                'listing' => ['poultry_livestock', 'দেশি হাঁসের জোড়া (সাদা পাতিহাঁস)', 'Pair of Deshi Ducks (White)', 'এক জোড়া (একটি হাঁস ও একটি হাঁসি) দেশি সাদা পাতিহাঁস বিক্রি হবে। মুরগির সাথে পালিত, দানা ও শামুক-ঝিনুক খাওয়ানো। ডিম দেওয়া শুরু করেছে।', 'One pair (drake and duck) of deshi white ducks. Raised alongside chickens and fed on grain and snails. The ducks have started laying eggs.', 1200, 'pair', 15, true, false, 98],
            ],
            [
                'seller' => ['name' => 'নিতাই মণ্ডল', 'phone' => '+8801811111103', 'is_verified_seller' => true],
                'location' => ['Khulna', 'Jashore', 'Abhaynagar', 'Payra'],
                'village' => 'দক্ষিণ শ্রীপুর',
                'listing' => ['molasses_sap', 'খেজুর গুড় (পাটালি গুড়)', 'Khejur Gur (Date Palm Molasses)', 'যশোরের অভয়নগরের খেজুর গাছের রস থেকে তৈরি বিশুদ্ধ পাটালি গুড়। কোনো চিনি বা রঙ মেশানো হয়নি। গুড় সংগ্রহের মৌসুম ডিসেম্বর থেকে ফেব্রুয়ারি। ১ কেজির কাপড়ের প্যাকেটে বাড়িতে তৈরি।', 'Pure patali gur made from the sap of date palm trees in Abhaynagar, Jashore. No sugar or colour added. Harvest season runs December to February. Packed in 1 kg cloth parcels at the homestead.', 450, 'kg', 60, false, true, 540],
            ],
            [
                'seller' => ['name' => 'আব্দুস সালাম', 'phone' => '+8801811111104', 'is_verified_seller' => false],
                'location' => ['Rajshahi', 'Sirajganj', 'Belkuchi', 'Bhangabari'],
                'village' => 'ভাঙাবাড়ি',
                'listing' => ['jute_rope_craft', 'পাটের দড়ি (হাতে পাকানো)', 'Jute Rope (Hand-twisted)', 'সিরাজগঞ্জের বেলকুচির তাঁতিদের হাতে পাকানো মোটা ও মাঝারি পাটের দড়ি। গরুর গলার বাঁধন, নৌকার দড়ি, বাঁধ মেরামত ও প্যাকেজিংয়ের জন্য উপযুক্ত। প্রতি বান্ডেলে আনুমানিক ২০০ মিটার।', 'Thick and medium hand-twisted jute rope from the weavers of Belkuchi, Sirajganj. Suitable for tethering cattle, boat lines, embankment repair and packaging. Each bundle is approximately 200 metres.', 300, 'bundle', 50, true, false, 175],
            ],
            [
                'seller' => null,
                'location' => ['Khulna', 'Khulna', 'Dumuria', 'Rongpur'],
                'village' => 'শ্রীরামপুর',
                'listing' => ['fish_shrimp', 'ঘেরের বাগদা চিংড়ি (ফ্রেশ)', 'Gher Bagda Shrimp (Fresh)', 'ডুমুরিয়ার নিজস্ব ঘেরে চাষ করা টাটকা বাগদা চিংড়ি। প্রতিটির ওজন ৩০–৪০ গ্রাম। সকালে জাল টেনে সংগ্রহ করা হয়, বরফে রাখা। পাইকারি ও খুচরা উভয়ই বিক্রি হবে।', 'Fresh bagda shrimp farmed in my own gher in Dumuria. Each weighs 30–40 g. Harvested by net in the morning and kept on ice. Available wholesale and retail.', 650, 'kg', 200, true, true, 610],
            ],
            [
                'seller' => ['name' => 'দেবাশীষ মণ্ডল', 'phone' => '+8801811111105', 'is_verified_seller' => true],
                'location' => ['Khulna', 'Satkhira', 'Shyamnagar', 'Gabura'],
                'village' => 'গাবুরা',
                'listing' => ['fish_shrimp', 'ঘেরের গলদা চিংড়ি (বড় সাইজ)', 'Gher Golda Shrimp (Large)', 'শ্যামনগরের গাবুরা ঘেরে কম ঘনত্বে চাষ করা বড় সাইজের গলদা চিংড়ি। মিঠা পানির স্বাদ, মাথায় ডিম ধরা। ঢাকা ও খুলনায় পরিবহনের ব্যবস্থা আছে।', 'Large golda shrimp farmed at low density in the Gabura ghers of Shyamnagar. Sweet-water taste with roe. Transport to Dhaka and Khulna can be arranged.', 1100, 'kg', 80, true, false, 287],
            ],
            [
                'seller' => null,
                'location' => ['Khulna', 'Khulna', 'Dumuria', 'Rongpur'],
                'village' => 'শ্রীরামপুর',
                'listing' => ['crops_vegetables', 'জৈব সবজির বান্ডেল (পালং, লাউ শাক, ধনিয়া পাতা)', 'Organic Vegetable Bundle (Spinach, Gourd Leaves, Coriander)', 'গোবর সার ও ভার্মি কম্পোস্টে চাষ করা তাজা শাকসবজি। কোনো রাসায়নিক কীটনাশক ব্যবহার করা হয়নি। সকালে তোলা এবং একই দিনে বিক্রি। প্রতি বান্ডেলে আধা কেজি।', 'Fresh leafy vegetables grown with cow manure and vermicompost. No chemical pesticides used. Cut in the morning and sold the same day. Each bundle weighs half a kilogram.', 120, 'bundle', 120, true, false, 143],
            ],
            [
                'seller' => ['name' => 'রাহেলা পারভীন', 'phone' => '+8801811111106', 'is_verified_seller' => true],
                'location' => ['Rajshahi', 'Bogura', 'Bogura Sadar', 'Gokul'],
                'village' => 'গোকুল',
                'listing' => ['crops_vegetables', 'জৈব টমেটো ও ফুলকপি', 'Organic Tomatoes & Cauliflower', 'বগুড়ার গোকুলের উদ্যান থেকে জৈব পদ্ধতিতে উৎপাদিত টমেটো ও ফুলকপি। শুধু জৈব সার ও নিম-ভিত্তিক প্রতিকার ব্যবহৃত। আকারে বড়, রং উজ্জ্বল।', 'Organically grown tomatoes and cauliflower from gardens in Gokul, Bogura. Only organic fertiliser and neem-based remedies used. Large size and bright colour.', 80, 'kg', 150, true, false, 205],
            ],
        ];

        foreach ($listings as $entry) {
            $seller = $entry['seller'] === null
                ? $farmer
                : $this->createSeller($entry['seller'], $entry['location'], $entry['village']);

            [$category, $titleBn, $titleEn, $descriptionBn, $descriptionEn, $price, $unit, $quantity, $isNegotiable, $isFeatured, $viewsCount] = $entry['listing'];

            MarketplaceListing::create([
                'user_id' => $seller->id,
                'slug' => SeoSlug::unique($titleEn ?: $titleBn, 'marketplace_listings', 'listing'),
                'category' => $category,
                'title_bn' => $titleBn,
                'title_en' => $titleEn,
                'description_bn' => $descriptionBn,
                'description_en' => $descriptionEn,
                'expected_price' => $price,
                'unit' => $unit,
                'is_negotiable' => $isNegotiable,
                'available_quantity' => $quantity,
                ...$this->locationIds(...$entry['location']),
                'village' => $entry['village'],
                'contact_phone' => $seller->phone,
                'status' => ListingStatus::Available,
                'moderation_status' => ListingModeration::Approved,
                'is_featured' => $isFeatured,
                'views_count' => $viewsCount,
            ]);
        }
    }

    /**
     * Create a sample seller who owns a listing.
     *
     * @param  array{name: string, phone: string, is_verified_seller: bool}  $attributes
     * @param  array{string, string, string, string}  $location  [division, district, upazila, union] English names
     */
    private function createSeller(array $attributes, array $location, string $village): User
    {
        return User::create([
            ...$attributes,
            'password' => self::DEMO_PASSWORD,
            'role' => UserRole::User,
            'preferred_language' => PreferredLanguage::Bn,
            ...$this->locationIds(...$location),
            'village' => $village,
            'email_verified_at' => now(),
        ]);
    }

    /**
     * Resolve the ids of a location in the seeded hierarchy. Fails loudly on an unknown name.
     *
     * @return array{division_id: int, district_id: int, upazila_id: int, union_id: int}
     */
    private function locationIds(string $division, string $district, string $upazila, string $union): array
    {
        $divisionId = Division::where('name_en', $division)->firstOrFail()->id;
        $districtId = District::where('division_id', $divisionId)->where('name_en', $district)->firstOrFail()->id;
        $upazilaId = Upazila::where('district_id', $districtId)->where('name_en', $upazila)->firstOrFail()->id;

        return [
            'division_id' => $divisionId,
            'district_id' => $districtId,
            'upazila_id' => $upazilaId,
            'union_id' => Union::where('upazila_id', $upazilaId)->where('name_en', $union)->firstOrFail()->id,
        ];
    }
}
