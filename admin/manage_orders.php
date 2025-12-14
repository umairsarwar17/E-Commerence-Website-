<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') != 'admin') {
    header("Location: admin_login.php");
    exit;
}

include '../includes/db_connect.php';

if (isset($_POST['update_status'])) {
    $id = $_POST['order_id'];
    $status = $_POST['status'];
    $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE order_id = ?");
    $stmt->execute([$status, $id]);
}

// Filter and search parameters
 $filter_status = $_GET['status'] ?? '';
 $search_date = $_GET['date'] ?? '';
 $search_user = $_GET['user'] ?? '';
 $sort_by = $_GET['sort'] ?? 'order_date_desc';

// Build the query with filters
 $query = "SELECT o.*, u.full_name FROM orders o LEFT JOIN users u ON o.user_id = u.user_id WHERE 1=1";
 $params = [];

// Filter by status
if (!empty($filter_status)) {
    $query .= " AND o.status = ?";
    $params[] = $filter_status;
}

// Filter by date
if (!empty($search_date)) {
    $query .= " AND DATE(o.order_date) = ?";
    $params[] = $search_date;
}

// Filter by user name
if (!empty($search_user)) {
    $query .= " AND u.full_name LIKE ?";
    $params[] = "%$search_user%";
}

// Filter orders older than 1 day
 $query .= " AND o.order_date >= DATE_SUB(NOW(), INTERVAL 1 DAY)";

// Add sorting
switch ($sort_by) {
    case 'order_date_asc':
        $query .= " ORDER BY o.order_date ASC";
        break;
    case 'total_amount_desc':
        $query .= " ORDER BY o.total_amount DESC";
        break;
    case 'total_amount_asc':
        $query .= " ORDER BY o.total_amount ASC";
        break;
    case 'status':
        $query .= " ORDER BY o.status, o.order_date DESC";
        break;
    default: // order_date_desc
        $query .= " ORDER BY o.order_date DESC";
        break;
}

 $stmt = $pdo->prepare($query);
 $stmt->execute($params);
 $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Orders | AR-innovation</title>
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

        .list-container {
            background: var(--white);
            padding: 30px;
            border-radius: 12px;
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

        .filters {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.05) 0%, rgba(30, 64, 175, 0.02) 100%);
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            align-items: end;
            border: 1px solid rgba(59, 130, 246, 0.1);
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            flex: 1;
            min-width: 180px;
        }

        .filter-group label {
            font-weight: 600;
            margin-bottom: 8px;
            color: var(--medium-blue);
            font-size: 14px;
        }

        select, input[type="text"], input[type="date"] {
            padding: 10px 12px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s ease;
        }

        select:focus, input:focus {
            outline: none;
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .btn {
            padding: 10px 16px;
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
            cursor: pointer;
        }

        th:hover {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.15) 0%, rgba(30, 64, 175, 0.1) 100%);
        }

        tr:hover {
            background: rgba(59, 130, 246, 0.05);
        }

        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }

        .status-pending {
            background: linear-gradient(135deg, #f59e0b, #d97706);
            color: white;
        }

        .status-shipped {
            background: linear-gradient(135deg, #06b6d4, #0891b2);
            color: white;
        }

        .status-delivered {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
        }

        .status-cancelled {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
        }

        .no-orders {
            text-align: center;
            padding: 30px;
            color: var(--light-blue);
            font-style: italic;
        }

        .reset-filters {
            margin-left: auto;
        }

        .status-form {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .order-amount {
            font-weight: 600;
            color: var(--dark-blue);
        }

        @media (max-width: 768px) {
            header {
                padding: 15px 20px;
            }
            
            .container {
                padding: 0 15px;
            }
            
            .list-container {
                padding: 20px;
            }
            
            .filters {
                flex-direction: column;
                gap: 15px;
            }
            
            .filter-group {
                width: 100%;
            }
            
            .reset-filters {
                margin-left: 0;
                width: 100%;
            }
            
            .table-container {
                font-size: 14px;
            }
            
            th, td {
                padding: 8px 10px;
            }
            
            .status-form {
                flex-direction: column;
                align-items: flex-start;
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
    </nav>
</header>

<div class="container">
    <section class="list-container">
        <h2><i class="fas fa-shopping-cart"></i> All Orders (Last 24 Hours)</h2>
        
        <!-- Filters Section -->
        <div class="filters">
            <div class="filter-group">
                <label for="status">Filter by Status</label>
                <select id="status" name="status" onchange="updateFilters()">
                    <option value="">All Statuses</option>
                    <option value="Pending" <?php echo $filter_status == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="Shipped" <?php echo $filter_status == 'Shipped' ? 'selected' : ''; ?>>Shipped</option>
                    <option value="Delivered" <?php echo $filter_status == 'Delivered' ? 'selected' : ''; ?>>Delivered</option>
                    <option value="Cancelled" <?php echo $filter_status == 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                </select>
            </div>
            
            <div class="filter-group">
                <label for="date">Filter by Date</label>
                <input type="date" id="date" name="date" value="<?php echo htmlspecialchars($search_date); ?>" onchange="updateFilters()">
            </div>
            
            <div class="filter-group">
                <label for="user">Search by User</label>
                <input type="text" id="user" name="user" placeholder="Enter user name" value="<?php echo htmlspecialchars($search_user); ?>" onchange="updateFilters()">
            </div>
            
            <div class="filter-group">
                <label for="sort">Sort By</label>
                <select id="sort" name="sort" onchange="updateFilters()">
                    <option value="order_date_desc" <?php echo $sort_by == 'order_date_desc' ? 'selected' : ''; ?>>Newest First</option>
                    <option value="order_date_asc" <?php echo $sort_by == 'order_date_asc' ? 'selected' : ''; ?>>Oldest First</option>
                    <option value="total_amount_desc" <?php echo $sort_by == 'total_amount_desc' ? 'selected' : ''; ?>>Highest Amount</option>
                    <option value="total_amount_asc" <?php echo $sort_by == 'total_amount_asc' ? 'selected' : ''; ?>>Lowest Amount</option>
                    <option value="status" <?php echo $sort_by == 'status' ? 'selected' : ''; ?>>By Status</option>
                </select>
            </div>
            
            <div class="reset-filters">
                <button onclick="resetFilters()" class="btn btn-secondary">
                    <i class="fas fa-redo"></i> Reset Filters
                </button>
            </div>
        </div>

        <!-- Orders Table -->
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>User</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orders)): ?>
                        <tr>
                            <td colspan="6" class="no-orders">
                                <i class="fas fa-inbox fa-2x mb-3"></i>
                                <p>No orders found matching your criteria.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($orders as $row): ?>
                        <tr>
                            <td><?php echo $row['order_id']; ?></td>
                            <td><strong><?php echo htmlspecialchars($row['full_name']); ?></strong></td>
                            <td class="order-amount">Rs <?php echo number_format($row['total_amount'], 2); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo strtolower($row['status']); ?>">
                                    <?php echo $row['status']; ?>
                                </span>
                            </td>
                            <td><?php echo date('M j, Y g:i A', strtotime($row['order_date'])); ?></td>
                            <td>
                                <form method='POST' class="status-form">
                                    <input type='hidden' name='order_id' value='<?php echo $row['order_id']; ?>'>
                                    <select name='status' class="form-select">
                                        <option value='Pending' <?php echo $row['status'] == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                        <option value='Shipped' <?php echo $row['status'] == 'Shipped' ? 'selected' : ''; ?>>Shipped</option>
                                        <option value='Delivered' <?php echo $row['status'] == 'Delivered' ? 'selected' : ''; ?>>Delivered</option>
                                        <option value='Cancelled' <?php echo $row['status'] == 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                    </select>
                                    <button name='update_status' class="btn btn-primary">
                                        <i class="fas fa-sync-alt"></i> Update
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<script>
function updateFilters() {
    const status = document.getElementById('status').value;
    const date = document.getElementById('date').value;
    const user = document.getElementById('user').value;
    const sort = document.getElementById('sort').value;
    
    let url = 'manage_orders.php?';
    const params = [];
    
    if (status) params.push(`status=${encodeURIComponent(status)}`);
    if (date) params.push(`date=${encodeURIComponent(date)}`);
    if (user) params.push(`user=${encodeURIComponent(user)}`);
    if (sort) params.push(`sort=${encodeURIComponent(sort)}`);
    
    window.location.href = url + params.join('&');
}

function resetFilters() {
    window.location.href = 'manage_orders.php';
}

// Add interactive elements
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