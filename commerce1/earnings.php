<?php
session_start();
require_once 'db.php';
check_auth();

$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT username FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Map item names to daily returns and periods
$item_returns = [
    "Item 1" => ["daily" => 30, "days" => 30],
    "Item 2" => ["daily" => 50, "days" => 40],
    "Item 3" => ["daily" => 70, "days" => 50],
    "Item 4" => ["daily" => 100, "days" => 60],
    "LEVEL 5" => ["daily" => 200, "days" => 90],
    "Item 6" => ["daily" => 350, "days" => 90],
    "Item 7" => ["daily" => 500, "days" => 120],
];

// Fetch all purchased item names for this user
$purchasedItems = [];
$purchasesRes = $conn->query("SELECT item_name FROM purchases WHERE user_id = $user_id");
while ($row = $purchasesRes->fetch_assoc()) {
    $purchasedItems[] = $row['item_name'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['item_price'], $_POST['item_name'])) {
    $item_price = (float)$_POST['item_price'];
    $item_name = $_POST['item_name'];

    // Check wallet balance
    $stmt = $conn->prepare("SELECT balance FROM wallet WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $wallet = $result->fetch_assoc();

    if (!$wallet || $wallet['balance'] < $item_price) {
        $_SESSION['error'] = "Insufficient balance to purchase this item.";
        header("Location: earnings.php");
        exit();
    }

    // Get daily return and period
    $daily_return = isset($item_returns[$item_name]) ? $item_returns[$item_name]['daily'] : 0;
    $days_total = isset($item_returns[$item_name]) ? $item_returns[$item_name]['days'] : 0;

    if ($daily_return == 0 || $days_total == 0) {
        $_SESSION['error'] = "Invalid item selected.";
        header("Location: earnings.php");
        exit();
    }

    // Prevent duplicate purchase
    if (in_array($item_name, $purchasedItems)) {
        $_SESSION['error'] = "You have already purchased this item.";
        header("Location: earnings.php");
        exit();
    }

    // Start transaction
    $conn->begin_transaction();

    try {
        // Deduct from wallet
        $stmt = $conn->prepare("UPDATE wallet SET balance = balance - ? WHERE user_id = ?");
        $stmt->bind_param("di", $item_price, $user_id);
        $stmt->execute();

        // Record transaction
        $type = "item_purchase";
        $reference = "ITM-" . uniqid();
        $stmt = $conn->prepare("INSERT INTO transactions (user_id, type, amount, reference_id) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isds", $user_id, $type, $item_price, $reference);
        $stmt->execute();

        // Record the purchase in purchases table
        $stmt = $conn->prepare("INSERT INTO purchases (user_id, item_name, amount, daily_return, days_total, purchased_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param("isdii", $user_id, $item_name, $item_price, $daily_return, $days_total);
        $stmt->execute();

        
        // Also add to earnings_active for daily returns (for cron job)
        $start_date = date('Y-m-d H:i:s');
        $end_date = date('Y-m-d H:i:s', strtotime("+$days_total days"));
        $status = 'active';

        $stmt = $conn->prepare("INSERT INTO earnings_active (user_id, item_name, daily_amount, start_date, end_date, status, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param("isdsss", $user_id, $item_name, $daily_return, $start_date, $end_date, $status);
        $stmt->execute();

        $conn->commit();
        $_SESSION['success'] = "Item purchased successfully!";
        header("Location: earnings.php");
        exit();
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error'] = "An error occurred during purchase: " . $e->getMessage();
        header("Location: earnings.php");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Investment Plans - Grow Your Earnings</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        :root {
            /* Investment color palette */
            --primary-color: #2D5BFF; /* Trustworthy blue */
            --secondary-color: #4A90E2; /* Friendly blue */
            --success-color: #00C853; /* Success green */
            --growth-color: #4CAF50; /* Growth green */
            --premium-color: #9C27B0; /* Premium purple */
            --elite-color: #FF9800; /* Elite orange */
            --text-color: #2C3E50; /* Dark blue-gray for text */
            --text-light: #FFFFFF;
            --bg-light: #F8FAFD; /* Very light blue background */
            --bg-white: #FFFFFF;
            --border-color: #E6E9F0;
            --card-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            --sidebar-width: 250px;
            --header-height: 70px;
            --transition: all 0.3s ease;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #F8FAFD 0%, #E6E9F0 100%);
            color: var(--text-color);
            min-height: 100vh;
            line-height: 1.6;
        }

        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar Styles */
        .sidebar {
            width: var(--sidebar-width);
            background: linear-gradient(180deg, var(--primary-color) 0%, #1A3FC7 100%);
            color: var(--text-light);
            padding: 1.5rem;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            transition: var(--transition);
            z-index: 100;
            left: 0;
            top: 0;
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
        }

        .sidebar-header {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
        }

        .user-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background-color: var(--bg-white);
            overflow: hidden;
            margin-bottom: 1rem;
            border: 3px solid rgba(255, 255, 255, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary-color);
            font-size: 2rem;
        }

        .user-name {
            font-weight: 600;
            font-size: 1.1rem;
            margin-bottom: 0.25rem;
            text-align: center;
        }

        .user-status {
            font-size: 0.8rem;
            opacity: 0.9;
            background: rgba(255, 255, 255, 0.2);
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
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
            border-radius: 8px;
            text-decoration: none;
            color: var(--text-light);
            transition: var(--transition);
        }

        .menu-link:hover, .menu-link.active {
            background-color: rgba(255, 255, 255, 0.15);
            transform: translateX(5px);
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
            border-top: 1px solid rgba(255, 255, 255, 0.2);
            padding-top: 1rem;
        }

        .logout-link {
            color: rgba(255, 255, 255, 0.9);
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
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.08);
            padding: 0 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 99;
        }

        .toggle-sidebar {
            position: fixed;
            top: 1rem;
            left: 1rem;
            z-index: 2001;
            background: var(--primary-color);
            color: var(--text-light);
            border: none;
            border-radius: 8px;
            padding: 0.6rem 0.9rem;
            font-size: 1.5rem;
            box-shadow: 0 4px 12px rgba(45, 91, 255, 0.25);
            display: none;
            transition: var(--transition);
        }

        .toggle-sidebar:hover {
            background: #1A3FC7;
            transform: scale(1.05);
        }

        @media (max-width: 992px) {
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
            .main-content {
                margin-left: 0;
            }
        }

        .header-title {
            font-weight: 700;
            font-size: 1.5rem;
            color: var(--primary-color);
        }

        .header-actions {
            display: flex;
            align-items: center;
        }

        .notification-btn {
            background: none;
            border: none;
            color: var(--text-color);
            font-size: 1.2rem;
            margin-right: 1rem;
            cursor: pointer;
            position: relative;
            transition: var(--transition);
        }

        .notification-btn:hover {
            color: var(--primary-color);
        }

        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background-color: #FF3B30;
            color: white;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            font-size: 0.7rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }

        .content {
            padding: 2rem;
        }

        .dashboard-title {
            margin-bottom: 1.5rem;
            font-weight: 700;
            color: var(--text-color);
            font-size: 2rem;
            text-align: center;
        }

        .page-description {
            text-align: center;
            margin-bottom: 2.5rem;
            color: #718096;
            max-width: 800px;
            margin-left: auto;
            margin-right: auto;
            font-size: 1.1rem;
        }

        /* Messages */
        .success-message {
            background-color: rgba(0, 200, 83, 0.1);
            color: var(--success-color);
            padding: 1rem;
            border-radius: 8px;
            margin: 1rem 0;
            border: 1px solid rgba(0, 200, 83, 0.2);
            text-align: center;
            font-weight: 600;
        }

        .error-message {
            background-color: rgba(255, 59, 48, 0.1);
            color: #FF3B30;
            padding: 1rem;
            border-radius: 8px;
            margin: 1rem 0;
            border: 1px solid rgba(255, 59, 48, 0.2);
            text-align: center;
            font-weight: 600;
        }

        /* Investment Plans */
        .items-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .item-card {
            background: var(--bg-white);
            border-radius: 16px;
            box-shadow: var(--card-shadow);
            padding: 2rem;
            transition: var(--transition);
            text-align: center;
            position: relative;
            overflow: hidden;
            border-top: 5px solid;
        }

        .item-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        }

        /* Different colors for different levels */
        .item-card:nth-child(1) { border-color: var(--growth-color); }
        .item-card:nth-child(2) { border-color: var(--success-color); }
        .item-card:nth-child(3) { border-color: var(--primary-color); }
        .item-card:nth-child(4) { border-color: var(--secondary-color); }
        .item-card:nth-child(5) { border-color: var(--premium-color); }
        .item-card:nth-child(6) { border-color: var(--elite-color); }
        .item-card:nth-child(7) { border-color: #F44336; }

        .item-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, 
                var(--growth-color), 
                var(--success-color), 
                var(--primary-color), 
                var(--premium-color), 
                var(--elite-color));
            opacity: 0;
            transition: var(--transition);
        }

        .item-card:hover::before {
            opacity: 1;
        }

        .item-image {
            width: 80px;
            height: 80px;
            object-fit: contain;
            margin: 0 auto 1.5rem;
            border-radius: 50%;
            padding: 10px;
            background: #F8FAFD;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }

        .item-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            color: var(--text-color);
        }

        .item-description {
            font-size: 1.1rem;
            color: #718096;
            margin-bottom: 1rem;
            font-weight: 600;
        }

        .item-price {
            font-size: 1.8rem;
            font-weight: 800;
            margin-bottom: 1.5rem;
            color: var(--primary-color);
        }

        .item-return-period {
            background: #F8FAFD;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1.5rem;
            font-size: 1rem;
        }

        .return-highlight {
            color: var(--success-color);
            font-weight: 700;
            font-size: 1.2rem;
        }

        .purchase-form {
            margin-top: 1rem;
        }

        .purchase-button {
            background: linear-gradient(135deg, var(--primary-color) 0%, #1A3FC7 100%);
            color: white;
            border: none;
            padding: 1rem 2rem;
            border-radius: 50px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .purchase-button:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(45, 91, 255, 0.3);
        }

        .purchase-button:active {
            transform: translateY(0);
        }

        .purchase-button:disabled {
            background: linear-gradient(135deg, #4CAF50 0%, #2E7D32 100%);
            cursor: not-allowed;
        }

        .purchase-button:disabled:hover {
            transform: none;
            box-shadow: none;
        }

        /* Badge for purchased items */
        .purchased-badge {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: linear-gradient(135deg, #4CAF50 0%, #2E7D32 100%);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            box-shadow: 0 4px 12px rgba(76, 175, 80, 0.3);
        }

        /* Responsive Styles */
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s;
                width: 80vw;
                max-width: 320px;
                min-width: 0;
            }
            .sidebar.active {
                transform: translateX(0);
            }
            .toggle-sidebar {
                display: block;
            }
            .main-content {
                margin-left: 0;
            }
            .header {
                padding: 0 1.5rem;
            }
            .content {
                padding: 1.5rem;
            }
        }

        @media (max-width: 768px) {
            .items-container {
                grid-template-columns: 1fr;
            }
            .header {
                padding: 0 1rem;
            }
            .content {
                padding: 1rem;
            }
            .dashboard-title {
                font-size: 1.8rem;
            }
            .item-card {
                padding: 1.5rem;
            }
        }

        @media (max-width: 480px) {
            .header {
                flex-direction: column;
                height: auto;
                padding: 1rem;
                gap: 0.5rem;
            }
            .header-title {
                margin: 0.5rem 0;
                font-size: 1.3rem;
            }
            .content {
                padding: 1rem 0.5rem;
            }
            .item-card {
                padding: 1.2rem;
            }
            .dashboard-title {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <button class="toggle-sidebar" id="toggle-sidebar" aria-label="Open sidebar">
        <i class="fas fa-bars"></i>
    </button>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <?php include 'sidebar.php'; ?>
        
        <!-- Main Content -->
        <main class="main-content" id="main-content">
            <header class="header">
                <h2 class="header-title">Investment Plans</h2>
                <div class="header-actions">
                    <button class="notification-btn">
                        <i class="fas fa-bell"></i>
                        <span class="notification-badge">3</span>
                    </button>
                </div>
            </header>
            
            <div class="content">
                <h1 class="dashboard-title">Grow Your Earnings</h1>
                <p class="page-description">
                    Invest in our carefully designed plans to generate daily returns. Higher investments yield higher daily returns over longer periods.
                </p>

                <?php
                if (isset($_SESSION['success'])) {
                    echo "<div class='success-message'><i class='fas fa-check-circle'></i> " . $_SESSION['success'] . "</div>";
                    unset($_SESSION['success']);
                }
                if (isset($_SESSION['error'])) {
                    echo "<div class='error-message'><i class='fas fa-exclamation-circle'></i> " . $_SESSION['error'] . "</div>";
                    unset($_SESSION['error']);
                }
                ?>

                <div class="items-container">
                    <!-- Level 1 -->
                    <div class="item-card">
                        <?php if (in_array("Item 1", $purchasedItems)): ?>
                            <div class="purchased-badge">Purchased</div>
                        <?php endif; ?>
                        <img src="miner.webp" alt="Level 1" class="item-image">
                        <h3 class="item-title">LEVEL 1</h3>
                        <p class="item-description">Starter Investment</p>
                        <div class="item-price">KES 300</div>
                        <div class="item-return-period">
                            <p><span class="return-highlight">KSH 30</span> Daily Returns</p>
                            <p>Return Period: <strong>30 days</strong></p>
                            <p>Total Return: <strong>KES 900</strong></p>
                        </div>
                        <?php if (in_array("Item 1", $purchasedItems)): ?>
                            <button class="purchase-button" disabled>
                                <i class="fas fa-check"></i> Already Purchased
                            </button>
                        <?php else: ?>
                            <form action="earnings.php" method="POST" class="purchase-form">
                                <input type="hidden" name="item_price" value="300">
                                <input type="hidden" name="item_name" value="Item 1">
                                <button type="submit" class="purchase-button">
                                    <i class="fas fa-shopping-cart"></i> Invest Now
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>

                    <!-- Level 2 -->
                    <div class="item-card">
                        <?php if (in_array("Item 2", $purchasedItems)): ?>
                            <div class="purchased-badge">Purchased</div>
                        <?php endif; ?>
                        <img src="miner 2.jpg" alt="Level 2" class="item-image">
                        <h3 class="item-title">LEVEL 2</h3>
                        <p class="item-description">Basic Investment</p>
                        <div class="item-price">KES 500</div>
                        <div class="item-return-period">
                            <p><span class="return-highlight">KSH 50</span> Daily Returns</p>
                            <p>Return Period: <strong>40 days</strong></p>
                            <p>Total Return: <strong>KES 2,000</strong></p>
                        </div>
                        <?php if (in_array("Item 2", $purchasedItems)): ?>
                            <button class="purchase-button" disabled>
                                <i class="fas fa-check"></i> Already Purchased
                            </button>
                        <?php else: ?>
                            <form action="earnings.php" method="POST" class="purchase-form">
                                <input type="hidden" name="item_price" value="500">
                                <input type="hidden" name="item_name" value="Item 2">
                                <button type="submit" class="purchase-button">
                                    <i class="fas fa-shopping-cart"></i> Invest Now
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>

                    <!-- Level 3 -->
                    <div class="item-card">
                        <?php if (in_array("Item 3", $purchasedItems)): ?>
                            <div class="purchased-badge">Purchased</div>
                        <?php endif; ?>
                        <img src="miner 3.jpeg" alt="Level 3" class="item-image">
                        <h3 class="item-title">LEVEL 3</h3>
                        <p class="item-description">Standard Investment</p>
                        <div class="item-price">KES 700</div>
                        <div class="item-return-period">
                            <p><span class="return-highlight">KSH 70</span> Daily Returns</p>
                            <p>Return Period: <strong>50 days</strong></p>
                            <p>Total Return: <strong>KES 3,500</strong></p>
                        </div>
                        <?php if (in_array("Item 3", $purchasedItems)): ?>
                            <button class="purchase-button" disabled>
                                <i class="fas fa-check"></i> Already Purchased
                            </button>
                        <?php else: ?>
                            <form action="earnings.php" method="POST" class="purchase-form">
                                <input type="hidden" name="item_price" value="700">
                                <input type="hidden" name="item_name" value="Item 3">
                                <button type="submit" class="purchase-button">
                                    <i class="fas fa-shopping-cart"></i> Invest Now
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>

                    <!-- Level 4 -->
                    <div class="item-card">
                        <?php if (in_array("Item 4", $purchasedItems)): ?>
                            <div class="purchased-badge">Purchased</div>
                        <?php endif; ?>
                        <img src="miner.webp" alt="Level 4" class="item-image">
                        <h3 class="item-title">LEVEL 4</h3>
                        <p class="item-description">Advanced Investment</p>
                        <div class="item-price">KES 1,000</div>
                        <div class="item-return-period">
                            <p><span class="return-highlight">KSH 100</span> Daily Returns</p>
                            <p>Return Period: <strong>60 days</strong></p>
                            <p>Total Return: <strong>KES 6,000</strong></p>
                        </div>
                        <?php if (in_array("Item 4", $purchasedItems)): ?>
                            <button class="purchase-button" disabled>
                                <i class="fas fa-check"></i> Already Purchased
                            </button>
                        <?php else: ?>
                            <form action="earnings.php" method="POST" class="purchase-form">
                                <input type="hidden" name="item_price" value="1000">
                                <input type="hidden" name="item_name" value="Item 4">
                                <button type="submit" class="purchase-button">
                                    <i class="fas fa-shopping-cart"></i> Invest Now
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>

                    <!-- Level 5 -->
                    <div class="item-card">
                        <?php if (in_array("LEVEL 5", $purchasedItems)): ?>
                            <div class="purchased-badge">Purchased</div>
                        <?php endif; ?>
                        <img src="miner 3.jpeg" alt="Level 5" class="item-image">
                        <h3 class="item-title">LEVEL 5</h3>
                        <p class="item-description">Premium Investment</p>
                        <div class="item-price">KES 2,000</div>
                        <div class="item-return-period">
                            <p><span class="return-highlight">KSH 200</span> Daily Returns</p>
                            <p>Return Period: <strong>90 days</strong></p>
                            <p>Total Return: <strong>KES 18,000</strong></p>
                        </div>
                        <?php if (in_array("LEVEL 5", $purchasedItems)): ?>
                            <button class="purchase-button" disabled>
                                <i class="fas fa-check"></i> Already Purchased
                            </button>
                        <?php else: ?>
                            <form action="earnings.php" method="POST" class="purchase-form">
                                <input type="hidden" name="item_price" value="2000">
                                <input type="hidden" name="item_name" value="LEVEL 5">
                                <button type="submit" class="purchase-button">
                                    <i class="fas fa-shopping-cart"></i> Invest Now
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>

                    <!-- Level 6 -->
                    <div class="item-card">
                        <?php if (in_array("Item 6", $purchasedItems)): ?>
                            <div class="purchased-badge">Purchased</div>
                        <?php endif; ?>
                        <img src="miner 2.jpg" alt="Level 6" class="item-image">
                        <h3 class="item-title">LEVEL 6</h3>
                        <p class="item-description">Professional Investment</p>
                        <div class="item-price">KES 3,500</div>
                        <div class="item-return-period">
                            <p><span class="return-highlight">KSH 350</span> Daily Returns</p>
                            <p>Return Period: <strong>90 days</strong></p>
                            <p>Total Return: <strong>KES 31,500</strong></p>
                        </div>
                        <?php if (in_array("Item 6", $purchasedItems)): ?>
                            <button class="purchase-button" disabled>
                                <i class="fas fa-check"></i> Already Purchased
                            </button>
                        <?php else: ?>
                            <form action="earnings.php" method="POST" class="purchase-form">
                                <input type="hidden" name="item_price" value="3500">
                                <input type="hidden" name="item_name" value="Item 6">
                                <button type="submit" class="purchase-button">
                                    <i class="fas fa-shopping-cart"></i> Invest Now
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>

                    <!-- Level 7 -->
                    <div class="item-card">
                        <?php if (in_array("Item 7", $purchasedItems)): ?>
                            <div class="purchased-badge">Purchased</div>
                        <?php endif; ?>
                        <img src="miner 3.jpeg" alt="Level 7" class="item-image">
                        <h3 class="item-title">LEVEL 7</h3>
                        <p class="item-description">Elite Investment</p>
                        <div class="item-price">KES 5,000</div>
                        <div class="item-return-period">
                            <p><span class="return-highlight">KSH 500</span> Daily Returns</p>
                            <p>Return Period: <strong>120 days</strong></p>
                            <p>Total Return: <strong>KES 60,000</strong></p>
                        </div>
                        <?php if (in_array("Item 7", $purchasedItems)): ?>
                            <button class="purchase-button" disabled>
                                <i class="fas fa-check"></i> Already Purchased
                            </button>
                        <?php else: ?>
                            <form action="earnings.php" method="POST" class="purchase-form">
                                <input type="hidden" name="item_price" value="5000">
                                <input type="hidden" name="item_name" value="Item 7">
                                <button type="submit" class="purchase-button">
                                    <i class="fas fa-shopping-cart"></i> Invest Now
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script>
        // Toggle sidebar
        document.addEventListener('DOMContentLoaded', function() {
            const toggleSidebar = document.getElementById('toggle-sidebar');
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('main-content');

            if (toggleSidebar && sidebar) {
                toggleSidebar.addEventListener('click', function(e) {
                    e.stopPropagation();
                    sidebar.classList.toggle('active');
                });
            }

            // Close sidebar when clicking outside on mobile
            document.addEventListener('click', function(e) {
                if (window.innerWidth <= 992 && sidebar && sidebar.classList.contains('active')) {
                    if (!sidebar.contains(e.target) && !toggleSidebar.contains(e.target)) {
                        sidebar.classList.remove('active');
                    }
                }
            });

            // Hide sidebar on resize to desktop
            window.addEventListener('resize', () => {
                if (window.innerWidth >= 992 && sidebar) {
                    sidebar.classList.remove('active');
                }
            });

            // Add confirmation before purchase
            document.querySelectorAll('.purchase-form').forEach(form => {
                form.addEventListener('submit', function(e) {
                    const itemName = this.querySelector('input[name="item_name"]').value;
                    const itemPrice = this.querySelector('input[name="item_price"]').value;
                    
                    if (!confirm(`Are you sure you want to invest KES ${itemPrice} in ${itemName}?`)) {
                        e.preventDefault();
                    }
                });
            });
        });
    </script>
</body>
</html>