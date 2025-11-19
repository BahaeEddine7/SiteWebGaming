<?php
$host = "localhost";  // Ou l'IP de ton serveur MySQL
$dbname = "gaming_universe_db"; // Nom de la base de données
$username = "root";  // Utilisateur MySQL
$password = "";  // Mot de passe MySQL (vide par défaut)

// Connexion à la base de données
$conn = new mysqli($host, $username, $password);

// Vérifier la connexion
if ($conn->connect_error) {
    die("Échec de la connexion : " . $conn->connect_error);
}

// Créer la base de données si elle n'existe pas
$sql = "CREATE DATABASE IF NOT EXISTS $dbname";
if ($conn->query($sql) === TRUE) {
    // Base de données créée ou déjà existante
} else {
    die("Erreur lors de la création de la base de données : " . $conn->error);
}

// Sélectionner la base de données
$conn->select_db($dbname);

// Créer la table users si elle n'existe pas
$sql = "CREATE TABLE IF NOT EXISTS users (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    is_admin TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql) === TRUE) {
    // Table users créée ou déjà existante
} else {
    die("Erreur lors de la création de la table users : " . $conn->error);
}

// Créer la table products si elle n'existe pas
$sql = "CREATE TABLE IF NOT EXISTS products (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    image_url VARCHAR(255),
    category VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql) === TRUE) {
    // Table products créée ou déjà existante
} else {
    die("Erreur lors de la création de la table products : " . $conn->error);
}
?>