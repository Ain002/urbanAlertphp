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
/** @var callable(mixed): string $escapeHtml */
/** @var string $csp_nonce */
/** @var string $csrf_token */
/** @var string $base_url */

$pageTitle = 'Problèmes — UrbanAlert';
$visibleCommentCount = 3;
ob_start();
?>
<h1>Problèmes signalés</h1>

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
            <section class="comment-list" hidden>
                <form class="comment-form" method="post" action="<?= $escapeHtml($base_url) ?>problemes/commentaires">
                    <input type="hidden" name="probleme_id" value="<?= $escapeHtml($probleme['form_id']) ?>">
                    <input type="hidden" name="csrf_token" value="<?= $escapeHtml($csrf_token) ?>">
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
