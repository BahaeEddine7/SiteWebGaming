<?php
// Fichier: users.php - Gestion des utilisateurs
// Ce fichier gère la liste des utilisateurs, l'ajout, la modification des droits et la suppression
session_start();
require_once "config.php";

// Vérification de l'authentification admin
if (!isset($_SESSION["user_id"])) {
    header("Location: Connexion.php");
    exit();
}

// Vérification des droits admin
$user_id = $_SESSION["user_id"];
$check_admin = $conn->prepare("SELECT is_admin FROM users WHERE id = ?");
$check_admin->bind_param("i", $user_id);
$check_admin->execute();
$check_admin->store_result();

if ($check_admin->num_rows > 0) {
    $check_admin->bind_result($is_admin);
    $check_admin->fetch();
    
    if (!$is_admin) {
        header("Location: Acceuil.php");
        exit();
    }
} else {
    header("Location: Acceuil.php");
    exit();
}

// Traitement des actions
$message = "";
$messageType = "info";

// Supprimer un utilisateur
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = $_GET['delete'];
    
    // Empêcher la suppression de son propre compte
    if ($delete_id == $user_id) {
        $message = "Vous ne pouvez pas supprimer votre propre compte!";
        $messageType = "error";
    } else {
        $delete_user = $conn->prepare("DELETE FROM users WHERE id = ?");
        $delete_user->bind_param("i", $delete_id);
        
        if ($delete_user->execute()) {
            $message = "Utilisateur supprimé avec succès!";
            $messageType = "success";
        } else {
            $message = "Erreur lors de la suppression de l'utilisateur: " . $delete_user->error;
            $messageType = "error";
        }
        $delete_user->close();
    }
}

// Changer les droits d'un utilisateur
if (isset($_POST['update_role'])) {
    $update_id = $_POST['user_id'];
    $is_admin_value = isset($_POST['is_admin']) ? 1 : 0;
    
    // Empêcher de retirer ses propres droits admin
    if ($update_id == $user_id && $is_admin_value == 0) {
        $message = "Vous ne pouvez pas retirer vos propres droits d'administrateur!";
        $messageType = "error";
    } else {
        $update_role = $conn->prepare("UPDATE users SET is_admin = ? WHERE id = ?");
        $update_role->bind_param("ii", $is_admin_value, $update_id);
        
        if ($update_role->execute()) {
            $message = "Droits de l'utilisateur mis à jour avec succès!";
            $messageType = "success";
        } else {
            $message = "Erreur lors de la mise à jour des droits: " . $update_role->error;
            $messageType = "error";
        }
        $update_role->close();
    }
}

// Réinitialiser le mot de passe d'un utilisateur
if (isset($_POST['reset_password'])) {
    $reset_id = $_POST['user_id'];
    $new_password = bin2hex(random_bytes(8)); // Générer un mot de passe aléatoire
    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
    
    $update_password = $conn->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
    $update_password->bind_param("si", $hashed_password, $reset_id);
    
    if ($update_password->execute()) {
        $message = "Mot de passe réinitialisé avec succès! Nouveau mot de passe: " . $new_password;
        $messageType = "success";
    } else {
        $message = "Erreur lors de la réinitialisation du mot de passe: " . $update_password->error;
        $messageType = "error";
    }
    $update_password->close();
}

// Ajouter un nouvel utilisateur
if (isset($_POST['add_user'])) {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $is_admin_value = isset($_POST['is_admin']) ? 1 : 0;
    
    // Vérifier si l'utilisateur existe déjà
    $check_user = $conn->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
    $check_user->bind_param("ss", $username, $email);
    $check_user->execute();
    $check_user->store_result();
    
    if ($check_user->num_rows > 0) {
        $message = "Un utilisateur avec ce nom d'utilisateur ou cette adresse e-mail existe déjà!";
        $messageType = "error";
    } else {
        // Hacher le mot de passe
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Insérer le nouvel utilisateur
        $insert_user = $conn->prepare("INSERT INTO users (username, email, password_hash, is_admin) VALUES (?, ?, ?, ?)");
        $insert_user->bind_param("sssi", $username, $email, $hashed_password, $is_admin_value);
        
        if ($insert_user->execute()) {
            $message = "Utilisateur ajouté avec succès!";
            $messageType = "success";
        } else {
            $message = "Erreur lors de l'ajout de l'utilisateur: " . $insert_user->error;
            $messageType = "error";
        }
        $insert_user->close();
    }
    $check_user->close();
}

// Récupérer tous les utilisateurs
$users = [];
$query = "SELECT * FROM users ORDER BY id";
$result = $conn->query($query);

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Utilisateurs - GamingUniverse</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="admin.css">
    <!-- Styles spécifiques pour la gestion des utilisateurs -->
    <style>
        .role-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            text-align: center;
            display: inline-block;
        }
        
        .role-admin {
            background-color: rgba(255, 0, 0, 0.2);
            color: #ff0000;
            border: 1px solid rgba(255, 0, 0, 0.5);
        }
        
        .role-user {
            background-color: rgba(0, 123, 255, 0.2);
            color: #007bff;
            border: 1px solid rgba(0, 123, 255, 0.5);
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .checkbox-group input[type="checkbox"] {
            width: auto;
            margin-right: 8px;
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.7);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }
        
        .modal-content {
            background-color: rgba(20, 20, 20, 0.95);
            border-radius: 10px;
            padding: 2rem;
            width: 100%;
            max-width: 500px;
            box-shadow: 0 0 20px rgba(255, 0, 0, 0.3);
            position: relative;
            animation: modalFadeIn 0.3s ease;
        }
        
        @keyframes modalFadeIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .modal-content h2 {
            margin-bottom: 1.5rem;
            color: #ffffff;
            border-bottom: 1px solid rgba(255, 0, 0, 0.3);
            padding-bottom: 0.8rem;
        }
        
        .close-modal {
            position: absolute;
            top: 1rem;
            right: 1rem;
            font-size: 1.5rem;
            color: #aaaaaa;
            cursor: pointer;
            transition: color 0.3s ease;
        }
        
        .close-modal:hover {
            color: #ffffff;
        }
        
        .modal-actions {
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
            margin-top: 2rem;
        }
        
        .warning-text {
            color: #ffc107;
            font-style: italic;
            margin-top: 0.5rem;
        }
        
        .btn-reset {
            width: 30px;
            height: 30px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 5px;
            transition: all 0.3s ease;
            margin-right: 0.5rem;
            background-color: rgba(255, 193, 7, 0.2);
            color: #ffc107;
            border: none;
            cursor: pointer;
        }
        
        .btn-reset:hover {
            background-color: #ffc107;
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 3px 10px rgba(255, 193, 7, 0.5);
        }
        
        .btn-disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <nav class="sidebar">
            <div class="logo">
                <h2>GamingUniverse</h2>
                <p>Administration</p>
            </div>
            <ul>
                <li><a href="admin.php#dashboard"><i class="fas fa-tachometer-alt"></i> Tableau de bord</a></li>
                <li><a href="products.php"><i class="fas fa-box"></i> Produits</a></li>
                <li><a href="orders.php"><i class="fas fa-shopping-cart"></i> Commandes</a></li>
                <li class="active"><a href="users.php"><i class="fas fa-users"></i> Utilisateurs</a></li>
                <li><a href="settings.php"><i class="fas fa-cog"></i> Paramètres</a></li>
                <li><a href="Acceuil.php"><i class="fas fa-home"></i> Retour au site</a></li>
                <li><a href="connexion.php"><i class="fas fa-sign-out-alt"></i> Déconnexion</a></li>
            </ul>
        </nav>
        
        <main class="content">
            <header>
                <h1>Gestion des Utilisateurs</h1>
                <div class="user-info">
                    <span><?php echo isset($_SESSION["username"]) ? $_SESSION["username"] : "Admin"; ?></span>
                    <img src="user.webp" alt="User">
                </div>
            </header>
            
            <?php if (!empty($message)): ?>
                <div class="notification <?php echo $messageType; ?>">
                    <i class="fas <?php echo $messageType === 'success' ? 'fa-check-circle' : ($messageType === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle'); ?>"></i>
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
            
            <!-- Statistiques des utilisateurs -->
            <section class="dashboard-stats">
                <div class="stat-card">
                    <i class="fas fa-users"></i>
                    <div>
                        <h3>Total Utilisateurs</h3>
                        <p><?php echo count($users); ?></p>
                    </div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-user-shield"></i>
                    <div>
                        <h3>Administrateurs</h3>
                        <p>
                        <?php
                            $admin_count = 0;
                            foreach ($users as $user) {
                                if ($user['is_admin'] == 1) {
                                    $admin_count++;
                                }
                            }
                            echo $admin_count;
                        ?>
                        </p>
                    </div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-user"></i>
                    <div>
                        <h3>Utilisateurs</h3>
                        <p><?php echo count($users) - $admin_count; ?></p>
                    </div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-calendar-alt"></i>
                    <div>
                        <h3>Dernier Inscrit</h3>
                        <p>
                        <?php
                            $latest_date = null;
                            foreach ($users as $user) {
                                if ($latest_date === null || strtotime($user['created_at']) > strtotime($latest_date)) {
                                    $latest_date = $user['created_at'];
                                }
                            }
                            echo $latest_date ? date('d/m/Y', strtotime($latest_date)) : 'N/A';
                        ?>
                        </p>
                    </div>
                </div>
            </section>
            
            <section id="users" class="users-section">
                <div class="section-header">
                    <h2>Gérer les utilisateurs</h2>
                    <button id="showAddForm" class="btn-add"><i class="fas fa-plus"></i> Ajouter un utilisateur</button>
                </div>
                
                <!-- Formulaire d'ajout d'utilisateur -->
                <div id="addUserForm" class="add-product-form" style="display: none;">
                    <h3>Ajouter un nouvel utilisateur</h3>
                    <form action="users.php" method="POST">
                        <div class="form-group">
                            <label for="username">Nom d'utilisateur</label>
                            <input type="text" id="username" name="username" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="password">Mot de passe</label>
                            <input type="password" id="password" name="password" required>
                        </div>
                        
                        <div class="form-group checkbox-group">
                            <input type="checkbox" id="is_admin" name="is_admin">
                            <label for="is_admin">Administrateur</label>
                        </div>
                        
                        <div class="form-actions">
                            <button type="button" id="cancelAdd" class="btn-cancel">Annuler</button>
                            <button type="submit" name="add_user" class="btn-submit">Ajouter l'utilisateur</button>
                        </div>
                    </form>
                </div>
                
                <!-- Filtres de recherche -->
                <div class="filter-controls">
                    <div class="search-box">
                        <input type="text" id="searchUser" placeholder="Rechercher un utilisateur...">
                        <i class="fas fa-search"></i>
                    </div>
                    <div class="filter-dropdown">
                        <select id="roleFilter">
                            <option value="">Tous les rôles</option>
                            <option value="admin">Administrateurs</option>
                            <option value="user">Utilisateurs standard</option>
                        </select>
                    </div>
                </div>
                
                <!-- Liste des utilisateurs -->
                <div class="users-list">
                    <table id="usersTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nom d'utilisateur</th>
                                <th>Email</th>
                                <th>Date d'inscription</th>
                                <th>Rôle</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($users)): ?>
                                <tr>
                                    <td colspan="6" class="no-data">Aucun utilisateur disponible</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($users as $user_data): ?>
<tr 
    data-role="<?php echo $user_data['is_admin'] ? 'admin' : 'user'; ?>"
    data-name="<?php echo htmlspecialchars($user_data['username']); ?>"
    data-email="<?php echo htmlspecialchars($user_data['email']); ?>"
>
    <td><?php echo $user_data['id']; ?></td>
    <td><?php echo htmlspecialchars($user_data['username']); ?></td>
    <td><?php echo htmlspecialchars($user_data['email']); ?></td>
    <td><?php echo date('d/m/Y', strtotime($user_data['created_at'])); ?></td>
    <td>
        <span class="role-badge <?php echo $user_data['is_admin'] ? 'role-admin' : 'role-user'; ?>">
            <?php echo $user_data['is_admin'] ? 'Administrateur' : 'Utilisateur'; ?>
        </span>
    </td>
    <td class="actions">
        <button class="btn-edit" onclick="showEditModal(<?php echo $user_data['id']; ?>, '<?php echo htmlspecialchars($user_data['username']); ?>', <?php echo $user_data['is_admin']; ?>)" title="Modifier le rôle">
            <i class="fas fa-user-edit"></i>
        </button>
        
        <button class="btn-reset" onclick="showResetModal(<?php echo $user_data['id']; ?>, '<?php echo htmlspecialchars($user_data['username']); ?>')" title="Réinitialiser le mot de passe">
            <i class="fas fa-key"></i>
        </button>
        
        <?php if ($user_data['id'] != $user_id): // Empêcher la suppression de son propre compte ?>
        <a href="users.php?delete=<?php echo $user_data['id']; ?>" class="btn-delete" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur?');" title="Supprimer">
            <i class="fas fa-trash"></i>
        </a>
        <?php else: ?>
        <button class="btn-delete disabled" title="Vous ne pouvez pas supprimer votre propre compte" disabled>
            <i class="fas fa-trash"></i>
        </button>
        <?php endif; ?>
    </td>
</tr>
<?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
            
            <!-- Modal pour modifier le rôle -->
            <div id="editRoleModal" class="modal">
                <div class="modal-content">
                    <span class="close-modal">&times;</span>
                    <h2>Modifier le rôle</h2>
                    <form action="users.php" method="POST">
                        <input type="hidden" id="edit_user_id" name="user_id">
                        <p>Modifier le rôle de <strong id="edit_username"></strong></p>
                        
                        <div class="form-group checkbox-group">
                            <input type="checkbox" id="edit_is_admin" name="is_admin">
                            <label for="edit_is_admin">Administrateur</label>
                        </div>
                        
                        <div class="modal-actions">
                            <button type="button" class="btn-cancel close-modal">Annuler</button>
                            <button type="submit" name="update_role" class="btn-submit">Mettre à jour</button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Modal pour réinitialiser le mot de passe -->
            <div id="resetPasswordModal" class="modal">
                <div class="modal-content">
                    <span class="close-modal">&times;</span>
                    <h2>Réinitialiser le mot de passe</h2>
                    <form action="users.php" method="POST">
                        <input type="hidden" id="reset_user_id" name="user_id">
                        <p>Êtes-vous sûr de vouloir réinitialiser le mot de passe de <strong id="reset_username"></strong> ?</p>
                        <p class="warning-text">Un nouveau mot de passe aléatoire sera généré et affiché.</p>
                        
                        <div class="modal-actions">
                            <button type="button" class="btn-cancel close-modal">Annuler</button>
                            <button type="submit" name="reset_password" class="btn-submit">Réinitialiser</button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
    
    <script>
    // Afficher/masquer le formulaire d'ajout
    document.getElementById('showAddForm').addEventListener('click', function() {
        document.getElementById('addUserForm').style.display = 'block';
    });
    
    document.getElementById('cancelAdd').addEventListener('click', function() {
        document.getElementById('addUserForm').style.display = 'none';
    });
    
    // Filtrer les utilisateurs par rôle
    document.getElementById('roleFilter').addEventListener('change', function() {
        const role = this.value;
        const rows = document.querySelectorAll('#usersTable tbody tr');
        
        rows.forEach(row => {
            if (!role || row.dataset.role === role) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    });
    
    // Recherche d'utilisateurs
    document.getElementById('searchUser').addEventListener('input', function() {
    const searchTerm = this.value.toLowerCase();
    const rows = document.querySelectorAll('#usersTable tbody tr');
    
    rows.forEach(row => {
        // Ignorer les lignes qui ne sont pas des utilisateurs
        if (row.classList.contains('no-data')) return;
        
        const username = row.cells[1].textContent.toLowerCase();
        const email = row.cells[2].textContent.toLowerCase();
        
        if (username.includes(searchTerm) || email.includes(searchTerm)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
        });
    });
    
    // Modal pour modifier le rôle
    function showEditModal(userId, username, isAdmin) {
        document.getElementById('edit_user_id').value = userId;
        document.getElementById('edit_username').textContent = username;
        document.getElementById('edit_is_admin').checked = isAdmin === 1;
        
        document.getElementById('editRoleModal').style.display = 'flex';
    }
    
    // Modal pour réinitialiser le mot de passe
    function showResetModal(userId, username) {
        document.getElementById('reset_user_id').value = userId;
        document.getElementById('reset_username').textContent = username;
        
        document.getElementById('resetPasswordModal').style.display = 'flex';
    }
    
    // Fermer les modals
    document.querySelectorAll('.close-modal').forEach(function(element) {
        element.addEventListener('click', function() {
            document.getElementById('editRoleModal').style.display = 'none';
            document.getElementById('resetPasswordModal').style.display = 'none';
        });
    });
    
    // Fermer les modals en cliquant à l'extérieur
    window.addEventListener('click', function(event) {
        if (event.target === document.getElementById('editRoleModal')) {
            document.getElementById('editRoleModal').style.display = 'none';
        }
        if (event.target === document.getElementById('resetPasswordModal')) {
            document.getElementById('resetPasswordModal').style.display = 'none';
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

    // Fonction de recherche d'utilisateurs
function searchUsers() {
    const searchTerm = document.getElementById('searchUser').value.toLowerCase();
    const rows = document.querySelectorAll('#usersTable tbody tr');
    
    rows.forEach(row => {
        // Ignorer la ligne "Aucun utilisateur disponible" si elle existe
        if (row.classList.contains('no-users')) return;
        
        // Récupérer les données de l'utilisateur (nom, email, etc.)
        const userName = row.getAttribute('data-name')?.toLowerCase() || '';
        const userEmail = row.getAttribute('data-email')?.toLowerCase() || '';
        const userRole = row.getAttribute('data-role')?.toLowerCase() || '';
        
        // Vérifier si le terme de recherche correspond à l'une des données
        if (userName.includes(searchTerm) || 
            userEmail.includes(searchTerm) || 
            userRole.includes(searchTerm)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

// Attacher l'événement de recherche à l'entrée de recherche
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('searchUser');
    if (searchInput) {
        searchInput.addEventListener('input', searchUsers);
    }
    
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
});

    </script>
</body>

<style>
/* STYLES POUR CORRIGER LE PROBLÈME DE FILTRAGE */
.products-list {
    overflow-x: auto;
    margin-top: 20px;
}

.filter-controls {
    display: flex;
    gap: 15px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}

.search-box {
    position: relative;
    flex: 1;
    min-width: 200px;
}

.search-box input {
    width: 100%;
    padding: 10px 35px 10px 15px;
    border: 1px solid #ddd;
    border-radius: 4px;
}

.search-box i {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: #777;
}

.filter-dropdown,
.sort-dropdown {
    min-width: 180px;
}

.filter-dropdown select,
.sort-dropdown select {
    width: 100%;
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 4px;
}

/* SUPPRIMER LE CODE EN BAS */
body::after {
    display: none !important;
    content: none !important;
}

.add-to-cart, .cart-count {
    display: none !important;
}

/* FIX POUR LA MODAL */
.modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.7);
    z-index: 9999;
    justify-content: center;
    align-items: center;
}

.modal-content {
    background-color: black;
    padding: 25px;
    border-radius: 8px;
    width: 80%;
    max-width: 800px;
    max-height: 90vh;
    overflow-y: auto;
    position: relative;
}

/* AUTRES CORRECTIONS DE STYLE */
.product-thumbnail {
    width: 50px;
    height: 50px;
    object-fit: cover;
    border-radius: 4px;
}

.notification {
    z-index: 9998 !important;
}
</style>
</html>
