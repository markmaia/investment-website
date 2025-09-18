<?php
// filepath: c:\Users\PC\OneDrive\Desktop\commerce\createAdmin.php
include 'db.php';

$username = 'admin'; // Replace with your desired username
$password = password_hash('admin123', PASSWORD_DEFAULT); // Replace with your desired password

$stmt = $conn->prepare("INSERT INTO admins (username, password) VALUES (?, ?)");
$stmt->bind_param("ss", $username, $password);

if ($stmt->execute()) {
    echo "Admin user created successfully.";
} else {
    echo "Error creating admin user: " . $stmt->error;
}

$stmt->close();
$conn->close();
?>