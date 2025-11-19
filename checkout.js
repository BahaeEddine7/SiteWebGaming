document.addEventListener('DOMContentLoaded', function() {
    // Création des particules
    createParticles();
    
    // Navigation entre les étapes
    setupStepNavigation();
    
    // Sélection méthode de paiement
    setupPaymentMethods();
    
    // Bouton retour au panier
    document.getElementById('back-to-cart').addEventListener('click', function() {
        window.location.href = 'panier.php';
    });
    // Validation des entrées
    setupFormValidation();
});

// Fonction pour créer l'effet de particules
function createParticles() {
    const particlesContainer = document.getElementById('particles');
    const particleCount = 50;
    
    for (let i = 0; i < particleCount; i++) {
        let particle = document.createElement('div');
        particle.className = 'particle';
        
        // Position aléatoire
        const posX = Math.random() * 100;
        const posY = Math.random() * 100;
        const size = Math.random() * 3 + 1;
        const animationDuration = Math.random() * 20 + 10;
        const animationDelay = Math.random() * 10;
        
        particle.style.left = posX + '%';
        particle.style.top = posY + '%';
        particle.style.width = size + 'px';
        particle.style.height = size + 'px';
        particle.style.animationDuration = animationDuration + 's';
        particle.style.animationDelay = animationDelay + 's';
        
        particlesContainer.appendChild(particle);
    }
}

// Fonction pour gérer la navigation entre les étapes
function setupStepNavigation() {
    // Boutons suivant
    const nextButtons = document.querySelectorAll('.next-btn');
    nextButtons.forEach(button => {
        button.addEventListener('click', function() {
            const nextSectionId = this.getAttribute('data-next');
            if (validateCurrentSection(this)) {
                goToSection(nextSectionId);
            }
        });
    });
    
    // Boutons retour
    const backButtons = document.querySelectorAll('.back-btn[data-back]');
    backButtons.forEach(button => {
        button.addEventListener('click', function() {
            const prevSectionId = this.getAttribute('data-back');
            goToSection(prevSectionId);
        });
    });
}

// Fonction pour valider la section courante avant de passer à la suivante
function validateCurrentSection(button) {
    const currentSectionId = button.closest('.form-section').id;
    
    // Validation spécifique pour chaque section
    if (currentSectionId === 'shipping-section') {
        // Valider les champs d'adresse
        const requiredFields = [
            'first-name', 'last-name', 'email', 
            'address', 'postal-code', 'city', 'country', 'phone'
        ];
        
        for (const fieldId of requiredFields) {
            const field = document.getElementById(fieldId);
            if (!field.value.trim()) {
                field.classList.add('error');
                showNotification('Veuillez remplir tous les champs obligatoires.', 'error');
                return false;
            } else {
                field.classList.remove('error');
            }
        }
        
        // Email validation
        const emailField = document.getElementById('email');
        const emailPattern = /^[a-zA-Z0-9._-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,6}$/;
        if (!emailPattern.test(emailField.value)) {
            emailField.classList.add('error');
            showNotification('Veuillez entrer une adresse email valide.', 'error');
            return false;
        }
        
        // Mettre à jour les étapes visuelles
        updateSteps('payment-section');
        return true;
    }
    
    else if (currentSectionId === 'payment-section') {
        const paymentMethod = document.querySelector('input[name="payment_method"]:checked').value;
        
        if (paymentMethod === 'credit-card') {
            // Valider les champs de carte de crédit
            const cardFields = ['card-number', 'card-name', 'expiration', 'cvv'];
            
            for (const fieldId of cardFields) {
                const field = document.getElementById(fieldId);
                if (!field.value.trim()) {
                    field.classList.add('error');
                    showNotification('Veuillez remplir tous les champs de paiement.', 'error');
                    return false;
                } else {
                    field.classList.remove('error');
                }
            }
            
            // Validation du format de carte
            const cardNumber = document.getElementById('card-number').value.replace(/\s/g, '');
            if (!/^\d{16}$/.test(cardNumber)) {
                document.getElementById('card-number').classList.add('error');
                showNotification('Numéro de carte invalide.', 'error');
                return false;
            }
            
            // Validation de la date d'expiration
            const expiration = document.getElementById('expiration').value;
            if (!/^(0[1-9]|1[0-2])\/\d{2}$/.test(expiration)) {
                document.getElementById('expiration').classList.add('error');
                showNotification('Format de date d\'expiration invalide (MM/AA).', 'error');
                return false;
            }
            
            // Validation du CVV
            const cvv = document.getElementById('cvv').value;
            if (!/^\d{3,4}$/.test(cvv)) {
                document.getElementById('cvv').classList.add('error');
                showNotification('CVV invalide.', 'error');
                return false;
            }
        }
        
        // Mettre à jour les étapes visuelles
        updateSteps('review-section');
        return true;
    }
    
    return true;
}

// Fonction pour passer à une section spécifique
function goToSection(sectionId) {
    // Masquer toutes les sections
    document.querySelectorAll('.form-section').forEach(section => {
        section.classList.remove('active');
    });
    
    // Afficher la section demandée
    document.getElementById(sectionId).classList.add('active');
    
    // Scroll au début de la section
    document.getElementById(sectionId).scrollIntoView({ behavior: 'smooth' });
}

// Fonction pour mettre à jour les étapes visuelles
function updateSteps(currentSectionId) {
    const steps = document.querySelectorAll('.checkout-steps .step');
    
    steps.forEach(step => {
        step.classList.remove('active');
    });
    
    if (currentSectionId === 'shipping-section') {
        steps[0].classList.add('active');
    } else if (currentSectionId === 'payment-section') {
        steps[0].classList.add('active');
        steps[1].classList.add('active');
    } else if (currentSectionId === 'review-section') {
        steps[0].classList.add('active');
        steps[1].classList.add('active');
        steps[2].classList.add('active');
    }
}

// Fonction pour gérer la sélection des méthodes de paiement
function setupPaymentMethods() {
    const paymentMethods = document.querySelectorAll('.payment-method');
    
    paymentMethods.forEach(method => {
        const radio = method.querySelector('input[type="radio"]');
        
        method.addEventListener('click', function() {
            // Désactiver tous les autres
            paymentMethods.forEach(m => m.classList.remove('active'));
            
            // Activer celui-ci
            method.classList.add('active');
            radio.checked = true;
            
            // Afficher/masquer le formulaire de carte selon la méthode
            const cardForm = document.querySelector('.credit-card-form');
            if (radio.value === 'credit-card') {
                cardForm.style.display = 'block';
            } else {
                cardForm.style.display = 'none';
            }
        });
    });
}

// Fonction pour la validation des formulaires
function setupFormValidation() {
    // Formater automatiquement le numéro de carte
    const cardNumberField = document.getElementById('card-number');
    if (cardNumberField) {
        cardNumberField.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 16) value = value.slice(0, 16);
            
            // Format XXXX XXXX XXXX XXXX
            const parts = [];
            for (let i = 0; i < value.length; i += 4) {
                parts.push(value.slice(i, i + 4));
            }
            
            e.target.value = parts.join(' ');
        });
    }
    
    // Formater automatiquement la date d'expiration
    const expirationField = document.getElementById('expiration');
    if (expirationField) {
        expirationField.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 4) value = value.slice(0, 4);
            
            if (value.length > 2) {
                e.target.value = value.slice(0, 2) + '/' + value.slice(2);
            } else {
                e.target.value = value;
            }
        });
    }
    
    // Limiter le CVV à 3-4 chiffres
    const cvvField = document.getElementById('cvv');
    if (cvvField) {
        cvvField.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 4) value = value.slice(0, 4);
            e.target.value = value;
        });
    }
    
    // Formater le numéro de téléphone
    const phoneField = document.getElementById('phone');
    if (phoneField) {
        phoneField.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 10) value = value.slice(0, 10);
            
            // Format: XX XX XX XX XX (France)
            if (value.length > 0) {
                let formattedValue = '';
                for (let i = 0; i < value.length; i += 2) {
                    formattedValue += value.slice(i, i + 2) + ' ';
                }
                e.target.value = formattedValue.trim();
            } else {
                e.target.value = value;
            }
        });
    }
}

// Fonction pour afficher des notifications
function showNotification(message, type = 'info') {
    // Gérer les notifications multiples
    const existingNotifications = document.querySelectorAll('.notification');
    const offset = existingNotifications.length * 70; // 70px d'espacement entre les notifications
    
    // Créer une nouvelle notification
    const notification = document.createElement('div');
    notification.className = 'notification ' + type;
    
    // Ajouter le message et le bouton de fermeture
    notification.innerHTML = `
        ${message}
        <span class="close-notification">&times;</span>
    `;
    
    // Positionner la notification en fonction du nombre de notifications existantes
    if (offset > 0) {
        notification.style.top = (20 + offset) + 'px';
    }
    
    // Ajouter au DOM
    document.body.appendChild(notification);
    
    // Afficher la notification
    notification.style.display = 'flex';
    
    // Ajouter la classe active avec un délai pour l'animation
    setTimeout(() => {
        notification.classList.add('active');
        
        // Démarrer l'animation de la barre de progression
        const progressBar = document.createElement('div');
        progressBar.className = 'progress-bar';
        notification.appendChild(progressBar);
        
        // Simuler l'animation de la barre de progression
        setTimeout(() => {
            notification.querySelector('.progress-bar').style.width = '0';
        }, 100);
    }, 10);
    
    // Configurer le bouton de fermeture
    const closeBtn = notification.querySelector('.close-notification');
    closeBtn.addEventListener('click', () => {
        closeNotification(notification);
    });
    
    // Fermer automatiquement après 4 secondes
    const timeout = setTimeout(() => {
        closeNotification(notification);
    }, 4000);
    
    // Arrêter le timeout si l'utilisateur survole la notification
    notification.addEventListener('mouseenter', () => {
        clearTimeout(timeout);
    });
    
    // Redémarrer le timeout quand l'utilisateur quitte la notification
    notification.addEventListener('mouseleave', () => {
        const newTimeout = setTimeout(() => {
            closeNotification(notification);
        }, 2000);
        
        notification.dataset.timeout = newTimeout;
    });
    
    // Fonction pour fermer la notification avec animation
    function closeNotification(notif) {
        notif.classList.remove('active');
        setTimeout(() => {
            notif.style.opacity = '0';
            setTimeout(() => {
                // Supprimer l'élément après la fin de l'animation
                notif.remove();
                
                // Réajuster les positions des autres notifications
                repositionNotifications();
            }, 300);
        }, 100);
    }
    
    // Fonction pour repositionner les notifications après fermeture
    function repositionNotifications() {
        const allNotifs = document.querySelectorAll('.notification');
        allNotifs.forEach((notif, index) => {
            notif.style.top = (20 + (index * 70)) + 'px';
        });
    }
}