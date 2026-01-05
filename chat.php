<?php

// 1. Chargement des variables d'environnement depuis le fichier .env
if (file_exists(__DIR__ . '/.env')) {
    $lines = file(__DIR__ . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        // On ignore les commentaires
        if (strpos(trim($line), '#') === 0) continue;
        
        // On sépare le nom et la valeur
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


if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

// 3. Récupération et décodage du message envoyé par le JavaScript
$json = file_get_contents('php://input');
$data = json_decode($json, true);
$userMsg = $data['message'] ?? '';

if (empty($userMsg)) {
    echo json_encode(['reply' => 'Erreur : Le message est vide.']);
    exit;
}


$apiKey = getenv('GEMINI_API_KEY'); 


$url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash/streamGenerateContent?key=" . $apiKey;

$payload = [
    "contents" => [
        [
            "parts" => [
                ["text" => "Tu es Guillaume, un mec relax sur Discord. Réponds brièvement à : " . $userMsg]
            ]
        ]
    ]
];

$options = [
    'http' => [
        'method'  => 'POST',
        'header'  => "Content-Type: application/json\r\n",
        'content' => json_encode($payload),
        'ignore_errors' => true // Très important pour capturer l'erreur 429 au lieu de planter
    ]
];

// 5. Exécution de la requête
$context = stream_context_create($options);
$result = @file_get_contents($url, false, $context);

// On récupère le code de statut HTTP pour détecter le quota
$status_code = 500;
if (isset($http_response_header)) {
    preg_match('{HTTP\/\S*\s(\d{3})}', $http_response_header[0], $match);
    $status_code = (int)$match[1];
}

$response = json_decode($result, true);

// 6. Gestion des réponses et des erreurs de quota
if ($status_code === 200 && isset($response['candidates'][0]['content']['parts'][0]['text'])) {
    // Cas où tout fonctionne
    $aiReply = $response['candidates'][0]['content']['parts'][0]['text'];
    echo json_encode(['reply' => $aiReply]);
} 
elseif ($status_code === 429) {
    // Cas du quota dépassé (Rate Limit)
    echo json_encode([
        'reply' => "Désolé mec, je reçois trop de messages là... Attend une minute que je reprenne mon souffle ! 😮‍💨"
    ]);
} 
else {
    // Autres erreurs (clé API invalide, erreur serveur Google, etc.)
    $errorMsg = $response['error']['message'] ?? 'Erreur inconnue';
    echo json_encode([
        'reply' => "Ah, j'ai un petit souci technique... (Détail : " . $errorMsg . ")"
    ]);
}