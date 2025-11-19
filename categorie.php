<?php
session_start();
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
        $is_admin = $admin_status == 1;
    }
}

// Récupérer la catégorie depuis l'URL
$category = isset($_GET['categorie']) ? $_GET['categorie'] : '';

// Si la catégorie est vide, rediriger vers la page d'accueil
if (empty($category)) {
    header("Location: Acceuil.php");
    exit();
}

// Récupérer les produits de la catégorie spécifiée
$products = [];
$get_products = $conn->prepare("SELECT * FROM products WHERE category = ? ORDER BY id DESC");
$get_products->bind_param("s", $category);
$get_products->execute();
$result = $get_products->get_result();

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catégorie <?php echo htmlspecialchars($category); ?> - Gaming Universe</title>
    <link rel="stylesheet" href="Acceuil.css">
    <link rel="stylesheet" href="search.css">
</head>
<body>
    <!-- En-tête du site -->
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
                    <div class="login-button">
                        <a href="logout.php">Déconnexion</a>
                    </div>
                    <?php if ($is_admin): ?>
                        <div class="login-button">
                            <a href="admin.php">Admin</a>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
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

    <!-- Produits de la catégorie -->
    <section class="featured-products container">
        <h2 class="section-title">Catégorie : <?php echo htmlspecialchars($category); ?></h2>
        <?php if (empty($products)): ?>
            <div class="no-products" style="text-align: center; padding: 50px; background-color: #f9f9f9; border-radius: 8px;">
                <h3>Aucun produit n'est disponible dans cette catégorie pour le moment</h3>
                <p>Nous vous invitons à découvrir nos autres catégories de produits</p>
                <a href="Acceuil.php" style="display: inline-block; padding: 10px 20px; background-color: #e74c3c; color: white; text-decoration: none; border-radius: 5px; margin-top: 15px;">Retourner à l'accueil</a>
            </div>
        <?php else: ?>
            <div class="product-grid">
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
                        <p><?php echo substr($product['description'], 0, 60) . (strlen($product['description']) > 60 ? '...' : ''); ?></p>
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
            </div>
        <?php endif; ?>
    </section>

    <!-- Newsletter -->
    <section class="newsletter">
        <div class="container"> 
            <h3>Rejoignez la communauté</h3>
            <p>Recevez en avant-première nos offres exclusives et les dernières sorties gaming</p>
            <form class="newsletter-form">
                <input type="email" placeholder="Votre adresse email" required>
                <button type="submit">S'abonner</button>
            </form>
        </div>
    </section>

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

    <script src="Acceuil.js"></script>
    <script src="cart.js"></script>
    <script src="search.js"></script>
</body>
</html>
