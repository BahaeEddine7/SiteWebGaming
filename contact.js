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
    
    // Retour à l'accueil
    const returnButton = document.getElementById('continue-shopping');
    
    returnButton.addEventListener('click', function() {
        window.location.href = 'Acceuil.php';
    });
    
    // Formulaire animation
    const formFields = document.querySelectorAll('.form-group input, .form-group textarea, .form-group select');
    
    formFields.forEach((field, index) => {
        // Staggered animation on fields
        field.style.opacity = '0';
        field.style.transform = 'translateY(20px)';
        
        setTimeout(() => {
            field.style.transition = 'all 0.5s ease';
            field.style.opacity = '1';
            field.style.transform = 'translateY(0)';
        }, 100 * index);
        
        // Focus and blur effects
        field.addEventListener('focus', function() {
            this.parentNode.classList.add('focused');
        });
        
        field.addEventListener('blur', function() {
            this.parentNode.classList.remove('focused');
        });
    });
    
    // Info items animation
    const infoItems = document.querySelectorAll('.info-item');
    
    infoItems.forEach((item, index) => {
        item.style.opacity = '0';
        item.style.transform = 'translateX(-20px)';
        
        setTimeout(() => {
            item.style.transition = 'all 0.5s ease';
            item.style.opacity = '1';
            item.style.transform = 'translateX(0)';
        }, 500 + (100 * index)); // Delay after form animations
    });
    
    // Social icons animation
    const socialIcons = document.querySelectorAll('.social-icon');
    
    socialIcons.forEach((icon, index) => {
        icon.style.opacity = '0';
        icon.style.transform = 'scale(0.5)';
        
        setTimeout(() => {
            icon.style.transition = 'all 0.5s ease';
            icon.style.opacity = '1';
            icon.style.transform = 'scale(1)';
        }, 800 + (80 * index)); // Delay after info items animations
    });
    
    // Form submission with validation animation
    const contactForm = document.getElementById('contact-form');
    const submitButton = document.querySelector('.submit-btn');
    
    contactForm.addEventListener('submit', function(e) {
        e.preventDefault(); // Pour démonstration - à retirer en production
        
        // Animation du bouton
        submitButton.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Envoi en cours...';
        submitButton.disabled = true;
        
        // Simulate form processing
        setTimeout(() => {
            // Success animation
            submitButton.innerHTML = '<i class="fas fa-check"></i> Message envoyé!';
            submitButton.style.background = 'linear-gradient(to right, #00aa00, #007700)';
            
            // Reset form after delay
            setTimeout(() => {
                contactForm.reset();
                submitButton.innerHTML = 'Envoyer le message <i class="fas fa-paper-plane"></i>';
                submitButton.style.background = 'linear-gradient(to right, #ff0000, #8b0000)';
                submitButton.disabled = false;
                
                // Show success message
                const successMsg = document.createElement('div');
                successMsg.className = 'success-message';
                successMsg.innerHTML = '<i class="fas fa-check-circle"></i> Votre message a été envoyé avec succès. Nous vous répondrons dans les plus brefs délais.';
                successMsg.style.cssText = `
                    background: rgba(0, 150, 0, 0.2);
                    border-left: 4px solid #00aa00;
                    color: #fff;
                    padding: 15px;
                    margin-bottom: 20px;
                    border-radius: 5px;
                    display: flex;
                    align-items: center;
                    gap: 10px;
                    font-size: 0.9rem;
                    transform: translateY(-20px);
                    opacity: 0;
                    transition: all 0.5s ease;
                `;
                
                contactForm.prepend(successMsg);
                
                // Show the message with animation
                setTimeout(() => {
                    successMsg.style.transform = 'translateY(0)';
                    successMsg.style.opacity = '1';
                    
                    // Remove after some time
                    setTimeout(() => {
                        successMsg.style.opacity = '0';
                        successMsg.style.transform = 'translateY(-20px)';
                        setTimeout(() => {
                            successMsg.remove();
                        }, 500);
                    }, 5000);
                }, 100);
            }, 2000);
        }, 1500);
    });
    
    // Hover effects for form elements
    const labels = document.querySelectorAll('.form-group label');
    
    labels.forEach(label => {
        const icon = label.querySelector('i');
        if (icon) {
            label.addEventListener('mouseenter', () => {
                icon.style.transform = 'scale(1.2)';
                icon.style.transition = 'transform 0.3s ease';
            });
            
            label.addEventListener('mouseleave', () => {
                icon.style.transform = 'scale(1)';
            });
        }
    });
});