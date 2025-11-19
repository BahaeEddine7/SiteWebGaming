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

// Récupérer les produits populaires (limité à 3)
$popular_products = [];
$get_products = $conn->query("SELECT * FROM products ORDER BY id DESC LIMIT 3");
if ($get_products && $get_products->num_rows > 0) {
    while ($row = $get_products->fetch_assoc()) {
        $popular_products[] = $row;
    }
}
?>  

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gaming Universe - Boutique en ligne</title>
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

    <!-- Section héro -->
    <section class="hero">
        <div class="container">
            <h2>Explorez l'univers gaming</h2>
            <p>Des produits haut de gamme pour des performances extrêmes. Livraison express offerte dès 60€ d'achat.</p>
            <a href="nouveautes.php" class="btn">Découvrir maintenant</a>
        </div>
    </section>

    <section class="search-results container" id="search-results" style="display: none;">
    <h2 class="section-title">Résultats de recherche</h2>
    <div class="product-grid" id="results-grid">
            <!-- Les résultats de recherche seront injectés ici -->
    </div>
    </section>

    <!-- Produits vedettes -->
    <section class="featured-products container">
        <h2 class="section-title">Produits Populaires</h2>
        <div class="product-grid">
            <?php if (empty($popular_products)): ?>
                <div class="product-card">
                    <div class="product-image">
                        <img src="/api/placeholder/200/200" alt="Produit par défaut">
                    </div>
                    <div class="product-info">
                        <h3 class="product-title">Produit indisponible</h3>
                        <p>Pas de produits disponibles pour le moment.</p>
                        <div class="product-actions">
                            <div class="product-price">
                                <span class="price">0.00 €</span>
                                <button class="add-to-cart" disabled>+</button>
                            </div>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($popular_products as $product): ?>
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
            <?php endif; ?>
            
            <!-- Produit 4 avec le "+" (version originale) -->
            <div class="product-card4">
                <a href="produit.php" style="text-decoration: none; color: inherit;">
                    <div class="product-image" style="display: flex; justify-content: center; align-items: center; height: 100px;">
                        <span style="font-size: 50px; font-weight: bold; color: red;">+</span>
                    </div>
                    <div class="product-info">
                        <h3 class="product-title">Voir tous les produits</h3>
                        <p>Cliquez pour afficher toute la liste</p>
                    </div>
                </a>
            </div>
        </div>
    </section>
    <!-- Catégories -->
    <section class="categories container">
    <h2 class="section-title">Nos catégories</h2>
    <div class="category-grid">
        <a href="categorie.php?categorie=Électronique" class="category-card">
            <img src="electronique.jpg" alt="Électronique">
            <div class="category-title">Électronique</div>
        </a>
        <a href="categorie.php?categorie=Gaming" class="category-card">
            <img src="w794qgej.png" alt="Gaming">
            <div class="category-title">Gaming</div>
        </a>
        <a href="categorie.php?categorie=Hardware" class="category-card">
            <img src="Hardware.webp" alt="Hardware">
            <div class="category-title">Hardware</div>
        </a>
        <a href="categorie.php?categorie=Accessoires" class="category-card">
            <img src="Accessoires.png" alt="Accessoires">
            <div class="category-title">Accessoires</div>
        </a>
    </div>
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
    <script src="Acceuil.js"></script>
    <script src="cart.js"></script>
    <script src="search.js"></script>
    
</body>
</html>