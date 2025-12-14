<?php
// Start session at the very beginning
session_start();

// Include database connection
include '../includes/db_connect.php';

// ============================================
// SECURITY CHECK - LOGIN PROTECTION
// ============================================
// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') {
    // Store error message in session
    $_SESSION['error'] = 'Access denied! Please log in as admin.';
    
    // Redirect to admin login page
    header('Location: admin_login.php');
    exit(); // Stop script execution
}

// If code reaches here, user is authenticated as admin
// ============================================

// Fetch statistics
try {
    // Total Products
    $products_stmt = $pdo->query("SELECT COUNT(*) as total FROM products");
    $total_products = $products_stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Total Orders
    $orders_stmt = $pdo->query("SELECT COUNT(*) as total FROM orders");
    $total_orders = $orders_stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Total Categories
    $categories_stmt = $pdo->query("SELECT COUNT(*) as total FROM categories");
    $total_categories = $categories_stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Featured Products
    $featured_stmt = $pdo->query("SELECT COUNT(*) as total FROM products WHERE is_featured = TRUE");
    $total_featured = $featured_stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Total Users
    $users_stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
    $total_users = $users_stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Low Stock Products (stock <= 10)
    // Check if stock_quantity column exists, if not use quantity or stock
    try {
        $low_stock_stmt = $pdo->query("SELECT COUNT(*) as total FROM products WHERE stock_quantity <= 10");
        $low_stock = $low_stock_stmt->fetch(PDO::FETCH_ASSOC)['total'];
    } catch (PDOException $e) {
        // Try alternative column names
        try {
            $low_stock_stmt = $pdo->query("SELECT COUNT(*) as total FROM products WHERE quantity <= 10");
            $low_stock = $low_stock_stmt->fetch(PDO::FETCH_ASSOC)['total'];
        } catch (PDOException $e) {
            try {
                $low_stock_stmt = $pdo->query("SELECT COUNT(*) as total FROM products WHERE stock <= 10");
                $low_stock = $low_stock_stmt->fetch(PDO::FETCH_ASSOC)['total'];
            } catch (PDOException $e) {
                $low_stock = 0;
            }
        }
    }
    
} catch (PDOException $e) {
    // Set default values if database query fails
    $total_products = 0;
    $total_orders = 0;
    $total_categories = 0;
    $total_featured = 0;
    $total_users = 0;
    $low_stock = 0;
    
    // Optional: Log error for debugging
    error_log("Dashboard Stats Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | AR-innovation</title>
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

        .logout-btn {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .logout-btn:hover {
            background: linear-gradient(135deg, #dc2626, #b91c1c);
            transform: translateY(-2px);
            box-shadow: 0 6px 8px rgba(0, 0, 0, 0.15);
        }

        .container {
            max-width: 1200px;
            margin: 40px auto;
            background: var(--white);
            padding: 30px 40px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        h1 {
            color: var(--dark-blue);
            font-size: 28px;
            margin-bottom: 10px;
        }

        p.subtitle {
            color: var(--light-blue);
            font-size: 16px;
            margin-bottom: 30px;
        }

        .info {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.1) 0%, rgba(30, 64, 175, 0.05) 100%);
            padding: 15px 20px;
            border-left: 5px solid var(--accent-blue);
            border-radius: 6px;
            margin-bottom: 30px;
        }

        .info p {
            margin: 5px 0;
            font-size: 15px;
        }

        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .card {
            background: var(--white);
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            padding: 25px;
            text-align: center;
            transition: all 0.3s ease;
            border: 2px solid transparent;
            position: relative;
            overflow: hidden;
        }

        .card:hover {
            border-color: var(--accent-blue);
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .card h3 {
            color: var(--dark-blue);
            margin-bottom: 10px;
            font-size: 18px;
        }

        .card p {
            color: var(--light-blue);
            font-size: 14px;
            margin-bottom: 15px;
            line-height: 1.4;
        }

        .card a {
            display: inline-block;
            background: linear-gradient(135deg, var(--accent-blue), #2563eb);
            color: white;
            padding: 8px 15px;
            border-radius: 5px;
            text-decoration: none;
            transition: all 0.3s ease;
            font-weight: 500;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .card a:hover {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            transform: translateY(-2px);
            box-shadow: 0 6px 8px rgba(0, 0, 0, 0.15);
        }

        /* Special styling for featured products card */
        .card.featured {
            background: linear-gradient(135deg, rgba(251, 191, 36, 0.1) 0%, rgba(245, 158, 11, 0.05) 100%);
            border: 2px solid #f59e0b;
        }

        .card.featured h3 {
            color: #d97706;
        }

        .card.featured a {
            background: linear-gradient(135deg, #f59e0b, #d97706);
        }

        .card.featured a:hover {
            background: linear-gradient(135deg, #d97706, #b45309);
        }

        /* Special styling for stock card */
        .card.stock {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.1) 0%, rgba(5, 150, 105, 0.05) 100%);
            border: 2px solid #10b981;
        }

        .card.stock h3 {
            color: #047857;
        }

        .card.stock a {
            background: linear-gradient(135deg, #10b981, #059669);
        }

        .card.stock a:hover {
            background: linear-gradient(135deg, #059669, #047857);
        }

        .card-icon {
            font-size: 2.5rem;
            margin-bottom: 15px;
            display: block;
            background: linear-gradient(135deg, var(--accent-blue), #2563eb);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* Stats section */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: var(--white);
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            text-align: center;
            border-left: 4px solid var(--accent-blue);
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }

        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: var(--accent-blue);
            margin-bottom: 5px;
        }

        .stat-label {
            color: var(--light-blue);
            font-size: 0.9rem;
        }

        .stat-card.warning {
            border-left-color: #f59e0b;
        }

        .stat-card.warning .stat-number {
            color: #f59e0b;
        }

        /* Quick actions */
        .quick-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
            flex-wrap: wrap;
            justify-content: center;
        }

        .quick-btn {
            background: rgba(59, 130, 246, 0.1);
            color: var(--accent-blue);
            padding: 8px 12px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 0.85rem;
            transition: all 0.3s ease;
            border: 1px solid rgba(59, 130, 246, 0.2);
        }

        .quick-btn:hover {
            background: rgba(59, 130, 246, 0.2);
            transform: translateY(-1px);
        }

        .quick-links-section {
            margin-top: 40px;
            padding: 20px;
            background: linear-gradient(135deg, rgba(30, 41, 59, 0.05) 0%, rgba(51, 65, 85, 0.02) 100%);
            border-radius: 8px;
        }

        .quick-links-section h3 {
            color: var(--dark-blue);
            margin-bottom: 15px;
        }

        .quick-links-container {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .quick-link-btn {
            padding: 8px 15px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 0.9rem;
            color: white;
            transition: all 0.3s ease;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .quick-link-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 8px rgba(0, 0, 0, 0.15);
        }

        @media (max-width: 768px) {
            .menu-grid {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            }
            
            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            }
            
            .container {
                margin: 20px auto;
                padding: 20px;
            }
            
            header {
                padding: 15px 20px;
            }

            .quick-links-container {
                flex-direction: column;
            }

            .quick-link-btn {
                text-align: center;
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
    <form method="post" action="logout.php" style="margin: 0;">
        <button class="logout-btn" type="submit" name="logout">🚪 Logout</button>
    </form>
</header>

<div class="container">
    <h1>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?> 👋</h1>
    <p class="subtitle">Here's an overview of your admin controls.</p>

    <div class="info">
        <p><strong>👤 Role:</strong> <?php echo htmlspecialchars($_SESSION['user_role']); ?></p>
        <p><strong>🆔 User ID:</strong> <?php echo htmlspecialchars($_SESSION['user_id']); ?></p>
        <p><strong>🕐 Current Time:</strong> <?php echo date('F j, Y g:i A'); ?></p>
    </div>

    <!-- Quick Stats -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-number"><?php echo $total_products; ?></div>
            <div class="stat-label">Total Products</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo $total_orders; ?></div>
            <div class="stat-label">Total Orders</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo $total_categories; ?></div>
            <div class="stat-label">Total Categories</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo $total_featured; ?></div>
            <div class="stat-label">Featured Products</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo $total_users; ?></div>
            <div class="stat-label">Total Users</div>
        </div>
        <div class="stat-card warning">
            <div class="stat-number"><?php echo $low_stock; ?></div>
            <div class="stat-label">Low Stock Items</div>
        </div>
    </div>

    <div class="menu-grid">
        <div class="card">
            <span class="card-icon">📂</span>
            <h3>Manage Categories</h3>
            <p>Add, edit, or remove product categories</p>
            <a href="manage_categories.php">Manage</a>
            <div class="quick-actions">
                <a href="manage_categories.php?action=add" class="quick-btn">Add New</a>
            </div>
        </div>

        <div class="card">
            <span class="card-icon">🛍️</span>
            <h3>Manage Products</h3>
            <p>View, update, or delete product listings</p>
            <a href="manage_products.php">Manage</a>
            <div class="quick-actions">
                <a href="add_product.php" class="quick-btn">Add New</a>
                <a href="manage_products.php" class="quick-btn">View All</a>
            </div>
        </div>

        <div class="card">
            <span class="card-icon">📦</span>
            <h3>Manage Orders</h3>
            <p>View, process, and update order statuses</p>
            <a href="manage_orders.php">Manage</a>
            <div class="quick-actions">
                <a href="manage_orders.php?status=pending" class="quick-btn">Pending</a>
                <a href="manage_orders.php?status=completed" class="quick-btn">Completed</a>
            </div>
        </div>

        <!-- Featured Products Card -->
        <div class="card featured">
            <span class="card-icon">⭐</span>
            <h3>Featured Products</h3>
            <p>Select products to feature on the homepage</p>
            <a href="add_featured_products.php">Manage Featured</a>
            <div class="quick-actions">
                <a href="add_featured_products.php" class="quick-btn">Select Products</a>
                <a href="manage_products.php?featured=true" class="quick-btn">View Featured</a>
            </div>
        </div>

        <!-- Stock Management Card -->
        <div class="card stock">
            <span class="card-icon">📊</span>
            <h3>Stock Management</h3>
            <p>Monitor and manage product inventory levels</p>
            <a href="stock.php">See Stock</a>
            <div class="quick-actions">
                <a href="stock.php?filter=low" class="quick-btn">Low Stock</a>
                <a href="stock.php?filter=out" class="quick-btn">Out of Stock</a>
            </div>
        </div>

        <div class="card">
            <span class="card-icon">👥</span>
            <h3>User Management</h3>
            <p>Manage customer accounts and administrators</p>
            <a href="manage_users.php">Manage Users</a>
            <div class="quick-actions">
                <a href="manage_users.php?role=customer" class="quick-btn">Customers</a>
                <a href="manage_users.php?role=admin" class="quick-btn">Admins</a>
            </div>
        </div>
    </div>

    <!-- Quick Links Section -->
    <div class="quick-links-section">
        <h3>🚀 Quick Actions</h3>
        <div class="quick-links-container">
            <a href="add_product.php" class="quick-link-btn" style="background: linear-gradient(135deg, var(--accent-blue), #2563eb);">➕ Add New Product</a>
            <a href="manage_categories.php" class="quick-link-btn" style="background: linear-gradient(135deg, #3b82f6, #2563eb);">📂 Add Category</a>
            <a href="add_featured_products.php" class="quick-link-btn" style="background: linear-gradient(135deg, #f59e0b, #d97706);">⭐ Set Featured</a>
            <a href="manage_orders.php" class="quick-link-btn" style="background: linear-gradient(135deg, #10b981, #059669);">📦 View Orders</a>
            <a href="stock.php" class="quick-link-btn" style="background: linear-gradient(135deg, #10b981, #059669);">📊 Check Stock</a>
            <a href="manage_users.php" class="quick-link-btn" style="background: linear-gradient(135deg, #8b5cf6, #7c3aed);">👥 Manage Users</a>
        </div>
    </div>
</div>

<script>
    // Add some interactive elements
    document.addEventListener('DOMContentLoaded', function() {
        // Add hover effects to cards
        const cards = document.querySelectorAll('.card');
        cards.forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-5px)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
            });
        });

        // Add click animation to buttons
        const buttons = document.querySelectorAll('a, button');
        buttons.forEach(button => {
            button.addEventListener('click', function(e) {
                this.style.transform = 'scale(0.95)';
                setTimeout(() => {
                    this.style.transform = 'scale(1)';
                }, 150);
            });
        });

        // Simple notification system
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has('success')) {
            alert('✅ Operation completed successfully!');
        }

        // Prevent back button after logout
        window.history.pushState(null, "", window.location.href);
        window.onpopstate = function() {
            window.history.pushState(null, "", window.location.href);
        };
    });
</script>

</body>
</html>