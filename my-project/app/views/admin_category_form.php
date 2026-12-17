<?php
/** @var callable(mixed):string $e */
/** @var callable(string):string $url */
/** @var string $title */
/** @var string $form_action */
/** @var string $csrf */
/** @var array<string,mixed> $form */
/** @var array<int,array<string,mixed>> $categories */
/** @var int|null $category_id */
include __DIR__ . '/partials/layout_start.php';
?>
<section class="page-heading">
    <p class="eyebrow">Administration · Catégories</p>
    <h1><?= $e($title) ?></h1>
</section>
<form class="form-card admin-form" action="<?= $e($form_action) ?>" method="post">
    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
    <label for="category-name">Nom</label>
    <input id="category-name" name="name" maxlength="120" required value="<?= $e($form['name'] ?? '') ?>">
    <label for="category-slug">Identifiant URL (slug)</label>
    <input id="category-slug" name="slug" maxlength="120" pattern="[a-z0-9]+(-[a-z0-9]+)*" required
           value="<?= $e($form['slug'] ?? '') ?>">
    <label for="category-parent">Catégorie parente (facultatif)</label>
    <select id="category-parent" name="parent_id">
        <option value="">Aucune</option>
        <?php foreach ($categories as $category): ?>
            <?php if ($category_id === null || (int) $category['id'] !== $category_id): ?>
                <option value="<?= $e($category['id']) ?>"
                    <?= (string) ($form['parent_id'] ?? '') === (string) $category['id'] ? 'selected' : '' ?>>
                    <?= $e($category['nom']) ?>
                </option>
            <?php endif; ?>
        <?php endforeach; ?>
    </select>
    <label class="stock-filter">
        <input name="active" type="checkbox" value="1" <?= !empty($form['active']) ? 'checked' : '' ?>>
        Catégorie active
    </label>
    <button class="button" type="submit">Enregistrer</button>
    <a class="button button-secondary" href="<?= $e($url('/admin/categories')) ?>">Annuler</a>
</form>
<?php include __DIR__ . '/partials/layout_end.php'; ?>
