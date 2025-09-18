<?php
include 'daraja.php'; // Include the Daraja API functions

// Get the JSON input
$request = json_decode(file_get_contents('php://input'), true);

$phoneNumber = $request['phoneNumber'];
$amount = $request['amount'];

if ($phoneNumber && $amount) {
    $response = initiateSTKPush($phoneNumber, $amount);

    if (isset($response['ResponseCode']) && $response['ResponseCode'] == '0') {
        echo json_encode(['success' => true, 'message' => 'STK Push sent successfully.']);
    } else {
        echo json_encode(['success' => false, 'message' => $response['errorMessage'] ?? 'Failed to initiate STK Push.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid phone number or amount.']);
}
?>