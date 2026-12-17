<?php
/** @var callable(mixed):string $e */
/** @var callable(string):string $url */
/** @var array{q:string,active:string} $filters */
/** @var int $total */
/** @var array<int,array<string,mixed>> $categories */
/** @var int $page */
/** @var int $pages */
/** @var string $pagination_query */
include __DIR__ . '/partials/layout_start.php';
?>
<section class="page-heading">
    <p class="eyebrow">Administration</p>
    <h1>Catégories</h1>
    <p>Consultez et gérez les catégories du catalogue.</p>
    <a class="button" href="<?= $e($url('/admin/categories/ajouter')) ?>">Ajouter une catégorie</a>
</section>

<form class="filters card" action="<?= $e($url('/admin/categories')) ?>" method="get">
    <div class="filter-grid admin-filter-grid">
        <div>
            <label for="category-search">Nom ou slug</label>
            <input id="category-search" name="q" type="search" maxlength="100" value="<?= $e($filters['q']) ?>">
        </div>
        <div>
            <label for="category-active">État</label>
            <select id="category-active" name="active">
                <option value="">Toutes</option>
                <option value="1" <?= $filters['active'] === '1' ? 'selected' : '' ?>>Actives</option>
                <option value="0" <?= $filters['active'] === '0' ? 'selected' : '' ?>>Inactives</option>
            </select>
        </div>
        <button class="button button-small" type="submit">Filtrer</button>
        <a class="button button-small button-secondary" href="<?= $e($url('/admin/categories')) ?>">Effacer</a>
    </div>
</form>

<p class="muted result-count"><?= $e($total) ?> catégorie(s)</p>
<?php if ($categories === []): ?>
    <p class="empty-state">Aucune catégorie ne correspond à ces filtres.</p>
<?php else: ?>
    <div class="admin-list">
        <?php foreach ($categories as $category): ?>
            <article class="card admin-card">
                <p class="eyebrow">Catégorie #<?= $e($category['id']) ?></p>
                <h2><?= $e($category['nom']) ?></h2>
                <p class="muted">Slug : <?= $e($category['slug']) ?></p>
                <p class="muted">Parente : <?= $e($category['parent_nom'] ?? 'Aucune') ?></p>
                <p class="muted"><?= $e($category['product_count']) ?> produit(s)
                    · <?= (int) $category['active'] === 1 ? 'Active' : 'Inactive' ?></p>
                <a class="button button-secondary button-small"
                   href="<?= $e($url('/admin/categories/' . $category['id'] . '/modifier')) ?>">Modifier</a>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<nav class="pagination" aria-label="Pagination des catégories">
    <?php if ($page > 1): ?>
        <a class="button button-secondary" href="<?= $e($url('/admin/categories?' . $pagination_query . '&page=' . ($page - 1))) ?>">Précédent</a>
    <?php endif; ?>
    <span>Page <?= $e($page) ?> sur <?= $e($pages) ?></span>
    <?php if ($page < $pages): ?>
        <a class="button button-secondary" href="<?= $e($url('/admin/categories?' . $pagination_query . '&page=' . ($page + 1))) ?>">Suivant</a>
    <?php endif; ?>
</nav>
<?php include __DIR__ . '/partials/layout_end.php'; ?>
