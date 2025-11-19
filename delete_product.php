<?php
session_start();
require_once "config.php";

// Vérifier si l'utilisateur est connecté et est un administrateur
if (!isset($_SESSION["user_id"])) {
    header("Location: Connexion.php");
    exit();
}

// Vérifier si l'ID du produit est fourni
if (isset($_GET["id"]) && is_numeric($_GET["id"])) {
    $product_id = $_GET["id"];
    
    // Récupérer l'image du produit avant de le supprimer
    $get_image = $conn->prepare("SELECT image_url FROM products WHERE id = ?");
    $get_image->bind_param("i", $product_id);
    $get_image->execute();
    $get_image->store_result();
    
    if ($get_image->num_rows > 0) {
        $get_image->bind_result($image_url);
        $get_image->fetch();
        
        // Supprimer l'image si elle existe
        if (!empty($image_url) && file_exists($image_url)) {
            unlink($image_url);
        }
    }
    
    // Supprimer le produit
    $delete_product = $conn->prepare("DELETE FROM products WHERE id = ?");
    $delete_product->bind_param("i", $product_id);
    
    if ($delete_product->execute()) {
        // Redirection avec message de succès
        header("Location: admin.php?msg=deleted");
    } else {
        // Redirection avec message d'erreur
        header("Location: admin.php?error=delete_failed");
    }
    
    $delete_product->close();
} else {
    // ID invalide, redirection
    header("Location: admin.php");
}
?>