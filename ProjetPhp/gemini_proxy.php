<?php
error_reporting(E_ALL);
ini_set('display_errors', 0); 
ini_set('log_errors', 1);

require_once __DIR__ . '/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Méthode non autorisée']);
    exit;
}

$input = file_get_contents('php://input');

if (empty($input)) {
    http_response_code(400);
    echo json_encode(['error' => 'Body vide']);
    exit;
}

$data = json_decode($input, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    echo json_encode(['error' => 'JSON invalide : ' . json_last_error_msg()]);
    exit;
}

if (!isset($data['message']) || empty($data['message'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Champ message manquant ou vide']);
    exit;
}

if (!defined('GROQ_API_KEY') || empty(GROQ_API_KEY)) {
    http_response_code(500);
    echo json_encode(['error' => 'GROQ_API_KEY non définie']);
    exit;
}
$payload = json_encode([
    'model'    => 'llama-3.3-70b-versatile',
    'messages' => [
        ['role' => 'user', 'content' => $data['message']]
    ],
    'max_tokens'  => $data['max_tokens'] ?? 1024,  // ← dynamique
    'temperature' => 0.7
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

if ($curlError) {
    http_response_code(500);
    echo json_encode(['error' => 'Erreur cURL : ' . $curlError]);
    exit;
}

$result = json_decode($response, true);

if ($httpCode !== 200) {
    http_response_code($httpCode);
    echo json_encode(['error' => $result['error']['message'] ?? 'Erreur Groq inconnue']);
    exit;
}

if (!isset($result['choices'][0]['message']['content'])) {
    http_response_code(500);
    echo json_encode(['error' => 'Réponse Groq inattendue', 'raw' => $result]);
    exit;
}

echo json_encode([
    'success' => true,
    'text'    => $result['choices'][0]['message']['content']
]);