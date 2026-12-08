<?php
/** @var callable(mixed): string $escapeHtml */
/** @var string $base_url */
/** @var string $csp_nonce */
$pageTitle = 'Paramètres — UrbanAlert';
ob_start();
?>
<h1>Paramètres</h1>
<section class="card">
    <h2>Apparence</h2>
    <label for="theme-mode">Thème</label>
    <select id="theme-mode">
        <option value="system">Selon l’appareil</option>
        <option value="light">Clair</option>
        <option value="dark">Sombre</option>
    </select>
</section>
<section class="card">
    <h2>Autorisations</h2>
    <p>La position sert à choisir le lieu d’un signalement. Les notifications dépendent du navigateur.</p>
    <button type="button" id="location-permission">Vérifier ma position</button>
    <button type="button" id="notification-permission">Activer les notifications</button>
    <p id="settings-message" role="status" aria-live="polite"></p>
</section>
<section class="card">
    <h2>Caméra</h2>
    <p>La caméra s’ouvre depuis le formulaire de signalement lorsqu’une photo est ajoutée.</p>
</section>
<script nonce="<?= $escapeHtml($csp_nonce) ?>">
(function () {
    const key = 'urbanAlert.theme';
    const select = document.getElementById('theme-mode');
    const message = document.getElementById('settings-message');
    const saved = localStorage.getItem(key);
    select.value = ['system', 'light', 'dark'].includes(saved) ? saved : 'system';

    function applyTheme() {
        const dark = select.value === 'dark'
            || (select.value === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
        document.documentElement.classList.toggle('theme-dark', dark);
    }
    select.addEventListener('change', function () {
        localStorage.setItem(key, select.value);
        applyTheme();
    });
    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', applyTheme);
    applyTheme();

    document.getElementById('location-permission').addEventListener('click', function () {
        if (!navigator.geolocation) {
            message.textContent = 'La géolocalisation n’est pas prise en charge.';
            return;
        }
        navigator.geolocation.getCurrentPosition(
            function () { message.textContent = 'Position autorisée.'; },
            function (error) { message.textContent = error.message; }
        );
    });
    document.getElementById('notification-permission').addEventListener('click', async function () {
        if (!('Notification' in window)) {
            message.textContent = 'Les notifications ne sont pas prises en charge.';
            return;
        }
        message.textContent = 'Autorisation : ' + await Notification.requestPermission();
    });
}());
</script>
<?php
$content = (string) ob_get_clean();
require dirname(__DIR__) . '/layout.php';
