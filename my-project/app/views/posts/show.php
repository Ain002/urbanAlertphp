<?php
/** @var \App\Model\Post $post */
/** @var string|null $base_url */
?>
<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$title = (string) $post->title . ' — FlightPHP Skeleton';
ob_start();
?>
<div class="card">
    <p class="muted"><a href="<?= $escape(($base_url ?? '/') . 'posts') ?>">← All posts</a></p>
    <h1><?= $escape($post->title) ?></h1>
    <p><?= $escape($post->content) ?></p>
    <?php if ($post->created_at): ?>
        <p class="muted">Created <?= $escape($post->created_at) ?></p>
    <?php endif; ?>
</div>
<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layout.php';
