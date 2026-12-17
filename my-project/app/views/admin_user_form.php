<?php
/** @var callable(mixed):string $e */
/** @var callable(string):string $url */
/** @var string $title */
/** @var string $form_action */
/** @var string $csrf */
/** @var array<string,mixed> $form */
/** @var array<int,array<string,mixed>> $roles */
/** @var int|null $user_id */
include __DIR__ . '/partials/layout_start.php';
?>
<section class="page-heading">
    <p class="eyebrow">Administration · Utilisateurs</p>
    <h1><?= $e($title) ?></h1>
</section>
<form class="form-card admin-form" action="<?= $e($form_action) ?>" method="post">
    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
    <label for="user-name">Nom</label>
    <input id="user-name" name="name" maxlength="120" required value="<?= $e($form['name'] ?? '') ?>">
    <label for="user-email">Adresse e-mail</label>
    <input id="user-email" name="email" type="email" maxlength="254" required value="<?= $e($form['email'] ?? '') ?>">
    <label for="user-role">Rôle</label>
    <select id="user-role" name="role_id" required>
        <?php foreach ($roles as $role): ?>
            <option value="<?= $e($role['id']) ?>"
                <?= (string) ($form['role_id'] ?? '2') === (string) $role['id'] ? 'selected' : '' ?>>
                <?= $e($role['libelle']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <?php if ($user_id !== null): ?>
        <label class="stock-filter">
            <input name="active" type="checkbox" value="1" <?= !empty($form['active']) ? 'checked' : '' ?>>
            Compte actif
        </label>
    <?php endif; ?>
    <label for="user-password"><?= $user_id === null ? 'Mot de passe' : 'Nouveau mot de passe (facultatif)' ?></label>
    <input id="user-password" name="password" type="password" minlength="8" maxlength="72"
           <?= $user_id === null ? 'required' : '' ?>>
    <button class="button" type="submit">Enregistrer</button>
    <a class="button button-secondary" href="<?= $e($url('/admin/utilisateurs')) ?>">Annuler</a>
</form>
<?php include __DIR__ . '/partials/layout_end.php'; ?>
