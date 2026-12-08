<?php
/** @var array<int, \flight\util\Collection|array<string,mixed>> $accounts */
/** @var array<int, \flight\util\Collection|array<string,mixed>> $roles */
/** @var array<string,string> $filters */
/** @var array<int,string> $errors */
/** @var string|null $notice */
/** @var int $total_accounts */
/** @var int $current_page */
/** @var int $total_pages */
/** @var string $base_url */
/** @var callable(mixed): string $escapeHtml */
$pageTitle = 'Gestion des comptes — UrbanAlert';
$escape = $escapeHtml;
$listUrl = $base_url . 'admin/comptes';
$pageUrl = static function (int $page) use ($listUrl, $filters): string {
    return $listUrl . '?' . http_build_query(array_merge($filters, ['page' => $page]));
};
ob_start();
?>
<section class="card">
    <h1>Gestion des comptes</h1>

    <?php if ($notice !== null): ?>
        <p class="admin-account-message" role="status"><?= $escape($notice) ?></p>
    <?php endif; ?>

    <?php if ($errors !== []): ?>
        <ul class="admin-account-errors" role="alert">
            <?php foreach ($errors as $error): ?>
                <li><?= $escape($error) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <div class="admin-account-actions">
        <a class="admin-button" href="<?= $escape($base_url . 'admin/comptes/nouveau') ?>">Créer un compte</a>
    </div>

    <form class="admin-account-filters" method="get" action="<?= $escape($listUrl) ?>">
        <label for="filter-actif">
            État
            <select id="filter-actif" name="actif">
                <option value="">Tous</option>
                <option value="1" <?= $filters['actif'] === '1' ? 'selected' : '' ?>>Actif</option>
                <option value="0" <?= $filters['actif'] === '0' ? 'selected' : '' ?>>Désactivé</option>
            </select>
        </label>

        <label for="filter-role">
            Rôle
            <select id="filter-role" name="role">
                <option value="">Tous</option>
                <?php foreach ($roles as $role): ?>
                    <option
                        value="<?= $escape($role['id']) ?>"
                        <?= $filters['role'] === $role['id'] ? 'selected' : '' ?>
                    ><?= $escape($role['libelle']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <label for="date-creation-min">
            Créé à partir du
            <input id="date-creation-min" type="date" name="date_creation_min"
                   value="<?= $escape($filters['date_creation_min']) ?>">
        </label>
        <label for="date-creation-max">
            Créé jusqu’au
            <input id="date-creation-max" type="date" name="date_creation_max"
                   value="<?= $escape($filters['date_creation_max']) ?>">
        </label>
        <label for="date-connexion-min">
            Dernière connexion à partir du
            <input id="date-connexion-min" type="date" name="date_derniere_connexion_min"
                   value="<?= $escape($filters['date_derniere_connexion_min']) ?>">
        </label>
        <label for="date-connexion-max">
            Dernière connexion jusqu’au
            <input id="date-connexion-max" type="date" name="date_derniere_connexion_max"
                   value="<?= $escape($filters['date_derniere_connexion_max']) ?>">
        </label>
        <div class="admin-account-actions">
            <button type="submit">Filtrer</button>
            <a href="<?= $escape($listUrl) ?>">Réinitialiser</a>
        </div>
    </form>
</section>

<section class="card">
    <h2>Comptes</h2>
    <p class="muted">
        <?= $escape($total_accounts) ?> compte(s) — page <?= $escape($current_page) ?>
        sur <?= $escape($total_pages) ?>.
    </p>

    <div class="admin-account-table-wrap">
        <table class="admin-account-table">
            <thead>
                <tr>
                    <th>Nom d’utilisateur</th>
                    <th>Nom</th>
                    <th>E-mail</th>
                    <th>Téléphone</th>
                    <th>Commune</th>
                    <th>Rôle</th>
                    <th>État</th>
                    <th>Création</th>
                    <th>Dernière connexion</th>
                    <th>Modifier</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($accounts === []): ?>
                    <tr><td colspan="10">Aucun compte ne correspond aux filtres.</td></tr>
                <?php else: ?>
                    <?php foreach ($accounts as $account): ?>
                        <tr>
                            <td><?= $escape($account['utilisateur']) ?></td>
                            <td><?= $escape(trim((string) $account['prenom'] . ' ' . (string) $account['nom'])) ?></td>
                            <td><?= $escape($account['email'] ?? '') ?></td>
                            <td><?= $escape($account['telephone'] ?? '') ?></td>
                            <td><?= $escape($account['commune'] ?? '') ?></td>
                            <td><?= $escape($account['role_libelle']) ?></td>
                            <td><?= (int) $account['actif'] === 1 ? 'Actif' : 'Désactivé' ?></td>
                            <td><?= $escape(date('d/m/Y H:i', (int) $account['date_creation'])) ?></td>
                            <td>
                                <?= $account['date_derniere_connexion'] === null
                                    ? 'Jamais'
                                    : $escape(date('d/m/Y H:i', (int) $account['date_derniere_connexion'])) ?>
                            </td>
                            <td>
                                <a href="<?= $escape(
                                    $base_url . 'admin/comptes/' . rawurlencode((string) $account['id']) . '/modifier'
                                ) ?>">Modifier</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <nav class="admin-pagination" aria-label="Pagination des comptes">
        <?php if ($current_page > 1): ?>
            <a href="<?= $escape($pageUrl($current_page - 1)) ?>">Page précédente</a>
        <?php endif; ?>
        <?php if ($current_page < $total_pages): ?>
            <a href="<?= $escape($pageUrl($current_page + 1)) ?>">Page suivante</a>
        <?php endif; ?>
    </nav>
</section>
<?php
$content = (string) ob_get_clean();
require dirname(__DIR__, 2) . '/layout.php';
