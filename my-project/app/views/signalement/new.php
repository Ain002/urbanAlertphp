<?php
/** @var string $csrfToken */
/** @var list<\App\Model\Commune> $communes */
/** @var list<\App\Model\TypeProbleme> $typesProblemes */
/** @var array<string, string> $values */
/** @var string|null $error */
/** @var string|null $success */
/** @var string|null $base_url */
/** @var string|null $csp_nonce */
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$values = is_array($values ?? null) ? $values : [];
$selectedTypes = is_array($values['type_probleme_codes'] ?? null) ? $values['type_probleme_codes'] : [];
ob_start();
?>
        <h1>Nouveau signalement</h1>

        <?php if (!empty($success)): ?>
            <p class="signalement-message" role="status"><?= $escape($success) ?></p>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <p class="signalement-message" role="alert"><?= $escape($error) ?></p>
        <?php endif; ?>

        <form class="card signalement-form" method="post" enctype="multipart/form-data" action="<?= $escape(($base_url ?? '/') . 'signalement/nouveau') ?>">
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

            <label for="type_probleme_codes">Types de problème</label>
            <select id="type_probleme_codes" name="type_probleme_codes[]" multiple required>
                <?php foreach ($typesProblemes as $type): ?>
                    <option value="<?= $escape($type->code) ?>"<?= in_array($type->code, $selectedTypes, true) ? ' selected' : '' ?>>
                        <?= $escape($type->libelle) ?><?php if (isset($type->pu_mga) && $type->pu_mga !== null): ?> — PU : <?= $escape(number_format((float) $type->pu_mga, 2, ',', ' ')) ?> MGA<?php endif; ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <h2>Localisation</h2>
            <button type="button" id="locate-me">Utiliser ma position</button>
            <p id="location-message" role="status" aria-live="polite"></p>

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

            <label for="photo">Photo (JPEG, PNG ou WebP, 5 Mo maximum)</label>
            <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" capture="environment">

            <button type="submit">Envoyer le signalement</button>
        </form>
    <script nonce="<?= $escape($csp_nonce ?? '') ?>">
    document.getElementById('locate-me').addEventListener('click', function () {
        const message = document.getElementById('location-message');
        if (!navigator.geolocation) {
            message.textContent = 'La géolocalisation n’est pas prise en charge.';
            return;
        }
        message.textContent = 'Recherche de la position…';
        navigator.geolocation.getCurrentPosition(function (position) {
            document.getElementById('latitude').value = position.coords.latitude;
            document.getElementById('longitude').value = position.coords.longitude;
            message.textContent = 'Position ajoutée.';
        }, function (error) {
            message.textContent = error.message;
        });
    });
    </script>
<?php
$content = (string) ob_get_clean();
require dirname(__DIR__) . '/layout.php';
