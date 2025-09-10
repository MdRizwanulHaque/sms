<?php
// api/send_sms.php

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$phone_numbers = $data['phone_numbers'];
$message = $data['message'];

$results = [];
if (!empty($phone_numbers)) {
    foreach ($phone_numbers as $number) {
        // Automatically add +880 to the phone number
        $formatted_number = '+880' . ltrim($number, '0');
        
        // Mock SMS sending logic
        $log_message = date('Y-m-d H:i:s') . " - SMS sent to: $formatted_number. Message: '$message'\n";
        file_put_contents('sms_log.txt', $log_message, FILE_APPEND);

        $results[] = ['phone_number' => $formatted_number, 'status' => 'sent'];
    }
    echo json_encode(['success' => true, 'message' => 'Bulk SMS process completed.', 'results' => $results]);
} else {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'No phone numbers provided.']);
}
?>