// Create particles
function createParticles() {
    const particlesContainer = document.getElementById('particles');
    const particleCount = 50;
    
    for (let i = 0; i < particleCount; i++) {
        const particle = document.createElement('div');
        particle.className = 'particle';
        
        // Random position
        const posX = Math.random() * 100;
        const posY = Math.random() * 100 + 100; // Start below viewport
        
        // Random size
        const size = Math.random() * 3 + 1;
        
        // Random animation duration and delay
        const duration = Math.random() * 20 + 10;
        const delay = Math.random() * 10;
        
        // Set styles
        particle.style.left = `${posX}%`;
        particle.style.bottom = `${-posY}px`;
        particle.style.width = `${size}px`;
        particle.style.height = `${size}px`;
        particle.style.opacity = Math.random() * 0.6 + 0.2;
        particle.style.animationDuration = `${duration}s`;
        particle.style.animationDelay = `${delay}s`;
        
        particlesContainer.appendChild(particle);
    }
}

// Call createParticles when the window is loaded
window.addEventListener('load', createParticles);

// Form toggle functionality with smooth transition
const toggleBtn = document.getElementById('toggle-form');
const loginForm = document.getElementById('login-form');
const registrationForm = document.getElementById('registration-form');
const sideTitle = document.getElementById('side-title');
const sideText = document.getElementById('side-text');
const loginContainer = document.querySelector('.login-container');

toggleBtn.addEventListener('click', () => {
    // Add transition class to container
    loginContainer.classList.add('transition');

    // Fade out current form
    if (loginForm.style.display !== 'none') {
        loginForm.classList.add('fade-out');
        setTimeout(() => {
            loginForm.style.display = 'none';
            registrationForm.style.display = 'block';
            
            // Trigger reflow to ensure display change takes effect
            registrationForm.offsetHeight;
            
            registrationForm.classList.add('fade-in');
            
            // Update side content
            sideTitle.textContent = 'Hello, Friend!';
            sideText.textContent = 'Already have an account? Login to access your account.';
            toggleBtn.textContent = 'Login';
        }, 300);
    } else {
        registrationForm.classList.remove('fade-in');
        registrationForm.classList.add('fade-out');
        setTimeout(() => {
            registrationForm.style.display = 'none';
            loginForm.style.display = 'block';
            
            // Trigger reflow to ensure display change takes effect
            loginForm.offsetHeight;
            
            loginForm.classList.remove('fade-out');
            loginForm.classList.add('fade-in');
            
            // Update side content
            sideTitle.textContent = 'Hello, Welcome!';
            sideText.textContent = "Don't have an account? Register now to join our community.";
            toggleBtn.textContent = 'Register';
        }, 300);
    }

    // Remove transition class after animation
    setTimeout(() => {
        loginContainer.classList.remove('transition');
    }, 600);
});

// Form animation on focus
const formInputs = document.querySelectorAll('.form-group input');
formInputs.forEach(input => {
    input.addEventListener('focus', () => {
        input.parentElement.style.transform = 'translateY(-5px)';
    });
    
    input.addEventListener('blur', () => {
        input.parentElement.style.transform = '';
    });
});

// Removed JavaScript form submissions to let PHP handle them