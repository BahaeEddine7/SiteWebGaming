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
    
    // Styles pour la notification
    notification.style.position = 'fixed';
    notification.style.bottom = '20px';
    notification.style.right = '20px';
    notification.style.backgroundColor = '#2ecc71';
    notification.style.color = 'white';
    notification.style.padding = '10px 20px';
    notification.style.borderRadius = '4px';
    notification.style.boxShadow = '0 2px 10px rgba(0,0,0,0.2)';
    notification.style.zIndex = '1000';
    notification.style.transition = 'opacity 0.5s';
    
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
document.addEventListener('DOMContentLoaded', function() {
    // Sélectionner le lien "Catégories" dans la barre de navigation
    const categoriesLink = document.querySelector('nav ul li a[href="categories.php"]');
    
    if (categoriesLink) {
        categoriesLink.addEventListener('click', function(e) {
            // Empêcher la navigation vers categories.php
            e.preventDefault();
            
            // Cibler directement le titre h2 "Nos catégories"
            const h2Title = Array.from(document.querySelectorAll('h2.section-title')).find(
                title => title.textContent.trim().toLowerCase().includes('catégories')
            );
            
            if (h2Title) {
                // Récupérer la position du titre par rapport au haut de la page
                const titlePosition = h2Title.getBoundingClientRect().top + window.pageYOffset;
                
                // Défiler avec un offset pour que le titre soit bien visible en haut
                window.scrollTo({
                    top: titlePosition - 200, // 100px d'espace au-dessus du titre
                    behavior: 'smooth'
                });
                
                console.log("Défilement vers le titre h2 'Nos catégories' avec offset");
            } else {
                console.error("Titre h2 avec 'catégories' non trouvé");
                
                // Approche de secours - chercher la section des catégories
                const categoriesSection = document.querySelector('section.categories');
                
                if (categoriesSection) {
                    const sectionPosition = categoriesSection.getBoundingClientRect().top + window.pageYOffset;
                    window.scrollTo({
                        top: sectionPosition - 100,
                        behavior: 'smooth'
                    });
                } else {
                    console.error("Section des catégories non trouvée");
                }
            }
        });
    } else {
        console.error("Lien des catégories non trouvé");
    }
});
