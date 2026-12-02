<?php
declare(strict_types=1);

require_once __DIR__ . '/config/event-helpers.php';

$accountID = requireAccountID();
$eventID = (string) ($_GET['event'] ?? $_SESSION['event_id'] ?? '');

if ($eventID === '') {
    http_response_code(400);
    exit('No event was selected.');
}

$event = eventForHost($pdo, $eventID, $accountID);


/* ---------- FORM HANDLING ---------- */
$errors     = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrfToken();

    $isHost = (string) $event['HostID'] === $accountID;

    if (!$isHost) {
        http_response_code(403);
        exit('Only the event host can change the event state.');
    }

    $currentState = (string) $event['State'];
    $nextState = $currentState === 'open' ? 'closed' : 'open';

    if ($errors === []) {
        $statement = $pdo->prepare(
            'UPDATE Events
            Set State = ?
            WHERE ID = ? AND HostID = ? AND State = ?'
        );

        $statement->execute([
            $nextState,
            $eventID,
            $accountID,
            $currentState,
        ]);
        redirect('host-lobby.php');
    }
}

// Give the host the same active-event context used by reviews.php.
$_SESSION['event_id'] = (string) $event['ID'];
$_SESSION['event_code'] = (string) $event['JoinCode'];
$_SESSION['participant_id'] = (string) $event['HostID'];
unset($_SESSION['anonymous']);

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    ? 'https'
    : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost:8000';
$joinURL = $scheme . '://' . $host . '/index.php?code=' .
    rawurlencode((string) $event['JoinCode']);

pageStart('Host lobby');
?>

<h1><?= html($event['Title']) ?></h1>
<p>Event state: <strong><?= html($event['State']) ?></strong></p>
<form method="post">
    <input type="hidden" name="csrf_token" value="<?= html(csrfToken()) ?>">
    <button type="submit">
        <?= $event['State'] === 'open' ? 'Close event' : 'Open event' ?>
    </button>
</form>

<h2>Join code</h2>
<p class="join-code"><?= html($event['JoinCode']) ?></p>

<h2>Invite link</h2>
<p><a href="<?= html($joinURL) ?>"><?= html($joinURL) ?></a></p>

<h2>Host actions</h2>
<?php if ($event['State'] === 'open'): ?>
    <p><a href="reviews.php">View or submit reviews</a></p>
<?php else: ?>
    <p> This event is no longer open for new reviews.</p>
    <p><a href="reviews.php">View event reviews</a></p>
<?php endif; ?>
<p><a href="index.php">Return home</a></p>

<?php require __DIR__ . '/layout.php'; ?>

<?php pageEnd(); ?>
