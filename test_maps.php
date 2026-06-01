<?php

$apiKey = 'AIzaSyBV3g-cpje1nET-YEcqherkg3bY1XyJvdc';

$payload = json_encode([
    'origin'      => ['address' => 'Bogota, Colombia'],
    'destination' => ['address' => 'Medellin, Colombia'],
    'travelMode'  => 'DRIVE',
]);

$ch = curl_init('https://routes.googleapis.com/directions/v2:computeRoutes');

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'X-Goog-Api-Key: ' . $apiKey,
        'X-Goog-FieldMask: routes.duration,routes.distanceMeters',
    ],
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "HTTP Code: $httpCode\n";
echo $response . "\n";
