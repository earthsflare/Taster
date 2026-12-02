<?php

declare(strict_types=1);

require_once __DIR__ . '/config/event-helpers.php';

$accountID = requireAccountID();
$eventID = (string) ($_GET['event'] ?? $_POST['event'] ?? '');
$event = eventForHost($pdo, $eventID, $accountID);
requireDraft($event);

if (!in_array($event['Type'], ['festival', 'tour'], true)) {
    http_response_code(400);
    exit('This event type does not use stands or locations.');
}

$isFestival = $event['Type'] === 'festival';
$label = $isFestival ? 'stand' : 'tour stop';
$containerType = $isFestival ? 'stand' : 'location';
$name = '';
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrfToken();
    $name = trim((string) ($_POST['name'] ?? ''));

    if ($name === '' || mb_strlen($name) > 100) {
        $errorMessage = 'Enter a name between 1 and 100 characters.';
    } else {
        $containerID = generateID();
        $statement = $pdo->prepare(
            'INSERT INTO BeerContainer (ID, EventID, Name, Type)
             VALUES (?, ?, ?, ?)'
        );
        $statement->execute([$containerID, $eventID, $name, $containerType]);
        redirect('edit-container-beers.php?container=' . urlencode($containerID));
    }
}

pageStart('Add ' . $label);
?>

<style>
    :root {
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

    .container-form-page {
        max-width: 1100px;
        margin: 0 auto;
    }

    .container-form {
        display: grid;
        row-gap: 0.75rem !important;
        column-gap: 0;
        margin-top: 0;
        max-width: 760px;
    }

    .container-form label {
        display: grid;
        gap: 0.45rem;
        margin: 0 !important;
        font-weight: 600;
    }

    .container-form label .visually-hidden {
        position: absolute;
        width: 1px;
        height: 1px;
        padding: 0;
        margin: -1px;
        overflow: hidden;
        clip: rect(0, 0, 0, 0);
        white-space: nowrap;
        border: 0;
    }

    .container-form input {
        box-sizing: border-box;
        width: 100%;
        padding: 0.75rem;
        border: 1px solid var(--gold);
        border-radius: 0;
        background: rgba(255, 248, 225, 0.9);
        color: var(--navy);
        font: inherit;
    }

    .container-form button,
    .container-form-page .button,
    .container-error {
        display: inline-block;
        padding: 0.65rem 1rem;
        border: 1px solid var(--gold);
        border-radius: 3px;
        background: var(--navy);
        color: #fff;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        font-size: 1rem;
    }

    .container-form-page .button {
        background: transparent;
        color: var(--navy);
    }

    .container-form-page .button:hover {
        background: var(--navy);
        color: #fff;
    }

    .container-form button {
        justify-self: start;
        width: 360px;
        max-width: 100%;
        box-sizing: border-box;
    }

    .container-form .action-row {
        display: flex;
        gap: 0.75rem;
        margin-top: 0.5rem;
    }

    .container-form .action-row .button {
        width: 360px;
        max-width: 100%;
        box-sizing: border-box;
        text-align: center;
    }

    .container-error {
        max-width: 760px;
        box-sizing: border-box;
        margin: 0 0 1rem;
        padding: 0.7rem 0.9rem;
    }

    .container-form input.invalid {
        border: 2px solid var(--red);
    }

    @keyframes container-field-shake {
        0%, 100% { transform: translateX(0); }
        25% { transform: translateX(-6px); }
        75% { transform: translateX(6px); }
    }

    .container-form input.shake {
        animation: container-field-shake 0.24s ease-in-out;
    }

    .container-form > input[type="hidden"] {
        display: none;
    }

    @media (max-width: 700px) {
        .container-form-page {
            width: 100%;
        }

        .container-form .action-row {
            flex-direction: column;
        }

        .container-form button,
        .container-form .action-row .button {
            width: 100%;
        }
    }
</style>

<main class="container-form-page">
<h1>Add a <?= $isFestival ? 'Stand' : 'Tour Stop' ?></h1>

    <?php if ($errorMessage !== ''): ?>
        <p class="container-error"><?= html($errorMessage) ?></p>
    <?php endif; ?>

    <form class="container-form" method="post" novalidate>
        <input type="hidden" name="csrf_token" value="<?= html(csrfToken()) ?>">
        <input type="hidden" name="event" value="<?= html($eventID) ?>">

        <label>
            <span class="visually-hidden">
                <?= ucfirst(html($label)) ?> name
            </span>
            <input
                type="text"
                name="name"
                maxlength="100"
                required
                placeholder="Enter the <?= html($label) ?>'s name"
                value="<?= html($name) ?>"
            >
        </label>

        <div class="action-row">
            <button type="submit">Create and Choose Beers</button>
            <a class="button" href="edit-containers.php?event=<?= urlencode($eventID) ?>">
                Back to <?= $isFestival ? 'Festival Stands' : 'Tour Stops' ?>
            </a>
        </div>
    </form>
</main>

<script>
const containerForm = document.querySelector('.container-form');
const containerName = containerForm.querySelector('[name="name"]');

containerForm.addEventListener('submit', event => {
    const missing = containerName.value.trim() === '';
    containerName.classList.toggle('invalid', missing);

    containerName.classList.remove('shake');
    void containerName.offsetWidth;

    if (missing) {
        containerName.classList.add('shake');
    }

    if (missing) {
        event.preventDefault();
        containerName.focus();
    }
});
</script>

<?php pageEnd(); ?>
