document.addEventListener('DOMContentLoaded', function() {
    // Particles effect
    const particlesContainer = document.getElementById('particles');
    const particleCount = 50;
    
    for (let i = 0; i < particleCount; i++) {
        const particle = document.createElement('div');
        particle.className = 'particle';
        
        // Random position
        const posX = Math.random() * 100;
        const posY = Math.random() * 100;
        
        // Random size
        const size = Math.random() * 3 + 1;
        
        // Random animation duration
        const duration = Math.random() * 15 + 5;
        
        // Random animation delay
        const delay = Math.random() * 5;
        
        // Apply styles
        particle.style.left = `${posX}%`;
        particle.style.top = `${posY}%`;
        particle.style.width = `${size}px`;
        particle.style.height = `${size}px`;
        particle.style.animationDuration = `${duration}s`;
        particle.style.animationDelay = `${delay}s`;
        
        particlesContainer.appendChild(particle);
    }
    
    // Quantity controls
    const minusBtns = document.querySelectorAll('.minus');
    const plusBtns = document.querySelectorAll('.plus');
    
    minusBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const input = this.parentNode.querySelector('.qty-input');
            const value = parseInt(input.value);
            if (value > 1) {
                input.value = value - 1;
                
                // Mise à jour de la base de données du panier
                const productId = this.closest('.cart-item').getAttribute('data-id');
                updateCartItemQuantity(productId, value - 1);
            }
        });
    });
    
    plusBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const input = this.parentNode.querySelector('.qty-input');
            const value = parseInt(input.value);
            input.value = value + 1;
            
            // Mise à jour de la base de données du panier
            const productId = this.closest('.cart-item').getAttribute('data-id');
            updateCartItemQuantity(productId, value + 1);
        });
    });

        // Fonction pour supprimer un produit de la base de données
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
                    
                    // Mettre à jour les totaux du panier immédiatement
                    updateCartTotals();
                    
                    // Vérifier si le panier est vide après la suppression
                    const remainingItems = document.querySelectorAll('.cart-item');
                    if (remainingItems.length === 0) {
                        // Afficher le message de panier vide
                        const cartItems = document.querySelector('.cart-items');
                        cartItems.innerHTML = `
                            <div class="empty-cart" style="text-align: center; padding: 40px 0;">
                                <i class="fas fa-shopping-cart" style="font-size: 80px; color: #666; margin-bottom: 20px;"></i>
                                <p style="font-size: 16px; color: #999; margin-bottom: 8px;">Votre panier est vide</p>
                                <p style="font-size: 14px; color: #777;">Ajoutez des produits pour continuer vos achats</p>
                            </div>
                        `;
                        
                        // Désactiver le bouton de paiement
                        const checkoutBtn = document.querySelector('.checkout-btn');
                        if (checkoutBtn) {
                            checkoutBtn.disabled = true;
                        }
                        
                        // Réinitialiser les totaux
                        const subtotalElement = document.querySelector('.total-row:first-child span:last-child');
                        const grandTotalElement = document.querySelector('.grand-total span:last-child');
                        
                        if (subtotalElement) subtotalElement.textContent = '0.00 €';
                        if (grandTotalElement) grandTotalElement.textContent = '0.00 €';
                    }
                } else {
                    console.error('Erreur lors de la suppression du produit');
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
            });
        }
    
        // Fonction pour mettre à jour les totaux du panier
        function updateCartTotals() {
            let subtotal = 0;
            const cartItems = document.querySelectorAll('.cart-item');
            
            // Calculer le sous-total en fonction des articles actuels
            cartItems.forEach(item => {
                const priceText = item.querySelector('.price').textContent;
                const price = parseFloat(priceText.replace('€', '').trim());
                const quantity = parseInt(item.querySelector('.qty-input').value);
                subtotal += price * quantity;
                
                // Mettre à jour le total de chaque article
                const itemTotal = item.querySelector('.item-total');
                if (itemTotal) {
                    itemTotal.textContent = `${(price * quantity).toFixed(2)} €`;
                }
            });
            
            // Mettre à jour le sous-total
            const subtotalElement = document.querySelector('.total-row:first-child span:last-child');
            if (subtotalElement) {
                subtotalElement.textContent = `${subtotal.toFixed(2)} €`;
            }
            
            // Calculer la livraison
            let shipping = subtotal >= 60 ? 0 : 4.99;
            const shippingElement = document.querySelector('.total-row:nth-child(2) span:last-child');
            if (shippingElement) {
                shippingElement.textContent = shipping === 0 ? 'Gratuite' : '4.99 €';
            }
            
            // Vérifier s'il y a une réduction
            let discount = 0;
            const discountElement = document.querySelector('.discount span:last-child');
            if (discountElement) {
                const discountText = discountElement.textContent;
                discount = parseFloat(discountText.replace('-', '').replace('€', '').trim());
            }
            
            // Mettre à jour le total général
            const grandTotalElement = document.querySelector('.grand-total span:last-child');
            if (grandTotalElement) {
                const grandTotal = subtotal + shipping - discount;
                grandTotalElement.textContent = `${grandTotal.toFixed(2)} €`;
            }
            
            // Gérer l'état du bouton de paiement
            const checkoutBtn = document.querySelector('.checkout-btn');
            if (checkoutBtn) {
                checkoutBtn.disabled = cartItems.length === 0;
            }
        }
    
    // Remove item buttons
    const removeButtons = document.querySelectorAll('.remove-btn');
    
    removeButtons.forEach(button => {
        button.addEventListener('click', function() {
            const item = this.closest('.cart-item');
            const productId = item.getAttribute('data-id');
            
            // Animation de suppression
            item.style.opacity = '0';
            item.style.transform = 'translateX(50px)';
            
            // Supprimer de la base de données
            removeFromCart(productId);
            
            setTimeout(() => {
                item.remove();
                
                // Check if cart is empty
                const items = document.querySelectorAll('.cart-item');
                if (items.length === 0) {
                    // Show empty cart message
                    const cartItems = document.querySelector('.cart-items');
                    cartItems.innerHTML = `<div class="empty-cart">
                        <i class="fas fa-shopping-cart"></i>
                        <p>Votre panier est vide</p>
                        <small>Ajoutez des produits pour continuer vos achats</small>
                    </div>`;
                    
                    // Style empty cart
                    document.querySelector('.empty-cart').style.cssText = `
                        text-align: center;
                        padding: 40px 20px;
                        color: #888;
                    `;
                    document.querySelector('.empty-cart i').style.cssText = `
                        font-size: 4rem;
                        margin-bottom: 15px;
                        color: #555;
                    `;
                }
            }, 300);
        });
    });
    
    // Continue shopping button
    const continueButton = document.getElementById('continue-shopping');
    
    continueButton.addEventListener('click', function() {
        // Redirect to products page or home page
        window.location.href = 'Acceuil.php';
    });
    
    // Apply coupon button
    const applyButton = document.querySelector('.apply-coupon');
    
    if (applyButton) {
        applyButton.addEventListener('click', function() {
            const couponInput = document.querySelector('.coupon-input');
            const couponCode = couponInput.value.trim();
            
            if (couponCode) {
                // Animation for feedback
                this.classList.add('applying');
                this.textContent = 'Vérification...';
                
                // Simulate coupon validation
                setTimeout(() => {
                    // For demo, let's say "GAMING20" is a valid coupon
                    if (couponCode.toUpperCase() === 'GAMING20') {
                        this.classList.remove('applying');
                        this.classList.add('success');
                        this.textContent = 'Appliqué!';
                        
                        // Add discount to cart totals
                        applyDiscount(20); // 20% discount
                        
                        // Add discount row to cart summary
                        const totals = document.querySelector('.cart-totals');
                        const grandTotal = document.querySelector('.grand-total');
                        
                        // Vérifier si la réduction existe déjà
                        if (!document.querySelector('.discount')) {
                            const discountRow = document.createElement('div');
                            discountRow.className = 'total-row discount';
                            discountRow.innerHTML = `
                                <span>Réduction (20%):</span>
                                <span>-159.99 €</span>
                            `;
                            
                            totals.insertBefore(discountRow, grandTotal);
                        }
                        
                        // Update grand total
                        updateCartTotals();
                    } else {
                        this.classList.remove('applying');
                        this.classList.add('error');
                        this.textContent = 'Code invalide';
                        
                        setTimeout(() => {
                            this.classList.remove('error');
                            this.textContent = 'Appliquer';
                        }, 2000);
                    }
                }, 1000);
            }
        });
    }
    
    // Function to apply discount
    function applyDiscount(percentage) {
        // Calculer dynamiquement le sous-total
        let subtotal = 0;
        document.querySelectorAll('.cart-item').forEach(item => {
            const priceText = item.querySelector('.price').textContent;
            const price = parseFloat(priceText.replace('€', '').trim());
            const quantity = parseInt(item.querySelector('.qty-input').value);
            subtotal += price * quantity;
        });
        
        const discount = subtotal * (percentage / 100);
        
        // Update grand total
        const grandTotalElement = document.querySelector('.grand-total span:last-child');
        if (grandTotalElement) {
            grandTotalElement.textContent = `${(subtotal - discount).toFixed(2)} €`;
        }
    }
    
    // Checkout button animation
    const checkoutBtn = document.querySelector('.checkout-btn');
    
    if (checkoutBtn) {
        checkoutBtn.addEventListener('mouseover', function() {
            this.textContent = 'Procéder au paiement →';
        });
        
        checkoutBtn.addEventListener('mouseout', function() {
            this.textContent = 'Procéder au paiement';
        });
    }
    
    // Function to update cart totals (dynamique)
    function updateCartTotals() {
        let subtotal = 0;
        
        // Calculer le sous-total en fonction des articles actuels
        document.querySelectorAll('.cart-item').forEach(item => {
            const priceText = item.querySelector('.price').textContent;
            const price = parseFloat(priceText.replace('€', '').trim());
            const quantity = parseInt(item.querySelector('.qty-input').value);
            subtotal += price * quantity;
            
            // Mettre à jour le total de chaque article
            const itemTotal = item.querySelector('.item-total');
            if (itemTotal) {
                itemTotal.textContent = `${(price * quantity).toFixed(2)} €`;
            }
        });
        
        // Mettre à jour le sous-total
        const subtotalElement = document.querySelector('.total-row:first-child span:last-child');
        if (subtotalElement) {
            subtotalElement.textContent = `${subtotal.toFixed(2)} €`;
        }
        
        // Calculer la livraison
        let shipping = 0;
        if (subtotal < 60 && subtotal > 0) {
            shipping = 4.99;
        }
        
        // Vérifier s'il y a une réduction
        let discount = 0;
        const discountElement = document.querySelector('.discount span:last-child');
        if (discountElement) {
            const discountText = discountElement.textContent;
            discount = parseFloat(discountText.replace('-', '').replace('€', '').trim());
        }
        
        // Mettre à jour le total général
        const grandTotalElement = document.querySelector('.grand-total span:last-child');
        if (grandTotalElement) {
            const grandTotal = subtotal + shipping - discount;
            grandTotalElement.textContent = `${grandTotal.toFixed(2)} €`;
        }
    }
    
    // Add some subtle UI animations
    const cartItems = document.querySelectorAll('.cart-item');
    
    cartItems.forEach((item, index) => {
        // Add staggered fade-in animation
        item.style.opacity = '0';
        item.style.transform = 'translateY(20px)';
        
        setTimeout(() => {
            item.style.transition = 'all 0.5s ease';
            item.style.opacity = '1';
            item.style.transform = 'translateY(0)';
        }, 100 * index);
    });
    
    // Fonction pour mettre à jour la quantité dans la base de données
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
                // Mettre à jour le compteur du panier dans l'en-tête
                updateCartCount(data.cart_count);
                // Mettre à jour les totaux
                updateCartTotals();
            } else {
                showNotification(data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Erreur:', error);
        });
    }
    
    // Fonction pour supprimer un produit de la base de données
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
                
                // Supprimer l'élément du DOM
                const item = document.querySelector(`.cart-item[data-id="${productId}"]`);
                if (item) {
                    item.remove();
                }
                
                // Mettre à jour les totaux APRÈS la suppression de l'élément du DOM
                updateCartTotals();
                
                // Vérifier si le panier est vide après la suppression
                const remainingItems = document.querySelectorAll('.cart-item');
                if (remainingItems.length === 0) {
                    // Afficher le message de panier vide
                    const cartItems = document.querySelector('.cart-items');
                    cartItems.innerHTML = `
                        <div class="empty-cart" style="text-align: center; padding: 40px 0;">
                            <i class="fas fa-shopping-cart" style="font-size: 80px; color: #666; margin-bottom: 20px;"></i>
                            <p style="font-size: 16px; color: #999; margin-bottom: 8px;">Votre panier est vide</p>
                            <p style="font-size: 14px; color: #777;">Ajoutez des produits pour continuer vos achats</p>
                        </div>
                    `;
                    
                    // Désactiver le bouton de paiement
                    const checkoutBtn = document.querySelector('.checkout-btn');
                    if (checkoutBtn) {
                        checkoutBtn.disabled = true;
                    }
                    
                    // Réinitialiser les totaux
                    const subtotalElement = document.querySelector('.total-row:first-child span:last-child');
                    const grandTotalElement = document.querySelector('.grand-total span:last-child');
                    
                    if (subtotalElement) subtotalElement.textContent = '0.00 €';
                    if (grandTotalElement) grandTotalElement.textContent = '0.00 €';
                }
            } else {
                console.error('Erreur lors de la suppression du produit');
            }
        })
        .catch(error => {
            console.error('Erreur:', error);
        });
    }
    
    
    // Fonction pour mettre à jour le compteur du panier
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
    
});