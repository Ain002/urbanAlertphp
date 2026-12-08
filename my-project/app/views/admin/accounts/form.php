<?php
/** @var string $mode */
/** @var \flight\util\Collection|null $account */
/** @var array<string,string> $values */
/** @var array<int,string> $errors */
/** @var bool $isSelf */
/** @var string $csrfToken */
/** @var array<int,\flight\util\Collection|array<string,mixed>> $roles */
/** @var array<int,\flight\util\Collection|array<string,mixed>> $communes */
/** @var string $base_url */
/** @var callable(mixed): string $escapeHtml */
$pageTitle = $mode === 'create' ? 'Créer un compte — UrbanAlert' : 'Modifier un compte — UrbanAlert';
$escape = $escapeHtml;
$isCreate = $mode === 'create';
$formAction = $isCreate
    ? $base_url . 'admin/comptes/nouveau'
    : $base_url . 'admin/comptes/' . rawurlencode((string) ($account['id'] ?? '')) . '/modifier';
ob_start();
?>
<section class="card">
    <h1><?= $isCreate ? 'Créer un compte' : 'Modifier un compte' ?></h1>

    <?php if ($errors !== []): ?>
        <ul class="admin-account-errors" role="alert">
            <?php foreach ($errors as $error): ?>
                <li><?= $escape($error) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?php if (!$isCreate): ?>
        <dl>
            <dt>Nom d’utilisateur</dt>
            <dd><?= $escape($account['utilisateur'] ?? '') ?></dd>
            <dt>Nom</dt>
            <dd><?= $escape(trim((string) ($account['prenom'] ?? '') . ' ' . (string) ($account['nom'] ?? ''))) ?></dd>
            <dt>E-mail</dt>
            <dd><?= $escape($account['email'] ?? '') ?></dd>
            <dt>Téléphone</dt>
            <dd><?= $escape($account['telephone'] ?? '') ?></dd>
            <?php if ($isSelf): ?>
                <dt>Commune</dt>
                <dd><?= $escape($account['commune'] ?? '') ?></dd>
            <?php endif; ?>
        </dl>
    <?php endif; ?>

    <form class="admin-account-form" method="post" action="<?= $escape($formAction) ?>">
        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">

        <?php if ($isCreate): ?>
            <label for="nom">
                Nom
                <input id="nom" name="nom" type="text" maxlength="100"
                       value="<?= $escape($values['nom']) ?>" required>
            </label>
            <label for="prenom">
                Prénom
                <input id="prenom" name="prenom" type="text" maxlength="100"
                       value="<?= $escape($values['prenom']) ?>" required>
            </label>
            <label for="utilisateur">
                Nom d’utilisateur
                <input id="utilisateur" name="utilisateur" type="text" maxlength="64"
                       autocomplete="username" value="<?= $escape($values['utilisateur']) ?>" required>
            </label>
            <label for="email">
                E-mail (facultatif)
                <input id="email" name="email" type="email" maxlength="254"
                       value="<?= $escape($values['email']) ?>">
            </label>
            <label for="telephone">
                Téléphone (facultatif)
                <input id="telephone" name="telephone" type="tel" maxlength="32"
                       value="<?= $escape($values['telephone']) ?>">
            </label>
        <?php endif; ?>

        <?php if ($isCreate || !$isSelf): ?>
            <label for="commune_id">
                Commune (obligatoire pour les rôles administrateur et gestionnaire)
                <select id="commune_id" name="commune_id">
                    <option value="">Aucune commune</option>
                    <?php foreach ($communes as $commune): ?>
                        <option value="<?= $escape($commune['id']) ?>"
                            <?= $values['commune_id'] === $commune['id'] ? 'selected' : '' ?>>
                            <?= $escape($commune['nom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
        <?php endif; ?>

        <?php if ($isCreate || !$isSelf): ?>
            <label for="role">
                Rôle
                <select id="role" name="role" required>
                    <?php foreach ($roles as $role): ?>
                        <option value="<?= $escape($role['id']) ?>"
                            <?= $values['role'] === $role['id'] ? 'selected' : '' ?>>
                            <?= $escape($role['libelle']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
        <?php else: ?>
            <p>Rôle : <strong><?= $escape($account['role_libelle'] ?? '') ?></strong></p>
            <p class="muted">Vous ne pouvez pas modifier le rôle de votre propre compte.</p>
        <?php endif; ?>

        <?php if (!$isCreate && !$isSelf): ?>
            <label for="actif">
                État du compte
                <select id="actif" name="actif">
                    <option value="1" <?= $values['actif'] === '1' ? 'selected' : '' ?>>Actif</option>
                    <option value="0" <?= $values['actif'] === '0' ? 'selected' : '' ?>>Désactivé</option>
                </select>
            </label>
        <?php elseif (!$isCreate): ?>
            <p>État : <strong><?= (int) ($account['actif'] ?? 0) === 1 ? 'Actif' : 'Désactivé' ?></strong></p>
            <p class="muted">Vous ne pouvez pas désactiver votre propre compte.</p>
        <?php endif; ?>

        <label for="mdp">
            Mot de passe<?= $isCreate ? '' : ' (laisser vide pour ne pas le modifier)' ?>
            <input id="mdp" name="mdp" type="password" minlength="12" maxlength="72"
                   autocomplete="new-password" <?= $isCreate ? 'required' : '' ?>>
        </label>
        <label for="mdp_confirmation">
            Confirmer le mot de passe
            <input id="mdp_confirmation" name="mdp_confirmation" type="password"
                   minlength="12" maxlength="72" autocomplete="new-password" <?= $isCreate ? 'required' : '' ?>>
        </label>

        <div class="admin-account-actions">
            <button type="submit"><?= $isCreate ? 'Créer le compte' : 'Enregistrer les modifications' ?></button>
            <a href="<?= $escape($base_url . 'admin/comptes') ?>">Annuler</a>
        </div>
    </form>
</section>
<?php
$content = (string) ob_get_clean();
require dirname(__DIR__, 2) . '/layout.php';
