<?php

namespace App\Ai\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Http;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;
use Throwable;

class WebSearchTool implements Tool
{
    /**
     * Whether the model actually performed a web search.
     */
    public bool $wasSearched = false;

    public function __construct(private int $maxResults = 5) {}

    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Search the public web for recent or general information on agricultural topics: outbreak alerts, market prices, new varieties, government notices or any fact you are unsure about. Returns result titles, snippets and source links. Mention the source briefly in the answer.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        $this->wasSearched = true;

        $query = $request['query'] ?? null;

        if (! is_string($query) || mb_strlen(trim($query)) < 3) {
            return 'No search query with at least three characters was provided.';
        }

        $query = trim($query);

        try {
            $response = Http::timeout(12)
                ->withUserAgent('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0 Safari/537.36')
                ->asForm()
                ->post('https://html.duckduckgo.com/html/', ['q' => $query]);
        } catch (Throwable $exception) {
            report($exception);

            return 'The web search service could not be reached. Answer from your own knowledge and say it may be outdated.';
        }

        if (! $response->successful()) {
            return 'The web search service returned an error. Answer from your own knowledge and say it may be outdated.';
        }

        $results = $this->parseResults((string) $response->body());

        if ($results === []) {
            return 'No web results were found for this query.';
        }

        return (string) json_encode([
            'query' => $query,
            'results' => $results,
        ], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Extract the top results from a DuckDuckGo HTML response.
     *
     * @return array<int, array{title: string, snippet: string, url: string}>
     */
    private function parseResults(string $html): array
    {
        preg_match_all('/<a[^>]+class="[^"]*result__a[^"]*"[^>]+href="([^"]+)"[^>]*>(.*?)<\/a>/si', $html, $links, PREG_SET_ORDER);
        preg_match_all('/<a[^>]+class="[^"]*result__snippet[^"]*"[^>]*>(.*?)<\/a>/si', $html, $snippets, PREG_SET_ORDER);

        $results = [];

        foreach (array_slice($links, 0, $this->maxResults) as $index => $link) {
            $url = html_entity_decode($link[1]);

            if (preg_match('/uddg=([^&]+)/', $url, $match)) {
                $url = urldecode($match[1]);
            }

            if (str_starts_with($url, '//')) {
                $url = 'https:'.$url;
            }

            $title = trim(html_entity_decode(strip_tags($link[2])));

            if ($title === '' || ! str_starts_with($url, 'http')) {
                continue;
            }

            $results[] = [
                'title' => $title,
                'snippet' => isset($snippets[$index])
                    ? trim(html_entity_decode(strip_tags($snippets[$index][1])))
                    : '',
                'url' => $url,
            ];
        }

        return $results;
    }

    /**
     * Get the tool's schema definition.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->required()->description('What to search for, for example "rice blast outbreak Bangladesh 2026" or "tomato market price Khulna".'),
        ];
    }
}
