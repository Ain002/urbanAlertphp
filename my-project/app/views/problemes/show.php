<?php

/**
 * @var array{
 *     type_libelle: string,
 *     description: string|null,
 *     commune: string,
 *     latitude: float,
 *     longitude: float,
 *     statut_libelle: string,
 *     statut_code: string,
 *     date_creation: int,
 *     nom_personne?: string|null,
 *     contact?: string|null
 * } $probleme
 */
/** @var string $map_url */
/** @var string $base_url */
/** @var callable(mixed): string $escapeHtml */
$photo_url = $photo_url ?? null;
$consultants = $consultants ?? [];
$interventions = $interventions ?? [];
$problem_id = $problem_id ?? '';
$csrf_token = $csrf_token ?? '';
$can_change_status = $can_change_status ?? false;
$status_options = $status_options ?? [];

$pageTitle = 'Détail du problème — UrbanAlert';
ob_start();
?>
<nav class="detail-toolbar" aria-label="Navigation du détail du problème">
    <a class="detail-back-button" href="<?= $escapeHtml($base_url) ?>problemes">
        ← Retour à la liste des problèmes
    </a>
</nav>

<article class="card">
    <?php if (is_string($photo_url)): ?>
        <img class="problem-photo" src="<?= $escapeHtml($photo_url) ?>" alt="Photo jointe au signalement" loading="lazy">
    <?php endif; ?>
    <iframe
        class="problem-map"
        src="<?= $escapeHtml($map_url) ?>"
        title="Carte OpenStreetMap montrant la position du problème"
        loading="lazy"
        referrerpolicy="no-referrer"
        allowfullscreen></iframe>

    <div class="problem-heading">
        <h1><?= $escapeHtml($probleme['type_libelle']) ?></h1>
        <span class="problem-status-badge"><?= $escapeHtml($probleme['statut_libelle']) ?></span>
    </div>

    <p><?= $escapeHtml($probleme['description'] ?? 'Aucune description disponible.') ?></p>
    <?php if (!empty($probleme['nom_personne'])): ?>
        <p>Signalé par : <?= $escapeHtml($probleme['nom_personne']) ?></p>
    <?php endif; ?>
    <?php if (!empty($probleme['contact'])): ?>
        <p>Contact : <?= $escapeHtml($probleme['contact']) ?></p>
    <?php endif; ?>

    <dl class="problem-details">
        <div>
            <dt>Commune</dt>
            <dd><?= $escapeHtml($probleme['commune']) ?></dd>
        </div>
        <div>
            <dt>Latitude</dt>
            <dd><?= $escapeHtml($probleme['latitude']) ?></dd>
        </div>
        <div>
            <dt>Longitude</dt>
            <dd><?= $escapeHtml($probleme['longitude']) ?></dd>
        </div>
        <div>
            <dt>Signalé le</dt>
            <dd><?= $escapeHtml(date('d/m/Y à H:i', $probleme['date_creation'])) ?></dd>
        </div>
    </dl>
    <p><a href="<?= $escapeHtml($base_url . 'problemes/' . rawurlencode($problem_id) . '/commentaires') ?>">Voir tous les commentaires</a></p>
    <?php if ($can_change_status): ?>
        <form method="post" action="<?= $escapeHtml($base_url . 'problemes/' . rawurlencode($problem_id) . '/statut') ?>">
            <input type="hidden" name="csrf_token" value="<?= $escapeHtml($csrf_token) ?>">
            <label for="problem-status">Mettre à jour le statut</label>
            <select id="problem-status" name="statut_code" required>
                <?php foreach ($status_options as $status): ?>
                    <option
                        value="<?= $escapeHtml($status['code']) ?>"
                        <?= $status['code'] === $probleme['statut_code'] ? 'selected' : '' ?>
                    ><?= $escapeHtml($status['libelle']) ?></option>
                <?php endforeach; ?>
            </select>
            <label for="status-reason">Motif (obligatoire pour « bloqué »)</label>
            <textarea id="status-reason" name="motif" maxlength="1000"></textarea>
            <button type="submit">Enregistrer le statut</button>
        </form>
        <script nonce="<?= $escapeHtml($csp_nonce ?? '') ?>">
        const statutProbleme = document.getElementById('problem-status');
        const motifStatut = document.getElementById('status-reason');
        function actualiserMotifStatut() {
            motifStatut.required = statutProbleme.value === 'bloque';
        }
        statutProbleme.addEventListener('change', actualiserMotifStatut);
        actualiserMotifStatut();
        </script>

        <h2>Affecter un consultant</h2>
        <?php if ($consultants === []): ?>
            <p>Aucun consultant actif n’est disponible pour cette commune.</p>
        <?php else: ?>
            <form method="post" action="<?= $escapeHtml($base_url . 'problemes/' . rawurlencode($problem_id) . '/interventions') ?>">
                <input type="hidden" name="csrf_token" value="<?= $escapeHtml($csrf_token) ?>">
                <label for="consultant-affectation">Consultant et spécialité</label>
                <select id="consultant-affectation" name="consultant_affectation" required>
                    <option value="">Choisir</option>
                    <?php foreach ($consultants as $consultant): ?>
                        <option value="<?= $escapeHtml($consultant['id'] . '|' . $consultant['specialite_code']) ?>">
                            <?= $escapeHtml($consultant['nom'] . ' — ' . $consultant['specialite_libelle']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="description-besoin">Description du besoin</label>
                <textarea id="description-besoin" name="description_besoin" maxlength="2000" required></textarea>
                <button type="submit">Demander l’intervention</button>
            </form>
        <?php endif; ?>

        <?php if ($interventions !== []): ?>
            <h2>Interventions demandées</h2>
            <?php foreach ($interventions as $intervention): ?>
                <article>
                    <h3><?= $escapeHtml($intervention['specialite_libelle']) ?> — <?= $escapeHtml($intervention['consultant_nom']) ?></h3>
                    <p><?= $escapeHtml($intervention['description_besoin']) ?></p>
                    <p>Statut : <?= $escapeHtml($intervention['statut']) ?></p>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    <?php endif; ?>
</article>
<?php
$content = (string) ob_get_clean();
require dirname(__DIR__) . '/layout.php';
