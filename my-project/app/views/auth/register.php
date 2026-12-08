<?php
/** @var string $csrfToken */
/** @var string|null $error */
/** @var array<string, string> $values */
/** @var array<int, array{id: string, nom: string}> $communes */
/** @var string|null $base_url */
/** @var callable(mixed): string $escapeHtml */
$base_url = $base_url ?? '/';
$pageTitle = 'Inscription — UrbanAlert';
ob_start();
?>
<section class="card auth-card">
    <h1>Créer un compte</h1>

    <?php if (!empty($error)): ?>
        <p class="auth-error" role="alert"><?= $escapeHtml($error) ?></p>
    <?php endif; ?>

    <form class="auth-form" method="post" action="<?= $escapeHtml($base_url . 'inscription') ?>">
        <input type="hidden" name="csrf_token" value="<?= $escapeHtml($csrfToken) ?>">

        <label for="nom">Nom</label>
        <input
            id="nom"
            name="nom"
            type="text"
            maxlength="100"
            autocomplete="family-name"
            value="<?= $escapeHtml($values['nom'] ?? '') ?>"
            required>

        <label for="prenom">Prénom</label>
        <input
            id="prenom"
            name="prenom"
            type="text"
            maxlength="100"
            autocomplete="given-name"
            value="<?= $escapeHtml($values['prenom'] ?? '') ?>"
            required>

        <label for="utilisateur">Nom d’utilisateur</label>
        <input
            id="utilisateur"
            name="utilisateur"
            type="text"
            maxlength="64"
            autocomplete="username"
            value="<?= $escapeHtml($values['utilisateur'] ?? '') ?>"
            required>

        <label for="email">E-mail (facultatif)</label>
        <input
            id="email"
            name="email"
            type="email"
            maxlength="254"
            autocomplete="email"
            value="<?= $escapeHtml($values['email'] ?? '') ?>">

        <label for="telephone">Téléphone (facultatif)</label>
        <input
            id="telephone"
            name="telephone"
            type="tel"
            maxlength="32"
            autocomplete="tel"
            value="<?= $escapeHtml($values['telephone'] ?? '') ?>">

        <label for="commune_id">Commune</label>
        <select id="commune_id" name="commune_id" required>
            <option value="">Choisir une commune</option>
            <?php foreach ($communes as $commune): ?>
                <option
                    value="<?= $escapeHtml($commune['id']) ?>"
                    <?php if (($values['commune_id'] ?? '') === $commune['id']): ?>selected<?php endif; ?>
                >
                    <?= $escapeHtml($commune['nom']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label for="mdp">Mot de passe</label>
        <input
            id="mdp"
            name="mdp"
            type="password"
            minlength="12"
            maxlength="72"
            autocomplete="new-password"
            required>

        <label for="mdp_confirmation">Confirmer le mot de passe</label>
        <input
            id="mdp_confirmation"
            name="mdp_confirmation"
            type="password"
            minlength="12"
            maxlength="72"
            autocomplete="new-password"
            required>

        <button type="submit">Créer mon compte</button>
    </form>

    <div class="auth-secondary-actions">
        <a href="<?= $escapeHtml($base_url . 'connexion') ?>">Déjà un compte ? Se connecter</a>
    </div>
</section>
<?php
$content = (string) ob_get_clean();
$hideHeader = true;
$centerMain = true;
require dirname(__DIR__) . '/layout.php';
