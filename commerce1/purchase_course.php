<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['course_name'], $_POST['course_price'])) {
    $course_name = trim($_POST['course_name']);
    $course_price = floatval($_POST['course_price']);

    // Check wallet balance
    $stmt = $conn->prepare("SELECT balance FROM wallet WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $wallet = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$wallet || $wallet['balance'] < $course_price) {
        $_SESSION['error'] = "Insufficient wallet balance to purchase this course.";
        header("Location: tasks.php");
        exit;
    }

    // Deduct from wallet and record purchase in a transaction
    $conn->begin_transaction();
    try {
        // Deduct amount
        $stmt = $conn->prepare("UPDATE wallet SET balance = balance - ? WHERE user_id = ?");
        $stmt->bind_param("di", $course_price, $user_id);
        $stmt->execute();
        $stmt->close();

        // Record course purchase (create table course_purchases if not exists)
        $stmt = $conn->prepare("INSERT INTO course_purchases (user_id, course_name, amount, purchased_at) VALUES (?, ?, ?, NOW())");
        $stmt->bind_param("isd", $user_id, $course_name, $course_price);
        $stmt->execute();
        $stmt->close();

        // Record transaction
        $type = "course_purchase";
        $reference = "COURSE-" . uniqid();
        $stmt = $conn->prepare("INSERT INTO transactions (user_id, type, amount, reference_id) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isds", $user_id, $type, $course_price, $reference);
        $stmt->execute();
        $stmt->close();

        $conn->commit();
        $_SESSION['success'] = "Course purchased successfully!";
        header("Location: tasks.php");
        exit;
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error'] = "An error occurred: " . $e->getMessage();
        header("Location: tasks.php");
        exit;
    }
} else {
    $_SESSION['error'] = "Invalid request.";
    header("Location: tasks.php");
    exit;
}
?>