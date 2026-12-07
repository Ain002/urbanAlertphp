<?php

/** @var string $pageTitle */
/** @var string $content */
/** @var string $base_url */
/** @var string $csp_nonce */
/** @var callable(mixed): string $escapeHtml */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $escapeHtml($pageTitle) ?></title>
    <style nonce="<?= $escapeHtml($csp_nonce) ?>">
        :root {
            --bg: #0f1419;
            --panel: #1a2332;
            --text: #e7ecf3;
            --muted: #8b9bb4;
            --accent: #3d8bfd;
            --border: #2a3548;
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
        .problem-card { position: relative; }
        .problem-card-link {
            display: block;
            color: inherit;
            text-decoration: none;
        }
        .problem-card-link:hover { text-decoration: none; }
        .problem-card-link:hover h2 { text-decoration: underline; }
        .problem-card-link::after {
            content: "";
            position: absolute;
            inset: 0;
            border-radius: 10px;
        }
        .problem-card-link:focus-visible::after {
            outline: 3px solid var(--accent);
            outline-offset: 3px;
        }
        .problem-heading {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            align-items: start;
            gap: 0.75rem;
        }
        .problem-heading h1, .problem-heading h2 { margin-top: 0; }
        .problem-status-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.25rem 0.65rem;
            border: 1px solid #3d8bfd;
            border-radius: 999px;
            background: #203653;
            color: #dceaff;
            font-size: 0.8rem;
            font-weight: 600;
            line-height: 1.4;
            white-space: nowrap;
        }
        .comment-toggle, .comment-list { position: relative; z-index: 1; }
        .problem-details { margin: 1.5rem 0; }
        .problem-details div { padding: 0.75rem 0; border-top: 1px solid var(--border); }
        .problem-details dt { color: var(--muted); font-size: 0.9rem; }
        .problem-details dd { margin: 0.25rem 0 0; }
        .detail-toolbar {
            position: sticky;
            top: 0;
            z-index: 2;
            padding: 0.75rem 0;
            background: var(--bg);
        }
        .detail-back-button {
            display: inline-flex;
            align-items: center;
            padding: 0.5rem 0.75rem;
            border: 1px solid var(--border);
            border-radius: 6px;
            background: var(--panel);
            color: var(--text);
        }
        .problem-map {
            display: block;
            width: 100%;
            height: 420px;
            border: 1px solid var(--border);
            border-radius: 10px;
        }
        .problem-pagination {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
            margin: 1.5rem 0;
        }
        .problem-pagination a,
        .problem-pagination span {
            padding: 0.5rem 0.75rem;
            border: 1px solid var(--border);
            border-radius: 6px;
            background: var(--panel);
        }
        .problem-pagination [aria-current="page"] {
            color: var(--muted);
        }
        .problem-filters { display: grid; gap: 1rem; }
        .problem-filters h2 { grid-column: 1 / -1; margin: 0; font-size: 1.15rem; }
        .problem-filter-fields {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 1rem;
            grid-column: 1 / -1;
        }
        .problem-filter-fields label { display: grid; gap: 0.35rem; font-size: 0.9rem; }
        .problem-filter-fields select,
        .problem-filter-fields input {
            width: 100%;
            min-width: 0;
            padding: 0.5rem;
            border: 1px solid var(--border);
            border-radius: 6px;
            background: #0b1018;
            color: var(--text);
            font: inherit;
        }
        .problem-filter-actions {
            display: flex;
            align-items: center;
            gap: 1rem;
            grid-column: 1 / -1;
        }
        .problem-filter-actions button {
            padding: 0.5rem 0.75rem;
            border: 1px solid var(--border);
            border-radius: 6px;
            background: #0b1018;
            color: var(--text);
            font: inherit;
            cursor: pointer;
        }
        @media (max-width: 640px) {
            .problem-filter-fields { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        h1 { margin-top: 0; font-size: 1.75rem; }
        .muted { color: var(--muted); font-size: 0.9rem; }
        ul.posts { list-style: none; padding: 0; margin: 0; }
        ul.posts li { padding: 0.75rem 0; border-bottom: 1px solid var(--border); }
        ul.posts li:last-child { border-bottom: none; }
        .comment-toggle {
            display: block;
            width: fit-content;
            margin-left: auto;
            background: #0b1018;
            color: var(--text);
            border: 1px solid var(--border);
            border-radius: 6px;
            padding: 0.5rem 0.75rem;
            font: inherit;
            cursor: pointer;
        }
        .comment-list { margin-top: 1rem; }
        .comment-item { border-top: 1px solid var(--border); padding-top: 0.75rem; }
        .comment-item h3 { font-size: 1rem; margin: 0; }
        .comment-form { display: grid; gap: 0.5rem; margin-bottom: 1rem; }
        .comment-form textarea {
            display: block;
            width: 100%;
            margin-top: 0.35rem;
            padding: 0.5rem;
            border: 1px solid var(--border);
            border-radius: 6px;
            font: inherit;
        }
        .comment-form button, .comment-more {
            justify-self: start;
            background: #0b1018;
            color: var(--text);
            border: 1px solid var(--border);
            border-radius: 6px;
            padding: 0.5rem 0.75rem;
            font: inherit;
            cursor: pointer;
        }
        code {
            background: #0b1018;
            padding: 0.15rem 0.4rem;
            border-radius: 4px;
            font-size: 0.9em;
        }
    </style>
</head>
<body>
    <header>
        <div class="brand">UrbanAlert</div>
        <nav>
            <a href="<?= $escapeHtml($base_url) ?>problemes">Problèmes</a>
        </nav>
    </header>
    <main>
        <?= $content ?>
    </main>
</body>
</html>
