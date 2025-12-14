<?php
session_start();
include '../includes/db_connect.php';

// Initialize cart
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Add to cart
if (isset($_GET['add'])) {
    $id = $_GET['add'];
    if (isset($_SESSION['cart'][$id])) {
        $_SESSION['cart'][$id]['quantity']++;
    } else {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE product_id = ?");
        $stmt->execute([$id]);
        $product = $stmt->fetch();
        $_SESSION['cart'][$id] = [
            'name' => $product['product_name'],
            'price' => $product['final_price'],
            'image' => $product['image'],
            'quantity' => 1
        ];
    }
    header("Location: cart.php");
    exit;
}

// Remove item
if (isset($_GET['remove'])) {
    $id = $_GET['remove'];
    unset($_SESSION['cart'][$id]);
    header("Location: cart.php");
    exit;
}

// Update quantities
if (isset($_POST['update_cart'])) {
    foreach ($_POST['quantity'] as $id => $qty) {
        if ($qty > 0) {
            $_SESSION['cart'][$id]['quantity'] = $qty;
        } else {
            unset($_SESSION['cart'][$id]);
        }
    }
}

// Clear cart
if (isset($_GET['clear'])) {
    $_SESSION['cart'] = [];
    header("Location: cart.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart | AR-innovation</title>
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
        
        .cart-count {
            background: linear-gradient(135deg, #ff6b6b, #ee5a6f);
            color: white;
            border-radius: 50%;
            padding: 0.2rem 0.5rem;
            font-size: 0.75rem;
            margin-left: 0.4rem;
            animation: pulse 2s infinite;
            box-shadow: 0 4px 15px rgba(255, 107, 107, 0.4);
            font-weight: 700;
        }
        
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }
        
        /* Cart Section */
        .cart-section {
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
        
        .cart-container {
            display: grid;
            grid-template-columns: 1fr 420px;
            gap: 2.5rem;
            animation: fadeInUp 1s ease 0.2s both;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @media (max-width: 1024px) {
            .cart-container {
                grid-template-columns: 1fr;
            }
        }
        
        /* Cart Items Card */
        .cart-items {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 2.5rem;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .cart-item {
            display: grid;
            grid-template-columns: 110px 1fr auto auto auto;
            gap: 1.5rem;
            align-items: center;
            padding: 2rem 1rem;
            border-bottom: 2px solid #f0f0f0;
            transition: all 0.3s ease;
            animation: fadeIn 0.5s ease;
            position: relative;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateX(-20px); }
            to { opacity: 1; transform: translateX(0); }
        }
        
        .cart-item:hover {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.03), rgba(29, 78, 216, 0.03));
            border-radius: 20px;
            padding-left: 1.5rem;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
        }
        
        .cart-item:last-child {
            border-bottom: none;
        }
        
        .item-image {
            width: 90px;
            height: 90px;
            border-radius: 18px;
            object-fit: cover;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
            transition: all 0.4s ease;
            border: 3px solid rgba(255, 255, 255, 0.8);
        }
        
        .item-image:hover {
            transform: scale(1.15) rotate(2deg);
            box-shadow: 0 12px 35px rgba(59, 130, 246, 0.3);
        }
        
        .item-details h3 {
            color: var(--dark-blue);
            margin-bottom: 0.6rem;
            font-weight: 700;
            font-size: 1.1rem;
            letter-spacing: -0.5px;
        }
        
        .item-price {
            background: linear-gradient(135deg, var(--accent-blue), #2563eb);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: 800;
            font-size: 1.2rem;
        }
        
        .quantity-controls {
            display: flex;
            align-items: center;
            gap: 0.8rem;
            background: #f8f9fa;
            padding: 0.5rem;
            border-radius: 50px;
            box-shadow: inset 0 2px 8px rgba(0, 0, 0, 0.05);
        }
        
        .quantity-btn {
            background: linear-gradient(135deg, var(--accent-blue), #2563eb);
            color: white;
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            font-size: 1.2rem;
            font-weight: bold;
            box-shadow: 0 4px 15px rgba(59, 130, 246, 0.3);
        }
        
        .quantity-btn:hover {
            transform: scale(1.15) rotate(90deg);
            box-shadow: 0 6px 20px rgba(59, 130, 246, 0.5);
        }
        
        .quantity-btn:active {
            transform: scale(0.95);
        }
        
        .quantity-input {
            width: 70px;
            text-align: center;
            padding: 0.6rem;
            border: 2px solid transparent;
            border-radius: 12px;
            font-weight: 700;
            font-size: 1.1rem;
            background: white;
            transition: all 0.3s ease;
        }
        
        .quantity-input:focus {
            outline: none;
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1);
        }
        
        .item-total {
            font-weight: 800;
            color: var(--dark-blue);
            font-size: 1.3rem;
            letter-spacing: -0.5px;
        }
        
        .remove-btn {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
            border: none;
            padding: 0.8rem 1.3rem;
            border-radius: 50px;
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            font-weight: 700;
            font-size: 0.9rem;
            box-shadow: 0 6px 20px rgba(239, 68, 68, 0.3);
        }
        
        .remove-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(239, 68, 68, 0.5);
            background: linear-gradient(135deg, #dc2626, #ef4444);
        }
        
        .remove-btn:active {
            transform: translateY(-1px);
        }
        
        /* Cart Summary */
        .cart-summary {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 2.5rem;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            height: fit-content;
            position: sticky;
            top: 120px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: all 0.3s ease;
        }
        
        .cart-summary:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.25);
        }
        
        .summary-title {
            font-size: 1.8rem;
            font-weight: 800;
            margin-bottom: 2rem;
            color: var(--dark-blue);
            text-align: center;
            letter-spacing: -1px;
            position: relative;
            padding-bottom: 1rem;
        }
        
        .summary-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 4px;
            background: linear-gradient(135deg, var(--accent-blue), #2563eb);
            border-radius: 10px;
        }
        
        .summary-item {
            display: flex;
            justify-content: space-between;
            padding: 1.2rem 0;
            border-bottom: 2px solid #f0f0f0;
            font-size: 1.05rem;
            transition: all 0.3s ease;
        }
        
        .summary-item:hover {
            padding-left: 0.5rem;
            color: var(--accent-blue);
        }
        
        .summary-item span:first-child {
            color: var(--light-blue);
            font-weight: 500;
        }
        
        .summary-item span:last-child {
            font-weight: 700;
            color: var(--dark-blue);
        }
        
        .summary-total {
            font-size: 1.5rem;
            font-weight: 800;
            border-bottom: none;
            margin-top: 1rem;
            padding-top: 1.5rem;
            border-top: 3px solid var(--accent-blue);
        }
        
        .summary-total span {
            background: linear-gradient(135deg, var(--accent-blue), #2563eb);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        /* Action Buttons */
        .action-buttons {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 1rem 2rem;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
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
            background: rgba(255, 255, 255, 0.1);
            color: var(--accent-blue);
            border: 2px solid var(--accent-blue);
        }
        
        .btn-secondary:hover {
            background: var(--accent-blue);
            color: white;
            transform: translateY(-2px);
        }
        
        .btn-danger {
            background: rgba(239, 68, 68, 0.1);
            color: #dc2626;
            border: 2px solid rgba(239, 68, 68, 0.2);
        }
        
        .btn-danger:hover {
            background: #dc2626;
            color: white;
            transform: translateY(-2px);
        }
        
        .checkout-btn {
            background: linear-gradient(135deg, var(--accent-blue), #2563eb);
            color: white;
            border: none;
            padding: 1.3rem 2rem;
            border-radius: 50px;
            font-size: 1.2rem;
            font-weight: 800;
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            width: 100%;
            margin-top: 1.5rem;
            box-shadow: 0 10px 30px rgba(59, 130, 246, 0.4);
            position: relative;
            overflow: hidden;
            text-decoration: none;
            display: block;
            text-align: center;
        }
        
        .checkout-btn::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.3);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }
        
        .checkout-btn:hover::before {
            width: 400px;
            height: 400px;
        }
        
        .checkout-btn:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(59, 130, 246, 0.6);
        }
        
        .checkout-btn:active {
            transform: translateY(-2px);
        }
        
        .cart-actions {
            display: flex;
            gap: 1rem;
            margin-top: 2.5rem;
        }
        
        .update-btn, .clear-btn {
            padding: 1.2rem 2rem;
            border: none;
            border-radius: 50px;
            font-weight: 800;
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            flex: 1;
            font-size: 1rem;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .update-btn {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
        }
        
        .update-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 35px rgba(16, 185, 129, 0.4);
        }
        
        .clear-btn {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
        }
        
        .clear-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 35px rgba(239, 68, 68, 0.4);
        }
        
        .back-link {
            color: var(--accent-blue);
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-block;
            padding: 0.5rem 1rem;
            border-radius: 50px;
        }
        
        .back-link:hover {
            background: rgba(59, 130, 246, 0.1);
            transform: translateX(-5px);
        }
        
        /* Empty Cart */
        .empty-cart {
            text-align: center;
            padding: 6rem 2rem;
            color: white;
            animation: fadeInUp 1s ease;
        }
        
        .empty-cart-icon {
            font-size: 8rem;
            margin-bottom: 2rem;
            opacity: 0.9;
            animation: float 3s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-20px); }
        }
        
        .empty-cart h2 {
            font-size: 2.5rem;
            margin-bottom: 1.5rem;
            font-weight: 800;
            text-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
        }
        
        .empty-cart p {
            font-size: 1.3rem;
            margin-bottom: 2.5rem;
            opacity: 0.95;
            font-weight: 300;
        }
        
        .continue-shopping {
            background: white;
            color: var(--accent-blue);
            padding: 1.2rem 3rem;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 800;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            display: inline-block;
            box-shadow: 0 10px 30px rgba(255, 255, 255, 0.3);
            font-size: 1.1rem;
        }
        
        .continue-shopping:hover {
            transform: translateY(-5px) scale(1.05);
            box-shadow: 0 15px 40px rgba(255, 255, 255, 0.5);
            background: linear-gradient(135deg, white, #f8f9fa);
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
            
            .cart-item {
                grid-template-columns: 90px 1fr;
                gap: 1rem;
            }
            
            .quantity-controls, .item-total, .remove-btn {
                grid-column: 1 / -1;
                justify-self: start;
            }
            
            .quantity-controls {
                width: 100%;
                justify-content: center;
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
                <a href="cart.php" class="active"><i class="fas fa-shopping-cart"></i> Cart <span class="cart-count"><?= count($_SESSION['cart']); ?></span></a>
                <a href="checkout.php"><i class="fas fa-credit-card"></i> Checkout</a>
                <a href="my_orders.php"><i class="fas fa-box"></i> Orders</a>
                <a href="profile.php"><i class="fas fa-user"></i> Profile</a>
                <a href="../auth/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </nav>
        </div>
    </header>

    <div class="container">
        <section class="cart-section">
            <?php if (empty($_SESSION['cart'])): ?>
                <div class="empty-cart">
                    <div class="empty-cart-icon"><i class="fas fa-shopping-cart"></i></div>
                    <h2>Your cart is empty</h2>
                    <p>Discover our amazing products and add them to your cart!</p>
                    <a href="../index.php" class="continue-shopping">Start Shopping</a>
                </div>
            <?php else: ?>
                <div class="section-header">
                    <h1 class="section-title">
                        <i class="fas fa-shopping-cart"></i> Your Shopping Cart
                    </h1>
                    <p class="section-subtitle">Review your items and proceed to checkout</p>
                </div>

                <div class="cart-container">
                    <div class="cart-items">
                        <form method="POST" id="cart-form">
                            <?php
                            $grand_total = 0;
                            $item_count = 0;
                            foreach ($_SESSION['cart'] as $id => $item):
                                $total = $item['price'] * $item['quantity'];
                                $grand_total += $total;
                                $item_count += $item['quantity'];
                            ?>
                            <div class="cart-item">
                                <img src="../uploads/<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" class="item-image">
                                
                                <div class="item-details">
                                    <h3><?= htmlspecialchars($item['name']) ?></h3>
                                    <div class="item-price">Rs <?= number_format($item['price'], 2) ?></div>
                                </div>
                                
                                <div class="quantity-controls">
                                    <button type="button" class="quantity-btn" onclick="updateQuantity(<?= $id ?>, -1)">−</button>
                                    <input type="number" name="quantity[<?= $id ?>]" value="<?= $item['quantity'] ?>" min="1" class="quantity-input" onchange="this.form.submit()">
                                    <button type="button" class="quantity-btn" onclick="updateQuantity(<?= $id ?>, 1)">+</button>
                                </div>
                                
                                <div class="item-total">Rs <?= number_format($total, 2) ?></div>
                                
                                <button type="button" class="remove-btn" onclick="removeItem(<?= $id ?>)">Remove</button>
                            </div>
                            <?php endforeach; ?>
                            
                            <div class="cart-actions">
                                <button type="submit" name="update_cart" class="update-btn">Update Cart</button>
                                <a href="?clear=1" class="clear-btn" onclick="return confirm('Are you sure you want to clear your cart?')">Clear Cart</a>
                            </div>
                        </form>
                    </div>

                    <div class="cart-summary">
                        <h3 class="summary-title">Order Summary</h3>
                        
                        <div class="summary-item">
                            <span>Items (<?= $item_count ?>):</span>
                            <span>Rs <?= number_format($grand_total, 2) ?></span>
                        </div>
                        
                        <div class="summary-item">
                            <span>Shipping:</span>
                            <span>Free</span>
                        </div>
                        
                        <div class="summary-item">
                            <span>Tax:</span>
                            <span>Rs 0.00</span>
                        </div>
                        
                        <div class="summary-item summary-total">
                            <span>Grand Total:</span>
                            <span>Rs <?= number_format($grand_total, 2) ?></span>
                        </div>
                        
                        <a href="checkout.php" class="checkout-btn">Proceed to Checkout</a>
                        
                        <div style="text-align: center; margin-top: 1.5rem;">
                            <a href="../index.php" class="back-link">Continue Shopping</a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <script>
        function updateQuantity(id, change) {
            const input = document.querySelector(`input[name="quantity[${id}]"]`);
            let newValue = parseInt(input.value) + change;
            if (newValue < 1) newValue = 1;
            input.value = newValue;
            document.getElementById('cart-form').submit();
        }

        function removeItem(id) {
            if (confirm('Are you sure you want to remove this item from your cart?')) {
                window.location.href = `?remove=${id}`;
            }
        }

        // Auto-submit when quantity input loses focus
        document.querySelectorAll('.quantity-input').forEach(input => {
            input.addEventListener('blur', function() {
                if (this.value < 1) this.value = 1;
                this.form.submit();
            });
        });

        // Add floating animation to cart items on load
        document.addEventListener('DOMContentLoaded', function() {
            const items = document.querySelectorAll('.cart-item');
            items.forEach((item, index) => {
                item.style.animationDelay = `${index * 0.1}s`;
            });
        });
    </script>
</body>
</html>