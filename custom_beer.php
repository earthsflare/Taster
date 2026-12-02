<?php

declare(strict_types=1);

require_once __DIR__ . '/config/event-helpers.php';

$accountId = requireAccountID();

$eventId = trim((string) (
    $_GET['event_id'] ?? $_POST['event_id'] ?? ''
));

$containerId = trim((string) (
    $_GET['container_id'] ?? $_POST['container_id'] ?? ''
));

$error = '';
$name = '';
$brewery = '';
$type = '';
$abv = '';
$ibu = '';
$description = '';

if ($eventId === '' && $containerId === '') {
    exit('Missing event or container.');
}

if ($eventId !== '') {
    $event = eventForHost($pdo, $eventId, $accountId);
    requireDraft($event);
} else {
    $container = containerForHost($pdo, $containerId, $accountId);

    if (($container['EventState'] ?? '') !== 'draft') {
        exit('This event is no longer a draft.');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrfToken();

    $name = trim((string) ($_POST['name'] ?? ''));
    $brewery = trim((string) ($_POST['brewery'] ?? ''));
    $type = trim((string) ($_POST['type'] ?? ''));
    $abv = trim((string) ($_POST['abv'] ?? ''));
    $ibu = trim((string) ($_POST['ibu'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));

    if ($name === '' || $type === '') {
        $error = 'Name and type are required';
    } else {
        $beerId = bin2hex(random_bytes(16));

        $pdo->beginTransaction();

        try {
            $insertBeer = $pdo->prepare(
                'INSERT INTO BeerCatalog
                (ID, Name, Brewery, Type, ABV, IBU, Description, AccountID)
                VALUES (?, ?, ?, ?, NULLIF(?, \'\'),
                        NULLIF(?, \'\'), ?, ?)'
            );

            $insertBeer->execute([
                $beerId,
                $name,
                $brewery,
                $type,
                $abv,
                $ibu,
                $description,
                $accountId
            ]);

            if ($eventId !== '') {
                $insertSelection = $pdo->prepare(
                    'INSERT INTO ContainerBeers
                    (ContainerID, EventID, BeerID)
                    VALUES (NULL, ?, ?)'
                );

                $insertSelection->execute([$eventId, $beerId]);

                $location = 'beer_selection.php?event_id=' .
                    urlencode($eventId);
            } else {
                $insertSelection = $pdo->prepare(
                    'INSERT INTO ContainerBeers
                    (ContainerID, EventID, BeerID)
                    VALUES (?, NULL, ?)'
                );

                $insertSelection->execute([$containerId, $beerId]);

                $location = 'beer_selection.php?container_id=' .
                    urlencode($containerId);
            }

            $pdo->commit();

            redirect($location . '&saved=1');
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $error;
        }
    }
}

pageStart('Create Custom Beer');
?>

<style>
    .custom-beer-notice {
        padding: 0.75rem;
        border: 1px solid var(--gold);
        background: rgba(255, 248, 225, 0.9);
        color: var(--red);
        opacity: 1;
        transition: opacity 0.3s ease;
    }

    .custom-beer-notice.is-hidden {
        opacity: 0;
    }
</style>

<h1>Create Custom Beer</h1>

<?php if ($error !== ''): ?>
    <p class="custom-beer-notice"><?= html($error) ?></p>
<?php endif; ?>

<form method="POST" novalidate>
    <input
        type="hidden"
        name="csrf_token"
        value="<?= html(csrfToken()) ?>"
    >

    <?php if ($eventId !== ''): ?>
        <input
            type="hidden"
            name="event_id"
            value="<?= html($eventId) ?>"
        >
    <?php else: ?>
        <input
            type="hidden"
            name="container_id"
            value="<?= html($containerId) ?>"
        >
    <?php endif; ?>

    <p>
        <label>
            Name<br>
            <input type="text" name="name" required value="<?= html($name) ?>">
        </label>
    </p>

    <p>
        <label>
            Brewery<br>
            <input type="text" name="brewery" value="<?= html($brewery) ?>">
        </label>
    </p>

    <p>
        <label>
            Type<br>
            <input type="text" name="type" required value="<?= html($type) ?>">
        </label>
    </p>

    <p>
        <label>
            ABV<br>
            <input type="number" name="abv" step="0.01" min="0" value="<?= html($abv) ?>">
        </label>
    </p>

    <p>
        <label>
            IBU<br>
            <input type="number" name="ibu" step="0.01" min="0" value="<?= html($ibu) ?>">
        </label>
    </p>

    <p>
        <label>
            Description<br>
            <textarea name="description"><?= html($description) ?></textarea>
        </label>
    </p>

    <button type="submit">Create Beer</button>
</form>

<?php if ($error !== ''): ?>
<script>
    const customBeerNotice = document.querySelector('.custom-beer-notice');

    window.setTimeout(() => {
        customBeerNotice.classList.add('is-hidden');

        window.setTimeout(() => customBeerNotice.remove(), 300);
    }, 3500);
</script>
<?php endif; ?>

<?php pageEnd(); ?>
