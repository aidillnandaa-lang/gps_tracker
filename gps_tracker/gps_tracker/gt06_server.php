<?php
/**
 * GT06 Protocol Listener (Simple Version)
 * Run this via command line: php gt06_server.php
 */
require_once 'config.php';

$port = 5023;
$socket = socket_create(AF_INET, SOCK_STREAM, SOL_TCP);
socket_bind($socket, '0.0.0.0', $port);
socket_listen($socket);

echo "GT06 Server started on port $port...\n";

while (true) {
    $client = socket_accept($socket);
    $input = socket_read($client, 1024);
    
    if (!$input) continue;

    // Convert binary to Hex for easy parsing
    $hex = bin2hex($input);
    echo "Received data: $hex\n";

    // GT06 Basic Parsing Logic (Simplified)
    // 7878 -> Start Bit
    if (substr($hex, 0, 4) == '7878') {
        $protocol_number = substr($hex, 6, 2);
        
        // 01 -> Login Message (Contains IMEI)
        if ($protocol_number == '01') {
            $imei_hex = substr($hex, 8, 16);
            $imei = ltrim($imei_hex, '0'); // Get IMEI
            echo "Device Login: $imei\n";
            
            // Response Login (Required by GT06)
            $response = hex2bin('78780501' . substr($hex, 24, 4) . '0d0a');
            socket_write($client, $response);
        }
        
        // 12 -> Location Data
        if ($protocol_number == '12') {
            // This is a complex binary format, usually 
            // lat/lon are in specific hex offsets
            // For production, you'd use a library, but here is the logic:
            echo "Location data received (Parsing required)...\n";
            
            // Note: Full GT06 binary parsing is extensive.
            // For testing, we log that data reached the server.
        }
    }
    
    socket_close($client);
}
?>
