<?php

declare(strict_types=1);

require_once __DIR__ . '/config/event-helpers.php';

header('Content-Type: application/json');

$accountID = requireAccountID();
$query = trim((string) ($_GET['q'] ?? ''));

if ($query === '') {
    echo json_encode([
        'data' => []
    ]);
    exit;
}

$search = '%' . $query . '%';

$statement = $pdo->prepare(
    'SELECT ID, Name, Brewery, Type, ABV
     FROM BeerCatalog
     WHERE AccountID = ?
     AND (
         Name LIKE ?
         OR Brewery LIKE ?
         OR Type LIKE ?
         OR Description LIKE ?
     )
     ORDER BY Name'
);

$statement->execute([
    $accountID,
    $search,
    $search,
    $search,
    $search
]);

$results = [];

foreach ($statement->fetchAll() as $beer) {
    $results[] = [
        'id' => (string) $beer['ID'],
        'name' => (string) $beer['Name'],
        'brewery' => (string) ($beer['Brewery'] ?? ''),
        'type' => (string) ($beer['Type'] ?? ''),
        'abv' => $beer['ABV']
    ];
}

echo json_encode([
    'data' => $results
]);
