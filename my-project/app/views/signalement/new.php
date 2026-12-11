<?php
/** @var string $csrfToken */
/** @var list<\App\Model\Commune> $communes */
/** @var list<\App\Model\TypeProbleme> $typesProblemes */
/** @var array<string, mixed> $values */
/** @var string|null $error */
/** @var string|null $success */
/** @var string|null $base_url */
/** @var string|null $csp_nonce */
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$values = is_array($values ?? null) ? $values : [];
$selectedTypes = is_array($values['type_probleme_codes'] ?? null) ? $values['type_probleme_codes'] : [];
if ($selectedTypes === []) {
    $selectedTypes = [''];
}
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

            <fieldset class="problem-list">
                <legend>Problèmes du signalement</legend>
                <div id="problem-entries">
                    <?php foreach ($selectedTypes as $selectedType): ?>
                        <div class="problem-entry">
                            <label>
                                Type de problème
                                <select name="type_probleme_codes[]" required>
                                    <option value=""<?= $selectedType === '' ? ' selected' : '' ?>>Choisir un type</option>
                                    <?php foreach ($typesProblemes as $type): ?>
                                        <option value="<?= $escape($type->code) ?>"<?= $selectedType === $type->code ? ' selected' : '' ?>>
                                            <?= $escape($type->libelle) ?><?php if (isset($type->pu_mga) && $type->pu_mga !== null): ?> — PU indicatif : <?= $escape(number_format((float) $type->pu_mga, 2, ',', ' ')) ?> MGA<?php endif; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <button class="remove-problem" type="button"<?= count($selectedTypes) === 1 ? ' hidden' : '' ?>>Retirer</button>
                        </div>
                    <?php endforeach; ?>
                </div>
                <button id="add-problem" type="button">Ajouter un problème</button>
                <template id="problem-entry-template">
                    <div class="problem-entry">
                        <label>
                            Type de problème
                            <select name="type_probleme_codes[]" required>
                                <option value="" selected>Choisir un type</option>
                                <?php foreach ($typesProblemes as $type): ?>
                                    <option value="<?= $escape($type->code) ?>">
                                        <?= $escape($type->libelle) ?><?php if (isset($type->pu_mga) && $type->pu_mga !== null): ?> — PU indicatif : <?= $escape(number_format((float) $type->pu_mga, 2, ',', ' ')) ?> MGA<?php endif; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <button class="remove-problem" type="button">Retirer</button>
                    </div>
                </template>
            </fieldset>
            <small>Tarifs indicatifs, à confirmer selon les coûts locaux.</small>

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

    const problemEntries = document.getElementById('problem-entries');
    const problemTemplate = document.getElementById('problem-entry-template');
    const addProblemButton = document.getElementById('add-problem');

    function updateProblemRows() {
        const rows = problemEntries.querySelectorAll('.problem-entry');
        rows.forEach(function (row) {
            row.querySelector('.remove-problem').hidden = rows.length === 1;
        });
    }

    function bindRemoveButton(button) {
        button.addEventListener('click', function () {
            button.closest('.problem-entry').remove();
            updateProblemRows();
        });
    }

    problemEntries.querySelectorAll('.remove-problem').forEach(bindRemoveButton);
    addProblemButton.addEventListener('click', function () {
        const newRow = problemTemplate.content.cloneNode(true);
        const row = newRow.querySelector('.problem-entry');
        bindRemoveButton(row.querySelector('.remove-problem'));
        problemEntries.appendChild(newRow);
        updateProblemRows();
        row.querySelector('select').focus();
    });
    updateProblemRows();
    </script>
<?php
$content = (string) ob_get_clean();
require dirname(__DIR__) . '/layout.php';
