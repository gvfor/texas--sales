<?php

// Test Sales Portal API with proper authentication

$apiKey = 'tx_ops_secure_888';
$baseUrl = 'http://127.0.0.1:8003/api';

echo "=== Testing Sales Portal API ===\n\n";

// Test 1: Sales Visa Applications
echo "1. Testing Sales Visa Applications...\n";
$ch = curl_init("$baseUrl/sales-visa/applications");
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'X-OPS-KEY: ' . $apiKey,
    'Accept: application/json'
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "   Status Code: $httpCode\n";
echo "   Response: " . substr($response, 0, 200) . "...\n\n";

// Test 2: VFS Appointments
echo "2. Testing VFS Appointments...\n";
$ch = curl_init("$baseUrl/vfs-appointments");
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'X-OPS-KEY: ' . $apiKey,
    'Accept: application/json'
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "   Status Code: $httpCode\n";
echo "   Response: " . substr($response, 0, 200) . "...\n\n";

// Test 3: Holiday Packages
echo "3. Testing Holiday Packages...\n";
$ch = curl_init("$baseUrl/holiday-packages");
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'X-OPS-KEY: ' . $apiKey,
    'Accept: application/json'
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "   Status Code: $httpCode\n";
echo "   Response: " . substr($response, 0, 200) . "...\n\n";

// Test 4: Without API Key (should fail)
echo "4. Testing WITHOUT API Key (should get 401)...\n";
$ch = curl_init("$baseUrl/sales-visa/applications");
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/json']);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "   Status Code: $httpCode\n";
echo "   Response: $response\n\n";

echo "=== Test Complete ===\n";
