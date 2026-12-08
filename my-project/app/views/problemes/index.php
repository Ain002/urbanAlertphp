<?php

/**
 * @var array<int, array{
 *     form_id: string,
 *     type_libelle: string,
 *     description: string|null,
 *     commune: string,
 *     latitude: float,
 *     longitude: float,
 *     statut_libelle: string,
 *     date_creation: int,
 *     commentaires_count: int
 * }> $problemes
 */
/**
 * @var array<int, array{code: string, libelle: string}> $type_options
 * @var array<int, array{id: string, nom: string}> $commune_options
 * @var array<int, array{code: string, libelle: string}> $status_options
 * @var array{type: string, commune: string, statut: string, date_min: string, date_max: string} $filters
 */
/** @var callable(mixed): string $escapeHtml */
/** @var string $csp_nonce */
/** @var string $base_url */
/** @var int $current_page */
/** @var int $total_pages */
/** @var string|null $previous_page_url */
/** @var string|null $next_page_url */

$pageTitle = 'Problèmes — UrbanAlert';
ob_start();
?>
<h1>Problèmes signalés</h1>

<form class="card problem-filters" method="get" action="<?= $escapeHtml($base_url) ?>problemes">
    <h2>Filtres</h2>
    <div class="problem-filter-fields">
        <label>
            Type de problème
            <select name="type">
                <option value="">Tous les types</option>
                <?php foreach ($type_options as $type): ?>
                    <option
                        value="<?= $escapeHtml($type['code']) ?>"
                        <?php if ($filters['type'] === $type['code']): ?>selected<?php endif; ?>
                    >
                        <?= $escapeHtml($type['libelle']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            Commune
            <select name="commune">
                <option value="">Toutes les communes</option>
                <?php foreach ($commune_options as $commune): ?>
                    <option
                        value="<?= $escapeHtml($commune['id']) ?>"
                        <?php if ($filters['commune'] === $commune['id']): ?>selected<?php endif; ?>
                    >
                        <?= $escapeHtml($commune['nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            Statut
            <select name="statut">
                <option value="">Tous les statuts</option>
                <?php foreach ($status_options as $status): ?>
                    <option
                        value="<?= $escapeHtml($status['code']) ?>"
                        <?php if ($filters['statut'] === $status['code']): ?>selected<?php endif; ?>
                    >
                        <?= $escapeHtml($status['libelle']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            Date minimale
            <input type="date" name="date_min" value="<?= $escapeHtml($filters['date_min']) ?>">
        </label>
        <label>
            Date maximale
            <input type="date" name="date_max" value="<?= $escapeHtml($filters['date_max']) ?>">
        </label>
    </div>
    <div class="problem-filter-actions">
        <button type="submit">Filtrer</button>
        <a href="<?= $escapeHtml($base_url) ?>problemes">Réinitialiser</a>
    </div>
</form>

<?php if ($problemes === []): ?>
    <div class="card">
        <p>Aucun problème signalé pour le moment.</p>
    </div>
<?php else: ?>
    <?php foreach ($problemes as $probleme): ?>
        <article class="card problem-card">
            <a
                class="problem-card-link"
                href="<?= $escapeHtml($base_url) ?>problemes/<?= $escapeHtml(rawurlencode($probleme['form_id'])) ?>"
                aria-label="Voir le détail du problème : <?= $escapeHtml($probleme['type_libelle']) ?>"
            >
                <div class="problem-heading">
                    <h2><?= $escapeHtml($probleme['type_libelle']) ?></h2>
                    <span class="problem-status-badge"><?= $escapeHtml($probleme['statut_libelle']) ?></span>
                </div>
                <p><?= $escapeHtml($probleme['description'] ?? 'Aucune description disponible.') ?></p>
                <p class="muted">
                    <?= $escapeHtml($probleme['commune']) ?>
                    · <?= $escapeHtml($probleme['latitude']) ?>, <?= $escapeHtml($probleme['longitude']) ?>
                </p>
                <p class="muted">
                    Signalé le <?= $escapeHtml(date('d/m/Y à H:i', $probleme['date_creation'])) ?>
                </p>
            </a>
            <a
                class="comment-page-link"
                href="<?= $escapeHtml($base_url . 'problemes/' . rawurlencode($probleme['form_id']) . '/commentaires') ?>"
            >
                Commentaires (<?= $escapeHtml($probleme['commentaires_count']) ?>)
            </a>
        </article>
    <?php endforeach; ?>
<?php endif; ?>
<?php if ($total_pages > 1): ?>
    <nav class="problem-pagination" aria-label="Pagination des problèmes">
        <?php if ($previous_page_url !== null): ?>
            <a href="<?= $escapeHtml($previous_page_url) ?>" rel="prev">
                Précédent
            </a>
        <?php endif; ?>
        <span aria-current="page">
            Page <?= $escapeHtml($current_page) ?> sur <?= $escapeHtml($total_pages) ?>
        </span>
        <?php if ($next_page_url !== null): ?>
            <a href="<?= $escapeHtml($next_page_url) ?>" rel="next">
                Suivant
            </a>
        <?php endif; ?>
    </nav>
<?php endif; ?>
<?php
$content = (string) ob_get_clean();
require dirname(__DIR__) . '/layout.php';
