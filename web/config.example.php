<?php
// Copier ce fichier en config.php (ignoré par git) et l'adapter.
// Chaque valeur peut aussi venir d'une variable d'environnement du même nom.
return [
    // Base PostgreSQL
    'DB_HOST' => 'localhost',
    'DB_NAME' => 'rt3',
    'DB_USER' => 'rt3',
    'DB_PASS' => 'changer-moi',

    // measures.php : qui a le droit d'écrire une mesure
    'ALLOWED_IPS' => '192.168.1.203',          // IP fixe de l'ESP32 (plusieurs : séparées par des virgules)
    'EXPECTED_UA' => 'ESP32HTTPClient',        // User-Agent envoyé par la bibliothèque HTTPClient de l'ESP32

    // measures.php : valeurs plausibles (le reste est refusé)
    'TEMP_MIN' => 15,   'TEMP_MAX' => 30,      // °C — plage de la démonstration en salle
    'RSSI_MIN' => -120, 'RSSI_MAX' => -50,     // dBm

    // get_temperature.php : nombre de mesures renvoyées
    'N_DEFAULT' => 20,  'N_MAX' => 500,

    // dashboard.php : adresse de l'API lue par le tableau de bord
    'API_BASE' => 'http://192.168.1.103',
];
