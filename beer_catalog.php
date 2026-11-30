<?php
declare(strict_types=1);

require_once __DIR__ . '/config/event-helpers.php';

$accountId = requireAccountID();
$search = trim((string) ($_GET['search'] ?? ''));

$sql = '
    SELECT ID, Name, Brewery, Type, ABV, IBU, Description
    FROM BeerCatalog
';

$params = [];

if ($search !== '') {
    $sql .= '
        WHERE Name LIKE :search
           OR Brewery LIKE :search
           OR Type LIKE :search
    ';

    $params['search'] = '%' . $search . '%';
}

$sql .= ' ORDER BY Name';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$beers = $stmt->fetchAll();

$favoriteQuery = $pdo->prepare(
    'SELECT BeerID
     FROM FavoriteBeers
     WHERE AccountID = ?'
);

$favoriteQuery->execute([$accountId]);

$favoriteBeerIds = array_fill_keys(
    array_map('strval', $favoriteQuery->fetchAll(PDO::FETCH_COLUMN)),
    true
);

pageStart('Beer Catalog');
?>

<style>
    .catalog-page {
        max-width: 1120px;
        margin: 0 auto;
    }

    .catalog-page h1 {
        margin-bottom: 28px;
    }

    .search-form {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 24px;
        flex-wrap: wrap;
    }

    .search-form input[type="text"] {
        width: 320px;
        padding: 10px;
        font-size: 16px;
    }

    button,
    .button-link {
        padding: 10px 16px;
        font-size: 16px;
        cursor: pointer;
        border: 1px solid #777;
        background: white;
        color: black;
        text-decoration: none;
    }

    button:hover,
    .button-link:hover {
        background: #eeeeee;
    }

    .catalog-actions {
        display: flex;
        gap: 12px;
        margin-bottom: 28px;
        flex-wrap: wrap;
    }

    .catalog-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        column-gap: 56px;
        row-gap: 24px;
    }

    .beer-card {
        display: flex;
        align-items: flex-start;
        gap: 16px;
        border-top: 1px solid #ddd;
        padding-top: 14px;
    }

    .beer-card-details {
        flex: 1;
        line-height: 1.35;
        color: #666;
        font-size: 18px;
    }

    .beer-name {
        color: #111;
        font-weight: 500;
    }

    .beer-description {
        margin-top: 6px;
        font-size: 15px;
        color: #777;
    }

    .favorite-button {
        flex: 0 0 auto;
        padding: 6px 10px;
        font-size: 14px;
        white-space: nowrap;
    }

    @media (max-width: 800px) {
        .catalog-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="catalog-page">
    <h1>Beer Catalog</h1>

    <div class="catalog-actions">
        <a class="button-link" href="host.php">
            Back to Host Dashboard
        </a>

        <a class="button-link" href="beer_selection.php">
            Choose Beers for an Event
        </a>
    </div>

    <form class="search-form" method="GET">
        <input
            type="text"
            name="search"
            placeholder="Search local beers"
            value="<?= html($search) ?>"
        >

        <button type="submit">Search</button>

        <a class="button-link" href="beer_catalog.php">
            Clear
        </a>
    </form>

    <p>
        Showing <?= count($beers) ?> beer(s)
    </p>

    <div class="catalog-grid">
        <?php foreach ($beers as $beer): ?>
            <?php
            $beerId = (string) $beer['ID'];
            $isFavorite = isset($favoriteBeerIds[$beerId]);
            ?>

            <div class="beer-card">
                <div class="beer-card-details">
                    <div class="beer-name">
                        <?= html((string) $beer['Name']) ?>
                    </div>

                    —
                    <?= html((string) ($beer['Brewery'] ?? '')) ?>,

                    <?= html((string) ($beer['Type'] ?? '')) ?>,

                    <?= $beer['ABV'] !== null
                        ? html((string) $beer['ABV']) . '% ABV'
                        : 'ABV unavailable' ?>

                    <?php if ($beer['IBU'] !== null): ?>
                        — <?= html((string) $beer['IBU']) ?> IBU
                    <?php endif; ?>

                    <?php if (($beer['Description'] ?? '') !== ''): ?>
                        <div class="beer-description">
                            <?= html((string) $beer['Description']) ?>
                        </div>
                    <?php endif; ?>
                </div>

                <form method="POST" action="favorite_beer.php">
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= html(csrfToken()) ?>"
                    >

                    <input
                        type="hidden"
                        name="beer_id"
                        value="<?= html($beerId) ?>"
                    >

                    <input
                        type="hidden"
                        name="return_search"
                        value="<?= html($search) ?>"
                    >

                    <button
                        class="favorite-button"
                        type="submit"
                    >
                        <?= $isFavorite ? '✓' : 'Favorite' ?>
                    </button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php pageEnd(); ?>
