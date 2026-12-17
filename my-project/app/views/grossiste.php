<?php

/** @var string $base_url */
/** @var string $title */
/** @var string $view */
/** @var array<string,mixed>|null $current_user */
/** @var string $csrf */
/** @var string $flash */
/** @var string $flash_type */
/** @var string $error */
/** @var string $success */
/** @var array<int,array<string,mixed>> $products */
/** @var array<int,array<string,mixed>> $categories */
/** @var array<int,array<string,mixed>> $orders */
/** @var array<int,array<string,mixed>> $users */
/** @var array<int,array<string,mixed>> $roles */
/** @var array<string,mixed> $filters */
/** @var string $admin_tab */
/** @var int $total_products */
/** @var int $page */
/** @var int $pages */
/** @var string $pagination_query */
/** @var int $cart_count */
/** @var array<int,array<string,mixed>> $items */
/** @var array<int,int> $unavailable */
/** @var array<int,string> $errors */
/** @var float $total_ht */
/** @var float $total_tva */
/** @var float $total_ttc */
/** @var bool $can_order */
/** @var array<string,string> $old */
/** @var string $token */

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
    <?php if (isset($success) && $success !== ''): ?>
        <p class="notice success" role="status"><?= $e($success) ?></p>
    <?php endif; ?>

    <?php if ($view === 'catalog'): ?>
        <section class="page-heading">
            <p class="eyebrow">Catalogue professionnel</p>
            <h1>Produits en gros</h1>
            <p>Choisissez vos produits et les quantités souhaitées. Les prix sont affichés hors taxes.</p>
        </section>
        <form class="filters card" action="<?= $e($url('/')) ?>" method="get">
            <div class="filter-grid">
                <div>
                    <label for="search">Rechercher un produit</label>
                    <input id="search" name="q" type="search" maxlength="100"
                           placeholder="Nom du produit" value="<?= $e($filters['q'] ?? '') ?>">
                </div>
                <div>
                    <label for="category">Catégorie</label>
                    <select id="category" name="category_id">
                        <option value="">Toutes les catégories</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= $e($category['id']) ?>"
                                <?= (string) ($filters['category_id'] ?? '') === (string) $category['id'] ? 'selected' : '' ?>>
                                <?= $e($category['nom']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="min-price">Prix minimum HT (€)</label>
                    <input id="min-price" name="min_price" type="number" min="0" step="0.01"
                           value="<?= $e($filters['min_price'] ?? '') ?>">
                </div>
                <div>
                    <label for="max-price">Prix maximum HT (€)</label>
                    <input id="max-price" name="max_price" type="number" min="0" step="0.01"
                           value="<?= $e($filters['max_price'] ?? '') ?>">
                </div>
                <label class="stock-filter">
                    <input name="in_stock" type="checkbox" value="1" <?= !empty($filters['in_stock']) ? 'checked' : '' ?>>
                    En stock uniquement
                </label>
                <button class="button button-small" type="submit">Filtrer</button>
                <a class="button button-small button-secondary" href="<?= $e($url('/')) ?>">Effacer</a>
            </div>
        </form>
        <p class="muted result-count"><?= $e($total_products) ?> produit(s) trouvé(s)</p>
        <?php if ($products === []): ?>
            <p class="empty-state">Aucun produit n’est disponible pour le moment.</p>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($products as $product): ?>
                    <article class="card product-card">
                        <?php if (!empty($product['categorie_nom'])): ?>
                            <p class="category-label"><?= $e($product['categorie_nom']) ?></p>
                        <?php endif; ?>
                        <p class="eyebrow"><?= $e($product['reference']) ?></p>
                        <h2><?= $e($product['nom']) ?></h2>
                        <p><?= $e($product['description']) ?></p>
                        <p class="price"><?= number_format((float) $product['prix_ht'], 2, ',', ' ') ?> € <span>HT</span></p>
                        <p class="muted">TVA <?= $e($product['taux_tva']) ?> % · Minimum <?= $e($product['quantite_mini']) ?> · Stock <?= $e($product['stock']) ?></p>
                        <?php if ($current_user !== null && (int) $current_user['role_id'] === 2): ?>
                            <?php $quantityInCart = (int) ($cart_items[$product['id']] ?? 0); ?>
                            <form class="cart-controls" action="<?= $e($url('/panier/' . $product['id'])) ?>" method="post">
                                <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                                <input type="hidden" name="return_to" value="catalog">
                                <button type="submit" name="delta" value="-1" aria-label="Retirer un article"
                                    <?= $quantityInCart === 0 ? 'disabled' : '' ?>>−</button>
                                <span><?= $e($quantityInCart) ?> au panier</span>
                                <button type="submit" name="delta" value="1" aria-label="Ajouter un article"
                                    <?= (int) $product['stock'] <= $quantityInCart ? 'disabled' : '' ?>>+</button>
                            </form>
                        <?php elseif ($current_user === null): ?>
                            <a class="button button-secondary" href="<?= $e($url('/connexion')) ?>">Connectez-vous pour commander</a>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
            <?php if ($pages > 1): ?>
                <?php
                $pageUrl = static function (int $targetPage) use ($url, $pagination_query): string {
                    $query = $pagination_query === '' ? '' : $pagination_query . '&';
                    return $url('/') . '?' . $query . 'page=' . $targetPage;
                };
                ?>
                <nav class="pagination" aria-label="Pagination">
                    <?php if ($page > 1): ?>
                        <a class="button button-secondary" href="<?= $e($pageUrl($page - 1)) ?>">Précédent</a>
                    <?php endif; ?>
                    <span>Page <?= $e($page) ?> sur <?= $e($pages) ?></span>
                    <?php if ($page < $pages): ?>
                        <a class="button button-secondary" href="<?= $e($pageUrl($page + 1)) ?>">Suivant</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>

    <?php elseif ($view === 'cart'): ?>
        <section class="page-heading">
            <p class="eyebrow">Espace client</p>
            <h1>Mon panier</h1>
            <p>Vérifiez les quantités et confirmez votre commande.</p>
        </section>
        <?php if ($items === []): ?>
            <p class="empty-state">Votre panier est vide. <a href="<?= $e($url('/')) ?>">Parcourir les produits</a>.</p>
        <?php else: ?>
            <?php if ($errors !== []): ?>
                <div class="notice error" role="alert">
                    <?php foreach ($errors as $cartError): ?>
                        <p><?= $e($cartError) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <div class="cart-list">
                <?php foreach ($items as $item): ?>
                    <article class="card cart-item">
                        <div>
                            <p class="eyebrow"><?= $e($item['categorie_nom'] ?? '') ?></p>
                            <h2><?= $e($item['nom']) ?></h2>
                            <p class="muted"><?= $e($item['reference']) ?> · Minimum <?= $e($item['quantite_mini']) ?> · Stock <?= $e($item['stock']) ?></p>
                            <p><?= number_format((float) $item['prix_ht'], 2, ',', ' ') ?> € HT l’unité</p>
                        </div>
                        <form class="cart-controls" action="<?= $e($url('/panier/' . $item['id'])) ?>" method="post">
                            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                            <input type="hidden" name="return_to" value="cart">
                            <button type="submit" name="delta" value="-1" aria-label="Retirer un article">−</button>
                            <span><?= $e($item['quantite_panier']) ?></span>
                            <button type="submit" name="delta" value="1" aria-label="Ajouter un article"
                                <?= (int) $item['stock'] <= (int) $item['quantite_panier'] ? 'disabled' : '' ?>>+</button>
                        </form>
                        <strong><?= number_format((float) $item['total_ligne_ht'], 2, ',', ' ') ?> € HT</strong>
                    </article>
                <?php endforeach; ?>
            </div>
            <section class="cart-summary">
                <p>Total HT <strong><?= number_format($total_ht, 2, ',', ' ') ?> €</strong></p>
                <p>TVA <strong><?= number_format($total_tva, 2, ',', ' ') ?> €</strong></p>
                <p class="cart-total">Total TTC <strong><?= number_format($total_ttc, 2, ',', ' ') ?> €</strong></p>
            </section>
            <form class="order-note" action="<?= $e($url('/panier/confirmer')) ?>" method="post">
                <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                <label for="order-note">Note pour la commande (facultatif)</label>
                <textarea id="order-note" name="note" rows="3" maxlength="500"></textarea>
                <button class="button" type="submit" <?= !$can_order ? 'disabled' : '' ?>>Confirmer la commande</button>
            </form>
        <?php endif; ?>

    <?php elseif ($view === 'login'): ?>
        <section class="form-card">
            <p class="eyebrow">Espace client</p>
            <h1>Connexion</h1>
            <form action="<?= $e($url('/connexion')) ?>" method="post">
                <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                <label for="email">Adresse e-mail</label>
                <input id="email" name="email" type="email" autocomplete="email" required
                       value="<?= $e($old['email'] ?? '') ?>">
                <label for="password">Mot de passe</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required>
                <button class="button" type="submit">Se connecter</button>
            </form>
            <p><a href="<?= $e($url('/mot-de-passe-oublie')) ?>">Mot de passe oublié ?</a></p>
            <p>Pas encore de compte ? <a href="<?= $e($url('/inscription')) ?>">Inscrivez-vous</a>.</p>
        </section>

    <?php elseif ($view === 'register'): ?>
        <section class="form-card">
            <p class="eyebrow">Nouveau compte</p>
            <h1>Inscription client</h1>
            <form action="<?= $e($url('/inscription')) ?>" method="post">
                <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                <label for="name">Nom complet</label>
                <input id="name" name="name" type="text" autocomplete="name" maxlength="120" required
                       value="<?= $e($old['name'] ?? '') ?>">
                <label for="email">Adresse e-mail</label>
                <input id="email" name="email" type="email" autocomplete="email" maxlength="254" required
                       value="<?= $e($old['email'] ?? '') ?>">
                <label for="password">Mot de passe (8 à 72 caractères)</label>
                <input id="password" name="password" type="password" autocomplete="new-password"
                       minlength="8" maxlength="72" required>
                <button class="button" type="submit">Créer mon compte client</button>
            </form>
        </section>

    <?php elseif ($view === 'forgot'): ?>
        <section class="form-card">
            <p class="eyebrow">Récupération du compte</p>
            <h1>Mot de passe oublié</h1>
            <p>Nous enverrons un lien de réinitialisation si un compte correspond à cette adresse.</p>
            <form action="<?= $e($url('/mot-de-passe-oublie')) ?>" method="post">
                <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                <label for="email">Adresse e-mail</label>
                <input id="email" name="email" type="email" autocomplete="email" required>
                <button class="button" type="submit">Envoyer le lien</button>
            </form>
        </section>

    <?php elseif ($view === 'reset'): ?>
        <section class="form-card">
            <p class="eyebrow">Sécurité du compte</p>
            <h1>Nouveau mot de passe</h1>
            <form action="<?= $e($url('/reinitialiser/' . $token)) ?>" method="post">
                <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                <label for="password">Mot de passe (8 à 72 caractères)</label>
                <input id="password" name="password" type="password" autocomplete="new-password"
                       minlength="8" maxlength="72" required>
                <button class="button" type="submit">Modifier le mot de passe</button>
            </form>
        </section>

    <?php elseif ($view === 'admin_catalog'): ?>
        <section class="page-heading">
            <p class="eyebrow">Administration</p>
            <h1>Gestion du catalogue</h1>
            <p>Gérez les produits et leurs catégories.</p>
        </section>
        <nav class="admin-tabs" aria-label="Onglets du catalogue">
            <a href="<?= $e($url('/admin/catalogue?tab=products')) ?>"
               <?= $admin_tab === 'products' ? 'aria-current="page"' : '' ?>>Produits</a>
            <a href="<?= $e($url('/admin/catalogue?tab=categories')) ?>"
               <?= $admin_tab === 'categories' ? 'aria-current="page"' : '' ?>>Catégories</a>
        </nav>

        <?php if ($admin_tab === 'categories'): ?>
        <section class="admin-section">
            <h2>Catégories</h2>
            <details class="admin-create" <?= isset($category_form) ? 'open' : '' ?>>
                <summary class="button">Ajouter une catégorie</summary>
                <form class="form-card admin-form" action="<?= $e($url('/admin/categories')) ?>" method="post">
                <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                <label for="new-category-name">Nom</label>
                <input id="new-category-name" name="name" maxlength="120" required
                       value="<?= $e($category_form['name'] ?? '') ?>">
                <label for="new-category-slug">Identifiant URL (slug)</label>
                <input id="new-category-slug" name="slug" maxlength="120" pattern="[a-z0-9]+(-[a-z0-9]+)*" required
                       value="<?= $e($category_form['slug'] ?? '') ?>">
                <label for="new-category-parent">Catégorie parente (facultatif)</label>
                <select id="new-category-parent" name="parent_id">
                    <option value="">Aucune</option>
                    <?php foreach ($categories as $parent): ?>
                        <option value="<?= $e($parent['id']) ?>"
                            <?= (string) ($category_form['parent_id'] ?? '') === (string) $parent['id'] ? 'selected' : '' ?>>
                            <?= $e($parent['nom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <label class="stock-filter">
                    <input name="active" type="checkbox" value="1"
                        <?= !isset($category_form) || !empty($category_form['active']) ? 'checked' : '' ?>>
                    Catégorie active
                </label>
                <button class="button" type="submit">Enregistrer la catégorie</button>
                </form>
            </details>

            <div class="admin-list">
                <?php foreach ($categories as $category): ?>
                    <form class="card admin-form" action="<?= $e($url('/admin/categories/' . $category['id'])) ?>" method="post">
                        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                        <h3>Catégorie #<?= $e($category['id']) ?></h3>
                        <label for="category-name-<?= $e($category['id']) ?>">Nom</label>
                        <input id="category-name-<?= $e($category['id']) ?>" name="name" maxlength="120" required
                               value="<?= $e($category['nom']) ?>">
                        <label for="category-slug-<?= $e($category['id']) ?>">Slug</label>
                        <input id="category-slug-<?= $e($category['id']) ?>" name="slug" maxlength="120"
                               pattern="[a-z0-9]+(-[a-z0-9]+)*" required value="<?= $e($category['slug']) ?>">
                        <label for="category-parent-<?= $e($category['id']) ?>">Catégorie parente</label>
                        <select id="category-parent-<?= $e($category['id']) ?>" name="parent_id">
                            <option value="">Aucune</option>
                            <?php foreach ($categories as $parent): ?>
                                <?php if ((int) $parent['id'] !== (int) $category['id']): ?>
                                    <option value="<?= $e($parent['id']) ?>"
                                        <?= (string) ($category['parent_id'] ?? '') === (string) $parent['id'] ? 'selected' : '' ?>>
                                        <?= $e($parent['nom']) ?>
                                    </option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                        <label class="stock-filter">
                            <input name="active" type="checkbox" value="1" <?= (int) $category['active'] === 1 ? 'checked' : '' ?>>
                            Active
                        </label>
                        <button class="button button-small" type="submit">Enregistrer</button>
                    </form>
                <?php endforeach; ?>
            </div>
        </section>

        <?php else: ?>
        <section class="admin-section">
            <h2>Produits</h2>
            <details class="admin-create" <?= isset($product_form) ? 'open' : '' ?>>
                <summary class="button">Ajouter un produit</summary>
                <form class="form-card admin-form" action="<?= $e($url('/admin/produits')) ?>" method="post">
                <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                <label for="new-product-reference">Référence</label>
                <input id="new-product-reference" name="reference" maxlength="80" required
                       value="<?= $e($product_form['reference'] ?? '') ?>">
                <label for="new-product-name">Nom</label>
                <input id="new-product-name" name="name" maxlength="120" required
                       value="<?= $e($product_form['name'] ?? '') ?>">
                <label for="new-product-description">Description</label>
                <textarea id="new-product-description" name="description" maxlength="2000" rows="3"><?= $e($product_form['description'] ?? '') ?></textarea>
                <label for="new-product-category">Catégorie</label>
                <select id="new-product-category" name="category_id" required>
                    <option value="">Choisir une catégorie</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= $e($category['id']) ?>"
                            <?= (string) ($product_form['category_id'] ?? '') === (string) $category['id'] ? 'selected' : '' ?>>
                            <?= $e($category['nom']) ?><?= (int) $category['active'] === 1 ? '' : ' (inactive)' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <label for="new-product-price">Prix HT</label>
                <input id="new-product-price" name="price" type="number" min="0" step="0.01" required
                       value="<?= $e($product_form['price'] ?? '') ?>">
                <label for="new-product-tax">TVA (%)</label>
                <input id="new-product-tax" name="tax_rate" type="number" min="0" max="100" step="0.01" required
                       value="<?= $e($product_form['tax_rate'] ?? '20') ?>">
                <label for="new-product-stock">Stock</label>
                <input id="new-product-stock" name="stock" type="number" min="0" step="1" required
                       value="<?= $e($product_form['stock'] ?? '0') ?>">
                <label for="new-product-minimum">Quantité minimale</label>
                <input id="new-product-minimum" name="minimum_quantity" type="number" min="1" step="1" required
                       value="<?= $e($product_form['minimum_quantity'] ?? '1') ?>">
                <label class="stock-filter">
                    <input name="active" type="checkbox" value="1"
                        <?= !isset($product_form) || !empty($product_form['active']) ? 'checked' : '' ?>>
                    Produit actif
                </label>
                <button class="button" type="submit">Enregistrer le produit</button>
                </form>
            </details>

            <div class="admin-list">
                <?php foreach ($products as $product): ?>
                    <form class="card admin-form" action="<?= $e($url('/admin/produits/' . $product['id'])) ?>" method="post">
                        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                        <h3>Produit #<?= $e($product['id']) ?></h3>
                        <label for="product-reference-<?= $e($product['id']) ?>">Référence</label>
                        <input id="product-reference-<?= $e($product['id']) ?>" name="reference" maxlength="80" required
                               value="<?= $e($product['reference']) ?>">
                        <label for="product-name-<?= $e($product['id']) ?>">Nom</label>
                        <input id="product-name-<?= $e($product['id']) ?>" name="name" maxlength="120" required
                               value="<?= $e($product['nom']) ?>">
                        <label for="product-description-<?= $e($product['id']) ?>">Description</label>
                        <textarea id="product-description-<?= $e($product['id']) ?>" name="description" maxlength="2000"
                                  rows="3"><?= $e($product['description']) ?></textarea>
                        <label for="product-category-<?= $e($product['id']) ?>">Catégorie</label>
                        <select id="product-category-<?= $e($product['id']) ?>" name="category_id" required>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= $e($category['id']) ?>"
                                    <?= (int) $product['categorie_id'] === (int) $category['id'] ? 'selected' : '' ?>>
                                    <?= $e($category['nom']) ?><?= (int) $category['active'] === 1 ? '' : ' (inactive)' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <label for="product-price-<?= $e($product['id']) ?>">Prix HT</label>
                        <input id="product-price-<?= $e($product['id']) ?>" name="price" type="number" min="0" step="0.01" required
                               value="<?= $e($product['prix_ht']) ?>">
                        <label for="product-tax-<?= $e($product['id']) ?>">TVA (%)</label>
                        <input id="product-tax-<?= $e($product['id']) ?>" name="tax_rate" type="number" min="0" max="100" step="0.01" required
                               value="<?= $e($product['taux_tva']) ?>">
                        <label for="product-stock-<?= $e($product['id']) ?>">Stock</label>
                        <input id="product-stock-<?= $e($product['id']) ?>" name="stock" type="number" min="0" step="1" required
                               value="<?= $e($product['stock']) ?>">
                        <label for="product-minimum-<?= $e($product['id']) ?>">Quantité minimale</label>
                        <input id="product-minimum-<?= $e($product['id']) ?>" name="minimum_quantity" type="number" min="1" step="1" required
                               value="<?= $e($product['quantite_mini']) ?>">
                        <label class="stock-filter">
                            <input name="active" type="checkbox" value="1" <?= (int) $product['actif'] === 1 ? 'checked' : '' ?>>
                            Actif
                        </label>
                        <button class="button button-small" type="submit">Enregistrer</button>
                    </form>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

    <?php elseif ($view === 'admin_users'): ?>
        <section class="page-heading">
            <p class="eyebrow">Administration</p>
            <h1>Gestion des utilisateurs</h1>
            <p>Les nouveaux comptes créés ici peuvent être clients ou administrateurs.</p>
        </section>

        <section class="admin-section">
            <h2>Créer un utilisateur</h2>
            <form class="form-card admin-form" action="<?= $e($url('/admin/utilisateurs')) ?>" method="post">
                <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                <label for="new-user-name">Nom</label>
                <input id="new-user-name" name="name" maxlength="120" required
                       value="<?= $e($user_form['name'] ?? '') ?>">
                <label for="new-user-email">Adresse e-mail</label>
                <input id="new-user-email" name="email" type="email" maxlength="254" required
                       value="<?= $e($user_form['email'] ?? '') ?>">
                <label for="new-user-password">Mot de passe</label>
                <input id="new-user-password" name="password" type="password" minlength="8" maxlength="72" required>
                <label for="new-user-role">Rôle</label>
                <select id="new-user-role" name="role_id" required>
                    <?php foreach ($roles as $role): ?>
                        <option value="<?= $e($role['id']) ?>"
                            <?= (string) ($user_form['role_id'] ?? '2') === (string) $role['id'] ? 'selected' : '' ?>>
                            <?= $e($role['libelle']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button class="button" type="submit">Créer l’utilisateur</button>
            </form>
        </section>

        <section class="admin-section">
            <h2>Comptes existants</h2>
            <div class="admin-list">
                <?php foreach ($users as $user): ?>
                    <?php $editingUser = isset($user_form['id']) && (int) $user_form['id'] === (int) $user['id']; ?>
                    <form class="card admin-form" action="<?= $e($url('/admin/utilisateurs/' . $user['id'])) ?>" method="post">
                        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                        <h3>Utilisateur #<?= $e($user['id']) ?></h3>
                        <label for="user-name-<?= $e($user['id']) ?>">Nom</label>
                        <input id="user-name-<?= $e($user['id']) ?>" name="name" maxlength="120" required
                               value="<?= $e($editingUser ? $user_form['name'] : $user['nom']) ?>">
                        <label for="user-email-<?= $e($user['id']) ?>">Adresse e-mail</label>
                        <input id="user-email-<?= $e($user['id']) ?>" name="email" type="email" maxlength="254" required
                               value="<?= $e($editingUser ? $user_form['email'] : $user['email']) ?>">
                        <label for="user-role-<?= $e($user['id']) ?>">Rôle</label>
                        <select id="user-role-<?= $e($user['id']) ?>" name="role_id" required>
                            <?php foreach ($roles as $role): ?>
                                <option value="<?= $e($role['id']) ?>"
                                    <?= (string) ($editingUser ? $user_form['role_id'] : $user['role_id']) === (string) $role['id'] ? 'selected' : '' ?>>
                                    <?= $e($role['libelle']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <label class="stock-filter">
                            <input name="active" type="checkbox" value="1"
                                <?= (int) ($editingUser ? $user_form['active'] : $user['actif']) === 1 ? 'checked' : '' ?>>
                            Compte actif
                        </label>
                        <label for="user-password-<?= $e($user['id']) ?>">Nouveau mot de passe (facultatif)</label>
                        <input id="user-password-<?= $e($user['id']) ?>" name="password" type="password" minlength="8" maxlength="72">
                        <p class="muted">E-mail <?= (int) $user['email_verifie'] === 1 ? 'vérifié' : 'non vérifié' ?></p>
                        <button class="button button-small" type="submit">Enregistrer</button>
                    </form>
                <?php endforeach; ?>
            </div>
        </section>

    <?php elseif ($view === 'orders' || $view === 'admin_orders'): ?>
        <section class="page-heading">
            <p class="eyebrow"><?= $view === 'admin_orders' ? 'Administration' : 'Espace client' ?></p>
            <h1><?= $view === 'admin_orders' ? 'Gestion des commandes' : 'Mes commandes' ?></h1>
        </section>
        <?php if ($orders === []): ?>
            <p class="empty-state">Aucune commande pour le moment.</p>
        <?php else: ?>
            <div class="order-list">
                <?php foreach ($orders as $order): ?>
                    <article class="card order-card">
                        <div class="order-heading">
                            <div>
                                <h2><?= $e($order['reference']) ?></h2>
                                <?php if ($view === 'admin_orders'): ?>
                                    <p><?= $e($order['client_nom']) ?> · <?= $e($order['client_email']) ?></p>
                                <?php endif; ?>
                                <p class="muted">Passée le <?= $e($order['cree_le']) ?></p>
                            </div>
                            <span class="status"><?= $e($order['statut_libelle']) ?></span>
                        </div>
                        <ul class="line-list">
                            <?php foreach ($order['lignes'] as $line): ?>
                                <li>
                                    <span><?= $e($line['produit_nom']) ?> × <?= $e($line['quantite']) ?></span>
                                    <span><?= number_format((float) $line['total_ligne'], 2, ',', ' ') ?> € HT</span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <p class="totals">
                            Total HT <?= number_format((float) $order['total_ht'], 2, ',', ' ') ?> €
                            · TVA <?= number_format((float) $order['total_tva'], 2, ',', ' ') ?> €
                            · <strong>TTC <?= number_format((float) $order['total_ttc'], 2, ',', ' ') ?> €</strong>
                        </p>
                        <?php if ($order['note'] !== ''): ?>
                            <p class="muted">Note : <?= $e($order['note']) ?></p>
                        <?php endif; ?>
                        <?php if ($view === 'orders' && $order['can_cancel']): ?>
                            <form class="status-form" action="<?= $e($url('/mes-commandes/' . $order['id'] . '/annuler')) ?>" method="post">
                                <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                                <button class="button button-secondary" type="submit">Annuler la commande</button>
                            </form>
                        <?php elseif ($view === 'admin_orders' && count($order['admin_statuses']) > 1): ?>
                            <form class="status-form" action="<?= $e($url('/admin/commandes/' . $order['id'] . '/statut')) ?>" method="post">
                                <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                                <label for="status-<?= $e($order['id']) ?>">Faire évoluer le statut</label>
                                <select id="status-<?= $e($order['id']) ?>" name="statut_id">
                                    <?php foreach ($order['admin_statuses'] as $status): ?>
                                        <option value="<?= $e($status['id']) ?>"
                                            <?= (int) $order['statut_id'] === (int) $status['id'] ? 'selected' : '' ?>>
                                            <?= $e($status['libelle']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="button button-small" type="submit">Enregistrer</button>
                            </form>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</main>

<footer class="site-footer">Commandes professionnelles simples et sécurisées.</footer>
</body>
</html>
