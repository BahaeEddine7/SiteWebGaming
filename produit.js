// Fonctionnalité d'ajout au panier
document.querySelectorAll('.add-to-cart').forEach(button => {
    button.addEventListener('click', function() {
        const productId = this.getAttribute('data-id');
        addToCart(productId);
    });
});

function addToCart(productId) {
    // En situation réelle, ceci ferait une requête AJAX vers un fichier PHP
    // pour ajouter l'article au panier dans la session
    console.log(`Produit ${productId} ajouté au panier`);
    
    // Simuler l'ajout au panier
    const cartCount = document.querySelector('.cart-count');
    let currentCount = parseInt(cartCount.textContent);
    cartCount.textContent = currentCount + 1;
    
    // Afficher une notification
    showNotification(`Produit ajouté au panier !`);
}

function showNotification(message) {
    // Créer un élément de notification
    const notification = document.createElement('div');
    notification.className = 'notification';
    notification.textContent = message;
    
    // Ajouter au DOM
    document.body.appendChild(notification);
    
    // Supprimer après 3 secondes
    setTimeout(() => {
        notification.style.opacity = '0';
        setTimeout(() => {
            document.body.removeChild(notification);
        }, 500);
    }, 3000);
}