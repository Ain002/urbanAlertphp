<?php
/** @var callable(mixed):string $e */
/** @var callable(string):string $url */
/** @var bool $manage_statuses */
/** @var string $title */
/** @var string $order_path */
/** @var array{q:string,status_id:string} $filters */
/** @var array<int,array<string,mixed>> $statuses */
/** @var int $total */
/** @var array<int,array<string,mixed>> $orders */
/** @var int $page */
/** @var int $pages */
/** @var string $pagination_query */
/** @var string $csrf */
include __DIR__ . '/partials/layout_start.php';
?>
<section class="page-heading">
    <p class="eyebrow"><?= $manage_statuses ? 'Gestion des commandes' : 'Espace client' ?></p>
    <h1><?= $e($title) ?></h1>
</section>

<form class="filters card" action="<?= $e($url($order_path)) ?>" method="get">
    <div class="filter-grid admin-filter-grid">
        <div>
            <label for="order-search"><?= $manage_statuses ? 'Référence, client ou e-mail' : 'Référence' ?></label>
            <input id="order-search" name="q" type="search" maxlength="100" value="<?= $e($filters['q']) ?>">
        </div>
        <div>
            <label for="order-status">Statut</label>
            <select id="order-status" name="status_id">
                <option value="">Tous les statuts</option>
                <?php foreach ($statuses as $status): ?>
                    <option value="<?= $e($status['id']) ?>"
                        <?= (string) $filters['status_id'] === (string) $status['id'] ? 'selected' : '' ?>>
                        <?= $e($status['libelle']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="button button-small" type="submit">Filtrer</button>
        <a class="button button-small button-secondary" href="<?= $e($url($order_path)) ?>">Effacer</a>
    </div>
</form>

<p class="muted result-count"><?= $e($total) ?> commande(s)</p>
<?php if ($orders === []): ?>
    <p class="empty-state">Aucune commande ne correspond à ces filtres.</p>
<?php else: ?>
    <div class="order-list">
        <?php foreach ($orders as $order): ?>
            <article class="card order-card">
                <div class="order-heading">
                    <div>
                        <h2><?= $e($order['reference']) ?></h2>
                        <?php if ($manage_statuses): ?>
                            <p><?= $e($order['client_nom']) ?> · <?= $e($order['client_email']) ?></p>
                        <?php endif; ?>
                        <p class="muted">Passée le <?= $e($order['cree_le']) ?></p>
                    </div>
                    <span class="status"><?= $e($order['statut_libelle']) ?></span>
                </div>
                <ul class="line-list">
                    <?php foreach ($order['lignes'] as $line): ?>
                        <li>
                            <span><?= $e($line['produit_nom']) ?> × <?= $e($line['quantite']) ?></span>
                            <span><?= number_format((float) $line['total_ligne'], 2, ',', ' ') ?> € HT</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <p class="totals">
                    Total HT <?= number_format((float) $order['total_ht'], 2, ',', ' ') ?> €
                    · TVA <?= number_format((float) $order['total_tva'], 2, ',', ' ') ?> €
                    · <strong>TTC <?= number_format((float) $order['total_ttc'], 2, ',', ' ') ?> €</strong>
                </p>
                <?php if ($order['note'] !== ''): ?>
                    <p class="muted">Note : <?= $e($order['note']) ?></p>
                <?php endif; ?>
                <?php if ($manage_statuses && count($order['admin_statuses']) > 1): ?>
                    <form class="status-form" action="<?= $e($url($order_path . '/' . $order['id'] . '/statut')) ?>" method="post">
                        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                        <label for="status-<?= $e($order['id']) ?>">Faire évoluer le statut</label>
                        <select id="status-<?= $e($order['id']) ?>" name="statut_id">
                            <?php foreach ($order['admin_statuses'] as $status): ?>
                                <option value="<?= $e($status['id']) ?>"
                                    <?= (int) $order['statut_id'] === (int) $status['id'] ? 'selected' : '' ?>>
                                    <?= $e($status['libelle']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button class="button button-small" type="submit">Enregistrer</button>
                    </form>
                <?php elseif (!$manage_statuses && !empty($order['can_cancel'])): ?>
                    <form class="status-form" action="<?= $e($url('/mes-commandes/' . $order['id'] . '/annuler')) ?>" method="post">
                        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                        <button class="button button-secondary" type="submit">Annuler la commande</button>
                    </form>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<nav class="pagination" aria-label="Pagination des commandes">
    <?php if ($page > 1): ?>
        <a class="button button-secondary" href="<?= $e($url($order_path . '?' . $pagination_query . '&page=' . ($page - 1))) ?>">Précédent</a>
    <?php endif; ?>
    <span>Page <?= $e($page) ?> sur <?= $e($pages) ?></span>
    <?php if ($page < $pages): ?>
        <a class="button button-secondary" href="<?= $e($url($order_path . '?' . $pagination_query . '&page=' . ($page + 1))) ?>">Suivant</a>
    <?php endif; ?>
</nav>
<?php include __DIR__ . '/partials/layout_end.php'; ?>
