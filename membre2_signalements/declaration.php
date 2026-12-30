<?php
require_once __DIR__ . '/../shared/auth.php';
require_once __DIR__ . '/../shared/csrf.php';

requireDeclarantOrAdmin();

$stmt = $pdo->query("SELECT id, nom FROM categories ORDER BY nom");
$categories = $stmt->fetchAll();

$pageTitle = 'Nouveau signalement';
$pageStyles = ['https://unpkg.com/leaflet@1.9.4/dist/leaflet.css'];
require_once __DIR__ . '/../shared/header.php';
?>

<div class="container py-4">
    <h2 class="page-title">Déclarer un problème urbain</h2>

    <form action="backend/enregistrer.php"
          method="POST"
          enctype="multipart/form-data"
          class="card p-4">

        <?= csrfField() ?>

        <div class="mb-3">
            <label class="form-label">Titre</label>
            <input type="text" name="titre" class="form-control"
                   maxlength="150" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Catégorie</label>
            <select name="categorie_id" class="form-select" required>
                <option value="">Choisir une catégorie</option>
                <?php foreach ($categories as $categorie): ?>
                    <option value="<?= (int)$categorie['id'] ?>">
                        <?= e($categorie['nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control"
                      rows="5" maxlength="3000" required></textarea>
        </div>

        <div class="mb-3">
            <label class="form-label">Quartier</label>
            <input type="text" name="quartier"
                   class="form-control" maxlength="150" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Adresse</label>
            <input type="text" name="adresse"
                   class="form-control" maxlength="255">
        </div>

        <section class="report-location-section mb-3"
                 aria-labelledby="locationHeading">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                <div>
                    <h3 class="h5 mb-1" id="locationHeading">Position du problème</h3>
                    <p class="text-muted small mb-0">
                        Cliquez sur la carte pour placer le repère, ou autorisez votre navigateur à vous localiser.
                    </p>
                </div>
                <button type="button" class="btn btn-outline-success"
                        id="getLocation">
                    <i class="bi bi-crosshair me-1"></i> Utiliser ma position
                </button>
            </div>

            <div id="locationMessage" class="alert alert-info py-2 location-message"
                 role="status" aria-live="polite">
                Choisissez l’emplacement exact du problème. La position reste modifiable sur la carte.
            </div>

            <div id="reportLocationMap" role="region"
                 aria-label="Choisir la position du problème sur la carte"></div>

            <div class="row mt-2">
                <div class="col-md-6 mb-3">
                    <label class="form-label" for="latitude">Latitude</label>
                    <input type="number" step="any" name="latitude"
                           id="latitude" class="form-control">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label" for="longitude">Longitude</label>
                    <input type="number" step="any" name="longitude"
                           id="longitude" class="form-control">
                </div>
            </div>
        </section>

        <div class="mb-3">
            <label class="form-label">Photo du problème</label>
            <input type="file" name="photo" class="form-control"
                   accept="image/jpeg,image/png,image/webp">
        </div>

        <button type="submit" class="btn btn-primary">
            Envoyer le signalement
        </button>
    </form>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const latitudeInput = document.getElementById('latitude');
const longitudeInput = document.getElementById('longitude');
const locationMessage = document.getElementById('locationMessage');
const locationButton = document.getElementById('getLocation');
let selectedMarker = null;
let reportMap = null;

function showLocationMessage(message, type) {
    locationMessage.className = `alert alert-${type} py-2 location-message`;
    locationMessage.textContent = message;
}

function setCoordinates(latitude, longitude, message) {
    const lat = Number(latitude);
    const lng = Number(longitude);

    if (!Number.isFinite(lat) || !Number.isFinite(lng) ||
        lat < -90 || lat > 90 || lng < -180 || lng > 180) {
        showLocationMessage('Les coordonnées reçues ne sont pas valides.', 'danger');
        return;
    }

    latitudeInput.value = lat.toFixed(7);
    longitudeInput.value = lng.toFixed(7);

    if (reportMap) {
        const point = [lat, lng];
        reportMap.setView(point, 16);

        if (selectedMarker) {
            selectedMarker.setLatLng(point);
        } else {
            selectedMarker = L.marker(point).addTo(reportMap);
        }
    }

    showLocationMessage(message, 'success');
}

function getLocationErrorMessage(error) {
    if (error.code === 1) {
        return 'Autorisation refusée. Autorisez la localisation dans les paramètres du navigateur, ou choisissez un point sur la carte.';
    }
    if (error.code === 2) {
        return 'Position indisponible. Vérifiez les services de localisation, ou choisissez un point sur la carte.';
    }
    if (error.code === 3) {
        return 'La recherche de position a expiré. Réessayez ou choisissez un point sur la carte.';
    }
    return 'Impossible d’obtenir votre position. Réessayez ou choisissez un point sur la carte.';
}

if (typeof L !== 'undefined') {
    reportMap = L.map('reportLocationMap').setView([33.5731, -7.5898], 12);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(reportMap);

    reportMap.on('click', event => {
        setCoordinates(
            event.latlng.lat,
            event.latlng.lng,
            'Position sélectionnée sur la carte.'
        );
    });
} else {
    showLocationMessage(
        'La carte ne peut pas être chargée. Vous pouvez saisir la latitude et la longitude manuellement.',
        'warning'
    );
}

locationButton.addEventListener('click', function () {
    if (!navigator.geolocation) {
        showLocationMessage(
            'La géolocalisation n’est pas prise en charge. Cliquez sur la carte ou saisissez les coordonnées.',
            'warning'
        );
        return;
    }

    if (!window.isSecureContext) {
        showLocationMessage(
            'La localisation automatique nécessite HTTPS ou localhost. Vous pouvez aussi choisir un point sur la carte.',
            'warning'
        );
        return;
    }

    locationButton.disabled = true;
    locationButton.innerHTML = '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span> Recherche…';
    showLocationMessage('Recherche de votre position…', 'info');

    navigator.geolocation.getCurrentPosition(
        position => {
            setCoordinates(
                position.coords.latitude,
                position.coords.longitude,
                `Position trouvée (précision d’environ ${Math.round(position.coords.accuracy)} m).`
            );
            locationButton.disabled = false;
            locationButton.innerHTML = '<i class="bi bi-crosshair me-1"></i> Utiliser ma position';
        },
        error => {
            showLocationMessage(getLocationErrorMessage(error), 'warning');
            locationButton.disabled = false;
            locationButton.innerHTML = '<i class="bi bi-crosshair me-1"></i> Réessayer';
        },
        { enableHighAccuracy: true, timeout: 15000, maximumAge: 30000 }
    );
});

function syncMarkerFromInputs() {
    if (!reportMap || latitudeInput.value === '' || longitudeInput.value === '') {
        return;
    }

    const lat = Number(latitudeInput.value);
    const lng = Number(longitudeInput.value);

    if (!Number.isFinite(lat) || !Number.isFinite(lng) ||
        lat < -90 || lat > 90 || lng < -180 || lng > 180) {
        return;
    }

    const point = [lat, lng];
    if (selectedMarker) {
        selectedMarker.setLatLng(point);
    } else {
        selectedMarker = L.marker(point).addTo(reportMap);
    }
    reportMap.panTo(point);
}

latitudeInput.addEventListener('change', syncMarkerFromInputs);
longitudeInput.addEventListener('change', syncMarkerFromInputs);
</script>

<?php require_once __DIR__ . '/../shared/footer.php'; ?>