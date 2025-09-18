<?php
// Include your existing database connection
require_once 'db.php';

// Get today's date
$today = date('Y-m-d');
echo "========================================\n";
echo "Running daily earnings cron for: $today\n";
echo "========================================\n\n";

// Debug: Check all active investments first
echo "🔍 DEBUG: Checking all active investments:\n";
echo "========================================\n";

$debugQuery = "SELECT id, user_id, item_name, daily_return, start_date, end_date, status, 
               last_paid_at, days_paid, days_total, purchased_at 
               FROM purchases 
               WHERE status = 'active' 
               ORDER BY id";
$debugStmt = $conn->query($debugQuery);
$allInvestments = $debugStmt->fetch_all(MYSQLI_ASSOC);

if (empty($allInvestments)) {
    echo "❌ No active investments found in database!\n";
} else {
    echo "✅ Found " . count($allInvestments) . " active investment(s):\n";
    foreach ($allInvestments as $inv) {
        echo "   ID: {$inv['id']} | User: {$inv['user_id']} | Item: {$inv['item_name']}\n";
        echo "   Daily: {$inv['daily_return']} | Days: {$inv['days_paid']}/{$inv['days_total']}\n";
        echo "   Start: {$inv['start_date']} | End: {$inv['end_date']}\n";
        echo "   Last Paid: " . ($inv['last_paid_at'] ? $inv['last_paid_at'] : 'Never') . "\n";
        echo "   Purchased: {$inv['purchased_at']}\n";
        echo "   ---\n";
    }
}

echo "\n🔍 DEBUG: Checking eligible investments for today ($today):\n";
echo "========================================\n";

// Get active investments that should earn today
$query = "SELECT * FROM purchases 
          WHERE status = 'active' 
          AND start_date <= ? 
          AND (end_date IS NULL OR end_date = '' OR end_date >= ?)
          AND (last_paid_at IS NULL OR DATE(last_paid_at) < ?)";

$stmt = $conn->prepare($query);
$stmt->bind_param("sss", $today, $today, $today);
$stmt->execute();
$result = $stmt->get_result();
$eligibleInvestments = $result->fetch_all(MYSQLI_ASSOC);

echo "✅ Found " . count($eligibleInvestments) . " eligible investment(s) for today:\n";
foreach ($eligibleInvestments as $inv) {
    echo "   ID: {$inv['id']} | User: {$inv['user_id']} | Item: {$inv['item_name']}\n";
    echo "   Daily: {$inv['daily_return']} | Days: {$inv['days_paid']}/{$inv['days_total']}\n";
    echo "   Start: {$inv['start_date']} | End: {$inv['end_date']}\n";
    echo "   Last Paid: " . ($inv['last_paid_at'] ? $inv['last_paid_at'] : 'Never') . "\n";
    echo "   ---\n";
}

echo "\n💰 Processing earnings:\n";
echo "========================================\n";

$processed = 0;

foreach ($eligibleInvestments as $investment) {
    echo "Processing investment ID: " . $investment['id'] . " for user ID: " . $investment['user_id'] . "\n";
    
    // Calculate daily earnings
    $dailyEarnings = $investment['daily_return'];
    $userId = $investment['user_id'];
    $investmentId = $investment['id'];
    
    echo "   Daily earnings: $dailyEarnings\n";
    echo "   Current days paid: {$investment['days_paid']}/{$investment['days_total']}\n";
    
    try {
        // Start transaction
        $conn->begin_transaction();
        
        // 1. Update user balance
        $updateBalance = $conn->prepare("UPDATE users SET wallet_balance = wallet_balance + ? WHERE id = ?");
        $updateBalance->bind_param("di", $dailyEarnings, $userId);
        $updateBalance->execute();
        
        // Get new balance for verification
        $balanceCheck = $conn->prepare("SELECT wallet_balance FROM users WHERE id = ?");
        $balanceCheck->bind_param("i", $userId);
        $balanceCheck->execute();
        $balanceResult = $balanceCheck->get_result();
        $newBalance = $balanceResult->fetch_assoc()['wallet_balance'];
        
        echo "   ✅ User balance updated: $newBalance\n";
        
        // 2. Record transaction (FIXED - added transaction type parameter)
        $referenceId = 'EARN-' . time() . '-' . $investmentId;
        $transactionType = 'daily_earnings';
        $details = "Daily earnings from investment: " . $investment['item_name'];
        
        $recordTransaction = $conn->prepare("INSERT INTO transactions (user_id, type, amount, reference_id, status, details) 
                                           VALUES (?, ?, ?, ?, 'completed', ?)");
        $recordTransaction->bind_param("isdss", $userId, $transactionType, $dailyEarnings, $referenceId, $details);
        $recordTransaction->execute();
        
        echo "   ✅ Transaction recorded: $referenceId\n";
        
        // 3. Update investment record
        $daysPaid = $investment['days_paid'] + 1;
        $updateInvestment = $conn->prepare("UPDATE purchases 
                                          SET days_paid = ?, 
                                              last_paid_at = NOW(),
                                              last_payout = NOW()
                                          WHERE id = ?");
        $updateInvestment->bind_param("ii", $daysPaid, $investmentId);
        $updateInvestment->execute();
        
        echo "   ✅ Days paid updated: $daysPaid/{$investment['days_total']}\n";
        
        // 4. Check if investment has completed
        if ($daysPaid >= $investment['days_total']) {
            $completeInvestment = $conn->prepare("UPDATE purchases SET status = 'completed' WHERE id = ?");
            $completeInvestment->bind_param("i", $investmentId);
            $completeInvestment->execute();
            echo "   🎉 Investment completed!\n";
        }
        
        $conn->commit();
        $processed++;
        echo "   ✅ Successfully processed investment ID: $investmentId\n\n";
        
    } catch (Exception $e) {
        $conn->rollback();
        echo "   ❌ Error processing investment ID: $investmentId - " . $e->getMessage() . "\n\n";
    }
}

// Final debug: Show user balances after processing
echo "\n🔍 DEBUG: User balances after processing:\n";
echo "========================================\n";

$userBalances = $conn->query("SELECT id, first_name, last_name, wallet_balance FROM users WHERE wallet_balance > 0 ORDER BY id");
$balances = $userBalances->fetch_all(MYSQLI_ASSOC);

if (empty($balances)) {
    echo "❌ No users with positive wallet balance\n";
} else {
    foreach ($balances as $user) {
        echo "   User ID: {$user['id']} | {$user['first_name']} {$user['last_name']} | Balance: {$user['wallet_balance']}\n";
    }
}

echo "\n========================================\n";
echo "Daily earnings cron completed. Processed: $processed investments on " . date('Y-m-d H:i:s') . "\n";
echo "========================================\n";

// Additional debug: Check if any investments are near completion
echo "\n🔍 DEBUG: Investments nearing completion (80%+ days paid):\n";
echo "========================================\n";

$completionQuery = "SELECT id, user_id, item_name, days_paid, days_total, 
                   ROUND((days_paid / days_total) * 100, 2) as completion_percent
                   FROM purchases 
                   WHERE status = 'active' 
                   AND (days_paid / days_total) >= 0.8
                   ORDER BY completion_percent DESC";
$completionStmt = $conn->query($completionQuery);
$nearingCompletion = $completionStmt->fetch_all(MYSQLI_ASSOC);

if (empty($nearingCompletion)) {
    echo "   No investments nearing completion (80%+)\n";
} else {
    foreach ($nearingCompletion as $inv) {
        echo "   ID: {$inv['id']} | User: {$inv['user_id']} | {$inv['item_name']}\n";
        echo "   Progress: {$inv['days_paid']}/{$inv['days_total']} ({$inv['completion_percent']}%)\n";
        echo "   ---\n";
    }
}

// Close connection
$conn->close();
echo "\n✅ Database connection closed.\n";
?>