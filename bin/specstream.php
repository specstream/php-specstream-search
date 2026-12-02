<?php
// php bin/specstream.php check                       no key, nothing charged
// php bin/specstream.php search "EU AI Act guidance"
// php bin/specstream.php extract https://example.com/page
// php bin/specstream.php cse|serpapi|bing "best crm for startups"

declare(strict_types=1);

require __DIR__ . '/../src/ApiError.php';
require __DIR__ . '/../src/Client.php';

use SpecStream\ApiError;
use SpecStream\Client;

function titles(?array $items, string $title, string $url): void
{
    foreach ($items ?? [] as $i => $it) {
        printf("%d. %s\n   %s\n", $i + 1, $it[$title] ?? '', $it[$url] ?? '');
    }
}

$client = new Client();
$cmd = $argv[1] ?? 'check';
$rest = array_slice($argv, 2);
$q = implode(' ', $rest);

try {
    switch ($cmd) {
        case 'check':
            $dialects = $client->dialects();
            $names = array_unique(array_column($dialects, 'name'));
            printf("API reachable: %d drop-in APIs on %d routes at %s\n", count($names), count($dialects), $client->baseUrl);
            foreach ($dialects as $d) {
                if (in_array($d['id'], ['google', 'serpapi', 'bing'], true)) {
                    printf("  %-32s replaces %s\n", $d['name'], $d['replaces']);
                }
            }
            if ($client->apiKey === null) {
                echo "SPECSTREAM_API_KEY is not set: search, extract and the drop-in routes need it (Agents & API at https://specstream.ai/workspace)\n";
            }
            break;
        case 'search':
            titles($client->webSearch($q)['sources'] ?? [], 'title', 'url');
            break;
        case 'extract':
            foreach ($client->extract($rest) as $p) {
                printf("# %s (%s, %s)\n%s\n\n", $p['title'] ?? '', $p['url'] ?? '', $p['status'] ?? '', substr((string) ($p['text'] ?? ''), 0, 600));
            }
            break;
        case 'cse':
            titles($client->googleCse($q)['items'] ?? [], 'title', 'link');
            break;
        case 'serpapi':
            titles($client->serpapi($q)['organic_results'] ?? [], 'title', 'link');
            break;
        case 'bing':
            titles($client->bing($q)['webPages']['value'] ?? [], 'name', 'url');
            break;
        default:
            fwrite(STDERR, "usage: specstream.php check | search <q> | extract <url>... | cse|serpapi|bing <q>\n");
            exit(2);
    }
} catch (ApiError $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
