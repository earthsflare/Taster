<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . '/config/event-helpers.php';

$accountID = requireAccountID();
$anonymousReviews = false;
$errors = [];
$title = '';
$type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrfToken();

    $title = trim((string) ($_POST['title'] ?? ''));
    $type = (string) ($_POST['type'] ?? '');
    $allowedTypes = ['small', 'festival', 'tour'];

    if ($title === '' || mb_strlen($title) > 100) {
        $errors[] = 'Enter an event title between 1 and 100 characters.';
    }

    if (!in_array($type, $allowedTypes, true)) {
        $errors[] = 'Choose an event type.';
    }

    if ($errors === []) {
        $eventID = generateID();
        $hostParticipantID = generateID();
        $hostID = $_SESSION['account_id'];

        $pdo->beginTransaction();
        try {
            $statement = $pdo->prepare(
                'INSERT INTO Events 
                    (ID, Title, Type, State,AnonymousReviews, HostID)
                 VALUES (?, ?, ?, ?, ?, NULL)'
            );
            $statement->execute([
                $eventID,
                $title,
                $type,
                'draft',
                $anonymousReviews ? 1 : 0,
            ]);

            $statement = $pdo->prepare(
                'INSERT INTO Participants (ID, EventID, AccountID)
                 VALUES (?, ?, ?)'
            );
            $statement->execute([$hostParticipantID, $eventID, $hostID]);

            $statement = $pdo->prepare(
                'UPDATE Events SET HostID = ? WHERE ID = ?'
            );
            $statement->execute([$hostID, $eventID]);
            $pdo->commit();

            $_SESSION['event_id'] = $eventID;
            $_SESSION['participant_id'] = $hostParticipantID;
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $error;
        }

        if ($type === 'small') {
            redirect('beer_selection.php?event_id=' . urlencode($eventID));
        }
        redirect('beer_selection.php?event_id=' . urlencode($eventID));
    }
}

pageStart('Create an event');
?>

<style>
    :root {
        --cream: #fff8e1;
        --cream-page: #e8d5a0;
        --cream-page-light: #efe0b0;
        --gold: #c4a135;
        --navy: #1b3a6b;
        --navy-dark: #0f2347;
        --red: #a31c2b;
    }

    body {
        background-color: var(--cream-page) !important;
        background-image: radial-gradient(ellipse at top, var(--cream-page-light) 0%, var(--cream-page) 50%, #d4b96a 100%) !important;
        background-repeat: no-repeat !important;
        background-attachment: fixed !important;
        background-size: cover !important;
        color: var(--navy) !important;
    }

    .event-form-page {
        max-width: 1100px;
        margin: 0 auto;
    }

    .event-form-page h1 {
        margin: 0 0 1.25rem;
    }

    .event-form {
        display: grid;
        row-gap: 0.7rem !important;
        column-gap: 0;
        max-width: 760px;
        margin-top: 0;
    }

    .event-form label {
        display: grid;
        gap: 0.45rem;
        margin: 0 !important;
        font-weight: 600;
    }

    .event-form input,
    .event-form select {
        box-sizing: border-box;
        width: 100%;
        padding: 0.75rem;
        border: 1px solid var(--gold);
        border-radius: 0;
        background: rgba(255, 248, 225, 0.9);
        color: var(--navy);
        font: inherit;
    }

    .event-form button {
        border: 1px solid var(--gold);
        border-radius: 3px;
        background: var(--navy);
        color: #fff;
        font-weight: 600;
    }

    .event-form button {
        justify-self: start;
        display: inline-block;
        padding: 0.65rem 1rem;
        font-size: 1rem;
        cursor: pointer;
    }

    .event-error {
        max-width: 760px;
        box-sizing: border-box;
        margin: 0 0 1rem;
        padding: 0.7rem 0.9rem;
        border: 1px solid var(--gold);
        background: rgba(255, 248, 225, 0.9);
        color: var(--red);
    }

    .event-form input.invalid,
    .event-form select.invalid {
        border: 2px solid var(--red);
    }

    @keyframes event-field-shake {
        0%, 100% { transform: translateX(0); }
        25% { transform: translateX(-6px); }
        75% { transform: translateX(6px); }
    }

    .event-form input.shake,
    .event-form select.shake {
        animation: event-field-shake 0.24s ease-in-out;
    }

    .event-form > input[type="hidden"] {
        display: none;
    }

    .event-form button {
        margin-top: 0.2rem !important;
    }
    .event-form label.anonymous-toggle {
        display: inline-flex;
        flex-directions:row;
        align-items:center;
        gap: 8px;
        width: fit-content;
        font-weight:600;
    }
    .event-form label.anonymous-toggle input[type="checkbox"] {
        width: auto;
        padding: 0;
        margin: 0;
    }

    @media (max-width: 700px) {
        .event-form-page {
            width: 100%;
        }

        .event-form button {
            width: 100%;
        }
    }
</style>

<main class="event-form-page">
    <h1>Create an event</h1>
    <?php foreach ($errors as $error): ?>
        <p class="event-error"><?= html($error) ?></p>
    <?php endforeach; ?>

    <form class="event-form" method="post" novalidate>
        <input type="hidden" name="csrf_token" value="<?= html(csrfToken()) ?>">

        <label>
            Event title
            <input
                type="text"
                name="title"
                maxlength="100"
                required
                placeholder="Enter an event title"
                value="<?= html($title) ?>"
            >
        </label>

        <label>
            Event type
            <select name="type" required>
                <option value="">Choose an event type</option>
            <option value="small" <?= $type === 'small' ? 'selected' : '' ?>>Small Gathering</option>
            <option value="festival" <?= $type === 'festival' ? 'selected' : '' ?>>Beer Festival</option>
            <option value="tour" <?= $type === 'tour' ? 'selected' : '' ?>>Beer Tour</option>
            </select>
        </label>
        <label class="anonymous-toggle">
            <input type="checkbox" name="anonymous_reviews" value="1" <? $anonymousReviews : ? 'checked' : '' ?>>
            <span>Hide reviewer names from event reviews</span>
        </label>

        <button type="submit">Create Draft Event</button>
    </form>
</main>

<script>
const eventForm = document.querySelector('.event-form');
const titleInput = eventForm.querySelector('[name="title"]');
const typeInput = eventForm.querySelector('[name="type"]');

eventForm.addEventListener('submit', event => {
    const titleMissing = titleInput.value.trim() === '';
    const typeMissing = typeInput.value === '';

    titleInput.classList.toggle('invalid', titleMissing);
    typeInput.classList.toggle('invalid', typeMissing);

    [titleInput, typeInput].forEach(input => {
        input.classList.remove('shake');
        void input.offsetWidth;
    });

    if (titleMissing) {
        titleInput.classList.add('shake');
    }

    if (typeMissing) {
        typeInput.classList.add('shake');
    }

    if (titleMissing || typeMissing) {
        event.preventDefault();
        (titleMissing ? titleInput : typeInput).focus();
    }
});
</script>

<?php pageEnd(); ?>
