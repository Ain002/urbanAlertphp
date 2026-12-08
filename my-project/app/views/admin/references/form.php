<?php
/** @var string $type */
/** @var string $mode */
/** @var array{title:string,singular:string,table:string,key:string,search_columns:array<int,string>,order_by:string,has_final_filter:bool} $resource */
/** @var \flight\util\Collection|null $record */
/** @var array<string,string> $values */
/** @var array<int,string> $errors */
/** @var string $csrfToken */
/** @var string $base_url */
/** @var callable(mixed): string $escapeHtml */
$isCreate = $mode === 'create';
$pageTitle = ($isCreate ? 'Ajouter à ' : 'Modifier ') . $resource['title'] . ' — UrbanAlert';
$escape = $escapeHtml;
$listUrl = $base_url . 'admin/' . rawurlencode($type);
$recordKey = $record === null ? '' : (string) $record[$resource['key']];
$formAction = $isCreate
    ? $listUrl . '/nouveau'
    : $listUrl . '/' . rawurlencode($recordKey) . '/modifier';
ob_start();
?>
<section class="card">
    <h1><?= $isCreate ? 'Ajouter à ' . $escape($resource['title']) : 'Modifier — ' . $escape($resource['singular']) ?></h1>

    <?php if ($errors !== []): ?>
        <ul class="admin-reference-errors" role="alert">
            <?php foreach ($errors as $error): ?>
                <li><?= $escape($error) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form class="admin-reference-form" method="post" action="<?= $escape($formAction) ?>">
        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">

        <?php if ($type === 'communes'): ?>
            <label for="nom">
                Nom
                <input id="nom" name="nom" type="text" maxlength="100"
                       value="<?= $escape($values['nom']) ?>" required>
            </label>
            <label for="devise">
                Devise
                <input id="devise" name="devise" type="text" maxlength="10"
                       value="<?= $escape($values['devise']) ?>" required>
            </label>
        <?php else: ?>
            <?php if ($isCreate): ?>
                <label for="code">
                    Code
                    <input id="code" name="code" type="text" maxlength="64"
                           pattern="[a-z][a-z0-9_-]*" value="<?= $escape($values['code']) ?>" required>
                </label>
            <?php else: ?>
                <p>Code : <strong><?= $escape($recordKey) ?></strong></p>
                <p class="muted">Le code ne peut pas être modifié car il identifie cet élément.</p>
            <?php endif; ?>

            <label for="libelle">
                Libellé
                <input id="libelle" name="libelle" type="text" maxlength="100"
                       value="<?= $escape($values['libelle']) ?>" required>
            </label>

            <?php if ($type === 'statuts'): ?>
                <label for="ordre">
                    Ordre d’affichage
                    <input id="ordre" name="ordre" type="number" min="1" max="2147483647"
                           value="<?= $escape($values['ordre']) ?>" required>
                </label>
                <label for="est_final">
                    Statut final
                    <select id="est_final" name="est_final" required>
                        <option value="0" <?= $values['est_final'] === '0' ? 'selected' : '' ?>>Non</option>
                        <option value="1" <?= $values['est_final'] === '1' ? 'selected' : '' ?>>Oui</option>
                    </select>
                </label>
            <?php endif; ?>
        <?php endif; ?>

        <div class="admin-account-actions">
            <button type="submit"><?= $isCreate ? 'Ajouter' : 'Enregistrer' ?></button>
            <a href="<?= $escape($listUrl) ?>">Annuler</a>
        </div>
    </form>
</section>
<?php
$content = (string) ob_get_clean();
require dirname(__DIR__, 2) . '/layout.php';
