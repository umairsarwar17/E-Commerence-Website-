<?php
session_start();

// Check if db_connect.php exists and include it
if (file_exists('../includes/db_connect.php')) {
    include '../includes/db_connect.php';
} else {
    die("Database configuration file not found!");
}

// Check if connection was successful
if (!isset($pdo) || $pdo === null) {
    die("Database connection failed. Please check your configuration.");
}

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

 $user_id = (int)$_SESSION['user_id'];

// Handle order cancellation
if (isset($_GET['cancel_order']) && is_numeric($_GET['cancel_order'])) {
    $order_id = (int)$_GET['cancel_order'];
    
    try {
        // First check if the order belongs to the current user and is in a cancellable state
        $check_stmt = $pdo->prepare("SELECT * FROM orders WHERE order_id = ? AND user_id = ? AND status IN ('Pending', 'Confirmed')");
        $check_stmt->execute([$order_id, $user_id]);
        $order = $check_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($order) {
            // Update order status to 'Cancelled'
            $update_stmt = $pdo->prepare("UPDATE orders SET status = 'Cancelled' WHERE order_id = ?");
            $update_stmt->execute([$order_id]);
            
            $_SESSION['success'] = "Order #{$order_id} has been cancelled successfully.";
        } else {
            $_SESSION['error'] = "Order not found or cannot be cancelled.";
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error cancelling order: " . $e->getMessage();
    }
    
    header("Location: my_orders.php");
    exit;
}

try {
    // Fetch all orders for this user using PDO
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY order_date DESC");
    $stmt->execute([$user_id]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error fetching orders: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders | AR-innovation</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap');
        
        :root {
            --dark-blue: #1e293b;
            --medium-blue: #334155;
            --light-blue: #475569;
            --accent-blue: #3b82f6;
            --white: #ffffff;
            --light-gray: #f8fafc;
            --text-light: #e2e8f0;
            --text-dark: #1e293b;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, var(--dark-blue) 0%, var(--medium-blue) 100%);
            color: var(--text-dark);
            min-height: 100vh;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1rem;
        }
        
        /* Header */
        header {
            background: rgba(30, 41, 59, 0.8);
            backdrop-filter: blur(10px);
            color: var(--text-light);
            padding: 1rem 0;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 1rem;
        }
        
        .logo-container {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .logo {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #3b82f6, #1e40af);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 1.2rem;
            position: relative;
            overflow: hidden;
        }
        
        .logo::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent, rgba(255,255,255,0.3), transparent);
            transform: rotate(45deg);
            animation: shine 3s infinite;
        }
        
        @keyframes shine {
            0% { transform: translateX(-100%) translateY(-100%) rotate(45deg); }
            20% { transform: translateX(100%) translateY(100%) rotate(45deg); }
            100% { transform: translateX(100%) translateY(100%) rotate(45deg); }
        }
        
        .logo-text {
            font-size: 1.5rem;
            font-weight: 700;
            background: linear-gradient(135deg, #60a5fa, #3b82f6);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        nav {
            display: flex;
            gap: 1.5rem;
            align-items: center;
        }
        
        nav a {
            text-decoration: none;
            color: var(--text-light);
            font-weight: 500;
            padding: 0.5rem 1rem;
            border-radius: 25px;
            transition: all 0.3s ease;
        }
        
        nav a:hover {
            background: rgba(255,255,255,0.1);
            transform: translateY(-2px);
        }
        
        nav a.active {
            color: var(--text-light);
            background: rgba(255,255,255,0.2);
            font-weight: 600;
        }
        
        /* Orders Section */
        .orders-section {
            padding: 3rem 0;
        }
        
        .section-header {
            text-align: center;
            margin-bottom: 3rem;
        }
        
        .section-title {
            font-size: 3rem;
            font-weight: 700;
            color: var(--white);
            margin-bottom: 1rem;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .section-subtitle {
            color: rgba(255, 255, 255, 0.8);
            font-size: 1.2rem;
        }
        
        /* Order Card */
        .order-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.2);
            margin-bottom: 2rem;
            overflow: hidden;
            transition: all 0.3s ease;
        }
        
        .order-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.25);
        }
        
        .order-header {
            background: linear-gradient(135deg, var(--accent-blue), #2563eb);
            color: white;
            padding: 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        .order-info h3 {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 0.25rem;
        }
        
        .order-date {
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.875rem;
        }
        
        .order-total {
            text-align: right;
        }
        
        .order-total-label {
            font-size: 0.875rem;
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 0.25rem;
        }
        
        .order-total-amount {
            font-size: 1.875rem;
            font-weight: 700;
        }
        
        /* Order Items Table */
        .order-items {
            padding: 1.5rem;
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 600px;
        }
        
        thead {
            border-bottom: 2px solid #e5e7eb;
        }
        
        th {
            padding: 0.75rem 1rem;
            text-align: left;
            font-weight: 600;
            color: var(--dark-blue);
        }
        
        th:nth-child(2),
        th:nth-child(4) {
            text-align: right;
        }
        
        th:nth-child(3) {
            text-align: center;
        }
        
        tbody tr {
            border-bottom: 1px solid #f3f4f6;
            transition: background 0.2s;
        }
        
        tbody tr:hover {
            background: #f9fafb;
        }
        
        td {
            padding: 1rem;
        }
        
        td:nth-child(1) {
            font-weight: 500;
            color: var(--dark-blue);
        }
        
        td:nth-child(2),
        td:nth-child(4) {
            text-align: right;
            color: var(--text-dark);
        }
        
        td:nth-child(3) {
            text-align: center;
        }
        
        td:nth-child(4) {
            font-weight: 600;
            color: var(--dark-blue);
        }
        
        .qty-badge {
            background: rgba(59, 130, 246, 0.1);
            color: var(--accent-blue);
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.875rem;
            font-weight: 500;
            display: inline-block;
        }
        
        /* Status Bar */
        .status-bar {
            margin: 0 1.5rem 1.5rem 1.5rem;
            border-radius: 0.75rem;
            padding: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .status-info {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .status-label {
            font-size: 0.875rem;
            font-weight: 500;
            opacity: 0.75;
        }
        
        .status-value {
            font-size: 1.125rem;
            font-weight: 700;
            text-transform: uppercase;
        }
        
        .status-bar.pending {
            background: rgba(251, 191, 36, 0.1);
            border: 2px solid #fbbf24;
            color: #92400e;
        }
        
        .status-bar.processing {
            background: rgba(59, 130, 246, 0.1);
            border: 2px solid var(--accent-blue);
            color: #1e40af;
        }
        
        .status-bar.shipped {
            background: rgba(168, 85, 247, 0.1);
            border: 2px solid #a855f7;
            color: #6b21a8;
        }
        
        .status-bar.delivered {
            background: rgba(16, 185, 129, 0.1);
            border: 2px solid #10b981;
            color: #065f46;
        }
        
        .status-bar.cancelled {
            background: rgba(239, 68, 68, 0.1);
            border: 2px solid #ef4444;
            color: #991b1b;
        }
        
        /* Cancel Button */
        .cancel-btn {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .cancel-btn:hover {
            background: linear-gradient(135deg, #dc2626, #b91c1c);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
        }
        
        /* Empty State */
        .empty-state {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.2);
            padding: 3rem;
            text-align: center;
        }
        
        .empty-icon {
            width: 6rem;
            height: 6rem;
            margin: 0 auto 1.5rem;
            opacity: 0.3;
        }
        
        .empty-state h3 {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--dark-blue);
            margin-bottom: 0.5rem;
        }
        
        .empty-state p {
            color: var(--light-blue);
            margin-bottom: 1.5rem;
        }
        
        .btn-shop {
            display: inline-block;
            background: linear-gradient(135deg, var(--accent-blue), #2563eb);
            color: white;
            padding: 0.75rem 2rem;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-shop:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(59, 130, 246, 0.3);
        }
        
        /* Alert Messages */
        .alert {
            padding: 1rem 1.5rem;
            border-radius: 12px;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
        }
        
        .alert-success {
            background: rgba(16, 185, 129, 0.1);
            border-left: 4px solid #10b981;
            color: #065f46;
        }
        
        .alert-error {
            background: rgba(239, 68, 68, 0.1);
            border-left: 4px solid #ef4444;
            color: #dc2626;
        }
        
        .alert-icon {
            margin-right: 1rem;
            font-size: 1.25rem;
        }
        
        /* Floating shapes */
        .floating-shapes {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            z-index: -1;
        }
        
        .shape {
            position: absolute;
            border-radius: 50%;
            background: rgba(59, 130, 246, 0.1);
        }
        
        .shape-1 {
            width: 300px;
            height: 300px;
            top: -150px;
            right: -100px;
        }
        
        .shape-2 {
            width: 200px;
            height: 200px;
            bottom: -100px;
            left: -50px;
        }
        
        .shape-3 {
            width: 150px;
            height: 150px;
            top: 50%;
            left: -75px;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 1rem;
            }
            
            nav {
                gap: 0.75rem;
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .section-title {
                font-size: 2rem;
            }
            
            .order-header {
                flex-direction: column;
                text-align: center;
            }
            
            .order-total {
                text-align: center;
            }
            
            table {
                font-size: 0.875rem;
            }
            
            th, td {
                padding: 0.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="floating-shapes">
        <div class="shape shape-1"></div>
        <div class="shape shape-2"></div>
        <div class="shape shape-3"></div>
    </div>

    <header>
        <div class="header-content">
            <div class="logo-container">
                <div class="logo">AR</div>
                <div class="logo-text">AR-innovation</div>
            </div>
            <nav>
                <a href="../index.php"><i class="fas fa-home"></i> Home</a>
                <a href="cart.php"><i class="fas fa-shopping-cart"></i> Cart</a>
                <a href="my_orders.php" class="active"><i class="fas fa-box"></i> Orders</a>
                <a href="profile.php"><i class="fas fa-user"></i> Profile</a>
                <a href="../auth/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </nav>
        </div>
    </header>

    <div class="container">
        <section class="orders-section">
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success">
                    <div class="alert-icon"><i class="fas fa-check-circle"></i></div>
                    <div><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-error">
                    <div class="alert-icon"><i class="fas fa-exclamation-circle"></i></div>
                    <div><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
                </div>
            <?php endif; ?>

            <div class="section-header">
                <h1 class="section-title">
                    <i class="fas fa-box"></i> My Orders
                </h1>
                <p class="section-subtitle">Track and manage your order history</p>
            </div>

            <?php if (!empty($orders)): ?>
                <?php foreach ($orders as $order): ?>
                    <div class="order-card">
                        <!-- Order Header -->
                        <div class="order-header">
                            <div class="order-info">
                                <h3>Order #<?= htmlspecialchars($order['order_id']); ?></h3>
                                <p class="order-date">Placed on <?= date('F j, Y', strtotime($order['order_date'])); ?></p>
                            </div>
                            <div class="order-total">
                                <p class="order-total-label">Total Amount</p>
                                <p class="order-total-amount">Rs <?= number_format($order['total_amount'], 2); ?></p>
                            </div>
                        </div>

                        <!-- Order Items -->
                        <div class="order-items">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Price</th>
                                        <th>Quantity</th>
                                        <th>Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    try {
                                        // Fetch order items using PDO
                                        $order_id = (int)$order['order_id'];
                                        $items_stmt = $pdo->prepare("SELECT oi.*, p.product_name 
                                                                      FROM order_items oi 
                                                                      LEFT JOIN products p ON oi.product_id = p.product_id 
                                                                      WHERE oi.order_id = ?");
                                        $items_stmt->execute([$order_id]);
                                        $items = $items_stmt->fetchAll(PDO::FETCH_ASSOC);
                                        
                                        foreach ($items as $item):
                                            $subtotal = $item['unit_price'] * $item['quantity'];
                                    ?>
                                            <tr>
                                                <td><?= htmlspecialchars($item['product_name']); ?></td>
                                                <td>Rs <?= number_format($item['unit_price'], 2); ?></td>
                                                <td><span class="qty-badge"><?= htmlspecialchars($item['quantity']); ?></span></td>
                                                <td>Rs <?= number_format($subtotal, 2); ?></td>
                                            </tr>
                                    <?php 
                                        endforeach;
                                    } catch (PDOException $e) {
                                        echo "<tr><td colspan='4'>Error loading order items</td></tr>";
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Status Bar -->
                        <div class="status-bar <?= strtolower(htmlspecialchars($order['status'])); ?>">
                            <div class="status-info">
                                <div>
                                    <p class="status-label">Current Status</p>
                                    <p class="status-value"><?= htmlspecialchars($order['status']); ?></p>
                                </div>
                            </div>
                            <?php if (in_array($order['status'], ['Pending', 'Confirmed'])): ?>
                                <a href="?cancel_order=<?= $order['order_id'] ?>" 
                                   class="cancel-btn" 
                                   onclick="return confirm('Are you sure you want to cancel this order?')">
                                    <i class="fas fa-times-circle"></i> Cancel Order
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <svg class="empty-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                    </svg>
                    <h3>No Orders Yet</h3>
                    <p>You haven't placed any orders. Start shopping now!</p>
                    <a href="../index.php" class="btn-shop">Start Shopping</a>
                </div>
            <?php endif; ?>
        </section>
    </div>
</body>
</html>