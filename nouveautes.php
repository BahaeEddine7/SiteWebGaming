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

// Récupérer les produits ajoutés dans les 2 dernières heures
$new_products = [];
$two_hours_ago = date('Y-m-d H:i:s', strtotime('-2 hours'));

// On suppose que vous avez une colonne 'created_at' dans votre table products
// Si ce n'est pas le cas, vous devrez d'abord modifier votre table pour l'ajouter
$get_new_products = $conn->prepare("SELECT * FROM products WHERE created_at >= ? ORDER BY created_at DESC");
$get_new_products->bind_param("s", $two_hours_ago);
$get_new_products->execute();
$result = $get_new_products->get_result();

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $new_products[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nouveautés - Gaming Universe</title>
    <link rel="stylesheet" href="Acceuil.css">
    <link rel="stylesheet" href="nouveautes.css">
    <link rel="stylesheet" href="search.css">

    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;500;700;900&display=swap" rel="stylesheet">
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
        

    <section class="hero">
        <div class="container">
            <h2>Nouveautés</h2>
            <p>Exclusivité en temps réel ! Voici les produits tout juste arrivés ces deux dernières heures. Faites vite !</p>
        </div>
    </section>

    <!-- Section pour les résultats de recherche (à ajouter après la section héro) -->
    <section class="search-results container" id="search-results" style="display: none;">
        <h2 class="section-title">Résultats de recherche</h2>
        <div class="product-grid" id="results-grid">
            <!-- Les résultats de recherche seront injectés ici -->
        </div>
    </section>
    <!-- Section principale -->
    <main class="container">
        <section class="new-products-section">
            
            
            <?php if (empty($new_products)): ?>
                <div class="no-products-message">
                    <i class="no-products-icon">📦</i>
                    <h2>Aucun nouveau produit pour le moment</h2>
                    <p>Revenez un peu plus tard pour découvrir nos dernières nouveautés.</p>
                    <a href="Acceuil.php" class="btn">Retour à l'accueil</a>
                </div>
            <?php else: ?>
                <div class="product-grid">
                    <?php foreach ($new_products as $product): ?>
                    <div class="product-card">
                        <div class="product-image">
                            <?php if (!empty($product['image_url'])): ?>
                                <img src="<?php echo $product['image_url']; ?>" alt="<?php echo $product['name']; ?>">
                            <?php else: ?>
                                <img src="/api/placeholder/200/200" alt="<?php echo $product['name']; ?>">
                            <?php endif; ?>
                            <div class="new-badge">Nouveau</div>
                        </div>
                        <div class="product-info">
                            <h3 class="product-title"><?php echo $product['name']; ?></h3>
                            <p><?php echo substr($product['description'], 0, 60) . (strlen($product['description']) > 60 ? '...' : ''); ?></p>
                            <div class="product-time">Ajouté <?php echo time_elapsed_string($product['created_at']); ?></div>
                            <div class="product-actions">
                                <a href="produit-detail.php?id=<?php echo $product['id']; ?>" class="btn-details">VOIR DÉTAILS</a>
                                <div class="product-price">
                                    <span class="price"><?php echo number_format($product['price'], 2); ?> €</span>
                                    <button class="add-to-cart" data-id="<?php echo $product['id']; ?>">+</button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>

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

<?php
// Fonction pour afficher le temps écoulé
function time_elapsed_string($datetime) {
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    if ($diff->h == 0 && $diff->i == 0) {
        return "à l'instant";
    } elseif ($diff->h == 0) {
        return "il y a " . $diff->i . " minute" . ($diff->i > 1 ? "s" : "");
    } else {
        return "il y a " . $diff->h . " heure" . ($diff->h > 1 ? "s" : "") . 
               " et " . $diff->i . " minute" . ($diff->i > 1 ? "s" : "");
    }
}
?>