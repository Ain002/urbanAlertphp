<?php
/** @var string $base_url */
/** @var string $title */
/** @var array<string,mixed>|null $current_user */
/** @var int $cart_count */
/** @var string $csrf */
/** @var string $flash */
/** @var string $flash_type */
$e = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$root = rtrim((string) $base_url, '/');
$url = static function (string $path) use ($root): string {
    return $root . $path;
};
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $e($title) ?> · Grossiste</title>
    <link rel="stylesheet" href="<?= $e($url('/assets/app.css')) ?>">
</head>
<body>
<header class="site-header">
    <a class="brand" href="<?= $e($url('/')) ?>">Grossiste</a>
    <nav aria-label="Navigation principale">
        <?php if ($current_user !== null && (int) $current_user['role_id'] === 1): ?>
            <a href="<?= $e($url('/admin/produits')) ?>">Produits</a>
            <a href="<?= $e($url('/admin/categories')) ?>">Catégories</a>
            <a href="<?= $e($url('/admin/commandes')) ?>">Commandes</a>
            <a href="<?= $e($url('/admin/utilisateurs')) ?>">Utilisateurs</a>
        <?php elseif ($current_user !== null && (int) $current_user['role_id'] === 3): ?>
            <a href="<?= $e($url('/gestionnaire')) ?>">Tableau de bord</a>
            <a href="<?= $e($url('/gestionnaire/commandes')) ?>">Commandes</a>
        <?php elseif ($current_user !== null): ?>
            <a href="<?= $e($url('/')) ?>">Produits</a>
            <a href="<?= $e($url('/mes-commandes')) ?>">Mes commandes</a>
            <a href="<?= $e($url('/panier')) ?>">Mon panier <span class="cart-badge"><?= $e($cart_count) ?></span></a>
        <?php else: ?>
            <a href="<?= $e($url('/')) ?>">Produits</a>
            <a href="<?= $e($url('/connexion')) ?>">Connexion</a>
            <a class="button button-small" href="<?= $e($url('/inscription')) ?>">Créer un compte</a>
        <?php endif; ?>
        <?php if ($current_user !== null): ?>
            <span class="welcome">Bonjour <?= $e($current_user['nom']) ?></span>
            <form class="inline-form" action="<?= $e($url('/deconnexion')) ?>" method="post">
                <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                <button class="link-button" type="submit">Déconnexion</button>
            </form>
        <?php endif; ?>
    </nav>
</header>
<main class="container">
    <?php if ($flash !== ''): ?>
        <p class="notice <?= $e($flash_type) ?>" role="<?= $flash_type === 'error' ? 'alert' : 'status' ?>">
            <?= $e($flash) ?>
        </p>
    <?php endif; ?>
    <?php if (isset($error) && $error !== ''): ?>
        <p class="notice error" role="alert"><?= $e($error) ?></p>
    <?php endif; ?>
