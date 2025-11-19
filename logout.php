<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);


if (!isset($_SESSION)) {
    session_start();
}

// Vérifier si une session existe
if (isset($_SESSION["user_id"])) {

    session_destroy();
}

// Rediriger vers la page d'accueil 
header("Location: Acceuil.php");
exit();
?>