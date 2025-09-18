<?php
// filepath: c:\Users\PC\OneDrive\Desktop\commerce\profile.php
session_start();
require_once 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    // Validate inputs
    if (!empty($username) && !empty($email)) {
        // Check if username or email already exists (excluding current user)
        $check_stmt = $conn->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?");
        $check_stmt->bind_param("ssi", $username, $email, $user_id);
        $check_stmt->execute();
        $result = $check_stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = "Username or email already exists";
        } else {
            // Handle profile image upload
            $profile_image = null;
            if (isset($_FILES['profile-image']) && $_FILES['profile-image']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = 'uploads/profile/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $file_ext = pathinfo($_FILES['profile-image']['name'], PATHINFO_EXTENSION);
                $file_name = 'user_' . $user_id . '_' . time() . '.' . $file_ext;
                $file_path = $upload_dir . $file_name;
                
                // Validate image file
                $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
                if (in_array(strtolower($file_ext), $allowed_types)) {
                    if (move_uploaded_file($_FILES['profile-image']['tmp_name'], $file_path)) {
                        $profile_image = $file_path;
                    }
                }
            }
            
            // Update user data
            if (!empty($password)) {
                // Update with password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                if ($profile_image) {
                    $stmt = $conn->prepare("UPDATE users SET username = ?, email = ?, password = ?, profile_image = ? WHERE id = ?");
                    $stmt->bind_param("ssssi", $username, $email, $hashed_password, $profile_image, $user_id);
                } else {
                    $stmt = $conn->prepare("UPDATE users SET username = ?, email = ?, password = ? WHERE id = ?");
                    $stmt->bind_param("sssi", $username, $email, $hashed_password, $user_id);
                }
            } else {
                // Update without password
                if ($profile_image) {
                    $stmt = $conn->prepare("UPDATE users SET username = ?, email = ?, profile_image = ? WHERE id = ?");
                    $stmt->bind_param("sssi", $username, $email, $profile_image, $user_id);
                } else {
                    $stmt = $conn->prepare("UPDATE users SET username = ?, email = ? WHERE id = ?");
                    $stmt->bind_param("sssi", $username, $email, $user_id);
                }
            }
            
            if ($stmt->execute()) {
                $success = "Profile updated successfully!";
            } else {
                $error = "Error updating profile: " . $conn->error;
            }
            $stmt->close();
        }
        $check_stmt->close();
    } else {
        $error = "Username and email are required";
    }
}

// Fetch user data
$stmt = $conn->prepare("SELECT id, username, email, current_package_id, profile_image FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Fetch package name if you want to show it as status
$packageName = "Member";
if (!empty($user['current_package_id'])) {
    $pkg_stmt = $conn->prepare("SELECT name FROM packages WHERE id = ?");
    $pkg_stmt->bind_param("i", $user['current_package_id']);
    $pkg_stmt->execute();
    $pkg_result = $pkg_stmt->get_result()->fetch_assoc();
    if ($pkg_result) {
        $packageName = $pkg_result['name'];
    }
    $pkg_stmt->close();
}

// Helper function to safely output values
function safeOutput($value) {
    return htmlspecialchars($value ?? '');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #4a6fa5;
            --secondary-color: #6b8cbe;
            --accent-color: #3d5a80;
            --text-color: #333;
            --text-light: #f8f9fa;
            --bg-light: #f5f7fa;
            --bg-white: #ffffff;
            --border-color: #ccc;
            --sidebar-width: 250px;
            --header-height: 60px;
            --shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            --transition: all 0.3s ease;
        }
        
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--bg-light);
            color: var(--text-color);
            min-height: 100vh;
        }
        
        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }
        
        /* Sidebar Styles */
        .sidebar {
            width: var(--sidebar-width);
            background: var(--primary-color);
            color: var(--text-light);
            padding: 1.5rem;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            transition: var(--transition);
            z-index: 100;
        }
        
        .sidebar-header {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .user-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background-color: var(--bg-white);
            overflow: hidden;
            margin-bottom: 1rem;
            border: 3px solid rgba(255, 255, 255, 0.2);
        }
        
        .user-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .user-name {
            font-weight: 600;
            font-size: 1.1rem;
            margin-bottom: 0.25rem;
        }
        
        .user-status {
            font-size: 0.8rem;
            opacity: 0.8;
        }
        
        .sidebar-menu {
            list-style: none;
        }
        
        .menu-item {
            margin-bottom: 0.5rem;
        }
        
        .menu-link {
            display: flex;
            align-items: center;
            padding: 0.75rem 1rem;
            border-radius: 6px;
            text-decoration: none;
            color: var(--text-light);
            transition: var(--transition);
        }
        
        .menu-link:hover, .menu-link.active {
            background-color: rgba(255, 255, 255, 0.1);
        }
        
        .menu-icon {
            margin-right: 0.75rem;
            width: 20px;
            text-align: center;
        }
        
        .menu-text {
            font-size: 0.95rem;
        }
        
        .logout-item {
            margin-top: 2rem;
        }
        
        .logout-link {
            color: rgba(255, 255, 255, 0.8);
        }
        
        /* Main Content Styles */
        .main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
            transition: var(--transition);
        }
        
        .header {
            height: var(--header-height);
            background-color: var(--bg-white);
            box-shadow: var(--shadow);
            padding: 0 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 99;
        }
        
        .toggle-sidebar {
            background: none;
            border: none;
            color: var(--text-color);
            font-size: 1.25rem;
            cursor: pointer;
            display: none;
        }
        
        .header-title {
            font-weight: 600;
        }
        
        .header-actions {
            display: flex;
            align-items: center;
        }
        
        .notification-btn {
            background: none;
            border: none;
            color: var(--text-color);
            font-size: 1.1rem;
            margin-right: 1rem;
            cursor: pointer;
            position: relative;
        }
        
        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background-color: #e74c3c;
            color: white;
            border-radius: 50%;
            width: 16px;
            height: 16px;
            font-size: 0.7rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .content {
            padding: 1.5rem;
        }
        
        .dashboard-title {
            margin-bottom: 1.5rem;
            font-weight: 600;
            color: var(--accent-color);
        }
        
        .profile-section {
            background-color: var(--bg-white);
            border-radius: 10px;
            box-shadow: var(--shadow);
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .profile-section h2 {
            font-size: 1.5rem;
            margin-bottom: 1rem;
            color: var(--accent-color);
        }
        
        .profile-section form {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        .profile-section label {
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        
        .profile-section input[type="text"],
        .profile-section input[type="password"],
        .profile-section input[type="email"],
        .profile-section input[type="file"] {
            padding: 0.75rem;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            font-size: 1rem;
            background-color: var(--bg-light);
        }
        
        .profile-section button {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 6px;
            background-color: var(--primary-color);
            color: white;
            font-size: 1rem;
            cursor: pointer;
            transition: background 0.3s;
        }
        
        .profile-section button:hover {
            background-color: var(--secondary-color);
        }
        
        .alert {
            padding: 12px 15px;
            margin-bottom: 20px;
            border-radius: 6px;
            font-weight: 500;
        }
        
        .alert-success {
            background-color: rgba(76, 175, 80, 0.15);
            color: #4CAF50;
            border: 1px solid rgba(76, 175, 80, 0.2);
        }
        
        .alert-error {
            background-color: rgba(244, 67, 54, 0.15);
            color: #f44336;
            border: 1px solid rgba(244, 67, 54, 0.2);
        }
        
        /* Responsive Styles */
        @media (max-width: 992px) {
            .toggle-sidebar {
                display: block;
            }
            
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .main-content.sidebar-active {
                margin-left: var(--sidebar-width);
            }
        }
        
        @media (max-width: 768px) {
            .profile-section form {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <?php include 'sidebar.php'; ?>
        <!-- Main Content -->
        <main class="main-content" id="main-content">
            <header class="header">
                <button class="toggle-sidebar" id="toggle-sidebar">
                    <i class="fas fa-bars"></i>
                </button>
                <h2 class="header-title">Profile Management</h2>
                <div class="header-actions">
                    <button class="notification-btn">
                        <i class="fas fa-bell"></i>
                        <span class="notification-badge">3</span>
                    </button>
                </div>
            </header>
            
            <div class="content">
                <h1 class="dashboard-title">Manage Your Profile</h1>
                
                <?php if (isset($success)): ?>
                    <div class="alert alert-success">
                        <?php echo safeOutput($success); ?>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-error">
                        <?php echo safeOutput($error); ?>
                    </div>
                <?php endif; ?>
                
                <div class="profile-section">
                    <h2>Personal Details</h2>
                    <p><strong>Current Subscription:</strong> <?php echo safeOutput($packageName); ?></p>
                    <form id="profile-form" method="POST" enctype="multipart/form-data">
                        <div>
                            <label for="username">Username</label>
                            <input type="text" id="username" name="username" value="<?php echo safeOutput($user['username'] ?? ''); ?>" required>
                        </div>
                        <div>
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" value="<?php echo safeOutput($user['email'] ?? ''); ?>" required>
                        </div>
                        <div>
                            <label for="password">Password (leave blank to keep current password)</label>
                            <input type="password" id="password" name="password" placeholder="Enter new password">
                        </div>
                        <div>
                            <label for="profile-image">Profile Image</label>
                            <input type="file" id="profile-image" name="profile-image" accept="image/*">
                            <?php if (!empty($user['profile_image'])): ?>
                                <p>Current Image: <?php echo safeOutput(basename($user['profile_image'])); ?></p>
                            <?php endif; ?>
                        </div>
                        <button type="submit">Update Profile</button>
                    </form>
                </div>
            </div>
        </main>
    </div>
    
    <script>
        // Toggle sidebar functionality
        const toggleSidebar = document.getElementById('toggle-sidebar');
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.getElementById('main-content');
        
        toggleSidebar.addEventListener('click', () => {
            sidebar.classList.toggle('active');
            mainContent.classList.toggle('sidebar-active');
        });
        
        // Handle menu item clicks
        const menuLinks = document.querySelectorAll('.menu-link');
        
        menuLinks.forEach(link => {
            link.addEventListener('click', function() {
                // Remove active class from all links
                menuLinks.forEach(item => item.classList.remove('active'));
                
                // Add active class to clicked link
                this.classList.add('active');
                
                // On mobile, close sidebar after clicking a menu item
                if (window.innerWidth < 992) {
                    sidebar.classList.remove('active');
                    mainContent.classList.remove('sidebar-active');
                }
            });
        });
        
        // Responsive behavior
        window.addEventListener('resize', () => {
            if (window.innerWidth >= 992) {
                sidebar.classList.remove('active');
                mainContent.classList.remove('sidebar-active');
            }
        });
    </script>
</body>
</html>