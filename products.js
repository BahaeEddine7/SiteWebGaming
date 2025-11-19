// Afficher/masquer le formulaire d'ajout
document.getElementById('showAddForm').addEventListener('click', function() {
    document.getElementById('addProductForm').style.display = 'block';
});

document.getElementById('cancelAdd').addEventListener('click', function() {
    document.getElementById('addProductForm').style.display = 'none';
});

// Prévisualisation de l'image
document.getElementById('product_image').addEventListener('change', function() {
    const file = this.files[0];
    if (file) {
        const reader = new FileReader();
        const previewContainer = document.getElementById('image-preview-container');
        
        reader.onload = function(e) {
            previewContainer.style.display = 'block';
            previewContainer.innerHTML = `<img src="${e.target.result}" alt="Prévisualisation">`;
        };
        
        reader.readAsDataURL(file);
    }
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

// Filtrer les produits par catégorie - CORRIGÉ
document.getElementById('categoryFilter').addEventListener('change', function() {
    filterProducts();
});

// Recherche de produits - CORRIGÉ
document.getElementById('searchProduct').addEventListener('input', function() {
    filterProducts();
});

// Fonction de filtrage combiné - NOUVELLE FONCTION
function filterProducts() {
    const category = document.getElementById('categoryFilter').value.toLowerCase();
    const searchTerm = document.getElementById('searchProduct').value.toLowerCase();
    const rows = document.querySelectorAll('#productsTable tbody tr');
    
    rows.forEach(row => {
        // Ignorer la ligne "Aucun produit disponible"
        if (row.classList.contains('no-products')) return;
        
        const productCategory = row.getAttribute('data-category').toLowerCase();
        const productName = row.getAttribute('data-name').toLowerCase();
        
        const categoryMatch = !category || productCategory === category;
        const searchMatch = !searchTerm || productName.includes(searchTerm);
        
        if (categoryMatch && searchMatch) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

// Trier les produits - CORRIGÉ
document.getElementById('sortProducts').addEventListener('change', function() {
    const sortValue = this.value;
    const tbody = document.querySelector('#productsTable tbody');
    const rows = Array.from(tbody.querySelectorAll('tr:not(.no-products)'));
    
    rows.sort((a, b) => {
        if (sortValue === 'id_desc') {
            return parseInt(b.cells[0].textContent) - parseInt(a.cells[0].textContent);
        } else if (sortValue === 'id_asc') {
            return parseInt(a.cells[0].textContent) - parseInt(b.cells[0].textContent);
        } else if (sortValue === 'price_asc') {
            return parseFloat(a.dataset.price) - parseFloat(b.dataset.price);
        } else if (sortValue === 'price_desc') {
            return parseFloat(b.dataset.price) - parseFloat(a.dataset.price);
        } else if (sortValue === 'name_asc') {
            return a.dataset.name.localeCompare(b.dataset.name);
        } else if (sortValue === 'name_desc') {
            return b.dataset.name.localeCompare(a.dataset.name);
        }
    });
    
    // Vider et reconstruire le tableau
    rows.forEach(row => tbody.appendChild(row));
});

// Modal de détails du produit
function viewProductDetails(productId) {
    // On récupère les informations du produit via AJAX
    fetch(`get_product_details.php?id=${productId}`)
        .then(response => response.json())
        .then(product => {
            document.getElementById('modalProductTitle').textContent = product.name;
            document.getElementById('modalProductId').textContent = product.id;
            document.getElementById('modalProductCategory').textContent = product.category;
            document.getElementById('modalProductPrice').textContent = `${parseFloat(product.price).toFixed(2)} €`;
            document.getElementById('modalProductDate').textContent = new Date(product.created_at).toLocaleDateString();
            document.getElementById('modalProductDescription').textContent = product.description;
            
            const imgElement = document.getElementById('modalProductImage');
            if (product.image_url) {
                imgElement.src = product.image_url;
                imgElement.alt = product.name;
            } else {
                imgElement.src = 'img/no-image.png';
                imgElement.alt = 'Pas d\'image disponible';
            }
            
            document.getElementById('modalEditLink').href = `products.php?edit=${product.id}`;
            
            // Afficher la modal
            document.getElementById('productDetailsModal').style.display = 'flex';
        })
        .catch(error => {
            console.error('Erreur lors de la récupération des détails du produit:', error);
            alert('Erreur lors de la récupération des détails du produit.');
        });
    
    return false;
}

// Fermer la modal
document.querySelector('.close-modal').addEventListener('click', function() {
    document.getElementById('productDetailsModal').style.display = 'none';
});

// Fermer la modal en cliquant à l'extérieur
window.addEventListener('click', function(event) {
    const modal = document.getElementById('productDetailsModal');
    if (event.target === modal) {
        modal.style.display = 'none';
    }
});