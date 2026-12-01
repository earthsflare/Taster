<?php

declare(strict_types=1);

require_once __DIR__ . '/config/event-helpers.php';

$accountID = requireAccountID();
$eventID = (string) ($_GET['event'] ?? '');
$event = eventForHost($pdo, $eventID, $accountID);
requireDraft($event);

if (!in_array($event['Type'], ['festival', 'tour'], true)) {
    http_response_code(400);
    exit('This event type does not use stands or locations.');
}

$statement = $pdo->prepare(
    'SELECT bc.ID, bc.Name, bc.Type, COUNT(cb.BeerID) AS BeerCount
     FROM BeerContainer bc
     LEFT JOIN ContainerBeers cb ON cb.ContainerID = bc.ID
     WHERE bc.EventID = ?
     GROUP BY bc.ID, bc.Name, bc.Type
     ORDER BY bc.CreatedAt, bc.Name'
);
$statement->execute([$eventID]);
$containers = $statement->fetchAll();

$isFestival = $event['Type'] === 'festival';
$label = $isFestival ? 'stand' : 'location';
$labelPlural = $isFestival ? 'stands' : 'stops';
$sectionHeading = $isFestival ? 'Festival stands' : 'Tour stops';
$addLabel = $isFestival ? 'Add stand' : 'Add tour stop';
$canOpen = $containers !== [];

foreach ($containers as $container) {
    if ((int) $container['BeerCount'] === 0) {
        $canOpen = false;
        break;
    }
}

pageStart('Set up ' . $event['Title']);
?>

<style>
    .container-page {
        max-width: 1100px;
        margin: 0 auto;
    }

    .container-page h1 {
        margin-bottom: 0.5rem;
    }

    .container-intro {
        color: #666;
        margin-bottom: 1.5rem;
    }

    .section-box {
        margin: 1.5rem 0;
        padding: 1.25rem;
        border: 1px solid #ccc;
        background: #fff;
    }

    .section-box h2 {
        margin-top: 0;
    }

    .container-list {
        display: grid;
        gap: 1rem;
        margin: 1.5rem 0;
    }

    .container-card {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 1rem;
        padding: 1rem;
        border: 1px solid #ccc;
        background: #fff;
    }

    .container-card .button,
    .container-actions button,
    .container-actions a {
        display: inline-block;
        padding: 0.65rem 1rem;
        border: 1px solid #777;
        border-radius: 3px;
        background: #fff;
        color: #111;
        text-decoration: none;
        cursor: pointer;
        font-size: 1rem;
    }

    .container-card .button:hover,
    .container-actions button:hover:not(:disabled),
    .container-actions a:hover {
        background: #f2f2f2;
    }

    .container-actions button:disabled {
        cursor: not-allowed;
        opacity: 0.55;
    }

    .container-card p {
        margin: 0.35rem 0 0;
        color: #666;
    }

    .container-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 0.75rem;
        align-items: center;
        margin-top: 1.5rem;
    }

    @media (max-width: 700px) {
        .container-card {
            align-items: stretch;
            flex-direction: column;
        }

        .container-card .button,
        .container-actions a,
        .container-actions button {
            box-sizing: border-box;
            width: 100%;
            text-align: center;
        }
    }
</style>

<main class="container-page">
    <h1><?= html($event['Title']) ?></h1>

    <section class="section-box">
        <h2><?= html($sectionHeading) ?></h2>

        <?php if ($containers !== []): ?>
            <div class="container-list">
                <?php foreach ($containers as $container): ?>
                    <article class="container-card">
                        <div>
                            <strong><?= html($container['Name']) ?></strong>
                            <p><?= (int) $container['BeerCount'] ?> beer(s) selected</p>
                        </div>
                        <a
                            class="button"
                            href="edit-container-beers.php?container=<?= urlencode($container['ID']) ?>"
                        >
                            Choose beers
                        </a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="container-actions">
            <a class="button" href="create-container.php?event=<?= urlencode($eventID) ?>">
                <?= html($addLabel) ?>
            </a>

            <form method="post" action="open-event.php">
                <input type="hidden" name="csrf_token" value="<?= html(csrfToken()) ?>">
                <input type="hidden" name="event" value="<?= html($eventID) ?>">
                <button type="submit" <?= $canOpen ? '' : 'disabled' ?>>
                    Open event
                </button>
            </form>
        </div>
    </section>
</main>

<?php pageEnd(); ?>
