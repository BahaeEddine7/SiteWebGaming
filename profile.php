<?php
session_start();
require_once "config.php";

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION["user_id"])) {
    header("Location: Connexion.php");
    exit();
}

$user_id = $_SESSION["user_id"];
$username = $_SESSION["username"] ?? "";
$email = "";
$message = "";
$messageType = "";

// Récupérer les informations de l'utilisateur
$stmt = $conn->prepare("SELECT email FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($email);
$stmt->fetch();
$stmt->close();

// Traitement de la mise à jour du profil
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Mise à jour de l'email
    if (isset($_POST["update_email"])) {
        $new_email = trim($_POST["email"]);
        
        // Vérifier si l'email est valide
        if (!filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
            $message = "Format d'email invalide.";
            $messageType = "error";
        } else {
            // Vérifier si l'email existe déjà pour un autre utilisateur
            $check_email = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $check_email->bind_param("si", $new_email, $user_id);
            $check_email->execute();
            $check_email->store_result();
            
            if ($check_email->num_rows > 0) {
                $message = "Cet email est déjà utilisé par un autre compte.";
                $messageType = "error";
            } else {
                // Mettre à jour l'email
                $update_email = $conn->prepare("UPDATE users SET email = ? WHERE id = ?");
                $update_email->bind_param("si", $new_email, $user_id);
                
                if ($update_email->execute()) {
                    $email = $new_email;
                    $message = "Email mis à jour avec succès !";
                    $messageType = "success";
                } else {
                    $message = "Erreur lors de la mise à jour de l'email.";
                    $messageType = "error";
                }
                $update_email->close();
            }
            $check_email->close();
        }
    }
    
    // Mise à jour du mot de passe
    if (isset($_POST["update_password"])) {
        $current_password = $_POST["current_password"];
        $new_password = $_POST["new_password"];
        $confirm_password = $_POST["confirm_password"];
        
        // Vérifier que le nouveau mot de passe correspond à la confirmation
        if ($new_password !== $confirm_password) {
            $message = "Le nouveau mot de passe et sa confirmation ne correspondent pas.";
            $messageType = "error";
        } else if (strlen($new_password) < 8) {
            $message = "Le mot de passe doit contenir au moins 8 caractères.";
            $messageType = "error";
        } else {
            // Vérifier le mot de passe actuel
            $check_password = $conn->prepare("SELECT password_hash FROM users WHERE id = ?");
            $check_password->bind_param("i", $user_id);
            $check_password->execute();
            $check_password->bind_result($hashed_password);
            $check_password->fetch();
            $check_password->close();
            
            if (password_verify($current_password, $hashed_password)) {
                // Mettre à jour le mot de passe
                $new_hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $update_password = $conn->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                $update_password->bind_param("si", $new_hashed_password, $user_id);
                
                if ($update_password->execute()) {
                    $message = "Mot de passe mis à jour avec succès !";
                    $messageType = "success";
                } else {
                    $message = "Erreur lors de la mise à jour du mot de passe.";
                    $messageType = "error";
                }
                $update_password->close();
            } else {
                $message = "Le mot de passe actuel est incorrect.";
                $messageType = "error";
            }
        }
    }
    
    // Mise à jour du nom d'utilisateur
    if (isset($_POST["update_username"])) {
        $new_username = trim($_POST["username"]);
        
        if (empty($new_username)) {
            $message = "Le nom d'utilisateur ne peut pas être vide.";
            $messageType = "error";
        } else {
            // Vérifier si le nom d'utilisateur existe déjà
            $check_username = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
            $check_username->bind_param("si", $new_username, $user_id);
            $check_username->execute();
            $check_username->store_result();
            
            if ($check_username->num_rows > 0) {
                $message = "Ce nom d'utilisateur est déjà utilisé.";
                $messageType = "error";
            } else {
                // Mettre à jour le nom d'utilisateur
                $update_username = $conn->prepare("UPDATE users SET username = ? WHERE id = ?");
                $update_username->bind_param("si", $new_username, $user_id);
                
                if ($update_username->execute()) {
                    $_SESSION["username"] = $new_username;
                    $username = $new_username;
                    $message = "Nom d'utilisateur mis à jour avec succès !";
                    $messageType = "success";
                } else {
                    $message = "Erreur lors de la mise à jour du nom d'utilisateur.";
                    $messageType = "error";
                }
                $update_username->close();
            }
            $check_username->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Profil - GamingUniverse</title>
    <link rel="stylesheet" href="Acceuil.css">
    <link rel="stylesheet" href="search.css">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* Styles améliorés pour la page profil */
/* Thème Rouge et Noir Dynamique pour la Page Profil */
:root {
    --primary-red: #ff0000;
    --dark-red: #c70000;
    --light-red: #ff3333;
    --primary-black: #121212;
    --secondary-black: #1e1e1e;
    --dark-gray: #333333;
    --medium-gray: #555555;
    --light-gray: #888888;
    --lightest-gray: #f0f0f0;
    --white: #ffffff;
    --red-glow: 0 0 10px rgba(255, 0, 0, 0.5);
    --red-glow-strong: 0 0 20px rgba(255, 0, 0, 0.7);
}

body {
    background-color: var(--secondary-black);
    color: var(--white);
}

.profile-container {
    max-width: 900px;
    margin: 40px auto;
    padding: 30px;
    background-color: var(--primary-black);
    border-radius: 12px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
    transition: transform 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275), box-shadow 0.4s ease;
    position: relative;
    overflow: hidden;
    border: 1px solid var(--dark-gray);
}

.profile-container::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 5px;
    background: linear-gradient(90deg, var(--dark-red), var(--primary-red), var(--light-red));
    z-index: 1;
}

.profile-container:hover {
    transform: translateY(-5px) scale(1.01);
    box-shadow: 0 15px 40px rgba(0, 0, 0, 0.7), var(--red-glow);
}

.profile-header {
    text-align: center;
    margin-bottom: 40px;
    padding-bottom: 30px;
    border-bottom: 2px solid var(--dark-gray);
    position: relative;
    animation: fadeInDown 0.8s ease-out;
}

@keyframes fadeInDown {
    from {
        opacity: 0;
        transform: translateY(-30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.profile-header h1 {
    color: var(--white);
    margin-bottom: 15px;
    font-size: 2.4em;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 2px;
    position: relative;
    display: inline-block;
}

.profile-header h1::after {
    content: '';
    position: absolute;
    width: 60%;
    height: 3px;
    background: linear-gradient(90deg, transparent, var(--primary-red), transparent);
    bottom: -10px;
    left: 20%;
    border-radius: 3px;
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0% {
        opacity: 0.6;
        transform: scaleX(0.9);
    }
    50% {
        opacity: 1;
        transform: scaleX(1.1);
    }
    100% {
        opacity: 0.6;
        transform: scaleX(0.9);
    }
}

.profile-header p {
    color: var(--light-gray);
    font-size: 1.2em;
    max-width: 80%;
    margin: 15px auto 0;
}

.profile-avatar {
    width: 130px;
    height: 130px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--dark-red), var(--primary-red));
    margin: 0 auto 25px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 50px;
    color: var(--white);
    font-weight: bold;
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3), var(--red-glow);
    border: 4px solid var(--dark-gray);
    transition: all 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    position: relative;
    overflow: hidden;
    animation: avatarAppear 1s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}

@keyframes avatarAppear {
    0% {
        transform: scale(0);
        opacity: 0;
    }
    60% {
        transform: scale(1.2);
    }
    100% {
        transform: scale(1);
        opacity: 1;
    }
}

.profile-avatar:hover {
    transform: scale(1.1) rotate(5deg);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.4), var(--red-glow-strong);
    border-color: var(--primary-red);
}

.profile-avatar::before {
    content: '';
    position: absolute;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background: rgba(255, 255, 255, 0.1);
    transform: rotate(45deg);
    z-index: 0;
    transition: transform 0.6s ease;
}

.profile-avatar:hover::before {
    transform: rotate(45deg) translate(80%, 80%);
}

.user-stats {
    display: flex;
    justify-content: space-around;
    margin: 30px 0;
    text-align: center;
    flex-wrap: wrap;
    gap: 20px;
}

.stat-item {
    flex: 1;
    min-width: 140px;
    padding: 25px 15px;
    background-color: var(--secondary-black);
    border-radius: 12px;
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    border: 1px solid var(--dark-gray);
    position: relative;
    overflow: hidden;
    animation: fadeIn 0.8s ease-out backwards;
}

.stat-item:nth-child(1) { animation-delay: 0.2s; }
.stat-item:nth-child(2) { animation-delay: 0.3s; }
.stat-item:nth-child(3) { animation-delay: 0.4s; }

@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.stat-item:hover {
    transform: translateY(-8px);
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3), var(--red-glow);
    border-color: var(--primary-red);
}

.stat-item::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: linear-gradient(135deg, transparent 30%, rgba(255, 0, 0, 0.1));
    z-index: 0;
}

.stat-value {
    font-size: 2.2em;
    font-weight: bold;
    color: var(--primary-red);
    margin-bottom: 10px;
    position: relative;
    z-index: 1;
    text-shadow: 0 2px 5px rgba(0, 0, 0, 0.5);
    transition: all 0.3s ease;
}

.stat-item:hover .stat-value {
    transform: scale(1.15);
    color: var(--light-red);
    text-shadow: var(--red-glow);
}

.stat-label {
    color: var(--light-gray);
    font-weight: 600;
    text-transform: uppercase;
    font-size: 0.9em;
    letter-spacing: 1px;
    position: relative;
    z-index: 1;
    transition: all 0.3s ease;
}

.stat-item:hover .stat-label {
    color: var(--white);
}

.profile-content {
    display: flex;
    flex-wrap: wrap;
    gap: 30px;
    animation: contentFadeIn 0.8s ease-out backwards;
    animation-delay: 0.5s;
}

@keyframes contentFadeIn {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.profile-section {
    flex: 1 1 45%;
    min-width: 300px;
    background-color: var(--secondary-black);
    border-radius: 15px;
    padding: 30px;
    margin-bottom: 25px;
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
    transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
    border: 1px solid var(--dark-gray);
    position: relative;
    overflow: hidden;
}

.profile-section:hover {
    transform: translateY(-10px);
    box-shadow: 0 15px 30px rgba(0, 0, 0, 0.3), var(--red-glow);
    border-color: var(--primary-red);
}

.profile-section::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 5px;
    height: 100%;
    background: var(--primary-red);
    z-index: 1;
    transition: all 0.3s ease;
}

.profile-section:hover::before {
    width: 7px;
    background: linear-gradient(to bottom, var(--dark-red), var(--primary-red), var(--light-red));
    box-shadow: var(--red-glow);
}

.profile-section h2 {
    color: var(--primary-red);
    margin-bottom: 25px;
    padding-bottom: 15px;
    border-bottom: 2px solid var(--dark-gray);
    font-size: 1.6em;
    position: relative;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.profile-section h2::after {
    content: '';
    position: absolute;
    bottom: -2px;
    left: 0;
    width: 80px;
    height: 2px;
    background: linear-gradient(to right, var(--primary-red), transparent);
    transition: width 0.3s ease;
}

.profile-section:hover h2::after {
    width: 120px;
}

.form-group {
    margin-bottom: 25px;
    position: relative;
}

.form-group label {
    display: block;
    margin-bottom: 12px;
    font-weight: 600;
    color: var(--light-gray);
    transition: color 0.3s;
    letter-spacing: 0.5px;
}

.form-group:focus-within label {
    color: var(--primary-red);
    transform: translateX(5px);
}

.form-group input {
    width: 100%;
    padding: 15px 16px;
    border: 2px solid var(--dark-gray);
    border-radius: 8px;
    font-size: 1em;
    background-color: var(--primary-black);
    color: var(--white);
    transition: all 0.3s ease;
    box-shadow: inset 0 2px 5px rgba(0, 0, 0, 0.2);
}

.form-group input:focus {
    border-color: var(--primary-red);
    box-shadow: 0 0 0 3px rgba(255, 0, 0, 0.2), inset 0 2px 5px rgba(0, 0, 0, 0.2);
    outline: none;
    background-color: rgba(255, 0, 0, 0.05);
}

.btn-submit {
    background: linear-gradient(135deg, var(--dark-red), var(--primary-red));
    color: var(--white);
    border: none;
    padding: 16px 32px;
    border-radius: 8px;
    cursor: pointer;
    font-size: 1.1em;
    font-weight: bold;
    display: inline-block;
    text-align: center;
    text-decoration: none;
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2), 0 0 0 0 var(--primary-red);
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    position: relative;
    overflow: hidden;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.btn-submit:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3), 0 0 20px rgba(255, 0, 0, 0.4);
    background: linear-gradient(135deg, var(--primary-red), var(--light-red));
}

.btn-submit:active {
    transform: translateY(0);
    box-shadow: 0 5px 10px rgba(0, 0, 0, 0.2);
}

.btn-submit::after {
    content: '';
    position: absolute;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background-color: rgba(255, 255, 255, 0.1);
    transform: rotate(45deg) translateX(-100%);
    z-index: 1;
    transition: transform 0.6s ease;
}

.btn-submit:hover::after {
    transform: rotate(45deg) translateX(100%);
}

.notification {
    margin: 20px 0;
    padding: 20px;
    border-radius: 8px;
    font-weight: bold;
    text-align: center;
    position: relative;
    overflow: hidden;
    animation: notificationSlide 0.5s cubic-bezier(0.68, -0.55, 0.27, 1.55) forwards, 
               notificationFade 0.5s 3s forwards; /* Apparaît, puis disparaît après 3s */
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
}

@keyframes notificationSlide {
    from {
        opacity: 0;
        transform: translateY(-30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes notificationFade {
    from {
        opacity: 1;
    }
    to {
        opacity: 0;
        visibility: hidden;
    }
}

.success {
    background-color: rgba(40, 167, 69, 0.15);
    color: #2ecc71;
    border-left: 4px solid #2ecc71;
}

.error {
    background-color: rgba(220, 53, 69, 0.15);
    color: var(--primary-red);
    border-left: 4px solid var(--primary-red);
}

/* Styles pour le tableau des commandes */
table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    margin-top: 20px;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
    border: 1px solid var(--dark-gray);
}

table thead tr {
    background-color: var(--primary-black);
    border-bottom: 2px solid var(--dark-gray);
}

table th {
    padding: 15px;
    text-align: left;
    font-weight: 600;
    color: var(--primary-red);
    text-transform: uppercase;
    letter-spacing: 1px;
    font-size: 0.9em;
}

table td {
    padding: 15px;
    border-bottom: 1px solid var(--dark-gray);
    color: var(--white);
    transition: all 0.3s ease;
}

table tbody tr {
    background-color: var(--secondary-black);
    transition: all 0.3s ease;
}

table tbody tr:hover {
    background-color: rgba(255, 0, 0, 0.05);
    transform: translateX(5px);
}

table tbody tr:hover td {
    color: var(--white);
}

table tbody tr:last-child td {
    border-bottom: none;
}

/* Statut des commandes */
.status-badge {
    display: inline-block;
    padding: 8px 15px;
    border-radius: 50px;
    font-size: 0.8em;
    font-weight: bold;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    transition: all 0.3s ease;
}

.status-pending {
    background-color: rgba(255, 193, 7, 0.2);
    color: #ffc107;
    border: 1px solid #ffc107;
}

.status-shipped {
    background-color: rgba(0, 123, 255, 0.2);
    color: #0d6efd;
    border: 1px solid #0d6efd;
}

.status-delivered {
    background-color: rgba(40, 167, 69, 0.2);
    color: #2ecc71;
    border: 1px solid #2ecc71;
}

.status-cancelled {
    background-color: rgba(220, 53, 69, 0.2);
    color: var(--primary-red);
    border: 1px solid var(--primary-red);
}

/* Effet de hover sur chaque ligne du tableau */
table tbody tr td:first-child {
    position: relative;
}

table tbody tr td:first-child::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    height: 100%;
    width: 0;
    background-color: var(--primary-red);
    transition: width 0.3s ease;
    opacity: 0.3;
}

table tbody tr:hover td:first-child::before {
    width: 4px;
}

/* Animation de chargement pour les formulaires */
@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.form-loading {
    position: relative;
}

.form-loading::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(18, 18, 18, 0.7);
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 10;
    backdrop-filter: blur(2px);
}

.form-loading::before {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 40px;
    height: 40px;
    margin-top: -20px;
    margin-left: -20px;
    border: 3px solid var(--dark-gray);
    border-top: 3px solid var(--primary-red);
    border-radius: 50%;
    animation: spin 1s linear infinite;
    z-index: 11;
    box-shadow: var(--red-glow);
}

/* Responsive design */
@media (max-width: 768px) {
    .profile-container {
        padding: 20px;
        margin: 20px;
    }
    
    .user-stats {
        flex-direction: column;
    }
    
    .stat-item {
        width: 100%;
    }
    
    .profile-content {
        flex-direction: column;
    }
    
    .profile-section {
        width: 100%;
        min-width: auto;
    }
    
    .profile-header h1 {
        font-size: 1.8em;
    }
    
    .profile-avatar {
        width: 100px;
        height: 100px;
        font-size: 40px;
    }
}

/* Effet de focus amélioré */
input:focus-visible {
    outline: 2px solid var(--primary-red);
    outline-offset: 3px;
}

/* Animation de pulsation sur les boutons */
@keyframes buttonPulse {
    0% {
        box-shadow: 0 0 0 0 rgba(255, 0, 0, 0.7);
    }
    70% {
        box-shadow: 0 0 0 10px rgba(255, 0, 0, 0);
    }
    100% {
        box-shadow: 0 0 0 0 rgba(255, 0, 0, 0);
    }
}

.btn-submit {
    animation: buttonPulse 2s infinite;
}

/* Animation de la section d'historique des commandes */
.section-description {
    color: var(--light-gray);
    font-size: 1.1em;
    line-height: 1.6;
    margin-bottom: 25px;
    position: relative;
    padding-left: 20px;
}

.section-description::before {
    content: '';
    position: absolute;
    left: 0;
    top: 7px;
    width: 8px;
    height: 8px;
    background-color: var(--primary-red);
    border-radius: 50%;
    box-shadow: var(--red-glow);
}

/* Animation du header quand on scrolle */
@keyframes stickyHeader {
    from {
        transform: translateY(-100%);
    }
    to {
        transform: translateY(0);
    }
}

.sticky-header {
    position: fixed;
    top: 0;
    width: 100%;
    z-index: 1000;
    animation: stickyHeader 0.5s forwards;
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.5);
}

/* Animation de défilement doux */
html {
    scroll-behavior: smooth;
}
    </style>
</head>
<body>
    <!-- En-tête du site (comme dans Acceuil.php) -->
    <header>    
        <div class="container header-container">
            <div class="logo">
                <h1>GamingUniverse</h1>
            </div>
            <div class="search-bar">
                <input type="text" id="search-input" placeholder="Rechercher un produit...">
                <button id="search-button"><i class="fas fa-search"></i></button>
            </div>
            <div class="nav-actions">
                <div class="cart-icon">
                    <a href="panier.php">
                        <i>🛒</i>
                        <span class="cart-count">0</span>
                    </a>
                </div>
                <!-- Bouton Déconnexion -->
                <div class="login-button">
                    <a href="logout.php">Déconnexion</a>
                </div>
                <!-- Bouton Profil actif -->
                <div class="login-button">
                    <a href="profile.php" class="active">Profil</a>
                </div>
            </div>
        </div>
        <div class="container">
            <nav>
                <ul>
                    <li><a href="Acceuil.php">Accueil</a></li>
                    <li><a href="categories.php">Catégories</a></li>
                    <li><a href="nouveautes.php">Nouveautés</a></li>
                    <li><a href="promotions.php">Promotions</a></li>
                    <li><a href="Contact.php">Contact</a></li>
                </ul>
            </nav>
        </div>
    </header>
<!-- Section pour les résultats de recherche (à ajouter après la section héro) -->
<section class="search-results container" id="search-results" style="display: none;">
        <h2 class="section-title">Résultats de recherche</h2>
        <div class="product-grid" id="results-grid">
            <!-- Les résultats de recherche seront injectés ici -->
        </div>
    </section>
    <!-- Contenu principal du profil -->
    <main class="profile-container">
        <div class="profile-header">
            <div class="profile-avatar">
                <?php echo strtoupper(substr($username, 0, 1)); ?>
            </div>
            <h1>Bonjour, <?php echo htmlspecialchars($username); ?></h1>
            <p>Gérez vos informations personnelles et vos préférences</p>
        </div>
        
        <?php if (!empty($message)): ?>
            <div class="notification <?php echo $messageType; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <div class="user-stats">
            <div class="stat-item">
                <div class="stat-value">
                    <?php 
                        // Récupérer le nombre de commandes
                        $stmt = $conn->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ?");
                        $stmt->bind_param("i", $user_id);
                        $stmt->execute();
                        $stmt->bind_result($order_count);
                        $stmt->fetch();
                        $stmt->close();
                        echo $order_count ?? 0;
                    ?>
                </div>
                <div class="stat-label">Commandes</div>
            </div>
            <div class="stat-item">
                <div class="stat-value">
                    <?php 
                        // Simuler des points de fidélité (à adapter selon votre logique)
                        echo ($order_count ?? 0) * 50;
                    ?>
                </div>
                <div class="stat-label">Points Fidélité</div>
            </div>
            <div class="stat-item">
                <div class="stat-value">
                    <?php
                        // Date d'inscription formatée
                        $stmt = $conn->prepare("SELECT DATE_FORMAT(created_at, '%d/%m/%Y') FROM users WHERE id = ?");
                        $stmt->bind_param("i", $user_id);
                        $stmt->execute();
                        $stmt->bind_result($signup_date);
                        $stmt->fetch();
                        $stmt->close();
                        echo $signup_date ?? date('d/m/Y');
                    ?>
                </div>
                <div class="stat-label">Inscrit le</div>
            </div>
        </div>
        
        <div class="profile-content">
            <div class="profile-section">
                <h2>Informations personnelles</h2>
                <form action="profile.php" method="POST">
                    <div class="form-group">
                        <label for="username">Nom d'utilisateur</label>
                        <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($username); ?>" required>
                    </div>
                    <button type="submit" name="update_username" class="btn-submit">Mettre à jour le nom d'utilisateur</button>
                </form>
                
                <form action="profile.php" method="POST" style="margin-top: 30px;">
                    <div class="form-group">
                        <label for="email">Adresse email</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required>
                    </div>
                    <button type="submit" name="update_email" class="btn-submit">Mettre à jour l'email</button>
                </form>
            </div>
            
            <div class="profile-section">
                <h2>Sécurité</h2>
                <form action="profile.php" method="POST">
                    <div class="form-group">
                        <label for="current_password">Mot de passe actuel</label>
                        <input type="password" id="current_password" name="current_password" required>
                    </div>
                    <div class="form-group">
                        <label for="new_password">Nouveau mot de passe</label>
                        <input type="password" id="new_password" name="new_password" required>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirmer le mot de passe</label>
                        <input type="password" id="confirm_password" name="confirm_password" required>
                    </div>
                    <button type="submit" name="update_password" class="btn-submit">Changer le mot de passe</button>
                </form>
            </div>
            
            <div class="profile-section">
                <h2>Historique des commandes</h2>
                <p class="section-description">Consultez vos commandes précédentes et leur statut.</p>
                
                <?php
                // Vérifier s'il y a des commandes à afficher
                $has_orders = false;
                $stmt = $conn->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ?");
                if ($stmt) {
                    $stmt->bind_param("i", $user_id);
                    $stmt->execute();
                    $stmt->bind_result($order_count);
                    $stmt->fetch();
                    $stmt->close();
                    $has_orders = ($order_count > 0);
                }
                
                if ($has_orders): 
                ?>
                    <table style="width: 100%; border-collapse: collapse; margin-top: 15px;">
                        <thead>
                            <tr style="background-color: #f0f0f0;">
                                <th style="padding: 10px; text-align: left; border-bottom: 1px solid #ddd;">N° Commande</th>
                                <th style="padding: 10px; text-align: left; border-bottom: 1px solid #ddd;">Date</th>
                                <th style="padding: 10px; text-align: right; border-bottom: 1px solid #ddd;">Montant</th>
                                <th style="padding: 10px; text-align: center; border-bottom: 1px solid #ddd;">Statut</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $get_orders = $conn->prepare("SELECT id, order_date, total_amount, status FROM orders WHERE user_id = ? ORDER BY order_date DESC LIMIT 5");
                            $get_orders->bind_param("i", $user_id);
                            $get_orders->execute();
                            $result = $get_orders->get_result();
                            
                            while ($order = $result->fetch_assoc()):
                            ?>
                                <tr>
                                    <td style="padding: 10px; border-bottom: 1px solid #eee;">#<?php echo $order['id']; ?></td>
                                    <td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo date('d/m/Y', strtotime($order['order_date'])); ?></td>
                                    <td style="padding: 10px; border-bottom: 1px solid #eee; text-align: right;"><?php echo number_format($order['total_amount'], 2); ?> €</td>
                                    <td style="padding: 10px; border-bottom: 1px solid #eee; text-align: center;">
                                        <span style="display: inline-block; padding: 5px 10px; border-radius: 4px; font-size: 0.8em; font-weight: bold; background-color: <?php 
                                            switch ($order['status']) {
                                                case 'en attente': echo '#f0ad4e; color: white;'; break;
                                                case 'expédiée': echo '#5bc0de; color: white;'; break;
                                                case 'livrée': echo '#5cb85c; color: white;'; break;
                                                case 'annulée': echo '#d9534f; color: white;'; break;
                                                default: echo '#f0f0f0; color: #333;';
                                            }
                                        ?>">
                                            <?php echo ucfirst($order['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                    <a href="orders.php" class="btn-submit" style="display: inline-block; margin-top: 15px;">Voir toutes mes commandes</a>
                <?php else: ?>
                    <p>Vous n'avez pas encore passé de commande.</p>
                    <a href="produit.php" class="btn-submit" style="display: inline-block; margin-top: 15px;">Découvrir nos produits</a>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Pied de page -->
    <footer>
        <div class="container footer-container">
            <div class="footer-column">
                <h4>GamingUniverse</h4>
                <ul>
                    <li>À propos</li>
                    <li>Carrières</li>
                    <li>Blog</li>
                    <li>Partenaires</li>
                </ul>
            </div>
            <div class="footer-column">
                <h4>Service client</h4>
                <ul>
                    <li>Contact</li>
                    <li>Livraison</li>
                    <li>Retours</li>
                    <li>FAQ</li>
                </ul>
            </div>
            <div class="footer-column">
                <h4>Mon compte</h4>
                <ul>
                    <li>Voir mon compte</li>
                    <li>Mes commandes</li>
                    <li>Liste de souhaits</li>
                    <li>Paramètres</li>
                </ul>
            </div>
            <div class="footer-column">
                <h4>Moyens de paiement</h4>
                <ul>
                    <li>Visa / Mastercard</li>
                    <li>PayPal</li>
                    <li>Apple Pay</li>
                    <li>Google Pay</li>
                </ul>
            </div>
        </div>
        <div class="container copyright">
            <p>&copy; 2025 GamingUniverse. Tous droits réservés.</p>
        </div>
    </footer>
    <script src="search.js"></script>

    <script>
    // Script pour la vérification des mots de passe
    document.addEventListener('DOMContentLoaded', function() {
        const newPasswordInput = document.getElementById('new_password');
        const confirmPasswordInput = document.getElementById('confirm_password');
        
        confirmPasswordInput.addEventListener('input', function() {
            if (newPasswordInput.value !== confirmPasswordInput.value) {
                confirmPasswordInput.setCustomValidity('Les mots de passe ne correspondent pas');
            } else {
                confirmPasswordInput.setCustomValidity('');
            }
        });
    });
    document.addEventListener('DOMContentLoaded', function() {
    // Animation pour les compteurs de statistiques
    const statValues = document.querySelectorAll('.stat-value');
    
    statValues.forEach(statValue => {
        const finalValue = parseInt(statValue.textContent.replace(/\D/g, ''));
        const duration = 2000; // Durée de l'animation en ms
        const frameDuration = 1000 / 60; // 60fps
        const totalFrames = Math.round(duration / frameDuration);
        let frame = 0;
        
        // Sauvegarde de la valeur finale originale
        const originalContent = statValue.textContent;
        statValue.textContent = '0';
        
        const counter = setInterval(() => {
            frame++;
            const progress = frame / totalFrames;
            const currentValue = Math.floor(finalValue * progress);
            
            if (frame === totalFrames) {
                clearInterval(counter);
                statValue.textContent = originalContent;
            } else {
                statValue.textContent = currentValue;
                // Ajout d'effet de flash rouge lors du comptage
                statValue.style.textShadow = '0 0 10px rgba(255, 0, 0, 0.8)';
                setTimeout(() => {
                    statValue.style.textShadow = '0 2px 5px rgba(0, 0, 0, 0.5)';
                }, 50);
            }
        }, frameDuration);
    });
    
    // Effet de particules pour le survol des boutons
    const buttons = document.querySelectorAll('.btn-submit');
    
    buttons.forEach(button => {
        button.addEventListener('mouseover', function(e) {
            createParticles(this);
        });
    });
    
    function createParticles(element) {
        // Nombre de particules
        const particleCount = 15;
        
        for (let i = 0; i < particleCount; i++) {
            let particle = document.createElement('span');
            particle.classList.add('particle');
            
            // Styles des particules
            const size = Math.random() * 5 + 2;
            const posX = Math.random() * element.offsetWidth;
            const posY = Math.random() * element.offsetHeight;
            const rotation = Math.random() * 360;
            const duration = Math.random() * 1 + 0.5;
            const transformX = (Math.random() - 0.5) * 40;
            const transformY = -Math.random() * 50 - 10;
            
            particle.style.cssText = `
                position: absolute;
                width: ${size}px;
                height: ${size}px;
                background: red;
                left: ${posX}px;
                top: ${posY}px;
                border-radius: 50%;
                pointer-events: none;
                opacity: 1;
                transform: rotate(${rotation}deg);
                transition: all ${duration}s ease-out;
                z-index: 100;
            `;
            
            element.appendChild(particle);
            
            // Animation des particules
            setTimeout(() => {
                particle.style.transform = `translate(${transformX}px, ${transformY}px) rotate(${rotation * 2}deg)`;
                particle.style.opacity = '0';
                
                // Supprimer les particules après l'animation
                setTimeout(() => {
                    element.removeChild(particle);
                }, duration * 1000);
            }, 10);
        }
    }
    
    // Effet de validation des formulaires
    const forms = document.querySelectorAll('form');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            // Empêcher la soumission immédiate pour montrer l'animation
            e.preventDefault();
            
            // Ajouter la classe loading
            this.classList.add('form-loading');
            
            // Soumettre le formulaire après un délai
            setTimeout(() => {
                this.submit();
            }, 1000);
        });
    });
    
    // Animation des boîtes au défilement
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('animate-in');
            }
        });
    }, {
        threshold: 0.1
    });
    
    const sections = document.querySelectorAll('.profile-section');
    sections.forEach(section => {
        section.classList.add('to-animate');
        observer.observe(section);
    });
    
    // Création de l'effet de particules de fond
    createBackgroundParticles();
    
    function createBackgroundParticles() {
        const container = document.querySelector('.profile-container');
        const particleContainer = document.createElement('div');
        particleContainer.classList.add('particle-container');
        particleContainer.style.cssText = `
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            pointer-events: none;
            z-index: 0;
        `;
        
        container.appendChild(particleContainer);
        
        // Créer les particules de fond
        for (let i = 0; i < 20; i++) {
            createBackgroundParticle(particleContainer);
        }
    }
    
    function createBackgroundParticle(container) {
        const particle = document.createElement('span');
        
        // Propriétés de la particule
        const size = Math.random() * 3 + 1;
        const posX = Math.random() * 100;
        const posY = Math.random() * 100;
        const duration = Math.random() * 20 + 10;
        const delay = Math.random() * 5;
        
        particle.style.cssText = `
            position: absolute;
            width: ${size}px;
            height: ${size}px;
            background-color: rgba(255, 0, 0, 0.2);
            border-radius: 50%;
            top: ${posY}%;
            left: ${posX}%;
            box-shadow: 0 0 ${size * 2}px rgba(255, 0, 0, 0.3);
            animation: floatParticle ${duration}s linear infinite;
            animation-delay: -${delay}s;
            opacity: ${Math.random() * 0.5 + 0.1};
        `;
        
        container.appendChild(particle);
    }
    
    // Animation pour le header sticky
    const header = document.querySelector('header');
    const originalHeaderPosition = header.offsetTop;
    
    window.addEventListener('scroll', () => {
        if (window.scrollY > originalHeaderPosition) {
            header.classList.add('sticky-header');
        } else {
            header.classList.remove('sticky-header');
        }
    });
    
    // Animation pour les champs de formulaire
    const inputFields = document.querySelectorAll('input');
    
    inputFields.forEach(field => {
        // Créer l'effet de soulignement
        const line = document.createElement('span');
        line.classList.add('input-line');
        line.style.cssText = `
            position: absolute;
            bottom: 0;
            left: 50%;
            width: 0;
            height: 2px;
            background: linear-gradient(90deg, transparent, #ff0000, transparent);
            transition: all 0.4s ease;
            transform: translateX(-50%);
        `;
        
        field.parentElement.style.position = 'relative';
        field.parentElement.appendChild(line);
    </script>
    <script src="cart.js"></script>
</body>
</html>