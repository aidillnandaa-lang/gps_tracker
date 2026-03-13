<?php
require_once 'config.php';

// Example request: api.php?imei=123456789&lat=-6.200000&lon=106.816666&speed=0&alt=10
// Support both GET and POST
$imei = $_REQUEST['imei'] ?? null;
$lat = $_REQUEST['lat'] ?? null;
$lon = $_REQUEST['lon'] ?? null;
$speed = $_REQUEST['speed'] ?? 0;
$alt = $_REQUEST['alt'] ?? 0;
$batt = $_REQUEST['batt'] ?? 0;
$gsm = $_REQUEST['gsm'] ?? 0;
$sats = $_REQUEST['sats'] ?? 0;

if (!$imei || !$lat || !$lon) {
    http_response_code(400);
    die("Error: Missing parameters (imei, lat, lon required)");
}

// Check if device exists
$stmt = $pdo->prepare("SELECT id FROM devices WHERE imei = ?");
$stmt->execute([$imei]);
$device = $stmt->fetch();

if (!$device) {
    http_response_code(404);
    die("Error: Device with IMEI $imei not found in our system.");
}

try {
    // 1. Insert into locations history
    $stmt = $pdo->prepare("INSERT INTO locations (imei, latitude, longitude, speed, altitude, battery, gsm, satellites) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$imei, $lat, $lon, $speed, $alt, $batt, $gsm, $sats]);

    // 2. Update device status and last_update
    $stmt = $pdo->prepare("UPDATE devices SET status = 'online', last_update = CURRENT_TIMESTAMP WHERE imei = ?");
    $stmt->execute([$imei]);

    echo "OK: Location updated successfully.";
} catch (PDOException $e) {
    http_response_code(500);
    die("Error: " . $e->getMessage());
}
?>
