<?php
/** @var array{id: string, commune_id: string, type_libelle: string, commune: string} $probleme */
/** @var list<array{texte: string, visibilite: string, date_creation: int, auteur: string|null}> $commentaires */
/** @var bool $can_write_internal */
/** @var string $csrf_token */
/** @var string $base_url */
/** @var callable(mixed): string $escapeHtml */
$pageTitle = 'Commentaires — UrbanAlert';
ob_start();
?>
<a href="<?= $escapeHtml($base_url . 'problemes/' . rawurlencode($probleme['id'])) ?>">Retour au problème</a>
<h1>Commentaires : <?= $escapeHtml($probleme['type_libelle']) ?></h1>
<p><?= $escapeHtml($probleme['commune']) ?></p>
<form class="card comments-form" method="post" action="<?= $escapeHtml($base_url . 'problemes/commentaires') ?>">
    <input type="hidden" name="probleme_id" value="<?= $escapeHtml($probleme['id']) ?>">
    <input type="hidden" name="csrf_token" value="<?= $escapeHtml($csrf_token) ?>">
    <input type="hidden" name="return_to" value="/problemes/<?= $escapeHtml(rawurlencode($probleme['id'])) ?>/commentaires">
    <label for="comment-text">Ajouter un commentaire</label>
    <textarea id="comment-text" name="texte" rows="4" maxlength="2000" required></textarea>
    <button type="submit">Publier</button>
</form>
<?php if ($commentaires === []): ?>
    <p class="card">Aucun commentaire visible.</p>
<?php else: ?>
    <?php foreach ($commentaires as $commentaire): ?>
        <article class="card">
            <p class="muted">
                <?= $escapeHtml($commentaire['auteur'] ?? 'utilisateur anonyme') ?>
                · <?= $escapeHtml(date('d/m/Y à H:i', $commentaire['date_creation'])) ?>
                <?php if ($commentaire['visibilite'] === 'interne'): ?> · Interne<?php endif; ?>
            </p>
            <p><?= $escapeHtml($commentaire['texte']) ?></p>
        </article>
    <?php endforeach; ?>
<?php endif; ?>
<?php
$content = (string) ob_get_clean();
require dirname(__DIR__) . '/layout.php';
