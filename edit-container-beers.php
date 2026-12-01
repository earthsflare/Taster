<?php

declare(strict_types=1);

$containerID = trim((string) (
    $_GET['container_id']
    ?? $_GET['container']
    ?? $_POST['container_id']
    ?? $_POST['container']
    ?? ''
));

if ($containerID === '') {
    http_response_code(400);
    exit('Missing container ID.');
}

header(
    'Location: beer_selection.php?container_id=' .
    rawurlencode($containerID)
);

exit;
