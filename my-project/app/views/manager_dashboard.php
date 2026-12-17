<?php
/** @var callable(mixed):string $e */
/** @var callable(string):string $url */
/** @var array{today:float,month:float,year:float} $totals */
include __DIR__ . '/partials/layout_start.php';
?>
<section class="page-heading">
    <p class="eyebrow">Espace gestionnaire</p>
    <h1>Tableau de bord</h1>
    <p>Chiffre d’affaires TTC des commandes confirmées ou expédiées.</p>
</section>
<section class="revenue-grid" aria-label="Chiffre d’affaires">
    <article class="card revenue-card">
        <p class="eyebrow">Aujourd’hui</p>
        <p class="revenue-value"><?= number_format((float) $totals['today'], 2, ',', ' ') ?> €</p>
    </article>
    <article class="card revenue-card">
        <p class="eyebrow">Ce mois-ci</p>
        <p class="revenue-value"><?= number_format((float) $totals['month'], 2, ',', ' ') ?> €</p>
    </article>
    <article class="card revenue-card">
        <p class="eyebrow">Cette année</p>
        <p class="revenue-value"><?= number_format((float) $totals['year'], 2, ',', ' ') ?> €</p>
    </article>
</section>
<a class="button" href="<?= $e($url('/gestionnaire/commandes')) ?>">Voir les commandes</a>
<?php include __DIR__ . '/partials/layout_end.php'; ?>
