<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$title = $pageTitle ?? 'UrbanAlert';
$content = $content ?? '';
$base_url = $base_url ?? '/';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $escape($title) ?></title>
    <style nonce="<?= $escape($csp_nonce ?? '') ?>">
        :root {
            --bg: #f4f7f2;
            --panel: #ffffff;
            --text: #263238;
            --muted: #65736b;
            --accent: #538b35;
            --border: #dce5d8;
            --control-bg: #ffffff;
            --control-text: #263238;
            --control-border: #cbd8c5;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.5;
            min-height: 100vh;
        }
        a { color: var(--accent); text-decoration: none; }
        a:hover { text-decoration: underline; }
        header {
            border-bottom: 1px solid var(--border);
            padding: 1rem 1.5rem;
            display: flex;
            gap: 1.5rem;
            align-items: center;
            background: var(--panel);
        }
        header .brand { font-weight: 700; letter-spacing: 0.02em; }
        header nav { display: flex; gap: 1rem; font-size: 0.95rem; }
        main { max-width: 720px; margin: 2rem auto; padding: 0 1.5rem; }
        .card {
            background: var(--panel);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1rem;
        }
        h1 { margin-top: 0; font-size: 1.75rem; }
        .muted { color: var(--muted); font-size: 0.9rem; }
        ul.posts { list-style: none; padding: 0; margin: 0; }
        ul.posts li { padding: 0.75rem 0; border-bottom: 1px solid var(--border); }
        ul.posts li:last-child { border-bottom: none; }
        code {
            background: #0b1018;
            padding: 0.15rem 0.4rem;
            border-radius: 4px;
            font-size: 0.9em;
        }
        html.theme-dark {
            color-scheme: dark;
            --bg: #0f1419;
            --panel: #1a2332;
            --text: #e7ecf3;
            --muted: #8b9bb4;
            --accent: #78b94b;
            --border: #2a3548;
            --control-bg: #14243a;
            --control-text: #e7ecf3;
            --control-border: #354967;
        }
        button, input, select, textarea { font: inherit; }
        button { cursor: pointer; }
        .centered-main {
            display: grid;
            place-items: center;
            min-height: 100vh;
            max-width: none;
            margin: 0;
            padding: 2rem;
        }
        .auth-card { max-width: 32rem; margin: 0 auto; }
        .auth-form {
            display: grid;
            gap: .5rem;
        }
        .auth-form input:not([type="hidden"]) {
            width: 100%;
            min-height: 2.75rem;
            padding: .6rem .75rem;
            color: var(--control-text);
            background: var(--control-bg);
            border: 1px solid var(--control-border);
            border-radius: 6px;
        }
        .auth-form input:focus-visible {
            outline: 2px solid var(--accent);
            outline-offset: 2px;
        }
        .auth-form button {
            justify-self: start;
            margin-top: .5rem;
            padding: .6rem 1rem;
            color: var(--control-text);
            background: var(--control-bg);
            border: 1px solid var(--control-border);
            border-radius: 6px;
        }
        .auth-form button:hover,
        .auth-form button:focus-visible {
            border-color: var(--accent);
        }
        .auth-error {
            margin: 0 0 1rem;
            padding: .75rem;
            background: var(--control-bg);
            border-left: 3px solid var(--accent);
            border-radius: 6px;
        }
        .problem-filter-fields {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 12rem), 1fr));
            gap: 1rem;
        }
        .problem-filter-fields label {
            display: grid;
            gap: .35rem;
        }
        .problem-filters select,
        .problem-filters input:not([type="hidden"]) {
            width: 100%;
            min-height: 2.75rem;
            padding: .6rem .75rem;
            color: var(--control-text);
            background: var(--control-bg);
            border: 1px solid var(--control-border);
            border-radius: 6px;
        }
        .problem-filter-actions {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-top: 1rem;
        }
        .comment-page-link {
            display: inline-block;
            margin-top: .5rem;
            padding: .5rem .75rem;
            color: var(--control-text);
            background: var(--control-bg);
            border: 1px solid var(--control-border);
            border-radius: 6px;
        }
        .comment-page-link:hover,
        .comment-page-link:focus-visible {
            border-color: var(--accent);
            text-decoration: none;
        }
        .problem-card-link {
            display: block;
            color: var(--text);
        }
        .problem-heading {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 1rem;
        }
        .problem-heading h2 { margin-top: 0; color: var(--accent); }
        .detail-toolbar { position: sticky; top: 0; z-index: 2; padding: .75rem 0; background: var(--bg); }
        .problem-map { width: 100%; min-height: 20rem; border: 0; border-radius: 8px; }
        .problem-photo { display: block; max-width: 100%; max-height: 32rem; margin: 0 auto 1rem; border-radius: 8px; }
    </style>
</head>
<body>
    <script nonce="<?= $escape($csp_nonce ?? '') ?>">
    (function () {
        try {
            const mode = localStorage.getItem('urbanAlert.theme');
            const dark = mode === 'dark' || (mode !== 'light' && window.matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.classList.toggle('theme-dark', dark);
        } catch (error) {}
    }());
    </script>
    <?php if (($hideHeader ?? false) !== true): ?>
        <header>
            <div class="brand">UrbanAlert</div>
            <nav>
                <a href="<?= $escape($base_url) ?>">Problèmes</a>
                <a href="<?= $escape($base_url . 'signalement/nouveau') ?>">Signaler</a>
                <a href="<?= $escape($base_url . 'parametres') ?>">Paramètres</a>
                <?php if (is_array($auth_user ?? null)): ?>
                    <span><?= $escape($auth_user['utilisateur'] ?? '') ?></span>
                    <form method="post" action="<?= $escape($base_url . 'deconnexion') ?>">
                        <input type="hidden" name="csrf_token" value="<?= $escape($logout_csrf ?? '') ?>">
                        <button type="submit">Déconnexion</button>
                    </form>
                <?php else: ?>
                    <a href="<?= $escape($base_url . 'connexion') ?>">Connexion</a>
                <?php endif; ?>
            </nav>
        </header>
    <?php endif; ?>
    <main<?= ($centerMain ?? false) === true ? ' class="centered-main"' : '' ?>><?= $content ?></main>
</body>
</html>
