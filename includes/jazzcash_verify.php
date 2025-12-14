<?php
session_start();
include 'db_connect.php';

if ($_POST['action'] == 'verify_payment') {
    $order_id = $_POST['order_id'];
    $transaction_id = trim($_POST['transaction_id']);
    
    // Basic validation
    if (empty($transaction_id)) {
        echo json_encode(['success' => false, 'message' => 'Please enter Transaction ID']);
        exit;
    }
    
    // Get order amount
    $order_stmt = $pdo->prepare("SELECT total_amount FROM orders WHERE id = ? AND user_id = ?");
    $order_stmt->execute([$order_id, $_SESSION['user_id']]);
    $order = $order_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        echo json_encode(['success' => false, 'message' => 'Order not found!']);
        exit;
    }
    
    // Check if transaction ID was already used
    $check_stmt = $pdo->prepare("SELECT * FROM payment_verifications WHERE transaction_id = ?");
    $check_stmt->execute([$transaction_id]);
    
    if ($check_stmt->rowCount() > 0) {
        echo json_encode(['success' => false, 'message' => 'This Transaction ID has already been used!']);
        exit;
    }
    
    // **MANUAL VERIFICATION PROCESS**
    // Store transaction for admin verification
    $insert_stmt = $pdo->prepare("INSERT INTO payment_verifications (order_id, transaction_id, amount, status) VALUES (?, ?, ?, 'pending')");
    $insert_stmt->execute([$order_id, $transaction_id, $order['total_amount']]);
    
    // For demo - AUTO APPROVE if transaction ID follows pattern (remove in production)
    if (preg_match('/^JC\d{10}$/', $transaction_id)) {
        // Mark as verified
        $update_stmt = $pdo->prepare("UPDATE payment_verifications SET status = 'verified' WHERE transaction_id = ?");
        $update_stmt->execute([$transaction_id]);
        
        // Update order status
        $order_update = $pdo->prepare("UPDATE orders SET status = 'Paid', payment_verified = 1, transaction_id = ? WHERE id = ?");
        $order_update->execute([$transaction_id, $order_id]);
        
        // Clear cart
        unset($_SESSION['cart']);
        
        echo json_encode(['success' => true, 'message' => 'Payment verified successfully!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Payment pending verification. Our team will verify your payment within 2 hours.']);
    }
    exit;
}
?>