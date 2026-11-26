<?php
// Paramètres de connexion à la base de données
$host = 'localhost';
$dbname = 'campusevents';
$username = 'root';
$password = ''; // Modifiez selon la configuration de votre serveur local

try {
    // Création de la connexion PDO
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    
    // Activation du mode d'affichage des erreurs pour le débogage
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Définition du mode de récupération par défaut en tableau associatif
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // Message de test de connexion (vous pouvez le supprimer plus tard)
    // echo "Connexion à la base de données réussie !";

} catch (PDOException $e) {
    // Gestion des erreurs de connexion
    die("Erreur de connexion à la base de données : " . $e->getMessage());
}
?>