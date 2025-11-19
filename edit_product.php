<?php
session_start();
require_once "config.php";

// Vérifier si l'utilisateur est connecté et est un administrateur
if (!isset($_SESSION["user_id"])) {
    header("Location: Connexion.php");
    exit();
}

// Vérifier si l'ID du produit est fourni
if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    header("Location: admin.php");
    exit();
}

$product_id = $_GET["id"];
$product = null;

// Récupérer les informations du produit
$get_product = $conn->prepare("SELECT * FROM products WHERE id = ?");
$get_product->bind_param("i", $product_id);
$get_product->execute();
$result = $get_product->get_result();

if ($result->num_rows > 0) {
    $product = $result->fetch_assoc();
} else {
    header("Location: admin.php");
    exit();
}

// Traitement du formulaire de mise à jour
$message = "";
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["update_product"])) {
    $product_name = trim($_POST["product_name"]);
    $product_description = trim($_POST["product_description"]);
    $product_price = floatval($_POST["product_price"]);
    $product_category = trim($_POST["product_category"]);
    
    // Récupérer les valeurs de promotion
    $is_promotion = isset($_POST["is_promotion"]) ? 1 : 0;
    $discount = isset($_POST["discount"]) ? floatval($_POST["discount"]) : 0;
    
    // Mise à jour avec ou sans nouvelle image
    if (isset($_FILES["product_image"]) && $_FILES["product_image"]["error"] == 0) {
        // Code pour gérer le téléchargement de la nouvelle image
        $allowed = ["jpg" => "image/jpg", "jpeg" => "image/jpeg", "gif" => "image/gif", "png" => "image/png"];
        $filename = $_FILES["product_image"]["name"];
        $filetype = $_FILES["product_image"]["type"];
        $filesize = $_FILES["product_image"]["size"];
        
        // Vérifier l'extension
        $ext = pathinfo($filename, PATHINFO_EXTENSION);
        if (!array_key_exists($ext, $allowed)) {
            $message = "Erreur: Format de fichier non valide.";
        }
        
        // Vérifier la taille (max 5MB)
        if ($filesize > 5 * 1024 * 1024) {
            $message = "Erreur: La taille du fichier est trop grande (max 5MB).";
        }
        
        // Vérifier le type MIME
        if (empty($message) && in_array($filetype, $allowed)) {
            // Générer un nom unique
            $new_filename = uniqid() . "." . $ext;
            $image_path = "uploads/" . $new_filename;
            
            // Créer le dossier d'upload s'il n'existe pas
            if (!file_exists("uploads")) {
                mkdir("uploads", 0777, true);
            }
            
            // Déplacer le fichier
            if (move_uploaded_file($_FILES["product_image"]["tmp_name"], $image_path)) {
                // Mise à jour avec nouvelle image
                $update_product = $conn->prepare("UPDATE products SET name = ?, description = ?, price = ?, image_url = ?, category = ?, is_promotion = ?, discount = ? WHERE id = ?");
                $update_product->bind_param("ssdssidi", $product_name, $product_description, $product_price, $image_path, $product_category, $is_promotion, $discount, $product_id);
            } else {
                $message = "Erreur lors du téléchargement de l'image.";
            }
        } else if (empty($message)) {
            $message = "Erreur: Il y a eu un problème avec le téléchargement de l'image.";
        }
    } else {
        // Mise à jour sans nouvelle image
        $update_product = $conn->prepare("UPDATE products SET name = ?, description = ?, price = ?, category = ?, is_promotion = ?, discount = ? WHERE id = ?");
        $update_product->bind_param("ssdsidi", $product_name, $product_description, $product_price, $product_category, $is_promotion, $discount, $product_id);
    }
    
    if (isset($update_product) && $update_product->execute()) {
        $message = "Produit mis à jour avec succès!";
    } else {
        $message = "Erreur lors de la mise à jour du produit: " . (isset($update_product) ? $update_product->error : "Erreur inconnue");
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier le produit - GamingUniverse</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="admin.css">
    
</head>
<body>
    <div class="admin-container">
        <nav class="sidebar">
            <!-- Même sidebar que dans admin.php -->
            <div class="logo">
                <h2>GamingUniverse</h2>
                <p>Administration</p>
            </div>
            <ul>
                <li><a href="admin.php#dashboard"><i class="fas fa-tachometer-alt"></i> Tableau de bord</a></li>
                <li class="active"><a href="admin.php#products"><i class="fas fa-box"></i> Produits</a></li>
                <li><a href="admin.php#orders"><i class="fas fa-shopping-cart"></i> Commandes</a></li>
                <li><a href="admin.php#users"><i class="fas fa-users"></i> Utilisateurs</a></li>
                <li><a href="admin.php#settings"><i class="fas fa-cog"></i> Paramètres</a></li>
                <li><a href="Acceuil.php"><i class="fas fa-home"></i> Retour au site</a></li>
                <li><a href="connexion.php"><i class="fas fa-sign-out-alt"></i> Déconnexion</a></li>
            </ul>
        </nav>
        
        <main class="content">
            <header>
                <h1>Modifier le produit</h1>
                <div class="user-info">
                    <span><?php echo isset($_SESSION["username"]) ? $_SESSION["username"] : "Admin"; ?></span>
                    <img src="user.webp" alt="User">
                </div>
            </header>
            
            <?php if (!empty($message)): ?>
                <div class="notification <?php echo strpos($message, "succès") !== false ? "success" : "error"; ?>">
                    <i class="fas <?php echo strpos($message, "succès") !== false ? "fa-check-circle" : "fa-exclamation-circle"; ?>"></i>
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
            
            <section class="edit-product-section">
                <div class="section-header">
                    <h2>Modifier le produit #<?php echo $product_id; ?></h2>
                    <a href="admin.php#products" class="btn-back"><i class="fas fa-arrow-left"></i> Retour aux produits</a>
                </div>
                
                <div class="edit-product-form">
                    <form action="edit_product.php?id=<?php echo $product_id; ?>" method="POST" enctype="multipart/form-data">
                        <div class="form-group">
                            <label for="product_name">Nom du produit</label>
                            <input type="text" id="product_name" name="product_name" value="<?php echo htmlspecialchars($product['name']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="product_description">Description</label>
                            <textarea id="product_description" name="product_description" rows="4" required><?php echo htmlspecialchars($product['description']); ?></textarea>
                        </div>
                        <div class="form-group">
                            <label for="product_price">Prix (€)</label>
                            <input type="number" id="product_price" name="product_price" step="0.01" value="<?php echo $product['price']; ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="product_category">Catégorie</label>
                            <select id="product_category" name="product_category" required>
                                <option value="Électronique" <?php echo $product['category'] == 'Électronique' ? 'selected' : ''; ?>>Électronique</option>
                                <option value="Gaming" <?php echo $product['category'] == 'Gaming' ? 'selected' : ''; ?>>Gaming</option>
                                <option value="Hardware" <?php echo $product['category'] == 'Hardware' ? 'selected' : ''; ?>>Hardware</option>
                                <option value="Accessoires" <?php echo $product['category'] == 'Accessoires' ? 'selected' : ''; ?>>Accessoires</option>
                            </select>
                        </div>
                        
                        <!-- Section de promotion -->
                        <div class="promotion-section">
                            <div class="promotion-title">
                                <i class="fas fa-tags"></i>
                                <h3>Paramètres de promotion</h3>
                            </div>
                            <div class="checkbox-container">
                                <input type="checkbox" id="is_promotion" name="is_promotion" <?php echo isset($product['is_promotion']) && $product['is_promotion'] == 1 ? 'checked' : ''; ?>>
                                <label for="is_promotion">Mettre ce produit en promotion</label>
                            </div>
                            <div class="discount-field" id="discount-container" <?php echo isset($product['is_promotion']) && $product['is_promotion'] == 1 ? '' : 'style="display:none;"'; ?>>
                                <label for="discount">Réduction</label>
                                <input type="number" id="discount" name="discount" min="1" max="99" step="0.1" value="<?php echo isset($product['discount']) ? $product['discount'] : '0'; ?>">
                                <span>%</span>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="product_image">Image du produit</label>
                            <?php if (!empty($product['image_url'])): ?>
                                <div class="current-image">
                                    <img src="<?php echo $product['image_url']; ?>" alt="Image actuelle" style="max-width: 200px;">
                                    <p>Image actuelle</p>
                                </div>
                            <?php endif; ?>
                            <input type="file" id="product_image" name="product_image">
                            <small>Laissez vide pour conserver l'image actuelle</small>
                        </div>
                        <div class="form-actions">
                            <a href="admin.php#products" class="btn-cancel">Annuler</a>
                            <button type="submit" name="update_product" class="btn-submit">Mettre à jour</button>
                        </div>
                    </form>
                </div>
            </section>
        </main>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Gestion de l'affichage du champ de réduction
            const promotionCheckbox = document.getElementById('is_promotion');
            const discountContainer = document.getElementById('discount-container');
            
            promotionCheckbox.addEventListener('change', function() {
                discountContainer.style.display = this.checked ? 'flex' : 'none';
            });
        });
    </script>
</body>
</html>
