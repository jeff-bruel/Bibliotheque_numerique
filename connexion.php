<?php
$serveur = "localhost";
$utilisateur = "root";
$motDePasse = "";
$baseDeDonnees = "bibliotheque_numerique";

try {
    // Connexion MySQLi
    $connexion = new mysqli($serveur, $utilisateur, $motDePasse, $baseDeDonnees);
    
    // Vérifier la connexion
    if ($connexion->connect_error) {
        die("Échec de la connexion: " . $connexion->connect_error);
    }
    
    // Définir le charset
    $connexion->set_charset("utf8mb4");
    
    // Connexion PDO pour les requêtes préparées
    $dsn = "mysql:host=$serveur;dbname=$baseDeDonnees;charset=utf8mb4";
    $pdo = new PDO($dsn, $utilisateur, $motDePasse, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
    
} catch(Exception $e) {
    die("Échec de la connexion: " . $e->getMessage());
}
?>
