<?php

/**
 * @var array<int, array{
 *     type_libelle: string,
 *     description: string|null,
 *     commune: string,
 *     latitude: float,
 *     longitude: float,
 *     statut_libelle: string,
 *     date_creation: int
 * }> $problemes
 */
/** @var callable(mixed): string $escapeHtml */

$pageTitle = 'Problèmes — UrbanAlert';
ob_start();
?>
<h1>Problèmes signalés</h1>

<?php if ($problemes === []): ?>
    <div class="card">
        <p>Aucun problème signalé pour le moment.</p>
    </div>
<?php else: ?>
    <?php foreach ($problemes as $probleme): ?>
        <article class="card">
            <h2><?= $escapeHtml($probleme['type_libelle']) ?></h2>
            <p><?= $escapeHtml($probleme['description'] ?? 'Aucune description disponible.') ?></p>
            <p class="muted">
                <?= $escapeHtml($probleme['commune']) ?>
                · <?= $escapeHtml($probleme['latitude']) ?>, <?= $escapeHtml($probleme['longitude']) ?>
            </p>
            <p class="muted">
                Statut : <?= $escapeHtml($probleme['statut_libelle']) ?>
                · Signalé le <?= $escapeHtml(date('d/m/Y à H:i', $probleme['date_creation'])) ?>
            </p>
        </article>
    <?php endforeach; ?>
<?php endif; ?>
<?php
$content = (string) ob_get_clean();
require dirname(__DIR__) . '/layout.php';
