<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . '/config/event-helpers.php';

$eventID = (string) ($_SESSION['event_id'] ?? '');
$participantID = (string) ($_SESSION['participant_id'] ?? '');

if ($eventID === '' || $participantID === '') {
    header('Location: index.php');
    exit;
}

// Authorize access through event participation rather than event ownership.
$stmt = $pdo->prepare(
    'SELECT e.ID, e.Title, e.Type, e.State, e.HostID, e.AnonymousReviews, p.AccountID
     FROM Events e
     JOIN Participants p ON p.EventID = e.ID
     WHERE e.ID = ? AND p.ID = ?
     LIMIT 1'
);
$stmt->execute([$eventID, $participantID]);
$event = $stmt->fetch();

if (!$event) {
    unset($_SESSION['event_id'], $_SESSION['participant_id'], $_SESSION['event_code']);
    http_response_code(403);
    exit('You are not registered for this event.');
}

/* ---------- FORM HANDLING ---------- */
$errors     = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrfToken();

    $isHost = (string) $event['HostID'] === $participantID;

    if (!$isHost) {
        http_response_code(403);
        exit('Only the event host can close this event.');
    }

    if ($event['State'] !== 'open') {
        http_response_code(409);
        exit('This event is not open.');
    }

    if ($errors === []) {
        $statement->execute([
            'closed',
            $eventID,
            $participantID,
            'open',
        ]);
        redirect('event-lobby.php');
    }
}

/* ---------- PAGE CONTENT ---------- */
ob_start();
?>

<h1><?= html($event['Title']) ?></h1>
<p>Event type: <strong><?= html($event['Type']) ?></strong></p>
<p>Event state: <strong><?= html($event['State']) ?></strong></p>

<?php if (!empty($_SESSION['anonymous'])): ?>
    <p>
        Participating as
        <strong><?= html($_SESSION['username'] ?? 'Anonymous attendee') ?></strong>
    </p>
<?php endif; ?>

<?php if ($event['State'] === 'open'): ?>
    <h2>Event actions</h2>

    <form method="post">
        <input type="hidden"
                name="csrf_token"
                value="<?= html(csrfToken()) ?>">
        <button type="submit">Close event</button>
    </form>
    <p><a href="reviews.php">View or submit beer reviews</a></p>
<?php else: ?>
    <p>This event is no longer open for new reviews.</p>
    <p><a href="reviews.php">View event reviews</a></p>
<?php endif; ?>

<p><a href="index.php">Return home</a></p>

<?php require __DIR__ . '/layout.php'; ?>

<?php pageEnd(); ?>
