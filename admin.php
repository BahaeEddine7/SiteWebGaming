<?php
session_start();
require_once "config.php";

// Vérifier si l'utilisateur est connecté et est un administrateur
if (!isset($_SESSION["user_id"])) {
    header("Location: Connexion.php");
    exit();
}

// Vérifier si l'utilisateur est admin (vous devrez ajouter un champ is_admin dans votre table users)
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

// Récupérer tous les produits
$products = [];
$get_products = $conn->query("SELECT * FROM products ORDER BY id DESC");
if ($get_products && $get_products->num_rows > 0) {
    while ($row = $get_products->fetch_assoc()) {
        $products[] = $row;
    }
}

// Obtenir les stats pour le dashboard
$total_products = count($products);

// Récupérer le nombre total d'utilisateurs
$total_users = 0;
$user_count = $conn->query("SELECT COUNT(*) as total FROM users");
if ($user_count && $user_data = $user_count->fetch_assoc()) {
    $total_users = $user_data['total'];
}

// Récupérer les statistiques des commandes
$total_orders = 0;
$total_revenue = 0;
$orders_count = $conn->query("SELECT COUNT(*) as total FROM orders");
if ($orders_count && $orders_data = $orders_count->fetch_assoc()) {
    $total_orders = $orders_data['total'];
}

// Calculer le revenu total
$revenue_query = $conn->query("SELECT SUM(total_amount) as revenue FROM orders WHERE status = 'completed'");
if ($revenue_query && $revenue_data = $revenue_query->fetch_assoc()) {
    $total_revenue = $revenue_data['revenue'] ? $revenue_data['revenue'] : 0;
}

// Récupérer les différentes catégories pour le filtre
$categories = [];
foreach ($products as $product) {
    if (!in_array($product['category'], $categories)) {
        $categories[] = $product['category'];
    }
}

// Récupérer les dernières commandes
$recent_orders = [];
$get_recent_orders = $conn->query("SELECT o.*, u.username FROM orders o LEFT JOIN users u ON o.user_id = u.id ORDER BY o.order_date DESC LIMIT 5");
if ($get_recent_orders && $get_recent_orders->num_rows > 0) {
    while ($row = $get_recent_orders->fetch_assoc()) {
        $recent_orders[] = $row;
    }
}

// Récupérer les produits en promotion
$promo_products = [];
$get_promo_products = $conn->query("SELECT * FROM products WHERE is_promotion = 1 ORDER BY id DESC");
if ($get_promo_products && $get_promo_products->num_rows > 0) {
    while ($row = $get_promo_products->fetch_assoc()) {
        $promo_products[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration - GamingUniverse</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="admin.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;500;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="admin-container">
        <nav class="sidebar">
            <div class="logo">
                <h2>GamingUniverse</h2>
                <p>Administration</p>
            </div>
            <ul>
                <li class="active"><a href="#dashboard"><i class="fas fa-tachometer-alt"></i> <span>Tableau de bord</span></a></li>
                <li><a href="products.php"><i class="fas fa-box"></i> <span>Produits</span></a></li>
                <li><a href="orders.php"><i class="fas fa-shopping-cart"></i> <span>Commandes</span></a></li>
                <li><a href="users.php"><i class="fas fa-users"></i> <span>Utilisateurs</span></a></li>
                <li><a href="settings.php"><i class="fas fa-cog"></i> <span>Paramètres</span></a></li>
                <li><a href="Acceuil.php"><i class="fas fa-home"></i> <span>Retour au site</span></a></li>
                <li><a href="connexion.php"><i class="fas fa-sign-out-alt"></i> <span>Déconnexion</span></a></li>
            </ul>
        </nav>
        
        <main class="content">
            <header>
                <h1>Tableau de bord</h1>
                <div class="user-info">
                    <span><?php echo isset($_SESSION["username"]) ? $_SESSION["username"] : "Admin"; ?></span>
                    <img src="user.webp" alt="User">
                </div>
            </header>
            
            <?php if (!empty($message)): ?>
                <?php
                // Déterminer le type de message basé sur son contenu
                $messageType = "info";
                $icon = "fa-info-circle";
                
                if (strpos($message, "succès") !== false) {
                    $messageType = "success";
                    $icon = "fa-check-circle";
                } elseif (strpos($message, "Erreur") !== false) {
                    $messageType = "error";
                    $icon = "fa-exclamation-circle";
                }
                ?>
                <div class="notification <?php echo $messageType; ?>">
                    <i class="fas <?php echo $icon; ?>"></i>
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
            
            <!-- Section de bienvenue améliorée -->
            <section class="welcome-section">
                <div class="welcome-header">
                    <div class="welcome-title">
                        <h2>Bienvenue, <?php echo isset($_SESSION["username"]) ? $_SESSION["username"] : "Admin"; ?></h2>
                        <p>Voici un aperçu de votre boutique aujourd'hui</p>
                    </div>
                    <div class="time-display">
                        <div id="clock">00:00:00</div>
                        <div id="date">Chargement de la date...</div>
                    </div>
                </div>
                
                <div class="quick-stats">
                    <div class="quick-stat">
                        <i class="fas fa-chart-line"></i>
                        <div class="quick-stat-info">
                            <h4>Ventes du jour</h4>
                            <p>0 €</p>
                        </div>
                    </div>
                    <div class="quick-stat">
                        <i class="fas fa-eye"></i>
                        <div class="quick-stat-info">
                            <h4>Visiteurs</h4>
                            <p>21</p>
                        </div>
                    </div>
                    <div class="quick-stat">
                        <i class="fas fa-shopping-basket"></i>
                        <div class="quick-stat-info">
                            <h4>Commandes en attente</h4>
                            <p>0</p>
                        </div>
                    </div>
                </div>
            </section>
            
            <!-- Stats principales -->
            <section id="dashboard" class="dashboard-stats">
                <div class="stat-card">
                    <i class="fas fa-box"></i>
                    <div>
                        <h3>Produits</h3>
                        <p><?php echo $total_products; ?></p>
                    </div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-shopping-cart"></i>
                    <div>
                        <h3>Commandes</h3>
                        <p><?php echo $total_orders; ?></p>
                    </div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-users"></i>
                    <div>
                        <h3>Utilisateurs</h3>
                        <p><?php echo $total_users; ?></p>
                    </div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-dollar-sign"></i>
                    <div>
                        <h3>Revenus</h3>
                        <p><?php echo $total_revenue; ?> €</p>
                    </div>
                </div>
            </section>
            
            <!-- Graphiques -->
            <section class="charts-section">
                <div class="chart-card">
                    <div class="chart-header">
                        <h3>Ventes mensuelles</h3>
                        <select id="salesChartPeriod">
                            <option value="month">Ce mois</option>
                            <option value="quarter">Ce trimestre</option>
                            <option value="year">Cette année</option>
                        </select>
                    </div>
                    <div id="salesChart" class="sales-chart">
                        <div class="chart-line"></div>
                        <div class="chart-line"></div>
                        <div class="chart-line"></div>
                        <div class="chart-line"></div>
                        
                        <div class="y-axis">
                            <span>0€</span>
                            <span>500€</span>
                            <span>1000€</span>
                            <span>1500€</span>
                        </div>
                        
                        <!-- Barres du graphique -->
                        <div class="bar-container">
                            <div class="bar" data-height="20"></div>
                            <div class="bar-value">120€</div>
                        </div>
                        <div class="bar-container">
                            <div class="bar" data-height="35"></div>
                            <div class="bar-value">350€</div>
                        </div>
                        <div class="bar-container">
                            <div class="bar" data-height="60"></div>
                            <div class="bar-value">600€</div>
                        </div>
                        <div class="bar-container">
                            <div class="bar" data-height="45"></div>
                            <div class="bar-value">450€</div>
                        </div>
                        <div class="bar-container">
                            <div class="bar" data-height="80"></div>
                            <div class="bar-value">800€</div>
                        </div>
                        <div class="bar-container">
                            <div class="bar" data-height="70"></div>
                            <div class="bar-value">700€</div>
                        </div>
                        
                        <div class="x-axis">
                            <span>Lun</span>
                            <span>Mar</span>
                            <span>Mer</span>
                            <span>Jeu</span>
                            <span>Ven</span>
                            <span>Sam</span>
                        </div>
                    </div>
                </div>
                
                <div class="chart-card">
                    <div class="chart-header">
                        <h3>Répartition par catégorie</h3>
                        <select id="categoryChartPeriod">
                            <option value="month">Ce mois</option>
                            <option value="year">Cette année</option>
                        </select>
                    </div>
                    <div id="categoryChart" class="category-chart">
                        <div class="pie">
                            <div class="segment"></div>
                            <div class="segment"></div>
                            <div class="segment"></div>
                            <div class="segment"></div>
                        </div>
                    </div>
                    <div class="category-legend">
                        <div class="legend-item">
                            <div class="legend-color"></div>
                            <span>Électronique (40%)</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-color"></div>
                            <span>Gaming (30%)</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-color"></div>
                            <span>Hardware (20%)</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-color"></div>
                            <span>Accessoires (10%)</span>
                        </div>
                    </div>
                </div>
            </section>
            
            <!-- Gestion des produits -->
            <section id="products" class="product-management">
                <div class="section-header">
                    <h2>Gérer les produits</h2>
                    <button id="showAddForm" class="btn-add"><i class="fas fa-plus"></i> Ajouter un produit</button>
                </div>
                
                <div id="addProductForm" class="add-product-form" style="display: none;">
                    <h3>Ajouter un nouveau produit</h3>
                    <form action="admin.php" method="POST" enctype="multipart/form-data">
                        <div class="form-group">
                            <label for="product_name">Nom du produit</label>
                            <input type="text" id="product_name" name="product_name" required>
                        </div>
                        <div class="form-group">
                            <label for="product_description">Description</label>
                            <textarea id="product_description" name="product_description" rows="4" required></textarea>
                        </div>
                        <div class="form-group">
                            <label for="product_price">Prix (€)</label>
                            <input type="number" id="product_price" name="product_price" step="0.01" required>
                        </div>
                        <div class="form-group">
                            <label for="product_category">Catégorie</label>
                            <select id="product_category" name="product_category" required>
                                <option value="Électronique">Électronique</option>
                                <option value="Gaming">Gaming</option>
                                <option value="Hardware">Hardware</option>
                                <option value="Accessoires">Accessoires</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="product_image">Image du produit</label>
                            <input type="file" id="product_image" name="product_image">
                        </div>
                        
                        <!-- Section de promotion -->
                        <div class="form-group promotion-section">
                            <div class="promotion-title">
                                <i class="fas fa-tag"></i>
                                <h4>Promotion</h4>
                            </div>
                            <div class="checkbox-container">
                                <input type="checkbox" id="has_promotion" name="has_promotion">
                                <label for="has_promotion">Appliquer une réduction</label>
                            </div>
                            <div class="discount-field">
                                <label for="discount_percent">Réduction:</label>
                                <input type="number" id="discount_percent" name="discount_percent" min="0" max="100" value="0">
                                <span class="percent-symbol">%</span>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="button" id="cancelAdd" class="btn-cancel">Annuler</button>
                            <button type="submit" name="add_product" class="btn-submit">Ajouter le produit</button>
                        </div>
                    </form>
                </div>
                
                
                
                
            </section>
            
            <!-- Section d'activité récente -->
            <section class="recent-activity">
                <div class="activity-header">
                    <h3>Activité récente</h3>
                    <button class="btn-refresh"><i class="fas fa-sync-alt"></i> Actualiser</button>
                </div>
                <div class="activity-list">
                    <div class="activity-item">
                        <div class="activity-icon add">
                            <i class="fas fa-plus"></i>
                        </div>
                        <div class="activity-content">
                            <div class="activity-title">Nouveau produit ajouté: "Manette PS5 DualSense"</div>
                            <div class="activity-time"><i class="far fa-clock"></i> Aujourd'hui, 14:32</div>
                        </div>
                    </div>
                    <div class="activity-item">
                        <div class="activity-icon edit">
                            <i class="fas fa-edit"></i>
                        </div>
                        <div class="activity-content">
                            <div class="activity-title">Produit modifié: "Clavier mécanique RGB"</div>
                            <div class="activity-time"><i class="far fa-clock"></i> Aujourd'hui, 11:15</div>
                        </div>
                    </div>
                    <div class="activity-item">
                        <div class="activity-icon login">
                            <i class="fas fa-sign-in-alt"></i>
                        </div>
                        <div class="activity-content">
                            <div class="activity-title">Nouvelle connexion admin</div>
                            <div class="activity-time"><i class="far fa-clock"></i> Aujourd'hui, 09:45</div>
                        </div>
                    </div>
                    <div class="activity-item">
                        <div class="activity-icon delete">
                            <i class="fas fa-trash"></i>
                        </div>
                        <div class="activity-content">
                            <div class="activity-title">Produit supprimé: "Ancien modèle de souris"</div>
                            <div class="activity-time"><i class="far fa-clock"></i> Hier, 16:20</div>
                        </div>
                    </div>
                </div>
            </section>
        </main>
    </div>
    
    <!-- Modal de confirmation de suppression -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Confirmer la suppression</h3>
                <button onclick="closeModal()" class="close-modal">&times;</button>
            </div>
            <div class="modal-body">
                <p>Êtes-vous sûr de vouloir supprimer le produit <strong id="deleteProductName"></strong> ?</p>
                <p>Cette action est irréversible.</p>
            </div>
            <div class="modal-footer">
                <button onclick="closeModal()" class="modal-btn modal-btn-cancel">Annuler</button>
                <button id="confirmDelete" onclick="deleteProduct(this.getAttribute('data-id'))" class="modal-btn modal-btn-confirm">Supprimer</button>
            </div>
        </div>
    </div>
    
    <script src="admin.js"></script>
</body>
</html>