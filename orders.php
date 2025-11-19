<?php
// Fichier: orders.php - Gestion des commandes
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

// MODIFICATION: Définir TOUTES les commandes comme "completed"
$check_all_orders = $conn->prepare("UPDATE orders SET status = 'completed'");
$check_all_orders->execute();
$check_all_orders->close();

// Récupérer toutes les commandes avec les infos utilisateur
$orders = [];
// MODIFICATION: Récupérer uniquement les commandes terminées
$query = "SELECT o.*, u.username, u.email FROM orders o 
          LEFT JOIN users u ON o.user_id = u.id 
          WHERE o.status = 'completed'
          ORDER BY o.order_date DESC";
$result = $conn->query($query);

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $orders[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Commandes - GamingUniverse</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="admin.css">
    <style>
        /* Styles spécifiques à la page des commandes */
        /* Base styles améliorés */
:root {
  --primary-color: #ff3e3e;
  --primary-dark: #cc0000;
  --primary-light: rgba(255, 62, 62, 0.2);
  --secondary-color: #2b2f8e;
  --accent-color: #00ccff;
  --dark-bg: #121212;
  --dark-surface: #1e1e1e;
  --dark-surface-light: #2a2a2a;
  --text-primary: #ffffff;
  --text-secondary: #cccccc;
  --text-muted: #999999;
  --success-color: #28a745;
  --info-color: #00ccff;
  --warning-color: #ffc107;
  --danger-color: #dc3545;
  --border-radius: 12px;
  --shadow-color: rgba(0, 0, 0, 0.5);
  --transition-speed: 0.3s;
}

* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
  font-family: 'Segoe UI', 'Roboto', sans-serif;
  
}



body::before {
  content: '';
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background-image: url('data:image/svg+xml;utf8,<svg viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg"><rect width="100" height="100" fill="none" stroke="rgba(255,255,255,0.03)" stroke-width="0.5"/></svg>');
  background-size: 50px 50px;
  pointer-events: none;
  z-index: -1;
}

.admin-container {
  display: flex;
  width: 100%;
  min-height: 100vh;
}

table th, table td {
  padding: 1rem;
  text-align: left; /* ou center selon votre préférence */
}

/* Définir des largeurs fixes pour les colonnes */
th:nth-child(1), td:nth-child(1) { width: 10%; } /* ID */
th:nth-child(2), td:nth-child(2) { width: 30%; } /* CLIENT */
th:nth-child(3), td:nth-child(3) { width: 20%; } /* MONTANT */
th:nth-child(4), td:nth-child(4) { width: 20%; } /* DATE */
th:nth-child(5), td:nth-child(5) { width: 20%; } /* STATUT */
/* Contenu principal */
.content {
  flex: 1;
  margin-left: 280px;
  padding: 2rem;
  position: relative;
  max-width: calc(100% - 280px);
}

header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 2rem;
  padding-bottom: 1rem;
  border-bottom: 1px solid rgba(255, 255, 255, 0.05);
}

header h1 {
  font-size: 1.8rem;
  font-weight: 700;
  color: var(--text-primary);
  position: relative;
  display: inline-block;
}



.user-info {
  display: flex;
  align-items: center;
  cursor: pointer;
  padding: 0.5rem 1rem;
  border-radius: var(--border-radius);
  background: rgba(30, 30, 30, 0.6);
  border: 1px solid rgba(255, 255, 255, 0.05);
  transition: all var(--transition-speed) ease;
}

.user-info:hover {
  background: rgba(40, 40, 40, 0.6);
  transform: translateY(-2px);
  box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
}

.user-info span {
  margin-right: 0.8rem;
  font-weight: 500;
  color: var(--text-primary);
}

.user-info img {
  width: 36px;
  height: 36px;
  border-radius: 50%;
  object-fit: cover;
  border: 2px solid var(--primary-color);
}

/* Notifications */
.notification {
  background: rgba(30, 30, 30, 0.8);
  border-radius: var(--border-radius);
  padding: 1rem 1.5rem;
  margin-bottom: 2rem;
  display: flex;
  align-items: center;
  border-left: 4px solid var(--info-color);
  animation: slideInNotification 0.5s ease forwards;
  backdrop-filter: blur(10px);
  -webkit-backdrop-filter: blur(10px);
  box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
  transition: opacity 0.5s ease;
}

@keyframes slideInNotification {
  from {
    transform: translateY(-20px);
    opacity: 0;
  }
  to {
    transform: translateY(0);
    opacity: 1;
  }
}

.notification i {
  font-size: 1.2rem;
  margin-right: 1rem;
  color: var(--info-color);
}

.notification.success {
  border-left-color: var(--success-color);
}

.notification.success i {
  color: var(--success-color);
}

.notification.error {
  border-left-color: var(--danger-color);
}

.notification.error i {
  color: var(--danger-color);
}

/* Stats boxes avec animations améliorées */
.order-stats {
  display: flex;
  justify-content: space-between;
  gap: 1.2rem;
  margin-bottom: 2rem;
  flex-wrap: wrap;
}

.stat-box {
  flex: 1;
  min-width: 200px;
  background: linear-gradient(145deg, rgba(30, 30, 30, 0.7), rgba(25, 25, 25, 0.9));
  border-radius: var(--border-radius);
  padding: 1.5rem;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  text-align: center;
  transition: all var(--transition-speed) ease;
  position: relative;
  overflow: hidden;
  box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
  border: 1px solid rgba(255, 255, 255, 0.03);
  z-index: 1;
}

.stat-box::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: linear-gradient(145deg, rgba(255, 255, 255, 0.03), transparent);
  z-index: -1;
}

.stat-box::after {
  content: '';
  position: absolute;
  bottom: -30%;
  right: -30%;
  width: 60%;
  height: 60%;
  background: radial-gradient(circle, rgba(255, 255, 255, 0.05) 0%, transparent 70%);
  z-index: -1;
  opacity: 0;
  transition: all 0.5s ease;
}

.stat-box:hover {
  transform: translateY(-7px);
  box-shadow: 0 15px 30px rgba(0, 0, 0, 0.3);
}

.stat-box:hover::after {
  opacity: 1;
  bottom: -20%;
  right: -20%;
}

.stat-box i {
  font-size: 1.5rem;
  margin-bottom: 0.8rem;
  color: var(--accent-color);
  background: rgba(0, 204, 255, 0.1);
  width: 50px;
  height: 50px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all var(--transition-speed) ease;
}

.stat-box:hover i {
  transform: scale(1.1);
  background: rgba(0, 204, 255, 0.15);
}

.stat-box .value {
  font-size: 2rem;
  font-weight: 700;
  margin: 0.3rem 0 0.5rem;
  background: linear-gradient(90deg, #ffffff, #cccccc);
  -webkit-background-clip: text;
  background-clip: text;
  -webkit-text-fill-color: transparent;
  position: relative;
  display: inline-block;
}

.stat-box .value::after {
  content: '';
  position: absolute;
  left: 50%;
  bottom: -5px;
  width: 0;
  height: 2px;
  background: var(--accent-color);
  transform: translateX(-50%);
  transition: width var(--transition-speed) ease;
}

.stat-box:hover .value::after {
  width: 50%;
}

.stat-box .label {
  font-size: 0.9rem;
  color: var(--text-secondary);
  font-weight: 500;
  text-transform: uppercase;
  letter-spacing: 1px;
}

.stat-completed i {
  color: var(--success-color);
  background: rgba(40, 167, 69, 0.1);
}

.stat-completed:hover i {
  background: rgba(40, 167, 69, 0.15);
}

.stat-completed .value {
  background: linear-gradient(90deg, var(--success-color), #85d8a3);
  -webkit-background-clip: text;
  background-clip: text;
  -webkit-text-fill-color: transparent;
}

.stat-completed .value::after {
  background: var(--success-color);
}

.stat-revenue i {
  color: var(--warning-color);
  background: rgba(255, 193, 7, 0.1);
}

.stat-revenue:hover i {
  background: rgba(255, 193, 7, 0.15);
}

.stat-revenue .value {
  background: linear-gradient(90deg, var(--warning-color), #ffe083);
  -webkit-background-clip: text;
  background-clip: text;
  -webkit-text-fill-color: transparent;
}

.stat-revenue .value::after {
  background: var(--warning-color);
}

/* Onglets de filtre */
.filter-tabs {
  display: flex;
  margin-bottom: 2rem;
  overflow-x: auto;
  padding-bottom: 0.5rem;
  border-bottom: 1px solid rgba(255, 62, 62, 0.2);
  scrollbar-width: thin;
  scrollbar-color: var(--primary-color) transparent;
}

.filter-tabs::-webkit-scrollbar {
  height: 5px;
}

.filter-tabs::-webkit-scrollbar-track {
  background: rgba(30, 30, 30, 0.3);
  border-radius: 10px;
}

.filter-tabs::-webkit-scrollbar-thumb {
  background: var(--primary-color);
  border-radius: 10px;
}

.filter-tab {
  padding: 0.8rem 1.8rem;
  cursor: pointer;
  transition: all var(--transition-speed) ease;
  border-radius: var(--border-radius) var(--border-radius) 0 0;
  margin-right: 0.8rem;
  white-space: nowrap;
  color: var(--text-secondary);
  position: relative;
  overflow: hidden;
  font-weight: 500;
  background: rgba(30, 30, 30, 0.3);
  display: flex;
  align-items: center;
  text-decoration: none;
}


.filter-tab:hover {
  background: rgba(40, 40, 40, 0.5);
  color: var(--text-primary);
}

.filter-tab:hover::before {
  width: 100%;
}

.filter-tab.active {
  background: rgba(255, 62, 62, 0.15);
  color: var(--text-primary);
  border-bottom: none;
}

.filter-tab.active::before {
  width: 100%;
}

.filter-tab .count {
  background: rgba(255, 255, 255, 0.1);
  font-size: 0.75rem;
  border-radius: 20px;
  padding: 0.1rem 0.5rem;
  margin-left: 0.5rem;
  transition: all var(--transition-speed) ease;
}

.filter-tab:hover .count,
.filter-tab.active .count {
  background: rgba(255, 62, 62, 0.3);
}

/* Liste des produits/commandes */
.products-list {
  background: rgba(30, 30, 30, 0.5);
  border-radius: var(--border-radius);
  padding: 1.5rem;
  box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
  border: 1px solid rgba(255, 255, 255, 0.03);
  overflow: hidden;
  position: relative;
}

.products-list::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: linear-gradient(145deg, rgba(255, 255, 255, 0.03), transparent);
  pointer-events: none;
}

table {
  width: 100%;
  border-collapse: separate;
  border-spacing: 0 0.5rem;
}

table thead tr {
  background: rgba(20, 20, 20, 0.5);
}

table th {
  padding: 1rem;
  text-align: left;
  font-weight: 600;
  color: var(--text-secondary);
  text-transform: uppercase;
  font-size: 0.8rem;
  letter-spacing: 1px;
}

table th:first-child {
  border-radius: var(--border-radius) 0 0 var(--border-radius);
  padding-left: 1.5rem;
}

table th:last-child {
  border-radius: 0 var(--border-radius) var(--border-radius) 0;
  text-align: center;
}

table tbody tr {
  background: rgba(40, 40, 40, 0.4);
  transition: all var(--transition-speed) ease;
  cursor: pointer;
  position: relative;
  overflow: hidden;
  transform-origin: center;
}

table tbody tr::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  width: 3px;
  height: 100%;
  background: var(--primary-color);
  transform: scaleY(0);
  transform-origin: bottom;
  transition: transform var(--transition-speed) ease;
}

table tbody tr:hover {
  background: rgba(50, 50, 50, 0.5);
  transform: scale(1.01);
  box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
  z-index: 10;
}

table tbody tr:hover::before {
  transform: scaleY(1);
}

table td {
  padding: 1rem;
  color: var(--text-primary);
  transition: all var(--transition-speed) ease;
  border-top: 1px solid rgba(255, 255, 255, 0.02);
  border-bottom: 1px solid rgba(255, 255, 255, 0.02);
}

table td:first-child {
  border-left: 1px solid rgba(255, 255, 255, 0.02);
  border-radius: var(--border-radius) 0 0 var(--border-radius);
  padding-left: 1.5rem;
  font-weight: 600;
}

table td:last-child {
  border-right: 1px solid rgba(255, 255, 255, 0.02);
  border-radius: 0 var(--border-radius) var(--border-radius) 0;
  text-align: center;
}

table tr:hover td {
  color: #ffffff;
}

table td small {
  display: block;
  color: var(--text-muted);
  font-size: 0.8rem;
  margin-top: 0.3rem;
}

/* Badges de statut */
.status-badge {
  padding: 0.5rem 1rem;
  border-radius: 30px;
  font-size: 0.8rem;
  font-weight: 600;
  text-align: center;
  display: inline-block;
  width: 120px;
  position: relative;
  overflow: hidden;
  transition: all var(--transition-speed) ease;
  box-shadow: 0 3px 8px rgba(0, 0, 0, 0.1);
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.status-badge::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: linear-gradient(90deg, rgba(255, 255, 255, 0.1), transparent);
  transform: translateX(-100%);
  transition: transform 0.5s ease;
}

tr:hover .status-badge::before {
  transform: translateX(100%);
}

.status-completed {
  background: linear-gradient(145deg, rgba(40, 167, 69, 0.2), rgba(40, 167, 69, 0.1));
  color: #85d8a3;
  border: 1px solid rgba(40, 167, 69, 0.3);
}

/* Détails de commande */
.order-details {
  background: linear-gradient(145deg, rgba(30, 30, 30, 0.7), rgba(25, 25, 25, 0.9));
  border-radius: var(--border-radius);
  padding: 2rem;
  margin-top: 2rem;
  display: none;
  animation: slideDown 0.5s ease forwards;
  border: 1px solid rgba(255, 255, 255, 0.03);
  box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
  position: relative;
  overflow: hidden;
}

@keyframes slideDown {
  from {
    opacity: 0;
    transform: translateY(-20px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.order-details::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: linear-gradient(145deg, rgba(255, 255, 255, 0.03), transparent);
  pointer-events: none;
}

.order-products h4 {
  margin-bottom: 1rem;
  font-weight: 500;
  color: var(--text-secondary);
  position: relative;
  display: inline-block;
  padding-bottom: 0.5rem;
}

.order-products h4::after {
  content: '';
  position: absolute;
  left: 0;
  bottom: 0;
  width: 50px;
  height: 2px;
  background: var(--primary-color);
  border-radius: 10px;
}

.order-total {
  font-size: 1.3rem;
  font-weight: 700;
  color: var(--text-primary);
  margin-top: 1.5rem;
  text-align: right;
  background: linear-gradient(90deg, #ffffff, #cccccc);
  -webkit-background-clip: text;
  background-clip: text;
  -webkit-text-fill-color: transparent;
}

/* Message d'absence de données */
.no-data {
  padding: 3rem 2rem;
  text-align: center;
  opacity: 0.7;
}

.no-data i {
  font-size: 3rem;
  color: var(--text-muted);
  margin-bottom: 1rem;
  display: block;
}

.no-data p {
  font-size: 1.1rem;
  color: var(--text-secondary);
}

/* Animations supplémentaires */
@keyframes pulse {
  0% {
    transform: scale(1);
  }
  50% {
    transform: scale(1.05);
  }
  100% {
    transform: scale(1);
  }
}

@keyframes fadeIn {
  from {
    opacity: 0;
  }
  to {
    opacity: 1;
  }
}

/* Animation pour les nouvelles commandes */
tr.new-order {
  animation: pulse 0.5s ease-in-out, highlight 2s ease;
}

@keyframes highlight {
  0% {
    background: rgba(255, 62, 62, 0.2);
  }
  100% {
    background: rgba(40, 40, 40, 0.4);
  }
}

/* Media queries améliorées */
@media (max-width: 1200px) {
  .stat-box {
    min-width: calc(33.333% - 1rem);
  }
}

@media (max-width: 992px) {
  .sidebar {
    width: 240px;
    transform: translateX(0);
  }
  
  .content {
    margin-left: 240px;
    max-width: calc(100% - 240px);
  }
  
  .stat-box {
    min-width: calc(50% - 1rem);
  }
}

@media (max-width: 768px) {
  .sidebar {
    width: 70px;
    transform: translateX(0);
  }
  
  .sidebar .logo h2,
  .sidebar .logo p,
  .sidebar ul li a span {
    display: none;
  }
  
  .sidebar ul li a {
    justify-content: center;
    padding: 1rem;
  }
  
  .sidebar ul li a i {
    margin-right: 0;
    font-size: 1.3rem;
  }
  
  .content {
    margin-left: 70px;
    max-width: calc(100% - 70px);
    padding: 1.5rem 1rem;
  }
  
  table th, table td {
    padding: 0.8rem 0.5rem;
  }
  
  table td:first-child {
    padding-left: 0.8rem;
  }
  
  .user-info span {
    display: none;
  }
  
  .order-stats {
    gap: 1rem;
  }
}

@media (max-width: 576px) {
  .stat-box {
    min-width: 100%;
  }
  
  .content {
    padding: 1rem 0.5rem;
  }
  
  table {
    display: block;
    overflow-x: auto;
  }
  
  header {
    flex-direction: column;
    align-items: flex-start;
    gap: 1rem;
  }
  
  .user-info {
    align-self: flex-end;
  }
}

/* Effet de survol pour les actions */
.btn-action {
  background: transparent;
  border: none;
  width: 36px;
  height: 36px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  color: var(--text-muted);
  cursor: pointer;
  transition: all var(--transition-speed) ease;
  margin: 0 0.2rem;
}

.btn-action:hover {
  background: rgba(255, 255, 255, 0.1);
  color: var(--text-primary);
  transform: translateY(-2px);
}

.btn-view:hover {
  color: var(--info-color);
}

.btn-edit:hover {
  color: var(--warning-color);
}

.btn-delete:hover {
  color: var(--danger-color);
}

/* Ajouter une touche de modernité avec des effets de surbrillance */
.content::after {
  content: '';
  position: fixed;
  width: 300px;
  height: 300px;
  background: radial-gradient(circle, var(--primary-color) 0%, transparent 70%);
  top: 10%;
  right: 5%;
  opacity: 0.03;
  filter: blur(50px);
  z-index: -1;
  pointer-events: none;
  animation: floatGlow 15s infinite alternate ease-in-out;
}

.content::before {
  content: '';
  position: fixed;
  width: 250px;
  height: 250px;
  background: radial-gradient(circle, var(--accent-color) 0%, transparent 70%);
  bottom: 10%;
  left: 25%;
  opacity: 0.02;
  filter: blur(40px);
  z-index: -1;
  pointer-events: none;
  animation: floatGlow 20s infinite alternate-reverse ease-in-out;
}

@keyframes floatGlow {
  0% {
    transform: translate(0, 0);
  }
  50% {
    transform: translate(-30px, 20px);
  }
  100% {
    transform: translate(30px, -20px);
  }
}

/* Loader pour les actions asynchrones */
.loader {
  width: 24px;
  height: 24px;
  border: 2px solid rgba(255, 255, 255, 0.3);
  border-radius: 50%;
  border-top-color: var(--primary-color);
  animation: spin 0.8s linear infinite;
  display: inline-block;
  vertical-align: middle;
  margin-right: 0.5rem;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

/* Amélioration des tableaux avec alternance de couleurs */
table tbody tr:nth-child(odd) {
  background: rgba(35, 35, 35, 0.4);
}

table tbody tr:nth-child(even) {
  background: rgba(45, 45, 45, 0.4);
}

/* Effet de transition entre les pages */
.page-transition {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: var(--dark-bg);
  z-index: 1000;
  transform: translateY(100%);
  pointer-events: none;
}

.page-transition.active {
  animation: pageTransition 0.6s ease-in-out forwards;
}

@keyframes pageTransition {
  0% {
    transform: translateY(100%);
  }
  100% {
    transform: translateY(0);
  }
}

/* Bouton d'action flottant */
.floating-action {
  position: fixed;
  bottom: 2rem;
  right: 2rem;
  width: 60px;
  height: 60px;
  border-radius: 50%;
  background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
  color: white;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  box-shadow: 0 5px 15px rgba(255, 0, 0, 0.3);
  transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
  z-index: 100;
  border: none;
}

.floating-action:hover {
  transform: scale(1.1) rotate(90deg);
  box-shadow: 0 7px 20px rgba(255, 0, 0, 0.4);
}

.floating-action i {
  font-size: 1.5rem;
}

/* Animation pour les boutons */
.btn {
  padding: 0.7rem 1.5rem;
  border-radius: var(--border-radius);
  font-weight: 500;
  cursor: pointer;
  transition: all 0.3s ease;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border: none;
  outline: none;
  position: relative;
  overflow: hidden;
  text-decoration: none;
}

.btn::before {
  content: '';
  position: absolute;
  top: 50%;
  left: 50%;
  width: 0;
  height: 0;
  background: rgba(255, 255, 255, 0.1);
  border-radius: 50%;
  transform: translate(-50%, -50%);
  transition: width 0.5s ease, height 0.5s ease;
}

.btn:hover::before {
  width: 300px;
  height: 300px;
}

.btn i {
  margin-right: 0.5rem;
}

.btn-primary {
  background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
  color: white;
  box-shadow: 0 4px 15px rgba(255, 0, 0, 0.2);
}

.btn-primary:hover {
  box-shadow: 0 6px 20px rgba(255, 0, 0, 0.3);
  transform: translateY(-2px);
}

.btn-secondary {
  background: linear-gradient(135deg, var(--secondary-color), #1a1a5e);
  color: white;
  box-shadow: 0 4px 15px rgba(43, 47, 142, 0.2);
}

.btn-secondary:hover {
  box-shadow: 0 6px 20px rgba(43, 47, 142, 0.3);
  transform: translateY(-2px);
}

.btn-accent {
  background: linear-gradient(135deg, var(--accent-color), #0099cc);
  color: white;
  box-shadow: 0 4px 15px rgba(0, 204, 255, 0.2);
}

.btn-accent:hover {
  box-shadow: 0 6px 20px rgba(0, 204, 255, 0.3);
  transform: translateY(-2px);
}

/* Effets de survol améliorés */
a, button, .clickable {
  transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
}

a:hover, button:hover, .clickable:hover {
  transform: translateY(-2px);
}

/* Améliorations pour les petits écrans et la navigation mobile */
.mobile-menu-toggle {
  display: none;
  position: fixed;
  top: 1rem;
  left: 1rem;
  z-index: 101;
  background: rgba(30, 30, 30, 0.8);
  border: none;
  color: var(--text-primary);
  width: 40px;
  height: 40px;
  border-radius: 50%;
  cursor: pointer;
  box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
  backdrop-filter: blur(5px);
  -webkit-backdrop-filter: blur(5px);
}

@media (max-width: 768px) {
  .mobile-menu-toggle {
    display: flex;
    align-items: center;
    justify-content: center;
  }
  
  .sidebar {
    transform: translateX(-100%);
    width: 250px;
    z-index: 99;
  }
  
  .sidebar.active {
    transform: translateX(0);
  }
  
  .sidebar .logo h2,
  .sidebar .logo p,
  .sidebar ul li a span {
    display: block;
  }
  
  .sidebar ul li a {
    justify-content: flex-start;
    padding: 0.9rem 1.2rem;
  }
  
  .sidebar ul li a i {
    margin-right: 1rem;
    font-size: 1.1rem;
  }
  
  .content {
    margin-left: 0;
    max-width: 100%;
  }
  
  .sidebar-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    z-index: 98;
    opacity: 0;
    visibility: hidden;
    transition: all 0.3s ease;
    backdrop-filter: blur(3px);
    -webkit-backdrop-filter: blur(3px);
  }
  
  .sidebar-overlay.active {
    opacity: 1;
    visibility: visible;
  }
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
                <li class="active"><a href="orders.php"><i class="fas fa-shopping-cart"></i> Commandes</a></li>
                <li><a href="users.php"><i class="fas fa-users"></i> Utilisateurs</a></li>
                <li><a href="settings.php"><i class="fas fa-cog"></i> Paramètres</a></li>
                <li><a href="Acceuil.php"><i class="fas fa-home"></i> Retour au site</a></li>
                <li><a href="connexion.php"><i class="fas fa-sign-out-alt"></i> Déconnexion</a></li>
            </ul>
        </nav>
        
        <main class="content">
            <header>
                <h1>Gestion des Commandes</h1>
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
            
            <!-- Statistiques des commandes modifiées -->
            <div class="order-stats">
                <?php 
                    $total_orders = count($orders);
                    $total_revenue = 0;
                    
                    foreach ($orders as $order) {
                        $total_revenue += $order['total_amount']; 
                    }
                ?>
                <div class="stat-box stat-total">
                    <i class="fas fa-shopping-cart"></i>
                    <div class="value" id="total-orders"><?php echo $total_orders; ?></div>
                    <div class="label">Total Commandes</div>
                </div>
                <div class="stat-box stat-completed">
                    <i class="fas fa-check-circle"></i>
                    <div class="value" id="completed-count"><?php echo $total_orders; ?></div>
                    <div class="label">Terminées</div>
                </div>
                <div class="stat-box stat-revenue">
                    <i class="fas fa-euro-sign"></i>
                    <div class="value" id="total-revenue"><?php echo number_format($total_revenue, 2); ?> €</div>
                    <div class="label">Revenus totaux</div>
                </div>
            </div>
            
            <!-- Filtre modifié - Seulement les commandes terminées -->
            <div class="filter-tabs">
                <a href="orders.php" class="filter-tab active">
                    Toutes les commandes terminées <span class="count">(<?php echo $total_orders; ?>)</span>
                </a>
            </div>
            
            <!-- Liste des commandes -->
            <div class="products-list">
                <?php if (empty($orders)): ?>
                    <div class="no-data">
                        <i class="fas fa-shopping-cart"></i>
                        <p>Aucune commande disponible</p>
                    </div>
                <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Client</th>
                            <th>Montant</th>
                            <th>Date</th>
                            <th>Statut</th>
                        </tr>
                    </thead>
                    <tbody id="orders-table-body">
                        <?php foreach ($orders as $order): ?>
                            <tr id="order-row-<?php echo $order['id']; ?>" data-order-id="<?php echo $order['id']; ?>" data-order-status="completed">
                                <td>#<?php echo $order['id']; ?></td>
                                <td>
                                    <?php echo htmlspecialchars($order['username']); ?>
                                </td>
                                <td class="order-amount" data-amount="<?php echo $order['total_amount']; ?>">
                                    <?php echo number_format($order['total_amount'], 2); ?> €
                                </td>
                                <td>
                                    <?php 
                                        $date = new DateTime($order['order_date']);
                                        echo $date->format('d/m/Y H:i');
                                    ?>
                                </td>
                                <td>
                                    <span class="status-badge status-completed" id="status-badge-<?php echo $order['id']; ?>">
                                        Terminée
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <script>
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
    
    // Fonction pour gérer l'ajout d'une nouvelle commande
    function handleNewOrder(orderData) {
        // Cette fonction serait appelée lorsqu'une nouvelle commande est ajoutée
        
        // 1. Vérifier si la commande existe déjà dans le tableau
        const existingRow = document.getElementById(`order-row-${orderData.id}`);
        if (existingRow) return; // Ne pas dupliquer si la commande existe déjà
        
        // 2. Créer une nouvelle ligne pour la commande
        const tbody = document.getElementById('orders-table-body');
        const newRow = document.createElement('tr');
        newRow.id = `order-row-${orderData.id}`;
        newRow.setAttribute('data-order-id', orderData.id);
        newRow.setAttribute('data-order-status', 'completed'); // Directement "completed"
        
        // Formater la date
        const orderDate = new Date(orderData.order_date);
        const formattedDate = orderDate.toLocaleDateString('fr-FR') + ' ' + 
                              orderDate.toLocaleTimeString('fr-FR', {hour: '2-digit', minute: '2-digit'});
        
        // 3. Définir le contenu HTML de la nouvelle ligne avec statut "completed"
        newRow.innerHTML = `
            <td>#${orderData.id}</td>
            <td>
                ${orderData.username}
                <br>
                <small>${orderData.email}</small>
            </td>
            <td class="order-amount" data-amount="${orderData.total_amount}">
                ${parseFloat(orderData.total_amount).toFixed(2)} €
            </td>
            <td>${formattedDate}</td>
            <td>
                <span class="status-badge status-completed" id="status-badge-${orderData.id}">
                    Terminée
                </span>
            </td>
        `;
        
        // 4. Ajouter la ligne au tableau
        if (tbody) {
            tbody.insertBefore(newRow, tbody.firstChild); // Ajouter en haut du tableau
        }
        
        // 5. Mettre à jour les statistiques
        updateStatistics();
    }
    
    // Mettre à jour les statistiques en fonction des changements
    function updateStatistics() {
        const completedCount = document.querySelectorAll('.status-badge.status-completed').length;
        
        // Calculer le revenu total
        let totalRevenue = 0;
        document.querySelectorAll('.status-badge.status-completed').forEach(badge => {
            const row = badge.closest('tr');
            const amountCell = row.querySelector('.order-amount');
            if (amountCell) {
                const amount = parseFloat(amountCell.getAttribute('data-amount'));
                if (!isNaN(amount)) {
                    totalRevenue += amount;
                }
            }
        });
        
        // Mettre à jour les compteurs
        const completedCountElement = document.getElementById('completed-count');
        const totalOrdersElement = document.getElementById('total-orders');
        const totalRevenueElement = document.getElementById('total-revenue');
        
        if (completedCountElement) completedCountElement.textContent = completedCount;
        if (totalOrdersElement) totalOrdersElement.textContent = completedCount;
        if (totalRevenueElement) totalRevenueElement.textContent = totalRevenue.toFixed(2) + ' €';
    }
    
    // Initialiser le traitement au chargement de la page
    document.addEventListener('DOMContentLoaded', function() {
        // Vérifier s'il y a des nouvelles commandes toutes les 5 secondes
        setInterval(checkForNewOrders, 5000);
    });
    
    // Fonction pour vérifier s'il y a de nouvelles commandes
    function checkForNewOrders() {
        const xhr = new XMLHttpRequest();
        xhr.open('GET', 'check_new_orders.php', true);
        xhr.onload = function() {
            if (this.status === 200) {
                try {
                    const response = JSON.parse(this.responseText);
                    if (response.newOrders && response.newOrders.length > 0) {
                        response.newOrders.forEach(orderData => {
                            // Marquer automatiquement comme terminée
                            orderData.status = 'completed';
                            handleNewOrder(orderData);
                        });
                    }
                } catch (e) {
                    console.error('Erreur de parsing JSON:', e);
                }
            }
        };
        xhr.send();
    }
    </script>
</body>
</html>