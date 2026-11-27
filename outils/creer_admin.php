<?php
// Crée le premier compte du panneau d'administration (le panneau ne permet
// d'ajouter des comptes qu'une fois connecté).
// Usage, sur le Raspberry Pi :  php outils/creer_admin.php <identifiant>
require __DIR__ . '/../web/db.php';

if ($argc < 2) exit("usage : php creer_admin.php <identifiant>\n");
$utilisateur = $argv[1];

echo "Mot de passe : ";
system('stty -echo');            // ne pas afficher le mot de passe tapé
$mdp = trim(fgets(STDIN));
system('stty echo');
echo "\n";
if (strlen($mdp) < 12) exit("Mot de passe trop court (12 caractères minimum).\n");

$conn = db() or exit("Connexion à la base impossible.\n");
$ok = pg_query_params($conn,
    "INSERT INTO users (username, password_hash, role) VALUES ($1, $2, 'admin')",
    [$utilisateur, password_hash($mdp, PASSWORD_BCRYPT)]);
echo $ok ? "Compte '$utilisateur' créé.\n" : "Erreur : " . pg_last_error($conn) . "\n";
