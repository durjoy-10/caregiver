<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isProviderLoggedIn()) {
    redirectToLogin('provider');
}

$provider_id = $_SESSION['provider_id'];
$request_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$stmt = $conn->prepare("SELECT sr.*, u.first_name AS user_first, u.last_name AS user_last, u.email AS user_email, s.service_name FROM service_requests sr JOIN users u ON sr.user_id = u.user_id JOIN services s ON sr.service_id = s.service_id WHERE sr.request_id = ? AND sr.provider_id = ?");
$stmt->bind_param('ii', $request_id, $provider_id);
$stmt->execute();
$request = $stmt->get_result()->fetch_assoc();

if (!$request) {
    header('Location: ' . BASE_URL . 'provider/requests.php');
    exit();
}

include '../includes/header.php';
?>
<main>
    <div class="container" style="max-width: 900px; margin: 40px auto;">
        <div class="card">
            <div class="card-header">
                <h2 style="margin:0;">Request from <?php echo htmlspecialchars($request['user_first'] . ' ' . $request['user_last']); ?></h2>
            </div>
            <div class="card-body">
                <p><strong>Service:</strong> <?php echo htmlspecialchars($request['service_name']); ?></p>
                <p><strong>Requested for:</strong> <?php echo htmlspecialchars($request['booking_datetime']); ?></p>
                <p><strong>Message:</strong><br><?php echo nl2br(htmlspecialchars($request['message'])); ?></p>
                <?php if (!empty($request['latitude']) && !empty($request['longitude'])): ?>
                    <p><strong>Location:</strong> <a href="https://www.google.com/maps/search/?api=1&query=<?php echo urlencode($request['latitude'] . ',' . $request['longitude']); ?>" target="_blank">Open in Google Maps</a></p>
                    <div id="previewMap" style="width:100%; height:300px; border-radius:8px; overflow:hidden; margin-bottom:12px;"></div>
                <?php endif; ?>

                <div style="display:flex; gap:12px; margin-top:20px;">
                    <?php if ($request['status'] === 'pending'): ?>
                        <form method="POST" action="<?php echo BASE_URL; ?>actions/confirm_request.php" style="margin:0;">
                            <input type="hidden" name="request_id" value="<?php echo $request['request_id']; ?>">
                            <button type="submit" class="btn btn-success">Confirm</button>
                        </form>

                        <button class="btn btn-danger" onclick="showReject()">Reject</button>
                    <?php else: ?>
                        <p>Status: <strong><?php echo htmlspecialchars($request['status']); ?></strong></p>
                    <?php endif; ?>
                </div>

                <div id="rejectBox" style="display:none; margin-top:15px;">
                    <form method="POST" action="<?php echo BASE_URL; ?>actions/reject_request.php">
                        <input type="hidden" name="request_id" value="<?php echo $request['request_id']; ?>">
                        <div class="form-group">
                            <label for="reason">Rejection reason (optional)</label>
                            <textarea name="reason" id="reason" class="form-control" rows="4"></textarea>
                        </div>
                        <button type="submit" class="btn btn-danger">Confirm Reject</button>
                        <button type="button" class="btn" onclick="hideReject()" style="background:#999; color:white;">Cancel</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
function showReject(){ document.getElementById('rejectBox').style.display = 'block'; }
function hideReject(){ document.getElementById('rejectBox').style.display = 'none'; }

// Preview map load
(function(){
    <?php if (!empty($request['latitude']) && !empty($request['longitude'])): ?>
    const latVal = <?php echo floatval($request['latitude']); ?>;
    const lngVal = <?php echo floatval($request['longitude']); ?>;
    const apiKey = typeof GOOGLE_MAPS_API_KEY !== 'undefined' ? GOOGLE_MAPS_API_KEY : '';
    if (apiKey){
        function initPreviewMap(){
            const pos = {lat: latVal, lng: lngVal};
            const map = new google.maps.Map(document.getElementById('previewMap'), {center: pos, zoom: 14});
            new google.maps.Marker({position: pos, map: map});
        }
        const s = document.createElement('script');
        s.src = `https://maps.googleapis.com/maps/api/js?key=${apiKey}&callback=initPreviewMap`;
        s.async = true;
        document.head.appendChild(s);
    } else {
        // Leaflet fallback
        if (!document.querySelector('link[href*="leaflet"]')) {
            const link = document.createElement('link');
            link.rel = 'stylesheet';
            link.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
            document.head.appendChild(link);
        }
        if (typeof L === 'undefined') {
            const s = document.createElement('script');
            s.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
            s.onload = () => createPreviewLeaflet();
            document.head.appendChild(s);
        } else {
            createPreviewLeaflet();
        }

        function createPreviewLeaflet(){
            const pos = [latVal, lngVal];
            const map = L.map('previewMap').setView(pos, 14);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap contributors' }).addTo(map);
            L.marker(pos).addTo(map);
        }
    }
    <?php endif; ?>
})();
</script>

<?php include '../includes/footer.php'; ?>
