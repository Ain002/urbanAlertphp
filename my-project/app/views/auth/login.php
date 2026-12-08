<?php
/** @var string $csrfToken */
/** @var string|null $error */
/** @var string|null $success */
/** @var string $redirect */
/** @var string|null $base_url */
$base_url = $base_url ?? '/';
$escapeHtml = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$pageTitle = 'Connexion — UrbanAlert';
$hideHeader = true;
$centerMain = true;
ob_start();
?>
<section class="card auth-card">
    <h1>Connexion</h1>

    <?php if (!empty($error)): ?>
        <p class="auth-error" role="alert"><?= $escapeHtml($error) ?></p>
    <?php endif; ?>
    <?php if (!empty($success)): ?>
        <p class="auth-success" role="status"><?= $escapeHtml($success) ?></p>
    <?php endif; ?>

    <form class="auth-form" method="post" action="<?= $escapeHtml($base_url . 'connexion') ?>">
        <input type="hidden" name="redirect" value="<?= $escapeHtml($redirect ?? '/problemes') ?>">
        <label for="utilisateur">Nom d’utilisateur</label>
        <input
            id="utilisateur"
            name="utilisateur"
            type="text"
            autocomplete="username"
            required>

        <label for="mdp">Mot de passe</label>
        <input
            id="mdp"
            name="mdp"
            type="password"
            autocomplete="current-password"
            required>

        <input
            type="hidden"
            name="csrf_token"
            value="<?= $escapeHtml($csrfToken) ?>">

        <button type="submit">Se connecter</button>
    </form>

    <div class="auth-secondary-actions">
        <a href="<?= $escapeHtml($base_url . 'problemes') ?>">Continuer en tant qu’invité</a>
        <a href="<?= $escapeHtml($base_url . 'inscription') ?>">S’inscrire</a>
    </div>
</section>
<?php
$content = (string) ob_get_clean();
require dirname(__DIR__) . '/layout.php';
