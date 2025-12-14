<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

include '../includes/db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

if (isset($_POST['place_order'])) {
    $user_id = $_SESSION['user_id'];
    $address = $_POST['address'];
    $phone = $_POST['phone'];
    $payment_method = $_POST['payment_method'];
    $email = $_POST['email'];
    $full_name = $_POST['full_name'];
    $city = $_POST['city'];
    $state = $_POST['state'];
    $postal = $_POST['postal'];
    
    // Combine full address
    $full_address = "$address, $city, $state $postal";
    
    try {
        // Try different common user ID column names
        $user_columns = ['id', 'user_id', 'uid', 'userID', 'UserID'];
        $email_check = null;
        
        foreach ($user_columns as $column) {
            try {
                $email_check = $pdo->prepare("SELECT * FROM users WHERE $column = ? AND email = ?");
                $email_check->execute([$user_id, $email]);
                
                if ($email_check->rowCount() > 0) {
                    break;
                }
            } catch (PDOException $e) {
                continue;
            }
        }
        
        if (!$email_check || $email_check->rowCount() == 0) {
            $_SESSION['error'] = "Email does not match your account email!";
            header("Location: checkout.php");
            exit;
        }
        
        $total = 0;
        foreach ($_SESSION['cart'] as $item) {
            $total += $item['price'] * $item['quantity'];
        }
        
        // Insert into orders table
        $order_stmt = $pdo->prepare("INSERT INTO orders (user_id, total_amount, status, shipping_address, phone, payment_method) 
                           VALUES (?, ?, 'Confirmed', ?, ?, ?)");
        $order_stmt->execute([$user_id, $total, $full_address, $phone, $payment_method]);
        
        $order_id = $pdo->lastInsertId();
        
        // Insert order items
        $item_stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, unit_price) 
                  VALUES (?, ?, ?, ?)");

        foreach ($_SESSION['cart'] as $id => $item) {
            $qty = $item['quantity'];
            $price = $item['price'];
            $item_stmt->execute([$order_id, $id, $qty, $price]);
        }
        
        // Send confirmation email with improved configuration
        $to = $email;
        $subject = "Order Confirmation #$order_id - AR-innovation";
        
        // HTML Email Template
        $message = "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <style>
                body { 
                    font-family: 'Inter', sans-serif; 
                    background-color: #f3f4f6;
                    margin: 0;
                    padding: 0;
                }
                .container {
                    max-width: 600px;
                    margin: 0 auto;
                    background-color: #ffffff;
                }
                .header { 
                    background: linear-gradient(135deg, #1e293b, #334155);
                    color: white; 
                    padding: 40px 30px; 
                    text-align: center;
                }
                .header h1 {
                    margin: 0;
                    font-size: 28px;
                }
                .content { 
                    padding: 40px 30px;
                    color: #1e293b;
                }
                .order-details { 
                    background: #f8fafc; 
                    padding: 25px; 
                    border-radius: 8px;
                    border-left: 4px solid #3b82f6;
                    margin: 20px 0;
                }
                .order-details h3 {
                    color: #334155;
                    margin-top: 0;
                }
                .detail-row {
                    padding: 8px 0;
                    border-bottom: 1px solid #e2e8f0;
                }
                .detail-row:last-child {
                    border-bottom: none;
                }
                .detail-label {
                    color: #64748b;
                    font-weight: 600;
                }
                .detail-value {
                    color: #1e293b;
                }
                .footer { 
                    background: #1e293b; 
                    color: #94a3b8; 
                    padding: 30px; 
                    text-align: center;
                }
                .button {
                    display: inline-block;
                    background: #3b82f6;
                    color: white;
                    padding: 12px 30px;
                    text-decoration: none;
                    border-radius: 6px;
                    margin: 20px 0;
                }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>AR-innovation</h1>
                    <p style='margin: 10px 0 0 0; font-size: 18px;'>Order Confirmation</p>
                </div>
                
                <div class='content'>
                    <h2 style='color: #334155;'>Thank you for your order, $full_name!</h2>
                    <p style='color: #64748b; line-height: 1.6;'>
                        Your order has been confirmed and will be delivered within 5-7 working days. 
                        We'll send you tracking information once your order ships.
                    </p>
                    
                    <div class='order-details'>
                        <h3>Order Summary</h3>
                        <div class='detail-row'>
                            <span class='detail-label'>Order ID:</span> 
                            <span class='detail-value'>#$order_id</span>
                        </div>
                        <div class='detail-row'>
                            <span class='detail-label'>Total Amount:</span> 
                            <span class='detail-value'>Rs " . number_format($total, 2) . "</span>
                        </div>
                        <div class='detail-row'>
                            <span class='detail-label'>Payment Method:</span> 
                            <span class='detail-value'>" . ucfirst($payment_method) . "</span>
                        </div>
                    </div>
                    
                    <div class='order-details'>
                        <h3>Shipping Information</h3>
                        <div class='detail-row'>
                            <span class='detail-label'>Address:</span><br>
                            <span class='detail-value'>$full_address</span>
                        </div>
                        <div class='detail-row'>
                            <span class='detail-label'>Phone:</span> 
                            <span class='detail-value'>$phone</span>
                        </div>
                    </div>
                    
                    <p style='color: #64748b; line-height: 1.6;'>
                        You can track your order using your order ID on our website. 
                        If you have any questions, please don't hesitate to contact our support team.
                    </p>
                </div>
                
                <div class='footer'>
                    <p style='margin: 0; font-size: 16px; color: #cbd5e1;'><strong>AR-innovation</strong></p>
                    <p style='margin: 10px 0 0 0;'>Innovative Solutions</p>
                    <p style='margin: 10px 0 0 0; font-size: 12px;'>© " . date('Y') . " AR-innovation. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        // Email headers with proper configuration
        $headers = array();
        $headers[] = "MIME-Version: 1.0";
        $headers[] = "Content-type: text/html; charset=UTF-8";
        $headers[] = "From: AR-innovation <noreply@ar-innovation.com>";
        $headers[] = "Reply-To: support@ar-innovation.com";
        $headers[] = "X-Mailer: PHP/" . phpversion();
        
        // Try to send email
        $mail_sent = @mail($to, $subject, $message, implode("\r\n", $headers));
        
        if ($mail_sent) {
            $_SESSION['success'] = "Order placed successfully! Check your email for confirmation.";
            error_log("Email sent successfully to $to for order #$order_id");
        } else {
            $_SESSION['success'] = "Order placed successfully! (Email notification failed - please check your spam folder)";
            error_log("Failed to send email to $to for order #$order_id. Error: " . error_get_last()['message']);
        }
        
        // Clear cart
        unset($_SESSION['cart']);
        header("Location: order_success.php?id=$order_id");
        exit;
        
    } catch (PDOException $e) {
        $_SESSION['error'] = "Failed to place order. Please try again. Error: " . $e->getMessage();
        header("Location: checkout.php");
        exit;
    }
}

// Calculate totals
 $subtotal = 0;
 $item_count = 0;
if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $subtotal += $item['price'] * $item['quantity'];
        $item_count += $item['quantity'];
    }
}
 $shipping = 0;
 $tax = 0;
 $total = $subtotal + $shipping + $tax;

// Get user email
try {
    $user_columns = ['id', 'user_id', 'uid', 'userID', 'UserID'];
    $user_email = '';
    
    foreach ($user_columns as $column) {
        try {
            $user_stmt = $pdo->prepare("SELECT email FROM users WHERE $column = ?");
            $user_stmt->execute([$_SESSION['user_id']]);
            $user_data = $user_stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user_data && isset($user_data['email'])) {
                $user_email = $user_data['email'];
                break;
            }
        } catch (PDOException $e) {
            continue;
        }
    }
} catch (PDOException $e) {
    $user_email = '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout | AR-innovation</title>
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
        
        /* Checkout Section */
        .checkout-section {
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
        
        .checkout-container {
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
            .checkout-container {
                grid-template-columns: 1fr;
            }
        }
        
        /* Form Cards */
        .form-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 2.5rem;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.2);
            margin-bottom: 2rem;
        }
        
        .form-header {
            display: flex;
            align-items: center;
            margin-bottom: 2rem;
        }
        
        .step-number {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--accent-blue), #2563eb);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            margin-right: 1rem;
        }
        
        .form-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--dark-blue);
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--dark-blue);
        }
        
        .form-input {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .form-input:focus {
            outline: none;
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1);
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
        }
        
        /* Payment Methods */
        .payment-methods {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        .payment-option {
            position: relative;
        }
        
        .payment-option input[type="radio"] {
            position: absolute;
            opacity: 0;
        }
        
        .payment-option label {
            display: flex;
            align-items: center;
            padding: 1rem;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .payment-option input[type="radio"]:checked + label {
            border-color: var(--accent-blue);
            background: rgba(59, 130, 246, 0.05);
        }
        
        .payment-icon {
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f1f5f9;
            border-radius: 10px;
            margin-right: 1rem;
            font-size: 1.2rem;
        }
        
        .payment-option input[type="radio"]:checked + label .payment-icon {
            background: var(--accent-blue);
            color: white;
        }
        
        .payment-details {
            flex: 1;
        }
        
        .payment-title {
            font-weight: 600;
            color: var(--dark-blue);
            margin-bottom: 0.25rem;
        }
        
        .payment-desc {
            font-size: 0.875rem;
            color: var(--light-blue);
        }
        
        .payment-radio {
            width: 20px;
            height: 20px;
            border: 2px solid #e2e8f0;
            border-radius: 50%;
            position: relative;
        }
        
        .payment-option input[type="radio"]:checked + label .payment-radio::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 10px;
            height: 10px;
            background: var(--accent-blue);
            border-radius: 50%;
        }
        
        /* Order Summary */
        .order-summary {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 2.5rem;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.2);
            position: sticky;
            top: 120px;
        }
        
        .summary-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--dark-blue);
            margin-bottom: 1.5rem;
            text-align: center;
        }
        
        .cart-items {
            max-height: 300px;
            overflow-y: auto;
            margin-bottom: 1.5rem;
        }
        
        .cart-item {
            display: flex;
            align-items: center;
            padding: 1rem;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .cart-item:last-child {
            border-bottom: none;
        }
        
        .item-image {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 10px;
            margin-right: 1rem;
        }
        
        .item-details {
            flex: 1;
        }
        
        .item-name {
            font-weight: 600;
            color: var(--dark-blue);
            margin-bottom: 0.25rem;
        }
        
        .item-quantity {
            font-size: 0.875rem;
            color: var(--light-blue);
        }
        
        .item-price {
            font-weight: 700;
            color: var(--dark-blue);
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 0.75rem 0;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .summary-row:last-of-type {
            border-bottom: none;
            border-top: 2px solid var(--accent-blue);
            margin-top: 0.5rem;
            padding-top: 1rem;
        }
        
        .summary-label {
            font-weight: 500;
            color: var(--light-blue);
        }
        
        .summary-value {
            font-weight: 700;
            color: var(--dark-blue);
        }
        
        .summary-total .summary-label,
        .summary-total .summary-value {
            font-size: 1.25rem;
            color: var(--accent-blue);
        }
        
        /* Buttons */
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
            width: 100%;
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
        
        /* Alert Messages */
        .alert {
            padding: 1rem 1.5rem;
            border-radius: 12px;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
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
            
            .form-row {
                grid-template-columns: 1fr;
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
                <a href="checkout.php" class="active"><i class="fas fa-credit-card"></i> Checkout</a>
                <a href="my_orders.php"><i class="fas fa-box"></i> Orders</a>
                <a href="profile.php"><i class="fas fa-user"></i> Profile</a>
                <a href="../auth/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </nav>
        </div>
    </header>

    <div class="container">
        <section class="checkout-section">
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-error">
                    <div class="alert-icon"><i class="fas fa-exclamation-circle"></i></div>
                    <div><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
                </div>
            <?php endif; ?>

            <div class="section-header">
                <h1 class="section-title">
                    <i class="fas fa-credit-card"></i> Checkout
                </h1>
                <p class="section-subtitle">Complete your order and get your items delivered</p>
            </div>

            <div class="checkout-container">
                <!-- Left Column - Checkout Form -->
                <div>
                    <!-- Shipping Information -->
                    <div class="form-card">
                        <div class="form-header">
                            <div class="step-number">1</div>
                            <h2 class="form-title">Shipping Information</h2>
                        </div>
                        
                        <form method="POST" id="checkout-form">
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">Full Name</label>
                                    <input type="text" name="full_name" required class="form-input" placeholder="John Doe">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Phone Number</label>
                                    <input type="tel" name="phone" required class="form-input" placeholder="+92 300 1234567">
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Email Address</label>
                                <input type="email" name="email" required class="form-input" placeholder="john.doe@example.com"
                                    value="<?php echo htmlspecialchars($user_email); ?>">
                            </div>

                            <div class="form-group">
                                <label class="form-label">Shipping Address</label>
                                <textarea name="address" rows="4" required class="form-input" placeholder="Enter your complete shipping address"></textarea>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">City</label>
                                    <input type="text" name="city" required class="form-input" placeholder="Sahiwal">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">State/Province</label>
                                    <input type="text" name="state" required class="form-input" placeholder="Punjab">
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Postal Code</label>
                                <input type="text" name="postal" required class="form-input" placeholder="57000">
                            </div>
                        </form>
                    </div>

                    <!-- Payment Method -->
                    <div class="form-card">
                        <div class="form-header">
                            <div class="step-number">2</div>
                            <h2 class="form-title">Payment Method</h2>
                        </div>

                        <div class="payment-methods">
                            <div class="payment-option">
                                <input type="radio" id="cod" name="payment_method" value="cod" checked>
                                <label for="cod">
                                    <div class="payment-icon">
                                        <i class="fas fa-money-bill-wave"></i>
                                    </div>
                                    <div class="payment-details">
                                        <div class="payment-title">Cash on Delivery</div>
                                        <div class="payment-desc">Pay when you receive your order</div>
                                    </div>
                                    <div class="payment-radio"></div>
                                </label>
                            </div>

                            <div class="payment-option">
                                <input type="radio" id="jazzcash" name="payment_method" value="jazzcash">
                                <label for="jazzcash">
                                    <div class="payment-icon">
                                        <i class="fas fa-mobile-alt"></i>
                                    </div>
                                    <div class="payment-details">
                                        <div class="payment-title">JazzCash</div>
                                        <div class="payment-desc">Pay with your JazzCash account</div>
                                    </div>
                                    <div class="payment-radio"></div>
                                </label>
                            </div>

                            <div class="payment-option">
                                <input type="radio" id="easypaisa" name="payment_method" value="easypaisa">
                                <label for="easypaisa">
                                    <div class="payment-icon">
                                        <i class="fas fa-wallet"></i>
                                    </div>
                                    <div class="payment-details">
                                        <div class="payment-title">EasyPaisa</div>
                                        <div class="payment-desc">Pay with your EasyPaisa account</div>
                                    </div>
                                    <div class="payment-radio"></div>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column - Order Summary -->
                <div class="order-summary">
                    <h3 class="summary-title">Order Summary</h3>
                    
                    <!-- Cart Items -->
                    <div class="cart-items">
                        <?php if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])): ?>
                            <?php foreach ($_SESSION['cart'] as $id => $item): ?>
                                <div class="cart-item">
                                    <img src="../uploads/<?= htmlspecialchars($item['image']) ?>" 
                                         alt="<?= htmlspecialchars($item['name']) ?>"
                                         class="item-image">
                                    <div class="item-details">
                                        <div class="item-name"><?= htmlspecialchars($item['name']) ?></div>
                                        <div class="item-quantity">Qty: <?= $item['quantity'] ?></div>
                                    </div>
                                    <div class="item-price">Rs <?= number_format($item['price'] * $item['quantity'], 2) ?></div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-center text-gray-500 py-8">Your cart is empty</p>
                        <?php endif; ?>
                    </div>

                    <!-- Pricing Details -->
                    <div class="summary-row">
                        <span class="summary-label">Subtotal (<?= $item_count ?> items):</span>
                        <span class="summary-value">Rs <?= number_format($subtotal, 2) ?></span>
                    </div>
                    <div class="summary-row">
                        <span class="summary-label">Shipping:</span>
                        <span class="summary-value">Free</span>
                    </div>
                    <div class="summary-row">
                        <span class="summary-label">Tax:</span>
                        <span class="summary-value">Rs <?= number_format($tax, 2) ?></span>
                    </div>
                    <div class="summary-row summary-total">
                        <span class="summary-label">Grand Total:</span>
                        <span class="summary-value">Rs <?= number_format($total, 2) ?></span>
                    </div>

                    <!-- Place Order Button -->
                    <button type="submit" form="checkout-form" name="place_order" class="btn btn-primary">
                        <i class="fas fa-shopping-bag"></i> Place Order
                    </button>

                    <!-- Security Badge -->
                    <div class="mt-6 flex items-center justify-center space-x-2 text-sm text-gray-600">
                        <i class="fas fa-lock"></i>
                        <span>Secure checkout</span>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <script>
        document.getElementById('checkout-form').addEventListener('submit', function(e) {
            const phone = this.querySelector('input[name="phone"]').value;
            const phoneRegex = /^[\+]?[(]?[0-9]{3}[)]?[-\s\.]?[0-9]{3}[-\s\.]?[0-9]{4,6}$/;
            
            if (!phoneRegex.test(phone.replace(/\s/g, ''))) {
                e.preventDefault();
                alert('Please enter a valid phone number');
                return false;
            }

            <?php if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])): ?>
                e.preventDefault();
                alert('Your cart is empty!');
                return false;
            <?php endif; ?>
        });
    </script>
</body>
</html>