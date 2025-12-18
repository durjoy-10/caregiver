<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Booking request handler using service_requests + notifications
if (!isUserLoggedIn()) {
    redirectToLogin('user');
}

$user_id = $_SESSION['user_id'];
$provider_id = isset($_GET['provider_id']) ? intval($_GET['provider_id']) : (isset($_POST['provider_id']) ? intval($_POST['provider_id']) : 0);
$service_id = isset($_GET['service_id']) ? intval($_GET['service_id']) : (isset($_POST['service_id']) ? intval($_POST['service_id']) : 0);

if ($provider_id <= 0 || $service_id <= 0) {
    header('Location: ' . BASE_URL . 'pages/services.php');
    exit();
}

$provider = getProviderById($provider_id, $conn);
if (!$provider || $provider['status'] !== 'approved' || !$provider['is_active']) {
    header('Location: ' . BASE_URL . 'pages/services.php');
    exit();
}

$service_name = getServiceName($service_id, $conn);

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $booking_date = isset($_POST['booking_date']) ? sanitize($_POST['booking_date']) : '';
    $booking_time = isset($_POST['booking_time']) ? sanitize($_POST['booking_time']) : '';
    $message = isset($_POST['description']) ? sanitize($_POST['description']) : '';
    $latitude = isset($_POST['latitude']) && is_numeric($_POST['latitude']) ? floatval($_POST['latitude']) : null;
    $longitude = isset($_POST['longitude']) && is_numeric($_POST['longitude']) ? floatval($_POST['longitude']) : null;

    if (empty($booking_date) || empty($booking_time)) {
        $errors[] = isset($lang['error_required']) ? $lang['error_required'] : 'Please provide date and time.';
    }

    // Prevent duplicate spam: same user/provider/service within last 15 minutes
    $check = $conn->prepare("SELECT COUNT(*) as c FROM service_requests WHERE user_id = ? AND provider_id = ? AND service_id = ? AND status = 'pending' AND created_at > (NOW() - INTERVAL 15 MINUTE)");
    $check->bind_param('iii', $user_id, $provider_id, $service_id);
    $check->execute();
    $row = $check->get_result()->fetch_assoc();
    if ($row && $row['c'] > 0) {
        $errors[] = 'You have a recent pending request for this service. Please wait for provider response.';
    }

    if (empty($errors)) {
        $booking_datetime = $booking_date . ' ' . $booking_time;

        $ins = $conn->prepare("INSERT INTO service_requests (user_id, provider_id, service_id, booking_datetime, message, latitude, longitude, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')");
        $ins->bind_param('iiissdd', $user_id, $provider_id, $service_id, $booking_datetime, $message, $latitude, $longitude);
        if ($ins->execute()) {
            $request_id = $conn->insert_id;

            // Create provider notification
            $user = getUserById($user_id, $conn);
            $maps_link = ($latitude && $longitude) ? 'https://www.google.com/maps/search/?api=1&query=' . urlencode($latitude . ',' . $longitude) : '';
            $notif_msg = sprintf("New booking request from %s %s for %s on %s. Location: %s", $user['first_name'], $user['last_name'], $service_name, $booking_datetime, $maps_link);

            $n = $conn->prepare("INSERT INTO notifications (recipient_type, recipient_id, message) VALUES ('provider', ?, ?)");
            $n->bind_param('is', $provider_id, $notif_msg);
            $n->execute();

            // Log action for debugging
            if ($conn->query("SHOW TABLES LIKE 'action_logs'")->num_rows) {
                $stmtLog = $conn->prepare("INSERT INTO action_logs (action, details) VALUES ('request_created', ?)");
                $details = sprintf('request_id=%d user_id=%d provider_id=%d service_id=%d datetime=%s', $request_id, $user_id, $provider_id, $service_id, $booking_datetime);
                $stmtLog->bind_param('s', $details);
                $stmtLog->execute();
            }

            header('Location: ' . BASE_URL . 'user/bookings.php?msg=requested');
            exit();
        } else {
            $errors[] = isset($lang['error_booking']) ? $lang['error_booking'] : 'Failed to create request.';
        }
    }
}

$page_title = isset($lang['book_service'] ) ? $lang['book_service'] : 'Book Service';
include '../includes/header.php';
?>
<main>
    <div class="container" style="max-width: 900px; margin: 40px auto;">
        <div class="card">
            <div class="card-header">
                <h2 style="text-align: center; margin: 0;">
                    <?php echo htmlspecialchars($provider['first_name'] . ' ' . $provider['last_name'] . ' - ' . ($lang['book_service'] ?? 'Book Service')); ?>
                </h2>
            </div>
            <div class="card-body">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger" style="background-color: #f8d7da; color: #721c24; padding: 12px; border-radius: 8px; margin-bottom: 15px;">
                        <?php foreach ($errors as $err) echo '<p style="margin:6px 0;">' . htmlspecialchars($err) . '</p>'; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" id="bookingForm">
                    <input type="hidden" name="provider_id" value="<?php echo $provider_id; ?>">
                    <input type="hidden" name="service_id" value="<?php echo $service_id; ?>">

                    <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div class="form-group">
                            <label for="booking_date"><?php echo htmlspecialchars($lang['booking_date'] ?? 'Booking Date'); ?></label>
                            <input type="date" id="booking_date" name="booking_date" required class="form-control">
                        </div>

                        <div class="form-group">
                            <label for="booking_time"><?php echo htmlspecialchars($lang['booking_time'] ?? 'Booking Time'); ?></label>
                            <input type="time" id="booking_time" name="booking_time" required class="form-control">
                        </div>
                    </div>

                    <div class="form-group" style="margin-top:15px;">
                        <label for="description"><?php echo htmlspecialchars($lang['description'] ?? 'Notes / Description'); ?></label>
                        <textarea id="description" name="description" class="form-control" rows="4"></textarea>
                    </div>

                    <h4 style="margin-top:20px;">Pick location</h4>
                    <p style="color:#666;">Click on the map to set your preferred service location or search an address.</p>
                    <input type="text" id="mapSearch" placeholder="Search location or address" class="form-control" style="margin-bottom:8px;" />
                    <div id="map" style="width:100%; height:350px; border-radius:8px; overflow:hidden; margin-bottom:8px;"></div>
                    <div id="mapSelectionInfo" style="font-size:14px; color:#333; padding:8px 12px; background:#f7f9f8; border-radius:6px; border:1px solid #e6eceb; margin-bottom:12px;">
                        <div><strong id="selAddress">No location selected</strong></div>
                        <div style="margin-top:6px; color:#666;">Coordinates: <span id="selCoords">-</span></div>
                    </div>
                    <input type="hidden" name="latitude" id="latitude">
                    <input type="hidden" name="longitude" id="longitude">

                    <div style="display:flex; gap:10px; align-items:center; margin-top: 15px;">
                        <div style="flex:1;">
                            <strong><?php echo htmlspecialchars($lang['service_label'] ?? 'Service'); ?>: <?php echo htmlspecialchars($service_name); ?></strong>
                        </div>
                        <button type="submit" class="btn btn-primary"><?php echo htmlspecialchars($lang['confirm_booking'] ?? 'Request Service'); ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>

<script>
// Map picker: prefer Google Maps when API key provided; otherwise use Leaflet (OpenStreetMap) fallback
let mapInstance;
let mapMarker;
const barishalBounds = { north: 23.2, south: 22.2, east: 91.0, west: 89.7 };
const barishalLeafletBounds = [[22.2, 89.7], [23.2, 91.0]];
function setLatLngInputs(lat, lng, address) {
    document.getElementById('latitude').value = lat;
    document.getElementById('longitude').value = lng;
    updateSelectionInfo(lat, lng, address);
}

function updateSelectionInfo(lat, lng, address) {
    const addrEl = document.getElementById('selAddress');
    const coordsEl = document.getElementById('selCoords');
    if (address) {
        addrEl.textContent = address;
    } else {
        addrEl.textContent = 'Selected location';
    }
    coordsEl.textContent = Number(lat).toFixed(6) + ', ' + Number(lng).toFixed(6);
}

function initGoogleMap() {
    const defaultPos = { lat: 22.7010, lng: 90.3535 };
    mapInstance = new google.maps.Map(document.getElementById('map'), { center: defaultPos, zoom: 13, restriction: { latLngBounds: { north: barishalBounds.north, south: barishalBounds.south, east: barishalBounds.east, west: barishalBounds.west }, strictBounds: false } });
    mapInstance.addListener('click', (e) => {
        const lat = e.latLng.lat();
        const lng = e.latLng.lng();
        if (lat < barishalBounds.south || lat > barishalBounds.north || lng < barishalBounds.west || lng > barishalBounds.east) {
            alert('Please select a location within Barishal area.');
            return;
        }
        placeGoogleMarker(e.latLng);
    });
    // Setup Places Autocomplete on search input
    const input = document.getElementById('mapSearch');
    if (input && google.maps.places) {
        const autocomplete = new google.maps.places.Autocomplete(input);
        autocomplete.bindTo('bounds', mapInstance);
        autocomplete.addListener('place_changed', function() {
            const place = autocomplete.getPlace();
            if (!place.geometry) return;
            if (place.geometry.location) {
                const lat = place.geometry.location.lat();
                const lng = place.geometry.location.lng();
                if (lat < barishalBounds.south || lat > barishalBounds.north || lng < barishalBounds.west || lng > barishalBounds.east) {
                    alert('Selected place is outside Barishal area. Please choose a Barishal location.');
                    return;
                }
                mapInstance.panTo(place.geometry.location);
                mapInstance.setZoom(15);
                const formatted = place.formatted_address || (place.name || '');
                placeGoogleMarker(place.geometry.location, formatted);
                if (formatted) input.value = formatted;
            }
        });
    }
}

function placeGoogleMarker(position, address) {
    if (mapMarker) mapMarker.setMap(null);
    mapMarker = new google.maps.Marker({ position: position, map: mapInstance });
    setLatLngInputs(position.lat(), position.lng(), address || null);
}

function initLeafletMap() {
    const defaultPos = [22.7010, 90.3535];
    // include Leaflet CSS/JS if not already
    if (!document.querySelector('link[href*="leaflet"]')) {
        const link = document.createElement('link');
        link.rel = 'stylesheet';
        link.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
        document.head.appendChild(link);
    }
    if (typeof L === 'undefined') {
        const s = document.createElement('script');
        s.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
        s.onload = () => createLeaflet();
        document.head.appendChild(s);
    } else {
        createLeaflet();
    }

    function createLeaflet() {
        mapInstance = L.map('map').setView(defaultPos, 13);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(mapInstance);
        mapInstance.setMaxBounds(barishalLeafletBounds);
        mapInstance.on('click', function(e) {
            const lat = e.latlng.lat;
            const lng = e.latlng.lng;
            if (lat < barishalBounds.south || lat > barishalBounds.north || lng < barishalBounds.west || lng > barishalBounds.east) {
                alert('Please select a location within Barishal area.');
                return;
            }
            placeLeafletMarker(e.latlng);
        });
        // Simple Nominatim search fallback using the mapSearch input
        const input = document.getElementById('mapSearch');
        if (input) {
            input.addEventListener('keydown', function(e){
                if (e.key === 'Enter') {
                    e.preventDefault();
                    const q = input.value.trim();
                    if (!q) return;
                    fetch('https://nominatim.openstreetmap.org/search?format=json&q=' + encodeURIComponent(q))
                        .then(res => res.json())
                        .then(data => {
                            if (data && data.length) {
                                const lat = parseFloat(data[0].lat);
                                const lon = parseFloat(data[0].lon);
                                if (lat < barishalBounds.south || lat > barishalBounds.north || lon < barishalBounds.west || lon > barishalBounds.east) {
                                    alert('Search result is outside Barishal area. Please refine your search.');
                                    return;
                                }
                                const display = data[0].display_name || '';
                                const latlng = {lat: lat, lng: lon};
                                mapInstance.setView([lat, lon], 15);
                                placeLeafletMarker(latlng, display);
                                if (display) input.value = display;
                            } else {
                                alert('Location not found');
                            }
                        })
                        .catch(err => { console.error(err); alert('Search error'); });
                }
            });
        }
    }
}

function placeLeafletMarker(latlng, address) {
    if (mapMarker) mapInstance.removeLayer(mapMarker);
    mapMarker = L.marker([latlng.lat, latlng.lng]).addTo(mapInstance);
    setLatLngInputs(latlng.lat, latlng.lng, address || null);
}

(function(){
    const apiKey = typeof GOOGLE_MAPS_API_KEY !== 'undefined' ? GOOGLE_MAPS_API_KEY : '';
    if (apiKey) {
        // Load Google Maps with Places library for autocomplete
        const s = document.createElement('script');
        s.src = `https://maps.googleapis.com/maps/api/js?key=${apiKey}&libraries=places&callback=initGoogleMap`;
        s.async = true;
        document.head.appendChild(s);
    } else {
        // Use Leaflet fallback
        initLeafletMap();
    }
})();
</script>

<?php include '../includes/footer.php'; ?>
