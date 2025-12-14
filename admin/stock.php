<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') != 'admin') {
    header("Location: admin_login.php");
    exit;
}

include '../includes/db_connect.php';

// Check which stock column exists in the products table
 $stock_column = 'stock'; // Default column name
try {
    $test_stmt = $pdo->query("SELECT stock_quantity FROM products LIMIT 1");
    $stock_column = 'stock_quantity'; // If this works, use this column
} catch (PDOException $e) {
    try {
        $test_stmt = $pdo->query("SELECT quantity FROM products LIMIT 1");
        $stock_column = 'quantity'; // If this works, use this column
    } catch (PDOException $e) {
        // Keep default 'stock' column
    }
}

// Handle stock update
if (isset($_POST['update_stock'])) {
    $product_id = $_POST['product_id'];
    $new_stock = $_POST['stock_quantity'];
    
    $stmt = $pdo->prepare("UPDATE products SET $stock_column = ? WHERE product_id = ?");
    $stmt->execute([$new_stock, $product_id]);
    
    // Redirect to prevent form resubmission
    header("Location: stock.php?success=1");
    exit;
}

// Get all products with their categories
 $stmt = $pdo->query("
    SELECT p.*, c.category_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.category_id 
    ORDER BY p.$stock_column ASC, p.product_name ASC
");
 $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Count low stock items
 $low_stock_stmt = $pdo->query("SELECT COUNT(*) FROM products WHERE $stock_column < 10 AND $stock_column > 0");
 $low_stock_count = $low_stock_stmt->fetchColumn();

 $out_of_stock_stmt = $pdo->query("SELECT COUNT(*) FROM products WHERE $stock_column = 0");
 $out_of_stock_count = $out_of_stock_stmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stock Management | AR-innovation</title>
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
            background: var(--light-gray);
            color: var(--text-dark);
            overflow-x: hidden;
        }

        header {
            background: linear-gradient(135deg, var(--dark-blue) 0%, var(--medium-blue) 100%);
            color: var(--text-light);
            padding: 15px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 100;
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

        nav a {
            color: var(--text-light);
            text-decoration: none;
            margin-left: 15px;
            padding: 8px 12px;
            border-radius: 6px;
            transition: all 0.3s ease;
        }
        
        nav a:hover {
            background: rgba(255,255,255,0.1);
            transform: translateY(-2px);
        }

        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .page-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .page-title {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--dark-blue);
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .page-subtitle {
            color: var(--light-blue);
            font-size: 1.1rem;
        }

        .notification {
            position: relative;
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .notification.success {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.1) 0%, rgba(5, 150, 105, 0.05) 100%);
            border: 1px solid rgba(16, 185, 129, 0.2);
            color: #047857;
        }

        .notification.warning {
            background: linear-gradient(135deg, rgba(245, 158, 11, 0.1) 0%, rgba(217, 119, 6, 0.05) 100%);
            border: 1px solid rgba(245, 158, 11, 0.2);
            color: #b45309;
        }

        .notification.error {
            background: linear-gradient(135deg, rgba(239, 68, 68, 0.1) 0%, rgba(220, 38, 38, 0.05) 100%);
            border: 1px solid rgba(239, 68, 68, 0.2);
            color: #b91c1c;
        }

        .card {
            background: var(--white);
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            padding: 30px;
            margin-bottom: 30px;
        }

        .stock-alerts {
            background: linear-gradient(135deg, rgba(245, 158, 11, 0.1) 0%, rgba(217, 119, 6, 0.05) 100%);
            border: 1px solid rgba(245, 158, 11, 0.2);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 30px;
        }

        .alert-item {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
            font-weight: 500;
        }

        .alert-item:last-child {
            margin-bottom: 0;
        }

        .alert-low {
            color: #b45309;
        }

        .alert-out {
            color: #b91c1c;
        }

        .table-container {
            overflow-x: auto;
            margin-top: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }

        th {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.1) 0%, rgba(30, 64, 175, 0.05) 100%);
            color: var(--dark-blue);
            font-weight: 600;
        }

        tr:hover {
            background: rgba(59, 130, 246, 0.05);
        }

        .stock-low {
            background: linear-gradient(135deg, rgba(245, 158, 11, 0.1) 0%, rgba(217, 119, 6, 0.05) 100%);
            color: #b45309;
            font-weight: 600;
        }

        .stock-out {
            background: linear-gradient(135deg, rgba(239, 68, 68, 0.1) 0%, rgba(220, 38, 38, 0.05) 100%);
            color: #b91c1c;
            font-weight: 600;
        }

        .stock-ok {
            color: #047857;
            font-weight: 600;
        }

        .stock-form {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .stock-input {
            width: 80px;
            padding: 8px;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            text-align: center;
        }

        .stock-input:focus {
            outline: none;
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--accent-blue), #2563eb);
            color: white;
            box-shadow: 0 4px 6px rgba(59, 130, 246, 0.2);
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            transform: translateY(-2px);
            box-shadow: 0 6px 8px rgba(59, 130, 246, 0.3);
        }

        .product-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .product-image {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .product-details {
            flex: 1;
        }

        .product-name {
            font-weight: 600;
            color: var(--dark-blue);
            margin-bottom: 4px;
        }

        .product-price {
            color: var(--light-blue);
            font-size: 0.9rem;
        }

        .status-badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }

        .status-ok {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
        }

        .status-low {
            background: linear-gradient(135deg, #f59e0b, #d97706);
            color: white;
        }

        .status-out {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
        }

        @media (max-width: 768px) {
            header {
                padding: 15px 20px;
            }
            
            .container {
                padding: 0 15px;
            }
            
            .page-title {
                font-size: 2rem;
            }
            
            .table-container {
                font-size: 14px;
            }
            
            th, td {
                padding: 8px 10px;
            }
            
            .stock-form {
                flex-direction: column;
                align-items: flex-start;
                gap: 5px;
            }
        }
    </style>
</head>
<body>

<header>
    <div class="logo-container">
        <div class="logo">AR</div>
        <div class="logo-text">AR-innovation Admin</div>
    </div>
    <nav>
        <a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
        <a href="manage_products.php"><i class="fas fa-box"></i> Products</a>
        <a href="stock.php" class="text-blue-300"><i class="fas fa-warehouse"></i> Stock</a>
    </nav>
</header>

<div class="container">
    <div class="page-header">
        <h1 class="page-title"><i class="fas fa-warehouse"></i> Stock Management</h1>
        <p class="page-subtitle">Monitor and manage product inventory levels</p>
    </div>

    <?php if (isset($_GET['success'])): ?>
        <div class="notification success">
            <i class="fas fa-check-circle"></i>
            <span>Stock updated successfully!</span>
        </div>
    <?php endif; ?>

    <!-- Stock Alerts -->
    <?php if ($low_stock_count > 0 || $out_of_stock_count > 0): ?>
    <div class="stock-alerts">
        <h3 class="text-lg font-semibold mb-3 text-amber-800">
            <i class="fas fa-exclamation-triangle"></i> Stock Alerts
        </h3>
        <?php if ($low_stock_count > 0): ?>
            <div class="alert-item alert-low">
                <i class="fas fa-exclamation-circle"></i>
                <span><?php echo $low_stock_count; ?> product(s) have low stock (&lt;10)</span>
            </div>
        <?php endif; ?>
        <?php if ($out_of_stock_count > 0): ?>
            <div class="alert-item alert-out">
                <i class="fas fa-times-circle"></i>
                <span><?php echo $out_of_stock_count; ?> product(s) are out of stock</span>
            </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="card">
        <h2 class="text-xl font-semibold mb-4">Product Stock Levels</h2>
        
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Current Stock</th>
                        <th>Status</th>
                        <th>Update Stock</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $product): ?>
                    <?php 
                        $stock_class = '';
                        $stock_status = '';
                        $status_class = '';
                        
                        $stock_value = $product[$stock_column];
                        
                        if ($stock_value == 0) {
                            $stock_class = 'stock-out';
                            $stock_status = 'Out of Stock';
                            $status_class = 'status-out';
                        } elseif ($stock_value < 10) {
                            $stock_class = 'stock-low';
                            $stock_status = 'Low Stock';
                            $status_class = 'status-low';
                        } else {
                            $stock_class = 'stock-ok';
                            $stock_status = 'In Stock';
                            $status_class = 'status-ok';
                        }
                    ?>
                    <tr>
                        <td>
                            <div class="product-info">
                                <?php if (!empty($product['image'])): ?>
                                    <img src="../uploads/<?php echo htmlspecialchars($product['image']); ?>" 
                                         alt="<?php echo htmlspecialchars($product['product_name']); ?>" 
                                         class="product-image">
                                <?php else: ?>
                                    <div class="w-16 h-16 bg-gray-200 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-image text-gray-400"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="product-details">
                                    <div class="product-name"><?php echo htmlspecialchars($product['product_name']); ?></div>
                                    <div class="product-price">Rs <?php echo number_format($product['price'], 2); ?></div>
                                </div>
                            </div>
                        </td>
                        <td><?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?></td>
                        <td class="<?php echo $stock_class; ?>">
                            <?php echo $stock_value; ?>
                        </td>
                        <td>
                            <span class="status-badge <?php echo $status_class; ?>">
                                <?php echo $stock_status; ?>
                            </span>
                        </td>
                        <td>
                            <form method="POST" class="stock-form">
                                <input type="hidden" name="product_id" value="<?php echo $product['product_id']; ?>">
                                <input type="number" name="stock_quantity" value="<?php echo $stock_value; ?>" 
                                       min="0" class="stock-input" required>
                                <button type="submit" name="update_stock" class="btn btn-primary">
                                    <i class="fas fa-sync-alt"></i> Update
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Add click animation to buttons
    const buttons = document.querySelectorAll('.btn');
    buttons.forEach(button => {
        button.addEventListener('click', function(e) {
            this.style.transform = 'scale(0.95)';
            setTimeout(() => {
                this.style.transform = 'scale(1)';
            }, 150);
        });
    });
});
</script>

</body>
</html>