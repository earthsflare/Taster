<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/db.php';

$credentials = $auth0->getCredentials();

if (!$credentials) {
    $_SESSION['target_role'] = 'account';
    header('Location: ' . $auth0->login());
    exit;
}

$accountID = (string) $credentials->user['sub'];

$archivedEventsStatement = $pdo->prepare(
    "SELECT e.ID, e.Title, e.Type, e.State, e.CreatedAt,
            COUNT(DISTINCT r.ID) AS review_count
     FROM Events e
     INNER JOIN Participants event_participant
         ON event_participant.EventID = e.ID
     LEFT JOIN Participants review_participant
         ON review_participant.EventID = e.ID
     LEFT JOIN Reviews r
         ON r.ParticipantID = review_participant.ID
     WHERE event_participant.AccountID = :account_id
       AND LOWER(e.State) IN ('open', 'ongoing', 'archived')
     GROUP BY e.ID, e.Title, e.Type, e.State, e.CreatedAt
     ORDER BY e.CreatedAt DESC, e.Title ASC"
);
$archivedEventsStatement->execute([':account_id' => $credentials->user['sub']]);
$archivedEvents = $archivedEventsStatement->fetchAll();

function h(mixed $value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

$message = '';
$messageIsError = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'add_favorite') {
        $beerName = trim((string) ($_POST['beer_name'] ?? ''));

        if ($beerName === '') {
            $message = 'Please choose a beer.';
            $messageIsError = true;
        } else {
            $stmt = $pdo->prepare(
                'SELECT ID
                 FROM BeerCatalog
                 WHERE Name = ?
                 LIMIT 1'
            );
            $stmt->execute([$beerName]);
            $beer = $stmt->fetch();

            if (!$beer) {
                $message = 'That beer was not found in the beer catalog.';
                $messageIsError = true;
            } else {
                $stmt = $pdo->prepare(
                    'SELECT 1
                     FROM FavoriteBeers
                     WHERE BeerID = ? AND AccountID = ?'
                );
                $stmt->execute([$beer['ID'], $accountID]);

                if ($stmt->fetch()) {
                    $message = 'That beer is already in your favorites.';
                    $messageIsError = true;
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO FavoriteBeers (BeerID, AccountID)
                         VALUES (?, ?)'
                    );
                    $stmt->execute([$beer['ID'], $accountID]);

                    $message = 'Favorite beer added successfully.';
                }
            }
        }
    }

    if ($action === 'delete_favorite') {
        $beerID = (string) ($_POST['beer_id'] ?? '');

        $stmt = $pdo->prepare(
            'DELETE FROM FavoriteBeers
             WHERE BeerID = ? AND AccountID = ?'
        );
        $stmt->execute([$beerID, $accountID]);

        header('Location: account.php');
        exit;
    }
}

$stmt = $pdo->prepare(
    'SELECT *
     FROM Accounts
     WHERE ID = ?'
);
$stmt->execute([$accountID]);
$userProfile = $stmt->fetch();

$stmt = $pdo->query(
    'SELECT ID, Name, Brewery, Type
     FROM BeerCatalog
     ORDER BY Name'
);
$beerCatalog = $stmt->fetchAll();

$stmt = $pdo->prepare(
    'SELECT b.ID, b.Name, b.Brewery, b.Type
     FROM FavoriteBeers f
     JOIN BeerCatalog b ON b.ID = f.BeerID
     WHERE f.AccountID = ?
     ORDER BY b.Name'
);
$stmt->execute([$accountID]);
$favoriteBeers = $stmt->fetchAll();

$stmt = $pdo->prepare(
    'SELECT DISTINCT e.ID, e.Title, e.Type, e.CreatedAt
     FROM Events e
     JOIN Participants p ON p.EventID = e.ID
     WHERE p.AccountID = ?
       AND e.State = "closed"
     ORDER BY e.CreatedAt DESC'
);
$stmt->execute([$accountID]);
$archivedEvents = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Account Details - Taster</title>

    <style>
        body {
            font-family: system-ui, sans-serif;
            max-width: 1000px;
            margin: 2rem auto;
            padding: 0 1rem;
            color: #202124;
            background: #fafafa;
        }

        .header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .section-card {
            background: #fff;
            border-radius: 12px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 12px rgba(0, 0, 0, .08);
        }

        .search-bar {
            display: flex;
            gap: .75rem;
        }

        .search-bar input {
            flex: 1;
            padding: .65rem;
            border: 1px solid #bbb;
            border-radius: 6px;
            font: inherit;
        }

        button,
        .button-link {
            padding: .6rem .9rem;
            border: 1px solid #aaa;
            border-radius: 6px;
            background: #f7f7f7;
            cursor: pointer;
            font: inherit;
            text-decoration: none;
            color: #202124;
        }

        .btn-add {
            color: #fff;
            background: #2563eb;
            border-color: #2563eb;
        }

        .delete-button {
            color: #a40000;
            border-color: #d3a4a4;
            background: #fff5f5;
        }

        .message {
            color: #075f20;
            font-weight: bold;
        }

        .error {
            color: #a40000;
            font-weight: bold;
        }

        .empty-state {
            color: #666;
            font-style: italic;
        }

        .beer-list {
            padding: 0;
            list-style: none;
        }

        .beer-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: .75rem 0;
            border-bottom: 1px solid #ddd;
        }

        .beer-details {
            display: flex;
            flex-direction: column;
            gap: .2rem;
        }

        .beer-details small {
            color: #666;
        }

        .event-list {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1rem;
        }

        .event-card {
            border: 1px solid #d5d5d5;
            border-radius: 10px;
            padding: 1rem;
            background: #fff;
        }

        .event-card h3 {
            margin-top: 0;
        }

        .event-card p {
            color: #666;
        }

        .view-button {
            display: inline-block;
            color: #174ea6;
            border-color: #9db9e8;
            background: #f4f7ff;
        }

        .nav-link {
            display: inline-block;
            margin-top: 1rem;
            color: #155eef;
            text-decoration: none;
        }

        @media (max-width: 700px) {
            .event-list {
                grid-template-columns: 1fr;
            }

            .search-bar {
                flex-direction: column;
            }

            .beer-item {
                gap: 1rem;
                align-items: flex-start;
            }
        }
    </style>
</head>

<body>
    <div class="header">
        <h1>
            Welcome,
            <?= h($userProfile['DisplayName'] ?? 'User') ?>
        </h1>

        <p>Manage your favorite brews and past tasting events.</p>
    </div>

    <?php if ($message): ?>
        <p class="<?= $messageIsError ? 'error' : 'message' ?>">
            <?= h($message) ?>
        </p>
    <?php endif; ?>

    <div class="section-card">
        <h2>My Favorite Beers</h2>

        <form method="post" class="search-bar">
            <input
                type="hidden"
                name="action"
                value="add_favorite"
            >

            <input
                type="text"
                name="beer_name"
                list="beer-options"
                placeholder="Search for a beer to add..."
                autocomplete="off"
                required
            >

            <datalist id="beer-options">
                <?php foreach ($beerCatalog as $beer): ?>
                    <option value="<?= h($beer['Name']) ?>">
                        <?= h($beer['Brewery'] ?? '') ?>
                    </option>
                <?php endforeach; ?>
            </datalist>

            <button type="submit" class="btn-add">
                Add
            </button>
        </form>

        <?php if (!$favoriteBeers): ?>
            <p class="empty-state">
                No favorite beers added yet.
            </p>
        <?php else: ?>
            <ul class="beer-list">
                <?php foreach ($favoriteBeers as $beer): ?>
                    <li class="beer-item">
                        <span class="beer-details">
                            <strong><?= h($beer['Name']) ?></strong>

                            <small>
                                <?= h($beer['Brewery'] ?? '') ?>
                                <?= $beer['Type']
                                    ? ' · ' . h($beer['Type'])
                                    : '' ?>
                            </small>
                        </span>

                        <form
                            method="post"
                            onsubmit="return confirm(
                                'Remove this beer from your favorites?'
                            );"
                        >
                            <input
                                type="hidden"
                                name="action"
                                value="delete_favorite"
                            >

                            <input
                                type="hidden"
                                name="beer_id"
                                value="<?= h($beer['ID']) ?>"
                            >

                            <button
                                type="submit"
                                class="delete-button"
                            >
                                Delete
                            </button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

    <div class="section-card">
        <h2>Event Statistics</h2>
        <?php if ($archivedEvents === []): ?>
            <p class="empty-state">No active or past events found.</p>
        <?php else: ?>
            <p class="empty-state">Select an event to view its current ratings and beer results.</p>
            <div class="archived-event-grid">
                <?php foreach ($archivedEvents as $event): ?>
                    <a class="archived-event-card" href="stats.php?event=<?= urlencode((string) $event['ID']) ?>">
                        <h3><?= htmlspecialchars((string) $event['Title'], ENT_QUOTES, 'UTF-8') ?></h3>
                        <span class="archived-event-meta">
                            <?= htmlspecialchars((string) $event['Type'], ENT_QUOTES, 'UTF-8') ?>
                            &middot;
                            <?= htmlspecialchars((string) $event['State'], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                        <span class="archived-event-meta">
                            <?= htmlspecialchars((string) $event['CreatedAt'], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                        <span class="archived-event-stat">
                            <?= (int) $event['review_count'] ?> review<?= (int) $event['review_count'] === 1 ? '' : 's' ?>
                        </span>
                        <span class="archived-event-action">View event stats &rarr;</span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="section-card">
        <h2>Archived Events</h2>

        <?php if (!$archivedEvents): ?>
            <p class="empty-state">
                No past events found.
            </p>
        <?php else: ?>
            <div class="event-list">
                <?php foreach ($archivedEvents as $archivedEvent): ?>
                    <article class="event-card">
                        <h3><?= h($archivedEvent['Title']) ?></h3>

                        <p><?= h($archivedEvent['Type']) ?></p>

                        <a
                            class="button-link view-button"
                            href="archived-reviews.php?event_id=<?= h($archivedEvent['ID']) ?>"
                        >
                            View Event Reviews
                        </a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <a href="index.php" class="nav-link">
        &larr; Back to Home
    </a>
</body>
</html>

<?php require __DIR__ . '/layout.php'; ?>
<?php pageEnd(); ?>
