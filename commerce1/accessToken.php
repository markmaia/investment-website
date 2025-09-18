<?php
// accessToken.php
$consumerKey = "VInBhtRkYU0NkUXLqFuyz60pQHyOrE4OpspKV8vf5I8FGXLU";
$consumerSecret = "7qSrwN6tuHqI4nWc7TB1x60Mi57ZAO5neJCJoloTCyjw5271vo56vg0gyMG2lQZa";

$access_token_url = 'https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials';
$headers = ['Content-Type: application/json; charset=utf-8'];

$curl = curl_init($access_token_url);
curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
curl_setopt($curl, CURLOPT_RETURNTRANSFER, TRUE);
curl_setopt($curl, CURLOPT_HEADER, FALSE);
curl_setopt($curl, CURLOPT_USERPWD, $consumerKey . ':' . $consumerSecret);
curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);
curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);

$result = curl_exec($curl);

// Check for cURL errors
if (curl_errno($curl)) {
    error_log('cURL error: ' . curl_error($curl));
    die('Error: Unable to generate access token.');
}

$status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
$result = json_decode($result, true);

// Check for HTTP errors or missing access token
if ($status !== 200 || !isset($result['access_token'])) {
    error_log('Token error: Status ' . $status . ', Response: ' . json_encode($result));
    die('Error: Unable to generate access token. Check error log for details.');
}

$access_token = $result['access_token'];
curl_close($curl);

// Output the access token for use in other scripts
echo $access_token;




?>