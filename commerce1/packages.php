<?php
session_start();
require_once 'db.php';
check_auth();

$user_id = $_SESSION['user_id'];

// Handle package purchase
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['package_name'], $_POST['package_price'])) {
    $package_name = $_POST['package_name'];
    $package_price = floatval($_POST['package_price']);

    // Check wallet balance
    $stmt = $conn->prepare("SELECT balance FROM wallet WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $wallet = $result->fetch_assoc();

    if (!$wallet || $wallet['balance'] < $package_price) {
        $_SESSION['error'] = "Insufficient balance to purchase this package.";
        header("Location: packages.php");
        exit();
    }

    // Get package ID
    $stmt = $conn->prepare("SELECT id FROM packages WHERE name = ?");
    $stmt->bind_param("s", $package_name);
    $stmt->execute();
    $pkg_result = $stmt->get_result()->fetch_assoc();
    $package_id = $pkg_result ? $pkg_result['id'] : null;

    if (!$package_id) {
        $_SESSION['error'] = "Invalid package selected.";
        header("Location: packages.php");
        exit();
    }

    // Start transaction
    $conn->begin_transaction();
    try {
        // Deduct from wallet
        $stmt = $conn->prepare("UPDATE wallet SET balance = balance - ? WHERE user_id = ?");
        $stmt->bind_param("di", $package_price, $user_id);
        $stmt->execute();

        // Update user's current package
        $stmt = $conn->prepare("UPDATE users SET current_package_id = ? WHERE id = ?");
        $stmt->bind_param("ii", $package_id, $user_id);
        $stmt->execute();

        // Record transaction
        $type = "package_purchase";
        $reference = "PKG-" . uniqid();
        $stmt = $conn->prepare("INSERT INTO transactions (user_id, type, amount, reference_id) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isds", $user_id, $type, $package_price, $reference);
        $stmt->execute();

        $conn->commit();
        $_SESSION['success'] = "Package purchased successfully!";
        header("Location: packages.php");
        exit();
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error'] = "An error occurred during purchase: " . $e->getMessage();
        header("Location: packages.php");
        exit();
    }
}

// Fetch user info for sidebar
$stmt = $conn->prepare("SELECT username, current_package_id FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_sidebar = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Fetch package name for sidebar status
$packageName = "Member";
if (!empty($user_sidebar['current_package_id'])) {
    $pkg_stmt = $conn->prepare("SELECT name FROM packages WHERE id = ?");
    $pkg_stmt->bind_param("i", $user_sidebar['current_package_id']);
    $pkg_stmt->execute();
    $pkg_result = $pkg_stmt->get_result()->fetch_assoc();
    if ($pkg_result) {
        $packageName = $pkg_result['name'];
    }
    $pkg_stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Premium Packages</title>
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
    
    /* Package Colors */
    --basic-color: #4ECDC4;
    --standard-color: #50C878;
    --premium-color: #7857a2;
    --elite-color: #36454F;
    --elite-accent: #D4AF37;
}

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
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
    text-align: center;
    font-size: 2.2rem;
}

.packages-container {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 2rem;
    margin-bottom: 2rem;
    max-width: 1300px;
    margin: 0 auto;
}

.package-card {
    background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
    padding: 2rem;
    transition: all 0.4s ease;
    text-align: center;
    position: relative;
    overflow: hidden;
    border-top: 5px solid;
}

.package-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 5px;
}

.package-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
}

/* Basic Package */
.package-card.basic {
    border-color: var(--basic-color);
}

.package-card.basic .package-title {
    color: var(--basic-color);
}

.package-card.basic .purchase-button:not(:disabled) {
    background: var(--basic-color);
}

.package-card.basic .purchase-button:not(:disabled):hover {
    background: #3bbcb4;
    box-shadow: 0 5px 15px rgba(78, 205, 196, 0.4);
}

/* Standard Package */
.package-card.standard {
    border-color: var(--standard-color);
}

.package-card.standard .package-title {
    color: var(--standard-color);
}

.package-card.standard .purchase-button:not(:disabled) {
    background: var(--standard-color);
}

.package-card.standard .purchase-button:not(:disabled):hover {
    background: #3cb371;
    box-shadow: 0 5px 15px rgba(80, 200, 120, 0.4);
}

/* Premium Package */
.package-card.premium {
    border-color: var(--premium-color);
}

.package-card.premium .package-title {
    color: var(--premium-color);
}

.package-card.premium .purchase-button:not(:disabled) {
    background: var(--premium-color);
}

.package-card.premium .purchase-button:not(:disabled):hover {
    background: #67468f;
    box-shadow: 0 5px 15px rgba(120, 87, 162, 0.4);
}

/* Elite Package */
.package-card.elite {
    border-color: var(--elite-accent);
    background: linear-gradient(135deg, #ffffff 0%, #f5f5f5 100%);
}

.package-card.elite .package-title {
    color: var(--elite-color);
}

.package-card.elite .package-price {
    color: var(--elite-accent);
}

.package-card.elite .purchase-button:not(:disabled) {
    background: var(--elite-color);
    color: white;
    border: 2px solid var(--elite-accent);
}

.package-card.elite .purchase-button:not(:disabled):hover {
    background: var(--elite-accent);
    color: var(--elite-color);
    box-shadow: 0 5px 15px rgba(212, 175, 55, 0.4);
}

.package-image {
    width: 80px;
    height: 80px;
    object-fit: contain;
    margin: 0 auto 1.5rem;
    display: block;
    filter: drop-shadow(0 5px 10px rgba(0,0,0,0.1));
}

.package-title {
    font-size: 1.5rem;
    font-weight: 700;
    margin-bottom: 1rem;
}

.package-description {
    font-size: 1rem;
    color: #666;
    margin-bottom: 1.5rem;
    line-height: 1.6;
}

.package-features {
    text-align: left;
    margin-bottom: 1.5rem;
}

.package-features li {
    margin-bottom: 0.5rem;
    padding-left: 1.5rem;
    position: relative;
}

.package-features li:before {
    content: '✓';
    position: absolute;
    left: 0;
    color: currentColor;
    font-weight: bold;
}

.package-price {
    font-size: 1.8rem;
    font-weight: 800;
    margin-bottom: 1.5rem;
    color: var(--accent-color);
}

.purchase-button {
    padding: 1rem 2rem;
    border: none;
    border-radius: 50px;
    color: white;
    font-size: 1.1rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    width: 100%;
    position: relative;
    overflow: hidden;
}

.purchase-button:after {
    content: '';
    position: absolute;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background: rgba(255,255,255,0.1);
    transform: rotate(30deg);
    transition: all 0.5s ease;
    opacity: 0;
}

.purchase-button:hover:after {
    transform: rotate(30deg) translate(10%, 10%);
    opacity: 1;
}

.purchase-button[disabled],
.purchase-button:disabled {
    background: #d1d1d1 !important;
    color: #777 !important;
    cursor: not-allowed;
    border: none;
    opacity: 0.8;
}

.success-message {
    background: #d4edda;
    color: #155724;
    padding: 1rem;
    border-radius: 5px;
    margin-bottom: 1.5rem;
    text-align: center;
    border-left: 4px solid #28a745;
}

.error-message {
    background: #f8d7da;
    color: #721c24;
    padding: 1rem;
    border-radius: 5px;
    margin-bottom: 1.5rem;
    text-align: center;
    border-left: 4px solid #dc3545;
}

/* Menu Toggle Button */
.menu-toggle {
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

.menu-toggle:hover,
.menu-toggle:focus {
    background: var(--secondary-color);
    box-shadow: 0 6px 20px rgba(0,0,0,0.20);
    outline: none;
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
    
    .menu-toggle {
        display: block;
    }
}

@media (max-width: 768px) {
    .packages-container {
        grid-template-columns: 1fr;
    }
    
    .main-content.sidebar-active {
        margin-left: 0;
    }
    
    .dashboard-title {
        font-size: 1.8rem;
    }
    
    .package-card {
        padding: 1.5rem;
    }
}
    </style>
</head>
<body>
    <button class="menu-toggle" id="menu-toggle"><i class="fas fa-bars"></i></button>
    <?php include 'sidebar.php'; ?>

    <div class="dashboard-container">
        <!-- Main Content -->
        <main class="main-content">
            <header class="header">
                <h2 class="header-title">Premium Packages</h2>
                <div class="header-actions">
                    <button class="notification-btn">
                        <i class="fas fa-bell"></i>
                        <span class="notification-badge">3</span>
                    </button>
                </div>
            </header>
            
            <div class="content">
                <h1 class="dashboard-title">Upgrade Your Experience</h1>
                <p style="text-align: center; margin-bottom: 2rem; color: #666; max-width: 800px; margin-left: auto; margin-right: auto;">
                    Choose the package that fits your goals and unlock exclusive earning opportunities. Higher packages mean higher daily rewards and referral commissions.
                </p>
                
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="success-message"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                <?php endif; ?>
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="error-message"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
                <?php endif; ?>

                <div class="packages-container">
                    <!-- Basic Package -->
                    <div class="package-card basic">
                        <img src="silver.png" alt="Basic Package" class="package-image">
                        <h3 class="package-title">Basic Package</h3>
                        <p class="package-description">
                            Perfect starting point for beginners
                        </p>
                        <ul class="package-features">
                            <li>Earn by referral</li>
                            <li>50 Ksh commission per referral</li>
                            <li>Community access</li>
                        </ul>
                        <div class="package-price">KES 500.00</div>
                        <?php if ($packageName === "Basic Package"): ?>
                            <button class="purchase-button" disabled>
                                <i class="fas fa-check-circle"></i> Currently Active
                            </button>
                        <?php else: ?>
                            <form action="packages.php" method="POST">
                                <input type="hidden" name="package_name" value="Basic Package">
                                <input type="hidden" name="package_price" value="500">
                                <button class="purchase-button" type="submit">Select Package</button>
                            </form>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Standard Package -->
                    <div class="package-card standard">
                        <img src="rod.png" alt="Standard Package" class="package-image">
                        <h3 class="package-title">Standard Package</h3>
                        <p class="package-description">
                            Enhanced earning with daily activities
                        </p>
                        <ul class="package-features">
                            <li>100 points daily</li>
                            <li>Spin the wheel</li>
                            <li>100 Ksh commission per referral</li>
                            <li>All Basic features</li>
                        </ul>
                        <div class="package-price">KES 700.00</div>
                        <?php if ($packageName === "Standard Package"): ?>
                            <button class="purchase-button" disabled>
                                <i class="fas fa-check-circle"></i> Currently Active
                            </button>
                        <?php else: ?>
                            <form action="packages.php" method="POST">
                                <input type="hidden" name="package_name" value="Standard Package">
                                <input type="hidden" name="package_price" value="700">
                                <button class="purchase-button" type="submit">Select Package</button>
                            </form>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Premium Package -->
                    <div class="package-card premium">
                        <img src="trophy.png" alt="Premium Package" class="package-image">
                        <h3 class="package-title">Premium Package</h3>
                        <p class="package-description">
                            For serious earners looking to maximize income
                        </p>
                        <ul class="package-features">
                            <li>200 points daily</li>
                            <li>Product advertisement</li>
                            <li>Spin the wheel</li>
                            <li>150 Ksh commission per referral</li>
                            <li>All Standard features</li>
                        </ul>
                        <div class="package-price">KES 1,500.00</div>
                        <?php if ($packageName === "Premium Package"): ?>
                            <button class="purchase-button" disabled>
                                <i class="fas fa-check-circle"></i> Currently Active
                            </button>
                        <?php else: ?>
                            <form action="packages.php" method="POST">
                                <input type="hidden" name="package_name" value="Premium Package">
                                <input type="hidden" name="package_price" value="1500">
                                <button class="purchase-button" type="submit">Select Package</button>
                            </form>
                        <?php endif; ?>
                    </div>

                    <!-- Elite Package -->
                    <div class="package-card elite">
                        <img src="crown.png" alt="Elite Package" class="package-image">
                        <h3 class="package-title">Elite Package</h3>
                        <p class="package-description">
                            The ultimate package for maximum earnings
                        </p>
                        <ul class="package-features">
                            <li>Do online writings</li>
                            <li>Mini surveys</li>
                            <li>Spin the wheel</li>
                            <li>Product advertisement</li>
                            <li>200 Ksh commission per referral</li>
                            <li>All Premium features</li>
                        </ul>
                        <div class="package-price">KES 2,000.00</div>
                        <?php if ($packageName === "Elite Package"): ?>
                            <button class="purchase-button" disabled>
                                <i class="fas fa-crown"></i> Currently Active
                            </button>
                        <?php else: ?>
                            <form action="packages.php" method="POST">
                                <input type="hidden" name="package_name" value="Elite Package">
                                <input type="hidden" name="package_price" value="2000">
                                <button class="purchase-button" type="submit">Select Package</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const sidebar = document.getElementById('sidebar');
        const menuToggle = document.getElementById('menu-toggle');

        menuToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            sidebar.classList.add('active');
        });

        document.addEventListener('click', function(e) {
            if (window.innerWidth <= 992 && sidebar.classList.contains('active')) {
                if (!sidebar.contains(e.target) && !menuToggle.contains(e.target)) {
                    sidebar.classList.remove('active');
                }
            }
        });
    });
    </script>
</body>
</html>