<?php
// VERSION INITIALE — NE PAS DÉPLOYER, conservée pour l'analyse de sécurité.
// Faille : aucun contrôle : n'importe quel client peut écrire n'importe quelle valeur.
$host     = "localhost";
$dbname   = "rt3";
$user     = "rt3";
$password = "rt3";

$temperature = $_GET['temperature'] ?? null;
$rssi        = $_GET['rssi']        ?? null;

if ($temperature === null || $rssi === null) {
    http_response_code(400);
    die(json_encode(['error' => 'Paramètres manquants']));
}

// --- Insertion ---
$conn = pg_connect("host=$host dbname=$dbname user=$user password=$password");

if (!$conn) {
    http_response_code(500);
    die(json_encode(['error' => 'Connexion BDD impossible']));
}

$query  = "INSERT INTO measures (temperature, rssi) VALUES ($1, $2)";
$result = pg_query_params($conn, $query, [$temperature, $rssi]);

if (!$result) {
    http_response_code(500);
    die(json_encode(['error' => 'Erreur insertion BDD']));
}

http_response_code(200);
echo json_encode([
    'ok'          => true,
    'temperature' => $temperature,
    'rssi'        => $rssi,
    'ip'          => $client_ip
]);

pg_close($conn);
?>
