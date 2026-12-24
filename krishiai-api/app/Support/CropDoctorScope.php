<?php

namespace App\Support;

use App\MedicineCategory;
use App\Models\Medicine;
use App\PreferredLanguage;
use Illuminate\Support\Collection;

class CropDoctorScope
{
    /**
     * Strong signals that a question is clearly outside agriculture.
     *
     * @var array<int, string>
     */
    private const OFF_TOPIC_PATTERNS = [
        '~\b(cricket|football|soccer|hockey|tennis|badminton|volleyball|ipl|bpl|t20|fifa|world cup|premier league|la liga|champions league|virat kohli|rohit sharma|messi|ronaldo|neymar|mbappe|sachin|tendulkar|dhoni|wicket|batting|bowling|stadium|tournament|league)\b~iu',
        '~(ক্রিকেট|ফুটবল|হকি|টেনিস|ব্যাডমিন্টন|ভলিবল|আইপিএল|বিপিএল|টি২০|বিশ্বকাপ|কোহলি|রোহিত|মেসি|রোনালদো|ফিফা|সাচিন|তেন্ডুলকর|ধোনি|খেলাধুলা|খেলোয়াড়|টুর্নামেন্ট|স্টেডিয়াম)~u',
        '~\b(movie|cinema|film|song|music|concert|drama|serial|natok|actor|actress|netflix|youtube|tiktok|instagram|facebook|joke|poem|novel|lyrics|recipe|cook|fashion|horoscope|astrology)\b~iu',
        '~(সিনেমা|ছায়াছবি|গান|সংগীত|নাটক|সিরিয়াল|অভিনেতা|অভিনেত্রী|নেটফ্লিক্স|ইউটিউব|টিকটক|ফেসবুক|কৌতুক|রসিকতা|কবিতা|গল্প|উপন্যাস|রেসিপি|রান্না|ফ্যাশন|রাশিফল)~u',
        '~\b(election|vote|politician|politics|prime minister|president|parliament|minister|political party)\b~iu',
        '~(নির্বাচন|ভোট|রাজনীতি|রাজনীতিবিদ|প্রধানমন্ত্রী|রাষ্ট্রপতি|সংসদ|মন্ত্রী|রাজনৈতিক দল)~u',
        '~\b(capital of|history of|math|mathematics|programming|coding|javascript|python|java|html|css|sql|stock market|crypto|bitcoin|forex|ludo|pubg|free fire|bgmi|girlfriend|boyfriend|dating|love letter|marriage|divorce|exam result|job circular)\b~iu',
        '~(রাজধানী|গণিত|অঙ্ক|প্রোগ্রামিং|কোডিং|জাভাস্ক্রিপ্ট|পাইথন|শেয়ার বাজার|ক্রিপ্টো|বিটকয়েন|লুডু|পাবজি|ফ্রি ফায়ার|প্রেমের চিঠি|পরীক্ষার ফল|চাকরির বিজ্ঞপ্তি)~u',
    ];

    /**
     * Agriculture and closely related terms that keep ambiguous questions in scope.
     *
     * @var array<int, string>
     */
    private const AGRICULTURE_PATTERNS = [
        '~\b(agri\w*|farm\w*|crop\w*|plant\w*|soil\w*|seed\w*|sow\w*|sown|harvest\w*|fertiliz\w*|fertilis\w*|manure|compost\w*|pest\w*|insect\w*|disease\w*|fungus|fungal|blight|mildew|rust|smut|borer\w*|worm\w*|caterpillar\w*|aphid\w*|thrips|mite\w*|locust\w*|weed\w*|herbicide\w*|pesticide\w*|fungicide\w*|insecticide\w*|irrigat\w*|weather|rain\w*|temperature|humidity|climate|flood\w*|drought\w*|cyclone\w*|livestock|cattle|cow\w*|goat\w*|sheep|poultry|chicken\w*|duck\w*|fish\w*|shrimp|prawn\w*|dairy|milk|rice|paddy|wheat|maize|corn|tomato\w*|potato\w*|brinjal\w*|eggplant\w*|onion\w*|garlic|chili\w*|chilli\w*|jute|tea|sugarcane|mango\w*|banana\w*|mustard|lentil\w*|vegetable\w*|orchard\w*|greenhouse|organic|urea|potash|gypsum|zinc|boron|spray\w*|yield\w*|variety|research\w*|krishi|khamar|fasol|fosol|chash|market price|bazar price)\b~iu',
        '~(কৃষি|কৃষক|খামার|চাষ|ফসল|ধান|গম|ভুট্টা|আলু|বেগুন|টমেটো|পটল|পেঁয়াজ|রসুন|মরিচ|শাক|সবজি|আম|কলা|পেয়ারা|লিচু|কাঁঠাল|নারিকেল|সরিষা|তিল|ডাল|মসুর|ছোলা|মুগ|পাট|চা|আখ|গাছ|চারা|বীজ|মাটি|সার|ইউরিয়া|পটাশ|ডিএপি|জিপসাম|জিংক|বোরন|কম্পোস্ট|গোবর|সেচ|বৃষ্টি|আবহাওয়া|তাপমাত্রা|আর্দ্রতা|ঝড়|ঘূর্ণিঝড়|বন্যা|খরা|কীটনাশক|পোকা|পোকামাকড়|রোগ|ছত্রাক|ভাইরাস|ব্যাকটেরিয়া|ধ্বসা|ব্লাস্ট|কারেন্ট|পচন|দাগ|ঘাস|আগাছা|ফলন|গবাদি|গরু|ছাগল|ভেড়া|মহিষ|হাঁস|মুরগি|কবুতর|মাছ|চিংড়ি|দুধ|প্রযুক্তি|গবেষণা|বাজারদর|বাজার|বপন|কাটাই|মাড়াই)~u',
    ];

    /**
     * Questions whose answers can change quickly and should not be cached.
     */
    private const TIME_SENSITIVE_PATTERN = '~\b(weather|forecast|temperature|humidity|rain\w*|storm\w*|cyclone\w*|flood\w*|drought\w*|fog\w*|heatwave|cold wave|today|tonight|tomorrow|now|current|currently|latest|news|outbreak\w*|price\w*|market rate|market price|bazar rate|buy|sell)\b|(আবহাওয়া|বৃষ্টি|বৃষ্টিপাত|তাপমাত্রা|আর্দ্রতা|ঝড়|ঘূর্ণিঝড়|বন্যা|খরা|কুয়াশা|তাপপ্রবাহ|শৈত্যপ্রবাহ|আজ|আগামীকাল|এখন|বর্তমান|সর্বশেষ|খবর|(?<!বা)দাম|বাজারদর|বাজার|প্রাদুর্ভাব|মহামারি|কিনতে|বিক্রি|বিক্রয়)~iu';

    /**
     * Weather-related questions get their own forecast caution.
     */
    private const WEATHER_PATTERN = '~\b(weather|forecast|temperature|humidity|rain|rainfall|storm|cyclone|flood|drought|fog|heatwave|cold wave|wind speed)\b|(আবহাওয়া|বৃষ্টি|বৃষ্টিপাত|তাপমাত্রা|আর্দ্রতা|ঝড়|ঘূর্ণিঝড়|বন্যা|খরা|কুয়াশা|তাপপ্রবাহ|শৈত্যপ্রবাহ)~iu';

    /**
     * Marketplace and market-price questions get a fresh-rate caution.
     */
    private const MARKET_PATTERN = '~\b(market\s*price|marketplace|market rate|bazar rate|price of|prices|buy|sell|for sale)\b|((?<!বা)দাম|বাজারদর|বাজারে|বাজার|কিনতে|বিক্রি|বিক্রয়|(?<![\p{L}\p{M}])দর(?![\p{L}\p{M}]))~iu';

    /**
     * Words that show the farmer has described a crop problem or symptom.
     */
    private const PROBLEM_PATTERN = '~\b(problem\w*|disease\w*|pest\w*|insect\w*|worm\w*|bug\w*|fungus|fungal|infection\w*|blight|spot\w*|yellow\w*|brown\w*|black\w*|wilt\w*|dying|dead|rot\w*|mold\w*|mildew|rust|smut|borer\w*|aphid\w*|thrips|mite\w*|caterpillar\w*|larva\w*|deficien\w*|damag\w*|infect\w*|attack\w*|hole\w*|curl\w*|droop\w*|stunt\w*|drop\w*|crack\w*|swelling|swollen|symptom\w*|sick|unhealthy|dying|whitefly|planthopper|hopper\w*|hispa|cutworm|semilooper|snail\w*|rodent\w*|rat\w*|mosaic|vein clearing|galls?)\b|(সমস্যা|রোগ|পোকা|পোকামাকড়|কীট|কীটপতঙ্গ|ছত্রাক|ভাইরাস|ব্যাকটেরিয়া|সংক্রমণ|আক্রান্ত|ব্লাস্ট|ধ্বসা|কারেন্ট|দাগ|ছোপ|বাদামি|কালো|হলুদ|শুকিয়ে|শুকনো|শুকান|মরে|মরছে|মৃত|নষ্ট|পচা|পচন|গলে|কুঁকড়ে|কুঁচকে|ঝুলে|দুর্বল|বাড়ছে না|ভালো হচ্ছে না|কমে যাচ্ছে|ঝরে|ফেটে|চিটা|ফুল ঝরা|ফল ঝরা|ফলন কম|কাটা|খেয়ে|ফুটো|ছিদ্র|দোয়ানো|লক্ষণ|অসুস্থ|আক্রমণ|পোকার|রোগের)~iu';

    /**
     * Fertilizer and nutrition questions can name a fertilizer directly.
     */
    private const FERTILIZER_PATTERN = '~\b(fertiliz\w*|fertilis\w*|urea|potash|dap|npk|gypsum|zinc|boron|manure|compost|nutrient\w*|nutrition)\b|(সার|ইউরিয়া|পটাশ|ডিএপি|এনপিকে|জিপসাম|জিংক|বোরন|গোবর|কম্পোস্ট|পুষ্টি|পুষ্টি উপাদান)~iu';

    /**
     * Questions that explicitly ask about seed selection, variety or sowing.
     */
    private const SEED_INTENT_PATTERN = '~\b(seed\w*|variet\w*|cultivar\w*|sow\w*|sown|transplant\w*|seedling\w*|hybrid)\b|(বীজ|জাত(?!ীয়)|জাতের|বপন|রোপণ|চারা|হাইব্রিড|উন্নত জাত|কোন জাত)~iu';

    /**
     * Questions that explicitly ask for a medicine or pesticide.
     */
    private const MEDICINE_REQUEST_PATTERN = '~\b(medicine\w*|pesticide\w*|insecticide\w*|fungicide\w*|herbicide\w*|spray\w*|drug\w*)\b|(ঔষধ|ওষুধ|কীটনাশক|ছত্রাকনাশক|আগাছানাশক|স্প্রে|বিষ)~iu';

    /**
     * Determine whether the text is clearly outside agriculture.
     */
    public function isOffTopic(?string $text): bool
    {
        $text = trim((string) $text);

        if ($text === '') {
            return false;
        }

        if (! $this->matchesAny(self::OFF_TOPIC_PATTERNS, $text)) {
            return false;
        }

        return ! $this->matchesAny(self::AGRICULTURE_PATTERNS, $text);
    }

    /**
     * Determine whether an answer for this question must not be cached.
     */
    public function isTimeSensitive(?string $text): bool
    {
        return $text !== null && preg_match(self::TIME_SENSITIVE_PATTERN, $text) === 1;
    }

    /**
     * Determine whether the question is about weather or a forecast.
     */
    public function isWeatherQuestion(?string $text): bool
    {
        return $text !== null && preg_match(self::WEATHER_PATTERN, $text) === 1;
    }

    /**
     * Determine whether the question is about prices or the marketplace.
     */
    public function isMarketQuestion(?string $text): bool
    {
        return $text !== null && preg_match(self::MARKET_PATTERN, $text) === 1;
    }

    /**
     * Whether the text or photo describes an actual crop problem or symptom.
     */
    public function hasProblemContext(?string $text, bool $hasImage): bool
    {
        if ($hasImage) {
            return true;
        }

        return $text !== null && preg_match(self::PROBLEM_PATTERN, $text) === 1;
    }

    /**
     * Whether the farmer asked about fertilizer or plant nutrition.
     */
    public function asksAboutFertilizer(?string $text): bool
    {
        return $text !== null && preg_match(self::FERTILIZER_PATTERN, $text) === 1;
    }

    /**
     * Determine whether the farmer explicitly asked about seeds or varieties.
     */
    public function allowsSeedRecommendation(?string $text): bool
    {
        return $text !== null && preg_match(self::SEED_INTENT_PATTERN, $text) === 1;
    }

    /**
     * Determine whether the farmer explicitly asked for a medicine or pesticide.
     */
    public function asksForMedicine(?string $text): bool
    {
        return $text !== null && preg_match(self::MEDICINE_REQUEST_PATTERN, $text) === 1;
    }

    /**
     * Only reuse cached answers for stable crop-problem, nutrition or seed questions.
     */
    public function shouldUseCache(?string $text): bool
    {
        if ($text === null || $this->isOffTopic($text) || $this->isTimeSensitive($text)) {
            return false;
        }

        return $this->hasProblemContext($text, false)
            || $this->asksAboutFertilizer($text)
            || $this->allowsSeedRecommendation($text);
    }

    /**
     * Keep only recommendations that fit the question.
     *
     * @param  Collection<int, Medicine>  $medicines
     * @return Collection<int, Medicine>
     */
    public function filterRecommendations(Collection $medicines, ?string $text, bool $hasImage): Collection
    {
        $hasProblem = $this->hasProblemContext($text, $hasImage);
        $wantsSeed = $this->allowsSeedRecommendation($text);
        $wantsMedicine = $this->asksForMedicine($text);

        if ($hasProblem) {
            // A treatment question must not mix seeds into the medicine advice.
            if ($wantsSeed && ! $wantsMedicine) {
                return $medicines
                    ->filter(fn (Medicine $medicine): bool => $medicine->category === MedicineCategory::Seed)
                    ->values();
            }

            return $medicines
                ->reject(fn (Medicine $medicine): bool => $medicine->category === MedicineCategory::Seed)
                ->values();
        }

        if ($wantsSeed) {
            return $medicines
                ->filter(fn (Medicine $medicine): bool => $medicine->category === MedicineCategory::Seed)
                ->values();
        }

        if ($this->asksAboutFertilizer($text)) {
            return $medicines
                ->reject(fn (Medicine $medicine): bool => $medicine->category === MedicineCategory::Seed)
                ->values();
        }

        return collect();
    }

    /**
     * Farmer-friendly refusal for a question outside agriculture.
     */
    public function refusal(PreferredLanguage $language): string
    {
        return $language === PreferredLanguage::Bn
            ? 'দুঃখিত, আমি শুধু কৃষি, ফসল, গবাদি পশু, মাছ চাষ, আবহাওয়া, কৃষিপ্রযুক্তি, গবেষণা ও বাজারদর সংক্রান্ত প্রশ্নের উত্তর দিতে পারি। আপনার প্রশ্নটি কৃষিবিষয়ক নয়, তাই এতে সাহায্য করতে পারছি না।'
            : 'Sorry, I can only answer questions about agriculture, crops, livestock, fish farming, weather, agro-technology, research and market information. This question is not related to agriculture, so I cannot help with it.';
    }

    /**
     * Check whether any pattern in the list matches.
     *
     * @param  array<int, string>  $patterns
     */
    private function matchesAny(array $patterns, string $text): bool
    {
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text) === 1) {
                return true;
            }
        }

        return false;
    }
}
