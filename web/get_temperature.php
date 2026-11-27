<?php
// Lecture des n dernières mesures : GET /get_temperature.php?n=24 (20 par défaut)
require __DIR__ . '/db.php';
header('Content-Type: application/json; charset=utf-8');

$conn = db();
if (!$conn) {
    http_response_code(500);
    die(json_encode(['error' => 'Erreur connexion BDD']));
}

// n est converti en entier puis borné : ni texte (injection SQL), ni valeur
// négative (erreur PostgreSQL), ni demande démesurée (charge inutile).
$n = intval($_GET['n'] ?? conf('N_DEFAULT', 20));
$n = max(1, min(intval(conf('N_MAX', 500)), $n));

// Requête préparée : la valeur de n est envoyée séparément du texte SQL
$result = pg_query_params($conn,
    "SELECT temperature, rssi, created_at FROM measures ORDER BY created_at DESC LIMIT $1",
    [$n]
);
if (!$result) {
    http_response_code(500);
    die(json_encode(['error' => 'Erreur lecture BDD']));
}

$rows = [];
while ($row = pg_fetch_assoc($result)) {
    $rows[] = $row;
}
echo json_encode($rows);

pg_close($conn);
