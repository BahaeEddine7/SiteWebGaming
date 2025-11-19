<?php
session_start();
require_once "config.php"; // Fichier qui contient la connexion à la base de données

$message = "";

// Activer l'affichage des erreurs pour déboguer
error_reporting(E_ALL);
ini_set('display_errors', 1);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST["login"])) {
        // Traitement de la connexion
        $email = trim($_POST["email"]);
        $password = $_POST["password"];

        $sql = "SELECT id, username, password_hash FROM users WHERE email = ?";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            die("Erreur de préparation : " . $conn->error);
        }
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $stmt->bind_result($id, $username, $hashed_password);
            $stmt->fetch();

            if (password_verify($password, $hashed_password)) {
                $_SESSION["user_id"] = $id;
                $_SESSION["username"] = $username;
                header("Location: Acceuil.php");
                exit();
            } else {
                $message = "Mot de passe incorrect.";
            }
        } else {
            $message = "Aucun compte trouvé avec cet email.";
        }
        $stmt->close();
    } elseif (isset($_POST["register"])) {
        // Traitement de l'inscription
        $username = trim($_POST["username"]);
        $email = trim($_POST["email"]);
        $password = $_POST["password"];
        $confirmPassword = $_POST["confirm_password"];

        if ($password !== $confirmPassword) {
            $message = "Les mots de passe ne correspondent pas.";
        } else {
            // Vérifier si l'email existe déjà
            $check_sql = "SELECT id FROM users WHERE email = ?";
            $check_stmt = $conn->prepare($check_sql);
            $check_stmt->bind_param("s", $email);
            $check_stmt->execute();
            $check_stmt->store_result();

            if ($check_stmt->num_rows > 0) {
                $message = "Cet email est déjà utilisé.";
            } else {
                // Hachage du mot de passe
                $password_hash = password_hash($password, PASSWORD_DEFAULT);

                // Insertion des données
                $sql = "INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)";
                $stmt = $conn->prepare($sql);
                if (!$stmt) {
                    die("Erreur de préparation : " . $conn->error);
                }
                $stmt->bind_param("sss", $username, $email, $password_hash);

                if ($stmt->execute()) {
                    $message = "Inscription réussie ! Vous pouvez maintenant vous connecter.";
                } else {
                    $message = "Erreur lors de l'inscription : " . $stmt->error;
                }
                $stmt->close();
            }
            $check_stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DarkRush - Connexion</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="connexion.css">
</head>
<body>
<?php if (!empty($message)): ?>
    <?php
    // Déterminer le type de message basé sur son contenu
    $messageType = "info";
    $icon = "fa-info-circle";
    
    if (strpos($message, "réussie") !== false) {
        $messageType = "success";
        $icon = "fa-check-circle";
    } elseif (
        strpos($message, "incorrect") !== false || 
        strpos($message, "Erreur") !== false ||
        strpos($message, "ne correspondent pas") !== false ||
        strpos($message, "déjà utilisé") !== false ||
        strpos($message, "Aucun compte") !== false
    ) {
        $messageType = "error";
        $icon = "fa-exclamation-circle";
    }
    ?>
    <div class="notification <?php echo $messageType; ?>">
        <i class="fas <?php echo $icon; ?>"></i>
        <?php echo $message; ?>
    </div>
    
    <script>
    // Faire disparaître la notification après 4 secondes
    setTimeout(function() {
        const notification = document.querySelector('.notification');
        notification.style.opacity = '0';
        setTimeout(() => {
            notification.style.display = 'none';
        }, 500);
    }, 4000);
    </script>
<?php endif; ?>
    <!-- Particles -->
    <div class="particles" id="particles"></div>

    <div class="login-container">
        <div class="login-image">
            <h1 id="side-title">Hello, Welcome!</h1>
            <p id="side-text">Don't have an account? Register now to join our community.</p>
            <button class="register-btn" id="toggle-form">Register</button>
        </div>
        
        <div class="login-form">
            <!-- Login Form -->
            <form id="login-form" action="Connexion.php" method="POST">
                <h2>Login</h2>
                <div class="form-group">
                    <input type="email" id="login-email" name="email" placeholder="Email" required>
                    <i class="fas fa-envelope"></i>
                </div>
                <div class="form-group">
                    <input type="password" id="login-password" name="password" placeholder="Password" required>
                    <i class="fas fa-lock"></i>
                </div>
                <button type="submit" class="btn-login" name="login" value="1">Login</button>
                <div class="login-footer">
                    <a href="#">Forgot Password?</a>
                </div>
                <div class="social-login">
                    <a href="#" title="Google"><i class="fab fa-google"></i></a>
                    <a href="#" title="Facebook"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" title="GitHub"><i class="fab fa-github"></i></a>
                    <a href="#" title="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                </div>
            </form>

            <!-- Registration Form -->
            <form id="registration-form" action="Connexion.php" method="POST" style="display: none;">
                <h2>Register</h2>
                <div class="form-group">
                    <input type="text" id="reg-username" name="username" placeholder="Username" required>
                    <i class="fas fa-user"></i>
                </div>
                <div class="form-group">
                    <input type="email" id="reg-email" name="email" placeholder="Email" required>
                    <i class="fas fa-envelope"></i>
                </div>
                <div class="form-group">
                    <input type="password" id="reg-password" name="password" placeholder="Password" required>
                    <i class="fas fa-lock"></i>
                </div>
                <div class="form-group">
                    <input type="password" id="confirm-password" name="confirm_password" placeholder="Confirm Password" required>
                    <i class="fas fa-lock"></i>
                </div>
                <button type="submit" class="btn-login" name="register" value="1">Register</button>
                <div class="social-login">
                    <a href="#" title="Google"><i class="fab fa-google"></i></a>
                    <a href="#" title="Facebook"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" title="GitHub"><i class="fab fa-github"></i></a>
                    <a href="#" title="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                </div>
            </form>
        </div>
    </div>

    <script src="connexion.js"></script>
</body>
</html>