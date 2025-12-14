<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') != 'admin') {
    header("Location: admin_login.php");
    exit;
}

include '../includes/db_connect.php';

// Add product
if (isset($_POST['add_product'])) {
    $name = $_POST['product_name'];
    $desc = $_POST['description'];
    $price = $_POST['price'];
    $discount = $_POST['discount'];
    $category = $_POST['category'];
    $stock = $_POST['stock'];

    // Calculate final price
    $final_price = $price - ($price * ($discount / 100));

    // Image upload
    $image_name = $_FILES['image']['name'];
    $tmp = $_FILES['image']['tmp_name'];
    
    // Create uploads directory if it doesn't exist
    if (!is_dir("../uploads/")) {
        mkdir("../uploads/", 0777, true);
    }
    
    move_uploaded_file($tmp, "../uploads/$image_name");

    $stmt = $pdo->prepare("INSERT INTO products (product_name, description, price, discount, final_price, category_id, stock, image) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$name, $desc, $price, $discount, $final_price, $category, $stock, $image_name]);
}

// Update product
if (isset($_POST['update_product'])) {
    $id = $_POST['product_id'];
    $name = $_POST['product_name'];
    $desc = $_POST['description'];
    $price = $_POST['price'];
    $discount = $_POST['discount'];
    $category = $_POST['category'];
    $stock = $_POST['stock'];

    // Calculate final price
    $final_price = $price - ($price * ($discount / 100));

    // Check if new image is uploaded
    if ($_FILES['image']['name']) {
        $image_name = $_FILES['image']['name'];
        $tmp = $_FILES['image']['tmp_name'];
        move_uploaded_file($tmp, "../uploads/$image_name");
        
        $stmt = $pdo->prepare("UPDATE products SET product_name=?, description=?, price=?, discount=?, final_price=?, category_id=?, stock=?, image=? WHERE product_id=?");
        $stmt->execute([$name, $desc, $price, $discount, $final_price, $category, $stock, $image_name, $id]);
    } else {
        $stmt = $pdo->prepare("UPDATE products SET product_name=?, description=?, price=?, discount=?, final_price=?, category_id=?, stock=? WHERE product_id=?");
        $stmt->execute([$name, $desc, $price, $discount, $final_price, $category, $stock, $id]);
    }
    
    header("Location: manage_products.php");
    exit;
}

// Delete product
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM products WHERE product_id = ?");
    $stmt->execute([$id]);
    header("Location: manage_products.php");
    exit;
}

// Get product data for editing
 $edit_product = null;
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM products WHERE product_id = ?");
    $stmt->execute([$id]);
    $edit_product = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products | AR-innovation</title>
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

        .form-container, .list-container {
            background: var(--white);
            padding: 30px;
            border-radius: 12px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        h2 {
            color: var(--dark-blue);
            font-size: 24px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        h2 i {
            color: var(--accent-blue);
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--medium-blue);
        }

        input, textarea, select {
            width: 100%;
            padding: 12px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s ease;
        }

        input:focus, textarea:focus, select:focus {
            outline: none;
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        textarea {
            resize: vertical;
            min-height: 100px;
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

        .btn-edit {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            box-shadow: 0 4px 6px rgba(16, 185, 129, 0.2);
        }

        .btn-edit:hover {
            background: linear-gradient(135deg, #059669, #047857);
            transform: translateY(-2px);
            box-shadow: 0 6px 8px rgba(16, 185, 129, 0.3);
        }

        .btn-delete {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
            box-shadow: 0 4px 6px rgba(239, 68, 68, 0.2);
        }

        .btn-delete:hover {
            background: linear-gradient(135deg, #dc2626, #b91c1c);
            transform: translateY(-2px);
            box-shadow: 0 6px 8px rgba(239, 68, 68, 0.3);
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

        img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .discount-badge {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
            margin-left: 5px;
        }

        .price-old {
            text-decoration: line-through;
            color: #9ca3af;
            font-size: 14px;
        }

        .price-final {
            color: #10b981;
            font-weight: 600;
            font-size: 16px;
        }

        .action-links {
            display: flex;
            gap: 10px;
        }

        .current-image {
            font-size: 14px;
            color: var(--light-blue);
            margin-top: 10px;
            padding: 10px;
            background: rgba(59, 130, 246, 0.05);
            border-radius: 8px;
            border: 1px solid rgba(59, 130, 246, 0.1);
        }

        .current-image img {
            width: 80px;
            height: 80px;
            margin-top: 5px;
        }

        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 10px;
        }

        .category-discount {
            font-size: 12px;
            color: #10b981;
            font-weight: 500;
        }

        @media (max-width: 768px) {
            header {
                padding: 15px 20px;
            }
            
            .container {
                padding: 0 15px;
            }
            
            .form-container, .list-container {
                padding: 20px;
            }
            
            .table-container {
                font-size: 14px;
            }
            
            th, td {
                padding: 8px 10px;
            }
            
            .action-links {
                flex-direction: column;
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
        <a href="manage_categories.php"><i class="fas fa-folder"></i> Categories</a>
        <a href="manage_orders.php"><i class="fas fa-shopping-cart"></i> Orders</a>
    </nav>
</header>

<div class="container">
    <section class="form-container">
        <h2><i class="fas fa-box-plus"></i> <?php echo $edit_product ? 'Edit Product' : 'Add Product'; ?></h2>
        <form method="POST" enctype="multipart/form-data">
            <?php if ($edit_product): ?>
                <input type="hidden" name="product_id" value="<?php echo $edit_product['product_id']; ?>">
            <?php endif; ?>
            
            <div class="form-group">
                <label for="product_name">Product Name</label>
                <input type="text" id="product_name" name="product_name" 
                       placeholder="Enter product name" 
                       value="<?php echo $edit_product ? $edit_product['product_name'] : ''; ?>" 
                       required>
            </div>
            
            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" placeholder="Enter product description"><?php echo $edit_product ? $edit_product['description'] : ''; ?></textarea>
            </div>
            
            <div class="form-group">
                <label for="price">Original Price</label>
                <input type="number" id="price" name="price" placeholder="Enter original price" step="0.01" 
                       value="<?php echo $edit_product ? $edit_product['price'] : ''; ?>" required>
            </div>
            
            <div class="form-group">
                <label for="discount">Discount (%)</label>
                <input type="number" id="discount" name="discount" placeholder="Enter discount percentage" min="0" max="100" 
                       value="<?php echo $edit_product ? $edit_product['discount'] : '0'; ?>">
            </div>
            
            <div class="form-group">
                <label for="category">Category</label>
                <select id="category" name="category" required>
                    <option value="">Select Category</option>
                    <?php
                    $stmt = $pdo->query("SELECT * FROM categories");
                    while ($cat = $stmt->fetch(PDO::FETCH_ASSOC)) {
                        $selected = ($edit_product && $edit_product['category_id'] == $cat['category_id']) ? 'selected' : '';
                        echo "<option value='{$cat['category_id']}' $selected>{$cat['category_name']}" . 
                             ($cat['discount'] > 0 ? " ({$cat['discount']}% category discount)" : "") . 
                             "</option>";
                    }
                    ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="stock">Stock</label>
                <input type="number" id="stock" name="stock" placeholder="Enter stock quantity" 
                       value="<?php echo $edit_product ? $edit_product['stock'] : ''; ?>" required>
            </div>
            
            <div class="form-group">
                <label for="image">Product Image</label>
                <input type="file" id="image" name="image" accept="image/*" <?php echo $edit_product ? '' : 'required'; ?>>
                
                <?php if ($edit_product): ?>
                    <div class="current-image">
                        <strong>Current Image:</strong><br>
                        <img src='../uploads/<?php echo $edit_product['image']; ?>' alt='Current Image'>
                        <div><?php echo $edit_product['image']; ?></div>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="form-actions">
                <?php if ($edit_product): ?>
                    <button type="submit" name="update_product" class="btn btn-edit">
                        <i class="fas fa-save"></i> Update Product
                    </button>
                    <a href="manage_products.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                <?php else: ?>
                    <button type="submit" name="add_product" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add Product
                    </button>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <section class="list-container">
        <h2><i class="fas fa-boxes"></i> All Products</h2>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Price</th>
                        <th>Discount</th>
                        <th>Stock</th>
                        <th>Category</th>
                        <th>Image</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $stmt = $pdo->query("SELECT p.*, c.category_name, c.discount as category_discount FROM products p LEFT JOIN categories c ON p.category_id = c.category_id ORDER BY p.product_id DESC");
                    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                        $discountDisplay = "";
                        if ($row['discount'] > 0) {
                            $discountDisplay = "<span class='discount-badge'>{$row['discount']}% OFF</span>";
                        }
                        
                        $priceDisplay = "";
                        if ($row['discount'] > 0) {
                            $priceDisplay = "
                                <div>
                                    <span class='price-old'>Rs {$row['price']}</span><br>
                                    <span class='price-final'>Rs {$row['final_price']}</span>
                                    {$discountDisplay}
                                </div>
                            ";
                        } else {
                            $priceDisplay = "Rs {$row['price']}";
                        }
                        
                        echo "
                        <tr>
                            <td>{$row['product_id']}</td>
                            <td><strong>{$row['product_name']}</strong></td>
                            <td>{$priceDisplay}</td>
                            <td>{$row['discount']}%</td>
                            <td>{$row['stock']}</td>
                            <td>
                                {$row['category_name']}" . 
                                ($row['category_discount'] > 0 ? "<br><span class='category-discount'>+{$row['category_discount']}% category</span>" : "") . 
                            "</td>
                            <td><img src='../uploads/{$row['image']}' alt='{$row['product_name']}'></td>
                            <td>
                                <div class='action-links'>
                                    <a href='?edit={$row['product_id']}' class='btn btn-edit'>
                                        <i class='fas fa-edit'></i> Edit
                                    </a>
                                    <a href='?delete={$row['product_id']}' class='btn btn-delete' 
                                       onclick=\"return confirm('Are you sure you want to delete this product?')\">
                                        <i class='fas fa-trash'></i> Delete
                                    </a>
                                </div>
                            </td>
                        </tr>
                        ";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<script>
    // Add interactive elements
    document.addEventListener('DOMContentLoaded', function() {
        // Add focus animations to form inputs
        const inputs = document.querySelectorAll('input, textarea, select');
        inputs.forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.style.transform = 'scale(1.02)';
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.style.transform = 'scale(1)';
            });
        });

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