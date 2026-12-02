<?php

declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$databaseResult = require_once __DIR__ . '/db.php';

if (!isset($pdo) && $databaseResult instanceof PDO) {
    $pdo = $databaseResult;
}

if (!isset($pdo) || !($pdo instanceof PDO)) {
    throw new RuntimeException('config/db.php must provide a PDO connection in $pdo or return one.');
}

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

function requireAccountID(): string
{
    $accountID = $_SESSION['account_id'] ?? null;

    if (!is_string($accountID) || $accountID === '') {
        header('Location: dev-login.php');
        exit;
    }

    return $accountID;
}

function generateID(): string
{
    return bin2hex(random_bytes(16));
}

function csrfToken(): string
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function requireValidCsrfToken(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    $expected = $_SESSION['csrf_token'] ?? '';

    if (!is_string($submitted) || !is_string($expected) ||
        $expected === '' || !hash_equals($expected, $submitted)) {
        http_response_code(400);
        exit('Invalid form submission. Please return to the previous page and try again.');
    }
}

function redirect(string $location): never
{
    header('Location: ' . $location);
    exit;
}

function eventForHost(PDO $pdo, string $eventID, string $accountID): array
{
    $statement = $pdo->prepare(
        'SELECT e.*
         FROM Events e
         JOIN Participants host ON host.AccountID = e.HostID
         WHERE e.ID = ? AND host.AccountID = ?'
    );
    $statement->execute([$eventID, $accountID]);
    $event = $statement->fetch();

    if (!$event) {
        $debugValues = [
            'eventID' => $eventID,
            'accountID' => $accountID,
        ]; 
            
        error_log('[eventForHost] No matching host event: ' . json_encode($debugValues));
        http_response_code(403);
        exit('You do not have permission to edit this event.');
    }

    return $event;
}

function requireDraft(array $event): void
{
    if (($event['State'] ?? null) !== 'draft') {
        http_response_code(409);
        exit('This event is no longer a draft.');
    }
}

function containerForHost(
    PDO $pdo,
    string $containerID,
    string $accountID
): array {
    $statement = $pdo->prepare(
        'SELECT bc.*, e.Type AS EventType, e.State AS EventState
         FROM BeerContainer bc
         JOIN Events e ON e.ID = bc.EventID
         JOIN Participants host ON host.ID = e.HostID
         WHERE bc.ID = ? AND host.AccountID = ?'
    );
    $statement->execute([$containerID, $accountID]);
    $container = $statement->fetch();

    if (!$container) {
        http_response_code(403);
        exit('You do not have permission to edit this container.');
    }

    return $container;
}

function html(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function pageStart(string $title): void
{
    $safeTitle = html($title);

    echo <<<HTML
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{$safeTitle} | Taster</title>
    <style>
        :root {
            --cream: #fff8e1;
            --cream-page: #e8d5a0;
            --cream-page-light: #efe0b0;
            --gold: #c4a135;
            --gold-dark: #9e7e1a;
            --navy: #1b3a6b;
            --navy-dark: #0f2347;
            --red: #a31c2b;
            --red-dark: #7e1520;
            --muted: #6b6250;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            max-width: 850px;
            margin: 2rem auto;
            padding: 0 1rem;
            background-color: var(--cream-page);
            background-image: radial-gradient(ellipse at top, var(--cream-page-light) 0%, var(--cream-page) 50%, #d4b96a 100%);
            background-repeat: no-repeat;
            background-attachment: fixed;
            background-size: cover;
            color: var(--navy);
        }

        label { display: block; margin: 0.8rem 0; }
        input[type="text"], select {
            box-sizing: border-box;
            width: 100%;
            max-width: 32rem;
            padding: 0.55rem;
            border-color: var(--gold);
            background: rgba(255, 248, 225, 0.9);
            color: var(--navy);
        }
        input[type="number"], textarea {
            border-color: var(--gold);
            background: rgba(255, 248, 225, 0.9);
            color: var(--navy);
        }
        button, .button {
            display: inline-block;
            padding: 0.55rem 0.9rem;
            margin: 0.3rem 0.3rem 0.3rem 0;
            border-color: var(--gold);
            background: var(--navy);
            color: #fff;
            text-decoration: none;
            cursor: pointer;
        }
        button:hover:not(:disabled), .button:hover {
            background: var(--navy-dark);
        }
        button:disabled { opacity: 0.55; cursor: not-allowed; }
        .error { color: var(--red); }
        .beer-list { columns: 2; padding-left: 0; list-style: none; }
        .beer-list label { break-inside: avoid; }
        .card {
            border: 1px solid var(--gold);
            border-radius: 0.4rem;
            margin: 0.75rem 0;
            padding: 0.9rem;
            background: rgba(255, 248, 225, 0.9);
        }
        .muted { color: var(--muted); }
        .join-code { font-size: 2.5rem; letter-spacing: 0.25rem; font-weight: 700; }
    </style>
</head>
<body>
HTML;
}

function pageEnd(): void
{
    echo '</body></html>';
}

