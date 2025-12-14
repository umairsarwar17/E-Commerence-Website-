<?php
session_start();
include 'includes/db_connect.php';
// Check if user is logged in
$is_logged_in = isset($_SESSION['user_id']);
$user_name = $is_logged_in ? $_SESSION['user_name'] : '';

// Fetch categories from database
try {
    $categories_stmt = $pdo->query("SELECT * FROM categories ORDER BY category_name");
    $categories = $categories_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $categories = [];
}

// Fetch featured products
try {
    $featured_stmt = $pdo->query("SELECT p.*, c.category_name FROM products p LEFT JOIN categories c ON p.category_id = c.category_id WHERE p.is_featured = TRUE ORDER BY p.created_at DESC LIMIT 8");
    $featured_products = $featured_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $featured_products = [];
}

// Fetch sale products
try {
    $sale_stmt = $pdo->query("SELECT p.*, c.category_name FROM products p LEFT JOIN categories c ON p.category_id = c.category_id WHERE p.discount > 0 ORDER BY p.discount DESC LIMIT 8");
    $sale_products = $sale_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $sale_products = [];
}

// Fetch all products grouped by category
try {
    $products_stmt = $pdo->query("SELECT p.*, c.category_name FROM products p LEFT JOIN categories c ON p.category_id = c.category_id ORDER BY p.created_at DESC");
    $all_products = $products_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $all_products = [];
}

// Group products by category
$products_by_category = [];
foreach ($all_products as $product) {
    $category = $product['category_name'] ?: 'Uncategorized';
    if (!isset($products_by_category[$category])) {
        $products_by_category[$category] = [];
    }
    $products_by_category[$category][] = $product;
}

// Calculate cart count for header
$cart_count = 0;
if ($is_logged_in && isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cart_count += $item['quantity'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AR-innovation - Premium Fashion Store</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        /* Your existing CSS remains exactly the same */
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
            box-sizing: border-box;
        }
     
        html, body {
            overflow-x: hidden !important;
            width: 100%;
            margin: 0;
            padding: 0;
            font-family: 'Inter', sans-serif;
            background: var(--white);
            color: var(--text-dark);
        }
     
        body {
            padding-top: 72px;
        }
     
        .gradient-bg {
            background: linear-gradient(135deg, var(--medium-blue) 0%, var(--dark-blue) 100%);
        }
     
        .hero-gradient {
            background: linear-gradient(135deg, rgba(51, 65, 85, 0.9) 0%, rgba(30, 41, 59, 0.9) 100%);
        }
     
        .product-card {
            transition: all 0.8s ease;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(59, 130, 246, 0.2);
            color: var(--text-dark);
            opacity: 0;
            transform: translateY(30px);
        }
     
        .product-card.visible {
            opacity: 1;
            transform: translateY(0);
        }
     
        .product-card:hover {
            transform: translateY(-8px);
            border-color: rgba(59, 130, 246, 0.5);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        }
     
        .category-card {
            transition: all 0.8s ease;
            opacity: 0;
            transform: translateY(30px);
        }
     
        .category-card.visible {
            opacity: 1;
            transform: translateY(0);
        }
     
        .category-card:hover {
            transform: translateY(-8px) scale(1.05);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.2);
        }
     
        .glass-effect {
            background: rgba(30, 41, 59, 0.98);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(59, 130, 246, 0.2);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            color: var(--text-light);
        }
     
        .text-gradient {
            background: linear-gradient(135deg, #60a5fa, #3b82f6);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .user-dropdown {
            position: relative;
        }
        .dropdown-menu {
            visibility: hidden;
            opacity: 0;
            position: absolute;
            right: 0;
            top: calc(100% + 0.5rem);
            background: rgba(30, 41, 59, 0.98);
            backdrop-filter: blur(20px);
            border-radius: 0.5rem;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
            min-width: 200px;
            z-index: 9999;
            border: 1px solid rgba(59, 130, 246, 0.2);
            transition: opacity 0.2s, visibility 0.2s;
        }
        .dropdown-menu.show {
            visibility: visible;
            opacity: 1;
        }
        .dropdown-menu a {
            display: block;
            padding: 0.75rem 1rem;
            color: var(--text-light);
            text-decoration: none;
            transition: background 0.3s;
        }
        .dropdown-menu a:hover {
            background: rgba(59, 130, 246, 0.1);
        }
        .user-avatar {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #3b82f6, #1e40af);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            cursor: pointer;
        }
        .notification {
            position: fixed;
            top: 100px;
            right: 20px;
            padding: 1rem 1.5rem;
            border-radius: 10px;
            color: white;
            font-weight: 500;
            z-index: 1000;
            transform: translateX(400px);
            transition: transform 0.3s ease;
            max-width: 300px;
        }
        .notification.show {
            transform: translateX(0);
        }
        .notification.success {
            background: #10b981;
        }
        .notification.error {
            background: #ef4444;
        }
        .featured-badge {
            background: linear-gradient(135deg, #f59e0b, #d97706);
        }
        .sale-badge {
            background: linear-gradient(135deg, #ef4444, #dc2626);
        }
        .whatsapp-float {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, #25D366, #128C7E);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            cursor: pointer;
            z-index: 1000;
            box-shadow: 0 10px 30px rgba(37, 211, 102, 0.4);
            transition: all 0.3s ease;
            animation: pulse-whatsapp 2s infinite;
            text-decoration: none;
        }
        .whatsapp-float:hover {
            transform: scale(1.1);
        }
        @keyframes pulse-whatsapp {
            0%, 100% { box-shadow: 0 10px 30px rgba(37, 211, 102, 0.4); }
            50% { box-shadow: 0 10px 40px rgba(37, 211, 102, 0.7); }
        }
        .section-dark {
            background: linear-gradient(135deg, var(--dark-blue) 0%, var(--medium-blue) 100%);
            color: var(--text-light);
        }
        .section-white {
            background: var(--white);
            color: var(--text-dark);
        }
        .section-dark h1, .section-dark h2, .section-dark h3, .section-dark p { color: var(--text-light); }
        .section-white h1, .section-white h2, .section-white h3, .section-white p { color: var(--text-dark); }
        .search-modal {
            display: none;
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0, 0, 0, 0.8);
            z-index: 9999;
            backdrop-filter: blur(5px);
            align-items: flex-start;
            justify-content: center;
            padding-top: 100px;
        }
        .search-modal.active { 
            display: flex; 
        }
        .search-container {
            background: white;
            border-radius: 1rem;
            padding: 2rem;
            width: 90%;
            max-width: 600px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.3);
            position: relative;
        }
        .search-input {
            width: 100%;
            padding: 1rem 1rem 1rem 3rem;
            border: 2px solid #e2e8f0;
            border-radius: 0.75rem;
            font-size: 1.1rem;
            outline: none;
        }
        .search-input:focus { border-color: #3b82f6; }
        .search-icon-input { position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: #64748b; }
        .no-results { text-align: center; padding: 2rem; color: #64748b; }
        /* Horizontal Scroll Grids */
        .categories-container {
            overflow-x: auto;
            padding: 1rem 0;
            scrollbar-width: thin;
            scrollbar-color: rgba(59, 130, 246, 0.5) transparent;
        }
       
        .categories-container::-webkit-scrollbar {
            height: 8px;
        }
       
        .categories-container::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
        }
       
        .categories-container::-webkit-scrollbar-thumb {
            background: rgba(59, 130, 246, 0.5);
            border-radius: 10px;
        }
       
        .categories-grid {
            display: flex;
            gap: 1.5rem;
            padding: 0 1rem;
            min-width: max-content;
        }
       
        .category-card {
            min-width: 260px;
            max-width: 260px;
            height: 220px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            padding: 1.5rem;
            border-radius: 1rem;
            color: white;
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
            transition: all 0.8s ease;
            opacity: 0;
            transform: translateY(30px);
        }
       
        .category-card.visible {
            opacity: 1;
            transform: translateY(0);
        }
       
        .category-card:hover {
            transform: translateY(-8px) scale(1.05);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.2);
        }
       
        .category-icon {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
            font-size: 2rem;
        }
       
        .category-name {
            font-weight: 700;
            font-size: 1.2rem;
            line-height: 1.4;
        }
       
        .category-description {
            font-size: 0.9rem;
            opacity: 0.9;
            margin-top: 0.5rem;
        }
       
        .products-container {
            overflow-x: auto;
            padding: 1rem 0;
            scrollbar-width: thin;
            scrollbar-color: rgba(59, 130, 246, 0.5) transparent;
        }
       
        .products-container::-webkit-scrollbar {
            height: 8px;
        }
       
        .products-container::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
        }
       
        .products-container::-webkit-scrollbar-thumb {
            background: rgba(59, 130, 246, 0.5);
            border-radius: 10px;
        }
       
        .products-grid {
            display: flex;
            gap: 1.5rem;
            padding: 0 1rem;
            min-width: max-content;
        }
       
        .product-card {
            min-width: 240px;
            max-width: 240px;
            border-radius: 1rem;
            overflow: hidden;
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
            transition: all 0.8s ease;
            opacity: 0;
            transform: translateY(30px);
        }
       
        .product-card.visible {
            opacity: 1;
            transform: translateY(0);
        }
       
        .product-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        }
       
        .product-image {
            height: 200px;
            width: 100%;
            object-fit: cover;
        }
       
        .product-info {
            padding: 1rem;
        }
       
        .product-name {
            font-weight: 700;
            font-size: 1.1rem;
            margin-bottom: 0.5rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
       
        .product-price {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }
       
        .product-price-current {
            font-weight: 700;
            font-size: 1.2rem;
        }
       
        .product-price-original {
            text-decoration: line-through;
            color: #64748b;
        }
       
        .add-to-cart-btn {
            width: 100%;
            padding: 0.75rem;
            border-radius: 0.5rem;
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
        }
       
        .add-to-cart-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }
       
        /* About Section */
        .about-container {
            display: flex;
            flex-direction: column;
            gap: 2rem;
            align-items: center;
            text-align: center;
        }
       
        .about-title {
            font-size: 2.5rem;
            font-weight: 800;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, #60a5fa, #3b82f6);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
       
        .about-content {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
            max-width: 800px;
        }
       
        .about-text {
            font-size: 1.1rem;
            line-height: 1.7;
            color: #e2e8f0;
        }
       
        .about-features {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-top: 2rem;
        }
       
        .feature-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 1rem;
            padding: 1.5rem;
            transition: all 0.3s ease;
        }
       
        .feature-card:hover {
            transform: translateY(-5px);
            background: rgba(255, 255, 255, 0.15);
        }
       
        .feature-icon {
            font-size: 2rem;
            margin-bottom: 1rem;
            color: #60a5fa;
        }
       
        .feature-title {
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
       
        .feature-description {
            font-size: 0.9rem;
            color: #e2e8f0;
        }
       
        /* Footer */
        .footer {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            color: #e2e8f0;
            padding: 3rem 0 1rem;
            position: relative;
            overflow: hidden;
        }
       
        .footer::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(59, 130, 246, 0.5), transparent);
        }
       
        .footer-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1rem;
        }
       
        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }
       
        .footer-section h3 {
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 1rem;
            color: #ffffff;
        }
       
        .footer-section p, .footer-section li {
            margin-bottom: 0.5rem;
            color: #cbd5e1;
        }
       
        .footer-section ul {
            list-style: none;
            padding: 0;
        }
       
        .footer-section a {
            color: #cbd5e1;
            text-decoration: none;
            transition: color 0.3s ease;
        }
       
        .footer-section a:hover {
            color: #60a5fa;
        }
       
        .social-links {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
        }
       
        .social-link {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }
       
        .social-link:hover {
            background: rgba(59, 130, 246, 0.3);
            transform: translateY(-3px);
        }
       
        .footer-bottom {
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            padding-top: 1.5rem;
            text-align: center;
            font-size: 0.9rem;
            color: #94a3b8;
        }
       
        /* Alternating category backgrounds */
        .category-section:nth-child(odd) {
            background: linear-gradient(135deg, var(--dark-blue) 0%, var(--medium-blue) 100%);
            color: var(--text-light);
        }
       
        .category-section:nth-child(even) {
            background: var(--white);
            color: var(--text-dark);
        }
       
        /* Additional animations */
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
       
        @keyframes pulse {
            0% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.05);
            }
            100% {
                transform: scale(1);
            }
        }
       
        .animate-fadeInUp {
            animation: fadeInUp 0.8s ease forwards;
        }
       
        .animate-pulse {
            animation: pulse 2s infinite;
        }
       
        /* Logo styles */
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
        
        /* Mobile menu */
        .mobile-menu-toggle {
            display: none;
            background: none;
            border: none;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
        }
        
        .mobile-menu {
            position: fixed;
            top: 72px;
            left: 0;
            right: 0;
            background: rgba(30, 41, 59, 0.98);
            backdrop-filter: blur(20px);
            z-index: 40;
            transform: translateY(-100%);
            transition: transform 0.3s ease;
            overflow-y: auto;
            max-height: calc(100vh - 72px);
        }
        
        .mobile-menu.active {
            transform: translateY(0);
        }
        
        .mobile-menu a {
            display: block;
            padding: 1rem;
            color: var(--text-light);
            text-decoration: none;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            transition: background 0.3s;
        }
        
        .mobile-menu a:hover {
            background: rgba(59, 130, 246, 0.1);
        }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .categories-grid {
                padding: 0 0.5rem;
            }
           
            .category-card {
                min-width: 200px;
                max-width: 200px;
                height: 240px; /* Increased height for 2 lines */
            }
           
            .products-grid {
                padding: 0 0.5rem;
            }
           
            .product-card {
                min-width: 180px;
                max-width: 180px;
            }
           
            .about-title {
                font-size: 2rem;
            }
           
            .footer-content {
                grid-template-columns: 1fr;
            }
            
            .mobile-menu-toggle {
                display: block;
            }
            
            .logo-text {
                display: none;
            }
            
            .header-nav {
                display: none;
            }
        }
       
        /* Prevent overflow */
        img { max-width: 100%; height: auto; display: block; }
        * { max-width: 100%; }
        
        /* Close button for search modal */
        .close-search {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #64748b;
            transition: color 0.3s;
            z-index: 10;
        }
        
        .close-search:hover {
            color: #ef4444;
        }

        /* Fix for search modal background scroll */
        body.search-modal-open {
            overflow: hidden;
        }
    </style>
</head>
<body>
    <!-- Notification -->
    <div id="notificationContainer"></div>
    
    <!-- Search Modal -->
    <div id="searchModal" class="search-modal">
        <div class="search-container">
            <button class="close-search" onclick="closeSearch()">
                <i class="fas fa-times"></i>
            </button>
            <div class="relative mb-4">
                <i class="fas fa-search search-icon-input"></i>
                <input type="text" id="searchInput" class="search-input" placeholder="Search products..." autocomplete="off">
            </div>
            <div id="searchResults" class="max-h-96 overflow-y-auto">
                <div class="no-results">
                    <i class="fas fa-search fa-2x mb-3"></i>
                    <p>Start typing to search</p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- WhatsApp Float -->
    <a href="https://whatsapp.com/channel/0029Vb7Jf132ZjCood0Nm00d" target="_blank" class="whatsapp-float">
        <i class="fab fa-whatsapp" style="color: white;"></i>
    </a>
    
    <!-- Header -->
    <header class="glass-effect fixed top-0 left-0 right-0 z-50 shadow-lg">
        <div class="container mx-auto px-4 py-4">
            <div class="flex items-center justify-between">
                <div class="logo-container">
                    <div class="logo">AR</div>
                    <h1 class="logo-text">AR-innovation</h1>
                </div>
                
                <nav class="header-nav hidden md:flex space-x-8">
                    <a href="index.php" class="text-gray-300 hover:text-blue-400 font-medium">Home</a>
                    <a href="#about" class="text-gray-300 hover:text-blue-400 font-medium">About</a>
                    <a href="#sale" class="text-gray-300 hover:text-blue-400 font-medium">Sale</a>
                    <a href="#featured-products" class="text-gray-300 hover:text-blue-400 font-medium">Featured</a>
                    <a href="#categories" class="text-gray-300 hover:text-blue-400 font-medium">Categories</a>
                </nav>
                
                <div class="flex items-center space-x-4">
                    <button onclick="openSearch()" class="p-2 rounded-full hover:bg-blue-900">
                        <i class="fas fa-search text-gray-300"></i>
                    </button>
                    <a href="<?php echo $is_logged_in ? 'user/cart.php' : 'auth/login.php'; ?>" class="p-2 rounded-full hover:bg-blue-900 relative">
                        <i class="fas fa-shopping-cart text-gray-300"></i>
                        <span id="cartCount" class="absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full w-5 h-5 flex items-center justify-center">
                            <?php echo $cart_count; ?>
                        </span>
                    </a>
                    <?php if ($is_logged_in): ?>
                        <div class="user-dropdown">
                            <div class="user-avatar" onclick="toggleDropdown()">
                                <?php echo strtoupper(substr($user_name, 0, 1)); ?>
                            </div>
                            <div id="userDropdown" class="dropdown-menu">
                                <a href="user/profile.php"><i class="fas fa-user mr-2"></i> My Profile</a>
                                <a href="user/my_orders.php"><i class="fas fa-box mr-2"></i> My Orders</a>
                                <a href="user/cart.php"><i class="fas fa-shopping-cart mr-2"></i> My Cart</a>
                                <a href="auth/logout.php"><i class="fas fa-sign-out-alt mr-2"></i> Logout</a>
                            </div>
                        </div>
                    <?php else: ?>
                        <a href="auth/login.php" class="bg-gradient-to-r from-blue-500 to-blue-700 text-white px-6 py-2 rounded-full font-semibold">
                            Login
                        </a>
                    <?php endif; ?>
                    <button class="mobile-menu-toggle" onclick="toggleMobileMenu()">
                        <i class="fas fa-bars"></i>
                    </button>
                </div>
            </div>
        </div>
    </header>
    
    <!-- Mobile Menu -->
    <div id="mobileMenu" class="mobile-menu">
        <a href="index.php">Home</a>
        <a href="#about">About</a>
        <a href="#sale">Sale</a>
        <a href="#featured-products">Featured</a>
        <a href="#categories">Categories</a>
        <?php if ($is_logged_in): ?>
            <a href="user/profile.php">My Profile</a>
            <a href="user/my_orders.php">My Orders</a>
            <a href="user/cart.php">My Cart</a>
            <a href="auth/logout.php">Logout</a>
        <?php else: ?>
            <a href="auth/login.php">Login</a>
        <?php endif; ?>
    </div>
    
    <!-- Hero -->
    <section class="section-dark py-20">
        <div class="container mx-auto px-4">
            <div class="flex flex-col md:flex-row items-center justify-between">
                <div class="md:w-1/2 mb-10 md:mb-0 animate-fadeInUp">
                    <h1 class="text-4xl md:text-6xl font-bold mb-6">Elevate Your Style with <span class="text-blue-300">AR-innovation</span></h1>
                    <p class="text-xl mb-8 opacity-90">Premium fashion & innovation in every piece.</p>
                    <div class="flex space-x-4">
                        <a href="#featured-products" class="bg-white text-blue-600 px-8 py-3 rounded-full font-bold shadow-lg hover:shadow-xl transition-all duration-300">Shop Now</a>
                        <a href="#categories" class="border-2 border-white text-white px-8 py-3 rounded-full font-bold hover:bg-white hover:text-blue-600 transition-all duration-300">Explore</a>
                    </div>
                </div>
                <div class="md:w-1/2 flex justify-center animate-fadeInUp" style="animation-delay: 0.2s;">
                    <img src="https://images.unsplash.com/photo-1441986300917-64674bd600d8?ixlib=rb-4.0.3&auto=format&fit=crop&w=1170&q=80" alt="Fashion" class="rounded-2xl shadow-2xl max-w-md w-full">
                </div>
            </div>
        </div>
    </section>
    
    <!-- Categories -->
    <section id="categories" class="section-dark py-12">
        <div class="container mx-auto px-4 text-center">
            <h2 class="text-3xl md:text-4xl font-bold text-white mb-8 animate-fadeInUp">Shop By Category</h2>
            <div class="categories-container">
                <div class="categories-grid">
                    <?php foreach ($categories as $index => $category):
                        $colors = [['from' => 'blue-400', 'to' => 'blue-600', 'icon' => 'from-blue-500 to-blue-700', 'emoji' => '👕', 'description' => 'Trendy apparel for all occasions'],
                                   ['from' => 'indigo-400', 'to' => 'indigo-600', 'icon' => 'from-indigo-500 to-indigo-700', 'emoji' => '👗', 'description' => 'Elegant dresses for every style'],
                                   ['from' => 'cyan-400', 'to' => 'cyan-600', 'icon' => 'from-cyan-500 to-cyan-700', 'emoji' => '📱', 'description' => 'Tech accessories with style']];
                        $color = $colors[$index % 3];
                        $slug = strtolower(str_replace(' ', '-', $category['category_name']));
                    ?>
                        <div class="category-card bg-gradient-to-br from-<?php echo $color['from']; ?> to-<?php echo $color['to']; ?>" onclick="scrollToCategory('<?php echo $slug; ?>')" style="animation-delay: <?php echo $index * 0.1; ?>s;">
                            <div class="category-icon <?php echo $color['icon']; ?>">
                                <span><?php echo $color['emoji']; ?></span>
                            </div>
                            <h3 class="category-name"><?php echo htmlspecialchars($category['category_name']); ?></h3>
                            <p class="category-description"><?php echo $color['description']; ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Sale -->
    <section id="sale" class="section-white py-16">
        <div class="container mx-auto px-4 text-center">
            <h2 class="text-3xl md:text-4xl font-bold mb-4 animate-fadeInUp">Big Sale!</h2>
            <div class="products-container">
                <div class="products-grid">
                    <?php foreach ($sale_products as $index => $product): ?>
                        <div class="product-card" style="animation-delay: <?php echo $index * 0.1; ?>s;">
                            <div class="relative">
                                <img src="uploads/<?php echo htmlspecialchars($product['image']); ?>" class="product-image">
                                <div class="absolute top-4 right-4 sale-badge text-white px-3 py-1 rounded-full text-sm font-bold">
                                    <?php echo $product['discount']; ?>% OFF
                                </div>
                            </div>
                            <div class="product-info">
                                <h3 class="product-name"><?php echo htmlspecialchars($product['product_name']); ?></h3>
                                <div class="product-price">
                                    <span class="product-price-current">Rs <?php echo number_format($product['final_price'], 2); ?></span>
                                    <span class="product-price-original">Rs <?php echo number_format($product['price'], 2); ?></span>
                                </div>
                                <button onclick="addToCart(<?php echo $product['product_id']; ?>)" class="add-to-cart-btn bg-gradient-to-r from-red-600 to-pink-600 text-white">
                                    Add to Cart
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Featured -->
    <section id="featured-products" class="section-dark py-16">
        <div class="container mx-auto px-4 text-center">
            <h2 class="text-3xl md:text-4xl font-bold text-white mb-8 animate-fadeInUp">Featured Products</h2>
            <div class="products-container">
                <div class="products-grid">
                    <?php foreach ($featured_products as $index => $product): ?>
                        <div class="product-card bg-white" style="animation-delay: <?php echo $index * 0.1; ?>s;">
                            <div class="relative">
                                <img src="uploads/<?php echo htmlspecialchars($product['image']); ?>" class="product-image">
                                <div class="absolute top-4 left-4 featured-badge text-white px-3 py-1 rounded-full text-sm font-bold">Featured</div>
                            </div>
                            <div class="product-info">
                                <h3 class="product-name"><?php echo htmlspecialchars($product['product_name']); ?></h3>
                                <p class="text-sm text-gray-500 mb-2"><?php echo htmlspecialchars($product['category_name']); ?></p>
                                <span class="block product-price-current">Rs <?php echo number_format($product['final_price'] ?? $product['price'], 2); ?></span>
                                <button onclick="addToCart(<?php echo $product['product_id']; ?>)" class="add-to-cart-btn bg-gradient-to-r from-yellow-500 to-orange-500 text-white">
                                    Add to Cart
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>
    
    <!-- All Products by Category -->
    <?php
    $categoryIndex = 0;
    foreach ($products_by_category as $category_name => $products):
        $slug = strtolower(str_replace(' ', '-', $category_name));
        $categoryIndex++;
    ?>
        <section id="category-<?php echo $slug; ?>" class="category-section py-16">
            <div class="container mx-auto px-4">
                <h2 class="text-3xl font-bold mb-6 border-l-4 border-blue-500 pl-4 animate-fadeInUp"><?php echo htmlspecialchars($category_name); ?></h2>
                <div class="products-container">
                    <div class="products-grid">
                        <?php foreach ($products as $p_index => $product): ?>
                            <div class="product-card <?php echo $categoryIndex % 2 === 0 ? 'bg-white' : 'bg-gray-100'; ?>" style="animation-delay: <?php echo ($categoryIndex * 10 + $p_index) * 0.05; ?>s;">
                                <div class="relative">
                                    <img src="uploads/<?php echo htmlspecialchars($product['image']); ?>" class="product-image">
                                    <?php if ($product['is_featured']): ?>
                                        <div class="absolute top-4 left-4 featured-badge text-white px-2 py-1 rounded-full text-xs font-bold">Featured</div>
                                    <?php endif; ?>
                                    <?php if ($product['discount'] > 0): ?>
                                        <div class="absolute top-4 right-4 sale-badge text-white px-2 py-1 rounded-full text-xs font-bold"><?php echo $product['discount']; ?>% OFF</div>
                                    <?php endif; ?>
                                </div>
                                <div class="product-info">
                                    <h3 class="product-name"><?php echo htmlspecialchars($product['product_name']); ?></h3>
                                    <div class="product-price">
                                        <span class="product-price-current">Rs <?php echo number_format($product['final_price'] ?? $product['price'], 2); ?></span>
                                    </div>
                                    <button onclick="addToCart(<?php echo $product['product_id']; ?>)" class="add-to-cart-btn bg-gradient-to-r from-blue-500 to-blue-700 text-white">
                                        Add to Cart
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </section>
    <?php endforeach; ?>
    
    <!-- About -->
    <section id="about" class="section-dark py-16">
        <div class="container mx-auto px-4">
            <div class="about-container">
                <h2 class="about-title animate-fadeInUp">About AR-innovation</h2>
                <div class="about-content">
                    <p class="about-text animate-fadeInUp" style="animation-delay: 0.2s;">
                        Welcome to AR-innovation, where fashion meets technology in perfect harmony. Founded in 2020, we set out to revolutionize the way people experience fashion by blending cutting-edge augmented reality technology with premium quality apparel.
                    </p>
                    <p class="about-text animate-fadeInUp" style="animation-delay: 0.4s;">
                        Our journey began with a simple question: What if clothing could do more than just look good? What if it could tell a story, adapt to your environment, and express your unique personality in ways never before possible?
                    </p>
                    <p class="about-text animate-fadeInUp" style="animation-delay: 0.6s;">
                        Today, AR-innovation stands at the forefront of fashion technology, offering a curated collection of smart apparel, interactive accessories, and AR-enhanced shopping experiences that bring your wardrobe to life.
                    </p>
                </div>
                <div class="about-features">
                    <div class="feature-card animate-fadeInUp" style="animation-delay: 0.8s;">
                        <div class="feature-icon">
                            <i class="fas fa-magic"></i>
                        </div>
                        <h3 class="feature-title">AR Technology</h3>
                        <p class="feature-description">Experience our products in your space before buying with our augmented reality try-on feature.</p>
                    </div>
                    <div class="feature-card animate-fadeInUp" style="animation-delay: 1s;">
                        <div class="feature-icon">
                            <i class="fas fa-leaf"></i>
                        </div>
                        <h3 class="feature-title">Sustainable Fashion</h3>
                        <p class="feature-description">Committed to eco-friendly materials and ethical production practices for a better tomorrow.</p>
                    </div>
                    <div class="feature-card animate-fadeInUp" style="animation-delay: 1.2s;">
                        <div class="feature-icon">
                            <i class="fas fa-shipping-fast"></i>
                        </div>
                        <h3 class="feature-title">Fast Delivery</h3>
                        <p class="feature-description">Get your favorite items delivered to your doorstep within 24-48 hours.</p>
                    </div>
                    <div class="feature-card animate-fadeInUp" style="animation-delay: 1.4s;">
                        <div class="feature-icon">
                            <i class="fas fa-award"></i>
                        </div>
                        <h3 class="feature-title">Premium Quality</h3>
                        <p class="feature-description">Each product is carefully crafted with attention to detail and quality materials.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Footer -->
    <footer class="footer">
        <div class="footer-container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>About AR-innovation</h3>
                    <p>AR-innovation combines fashion with technology to create unique shopping experiences. Discover our collection of premium apparel and accessories.</p>
                    <div class="social-links">
                        <a href="https://www.facebook.com/share/1AVZ9xuSTA/" target="_blank" class="social-link">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href=" https://www.instagram.com/mr_rehman_official10?igsh=a2djczZ1anV0Nmp1&utm_source=ig_contact_invite" target="_blank" class="social-link">
                            <i class="fab fa-instagram"></i>
                        </a>
                        <a href="https://youtube.com/@insightzone-shorts?si=b3vwwV9Dxz5ttKJa" target="_blank" class="social-link">
                            <i class="fab fa-youtube"></i>
                        </a>
                    </div>
                </div>
                <div class="footer-section">
                    <h3>Quick Links</h3>
                    <ul>
                        <li><a href="index.php">Home</a></li>
                        <li><a href="#about">About Us</a></li>
                        <li><a href="#featured-products">Featured Products</a></li>
                        <li><a href="#sale">Sale</a></li>
                        <li><a href="#categories">Categories</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h3>Customer Service</h3>
                    <ul>
    <li><a href="customer.html#contact">Contact Us</a></li>
    <li><a href="customer.html#shipping">Shipping & Returns</a></li>
    <li><a href="customer.html#size">Size Guide</a></li>
    <li><a href="customer.html#faq">FAQ</a></li>
    <li><a href="customer.html#privacy">Privacy Policy</a></li>
    <li><a href="customer.html#social">Social Media</a></li>
</ul>
                </div>
                <div class="footer-section">
                    <h3>Contact Info</h3>
                    <p><i class="fas fa-map-marker-alt mr-2"></i>Chungi Amber Sidhu Lahore</p>
                    <p><i class="fas fa-phone mr-2"></i> 03081841130</p>
                    <p><i class="fas fa-envelope mr-2"></i> info@ar-innovation.com</p>
                    <p><i class="fas fa-clock mr-2"></i> Mon-Fri: 5AM-12AM EST</p>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2025 AR-innovation. All rights reserved. | Designed with <i class="fas fa-heart text-red-500"></i> by AR-innovation Team</p>
            </div>
        </div>
    </footer>

    <script>
        // Dropdown, Search, Cart, Scroll Functions
        function toggleDropdown() {
            const dropdown = document.getElementById('userDropdown');
            dropdown.classList.toggle('show');
        }
        
        function openSearch() {
            document.getElementById('searchModal').classList.add('active');
            document.getElementById('searchInput').focus();
            document.body.classList.add('search-modal-open');
        }
        
        function closeSearch() {
            document.getElementById('searchModal').classList.remove('active');
            document.getElementById('searchInput').value = '';
            document.getElementById('searchResults').innerHTML = '<div class="no-results"><i class="fas fa-search fa-2x mb-3"></i><p>Start typing to search</p></div>';
            document.body.classList.remove('search-modal-open');
        }
        
        function scrollToCategory(slug) {
            const element = document.getElementById('category-' + slug);
            if (element) {
                element.scrollIntoView({ behavior: 'smooth' });
            }
        }
        
        function toggleMobileMenu() {
            const mobileMenu = document.getElementById('mobileMenu');
            mobileMenu.classList.toggle('active');
        }
        
        function showNotification(msg, type = 'success') {
            const n = document.createElement('div');
            n.className = `notification ${type} show`;
            n.innerHTML = `<span>${type === 'success' ? '✅' : '❌'} ${msg}</span>`;
            document.getElementById('notificationContainer').appendChild(n);
            setTimeout(() => {
                n.classList.remove('show');
                setTimeout(() => n.remove(), 300);
            }, 3000);
        }
        
        function addToCart(id) {
            <?php if ($is_logged_in): ?>
                fetch('user/add_to_cart.php', { 
                    method: 'POST', 
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'}, 
                    body: 'product_id=' + id 
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        showNotification(data.message || 'Added to cart!');
                        document.getElementById('cartCount').textContent = data.cart_count;
                    } else {
                        showNotification(data.message || 'Error adding to cart', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showNotification('Error adding to cart', 'error');
                });
            <?php else: ?>
                window.location.href = 'auth/login.php';
            <?php endif; ?>
        }
        
        // Smooth anchor links
        document.querySelectorAll('a[href^="#"]').forEach(a => {
            a.addEventListener('click', e => {
                e.preventDefault();
                const target = document.querySelector(a.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth' });
                }
            });
        });
        
        // Search functionality
        document.getElementById('searchInput').addEventListener('input', function(e) {
            const query = e.target.value.trim();
           
            if (query.length < 2) {
                document.getElementById('searchResults').innerHTML = '<div class="no-results"><i class="fas fa-search fa-2x mb-3"></i><p>Type at least 2 characters to search</p></div>';
                return;
            }
           
            fetch(`search.php?q=${encodeURIComponent(query)}`)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.length === 0) {
                        document.getElementById('searchResults').innerHTML = '<div class="no-results"><i class="fas fa-search fa-2x mb-3"></i><p>No products found</p></div>';
                    } else {
                        let html = '<div class="grid grid-cols-1 md:grid-cols-2 gap-4">';
                        data.forEach(product => {
                            html += `
                                <div class="flex items-center p-3 border rounded-lg hover:bg-gray-50 cursor-pointer" onclick="window.location.href='product.php?id=${product.product_id}'">
                                    <img src="uploads/${product.image}" alt="${product.product_name}" class="w-16 h-16 object-cover rounded mr-3">
                                    <div>
                                        <h4 class="font-semibold">${product.product_name}</h4>
                                        <p class="text-sm text-gray-600">${product.category_name}</p>
                                        <p class="font-bold">Rs ${product.final_price || product.price}</p>
                                    </div>
                                </div>
                            `;
                        });
                        html += '</div>';
                        document.getElementById('searchResults').innerHTML = html;
                    }
                })
                .catch(error => {
                    console.error('Search error:', error);
                    document.getElementById('searchResults').innerHTML = '<div class="no-results"><i class="fas fa-exclamation-circle fa-2x mb-3"></i><p>Search error. Please try again.</p></div>';
                });
        });
        
        // Close search modal when clicking outside
        document.getElementById('searchModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeSearch();
            }
        });
        
        // Close search modal when pressing Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && document.getElementById('searchModal').classList.contains('active')) {
                closeSearch();
            }
        });
        
        // Close dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const dropdown = document.getElementById('userDropdown');
            const avatar = document.querySelector('.user-avatar');
            
            if (dropdown && dropdown.classList.contains('show') && 
                !dropdown.contains(event.target) && 
                !avatar.contains(event.target)) {
                dropdown.classList.remove('show');
            }
        });
        
        // Intersection Observer for animations
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };
        
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                }
            });
        }, observerOptions);
        
        // Observe all product and category cards
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('.product-card, .category-card').forEach(card => {
                observer.observe(card);
            });
           
            // Add animation classes to elements with animate-fadeInUp
            document.querySelectorAll('.animate-fadeInUp').forEach(el => {
                observer.observe(el);
            });
        });
    </script>
</body>
</html>