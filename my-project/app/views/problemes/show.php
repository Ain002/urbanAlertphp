<?php

/**
 * @var array{
 *     type_libelle: string,
 *     description: string|null,
 *     commune: string,
 *     latitude: float,
 *     longitude: float,
 *     statut_libelle: string,
 *     date_creation: int
 * } $probleme
 */
/** @var string $map_url */
/** @var string $base_url */
/** @var callable(mixed): string $escapeHtml */

$pageTitle = 'Détail du problème — UrbanAlert';
ob_start();
?>
<nav class="detail-toolbar" aria-label="Navigation du détail du problème">
    <a class="detail-back-button" href="<?= $escapeHtml($base_url) ?>problemes">
        ← Retour à la liste des problèmes
    </a>
</nav>

<article class="card">
    <iframe
        class="problem-map"
        src="<?= $escapeHtml($map_url) ?>"
        title="Carte OpenStreetMap montrant la position du problème"
        loading="lazy"
        referrerpolicy="no-referrer"
        allowfullscreen
    ></iframe>

    <div class="problem-heading">
        <h1><?= $escapeHtml($probleme['type_libelle']) ?></h1>
        <span class="problem-status-badge"><?= $escapeHtml($probleme['statut_libelle']) ?></span>
    </div>

    <p><?= $escapeHtml($probleme['description'] ?? 'Aucune description disponible.') ?></p>

    <dl class="problem-details">
        <div>
            <dt>Commune</dt>
            <dd><?= $escapeHtml($probleme['commune']) ?></dd>
        </div>
        <div>
            <dt>Latitude</dt>
            <dd><?= $escapeHtml($probleme['latitude']) ?></dd>
        </div>
        <div>
            <dt>Longitude</dt>
            <dd><?= $escapeHtml($probleme['longitude']) ?></dd>
        </div>
        <div>
            <dt>Signalé le</dt>
            <dd><?= $escapeHtml(date('d/m/Y à H:i', $probleme['date_creation'])) ?></dd>
        </div>
    </dl>

</article>
<?php
$content = (string) ob_get_clean();
require dirname(__DIR__) . '/layout.php';
