// Prévisualisation de l'image sélectionnée
document.getElementById('product_image').addEventListener('change', function() {
    const file = this.files[0];
    if (file) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            const previewContainer = document.getElementById('image-preview-container');
            
            // Si le conteneur n'existe pas, on le crée
            if (!previewContainer) {
                const container = document.createElement('div');
                container.id = 'image-preview-container';
                container.className = 'image-preview';
                
                const img = document.createElement('img');
                img.src = e.target.result;
                img.alt = 'Prévisualisation';
                
                // Ajouter bouton de suppression
                const removeBtn = document.createElement('button');
                removeBtn.className = 'remove-preview';
                removeBtn.innerHTML = '<i class="fas fa-times"></i>';
                removeBtn.onclick = function() {
                    container.remove();
                    document.getElementById('product_image').value = '';
                };
                
                container.appendChild(img);
                container.appendChild(removeBtn);
                
                // Insérer après le champ de fichier
                document.getElementById('product_image').parentNode.appendChild(container);
            } else {
                // Si le conteneur existe déjà, on met à jour l'image
                const img = previewContainer.querySelector('img');
                if (img) {
                    img.src = e.target.result;
                }
            }
        };
        
        reader.readAsDataURL(file);
    }
});

// Toggle du formulaire d'ajout de produit avec animation
document.getElementById('showAddForm').addEventListener('click', function() {
    const form = document.getElementById('addProductForm');
    if (form.style.display === 'none' || form.style.display === '') {
        form.style.display = 'block';
        form.style.opacity = '0';
        form.style.transform = 'translateY(-20px)';
        setTimeout(() => {
            form.style.opacity = '1';
            form.style.transform = 'translateY(0)';
        }, 10);
        this.innerHTML = '<i class="fas fa-minus"></i> Masquer le formulaire';
    } else {
        form.style.opacity = '0';
        form.style.transform = 'translateY(-20px)';
        setTimeout(() => {
            form.style.display = 'none';
        }, 300);
        this.innerHTML = '<i class="fas fa-plus"></i> Ajouter un produit';
    }
});

document.getElementById('cancelAdd').addEventListener('click', function() {
    const form = document.getElementById('addProductForm');
    form.style.opacity = '0';
    form.style.transform = 'translateY(-20px)';
    setTimeout(() => {
        form.style.display = 'none';
    }, 300);
    document.getElementById('showAddForm').innerHTML = '<i class="fas fa-plus"></i> Ajouter un produit';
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

// Animations des graphiques (simulées)
document.addEventListener('DOMContentLoaded', function() {
    // Animation des graphiques
    animateCharts();
    
    // Actualisation de l'heure
    updateClock();
    setInterval(updateClock, 1000);
    
    // Initialisation des filtres de produits
    initProductFilters();
});

// Fonction pour animer les graphiques
function animateCharts() {
    const salesChart = document.getElementById('salesChart');
    if (salesChart) {
        // Code pour animer le graphique progressivement
        const bars = salesChart.querySelectorAll('.bar');
        bars.forEach((bar, index) => {
            setTimeout(() => {
                bar.style.height = bar.getAttribute('data-height') + '%';
            }, index * 100);
        });
    }
    
    const categoryChart = document.getElementById('categoryChart');
    if (categoryChart) {
        // Animation pour le camembert
        const segments = categoryChart.querySelectorAll('.segment');
        segments.forEach((segment, index) => {
            setTimeout(() => {
                segment.style.opacity = '1';
                segment.style.transform = 'scale(1)';
            }, index * 150);
        });
    }
}

// Fonction pour actualiser l'horloge
function updateClock() {
    const now = new Date();
    const hours = String(now.getHours()).padStart(2, '0');
    const minutes = String(now.getMinutes()).padStart(2, '0');
    const seconds = String(now.getSeconds()).padStart(2, '0');
    const timeString = `${hours}:${minutes}:${seconds}`;
    
    const clockElement = document.getElementById('clock');
    if (clockElement) {
        clockElement.textContent = timeString;
    }
    
    const dateElement = document.getElementById('date');
    if (dateElement) {
        const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
        dateElement.textContent = now.toLocaleDateString('fr-FR', options);
    }
}

// Initialisation des filtres pour les produits
function initProductFilters() {
    const searchInput = document.getElementById('productSearch');
    const categoryFilter = document.getElementById('categoryFilter');
    const sortSelector = document.getElementById('sortSelector');
    
    if (searchInput && categoryFilter && sortSelector) {
        // Filtrage par recherche
        searchInput.addEventListener('input', filterProducts);
        
        // Filtrage par catégorie
        categoryFilter.addEventListener('change', filterProducts);
        
        // Tri des produits
        sortSelector.addEventListener('change', filterProducts);
    }
}

// Filtrage des produits
function filterProducts() {
    const searchInput = document.getElementById('productSearch');
    const categoryFilter = document.getElementById('categoryFilter');
    const sortSelector = document.getElementById('sortSelector');
    const tableRows = document.querySelectorAll('#productsTable tbody tr');
    
    if (!tableRows.length) return;
    
    const searchTerm = searchInput ? searchInput.value.toLowerCase() : '';
    const categoryValue = categoryFilter ? categoryFilter.value : 'all';
    const sortValue = sortSelector ? sortSelector.value : 'newest';
    
    // Filtrer les lignes du tableau
    let visibleRows = Array.from(tableRows);
    
    // Filtre par recherche
    if (searchTerm) {
        visibleRows = visibleRows.filter(row => {
            const productName = row.querySelector('td:nth-child(2)').textContent.toLowerCase();
            const productDesc = row.querySelector('td:nth-child(3)').textContent.toLowerCase();
            return productName.includes(searchTerm) || productDesc.includes(searchTerm);
        });
    }
    
    // Filtre par catégorie
    if (categoryValue !== 'all') {
        visibleRows = visibleRows.filter(row => {
            const productCategory = row.querySelector('td:nth-child(4)').textContent;
            return productCategory === categoryValue;
        });
    }
    
    // Cacher toutes les lignes d'abord
    tableRows.forEach(row => {
        row.style.display = 'none';
    });
    
    // Afficher uniquement les lignes filtrées
    visibleRows.forEach(row => {
        row.style.display = '';
    });
    
    // Tri des lignes visibles
    if (sortValue !== 'newest') {
        const tbody = document.querySelector('#productsTable tbody');
        const sortedRows = Array.from(visibleRows).sort((a, b) => {
            if (sortValue === 'name-asc') {
                const nameA = a.querySelector('td:nth-child(2)').textContent.toLowerCase();
                const nameB = b.querySelector('td:nth-child(2)').textContent.toLowerCase();
                return nameA.localeCompare(nameB);
            } else if (sortValue === 'name-desc') {
                const nameA = a.querySelector('td:nth-child(2)').textContent.toLowerCase();
                const nameB = b.querySelector('td:nth-child(2)').textContent.toLowerCase();
                return nameB.localeCompare(nameA);
            } else if (sortValue === 'price-asc') {
                const priceA = parseFloat(a.querySelector('td:nth-child(5)').textContent.replace('€', ''));
                const priceB = parseFloat(b.querySelector('td:nth-child(5)').textContent.replace('€', ''));
                return priceA - priceB;
            } else if (sortValue === 'price-desc') {
                const priceA = parseFloat(a.querySelector('td:nth-child(5)').textContent.replace('€', ''));
                const priceB = parseFloat(b.querySelector('td:nth-child(5)').textContent.replace('€', ''));
                return priceB - priceA;
            }
            return 0;
        });
        
        // Réorganiser les lignes dans le tableau
        sortedRows.forEach(row => {
            tbody.appendChild(row);
        });
    }
    
    // Afficher un message si aucun produit ne correspond
    const noResultsRow = document.getElementById('noResultsRow');
    if (visibleRows.length === 0) {
        if (!noResultsRow) {
            const tbody = document.querySelector('#productsTable tbody');
            const newRow = document.createElement('tr');
            newRow.id = 'noResultsRow';
            newRow.innerHTML = `<td colspan="6" class="no-products">Aucun produit ne correspond à votre recherche</td>`;
            tbody.appendChild(newRow);
        } else {
            noResultsRow.style.display = '';
        }
    } else if (noResultsRow) {
        noResultsRow.style.display = 'none';
    }
}

// Ouvrir le modal de confirmation pour la suppression
function confirmDelete(productId, productName) {
    const modal = document.getElementById('deleteModal');
    const productNameSpan = document.getElementById('deleteProductName');
    const confirmButton = document.getElementById('confirmDelete');
    
    if (modal && productNameSpan && confirmButton) {
        productNameSpan.textContent = productName;
        confirmButton.setAttribute('data-id', productId);
        
        modal.style.display = 'flex';
        setTimeout(() => {
            modal.querySelector('.modal-content').style.opacity = '1';
            modal.querySelector('.modal-content').style.transform = 'translateY(0)';
        }, 10);
    }
}

// Fermer le modal
function closeModal() {
    const modal = document.getElementById('deleteModal');
    if (modal) {
        modal.querySelector('.modal-content').style.opacity = '0';
        modal.querySelector('.modal-content').style.transform = 'translateY(-20px)';
        setTimeout(() => {
            modal.style.display = 'none';
        }, 300);
    }
}

// Effectuer la suppression
function deleteProduct(id) {
    // Ici vous ajouterez le code AJAX pour supprimer le produit
    console.log('Suppression du produit ID:', id);
    closeModal();
    
    // Simuler une suppression réussie
    const row = document.querySelector(`tr[data-id="${id}"]`);
    if (row) {
        row.style.backgroundColor = 'rgba(255,0,0,0.2)';
        row.style.transition = 'opacity 0.5s ease';
        setTimeout(() => {
            row.style.opacity = '0';
            setTimeout(() => {
                row.remove();
                
                // Mettre à jour le compteur de produits
                const productCountElement = document.querySelector('.stat-card:nth-child(1) p');
                if (productCountElement) {
                    let count = parseInt(productCountElement.textContent) - 1;
                    if (count < 0) count = 0;
                    productCountElement.textContent = count;
                }
                
                // Afficher notification de succès
                showNotification('Produit supprimé avec succès!', 'success');
            }, 500);
        }, 300);
    }
}

// Afficher une notification
function showNotification(message, type = 'info') {
    // Supprimer toute notification existante
    const existingNotification = document.querySelector('.notification');
    if (existingNotification) {
        existingNotification.remove();
    }
    
    // Créer la nouvelle notification
    const notification = document.createElement('div');
    notification.className = `notification ${type}`;
    
    let icon = 'fa-info-circle';
    if (type === 'success') {
        icon = 'fa-check-circle';
    } else if (type === 'error') {
        icon = 'fa-exclamation-circle';
    }
    
    notification.innerHTML = `<i class="fas ${icon}"></i> ${message}`;
    
    // Ajouter au DOM
    const header = document.querySelector('.content header');
    header.parentNode.insertBefore(notification, header.nextSibling);
    
    // Animation d'entrée
    notification.style.animation = 'slideIn 0.5s ease';
    
    // Programmer la disparition
    setTimeout(function() {
        notification.style.opacity = '0';
        setTimeout(() => {
            notification.remove();
        }, 500);
    }, 4000);
    
}