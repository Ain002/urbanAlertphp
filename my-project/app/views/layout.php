<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$title = $pageTitle ?? 'UrbanAlert';
$content = $content ?? '';
$base_url = $base_url ?? '/';
$mainClasses = [];
if (($centerMain ?? false) === true) {
    $mainClasses[] = 'centered-main';
}
if (($wideMain ?? false) === true) {
    $mainClasses[] = 'wide-main';
}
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
            flex-wrap: wrap;
            gap: 1.5rem;
            align-items: center;
            background: var(--panel);
        }
        header .brand { font-weight: 700; letter-spacing: 0.02em; }
        header nav { display: flex; flex-wrap: wrap; gap: 1rem; font-size: 0.95rem; }
        main { max-width: 720px; margin: 2rem auto; padding: 0 1.5rem; }
        main.wide-main { max-width: 1180px; }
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
        .auth-card { width: min(32rem, 100%); margin: 0 auto; }
        .auth-form {
            display: grid;
            gap: .5rem;
        }
        .auth-form input:not([type="hidden"]),
        .auth-form select {
            width: 100%;
            min-height: 2.75rem;
            padding: .6rem .75rem;
            color: var(--control-text);
            background: var(--control-bg);
            border: 1px solid var(--control-border);
            border-radius: 6px;
        }
        .auth-form input:focus-visible,
        .auth-form select:focus-visible {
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
        .auth-secondary-actions {
            display: flex;
            flex-wrap: wrap;
            gap: .75rem;
            margin-top: 1rem;
        }
        .auth-secondary-actions a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 2.75rem;
            padding: .6rem 1rem;
            color: var(--control-text);
            background: var(--control-bg);
            border: 1px solid var(--control-border);
            border-radius: 6px;
        }
        .auth-secondary-actions a { text-decoration: none; }
        .auth-secondary-actions a:hover,
        .auth-secondary-actions a:focus-visible {
            border-color: var(--accent);
        }
        .auth-error,
        .auth-success {
            margin: 0 0 1rem;
            padding: .75rem;
            background: var(--control-bg);
            border-left: 3px solid var(--accent);
            border-radius: 6px;
        }
        .signalement-message {
            margin: 0 0 1rem;
            padding: .75rem;
            background: var(--panel);
            border: 1px solid var(--border);
            border-left: 3px solid var(--accent);
            border-radius: 6px;
        }
        .signalement-form {
            display: grid;
            gap: .65rem;
        }
        .signalement-form label { font-weight: 600; }
        .signalement-form h2 { margin: 1rem 0 0; }
        .signalement-form .problem-list {
            min-width: 0;
            margin: 0;
            padding: 0;
            border: 0;
        }
        .problem-list legend {
            margin-bottom: .35rem;
            padding: 0;
            font-weight: 600;
        }
        #problem-entries {
            display: grid;
            gap: .65rem;
        }
        .problem-entry {
            display: flex;
            align-items: end;
            gap: .65rem;
        }
        .problem-entry label {
            display: grid;
            flex: 1;
            gap: .35rem;
        }
        .problem-entry button {
            margin-bottom: 0;
        }
        .signalement-form select,
        .signalement-form input:not([type="hidden"]),
        .signalement-form textarea {
            width: 100%;
            min-height: 2.75rem;
            padding: .6rem .75rem;
            color: var(--control-text);
            background: var(--control-bg);
            border: 1px solid var(--control-border);
            border-radius: 6px;
        }
        .signalement-form input[type="file"] { padding: .45rem; }
        .signalement-form textarea {
            min-height: 8rem;
            resize: vertical;
        }
        .signalement-form select:focus-visible,
        .signalement-form input:focus-visible,
        .signalement-form textarea:focus-visible {
            outline: 2px solid var(--accent);
            outline-offset: 2px;
        }
        .signalement-form button {
            justify-self: start;
            padding: .6rem 1rem;
            color: var(--control-text);
            background: var(--control-bg);
            border: 1px solid var(--control-border);
            border-radius: 6px;
        }
        .signalement-form button:hover,
        .signalement-form button:focus-visible {
            border-color: var(--accent);
        }
        #location-message:empty { display: none; }
        #location-message { margin: 0; color: var(--muted); }
        .comments-form {
            display: grid;
            gap: .75rem;
        }
        .comments-form textarea {
            width: 100%;
            min-height: 10rem;
            padding: .75rem;
            color: var(--control-text);
            background: var(--control-bg);
            border: 1px solid var(--control-border);
            border-radius: 6px;
            resize: vertical;
        }
        .comments-form textarea:focus-visible {
            outline: 2px solid var(--accent);
            outline-offset: 2px;
        }
        .comments-form button {
            justify-self: start;
            padding: .6rem 1rem;
            color: var(--control-text);
            background: var(--control-bg);
            border: 1px solid var(--control-border);
            border-radius: 6px;
        }
        .comments-form button:hover,
        .comments-form button:focus-visible {
            border-color: var(--accent);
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
        .admin-account-filters,
        .admin-account-form,
        .admin-reference-filters,
        .admin-reference-form {
            display: grid;
            gap: .75rem;
        }
        .admin-account-filters {
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 12rem), 1fr));
            align-items: end;
        }
        .admin-reference-filters {
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 14rem), 1fr));
            align-items: end;
        }
        .admin-account-filters label,
        .admin-account-form label,
        .admin-reference-filters label,
        .admin-reference-form label {
            display: grid;
            gap: .35rem;
            font-weight: 600;
        }
        .admin-account-filters input,
        .admin-account-filters select,
        .admin-account-form input:not([type="hidden"]),
        .admin-account-form select,
        .admin-reference-filters input,
        .admin-reference-filters select,
        .admin-reference-form input:not([type="hidden"]),
        .admin-reference-form select {
            width: 100%;
            min-height: 2.75rem;
            padding: .6rem .75rem;
            color: var(--control-text);
            background: var(--control-bg);
            border: 1px solid var(--control-border);
            border-radius: 6px;
        }
        .admin-account-filters button,
        .admin-account-form button,
        .admin-reference-filters button,
        .admin-reference-form button,
        .admin-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 2.75rem;
            padding: .6rem 1rem;
            color: var(--control-text);
            background: var(--control-bg);
            border: 1px solid var(--control-border);
            border-radius: 6px;
            text-decoration: none;
        }
        .admin-account-filters button:hover,
        .admin-account-filters button:focus-visible,
        .admin-account-form button:hover,
        .admin-account-form button:focus-visible,
        .admin-reference-filters button:hover,
        .admin-reference-filters button:focus-visible,
        .admin-reference-form button:hover,
        .admin-reference-form button:focus-visible,
        .admin-button:hover,
        .admin-button:focus-visible {
            border-color: var(--accent);
        }
        .admin-account-form,
        .admin-reference-form { max-width: 42rem; }
        .admin-account-form input:focus-visible,
        .admin-account-form select:focus-visible,
        .admin-account-filters input:focus-visible,
        .admin-account-filters select:focus-visible,
        .admin-reference-form input:focus-visible,
        .admin-reference-form select:focus-visible,
        .admin-reference-filters input:focus-visible,
        .admin-reference-filters select:focus-visible {
            outline: 2px solid var(--accent);
            outline-offset: 2px;
        }
        .admin-account-actions,
        .admin-pagination {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: .75rem;
            margin: 1rem 0;
        }
        .admin-account-table-wrap { overflow-x: auto; }
        .admin-account-table {
            width: 100%;
            min-width: 900px;
            border-collapse: collapse;
        }
        .admin-reference-table-wrap { overflow-x: auto; }
        .admin-reference-table {
            width: 100%;
            min-width: 600px;
            border-collapse: collapse;
        }
        .admin-account-table th,
        .admin-account-table td,
        .admin-reference-table th,
        .admin-reference-table td {
            padding: .65rem;
            border-bottom: 1px solid var(--border);
            text-align: left;
            vertical-align: top;
        }
        .admin-account-table th,
        .admin-reference-table th { white-space: nowrap; }
        .admin-account-message,
        .admin-reference-message {
            margin: 0 0 1rem;
            padding: .75rem;
            background: var(--panel);
            border: 1px solid var(--border);
            border-left: 3px solid var(--accent);
            border-radius: 6px;
        }
        .admin-account-errors,
        .admin-reference-errors {
            margin: 0 0 1rem;
            padding: .75rem .75rem .75rem 2rem;
            border-left: 3px solid #b33a3a;
            background: var(--panel);
        }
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
                <?php if (is_array($auth_user ?? null) && ($auth_user['role'] ?? null) !== 'administrateur'): ?>
                <a href="<?= $escape($base_url . 'signalement/nouveau') ?>">Signaler</a>
                <?php endif; ?>
                <a href="<?= $escape($base_url . 'parametres') ?>">Paramètres</a>
                <?php if (is_array($auth_user ?? null)): ?>
                    <?php if (($auth_user['role'] ?? null) === 'administrateur'): ?>
                        <a href="<?= $escape($base_url . 'admin/comptes') ?>">Comptes</a>
                        <a href="<?= $escape($base_url . 'admin/communes') ?>">Communes</a>
                        <a href="<?= $escape($base_url . 'admin/types-problemes') ?>">Types de problème</a>
                        <a href="<?= $escape($base_url . 'admin/statuts') ?>">Statuts</a>
                    <?php endif; ?>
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
    <main<?= $mainClasses !== [] ? ' class="' . $escape(implode(' ', $mainClasses)) . '"' : '' ?>><?= $content ?></main>
</body>
</html>
