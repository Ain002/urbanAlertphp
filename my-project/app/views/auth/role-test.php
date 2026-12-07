<?php
/** @var string $role */
/** @var array<string, mixed> $user */
/** @var string|null $base_url */
?>
<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Espace de test — <?= $escape($role) ?></title>
</head>
<body>
    <h1>Page de test : <?= $escape($role) ?></h1>
    <p>Connecté comme <?= $escape($user['nom'] ?? '') ?> (<?= $escape($user['utilisateur'] ?? '') ?>).</p>
    <?php if ($role === 'citoyen'): ?>
        <p><a href="<?= $escape(($base_url ?? '/') . 'signalement/nouveau') ?>">Créer un signalement</a></p>
    <?php endif; ?>
</body>
</html>
