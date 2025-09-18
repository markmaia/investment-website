<?php
session_start();
include 'db.php';

if (!isset($_SESSION['admin_logged_in'])) {
    http_response_code(403);
    exit('Unauthorized');
}

$pendingDeposits = $conn->query("SELECT d.id, d.user_id, d.mpesa_code, d.amount, d.status, d.created_at, u.username, u.phone 
                                 FROM deposits d 
                                 JOIN users u ON d.user_id = u.id 
                                 WHERE d.status = 'pending'");

$data = [];
while ($row = $pendingDeposits->fetch_assoc()) {
    $data[] = $row;
}

header('Content-Type: application/json');
echo json_encode($data);
?>
<?php