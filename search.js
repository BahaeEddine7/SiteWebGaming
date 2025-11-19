document.addEventListener('DOMContentLoaded', function() {
    // Éléments DOM
    const searchInput = document.getElementById('search-input');
    const searchButton = document.getElementById('search-button');
    const searchResults = document.getElementById('search-results');
    const resultsGrid = document.getElementById('results-grid');
    
    // Sections originales pour restauration
    const featuredSection = document.querySelector('.featured-products');
    const productSection = document.querySelector('.products');
    let originalFeaturedHTML = featuredSection ? featuredSection.innerHTML : '';
    let originalProductHTML = productSection ? productSection.innerHTML : '';
    let activeSection = null;
    
    // Fonction pour effectuer la recherche
    function performSearch() {
        const searchTerm = searchInput.value.trim();
        
        // Si le champ est vide, restaurer l'affichage original
        if (searchTerm === '') {
            if (featuredSection) featuredSection.innerHTML = originalFeaturedHTML;
            if (productSection) productSection.innerHTML = originalProductHTML;
            if (searchResults) searchResults.style.display = 'none';
            return;
        }
        
        // Faire une requête AJAX
        fetch('live_search.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `search=${encodeURIComponent(searchTerm)}`
        })
        .then(response => response.json())
        .then(products => {
            displaySearchResults(products);
        })
        .catch(error => {
            console.error('Erreur lors de la recherche:', error);
        });
    }
    
    // Fonction pour afficher les résultats de recherche
    function displaySearchResults(products) {
        // Déterminer la section active (page d'accueil ou page produits)
        activeSection = productSection ? productSection : featuredSection;
        
        // Afficher la section de résultats de recherche
        if (searchResults) {
            // Mettre à jour le titre
            const titleElement = searchResults.querySelector('.section-title');
            if (titleElement) {
                titleElement.textContent = products.length > 0 
                    ? `Résultats de recherche (${products.length})` 
                    : 'Aucun résultat trouvé';
            }
            
            // Mettre à jour la grille de résultats
            if (resultsGrid) {
                resultsGrid.innerHTML = '';
                
                if (products.length === 0) {
                    resultsGrid.innerHTML = '<div class="no-results">Aucun produit ne correspond à votre recherche.</div>';
                } else {
                    products.forEach(product => {
                        const productCard = document.createElement('div');
                        productCard.className = 'product-card';
                        
                        const imageUrl = product.image_url || '/api/placeholder/200/200';
                        
                        productCard.innerHTML = `
                            <div class="product-image">
                                <img src="${imageUrl}" alt="${product.name}">
                            </div>
                            <div class="product-info">
                                <h3 class="product-title">${product.name}</h3>
                                <p>${product.description.length > 80 ? product.description.substring(0, 80) + '...' : product.description}</p>
                                <div class="product-price">
                                    <span class="price">${parseFloat(product.price).toFixed(2)} €</span>
                                    <button class="add-to-cart" data-id="${product.id}">+</button>
                                </div>
                            </div>
                        `;
                        
                        resultsGrid.appendChild(productCard);
                    });
                    
                    // Réattacher les événements d'ajout au panier
                    attachCartEvents();
                }
                
                searchResults.style.display = 'block';
                
                // Faire défiler jusqu'aux résultats
                const h2Title = searchResults.querySelector('.section-title');

                if (h2Title) {
                    // Récupérer la position du titre par rapport au haut de la page
                    const titlePosition = h2Title.getBoundingClientRect().top + window.pageYOffset;
                    
                    // Défiler avec un offset pour que le titre soit bien visible mais pas tout en haut
                    window.scrollTo({
                        top: titlePosition - 200, // 200px d'espace au-dessus du titre
                        behavior: 'smooth'
                    });
                    
                    console.log("Défilement vers le titre des résultats de recherche avec offset");
                } else {
                    // Approche de secours - utiliser la section elle-même
                    const sectionPosition = searchResults.getBoundingClientRect().top + window.pageYOffset;
                    
                    window.scrollTo({
                        top: sectionPosition - 100,
                        behavior: 'smooth'
                    });
                    
                    console.log("Défilement vers la section des résultats (titre non trouvé)");
                }
            }
        }
    }
    
    // Fonction pour attacher les événements d'ajout au panier
    function attachCartEvents() {
        document.querySelectorAll('.add-to-cart').forEach(button => {
            button.addEventListener('click', function() {
                const productId = this.getAttribute('data-id');
                
                // Utiliser la fonction existante si disponible
                if (window.addToCart) {
                    window.addToCart(productId);
                } else {
                    // Implémentation par défaut
                    console.log('Ajout au panier:', productId);
                }
            });
        });
    }
    
    // Écouter les événements
    if (searchInput) {
        // Recherche en temps réel (avec délai)
        let debounceTimeout;
        searchInput.addEventListener('input', function() {
            clearTimeout(debounceTimeout);
            debounceTimeout = setTimeout(performSearch, 300);
        });
        
        // Recherche à l'appui sur Entrée
        searchInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                performSearch();
            }
        });
    }
    
    // Recherche au clic sur le bouton
    if (searchButton) {
        searchButton.addEventListener('click', function(e) {
            e.preventDefault();
            performSearch();
        });
    }
    
    // Initialiser les événements d'ajout au panier
    attachCartEvents();
});