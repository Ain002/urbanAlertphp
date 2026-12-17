<?php
/** @var callable(mixed):string $e */
/** @var callable(string):string $url */
/** @var array<int,array<string,mixed>> $categories */
/** @var array{q:string,category_id:string,active:string,min_price:string,max_price:string,in_stock:bool} $filters */
/** @var int $total */
/** @var int $page */
/** @var int $pages */
/** @var string $pagination_query */
/** @var array<int,array<string,mixed>> $products */
include __DIR__ . '/partials/layout_start.php';
?>
<section class="page-heading">
    <p class="eyebrow">Administration</p>
    <h1>Produits</h1>
    <p>Consultez et gérez les produits du catalogue.</p>
    <a class="button" href="<?= $e($url('/admin/produits/ajouter')) ?>">Ajouter un produit</a>
</section>

<form class="filters card" action="<?= $e($url('/admin/produits')) ?>" method="get">
    <div class="filter-grid admin-filter-grid">
        <div>
            <label for="product-search">Nom ou référence</label>
            <input id="product-search" name="q" type="search" maxlength="100" value="<?= $e($filters['q']) ?>">
        </div>
        <div>
            <label for="product-category">Catégorie</label>
            <select id="product-category" name="category_id">
                <option value="">Toutes</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= $e($category['id']) ?>"
                        <?= (string) $filters['category_id'] === (string) $category['id'] ? 'selected' : '' ?>>
                        <?= $e($category['nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="product-active">État</label>
            <select id="product-active" name="active">
                <option value="">Tous</option>
                <option value="1" <?= $filters['active'] === '1' ? 'selected' : '' ?>>Actifs</option>
                <option value="0" <?= $filters['active'] === '0' ? 'selected' : '' ?>>Inactifs</option>
            </select>
        </div>
        <div>
            <label for="product-min-price">Prix min. HT (€)</label>
            <input id="product-min-price" name="min_price" type="number" min="0" step="0.01"
                   value="<?= $e($filters['min_price']) ?>">
        </div>
        <div>
            <label for="product-max-price">Prix max. HT (€)</label>
            <input id="product-max-price" name="max_price" type="number" min="0" step="0.01"
                   value="<?= $e($filters['max_price']) ?>">
        </div>
        <label class="stock-filter">
            <input name="in_stock" type="checkbox" value="1" <?= $filters['in_stock'] ? 'checked' : '' ?>>
            En stock
        </label>
        <button class="button button-small" type="submit">Filtrer</button>
        <a class="button button-small button-secondary" href="<?= $e($url('/admin/produits')) ?>">Effacer</a>
    </div>
</form>

<p class="muted result-count"><?= $e($total) ?> produit(s)</p>
<?php if ($products === []): ?>
    <p class="empty-state">Aucun produit ne correspond à ces filtres.</p>
<?php else: ?>
    <div class="product-grid">
        <?php foreach ($products as $product): ?>
            <article class="card product-card">
                <p class="eyebrow"><?= $e($product['reference']) ?></p>
                <h2><?= $e($product['nom']) ?></h2>
                <p class="category-label"><?= $e($product['categorie_nom'] ?? 'Sans catégorie') ?></p>
                <p><?= $e($product['description']) ?></p>
                <p class="price"><?= number_format((float) $product['prix_ht'], 2, ',', ' ') ?> € <span>HT</span></p>
                <p class="muted">TVA <?= $e($product['taux_tva']) ?> % · Stock <?= $e($product['stock']) ?>
                    · Minimum <?= $e($product['quantite_mini']) ?></p>
                <p class="muted"><?= (int) $product['actif'] === 1 ? 'Actif' : 'Inactif' ?></p>
                <a class="button button-secondary button-small"
                   href="<?= $e($url('/admin/produits/' . $product['id'] . '/modifier')) ?>">Modifier</a>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<nav class="pagination" aria-label="Pagination des produits">
    <?php if ($page > 1): ?>
        <a class="button button-secondary" href="<?= $e($url('/admin/produits?' . $pagination_query . '&page=' . ($page - 1))) ?>">Précédent</a>
    <?php endif; ?>
    <span>Page <?= $e($page) ?> sur <?= $e($pages) ?></span>
    <?php if ($page < $pages): ?>
        <a class="button button-secondary" href="<?= $e($url('/admin/produits?' . $pagination_query . '&page=' . ($page + 1))) ?>">Suivant</a>
    <?php endif; ?>
</nav>
<?php include __DIR__ . '/partials/layout_end.php'; ?>
