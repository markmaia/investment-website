<?php
session_start();
include 'db.php'; // Include your database connection file

header('Content-Type: application/json'); // Ensure the response is JSON

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Retrieve and sanitize inputs
    $mpesaCode = trim($_POST['mpesa_code'] ?? '');
    $amount = trim($_POST['amount'] ?? '');
    $userId = $_SESSION['user_id'] ?? null; // Use the logged-in user's ID

    // Validate inputs
    if (empty($mpesaCode) || empty($amount) || !is_numeric($amount) || $amount <= 0 || !$userId) {
        echo json_encode(['success' => false, 'error' => 'Invalid input or not logged in.']);
        exit();
    }

    // Check if the M-Pesa code already exists in the database
    $stmt = $conn->prepare("SELECT * FROM deposits WHERE mpesa_code = ?");
    $stmt->bind_param("s", $mpesaCode);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        echo json_encode(['success' => false, 'error' => 'This M-Pesa code has already been used.']);
        exit();
    }

    // Save the deposit to the database (status is pending)
    $stmt = $conn->prepare("INSERT INTO deposits (user_id, mpesa_code, amount, status) VALUES (?, ?, ?, 'pending')");
    $stmt->bind_param("isd", $userId, $mpesaCode, $amount);

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Deposit submitted successfully. Awaiting admin approval.']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to save deposit.']);
    }

    $stmt->close();
    $conn->close();
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid request method.']);
}
?>