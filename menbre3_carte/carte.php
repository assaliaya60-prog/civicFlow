<?php
require_once __DIR__ . '/../shared/auth.php';

$stmt = $pdo->query("
    SELECT s.id, s.reference, s.titre, s.quartier,
           s.latitude, s.longitude, s.statut,
           c.nom AS categorie
    FROM signalements s
    INNER JOIN categories c ON c.id = s.categorie_id
    WHERE s.latitude IS NOT NULL
      AND s.longitude IS NOT NULL
    ORDER BY s.date_creation DESC
");
$signalements = $stmt->fetchAll();
$signalements = array_map(static function (array $signalement): array {
    $signalement['categorie'] = signalementCategoryLabel($signalement['categorie']);
    return $signalement;
}, $signalements);
$totalSignalements = (int) $pdo->query(
    "SELECT COUNT(*) FROM signalements"
)->fetchColumn();
$signalementsSansPosition = max(0, $totalSignalements - count($signalements));
$categories = array_values(array_unique(array_column($signalements, 'categorie')));
sort($categories, SORT_NATURAL | SORT_FLAG_CASE);

$pageTitle = 'Carte des signalements';
$pageStyles = ['https://unpkg.com/leaflet@1.9.4/dist/leaflet.css'];
require_once __DIR__ . '/../shared/header.php';
?>

<div class="container py-4 civic-map-page">
    <header class="map-page-header">
        <div>
            <p class="map-eyebrow">CivicFlow · Carte citoyenne</p>
            <h1 class="page-title mb-2">Les signalements sur la carte</h1>
            <p class="text-muted mb-0">
                Explorez les problèmes signalés dans votre ville et leur état de traitement.
            </p>
        </div>
        <a href="/CivicFlow/membre2_signalements/declaration.php"
           class="btn btn-primary">
            <i class="bi bi-plus-circle me-1"></i> Signaler un problème
        </a>
    </header>

    <div class="row g-3 map-summary">
        <div class="col-md-4">
            <div class="map-summary-card">
                <span class="map-summary-icon"><i class="bi bi-flag"></i></span>
                <div>
                    <span class="map-summary-value"><?= $totalSignalements ?></span>
                    <span class="map-summary-label">Signalements au total</span>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="map-summary-card">
                <span class="map-summary-icon"><i class="bi bi-geo-alt"></i></span>
                <div>
                    <span class="map-summary-value"><?= count($signalements) ?></span>
                    <span class="map-summary-label">Affichés sur la carte</span>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="map-summary-card">
                <span class="map-summary-icon"><i class="bi bi-geo"></i></span>
                <div>
                    <span class="map-summary-value"><?= $signalementsSansPosition ?></span>
                    <span class="map-summary-label">Sans position GPS</span>
                </div>
            </div>
        </div>
    </div>

    <section class="card map-panel">
        <div class="map-panel-heading">
            <div>
                <h2 class="h5 mb-1">Explorer les signalements</h2>
                <p class="text-muted small mb-0">
                    Zoomez sur la carte ou sélectionnez un marqueur pour voir les détails.
                </p>
            </div>
            <span class="map-visible-count" id="visibleReportCount">
                <?= count($signalements) ?> résultat(s)
            </span>
        </div>

        <div class="map-toolbar">
            <label class="map-filter">
                <span>Catégorie</span>
                <select id="categoryFilter" class="form-select">
                    <option value="">Toutes les catégories</option>
                    <?php foreach ($categories as $categorie): ?>
                        <option value="<?= e($categorie) ?>"><?= e($categorie) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label class="map-filter">
                <span>État du signalement</span>
                <select id="statusFilter" class="form-select">
                    <option value="">Tous les états</option>
                    <option value="recu">Reçu</option>
                    <option value="valide">Validé</option>
                    <option value="en_cours">En cours</option>
                    <option value="resolu">Résolu</option>
                    <option value="rejete">Rejeté</option>
                </select>
            </label>

            <button type="button" class="btn btn-outline-success map-locate-button"
                    id="locateMap">
                <i class="bi bi-crosshair me-1"></i> Ma position
            </button>
        </div>

        <p id="mapFeedback" class="map-feedback" role="status" aria-live="polite"></p>

        <div class="map-shell">
            <div id="map" role="region" aria-label="Carte des signalements"></div>
            <div id="mapEmptyState" class="map-empty-state<?= $signalements ? ' d-none' : '' ?>">
                <div class="map-empty-content">
                    <i class="bi bi-geo-alt map-empty-icon" aria-hidden="true"></i>
                    <h3 class="h5">Aucun signalement géolocalisé</h3>
                    <p class="mb-0">
                        Les signalements avec une position apparaîtront ici.
                        Vous pouvez déplacer la carte et cliquer sur un marqueur pour le consulter.
                    </p>
                </div>
            </div>
        </div>

        <div class="map-legend" aria-label="Légende des états">
            <span class="map-legend-title">État :</span>
            <span><i class="map-legend-dot status-recu"></i> Reçu</span>
            <span><i class="map-legend-dot status-valide"></i> Validé</span>
            <span><i class="map-legend-dot status-en_cours"></i> En cours</span>
            <span><i class="map-legend-dot status-resolu"></i> Résolu</span>
            <span><i class="map-legend-dot status-rejete"></i> Rejeté</span>
        </div>
    </section>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const reports = <?= json_encode(
    $signalements,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
) ?>;

const statusLabels = {
    recu: 'Reçu',
    valide: 'Validé',
    en_cours: 'En cours',
    resolu: 'Résolu',
    rejete: 'Rejeté'
};

const map = L.map('map', { scrollWheelZoom: false }).setView([33.5731, -7.5898], 12);

L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap contributors'
}).addTo(map);

const reportLayer = L.featureGroup().addTo(map);
const categoryFilter = document.getElementById('categoryFilter');
const statusFilter = document.getElementById('statusFilter');
const emptyState = document.getElementById('mapEmptyState');
const emptyContent = emptyState.querySelector('.map-empty-content');
const visibleCount = document.getElementById('visibleReportCount');
const mapFeedback = document.getElementById('mapFeedback');
let currentLocationMarker = null;

const validReports = reports.filter(report => {
    const lat = Number(report.latitude);
    const lng = Number(report.longitude);

    return Number.isFinite(lat) && Number.isFinite(lng) &&
        lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180;
});

function renderReports() {
    const selectedCategory = categoryFilter.value;
    const selectedStatus = statusFilter.value;
    const filteredReports = validReports.filter(report =>
        (!selectedCategory || report.categorie === selectedCategory) &&
        (!selectedStatus || report.statut === selectedStatus)
    );

    reportLayer.clearLayers();

    filteredReports.forEach(report => {
        const lat = Number(report.latitude);
        const lng = Number(report.longitude);
        const status = statusLabels[report.statut] ? report.statut : 'recu';
        const icon = L.divIcon({
            className: 'civic-map-marker',
            html: `<span class="civic-marker-dot status-${status}"></span>`,
            iconSize: [24, 24],
            iconAnchor: [12, 12]
        });
        const marker = L.marker([lat, lng], { icon }).addTo(reportLayer);
        const popup = `
            <strong>${escapeHtml(report.titre)}</strong><br>
            Référence : ${escapeHtml(report.reference)}<br>
            Catégorie : ${escapeHtml(report.categorie)}<br>
            Quartier : ${escapeHtml(report.quartier)}<br>
            État : ${escapeHtml(statusLabels[status])}
        `;

        marker.bindPopup(popup);
    });

    visibleCount.textContent = `${filteredReports.length} résultat(s)`;
    emptyState.classList.toggle('d-none', filteredReports.length > 0);

    if (filteredReports.length === 0) {
        const hasFilters = Boolean(selectedCategory || selectedStatus);
        emptyContent.querySelector('h3').textContent = hasFilters
            ? 'Aucun résultat pour ces filtres'
            : 'Aucun signalement géolocalisé';
        emptyContent.querySelector('p').textContent = hasFilters
            ? 'Essayez une autre catégorie ou un autre état.'
            : 'Les signalements avec une position apparaîtront ici.';
        return;
    }

    if (filteredReports.length === 1) {
        const report = filteredReports[0];
        map.setView([Number(report.latitude), Number(report.longitude)], 15);
        return;
    }

    map.fitBounds(reportLayer.getBounds(), { padding: [36, 36], maxZoom: 15 });
}

categoryFilter.addEventListener('change', renderReports);
statusFilter.addEventListener('change', renderReports);
renderReports();

document.getElementById('locateMap').addEventListener('click', function () {
    if (!navigator.geolocation) {
        mapFeedback.textContent = 'La géolocalisation n’est pas prise en charge par ce navigateur.';
        return;
    }

    mapFeedback.textContent = 'Recherche de votre position…';
    navigator.geolocation.getCurrentPosition(
        position => {
            const point = [position.coords.latitude, position.coords.longitude];
            map.setView(point, 15);
            if (currentLocationMarker) {
                currentLocationMarker.setLatLng(point);
            } else {
                currentLocationMarker = L.circleMarker(point, {
                    radius: 8,
                    color: '#176b55',
                    fillColor: '#38a987',
                    fillOpacity: 0.9
                }).addTo(map);
            }
            currentLocationMarker.bindPopup('Votre position').openPopup();
            mapFeedback.textContent = 'Carte centrée sur votre position.';
        },
        error => {
            mapFeedback.textContent = locationErrorMessage(error);
        },
        { enableHighAccuracy: true, timeout: 15000, maximumAge: 30000 }
    );
});

function locationErrorMessage(error) {
    if (error.code === 1) {
        return 'Accès refusé. Autorisez la localisation dans les paramètres du navigateur.';
    }
    if (error.code === 2) {
        return 'Position indisponible. Vérifiez que les services de localisation sont activés.';
    }
    if (error.code === 3) {
        return 'La recherche a expiré. Réessayez ou autorisez la localisation.';
    }
    return 'Impossible d’obtenir votre position. Réessayez.';
}

function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, char => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    })[char]);
}
</script>

<?php require_once __DIR__ . '/../shared/footer.php'; ?>