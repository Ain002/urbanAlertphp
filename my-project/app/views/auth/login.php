<?php
/** @var string $csrfToken */
/** @var string|null $error */
/** @var string $redirect */
/** @var string|null $base_url */
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion</title>
</head>
<body>
    <main>
        <h1>Connexion</h1>

        <?php if (!empty($error)): ?>
            <p role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <form method="post" action="<?= htmlspecialchars(($base_url ?? '/') . 'connexion', ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect ?? '/', ENT_QUOTES, 'UTF-8') ?>">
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
                value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

            <button type="submit">Se connecter</button>
        </form>
    </main>
</body>
</html>
