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

function h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$stmt = $pdo->prepare('SELECT * FROM Accounts WHERE ID = ?');
$stmt->execute([$accountID]);
$userProfile = $stmt->fetch();

$stmt = $pdo->prepare(
    'SELECT DISTINCT e.ID, e.Title, e.Type, e.CreatedAt
     FROM Events e JOIN Participants p ON p.EventID = e.ID
     WHERE p.AccountID = ? AND e.State = "closed"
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
        body { font-family: system-ui, sans-serif; max-width: 1000px; margin: 2rem auto; padding: 0 1rem; color: #202124; background: #fafafa; }
        .header { text-align: center; margin-bottom: 2rem; }
        .section-card { background: #fff; border-radius: 12px; padding: 2rem; margin-bottom: 2rem; box-shadow: 0 2px 12px rgba(0,0,0,.08); }
        .search-bar { display: flex; gap: .75rem; }
        .search-bar input { flex: 1; padding: .65rem; border: 1px solid #bbb; border-radius: 6px; font: inherit; }
        button, .button-link { padding: .6rem .9rem; border: 1px solid #aaa; border-radius: 6px; background: #f7f7f7; cursor: pointer; font: inherit; text-decoration: none; color: #202124; }
        .btn-add { color: #fff; background: #2563eb; border-color: #2563eb; }
        .empty-state { color: #666; font-style: italic; }
        .beer-list { padding: 0; list-style: none; }
        .beer-item { display: flex; justify-content: space-between; padding: .75rem 0; border-bottom: 1px solid #ddd; }
        .event-list { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; }
        .event-card { border: 1px solid #d5d5d5; border-radius: 10px; padding: 1rem; background: #fff; }
        .event-card h3 { margin-top: 0; }
        .event-card p { color: #666; }
        .view-button { display: inline-block; color: #174ea6; border-color: #9db9e8; background: #f4f7ff; }
        .nav-link { display: inline-block; margin-top: 1rem; color: #155eef; text-decoration: none; }
        @media (max-width: 700px) { .event-list { grid-template-columns: 1fr; } .search-bar { flex-direction: column; } }
    </style>
</head>
<body>
    <div class="header">
        <h1>Welcome, <?= h($userProfile['DisplayName'] ?? 'User') ?></h1>
        <p>Manage your favorite brews and past tasting events.</p>
    </div>

    <div class="section-card">
        <h2>My Favorite Beers</h2>
        <div class="search-bar"><input type="text" id="beerSearchInput" placeholder="Search for a beer to add..."><button class="btn-add" onclick="addBeer()">Add</button></div>
        <ul class="beer-list" id="favoriteBeersList"></ul>
        <div id="emptyListMessage" class="empty-state">No favorite beers added yet.</div>
    </div>

    <div class="section-card">
        <h2>Archived Events</h2>
        <?php if (!$archivedEvents): ?>
            <p class="empty-state">No past events found.</p>
        <?php else: ?>
            <div class="event-list">
                <?php foreach ($archivedEvents as $archivedEvent): ?>
                    <article class="event-card">
                        <h3><?= h($archivedEvent['Title']) ?></h3>
                        <p><?= h($archivedEvent['Type']) ?></p>
                        <a class="button-link view-button" href="archived-reviews.php?event_id=<?= h($archivedEvent['ID']) ?>">View Event Reviews</a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <a href="index.php" class="nav-link">&larr; Back to Home</a>
    <script>
        function updateEmptyState() { const list = document.getElementById('favoriteBeersList'); document.getElementById('emptyListMessage').style.display = list.children.length === 0 ? 'block' : 'none'; }
        function addBeer() { const input = document.getElementById('beerSearchInput'); const name = input.value.trim(); if (!name) return; const item = document.createElement('li'); item.className = 'beer-item'; item.innerHTML = `<span>${name}</span><button onclick="removeBeer(this)">Delete</button>`; document.getElementById('favoriteBeersList').appendChild(item); input.value = ''; updateEmptyState(); }
        function removeBeer(button) { button.parentElement.remove(); updateEmptyState(); }
        updateEmptyState();
    </script>
</body>
</html>
