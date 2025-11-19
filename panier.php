<?php
session_start();
require_once "config.php";

// Initialiser le panier s'il n'existe pas
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Calculer le total du panier
$total = 0;
foreach ($_SESSION['cart'] as $item) {
    $total += $item['price'] * $item['quantity'];
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gaming Universe - Panier</title>
    <link href="panier.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
        
</head>
<body>
    <!-- Particles -->
    <div class="particles" id="particles"></div>

    <div class="cart-container">
        <div class="cart-sidebar">
            <h1 id="side-title">Votre Panier</h1>
            <p id="side-text">Découvrez nos offres exclusives et nos promotions du moment.</p>
            <button class="continue-btn" id="continue-shopping">Continuer vos achats</button>
        </div>
        
        <div class="cart-content">
            <h2>PANIER D'ACHAT</h2>
            <div class="cart-items">
                <?php if (empty($_SESSION['cart'])): ?>
                    <div class="empty-cart" style="text-align: center; padding: 40px 0;">
                        <i class="fas fa-shopping-cart" style="font-size: 80px; color: #666; margin-bottom: 20px;"></i>
                        <p style="font-size: 16px; color: #999; margin-bottom: 8px;">Votre panier est vide</p>
                        <p style="font-size: 14px; color: #777;">Ajoutez des produits pour continuer vos achats</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($_SESSION['cart'] as $item): ?>
                        <div class="cart-item" data-id="<?php echo $item['id']; ?>">
                            <div class="item-image">
                                <?php if (!empty($item['image'])): ?>
                                    <img src="<?php echo $item['image']; ?>" alt="<?php echo $item['name']; ?>">
                                <?php else: ?>
                                    <div class="item-placeholder"></div>
                                <?php endif; ?>
                            </div>
                            <div class="item-details">
                                <h3><?php echo $item['name']; ?></h3>
                                <p class="item-category"><?php echo $item['category']; ?></p>
                                <div class="item-options">
                                    <div class="quantity-control">
                                        <button class="qty-btn minus"><i class="fas fa-minus"></i></button>
                                        <input type="number" value="<?php echo $item['quantity']; ?>" min="1" class="qty-input">
                                        <button class="qty-btn plus"><i class="fas fa-plus"></i></button>
                                    </div>
                                    <button class="remove-btn"><i class="fas fa-trash"></i> Supprimer</button>
                                </div>
                            </div>
                            <div class="item-price">
                                <span class="price"><?php echo number_format($item['price'], 2); ?> €</span>
                                <span class="item-total"><?php echo number_format($item['price'] * $item['quantity'], 2); ?> €</span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <?php if (empty($_SESSION['cart'])): ?>
                <!-- Afficher le résumé du panier quand il est vide -->
                <div class="cart-summary">
                    <div class="coupon-section">
                        <input type="text" placeholder="Code promo" class="coupon-input">
                        <button class="apply-coupon">Appliquer</button>
                    </div>
                    
                    <div class="cart-totals">
                        <div class="total-row">
                            <span>Sous-total:</span>
                            <span>0.00 €</span>
                        </div>
                        <div class="total-row">
                            <span>Livraison:</span>
                            <span>Gratuite</span>
                        </div>
                        <div class="total-row grand-total">
                            <span>Total:</span>
                            <span>0.00 €</span>
                        </div>
                    </div>
                    

                    <a href="checkout.php">
                        <button class="checkout-btn" >PROCÉDER AU PAIEMENT</button>
                    </a> 
        
        
                    <div class="payment-options">
                        <p>Nous acceptons:</p>
                        <div class="payment-icons">
                            <i class="fab fa-cc-visa"></i>
                            <i class="fab fa-cc-mastercard"></i>
                            <i class="fab fa-cc-paypal"></i>
                            <i class="fab fa-cc-amex"></i>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <!-- Afficher le résumé du panier quand il contient des articles -->
                <div class="cart-summary">
                    <div class="coupon-section">
                        <input type="text" placeholder="Code promo" class="coupon-input">
                        <button class="apply-coupon">Appliquer</button>
                    </div>
                    
                    <div class="cart-totals">
                        <div class="total-row">
                            <span>Sous-total:</span>
                            <span><?php echo number_format($total, 2); ?> €</span>
                        </div>
                        <div class="total-row">
                            <span>Livraison:</span>
                            <span><?php echo $total >= 60 ? 'Gratuite' : '4.99 €'; ?></span>
                        </div>
                        <div class="total-row grand-total">
                            <span>Total:</span>
                            <span><?php echo number_format($total >= 60 ? $total : $total + 4.99, 2); ?> €</span>
                        </div>
                    </div>
                    
                    <form action="checkout.php" method="GET">
                        <button type="submit" class="checkout-btn">PROCÉDER AU PAIEMENT</button>
                    </form>                    
                    <div class="payment-options">
                        <p>Nous acceptons:</p>
                        <div class="payment-icons">
                            <i class="fab fa-cc-visa"></i>
                            <i class="fab fa-cc-mastercard"></i>
                            <i class="fab fa-cc-paypal"></i>
                            <i class="fab fa-cc-amex"></i>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="cart.js"></script>
    <script src="panier.js"></script>
</body>
</html>