<?php
// Fichier: products.php - Gestion des produits
session_start();
require_once "config.php";

// Vérification de l'authentification admin
if (!isset($_SESSION["user_id"])) {
    header("Location: Connexion.php");
    exit();
}

// Vérification des droits admin
$user_id = $_SESSION["user_id"];
$check_admin = $conn->prepare("SELECT is_admin FROM users WHERE id = ?");
$check_admin->bind_param("i", $user_id);
$check_admin->execute();
$check_admin->store_result();

if ($check_admin->num_rows > 0) {
    $check_admin->bind_result($is_admin);
    $check_admin->fetch();
    
    if (!$is_admin) {
        header("Location: Acceuil.php");
        exit();
    }
} else {
    header("Location: Acceuil.php");
    exit();
}

// Traitement des actions
$message = "";
$messageType = "info";

// Supprimer un produit
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $product_id = $_GET['delete'];
    
    // Récupérer l'image avant de supprimer le produit
    $get_image = $conn->prepare("SELECT image_url FROM products WHERE id = ?");
    $get_image->bind_param("i", $product_id);
    $get_image->execute();
    $get_image->bind_result($image_url);
    $get_image->fetch();
    $get_image->close();
    
    // Supprimer le produit
    $delete_product = $conn->prepare("DELETE FROM products WHERE id = ?");
    $delete_product->bind_param("i", $product_id);
    
    if ($delete_product->execute()) {
        // Supprimer l'image associée si elle existe
        if (!empty($image_url) && file_exists($image_url)) {
            unlink($image_url);
        }
        $message = "Produit supprimé avec succès!";
        $messageType = "success";
    } else {
        $message = "Erreur lors de la suppression du produit: " . $delete_product->error;
        $messageType = "error";
    }
    $delete_product->close();
}

// Traitement du formulaire d'ajout/modification de produit
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $product_name = trim($_POST["product_name"]);
    $product_description = trim($_POST["product_description"]);
    $product_price = floatval($_POST["product_price"]);
    $product_category = trim($_POST["product_category"]);
    $product_id = isset($_POST["product_id"]) ? $_POST["product_id"] : null;
    
    // Ajout ou modification d'un produit
    if (isset($_POST["add_product"]) || isset($_POST["edit_product"])) {
        $image_path = "";
        $update_image = false;
        
        // Traitement de l'image
        if (isset($_FILES["product_image"]) && $_FILES["product_image"]["error"] == 0) {
            $allowed = ["jpg" => "image/jpg", "jpeg" => "image/jpeg", "gif" => "image/gif", "png" => "image/png"];
            $filename = $_FILES["product_image"]["name"];
            $filetype = $_FILES["product_image"]["type"];
            $filesize = $_FILES["product_image"]["size"];
            
            // Vérifier l'extension
            $ext = pathinfo($filename, PATHINFO_EXTENSION);
            if (!array_key_exists($ext, $allowed)) {
                $message = "Erreur: Format de fichier non valide.";
                $messageType = "error";
            }
            
            // Vérifier la taille (max 5MB)
            if ($filesize > 5 * 1024 * 1024) {
                $message = "Erreur: La taille du fichier est trop grande (max 5MB).";
                $messageType = "error";
            }
            
            if (empty($message)) {
                // Générer un nom unique
                $new_filename = uniqid() . "." . $ext;
                $image_path = "uploads/" . $new_filename;
                $update_image = true;
                
                // Créer le dossier d'upload s'il n'existe pas
                if (!file_exists("uploads")) {
                    mkdir("uploads", 0777, true);
                }
                
                if (!move_uploaded_file($_FILES["product_image"]["tmp_name"], $image_path)) {
                    $message = "Erreur lors du téléchargement de l'image.";
                    $messageType = "error";
                    $update_image = false;
                }
            }
        }
        
        // Ajouter un nouveau produit
        if (isset($_POST["add_product"]) && empty($message)) {
            if ($update_image) {
                $insert_product = $conn->prepare("INSERT INTO products (name, description, price, image_url, category) VALUES (?, ?, ?, ?, ?)");
                $insert_product->bind_param("ssdss", $product_name, $product_description, $product_price, $image_path, $product_category);
            } else {
                $insert_product = $conn->prepare("INSERT INTO products (name, description, price, category) VALUES (?, ?, ?, ?)");
                $insert_product->bind_param("ssds", $product_name, $product_description, $product_price, $product_category);
            }
            
            if ($insert_product->execute()) {
                $message = "Produit ajouté avec succès!";
                $messageType = "success";
            } else {
                $message = "Erreur lors de l'ajout du produit: " . $insert_product->error;
                $messageType = "error";
            }
            $insert_product->close();
        }
        
        // Modifier un produit existant
        if (isset($_POST["edit_product"]) && !empty($product_id) && empty($message)) {
            // Récupérer l'ancienne image si on va la remplacer
            if ($update_image) {
                $get_old_image = $conn->prepare("SELECT image_url FROM products WHERE id = ?");
                $get_old_image->bind_param("i", $product_id);
                $get_old_image->execute();
                $get_old_image->bind_result($old_image);
                $get_old_image->fetch();
                $get_old_image->close();
                
                // Mettre à jour avec la nouvelle image
                $update_product = $conn->prepare("UPDATE products SET name = ?, description = ?, price = ?, image_url = ?, category = ? WHERE id = ?");
                $update_product->bind_param("ssdssi", $product_name, $product_description, $product_price, $image_path, $product_category, $product_id);
            } else {
                // Mettre à jour sans changer l'image
                $update_product = $conn->prepare("UPDATE products SET name = ?, description = ?, price = ?, category = ? WHERE id = ?");
                $update_product->bind_param("ssdsi", $product_name, $product_description, $product_price, $product_category, $product_id);
            }
            
            if ($update_product->execute()) {
                if ($update_image && !empty($old_image) && file_exists($old_image)) {
                    unlink($old_image); // Supprimer l'ancienne image
                }
                $message = "Produit mis à jour avec succès!";
                $messageType = "success";
            } else {
                $message = "Erreur lors de la mise à jour du produit: " . $update_product->error;
                $messageType = "error";
            }
            $update_product->close();
        }
    }
}

// Récupérer les informations d'un produit pour édition
$edit_data = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $edit_id = $_GET['edit'];
    $get_edit_data = $conn->prepare("SELECT id, name, description, price, image_url, category FROM products WHERE id = ?");
    $get_edit_data->bind_param("i", $edit_id);
    $get_edit_data->execute();
    $edit_data = $get_edit_data->get_result()->fetch_assoc();
    $get_edit_data->close();
}

// Récupérer tous les produits par ordre décroissant d'ID
$products = [];
$get_products = $conn->query("SELECT * FROM products ORDER BY id DESC");
if ($get_products && $get_products->num_rows > 0) {
    while ($row = $get_products->fetch_assoc()) {
        $products[] = $row;
    }
}

// Récupérer toutes les catégories distinctes
$categories = [];
$get_categories = $conn->query("SELECT DISTINCT category FROM products ORDER BY category");
if ($get_categories && $get_categories->num_rows > 0) {
    while ($row = $get_categories->fetch_assoc()) {
        $categories[] = $row['category'];
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Produits - GamingUniverse</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="admin.css">
</head>
<body>
    <div class="admin-container">
    <nav class="sidebar">
    <div class="logo">
        <h2>GamingUniverse</h2>
        <p>Administration</p>
    </div>
    <ul>
        <li><a href="admin.php"><i class="fas fa-tachometer-alt"></i> Tableau de bord</a></li>
        <li class="active"><a href="products.php"><i class="fas fa-box"></i> Produits</a></li>
        <li><a href="orders.php"><i class="fas fa-shopping-cart"></i> Commandes</a></li>
        <li><a href="users.php"><i class="fas fa-users"></i> Utilisateurs</a></li>
        <li><a href="settings.php"><i class="fas fa-cog"></i> Paramètres</a></li>
        <li><a href="Acceuil.php"><i class="fas fa-home"></i> Retour au site</a></li>
        <li><a href="connexion.php"><i class="fas fa-sign-out-alt"></i> Déconnexion</a></li>
    </ul>
</nav>
        
        <main class="content">
            <header>
                <h1>Gestion des Produits</h1>
                <div class="user-info">
                    <span><?php echo isset($_SESSION["username"]) ? $_SESSION["username"] : "Admin"; ?></span>
                    <img src="user.webp" alt="User">
                </div>
            </header>
            
            <?php if (!empty($message)): ?>
                <div class="notification <?php echo $messageType; ?>">
                    <i class="fas <?php echo $messageType === 'success' ? 'fa-check-circle' : ($messageType === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle'); ?>"></i>
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
            
            <!-- Statistiques des produits -->
            <section class="dashboard-stats">
                <div class="stat-card">
                    <i class="fas fa-box"></i>
                    <div>
                        <h3>Total Produits</h3>
                        <p><?php echo count($products); ?></p>
                    </div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-list"></i>
                    <div>
                        <h3>Catégories</h3>
                        <p><?php echo count($categories); ?></p>
                    </div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-dollar-sign"></i>
                    <div>
                        <h3>Prix Moyen</h3>
                        <p>
                        <?php
                            $total_price = 0;
                            foreach ($products as $product) {
                                $total_price += $product['price'];
                            }
                            echo number_format($total_price / max(count($products), 1), 2) . ' €';
                        ?>
                        </p>
                    </div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-tags"></i>
                    <div>
                        <h3>Produit le + Cher</h3>
                        <p>
                        <?php
                            $max_price = 0;
                            foreach ($products as $product) {
                                if ($product['price'] > $max_price) {
                                    $max_price = $product['price'];
                                }
                            }
                            echo number_format($max_price, 2) . ' €';
                        ?>
                        </p>
                    </div>
                </div>
            </section>
            
            <section id="products" class="products-section">
                <div class="section-header">
                    <h2><?php echo $edit_data ? 'Modifier le produit' : 'Gérer les produits'; ?></h2>
                    <?php if (!$edit_data): ?>
                        <button id="showAddForm" class="btn-add"><i class="fas fa-plus"></i> Ajouter un produit</button>
                    <?php else: ?>
                        <a href="products.php" class="btn-cancel">Annuler la modification</a>
                    <?php endif; ?>
                </div>
                
                <!-- Formulaire d'ajout/modification de produit -->
                <div id="addProductForm" class="add-product-form" style="display: <?php echo $edit_data || isset($_POST['add_product']) ? 'block' : 'none'; ?>;">
                    <h3><?php echo $edit_data ? 'Modifier le produit' : 'Ajouter un nouveau produit'; ?></h3>
                    <form action="products.php" method="POST" enctype="multipart/form-data">
                        <?php if ($edit_data): ?>
                            <input type="hidden" name="product_id" value="<?php echo $edit_data['id']; ?>">
                        <?php endif; ?>
                        
                        <div class="form-group">
                            <label for="product_name">Nom du produit</label>
                            <input type="text" id="product_name" name="product_name" value="<?php echo $edit_data ? htmlspecialchars($edit_data['name']) : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="product_description">Description</label>
                            <textarea id="product_description" name="product_description" rows="4" required><?php echo $edit_data ? htmlspecialchars($edit_data['description']) : ''; ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="product_price">Prix (€)</label>
                            <input type="number" id="product_price" name="product_price" step="0.01" value="<?php echo $edit_data ? $edit_data['price'] : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="product_category">Catégorie</label>
                            <select id="product_category" name="product_category" required>
                                <option value="">Sélectionner une catégorie</option>
                                <option value="Électronique" <?php echo ($edit_data && $edit_data['category'] == 'Électronique') ? 'selected' : ''; ?>>Électronique</option>
                                <option value="Gaming" <?php echo ($edit_data && $edit_data['category'] == 'Gaming') ? 'selected' : ''; ?>>Gaming</option>
                                <option value="Hardware" <?php echo ($edit_data && $edit_data['category'] == 'Hardware') ? 'selected' : ''; ?>>Hardware</option>
                                <option value="Accessoires" <?php echo ($edit_data && $edit_data['category'] == 'Accessoires') ? 'selected' : ''; ?>>Accessoires</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="product_image">Image du produit</label>
                            <?php if ($edit_data && !empty($edit_data['image_url'])): ?>
                                <div class="current-image">
                                    <p>Image actuelle:</p>
                                    <img src="<?php echo htmlspecialchars($edit_data['image_url']); ?>" alt="<?php echo htmlspecialchars($edit_data['name']); ?>" width="100">
                                </div>
                            <?php endif; ?>
                            <input type="file" id="product_image" name="product_image" <?php echo !$edit_data ? 'required' : ''; ?>>
                            <?php if ($edit_data): ?>
                                <small>Laissez vide pour conserver l'image actuelle</small>
                            <?php endif; ?>
                            <div id="image-preview-container" class="image-preview" style="display: none;"></div>
                        </div>
                        
                        <div class="form-actions">
                            <?php if (!$edit_data): ?>
                                <button type="button" id="cancelAdd" class="btn-cancel">Annuler</button>
                                <button type="submit" name="add_product" class="btn-submit">Ajouter le produit</button>
                            <?php else: ?>
                                <a href="products.php" class="btn-cancel">Annuler</a>
                                <button type="submit" name="edit_product" class="btn-submit">Mettre à jour le produit</button>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
                
<!-- Filtres de recherche -->
<div class="filter-controls">
    <div class="search-box">
        <input type="text" id="searchProduct" placeholder="Rechercher un produit...">
        <i class="fas fa-search"></i>
    </div>
    <div class="filter-dropdown">
        <select id="categoryFilter">
            <option value="">Toutes les catégories</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?php echo htmlspecialchars($category); ?>"><?php echo htmlspecialchars($category); ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="sort-dropdown">
        <select id="sortProducts">
            <option value="id_desc">Plus récents</option>
            <option value="id_asc">Plus anciens</option>
            <option value="price_asc">Prix croissant</option>
            <option value="price_desc">Prix décroissant</option>
            <option value="name_asc">Nom (A-Z)</option>
            <option value="name_desc">Nom (Z-A)</option>
        </select>
    </div>
</div>

<!-- Liste des produits -->
<div class="products-list">
    <table id="productsTable">
        <thead>
            <tr>
                <th>ID</th>
                <th>Image</th>
                <th>Nom</th>
                <th>Prix</th>
                <th>Catégorie</th>
                <th>Promotion</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($products)): ?>
                <tr class="no-products">
                    <td colspan="7">Aucun produit disponible</td>
                </tr>
            <?php else: ?>
                <?php foreach ($products as $product): ?>
                <tr 
                    data-category="<?php echo htmlspecialchars($product['category']); ?>" 
                    data-name="<?php echo htmlspecialchars($product['name']); ?>" 
                    data-price="<?php echo $product['price']; ?>"
                >
                    <td><?php echo $product['id']; ?></td>
                    <td>
                        <?php if (!empty($product['image_url'])): ?>
                            <img src="<?php echo htmlspecialchars($product['image_url']); ?>" 
                                alt="<?php echo htmlspecialchars($product['name']); ?>" 
                                class="product-thumbnail">
                        <?php else: ?>
                            <div class="no-image">No Image</div>
                        <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars($product['name']); ?></td>
                    <td><?php echo number_format($product['price'], 2); ?> €</td>
                    <td><?php echo htmlspecialchars($product['category']); ?></td>
                    <td>
                        <?php if (isset($product['is_promotion']) && $product['is_promotion'] == 1): ?>
                            <span class="badge promotion">-<?php echo $product['discount']; ?>%</span>
                        <?php else: ?>
                            <span class="badge no-promotion">Non</span>
                        <?php endif; ?>
                    </td>
                    <td class="actions">
                        <a href="edit_product.php?id=<?php echo $product['id']; ?>" class="btn-edit"><i class="fas fa-edit"></i></a>
                        <a href="delete_product.php?id=<?php echo $product['id']; ?>" class="btn-delete" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce produit?');"><i class="fas fa-trash"></i></a>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
            </section>
            
            <!-- Modal de détails du produit -->
            <div id="productDetailsModal" class="modal">
                <div class="modal-content">
                    <span class="close-modal">&times;</span>
                    <h2 id="modalProductTitle"></h2>
                    <div class="product-details-container">
                        <div class="product-image-container">
                            <img id="modalProductImage" src="" alt="Image du produit">
                        </div>
                        <div class="product-info">
                            <div class="info-row">
                                <span class="info-label">ID :</span>
                                <span id="modalProductId"></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Catégorie :</span>
                                <span id="modalProductCategory"></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Prix :</span>
                                <span id="modalProductPrice"></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Date d'ajout :</span>
                                <span id="modalProductDate"></span>
                            </div>
                        </div>
                    </div>
                    <div class="product-description">
                        <h3>Description</h3>
                        <p id="modalProductDescription"></p>
                    </div>
                    <div class="modal-actions">
                        <a id="modalEditLink" href="#" class="btn-edit-modal">Modifier ce produit</a>
                    </div>
                </div>
            </div>
        </main>
    </div>
    

<style>
    
/* SUPPRESSION DES STYLES NON DÉSIRÉS */
body::after {
    display: none !important;
    content: none !important;
}

.add-to-cart, .cart-count {
    display: none !important;
}

/* FIX POUR LA MODAL */
.modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.7);
    z-index: 9999;
    justify-content: center;
    align-items: center;
}

.modal-content {
    background-color: white;
    padding: 25px;
    border-radius: 8px;
    width: 80%;
    max-width: 800px;
    max-height: 90vh;
    overflow-y: auto;
    position: relative;
}

/* AUTRES CORRECTIONS DE STYLE */
.product-thumbnail {
    width: 50px;
    height: 50px;
    object-fit: cover;
    border-radius: 4px;
}

.notification {
    z-index: 9998 !important;
}

</style>

    <script src="products.js"></script>


    