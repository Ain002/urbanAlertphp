<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$values = is_array($values ?? null) ? $values : [];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nouveau signalement</title>
</head>
<body>
    <main>
        <h1>Nouveau signalement</h1>

        <?php if (!empty($success)): ?>
            <p role="status"><?= $escape($success) ?></p>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <p role="alert"><?= $escape($error) ?></p>
        <?php endif; ?>

        <form method="post" action="<?= $escape(($base_url ?? '/') . 'signalement/nouveau') ?>">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">

            <label for="commune_id">Commune</label>
            <select id="commune_id" name="commune_id" required>
                <option value="">Choisir une commune</option>
                <?php foreach ($communes as $commune): ?>
                    <option value="<?= $escape($commune->id) ?>"<?= ($values['commune_id'] ?? '') === $commune->id ? ' selected' : '' ?>>
                        <?= $escape($commune->nom) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="type_probleme_code">Type de problème</label>
            <select id="type_probleme_code" name="type_probleme_code" required>
                <option value="">Choisir un type</option>
                <?php foreach ($typesProblemes as $type): ?>
                    <option value="<?= $escape($type->code) ?>"<?= ($values['type_probleme_code'] ?? '') === $type->code ? ' selected' : '' ?>>
                        <?= $escape($type->libelle) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <h2>Localisation</h2>

            <label for="latitude">Latitude</label>
            <input
                id="latitude"
                name="latitude"
                type="number"
                min="-90"
                max="90"
                step="any"
                value="<?= $escape($values['latitude'] ?? '') ?>"
                required>

            <label for="longitude">Longitude</label>
            <input
                id="longitude"
                name="longitude"
                type="number"
                min="-180"
                max="180"
                step="any"
                value="<?= $escape($values['longitude'] ?? '') ?>"
                required>

            <label for="description">Description (facultative)</label>
            <textarea id="description" name="description" rows="4"><?= $escape($values['description'] ?? '') ?></textarea>

            <button type="submit">Envoyer le signalement</button>
        </form>
    </main>
</body>
</html>
