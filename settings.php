<?php
// Fichier: settings.php - Page de paramètres du site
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

// Définir les paramètres par défaut (si pas encore en base de données)
$default_settings = [
    'site_title' => 'GamingUniverse',
    'site_description' => 'Votre boutique gaming en ligne',
    'contact_email' => 'contact@gaminguniverseboutique.com',
    'items_per_page' => 12,
    'allow_reviews' => 'yes',
    'maintenance_mode' => 'no',
    'currency' => 'EUR',
    'tax_rate' => 20.0,
    'shipping_cost' => 5.99,
    'free_shipping_threshold' => 50.0,
    'social_facebook' => 'https://facebook.com/gaminguniverseboutique',
    'social_twitter' => 'https://twitter.com/gaminguniverseboutique',
    'social_instagram' => 'https://instagram.com/gaminguniverseboutique',
    'payment_methods' => 'paypal,card',
    'footer_text' => '© ' . date('Y') . ' GamingUniverse. Tous droits réservés.'
];

// Créer la table des paramètres si elle n'existe pas
$create_table = "CREATE TABLE IF NOT EXISTS settings (
    `key` VARCHAR(255) PRIMARY KEY,
    `value` TEXT NOT NULL
)";
$conn->query($create_table);

// Récupérer tous les paramètres existants
$settings = [];
$get_settings = $conn->query("SELECT `key`, `value` FROM settings");
if ($get_settings && $get_settings->num_rows > 0) {
    while ($row = $get_settings->fetch_assoc()) {
        $settings[$row['key']] = $row['value'];
    }
}

// Ajouter les paramètres par défaut s'ils n'existent pas
foreach ($default_settings as $key => $value) {
    if (!isset($settings[$key])) {
        $insert = $conn->prepare("INSERT INTO settings (`key`, `value`) VALUES (?, ?)");
        $insert->bind_param("ss", $key, $value);
        $insert->execute();
        $settings[$key] = $value;
    }
}

// Traitement des mises à jour de paramètres
$message = "";
$messageType = "info";

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_settings'])) {
    // Mise à jour des paramètres généraux
    foreach ($_POST as $key => $value) {
        if ($key !== 'update_settings') {
            $value = trim($value);
            
            // Mise à jour de la base de données
            $update = $conn->prepare("UPDATE settings SET `value` = ? WHERE `key` = ?");
            $update->bind_param("ss", $value, $key);
            
            if ($update->execute()) {
                $settings[$key] = $value;
            }
        }
    }
    
    $message = "Paramètres mis à jour avec succès!";
    $messageType = "success";
}

// Traitement du backup de la base de données
if (isset($_POST['backup_database'])) {
    // Créer le répertoire de backups s'il n'existe pas
    if (!file_exists('backups')) {
        mkdir('backups', 0777, true);
    }
    
    // Nom du fichier de backup avec la date et heure
    $backup_file = 'backups/backup_' . date('Y-m-d_H-i-s') . '.sql';
    
    // Commande pour le backup (ajustez selon votre configuration)
    $command = "mysqldump -u " . DB_USERNAME . " -p" . DB_PASSWORD . " " . DB_NAME . " > " . $backup_file;
    
    // Exécution de la commande (Note: dans un environnement de production, utilisez des méthodes plus sécurisées)
    system($command, $result);
    
    if ($result === 0) {
        $message = "Sauvegarde de la base de données créée avec succès: " . $backup_file;
        $messageType = "success";
    } else {
        $message = "Erreur lors de la sauvegarde de la base de données.";
        $messageType = "error";
    }
}

// Traitement du nettoyage des fichiers temporaires
if (isset($_POST['clear_temp'])) {
    $count = 0;
    
    // Supprimer les fichiers temporaires plus vieux que 7 jours
    $temp_dir = 'uploads/temp/';
    if (file_exists($temp_dir)) {
        $files = glob($temp_dir . '*');
        foreach ($files as $file) {
            if (is_file($file) && (time() - filemtime($file) > 7 * 24 * 3600)) {
                unlink($file);
                $count++;
            }
        }
    }
    
    $message = $count . " fichier(s) temporaire(s) supprimé(s) avec succès!";
    $messageType = "success";
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paramètres - GamingUniverse</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="admin.css">
    <style>
        /* Styles spécifiques à la page des paramètres */
        .settings-container {
            display: flex;
            flex-wrap: wrap;
            gap: 2rem;
        }
        
        .settings-sidebar {
            flex: 0 0 220px;
            position: sticky;
            top: 2rem;
            align-self: flex-start;
        }
        
        .settings-content {
            flex: 1;
            min-width: 300px;
        }
        
        .settings-nav {
            background-color: rgba(30, 30, 30, 0.7);
            border-radius: 10px;
            overflow: hidden;
        }
        
        .settings-nav-item {
            padding: 1rem 1.5rem;
            cursor: pointer;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
            display: flex;
            align-items: center;
            gap: 0.8rem;
            font-weight: 500;
        }
        
        .settings-nav-item:hover {
            background-color: rgba(255, 0, 0, 0.1);
            border-left-color: rgba(255, 0, 0, 0.5);
        }
        
        .settings-nav-item.active {
            background-color: rgba(255, 0, 0, 0.2);
            border-left-color: #ff0000;
        }
        
        .settings-nav-item i {
            color: #ff0000;
            width: 20px;
            text-align: center;
        }
        
        .settings-panel {
            background-color: rgba(30, 30, 30, 0.7);
            border-radius: 10px;
            padding: 2rem;
            display: none;
        }
        
        .settings-panel.active {
            display: block;
            animation: fadeIn 0.5s ease;
        }
        
        .settings-panel h3 {
            margin-bottom: 1.5rem;
            font-size: 1.3rem;
            color: #ffffff;
            border-bottom: 1px solid rgba(255, 0, 0, 0.3);
            padding-bottom: 0.8rem;
        }
        
        .settings-group {
            margin-bottom: 2rem;
        }
        
        .settings-group h4 {
            font-size: 1.1rem;
            color: #cccccc;
            margin-bottom: 1rem;
        }
        
        .form-row {
            display: flex;
            flex-wrap: wrap;
            margin-bottom: 1rem;
            align-items: center;
        }
        
        .form-label {
            flex: 0 0 200px;
            font-weight: 500;
            margin-bottom: 0.5rem;
        }
        
        .form-input {
            flex: 1;
            min-width: 250px;
        }
        
        .form-input input[type="text"],
        .form-input input[type="email"],
        .form-input input[type="number"],
        .form-input input[type="url"],
        .form-input select,
        .form-input textarea {
            width: 100%;
            padding: 0.7rem 1rem;
            border-radius: 5px;
            border: 1px solid rgba(255, 0, 0, 0.3);
            background-color: rgba(20, 20, 20, 0.8);
            color: #ffffff;
            transition: all 0.3s ease;
        }
        
        .form-input input:focus,
        .form-input select:focus,
        .form-input textarea:focus {
            outline: none;
            border-color: #ff0000;
            box-shadow: 0 0 10px rgba(255, 0, 0, 0.3);
        }
        
        .form-input select {
            appearance: none;
            background-image: url('data:image/svg+xml;utf8,<svg fill="%23ffffff" height="24" viewBox="0 0 24 24" width="24" xmlns="http://www.w3.org/2000/svg"><path d="M7 10l5 5 5-5z"/></svg>');
            background-repeat: no-repeat;
            background-position: right 0.7rem center;
            padding-right: 2.5rem;
        }
        
        .form-input textarea {
            min-height: 100px;
            resize: vertical;
        }
        
        .radio-group {
            display: flex;
            gap: 1.5rem;
        }
        
        .radio-option {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .form-hint {
            font-size: 0.8rem;
            color: #aaaaaa;
            margin-top: 0.3rem;
            font-style: italic;
        }
        
        .settings-actions {
            margin-top: 2rem;
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
        }
        
        .system-status {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .status-item {
            background-color: rgba(20, 20, 20, 0.5);
            border-radius: 8px;
            padding: 1rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .status-label {
            font-size: 0.9rem;
            color: #cccccc;
            margin-bottom: 0.5rem;
        }
        
        .status-value {
            font-size: 1.2rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .status-good {
            color: #28a745;
        }
        
        .status-warning {
            color: #ffc107;
        }
        
        .status-danger {
            color: #dc3545;
        }
        
        .maintenance-alert {
            background-color: rgba(220, 53, 69, 0.2);
            color: #dc3545;
            padding: 1rem;
            border-radius: 5px;
            margin: 1rem 0;
            display: flex;
            align-items: center;
            gap: 1rem;
            border: 1px solid rgba(220, 53, 69, 0.5);
        }
        
        .backup-list {
            max-height: 300px;
            overflow-y: auto;
            background-color: rgba(20, 20, 20, 0.5);
            border-radius: 5px;
            margin: 1rem 0;
            padding: 0.5rem;
        }
        
        .backup-file {
            padding: 0.8rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .backup-file:last-child {
            border-bottom: none;
        }
        
        .backup-actions {
            display: flex;
            gap: 0.5rem;
        }
        
        @media (max-width: 992px) {
            .settings-container {
                flex-direction: column;
            }
            
            .settings-sidebar {
                flex: none;
                width: 100%;
                position: static;
                margin-bottom: 1rem;
            }
            
            .settings-nav {
                display: flex;
                flex-wrap: wrap;
            }
            
            .settings-nav-item {
                flex: 1;
                min-width: 120px;
                text-align: center;
                justify-content: center;
                padding: 0.8rem;
                border-left: none;
                border-bottom: 3px solid transparent;
            }
            
            .settings-nav-item.active {
                border-left-color: transparent;
                border-bottom-color: #ff0000;
            }
            
            .form-row {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .form-label {
                flex: none;
                width: 100%;
                margin-bottom: 0.5rem;
            }
            
            .form-input {
                flex: none;
                width: 100%;
            }
        }
        
    </style>
</head>
<body>
    <div class="admin-container">
        <nav class="sidebar">
            <div class="logo">
                <h2>GamingUniverse</h2>
                <p>Administration</p>
            </div>
            <ul>
                <li><a href="admin.php#dashboard"><i class="fas fa-tachometer-alt"></i> Tableau de bord</a></li>
                <li><a href="products.php"><i class="fas fa-box"></i> Produits</a></li>
                <li><a href="orders.php"><i class="fas fa-shopping-cart"></i> Commandes</a></li>
                <li><a href="users.php"><i class="fas fa-users"></i> Utilisateurs</a></li>
                <li class="active"><a href="settings.php"><i class="fas fa-cog"></i> Paramètres</a></li>
                <li><a href="Acceuil.php"><i class="fas fa-home"></i> Retour au site</a></li>
                <li><a href="connexion.php"><i class="fas fa-sign-out-alt"></i> Déconnexion</a></li>
            </ul>
        </nav>
        
        <main class="content">
            <header>
                <h1>Paramètres du site</h1>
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
            
            <?php if (isset($settings['maintenance_mode']) && $settings['maintenance_mode'] === 'yes'): ?>
                <div class="maintenance-alert">
                    <i class="fas fa-exclamation-triangle"></i>
                    <div>
                        <strong>Mode maintenance actif!</strong>
                        <p>Le site est actuellement en mode maintenance et n'est pas accessible aux visiteurs.</p>
                    </div>
                </div>
            <?php endif; ?>
            
            <div class="settings-container">
                <aside class="settings-sidebar">
                    <nav class="settings-nav">
                        <!-- <div class="settings-nav-item active" data-target="general">
                            <i class="fas fa-sliders-h"></i> Général
                        </div>
                        <div class="settings-nav-item" data-target="shop">
                            <i class="fas fa-store"></i> Boutique
                        </div>
                        <div class="settings-nav-item" data-target="payment">
                            <i class="fas fa-credit-card"></i> Paiement
                        </div> -->
                        <div class="settings-nav-item" data-target="social">
                            <i class="fas fa-share-alt"></i> Réseaux sociaux
                        </div>
                        <div class="settings-nav-item" data-target="maintenance">
                            <i class="fas fa-tools"></i> Maintenance
                        </div>
                        <div class="settings-nav-item" data-target="system">
                            <i class="fas fa-server"></i> Système
                        </div>
                    </nav>
                </aside>
                
                <div class="settings-content">
                    <!-- Paramètres généraux
                    <form method="POST" action="settings.php">
                        <div class="settings-panel active" id="general-panel">
                            <h3>Paramètres généraux</h3>
                            
                            <div class="settings-group">
                                <h4>Informations du site</h4>
                                
                                <div class="form-row">
                                    <div class="form-label">Titre du site</div>
                                    <div class="form-input">
                                        <input type="text" name="site_title" value="<?php echo htmlspecialchars($settings['site_title']); ?>" required>
                                    </div>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-label">Description</div>
                                    <div class="form-input">
                                        <textarea name="site_description"><?php echo htmlspecialchars($settings['site_description']); ?></textarea>
                                        <div class="form-hint">Courte description utilisée pour le SEO et les partages sociaux</div>
                                    </div>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-label">Email de contact</div>
                                    <div class="form-input">
                                        <input type="email" name="contact_email" value="<?php echo htmlspecialchars($settings['contact_email']); ?>" required>
                                    </div>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-label">Texte du pied de page</div>
                                    <div class="form-input">
                                        <input type="text" name="footer_text" value="<?php echo htmlspecialchars($settings['footer_text']); ?>">
                                    </div>
                                </div>
                            </div>
                        </div> -->
                        
                        <!-- Paramètres de boutique -->
                        <!-- <div class="settings-panel" id="shop-panel">
                            <h3>Paramètres de la boutique</h3>
                            
                            <div class="settings-group">
                                <h4>Affichage & Produits</h4>
                                
                                <div class="form-row">
                                    <div class="form-label">Produits par page</div>
                                    <div class="form-input">
                                        <input type="number" name="items_per_page" value="<?php echo htmlspecialchars($settings['items_per_page']); ?>" min="1" max="100" required>
                                    </div>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-label">Autoriser les avis</div>
                                    <div class="form-input">
                                        <div class="radio-group">
                                            <div class="radio-option">
                                                <input type="radio" id="reviews-yes" name="allow_reviews" value="yes" <?php echo $settings['allow_reviews'] === 'yes' ? 'checked' : ''; ?>>
                                                <label for="reviews-yes">Oui</label>
                                            </div>
                                            <div class="radio-option">
                                                <input type="radio" id="reviews-no" name="allow_reviews" value="no" <?php echo $settings['allow_reviews'] === 'no' ? 'checked' : ''; ?>>
                                                <label for="reviews-no">Non</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="settings-group">
                                <h4>Prix & Taxes</h4>
                                
                                <div class="form-row">
                                    <div class="form-label">Devise</div>
                                    <div class="form-input">
                                        <select name="currency">
                                            <option value="EUR" <?php echo $settings['currency'] === 'EUR' ? 'selected' : ''; ?>>Euro (€)</option>
                                            <option value="USD" <?php echo $settings['currency'] === 'USD' ? 'selected' : ''; ?>>Dollar américain ($)</option>
                                            <option value="GBP" <?php echo $settings['currency'] === 'GBP' ? 'selected' : ''; ?>>Livre sterling (£)</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-label">Taux de TVA (%)</div>
                                    <div class="form-input">
                                        <input type="number" name="tax_rate" value="<?php echo htmlspecialchars($settings['tax_rate']); ?>" step="0.01" min="0" max="100" required>
                                    </div>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-label">Frais de livraison (€)</div>
                                    <div class="form-input">
                                        <input type="number" name="shipping_cost" value="<?php echo htmlspecialchars($settings['shipping_cost']); ?>" step="0.01" min="0" required>
                                    </div>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-label">Livraison gratuite à partir de (€)</div>
                                    <div class="form-input">
                                        <input type="number" name="free_shipping_threshold" value="<?php echo htmlspecialchars($settings['free_shipping_threshold']); ?>" step="0.01" min="0" required>
                                        <div class="form-hint">Mettre 0 pour désactiver la livraison gratuite</div>
                                    </div>
                                </div>
                            </div>
                        </div> -->
                        
                        <!-- Paramètres de paiement -->
                        <!-- <div class="settings-panel" id="payment-panel">
                            <h3>Paramètres de paiement</h3>
                            
                            <div class="settings-group">
                                <h4>Méthodes de paiement</h4>
                                
                                <div class="form-row">
                                    <div class="form-label">Méthodes activées</div>
                                    <div class="form-input">
                                        <div class="checkbox-group">
                                            <div class="checkbox-option">
                                                <input type="checkbox" id="payment-paypal" name="payment_paypal" value="1" <?php echo strpos($settings['payment_methods'], 'paypal') !== false ? 'checked' : ''; ?>>
                                                <label for="payment-paypal">PayPal</label>
                                            </div>
                                            <div class="checkbox-option">
                                                <input type="checkbox" id="payment-card" name="payment_card" value="1" <?php echo strpos($settings['payment_methods'], 'card') !== false ? 'checked' : ''; ?>>
                                                <label for="payment-card">Carte bancaire</label>
                                            </div>
                                            <div class="checkbox-option">
                                                <input type="checkbox" id="payment-transfer" name="payment_transfer" value="1" <?php echo strpos($settings['payment_methods'], 'transfer') !== false ? 'checked' : ''; ?>>
                                                <label for="payment-transfer">Virement bancaire</label>
                                            </div>
                                        </div>
                                        <input type="hidden" name="payment_methods" id="payment_methods" value="<?php echo htmlspecialchars($settings['payment_methods']); ?>">
                                    </div>
                                </div> -->
                                
                                <!-- Ces sections seraient développées dans une version plus complète -->
                                <!-- <div class="settings-group">
                                    <h4>PayPal</h4>
                                    <div class="form-row">
                                        <div class="form-label">Mode</div>
                                        <div class="form-input">
                                            <div class="radio-group">
                                                <div class="radio-option">
                                                    <input type="radio" id="paypal-sandbox" name="paypal_mode" value="sandbox" checked>
                                                    <label for="paypal-sandbox">Bac à sable (test)</label>
                                                </div>
                                                <div class="radio-option">
                                                    <input type="radio" id="paypal-live" name="paypal_mode" value="live">
                                                    <label for="paypal-live">Production</label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="form-row">
                                        <div class="form-label">Client ID</div>
                                        <div class="form-input">
                                            <input type="text" name="paypal_client_id" placeholder="Votre PayPal Client ID">
                                        </div>
                                    </div>
                                    
                                    <div class="form-row">
                                        <div class="form-label">Secret</div>
                                        <div class="form-input">
                                            <input type="password" name="paypal_secret" placeholder="Votre PayPal Secret">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div> -->
                        
                        <!-- Paramètres des réseaux sociaux -->
                        <div class="settings-panel" id="social-panel">
                            <h3>Réseaux sociaux</h3>
                            
                            <div class="settings-group">
                                <h4>Liens de vos réseaux sociaux</h4>
                                
                                <div class="form-row">
                                    <div class="form-label"><i class="fab fa-facebook"></i> Facebook</div>
                                    <div class="form-input">
                                        <input type="url" name="social_facebook" value="<?php echo htmlspecialchars($settings['social_facebook']); ?>" placeholder="https://facebook.com/votrepage">
                                    </div>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-label"><i class="fab fa-twitter"></i> Twitter</div>
                                    <div class="form-input">
                                        <input type="url" name="social_twitter" value="<?php echo htmlspecialchars($settings['social_twitter']); ?>" placeholder="https://twitter.com/votrecompte">
                                    </div>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-label"><i class="fab fa-instagram"></i> Instagram</div>
                                    <div class="form-input">
                                        <input type="url" name="social_instagram" value="<?php echo htmlspecialchars($settings['social_instagram']); ?>" placeholder="https://instagram.com/votrecompte">
                                    </div>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-label"><i class="fab fa-youtube"></i> YouTube</div>
                                    <div class="form-input">
                                        <input type="url" name="social_youtube" value="<?php echo isset($settings['social_youtube']) ? htmlspecialchars($settings['social_youtube']) : ''; ?>" placeholder="https://youtube.com/c/votrechaine">
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Paramètres de maintenance -->
                        <div class="settings-panel" id="maintenance-panel">
                            <h3>Maintenance du site</h3>
                            
                            <div class="settings-group">
                                <h4>Mode maintenance</h4>
                                
                                <div class="form-row">
                                    <div class="form-label">Activer le mode maintenance</div>
                                    <div class="form-input">
                                        <div class="radio-group">
                                            <div class="radio-option">
                                                <input type="radio" id="maintenance-yes" name="maintenance_mode" value="yes" <?php echo $settings['maintenance_mode'] === 'yes' ? 'checked' : ''; ?>>
                                                <label for="maintenance-yes">Oui</label>
                                            </div>
                                            <div class="radio-option">
                                                <input type="radio" id="maintenance-no" name="maintenance_mode" value="no" <?php echo $settings['maintenance_mode'] === 'no' ? 'checked' : ''; ?>>
                                                <label for="maintenance-no">Non</label>
                                            </div>
                                        </div>
                                        <div class="form-hint">Le site affichera une page de maintenance aux visiteurs, seuls les administrateurs pourront se connecter.</div>
                                    </div>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-label">Message de maintenance</div>
                                    <div class="form-input">
                                        <textarea name="maintenance_message"><?php echo isset($settings['maintenance_message']) ? htmlspecialchars($settings['maintenance_message']) : 'Notre site est actuellement en maintenance. Merci de votre patience.'; ?></textarea>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="settings-group">
                                <h4>Sauvegarde de données</h4>
                                
                                <div class="form-row">
                                    <div class="form-label">Base de données</div>
                                    <div class="form-input">
                                        <form method="POST" action="settings.php" style="display: inline;">
                                            <button type="submit" name="backup_database" class="btn-standard"><i class="fas fa-database"></i> Sauvegarder maintenant</button>
                                        </form>
                                    </div>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-label">Fichiers temporaires</div>
                                    <div class="form-input">
                                        <form method="POST" action="settings.php" style="display: inline;">
                                            <button type="submit" name="clear_temp" class="btn-standard"><i class="fas fa-broom"></i> Nettoyer les fichiers temporaires</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Paramètres système -->
                        <div class="settings-panel" id="system-panel">
                            <h3>Informations système</h3>
                            
                            <div class="system-status">
                                <div class="status-item">
                                    <div class="status-label">PHP Version</div>
                                    <div class="status-value <?php echo version_compare(PHP_VERSION, '7.4.0', '>=') ? 'status-good' : 'status-warning'; ?>">
                                        <i class="fas <?php echo version_compare(PHP_VERSION, '7.4.0', '>=') ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                                        <?php echo PHP_VERSION; ?>
                                    </div>
                                </div>
                                
                                <div class="status-item">
                                    <div class="status-label">MySQL Version</div>
                                    <div class="status-value status-good">
                                        <i class="fas fa-check-circle"></i>
                                        <?php
                                            $mysqli_version = $conn->query("SELECT VERSION() as version")->fetch_assoc();
                                            echo $mysqli_version['version'];
                                        ?>
                                    </div>
                                </div>
                                
                                <div class="status-item">
                                    <div class="status-label">Server Software</div>
                                    <div class="status-value">
                                        <?php echo $_SERVER['SERVER_SOFTWARE']; ?>
                                    </div>
                                </div>
                                
                                <div class="status-item">
                                    <div class="status-label">Upload Max Size</div>
                                    <div class="status-value">
                                        <?php echo ini_get('upload_max_filesize'); ?>
                                    </div>
                                </div>
                                
                                <div class="status-item">
                                    <div class="status-label">Post Max Size</div>
                                    <div class="status-value">
                                        <?php echo ini_get('post_max_size'); ?>
                                    </div>
                                </div>
                                
                                <div class="status-item">
                                    <div class="status-label">Memory Limit</div>
                                    <div class="status-value">
                                        <?php echo ini_get('memory_limit'); ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="settings-group">
                                <h4>Dernières sauvegardes</h4>
                                <div class="backup-list">
                                    <?php
                                    $backup_dir = 'backups/';
                                    $backups = [];
                                    if (file_exists($backup_dir)) {
                                        $backups = glob($backup_dir . '*.sql');
                                        rsort($backups); // Trier par date, le plus récent en premier
                                    }
                                    
                                    if (!empty($backups)):
                                        foreach (array_slice($backups, 0, 5) as $backup):
                                            $size = filesize($backup);
                                            $date = date('d/m/Y H:i', filemtime($backup));
                                    ?>
                                    <div class="backup-file">
                                        <div>
                                            <strong><?php echo basename($backup); ?></strong>
                                            <div><?php echo $date; ?> - <?php echo number_format($size / 1024 / 1024, 2); ?> MB</div>
                                        </div>
                                        <div class="backup-actions">
                                            <a href="<?php echo $backup; ?>" download class="btn-standard"><i class="fas fa-download"></i></a>
                                        </div>
                                    </div>
                                    <?php
                                        endforeach;
                                    else:
                                    ?>
                                    <div class="no-data">Aucune sauvegarde disponible</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="settings-actions">
                            <button type="submit" name="update_settings" class="btn-submit">Enregistrer les modifications</button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
    
    <script>
    // Navigation entre les panneaux de paramètres
    document.querySelectorAll('.settings-nav-item').forEach(item => {
        item.addEventListener('click', function() {
            // Supprimer la classe active de tous les items et panneaux
            document.querySelectorAll('.settings-nav-item').forEach(i => i.classList.remove('active'));
            document.querySelectorAll('.settings-panel').forEach(panel => panel.classList.remove('active'));
            
            // Ajouter la classe active à l'item cliqué
            this.classList.add('active');
            
            // Afficher le panneau correspondant
            const targetId = this.getAttribute('data-target');
            document.getElementById(targetId + '-panel').classList.add('active');
        });
    });
    
    // Mise à jour du champ caché des méthodes de paiement avant l'envoi du formulaire
    document.querySelector('form').addEventListener('submit', function() {
        const methods = [];
        if (document.getElementById('payment-paypal').checked) methods.push('paypal');
        if (document.getElementById('payment-card').checked) methods.push('card');
        if (document.getElementById('payment-transfer').checked) methods.push('transfer');
        
        document.getElementById('payment_methods').value = methods.join(',');
    });
    
    // Faire disparaître les notifications après 4 secondes
    const notification = document.querySelector('.notification');
    if (notification) {
        setTimeout(function() {
            notification.style.opacity = '0';
            setTimeout(() => {
                notification.style.display = 'none';
            }, 500);
        }, 4000);
    }
    </script>
</body>
</html>