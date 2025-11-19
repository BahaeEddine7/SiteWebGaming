// Fonctions pour la gestion du panier (à inclure dans toutes les pages)

// Fonction pour ajouter un produit au panier
function addToCart(productId, quantity = 1) {
    // Empêcher les clics multiples rapides
    const button = document.querySelector(`.add-to-cart[data-id="${productId}"]`);
    if (button) {
        if (button.hasAttribute('disabled')) {
            return; // Éviter les clics multiples
        }
        button.setAttribute('disabled', 'true');
        setTimeout(() => button.removeAttribute('disabled'), 1000);
    }

    // Appel AJAX pour ajouter au panier
    fetch('cart_handler.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=add&product_id=${productId}&quantity=${quantity}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Mettre à jour le compteur du panier
            updateCartCount(data.cart_count);
            
            // Afficher une notification
            showNotification('Produit ajouté au panier!');
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Erreur:', error);
        showNotification('Une erreur est survenue', 'error');
    });
}

// Fonction pour supprimer un produit du panier
function removeFromCart(productId) {
    fetch('cart_handler.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=remove&product_id=${productId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Mettre à jour le compteur du panier
            updateCartCount(data.cart_count);
            
            // Dans la page panier, recharger la page
            if (window.location.pathname.includes('panier.php')) {
                window.location.reload();
            } else {
                showNotification('Produit retiré du panier');
            }
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Erreur:', error);
        showNotification('Une erreur est survenue', 'error');
    });
}

// Fonction pour modifier la quantité d'un produit
function updateCartItemQuantity(productId, quantity) {
    fetch('cart_handler.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=update&product_id=${productId}&quantity=${quantity}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Mettre à jour le compteur du panier
            updateCartCount(data.cart_count);
            
            // Dans la page panier, recharger la page
            if (window.location.pathname.includes('panier.php')) {
                window.location.reload();
            }
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Erreur:', error);
        showNotification('Une erreur est survenue', 'error');
    });
}

// Fonction pour mettre à jour le compteur du panier dans l'interface
function updateCartCount(count) {
    const cartCountElement = document.querySelector('.cart-count');
    if (cartCountElement) {
        cartCountElement.textContent = count;
    }
}

// Fonction pour afficher une notification
function showNotification(message, type = 'success') {
    // Créer un élément de notification
    const notification = document.createElement('div');
    notification.className = 'notification ' + type;
    notification.textContent = message;
    
    // Styles pour la notification
    notification.style.position = 'fixed';
    notification.style.bottom = '20px';
    notification.style.right = '20px';
    notification.style.padding = '10px 20px';
    notification.style.borderRadius = '4px';
    notification.style.boxShadow = '0 2px 10px rgba(0,0,0,0.2)';
    notification.style.zIndex = '1000';
    notification.style.transition = 'opacity 0.5s';
    
    // Couleur selon le type
    if (type === 'success') {
        notification.style.backgroundColor = '#2ecc71';
        notification.style.color = 'white';
    } else if (type === 'error') {
        notification.style.backgroundColor = '#e74c3c';
        notification.style.color = 'white';
    }
    
    // Vérifier s'il existe déjà une notification et la supprimer
    const existingNotification = document.querySelector('.notification');
    if (existingNotification) {
        document.body.removeChild(existingNotification);
    }
    
    // Ajouter au DOM
    document.body.appendChild(notification);
    
    // Supprimer après 3 secondes
    setTimeout(() => {
        notification.style.opacity = '0';
        setTimeout(() => {
            if (document.body.contains(notification)) {
                document.body.removeChild(notification);
            }
        }, 500);
    }, 3000);
}

// Initialiser les compteurs du panier au chargement de la page
document.addEventListener('DOMContentLoaded', function() {
    // Charger le nombre d'articles dans le panier
    fetch('cart_handler.php')
    .then(response => response.json())
    .then(data => {
        // S'assurer que nous utilisons le bon compteur qui inclut toutes les quantités
        updateCartCount(data.count);
    })
    .catch(error => {
        console.error('Erreur:', error);
    });
    
    // Ajouter un gestionnaire d'événements aux boutons d'ajout au panier
    document.querySelectorAll('.add-to-cart').forEach(button => {
        button.addEventListener('click', function() {
            const productId = this.getAttribute('data-id');
            addToCart(productId);
        });
    });
});