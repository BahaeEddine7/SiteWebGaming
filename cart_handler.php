<?php
session_start();
require_once "config.php";

// Initialiser le panier s'il n'existe pas
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Traiter les actions
if (isset($_POST['action'])) {
    $response = [
        'success' => false,
        'message' => 'Action non reconnue',
        'cart_count' => array_sum(array_column($_SESSION['cart'], 'quantity')) // Utiliser la somme des quantités
    ];

    // Ajouter un produit au panier
    if ($_POST['action'] == 'add') {
        if (isset($_POST['product_id'])) {
            $product_id = (int)$_POST['product_id'];
            $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
            
            // Vérifier si le produit existe
            $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
            $stmt->bind_param("i", $product_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $product = $result->fetch_assoc();
                
                // Calculer le prix avec la promotion si applicable
                $product_price = $product['price'];
                if (isset($product['is_promotion']) && $product['is_promotion'] == 1) {
                    $product_price = $product['price'] * (1 - ($product['discount'] / 100));
                }
                
                // Vérifier si le produit est déjà dans le panier
                $product_exists = false;
                foreach ($_SESSION['cart'] as $key => $item) {
                    if ($item['id'] == $product_id) {
                        $_SESSION['cart'][$key]['quantity'] += $quantity;
                        // Si besoin, mettre à jour le prix au cas où une promotion serait activée entre temps
                        $_SESSION['cart'][$key]['price'] = $product_price;
                        $product_exists = true;
                        break;
                    }
                }
                
                // Si le produit n'est pas dans le panier, l'ajouter
                if (!$product_exists) {
                    $_SESSION['cart'][] = [
                        'id' => $product['id'],
                        'name' => $product['name'],
                        'price' => $product_price, // Prix ajusté avec promotion
                        'image' => $product['image_url'],
                        'quantity' => $quantity,
                        'category' => $product['category']
                    ];
                }
                
                $response['success'] = true;
                $response['message'] = 'Produit ajouté au panier';
                $response['cart_count'] = array_sum(array_column($_SESSION['cart'], 'quantity'));
            } else {
                $response['message'] = 'Produit introuvable';
            }
        } else {
            $response['message'] = 'ID de produit manquant';
        }
    }
    
    // Supprimer un produit du panier
    else if ($_POST['action'] == 'remove') {
        if (isset($_POST['product_id'])) {
            $product_id = (int)$_POST['product_id'];
            
            // Créer un nouveau tableau sans l'élément à supprimer
            $new_cart = [];
            foreach ($_SESSION['cart'] as $item) {
                if ($item['id'] != $product_id) {
                    $new_cart[] = $item;
                }
            }
            
            // Remplacer le panier par le nouveau panier
            $_SESSION['cart'] = $new_cart;
            
            $response['success'] = true;
            $response['message'] = 'Produit supprimé du panier';
            $response['cart_count'] = array_sum(array_column($_SESSION['cart'], 'quantity'));
        } else {
            $response['message'] = 'ID de produit manquant';
        }
    }
    
    // Mettre à jour la quantité d'un produit
    else if ($_POST['action'] == 'update') {
        if (isset($_POST['product_id']) && isset($_POST['quantity'])) {
            $product_id = (int)$_POST['product_id'];
            $quantity = (int)$_POST['quantity'];
            
            if ($quantity > 0) {
                foreach ($_SESSION['cart'] as $key => $item) {
                    if ($item['id'] == $product_id) {
                        $_SESSION['cart'][$key]['quantity'] = $quantity;
                        break;
                    }
                }
                
                $response['success'] = true;
                $response['message'] = 'Quantité mise à jour';
                $response['cart_count'] = array_sum(array_column($_SESSION['cart'], 'quantity'));
            } else {
                $response['message'] = 'La quantité doit être supérieure à 0';
            }
        } else {
            $response['message'] = 'Informations manquantes';
        }
    }
    
    // Vider le panier
    else if ($_POST['action'] == 'clear') {
        $_SESSION['cart'] = [];
        $response['success'] = true;
        $response['message'] = 'Panier vidé';
        $response['cart_count'] = 0;
    }
    
    // Retourner la réponse en JSON
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Si c'est une requête GET, retourner le contenu du panier
if ($_SERVER['REQUEST_METHOD'] == 'GET') {
    $cart_data = [
        'items' => $_SESSION['cart'],
        'total' => 0,
        'count' => array_sum(array_column($_SESSION['cart'], 'quantity'))
    ];
    
    // Calculer le total
    foreach ($_SESSION['cart'] as $item) {
        $cart_data['total'] += $item['price'] * $item['quantity'];
    }
    
    header('Content-Type: application/json');
    echo json_encode($cart_data);
    exit;
}
?>
