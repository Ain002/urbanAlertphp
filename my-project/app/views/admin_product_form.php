<?php
/** @var callable(mixed):string $e */
/** @var callable(string):string $url */
/** @var string $title */
/** @var string $form_action */
/** @var string $csrf */
/** @var array<string,mixed> $form */
/** @var array<int,array<string,mixed>> $categories */
include __DIR__ . '/partials/layout_start.php';
?>
<section class="page-heading">
    <p class="eyebrow">Administration · Produits</p>
    <h1><?= $e($title) ?></h1>
</section>
<form class="form-card admin-form" action="<?= $e($form_action) ?>" method="post">
    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
    <label for="product-reference">Référence</label>
    <input id="product-reference" name="reference" maxlength="80" required value="<?= $e($form['reference'] ?? '') ?>">
    <label for="product-name">Nom</label>
    <input id="product-name" name="name" maxlength="120" required value="<?= $e($form['name'] ?? '') ?>">
    <label for="product-description">Description</label>
    <textarea id="product-description" name="description" maxlength="2000" rows="4"><?= $e($form['description'] ?? '') ?></textarea>
    <label for="product-category">Catégorie</label>
    <select id="product-category" name="category_id" required>
        <option value="">Choisir une catégorie</option>
        <?php foreach ($categories as $category): ?>
            <option value="<?= $e($category['id']) ?>"
                <?= (string) ($form['category_id'] ?? '') === (string) $category['id'] ? 'selected' : '' ?>>
                <?= $e($category['nom']) ?><?= (int) $category['active'] === 1 ? '' : ' (inactive)' ?>
            </option>
        <?php endforeach; ?>
    </select>
    <label for="product-price">Prix HT (€)</label>
    <input id="product-price" name="price" type="number" min="0" step="0.01" required value="<?= $e($form['price'] ?? '') ?>">
    <label for="product-tax">TVA (%)</label>
    <input id="product-tax" name="tax_rate" type="number" min="0" max="100" step="0.01" required value="<?= $e($form['tax_rate'] ?? '20') ?>">
    <label for="product-stock">Stock</label>
    <input id="product-stock" name="stock" type="number" min="0" step="1" required value="<?= $e($form['stock'] ?? '0') ?>">
    <label for="product-minimum">Quantité minimale</label>
    <input id="product-minimum" name="minimum_quantity" type="number" min="1" step="1" required value="<?= $e($form['minimum_quantity'] ?? '1') ?>">
    <label class="stock-filter">
        <input name="active" type="checkbox" value="1" <?= !empty($form['active']) ? 'checked' : '' ?>>
        Produit actif
    </label>
    <button class="button" type="submit">Enregistrer</button>
    <a class="button button-secondary" href="<?= $e($url('/admin/produits')) ?>">Annuler</a>
</form>
<?php include __DIR__ . '/partials/layout_end.php'; ?>
