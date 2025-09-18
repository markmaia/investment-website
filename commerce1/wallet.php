<?php
require_once 'db.php';
check_auth();

// Get user's wallet information
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT w.*, u.username 
                       FROM wallet w 
                       JOIN users u ON w.user_id = u.id 
                       WHERE w.user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$wallet = $stmt->get_result()->fetch_assoc();

if (!$wallet) {
    // Create wallet record for user if it doesn't exist
    $stmt = $conn->prepare("INSERT INTO wallet (user_id, balance, deposit) VALUES (?, 0.00, 0.00)");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    
    // Fetch the newly created wallet
    $stmt = $conn->prepare("SELECT w.*, u.username 
                           FROM wallet w 
                           JOIN users u ON w.user_id = u.id 
                           WHERE w.user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $wallet = $stmt->get_result()->fetch_assoc();
}

// Get user's transactions
$stmt = $conn->prepare("SELECT * FROM transactions 
                       WHERE user_id = ? 
                       ORDER BY created_at DESC 
                       LIMIT 10");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$transactions = $stmt->get_result();

// Calculate totals - FIXED: Changed 'earning' to 'daily_earnings'
$stmt = $conn->prepare("SELECT 
                        SUM(CASE WHEN type = 'deposit' THEN amount ELSE 0 END) as total_deposits,
                        SUM(CASE WHEN type = 'withdrawal' THEN amount ELSE 0 END) as total_withdrawals,
                        SUM(CASE WHEN type = 'daily_earnings' THEN amount ELSE 0 END) as total_earnings
                       FROM transactions 
                       WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$totals = $stmt->get_result()->fetch_assoc();
$totals = [
    'total_deposits' => $totals['total_deposits'] ?? 0.00,
    'total_withdrawals' => $totals['total_withdrawals'] ?? 0.00,
    'total_earnings' => $totals['total_earnings'] ?? 0.00
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Wallet - Financial Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        :root {
            /* Financial color palette */
            --primary-color: #2D5BFF; /* Trustworthy blue */
            --secondary-color: #4A90E2; /* Friendly blue */
            --accent-color: #00C853; /* Success green */
            --warning-color: #FF9500; /* Warning orange */
            --danger-color: #FF3B30; /* Danger red */
            --text-color: #2C3E50; /* Dark blue-gray for text */
            --text-light: #FFFFFF;
            --bg-light: #F8FAFD; /* Very light blue background */
            --bg-white: #FFFFFF;
            --border-color: #E6E9F0;
            --card-shadow: 0 10px 30px rgba(45, 91, 255, 0.1);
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
            background-color: var(--danger-color);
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
        }

        .wallet-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            background: var(--bg-white);
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: var(--card-shadow);
        }

        .wallet-balance {
            text-align: center;
        }

        .balance-label {
            font-size: 1rem;
            color: #718096;
            margin-bottom: 0.5rem;
        }

        .balance-amount {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary-color);
            margin: 0;
        }

        .balance-subtext {
            color: #718096;
            font-size: 0.9rem;
        }

        .cards-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2.5rem;
            margin-top: 2.5rem;
        }

        .card {
            background-color: var(--bg-white);
            border-radius: 12px;
            box-shadow: var(--card-shadow);
            padding: 1.5rem;
            transition: var(--transition);
            text-align: center;
            border-top: 4px solid;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(45, 91, 255, 0.15);
        }

        .card.deposits {
            border-color: var(--primary-color);
        }

        .card.balance {
            border-color: var(--accent-color);
        }

        .card.earnings {
            border-color: var(--warning-color);
        }

        .card-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            margin: 0 auto 1rem;
        }

        .card.deposits .card-icon {
            background-color: rgba(45, 91, 255, 0.1);
            color: var(--primary-color);
        }

        .card.balance .card-icon {
            background-color: rgba(0, 200, 83, 0.1);
            color: var(--accent-color);
        }

        .card.earnings .card-icon {
            background-color: rgba(255, 149, 0, 0.1);
            color: var(--warning-color);
        }

        .card-title {
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: #718096;
        }

        .card-value {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .card.deposits .card-value {
            color: var(--primary-color);
        }

        .card.balance .card-value {
            color: var(--accent-color);
        }

        .card.earnings .card-value {
            color: var(--warning-color);
        }

        .card-description {
            font-size: 0.9rem;
            color: #A0AEC0;
        }

        .buttons-container {
            display: flex;
            justify-content: center;
            gap: 1rem;
            margin-bottom: 2.5rem;
            flex-wrap: wrap;
        }

        .action-button {
            padding: 1rem 2rem;
            border: none;
            border-radius: 50px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .action-button.deposit {
            background: linear-gradient(135deg, var(--primary-color) 0%, #1A3FC7 100%);
            color: white;
        }

        .action-button.withdraw {
            background: linear-gradient(135deg, var(--accent-color) 0%, #00A845 100%);
            color: white;
        }

        .action-button:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
        }

        .action-button:active {
            transform: translateY(0);
        }

        .transactions-section {
            background: var(--bg-white);
            border-radius: 12px;
            box-shadow: var(--card-shadow);
            padding: 1.5rem;
            overflow: hidden;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--border-color);
        }

        .section-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--text-color);
        }

        .view-all {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .view-all:hover {
            text-decoration: underline;
        }

        .transactions-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.95rem;
        }

        .transactions-table th {
            text-align: left;
            padding: 1rem;
            color: #718096;
            font-weight: 600;
            border-bottom: 1px solid var(--border-color);
        }

        .transactions-table td {
            padding: 1rem;
            border-bottom: 1px solid var(--border-color);
        }

        .transactions-table tr:last-child td {
            border-bottom: none;
        }

        .transactions-table tr:hover {
            background-color: #F8FAFD;
        }

        .transaction-type {
            display: inline-block;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .type-deposit {
            background-color: rgba(0, 200, 83, 0.1);
            color: var(--accent-color);
        }

        .type-withdrawal {
            background-color: rgba(255, 149, 0, 0.1);
            color: var(--warning-color);
        }

        .type-daily_earnings {
            background-color: rgba(45, 91, 255, 0.1);
            color: var(--primary-color);
        }

        .transaction-amount {
            font-weight: 600;
        }

        .transaction-date {
            color: #718096;
        }

        .transaction-ref {
            font-family: monospace;
            color: #4A5568;
        }

        /* Deposit Container */
        .deposit-container {
            background: var(--bg-white);
            border-radius: 16px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
            padding: 2.5rem;
            max-width: 500px;
            width: 90vw;
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: 2000;
            display: none;
        }

        .deposit-container.active {
            display: block;
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translate(-50%, -48%); }
            to { opacity: 1; transform: translate(-50%, -50%); }
        }

        .close-btn {
            position: absolute;
            top: 1.2rem;
            right: 1.2rem;
            background: transparent;
            border: none;
            font-size: 1.8rem;
            cursor: pointer;
            color: #A0AEC0;
            transition: var(--transition);
        }

        .close-btn:hover {
            color: var(--danger-color);
            transform: rotate(90deg);
        }

        .deposit-title {
            text-align: center;
            margin-bottom: 2rem;
            color: var(--text-color);
            font-size: 1.5rem;
            font-weight: 700;
        }

        .paybill-info {
            background: #F8FAFD;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .paybill-info p {
            margin-bottom: 0.8rem;
            display: flex;
            justify-content: space-between;
        }

        .paybill-info strong {
            color: var(--primary-color);
            font-size: 1.1rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--text-color);
        }

        .form-input {
            width: 100%;
            padding: 1rem;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            font-size: 1rem;
            transition: var(--transition);
        }

        .form-input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(45, 91, 255, 0.1);
        }

        .btn {
            display: block;
            width: 100%;
            padding: 1rem;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, #1A3FC7 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(45, 91, 255, 0.3);
        }

        .btn-secondary {
            background: #F1F4F8;
            color: var(--text-color);
            margin-top: 1rem;
            display: none;
        }

        .btn-secondary:hover {
            background: #E6E9F0;
        }

        .status-message {
            padding: 1rem;
            border-radius: 8px;
            margin-top: 1rem;
            text-align: center;
            font-weight: 600;
        }

        .status-success {
            background-color: rgba(0, 200, 83, 0.1);
            color: var(--accent-color);
            border: 1px solid rgba(0, 200, 83, 0.2);
        }

        .status-error {
            background-color: rgba(255, 59, 48, 0.1);
            color: var(--danger-color);
            border: 1px solid rgba(255, 59, 48, 0.2);
        }

        .overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1999;
            display: none;
        }

        .overlay.active {
            display: block;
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
            .cards-container {
                grid-template-columns: 1fr;
            }
            .wallet-header {
                flex-direction: column;
                text-align: center;
                gap: 1rem;
            }
            .balance-amount {
                font-size: 2rem;
            }
            .header {
                padding: 0 1rem;
            }
            .content {
                padding: 1rem;
            }
            .transactions-table {
                font-size: 0.85rem;
            }
            .transactions-table th, 
            .transactions-table td {
                padding: 0.75rem 0.5rem;
            }
            .action-button {
                padding: 0.8rem 1.5rem;
            }
            .deposit-container {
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
            .buttons-container {
                flex-direction: column;
            }
            .action-button {
                width: 100%;
                justify-content: center;
            }
            .transactions-table {
                display: block;
                overflow-x: auto;
            }
            .deposit-container {
                padding: 1.2rem;
                width: 95vw;
            }
        }
    </style>
</head>
<body>
    <div class="overlay" id="overlay"></div>
    <button class="toggle-sidebar" id="toggle-sidebar" aria-label="Open sidebar">
        <i class="fas fa-bars"></i>
    </button>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <?php include 'sidebar.php'; ?>
        
        <!-- Main Content -->
        <main class="main-content" id="main-content">
            <header class="header">
                <h2 class="header-title">My Wallet</h2>
                <div class="header-actions">
                    <button class="notification-btn">
                        <i class="fas fa-bell"></i>
                        <span class="notification-badge">3</span>
                    </button>
                </div>
            </header>
            
            <div class="content">
                <div class="wallet-header">
                    <div class="wallet-balance">
                        <div class="balance-label">Available Balance</div>
                        <h1 class="balance-amount">KES<?php echo number_format($wallet['balance'], 2); ?></h1>
                        <div class="balance-subtext">Updated just now</div>
                    </div>
                </div>
                
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="status-message status-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="status-message status-error"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
                <?php endif; ?>

                <div class="cards-container">
                    <div class="card deposits">
                        <div class="card-icon">
                            <i class="fas fa-arrow-down"></i>
                        </div>
                        <h3 class="card-title">Total Deposits</h3>
                        <div class="card-value">KES<?php echo number_format($totals['total_deposits'], 2); ?></div>
                        <p class="card-description">All-time deposit amount</p>
                    </div>
                    
                    <div class="card balance">
                        <div class="card-icon">
                            <i class="fas fa-wallet"></i>
                        </div>
                        <h3 class="card-title">Available Balance</h3>
                        <div class="card-value">KES<?php echo number_format($wallet['balance'], 2); ?></div>
                        <p class="card-description">Ready to use or withdraw</p>
                    </div>
                    
                    <div class="card earnings">
                        <div class="card-icon">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                        <h3 class="card-title">Total Earnings</h3>
                        <div class="card-value">KES<?php echo number_format($totals['total_earnings'], 2); ?></div>
                        <p class="card-description">From referrals and activities</p>
                    </div>
                </div>
                
                <div class="buttons-container">
                    <button class="action-button deposit" type="button" onclick="showDepositContainer()">
                        <i class="fas fa-plus-circle"></i> Deposit Funds
                    </button>
                    <button class="action-button withdraw" type="button" onclick="withdraw()">
                        <i class="fas fa-hand-holding-usd"></i> Withdraw Funds
                    </button>
                </div>
                
                <div class="transactions-section">
                    <div class="section-header">
                        <h3 class="section-title">Recent Transactions</h3>
                        <a href="#" class="view-all">View All</a>
                    </div>
                    <table class="transactions-table">
                        <thead>
                            <tr>
                                <th>Type</th>
                                <th>Amount</th>
                                <th>Date</th>
                                <th>Reference ID</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($transaction = $transactions->fetch_assoc()): 
                                $typeClass = 'type-' . $transaction['type'];
                            ?>
                            <tr>
                                <td>
                                    <span class="transaction-type <?php echo $typeClass; ?>">
                                        <?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $transaction['type']))); ?>
                                    </span>
                                </td>
                                <td class="transaction-amount">KES <?php echo number_format($transaction['amount'], 2); ?></td>
                                <td class="transaction-date"><?php echo date('M j, Y H:i', strtotime($transaction['created_at'])); ?></td>
                                <td class="transaction-ref"><?php echo htmlspecialchars($transaction['reference_id']); ?></td>
                            </tr>
                            <?php endwhile; ?>
                            <?php if ($transactions->num_rows === 0): ?>
                            <tr>
                                <td colspan="4" style="text-align: center; padding: 2rem; color: #718096;">
                                    No transactions yet. Make your first deposit to get started!
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Deposit Container -->
                <div class="deposit-container" id="depositContainer">
                    <button class="close-btn" type="button" onclick="hideDepositContainer()">&times;</button>
                    <h2 class="deposit-title">Deposit Funds</h2>
                    
                    <div class="paybill-info" id="paybillInfo">
                        <p>Buy Goods; Till Number: <strong>3313416</strong></p>
                        <p>Account Number: <strong><?php echo htmlspecialchars($wallet['user_id']); ?></strong></p>
                        <p>Your Name: <strong><?php echo htmlspecialchars($wallet['username']); ?></strong></p>
                    </div>
                    
                    <div class="form-group">
                        <label for="depositAmount">Amount to Deposit (KES)</label>
                        <input type="number" id="depositAmount" class="form-input" placeholder="Enter amount" min="1">
                    </div>
                    
                    <button type="button" class="btn btn-primary" onclick="initiateDeposit()">Confirm & Get Payment Instructions</button>
                    
                    <div class="mpesa-code-form" id="mpesaCodeForm" style="display:none;">
                        <div class="form-group">
                            <label for="mpesaCode">Enter M-Pesa Transaction Code</label>
                            <input type="text" id="mpesaCode" class="form-input" placeholder="e.g. RLX9R2K5EQ">
                        </div>
                        <button type="button" class="btn btn-primary" onclick="submitMpesaCode()">Submit Verification</button>
                    </div>
                    
                    <div id="statusMessage"></div>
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
            const overlay = document.getElementById('overlay');

            if (toggleSidebar && sidebar) {
                toggleSidebar.addEventListener('click', function(e) {
                    e.stopPropagation();
                    sidebar.classList.toggle('active');
                    overlay.classList.toggle('active');
                });
            }

            // Close sidebar when clicking outside on mobile
            document.addEventListener('click', function(e) {
                if (window.innerWidth <= 992 && sidebar && sidebar.classList.contains('active')) {
                    if (!sidebar.contains(e.target) && !toggleSidebar.contains(e.target)) {
                        sidebar.classList.remove('active');
                        overlay.classList.remove('active');
                    }
                }
            });

            // Hide sidebar on resize to desktop
            window.addEventListener('resize', () => {
                if (window.innerWidth >= 992 && sidebar) {
                    sidebar.classList.remove('active');
                    overlay.classList.remove('active');
                }
            });
        });

        // Deposit functions
        function showDepositContainer() {
            document.getElementById('depositContainer').classList.add('active');
            document.getElementById('overlay').classList.add('active');
            document.getElementById('paybillInfo').style.display = 'block';
            document.getElementById('mpesaCodeForm').style.display = 'none';
            document.getElementById('statusMessage').innerHTML = '';
            document.getElementById('depositAmount').value = '';
        }

        function hideDepositContainer() {
            document.getElementById('depositContainer').classList.remove('active');
            document.getElementById('overlay').classList.remove('active');
        }

        function initiateDeposit() {
            const amount = document.getElementById('depositAmount').value;
            if (!amount || amount <= 0) {
                alert('Please enter a valid amount');
                return;
            }
            
            document.getElementById('paybillInfo').style.display = 'none';
            document.getElementById('mpesaCodeForm').style.display = 'block';
            document.getElementById('statusMessage').innerHTML = 
                '<div class="status-message status-success">Please send KES' + amount + ' to TILL NUMBER <strong>3313416</strong> And paste your mpesa code above.</div>';
        }

        function submitMpesaCode() {
            const mpesaCode = document.getElementById('mpesaCode').value;
            const amount = document.getElementById('depositAmount').value;
            
            if (!mpesaCode) {
                alert('Please enter your M-Pesa transaction code');
                return;
            }
            
            // Show loading state
            document.getElementById('statusMessage').innerHTML = 
                '<div class="status-message">Processing your deposit...</div>';
            
            fetch('processDeposit.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `mpesa_code=${encodeURIComponent(mpesaCode)}&amount=${encodeURIComponent(amount)}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('statusMessage').innerHTML = 
                        '<div class="status-message status-success">Deposit successful! Your balance will be updated shortly.</div>';
                    setTimeout(() => {
                        location.reload(); // Reload page to show updated balance
                    }, 2000);
                } else {
                    document.getElementById('statusMessage').innerHTML = 
                        '<div class="status-message status-error">Error: ' + (data.error || 'Failed to process deposit.') + '</div>';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                document.getElementById('statusMessage').innerHTML = 
                    '<div class="status-message status-error">Network error. Please try again.</div>';
            });
        }

        function withdraw() {
            alert('Achieve minimum earnings threshold of KES 500 to withdraw.');
        }

        // Close deposit container when clicking outside
        document.getElementById('overlay').addEventListener('click', hideDepositContainer);
    </script>
</body>
</html>