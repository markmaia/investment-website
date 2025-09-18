<?php
session_start();
include 'db.php'; // Include your database connection file

// Admin credentials (change these to your preferred username and password)
$admin_username = "admin";
$admin_password = "admin123";

// Handle logout first
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: admin.php');
    exit();
}

// Check if already logged in
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    // Continue to show admin dashboard
} 
// Handle login form submission
else if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['username'])) {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    
    if ($username === $admin_username && $password === $admin_password) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_username'] = $username;
        // Redirect to prevent continued execution and logout issue
        header('Location: admin.php');
        exit();
    } else {
        $login_error = "Invalid admin credentials";
    }
}
// If not logged in, show login page
else if (!isset($_SESSION['admin_logged_in'])) {
    // Show login form
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Admin Login - Wallet Management System</title>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <style>
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            }
            
            body {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                height: 100vh;
                display: flex;
                justify-content: center;
                align-items: center;
                padding: 20px;
            }
            
            .login-container {
                background: white;
                border-radius: 15px;
                box-shadow: 0 15px 50px rgba(0, 0, 0, 0.2);
                width: 100%;
                max-width: 450px;
                overflow: hidden;
            }
            
            .login-header {
                background: #4a6fa5;
                color: white;
                padding: 30px 20px;
                text-align: center;
            }
            
            .login-header h1 {
                font-size: 28px;
                margin-bottom: 10px;
            }
            
            .login-header p {
                font-size: 16px;
                opacity: 0.9;
            }
            
            .login-form {
                padding: 30px;
            }
            
            .form-group {
                margin-bottom: 20px;
            }
            
            .form-group label {
                display: block;
                margin-bottom: 8px;
                font-weight: 600;
                color: #333;
            }
            
            .form-group input {
                width: 100%;
                padding: 15px;
                border: 1px solid #ddd;
                border-radius: 8px;
                font-size: 16px;
                transition: border-color 0.3s;
            }
            
            .form-group input:focus {
                border-color: #4a6fa5;
                outline: none;
                box-shadow: 0 0 0 3px rgba(74, 111, 165, 0.2);
            }
            
            .btn-login {
                width: 100%;
                padding: 15px;
                background: #4a6fa5;
                color: white;
                border: none;
                border-radius: 8px;
                font-size: 18px;
                font-weight: 600;
                cursor: pointer;
                transition: background 0.3s;
            }
            
            .btn-login:hover {
                background: #3d5a80;
            }
            
            .error-message {
                background: #ffebee;
                color: #c62828;
                padding: 12px;
                border-radius: 8px;
                margin-bottom: 20px;
                text-align: center;
                display: <?php echo isset($login_error) ? 'block' : 'none'; ?>;
            }
            
            .default-credentials {
                background: #e3f2fd;
                padding: 15px;
                border-radius: 8px;
                margin-top: 20px;
                font-size: 14px;
            }
            
            .default-credentials h3 {
                margin-bottom: 10px;
                color: #1565c0;
            }
            
            @media (max-width: 500px) {
                .login-container {
                    border-radius: 10px;
                }
                
                .login-header {
                    padding: 20px 15px;
                }
                
                .login-form {
                    padding: 20px;
                }
            }
        </style>
    </head>
    <body>
        <div class="login-container">
            <div class="login-header">
                <h1>Admin Portal</h1>
                <p>Wallet Management System</p>
            </div>
            
            <div class="login-form">
                <?php if (isset($login_error)): ?>
                    <div class="error-message">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $login_error; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" required autofocus>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" required>
                    </div>
                    
                    <button type="submit" class="btn-login">Sign In</button>
                </form>
                
                <div class="default-credentials">
                    <h3>Default Login Credentials:</h3>
                    <p><strong>Username:</strong> admin</p>
                    <p><strong>Password:</strong> admin123</p>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit();
}

// If we reach this point, the user is logged in as admin
// Continue with your admin dashboard code

// Pending deposits
$pendingDeposits = $conn->query("SELECT d.id, d.user_id, d.mpesa_code, d.amount, d.status, d.created_at, u.username, u.phone 
                                 FROM deposits d 
                                 JOIN users u ON d.user_id = u.id 
                                 WHERE d.status = 'pending'");

// Fetch all verified deposits
$verifiedDeposits = $conn->query("SELECT d.id, d.user_id, d.mpesa_code, d.amount, d.status, d.created_at, u.username, u.phone 
                                  FROM deposits d 
                                  JOIN users u ON d.user_id = u.id 
                                  WHERE d.status = 'verified'
                                  ORDER BY d.created_at DESC");

// Fetch all approved transactions (deposits) from the transactions table
$approvedTransactions = $conn->query(
    "SELECT t.id, t.user_id, t.amount, t.reference_id, t.status, t.details, t.created_at, u.username, u.phone
     FROM transactions t
     JOIN users u ON t.user_id = u.id
     WHERE t.type = 'deposit' AND t.status = 'verified'
     ORDER BY t.created_at DESC"
);


// Fetch all users for user management - NEW CODE
$users = $conn->query("SELECT u.id, u.username, u.phone, u.created_at, w.balance as wallet_balance 
                      FROM users u 
                      LEFT JOIN wallet w ON u.id = w.user_id 
                      ORDER BY u.created_at DESC");

// Handle deposit verification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify_deposit'])) {
    $depositId = $_POST['deposit_id'];
    $userId = $_POST['user_id'];
    $amount = $_POST['amount'];

    // Check if deposit is still pending
    $check = $conn->prepare("SELECT status FROM deposits WHERE id = ?");
    $check->bind_param("i", $depositId);
    $check->execute();
    $result = $check->get_result()->fetch_assoc();

    if ($result && $result['status'] === 'pending') {
        $conn->begin_transaction();
        try {
            // Update deposit status
            $stmt = $conn->prepare("UPDATE deposits SET status = 'verified' WHERE id = ?");
            $stmt->bind_param("i", $depositId);
            $stmt->execute();

            // Update user's wallet balance in users table
            $stmt = $conn->prepare("UPDATE users SET wallet_balance = wallet_balance + ? WHERE id = ?");
            $stmt->bind_param("di", $amount, $userId);
            $stmt->execute();

            // Update wallet table: add to balance only
            $stmt = $conn->prepare("UPDATE wallet SET balance = balance + ? WHERE user_id = ?");
            $stmt->bind_param("di", $amount, $userId);
            $stmt->execute();

            // Insert into transactions table
            $reference_id = uniqid('DEP'); // Generate a unique reference
            $type = 'deposit';
            $status = 'verified'; // Use 'verified' instead of 'completed'
            $details = 'Deposit verified by admin';
            $stmt = $conn->prepare("INSERT INTO transactions (user_id, type, amount, reference_id, status, details) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("isdsss", $userId, $type, $amount, $reference_id, $status, $details);
            $stmt->execute();

            $conn->commit();
            $successMessage = "Deposit verified successfully.";
            // Refresh the page to show updated data
            header('Location: admin.php');
            exit();
        } catch (Exception $e) {
            $conn->rollback();
            $errorMessage = "Error verifying deposit: " . $e->getMessage();
        }
    } else {
        $errorMessage = "This deposit has already been processed.";
    }
}

// Handle deposit rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reject_deposit'])) {
    $depositId = $_POST['deposit_id'];

    $stmt = $conn->prepare("UPDATE deposits SET status = 'rejected' WHERE id = ?");
    $stmt->bind_param("i", $depositId);

    if ($stmt->execute()) {
        $successMessage = "Deposit rejected successfully.";
        // Refresh the page to show updated data
        header('Location: admin.php');
        exit();
    } else {
        $errorMessage = "Error rejecting deposit.";
    }
}

// Handle manual earnings addition
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_earnings'])) {
    $userId = $_POST['user_id'];
    $amount = $_POST['amount'];
    $description = $_POST['description'] ?? 'Manual earnings addition by admin';

    $conn->begin_transaction();
    try {
        // Update user's wallet balance in users table
        $stmt = $conn->prepare("UPDATE users SET wallet_balance = wallet_balance + ? WHERE id = ?");
        $stmt->bind_param("di", $amount, $userId);
        $stmt->execute();

        // Update wallet table
        $stmt = $conn->prepare("UPDATE wallet SET balance = balance + ? WHERE user_id = ?");
        $stmt->bind_param("di", $amount, $userId);
        $stmt->execute();

        // Insert into transactions table
        $reference_id = uniqid('ERN');
        $type = 'daily_earnings';
        $status = 'completed';
        $stmt = $conn->prepare("INSERT INTO transactions (user_id, type, amount, reference_id, status, details) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isdsss", $userId, $type, $amount, $reference_id, $status, $description);
        $stmt->execute();

        $conn->commit();
        $successMessage = "Earnings added successfully to user ID: $userId";
        // Refresh the page to show updated data
        header('Location: admin.php?section=users');
        exit();
    } catch (Exception $e) {
        $conn->rollback();
        $errorMessage = "Error adding earnings: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Wallet Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f4f4f9;
            color: #333;
        }
        .dashboard {
            display: flex;
            min-height: 100vh;
        }
        .sidebar {
            width: 250px;
            background: linear-gradient(180deg, #2c3e50 0%, #1a2530 100%);
            color: white;
            padding: 20px 0;
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
        }
        .sidebar-header {
            padding: 0 20px 20px;
            border-bottom: 1px solid #34495e;
            text-align: center;
        }
        .sidebar-header h2 {
            margin: 0;
            padding: 10px 0;
        }
        .admin-info {
            padding: 15px 20px;
            background: rgba(255, 255, 255, 0.1);
            margin: 10px;
            border-radius: 5px;
            font-size: 14px;
        }
        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .sidebar-menu li {
            padding: 12px 20px;
            border-bottom: 1px solid #34495e;
            cursor: pointer;
            transition: background 0.3s;
        }
        .sidebar-menu li:hover, .sidebar-menu li.active {
            background-color: #34495e;
        }
        .sidebar-menu i {
            width: 20px;
            margin-right: 10px;
        }
        .main-content {
            flex: 1;
            padding: 20px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #ddd;
        }
        .header h1 {
            color: #2c3e50;
            margin: 0;
        }
        .logout-btn {
            background: #e74c3c;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .logout-btn:hover {
            background: #c0392b;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
            background: white;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            border-radius: 8px;
            overflow: hidden;
        }
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background-color: #4a6fa5;
            color: white;
            font-weight: 600;
        }
        tr:hover {
            background-color: #f5f5f5;
        }
        .btn {
            padding: 8px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            margin-right: 5px;
        }
        .btn-success {
            background-color: #28a745;
            color: white;
        }
        .btn-success:hover {
            background-color: #218838;
        }
        .btn-danger {
            background-color: #dc3545;
            color: white;
        }
        .btn-danger:hover {
            background-color: #c82333;
        }
        .btn-primary {
            background-color: #007bff;
            color: white;
        }
        .btn-primary:hover {
            background-color: #0069d9;
        }
        .message {
            padding: 12px;
            margin: 10px 0;
            border-radius: 4px;
            font-weight: 500;
        }
        .success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .section-title {
            color: #2c3e50;
            margin: 25px 0 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #4a6fa5;
        }
        .card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            padding: 20px;
            margin-bottom: 20px;
        }
        
        /* Modal Styles */
        .modal {
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0,0,0,0.4);
        }

        .modal-content {
            background-color: #fefefe;
            margin: 10% auto;
            padding: 20px;
            border: 1px solid #888;
            width: 50%;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }

        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }

        .close:hover,
        .close:focus {
            color: black;
            text-decoration: none;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }

        .form-group textarea {
            height: 100px;
            resize: vertical;
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>Wallet Admin</h2>
            </div>
            <div class="admin-info">
                <i class="fas fa-user-shield"></i> Logged in as: <strong><?php echo $_SESSION['admin_username'] ?? 'Admin'; ?></strong>
            </div>
            
            <ul class="sidebar-menu">
                <li class="active" onclick="showSection('deposits-section')"><i class="fas fa-money-bill-wave"></i> Deposit Requests</li>
                <li onclick="showSection('users-section')"><i class="fas fa-users"></i> User Management</li>
                <li><i class="fas fa-chart-line"></i> Analytics</li>
                <li><i class="fas fa-cog"></i> Settings</li>
                <li><a href="?logout=true" style="color: white; text-decoration: none;"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Display Messages -->
            <?php if (isset($successMessage)): ?>
                <div class="message success"><?= htmlspecialchars($successMessage) ?></div>
            <?php endif; ?>
            <?php if (isset($errorMessage)): ?>
                <div class="message error"><?= htmlspecialchars($errorMessage) ?></div>
            <?php endif; ?>

            <!-- Deposits Section -->
            <div id="deposits-section" class="section">
                <div class="header">
                    <h1>Deposit Requests</h1>
                    <a href="?logout=true" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </div>

                <h2 class="section-title">Pending Deposits</h2>
                <div class="card">
                    <?php if ($pendingDeposits->num_rows > 0): ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>User</th>
                                    <th>Phone</th>
                                    <th>Amount</th>
                                    <th>M-Pesa Code</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="pending-deposits-body">
                                <?php while ($row = $pendingDeposits->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($row['id'] ?? 'N/A') ?></td>
                                        <td><?= htmlspecialchars($row['username'] ?? 'N/A') ?></td>
                                        <td><?= htmlspecialchars($row['phone'] ?? 'N/A') ?></td>
                                        <td>KES <?= htmlspecialchars($row['amount'] ?? '0.00') ?></td>
                                        <td><?= htmlspecialchars($row['mpesa_code'] ?? 'N/A') ?></td>
                                        <td><?= htmlspecialchars($row['created_at'] ?? 'N/A') ?></td>
                                        <td>
                                            <form method="POST" action="" style="display:inline;">
                                                <input type="hidden" name="deposit_id" value="<?= htmlspecialchars($row['id'] ?? '') ?>">
                                                <input type="hidden" name="user_id" value="<?= htmlspecialchars($row['user_id'] ?? '') ?>">
                                                <input type="hidden" name="amount" value="<?= htmlspecialchars($row['amount'] ?? '') ?>">
                                                <button type="submit" name="verify_deposit" class="btn btn-success">Verify</button>
                                            </form>
                                            <form method="POST" action="" style="display:inline;">
                                                <input type="hidden" name="deposit_id" value="<?= htmlspecialchars($row['id'] ?? '') ?>">
                                                <button type="submit" name="reject_deposit" class="btn btn-danger">Reject</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p>No pending deposits.</p>
                    <?php endif; ?>
                </div>
            </div>

            
       <!-- User Management Section -->
<div id="users-section" class="section" style="display: none;">
    <div class="header">
        <h1>User Management</h1>
        <a href="?logout=true" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>

    <h2 class="section-title">All Users</h2>
    <div class="card">
        <?php if ($users->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Phone</th>
                        <th>Balance</th>
                        <th>Join Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($user = $users->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($user['id'] ?? '') ?></td>
                            <td><?= htmlspecialchars($user['username'] ?? 'N/A') ?></td>
                            <td><?= htmlspecialchars($user['phone'] ?? 'N/A') ?></td>
                            <td>KES <?= number_format($user['wallet_balance'] ?? 0, 2) ?></td>
                            <td><?= htmlspecialchars($user['created_at'] ?? 'N/A') ?></td>
                            <td>
                                <button class="btn btn-success" onclick="showAddEarningsForm(<?= $user['id'] ?>, '<?= htmlspecialchars($user['username'] ?? '') ?>')">
                                    <i class="fas fa-plus-circle"></i> Add Earnings
                                </button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No users found.</p>
        <?php endif; ?>
    </div>


            <!-- Accepted (Verified) Deposits Section -->
            <h2 class="section-title">Verified Deposits</h2>
            <div class="card">
                <?php if ($approvedTransactions->num_rows > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>User</th>
                                <th>Phone</th>
                                <th>Amount</th>
                                <th>Reference ID</th>
                                <th>Status</th>
                                <th>Details</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $approvedTransactions->fetch_assoc()): ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['id'] ?? 'N/A') ?></td>
                                    <td><?= htmlspecialchars($row['username'] ?? 'N/A') ?></td>
                                    <td><?= htmlspecialchars($row['phone'] ?? 'N/A') ?></td>
                                    <td>KES <?= htmlspecialchars($row['amount'] ?? '0.00') ?></td>
                                    <td><?= htmlspecialchars($row['reference_id'] ?? 'N/A') ?></td>
                                    <td><?= htmlspecialchars($row['status'] ?? 'N/A') ?></td>
                                    <td><?= htmlspecialchars($row['details'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($row['created_at'] ?? 'N/A') ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p>No verified deposits yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Add Earnings Modal -->
    <div id="addEarningsModal" class="modal" style="display: none;">
        <div class="modal-content">
            <span class="close" onclick="closeModal('addEarningsModal')">&times;</span>
            <h2>Add Earnings to User: <span id="selectedUsername"></span></h2>
            <form method="POST" action="">
                <input type="hidden" name="user_id" id="earningsUserId">
                <div class="form-group">
                    <label for="amount">Amount (KES)</label>
                    <input type="number" step="0.01" min="0.01" name="amount" id="earningsAmount" required>
                </div>
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea name="description" id="earningsDescription" placeholder="Reason for adding earnings"></textarea>
                </div>
                <button type="submit" name="add_earnings" class="btn btn-primary">Add Earnings</button>
            </form>
        </div>
    </div>

    <script>
    function fetchPendingDeposits() {
        fetch('fetch_pending_deposits.php')
            .then(response => response.json())
            .then(data => {
                const tbody = document.getElementById('pending-deposits-body');
                tbody.innerHTML = '';
                if (data.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="7">No pending deposits.</td></tr>';
                } else {
                    data.forEach(row => {
                        tbody.innerHTML += `
                            <tr>
                                <td>${row.id ?? 'N/A'}</td>
                                <td>${row.username ?? 'N/A'}</td>
                                <td>${row.phone ?? 'N/A'}</td>
                                <td>KES ${row.amount ?? '0.00'}</td>
                                <td>${row.mpesa_code ?? 'N/A'}</td>
                                <td>${row.created_at ?? 'N/A'}</td>
                                <td>
                                    <form method="POST" action="" style="display:inline;">
                                        <input type="hidden" name="deposit_id" value="${row.id ?? ''}">
                                        <input type="hidden" name="user_id" value="${row.user_id ?? ''}">
                                        <input type="hidden" name="amount" value="${row.amount ?? ''}">
                                        <button type="submit" name="verify_deposit" class="btn btn-success">Verify</button>
                                    </form>
                                    <form method="POST" action="" style="display:inline;">
                                        <input type="hidden" name="deposit_id" value="${row.id ?? ''}">
                                        <button type="submit" name="reject_deposit" class="btn btn-danger">Reject</button>
                                    </form>
                                </td>
                            </tr>
                        `;
                    });
                }
            });
    }

    // Function to show/hide sections
    function showSection(sectionId) {
        // Hide all sections
        document.querySelectorAll('.section').forEach(section => {
            section.style.display = 'none';
        });
        
        // Show the selected section
        document.getElementById(sectionId).style.display = 'block';
        
        // Update active menu item
        document.querySelectorAll('.sidebar-menu li').forEach(item => {
            item.classList.remove('active');
        });
        
        // Find and activate the corresponding menu item
        const menuItems = document.querySelectorAll('.sidebar-menu li');
        if (sectionId === 'deposits-section') menuItems[0].classList.add('active');
        if (sectionId === 'users-section') menuItems[1].classList.add('active');
    }

    // Function to show add earnings form
    function showAddEarningsForm(userId, username) {
        document.getElementById('selectedUsername').textContent = username;
        document.getElementById('earningsUserId').value = userId;
        document.getElementById('addEarningsModal').style.display = 'block';
    }

    // Function to close modal
    function closeModal(modalId) {
        document.getElementById(modalId).style.display = 'none';
    }

    // Close modal when clicking outside
    window.onclick = function(event) {
        const modals = document.getElementsByClassName('modal');
        for (let i = 0; i < modals.length; i++) {
            if (event.target == modals[i]) {
                modals[i].style.display = 'none';
            }
        }
    }

    // Show deposits section by default on page load
    document.addEventListener('DOMContentLoaded', function() {
        // Check if we're coming from a specific section
        const urlParams = new URLSearchParams(window.location.search);
        const section = urlParams.get('section');
        
        if (section === 'users') {
            showSection('users-section');
        } else {
            showSection('deposits-section');
        }
    });

    // Poll every 5 seconds
    setInterval(fetchPendingDeposits, 5000);
    </script>
</body>
</html>