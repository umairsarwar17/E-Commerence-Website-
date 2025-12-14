<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
session_start();
include '../includes/db_connect.php';

// Redirect if user not logged in or not admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    echo "<script>alert('Access denied! Please log in as admin.'); window.location.href='admin_login.php';</script>";
    exit;
}

// Handle user actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $user_id = $_GET['id'];
    $action = $_GET['action'];
    
    if ($action == 'delete') {
        // Prevent admin from deleting themselves
        if ($user_id == $_SESSION['user_id']) {
            echo "<script>alert('You cannot delete your own account!'); window.location.href='manage_users.php';</script>";
            exit;
        }
        
        $delete_stmt = $pdo->prepare("DELETE FROM users WHERE user_id = ?");
        if ($delete_stmt->execute([$user_id])) {
            echo "<script>alert('User deleted successfully!'); window.location.href='manage_users.php';</script>";
        } else {
            echo "<script>alert('Error deleting user!'); window.location.href='manage_users.php';</script>";
        }
    } elseif ($action == 'make_admin') {
        $update_stmt = $pdo->prepare("UPDATE users SET role = 'admin', user_role = 'admin' WHERE user_id = ?");
        if ($update_stmt->execute([$user_id])) {
            echo "<script>alert('User promoted to admin!'); window.location.href='manage_users.php';</script>";
        } else {
            echo "<script>alert('Error updating user!'); window.location.href='manage_users.php';</script>";
        }
    } elseif ($action == 'remove_admin') {
        // Prevent admin from removing their own admin rights
        if ($user_id == $_SESSION['user_id']) {
            echo "<script>alert('You cannot remove your own admin rights!'); window.location.href='manage_users.php';</script>";
            exit;
        }
        
        $update_stmt = $pdo->prepare("UPDATE users SET role = 'user', user_role = 'customer' WHERE user_id = ?");
        if ($update_stmt->execute([$user_id])) {
            echo "<script>alert('Admin rights removed!'); window.location.href='manage_users.php';</script>";
        } else {
            echo "<script>alert('Error updating user!'); window.location.href='manage_users.php';</script>";
        }
    }
}

// Fetch users based on filter
 $role_filter = isset($_GET['role']) ? $_GET['role'] : '';
if ($role_filter) {
    $users_stmt = $pdo->prepare("SELECT * FROM users WHERE user_role = ? ORDER BY created_at DESC");
    $users_stmt->execute([$role_filter]);
} else {
    $users_stmt = $pdo->query("SELECT * FROM users ORDER BY created_at DESC");
}
 $users = $users_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get user counts
 $total_users_stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
 $total_users = $total_users_stmt->fetch(PDO::FETCH_ASSOC)['total'];

 $customer_count_stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE user_role = 'customer'");
 $customer_count = $customer_count_stmt->fetch(PDO::FETCH_ASSOC)['total'];

 $admin_count_stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE user_role = 'admin'");
 $admin_count = $admin_count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users | AR-innovation</title>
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
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .page-title {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--dark-blue);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .page-subtitle {
            color: var(--light-blue);
            font-size: 1.1rem;
            margin-top: 5px;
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
            text-decoration: none;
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

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: var(--white);
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            text-align: center;
            border-left: 4px solid var(--accent-blue);
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--accent-blue);
            margin-bottom: 5px;
        }

        .stat-label {
            color: var(--light-blue);
            font-size: 1rem;
        }

        .filters {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.05) 0%, rgba(30, 64, 175, 0.02) 100%);
            border: 1px solid rgba(59, 130, 246, 0.1);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 30px;
        }

        .filter-title {
            font-weight: 600;
            color: var(--dark-blue);
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .filter-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .filter-btn {
            padding: 8px 16px;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .filter-btn.active {
            background: linear-gradient(135deg, var(--accent-blue), #2563eb);
            color: white;
            box-shadow: 0 4px 6px rgba(59, 130, 246, 0.2);
        }

        .filter-btn:not(.active) {
            background: rgba(107, 114, 128, 0.1);
            color: var(--medium-blue);
        }

        .filter-btn:hover {
            transform: translateY(-2px);
        }

        .filter-btn.active:hover {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            box-shadow: 0 6px 8px rgba(59, 130, 246, 0.3);
        }

        .card {
            background: var(--white);
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            padding: 30px;
            margin-bottom: 30px;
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

        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .action-btn {
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 0.85rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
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

        .btn-admin {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            box-shadow: 0 4px 6px rgba(16, 185, 129, 0.2);
        }

        .btn-admin:hover {
            background: linear-gradient(135deg, #059669, #047857);
            transform: translateY(-2px);
            box-shadow: 0 6px 8px rgba(16, 185, 129, 0.3);
        }

        .btn-remove-admin {
            background: linear-gradient(135deg, #f59e0b, #d97706);
            color: white;
            box-shadow: 0 4px 6px rgba(245, 158, 11, 0.2);
        }

        .btn-remove-admin:hover {
            background: linear-gradient(135deg, #d97706, #b45309);
            transform: translateY(-2px);
            box-shadow: 0 6px 8px rgba(245, 158, 11, 0.3);
        }

        .role-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-block;
        }

        .role-admin {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
        }

        .role-customer {
            background: linear-gradient(135deg, #6b7280, #4b5563);
            color: white;
        }

        .current-user {
            color: var(--light-blue);
            font-style: italic;
            font-size: 0.9rem;
        }

        .no-data {
            text-align: center;
            padding: 40px;
            color: var(--light-blue);
        }

        .no-data-icon {
            font-size: 3rem;
            margin-bottom: 15px;
            color: var(--medium-blue);
        }

        .no-data-title {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 10px;
            color: var(--dark-blue);
        }

        @media (max-width: 768px) {
            header {
                padding: 15px 20px;
            }
            
            .container {
                padding: 0 15px;
            }
            
            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .page-title {
                font-size: 2rem;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .filter-buttons {
                flex-direction: column;
            }
            
            .table-container {
                font-size: 0.9rem;
            }
            
            th, td {
                padding: 8px 10px;
            }
            
            .action-buttons {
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
        <a href="manage_users.php" class="text-blue-300"><i class="fas fa-users"></i> Users</a>
    </nav>
</header>

<div class="container">
    <div class="page-header">
        <div>
            <h1 class="page-title"><i class="fas fa-users"></i> User Management</h1>
            <p class="page-subtitle">Manage all registered users and their roles</p>
        </div>
        <a href="dashboard.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>

    <!-- User Statistics -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-number"><?php echo $total_users; ?></div>
            <div class="stat-label">Total Users</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo $customer_count; ?></div>
            <div class="stat-label">Customers</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo $admin_count; ?></div>
            <div class="stat-label">Administrators</div>
        </div>
    </div>

    <!-- Filters -->
    <div class="filters">
        <h3 class="filter-title"><i class="fas fa-filter"></i> Filter by Role</h3>
        <div class="filter-buttons">
            <a href="manage_users.php" class="filter-btn <?php echo !$role_filter ? 'active' : ''; ?>">
                <i class="fas fa-users"></i> All Users
            </a>
            <a href="manage_users.php?role=customer" class="filter-btn <?php echo $role_filter == 'customer' ? 'active' : ''; ?>">
                <i class="fas fa-user"></i> Customers
            </a>
            <a href="manage_users.php?role=admin" class="filter-btn <?php echo $role_filter == 'admin' ? 'active' : ''; ?>">
                <i class="fas fa-user-shield"></i> Administrators
            </a>
        </div>
    </div>

    <!-- Users Table -->
    <div class="card">
        <div class="table-container">
            <?php if (!empty($users)): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Registered</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?php echo $user['user_id']; ?></td>
                                <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td>
                                    <span class="role-badge role-<?php echo $user['user_role']; ?>">
                                        <?php echo ucfirst($user['user_role']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                                <td>
                                    <?php if ($user['user_id'] != $_SESSION['user_id']): ?>
                                        <div class="action-buttons">
                                            <?php if ($user['user_role'] == 'customer'): ?>
                                                <a href="manage_users.php?action=make_admin&id=<?php echo $user['user_id']; ?>" 
                                                   class="action-btn btn-admin"
                                                   onclick="return confirm('Make this user an admin?')">
                                                    <i class="fas fa-user-shield"></i> Make Admin
                                                </a>
                                            <?php elseif ($user['user_role'] == 'admin'): ?>
                                                <a href="manage_users.php?action=remove_admin&id=<?php echo $user['user_id']; ?>" 
                                                   class="action-btn btn-remove-admin"
                                                   onclick="return confirm('Remove admin rights from this user?')">
                                                    <i class="fas fa-user-minus"></i> Remove Admin
                                                </a>
                                            <?php endif; ?>
                                            <a href="manage_users.php?action=delete&id=<?php echo $user['user_id']; ?>" 
                                               class="action-btn btn-delete"
                                               onclick="return confirm('Are you sure you want to delete this user? This action cannot be undone.')">
                                                <i class="fas fa-trash"></i> Delete
                                            </a>
                                        </div>
                                    <?php else: ?>
                                        <span class="current-user">
                                            <i class="fas fa-user-check"></i> Current User
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-data">
                    <div class="no-data-icon">
                        <i class="fas fa-users-slash"></i>
                    </div>
                    <h3 class="no-data-title">No users found</h3>
                    <p>There are no users matching your criteria.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Add click animation to buttons
    const buttons = document.querySelectorAll('.btn, .action-btn, .filter-btn');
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