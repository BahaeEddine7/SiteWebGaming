<?php
session_start();
require_once "config.php";
header('Content-Type: application/json');

// Récupérer les données de recherche
$search_term = isset($_POST['search']) ? $_POST['search'] : '';
$categories = isset($_POST['categories']) ? json_decode($_POST['categories'], true) : [];
$min_price = isset($_POST['min_price']) ? floatval($_POST['min_price']) : 0;
$max_price = isset($_POST['max_price']) ? floatval($_POST['max_price']) : PHP_FLOAT_MAX;

// Construction de la requête SQL de base
$sql = "SELECT * FROM products WHERE 1=1";
$params = [];
$types = "";

// Ajouter le critère de recherche par terme
if (!empty($search_term)) {
    $sql .= " AND (name LIKE ? OR description LIKE ?)";
    $search_param = "%" . $search_term . "%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ss";
}

// Ajouter le filtre par catégorie
if (!empty($categories)) {
    $placeholders = str_repeat("?,", count($categories) - 1) . "?";
    $sql .= " AND category IN (" . $placeholders . ")";
    
    foreach ($categories as $category) {
        $params[] = $category;
        $types .= "s";
    }
}


// Terminer la requête avec un ordre
$sql .= " ORDER BY id DESC";

// Préparer et exécuter la requête
$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

// Pour le débogage
// file_put_contents('search_log.txt', "SQL: $sql\nParams: " . print_r($params, true) . "\n\n", FILE_APPEND);

// Récupérer les résultats
$products = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $products[] = [
            'id' => $row['id'],
            'name' => $row['name'],
            'description' => $row['description'],
            'price' => $row['price'],
            'image_url' => $row['image_url'],
            'category' => $row['category']
        ];
    }
}

// Retourner les résultats au format JSON
echo json_encode($products);
?>