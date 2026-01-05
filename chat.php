<?php
// 1. Chargement des variables .env
if (file_exists(__DIR__ . '/.env')) {
    $lines = file(__DIR__ . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        if (strpos($line, '=') !== false) {
            list($name, $value) = explode('=', $line, 2);
            putenv(trim($name) . "=" . trim($value));
        }
    }
}

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

$json = file_get_contents('php://input');
$data = json_decode($json, true);
$userMsg = $data['message'] ?? '';

if (empty($userMsg)) {
    echo json_encode(['reply' => 'Erreur : Message vide.']);
    exit;
}

$apiKey = getenv('GEMINI_API_KEY'); 

// UTILISATION DE GEMINI 2.0 FLASH (Modèle actuel le plus stable)
$url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=" . $apiKey;

$payload = [
    "contents" => [[
        "parts" => [["text" => "Tu es Guillaume, un mec relax sur Discord. Réponds brièvement à : " . $userMsg]]
    ]]
];

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); 

$result = curl_exec($ch);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$resData = json_decode($result, true);

if ($status === 200 && isset($resData['candidates'][0]['content']['parts'][0]['text'])) {
    echo json_encode(['reply' => $resData['candidates'][0]['content']['parts'][0]['text']]);
} else {
    $errorMsg = $resData['error']['message'] ?? 'Erreur inconnue';
    
    // Si la 404 persiste, c'est un problème de compte/clé
    if ($status === 404) {
        echo json_encode(['reply' => "Le modèle est introuvable. Google a peut-être restreint ta clé. Essaie d'en créer une nouvelle sur un NOUVEAU projet dans Google AI Studio."]);
    } else {
        echo json_encode(['reply' => "Erreur $status : $errorMsg"]);
    }
}