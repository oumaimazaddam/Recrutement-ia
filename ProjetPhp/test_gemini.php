<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "=== TEST 1 : PHP fonctionne ===<br>";

// Test database
$dbPath = __DIR__ . '/database.php';
echo "Chemin database.php : " . $dbPath . "<br>";
echo "Fichier existe : " . (file_exists($dbPath) ? 'OUI' : 'NON') . "<br>";

require_once $dbPath;
echo "=== TEST 2 : database.php chargé ===<br>";

// Test constante
echo "GEMINI_API_KEY définie : " . (defined('GEMINI_API_KEY') ? 'OUI' : 'NON') . "<br>";
echo "Valeur : " . (defined('GEMINI_API_KEY') ? substr(GEMINI_API_KEY, 0, 10) . '...' : 'VIDE') . "<br>";

// Test cURL
echo "=== TEST 3 : cURL ===<br>";
echo "cURL disponible : " . (function_exists('curl_init') ? 'OUI' : 'NON') . "<br>";

// Test appel Gemini
echo "=== TEST 4 : Appel Gemini ===<br>";
$url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key=' . GEMINI_API_KEY;

$payload = json_encode([
    'contents' => [['parts' => [['text' => 'Dis bonjour en français']]]],
    'generationConfig' => ['maxOutputTokens' => 50]
]);

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_TIMEOUT        => 15
]);

$response  = curl_exec($ch);
$curlError = curl_error($ch);
$httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "HTTP Code : " . $httpCode . "<br>";
echo "cURL Error : " . ($curlError ?: 'aucune') . "<br>";
echo "Réponse brute : <pre>" . htmlspecialchars($response) . "</pre>";