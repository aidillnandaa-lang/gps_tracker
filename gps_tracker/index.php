<?php
require_once 'config.php';

if (!is_logged_in()) {
    redirect('login.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - GPS Tracker Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
    <style>
        body, html { height: 100%; margin: 0; }
        #wrapper { display: flex; height: calc(100vh - 56px); }
        #sidebar { width: 300px; border-right: 1px solid #ddd; background: #f8f9fa; overflow-y: auto; }
        #map { flex-grow: 1; }
        .device-item { padding: 15px; border-bottom: 1px solid #ddd; cursor: pointer; transition: 0.2s; }
        .device-item:hover { background: #e9ecef; }
        .device-item.active { background: #cfe2ff; }
        .status-dot { height: 10px; width: 10px; border-radius: 50%; display: inline-block; margin-right: 5px; }
        .online { background-color: #28a745; }
        .offline { background-color: #6c757d; }
        .stat-icon { font-size: 0.8rem; margin-right: 10px; }
        .battery-bar { height: 5px; width: 30px; background: #ddd; display: inline-block; border-radius: 2px; vertical-align: middle; }
        .battery-level { height: 100%; background: #28a745; border-radius: 2px; }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <div id="wrapper">
        <div id="sidebar">
            <h5 class="p-3 bg-dark text-white mb-0">My Devices</h5>
            <div id="device-list">
                <!-- Device list will be populated here -->
                <div class="p-3 text-center">Loading devices...</div>
            </div>
        </div>
        <div id="map"></div>
    </div>

    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script>
        var map = L.map('map').setView([-6.2088, 106.8456], 5); // Default center Indonesia

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(map);

        var markers = {};
        var selectedImei = null;

        function updateLocations() {
            fetch('get_locations.php')
                .then(response => response.json())
                .then(data => {
                    var listHtml = '';
                    
                    data.forEach(device => {
                        // Update Marker only if lat/lng exists
                        if (device.lat !== null && device.lng !== null) {
                            if (markers[device.imei]) {
                                markers[device.imei].setLatLng([device.lat, device.lng]);
                            } else {
                                markers[device.imei] = L.marker([device.lat, device.lng])
                                    .addTo(map)
                                    .bindPopup(`<b>${device.name}</b><br>IMEI: ${device.imei}<br>Speed: ${device.speed} km/h<br>Last seen: ${device.last_update}`);
                            }
                        }

                        // Update Sidebar
                        var statusClass = (device.status === 'online') ? 'online' : 'offline';
                        var clickAction = (device.lat !== null) ? `onclick="focusDevice('${device.imei}', ${device.lat}, ${device.lng})"` : 'onclick="alert(\'No location data yet\')"';
                        
                        var batteryColor = device.battery > 20 ? '#28a745' : '#dc3545';
                        var satColor = device.satellites >= 4 ? '#28a745' : '#ffc107';

                        listHtml += `
                            <div class="device-item ${selectedImei === device.imei ? 'active' : ''}" ${clickAction}>
                                <div class="d-flex justify-content-between">
                                    <strong>${device.name}</strong>
                                    <span class="status-dot ${statusClass}"></span>
                                </div>
                                <small class="text-muted d-block mb-1">${device.imei}</small>
                                
                                <div class="mt-2" style="font-size: 0.75rem;">
                                    <span class="stat-icon" title="Satellites">🛰️ <span style="color:${satColor}">${device.satellites}</span></span>
                                    <span class="stat-icon" title="Battery">🔋 ${device.battery}%</span>
                                    <span class="stat-icon" title="GSM Signal">📶 ${device.gsm}%</span>
                                </div>
                                
                                <div class="mt-1">
                                    <small class="text-muted">${device.last_update || 'Never'}</small>
                                    ${device.lat === null ? '<br><small class="text-danger">Waiting for GPS...</small>' : ''}
                                </div>
                            </div>
                        `;
                    });

                    if (data.length === 0) {
                        listHtml = '<div class="p-3 text-center">No devices added yet.<br><a href="devices.php" class="btn btn-sm btn-primary mt-2">Add Device</a></div>';
                    }

                    document.getElementById('device-list').innerHTML = listHtml;
                })
                .catch(err => console.error('Error fetching locations:', err));
        }

        function focusDevice(imei, lat, lng) {
            selectedImei = imei;
            map.setView([lat, lng], 15);
            markers[imei].openPopup();
            updateLocations(); // Refresh list to show active state
        }

        // Auto refresh every 5 seconds
        setInterval(updateLocations, 5000);
        updateLocations(); // Initial load
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
