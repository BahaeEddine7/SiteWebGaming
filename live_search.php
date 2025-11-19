<?php
session_start();
require_once "config.php";
header('Content-Type: application/json');

// Récupérer le terme de recherche
$search_term = isset($_POST['search']) ? trim($_POST['search']) : '';

// Si le terme de recherche est vide, retourner un tableau vide
if (empty($search_term)) {
    echo json_encode([]);
    exit;
}

// Construction de la requête SQL
$sql = "SELECT * FROM products WHERE name LIKE ? OR description LIKE ? ORDER BY id DESC";
$search_param = "%" . $search_term . "%";

// Préparer et exécuter la requête
$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $search_param, $search_param);
$stmt->execute();
$result = $stmt->get_result();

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