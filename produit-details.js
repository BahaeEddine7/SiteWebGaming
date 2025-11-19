// Script pour la gestion des quantités
document.addEventListener('DOMContentLoaded', function() {
    const decreaseBtn = document.getElementById('decrease');
    const increaseBtn = document.getElementById('increase');
    const quantityInput = document.getElementById('quantity');
    
    decreaseBtn.addEventListener('click', function() {
        if (quantityInput.value > 1) {
            quantityInput.value = parseInt(quantityInput.value) - 1;
        }
    });
    
    increaseBtn.addEventListener('click', function() {
        if (quantityInput.value < 10) {
            quantityInput.value = parseInt(quantityInput.value) + 1;
        }
    });
    
    // Modifier le comportement du bouton d'ajout au panier pour inclure la quantité
    const addToCartBtn = document.querySelector('.add-to-cart-large');
    addToCartBtn.addEventListener('click', function() {
        const productId = this.dataset.id;
        const quantity = parseInt(quantityInput.value);
        
        // Vous pouvez appeler ici votre fonction d'ajout au panier existante
        addToCart(productId, quantity);
    });
    
    // Fonction d'ajout au panier (à adapter selon votre implémentation)
    function addToCart(productId, quantity) {
        // Exemple avec la création d'un événement pour être compatible avec votre code existant
        const event = new CustomEvent('addToCart', {
            detail: {
                productId: productId,
                quantity: quantity
            }
        });
        document.dispatchEvent(event);
        
        // Afficher une notification
        alert('Produit ajouté au panier ! Quantité: ' + quantity);
    }
});
