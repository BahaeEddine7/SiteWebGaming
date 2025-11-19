<?php
session_start();
require_once "config.php";

// Vérifier si le panier existe et n'est pas vide
if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    header("Location: panier.php");
    exit();
}

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION["user_id"])) {
    header("Location: Connexion.php");
    exit();
}

$user_id = $_SESSION["user_id"];

// Calculer le total du panier
$total = 0;
$item_count = 0;
foreach ($_SESSION['cart'] as $item) {
    $total += $item['price'] * $item['quantity'];
    $item_count += $item['quantity'];
}

// Appliquer les frais de livraison
$shipping = $total >= 60 ? 0 : 4.99;
$final_total = $total + $shipping;

// Traitement du formulaire
$message = "";
$success = false;

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["complete_order"])) {
    // Récupérer les données du formulaire
    $first_name = isset($_POST["first_name"]) ? $_POST["first_name"] : "";
    $last_name = isset($_POST["last_name"]) ? $_POST["last_name"] : "";
    $email = isset($_POST["email"]) ? $_POST["email"] : "";
    $address = isset($_POST["address"]) ? $_POST["address"] : "";
    $postal_code = isset($_POST["postal_code"]) ? $_POST["postal_code"] : "";
    $city = isset($_POST["city"]) ? $_POST["city"] : "";
    $country = isset($_POST["country"]) ? $_POST["country"] : "";
    $phone = isset($_POST["phone"]) ? $_POST["phone"] : "";
    
    // Construire l'adresse complète
    $shipping_address = $first_name . " " . $last_name . ", " . $address . ", " . $postal_code . " " . $city . ", " . $country;
    
    // Obtenons d'abord la structure exacte de la table orders
    $table_info = $conn->query("DESCRIBE orders");
    $columns = [];
    while ($row = $table_info->fetch_assoc()) {
        $columns[] = $row['Field'];
    }
    
    // Déterminer les colonnes disponibles
    $has_order_date = in_array('order_date', $columns);
    $has_created_at = in_array('created_at', $columns);
    
    // Préparer la requête en fonction des colonnes disponibles
    if ($has_order_date) {
        $insert_order = $conn->prepare("INSERT INTO orders (user_id, order_date, total_amount, shipping_address, status) VALUES (?, NOW(), ?, ?, 'en attente')");
        $insert_order->bind_param("ids", $user_id, $final_total, $shipping_address);
    } elseif ($has_created_at) {
        $insert_order = $conn->prepare("INSERT INTO orders (user_id, created_at, total_amount, shipping_address, status) VALUES (?, NOW(), ?, ?, 'en attente')");
        $insert_order->bind_param("ids", $user_id, $final_total, $shipping_address);
    } else {
        // Si aucune colonne de date n'est présente, utilisez une requête simplifiée
        $insert_order = $conn->prepare("INSERT INTO orders (user_id, total_amount, shipping_address, status) VALUES (?, ?, ?, 'en attente')");
        $insert_order->bind_param("ids", $user_id, $final_total, $shipping_address);
    }
    
    if ($insert_order->execute()) {
        $order_id = $conn->insert_id; // Récupérer l'ID de la commande créée
        
        // Insérer les détails des produits dans order_items
        $insert_items = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
        
        foreach ($_SESSION['cart'] as $item) {
            $product_id = $item['id'];
            $quantity = $item['quantity'];
            $price = $item['price'];
            
            $insert_items->bind_param("iiid", $order_id, $product_id, $quantity, $price);
            $insert_items->execute();
        }
        
        // Vider le panier après commande réussie
        $_SESSION['cart'] = [];
        
        // Rediriger vers la page de confirmation
        header("Location: confirmation.php?order_id=" . $order_id);
        exit();
    } else {
        $message = "Erreur lors de l'enregistrement de la commande: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gaming Universe - Finalisation de la commande</title>
    <link href="checkout.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <!-- Particles -->
    <div class="particles" id="particles"></div>

    <div class="checkout-container">
        <div class="checkout-sidebar">
            <h1 id="side-title">Finalisation<br>de votre<br>commande</h1>
            <p id="side-text">Encore quelques étapes avant de recevoir vos produits gaming préférés.</p>
            <button class="back-btn" id="back-to-cart">Retour au panier</button>
        </div>
        
        <div class="checkout-content">
            <h2>FINALISATION</h2>
            
            <div class="checkout-steps">
                <div class="step active">
                    <div class="step-number">1</div>
                    <div class="step-text">Livraison</div>
                </div>
                <div class="step-line"></div>
                <div class="step">
                    <div class="step-number">2</div>
                    <div class="step-text">Paiement</div>
                </div>
                <div class="step-line"></div>
                <div class="step">
                    <div class="step-number">3</div>
                    <div class="step-text">Confirmation</div>
                </div>
            </div>
            
            <form method="POST" class="checkout-form">
                <!-- Section 1: Adresse de livraison -->
                <div class="form-section active" id="shipping-section">
                    <h3>Adresse de livraison</h3>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="first-name">Prénom</label>
                            <input type="text" id="first-name" name="first_name" required>
                        </div>
                        <div class="form-group">
                            <label for="last-name">Nom</label>
                            <input type="text" id="last-name" name="last_name" required>
                        </div>
                        <div class="form-group full-width">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" required>
                        </div>
                        <div class="form-group full-width">
                            <label for="address">Adresse</label>
                            <input type="text" id="address" name="address" required>
                        </div>
                        <div class="form-group">
                            <label for="postal-code">Code Postal</label>
                            <input type="text" id="postal-code" name="postal_code" required>
                        </div>
                        <div class="form-group">
                            <label for="city">Ville</label>
                            <input type="text" id="city" name="city" required>
                        </div>
                        <div class="form-group">
                            <label for="country">Pays</label>
                            <select id="country" name="country" required>
                                <option value="">Sélectionnez un pays</option>
                                <option value="FR">France</option>
                                <option value="BE">Belgique</option>
                                <option value="CH">Suisse</option>
                                <option value="LU">Luxembourg</option>
                                <option value="CA">Canada</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="phone">Téléphone</label>
                            <input type="tel" id="phone" name="phone" required>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="button" class="next-btn" data-next="payment-section">Continuer vers le paiement</button>
                    </div>
                </div>
                
                <!-- Section 2: Méthode de paiement -->
                <div class="form-section" id="payment-section">
                    <h3>Méthode de paiement</h3>
                    
                    <div class="payment-methods">
                        <div class="payment-method active">
                            <input type="radio" id="credit-card" name="payment_method" value="credit-card" checked>
                            <label for="credit-card">
                                <i class="fas fa-credit-card"></i>
                                Carte de crédit
                            </label>
                        </div>
                        <div class="payment-method">
                            <input type="radio" id="paypal" name="payment_method" value="paypal">
                            <label for="paypal">
                                <i class="fab fa-paypal"></i>
                                PayPal
                            </label>
                        </div>
                        <div class="payment-method">
                            <input type="radio" id="apple-pay" name="payment_method" value="apple-pay">
                            <label for="apple-pay">
                                <i class="fab fa-apple-pay"></i>
                                Apple Pay
                            </label>
                        </div>
                    </div>
                    
                    <div class="credit-card-form">
                        <div class="form-grid">
                            <div class="form-group full-width">
                                <label for="card-number">Numéro de carte</label>
                                <div class="card-input-wrapper">
                                    <input type="text" id="card-number" name="card_number" placeholder="1234 5678 9012 3456" required>
                                    <div class="card-icons">
                                        <i class="fab fa-cc-visa"></i>
                                        <i class="fab fa-cc-mastercard"></i>
                                        <i class="fab fa-cc-amex"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="card-name">Nom sur la carte</label>
                                <input type="text" id="card-name" name="card_name" required>
                            </div>
                            <div class="form-group">
                                <label for="expiration">Date d'expiration</label>
                                <input type="text" id="expiration" name="expiration" placeholder="MM/AA" required>
                            </div>
                            <div class="form-group">
                                <label for="cvv">CVV</label>
                                <input type="text" id="cvv" name="cvv" placeholder="123" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="button" class="back-btn" data-back="shipping-section">Retour</button>
                        <button type="button" class="next-btn" data-next="review-section">Vérifier la commande</button>
                    </div>
                </div>
                
                <!-- Section 3: Vérification de la commande -->
                <div class="form-section" id="review-section">
                    <h3>Vérification de la commande</h3>
                    
                    <div class="order-summary">
                        <h4>Récapitulatif de la commande</h4>
                        
                        <div class="summary-items">
                            <?php foreach ($_SESSION['cart'] as $item): ?>
                                <div class="summary-item">
                                    <div class="item-info">
                                        <span class="item-name"><?php echo $item['name']; ?></span>
                                        <span class="item-qty">x<?php echo $item['quantity']; ?></span>
                                    </div>
                                    <div class="item-price"><?php echo number_format($item['price'] * $item['quantity'], 2); ?> €</div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="summary-totals">
                            <div class="total-row">
                                <span>Sous-total (<?php echo $item_count; ?> articles):</span>
                                <span><?php echo number_format($total, 2); ?> €</span>
                            </div>
                            <div class="total-row">
                                <span>Livraison:</span>
                                <span><?php echo $shipping == 0 ? 'Gratuite' : number_format($shipping, 2) . ' €'; ?></span>
                            </div>
                            <div class="total-row grand-total">
                                <span>Total:</span>
                                <span><?php echo number_format($final_total, 2); ?> €</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="terms-conditions">
                        <label>
                            <input type="checkbox" name="terms" required>
                            J'accepte les <a href="terms.php" target="_blank">conditions générales de vente</a> et la <a href="privacy.php" target="_blank">politique de confidentialité</a>
                        </label>
                    </div>
                    
                    <div class="form-actions">
                        <button type="button" class="back-btn" data-back="payment-section">Retour</button>
                        <button type="submit" name="complete_order" class="complete-btn">Confirmer la commande</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script src="checkout.js"></script>
</body>
</html>