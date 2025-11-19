<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gaming Universe - Contact</title>
    <link href="contact.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <!-- Particles -->
    <div class="particles" id="particles"></div>

    <div class="contact-container">
        <div class="contact-sidebar">
            <h1 id="side-title">Contactez-Nous</h1>
            <p id="side-text">Une question, un problème ? Notre équipe est à votre écoute pour vous aider.</p>
            <button class="continue-btn" id="continue-shopping">Retour à l'accueil</button>
        </div>
        
        <div class="contact-content">
            <h2>Formulaire de Contact</h2>
            
            <form action="submit_contact.php" method="post" id="contact-form">
                <div class="form-group">
                    <label for="nom"><i class="fas fa-user"></i> Nom</label>
                    <input type="text" id="nom" name="nom" required placeholder="Votre nom">
                </div>
                
                <div class="form-group">
                    <label for="email"><i class="fas fa-envelope"></i> Email</label>
                    <input type="email" id="email" name="email" required placeholder="Votre adresse email">
                </div>
                
                <div class="form-group">
                    <label for="sujet"><i class="fas fa-tag"></i> Sujet</label>
                    <select id="sujet" name="sujet">
                        <option value="question">Question générale</option>
                        <option value="commande">Problème de commande</option>
                        <option value="technique">Support technique</option>
                        <option value="autre">Autre</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="message"><i class="fas fa-comment"></i> Message</label>
                    <textarea id="message" name="message" rows="5" required placeholder="Détaillez votre demande ici..."></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="submit-btn">
                        Envoyer le message <i class="fas fa-paper-plane"></i>
                    </button>
                </div>
            </form>
            
            <div class="contact-info">
                <div class="info-item">
                    <i class="fas fa-clock"></i>
                    <div>
                        <h3>Heures d'ouverture</h3>
                        <p>Lun-Ven: 9h-18h | Sam: 10h-17h</p>
                    </div>
                </div>
                
                <div class="info-item">
                    <i class="fas fa-phone-alt"></i>
                    <div>
                        <h3>Téléphone</h3>
                        <p>+33 1 23 45 67 89</p>
                    </div>
                </div>
                
                <div class="info-item">
                    <i class="fas fa-envelope"></i>
                    <div>
                        <h3>Email</h3>
                        <p>support@gaminguniverseshop.fr</p>
                    </div>
                </div>
            </div>
            
            <div class="social-media">
                <h3>Suivez-nous</h3>
                <div class="social-icons">
                    <a href="#" class="social-icon"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" class="social-icon"><i class="fab fa-twitter"></i></a>
                    <a href="#" class="social-icon"><i class="fab fa-instagram"></i></a>
                    <a href="#" class="social-icon"><i class="fab fa-discord"></i></a>
                    <a href="#" class="social-icon"><i class="fab fa-twitch"></i></a>
                </div>
            </div>
        </div>
    </div>
    <script src="contact.js"></script>
</body>
</html>