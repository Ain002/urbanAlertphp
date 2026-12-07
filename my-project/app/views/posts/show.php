<?php

/** @var \App\Model\Post $post */
/** @var string $base_url */
/** @var callable(mixed): string $escapeHtml */

$pageTitle = $post->title . ' — FlightPHP Skeleton';
ob_start();
?>
<div class="card">
    <p class="muted"><a href="<?= $escapeHtml($base_url) ?>posts">← All posts</a></p>
    <h1><?= $escapeHtml($post->title) ?></h1>
    <p><?= $escapeHtml($post->content) ?></p>
    <?php if ($post->created_at): ?>
        <p class="muted">Created <?= $escapeHtml($post->created_at) ?></p>
    <?php endif; ?>
</div>
<?php
$content = (string) ob_get_clean();
require dirname(__DIR__) . '/layout.php';
