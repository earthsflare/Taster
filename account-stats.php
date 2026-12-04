<?php
session_start();

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/db.php';

$credentials = $auth0->getCredentials();

if (!$credentials) {
    // Not logged in yet, send through Auth0 and back here afterward
    $_SESSION['target_role'] = 'account';
    header('Location: ' . $auth0->login());
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM Accounts WHERE ID = :id");
$stmt->execute([':id' => $credentials->user['sub']]);
$userProfile = $stmt->fetch();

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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Details - Taster</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .archived-event-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1rem;
            margin-top: 1.25rem;
        }
        .archived-event-card {
            display: flex;
            flex-direction: column;
            gap: .6rem;
            padding: 1.15rem;
            color: #1e293b;
            background: linear-gradient(145deg, #ffffff, #f8fafc);
            border: 1px solid #dbeafe;
            border-radius: 12px;
            text-decoration: none;
            box-shadow: 0 4px 12px rgba(37, 99, 235, .08);
            transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease;
        }
        .archived-event-card:hover {
            transform: translateY(-3px);
            border-color: #93c5fd;
            box-shadow: 0 10px 22px rgba(37, 99, 235, .14);
        }
        .archived-event-card h3 { margin: 0; font-size: 1.08rem; }
        .archived-event-meta { color: #64748b; font-size: .9rem; }
        .archived-event-stat { color: #2563eb; font-weight: 700; }
        .archived-event-action { margin-top: auto; color: #2563eb; font-weight: 600; }
    </style>
</head>
<body>

<div class="account-container">
        <div class="header">
            <h1>Welcome, <?php echo htmlspecialchars($userProfile['DisplayName'] ?? 'User'); ?></h1>
            <p>Manage your favorite brews and past tasting events.</p>
        </div>

        <!-- Favorite Beers Section -->
        <div class="section-card">
            <h2>My Favorite Beers</h2>
            
            <div class="search-bar">
                <input type="text" id="beerSearchInput" placeholder="Search for a beer to add...">
                <button class="btn-add" onclick="addBeer()">Add</button>
            </div>

            <ul class="beer-list" id="favoriteBeersList">
            </ul>
            <div id="emptyListMessage" class="empty-state">No favorite beers added yet.</div>
        </div>

        <!-- Event Statistics Section -->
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
        
        <a href="index.php" class="nav-link">&larr; Back to Home</a>
    </div>

    <script>
        function updateEmptyState() {
            const list = document.getElementById('favoriteBeersList');
            const message = document.getElementById('emptyListMessage');
            if (list.children.length === 0) {
                message.style.display = 'block';
            } else {
                message.style.display = 'none';
            }
        }

        function addBeer() {
            const searchInput = document.getElementById('beerSearchInput');
            const beerName = searchInput.value.trim();
            
            if (beerName === "") return;

            const list = document.getElementById('favoriteBeersList');
            const li = document.createElement('li');
            li.className = 'beer-item';
            li.innerHTML = `
                <span>${beerName}</span>
                <button class="btn-delete" onclick="removeBeer(this)">Delete</button>
            `;
            
            list.appendChild(li);
            searchInput.value = ""; 
            updateEmptyState();
        }

        function removeBeer(buttonElement) {
            const listItem = buttonElement.parentElement;
            listItem.remove();
            updateEmptyState();
        }

        updateEmptyState();
    </script>
</body>
</html>
