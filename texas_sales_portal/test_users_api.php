<?php

// Test Users/Salesmen API

$apiKey = 'tx_ops_secure_888';
$baseUrl = 'http://127.0.0.1:8003/api';

echo "=== Testing Users/Salesmen API ===\n\n";

// Test 1: Get All Users
echo "1. GET All Users...\n";
$ch = curl_init("$baseUrl/users");
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'X-OPS-KEY: ' . $apiKey,
    'Accept: application/json'
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "   Status Code: $httpCode\n";
if ($httpCode == 200) {
    $data = json_decode($response, true);
    echo "   Total Users: " . $data['count'] . "\n";
    if (isset($data['data']) && count($data['data']) > 0) {
        echo "   Sample User: " . $data['data'][0]['name'] . " (" . $data['data'][0]['email'] . ")\n";
    }
} else {
    echo "   Response: $response\n";
}
echo "\n";

// Test 2: Get Specific User (assuming ID 1 exists)
echo "2. GET User by ID (1)...\n";
$ch = curl_init("$baseUrl/users/1");
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'X-OPS-KEY: ' . $apiKey,
    'Accept: application/json'
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "   Status Code: $httpCode\n";
if ($httpCode == 200) {
    $data = json_decode($response, true);
    echo "   User: " . $data['data']['name'] . " (" . $data['data']['email'] . ")\n";
    echo "   User Type: " . $data['data']['user_type'] . "\n";
} else {
    echo "   Response: $response\n";
}
echo "\n";

echo "=== Test Complete ===\n";
