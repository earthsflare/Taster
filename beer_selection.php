<?php



declare(strict_types=1);



require_once __DIR__ . '/config/event-helpers.php';



if (session_status() !== PHP_SESSION_ACTIVE) {

    session_start();

}



$accountID = requireAccountID();



$eventID = trim((string) (

    $_POST['event_id']

    ?? $_GET['event_id']

    ?? ''

));



$containerID = trim((string) (

    $_POST['container_id']

    ?? $_GET['container_id']

    ?? ''

));



if (($eventID === '') === ($containerID === '')) {

    http_response_code(400);

    exit('Provide either an event ID or a container ID.');

}



if ($eventID !== '') {

    $event = eventForHost($pdo, $eventID, $accountID);

    requireDraft($event);



    if (($event['Type'] ?? '') !== 'small') {

        redirect(

            'edit-containers.php?event=' .

            urlencode($eventID)

        );

    }



    $pageHeading = (string) $event['Title'];

    $backURL = 'create-event.php';

} else {

    $container = containerForHost(

        $pdo,

        $containerID,

        $accountID

    );



    if (($container['EventState'] ?? '') !== 'draft') {

        http_response_code(409);

        exit('This event is no longer a draft.');

    }



    $pageHeading = 'Choose beers for ' .

        (string) $container['Name'];



    $backURL = 'edit-containers.php?event=' .

        urlencode((string) $container['EventID']);

    $backLabel = ($container['EventType'] ?? '') === 'festival'
        ? 'Back to Festival Stands'
        : 'Back to Tour Stops';

}

if ($eventID !== '') {
    $backLabel = 'Back to Event Setup';
}



$selfURL = $eventID !== ''
    ? 'beer_selection.php?event_id=' . urlencode($eventID)
    : 'beer_selection.php?container_id=' . urlencode($containerID);

$message = '';
$error = '';

$status = (string) ($_GET['status'] ?? '');
if ($status === 'saved') {
    $message = 'Beer list saved';
} elseif ($status === 'cleared') {
    $message = 'Beer list cleared';
} elseif ($status === 'removed') {
    $message = 'Beer(s) removed';
}



if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    requireValidCsrfToken();



    if (isset($_POST['remove_selected'])) {

        $removeBeerIDs = $_POST['remove_beer_ids'] ?? [];



        if (!is_array($removeBeerIDs)) {

            $removeBeerIDs = [];

        }



        $removeBeerIDs = array_values(array_unique(array_filter(

            array_map('strval', $removeBeerIDs),

            static fn(string $id): bool => $id !== ''

        )));



        if ($removeBeerIDs === []) {

            $error = 'Select at least one beer to remove.';

        } else {

            $placeholders = implode(

                ',',

                array_fill(0, count($removeBeerIDs), '?')

            );



            if ($eventID !== '') {

                $statement = $pdo->prepare(

                    "DELETE FROM ContainerBeers

                     WHERE EventID = ?

                     AND ContainerID IS NULL

                     AND BeerID IN ($placeholders)"

                );



                $statement->execute([

                    $eventID,

                    ...$removeBeerIDs

                ]);

            } else {

                $statement = $pdo->prepare(

                    "DELETE FROM ContainerBeers

                     WHERE ContainerID = ?

                     AND EventID IS NULL

                     AND BeerID IN ($placeholders)"

                );



                $statement->execute([

                    $containerID,

                    ...$removeBeerIDs

                ]);

            }



            redirect($selfURL . '&status=removed');

        }

    } elseif (isset($_POST['clear_list'])) {

        if ($eventID !== '') {

            $statement = $pdo->prepare(

                'DELETE FROM ContainerBeers

                 WHERE EventID = ?

                 AND ContainerID IS NULL'

            );



            $statement->execute([$eventID]);

        } else {

            $statement = $pdo->prepare(

                'DELETE FROM ContainerBeers

                 WHERE ContainerID = ?

                 AND EventID IS NULL'

            );



            $statement->execute([$containerID]);

        }



        $message = 'Beer list cleared';

    } else {

        $beerIDs = $_POST['beer_ids'] ?? [];



        if (!is_array($beerIDs)) {

            $beerIDs = [];

        }



        $beerIDs = array_values(array_unique(array_filter(

            array_map('strval', $beerIDs),

            static fn(string $id): bool => $id !== ''

        )));



        if ($beerIDs === []) {

            $error = 'Select at least one beer';

        } else {

            $pdo->beginTransaction();



            try {

                if ($eventID !== '') {

                    $delete = $pdo->prepare(

                        'DELETE FROM ContainerBeers

                         WHERE EventID = ?

                         AND ContainerID IS NULL'

                    );



                    $delete->execute([$eventID]);



                    $insert = $pdo->prepare(

                        'INSERT INTO ContainerBeers

                         (ContainerID, EventID, BeerID)

                         VALUES (NULL, ?, ?)'

                    );

                } else {

                    $delete = $pdo->prepare(

                        'DELETE FROM ContainerBeers

                         WHERE ContainerID = ?

                         AND EventID IS NULL'

                    );



                    $delete->execute([$containerID]);



                    $insert = $pdo->prepare(

                        'INSERT INTO ContainerBeers

                         (ContainerID, EventID, BeerID)

                         VALUES (?, NULL, ?)'

                    );

                }



                $validBeer = $pdo->prepare(

                    'SELECT ID

                     FROM BeerCatalog

                     WHERE ID = ?'

                );



                foreach ($beerIDs as $beerID) {

                    $validBeer->execute([$beerID]);



                    if ($validBeer->fetchColumn() === false) {

                        continue;

                    }



                    if ($eventID !== '') {

                        $insert->execute([

                            $eventID,

                            $beerID

                        ]);

                    } else {

                        $insert->execute([

                            $containerID,

                            $beerID

                        ]);

                    }

                }



                $pdo->commit();

                $message = 'Beer list saved';

            } catch (Throwable $exception) {

                if ($pdo->inTransaction()) {

                    $pdo->rollBack();

                }



                $error = 'The beer list could not be saved.';

            }

        }

    }

}



if ($eventID !== '') {

    $selectedStatement = $pdo->prepare(

        'SELECT b.ID, b.Name, b.Brewery, b.Type, b.ABV

         FROM ContainerBeers cb

         JOIN BeerCatalog b ON b.ID = cb.BeerID

         WHERE cb.EventID = ?

         AND cb.ContainerID IS NULL

         ORDER BY b.Name'

    );



    $selectedStatement->execute([$eventID]);

} else {

    $selectedStatement = $pdo->prepare(

        'SELECT b.ID, b.Name, b.Brewery, b.Type, b.ABV

         FROM ContainerBeers cb

         JOIN BeerCatalog b ON b.ID = cb.BeerID

         WHERE cb.ContainerID = ?

         AND cb.EventID IS NULL

         ORDER BY b.Name'

    );



    $selectedStatement->execute([$containerID]);

}



$selectedBeers = $selectedStatement->fetchAll();



$favoriteStatement = $pdo->prepare(

    'SELECT BeerID

     FROM FavoriteBeers

     WHERE AccountID = ?'

);



$favoriteStatement->execute([$accountID]);



$favoriteBeerIDs = array_map(

    'strval',

    $favoriteStatement->fetchAll(PDO::FETCH_COLUMN)

);



$openEventAllowed = count($selectedBeers) > 0;



function selectionHTML($value): string

{

    return htmlspecialchars(

        (string) ($value ?? ''),

        ENT_QUOTES | ENT_SUBSTITUTE,

        'UTF-8'

    );

}



pageStart($pageHeading);

?>



<style>
    :root {
        --cream-page: #e8d5a0;
        --cream-page-light: #efe0b0;
        --cream: #fff8e1;
        --gold: #c4a135;
        --navy: #1b3a6b;
        --navy-dark: #0f2347;
        --red: #a31c2b;
        --muted: #6b6250;
    }

    body {
        background-color: var(--cream-page) !important;
        background-image: radial-gradient(ellipse at top, var(--cream-page-light) 0%, var(--cream-page) 50%, #d4b96a 100%) !important;
        color: var(--navy) !important;
    }

    .selection-page {

        max-width: 1100px;

        margin: 0 auto;

    }



    .selection-actions {

        display: flex;

        justify-content: space-between;

        align-items: center;

        gap: 1rem;

        margin: 1.5rem 0;

        flex-wrap: wrap;

    }



    .action-group,

    .save-bar {

        display: flex;

        gap: 0.75rem;

        flex-wrap: wrap;

    }



    .box-link,

    button {

        display: inline-block;

        padding: 0.65rem 1rem;

        border: 1px solid var(--gold);

        border-radius: 3px;

        background: var(--navy);

        color: #fff;

        text-decoration: none;

        cursor: pointer;

        font-size: 1rem;

    }



    .box-link:hover,

    button:hover:not(:disabled) {

        background: var(--navy-dark);

        color: #111;

    }



    .box-link {
        background: transparent;
        color: var(--navy);
    }

    .custom-beer-link {
        background: var(--navy);
        color: #fff;
    }

    .clear-list-button {
        background: transparent;
        color: var(--red);
        border-color: var(--red);
    }

    .box-link:hover {
        background: var(--navy-dark);
        color: #fff;
    }

    .clear-list-button:hover:not(:disabled) {
        background: var(--red);
        color: #fff;
    }

    button:disabled {

        cursor: not-allowed;

        opacity: 0.55;

    }



    .section-box {

        border: 1px solid var(--gold);

        padding: 1.25rem;

        margin: 1.5rem 0;

        background: rgba(255, 248, 225, 0.9);


    }



    .section-box h2,

    .section-box h3 {

        margin-top: 0;

    }

    #custom-section,
    #catalog-section {
        margin-top: 1.5rem;
    }



    .search-form {

        display: flex;

        align-items: center;

        gap: 0.75rem;

        flex-wrap: wrap;

    }



    .search-form input {

        box-sizing: border-box;

        width: min(600px, 100%);

        padding: 0.7rem;

        border: 1px solid var(--gold);

        background: rgba(255, 248, 225, 0.9);

        color: var(--navy);

        font-size: 1rem;

    }



    .save-bar {

        margin: 0.75rem 0 0;

    }



    .beer-grid {

        display: grid;

        grid-template-columns: repeat(2, minmax(0, 1fr));

        gap: 1rem 2rem;

    }



    .beer-item {

        display: grid;

        grid-template-columns: 25px 1fr auto;

        gap: 0.75rem;

        align-items: start;

        padding: 0.8rem 0;

        border-bottom: 1px solid rgba(196, 161, 53, 0.45);

    }



    #custom-results .beer-item {

        border-bottom: none;

    }



    .selected-beer-item {

        display: grid;

        grid-template-columns: 25px 1fr;

        gap: 0.75rem;

        align-items: start;

        padding: 0.8rem 0;

    }



    .beer-item input[type="checkbox"],

    .selected-beer-item input[type="checkbox"] {

        width: 18px;

        height: 18px;

        margin-top: 0.25rem;

    }



    .beer-name {

        color: var(--navy);

        font-weight: 700;

    }



    .beer-meta {

        color: var(--muted);

        line-height: 1.45;

    }



    .favorite-button {

        white-space: nowrap;

    }



    .notice,

    .error {

        padding: 0.75rem;

        border: 1px solid var(--gold);

        background: rgba(255, 248, 225, 0.9);

        opacity: 1;

        transition: opacity 0.3s ease;

    }

    .notice-hidden {

        opacity: 0;

    }

    @keyframes beer-save-shake {
        0%, 100% { transform: translateX(0); }
        25% { transform: translateX(-6px); }
        75% { transform: translateX(6px); }
    }

    .save-bar .save-invalid {
        animation: beer-save-shake 0.24s ease-in-out;
    }



    #custom-results,

    #api-results {

        margin-top: 1rem;

    }



    #load-more-button {

        display: block;

        margin: 1.25rem auto 0;

    }

    #load-more-button[hidden] {
        display: none !important;
    }



    .loading-spinner {

        display: inline-block;

        width: 14px;

        height: 14px;

        margin-right: 8px;

        border: 2px solid #999;

        border-top-color: transparent;

        border-radius: 50%;

        vertical-align: -2px;

        animation: beer-spinner 0.7s linear infinite;

    }



    @keyframes beer-spinner {

        to {

            transform: rotate(360deg);

        }

    }



    @media (max-width: 700px) {

        .selection-page {

            width: 100%;

        }



        .beer-grid {

            grid-template-columns: 1fr;

        }



        .selection-actions {
            align-items: stretch;
            flex-direction: column;
            gap: 0.75rem;
        }

        .action-group {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.5rem;
        }

        .action-group .box-link {
            display: flex;
            align-items: center;
            justify-content: center;
            width: auto;
            margin: 0;
            text-align: center;
        }

        .selection-actions > form {
            width: 100%;
        }

        .selection-actions > form button {
            width: 100%;
            margin: 0;
        }

        .search-form {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            align-items: center;
            gap: 0.6rem;
        }

        .search-form input {
            grid-column: 1 / -1;
            width: 100%;
        }

        .search-form .favorites-filter {
            display: flex;
            align-items: center;
            gap: 0.35rem;
            margin: 0;
            white-space: nowrap;
        }

        .search-form .favorites-filter input {
            width: 18px;
            margin: 0;
        }

        .search-form > button {
            width: auto;
            margin: 0;
        }

        .save-bar {
            display: flex;
            flex-direction: row;
            align-items: stretch;
            gap: 0.5rem;
        }

        .save-bar button {
            width: auto;
            flex: 1 1 0;
            margin: 0;
        }



        .beer-item {
            grid-template-columns: 22px minmax(0, 1fr) auto;
            gap: 0.5rem;
            padding: 0.65rem 0;

        }



        .favorite-button {
            padding: 0.4rem 0.55rem;
            font-size: 0.85rem;
            align-self: start;

        }

    }

</style>



<div class="selection-page">

    <h1><?= selectionHTML($pageHeading) ?></h1>



    <div class="selection-actions">

        <div class="action-group">

            <a

                class="box-link back-link"

                href="<?= selectionHTML($backURL) ?>"

            >

                <?= selectionHTML($backLabel) ?>

            </a>



            <a

                class="box-link custom-beer-link"

                href="custom_beer.php?<?= $eventID !== ''

                    ? 'event_id=' . urlencode($eventID)

                    : 'container_id=' . urlencode($containerID) ?>"

            >

                Create Custom Beer

            </a>

        </div>



        <?php if ($eventID !== ''): ?>

            <form method="POST" action="open-event.php">

                <input

                    type="hidden"

                    name="event"

                    value="<?= selectionHTML($eventID) ?>"

                >



                <input

                    type="hidden"

                    name="csrf_token"

                    value="<?= selectionHTML(csrfToken()) ?>"

                >



                <button

                    type="submit"

                    <?= $openEventAllowed ? '' : 'disabled' ?>

                >

                    Open Event

                </button>

            </form>

        <?php endif; ?>

    </div>



    <?php if ($message !== ''): ?>

        <p class="notice"><?= selectionHTML($message) ?></p>

    <?php endif; ?>



    <?php if ($error !== ''): ?>

        <p class="error"><?= selectionHTML($error) ?></p>

    <?php endif; ?>



    <?php if ($selectedBeers !== []): ?>

        <section class="section-box">

            <h2>Selected Beers</h2>



            <form method="POST">

                <input

                    type="hidden"

                    name="csrf_token"

                    value="<?= selectionHTML(csrfToken()) ?>"

                >



                <?php if ($eventID !== ''): ?>

                    <input

                        type="hidden"

                        name="event_id"

                        value="<?= selectionHTML($eventID) ?>"

                    >

                <?php else: ?>

                    <input

                        type="hidden"

                        name="container_id"

                        value="<?= selectionHTML($containerID) ?>"

                    >

                <?php endif; ?>



                <div class="beer-grid">

                    <?php foreach ($selectedBeers as $beer): ?>

                        <label class="selected-beer-item">

                            <input

                                type="checkbox"

                                name="remove_beer_ids[]"

                                value="<?= selectionHTML($beer['ID']) ?>"

                            >



                            <span>

                                <span class="beer-name">

                                    <?= selectionHTML($beer['Name']) ?>

                                </span>



                                <span class="beer-meta">

                                    <?= selectionHTML($beer['Brewery']) ?><br>

                                    <?= selectionHTML($beer['Type']) ?><br>

                                    <?= $beer['ABV'] !== null

                                        ? selectionHTML($beer['ABV']) . '% ABV'

                                        : 'ABV unavailable' ?>

                                </span>

                            </span>

                        </label>

                    <?php endforeach; ?>

                </div>



                <button

                    type="submit"

                    name="remove_selected"

                    value="1"

                    class="remove-selected-button"

                >

                    Remove Selected Beers

                </button>

            </form>

        </section>

    <?php endif; ?>



    <section class="section-box">

        <h2>Search Catalog.beer</h2>



        <form id="catalog-search-form" class="search-form">

            <input

                id="catalog-search-input"

                type="text"

        placeholder="Search for a beer"

            >




            <label class="favorites-filter">
                <input
                    id="favorites-only"
                    type="checkbox"
                >
                Favorites only
            </label>

            <button type="submit">Search</button>

        </form>



        <form id="beer-selection-form" method="post">

            <input

                type="hidden"

                name="csrf_token"

                value="<?= selectionHTML(csrfToken()) ?>"

            >



            <?php if ($eventID !== ''): ?>

                <input

                    type="hidden"

                    name="event_id"

                    value="<?= selectionHTML($eventID) ?>"

                >

            <?php else: ?>

                <input

                    type="hidden"

                    name="container_id"

                    value="<?= selectionHTML($containerID) ?>"

                >

            <?php endif; ?>



            <div class="save-bar">

                <button
                    type="submit"
                    class="<?= $error === 'Select at least one beer' ? 'save-invalid' : '' ?>"
                >

                    Save Beer List

                </button>



                <button

                    type="submit"

                    name="clear_list"

                    value="1"

                    class="clear-list-button"

                    onclick="return confirm('Clear all selected beers?');"

                >

                    Clear Beer List

                </button>

            </div>



            <section id="custom-section" hidden>

                <h3>Your Custom Beers</h3>

                <div id="custom-results" class="beer-grid"></div>

            </section>



            <section id="catalog-section" hidden>

                <h3>Catalog.beer Results</h3>



                <div id="api-results" class="beer-grid"></div>



                <button

                    type="button"

                    id="load-more-button"

                    hidden

                >

                    Load More Results

                </button>

            </section>

        </form>

    </section>

</div>



<script>

const searchForm =

    document.getElementById('catalog-search-form');



const searchInput =

    document.getElementById('catalog-search-input');



const selectionForm =

    document.getElementById('beer-selection-form');



const customSection =

    document.getElementById('custom-section');



const customResults =

    document.getElementById('custom-results');



const catalogSection =

    document.getElementById('catalog-section');



const apiResults =

    document.getElementById('api-results');



const loadMoreButton =

    document.getElementById('load-more-button');



const searchButton =

    searchForm.querySelector('button[type="submit"]');

const favoritesOnlyInput =

    document.getElementById('favorites-only');



const favoriteBeerIDs =

    <?= json_encode($favoriteBeerIDs) ?>;



let currentQuery = '';

let nextCursor = null;

let favoritesOnly = false;



function setSearchLoading(isLoading) {

    searchButton.disabled = isLoading;



    if (isLoading) {

        searchButton.innerHTML =

            '<span class="loading-spinner"></span>Searching...';

    } else {

        searchButton.textContent = 'Search';

    }

}



searchForm.addEventListener('submit', async event => {

    event.preventDefault();



    const query = searchInput.value.trim();



    if (query === '') {

        return;

    }



    currentQuery = query;

    nextCursor = null;

    favoritesOnly = favoritesOnlyInput.checked;



    customResults.innerHTML = '';

    apiResults.innerHTML = '';

    customSection.hidden = true;

    catalogSection.hidden = true;

    loadMoreButton.hidden = true;



    setSearchLoading(true);

    let searchFailed = false;



    try {

        await Promise.all([

            searchCustomBeers(query),

            searchCatalogBeers(query, null)

        ]);

    } catch (error) {

        searchFailed = true;

    } finally {
        setSearchLoading(false);
    }
});



loadMoreButton.addEventListener('click', async () => {

    if (currentQuery === '' || nextCursor === null) {

        return;

    }



    loadMoreButton.disabled = true;

    loadMoreButton.innerHTML =

        '<span class="loading-spinner"></span>Loading...';



    try {

        await searchCatalogBeers(

            currentQuery,

            nextCursor

        );

    } finally {

        loadMoreButton.disabled = false;

        loadMoreButton.textContent =

            'Load More Results';

    }

});



selectionForm.addEventListener('click', async event => {

    const button =

        event.target.closest('.favorite-button');



    if (!button) {

        return;

    }



    event.preventDefault();

    button.disabled = true;



    const formData = new FormData(selectionForm);

    formData.set('beer_id', button.value);



    try {

        const response = await fetch(

            'favorite_beer.php',

            {

                method: 'POST',

                body: formData,

                headers: {

                    'X-Requested-With': 'XMLHttpRequest'

                }

            }

        );



        if (!response.ok) {

            throw new Error(

                'Favorite could not be updated.'

            );

        }



        const beerID = String(button.value);

        const isFavorite =

            favoriteBeerIDs.includes(beerID);



        if (isFavorite) {

            const index =

                favoriteBeerIDs.indexOf(beerID);



            if (index !== -1) {

                favoriteBeerIDs.splice(index, 1);

            }



            button.textContent = 'Favorite';

        } else {

            favoriteBeerIDs.push(beerID);

            button.textContent = '✓';

        }

    } catch (error) {

        alert(error.message);

    } finally {

        button.disabled = false;

    }

});



async function searchCustomBeers(query) {

    const response = await fetch(

        'custom_beer_search.php?q=' +

        encodeURIComponent(query)

    );



    const result = await response.json();



    if (!response.ok || result.error) {

        return;

    }



    if (result.data.length === 0) {

        return;

    }
    result.data.forEach(beer => {
        const row = createBeerRow(beer);

        if (row !== null) {
            customResults.appendChild(row);
        }
    });

    customSection.hidden =
        customResults.children.length === 0;

}



async function searchCatalogBeers(query, cursor) {

    let url =

        'api_beer_search.php?q=' +

        encodeURIComponent(query);



    if (cursor !== null) {

        url += '&cursor=' +

            encodeURIComponent(cursor);

    }



    const response = await fetch(url);

    const result = await response.json();



    if (!response.ok || result.error) {

        throw new Error(

            result.error || 'Catalog.beer search failed.'

        );

    }



    if (

        result.data.length === 0 &&

        cursor === null

    ) {

        catalogSection.hidden = false;

        loadMoreButton.hidden = true;

        nextCursor = null;

        return;

    }
    result.data.forEach(beer => {
        const row = createBeerRow(beer);

        if (row !== null) {
            apiResults.appendChild(row);
        }
    });

    catalogSection.hidden =
        apiResults.children.length === 0;



    nextCursor = result.next_cursor || null;



    loadMoreButton.hidden =

        favoritesOnly ||

        apiResults.children.length === 0 ||

        !Boolean(result.has_more);

}



function createBeerRow(beer) {

    const row = document.createElement('div');

    const beerID = String(beer.id);



    const isFavorite =

        favoriteBeerIDs.includes(beerID);





    if (favoritesOnly && !isFavorite) {
        return null;
    }

    row.className = 'beer-item';



    row.innerHTML = `

        <input

            type="checkbox"

            name="beer_ids[]"

            value="${escapeHTML(beer.id)}"

        >



        <div>

            <div class="beer-name">

                ${escapeHTML(beer.name)}

            </div>



            <div class="beer-meta">

                ${escapeHTML(

                    beer.brewery || 'Unknown brewery'

                )}<br>

                ${escapeHTML(beer.type || 'Beer')}<br>

                ${beer.abv ?? 'ABV unavailable'}% ABV

            </div>

        </div>



        <button

            class="favorite-button"

            type="button"

            value="${escapeHTML(beer.id)}"

        >

            ${isFavorite ? '✓' : 'Favorite'}

        </button>

    `;



    return row;

}



function escapeHTML(value) {

    return String(value)

        .replaceAll('&', '&amp;')

        .replaceAll('<', '&lt;')

        .replaceAll('>', '&gt;')

        .replaceAll('"', '&quot;')

        .replaceAll("'", '&#039;');

}

document.querySelectorAll('.notice, .error').forEach(message => {
    window.setTimeout(() => {
        message.classList.add('notice-hidden');

        window.setTimeout(() => message.remove(), 300);
    }, 3500);
});

</script>



<?php pageEnd(); ?>
