<?php
require_once 'config.php';

if (!is_logged_in()) {
    redirect('login.php');
}

$stmt = $pdo->prepare("SELECT * FROM devices WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$devices = $stmt->fetchAll();

$imei = $_GET['imei'] ?? '';
$date_from = $_GET['date_from'] ?? date('Y-m-d 00:00:00');
$date_to = $_GET['date_to'] ?? date('Y-m-d 23:59:59');

$locations = [];
if ($imei) {
    $stmt = $pdo->prepare("SELECT * FROM locations WHERE imei = ? AND timestamp BETWEEN ? AND ? ORDER BY timestamp ASC");
    $stmt->execute([$imei, $date_from, $date_to]);
    $locations = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>History - GPS Tracker Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
    <style>
        #map { height: 500px; border: 1px solid #ddd; border-radius: 8px; }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="container">
        <div class="card mb-4">
            <div class="card-header bg-dark text-white">Filter History</div>
            <div class="card-body">
                <form class="row g-3" method="GET">
                    <div class="col-md-3">
                        <label class="form-label">Select Device</label>
                        <select name="imei" class="form-select" required>
                            <option value="">-- Select --</option>
                            <?php foreach ($devices as $device): ?>
                                <option value="<?php echo $device['imei']; ?>" <?php echo $imei == $device['imei'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($device['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">From</label>
                        <input type="datetime-local" name="date_from" class="form-control" value="<?php echo date('Y-m-d\TH:i', strtotime($date_from)); ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">To</label>
                        <input type="datetime-local" name="date_to" class="form-control" value="<?php echo date('Y-m-d\TH:i', strtotime($date_to)); ?>">
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">Show History</button>
                    </div>
                </form>
            </div>
        </div>

        <div id="map" class="mb-4"></div>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script>
        var map = L.map('map').setView([-6.2088, 106.8456], 5);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(map);

        var pathData = <?php echo json_encode($locations); ?>;
        
        if (pathData.length > 0) {
            var latlngs = pathData.map(loc => [parseFloat(loc.latitude), parseFloat(loc.longitude)]);
            
            // Draw path
            var polyline = L.polyline(latlngs, {color: 'red', weight: 4}).addTo(map);
            
            // Zoom map to polyline
            map.fitBounds(polyline.getBounds());

            // Add markers for start and end
            L.marker(latlngs[0]).addTo(map).bindPopup("Start point: " + pathData[0].timestamp);
            L.marker(latlngs[latlngs.length - 1]).addTo(map).bindPopup("End point: " + pathData[pathData.length - 1].timestamp);

            // Add circle markers for all points to show direction
            pathData.forEach((loc, idx) => {
                L.circleMarker([loc.latitude, loc.longitude], {radius: 3, color: 'blue'})
                 .addTo(map)
                 .bindPopup(`Time: ${loc.timestamp}<br>Speed: ${loc.speed} km/h`);
            });
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
