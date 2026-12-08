<?php
/** @var string $type */
/** @var array{title:string,singular:string,table:string,key:string,search_columns:array<int,string>,order_by:string,has_final_filter:bool} $resource */
/** @var array<int, \flight\util\Collection|array<string,mixed>> $records */
/** @var array{q:string,est_final:string} $filters */
/** @var array<int,string> $errors */
/** @var string|null $notice */
/** @var int $total_items */
/** @var int $current_page */
/** @var int $total_pages */
/** @var string $base_url */
/** @var callable(mixed): string $escapeHtml */
$pageTitle = $resource['title'] . ' — UrbanAlert';
$escape = $escapeHtml;
$listUrl = $base_url . 'admin/' . rawurlencode($type);
$pageUrl = static function (int $page) use ($listUrl, $filters): string {
    return $listUrl . '?' . http_build_query(array_merge($filters, ['page' => $page]));
};
ob_start();
?>
<section class="card">
    <h1><?= $escape($resource['title']) ?></h1>

    <?php if ($notice !== null): ?>
        <p class="admin-reference-message" role="status"><?= $escape($notice) ?></p>
    <?php endif; ?>

    <?php if ($errors !== []): ?>
        <ul class="admin-reference-errors" role="alert">
            <?php foreach ($errors as $error): ?>
                <li><?= $escape($error) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <div class="admin-account-actions">
        <a class="admin-button" href="<?= $escape($listUrl . '/nouveau') ?>">
            Ajouter un élément
        </a>
    </div>

    <form class="admin-reference-filters" method="get" action="<?= $escape($listUrl) ?>">
        <label for="reference-search">
            Rechercher
            <input id="reference-search" name="q" type="search" value="<?= $escape($filters['q']) ?>">
        </label>

        <?php if ($type === 'statuts'): ?>
            <label for="reference-final">
                Statut final
                <select id="reference-final" name="est_final">
                    <option value="">Tous</option>
                    <option value="1" <?= $filters['est_final'] === '1' ? 'selected' : '' ?>>Oui</option>
                    <option value="0" <?= $filters['est_final'] === '0' ? 'selected' : '' ?>>Non</option>
                </select>
            </label>
        <?php endif; ?>

        <div class="admin-account-actions">
            <button type="submit">Filtrer</button>
            <a href="<?= $escape($listUrl) ?>">Réinitialiser</a>
        </div>
    </form>
</section>

<section class="card">
    <h2><?= $escape($resource['title']) ?></h2>
    <p class="muted">
        <?= $escape($total_items) ?> élément(s) — page <?= $escape($current_page) ?>
        sur <?= $escape($total_pages) ?>.
    </p>

    <div class="admin-reference-table-wrap">
        <table class="admin-reference-table">
            <thead>
                <tr>
                    <?php if ($type === 'communes'): ?>
                        <th>Nom</th>
                        <th>Devise</th>
                        <th>Création</th>
                    <?php elseif ($type === 'types-problemes'): ?>
                        <th>Code</th>
                        <th>Libellé</th>
                    <?php else: ?>
                        <th>Code</th>
                        <th>Libellé</th>
                        <th>Ordre</th>
                        <th>Final</th>
                    <?php endif; ?>
                    <th>Modifier</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($records === []): ?>
                    <tr>
                        <td colspan="<?= $type === 'statuts' ? '5' : ($type === 'communes' ? '4' : '3') ?>">
                            Aucun élément ne correspond aux filtres.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($records as $record): ?>
                        <?php $key = (string) $record[$resource['key']]; ?>
                        <tr>
                            <?php if ($type === 'communes'): ?>
                                <td><?= $escape($record['nom']) ?></td>
                                <td><?= $escape($record['devise']) ?></td>
                                <td><?= $escape(date('d/m/Y H:i', (int) $record['date_creation'])) ?></td>
                            <?php elseif ($type === 'types-problemes'): ?>
                                <td><?= $escape($record['code']) ?></td>
                                <td><?= $escape($record['libelle']) ?></td>
                            <?php else: ?>
                                <td><?= $escape($record['code']) ?></td>
                                <td><?= $escape($record['libelle']) ?></td>
                                <td><?= $escape($record['ordre']) ?></td>
                                <td><?= (int) $record['est_final'] === 1 ? 'Oui' : 'Non' ?></td>
                            <?php endif; ?>
                            <td>
                                <a href="<?= $escape(
                                    $listUrl . '/' . rawurlencode($key) . '/modifier'
                                ) ?>">Modifier</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <nav class="admin-pagination" aria-label="Pagination">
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
