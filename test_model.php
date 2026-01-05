<?php
$apiKey = "AIzaSyA7ijvVptueY55RLIiLiETosGP-HkZ2cX8";
$url = "https://generativelanguage.googleapis.com/v1beta/models?key=" . $apiKey;
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$result = curl_exec($ch);
echo $result; // Affiche la liste des modèles disponibles en JSON
curl_close($ch);