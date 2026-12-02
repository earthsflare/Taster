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
$eventID = (string) ($_GET['event_id'] ?? '');

function h(mixed $value): string { return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function stars(int $rating): string { return str_repeat('&#9733;', $rating) . str_repeat('&#9734;', 5 - $rating); }
function quantityText(mixed $quantity): string { $n = (float) $quantity; return $n == floor($n) ? number_format($n, 0) : number_format($n, 2, '.', ''); }
function reviewDate(mixed $value): string { return (new DateTime((string) $value))->format('M j, Y H:i'); }

$stmt = $pdo->prepare(
    'SELECT DISTINCT e.ID, e.Title, e.Type, e.State
     FROM Events e JOIN Participants p ON p.EventID = e.ID
     WHERE e.ID = ? AND p.AccountID = ? AND e.State = "closed" LIMIT 1'
);
$stmt->execute([$eventID, $accountID]);
$event = $stmt->fetch();
if (!$event) { http_response_code(404); exit('Archived event not found or you did not participate in this event.'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'upvote') {
    $reviewID = (string) ($_POST['review_id'] ?? '');
    $stmt = $pdo->prepare('SELECT r.ID FROM Reviews r JOIN Participants p ON p.ID = r.ParticipantID WHERE r.ID = ? AND p.EventID = ?');
    $stmt->execute([$reviewID, $eventID]);
    if ($stmt->fetch()) {
        $stmt = $pdo->prepare('SELECT 1 FROM ReviewUpvotes WHERE ReviewID = ? AND AccountID = ?');
        $stmt->execute([$reviewID, $accountID]);
        if ($stmt->fetch()) $stmt = $pdo->prepare('DELETE FROM ReviewUpvotes WHERE ReviewID = ? AND AccountID = ?');
        else $stmt = $pdo->prepare('INSERT INTO ReviewUpvotes (ReviewID, AccountID) VALUES (?, ?)');
        $stmt->execute([$reviewID, $accountID]);
    }
    header('Location: archived-reviews.php?event_id=' . rawurlencode($eventID));
    exit;
}

$stmt = $pdo->prepare(
    'SELECT r.ID, r.Rating, r.Quantity, r.QuantityUnit, r.Comment, r.CreatedAt,
            b.Name AS BeerName, COUNT(DISTINCT up.AccountID) AS Upvotes,
            MAX(CASE WHEN up.AccountID = ? THEN 1 ELSE 0 END) AS HasUpvoted,
            GROUP_CONCAT(DISTINCT t.Name ORDER BY t.Name SEPARATOR ", ") AS TagNames
     FROM Reviews r JOIN Participants p ON p.ID = r.ParticipantID
     JOIN BeerCatalog b ON b.ID = r.BeerID
     LEFT JOIN ReviewUpvotes up ON up.ReviewID = r.ID
     LEFT JOIN ReviewTags rt ON rt.ReviewID = r.ID LEFT JOIN Tags t ON t.ID = rt.TagID
     WHERE p.EventID = ?
     GROUP BY r.ID, r.Rating, r.Quantity, r.QuantityUnit, r.Comment, r.CreatedAt, b.Name
     ORDER BY r.CreatedAt DESC'
);
$stmt->execute([$accountID, $eventID]);
$reviews = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($event['Title']) ?> Reviews | Taster</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 1000px; margin: 2rem auto; padding: 0 1rem; color: #202124; background: #fafafa; }
        .top-nav { display: flex; justify-content: flex-end; gap: 1rem; margin-bottom: 1.5rem; }
        .review-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.25rem; margin-top: 1rem; }
        .review-card { align-self: start; min-width: 0; padding: 1.1rem; background: #fff; border: 1px solid #d5d5d5; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,.07); }
        .review-card h3 { margin-top: 0; }.review-card p { margin: .45rem 0; }.review-card-content { overflow-wrap: anywhere; }.review-date { color: #666; font-size: .9rem; }.rating-stars { color: #d69200; white-space: nowrap; }.upvote-form { margin-top: .85rem; } button { padding: .5rem .75rem; border: 1px solid #aaa; border-radius: 6px; background: #f7f7f7; cursor: pointer; font: inherit; }.back-link { display: inline-block; margin-top: 1.5rem; color: #155eef; text-decoration: none; }
        @media (max-width: 700px) { .review-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <nav class="top-nav"><a href="account.php">My Account</a><a href="index.php">Home</a></nav>
    <h1><?= h($event['Title']) ?> Reviews</h1>
    <p>This event is archived. Reviews can be viewed but not edited.</p>
    <?php if (!$reviews): ?>
        <p>No reviews have been submitted for this event.</p>
    <?php else: ?>
        <section class="review-grid">
            <?php foreach ($reviews as $review): ?>
                <article class="review-card">
                    <div class="review-card-content">
                        <h3><?= h($review['BeerName']) ?></h3>
                        <p class="review-date">Submitted: <?= h(reviewDate($review['CreatedAt'])) ?></p>
                        <p>Rating: <span class="rating-stars"><?= stars((int) $review['Rating']) ?></span></p>
                        <p>Quantity: <?= h(quantityText($review['Quantity'])) ?> <?= h($review['QuantityUnit']) ?></p>
                        <?php if ($review['TagNames']): ?><p>Tags: <?= h($review['TagNames']) ?></p><?php endif; ?>
                        <?php if ($review['Comment']): ?><p><?= nl2br(h($review['Comment'])) ?></p><?php endif; ?>
                    </div>
                    <form method="post" class="upvote-form"><input type="hidden" name="action" value="upvote"><input type="hidden" name="review_id" value="<?= h($review['ID']) ?>"><button type="submit"><?= $review['HasUpvoted'] ? 'Remove Upvote' : 'Upvote' ?> (<?= (int) $review['Upvotes'] ?>)</button></form>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
    <a href="account.php" class="back-link">&larr; Back to Account</a>
</body>
</html>
