<?php
declare(strict_types=1);

require_once __DIR__ . '/config/event-helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit('Invalid request.');
}

requireValidCsrfToken();

$accountId = requireAccountID();
$beerId = trim((string) ($_POST['beer_id'] ?? ''));
$eventId = trim((string) ($_POST['event_id'] ?? ''));
$containerId = trim((string) ($_POST['container_id'] ?? ''));
$returnSearch = trim((string) ($_POST['return_search'] ?? ''));
$returnFavorites = ($_POST['return_favorites'] ?? '') === '1';

if ($beerId === '') {
    exit('Missing beer.');
}

$checkBeer = $pdo->prepare(
    'SELECT ID FROM BeerCatalog WHERE ID = ?'
);
$checkBeer->execute([$beerId]);

if ($checkBeer->fetchColumn() === false) {
    exit('Beer not found.');
}

$checkFavorite = $pdo->prepare(
    'SELECT 1
     FROM FavoriteBeers
     WHERE BeerID = ? AND AccountID = ?
     LIMIT 1'
);
$checkFavorite->execute([$beerId, $accountId]);

if ($checkFavorite->fetchColumn() !== false) {
    $statement = $pdo->prepare(
        'DELETE FROM FavoriteBeers
         WHERE BeerID = ? AND AccountID = ?'
    );
} else {
    $statement = $pdo->prepare(
        'INSERT INTO FavoriteBeers (BeerID, AccountID)
         VALUES (?, ?)'
    );
}

$statement->execute([$beerId, $accountId]);

if ($containerId !== '') {
    $location = 'beer_selection.php?container_id=' .
        urlencode($containerId);
} elseif ($eventId !== '') {
    $location = 'beer_selection.php?event_id=' .
        urlencode($eventId);
} else {
    $location = 'beer_catalog.php';
}

if ($returnSearch !== '') {
    $location .= '&search=' . urlencode($returnSearch);
}

if ($returnFavorites) {
    $location .= '&favorites=1';
}

redirect($location);
