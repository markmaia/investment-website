<?php
// filepath: c:\Users\PC\OneDrive\Desktop\commerce\referal.php

// Start session and include DB before any output
session_start();
include 'db.php';

// Get the logged-in user's ID
$userId = $_SESSION['user_id'] ?? null;

if (!$userId) {
    header('Location: login.php');
    exit;
}

// Fetch user info for sidebar
$user_sidebar = ['username' => 'User', 'current_package_id' => null];
$stmt = $conn->prepare("SELECT username, current_package_id FROM users WHERE id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
if ($result && $result->num_rows > 0) {
    $user_sidebar = $result->fetch_assoc();
}
$stmt->close();

// Fetch package name if you want to show it as status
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

// Generate referral link
$referralLink = "http://investwiseonline.top/signup.php?ref=" . urlencode($userId);

// Fetch referral statistics
$query = "SELECT 
            COUNT(CASE WHEN status = 'active' THEN 1 END) AS active_referrals,
            COUNT(CASE WHEN status = 'inactive' THEN 1 END) AS inactive_referrals,
            COUNT(CASE WHEN status = 'pending' THEN 1 END) AS pending_referrals
          FROM referrals
          WHERE referrer_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
$referralStats = $result->fetch_assoc();
$activeReferrals = $referralStats['active_referrals'] ?? 0;
$inactiveReferrals = $referralStats['inactive_referrals'] ?? 0;
$pendingReferrals = $referralStats['pending_referrals'] ?? 0;
$stmt->close();

// Fetch total referral earnings
$earningsQuery = "SELECT COALESCE(SUM(bonus_amount), 0) as total_earnings 
                  FROM referrals 
                  WHERE referrer_id = ? AND status = 'active'";
$stmt = $conn->prepare($earningsQuery);
$stmt->bind_param("i", $userId);
$stmt->execute();
$earningsResult = $stmt->get_result();
$totalEarnings = $earningsResult->fetch_assoc()['total_earnings'] ?? 0;
$stmt->close();

// Fetch referral list
$referralListQuery = "SELECT u.username, u.email, r.bonus_amount, r.created_at, r.status
                      FROM referrals r
                      JOIN users u ON r.referred_id = u.id
                      WHERE r.referrer_id = ?
                      ORDER BY r.created_at DESC";
$stmt = $conn->prepare($referralListQuery);
$stmt->bind_param("i", $userId);
$stmt->execute();
$referralList = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Referral Program</title>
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
        
        .card-description {
            font-size: 0.9rem;
            color: #777;
        }
        
        .referral-section {
            margin-top: 2rem;
            text-align: center;
        }
        
        .referral-section h2 {
            font-size: 1.5rem;
            margin-bottom: 1rem;
            color: var(--accent-color);
        }
        
        .referral-link {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-bottom: 2rem;
        }
        
        .referral-link input {
            width: 70%;
            padding: 0.75rem;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 1rem;
            margin-right: 0.5rem;
        }
        
        .referral-link button {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 6px;
            background-color: var(--primary-color);
            color: white;
            font-size: 1rem;
            cursor: pointer;
            transition: background 0.3s;
        }
        
        .referral-link button:hover {
            background-color: var(--secondary-color);
        }
        
        .referral-list {
            background-color: var(--bg-white);
            border-radius: 10px;
            box-shadow: var(--shadow);
            padding: 1.5rem;
            margin-top: 2rem;
        }
        
        .referral-list h3 {
            font-size: 1.25rem;
            margin-bottom: 1rem;
            color: var(--accent-color);
        }
        
        .referral-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .referral-table th,
        .referral-table td {
            padding: 0.75rem;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        
        .referral-table th {
            background-color: #f8f9fa;
            font-weight: 600;
        }
        
        .status-active {
            color: #28a745;
            font-weight: 600;
        }
        
        .status-inactive {
            color: #dc3545;
            font-weight: 600;
        }
        
        .status-pending {
            color: #ffc107;
            font-weight: 600;
        }
        
        /* Responsive Styles */
        @media (max-width: 1200px) {
            .cards-container {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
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
            .cards-container {
                grid-template-columns: 1fr;
            }
            
            .referral-link {
                flex-direction: column;
            }
            
            .referral-link input {
                width: 100%;
                margin-right: 0;
                margin-bottom: 0.5rem;
            }
            
            .referral-link button {
                width: 100%;
            }
            
            .referral-table {
                display: block;
                overflow-x: auto;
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
                <h2 class="header-title">Referral Program</h2>
                <div class="header-actions">
                    <button class="notification-btn">
                        <i class="fas fa-bell"></i>
                        <span class="notification-badge">3</span>
                    </button>
                </div>
            </header>
            
            <div class="content">
                <h1 class="dashboard-title">Referral Program</h1>
                
                <div class="referral-section">
                    <h2>Your Unique Referral Link</h2>
                    <div class="referral-link">
                        <input type="text" id="referral-link" value="<?php echo htmlspecialchars($referralLink); ?>" readonly>
                        <button onclick="copyReferralLink()">Copy Link</button>
                    </div>

                    <div class="cards-container">
                        <div class="card">
                            <div class="card-icon">
                                <i class="fas fa-user-check"></i>
                            </div>
                            <h3 class="card-title">Active Referrals</h3>
                            <div class="card-value"><?php echo $activeReferrals; ?></div>
                            <p class="card-description">Currently active referrals</p>
                        </div>

                        <div class="card">
                            <div class="card-icon">
                                <i class="fas fa-user-times"></i>
                            </div>
                            <h3 class="card-title">Inactive Referrals</h3>
                            <div class="card-value"><?php echo $inactiveReferrals; ?></div>
                            <p class="card-description">Inactive or expired referrals</p>
                        </div>

                        <div class="card">
                            <div class="card-icon">
                                <i class="fas fa-clock"></i>
                            </div>
                            <h3 class="card-title">Pending Referrals</h3>
                            <div class="card-value"><?php echo $pendingReferrals; ?></div>
                            <p class="card-description">Referrals awaiting activation</p>
                        </div>

                        <div class="card">
                            <div class="card-icon">
                                <i class="fas fa-money-bill-wave"></i>
                            </div>
                            <h3 class="card-title">Total Earnings</h3>
                            <div class="card-value">Ksh <?php echo number_format($totalEarnings, 2); ?></div>
                            <p class="card-description">From referral bonuses</p>
                        </div>
                    </div>

                    <?php if (!empty($referralList)): ?>
                    <div class="referral-list">
                        <h3>Your Referrals</h3>
                        <table class="referral-table">
                            <thead>
                                <tr>
                                    <th>Username</th>
                                    <th>Email</th>
                                    <th>Bonus Amount</th>
                                    <th>Join Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($referralList as $referral): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($referral['username'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($referral['email'] ?? 'N/A'); ?></td>
                                    <td>Ksh <?php echo number_format($referral['bonus_amount'] ?? 0, 2); ?></td>
                                    <td><?php echo date('M j, Y', strtotime($referral['created_at'] ?? '')); ?></td>
                                    <td>
                                        <span class="status-<?php echo htmlspecialchars($referral['status'] ?? 'pending'); ?>">
                                            <?php echo ucfirst($referral['status'] ?? 'pending'); ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="referral-list">
                        <h3>Your Referrals</h3>
                        <p>You haven't referred anyone yet. Share your link to start earning!</p>
                    </div>
                    <?php endif; ?>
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
        
        // Copy referral link function
        function copyReferralLink() {
            const referralLinkInput = document.getElementById('referral-link');
            referralLinkInput.select();
            referralLinkInput.setSelectionRange(0, 99999);
            document.execCommand('copy');
            alert('Referral link copied to clipboard!');
        }
        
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