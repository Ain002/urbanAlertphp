<?php

/** @var array<int, \App\Model\Post> $posts */
/** @var string $base_url */
/** @var callable(mixed): string $escapeHtml */

$pageTitle = 'Posts — FlightPHP Skeleton';
ob_start();
?>
<div class="card">
    <h1>Posts</h1>
    <p class="muted">Loaded via ActiveRecord from SimplePdo (run <code>php runway migrate</code> if empty).</p>
    <?php if ($posts === []): ?>
        <p>No posts yet.</p>
    <?php else: ?>
        <ul class="posts">
            <?php foreach ($posts as $post): ?>
                <li>
                    <a href="<?= $escapeHtml($base_url) ?>posts/<?= $escapeHtml($post->id) ?>">
                        <strong><?= $escapeHtml($post->title) ?></strong>
                    </a>
                    <div class="muted">
                        #<?= $escapeHtml($post->id) ?>
                        <?php if ($post->created_at): ?> · <?= $escapeHtml($post->created_at) ?><?php endif; ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>
<?php
$content = (string) ob_get_clean();
require dirname(__DIR__) . '/layout.php';
