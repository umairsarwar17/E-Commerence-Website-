<?php
session_start();
include '../includes/db_connect.php';

// Check if logged in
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
} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}

// Handle profile update
if (isset($_POST['update'])) {
    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $address = $_POST['address'];

    try {
        // Check if email is being changed and if it already exists
        if ($email !== $user['email']) {
            $email_check = $pdo->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
            $email_check->execute([$email, $user_id]);
            
            if ($email_check->fetch()) {
                echo "<script>
                    alert('This email is already registered to another account!');
                    window.location='update_profile.php';
                </script>";
                exit();
            }
        }
        
        // Update user profile
        $update_stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, address = ? WHERE user_id = ?");
        $update_stmt->execute([$full_name, $email, $phone, $address, $user_id]);
        
        echo "<script>
            alert('Profile updated successfully!');
            window.location='profile.php';
        </script>";
    } catch (PDOException $e) {
        echo "<script>alert('Error updating profile: " . addslashes($e->getMessage()) . "');</script>";
    }
}

// Handle password change
if (isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    try {
        // Verify current password
        if (!password_verify($current_password, $user['password'])) {
            echo "<script>alert('Current password is incorrect!');</script>";
            exit;
        }
        
        // Validate new password
        if ($new_password !== $confirm_password) {
            echo "<script>alert('New passwords do not match!');</script>";
            exit;
        }
        
        if (strlen($new_password) < 6) {
            echo "<script>alert('Password must be at least 6 characters!');</script>";
            exit;
        }
        
        // Update password
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $update_stmt = $pdo->prepare("UPDATE users SET password = ? WHERE user_id = ?");
        $update_stmt->execute([$hashed_password, $user_id]);
        
        echo "<script>
            alert('Password changed successfully!');
            window.location.href='update_profile.php';
        </script>";
    } catch (PDOException $e) {
        echo "<script>alert('Error changing password: " . addslashes($e->getMessage()) . "');</script>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Profile | AR-innovation</title>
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
            max-width: 800px;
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
            border-radius: 15px;
            margin-bottom: 2rem;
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
        
        /* Main Content */
        .main-content {
            display: flex;
            flex-direction: column;
            gap: 2rem;
            padding: 0 1rem;
        }
        
        .tabs {
            display: flex;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        
        .tab {
            flex: 1;
            padding: 1rem 1.5rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 600;
            color: var(--text-light);
            border-bottom: 3px solid transparent;
        }
        
        .tab.active {
            background: rgba(255, 255, 255, 0.2);
            border-bottom-color: var(--accent-blue);
            color: var(--text-dark);
        }
        
        .tab:hover {
            background: rgba(255, 255, 255, 0.1);
        }
        
        .tab-content {
            display: none;
            padding: 2rem;
        }
        
        .tab-content.active {
            display: block;
        }
        
        /* Update Profile Section */
        .update-profile-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 2.5rem;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
            position: relative;
            overflow: hidden;
        }
        
        .section-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .section-title {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--dark-blue);
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .section-subtitle {
            color: var(--light-blue);
        }
        
        /* Form Styles */
        .update-form {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        
        .form-label {
            font-weight: 600;
            color: var(--medium-blue);
            font-size: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .form-label::before {
            content: '•';
            color: var(--accent-blue);
            font-size: 1.2rem;
        }
        
        .form-input {
            padding: 1rem 1.5rem;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: var(--light-gray);
        }
        
        .form-input:focus {
            outline: none;
            border-color: var(--accent-blue);
            background: var(--white);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }
        
        .form-input::placeholder {
            color: #9ca3af;
        }
        
        textarea.form-input {
            resize: vertical;
            min-height: 120px;
            font-family: inherit;
            line-height: 1.5;
        }
        
        /* Password Fields */
        .password-field {
            position: relative;
        }
        
        .toggle-password {
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--light-blue);
            cursor: pointer;
            font-size: 1.1rem;
            padding: 5px;
        }
        
        .toggle-password:hover {
            color: var(--accent-blue);
        }
        
        /* Email Warning */
        .email-warning {
            background: rgba(245, 158, 11, 0.1);
            border: 1px solid rgba(245, 158, 11, 0.2);
            border-radius: 8px;
            padding: 0.75rem 1rem;
            font-size: 0.875rem;
            color: #92400e;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-top: 0.5rem;
        }
        
        /* Read-only Fields */
        .read-only-group {
            background: var(--light-gray);
            padding: 1.5rem;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
        }
        
        .read-only-label {
            font-weight: 600;
            color: var(--medium-blue);
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .read-only-value {
            color: var(--text-dark);
            font-size: 1.1rem;
            font-weight: 500;
        }
        
        /* Action Buttons */
        .form-actions {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
            flex-wrap: wrap;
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
            flex: 1;
            min-width: 140px;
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
        
        /* Success Message */
        .success-message {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.1) 0%, rgba(5, 150, 105, 0.05) 100%);
            border: 1px solid rgba(16, 185, 129, 0.2);
            color: #047857;
            padding: 1rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            text-align: center;
            display: flex;
            align-items: center;
            gap: 10px;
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
                padding: 0 1rem;
            }
            
            nav {
                gap: 1rem;
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .main-content {
                padding: 0 0.5rem;
            }
            
            .tabs {
                flex-direction: column;
            }
            
            .tab {
                padding: 0.75rem 1rem;
            font-size: 0.9rem;
            }
            
            .section-title {
                font-size: 2rem;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .btn {
                flex: none;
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
                <a href="profile.php" class="active"><i class="fas fa-user"></i> Profile</a>
                <a href="cart.php"><i class="fas fa-shopping-cart"></i> Cart</a>
            </nav>
        </div>
    </header>

    <div class="container">
        <div class="main-content">
            <div class="tabs">
                <div class="tab active" onclick="showTab('profile-tab')">
                    <i class="fas fa-user"></i> Profile Information
                </div>
                <div class="tab" onclick="showTab('password-tab')">
                    <i class="fas fa-lock"></i> Change Password
                </div>
            </div>

            <!-- Profile Information Tab -->
            <div id="profile-tab" class="tab-content active">
                <div class="update-profile-section">
                    <div class="section-header">
                        <h1 class="section-title">
                            <i class="fas fa-user-edit"></i> Update Profile
                        </h1>
                        <p class="section-subtitle">Keep your information current and accurate</p>
                    </div>

                    <?php if (isset($_GET['success']) && $_GET['success'] == 'profile'): ?>
                        <div class="success-message">
                            <i class="fas fa-check-circle"></i>
                            <span>Profile updated successfully!</span>
                        </div>
                    <?php endif; ?>

                    <form method="POST" class="update-form" id="profileForm">
                        <!-- Read-only Role Field -->
                        <div class="read-only-group">
                            <div class="read-only-label">👤 Account Role</div>
                            <div class="read-only-value">
                                <span style="color: <?= ($user['user_role'] ?? 'customer') === 'admin' ? '#dc2626' : '#059669' ?>; font-weight: 600;">
                                            <?= ucfirst($user['user_role'] ?? 'customer') ?>
                                        </span>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="full_name" class="form-label">👤 Full Name</label>
                            <input type="text" id="full_name" name="full_name" class="form-input" 
                                   value="<?= htmlspecialchars($user['full_name'] ?? '') ?>" 
                                   placeholder="Enter your full name" required>
                        </div>

                        <div class="form-group">
                            <label for="email" class="form-label">📧 Email Address</label>
                            <input type="email" id="email" name="email" class="form-input" 
                                   value="<?= htmlspecialchars($user['email']) ?>" 
                                   placeholder="Enter your email address" required>
                            <div class="email-warning" id="emailWarning" style="display: none;">
                                <i class="fas fa-exclamation-triangle"></i>
                                <span>Make sure you have access to this email address. You'll use it to log in.</span>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="phone" class="form-label">📞 Phone Number</label>
                            <input type="tel" id="phone" name="phone" class="form-input" 
                                   value="<?= htmlspecialchars($user['phone'] ?? '') ?>" 
                                   placeholder="Enter your phone number">
                        </div>

                        <div class="form-group">
                            <label for="address" class="form-label">🏠 Delivery Address</label>
                            <textarea id="address" name="address" class="form-input" 
                                      placeholder="Enter your complete delivery address"><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
                        </div>

                        <div class="form-actions">
                            <button type="submit" name="update" class="btn btn-primary" id="submitBtn">
                                <i class="fas fa-save"></i> Update Profile
                            </button>
                            <a href="profile.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Change Password Tab -->
            <div id="password-tab" class="tab-content">
                <div class="update-profile-section">
                    <div class="section-header">
                        <h1 class="section-title">
                            <i class="fas fa-lock"></i> Change Password
                        </h1>
                        <p class="section-subtitle">Update your password to keep your account secure</p>
                    </div>

                    <?php if (isset($_GET['success']) && $_GET['success'] == 'password'): ?>
                        <div class="success-message">
                            <i class="fas fa-check-circle"></i>
                            <span>Password changed successfully!</span>
                        </div>
                    <?php endif; ?>

                    <form method="POST" id="passwordForm">
                        <div class="form-group">
                            <label for="current_password" class="form-label">🔒 Current Password</label>
                            <div class="password-field">
                                <input type="password" id="current_password" name="current_password" class="form-input" 
                                       placeholder="Enter your current password" required>
                                <button type="button" class="toggle-password" id="toggleCurrentPassword">
                                    <i class="far fa-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="new_password" class="form-label">🔑 New Password</label>
                            <div class="password-field">
                                <input type="password" id="new_password" name="new_password" class="form-input" 
                                       placeholder="Enter your new password (min 6 characters)" required>
                                <button type="button" class="toggle-password" id="toggleNewPassword">
                                    <i class="far fa-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="confirm_password" class="form-label">🔒 Confirm New Password</label>
                            <div class="password-field">
                                <input type="password" id="confirm_password" name="confirm_password" class="form-input" 
                                       placeholder="Confirm your new password" required>
                                <button type="button" class="toggle-password" id="toggleConfirmPassword">
                                    <i class="far fa-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="submit" name="change_password" class="btn btn-primary" id="submitPasswordBtn">
                                <i class="fas fa-key"></i> Change Password
                            </button>
                            <a href="profile.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Tab switching
        function showTab(tabId) {
            // Hide all tabs
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            
            // Show selected tab
            document.querySelector(`.tab[onclick="showTab('${tabId}')"]`).classList.add('active');
            document.getElementById(tabId).classList.add('active');
        }

        // Toggle password visibility
        function togglePassword(inputId, buttonId) {
            const input = document.getElementById(inputId);
            const button = document.getElementById(buttonId);
            const icon = button.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        // Toggle password visibility for all password fields
        document.getElementById('toggleCurrentPassword').addEventListener('click', function() {
            togglePassword('current_password', 'toggleCurrentPassword');
        });

        document.getElementById('toggleNewPassword').addEventListener('click', function() {
            togglePassword('new_password', 'toggleNewPassword');
        });

        document.getElementById('toggleConfirmPassword').addEventListener('click', function() {
            togglePassword('confirm_password', 'toggleConfirmPassword');
        });

        // Email warning
        const emailInput = document.getElementById('email');
        const emailWarning = document.getElementById('emailWarning');
        const originalEmail = emailInput.value;

        emailInput.addEventListener('input', () => {
            if (emailInput.value !== originalEmail) {
                emailWarning.style.display = 'flex';
            } else {
                emailWarning.style.display = 'none';
            }
        });

        // Form submission animations
        document.getElementById('profileForm').addEventListener('submit', function(e) {
            const isValid = this.checkValidity();
            if (isValid) {
                // Confirm if email is being changed
                if (emailInput.value !== originalEmail) {
                    const confirmed = confirm('Are you sure you want to change your email address? You will use this new email to log in.');
                    if (!confirmed) {
                        e.preventDefault();
                        return;
                    }
                }
                
                const submitBtn = document.getElementById('submitBtn');
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';
                submitBtn.classList.add('opacity-75');
            }
        });

        document.getElementById('passwordForm').addEventListener('submit', function(e) {
            const isValid = this.checkValidity();
            if (isValid) {
                const submitBtn = document.getElementById('submitPasswordBtn');
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Changing...';
                submitBtn.classList.add('opacity-75');
            }
        });

        // Add click animation to buttons
        document.addEventListener('DOMContentLoaded', function() {
            const buttons = document.querySelectorAll('.btn');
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