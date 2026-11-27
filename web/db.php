<?php
// Fonctions communes : lecture de la configuration et connexion à PostgreSQL.
// Les identifiants ne sont plus écrits en dur dans chaque page.

$CONFIG = file_exists(__DIR__ . '/config.php') ? require __DIR__ . '/config.php' : [];

function conf(string $cle, $defaut = null) {
    global $CONFIG;
    $env = getenv($cle);
    if ($env !== false) return $env;
    return $CONFIG[$cle] ?? $defaut;
}

function db() {
    $chaine = sprintf("host=%s dbname=%s user=%s password=%s",
        conf('DB_HOST', 'localhost'), conf('DB_NAME', 'rt3'),
        conf('DB_USER', 'rt3'), conf('DB_PASS', ''));
    return @pg_connect($chaine);
}
