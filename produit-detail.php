<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

<?php
session_start(); // Démarrer la session au tout début du fichier
require_once "config.php";

// Vérifier si l'ID du produit est fourni
if (!isset($_GET['id']) || empty($_GET['id'])) {
    // Rediriger vers la page des produits si aucun ID n'est fourni
    header("Location: produit.php");
    exit;
}

$product_id = intval($_GET['id']);
$product = null;

// Récupérer les détails du produit depuis la base de données
$get_product = $conn->prepare("SELECT * FROM products WHERE id = ?");
$get_product->bind_param("i", $product_id);
$get_product->execute();
$result = $get_product->get_result();

if ($result && $result->num_rows > 0) {
    $product = $result->fetch_assoc();
} else {
    // Produit non trouvé, rediriger vers la page des produits
    header("Location: produit.php");
    exit;
}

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
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $product['name']; ?> - Gaming Universe</title>
    <link rel="stylesheet" href="Acceuil.css">
    <link rel="stylesheet" href="produit-detail.css">
    <link rel="stylesheet" href="search.css">


</head>
<body>
    <!-- En-tête du site (identique à l'accueil) -->
    <header>    
        <div class="container header-container">
            <div class="logo">
                <a href="Acceuil.php"><h1>GamingUniverse</h1></a>
            </div>
            <div class="search-bar">
                <input type="text" placeholder="Rechercher un produit...">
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

                    <!-- Bouton Admin Conditionnel -->
                    <?php if ($is_admin): ?>
                        <div class="login-button">
                            <a href="admin.php">Admin</a>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <!-- Bouton Connexion -->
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

    <!-- Contenu principal -->
    <main class="container">
    <!-- Fil d'Ariane simplifié -->
        <div class="breadcrumb">
            <?php
            // Récupérer la page d'où vient l'utilisateur
            $referer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '';
            $page_name = "Accueil"; // Par défaut
            
            // Extraire le nom de la page référente
            if (!empty($referer)) {
                $referer_parts = parse_url($referer);
                if (isset($referer_parts['path'])) {
                    $path = $referer_parts['path'];
                    $file_name = basename($path);
                    
                    // Mapper les noms de fichiers aux noms d'affichage
                    $page_mapping = [
                        'Acceuil.php' => 'Accueil',
                        'nouveautes.php' => 'Nouveautés',
                        'produit.php' => 'Produits',
                        'promotions.php' => 'Promotions',
                        'categories.php' => 'Catégories'
                    ];
                    
                    // Obtenir le nom d'affichage de la page ou utiliser le nom du fichier sans extension
                    if (isset($page_mapping[$file_name])) {
                        $page_name = $page_mapping[$file_name];
                    } else {
                        $page_name = pathinfo($file_name, PATHINFO_FILENAME);
                        // Première lettre en majuscule
                        $page_name = ucfirst($page_name);
                    }
                }
            }
            ?>
            
            <a href="<?php echo !empty($referer) ? $referer : 'Acceuil.php'; ?>"><?php echo $page_name; ?></a>
            <span class="separator">›</span>
            <span class="current"><?php echo $product['name']; ?></span>
        </div>
            
        <!-- Bouton retour dans le style du login-button -->
        <a href="javascript:history.back()" class="back-button">← Retour</a>
        <div class="product-detail">
            <div class="product-image-large">
                <?php if (!empty($product['image_url'])): ?>
                    <img src="<?php echo $product['image_url']; ?>" alt="<?php echo $product['name']; ?>">
                <?php else: ?>
                    <img src="/api/placeholder/400/400" alt="<?php echo $product['name']; ?>">
                <?php endif; ?>
            </div>
            
            <div class="product-details">
                <h1 class="product-name"><?php echo $product['name']; ?></h1>
                
                <?php if (!empty($product['category'])): ?>
                <div class="product-category"><?php echo $product['category']; ?></div>
                <?php endif; ?>
                
                <div class="product-meta">
                    <span class="product-price-large"><?php echo number_format($product['price'], 2); ?> €</span>
                    
                    
                </div>
                
                <div class="product-description">
                    <?php echo nl2br($product['description']); ?>
                </div>
            </div>
        </div>
    </main>

    <!-- Pied de page (identique à l'accueil) -->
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
    <script src="cart.js"></script>
    <script src="produit-detail.js"></script>
    <script src="search.js"></script>


</body>
</html>