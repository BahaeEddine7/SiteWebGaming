<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

<?php
session_start(); // Démarrer la session au tout début du fichier
require_once "config.php";

// Vérifier si l'utilisateur est connecté
$is_logged_in = isset($_SESSION["user_id"]);
$is_admin = false;

if ($is_logged_in) {
    $user_id = $_SESSION["user_id"];
    $check_admin = $conn->prepare("SELECT is_admin FROM users WHERE id = ?");
    $check_admin->bind_param("i", $user_id);
    $check_admin->execute();
    $check_admin->store_result();

    if ($check_admin->num_rows > 0) {
        $check_admin->bind_result($admin_status);
        $check_admin->fetch();
        $is_admin = $admin_status == 1; // L'utilisateur est administrateur
    }
}

// Récupérer tous les produits de la base de données
$products = [];
$get_products = $conn->query("SELECT * FROM products ORDER BY id DESC");
if ($get_products && $get_products->num_rows > 0) {
    while ($row = $get_products->fetch_assoc()) {
        $products[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GamingUniverse - Produits</title>
    <link rel="stylesheet" href="Acceuil.css">
    <link rel="stylesheet" href="search.css">

</head>
<body>
    <!-- En-tête -->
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

    <?php if ($is_logged_in): ?>
        <!-- Bouton Déconnexion -->
        <div class="login-button">
            <a href="logout.php">Déconnexion</a>
        </div>

        <?php if ($is_admin): ?>
            <!-- Bouton Admin pour les administrateurs -->
            <div class="login-button">
                <a href="admin.php">Admin</a>
            </div>
        <?php else: ?>
            <!-- Bouton Profil pour les utilisateurs connectés non-administrateurs -->
            <div class="login-button">
                <a href="profile.php">Profil</a>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <!-- Bouton Connexion pour les utilisateurs non connectés -->
        <div class="login-button">
            <a href="Connexion.php">Connexion</a>
        </div>
    <?php endif; ?>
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
    <!-- Section Produits -->
    <section class="products container">
        <h2 class="section-title">Tous nos produits</h2>
        <div class="product-grid">
            <?php if (empty($products)): ?>
                <div class="no-products">
                    <p>Aucun produit n'est disponible pour le moment.</p>
                </div>
            <?php else: ?>
                <?php foreach ($products as $product): ?>
                    <div class="product-card">
                        <div class="product-image">
                            <?php if (!empty($product['image_url'])): ?>
                                <img src="<?php echo $product['image_url']; ?>" alt="<?php echo $product['name']; ?>">
                            <?php else: ?>
                                <img src="/api/placeholder/200/200" alt="<?php echo $product['name']; ?>">
                            <?php endif; ?>
                        </div>
                        <div class="product-info">
                            <h3 class="product-title"><?php echo $product['name']; ?></h3>
                            <p><?php echo substr($product['description'], 0, 80) . (strlen($product['description']) > 80 ? '...' : ''); ?></p>
                            <div class="product-actions">
                                <a href="produit-detail.php?id=<?php echo $product['id']; ?>" class="btn-details">VOIR DÉTAILS</a>
                                <div class="product-price">
                                    <?php if (isset($product['is_promotion']) && $product['is_promotion'] == 1): ?>
                                        <span class="price">
                                            <span class="old-price"><?php echo number_format($product['price'], 2); ?> €</span>
                                            <?php $discounted_price = $product['price'] * (1 - ($product['discount'] / 100)); ?>
                                            <?php echo number_format($discounted_price, 2); ?> €
                                        </span>
                                    <?php else: ?>
                                        <span class="price"><?php echo number_format($product['price'], 2); ?> €</span>
                                    <?php endif; ?>
                                    <button class="add-to-cart" data-id="<?php echo $product['id']; ?>">+</button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>

    <!-- Pied de page -->
    <footer>
        <div class="container footer-container">
            <div class="footer-column">
                <h4>ShopFacile</h4>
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

    <script src="produit.js"></script>
    <script src="cart.js"></script>
    <script src="search.js"></script>

</body>
</html>
