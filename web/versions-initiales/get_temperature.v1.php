<?php
// VERSION INITIALE — NE PAS DÉPLOYER, conservée pour l'analyse de sécurité.
// Faille : n est concaténé dans la requête SQL : injection SQL (voir README, « Sécurité »).
$host = "localhost";
$dbname = "rt3";
$user = "rt3";
$password = "rt3";

$conn = pg_connect("host=$host dbname=$dbname user=$user password=$password");

if (!$conn) {
    http_response_code(500);
    die("Erreur connexion BDD");
}

$n = $_GET['n'] ?? 20;

$query = "SELECT temperature, rssi, created_at FROM measures ORDER BY created_at DESC LIMIT " . $n;
$result = pg_query($conn, $query);

$rows = array();
while ($row = pg_fetch_assoc($result)) {
    $rows[] = $row;
}

header('Content-Type: application/json');
echo json_encode($rows);

pg_close($conn);
?>
