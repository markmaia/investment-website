<?php
session_start();
if (!isset($_SESSION['user_logged_in'])) {
    header('Location: login.php');
    exit();
}

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "commerce1";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$user_id = $_SESSION['user_id'];

// Fetch user info including current_package_id
$stmt = $conn->prepare("SELECT username, current_package_id FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Fetch the package name from packages table
$packageName = "None";
if (!empty($user['current_package_id'])) {
    $pkg_stmt = $conn->prepare("SELECT name FROM packages WHERE id = ?");
    $pkg_stmt->bind_param("i", $user['current_package_id']);
    $pkg_stmt->execute();
    $pkg_stmt->bind_result($packageName);
    $pkg_stmt->fetch();
    $pkg_stmt->close();
}

// Fetch referrals count
$referrals = 0;
$refStmt = $conn->prepare("SELECT COUNT(*) as total FROM referrals WHERE referrer_id = ?");
$refStmt->bind_param("i", $user_id);
$refStmt->execute();
$refResult = $refStmt->get_result()->fetch_assoc();
if ($refResult) {
    $referrals = $refResult['total'];
}
$refStmt->close();

$walletStmt = $conn->prepare("SELECT balance FROM wallet WHERE user_id = ?");
$walletStmt->bind_param("i", $user_id);
$walletStmt->execute();
$walletResult = $walletStmt->get_result()->fetch_assoc();
$wallet_balance = $walletResult ? $walletResult['balance'] : 0.00;
$walletStmt->close();

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        :root {
            --primary-color: #4a6fa5;
            --secondary-color: #6b8cbe;
            --accent-color: #3d5a80;
            --text-color: #333;
            --text-light: #f8f9fa;
            --bg-light: #f5f7fa;
            --bg-white: #ffffff;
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
            left: 0;
            top: 0;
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
            min-width: 0;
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
            position: fixed;
            top: 1.5rem;
            left: 1.5rem;
            z-index: 2001;
            background: var(--primary-color);
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 0.85rem 1.2rem;
            font-size: 2rem;
            box-shadow: 0 4px 16px rgba(0,0,0,0.15);
            display: none;
            transition: background 0.2s, box-shadow 0.2s;
        }
        .toggle-sidebar:hover,
        .toggle-sidebar:focus {
            background: var(--secondary-color);
            box-shadow: 0 6px 20px rgba(0,0,0,0.20);
            outline: none;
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

        .cards-container {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .card {
            background-color: var(--bg-white);
            border-radius: 10px;
            box-shadow: var(--shadow);
            padding: 1.25rem;
            transition: var(--transition);
            text-align: center;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1);
        }

        .card-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background-color: rgba(74, 111, 165, 0.1);
            color: var(--primary-color);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            margin: 0 auto 1rem;
        }

        .card-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .card-value {
            font-size: 1.25rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            color: var(--accent-color);
        }

.whatsapp-section {
    background-color: var(--bg-white);
    border-radius: 10px;
    box-shadow: var(--shadow);
    padding: 1.5rem;
    display: flex;
    align-items: center;
    margin-bottom: 2rem;
    transition: var(--transition);
}

.whatsapp-section:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1);
}

.whatsapp-icon {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background-color: #25D366;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2rem;
    margin-right: 1.5rem;
    flex-shrink: 0;
}

.whatsapp-content {
    flex-grow: 1;
}

.whatsapp-content h3 {
    font-size: 1.2rem;
    margin-bottom: 0.5rem;
    color: var(--accent-color);
}

.whatsapp-content p {
    color: #777;
    margin-bottom: 1rem;
}

.whatsapp-button {
    display: inline-block;
    background-color: #25D366;
    color: white;
    padding: 0.5rem 1.5rem;
    border-radius: 5px;
    text-decoration: none;
    font-weight: 600;
    transition: background-color 0.3s;
}

.whatsapp-button:hover {
    background-color: #128C7E;
}

@media (max-width: 768px) {
    .whatsapp-section {
        flex-direction: column;
        text-align: center;
    }
    
    .whatsapp-icon {
        margin-right: 0;
        margin-bottom: 1rem;
    }
}



        .card-description {
            font-size: 0.9rem;
            color: #777;
        }

        @media (max-width: 1200px) {
            .cards-container {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        @media (max-width: 768px) {
            .cards-container {
                grid-template-columns: 1fr;
            }
            .main-content {
                margin-left: 0;
            }
            .toggle-sidebar {
                display: block;
            }
            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s;
                width: 80vw;
                max-width: 320px;
                min-width: 0;
                left: 0;
                top: 0;
            }
            .sidebar.active {
                transform: translateX(0);
            }
        }
        @media (max-width: 480px) {
            .header {
                flex-direction: column;
                height: auto;
                padding: 0.5rem;
            }
            .header-title {
                margin: 0.5rem 0;
            }
            .content {
                padding: 0.5rem;
            }
            .card {
                padding: 0.75rem;
            }
            .dashboard-title {
                font-size: 1rem;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <div class="user-avatar">
                    <img src="https://via.placeholder.com/150" alt="User Avatar">
                </div>
                <h3 class="user-name"><?php echo htmlspecialchars($user['username']); ?></h3>
                <span class="user-status"><?php echo htmlspecialchars($packageName); ?></span>
            </div>
            <ul class="sidebar-menu">
                <li class="menu-item">
                    <a href="dashboard.php" class="menu-link active">
                        <span class="menu-icon"><i class="fas fa-th-large"></i></span>
                        <span class="menu-text">My Dashboard</span>
                    </a>
                </li>
                 <li class="menu-item">
                    <a href="earnings.php" class="menu-link">
                        <span class="menu-icon"><i class="fas fa-dollar-sign"></i></span>
                        <span class="menu-text">Activate Earnings</span>
                    </a>
                </li>
                <li class="menu-item">
                    <a href="packages.php" class="menu-link">
                        <span class="menu-icon"><i class="fas fa-box"></i></span>
                        <span class="menu-text">Packages</span>
                    </a>
                </li>
                <li class="menu-item">
                    <a href="spin.php" class="menu-link">
                        <span class="menu-icon"><i class="fas fa-dharmachakra"></i></span>
                        <span class="menu-text">Spin the Wheel</span>
                    </a>
                </li>
                <li class="menu-item">
                    <a href="tasks.php" class="menu-link">
                        <span class="menu-icon"><i class="fas fa-ad"></i></span>
                        <span class="menu-text">Daily task</span>
                    </a>
                </li>
                <li class="menu-item">
                    <a href="referal.php" class="menu-link">
                        <span class="menu-icon"><i class="fas fa-tasks"></i></span>
                        <span class="menu-text">Referrals</span>
                    </a>
                </li>
                <li class="menu-item">
                    <a href="wallet.php" class="menu-link">
                        <span class="menu-icon"><i class="fas fa-wallet"></i></span>
                        <span class="menu-text">Wallet</span>
                    </a>
                </li>
                <li class="menu-item">
                    <a href="profile.php" class="menu-link">
                        <span class="menu-icon"><i class="fas fa-user-circle"></i></span>
                        <span class="menu-text">Profile</span>
                    </a>
                </li>
               
                <li class="menu-item logout-item">
                    <a href="index.php" class="menu-link logout-link">
                        <span class="menu-icon"><i class="fas fa-sign-out-alt"></i></span>
                        <span class="menu-text">Logout</span>
                    </a>
                </li>
            </ul>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content" id="main-content">
            <header class="header">
                <button class="toggle-sidebar" id="toggle-sidebar">
                    <i class="fas fa-bars"></i>
                </button>
                <h2 class="header-title">Dashboard</h2>
                <div class="header-actions">
                    <button class="notification-btn">
                        <i class="fas fa-bell"></i>
                        <span class="notification-badge">3</span>
                    </button>
                </div>
            </header>
            
            <div class="content">
                <h1 class="dashboard-title">Welcome back, <?php echo htmlspecialchars($user['username']); ?>!</h1>
                
                <div class="cards-container">
                    <div class="card">
                        <div class="card-icon">
                            <i class="fas fa-wallet"></i>
                        </div>
                        <h3 class="card-title">Wallet</h3>

                        <div class="card-value">KES<?php echo number_format($wallet_balance, 2); ?></div>
                        <p class="card-description">Available in your wallet</p>
                    </div>
                    
                    <div class="card">
                        <div class="card-icon">
                            <i class="fas fa-user-plus"></i>
                        </div>
                        <h3 class="card-title">Referrals</h3>
                        <div class="card-value"><?php echo $referrals; ?></div>
                        <p class="card-description">Total referred users</p>
                    </div>
                    
                    <div class="card">
                        <div class="card-icon">
                            <i class="fas fa-box"></i>
                        </div>
                        <h3 class="card-title">Package</h3>
                        <div class="card-value"><?php echo htmlspecialchars($packageName); ?></div>
                        <p class="card-description">Current subscription</p>
                    </div>
                    
                    <div class="card">
                        <div class="card-icon">
                            <i class="fas fa-ad"></i>
                        </div>
                        <h3 class="card-title">Ads Watched</h3>
                        <div class="card-value">0</div>
                        <p class="card-description">This month</p>
                    </div>
                </div>
                
                <!-- Additional content can be added here -->
                 <!-- WhatsApp Group Section -->
<div class="whatsapp-section">
    <div class="whatsapp-icon">
        <i class="fab fa-whatsapp"></i>
    </div>
    <div class="whatsapp-content">
        <h3>Join Our WhatsApp Group</h3>
        <p>Get updates, exclusive offers, and connect with other members</p>
        <a href="https://chat.whatsapp.com/Kt0VzPFDRl97KdKj7f7dvy" class="whatsapp-button">Join Now</a>
    </div>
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