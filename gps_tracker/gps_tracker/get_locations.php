<?php
require_once 'config.php';

if (!is_logged_in()) {
    http_response_code(403);
    die("Unauthorized");
}

// Fetch all devices for this user
$stmt = $pdo->prepare("SELECT * FROM devices WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$devices = $stmt->fetchAll();

$results = [];

foreach ($devices as $device) {
    // Get latest location for each device
    $stmt = $pdo->prepare("SELECT * FROM locations WHERE imei = ? ORDER BY timestamp DESC LIMIT 1");
    $stmt->execute([$device['imei']]);
    $location = $stmt->fetch();

    $device_data = [
        'id' => $device['id'],
        'name' => $device['name'],
        'imei' => $device['imei'],
        'status' => $device['status'],
        'last_update' => $device['last_update'],
        'lat' => $location ? (float)$location['latitude'] : null,
        'lng' => $location ? (float)$location['longitude'] : null,
        'speed' => $location ? $location['speed'] : 0,
        'alt' => $location ? $location['altitude'] : 0,
        'battery' => $location ? $location['battery'] : 0,
        'gsm' => $location ? $location['gsm'] : 0,
        'satellites' => $location ? $location['satellites'] : 0
    ];
    $results[] = $device_data;
}

header('Content-Type: application/json');
echo json_encode($results);
?>
