<?php

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';

header('Content-Type: application/json; charset=utf-8');

$query = trim((string) ($_GET['q'] ?? ''));
$cursor = trim((string) ($_GET['cursor'] ?? ''));

if ($query === '') {
    echo json_encode([
        'data' => [],
        'has_more' => false,
        'next_cursor' => null
    ]);
    exit;
}

$apiKey = (string) ($_ENV['CATALOG_BEER_API_KEY'] ?? '');

if ($apiKey === '') {
    http_response_code(500);

    echo json_encode([
        'error' => 'Catalog.beer API key is missing.'
    ]);

    exit;
}

$cacheDirectory = __DIR__ . '/.cache/catalog-search';

if (!is_dir($cacheDirectory)) {
    mkdir($cacheDirectory, 0775, true);
}

$cacheKey = hash(
    'sha256',
    strtolower($query) . '|' . $cursor
);

$cacheFile = $cacheDirectory . '/' . $cacheKey . '.json';
$cacheLifetime = 300;

if (
    is_file($cacheFile) &&
    (time() - filemtime($cacheFile)) < $cacheLifetime
) {
    $cachedResponse = file_get_contents($cacheFile);

    if ($cachedResponse !== false) {
        echo $cachedResponse;
        exit;
    }
}

$url = 'https://api.catalog.beer/beer/search?' . http_build_query([
    'q' => $query,
    'count' => 50
]);

if ($cursor !== '') {
    $url .= '&cursor=' . urlencode($cursor);
}

$curl = curl_init($url);

curl_setopt_array($curl, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_USERPWD => $apiKey . ':',
    CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
    CURLOPT_HTTPHEADER => [
        'Accept: application/json',
        'Accept-Encoding: gzip'
    ],
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT => 15,
    CURLOPT_ENCODING => ''
]);

$response = curl_exec($curl);
$status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
$error = curl_error($curl);

if ($response === false || $error !== '') {
    http_response_code(502);

    echo json_encode([
        'error' => 'Could not connect to Catalog.beer.'
    ]);

    exit;
}

if ($status !== 200) {
    http_response_code($status);

    echo json_encode([
        'error' => 'Catalog.beer returned HTTP status ' . $status
    ]);

    exit;
}

$decoded = json_decode($response, true);

if (!is_array($decoded) || !isset($decoded['data'])) {
    http_response_code(502);

    echo json_encode([
        'error' => 'Invalid response from Catalog.beer.'
    ]);

    exit;
}

$insertBeer = $pdo->prepare(
    'INSERT IGNORE INTO BeerCatalog
    (ID, Name, Brewery, Type, ABV, IBU, Description, AccountID)
    VALUES (?, ?, ?, ?, ?, NULL, ?, NULL)'
);

$results = [];

foreach ($decoded['data'] as $beer) {
    $beerID = trim((string) ($beer['id'] ?? ''));
    $name = trim((string) ($beer['name'] ?? ''));

    if ($beerID === '' || $name === '') {
        continue;
    }

    $brewery = '';

    if (isset($beer['brewery'])) {
        $brewery = (string) $beer['brewery'];
    } elseif (isset($beer['brewer']) && is_array($beer['brewer'])) {
        $brewery = (string) ($beer['brewer']['name'] ?? '');
    }

    $type = (string) (
        $beer['type']
        ?? $beer['style']
        ?? $beer['parent']
        ?? $beer['class']
        ?? 'Beer'
    );

    $abv = null;

    if (isset($beer['abv']) && is_numeric($beer['abv'])) {
        $abv = (float) $beer['abv'];
    }

    $description = (string) (
        $beer['description']
        ?? $beer['short_description']
        ?? ''
    );

    $insertBeer->execute([
        $beerID,
        $name,
        $brewery,
        $type,
        $abv,
        $description
    ]);

    $results[] = [
        'id' => $beerID,
        'name' => $name,
        'brewery' => $brewery,
        'type' => $type,
        'abv' => $abv
    ];
}

$output = json_encode([
    'data' => $results,
    'has_more' => (bool) ($decoded['has_more'] ?? false),
    'next_cursor' => $decoded['next_cursor'] ?? null
]);

if ($output === false) {
    http_response_code(500);

    echo json_encode([
        'error' => 'Could not encode search results.'
    ]);

    exit;
}

file_put_contents($cacheFile, $output, LOCK_EX);

echo $output;
