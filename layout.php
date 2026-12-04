<?php
/**
 * Shared Taster page layout.
 *
 * Expected variables:
 *   $page_title    (string)  optional <title> text
 *   $page_heading  (string)  optional page heading
 *   $page_content  (string)  optional HTML for the <main> area
 *   $page_aside    (string)  optional tagline under the heading
 *   $footer_text   (string)  optional footer HTML
 *   $body_class    (string)  optional additional body class
 */

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$pageTitle = (string) ($page_title ?? 'Taster');
$pageHeading = (string) ($page_heading ?? '');
$pageContent = (string) ($page_content ?? '');
$pageAside = (string) ($page_aside ?? '');
$footerText = (string) ($footer_text ?? '');
$lang = (string) ($lang ?? 'en');
$bodyClass = trim((string) ($body_class ?? ''));
$hasLayoutContent = $pageHeading !== '' || $pageAside !== '' ||
    trim($pageContent) !== '' || $footerText !== '';

$isLoggedIn = !empty($_SESSION['account_id']);
$isInEvent = !empty($_SESSION['event_id']);
$rawName = (string) ($_SESSION['display_name'] ?? 'Account');
if (str_contains($rawName, '@')) {
    $local = explode('@', $rawName)[0];
    $rawName = preg_split('/[._-]/', $local)[0] ?? $local;
}
$firstWord = explode(' ', trim($rawName))[0];
$firstWord = preg_replace('/\d+$/', '', $firstWord);
$displayName = $firstWord !== '' ? ucfirst(strtolower($firstWord)) : 'Account';

$escape = static fn (string $value): string =>
    htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="<?= $escape($lang) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $escape($pageTitle) ?> | Taster</title>
    <style>
        @font-face {
            font-family: 'CoorsScript';
            src: url('assets/fonts/Coors Script Regular.ttf') format('truetype');
            font-weight: normal;
            font-style: normal;
        }
        @font-face {
            font-family: 'BrewHouse';
            src: url('assets/fonts/BrewHouse Full.ttf') format('truetype');
            font-weight: normal;
            font-style: normal;
        }

        :root {
            --navy: #1B3A6B;
            --navy-dark: #0f2347;
            --red: #A31C2B;
            --red-dark: #7e1520;
            --gold: #C4A135;
            --cream: #FFF8E1;
            --background: #E8D5A0;
            --text: #3e3527;
        }

        * { box-sizing: border-box; }

        body {
            min-height: 100vh;
            min-height: 100dvh;
            margin: 0;
            padding: 88px 16px 32px;
            color: var(--text);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: var(--background);
            background-image: radial-gradient(
                ellipse at top,
                #EFE0B0 0%,
                #E8D5A0 50%,
                #D4B96A 100%
            );
        }

        .top-nav {
            position: absolute;
            top: 20px;
            right: 24px;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            flex-wrap: wrap;
            gap: 8px;
            max-width: calc(100% - 48px);
        }

        .pill-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 13px;
            color: var(--navy);
            background: rgba(255, 248, 225, 0.85);
            border: 1px solid var(--gold);
            border-radius: 9999px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
            font-size: 0.875rem;
            font-weight: 500;
            text-decoration: none;
            white-space: nowrap;
            transition: all 0.2s ease;
        }

        .pill-btn:hover {
            color: var(--navy-dark);
            background: rgba(255, 248, 210, 1);
            border-color: #9e7e1a;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.15);
            transform: translateY(-1px);
        }

        .pill-btn-login,
        .pill-btn-logout {
            color: #fff;
            font-weight: 600;
        }

        .pill-btn-login {
            background: var(--navy);
            border-color: var(--navy);
        }

        .pill-btn-login:hover {
            color: #fff;
            background: var(--navy-dark);
            border-color: var(--navy-dark);
        }

        .pill-btn-logout {
            background: var(--red);
            border-color: var(--red);
        }

        .pill-btn-logout:hover {
            color: #fff;
            background: var(--red-dark);
            border-color: var(--red-dark);
        }

        .site-shell {
            width: min(100%, 850px);
            margin: 0 auto;
            padding: 28px clamp(20px, 5vw, 48px) 36px;
            background: rgba(255, 248, 225, 0.78);
            border: 1px solid rgba(196, 161, 53, 0.55);
            border-radius: 12px;
            box-shadow: 0 5px 18px rgba(78, 55, 13, 0.12);
        }

        header {
            margin-bottom: 24px;
            text-align: center;
        }

        header h1 {
            margin: 0 0 6px;
            color: var(--navy);
            font-family: 'CoorsScript', cursive;
            font-size: clamp(2.35rem, 7vw, 3.5rem);
            font-weight: normal;
            letter-spacing: 1px;
            line-height: 1.1;
            text-shadow: 1px 2px 4px rgba(0, 0, 0, 0.12);
        }

        header aside {
            color: var(--red);
            font-family: 'BrewHouse', serif;
            font-size: 1.1rem;
            letter-spacing: 1px;
        }

        h2, h3 { color: var(--navy); line-height: 1.2; }
        a { color: var(--navy); }
        a:hover { color: var(--red); }

        button,
        .btn {
            display: inline-block;
            padding: 11px 16px;
            color: #fff;
            background: var(--red);
            border: 1px solid var(--red);
            border-radius: 6px;
            box-shadow: 0 3px 0 var(--red-dark);
            cursor: pointer;
            font: inherit;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.15s ease;
        }

        button:hover,
        .btn:hover {
            color: #fff;
            background: #8c1824;
            border-color: #8c1824;
            box-shadow: 0 3px 0 #621018;
        }

        button:active,
        .btn:active {
            transform: translateY(2px);
            box-shadow: 0 1px 0 #621018;
        }

        button:focus-visible,
        a:focus-visible,
        input:focus-visible,
        select:focus-visible,
        textarea:focus-visible {
            outline: 2px solid var(--navy);
            outline-offset: 2px;
        }

        input[type="text"],
        input[type="number"],
        input[type="email"],
        input[type="password"],
        select,
        textarea {
            max-width: 100%;
            padding: 10px 12px;
            color: var(--text);
            background: rgba(255, 255, 255, 0.72);
            border: 1px solid #c4a135;
            border-radius: 6px;
            font: inherit;
        }

        label { display: block; margin: 0.8rem 0; }
        .error { color: #8c1824; }
        .muted { color: #75684f; }
        footer { margin-top: 28px; color: #75684f; font-size: 0.9rem; text-align: center; }

        @media (max-width: 480px) {
            body { padding-top: 76px; }
            .top-nav {
                top: 14px;
                right: 12px;
                left: 12px;
                max-width: calc(100% - 24px);
                gap: 6px;
            }
            .pill-btn { padding: 6px 9px; font-size: 0.8rem; }
            .site-shell { padding: 22px 18px 28px; }
        }
    </style>
</head>
<body class="<?= $escape($bodyClass) ?>">
    <nav class="top-nav" aria-label="Main navigation">
        <a href="index.php" class="pill-btn">Home</a>
        <a href="about.php" class="pill-btn">About</a>
        <a href="host.php" class="pill-btn">Host Event</a>

        <?php if ($isInEvent): ?>
            <a href="event-lobby.php" class="pill-btn">Event Lobby</a>
        <?php endif; ?>
        <?php if ($isLoggedIn): ?>
            <a href="account.php" class="pill-btn user-pill">
                <?= $escape($displayName) ?>
            </a>
            <a href="logout.php" class="pill-btn pill-btn-logout">Log out</a>
        <?php else: ?>
            <a href="login.php?role=home" class="pill-btn pill-btn-login">Log in</a>
        <?php endif; ?>
    </nav>

    <?php if ($hasLayoutContent): ?>
        <div class="site-shell">
            <?php if ($pageHeading !== ''): ?>
                <header>
                    <h1><?= $escape($pageHeading) ?></h1>
                    <?php if ($pageAside !== ''): ?>
                        <aside><?= $escape($pageAside) ?></aside>
                    <?php endif; ?>
                </header>
            <?php endif; ?>

            <main>
                <?= $pageContent ?>
            </main>

            <?php if ($footerText !== ''): ?>
                <footer><?= $footerText ?></footer>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</body>
</html>
