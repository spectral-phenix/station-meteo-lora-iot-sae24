<?php
require __DIR__ . '/db.php';
header('Content-Type: application/json; charset=utf-8');

// Configuration : voir config.example.php
$ALLOWED_IPS = array_map('trim', explode(',', conf('ALLOWED_IPS', '192.168.1.203')));
$EXPECTED_UA = conf('EXPECTED_UA', 'ESP32HTTPClient');
$TEMP_MIN    = floatval(conf('TEMP_MIN', 15));
$TEMP_MAX    = floatval(conf('TEMP_MAX', 30));
$RSSI_MIN    = intval(conf('RSSI_MIN', -120));
$RSSI_MAX    = intval(conf('RSSI_MAX', -50));

// --- Vérification IP ---
$client_ip = $_SERVER['REMOTE_ADDR'];
if (!in_array($client_ip, $ALLOWED_IPS)) {
    http_response_code(403);
    die(json_encode([
        'error' => 'IP non autorisée',
        'ip'    => $client_ip
    ]));
}

// --- Vérification User-Agent ---
$ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
if ($ua !== $EXPECTED_UA) {
    http_response_code(403);
    die(json_encode([
        'error'    => 'Client non autorisé',
        'ua_reçu'  => $ua
    ]));
}


// --- Validation des paramètres ---
$temperature = $_GET['temperature'] ?? null;
$rssi        = $_GET['rssi']        ?? null;

if ($temperature === null || $rssi === null
    || !is_numeric($temperature) || !is_numeric($rssi)) {
    http_response_code(400);
    die(json_encode(['error' => 'Paramètres manquants ou non numériques']));
}

$temperature = floatval($temperature);
$rssi        = intval($rssi);


// Filtrage du la temperatures
if ($temperature < $TEMP_MIN || $temperature > $TEMP_MAX) {
    http_response_code(400);
    die(json_encode([
        'error'        => "Température hors plage ($TEMP_MIN-$TEMP_MAX°C)",
        'valeur_recue' => $temperature
    ]));
}

// Filtrage du rssi
if ($rssi < $RSSI_MIN || $rssi > $RSSI_MAX) {
    http_response_code(400);
    die(json_encode([
        'error'        => "RSSI hors plage ($RSSI_MIN à $RSSI_MAX dBm)",
        'valeur_recue' => $rssi
    ]));
}

// --- Connexion BDD ---
$conn = db();
if (!$conn) {
    http_response_code(500);
    die(json_encode(['error' => 'Connexion BDD impossible']));
}


// --- Insertion ---
$result = pg_query_params($conn,
    "INSERT INTO measures (temperature, rssi) VALUES ($1, $2)",
    [$temperature, $rssi]
);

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
