<?php

declare(strict_types=1);

namespace SpecStream;

/**
 * SpecStream, the live web data engine, from PHP. curl and json only, PHP 7.4+.
 *
 *   $c = new \SpecStream\Client();                 // reads SPECSTREAM_API_KEY
 *   $c->webSearch('EU AI Act guidance');            // GET  /v1/web-search, fast tier
 *   $c->extract(['https://...']);                   // POST /v1/extract, Markdown
 *   $c->googleCse('best crm');                      // GET  /customsearch/v1, Google's JSON
 *   $c->serpapi('best crm');                        // GET  /serpapi/search.json, SerpApi's JSON
 *   $c->bing('best crm');                           // GET  /v7.0/search, Bing's JSON
 */
final class Client
{
    public const BASE_URL = 'https://api.specstream.ai';
    private const USER_AGENT = 'php-specstream-search/1.0';

    /** @var string|null */
    public $apiKey;
    /** @var string */
    public $baseUrl;
    /** @var int */
    private $timeout;

    public function __construct(?string $apiKey = null, string $baseUrl = self::BASE_URL, int $timeout = 90)
    {
        $key = $apiKey ?? (getenv('SPECSTREAM_API_KEY') ?: null);
        $this->apiKey = $key === '' ? null : $key;
        $this->baseUrl = $baseUrl;
        $this->timeout = $timeout;
    }

    /** GET /v1/web-search on the fast tier: $1 per 1,000 searches. Returns data with 'sources'. */
    public function webSearch(string $q, int $num = 10): array
    {
        return $this->call('GET', '/v1/web-search', ['q' => $q, 'num' => $num, 'speed' => 'fast'], $this->bearer())['data'];
    }

    /** POST /v1/extract: the main text of 1 to 20 pages as Markdown, $0.80 per 1,000 pages. */
    public function extract(array $urls): array
    {
        $body = ['urls' => array_slice(array_values($urls), 0, 20), 'format' => 'markdown'];
        return $this->call('POST', '/v1/extract', [], $this->bearer(), $body)['data']['results'];
    }

    /** The Google Custom Search JSON API request and reply ('items'). Google ends its API on January 1, 2027. */
    public function googleCse(string $q, int $num = 10, int $start = 1): array
    {
        return $this->call('GET', '/customsearch/v1', ['key' => $this->key(), 'q' => $q, 'num' => $num, 'start' => $start]);
    }

    /** The SerpApi Google search request and reply ('organic_results'). */
    public function serpapi(string $q, int $num = 10): array
    {
        return $this->call('GET', '/serpapi/search.json', ['engine' => 'google', 'q' => $q, 'num' => $num, 'api_key' => $this->key()]);
    }

    /** The Bing Web Search API v7 request and reply ('webPages' => 'value'). */
    public function bing(string $q, int $count = 10): array
    {
        return $this->call('GET', '/v7.0/search', ['q' => $q, 'count' => $count], ['Ocp-Apim-Subscription-Key: ' . $this->key()]);
    }

    /** Every drop-in API, live. No key, nothing charged. */
    public function dialects(): array
    {
        return $this->call('GET', '/v1/search-dialects')['data']['dialects'];
    }

    /** Ready data lists whose title matches $q, largest first. No key, nothing charged. */
    public function findLists(string $q, int $limit = 10): array
    {
        return $this->call('GET', '/v1/data/lists/search', ['q' => $q, 'limit' => $limit])['lists'];
    }

    private function key(): string
    {
        if ($this->apiKey === null) {
            throw new ApiError(401, 'Set SPECSTREAM_API_KEY. Create a key under Agents & API at https://specstream.ai/workspace');
        }
        return $this->apiKey;
    }

    private function bearer(): array
    {
        return ['Authorization: Bearer ' . $this->key()];
    }

    private function call(string $method, string $path, array $params = [], array $headers = [], ?array $body = null): array
    {
        $url = $this->baseUrl . $path . ($params ? '?' . http_build_query($params) : '');
        $curl = curl_init($url);
        $headers[] = 'Accept: application/json';
        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_USERAGENT => self::USER_AGENT,
        ];
        if ($method === 'POST') {
            $headers[] = 'Content-Type: application/json';
            $options[CURLOPT_POST] = true;
            $options[CURLOPT_POSTFIELDS] = json_encode($body ?? new \stdClass());
        }
        $options[CURLOPT_HTTPHEADER] = $headers;
        curl_setopt_array($curl, $options);
        $raw = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $error = curl_error($curl);
        curl_close($curl);
        if ($raw === false) {
            throw new ApiError(0, $error);
        }
        if ($status < 200 || $status > 299) {
            throw new ApiError($status, (string) $raw);
        }
        return json_decode((string) $raw, true, 512, JSON_THROW_ON_ERROR);
    }
}
