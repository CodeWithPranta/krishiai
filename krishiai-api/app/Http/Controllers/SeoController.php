<?php

namespace App\Http\Controllers;

use App\ListingStatus;
use App\Models\MarketplaceListing;
use App\Models\Medicine;
use App\Models\SiteSetting;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    /**
     * Serve a dynamic llms.txt summary for AI answer engines.
     */
    public function llmsTxt(): Response
    {
        $settings = SiteSetting::publicValues();
        $siteName = $settings['site_name_en'] ?? 'KrishiAI';
        $baseUrl = $this->baseUrl($settings);

        $lines = [
            '# '.$siteName.' — AI Crop Doctor & Digital Haat for Bangladesh',
            '',
            '> Canonical URL: '.$baseUrl,
            '',
        ];

        foreach (['en', 'bn'] as $language) {
            $intro = $settings['llms_txt_intro_'.$language] ?? null;

            if (filled($intro)) {
                $lines[] = '## '.($language === 'bn' ? 'বাংলা সারসংক্ষেপ' : 'English summary');
                $lines[] = (string) $intro;
                $lines[] = '';
            }
        }

        $lines[] = '## Active marketplace listings';

        $listings = MarketplaceListing::query()
            ->with(['division', 'district', 'upazila'])
            ->approved()
            ->where('status', ListingStatus::Available)
            ->orderByDesc('is_featured')
            ->latest()
            ->limit(200)
            ->get();

        foreach ($listings as $listing) {
            $location = collect([
                $listing->village,
                $listing->upazila?->name_en,
                $listing->district?->name_en,
                $listing->division?->name_en,
            ])->filter()->implode(', ');

            $lines[] = sprintf(
                '- [%s](%s/listings/%s): BDT %s per %s%s',
                $listing->title_en ?: $listing->title_bn,
                $baseUrl,
                $listing->slug ?: $listing->id,
                number_format((float) $listing->expected_price, 2),
                $listing->unit,
                $location !== '' ? ' — '.$location : '',
            );
        }

        $lines[] = '';
        $lines[] = '## Registered medicines and organic remedies';

        $medicines = Medicine::query()
            ->orderByDesc('is_featured')
            ->orderBy('brand_name')
            ->limit(200)
            ->get();

        foreach ($medicines as $medicine) {
            $lines[] = sprintf(
                '- [%s](%s/medicines/%s) (%s) by %s — targets: %s; diseases: %s',
                $medicine->brand_name,
                $baseUrl,
                $medicine->slug ?: $medicine->id,
                $medicine->generic_name,
                $medicine->company_name,
                $medicine->target_crops,
                $medicine->target_diseases,
            );
        }

        $faqs = $settings['aeo_faq_items'] ?? [];

        if (is_array($faqs) && $faqs !== []) {
            $lines[] = '';
            $lines[] = '## Frequently asked questions';

            foreach ($faqs as $faq) {
                if (! is_array($faq)) {
                    continue;
                }

                foreach (['en', 'bn'] as $language) {
                    $question = $faq['question_'.$language] ?? null;
                    $answer = $faq['answer_'.$language] ?? null;

                    if (filled($question) && filled($answer)) {
                        $lines[] = 'Q: '.$question;
                        $lines[] = 'A: '.$answer;
                        $lines[] = '';
                    }
                }
            }
        }

        return response(implode("\n", $lines), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    /**
     * Serve a dynamic sitemap covering the platform, listings and medicines.
     */
    public function sitemap(): Response
    {
        $settings = SiteSetting::publicValues();
        $baseUrl = $this->baseUrl($settings);

        $urls = [
            ['loc' => $baseUrl.'/', 'priority' => '1.0', 'changefreq' => 'daily'],
            ['loc' => $baseUrl.'/crop-doctor', 'priority' => '0.9', 'changefreq' => 'weekly'],
            ['loc' => $baseUrl.'/marketplace', 'priority' => '0.9', 'changefreq' => 'daily'],
            ['loc' => $baseUrl.'/medicines', 'priority' => '0.8', 'changefreq' => 'weekly'],
        ];

        MarketplaceListing::query()
            ->approved()
            ->where('status', ListingStatus::Available)
            ->latest('updated_at')
            ->limit(5000)
            ->get(['id', 'slug', 'updated_at'])
            ->each(function (MarketplaceListing $listing) use (&$urls, $baseUrl): void {
                $urls[] = [
                    'loc' => $baseUrl.'/listings/'.($listing->slug ?: $listing->id),
                    'lastmod' => $listing->updated_at?->toAtomString(),
                    'priority' => '0.8',
                    'changefreq' => 'weekly',
                ];
            });

        Medicine::query()
            ->latest('updated_at')
            ->limit(2000)
            ->get(['id', 'slug', 'updated_at'])
            ->each(function (Medicine $medicine) use (&$urls, $baseUrl): void {
                $urls[] = [
                    'loc' => $baseUrl.'/medicines/'.($medicine->slug ?: $medicine->id),
                    'lastmod' => $medicine->updated_at?->toAtomString(),
                    'priority' => '0.6',
                    'changefreq' => 'monthly',
                ];
            });

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

        foreach ($urls as $url) {
            $xml .= "  <url>\n";
            $xml .= '    <loc>'.e($url['loc'])."</loc>\n";

            if (filled($url['lastmod'] ?? null)) {
                $xml .= '    <lastmod>'.e($url['lastmod'])."</lastmod>\n";
            }

            $xml .= '    <changefreq>'.e($url['changefreq'])."</changefreq>\n";
            $xml .= '    <priority>'.e($url['priority'])."</priority>\n";
            $xml .= "  </url>\n";
        }

        $xml .= '</urlset>'."\n";

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    /**
     * Resolve the frontend base URL used in generated links.
     *
     * @param  array<string, mixed>  $settings
     */
    private function baseUrl(array $settings): string
    {
        $baseUrl = $settings['canonical_base_url'] ?? config('app.frontend_url');

        return rtrim((string) $baseUrl, '/');
    }
}
