<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/database.php';

echo "GROQ_API_KEY définie : " . (defined('GROQ_API_KEY') ? 'OUI' : 'NON') . "<br>";
echo "Valeur : " . (defined('GROQ_API_KEY') ? substr(GROQ_API_KEY, 0, 15) . '...' : 'VIDE') . "<br>";

$payload = json_encode([
    'model'    => 'llama-3.3-70b-versatile',
    'messages' => [['role' => 'user', 'content' => 'Dis bonjour']],
    'max_tokens' => 50
]);

$ch = curl_init('https://api.groq.com/openai/v1/chat/completions');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'Authorization: Bearer ' . GROQ_API_KEY
    ],
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_TIMEOUT        => 30
]);

$response  = curl_exec($ch);
$curlError = curl_error($ch);
$httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "HTTP Code : " . $httpCode . "<br>";
echo "cURL Error : " . ($curlError ?: 'aucune') . "<br>";
echo "Réponse : <pre>" . htmlspecialchars($response) . "</pre>";