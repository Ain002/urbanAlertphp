<?php
/** @var callable(mixed):string $e */
/** @var callable(string):string $url */
/** @var array{q:string,role_id:string,active:string} $filters */
/** @var array<int,array<string,mixed>> $roles */
/** @var int $total */
/** @var array<int,array<string,mixed>> $users */
/** @var int $page */
/** @var int $pages */
/** @var string $pagination_query */
include __DIR__ . '/partials/layout_start.php';
?>
<section class="page-heading">
    <p class="eyebrow">Administration</p>
    <h1>Utilisateurs</h1>
    <p>Créez des comptes client, gestionnaire ou administrateur et gérez leurs accès.</p>
    <a class="button" href="<?= $e($url('/admin/utilisateurs/ajouter')) ?>">Ajouter un utilisateur</a>
</section>

<form class="filters card" action="<?= $e($url('/admin/utilisateurs')) ?>" method="get">
    <div class="filter-grid admin-filter-grid">
        <div>
            <label for="user-search">Nom ou adresse e-mail</label>
            <input id="user-search" name="q" type="search" maxlength="100" value="<?= $e($filters['q']) ?>">
        </div>
        <div>
            <label for="user-role">Rôle</label>
            <select id="user-role" name="role_id">
                <option value="">Tous</option>
                <?php foreach ($roles as $role): ?>
                    <option value="<?= $e($role['id']) ?>"
                        <?= (string) $filters['role_id'] === (string) $role['id'] ? 'selected' : '' ?>>
                        <?= $e($role['libelle']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="user-active">État</label>
            <select id="user-active" name="active">
                <option value="">Tous</option>
                <option value="1" <?= $filters['active'] === '1' ? 'selected' : '' ?>>Actifs</option>
                <option value="0" <?= $filters['active'] === '0' ? 'selected' : '' ?>>Inactifs</option>
            </select>
        </div>
        <button class="button button-small" type="submit">Filtrer</button>
        <a class="button button-small button-secondary" href="<?= $e($url('/admin/utilisateurs')) ?>">Effacer</a>
    </div>
</form>

<p class="muted result-count"><?= $e($total) ?> utilisateur(s)</p>
<?php if ($users === []): ?>
    <p class="empty-state">Aucun utilisateur ne correspond à ces filtres.</p>
<?php else: ?>
    <div class="admin-list">
        <?php foreach ($users as $user): ?>
            <article class="card admin-card">
                <p class="eyebrow"><?= $e($user['role_libelle']) ?></p>
                <h2><?= $e($user['nom']) ?></h2>
                <p><?= $e($user['email']) ?></p>
                <p class="muted">Compte <?= (int) $user['actif'] === 1 ? 'actif' : 'inactif' ?>
                    · E-mail <?= (int) $user['email_verifie'] === 1 ? 'vérifié' : 'non vérifié' ?></p>
                <a class="button button-secondary button-small"
                   href="<?= $e($url('/admin/utilisateurs/' . $user['id'] . '/modifier')) ?>">Modifier</a>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<nav class="pagination" aria-label="Pagination des utilisateurs">
    <?php if ($page > 1): ?>
        <a class="button button-secondary" href="<?= $e($url('/admin/utilisateurs?' . $pagination_query . '&page=' . ($page - 1))) ?>">Précédent</a>
    <?php endif; ?>
    <span>Page <?= $e($page) ?> sur <?= $e($pages) ?></span>
    <?php if ($page < $pages): ?>
        <a class="button button-secondary" href="<?= $e($url('/admin/utilisateurs?' . $pagination_query . '&page=' . ($page + 1))) ?>">Suivant</a>
    <?php endif; ?>
</nav>
<?php include __DIR__ . '/partials/layout_end.php'; ?>
