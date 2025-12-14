<?php
session_start();
include '../includes/db_connect.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login to add items to cart']);
    exit;
}

// Initialize cart if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'])) {
    $product_id = (int)$_POST['product_id'];
    
    try {
        // Get product details from database
        $stmt = $pdo->prepare("SELECT * FROM products WHERE product_id = ?");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($product) {
            // Check stock availability
            if ($product['stock'] <= 0) {
                echo json_encode(['success' => false, 'message' => 'Product is out of stock']);
                exit;
            }
            
            // Add to cart or increase quantity
            if (isset($_SESSION['cart'][$product_id])) {
                // Check if we're not exceeding available stock
                if ($_SESSION['cart'][$product_id]['quantity'] >= $product['stock']) {
                    echo json_encode(['success' => false, 'message' => 'Maximum available quantity reached']);
                    exit;
                }
                $_SESSION['cart'][$product_id]['quantity']++;
            } else {
                $_SESSION['cart'][$product_id] = [
                    'name' => $product['product_name'],
                    'price' => $product['final_price'],
                    'image' => $product['image'],
                    'quantity' => 1
                ];
            }
            
            $cart_count = array_sum(array_column($_SESSION['cart'], 'quantity'));
            
            echo json_encode([
                'success' => true, 
                'cart_count' => $cart_count,
                'message' => 'Product added to cart successfully!'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Product not found']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
?>