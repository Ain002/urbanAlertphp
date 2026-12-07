<?php

/** @var string $message */
/** @var string $env */
/** @var bool $debug */
/** @var string $base_url */
/** @var callable(mixed): string $escapeHtml */

$pageTitle = 'Welcome — FlightPHP Skeleton';
ob_start();
?>
<div class="card">
    <h1>Welcome to FlightPHP</h1>
    <?php if ($message !== ''): ?>
        <p><?= $escapeHtml($message) ?></p>
    <?php endif; ?>
    <p class="muted">
        Environment: <code><?= $escapeHtml($env) ?></code>
        · Debug: <code><?= $debug ? 'on' : 'off' ?></code>
    </p>
</div>
<div class="card">
    <h2>Next steps</h2>
    <ol>
        <li>Read <code>AGENTS.md</code> for AI-friendly project rules</li>
        <li>Run <code>php runway migrate</code> to create the sample posts table</li>
        <li>Open <a href="<?= $escapeHtml($base_url) ?>posts">/posts</a> for the ActiveRecord example</li>
        <li>Add a route in <code>app/config/routes.php</code> and a controller under <code>App\Controller</code></li>
    </ol>
</div>
<?php
$content = (string) ob_get_clean();
require __DIR__ . '/layout.php';
