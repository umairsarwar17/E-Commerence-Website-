<?php
session_start();
include '../includes/db_connect.php';

// Check if user logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

 $user_id = $_SESSION['user_id'];

try {
    // Fetch user data using PDO
    $user_stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
    $user_stmt->execute([$user_id]);
    $user = $user_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        throw new Exception("User not found");
    }
    
    // Fetch order statistics
    $total_orders_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM orders WHERE user_id = ?");
    $total_orders_stmt->execute([$user_id]);
    $total_orders = $total_orders_stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    $pending_orders_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM orders WHERE user_id = ? AND status = 'Pending'");
    $pending_orders_stmt->execute([$user_id]);
    $pending_orders = $pending_orders_stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    $delivered_orders_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM orders WHERE user_id = ? AND status = 'Delivered'");
    $delivered_orders_stmt->execute([$user_id]);
    $delivered_orders = $delivered_orders_stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    $total_spent_stmt = $pdo->prepare("SELECT SUM(total_amount) as total FROM orders WHERE user_id = ? AND status != 'Cancelled'");
    $total_spent_stmt->execute([$user_id]);
    $total_spent = $total_spent_stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
    
} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | AR-innovation</title>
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
        
        /* Profile Section */
        .profile-section {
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
        
        .profile-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3rem;
            align-items: start;
        }
        
        @media (max-width: 768px) {
            .profile-container {
                grid-template-columns: 1fr;
            }
        }
        
        /* Profile Card */
        .profile-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 2.5rem;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .profile-header {
            display: flex;
            align-items: center;
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .profile-avatar {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #3b82f6, #1e40af);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            color: white;
            font-weight: bold;
            position: relative;
            overflow: hidden;
        }
        
        .profile-avatar::before {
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
        
        .profile-title h3 {
            font-size: 1.5rem;
            color: var(--dark-blue);
            margin-bottom: 0.5rem;
        }
        
        .profile-title p {
            color: var(--light-blue);
        }
        
        .profile-info {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }
        
        .info-item {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .info-item:last-child {
            border-bottom: none;
        }
        
        .info-label {
            font-size: 0.875rem;
            color: var(--light-blue);
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .info-value {
            font-size: 1.1rem;
            color: var(--text-dark);
            font-weight: 500;
        }
        
        .info-value.empty {
            color: var(--light-blue);
            font-style: italic;
        }
        
        /* Stats Card */
        .stats-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 2.5rem;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .stats-header {
            margin-bottom: 2rem;
        }
        
        .stats-header h3 {
            font-size: 1.5rem;
            color: var(--dark-blue);
            margin-bottom: 0.5rem;
        }
        
        .stats-header p {
            color: var(--light-blue);
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-item {
            text-align: center;
            padding: 1.5rem;
            background: rgba(59, 130, 246, 0.1);
            border-radius: 12px;
            transition: transform 0.3s ease;
        }
        
        .stat-item:hover {
            transform: translateY(-5px);
            background: rgba(59, 130, 246, 0.15);
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: var(--accent-blue);
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            font-size: 0.875rem;
            color: var(--light-blue);
            text-transform: uppercase;
            letter-spacing: 0.5px;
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
        
        /* Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-top: 2rem;
        }
        
        .action-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 12px;
            text-align: center;
            text-decoration: none;
            color: var(--text-dark);
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.2);
            padding: 1.5rem;
        }
        
        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            border-color: var(--accent-blue);
        }
        
        .action-icon {
            font-size: 2rem;
            margin-bottom: 1rem;
            color: var(--accent-blue);
        }
        
        .action-title {
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--dark-blue);
        }
        
        .action-desc {
            font-size: 0.875rem;
            color: var(--light-blue);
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
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .profile-header {
                flex-direction: column;
                text-align: center;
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
                <a href="my_orders.php"><i class="fas fa-box"></i> Orders</a>
                <a href="profile.php" class="active"><i class="fas fa-user"></i> Profile</a>
                <a href="../auth/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </nav>
        </div>
    </header>

    <div class="container">
        <section class="profile-section">
            <div class="section-header">
                <h1 class="section-title">
                    <i class="fas fa-user-circle"></i> My Profile
                </h1>
                <p class="section-subtitle">Manage your account information and preferences</p>
            </div>

            <div class="profile-container">
                <!-- Profile Information -->
                <div class="profile-card">
                    <div class="profile-header">
                        <div class="profile-avatar">
                            <?= strtoupper(substr($user['full_name'] ?? 'U', 0, 1)) ?>
                        </div>
                        <div class="profile-title">
                            <h3><?= htmlspecialchars($user['full_name'] ?? 'User') ?></h3>
                            <p>Member since <?= date('M Y', strtotime($user['created_at'] ?? 'now')) ?></p>
                        </div>
                    </div>

                    <div class="profile-info">
                        <div class="info-item">
                            <span class="info-label">Full Name</span>
                            <span class="info-value"><?= htmlspecialchars($user['full_name'] ?? 'Not set') ?></span>
                        </div>
                        
                        <div class="info-item">
                            <span class="info-label">Email Address</span>
                            <span class="info-value"><?= htmlspecialchars($user['email'] ?? 'Not set') ?></span>
                        </div>
                        
                        <div class="info-item">
                            <span class="info-label">Phone Number</span>
                            <span class="info-value <?= empty($user['phone']) ? 'empty' : '' ?>">
                                <?= !empty($user['phone']) ? htmlspecialchars($user['phone']) : 'Not provided' ?>
                            </span>
                        </div>
                        
                        <div class="info-item">
                            <span class="info-label">Address</span>
                            <span class="info-value <?= empty($user['address']) ? 'empty' : '' ?>">
                                <?= !empty($user['address']) ? htmlspecialchars($user['address']) : 'Not provided' ?>
                            </span>
                        </div>
                        
                        <div class="info-item">
                            <span class="info-label">Account Type</span>
                            <span class="info-value">
                                <span style="color: <?= ($user['user_role'] ?? 'customer') === 'admin' ? '#dc2626' : '#059669' ?>; font-weight: 600;">
                                    <?= ucfirst($user['user_role'] ?? 'customer') ?>
                                </span>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Stats and Actions -->
                <div class="stats-card">
                    <div class="stats-header">
                        <h3>Account Overview</h3>
                        <p>Your activity and quick actions</p>
                    </div>

                    <div class="stats-grid">
                        <div class="stat-item">
                            <div class="stat-number"><?= $total_orders ?></div>
                            <div class="stat-label">Total Orders</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number"><?= $pending_orders ?></div>
                            <div class="stat-label">Pending</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number"><?= $delivered_orders ?></div>
                            <div class="stat-label">Delivered</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number">Rs <?= number_format($total_spent, 2) ?></div>
                            <div class="stat-label">Total Spent</div>
                        </div>
                    </div>

                    <div class="action-buttons">
                        <a href="update_profile.php" class="btn btn-primary">
                            <i class="fas fa-edit"></i> Update Profile
                        </a>
                        <a href="change_password.php" class="btn btn-secondary">
                            <i class="fas fa-lock"></i> Change Password
                        </a>
                        <a href="../auth/logout.php" class="btn btn-danger">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </div>

                    <div class="quick-actions">
                        <a href="cart.php" class="action-card">
                            <div class="action-icon">🛒</div>
                            <div class="action-title">My Cart</div>
                            <div class="action-desc">View shopping cart</div>
                        </a>
                        <a href="my_orders.php" class="action-card">
                            <div class="action-icon">📦</div>
                            <div class="action-title">My Orders</div>
                            <div class="action-desc">Track your orders</div>
                        </a>
                        <a href="../index.php" class="action-card">
                            <div class="action-icon">🛍️</div>
                            <div class="action-title">Continue Shopping</div>
                            <div class="action-desc">Browse products</div>
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Add click animation to buttons
            const buttons = document.querySelectorAll('.btn, .action-card');
            buttons.forEach(button => {
                button.addEventListener('click', function(e) {
                    this.style.transform = 'scale(0.98)';
                    setTimeout(() => {
                        this.style.transform = 'scale(1)';
                    }, 150);
                });
            });
        });
    </script>
</body>
</html>
