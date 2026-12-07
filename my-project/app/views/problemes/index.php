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
 *     commentaires: array<int, array{auteur: string, date_creation: int, texte: string}>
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
/** @var string $csrf_token */
/** @var string $base_url */
/** @var int $current_page */
/** @var int $total_pages */
/** @var string|null $previous_page_url */
/** @var string|null $next_page_url */

$pageTitle = 'Problèmes — UrbanAlert';
$visibleCommentCount = 3;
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
            <button class="comment-toggle" type="button" aria-expanded="false" data-comment-toggle>
                Commentaires (<?= count($probleme['commentaires']) ?>)
            </button>
            <a href="<?= $escapeHtml($base_url . 'problemes/' . rawurlencode($probleme['form_id']) . '/commentaires') ?>">Ouvrir la page des commentaires</a>
            <section class="comment-list" hidden>
                <form class="comment-form" method="post" action="<?= $escapeHtml($base_url) ?>problemes/commentaires">
                    <input type="hidden" name="probleme_id" value="<?= $escapeHtml($probleme['form_id']) ?>">
                    <input type="hidden" name="csrf_token" value="<?= $escapeHtml($csrf_token) ?>">
                    <input type="hidden" name="page" value="<?= $escapeHtml($current_page) ?>">
                    <input type="hidden" name="type" value="<?= $escapeHtml($filters['type']) ?>">
                    <input type="hidden" name="commune" value="<?= $escapeHtml($filters['commune']) ?>">
                    <input type="hidden" name="statut" value="<?= $escapeHtml($filters['statut']) ?>">
                    <input type="hidden" name="date_min" value="<?= $escapeHtml($filters['date_min']) ?>">
                    <input type="hidden" name="date_max" value="<?= $escapeHtml($filters['date_max']) ?>">
                    <label>
                        Ajouter un commentaire
                        <textarea name="texte" rows="3" maxlength="2000" required></textarea>
                    </label>
                    <button type="submit">Publier</button>
                </form>
                <?php if ($probleme['commentaires'] === []): ?>
                    <p class="muted">Aucun commentaire public.</p>
                <?php else: ?>
                    <?php foreach ($probleme['commentaires'] as $commentIndex => $commentaire): ?>
                        <article
                            class="comment-item"
                            <?php if ($commentIndex >= $visibleCommentCount): ?>data-additional-comment hidden<?php endif; ?>
                        >
                            <h3>
                                <?= $escapeHtml($commentaire['auteur']) ?>
                                · <?= $escapeHtml(date('d/m/Y à H:i', $commentaire['date_creation'])) ?>
                            </h3>
                            <p><?= $escapeHtml($commentaire['texte']) ?></p>
                        </article>
                    <?php endforeach; ?>
                    <?php if (count($probleme['commentaires']) > $visibleCommentCount): ?>
                        <button class="comment-more" type="button" data-comment-more>Voir plus</button>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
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
<script nonce="<?= $escapeHtml($csp_nonce) ?>">
document.addEventListener('click', function (event) {
    if (!(event.target instanceof Element)) {
        return;
    }

    const moreToggle = event.target.closest('[data-comment-more]');
    if (moreToggle instanceof HTMLButtonElement) {
        const section = moreToggle.closest('.comment-list');
        if (!(section instanceof HTMLElement)) {
            return;
        }

        section.querySelectorAll('[data-additional-comment]').forEach(function (comment) {
            if (comment instanceof HTMLElement) {
                comment.hidden = false;
            }
        });
        moreToggle.hidden = true;
        return;
    }

    const toggle = event.target.closest('[data-comment-toggle]');
    if (!(toggle instanceof HTMLButtonElement)) {
        return;
    }

    const comments = toggle.nextElementSibling;
    if (!(comments instanceof HTMLElement)) {
        return;
    }

    const expanded = toggle.getAttribute('aria-expanded') === 'true';
    toggle.setAttribute('aria-expanded', expanded ? 'false' : 'true');
    comments.hidden = expanded;
});
</script>
<?php
$content = (string) ob_get_clean();
require dirname(__DIR__) . '/layout.php';
