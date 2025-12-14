<?php
session_start();
include 'includes/db_connect.php';

header('Content-Type: application/json');

if (!isset($_GET['q']) || empty(trim($_GET['q']))) {
    echo json_encode([]);
    exit;
}

 $query = trim($_GET['q']);
 $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;

try {
    $search_stmt = $pdo->prepare("
        SELECT p.*, c.category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.category_id 
        WHERE p.product_name LIKE :query OR p.description LIKE :query 
        ORDER BY p.product_name 
        LIMIT :limit
    ");
    
    $search_param = "%{$query}%";
    $search_stmt->bindParam(':query', $search_param);
    $search_stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
    $search_stmt->execute();
    
    $products = $search_stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($products);
    
} catch (PDOException $e) {
    error_log("Search error: " . $e->getMessage());
    echo json_encode([]);
}
?>