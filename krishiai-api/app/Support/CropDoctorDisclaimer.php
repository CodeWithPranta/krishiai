<?php

namespace App\Support;

use App\PreferredLanguage;

class CropDoctorDisclaimer
{
    /**
     * General caution that appears below every answer.
     *
     * @var array<string, string>
     */
    private const GENERAL = [
        'bn' => 'সতর্কতা: এটি প্রাথমিক কৃষি পরামর্শ। ফসল, মাটি ও আবহাওয়ার অবস্থা অনুযায়ী সিদ্ধান্ত বদলাতে পারে—গুরুত্বপূর্ণ পদক্ষেপের আগে সরেজমিনে যাচাই করুন।',
        'en' => 'Caution: this is initial agricultural guidance. Conditions vary by crop, soil and weather, so verify locally before taking important action.',
    ];

    /**
     * Forecast caution for weather-related answers.
     *
     * @var array<string, string>
     */
    private const WEATHER = [
        'bn' => 'সতর্কতা: আবহাওয়ার তথ্য পূর্বাভাসভিত্তিক এবং কয়েক ঘণ্টার মধ্যেও বদলাতে পারে—জরুরি কাজের আগে স্থানীয় হালনাগাদ পূর্বাভাস দেখুন।',
        'en' => 'Caution: weather information is forecast-based and can change within hours; check the latest local forecast before urgent work.',
    ];

    /**
     * Product caution only when a chemical or fertilizer product is recommended.
     *
     * @var array<string, string>
     */
    private const CHEMICAL = [
        'bn' => 'সতর্কতা: রাসায়নিক পণ্য ব্যবহারের আগে লেবেলের নির্দেশনা ও সঠিক মাত্রা অনুসরণ করুন এবং স্থানীয় কৃষি বিশেষজ্ঞের পরামর্শ নিন।',
        'en' => 'Caution: before using any chemical product, follow the label instructions and correct dose, and consult a local agricultural expert.',
    ];

    /**
     * Price caution for marketplace or market-rate answers.
     *
     * @var array<string, string>
     */
    private const MARKET = [
        'bn' => 'সতর্কতা: বাজারদর সময় ও স্থান অনুযায়ী বদলায়—চূড়ান্ত দাম স্থানীয় বাজারে যাচাই করুন।',
        'en' => 'Caution: market prices change by time and place; verify the final rate at your local market.',
    ];

    /**
     * Caution for answers that rely on online sources.
     *
     * @var array<string, string>
     */
    private const WEB = [
        'bn' => 'সতর্কতা: অনলাইনের সাম্প্রতিক তথ্য সময়ের সঙ্গে বদলাতে পারে—উল্লেখিত সূত্র যাচাই করে নিন।',
        'en' => 'Caution: online information can change over time; verify the mentioned sources.',
    ];

    /**
     * Build the caution footer that matches the answer context.
     */
    public static function for(
        PreferredLanguage $language,
        bool $weather = false,
        bool $chemical = false,
        bool $market = false,
        bool $web = false,
    ): string {
        $key = $language->value;
        $notes = [self::GENERAL[$key]];

        if ($weather) {
            $notes[] = self::WEATHER[$key];
        }

        if ($chemical) {
            $notes[] = self::CHEMICAL[$key];
        }

        if ($market) {
            $notes[] = self::MARKET[$key];
        }

        if ($web) {
            $notes[] = self::WEB[$key];
        }

        return implode("\n", $notes);
    }
}
