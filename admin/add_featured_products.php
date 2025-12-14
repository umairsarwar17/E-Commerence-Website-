<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header("Location: admin_login.php");
    exit;
}

include '../includes/db_connect.php';

 $message = "";

// Fetch all products
try {
    $products_stmt = $pdo->query("SELECT p.*, c.category_name FROM products p LEFT JOIN categories c ON p.category_id = c.category_id ORDER BY p.product_name");
    $products = $products_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $products = [];
}

// Handle featured product updates
if (isset($_POST['update_featured'])) {
    $featured_products = $_POST['featured'] ?? [];
    
    try {
        // First, set all products as not featured
        $pdo->exec("UPDATE products SET is_featured = FALSE");
        
        // Then set selected products as featured
        if (!empty($featured_products)) {
            $placeholders = str_repeat('?,', count($featured_products) - 1) . '?';
            $stmt = $pdo->prepare("UPDATE products SET is_featured = TRUE WHERE product_id IN ($placeholders)");
            $stmt->execute($featured_products);
        }
        
        $message = "<div class='notification success'>✅ Featured products updated successfully!</div>";
    } catch (PDOException $e) {
        $message = "<div class='notification error'>❌ Error updating featured products: " . $e->getMessage() . "</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Featured Products | AR-innovation</title>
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

        .card-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--dark-blue);
            margin-bottom: 10px;
        }

        .card-description {
            color: var(--light-blue);
            margin-bottom: 20px;
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .product-card {
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 20px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            border-color: var(--accent-blue);
        }

        .product-card.featured {
            background: linear-gradient(135deg, rgba(251, 191, 36, 0.05) 0%, rgba(245, 158, 11, 0.02) 100%);
            border-color: rgba(251, 191, 36, 0.3);
        }

        .product-card.featured::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #f59e0b, #d97706);
        }

        .product-content {
            display: flex;
            gap: 15px;
        }

        .product-image {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .product-details {
            flex: 1;
        }

        .product-name {
            font-weight: 600;
            color: var(--dark-blue);
            margin-bottom: 5px;
            font-size: 1rem;
        }

        .product-category {
            color: var(--light-blue);
            font-size: 0.85rem;
            margin-bottom: 8px;
        }

        .product-price {
            font-weight: 700;
            color: #10b981;
            font-size: 1.1rem;
        }

        .product-discount {
            color: #ef4444;
            font-size: 0.85rem;
            margin-left: 5px;
        }

        .featured-checkbox {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .featured-checkbox input[type="checkbox"] {
            width: 20px;
            height: 20px;
            cursor: pointer;
            accent-color: var(--accent-blue);
        }

        .btn {
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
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

        .btn-secondary {
            background: linear-gradient(135deg, #6b7280, #4b5563);
            color: white;
            box-shadow: 0 4px 6px rgba(107, 114, 128, 0.2);
        }

        .btn-secondary:hover {
            background: linear-gradient(135deg, #4b5563, #374151);
            transform: translateY(-2px);
            box-shadow: 0 6px 8px rgba(107, 114, 128, 0.3);
        }

        .btn-tertiary {
            background: linear-gradient(135deg, #6b7280, #4b5563);
            color: white;
            box-shadow: 0 4px 6px rgba(107, 114, 128, 0.2);
        }

        .btn-tertiary:hover {
            background: linear-gradient(135deg, #4b5563, #374151);
            transform: translateY(-2px);
            box-shadow: 0 6px 8px rgba(107, 114, 128, 0.3);
        }

        .actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        .tips-card {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.05) 0%, rgba(30, 64, 175, 0.02) 100%);
            border: 1px solid rgba(59, 130, 246, 0.1);
            border-radius: 12px;
            padding: 20px;
        }

        .tips-title {
            font-weight: 600;
            color: var(--dark-blue);
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .tips-list {
            list-style: none;
            padding-left: 0;
        }

        .tips-list li {
            padding: 5px 0;
            color: var(--light-blue);
            font-size: 0.9rem;
            display: flex;
            align-items: flex-start;
            gap: 8px;
        }

        .no-products {
            text-align: center;
            padding: 40px 20px;
            color: var(--light-blue);
        }

        .no-products-icon {
            font-size: 3rem;
            margin-bottom: 15px;
            color: var(--medium-blue);
        }

        .no-products-title {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 10px;
            color: var(--dark-blue);
        }

        .no-products-description {
            margin-bottom: 20px;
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
            
            .products-grid {
                grid-template-columns: 1fr;
            }
            
            .product-content {
                flex-direction: column;
                align-items: center;
                text-align: center;
            }
            
            .actions {
                flex-direction: column;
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
        <a href="manage_categories.php"><i class="fas fa-folder"></i> Categories</a>
        <a href="add_featured_products.php" class="text-blue-300"><i class="fas fa-star"></i> Featured</a>
    </nav>
</header>

<div class="container">
    <div class="page-header">
        <h1 class="page-title"><i class="fas fa-star"></i> Manage Featured Products</h1>
        <p class="page-subtitle">Select products to feature on the homepage</p>
    </div>

    <?php echo $message; ?>

    <div class="card">
        <form method="POST">
            <h2 class="card-title">Select Featured Products (Max 8 recommended)</h2>
            <p class="card-description">Check the products you want to feature on the homepage. These will be displayed in the "Featured Products" section.</p>

            <div class="products-grid">
                <?php if (!empty($products)): ?>
                    <?php foreach ($products as $product): ?>
                        <div class="product-card <?php echo $product['is_featured'] ? 'featured' : ''; ?>">
                            <div class="product-content">
                                <img src="../uploads/<?php echo htmlspecialchars($product['image']); ?>" 
                                     alt="<?php echo htmlspecialchars($product['product_name']); ?>" 
                                     class="product-image">
                                <div class="product-details">
                                    <h3 class="product-name"><?php echo htmlspecialchars($product['product_name']); ?></h3>
                                    <p class="product-category"><?php echo htmlspecialchars($product['category_name']); ?></p>
                                    <p class="product-price">
                                        Rs <?php echo number_format($product['final_price'], 2); ?>
                                        <?php if ($product['discount'] > 0): ?>
                                            <span class="product-discount">(<?php echo $product['discount']; ?>% OFF)</span>
                                        <?php endif; ?>
                                    </p>
                                </div>
                                <div class="featured-checkbox">
                                    <input type="checkbox" 
                                           name="featured[]" 
                                           value="<?php echo $product['product_id']; ?>" 
                                           <?php echo $product['is_featured'] ? 'checked' : ''; ?>
                                           id="product-<?php echo $product['product_id']; ?>">
                                    <label for="product-<?php echo $product['product_id']; ?>" class="sr-only">Featured</label>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-products">
                        <div class="no-products-icon">
                            <i class="fas fa-box-open"></i>
                        </div>
                        <h3 class="no-products-title">No Products Available</h3>
                        <p class="no-products-description">Add some products first to feature them.</p>
                        <a href="add_product.php" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Add Product
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <div class="actions">
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Cancel
                </a>
                <button type="button" id="selectAllBtn" class="btn btn-tertiary">
                    <i class="fas fa-check-square"></i> Select All
                </button>
                <button type="submit" name="update_featured" class="btn btn-primary">
                    <i class="fas fa-star"></i> Update Featured Products
                </button>
            </div>
        </form>
    </div>

    <!-- Tips Section -->
    <div class="tips-card">
        <h3 class="tips-title"><i class="fas fa-lightbulb"></i> Tips for Featured Products</h3>
        <ul class="tips-list">
            <li><i class="fas fa-check text-green-500 mt-1"></i> Select products with good images and competitive pricing</li>
            <li><i class="fas fa-check text-green-500 mt-1"></i> Choose a mix of categories for variety</li>
            <li><i class="fas fa-check text-green-500 mt-1"></i> Limit to 6-8 products for best visual appeal</li>
            <li><i class="fas fa-check text-green-500 mt-1"></i> Update featured products regularly to keep the homepage fresh</li>
            <li><i class="fas fa-check text-green-500 mt-1"></i> Consider featuring products with discounts to attract customers</li>
        </ul>
    </div>
</div>

<script>
    // Limit selection to 8 products
    const checkboxes = document.querySelectorAll('input[name="featured[]"]');
    const maxSelection = 8;
    const selectAllBtn = document.getElementById('selectAllBtn');

    checkboxes.forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const checkedCount = document.querySelectorAll('input[name="featured[]"]:checked').length;
            
            if (checkedCount > maxSelection) {
                this.checked = false;
                showNotification(`You can only select up to ${maxSelection} featured products.`, 'error');
            }
            
            updateSelectAllButton();
        });
    });

    // Select all/none functionality
    selectAllBtn.addEventListener('click', function() {
        const isAnyUnchecked = Array.from(checkboxes).some(cb => !cb.checked);
        const checkedCount = document.querySelectorAll('input[name="featured[]"]:checked').length);
        
        if (isAnyUnchecked && checkedCount < maxSelection) {
            // Select up to maxSelection products
            let count = 0;
            checkboxes.forEach(checkbox => {
                if (count < maxSelection) {
                    checkbox.checked = true;
                    count++;
                }
            });
        } else {
            // Deselect all
            checkboxes.forEach(checkbox => {
                checkbox.checked = false;
            });
        }
        
        updateSelectAllButton();
    });

    function updateSelectAllButton() {
        const checkedCount = document.querySelectorAll('input[name="featured[]"]:checked').length;
        
        if (checkedCount === 0) {
            selectAllBtn.innerHTML = '<i class="fas fa-check-square"></i> Select All';
        } else if (checkedCount === checkboxes.length) {
            selectAllBtn.innerHTML = '<i class="fas fa-minus-square"></i> Deselect All';
        } else {
            selectAllBtn.innerHTML = '<i class="fas fa-check-square"></i> Select All';
        }
    }

    function showNotification(message, type = 'success') {
        const notification = document.createElement('div');
        notification.className = `notification ${type}`;
        notification.innerHTML = `
            <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'}"></i>
            <span>${message}</span>
        `;
        
        const container = document.querySelector('.container');
        container.insertBefore(notification, container.firstChild);
        
        setTimeout(() => {
            notification.style.opacity = '0';
            setTimeout(() => notification.remove(), 300);
        }, 3000);
    }

    // Initialize
    updateSelectAllButton();
</script>

</body>
</html>