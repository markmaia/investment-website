<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Use the shared database connection
require_once 'db.php';

$user_id = $_SESSION['user_id'];

// Fetch user info including current_package_id
$stmt = $conn->prepare("SELECT username, wallet_balance, current_package_id FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Fetch current package name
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

// Fetch referrals count
$referrals = 0;
$refStmt = $conn->prepare("SELECT COUNT(*) as total FROM referrals WHERE referrer_id = ?");
$refStmt->bind_param("i", $user_id);
$refStmt->execute();
$refResult = $refStmt->get_result()->fetch_assoc();
if ($refResult) {
    $referrals = $refResult['total'];
}
$stmt->close();
$refStmt->close();
$conn->close();
?>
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
            <a href="dashboard.php" class="menu-link<?php if(basename($_SERVER['PHP_SELF']) == 'dashboard.php') echo ' active'; ?>">
                <span class="menu-icon"><i class="fas fa-th-large"></i></span>
                <span class="menu-text">My Dashboard</span>
            </a>
        </li>
         <li class="menu-item">
            <a href="earnings.php" class="menu-link<?php if(basename($_SERVER['PHP_SELF']) == 'activate-earnings.php') echo ' active'; ?>">
                <span class="menu-icon"><i class="fas fa-dollar-sign"></i></span>
                <span class="menu-text">Activate Earnings</span>
            </a>
        <li class="menu-item">
            <a href="packages.php" class="menu-link<?php if(basename($_SERVER['PHP_SELF']) == 'packages.php') echo ' active'; ?>">
                <span class="menu-icon"><i class="fas fa-box"></i></span>
                <span class="menu-text">Packages</span>
            </a>
        </li>
        <li class="menu-item">
            <a href="spin.php" class="menu-link<?php if(basename($_SERVER['PHP_SELF']) == 'spin.php') echo ' active'; ?>">
                <span class="menu-icon"><i class="fas fa-dharmachakra"></i></span>
                <span class="menu-text">Spin the Wheel</span>
            </a>
        </li>
        <li class="menu-item">
            <a href="tasks.php" class="menu-link<?php if(basename($_SERVER['PHP_SELF']) == 'tasks.php') echo ' active'; ?>">
                <span class="menu-icon"><i class="fas fa-ad"></i></span>
                <span class="menu-text">Daily task</span>
            </a>
        </li>
        <li class="menu-item">
            <a href="referal.php" class="menu-link<?php if(basename($_SERVER['PHP_SELF']) == 'referal.php') echo ' active'; ?>">
                <span class="menu-icon"><i class="fas fa-tasks"></i></span>
                <span class="menu-text">Referrals</span>
            </a>
        </li>
        <li class="menu-item">
            <a href="wallet.php" class="menu-link<?php if(basename($_SERVER['PHP_SELF']) == 'wallet.php') echo ' active'; ?>">
                <span class="menu-icon"><i class="fas fa-wallet"></i></span>
                <span class="menu-text">Wallet</span>
            </a>
        </li>
        <li class="menu-item">
            <a href="profile.php" class="menu-link<?php if(basename($_SERVER['PHP_SELF']) == 'profile.php') echo ' active'; ?>">
                <span class="menu-icon"><i class="fas fa-user-circle"></i></span>
                <span class="menu-text">Profile</span>
            </a>
        </li>
       
        </li>
        <li class="menu-item logout-item">
            <a href="index.php" class="menu-link logout-link">
                <span class="menu-icon"><i class="fas fa-sign-out-alt"></i></span>
                <span class="menu-text">Logout</span>
            </a>
        </li>
    </ul>
</aside>