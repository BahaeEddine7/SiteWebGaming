<?php 
session_start(); 
require_once "config.php";

// Vérifier si un ID de commande est fourni
if (!isset($_GET['order_id'])) {
    header("Location: Acceuil.php");
    exit();
}

$order_id = $_GET['order_id'];

// Récupérer les détails des produits commandés
$items = [];
$stmt = $conn->prepare("
    SELECT oi.*, p.name, p.image_url
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id = ?
");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $items[] = $row;
}
$stmt->close();

// Si la commande n'existe pas (aucun produit trouvé), rediriger
if (empty($items)) {
    header("Location: Acceuil.php");
    exit();
}

// Calculer le montant total de la commande
$total_price = 0;
foreach ($items as $item) {
    $total_price += $item['price'] * $item['quantity'];
}

// Date actuelle formatée
$order_date = date('d/m/Y H:i');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gaming Universe - Confirmation de commande</title>
    <style>
        /* STYLES CSS AMÉLIORÉS */
        :root {
            --primary-color: #ff0000;
            --primary-dark: #cc0000;
            --primary-light: #ff3333;
            --secondary-color: #222;
            --text-color: #eee;
            --bg-dark: #0a0a0a;
            --bg-darker: #050505;
            --glow-color: rgba(255, 0, 0, 0.6);
            --accent-color: #ff0000;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', 'Roboto', sans-serif;
        }
        
        @font-face {
            font-family: 'CyberFont';
            src: url('https://fonts.googleapis.com/css2?family=Orbitron:wght@400;500;700&display=swap');
        }
        
        body {
            background: radial-gradient(circle at center, #1a0505, #000000);
            color: var(--text-color);
            min-height: 100vh;
            padding: 0;
            margin: 0;
            overflow-x: hidden;
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
        }
        
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: 
                linear-gradient(to right, rgba(255, 0, 0, 0.03) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(255, 0, 0, 0.03) 1px, transparent 1px);
            background-size: 20px 20px;
            z-index: -1;
            pointer-events: none;
        }
        
        /* PARTICULES D'ARRIÈRE-PLAN */
        .particles-container {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            z-index: -1;
        }
        
        .particle {
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 0, 0, 0.5);
            box-shadow: 0 0 15px 3px var(--glow-color);
            pointer-events: none;
            z-index: -1;
        }
        
        /* CONTENEUR PRINCIPAL */
        .confirmation-container {
            background: rgba(15, 15, 15, 0.85);
            backdrop-filter: blur(10px);
            border-radius: 12px;
            max-width: 800px;
            width: 90%;
            padding: 3rem;
            margin: 3rem auto;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.6), 
                        0 0 40px rgba(255, 0, 0, 0.2);
            border: 1px solid rgba(255, 0, 0, 0.3);
            position: relative;
            transform: translateY(30px);
            opacity: 0;
            animation: fadeInUp 0.8s forwards 0.2s;
            overflow: hidden;
        }
        
        .confirmation-container::before, .confirmation-container::after {
            content: '';
            position: absolute;
            width: 200%;
            height: 2px;
            background: linear-gradient(90deg, transparent, var(--primary-color), transparent);
            z-index: 1;
        }
        
        .confirmation-container::before {
            top: 0;
            left: -50%;
            animation: scanline 4s linear infinite;
        }
        
        .confirmation-container::after {
            bottom: 0;
            right: -50%;
            animation: scanlineReverse 4s linear infinite;
        }
        
        .cyber-border {
            position: absolute;
            width: calc(100% - 6px);
            height: calc(100% - 6px);
            border: 1px dashed rgba(255, 0, 0, 0.3);
            top: 3px;
            left: 3px;
            border-radius: 10px;
            pointer-events: none;
        }
        
        .corner {
            position: absolute;
            width: 20px;
            height: 20px;
            border: 2px solid var(--primary-color);
            z-index: 2;
        }
        
        .corner-top-left {
            top: -1px;
            left: -1px;
            border-right: none;
            border-bottom: none;
            border-radius: 5px 0 0 0;
        }
        
        .corner-top-right {
            top: -1px;
            right: -1px;
            border-left: none;
            border-bottom: none;
            border-radius: 0 5px 0 0;
        }
        
        .corner-bottom-left {
            bottom: -1px;
            left: -1px;
            border-right: none;
            border-top: none;
            border-radius: 0 0 0 5px;
        }
        
        .corner-bottom-right {
            bottom: -1px;
            right: -1px;
            border-left: none;
            border-top: none;
            border-radius: 0 0 5px 0;
        }
        
        /* ICON DE SUCCÈS ET TITRES */
        .success-icon-container {
            position: relative;
            width: 100px;
            height: 100px;
            margin: 0 auto 2rem;
        }
        
        .success-icon {
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(255, 0, 0, 0.8), rgba(150, 0, 0, 0.6));
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            box-shadow: 0 0 30px var(--glow-color);
            animation: pulse 2s infinite, rotate 30s linear infinite;
            position: relative;
            z-index: 2;
        }
        
        .success-icon-container::before, .success-icon-container::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            border-radius: 50%;
            background: transparent;
            border: 1px solid rgba(255, 0, 0, 0.3);
            animation: ripple 3s ease-out infinite;
        }
        
        .success-icon-container::before {
            width: 110%;
            height: 110%;
            animation-delay: 0s;
        }
        
        .success-icon-container::after {
            width: 120%;
            height: 120%;
            animation-delay: 1s;
        }
        
        .success-icon i {
            color: white;
            font-size: 45px;
            text-shadow: 0 0 10px rgba(0, 0, 0, 0.5);
            animation: glowIcon 3s infinite alternate;
        }
        
        h1 {
            color: white;
            text-align: center;
            font-size: 2.5rem;
            margin-bottom: 0.8rem;
            text-shadow: 0 0 15px rgba(255, 0, 0, 0.7);
            font-family: 'CyberFont', 'Orbitron', sans-serif;
            letter-spacing: 2px;
            animation: glow 3s infinite alternate;
            position: relative;
            display: inline-block;
            margin-left: auto;
            margin-right: auto;
            width: 100%;
        }
        
        h1::after {
            content: '';
            position: absolute;
            width: 100px;
            height: 3px;
            background: linear-gradient(90deg, transparent, var(--primary-color), transparent);
            bottom: -10px;
            left: calc(50% - 50px);
        }
        
        .subtitle {
            text-align: center;
            color: #ccc;
            margin-bottom: 2.5rem;
            font-size: 1.2rem;
            opacity: 0;
            animation: fadeInUp 0.8s forwards 0.4s;
        }
        
        /* INFORMATIONS DE COMMANDE */
        .order-info {
            display: flex;
            justify-content: space-around;
            background: rgba(0, 0, 0, 0.4);
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 2.5rem;
            opacity: 0;
            animation: fadeInUp 0.8s forwards 0.6s;
            border: 1px solid rgba(255, 0, 0, 0.2);
            position: relative;
            overflow: hidden;
        }
        
        .order-info::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(255, 0, 0, 0.05), transparent);
            pointer-events: none;
        }
        
        .order-info div {
            display: flex;
            flex-direction: column;
            position: relative;
            z-index: 2;
        }
        
        .order-info span {
            font-size: 0.9rem;
            color: #aaa;
            margin-bottom: 0.5rem;
            font-family: 'CyberFont', 'Orbitron', sans-serif;
            letter-spacing: 1px;
        }
        
        .order-info strong {
            font-size: 1.2rem;
            color: white;
            letter-spacing: 1px;
            text-shadow: 0 0 5px rgba(255, 0, 0, 0.5);
        }
        
        /* RÉSUMÉ DE LA COMMANDE */
        .order-summary {
            background: rgba(0, 0, 0, 0.4);
            border-radius: 8px;
            padding: 2rem;
            margin-bottom: 2.5rem;
            opacity: 0;
            animation: fadeInUp 0.8s forwards 0.8s;
            border: 1px solid rgba(255, 0, 0, 0.2);
            position: relative;
            overflow: hidden;
        }
        
        .order-summary::after {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255, 0, 0, 0.1), transparent 70%);
            opacity: 0.5;
            pointer-events: none;
        }
        
        .order-summary h2 {
            font-size: 1.6rem;
            margin-bottom: 1.5rem;
            color: white;
            text-shadow: 0 0 8px rgba(255, 0, 0, 0.5);
            position: relative;
            font-family: 'CyberFont', 'Orbitron', sans-serif;
            letter-spacing: 1px;
        }
        
        .order-summary h2::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 0;
            width: 60px;
            height: 3px;
            background: linear-gradient(90deg, var(--primary-color), transparent);
            border-radius: 3px;
        }
        
        .total-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            padding-top: 1.2rem;
            margin-top: 1.2rem;
            position: relative;
        }
        
        .total-row::before {
            content: '';
            position: absolute;
            top: -1px;
            left: 0;
            width: 100%;
            height: 1px;
            background: linear-gradient(90deg, var(--primary-color), transparent);
            opacity: 0.3;
        }
        
        .total-row span:first-child {
            font-size: 1.2rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-family: 'CyberFont', 'Orbitron', sans-serif;
        }
        
        .total-row span:last-child {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary-color);
            text-shadow: 0 0 15px rgba(255, 0, 0, 0.5);
            font-family: 'CyberFont', 'Orbitron', sans-serif;
            letter-spacing: 1px;
            animation: pulsateText 3s infinite alternate;
        }
        
        /* SECTION ACTIONS */
        .actions {
            display: flex;
            justify-content: center;
            margin-top: 2.5rem;
            opacity: 0;
            animation: fadeInUp 0.8s forwards 1s;
        }
        
        .home-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #ff0000, #990000);
            color: white;
            text-decoration: none;
            padding: 1rem 3rem;
            border-radius: 5px;
            font-weight: 600;
            letter-spacing: 2px;
            transition: all 0.4s ease;
            box-shadow: 0 8px 25px rgba(255, 0, 0, 0.3);
            position: relative;
            overflow: hidden;
            font-size: 1.1rem;
            border: none;
            cursor: pointer;
            font-family: 'CyberFont', 'Orbitron', sans-serif;
            text-transform: uppercase;
            z-index: 2;
        }
        
        .home-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.7s ease;
            z-index: -1;
        }
        
        .home-btn::after {
            content: '';
            position: absolute;
            top: -2px;
            left: -2px;
            right: -2px;
            bottom: -2px;
            border: 2px solid var(--primary-color);
            border-radius: 7px;
            opacity: 0;
            transition: all 0.4s ease;
            z-index: -2;
        }
        
        .home-btn:hover {
            transform: translateY(-5px) scale(1.02);
            box-shadow: 0 15px 30px rgba(255, 0, 0, 0.5);
            letter-spacing: 3px;
            background: linear-gradient(135deg, #ff1a1a, #cc0000);
        }
        
        .home-btn:hover::before {
            left: 100%;
        }
        
        .home-btn:hover::after {
            opacity: 1;
        }
        
        .home-btn i {
            margin-right: 12px;
            font-size: 1.3rem;
            animation: bounce 2s infinite;
        }
        
        /* ANIMATIONS */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes pulse {
            0%, 100% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.1);
            }
        }
        
        @keyframes glow {
            0%, 100% {
                text-shadow: 0 0 10px rgba(255, 0, 0, 0.5);
            }
            50% {
                text-shadow: 0 0 25px rgba(255, 0, 0, 0.8), 0 0 5px rgba(255, 255, 255, 0.3);
            }
        }
        
        @keyframes glowIcon {
            0%, 100% {
                text-shadow: 0 0 5px rgba(255, 0, 0, 0.5);
            }
            50% {
                text-shadow: 0 0 15px rgba(255, 0, 0, 0.8), 0 0 5px rgba(255, 255, 255, 0.5);
            }
        }
        
        @keyframes rotate {
            from {
                transform: rotate(0deg);
            }
            to {
                transform: rotate(360deg);
            }
        }
        
        @keyframes ripple {
            0% {
                width: 100%;
                height: 100%;
                opacity: 0.8;
            }
            100% {
                width: 150%;
                height: 150%;
                opacity: 0;
            }
        }
        
        @keyframes scanline {
            0% {
                transform: translateX(-100%);
            }
            100% {
                transform: translateX(100%);
            }
        }
        
        @keyframes scanlineReverse {
            0% {
                transform: translateX(100%);
            }
            100% {
                transform: translateX(-100%);
            }
        }
        
        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% {
                transform: translateY(0);
            }
            40% {
                transform: translateY(-5px);
            }
            60% {
                transform: translateY(-2px);
            }
        }
        
        @keyframes pulsateText {
            0%, 100% {
                text-shadow: 0 0 10px rgba(255, 0, 0, 0.5);
            }
            50% {
                text-shadow: 0 0 20px rgba(255, 0, 0, 0.8), 0 0 5px rgba(255, 0, 0, 0.4);
            }
        }
        
        /* RESPONSIVE */
        @media (max-width: 768px) {
            .confirmation-container {
                padding: 2rem;
                width: 95%;
            }
            
            h1 {
                font-size: 2rem;
            }
            
            .success-icon-container {
                width: 80px;
                height: 80px;
            }
            
            .success-icon i {
                font-size: 40px;
            }
            
            .order-info {
                flex-direction: column;
                gap: 1.2rem;
                align-items: center;
            }
            
            .order-info div {
                align-items: center;
            }
            
            .total-row span:last-child {
                font-size: 1.3rem;
            }
            
            .home-btn {
                padding: 0.9rem 2rem;
                font-size: 1rem;
            }
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <!-- Conteneur de particules -->
    <div class="particles-container" id="particles-js"></div>
    
    <!-- Conteneur principal -->
    <div class="confirmation-container">
        <!-- Coins et bordures cyber -->
        <div class="cyber-border"></div>
        <div class="corner corner-top-left"></div>
        <div class="corner corner-top-right"></div>
        <div class="corner corner-bottom-left"></div>
        <div class="corner corner-bottom-right"></div>
        
        <div class="success-icon-container">
            <div class="success-icon">
                <i class="fas fa-check"></i>
            </div>
        </div>
        
        <h1>Commande Confirmée</h1>
        <p class="subtitle">Votre achat a été traité avec succès</p>
        
        <div class="order-info">
            <div class="order-number">
                <span>NUMÉRO DE COMMANDE</span>
                <strong>#<?php echo htmlspecialchars($order_id); ?></strong>
            </div>
            <div class="order-date">
                <span>DATE</span>
                <strong><?php echo $order_date; ?></strong>
            </div>
        </div>
        
        <div class="order-summary">
            <h2>Résumé de votre commande</h2>
            
            <div class="total-row">
                <span>Total</span>
                <span><?php echo number_format($total_price, 2); ?> €</span>
            </div>
        </div>
        
        <div class="actions">
            <a href="Acceuil.php" class="home-btn">
                <i class="fas fa-home"></i> Retour à l'accueil
            </a>
        </div>
    </div>

    <script>
        // Création des particules
        document.addEventListener('DOMContentLoaded', function() {
            const particlesContainer = document.getElementById('particles-js');
            
            // Créer des particules
            for (let i = 0; i < 70; i++) {
                createParticle();
            }
            
            function createParticle() {
                const particle = document.createElement('div');
                particle.classList.add('particle');
                
                // Paramètres aléatoires
                const size = Math.random() * 6 + 2;
                const posX = Math.random() * window.innerWidth;
                const posY = Math.random() * window.innerHeight;
                const opacity = Math.random() * 0.5 + 0.2;
                const duration = Math.random() * 30 + 10;
                const delay = Math.random() * 10;
                
                // Appliquer les styles
                particle.style.width = `${size}px`;
                particle.style.height = `${size}px`;
                particle.style.left = `${posX}px`;
                particle.style.top = `${posY}px`;
                particle.style.opacity = opacity;
                
                // Animation
                particle.style.animation = `
                    moveParticle ${duration}s linear infinite ${delay}s,
                    fadeParticle ${duration / 2}s ease-in-out infinite alternate ${delay}s
                `;
                
                particlesContainer.appendChild(particle);
            }
            
            // Ajouter les animations au style
            const style = document.createElement('style');
            style.innerHTML = `
                @keyframes moveParticle {
                    0% {
                        transform: translate(0, 0);
                    }
                    33% {
                        transform: translate(${Math.random() * 150 - 75}px, ${Math.random() * 150 - 75}px);
                    }
                    66% {
                        transform: translate(${Math.random() * 150 - 75}px, ${Math.random() * 150 - 75}px);
                    }
                    100% {
                        transform: translate(0, 0);
                    }
                }
                
                @keyframes fadeParticle {
                    0% {
                        opacity: 0.1;
                    }
                    100% {
                        opacity: 0.6;
                    }
                }
            `;
            document.head.appendChild(style);
            
            // Animation d'ambiance supplémentaire
            setInterval(function() {
                const flash = document.createElement('div');
                flash.style.position = 'fixed';
                flash.style.top = '0';
                flash.style.left = '0';
                flash.style.width = '100%';
                flash.style.height = '100%';
                flash.style.backgroundColor = 'rgba(255, 0, 0, 0.03)';
                flash.style.pointerEvents = 'none';
                flash.style.zIndex = '-1';
                flash.style.opacity = '0';
                flash.style.transition = 'opacity 0.1s ease-in-out';
                
                document.body.appendChild(flash);
                
                setTimeout(() => {
                    flash.style.opacity = '1';
                }, 10);
                
                setTimeout(() => {
                    flash.style.opacity = '0';
                }, 150);
                
                setTimeout(() => {
                    document.body.removeChild(flash);
                }, 300);
            }, 8000);
        });
    </script>
</body>
</html>